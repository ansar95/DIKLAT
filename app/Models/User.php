<?php

namespace App\Models;

use App\Models\Magang\MagangSuratMasuk;
use App\Support\Enums\PermissionOverrideType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    public const MAGANG_PORTAL_ROLE = 'Pemohon Magang';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'avatar_path',
        'is_active',
        'work_unit',
        'position',
        'email_notifications',
        'activated_at',
        'email_verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_notifications' => 'boolean',
        ];
    }

    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class);
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function permissionOverrides(): HasMany
    {
        return $this->hasMany(UserPermissionOverride::class);
    }

    public function hasEffectivePermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $override = $this->permissionOverrides()
            ->whereHas('permission', fn ($query) => $query->where('name', $permission))
            ->first();

        if ($override) {
            return $override->type === PermissionOverrideType::Allow;
        }

        // Gunakan hasPermissionTo (Spatie), bukan can(), agar tidak rekursi via Gate::before.
        return $this->hasPermissionTo($permission);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isPemohon(): bool
    {
        return $this->hasRole('Pemohon');
    }

    /**
     * Akun portal permohonan magang (satu akun per surat masuk/institusi).
     */
    public function isMagangPortalUser(): bool
    {
        return $this->hasRole(self::MAGANG_PORTAL_ROLE);
    }

    public function magangPermohonan(): HasMany
    {
        return $this->hasMany(MagangSuratMasuk::class, 'portal_user_id');
    }

    public function avatarUrl(): ?string
    {
        $path = $this->attributes['avatar_path'] ?? null;

        if (blank($path)) {
            return null;
        }

        return '/storage/'.ltrim($path, '/');
    }

    public function displayName(): string
    {
        return $this->name ?: ($this->username ?? $this->email);
    }

    public static function findForLogin(string $identifier): ?self
    {
        return static::query()
            ->where(function ($query) use ($identifier): void {
                $query->where('email', $identifier)
                    ->orWhere('username', $identifier);
            })
            ->first();
    }
}
