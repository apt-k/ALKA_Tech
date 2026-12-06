<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;

class CustomerAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('katalog.index');
        }

        return view('auth.login');
    }

    // SEMENTARA: hanya aktif di APP_ENV=local, untuk menguji alur keranjang sebelum login Google dibuat.
    public function devLogin(Request $r)
    {
        abort_unless(app()->environment('local'), 404);

        $data = $r->validate([
            'nama_customer' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $customer = Customer::firstOrCreate(
            ['email' => $data['email']],
            ['nama_customer' => $data['nama_customer']]
        );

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
