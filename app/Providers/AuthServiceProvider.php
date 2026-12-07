<?php

namespace App\Providers;

use App\Models\ActivityCompletion;
use App\Models\IssuedLetter;
use App\Models\LoginLog;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangOrientasi;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Magang\MagangSuratSelesai;
use App\Models\Magang\MagangTagihan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\ActivityCompletionPolicy;
use App\Policies\LetterPolicy;
use App\Policies\LoginLogPolicy;
use App\Policies\MagangLembarPemantauanPolicy;
use App\Policies\MagangOrientasiPolicy;
use App\Policies\MagangPenempatanPolicy;
use App\Policies\MagangPenilaianAkhirPolicy;
use App\Policies\MagangPesertaPolicy;
use App\Policies\MagangSeminarJadwalPolicy;
use App\Policies\MagangSeminarPengajuanPolicy;
use App\Policies\MagangSuratMasukPolicy;
use App\Policies\MagangSuratSelesaiPolicy;
use App\Policies\MagangTagihanPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Support\Enums\PermissionOverrideType;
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
        ActivityCompletion::class => ActivityCompletionPolicy::class,
        MagangSuratMasuk::class => MagangSuratMasukPolicy::class,
        MagangPeserta::class => MagangPesertaPolicy::class,
        MagangTagihan::class => MagangTagihanPolicy::class,
        MagangOrientasi::class => MagangOrientasiPolicy::class,
        MagangPenempatan::class => MagangPenempatanPolicy::class,
        MagangLembarPemantauan::class => MagangLembarPemantauanPolicy::class,
        MagangPenilaianAkhir::class => MagangPenilaianAkhirPolicy::class,
        MagangSeminarPengajuan::class => MagangSeminarPengajuanPolicy::class,
        MagangSeminarJadwal::class => MagangSeminarJadwalPolicy::class,
        MagangSuratSelesai::class => MagangSuratSelesaiPolicy::class,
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
                    return $override->type === PermissionOverrideType::Allow;
                }
            }

            return null;
        });
    }
}
