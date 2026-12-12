<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'order_id',
    'title',
    'message',
    'type',
    'action_url',
    'read_at',
])]
class Notification extends Model
{
    public const TYPE_ORDER_CREATED = 'order_created';

    public const TYPE_NEW_ORDER = 'new_order';

    public const TYPE_PAYMENT_CONFIRMED = 'payment_confirmed';

    public const TYPE_ORDER_PACKED = 'order_packed';

    public const TYPE_ORDER_READY = 'order_ready';

    public const TYPE_ORDER_COMPLETED = 'order_completed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    public function resolveCustomerTargetUrl(): string
    {
        $fallbackUrl = $this->action_url ?: route('orders.index');

        if ($this->order_id === null) {
            return $fallbackUrl;
        }

        if (is_string($this->action_url) && str_starts_with($this->action_url, '/admin')) {
            return $fallbackUrl;
        }

        $order = $this->relationLoaded('order')
            ? $this->getRelation('order')
            : $this->order()->select(['id', 'user_id', 'order_status'])->first();

        if (
            $order instanceof Order
            && $order->user_id === $this->user_id
            && $order->order_status === Order::STATUS_COMPLETED
        ) {
            return route('orders.show', $order);
        }

        return $fallbackUrl;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
