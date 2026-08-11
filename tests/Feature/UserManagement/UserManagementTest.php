<?php

namespace Tests\Feature\UserManagement;

use App\Livewire\Auth\Login;
use App\Livewire\Roles\AccessMatrix as RolesAccessMatrix;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use App\Support\Enums\LoginLogStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_for_guest(): void
    {
        Auth::logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSeeLivewire(Login::class)
            ->assertSee('Masuk ke Sistem');
    }

    public function test_login_succeeds_with_valid_credentials(): void
    {
        Auth::logout();

        Livewire::test(Login::class)
            ->set('identifier', 'superadmin')
            ->set('password', 'Password123!')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        Auth::logout();

        Livewire::test(Login::class)
            ->set('identifier', 'superadmin')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['identifier']);

        $this->assertGuest();
    }

    public function test_login_records_success_log(): void
    {
        Auth::logout();

        Livewire::test(Login::class)
            ->set('identifier', 'superadmin')
            ->set('password', 'Password123!')
            ->call('login');

        $this->assertDatabaseHas('login_logs', [
            'username' => 'superadmin',
            'status' => LoginLogStatus::Success->value,
        ]);
    }

    public function test_users_index_renders(): void
    {
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSeeLivewire(UsersIndex::class)
            ->assertSee('Pengguna');
    }

    public function test_can_create_user_via_livewire(): void
    {
        $role = Role::query()->where('name', 'Admin Diklat')->first();
        $this->assertNotNull($role);

        Livewire::test(UsersIndex::class)
            ->call('openCreate')
            ->set('name', 'Petugas Baru')
            ->set('username', 'petugasbaru')
            ->set('email', 'petugasbaru@rsuddaya.go.id')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('role_ids', [$role->id])
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('username', 'petugasbaru')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('Admin Diklat'));
    }

    public function test_role_access_matrix_syncs_permissions(): void
    {
        $role = Role::query()->where('name', 'Admin Diklat')->first();
        $this->assertNotNull($role);

        $permission = $role->permissions()->first();
        $this->assertNotNull($permission);

        $role->syncPermissions([]);

        Livewire::test(RolesAccessMatrix::class)
            ->set('roleId', (string) $role->id)
            ->call('togglePermission', (int) $permission->id);

        $this->assertTrue($role->fresh()->hasPermissionTo($permission->name));
    }

    public function test_authenticated_user_redirected_from_login(): void
    {
        $this->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_guest_redirected_to_login_from_dashboard(): void
    {
        Auth::logout();

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
