<?php

namespace Database\Seeders;

use App\Models\CalificacionBolsa;
use App\Models\Corridor;
use App\Models\FactorCatalogue;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissionMap = [
            'qualification.read' => 'Consultar calificaciones del corredor',
            'qualification.write' => 'Ingresar y modificar datos locales',
            'qualification.delete' => 'Eliminar datos locales',
            'import.write' => 'Previsualizar y confirmar CSV',
            'audit.read' => 'Consultar auditoría del corredor',
            'users.manage' => 'Administrar cuentas del corredor',
        ];
        $permissions = [];
        foreach ($permissionMap as $key => $description) {
            $permissions[$key] = Permission::updateOrCreate(['key' => $key], ['description' => $description]);
        }
        $roles = [];
        foreach (['viewer' => 'Consulta', 'operator' => 'Operador', 'admin' => 'Administrador'] as $slug => $name) {
            $roles[$slug] = Role::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
        $roles['viewer']->permissions()->sync(collect(['qualification.read'])->map(fn ($key) => $permissions[$key]->id)->all());
        $roles['operator']->permissions()->sync(collect(['qualification.read', 'qualification.write', 'qualification.delete', 'import.write'])->map(fn ($key) => $permissions[$key]->id)->all());
        $roles['admin']->permissions()->sync(collect(array_keys($permissions))->map(fn ($key) => $permissions[$key]->id)->all());

        $corridorA = Corridor::updateOrCreate(['name' => 'Corredora Demo Norte'], ['is_active' => true]);
        $corridorB = Corridor::updateOrCreate(['name' => 'Corredora Demo Sur'], ['is_active' => true]);
        $demoUsers = [
            ['Admin Demo', 'admin@nuam.test', $corridorA, 'admin'],
            ['Operador Demo', 'operador@nuam.test', $corridorA, 'operator'],
            ['Consulta Demo', 'consulta@nuam.test', $corridorA, 'viewer'],
            ['Operador Corredora Sur', 'sur@nuam.test', $corridorB, 'operator'],
        ];
        foreach ($demoUsers as [$name, $email, $corridor, $role]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('NuamDemo-2026!'),
                'corridor_id' => $corridor->id,
                'role_id' => $roles[$role]->id,
                'is_active' => true,
            ]);
        }
        $factorNames = [
            8 => 'Con crédito por IDPC generados a contar del 01.01.2017',
            9 => 'Con crédito por IDPC acumulados hasta el 31.12.2016',
            10 => 'Con derecho a crédito por pago de IDPC voluntario',
            11 => 'Sin derecho a crédito',
            12 => 'Rentas provenientes del registro RAP y diferencia inicial de sociedad acogida al ex Art. 14 TER A) LIR',
            13 => 'Otras rentas percibidas sin prioridad en su orden de imputación',
            14 => 'Exceso de distribuciones desproporcionadas (N° 9 Art. 14 A)',
            15 => 'Utilidades afectadas con impuesto sustitutivo al FUT (ISFUT) Ley N° 20.780',
            16 => 'Rentas generadas hasta el 31.12.1983 y/o ISFUT Ley N° 21.210',
            17 => 'Rentas exentas IGC (Art. 11 Ley 18.401), afectas a Impuesto Adicional',
            18 => 'Rentas exentas de IGC y/o Impuesto Adicional',
            19 => 'Ingresos no constitutivos de renta',
            20 => 'No sujetos a restitución generados hasta 31.12.2019, sin derecho a devolución',
            21 => 'No sujetos a restitución generados hasta 31.12.2019, con derecho a devolución',
            22 => 'No sujetos a restitución generados desde 01.01.2020, sin derecho a devolución',
            23 => 'No sujetos a restitución generados desde 01.01.2020, con derecho a devolución',
            24 => 'Asociados a rentas afectas sujetas a restitución, sin derecho a devolución',
            25 => 'Asociados a rentas afectas sujetas a restitución, con derecho a devolución',
            26 => 'Asociados a rentas exentas sujetas a restitución, sin derecho a devolución',
            27 => 'Asociados a rentas exentas sujetas a restitución, con derecho a devolución',
            28 => 'Crédito por IPE',
            29 => 'Asociados a rentas afectas, sin derecho a devolución',
            30 => 'Asociados a rentas afectas, con derecho a devolución',
            31 => 'Asociados a rentas exentas (Art. 11 Ley 18.401), sin derecho a devolución',
            32 => 'Asociados a rentas exentas (Art. 11 Ley 18.401), con derecho a devolución',
            33 => 'Crédito por IPE',
            34 => 'Crédito por impuesto tasa adicional, ex Art. 21 LIR',
            35 => 'Tasa efectiva del crédito del FUT (TEF)',
            36 => 'Tasa efectiva del crédito del FUNT (TEX)',
            37 => 'Devolución de capital Art. 17 N° 7 LIR',
        ];
        for ($code = 8; $code <= 37; $code++) {
            FactorCatalogue::updateOrCreate(['code' => $code], ['name' => $factorNames[$code] ?? ('Código tributario '.$code), 'rule_version' => 'calc-1', 'active' => true]);
        }
        CalificacionBolsa::updateOrCreate(
            ['exercise' => 2026, 'market' => 'DEM', 'instrument_key' => 'instrumento de muestra', 'event_sequence' => '10001'],
            ['instrument' => 'Instrumento de muestra', 'payment_date' => '2026-10-19', 'dividend_number' => 1, 'historical_value' => '1000.00', 'description' => 'Referencia sintética para demostración de solo lectura', 'isfut' => false, 'update_factor' => '1.00000000', 'reference_batch' => 'DEMO-SYNTHETIC']
        );
    }
}
