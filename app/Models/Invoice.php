<?php

namespace App\Models;

use App\Models\Master\BankAccount;
use App\Models\Master\Tariff;
use App\Support\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends BaseModel
{
    protected $table = 'invoices';

    protected $fillable = [
        'application_id',
        'invoice_number',
        'tariff_id',
        'bank_account_id',
        'base_amount',
        'final_base_amount',
        'amount_adjusted',
        'adjustment_reason',
        'additional_fees',
        'additional_total',
        'total_amount',
        'payment_notes',
        'status',
        'issued_at',
        'due_at',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'final_base_amount' => 'decimal:2',
            'amount_adjusted' => 'boolean',
            'additional_fees' => 'array',
            'additional_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function paymentSubmission(): HasOne
    {
        return $this->hasOne(PaymentSubmission::class);
    }

    public function formattedTotal(): string
    {
        return 'Rp '.number_format((float) $this->total_amount, 0, ',', '.');
    }

    public function formattedBase(): string
    {
        return 'Rp '.number_format((float) $this->final_base_amount, 0, ',', '.');
    }

    /**
     * @return list<array{name: string, amount: float, formatted: string}>
     */
    public function additionalFeeRows(): array
    {
        return collect($this->additional_fees ?? [])
            ->map(fn (array $row) => [
                'name' => (string) ($row['name'] ?? 'Biaya lain'),
                'amount' => (float) ($row['amount'] ?? 0),
                'formatted' => 'Rp '.number_format((float) ($row['amount'] ?? 0), 0, ',', '.'),
            ])
            ->values()
            ->all();
    }

    public function isUnpaid(): bool
    {
        return $this->status === InvoiceStatus::Unpaid;
    }

    public function allowsPaymentUpload(): bool
    {
        return in_array($this->status, [
            InvoiceStatus::Unpaid,
            InvoiceStatus::AwaitingPaymentVerification,
        ], true);
    }
}
