<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use App\Models\Magang\MagangPenempatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Clinical Instructor (CI) pembimbing peserta magang. CI melekat pada periode penempatan, bukan pada peserta.
 */
class ClinicalInstructor extends BaseModel
{
    protected $table = 'clinical_instructors';

    protected $fillable = [
        'name',
        'identity_number',
        'hospital_unit_id',
        'position',
        'phone',
        'email',
        'user_id',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HospitalUnit::class, 'hospital_unit_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(MagangPenempatan::class, 'ci_id');
    }

    /**
     * Periode penempatan yang dibimbing CI pada tanggal tertentu (dasar akses CI ke peserta pada modul berikutnya).
     */
    public function penempatanOn(Carbon|string|null $date = null): HasMany
    {
        return $this->penempatan()->valid()->coveringDate($date ?? Carbon::today());
    }

    /**
     * CI yang terhubung ke akun pengguna (akses CI ke lembar pemantauan).
     */
    public function scopeForUser(Builder $query, int|string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('name', 'like', "%{$term}%")
                ->orWhere('identity_number', 'like', "%{$term}%")
                ->orWhere('position', 'like', "%{$term}%");
        });
    }

    public function optionLabel(): string
    {
        return collect([$this->name, $this->position, $this->unit?->name])->filter()->implode(' · ');
    }
}
