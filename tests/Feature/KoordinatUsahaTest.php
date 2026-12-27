<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\TentangUsaha;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KoordinatUsahaTest extends TestCase
{
    public function test_checkout_bisa_membaca_koordinat_yang_disimpan_admin(): void
    {
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_12_06_042612_create_admin_table.php',
            'database/migrations/2026_12_06_042614_create_tentang_usaha_table.php',
            'database/migrations/2026_12_27_000000_tambah_informasi_tambahan_pada_tentang_usaha.php',
        ]])->assertSuccessful();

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
        ]);

        $customer = (new Customer())->forceFill(['id_customer' => 1]);
        $this->actingAs($customer, 'customer')
            ->postJson(route('ongkir.cari'), [
                'provinsi' => 'DKI Jakarta',
                'kabupaten' => 'Jakarta Pusat',
                'kecamatan' => 'Gambir',
                'kelurahan' => 'Gambir',
                'kode_pos' => '10110',
                'lokasi_umum' => 'Jalan Contoh',
                'alamat' => 'Jalan Contoh No. 1',
            ])
            ->assertOk()
            ->assertJsonPath('lokasi.0.label', 'Jalan Contoh, 10110');
    }
}
