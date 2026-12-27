<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GudangController extends Controller
{
    private function ensureAdminSistem(
        Request $request,
        string $message = 'Hanya admin sistem yang dapat mengelola data gudang.'
    ): void {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_ADMIN_SISTEM)) {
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
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_OPERATOR
        )) {
            abort(403, 'Anda tidak memiliki akses ke data gudang.');
        }

        $gudang = Gudang::withCount('lokasiRak')
            ->orderBy('nama_gudang')
            ->get();

        $canManage = $user->hasPeran(Pengguna::PERAN_ADMIN_SISTEM);

        return view('gudang.index', compact('gudang', 'canManage'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): never
    {
        $this->ensureAdminSistem($request);
        abort(404);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        $validated = $request->validate([
            'kode_gudang' => ['required', 'string', 'max:20', 'unique:gudang,kode_gudang'],
            'nama_gudang' => ['required', 'string', 'max:100'],
            'alamat'      => ['nullable', 'string'],
        ], [
            'kode_gudang.required' => 'Kode gudang wajib diisi.',
            'kode_gudang.unique'   => 'Kode gudang sudah digunakan.',
            'nama_gudang.required' => 'Nama gudang wajib diisi.',
        ]);

        Gudang::create($validated);

        return redirect()->route('gudang.index')
            ->with('success', 'Data gudang berhasil ditambahkan.');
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
        $this->ensureAdminSistem($request);
        abort(404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Gudang $gudang): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        $validated = $request->validate([
            'kode_gudang' => ['required', 'string', 'max:20', Rule::unique('gudang', 'kode_gudang')->ignore($gudang->id)],
            'nama_gudang' => ['required', 'string', 'max:100'],
            'alamat'      => ['nullable', 'string'],
        ], [
            'kode_gudang.required' => 'Kode gudang wajib diisi.',
            'kode_gudang.unique'   => 'Kode gudang sudah digunakan.',
            'nama_gudang.required' => 'Nama gudang wajib diisi.',
        ]);

        $gudang->update($validated);

        return redirect()->route('gudang.index')
            ->with('success', 'Data gudang berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Gudang $gudang): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        if ($gudang->lokasiRak()->exists() || $gudang->penghitunganFisik()->exists()) {
            return back()->with('error', 'Gudang tidak dapat dihapus karena masih memiliki lokasi rak atau riwayat audit.');
        }

        $gudang->delete();

        return redirect()->route('gudang.index')
            ->with('success', 'Data gudang berhasil dihapus.');
    }
}