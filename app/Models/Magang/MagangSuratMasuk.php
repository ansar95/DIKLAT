<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Magang\Concerns\FormatsFileSize;
use App\Models\Master\Campus;
use App\Models\User;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangSuratMasukStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MagangSuratMasuk extends BaseModel
{
    use FormatsFileSize;

    protected $table = 'magang_surat_masuk';

    protected $fillable = [
        'letter_number',
        'letter_date',
        'received_date',
        'campus_id',
        'subject',
        'file_path',
        'file_original_name',
        'file_mime_type',
        'file_size',
        'status',
        'notes',
        'portal_user_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'received_date' => 'date',
            'file_size' => 'integer',
            'status' => MagangSuratMasukStatus::class,
        ];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(MagangPeserta::class, 'surat_masuk_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Akun portal per permohonan: dipakai institusi untuk memantau peserta dan membayar tagihan.
     */
    public function portalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'portal_user_id');
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->portal_user_id !== null && (int) $this->portal_user_id === (int) $user->id;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('letter_number', 'like', "%{$term}%")
                ->orWhere('subject', 'like', "%{$term}%")
                ->orWhereHas('campus', fn (Builder $campus) => $campus->where('name', 'like', "%{$term}%"))
                ->orWhereHas('peserta', fn (Builder $peserta) => $peserta
                    ->where('full_name', 'like', "%{$term}%")
                    ->orWhere('registration_number', 'like', "%{$term}%"));
        });
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->file_mime_type, 'image/');
    }

    /**
     * Ringkasan status verifikasi peserta, mis. "3 Lolos, 1 Perlu Revisi, 1 Menunggu".
     * Status surat masuk tetap terpisah dari status peserta.
     *
     * @return list<array{status: MagangPesertaStatus, count: int}>
     */
    public function pesertaStatusSummary(): array
    {
        $counts = $this->peserta->countBy(fn (MagangPeserta $peserta) => $peserta->status?->value ?? '');

        return collect(MagangPesertaStatus::cases())
            ->filter(fn (MagangPesertaStatus $status) => ($counts[$status->value] ?? 0) > 0)
            ->map(fn (MagangPesertaStatus $status) => ['status' => $status, 'count' => (int) $counts[$status->value]])
            ->values()
            ->all();
    }

    public function formattedFileSize(): string
    {
        return $this->formatBytes($this->file_size);
    }
}
