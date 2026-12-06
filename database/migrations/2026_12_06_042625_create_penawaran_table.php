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
        Schema::create('penawaran', function (Blueprint $table) {
            $table->id('id_penawaran');
            $table->foreignId('id_pesanan')
                ->constrained('pesanan', 'id_pesanan')->cascadeOnDelete()->cascadeOnUpdate();
            $table->decimal('harga_final', 12, 2);
            $table->decimal('harga_tawar', 12, 2)->nullable();
            $table->string('estimasi_pengerjaan', 100);
            $table->text('catatan')->nullable();
            $table->enum('status_penawaran', ['Penawaran Dikirim', 'Ditawar', 'Disetujui', 'Ditolak']);
            $table->dateTime('tanggal_penawaran');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penawaran');
    }
};
