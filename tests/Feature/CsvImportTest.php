<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\CalificacionLocal;
use App\Models\Corridor;
use App\Models\ImportBatch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\CreatesNuamFixtures;

class CsvImportTest extends TestCase
{
    use RefreshDatabase;
    use CreatesNuamFixtures;

    private function operator(): User
    {
        $this->seedFactorCatalogue();
        $corridor = Corridor::create(['name' => 'Corredora CSV']);
        $role = Role::create(['slug' => 'operator', 'name' => 'Operador']);
        $this->grantRolePermissions($role);
        return User::create(['name' => 'Operador CSV', 'email' => 'csv@example.test', 'password' => Hash::make('StrongPassword-123!'), 'corridor_id' => $corridor->id, 'role_id' => $role->id, 'is_active' => true]);
    }

    private function csvRow(string $instrument, string $amount8 = '1000', string $amount9 = '1000', string $sequence = '10001'): string
    {
        $meta = ['2026', 'DEM', $instrument, $sequence, '19-10-2026', '1', 'A', '1000', 'Carga de prueba', 'no', '1'];
        return implode(';', array_merge($meta, [$amount8, $amount9], array_fill(0, 24, '')));
    }

    private function header(): string
    {
        $columns = ['ejercicio','mercado','instrumento','secuencia_evento','fecha_pago','numero_dividendo','tipo_sociedad','valor_historico','descripcion','isfut','factor_actualizacion'];
        foreach (\App\Services\FactorCalculator::AMOUNT_FORMULA_CODES as $code) $columns[] = 'monto_'.str_pad((string)$code,2,'0',STR_PAD_LEFT);
        return implode(';', $columns);
    }

    #[Test]
    public function it_previews_and_confirms_a_whole_valid_batch(): void
    {
        Storage::fake('local');
        $user = $this->operator();
        $file = UploadedFile::fake()->createWithContent('valid.csv', $this->header()."\n".$this->csvRow('Instrumento CSV'));
        $response = $this->actingAs($user)->post(route('imports.upload'), ['load_type' => 'amount', 'file' => $file])->assertOk()->assertSee('Todas las filas pasaron');
        $batch = ImportBatch::firstOrFail();
        $this->actingAs($user)->post(route('imports.confirm', $batch->id))->assertRedirect(route('imports.show', $batch->id));
        $this->assertSame('imported', $batch->fresh()->status);
        $this->assertDatabaseHas('calificaciones_locales', ['corridor_id' => $user->corridor_id, 'instrument_key' => 'instrumento csv', 'input_source' => 'csv_amount']);
        $this->assertDatabaseHas('calificaciones_locales', ['instrument_key' => 'instrumento csv', 'society_type' => 'A', 'dividend_number' => 1]);
        $this->assertSame(1, AuditEvent::where('import_batch_id', $batch->id)->count());
    }

    #[Test]
    public function it_updates_an_existing_business_key_and_audits_the_change(): void
    {
        Storage::fake('local');
        $user = $this->operator();
        $qualification = [
            'exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento no inscrito',
            'event_sequence' => '10001', 'payment_date' => '19-10-2026', 'society_type' => 'A',
            'dividend_number' => '1', 'historical_value' => '1000', 'description' => 'Registro inicial',
            'isfut' => '0', 'update_factor' => '1',
        ];
        $this->actingAs($user)->post(route('calificaciones.store'), [
            'capture_mode' => 'factor',
            'qualification' => $qualification,
            'details' => [8 => ['factor_value' => '0.5'], 9 => ['factor_value' => '0.5']],
        ])->assertRedirect();

        $file = UploadedFile::fake()->createWithContent('update.csv', $this->header()."\n".$this->csvRow('Instrumento no inscrito', '600', '400'));
        $this->actingAs($user)->post(route('imports.upload'), ['load_type' => 'amount', 'file' => $file])->assertOk()->assertSee('Todas las filas pasaron');
        $batch = ImportBatch::firstOrFail();
        $this->actingAs($user)->post(route('imports.confirm', $batch->id))->assertRedirect(route('imports.show', $batch->id));

        $record = CalificacionLocal::where('corridor_id', $user->corridor_id)->where('instrument_key', 'instrumento no inscrito')->sole();
        $this->assertSame('amount', $record->capture_mode);
        $this->assertSame(2, AuditEvent::where('entity_id', $record->id)->count());
        $this->assertDatabaseHas('audit_events', ['import_batch_id' => $batch->id, 'action' => 'update', 'entity_id' => $record->id]);
        $this->assertSame('0.60000000', $record->details()->where('factor_code', 8)->value('factor_value'));
    }

    #[Test]
    public function it_blocks_confirmation_when_any_row_is_invalid(): void
    {
        Storage::fake('local');
        $user = $this->operator();
        $invalid = $this->csvRow('Mala Fecha');
        $cells = explode(';', $invalid); $cells[4] = '31-02-2026';
        $file = UploadedFile::fake()->createWithContent('invalid.csv', $this->header()."\n".implode(';', $cells));
        $this->actingAs($user)->post(route('imports.upload'), ['load_type' => 'amount', 'file' => $file])->assertOk()->assertSee('El lote no se puede confirmar');
        $batch = ImportBatch::firstOrFail();
        $this->actingAs($user)->post(route('imports.confirm', $batch->id))->assertSessionHasErrors('batch');
        $this->assertDatabaseCount('calificaciones_locales', 0);
    }

    #[Test]
    public function it_explains_when_a_factor_template_is_uploaded_as_a_monto_file(): void
    {
        Storage::fake('local');
        $user = $this->operator();
        $columns = ['ejercicio','mercado','instrumento','secuencia_evento','fecha_pago','numero_dividendo','tipo_sociedad','valor_historico','descripcion','isfut','factor_actualizacion'];
        foreach (\App\Services\FactorCalculator::CODES as $code) $columns[] = 'factor_'.str_pad((string) $code, 2, '0', STR_PAD_LEFT);
        $file = UploadedFile::fake()->createWithContent('factor.csv', implode(';', $columns)."\n");

        $this->actingAs($user)->from(route('imports.create'))
            ->post(route('imports.upload'), ['load_type' => 'amount', 'file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertStringContainsString('El archivo contiene columnas de factores', session('errors')->first('file'));
        $this->assertDatabaseCount('import_batches', 0);
    }
}
