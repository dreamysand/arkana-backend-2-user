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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->onDelete('cascade');
            $table->foreignId('seller_id')
                ->constrained('users');
            $table->foreignId('book_id')
                ->constrained('books')
                ->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('price_at_purchase', 12, 2);
            $table->enum('status', [
                'PENDING_CONFIRMATION',
                'CONFIRMED',
                'REJECTED',
                'SHIPPED',
                'DELIVERED'
            ])->default('PENDING_CONFIRMATION');
            $table->text('rejection_reason')
                ->nullable();
            $table->string('receipt_id')
                ->nullable();
            $table->longText('tracking_link')
                ->nullable();
            $table->timestamp('confirmed_at')
                ->nullable();
            $table->timestamp('shipped_at')
                ->nullable();
            $table->timestamp('delivered_at')
                ->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
