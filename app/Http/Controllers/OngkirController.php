<?php

namespace App\Http\Controllers;

use App\Service\OngkirService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OngkirController extends Controller
{
    // Mencari lokasi pengiriman
    public function cari(
        Request $request,
        OngkirService $ongkirService
    ) {
        $data = $request->validate(
            OngkirService::aturanAlamat(
                2000,
                false
            )
        );

        $customerId = Auth::guard(
            'customer'
        )->id();

        $lokasi = $ongkirService->cariLokasi(
            (string) $customerId,
            $data
        );

        return response()->json([
            'lokasi' => $lokasi,
        ]);
    }

    // Menghitung ongkos kirim
    public function hitung(
        Request $request,
        OngkirService $ongkirService
    ) {
        $data = $request->validate(
            OngkirService::aturanAlamat(
                2000,
                true
            )
        );

        $customerId = Auth::guard(
            'customer'
        )->id();

        $estimasi = $ongkirService->buatEstimasi(
            (string) $customerId,
            $data
        );

        return response()->json([
            'nama_lokasi' =>
                $estimasi['nama_lokasi'],

            'jarak_km' =>
                $estimasi['jarak_km'],

            'ongkir' =>
                $estimasi['ongkir'],

            'expires_at' =>
                $estimasi['expires_at'],
        ]);
    }
}