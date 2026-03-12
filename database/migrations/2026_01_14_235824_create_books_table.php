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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->foreignId('category_id')
                ->constrained('categories')
                ->onDelete('cascade');
            $table->string('title');
            $table->string('author');
            $table->string('isbn')
                ->unique();
            $table->decimal('price', 12, 2);
            $table->decimal('fund', 12, 2)
                ->default(0);
            $table->integer('stock')
                ->default(0);
            $table->longText('description');
            $table->longText('cover_image')
                ->nullable()
                ->default(null);;
            $table->integer('total_sales')
                ->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
