<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Kategori;

class KategoriSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Pintu Aluminium', 'Jendela Aluminium', 'Partisi Kaca', 'Kaca Tempered', 'Shower Screen', 'Curtain Wall'] as $nama) {
            Kategori::firstOrCreate(['nama_kategori' => $nama]);
        }
    }
}
