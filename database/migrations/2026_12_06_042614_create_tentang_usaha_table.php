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
        Schema::create('tentang_usaha', function (Blueprint $table) {
            $table->id('id_usaha');
            $table->foreignId('id_admin')->nullable()
                ->constrained('admin', 'id_admin')->nullOnDelete()->cascadeOnUpdate();
            $table->string('nama_usaha', 100);
            $table->text('sejarah')->nullable();
            $table->text('visi')->nullable();
            $table->string('no_telepon', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('alamat')->nullable();
            $table->text('link_maps')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tentang_usaha');
    }
};
