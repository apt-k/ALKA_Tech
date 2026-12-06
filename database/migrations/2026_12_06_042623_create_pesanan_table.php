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
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id('id_pesanan');
            $table->foreignId('id_customer')
                ->constrained('customer', 'id_customer')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('id_kustomisasi')->nullable()->unique()
                ->constrained('kustomisasi', 'id_kustomisasi')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('id_admin')->nullable()
                ->constrained('admin', 'id_admin')->nullOnDelete()->cascadeOnUpdate();
            $table->dateTime('tanggal_pesanan');
            $table->enum('jenis_pesanan', ['Standar', 'Kustom']);
            $table->enum('status_pesanan', [
                'Menunggu Penawaran', 'Penawaran Dikirim', 'Negosiasi', 'Menunggu Pembayaran',
                'Sudah Dibayar', 'Diproses', 'Dikerjakan', 'Selesai', 'Dibatalkan',
            ]);
            $table->decimal('total_harga', 12, 2)->nullable();
            $table->string('nama_penerima', 100);
            $table->string('no_hp', 20);
            $table->text('alamat');
            $table->timestamps();

            $table->index('status_pesanan', 'idx_pesanan_status_pesanan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
