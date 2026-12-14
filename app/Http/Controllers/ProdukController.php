<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;

class ProdukController extends Controller
{
    public function tampilkanDetail($id_produk)
    {
        $product = Produk::ambilDetailProduk($id_produk);

        if (! $product) {
            return response()->view('detail_produk', 
            ['pesan_error' => 'produk tidak tersedia'], 404);
        }

        return view('detail_produk', ['product' => $product]);
    }
}
