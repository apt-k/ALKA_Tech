<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    public function index(Request $r)
    {
        return $this->tampil($r, 'list');
    }

    public function create(Request $r)
    {
        return $this->tampil($r, 'create');
    }

    public function edit(Request $r, Kategori $kategori)
    {
        return $this->tampil($r, 'edit', $kategori);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                'unique:kategori,nama_kategori'
            ],
        ], $this->pesan());

        Kategori::create($data);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $r, Kategori $kategori)
    {
        $data = $r->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori', 'nama_kategori')
                    ->ignore(
                        $kategori->id_kategori,
                        'id_kategori'
                    ),
            ],
        ], $this->pesan());

        $kategori->update($data);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori)
    {
        $jumlah = $kategori->produk()->count();

        if ($jumlah > 0) {
            return back()->with(
                'error',
                "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena masih dipakai {$jumlah} produk."
            );
        }

        try {
            $kategori->delete();
        } catch (QueryException $e) {
            return back()->with(
                'error',
                'Kategori tidak dapat dihapus karena masih terhubung dengan data lain.'
            );
        }

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    private function tampil(
        Request $r,
        string $mode,
        ?Kategori $kategori = null
    ) {
        $daftar = Kategori::withCount('produk')
            ->when(
                $r->q,
                fn ($q, $v) => $q->where(
                    'nama_kategori',
                    'like',
                    "%{$v}%"
                )
            )
            ->orderBy('nama_kategori')
            ->paginate(8)
            ->withQueryString();

        return view('admin.produk.index', [
            'tabKatalog' => 'kategori',
            'daftar' => $daftar,
            'totalKategori' => Kategori::count(),
            'mode' => $mode,
            'item' => $kategori,
        ]);
    }

    private function pesan(): array
    {
        return [
            'nama_kategori.required' =>
                'Nama kategori wajib diisi.',

            'nama_kategori.max' =>
                'Nama kategori maksimal 100 karakter.',

            'nama_kategori.unique' =>
                'Nama kategori sudah ada.',
        ];
    }
}