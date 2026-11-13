<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('checkout_idempotency_key')->nullable()->unique();
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('midtrans_transaction_id')->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->timestamp('payment_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['checkout_idempotency_key']);
            $table->dropUnique(['midtrans_order_id']);
            $table->dropUnique(['midtrans_transaction_id']);
            $table->dropColumn([
                'checkout_idempotency_key',
                'midtrans_order_id',
                'midtrans_transaction_id',
                'snap_token',
                'payment_expires_at',
            ]);
        });
    }
};
