<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class CustomerAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('katalog.index');
        }

        return view('auth.login', [
            // Tombol "Lanjutkan pengajuan kustom" tampil bila pengguna datang dari alur kustomisasi
            'untukKustom' => str_contains((string) session('url.intended'), '/kustomisasi'),
        ]);
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $r)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->with('error', 'Login dengan Google gagal. Silakan coba lagi.');
        }

        $email = $google->getEmail();

        if (! $email) {
            return redirect()->route('login')->with('error', 'Akun Google tidak menyediakan alamat email.');
        }

        // Cocokkan lewat google_id, atau email (untuk akun yang sudah ada tetapi belum terhubung)
        $customer = Customer::where('google_id', $google->getId())
            ->orWhere('email', $email)
            ->first();

        if ($customer) {
            $customer->update(['google_id' => $google->getId()]);
        } else {
            $customer = Customer::create([
                'nama_customer' => $google->getName() ?: $email,
                'email' => $email,
                'google_id' => $google->getId(),
            ]);
        }

        Auth::guard('customer')->login($customer);
        $r->session()->regenerate();

        return redirect()->intended(route('katalog.index'));
    }

    public function logout(Request $r)
    {
        Auth::guard('customer')->logout();
        $r->session()->regenerateToken();

        return redirect()->route('katalog.index');
    }
}
