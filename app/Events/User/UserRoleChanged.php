<?php

namespace App\Events\User;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserRoleChanged
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  list<string>  $previousRoles
     * @param  list<string>  $currentRoles
     */
    public function __construct(
        public User $user,
        public array $previousRoles,
        public array $currentRoles,
    ) {}
}
