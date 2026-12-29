<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Kategori;

class KatalogProdukController extends Controller
{
   public function tampilKatalog()
    {
        $categories = Kategori::ambilKategori();
        $products = Produk::ambilProduk();

        if ($products->isEmpty()) {
            return view('katalog_produk', [
                'categories' => $categories,
                'pesan_error' => 'produk tidak ditemukan',
            ]);
        }

        return view('katalog_produk', [
            'products' => $products, 
            'categories' => $categories]);
    }

    public function cariProduk(Request $request)
    {
        $keyword = trim((string) $request->query('keyword', ''));
        $categories = Kategori::ambilKategori();
        $products = $keyword === ''
            ? Produk::ambilProduk()
            : Produk::cariProduk($keyword);

        if ($products->isEmpty()) {
            return view('katalog_produk', [
                'categories' => $categories,
                'keyword' => $keyword,
                'pesan_error' => 'produk tidak ditemukan',
            ]);
        }

        return view('katalog_produk', [
            'products' => $products, 
            'categories' => $categories,
            'keyword' => $keyword,
        ]);
    }

    public function filterKategori($id_kategori)
    {
        $categories = Kategori::ambilKategori();
        $products = Produk::ambilProdukByKategori($id_kategori);

        if ($products->isEmpty()) {
            return view('katalog_produk', [
                'categories' => $categories,
                'pesan_error' => 
                'belum ada produk pada kategori ini',
            ]);
        }

        return view('katalog_produk', [
            'products' => $products, 
            'categories' => $categories
        ]);
    }

}
