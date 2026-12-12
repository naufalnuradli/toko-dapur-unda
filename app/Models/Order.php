<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'customer_name',
    'customer_whatsapp',
    'pickup_date',
    'pickup_opens_at',
    'pickup_closes_at',
    'payment_method',
    'order_status',
    'payment_status',
    'total_amount',
    'checkout_idempotency_key',
    'midtrans_order_id',
    'midtrans_transaction_id',
    'snap_token',
    'qris_url',
    'qr_string',
    'va_number',
    'va_bank',
    'xendit_invoice_url',
    'payment_expires_at',
])]
class Order extends Model
{
    protected $hidden = [
        'snap_token',
        'xendit_invoice_url',
    ];

    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_AWAITING_PROCESSING = 'awaiting_processing';

    public const STATUS_PACKAGED = 'packaged';

    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_STATUS_UNPAID = 'unpaid';

    public const PAYMENT_STATUS_PENDING = 'pending';

    public const PAYMENT_STATUS_PAID = 'paid';

    public const PAYMENT_STATUS_FAILED = 'failed';

    public const PAYMENT_STATUS_EXPIRED = 'expired';

    public const PAYMENT_STATUS_REFUNDED = 'refunded';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Scope orders that are still active (not completed, cancelled, expired, or failed).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereIn('order_status', [
                self::STATUS_AWAITING_PAYMENT,
                self::STATUS_AWAITING_PROCESSING,
                self::STATUS_PACKAGED,
                self::STATUS_READY_FOR_PICKUP,
            ])
            ->whereNotIn('payment_status', [
                self::PAYMENT_STATUS_FAILED,
                self::PAYMENT_STATUS_EXPIRED,
                self::PAYMENT_STATUS_REFUNDED,
            ])
            ->where(function (Builder $q): void {
                $q->where('order_status', '!=', self::STATUS_AWAITING_PAYMENT)
                    ->orWhere(function (Builder $awaiting): void {
                        $awaiting->whereNull('payment_expires_at')
                            ->orWhere('payment_expires_at', '>', now());
                    });
            });
    }

    /**
     * Find the latest active order belonging to a customer, if any.
     */
    public static function activeForUser(?int $userId): ?self
    {
        if ($userId === null) {
            return null;
        }

        return self::query()
            ->where('user_id', $userId)
            ->active()
            ->latest()
            ->first();
    }

    /**
     * Format the order's display code consistently across views and messages.
     */
    public function orderCode(): string
    {
        $createdAt = ($this->created_at ?? now())->timezone('Asia/Jakarta');

        return '#ORD-'.$createdAt->format('Ym').'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'total_amount' => 'integer',
            'payment_expires_at' => 'datetime',
        ];
    }
}
