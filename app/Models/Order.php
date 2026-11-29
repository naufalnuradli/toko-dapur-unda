<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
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
