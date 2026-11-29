<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'user_id', 'rating', 'body'])]
class Review extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include reviews from completed and paid orders matching the buyer.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     */
    public function scopeForCompletedOrders(Builder $query): void
    {
        $query->whereHas('order', function (Builder $orderQuery): void {
            $orderQuery
                ->where('order_status', Order::STATUS_COMPLETED)
                ->where('payment_status', Order::PAYMENT_STATUS_PAID)
                ->whereColumn('orders.user_id', 'reviews.user_id');
        });
    }
}
