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
            $table->foreignId('buyer_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->decimal('total_amount', 12, 2);
            $table->enum('status', [
                'PENDING_PAYMENT',
                'PAID',
                'CANCELLED',
                'COMPLETED'
            ])->default('PENDING_PAYMENT');
            $table->string('midtrans_order_id')
                ->nullable()
                ->unique();
            $table->timestamp('paid_at')
                ->nullable();
            $table->timestamps();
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
