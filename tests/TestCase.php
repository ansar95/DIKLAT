<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'username' => 'superadmin',
                'email' => 'superadmin@rsuddaya.go.id',
                'is_active' => true,
            ]);

        if (! $admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }

        $this->actingAs($admin);
    }
}
