<?php

namespace App\Services\User;

use App\Mail\TemplatedApplicationMail;
use App\Models\User;
use App\Services\Concerns\BaseService;
use App\Services\Mail\EmailTemplateRenderer;
use Illuminate\Support\Facades\Mail;

class UserMailNotifier extends BaseService
{
    public function __construct(
        protected EmailTemplateRenderer $renderer,
    ) {}

    public function sendUserCreated(User $user, ?string $plainPassword = null): void
    {
        $this->send($user, 'USER_CREATED', [
            'password' => $plainPassword ?? '(gunakan password yang Anda tentukan)',
            'role' => $user->roles->pluck('label')->implode(', ') ?: '-',
        ]);
    }

    public function sendPasswordReset(User $user, string $plainPassword): void
    {
        $this->send($user, 'USER_PASSWORD_RESET', [
            'password' => $plainPassword,
        ]);
    }

    public function sendRoleChanged(User $user, ?string $notes = null): void
    {
        $this->send($user, 'USER_ROLE_CHANGED', [
            'role' => $user->roles->pluck('label')->implode(', ') ?: '-',
            'catatan' => $notes ?? '-',
        ]);
    }

    public function sendDeactivated(User $user, ?string $notes = null): void
    {
        $this->send($user, 'USER_DEACTIVATED', [
            'catatan' => $notes ?? 'Akun Anda telah dinonaktifkan.',
        ]);
    }

    public function sendActivated(User $user, ?string $notes = null): void
    {
        $this->send($user, 'USER_ACTIVATED', [
            'catatan' => $notes ?? 'Akun Anda telah diaktifkan kembali.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function send(User $user, string $code, array $extra = []): void
    {
        if (! $user->email_notifications || blank($user->email)) {
            return;
        }

        $variables = array_merge([
            'nama' => $user->displayName(),
            'email' => $user->email,
            'username' => $user->username ?? '-',
        ], $extra);

        $rendered = $this->renderer->render($code, $variables);

        if (! $rendered) {
            return;
        }

        Mail::to($user->email)->queue(new TemplatedApplicationMail(
            $rendered['subject'],
            $rendered['body'],
        ));
    }
}
