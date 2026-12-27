<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriBarangController extends Controller
{
    private function ensureAdminGudang(
        Request $request,
        string $message = 'Hanya admin gudang yang dapat mengelola kategori barang.'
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
            abort(403, 'Anda tidak memiliki akses ke kategori barang.');
        }

        $kategori = KategoriBarang::withCount('barang')
            ->orderBy('nama_kategori')
            ->get();

        $canManage = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('kategori_barang.index', compact('kategori', 'canManage'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): never
    {
        $this->ensureAdminGudang($request);
        abort(404);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_barang,nama_kategori'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique'   => 'Nama kategori sudah ada.',
        ]);

        $kategori = KategoriBarang::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'id'   => (string) $kategori->id,
                'nama' => $kategori->nama_kategori,
            ], 201);
        }

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): never
    {
        abort(404);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, string $id): never
    {
        $this->ensureAdminGudang($request);
        abort(404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, KategoriBarang $kategoriBarang): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori_barang', 'nama_kategori')->ignore($kategoriBarang->id),
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique'   => 'Nama kategori sudah ada.',
        ]);

        $kategoriBarang->update($validated);

        return redirect()->route('kategori-barang.index')
            ->with('success', 'Kategori barang berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, KategoriBarang $kategoriBarang): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        if ($kategoriBarang->barang()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.');
        }

        $kategoriBarang->delete();

        return redirect()->route('kategori-barang.index')
            ->with('success', 'Kategori barang berhasil dihapus.');
    }
}