<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LokasiRak;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LokasiRakController extends Controller
{
    private function ensureAdminSistem(
        Request $request,
        string $message = 'Hanya admin sistem yang dapat mengelola lokasi rak.'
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
            abort(403, 'Anda tidak memiliki akses ke lokasi rak.');
        }

        $lokasiRak = LokasiRak::with('gudang')
            ->withSum('stokPersediaan as total_terisi', 'jumlah_fisik')
            ->orderBy('kode_rak')
            ->get();

        $gudangList = Gudang::orderBy('nama_gudang')->get();
        $canManage = $user->hasPeran(Pengguna::PERAN_ADMIN_SISTEM);

        return view('lokasi_rak.index', compact('lokasiRak', 'gudangList', 'canManage'));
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
            'gudang_id' => ['required', 'integer', 'exists:gudang,id'],
            'zona'      => ['required', 'string', 'max:50'],
            'kode_rak'  => ['required', 'string', 'max:30', 'unique:lokasi_rak,kode_rak'],
            'kapasitas' => ['required', 'integer', 'min:1'],
        ], [
            'gudang_id.required' => 'Gudang wajib dipilih.',
            'gudang_id.exists'   => 'Gudang tidak valid.',
            'zona.required'      => 'Zona wajib diisi.',
            'kode_rak.required'  => 'Kode rak wajib diisi.',
            'kode_rak.unique'    => 'Kode rak sudah digunakan.',
            'kapasitas.required' => 'Kapasitas wajib diisi.',
            'kapasitas.min'      => 'Kapasitas minimal 1.',
        ]);

        LokasiRak::create($validated);

        return redirect()->route('lokasi-rak.index')
            ->with('success', 'Lokasi rak berhasil ditambahkan.');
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
    public function update(Request $request, LokasiRak $lokasiRak): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        $validated = $request->validate([
            'gudang_id'       => ['required', 'integer', 'exists:gudang,id'],
            'zona'            => ['required', 'string', 'max:50'],
            'kode_rak'        => [
                'required',
                'string',
                'max:30',
                Rule::unique('lokasi_rak', 'kode_rak')->ignore($lokasiRak->id),
            ],
            'kapasitas'       => ['required', 'integer', 'min:1'],
            'status_terkunci' => ['nullable', 'boolean'],
        ], [
            'gudang_id.required' => 'Gudang wajib dipilih.',
            'gudang_id.exists'   => 'Gudang tidak valid.',
            'zona.required'      => 'Zona wajib diisi.',
            'kode_rak.required'  => 'Kode rak wajib diisi.',
            'kode_rak.unique'    => 'Kode rak sudah digunakan.',
            'kapasitas.required' => 'Kapasitas wajib diisi.',
            'kapasitas.min'      => 'Kapasitas minimal 1.',
        ]);

        $validated['status_terkunci'] = $request->boolean('status_terkunci');

        $lokasiRak->update($validated);

        return redirect()->route('lokasi-rak.index')
            ->with('success', 'Lokasi rak berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, LokasiRak $lokasiRak): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        if ($lokasiRak->stokPersediaan()->exists() || $lokasiRak->mutasiStok()->exists()) {
            return back()->with('error', 'Lokasi rak tidak dapat dihapus karena sudah berisi stok atau riwayat mutasi.');
        }

        $lokasiRak->delete();

        return redirect()->route('lokasi-rak.index')
            ->with('success', 'Lokasi rak berhasil dihapus.');
    }
}