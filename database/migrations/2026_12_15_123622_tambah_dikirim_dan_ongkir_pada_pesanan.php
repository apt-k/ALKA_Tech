<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUS_AWAL = [
        'Menunggu Penawaran', 'Penawaran Dikirim', 'Negosiasi', 'Menunggu Pembayaran',
        'Sudah Dibayar', 'Diproses', 'Dikerjakan', 'Selesai', 'Dibatalkan',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $status = self::STATUS_AWAL;
        array_splice($status, 7, 0, ['Dikirim']);
        $this->ubahStatusPesanan($status);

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

        $this->ubahStatusPesanan(self::STATUS_AWAL);
    }

    private function ubahStatusPesanan(array $status): void
    {
        $daftar = "'" . implode("', '", $status) . "'";

        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL Laravel enums use a varchar column with a CHECK constraint.
            DB::statement("ALTER TABLE pesanan
                DROP CONSTRAINT pesanan_status_pesanan_check,
                ADD CONSTRAINT pesanan_status_pesanan_check CHECK (status_pesanan IN ($daftar))");

            return;
        }

        DB::statement("ALTER TABLE pesanan MODIFY status_pesanan ENUM($daftar) NOT NULL");
    }
};
