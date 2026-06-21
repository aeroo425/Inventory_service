<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
    Schema::create('stock_movements', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('inventory_id'); // relasi ke inventories
        $table->string('product_id');               // referensi ke product-service
        $table->enum('type', ['in', 'out', 'adjustment']);
        $table->integer('quantity');
        $table->integer('stock_before');
        $table->integer('stock_after');
        $table->string('reference')->nullable();
        $table->string('note')->nullable();
        $table->timestamps();

        // Hapus foreign key ke products (beda database)
        // Ganti jadi index biasa saja
        $table->index('inventory_id');
        $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
