<?php

namespace App\Models;

use App\Support\Enums\ApprovalDecision;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApplicationApproval extends BaseModel
{
    protected $table = 'application_approvals';

    protected $fillable = [
        'application_id',
        'decision',
        'notes',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => ApprovalDecision::class,
            'decided_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function issuedLetter(): HasOne
    {
        return $this->hasOne(IssuedLetter::class, 'approval_id');
    }
}
