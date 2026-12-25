<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TentangUsaha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfilAdminController extends Controller
{
    // Menampilkan halaman profil admin
    public function index(Request $request)
    {
        $admin = $request->user('admin');

        $usaha = TentangUsaha::with('admin')
            ->orderBy('id_usaha')
            ->first();

        $tab = $request->query('tab') === 'usaha'
            ? 'usaha'
            : 'akun';

        return view('admin.profil.index', compact(
            'admin',
            'usaha',
            'tab'
        ));
    }

    // Mengubah data akun admin
    public function updateAkun(Request $request)
    {
        $admin = $request->user('admin');

        $data = $request->validateWithBag('akun', [
            'nama_admin' => [
                'required',
                'string',
                'max:100'
            ],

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

        ], [
            'nama_admin.required' => 'Nama admin wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, dan garis bawah.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP tidak valid.',
        ]);

        $admin->update($data);

        return redirect()
            ->route('admin.profil.index')
            ->with('success', 'Profil admin berhasil diperbarui.');
    }

    // Mengubah kata sandi admin
    public function updatePassword(Request $request)
    {
        $admin = $request->user('admin');

        $data = $request->validateWithBag('sandi', [
            'current_password' => [
                'required',
                'string'
            ],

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

        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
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

    // Mengubah informasi tentang usaha
    public function updateUsaha(Request $request)
    {
        $admin = $request->user('admin');

        $data = $request->validateWithBag('usaha', [
            'nama_usaha' => ['required', 'string', 'max:100'],
            'sejarah' => ['nullable', 'string', 'max:2000'],
            'visi' => ['nullable', 'string', 'max:1000'],
            'alamat' => ['nullable', 'string', 'max:255'],

            'no_telepon' => [
                'nullable',
                'regex:/^\+?[0-9]{10,15}$/'
            ],

            'email' => [
                'nullable',
                'email',
                'max:150'
            ],

            'link_maps' => [
                'nullable',
                'url',
                'max:255',
                function ($attribute, $value, $fail) {
                    $parts = parse_url($value);
                    $host = strtolower($parts['host'] ?? '');
                    $path = $parts['path'] ?? '';

                    $valid =
                        ($parts['scheme'] ?? '') === 'https'
                        && !isset($parts['user'])
                        && !isset($parts['pass'])
                        && !isset($parts['port'])
                        && (
                            in_array($host, [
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
                            )
                        );

                    if (!$valid) {
                        $fail('Masukkan tautan Google Maps yang valid.');
                    }
                }
            ],
        ], [
            'nama_usaha.required' => 'Nama usaha wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'no_telepon.regex' => 'Nomor telepon tidak valid.',
            'link_maps.url' => 'Tautan Google Maps tidak valid.',
        ]);

        DB::transaction(function () use ($data, $admin) {

            $usaha = TentangUsaha::orderBy('id_usaha')
                ->lockForUpdate()
                ->first();

            if (!$usaha) {
                $usaha = new TentangUsaha();
            }

            $usaha->fill($data);
            $usaha->id_admin = $admin->id_admin;
            $usaha->save();
        });

        return redirect()
            ->route('admin.profil.index', ['tab' => 'usaha'])
            ->with('success', 'Informasi usaha berhasil diperbarui.');
    }
}