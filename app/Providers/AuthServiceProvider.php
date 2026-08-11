<?php

namespace App\Providers;

use App\Models\IssuedLetter;
use App\Models\LoginLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\LetterPolicy;
use App\Policies\LoginLogPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Permission::class => PermissionPolicy::class,
        LoginLog::class => LoginLogPolicy::class,
        IssuedLetter::class => LetterPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('reports.view', fn (User $user) => $user->hasEffectivePermission('reports.view'));
        Gate::define('reports.export', fn (User $user) => $user->hasEffectivePermission('reports.export'));
        Gate::define('reports.print', fn (User $user) => $user->hasEffectivePermission('reports.print'));
        Gate::define('settings.view', fn (User $user) => $user->hasEffectivePermission('settings.view'));
        Gate::define('settings.update', fn (User $user) => $user->hasEffectivePermission('settings.update'));

        Gate::before(function (?User $user, string $ability) {
            if (! $user instanceof User) {
                return null;
            }

            if ($user->isSuperAdmin()) {
                return true;
            }

            // Override deny/allow pengguna diprioritaskan sebelum Role Permission.
            if (str_contains($ability, '.')) {
                $override = $user->permissionOverrides()
                    ->whereHas('permission', fn ($query) => $query->where('name', $ability))
                    ->first();

                if ($override) {
                    return $override->type === \App\Support\Enums\PermissionOverrideType::Allow;
                }
            }

            return null;
        });
    }
}
