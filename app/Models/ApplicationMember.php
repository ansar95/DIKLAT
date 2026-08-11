<?php

namespace App\Models;

use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationMember extends BaseModel
{
    protected $table = 'application_members';

    protected $fillable = [
        'application_id',
        'name',
        'nim',
        'study_program_id',
        'major_id',
        'email',
        'phone',
        'is_leader',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_leader' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }
}
