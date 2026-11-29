<?php

namespace Tests\Feature;

use App\Models\Corridor;
use App\Models\Role;
use App\Models\User;
use App\Services\QualificationWriter;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesNuamFixtures;
use Tests\TestCase;

class QualificationWriterAtomicityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesNuamFixtures;

    #[Test]
    public function a_failure_while_writing_audit_rolls_back_the_record_and_its_details(): void
    {
        $this->seedFactorCatalogue();
        $corridor = Corridor::create(['name' => 'Corredora Rollback']);
        $role = Role::firstOrCreate(['slug' => 'operator'], ['name' => 'Operador']);
        $this->grantRolePermissions($role);
        $user = User::create([
            'name' => 'Operador Rollback',
            'email' => 'rollback@example.test',
            'password' => Hash::make('StrongPassword-123!'),
            'corridor_id' => $corridor->id,
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $failAuditInsert = true;
        DB::listen(function (QueryExecuted $query) use (&$failAuditInsert): void {
            if ($failAuditInsert && str_contains(strtolower($query->sql), 'audit_events')) {
                $failAuditInsert = false;
                throw new \RuntimeException('Fallo forzado de auditoría para comprobar rollback.');
            }
        });

        try {
            app(QualificationWriter::class)->save($user, [
                'exercise' => 2026,
                'market' => 'DEM',
                'instrument' => 'Prueba Rollback',
                'instrument_key' => 'prueba rollback',
                'event_sequence' => '10001',
                'society_type' => 'A',
                'payment_date' => '2026-10-19',
                'dividend_number' => 1,
                'historical_value' => '1000.00',
                'description' => 'Fallo controlado de auditoría',
                'isfut' => false,
                'update_factor' => '1.00000000',
            ], [
                8 => ['original_amount' => '1000.00', 'factor_value' => '1.00000000'],
            ], 'factor', 'manual');
            $this->fail('Se esperaba el fallo de auditoría para ejercitar el rollback.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Fallo forzado de auditoría para comprobar rollback.', $exception->getMessage());
        }

        $this->assertDatabaseCount('calificaciones_locales', 0);
        $this->assertDatabaseCount('calificacion_detalles', 0);
        $this->assertDatabaseCount('audit_events', 0);
    }
}
