<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\BankAccount;
use App\Models\Master\Tariff;
use App\Models\User;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tagihan (invoice) magang per peserta. Nominal & rekening adalah snapshot saat penetapan
 * dan tidak dihitung ulang dari Master Tarif.
 */
class MagangTagihan extends BaseModel
{
    protected $table = 'magang_tagihan';

    protected $fillable = [
        'peserta_id',
        'invoice_number',
        'tariff_id',
        'tariff_code',
        'tariff_name',
        'master_amount',
        'amount',
        'amount_overridden',
        'override_reason',
        'overridden_by',
        'overridden_at',
        'bank_account_id',
        'bank_name',
        'account_number',
        'account_holder',
        'status',
        'notes',
        'issued_at',
        'due_date',
        'determined_by',
        'paid_amount',
        'paid_at',
        'verified_by',
        'verified_at',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'master_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'amount_overridden' => 'boolean',
            'status' => MagangTagihanStatus::class,
            'overridden_at' => 'datetime',
            'issued_at' => 'datetime',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(MagangPeserta::class, 'peserta_id');
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class)->withTrashed();
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class)->withTrashed();
    }

    public function determiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'determined_by');
    }

    public function overrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(MagangPembayaran::class, 'tagihan_id')->orderByDesc('version');
    }

    public function latestPembayaran(): HasOne
    {
        return $this->hasOne(MagangPembayaran::class, 'tagihan_id')->latestOfMany('version');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangVerifikasiHistory::class, 'tagihan_id')
            ->orderBy('occurred_at')
            ->orderBy('created_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('magang_tagihan.status', '!=', MagangTagihanStatus::Cancelled->value);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('invoice_number', 'like', "%{$term}%")
                ->orWhereHas('peserta', fn (Builder $peserta) => $peserta
                    ->where('full_name', 'like', "%{$term}%")
                    ->orWhere('registration_number', 'like', "%{$term}%")
                    ->orWhereHas('suratMasuk.campus', fn (Builder $campus) => $campus->where('name', 'like', "%{$term}%")));
        });
    }

    public function formattedAmount(): string
    {
        return self::rupiah($this->amount);
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && in_array($this->status, [MagangTagihanStatus::Unpaid, MagangTagihanStatus::RevisionRequired, MagangTagihanStatus::Rejected], true)
            && $this->due_date->lt(now()->startOfDay());
    }

    public function allowsUpload(): bool
    {
        return $this->status?->allowsUpload() === true;
    }

    public function isCancellable(): bool
    {
        return $this->status?->isCancellable() === true;
    }

    public static function rupiah(mixed $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
