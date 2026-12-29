<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentTransaction extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const METHOD_QRIS = 'qris';

    public const METHOD_VA_BCA = 'va_bca';

    public const METHOD_VA_MANDIRI = 'va_mandiri';

    public const METHOD_EWALLET = 'ewallet';

    public const ALLOWED_METHODS = [
        self::METHOD_QRIS,
        self::METHOD_VA_BCA,
        self::METHOD_VA_MANDIRI,
        self::METHOD_EWALLET,
    ];

    protected $fillable = [
        'user_id',
        'invoice_number',
        'plan',
        'amount',
        'payment_method',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function generateInvoiceNumber(): string
    {
        $datePrefix = now('Asia/Jakarta')->format('Ymd');

        do {
            $suffix = strtoupper(Str::random(4));
            $invoice = "VITA-{$datePrefix}-{$suffix}";
        } while (self::query()->where('invoice_number', $invoice)->exists());

        return $invoice;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function planDisplayName(): string
    {
        return match ($this->plan) {
            'ultra' => 'VITA Ultra (10×)',
            default => 'VITA Pro (5×)',
        };
    }
}
