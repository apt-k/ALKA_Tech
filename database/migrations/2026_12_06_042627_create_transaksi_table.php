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
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->foreignId('id_pesanan')
                ->constrained('pesanan', 'id_pesanan')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('order_id_midtrans', 100)->unique('uq_transaksi_order_id_midtrans');
            $table->string('metode_pembayaran', 30)->nullable();
            $table->decimal('jumlah_bayar', 12, 2);
            $table->string('status_pembayaran', 40)->default('pending');
            $table->dateTime('tanggal_transaksi');
            $table->timestamps();

            $table->index('tanggal_transaksi', 'idx_transaksi_tanggal_transaksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
