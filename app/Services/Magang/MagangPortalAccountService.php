<?php

namespace App\Services\Magang;

use App\DTOs\Magang\MagangPortalAccountData;
use App\Events\User\UserCreated;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Role;
use App\Models\User;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Services\User\UserService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Akun portal per permohonan magang (surat masuk). Satu akun dapat memegang beberapa permohonan
 * dari institusi yang sama; kredensial dikirim melalui template email USER_CREATED.
 */
class MagangPortalAccountService extends BaseService
{
    use RunsAfterCommit;

    public function __construct(
        protected UserService $userService,
    ) {}

    public function link(string $suratMasukId, MagangPortalAccountData $data): MagangSuratMasuk
    {
        return $this->transaction(function () use ($suratMasukId, $data) {
            $surat = MagangSuratMasuk::query()->lockForUpdate()->findOrFail($suratMasukId);

            if ($surat->portal_user_id !== null) {
                throw ValidationException::withMessages(['email' => 'Permohonan ini sudah memiliki akun portal.']);
            }

            $user = User::withTrashed()->where('email', $data->email)->first();

            if ($user) {
                if ($user->trashed() || ! $user->isMagangPortalUser()) {
                    throw ValidationException::withMessages([
                        'email' => 'Email sudah digunakan oleh akun lain di sistem. Gunakan email berbeda.',
                    ]);
                }
            } else {
                $password = Str::password(12);
                $user = User::query()->create([
                    'name' => $data->name,
                    'username' => $this->uniqueUsername($data->email),
                    'email' => $data->email,
                    'phone' => $data->phone,
                    'password' => $password,
                    'is_active' => true,
                    'email_notifications' => true,
                    'activated_at' => now(),
                    'email_verified_at' => now(),
                ]);
                $user->assignRole($this->portalRole());

                $created = $user;
                $this->afterCommit(fn () => event(new UserCreated($created, $password)));
            }

            $surat->update(['portal_user_id' => $user->id]);

            return $surat;
        }, 'Akun portal magang dihubungkan', ['surat_masuk_id' => $suratMasukId]);
    }

    /**
     * Kirim ulang akses: password baru dibuat dan dikirim melalui email reset password.
     */
    public function resendAccess(string $suratMasukId): User
    {
        $surat = MagangSuratMasuk::query()->with('portalUser')->findOrFail($suratMasukId);

        if (! $surat->portalUser) {
            throw ValidationException::withMessages(['email' => 'Permohonan ini belum memiliki akun portal.']);
        }

        return $this->userService->resetPassword((string) $surat->portalUser->id);
    }

    public function unlink(string $suratMasukId): MagangSuratMasuk
    {
        return $this->transaction(function () use ($suratMasukId) {
            $surat = MagangSuratMasuk::query()->lockForUpdate()->findOrFail($suratMasukId);
            $surat->update(['portal_user_id' => null]);

            return $surat;
        }, 'Akun portal magang dilepas', ['surat_masuk_id' => $suratMasukId]);
    }

    /**
     * Permohonan milik akun portal beserta peserta dan tagihan aktifnya.
     *
     * @return Collection<int, MagangSuratMasuk>
     */
    public function permohonanFor(User $user): Collection
    {
        return MagangSuratMasuk::query()
            ->where('portal_user_id', $user->id)
            ->with(['campus', 'peserta' => fn ($query) => $query->orderBy('full_name'), 'peserta.tagihanAktif'])
            ->orderByDesc('received_date')
            ->get();
    }

    protected function portalRole(): Role
    {
        return Role::query()->firstOrCreate(
            ['name' => User::MAGANG_PORTAL_ROLE, 'guard_name' => 'web'],
            ['label' => User::MAGANG_PORTAL_ROLE, 'is_active' => true],
        );
    }

    protected function uniqueUsername(string $email): string
    {
        $base = Str::of(Str::before($email, '@'))->lower()->replaceMatches('/[^a-z0-9._-]/', '')->limit(30, '')->value() ?: 'magang';
        $username = $base;
        $suffix = 1;

        while (User::withTrashed()->where('username', $username)->exists()) {
            $username = $base.$suffix++;
        }

        return $username;
    }
}
