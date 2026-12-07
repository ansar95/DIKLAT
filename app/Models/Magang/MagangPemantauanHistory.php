<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\User;
use App\Support\Enums\MagangPemantauanEvent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MagangPemantauanHistory extends BaseModel
{
    protected $table = 'magang_pemantauan_histories';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'lembar_id',
        'entry_id',
        'event',
        'subject',
        'notes',
        'changes',
        'actor_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => MagangPemantauanEvent::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function lembar(): BelongsTo
    {
        return $this->belongsTo(MagangLembarPemantauan::class, 'lembar_id');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(MagangPemantauanEntry::class, 'entry_id')->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
