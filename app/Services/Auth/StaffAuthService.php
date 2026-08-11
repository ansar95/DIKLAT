<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Concerns\BaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffAuthService extends BaseService
{
    public function __construct(
        protected UserRepository $userRepository,
        protected LoginLogService $loginLogService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function attemptLogin(string $identifier, string $password, bool $remember = false, ?Request $request = null): User
    {
        $request ??= request();
        $user = $this->userRepository->findForLogin($identifier);

        if (! $user || ! Hash::check($password, $user->password)) {
            $this->loginLogService->recordFailed($user, $identifier, $request, 'Kredensial tidak valid.');

            throw ValidationException::withMessages([
                'identifier' => ['Username/email atau password salah.'],
            ]);
        }

        if (! $user->is_active) {
            $this->loginLogService->recordFailed($user, $identifier, $request, 'Akun tidak aktif.');

            throw ValidationException::withMessages([
                'identifier' => ['Akun Anda tidak aktif. Hubungi administrator.'],
            ]);
        }

        Auth::login($user, $remember);
        $this->loginLogService->recordSuccess($user, $request);

        return $user;
    }

    public function logout(?Request $request = null): void
    {
        $request ??= request();
        $user = Auth::user();

        if ($user instanceof User) {
            $this->loginLogService->recordLogout($user, $request);
        }

        Auth::logout();
    }
}
