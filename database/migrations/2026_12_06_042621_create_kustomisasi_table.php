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
        Schema::create('kustomisasi', function (Blueprint $table) {
            $table->id('id_kustomisasi');
            $table->foreignId('id_customer')
                ->constrained('customer', 'id_customer')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('id_produk')
                ->constrained('produk', 'id_produk')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('ukuran', 100);
            $table->string('model', 100);
            $table->string('warna', 100);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kustomisasi');
    }
};
