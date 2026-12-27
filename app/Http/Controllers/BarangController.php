<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BarangController extends Controller
{
    private function ensureAdminGudang(
        Request $request,
        string $message = 'Hanya admin gudang yang dapat mengelola katalog barang.'
    ): void {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, $message);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user?->hasPeran(
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_SISTEM
        )) {
            abort(403, 'Anda tidak memiliki akses ke katalog barang.');
        }

        $barang = Barang::with('kategori')
            ->withSum('stokPersediaan as total_stok', 'jumlah_fisik')
            ->orderByDesc('dibuat_pada')
            ->get();

        $kategoriList = KategoriBarang::orderBy('nama_kategori')->get();
        $canManage = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('barang.index', compact('barang', 'kategoriList', 'canManage'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $this->ensureAdminGudang($request);

        $kategoriList = KategoriBarang::orderBy('nama_kategori')->get();

        return view('barang.create', compact('kategoriList'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'kategori_id'       => ['required', 'integer', 'exists:kategori_barang,id'],
            'kode_sku'          => ['required', 'string', 'max:50', 'unique:barang,kode_sku'],
            'kode_batang'       => ['nullable', 'string', 'max:100', 'unique:barang,kode_batang'],
            'nama_barang'       => ['required', 'string', 'max:150'],
            'satuan'            => ['required', 'string', 'max:20'],
            'stok_minimum'      => ['required', 'integer', 'min:0'],
            'metode_keluar'     => ['required', Rule::in([Barang::METODE_FIFO, Barang::METODE_FEFO])],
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
        abort(404);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Barang $barang): View
    {
        $this->ensureAdminGudang($request);

        $kategoriList = KategoriBarang::orderBy('nama_kategori')->get();

        return view('barang.edit', compact('barang', 'kategoriList'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'kategori_id'       => ['required', 'integer', 'exists:kategori_barang,id'],
            'kode_sku'          => ['required', 'string', 'max:50', Rule::unique('barang', 'kode_sku')->ignore($barang->id)],
            'kode_batang'       => ['nullable', 'string', 'max:100', Rule::unique('barang', 'kode_batang')->ignore($barang->id)],
            'nama_barang'       => ['required', 'string', 'max:150'],
            'satuan'            => ['required', 'string', 'max:20'],
            'stok_minimum'      => ['required', 'integer', 'min:0'],
            'metode_keluar'     => ['required', Rule::in([Barang::METODE_FIFO, Barang::METODE_FEFO])],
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
    public function destroy(Request $request, Barang $barang): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        if (
            $barang->stokPersediaan()->exists()
            || $barang->mutasiStok()->exists()
            || $barang->rincianPesananPembelian()->exists()
            || $barang->rincianPenerimaanBarang()->exists()
            || $barang->rincianPesananPenjualan()->exists()
        ) {
            return back()->with('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat stok, mutasi, atau transaksi.');
        }

        $barang->delete();

        return redirect()->route('barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}