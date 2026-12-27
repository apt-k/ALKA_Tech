<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TentangUsaha;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KoordinatUsahaTest extends TestCase
{
    public function test_koordinat_toko_dipakai_hingga_pesanan_kustomisasi_tersimpan(): void
    {
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_12_06_042612_create_admin_table.php',
            'database/migrations/2026_12_06_042614_create_tentang_usaha_table.php',
            'database/migrations/2026_12_06_042616_create_customer_table.php',
            'database/migrations/2026_12_06_042617_create_kategori_table.php',
            'database/migrations/2026_12_06_042618_create_produk_table.php',
            'database/migrations/2026_12_06_042621_create_kustomisasi_table.php',
            'database/migrations/2026_12_06_042623_create_pesanan_table.php',
            'database/migrations/2026_12_25_045055_tambah_status_akun_pada_customer.php',
            'database/migrations/2026_12_27_000000_tambah_informasi_tambahan_pada_tentang_usaha.php',
        ]])->assertSuccessful();

        // Migrasi ongkir juga mengubah status pesanan memakai SQL yang tidak mendukung SQLite.
        Schema::table('pesanan', function (Blueprint $table) {
            $table->decimal('ongkir', 12, 2)->default(0);
        });

        $disk = Storage::fake('local');
        $path = 'tentang-usaha/informasi.json';
        $disk->put($path, '{"misi":"Misi lama"}');
        TentangUsaha::create(['nama_usaha' => 'Toko']);

        $admin = Admin::create([
            'username' => 'admin_tes',
            'nama_admin' => 'Admin Tes',
            'password' => 'kata-sandi-tes',
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.profil.usaha.update'), [
                'nama_usaha' => 'Toko',
                'latitude' => '-6.123456',
                'longitude' => '106.123456',
            ])
            ->assertRedirect(route('admin.profil.index', ['tab' => 'usaha']))
            ->assertSessionHas('success');

        $disk->delete($path);
        $tambahan = TentangUsaha::firstOrFail()->informasiTambahan();
        $this->assertSame('Misi lama', $tambahan['misi']);
        $this->assertSame('-6.123456', $tambahan['latitude']);
        $this->assertSame('106.123456', $tambahan['longitude']);

        config(['services.openrouteservice.key' => 'test']);
        Http::fake([
            'https://api.heigit.org/photon/v1/api*' => Http::response([
                'features' => [[
                    'properties' => [
                        'countrycode' => 'ID',
                        'osm_key' => 'highway',
                        'name' => 'Jalan Contoh',
                        'postcode' => '10110',
                    ],
                    'geometry' => ['type' => 'Point', 'coordinates' => [106.82, -6.17]],
                ]],
            ]),
            'https://api.heigit.org/openrouteservice/v2/directions/driving-car/json' => Http::response([
                'routes' => [['summary' => ['distance' => 6000]]],
            ]),
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Lemari']);
        $produk = Produk::create([
            'id_kategori' => $kategori->id_kategori,
            'id_admin' => $admin->id_admin,
            'nama_produk' => 'Lemari Tes',
            'harga' => 1000000,
        ]);
        $customer = Customer::create([
            'nama_customer' => 'Pelanggan Tes',
            'email' => 'pelanggan@example.com',
        ]);

        $alamat = [
            'provinsi' => 'DKI Jakarta',
            'kabupaten' => 'Jakarta Pusat',
            'kecamatan' => 'Gambir',
            'kelurahan' => 'Gambir',
            'kode_pos' => '10110',
            'lokasi_umum' => 'Jalan Contoh',
            'alamat' => 'Jalan Contoh No. 1',
        ];

        $pencarian = $this->actingAs($customer, 'customer')
            ->postJson(route('ongkir.cari'), $alamat)
            ->assertOk()
            ->assertJsonPath('lokasi.0.label', 'Jalan Contoh, 10110');

        $alamat['titik_kirim'] = $pencarian->json('lokasi.0.id');
        $this->postJson(route('ongkir.hitung'), $alamat)
            ->assertOk()
            ->assertJsonPath('ongkir', 35000);

        $pesanan = $alamat + [
            'nama_penerima' => 'Pelanggan Tes',
            'no_hp' => '081234567890',
            'opsi_ukuran' => '120 x 50 x 180 cm',
            'model' => 'Pintu Geser',
            'warna' => 'Silver',
        ];

        $this->postJson(route('kustomisasi.store', $produk), [
            ...$pesanan,
            'kode_pos' => '10120',
        ])->assertUnprocessable()->assertJsonValidationErrors('titik_kirim');
        $this->assertDatabaseCount('pesanan', 0);

        $this->post(route('kustomisasi.store', $produk), $pesanan)
            ->assertRedirect(route('kustomisasi.create', $produk))
            ->assertSessionHas('success');

        $pesananTersimpan = Pesanan::sole();
        $this->assertSame('35000.00', $pesananTersimpan->ongkir);
        $this->assertStringContainsString('Kode Pos: 10110', $pesananTersimpan->alamat);
        $this->assertStringContainsString('Koordinat pengiriman: -6.170000, 106.820000', $pesananTersimpan->alamat);
    }
}
