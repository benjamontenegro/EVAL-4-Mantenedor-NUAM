<?php

namespace App\Http\Controllers;

use App\Models\CalificacionBolsa;
use App\Models\CalificacionLocal;
use App\Models\FactorCatalogue;
use App\Services\FactorCalculator;
use App\Services\QualificationInput;
use App\Services\QualificationWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QualificationController extends Controller
{
    public function __construct(private readonly FactorCalculator $calculator, private readonly QualificationInput $input, private readonly QualificationWriter $writer) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate(['market' => ['nullable', 'string', 'size:3'], 'origin' => ['nullable', 'in:Local,Bolsa'], 'exercise' => ['nullable', 'digits:4']]);
        $localQuery = CalificacionLocal::query()->where('corridor_id', $user->corridor_id)->with('details');
        $bolsaQuery = CalificacionBolsa::query();
        if (! empty($filters['market'])) {
            $localQuery->where('market', strtoupper($filters['market']));
            $bolsaQuery->where('market', strtoupper($filters['market']));
        }
        if (! empty($filters['exercise'])) {
            $localQuery->where('exercise', $filters['exercise']);
            $bolsaQuery->where('exercise', $filters['exercise']);
        }

        $local = $localQuery->get()->map(fn ($row) => $this->present($row, 'Local'));
        $localKeys = $local->pluck('_business_key')->all();
        $bolsa = $bolsaQuery->get()->reject(fn ($row) => in_array($this->businessKey($row), $localKeys, true))
            ->map(fn ($row) => $this->present($row, 'Bolsa'));
        $records = $local->concat($bolsa)
            ->when(! empty($filters['origin']), fn (Collection $items) => $items->where('origin', $filters['origin']))
            ->sortByDesc(fn ($row) => [$row->exercise, $row->payment_date?->format('Y-m-d'), $row->event_sequence])
            ->values();

        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator($records->forPage($page, $perPage), $records->count(), $perPage, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('qualifications.index', ['records' => $paginator, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('qualifications.form', ['record' => null, 'catalogue' => FactorCatalogue::query()->where('active', true)->orderBy('code')->get(), 'mode' => 'amount']);
    }

    public function edit(Request $request, int $id): View
    {
        $record = CalificacionLocal::query()->where('corridor_id', $request->user()->corridor_id)->with('details')->findOrFail($id);
        return view('qualifications.form', ['record' => $record, 'catalogue' => FactorCatalogue::query()->where('active', true)->orderBy('code')->get(), 'mode' => $record->capture_mode]);
    }

    public function preview(Request $request): View
    {
        $request->validate(['capture_mode' => ['required', 'in:amount,factor'], 'record_id' => ['nullable', 'integer'], 'expected_version' => ['nullable', 'integer']]);
        $metadata = $this->input->normalize($request->input('qualification', []));
        $mode = $request->string('capture_mode')->toString();
        $record = null;
        if ($request->filled('record_id')) {
            $record = CalificacionLocal::query()->where('corridor_id', $request->user()->corridor_id)->with('details')->findOrFail($request->integer('record_id'));
            if ((int) $request->input('expected_version') !== (int) $record->version) {
                throw ValidationException::withMessages(['version' => 'El registro cambió; vuelve a abrirlo para obtener la versión actual.']);
            }
        }

        $rows = $mode === 'amount'
            ? $this->calculator->fromAmounts($request->input('amounts', []))
            : $this->calculator->fromFactors($request->input('factors', []));

        return view('qualifications.preview', [
            'metadata' => $metadata,
            'details' => $rows,
            'captureMode' => $mode,
            'record' => $record,
            'expectedVersion' => $record?->version,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'capture_mode' => ['required', 'in:amount,factor'],
            'record_id' => ['nullable', 'integer'],
            'expected_version' => ['nullable', 'integer'],
            'amounts' => ['required_if:capture_mode,amount', 'array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.factor_value' => ['required', 'numeric', 'min:0', 'max:1'],
            'details.*.original_amount' => ['nullable', 'numeric', 'min:0'],
        ]);
        $metadata = $this->input->normalize($request->input('qualification', []));
        $posted = $request->input('details');
        $postedFactors = collect($posted)->mapWithKeys(fn ($row, $code) => [$code => $row['factor_value']])->all();
        $captureMode = $request->input('capture_mode');

        if ($captureMode === 'amount') {
            $validatedFactors = $this->calculator->fromAmounts($request->input('amounts', []));
            $serverValues = collect($validatedFactors)->map(fn ($row) => $row['factor_value'])->all();
            $submittedValues = collect($this->calculator->fromFactors($postedFactors))->map(fn ($row) => $row['factor_value'])->all();
            ksort($serverValues);
            ksort($submittedValues);
            if ($serverValues !== $submittedValues) {
                throw ValidationException::withMessages(['details' => 'Los factores recibidos no coinciden con los montos; vuelve a previsualizar el cálculo.']);
            }
        } else {
            $validatedFactors = $this->calculator->fromFactors($postedFactors);
        }

        $record = null;
        if ($request->filled('record_id')) {
            $record = CalificacionLocal::query()->where('corridor_id', $request->user()->corridor_id)->findOrFail($request->integer('record_id'));
        }
        $saved = $this->writer->save($request->user(), $metadata, $validatedFactors, $captureMode, 'manual', null, $record, $request->integer('expected_version') ?: null);

        return redirect()->route('calificaciones.show', $saved->id)->with('status', 'La calificación se guardó y su operación quedó auditada.');
    }

    public function show(Request $request, int $id): View
    {
        $record = CalificacionLocal::query()->where('corridor_id', $request->user()->corridor_id)->with('details.catalogue')->findOrFail($id);
        return view('qualifications.show', ['record' => $record]);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $request->validate(['version' => ['required', 'integer']]);
        $record = CalificacionLocal::query()->where('corridor_id', $request->user()->corridor_id)->findOrFail($id);
        $this->writer->delete($request->user(), $record, $request->integer('version'));
        return redirect()->route('calificaciones.index')->with('status', 'Se eliminó el dato local. Si existe una referencia de Bolsa con la misma clave, volverá a mostrarse como referencia.');
    }

    private function present(CalificacionLocal|CalificacionBolsa $row, string $origin): object
    {
        $row->origin = $origin;
        $row->_business_key = $this->businessKey($row);
        return $row;
    }

    private function businessKey(CalificacionLocal|CalificacionBolsa $row): string
    {
        return implode('|', [$row->exercise, strtoupper($row->market), mb_strtolower(trim($row->instrument)), (string) $row->event_sequence]);
    }
}
