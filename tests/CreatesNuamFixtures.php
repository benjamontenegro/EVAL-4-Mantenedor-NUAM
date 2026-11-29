<?php

namespace Tests;

use App\Models\FactorCatalogue;
use App\Models\Permission;
use App\Models\Role;

trait CreatesNuamFixtures
{
    protected function seedFactorCatalogue(): void
    {
        for ($code = 8; $code <= 37; $code++) {
            FactorCatalogue::firstOrCreate(['code' => $code], ['name' => 'Código tributario '.$code, 'rule_version' => 'calc-1', 'active' => true]);
        }
    }

    protected function grantRolePermissions(Role $role): void
    {
        $permissionMap = [
            'qualification.read' => 'Consultar calificaciones',
            'qualification.write' => 'Ingresar y modificar calificaciones',
            'qualification.delete' => 'Eliminar calificaciones',
            'import.write' => 'Cargar archivos CSV',
            'audit.read' => 'Consultar auditoría',
            'users.manage' => 'Administrar usuarios',
        ];
        $allowed = match ($role->slug) {
            'viewer' => ['qualification.read'],
            'operator' => ['qualification.read', 'qualification.write', 'qualification.delete', 'import.write'],
            default => array_keys($permissionMap),
        };
        $ids = [];
        foreach ($permissionMap as $key => $description) {
            $ids[$key] = Permission::firstOrCreate(['key' => $key], ['description' => $description])->id;
        }
        $role->permissions()->sync(array_map(fn ($key) => $ids[$key], $allowed));
    }
}
