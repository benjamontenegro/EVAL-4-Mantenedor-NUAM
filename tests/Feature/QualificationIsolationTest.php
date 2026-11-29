<?php

namespace Tests\Feature;

use App\Models\CalificacionLocal;
use App\Models\CalificacionBolsa;
use App\Models\AuditEvent;
use App\Models\Corridor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\CreatesNuamFixtures;

class QualificationIsolationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesNuamFixtures;

    private function userIn(Corridor $corridor, string $role = 'operator', string $email = 'user@example.test'): User
    {
        $this->seedFactorCatalogue();
        $roleRecord = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role)]);
        $this->grantRolePermissions($roleRecord);
        return User::create(['name' => 'Usuario Demo', 'email' => $email, 'password' => Hash::make('StrongPassword-123!'), 'corridor_id' => $corridor->id, 'role_id' => $roleRecord->id, 'is_active' => true]);
    }

    private function qualification(Corridor $corridor, string $instrument): CalificacionLocal
    {
        $record = new CalificacionLocal();
        $record->corridor_id = $corridor->id;
        $record->version = 1;
        $record->fill(['exercise' => 2026, 'market' => 'DEM', 'instrument' => $instrument, 'instrument_key' => mb_strtolower($instrument), 'event_sequence' => '10001', 'payment_date' => '2026-10-19', 'capture_mode' => 'factor', 'input_source' => 'manual', 'rule_version' => 'calc-1']);
        $record->save();
        return $record;
    }

    #[Test]
    public function users_only_see_records_from_their_corridor(): void
    {
        $north = Corridor::create(['name' => 'Corredora Norte']);
        $south = Corridor::create(['name' => 'Corredora Sur']);
        $user = $this->userIn($north);
        $this->qualification($north, 'Visible Norte');
        $other = $this->qualification($south, 'Privado Sur');

        $this->actingAs($user)->get(route('calificaciones.index'))->assertOk()->assertSee('Visible Norte')->assertDontSee('Privado Sur');
        $this->actingAs($user)->get(route('calificaciones.show', $other->id))->assertNotFound();
    }

    #[Test]
    public function viewer_cannot_open_write_screens_or_submit_a_write(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Consulta']);
        $viewer = $this->userIn($corridor, 'viewer');
        $this->actingAs($viewer)->get(route('calificaciones.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('calificaciones.store'), [])->assertForbidden();
    }

    #[Test]
    public function search_filters_market_origin_and_exercise_and_the_clear_link_restores_all_rows(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Filtros']);
        $operator = $this->userIn($corridor);
        $this->qualification($corridor, 'Registro local DEM');
        CalificacionBolsa::create([
            'exercise' => 2026,
            'market' => 'DEM',
            'instrument' => 'Referencia Bolsa DEM',
            'instrument_key' => 'referencia bolsa dem',
            'event_sequence' => '10002',
            'payment_date' => '2026-10-19',
            'description' => 'Referencia visible con filtro',
        ]);
        CalificacionBolsa::create([
            'exercise' => 2025,
            'market' => 'ABC',
            'instrument' => 'Referencia fuera de filtro',
            'instrument_key' => 'referencia fuera de filtro',
            'event_sequence' => '10003',
            'payment_date' => '2025-10-19',
            'description' => 'No debe aparecer con filtros',
        ]);

        $local = $this->actingAs($operator)->get(route('calificaciones.index', ['market' => 'DEM', 'origin' => 'Local', 'exercise' => '2026']));
        $local->assertOk()->assertSee('Registro local DEM')->assertDontSee('Referencia Bolsa DEM')->assertDontSee('Referencia fuera de filtro');

        $bolsa = $this->actingAs($operator)->get(route('calificaciones.index', ['market' => 'DEM', 'origin' => 'Bolsa', 'exercise' => '2026']));
        $bolsa->assertOk()->assertSee('Referencia Bolsa DEM')->assertDontSee('Registro local DEM')->assertDontSee('Referencia fuera de filtro');

        $cleared = $this->actingAs($operator)->get(route('calificaciones.index'));
        $cleared->assertOk()->assertSee('Registro local DEM')->assertSee('Referencia Bolsa DEM')->assertSee('Referencia fuera de filtro');
        $cleared->assertSee(route('calificaciones.index'), false);
    }

    #[Test]
    public function manual_save_creates_audit_data_in_the_same_corridor(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Operadora']);
        $operator = $this->userIn($corridor);
        $this->actingAs($operator)->post(route('calificaciones.store'), [
            'capture_mode' => 'factor',
            'qualification' => ['exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento A', 'event_sequence' => '10001', 'society_type' => 'a', 'payment_date' => '19-10-2026', 'dividend_number' => '', 'historical_value' => '1000.00', 'description' => '<script>alert(1)</script>', 'isfut' => '0', 'update_factor' => '1'],
            'details' => [8 => ['factor_value' => '0.5'], 9 => ['factor_value' => '0.5']],
        ])->assertRedirect();

        $record = CalificacionLocal::firstOrFail();
        $this->assertSame($corridor->id, $record->corridor_id);
        $this->assertDatabaseHas('audit_events', ['corridor_id' => $corridor->id, 'user_id' => $operator->id, 'action' => 'create', 'entity_id' => $record->id]);
        $this->assertDatabaseHas('calificaciones_locales', ['id' => $record->id, 'society_type' => 'A', 'dividend_number' => 0]);
        $this->assertDatabaseHas('audit_events', ['entity_id' => $record->id]);
        $record->refresh();
        $this->assertSame('10001', $record->event_sequence);
        $escaped = e('<script>alert(1)</script>');
        $this->actingAs($operator)->get(route('calificaciones.show', $record->id))->assertSee($escaped, false)->assertDontSee('<script>alert(1)</script>', false);
    }

    #[Test]
    public function sql_like_instrument_input_is_saved_as_literal_text(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora SQL']);
        $operator = $this->userIn($corridor);
        $payload = "Prueba'); DROP TABLE users;--";

        $this->actingAs($operator)->post(route('calificaciones.store'), [
            'capture_mode' => 'factor',
            'qualification' => [
                'exercise' => '2026',
                'market' => 'DEM',
                'instrument' => $payload,
                'event_sequence' => '10001',
                'society_type' => 'A',
                'payment_date' => '19-10-2026',
                'dividend_number' => '0',
                'historical_value' => '1000',
                'description' => 'Entrada literal de seguridad',
                'isfut' => '0',
                'update_factor' => '1',
            ],
            'details' => [8 => ['factor_value' => '0.5'], 9 => ['factor_value' => '0.5']],
        ])->assertRedirect();

        $this->assertDatabaseHas('calificaciones_locales', ['instrument' => $payload]);
        $this->assertDatabaseHas('users', ['id' => $operator->id]);
    }

    #[Test]
    public function amount_mode_rejects_tampered_factors_that_do_not_match_server_recalculation(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Recalculo']);
        $operator = $this->userIn($corridor);

        $this->actingAs($operator)->post(route('calificaciones.store'), [
            'capture_mode' => 'amount',
            'qualification' => ['exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento Recalculado', 'event_sequence' => '10001', 'society_type' => 'A', 'payment_date' => '19-10-2026', 'dividend_number' => '0', 'historical_value' => '1000', 'description' => 'Prueba de manipulación', 'isfut' => '0', 'update_factor' => '1'],
            'amounts' => [8 => '100.00', 9 => '100.00'],
            'details' => [
                8 => ['original_amount' => '100.00', 'factor_value' => '0.90000000'],
                9 => ['original_amount' => '100.00', 'factor_value' => '0.10000000'],
            ],
        ])->assertSessionHasErrors('details');

        $this->assertDatabaseMissing('calificaciones_locales', ['instrument_key' => 'instrumento recalculado']);
    }

    #[Test]
    public function amount_mode_stores_factors_recalculated_from_the_submitted_amounts(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Recalculo Correcto']);
        $operator = $this->userIn($corridor);

        $this->actingAs($operator)->post(route('calificaciones.store'), [
            'capture_mode' => 'amount',
            'qualification' => ['exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento Correcto', 'event_sequence' => '10001', 'society_type' => 'A', 'payment_date' => '19-10-2026', 'dividend_number' => '0', 'historical_value' => '1000', 'description' => 'Prueba de recálculo', 'isfut' => '0', 'update_factor' => '1'],
            'amounts' => [8 => '600.00', 9 => '400.00'],
            'details' => [
                8 => ['original_amount' => '999.00', 'factor_value' => '0.60000000'],
                9 => ['original_amount' => '1.00', 'factor_value' => '0.40000000'],
            ],
        ])->assertRedirect();

        $record = CalificacionLocal::where('instrument_key', 'instrumento correcto')->with('details')->firstOrFail();
        $this->assertSame('600.00', $record->details->firstWhere('factor_code', 8)->original_amount);
        $this->assertSame('0.60000000', $record->details->firstWhere('factor_code', 8)->factor_value);
    }

    #[Test]
    public function local_data_takes_priority_and_deleting_it_reveals_the_read_only_bolsa_reference(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Mixta']);
        $operator = $this->userIn($corridor);
        $local = $this->qualification($corridor, 'Instrumento común');
        CalificacionBolsa::create(['exercise' => 2026, 'market' => 'DEM', 'instrument' => 'Instrumento común', 'instrument_key' => 'instrumento común', 'event_sequence' => '10001', 'payment_date' => '2026-10-19', 'description' => 'Referencia Bolsa', 'reference_batch' => 'DEMO-1']);

        $index = $this->actingAs($operator)->get(route('calificaciones.index'))->assertOk()->assertSee('Instrumento común');
        $this->assertSame(1, substr_count($index->getContent(), 'Instrumento común'));

        $this->actingAs($operator)->delete(route('calificaciones.destroy', $local->id), ['version' => 1])->assertRedirect(route('calificaciones.index'));
        $this->actingAs($operator)->get(route('calificaciones.index'))->assertOk()->assertSee('Referencia Bolsa')->assertSee('Bolsa');
        $this->assertDatabaseHas('audit_events', ['action' => 'delete', 'entity_id' => $local->id]);
    }

    #[Test]
    public function a_second_user_cannot_overwrite_a_record_after_editing_an_old_version(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Versionada']);
        $operator = $this->userIn($corridor);
        $secondOperator = $this->userIn($corridor, 'operator', 'segundo@example.test');
        $this->actingAs($operator)->post(route('calificaciones.store'), [
            'capture_mode' => 'factor',
            'qualification' => ['exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento Versionado', 'event_sequence' => '10001', 'society_type' => 'A', 'payment_date' => '19-10-2026', 'dividend_number' => '', 'historical_value' => '1000', 'description' => 'Versión inicial', 'isfut' => '0', 'update_factor' => '1'],
            'details' => [8 => ['factor_value' => '0.5'], 9 => ['factor_value' => '0.5']],
        ])->assertRedirect();
        $record = CalificacionLocal::where('instrument_key', 'instrumento versionado')->firstOrFail();

        $this->actingAs($operator)->post(route('calificaciones.store'), [
            'capture_mode' => 'factor', 'record_id' => $record->id, 'expected_version' => 1,
            'qualification' => ['exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento Versionado', 'event_sequence' => '10001', 'society_type' => 'A', 'payment_date' => '19-10-2026', 'dividend_number' => '', 'historical_value' => '1000', 'description' => 'Primera edición', 'isfut' => '0', 'update_factor' => '1'],
            'details' => [8 => ['factor_value' => '0.6'], 9 => ['factor_value' => '0.4']],
        ])->assertRedirect();

        $this->actingAs($secondOperator)->from(route('calificaciones.edit', $record->id))->post(route('calificaciones.store'), [
            'capture_mode' => 'factor', 'record_id' => $record->id, 'expected_version' => 1,
            'qualification' => ['exercise' => '2026', 'market' => 'DEM', 'instrument' => 'Instrumento Versionado', 'event_sequence' => '10001', 'society_type' => 'A', 'payment_date' => '19-10-2026', 'dividend_number' => '', 'historical_value' => '1000', 'description' => 'Edición desactualizada', 'isfut' => '0', 'update_factor' => '1'],
            'details' => [8 => ['factor_value' => '0.7'], 9 => ['factor_value' => '0.3']],
        ])->assertRedirect(route('calificaciones.edit', $record->id))->assertSessionHasErrors('version');

        $record->refresh();
        $this->assertSame(2, $record->version);
        $this->assertSame('Primera edición', $record->description);
        $this->assertSame(2, AuditEvent::where('entity_id', $record->id)->count());
    }
}
