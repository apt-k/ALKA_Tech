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
        Schema::create('keranjang', function (Blueprint $table) {
            $table->id('id_keranjang');
            $table->foreignId('id_customer')
                ->constrained('customer', 'id_customer')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('id_produk')
                ->constrained('produk', 'id_produk')->cascadeOnDelete()->cascadeOnUpdate();
            $table->integer('jumlah')->default(1);
            $table->timestamps();

            $table->unique(['id_customer', 'id_produk'], 'uq_keranjang_customer_produk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keranjang');
    }
};
