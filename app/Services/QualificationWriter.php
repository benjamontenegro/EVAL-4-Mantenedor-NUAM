<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\CalificacionLocal;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QualificationWriter
{
    public function save(User $user, array $metadata, array $details, string $captureMode, string $source, ?ImportBatch $batch = null, ?CalificacionLocal $existing = null, ?int $expectedVersion = null, bool $upsert = false): CalificacionLocal
    {
        return DB::transaction(function () use ($user, $metadata, $details, $captureMode, $source, $batch, $existing, $expectedVersion, $upsert) {
            $keyQuery = CalificacionLocal::query()->where('corridor_id', $user->corridor_id)
                ->where('exercise', $metadata['exercise'])->where('market', $metadata['market'])
                ->where('instrument_key', $metadata['instrument_key'])->where('event_sequence', $metadata['event_sequence']);

            $record = $existing
                ? $keyQuery->lockForUpdate()->findOrFail($existing->id)
                : ($upsert ? $keyQuery->lockForUpdate()->first() : null);

            if (! $existing && ! $upsert && $keyQuery->exists()) {
                throw ValidationException::withMessages(['event_sequence' => 'Ya existe una calificación local con esta clave de negocio.']);
            }
            if ($existing && $expectedVersion !== null && (int) $record->version !== $expectedVersion) {
                throw ValidationException::withMessages(['version' => 'El registro fue modificado por otra persona. Recarga los datos antes de guardar.']);
            }

            $before = $record ? $this->snapshot($record->load('details')) : null;
            $record ??= new CalificacionLocal();
            $record->fill($metadata);
            $record->corridor_id = $user->corridor_id;
            $record->capture_mode = $captureMode;
            $record->input_source = $source;
            $record->rule_version = FactorCalculator::RULE_VERSION;
            $record->version = $record->exists ? ((int) $record->version + 1) : 1;
            $record->save();

            $record->details()->delete();
            foreach ($details as $code => $values) {
                $record->details()->create([
                    'factor_code' => (int) $code,
                    'original_amount' => $values['original_amount'] ?? null,
                    'factor_value' => $values['factor_value'],
                ]);
            }

            $record->load('details');
            $this->audit($user, $record, $before === null ? 'create' : 'update', $source, $before, $this->snapshot($record), $batch);

            return $record;
        }, 3);
    }

    public function delete(User $user, CalificacionLocal $record, ?int $expectedVersion = null): void
    {
        DB::transaction(function () use ($user, $record, $expectedVersion) {
            $record = CalificacionLocal::query()->where('corridor_id', $user->corridor_id)->lockForUpdate()->with('details')->findOrFail($record->id);
            if ($expectedVersion !== null && (int) $record->version !== $expectedVersion) {
                throw ValidationException::withMessages(['version' => 'El registro cambió desde que lo abriste. Recarga antes de eliminar.']);
            }
            $snapshot = $this->snapshot($record);
            $this->audit($user, $record, 'delete', $record->input_source, $snapshot, null, null);
            $record->delete();
        }, 3);
    }

    private function audit(User $user, CalificacionLocal $record, string $action, string $source, ?array $before, ?array $after, ?ImportBatch $batch): void
    {
        AuditEvent::create([
            'corridor_id' => $user->corridor_id,
            'user_id' => $user->id,
            'import_batch_id' => $batch?->id,
            'action' => $action,
            'entity_type' => 'calificacion_local',
            'entity_id' => $record->id,
            'source' => $source,
            'before_data' => $before,
            'after_data' => $after,
            'ip_address' => request()->ip(),
        ]);
    }

    private function snapshot(CalificacionLocal $record): array
    {
        return $record->only(['id', 'exercise', 'market', 'instrument', 'event_sequence', 'society_type', 'payment_date', 'dividend_number', 'historical_value', 'description', 'isfut', 'update_factor', 'capture_mode', 'input_source', 'rule_version', 'version']) + [
            'details' => $record->details->map(fn ($detail) => $detail->only(['factor_code', 'original_amount', 'factor_value']))->values()->all(),
        ];
    }
}
