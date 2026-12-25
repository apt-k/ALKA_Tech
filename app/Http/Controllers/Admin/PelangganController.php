<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PelangganController extends Controller
{
    private const DAFTAR_STATUS = ['Aktif', 'Nonaktif'];

    /**
     * Menampilkan daftar pelanggan beserta pencarian dan filter status akun.
     */
    public function tampilPelanggan(Request $request): View
    {
        $kata_kunci = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $status_akun = in_array($status, self::DAFTAR_STATUS, true) ? $status : null;

        if ($kata_kunci !== '' || $status_akun !== null) {
            $pelanggan = Customer::cariPelanggan($kata_kunci, $status_akun, 10);
        } else {
            $pelanggan = Customer::ambilPelanggan(null, 10);
        }

        $total = Customer::count();
        $pesan_error = $pelanggan->isEmpty() ? 'data tidak ditemukan' : null;

        return view('admin.pelanggan.index', [
            'pelanggan' => $pelanggan,
            'total' => $total,
            'kata_kunci' => $kata_kunci,
            'status_akun' => $status_akun,
            'pesan_error' => $pesan_error,
        ]);
    }

    /**
     * Menampilkan halaman detail satu pelanggan.
     */
    public function tampilDetail(int $id_customer): View|RedirectResponse
    {
        $customer = Customer::ambilDetailPelanggan($id_customer);

        if (! $customer) {
            return redirect()
                ->route('admin.pelanggan.index')
                ->with('error', 'data tidak ditemukan');
        }

        return view('admin.pelanggan.show', [
            'customer' => $customer,
        ]);
    }

    /**
     * Mengubah status akun pelanggan (Aktif <-> Nonaktif).
     */
    public function ubahStatus(Request $request, int $id_customer): RedirectResponse
    {
        $customer = Customer::ambilDetailPelanggan($id_customer);

        if (! $customer) {
            return redirect()
                ->route('admin.pelanggan.index')
                ->with('error', 'data tidak ditemukan');
        }

        $validated = $request->validate([
            'status_akun' => ['required', 'in:Aktif,Nonaktif'],
        ], [
            'status_akun.required' => 'Status akun wajib dipilih.',
            'status_akun.in' => 'Status akun tidak valid.',
        ]);

        $customer->ubahStatusAkun($validated['status_akun']);

        $pesan = $validated['status_akun'] === 'Nonaktif'
            ? "Akun pelanggan {$customer->nama_customer} berhasil dinonaktifkan."
            : "Akun pelanggan {$customer->nama_customer} berhasil diaktifkan kembali.";

        return back()->with('success', $pesan);
    }

    /**
     * Menghapus data pelanggan secara permanen (ditolak jika sudah memiliki pesanan).
     */
    public function hapusPelanggan(int $id_customer): RedirectResponse
    {
        $customer = Customer::ambilDetailPelanggan($id_customer);

        if (! $customer) {
            return redirect()
                ->route('admin.pelanggan.index')
                ->with('error', 'data tidak ditemukan');
        }

        if ($customer->pesanan_count > 0) {
            return back()->with(
                'error',
                "Data pelanggan {$customer->nama_customer} tidak dapat dihapus karena masih memiliki {$customer->pesanan_count} riwayat pesanan. Silakan nonaktifkan akun sebagai gantinya."
            );
        }

        $nama = $customer->nama_customer;
        $customer->hapusPelanggan();

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', "Data pelanggan {$nama} berhasil dihapus.");
    }

    /**
     * Mengekspor daftar pelanggan (sesuai filter aktif) ke format CSV.
     */
    public function eksporCsv(Request $request): StreamedResponse
    {
        $kata_kunci = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $status_akun = in_array($status, self::DAFTAR_STATUS, true) ? $status : null;

        $query = Customer::query()
            ->when($kata_kunci !== '', function ($q) use ($kata_kunci) {
                $q->where(function ($sub) use ($kata_kunci) {
                    $sub->where('nama_customer', 'like', "%{$kata_kunci}%")
                        ->orWhere('email', 'like', "%{$kata_kunci}%")
                        ->orWhere('no_hp', 'like', "%{$kata_kunci}%");
                });
            })
            ->when($status_akun, fn ($q, $v) => $q->where('status_akun', $v))
            ->orderByDesc('created_at')
            ->orderByDesc('id_customer');

        $namaFile = 'data-pelanggan-alka-tech-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter terbaca rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Pelanggan',
                'Nama Pelanggan',
                'Email',
                'Nomor Telepon',
                'Alamat',
                'Tanggal Bergabung',
                'Status Akun',
            ]);

            $query->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->kodePelanggan(),
                        $row->nama_customer,
                        $row->email,
                        $row->no_hp ?? '-',
                        $row->alamat ?? '-',
                        $row->created_at ? $row->created_at->format('d M Y') : '-',
                        $row->status_akun ?? 'Aktif',
                    ]);
                }
            });

            fclose($handle);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}