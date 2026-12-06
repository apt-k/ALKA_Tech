<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Kategori;

class KatalogController extends Controller
{
    public function index(Request $r)
    {
        $daftar = Produk::with('kategori')
            ->when($r->q, fn ($q, $v) => $q->where('nama_produk', 'like', "%{$v}%"))
            ->when($r->kategori, fn ($q, $v) => $q->where('id_kategori', $v))
            ->orderByDesc('id_produk')
            ->paginate(12)
            ->withQueryString();

        return view('katalog.index', [
            'daftar' => $daftar,
            'kategori' => Kategori::withCount('produk')->orderBy('nama_kategori')->get(),
            'totalSemua' => Produk::count(),
        ]);
    }

    public function show(string $id)
    {
        $produk = Produk::with('kategori')->find($id);

        if (! $produk) {
            return response()->view('katalog.tidak-tersedia', [], 404);
        }

        $terkait = Produk::where('id_kategori', $produk->id_kategori)
            ->where('id_produk', '!=', $produk->id_produk)
            ->orderByDesc('id_produk')
            ->take(4)
            ->get();

        return view('katalog.show', compact('produk', 'terkait'));
    }

}
