<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Produk;
use App\Models\Kategori;

class ProdukController extends Controller
{
    public function index(Request $r)
    {
        return $this->tampil($r, 'list');
    }

    public function create(Request $r)
    {
        return $this->tampil($r, 'create');
    }

    public function edit(Request $r, Produk $produk)
    {
        return $this->tampil($r, 'edit', $produk);
    }

    public function store(Request $r)
    {
        $data = $this->validasi($r);
        $data['id_admin'] = Auth::guard('admin')->id();

        if ($r->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($r);
        }

        Produk::create($data);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $r, Produk $produk)
    {
        $data = $this->validasi($r);
        $fotoLama = $produk->foto;

        if ($r->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($r);
        } elseif ($r->boolean('hapus_foto')) {
            $data['foto'] = null;
        }

        $produk->update($data);

        if ($r->hasFile('foto') || $r->boolean('hapus_foto')) {
            $this->hapusFile($fotoLama);
        }

        return redirect()->route('admin.produk.index')->with('success', 'Perubahan produk berhasil disimpan.');
    }

    public function destroy(Produk $produk)
    {
        try {
            $produk->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Produk tidak dapat dihapus karena sudah dipakai pada pesanan atau kustomisasi.');
        }

        $this->hapusFile($produk->foto);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function tampil(Request $r, string $mode, ?Produk $produk = null)
    {
        $daftar = Produk::with('kategori')
            ->when($r->q, fn ($q, $v) => $q->where('nama_produk', 'like', "%{$v}%"))
            ->when($r->kategori, fn ($q, $v) => $q->where('id_kategori', $v))
            ->orderByDesc('id_produk')
            ->paginate(5)
            ->withQueryString();

        return view('admin.produk.index', [
            'daftar' => $daftar,
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
            'totalProduk' => Produk::count(),
            'mode' => $mode,
            'produk' => $produk,
        ]);
    }

    private function validasi(Request $r): array
    {
        return collect($r->validate([
            'nama_produk' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'harga' => ['required', 'numeric', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
            'ukuran' => ['nullable', 'string', 'max:100'],
            'bahan' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'warna' => ['nullable', 'string', 'max:100'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]))->except('foto')->all();
    }

    private function simpanFoto(Request $r): string
    {
        $disk = Storage::disk('supabase');
        $path = $r->file('foto')->store('produk', 'supabase');

        if (! $path) {
            throw new \RuntimeException('Foto produk gagal diunggah ke Supabase Storage.');
        }

        return $disk->url($path);
    }

    private function hapusFile(?string $foto): void
    {
        if ($foto && Str::startsWith($foto, 'storage/')) {
            Storage::disk('public')->delete(Str::after($foto, 'storage/'));
            return;
        }

        if ($foto && Str::startsWith($foto, 'http')) {
            $baseUrl = rtrim(config('filesystems.disks.supabase.url'), '/') . '/';

            if (Str::startsWith($foto, $baseUrl)) {
                Storage::disk('supabase')->delete(Str::after($foto, $baseUrl));
            }
        }
    }

}
