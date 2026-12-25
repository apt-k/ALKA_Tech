<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TentangUsaha;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfilAdminController extends Controller
{
    // Menampilkan halaman profil
    public function index(Request $request)
    {
        $admin = $request->user('admin');

        $usaha = TentangUsaha::with('admin')
            ->orderBy('id_usaha')
            ->first();

        $tab = $request->query('tab') === 'usaha'
            ? 'usaha'
            : 'akun';

        $tambahan = $this->ambilDataTambahan();

        $logoUsaha = $this->ambilGambar('logo')
            ?? asset('images/logo.png');

        $fotoWorkshop = $this->ambilGambar('workshop')
            ?? (
                file_exists(public_path('images/workshop.jpg'))
                ? asset('images/workshop.jpg')
                : null
            );

        return view('admin.profil.index', compact(
            'admin',
            'usaha',
            'tab',
            'tambahan',
            'logoUsaha',
            'fotoWorkshop'
        ));
    }

    // Mengubah akun admin
    public function updateAkun(Request $request)
    {
        $admin = $request->user('admin');

        $data = $request->validateWithBag('akun', [
            'nama_admin' => 'required|string|max:100',

            'username' => [
                'required',
                'min:4',
                'max:50',
                'regex:/^[a-zA-Z0-9_]+$/',
                Rule::unique('admin', 'username')
                    ->ignore($admin->id_admin, 'id_admin')
            ],

            'no_hp' => [
                'required',
                'regex:/^\+?[0-9]{10,15}$/'
            ],
        ]);

        $admin->update($data);

        return redirect()
            ->route('admin.profil.index')
            ->with('success', 'Profil admin berhasil diperbarui.');
    }

    // Mengubah kata sandi
    public function updatePassword(Request $request)
    {
        $admin = $request->user('admin');

        $data = $request->validateWithBag('sandi', [
            'current_password' => 'required|string',

            'password' => [
                'required',
                'confirmed',
                'different:current_password',
                'max:72',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
            ],
        ]);

        if (!Hash::check(
            $data['current_password'],
            $admin->password
        )) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini salah.'
            ])->errorBag('sandi');
        }

        $admin->update([
            'password' => Hash::make($data['password'])
        ]);

        $request->session()->regenerate();

        return redirect()
            ->route('admin.profil.index')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    // Menyimpan informasi usaha
    public function updateUsaha(Request $request)
    {
        $admin = $request->user('admin');

        $data = $request->validateWithBag('usaha', [

            // Kolom yang tersedia di database
            'nama_usaha' => 'required|string|max:100',
            'sejarah' => 'nullable|string|max:2000',
            'visi' => 'nullable|string|max:1000',
            'alamat' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:150',

            'no_telepon' => [
                'nullable',
                'regex:/^\+?[0-9]{10,15}$/'
            ],

            'link_maps' => [
                'nullable',
                'url',
                'max:255',
                function ($attribute, $value, $fail) {

                    if (!$this->validMapsUrl($value)) {
                        $fail('Masukkan tautan Google Maps yang valid.');
                    }

                }
            ],

            // Informasi tambahan pada desain
            'kategori_usaha' => 'nullable|string|max:150',
            'deskripsi' => 'nullable|string|max:2000',
            'misi' => 'nullable|string|max:2000',

            'status_legalitas' => 'nullable|string|max:100',
            'nib' => 'nullable|string|max:50',
            'siup' => 'nullable|string|max:100',

            'tahun_berdiri' => [
                'nullable',
                'integer',
                'min:1800',
                'max:'.now()->year
            ],

            'legalitas_entitas' => 'nullable|string|max:150',
            'kapasitas_fabrikasi' => 'nullable|string|max:150',
            'jadwal_fabrikasi' => 'nullable|string|max:150',
            'utilisasi_mesin' => 'nullable|integer|between:0,100',

            'whatsapp' => [
                'nullable',
                'regex:/^\+?[0-9]{10,15}$/'
            ],

            'email_proyek' => 'nullable|email|max:150',

            'latitude' => [
                'nullable',
                'required_with:longitude',
                'numeric',
                'between:-90,90'
            ],

            'longitude' => [
                'nullable',
                'required_with:latitude',
                'numeric',
                'between:-180,180'
            ],

            // Unggahan gambar
            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048'
            ],

            'foto_workshop' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096'
            ],

        ]);

        // Pisahkan data database dari data tambahan
        $kolomDatabase = [
            'nama_usaha',
            'sejarah',
            'visi',
            'alamat',
            'no_telepon',
            'email',
            'link_maps'
        ];

        $dataDatabase = Arr::only(
            $data,
            $kolomDatabase
        );

        $dataTambahan = Arr::except(
            $data,
            array_merge(
                $kolomDatabase,
                ['logo', 'foto_workshop']
            )
        );

        // Simpan data utama ke tabel tentang_usaha
        DB::transaction(function () use (
            $dataDatabase,
            $admin
        ) {

            $usaha = TentangUsaha::orderBy('id_usaha')
                ->lockForUpdate()
                ->first() ?? new TentangUsaha();

            $usaha->fill($dataDatabase);
            $usaha->id_admin = $admin->id_admin;
            $usaha->updated_at = now();
            $usaha->save();

        });

        try {

            // Simpan informasi tambahan tanpa kolom database baru
            $tambahan = array_merge(
                $this->ambilDataTambahan(),
                $dataTambahan
            );

            $berhasil = Storage::disk('local')->put(
                'tentang-usaha/informasi.json',
                json_encode(
                    $tambahan,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_THROW_ON_ERROR
                )
            );

            if (!$berhasil) {
                throw new \RuntimeException(
                    'Gagal menyimpan informasi tambahan.'
                );
            }

            // Simpan logo baru
            if ($request->hasFile('logo')) {
                $this->simpanGambar(
                    $request->file('logo'),
                    'logo'
                );
            }

            // Simpan foto workshop baru
            if ($request->hasFile('foto_workshop')) {
                $this->simpanGambar(
                    $request->file('foto_workshop'),
                    'workshop'
                );
            }

        } catch (\Throwable $e) {

            report($e);

            return redirect()
                ->route('admin.profil.index', ['tab' => 'usaha'])
                ->with(
                    'error',
                    'Data utama tersimpan, tetapi sebagian informasi tambahan atau gambar gagal diperbarui.'
                );
        }

        return redirect()
            ->route('admin.profil.index', ['tab' => 'usaha'])
            ->with('success', 'Informasi usaha berhasil diperbarui.');
    }

    // Mengambil informasi tambahan dari file JSON
    private function ambilDataTambahan(): array
    {
        $disk = Storage::disk('local');
        $path = 'tentang-usaha/informasi.json';

        if (!$disk->exists($path)) {
            return [];
        }

        $data = json_decode(
            $disk->get($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return is_array($data) ? $data : [];
    }

    // Mengambil gambar yang sudah diunggah
    private function ambilGambar(string $nama): ?string
    {
        $disk = Storage::disk('public');

        foreach (['jpg', 'png', 'webp'] as $extension) {

            $path = 'tentang-usaha/'
                . $nama . '.' . $extension;

            if ($disk->exists($path)) {

                return asset('storage/' . $path)
                    . '?v=' . $disk->lastModified($path);
            }
        }

        return null;
    }

    // Mengganti gambar lama dengan gambar baru
    private function simpanGambar($file, string $nama): void
    {
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null
        };

        if (!$extension) {
            throw new \RuntimeException(
                'Format gambar tidak didukung.'
            );
        }

        $path = $file->storeAs(
            'tentang-usaha',
            $nama . '.' . $extension,
            'public'
        );

        if (!$path) {
            throw new \RuntimeException(
                'Gambar gagal disimpan.'
            );
        }

        foreach (['jpg', 'png', 'webp'] as $formatLama) {

            if ($formatLama !== $extension) {

                Storage::disk('public')->delete(
                    'tentang-usaha/'
                    . $nama . '.' . $formatLama
                );

            }
        }
    }

    // Validasi tautan Google Maps
    private function validMapsUrl(?string $url): bool
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (
            ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
        ) {
            return false;
        }

        return in_array($host, [
            'maps.app.goo.gl',
            'maps.google.com',
            'maps.google.co.id'
        ], true)

        || (
            in_array($host, [
                'google.com',
                'www.google.com',
                'google.co.id',
                'www.google.co.id'
            ], true)
            && (
                $path === '/maps'
                || str_starts_with($path, '/maps/')
            )
        );
    }
}