<?php

namespace App\Models;

use App\Support\Enums\LoginLogStatus;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginLog extends Model
{
    use HasUuid;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'username',
        'email',
        'logged_in_at',
        'logged_out_at',
        'ip_address',
        'user_agent',
        'browser',
        'platform',
        'device',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
            'logged_out_at' => 'datetime',
            'status' => LoginLogStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
