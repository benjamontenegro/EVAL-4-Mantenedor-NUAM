<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Services\CsvImportService;
use App\Services\FactorCalculator;
use App\Services\QualificationWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function __construct(private readonly CsvImportService $csv, private readonly QualificationWriter $writer) {}

    public function create(): View { return view('imports.create'); }

    public function template(Request $request)
    {
        $type = $request->query('type', 'amount');
        abort_unless(in_array($type, ['amount', 'factor'], true), 404);
        $headers = ['ejercicio', 'mercado', 'instrumento', 'secuencia_evento', 'fecha_pago', 'numero_dividendo', 'tipo_sociedad', 'valor_historico', 'descripcion', 'isfut', 'factor_actualizacion'];
        $codes = $type === 'amount' ? FactorCalculator::AMOUNT_FORMULA_CODES : FactorCalculator::CODES;
        foreach ($codes as $code) {
            $headers[] = ($type === 'amount' ? 'monto_' : 'factor_').str_pad((string) $code, 2, '0', STR_PAD_LEFT);
        }
        return response(implode(';', $headers)."\r\n", 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="plantilla_'.$type.'.csv"']);
    }

    public function upload(Request $request): View
    {
        $data = $request->validate(['load_type' => ['required', 'in:amount,factor'], 'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240']]);
        $file = $request->file('file');
        $path = $file->storeAs('imports', Str::uuid().'.csv', 'local');
        try {
            $preview = $this->csv->preview(Storage::disk('local')->path($path), $data['load_type']);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        $batch = ImportBatch::create([
            'batch_uuid' => (string) Str::uuid(), 'corridor_id' => $request->user()->corridor_id, 'user_id' => $request->user()->id,
            'load_type' => $data['load_type'], 'original_name' => basename($file->getClientOriginalName()), 'sha256' => hash_file('sha256', $file->getRealPath()),
            'private_path' => $path, 'row_count' => $preview['row_count'], 'valid_count' => $preview['valid_count'], 'error_count' => $preview['error_count'],
            'status' => 'previewed', 'preview_data' => $preview['rows'],
        ]);
        return view('imports.preview', ['batch' => $batch]);
    }

    public function confirm(Request $request, int $id): RedirectResponse
    {
        $saved = 0;
        $batchId = DB::transaction(function () use ($request, $id, &$saved) {
            $batch = ImportBatch::query()->where('corridor_id', $request->user()->corridor_id)->where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($id);
            if ($batch->status !== 'previewed') {
                throw ValidationException::withMessages(['batch' => 'Este lote ya fue confirmado o cerrado.']);
            }
            $path = Storage::disk('local')->path($batch->private_path);
            if (! is_file($path) || ! hash_equals($batch->sha256, hash_file('sha256', $path))) {
                throw ValidationException::withMessages(['batch' => 'El archivo privado no coincide con la huella de la previsualización.']);
            }
            $preview = $this->csv->preview($path, $batch->load_type);
            if ($preview['error_count'] !== 0 || $preview['valid_count'] !== $batch->row_count || $preview['row_count'] !== $batch->row_count) {
                throw ValidationException::withMessages(['batch' => 'La revalidación encontró errores o cambió el total de filas. No se importó ninguna fila.']);
            }
            $rows = $preview['rows'];
            foreach ($rows as $row) {
                $this->writer->save($request->user(), $row['metadata'], $row['details'], $batch->load_type, $batch->load_type === 'amount' ? 'csv_amount' : 'csv_factor', $batch, null, null, true);
                $saved++;
            }
            $batch->update(['status' => 'imported', 'confirmed_at' => now(), 'preview_data' => $rows]);
            return $batch->id;
        }, 3);
        return redirect()->route('imports.show', $batchId)->with('status', "$saved calificación(es) confirmada(s) en una transacción.");
    }

    public function show(Request $request, int $id): View
    {
        $batch = ImportBatch::query()->where('corridor_id', $request->user()->corridor_id)->findOrFail($id);
        abort_unless($request->user()->hasRole('admin') || $batch->user_id === $request->user()->id, 403);
        return view('imports.show', ['batch' => $batch]);
    }
}
