<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KategoriBarang;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $barang = Barang::with('kategori')
            ->withSum('stokPersediaan as total_stok', 'jumlah_fisik')
            ->orderByDesc('dibuat_pada')
            ->get();

        $kategoriList = KategoriBarang::orderBy('nama_kategori')->get();

        return view('barang.index', compact('barang', 'kategoriList'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $kategoriList = KategoriBarang::orderBy('nama_kategori')->get();
        return view('barang.create', compact('kategoriList'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_id'       => ['required', 'exists:kategori_barang,id'],
            'kode_sku'          => ['required', 'string', 'max:50', 'unique:barang,kode_sku'],
            'kode_batang'       => ['nullable', 'string', 'max:100', 'unique:barang,kode_batang'],
            'nama_barang'       => ['required', 'string', 'max:150'],
            'satuan'            => ['required', 'string', 'max:20'],
            'stok_minimum'      => ['required', 'integer', 'min:0'],
            'metode_keluar'     => ['required', 'in:FIFO,FEFO'],
            'punya_kedaluwarsa' => ['nullable', 'boolean'],
        ]);

        $validated['punya_kedaluwarsa'] = $request->boolean('punya_kedaluwarsa');

        Barang::create($validated);

        return redirect()->route('barang.index')
            ->with('success', 'Barang baru berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Barang $barang)
    {
        $kategoriList = KategoriBarang::orderBy('nama_kategori')->get();
        return view('barang.edit', compact('barang', 'kategoriList'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barang $barang)
    {
        $validated = $request->validate([
            'kategori_id'       => ['required', 'exists:kategori_barang,id'],
            'kode_sku'          => ['required', 'string', 'max:50', 'unique:barang,kode_sku,' . $barang->id],
            'kode_batang'       => ['nullable', 'string', 'max:100', 'unique:barang,kode_batang,' . $barang->id],
            'nama_barang'       => ['required', 'string', 'max:150'],
            'satuan'            => ['required', 'string', 'max:20'],
            'stok_minimum'      => ['required', 'integer', 'min:0'],
            'metode_keluar'     => ['required', 'in:FIFO,FEFO'],
            'punya_kedaluwarsa' => ['nullable', 'boolean'],
        ]);

        $validated['punya_kedaluwarsa'] = $request->boolean('punya_kedaluwarsa');

        $barang->update($validated);

        return redirect()->route('barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Barang $barang)
    {
        if ($barang->stokPersediaan()->exists() || $barang->mutasiStok()->exists()) {
            return back()->with('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat stok atau mutasi.');
        }

        $barang->delete();

        return redirect()->route('barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
