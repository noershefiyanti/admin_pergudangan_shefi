<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemasokController extends Controller
{
    private function ensureAdminGudang(
        Request $request,
        string $message = 'Hanya admin gudang yang dapat mengelola data pemasok.'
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
            abort(403, 'Anda tidak memiliki akses ke data pemasok.');
        }

        $pemasok = Pemasok::withCount('pesananPembelian')
            ->orderBy('nama_pemasok')
            ->get();

        $canManage = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('pemasok.index', compact('pemasok', 'canManage'));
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
    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'kode_pemasok' => ['required', 'string', 'max:30', 'unique:pemasok,kode_pemasok'],
            'nama_pemasok' => ['required', 'string', 'max:150'],
            'telepon'      => ['nullable', 'string', 'max:25'],
            'alamat'       => ['nullable', 'string'],
        ], [
            'kode_pemasok.required' => 'Kode pemasok wajib diisi.',
            'kode_pemasok.unique'   => 'Kode pemasok sudah digunakan.',
            'nama_pemasok.required' => 'Nama pemasok wajib diisi.',
        ]);

        Pemasok::create($validated);

        return redirect()->route('pemasok.index')
            ->with('success', 'Data pemasok berhasil ditambahkan.');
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
    public function update(Request $request, Pemasok $pemasok): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'kode_pemasok' => [
                'required',
                'string',
                'max:30',
                Rule::unique('pemasok', 'kode_pemasok')->ignore($pemasok->id),
            ],
            'nama_pemasok' => ['required', 'string', 'max:150'],
            'telepon'      => ['nullable', 'string', 'max:25'],
            'alamat'       => ['nullable', 'string'],
        ], [
            'kode_pemasok.required' => 'Kode pemasok wajib diisi.',
            'kode_pemasok.unique'   => 'Kode pemasok sudah digunakan.',
            'nama_pemasok.required' => 'Nama pemasok wajib diisi.',
        ]);

        $pemasok->update($validated);

        return redirect()->route('pemasok.index')
            ->with('success', 'Data pemasok berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Pemasok $pemasok): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        if ($pemasok->pesananPembelian()->exists()) {
            return back()->with('error', 'Pemasok tidak dapat dihapus karena sudah memiliki riwayat Pesanan Pembelian (PO).');
        }

        $pemasok->delete();

        return redirect()->route('pemasok.index')
            ->with('success', 'Data pemasok berhasil dihapus.');
    }
}