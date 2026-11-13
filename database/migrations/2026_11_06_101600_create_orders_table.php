<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_whatsapp', 16);
            $table->date('pickup_date');
            $table->time('pickup_opens_at');
            $table->time('pickup_closes_at');
            $table->enum('payment_method', ['qris', 'bri_va', 'cash']);
            $table->enum('order_status', [
                'awaiting_payment',
                'awaiting_processing',
                'packaged',
                'ready_for_pickup',
                'completed',
                'cancelled',
            ]);
            $table->enum('payment_status', [
                'unpaid',
                'pending',
                'paid',
                'failed',
                'expired',
                'refunded',
            ]);
            $table->unsignedBigInteger('total_amount');
            $table->timestamps();

            $table->index('order_status');
            $table->index('payment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
