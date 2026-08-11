<?php

namespace App\Services\Auth;

use App\Models\LoginLog;
use App\Models\User;
use App\Repositories\LoginLogRepository;
use App\Services\Concerns\BaseService;
use App\Support\Enums\LoginLogStatus;
use App\Support\UserAgentParser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoginLogService extends BaseService
{
    public function __construct(
        protected LoginLogRepository $repository,
    ) {}

    public function recordSuccess(User $user, Request $request): LoginLog
    {
        $parsed = UserAgentParser::parse($request->userAgent());

        return $this->repository->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'logged_in_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'browser' => $parsed['browser'],
            'platform' => $parsed['platform'],
            'device' => $parsed['device'],
            'status' => LoginLogStatus::Success,
        ]);
    }

    public function recordFailed(?User $user, string $identifier, Request $request, ?string $notes = null): LoginLog
    {
        $parsed = UserAgentParser::parse($request->userAgent());

        return $this->repository->create([
            'user_id' => $user?->id,
            'name' => $user?->name,
            'username' => $user?->username ?? (str_contains($identifier, '@') ? null : $identifier),
            'email' => $user?->email ?? (str_contains($identifier, '@') ? $identifier : null),
            'logged_in_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'browser' => $parsed['browser'],
            'platform' => $parsed['platform'],
            'device' => $parsed['device'],
            'status' => LoginLogStatus::Failed,
            'notes' => $notes,
        ]);
    }

    public function recordLogout(User $user, Request $request): LoginLog
    {
        return DB::transaction(function () use ($user, $request) {
            $latest = LoginLog::query()
                ->where('user_id', $user->id)
                ->where('status', LoginLogStatus::Success)
                ->whereNull('logged_out_at')
                ->latest('logged_in_at')
                ->first();

            if ($latest) {
                $latest->update([
                    'logged_out_at' => now(),
                    'status' => LoginLogStatus::LoggedOut,
                ]);

                return $latest->refresh();
            }

            $parsed = UserAgentParser::parse($request->userAgent());

            return $this->repository->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'logged_in_at' => now(),
                'logged_out_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'browser' => $parsed['browser'],
                'platform' => $parsed['platform'],
                'device' => $parsed['device'],
                'status' => LoginLogStatus::LoggedOut,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        $params['with'] = ['user'];

        return $this->repository->paginateFiltered($params);
    }
}
