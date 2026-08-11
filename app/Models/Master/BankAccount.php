<?php

namespace App\Models\Master;

use App\Models\BaseModel;
use Database\Factories\Master\BankAccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BankAccount extends BaseModel
{
    /** @use HasFactory<BankAccountFactory> */
    use HasFactory;

    protected $table = 'bank_accounts';

    protected $fillable = [
        'bank_name',
        'account_number',
        'account_holder',
        'branch',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): BankAccountFactory
    {
        return BankAccountFactory::new();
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
            $builder->where('bank_name', 'like', "%{$term}%")
                ->orWhere('account_number', 'like', "%{$term}%")
                ->orWhere('account_holder', 'like', "%{$term}%");
        });
    }
}
