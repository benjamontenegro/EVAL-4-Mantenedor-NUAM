<?php

namespace Tests\Feature;

use App\Models\Corridor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesNuamFixtures;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;
    use CreatesNuamFixtures;

    private function userInRole(Corridor $corridor, string $role, string $email): User
    {
        $roleRecord = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role)]);
        $this->grantRolePermissions($roleRecord);

        return User::create([
            'name' => ucfirst($role).' Demo',
            'email' => $email,
            'password' => Hash::make('StrongPassword-123!'),
            'corridor_id' => $corridor->id,
            'role_id' => $roleRecord->id,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function administrator_can_open_user_pages_and_create_a_limited_account(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Usuarios']);
        $admin = $this->userInRole($corridor, 'admin', 'admin-usuarios@example.test');
        $viewer = Role::firstOrCreate(['slug' => 'viewer'], ['name' => 'Consulta']);
        $this->grantRolePermissions($viewer);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Usuarios del corredor')
            ->assertSee('admin-usuarios@example.test');
        $createPage = $this->actingAs($admin)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Crear usuario')
            ->assertSee('Consulta');
        $this->assertStringNotContainsString('value="'.$admin->role_id.'"', $createPage->getContent());

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Cuenta de prueba',
            'email' => 'cuenta-prueba@example.test',
            'role_id' => $viewer->id,
            'password' => 'Password-Largo-123!',
            'password_confirmation' => 'Password-Largo-123!',
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'cuenta-prueba@example.test')->firstOrFail();
        $this->assertSame($corridor->id, $created->corridor_id);
        $this->assertTrue(Hash::check('Password-Largo-123!', $created->password));
    }

    #[Test]
    public function administrator_can_deactivate_another_user_in_the_same_corridor(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Estado']);
        $admin = $this->userInRole($corridor, 'admin', 'admin-estado@example.test');
        $viewer = $this->userInRole($corridor, 'viewer', 'consulta-estado@example.test');
        DB::table('sessions')->insert(['id' => 'session-consulta-estado', 'user_id' => $viewer->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => 'a:0:{}', 'last_activity' => now()->timestamp]);

        $this->actingAs($admin)->patch(route('users.toggle', $viewer->id))
            ->assertRedirect();

        $this->assertFalse($viewer->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'session-consulta-estado']);
    }

    #[Test]
    public function an_inactive_users_existing_session_is_redirected_to_login(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Sesiones']);
        $viewer = $this->userInRole($corridor, 'viewer', 'consulta-desactivada@example.test');
        $viewer->update(['is_active' => false]);

        $this->actingAs($viewer)->get(route('calificaciones.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
        $this->assertGuest();
    }

    #[Test]
    public function administrator_cannot_assign_an_administrator_role_through_a_direct_request(): void
    {
        $corridor = Corridor::create(['name' => 'Corredora Roles']);
        $admin = $this->userInRole($corridor, 'admin', 'admin-roles@example.test');
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $this->actingAs($admin)->from(route('users.create'))->post(route('users.store'), [
            'name' => 'Administrador no permitido',
            'email' => 'nuevo-admin@example.test',
            'role_id' => $adminRole->id,
            'password' => 'Password-Largo-123!',
            'password_confirmation' => 'Password-Largo-123!',
        ])->assertRedirect(route('users.create'))->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'nuevo-admin@example.test']);
    }

    #[Test]
    public function unauthenticated_visitors_cannot_open_user_management_pages(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('users.create'))->assertRedirect(route('login'));
    }
}
