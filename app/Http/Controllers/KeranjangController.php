<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KeranjangController extends Controller
{
    /** Menampilkan daftar produk milik pelanggan yang sedang login. */
    public function index()
    {
        $customerId = Auth::guard('customer')->id();

        $items = Keranjang::with(['produk.kategori'])
            ->where('id_customer', $customerId)
            ->latest('id_keranjang')
            ->get();

        return view('keranjang.index', compact('items'));
    }

    /** Menambahkan produk ke keranjang. Produk yang sama akan menambah jumlah. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $produk = Produk::findOrFail($data['id_produk']);
        $customerId = Auth::guard('customer')->id();

        $item = Keranjang::firstOrNew([
            'id_customer' => $customerId,
            'id_produk' => $produk->id_produk,
        ]);

        // Batas maksimal 10 unit untuk satu produk di keranjang.
        $jumlahSaatIni = $item->exists ? (int) $item->jumlah : 0;
        $item->jumlah = min(10, $jumlahSaatIni + (int) $data['jumlah']);
        $item->save();

        return redirect()->route('keranjang.index')
            ->with('success', '"' . $produk->nama_produk . '" berhasil ditambahkan ke keranjang.');
    }

    /** Memperbarui jumlah item. Item dibatasi hanya untuk pemilik keranjang. */
    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $item = Keranjang::where('id_customer', Auth::guard('customer')->id())
            ->where('id_keranjang', $id)
            ->firstOrFail();

        $item->update(['jumlah' => $data['jumlah']]);

        return redirect()->route('keranjang.index')
            ->with('success', 'Jumlah produk berhasil diperbarui.');
    }

    /** Menghapus item dari keranjang pelanggan yang sedang login. */
    public function destroy(string $id)
    {
        $item = Keranjang::where('id_customer', Auth::guard('customer')->id())
            ->where('id_keranjang', $id)
            ->firstOrFail();

        $item->delete();

        return redirect()->route('keranjang.index')
            ->with('success', 'Produk berhasil dihapus dari keranjang.');
    }
}
