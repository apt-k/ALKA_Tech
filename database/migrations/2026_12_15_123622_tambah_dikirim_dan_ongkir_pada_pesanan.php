<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE pesanan MODIFY status_pesanan ENUM(
            'Menunggu Penawaran','Penawaran Dikirim','Negosiasi','Menunggu Pembayaran',
            'Sudah Dibayar','Diproses','Dikerjakan','Dikirim','Selesai','Dibatalkan'
        ) NOT NULL");

        Schema::table('pesanan', function (Blueprint $table) {
            $table->decimal('ongkir', 12, 2)->default(0)->after('total_harga');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('pesanan')->where('status_pesanan', 'Dikirim')->update(['status_pesanan' => 'Dikerjakan']);

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn('ongkir');
        });

        DB::statement("ALTER TABLE pesanan MODIFY status_pesanan ENUM(
            'Menunggu Penawaran','Penawaran Dikirim','Negosiasi','Menunggu Pembayaran',
            'Sudah Dibayar','Diproses','Dikerjakan','Selesai','Dibatalkan'
        ) NOT NULL");
    }
};
