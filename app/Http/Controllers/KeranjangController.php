<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Keranjang;
use Illuminate\Support\Facades\Auth;

class KeranjangController extends Controller
{
     public function store(Request $r)
    {
        $data = $r->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $produk = Produk::findOrFail($data['id_produk']);
        $pelanggan = Auth::guard('customer')->user();

        $item = Keranjang::firstOrNew([
            'id_customer' => $pelanggan->id_customer,
            'id_produk' => $produk->id_produk,
        ]);

        // Produk yang sama ditambahkan lagi: jumlah dijumlahkan (maks. 10)
        $item->jumlah = min(10, ($item->exists ? $item->jumlah : 0) + $data['jumlah']);
        $item->save();

        return back()->with('success', "\"{$produk->nama_produk}\" ditambahkan ke keranjang.");
    }
}
