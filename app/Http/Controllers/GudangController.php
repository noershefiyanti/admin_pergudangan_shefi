<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gudang;


class GudangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $gudang = Gudang::withCount('lokasiRak')
            ->orderBy('nama_gudang')
            ->get();

        return view('gudang.index', compact('gudang'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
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
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Gudang $gudang)
    {
        $validated = $request->validate([
            'kode_gudang' => ['required', 'string', 'max:20', 'unique:gudang,kode_gudang,' . $gudang->id],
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
    public function destroy(Gudang $gudang)
    {
        if ($gudang->lokasiRak()->exists() || $gudang->penghitunganFisik()->exists()) {
            return back()->with('error', 'Gudang tidak dapat dihapus karena masih memiliki lokasi rak atau riwayat audit.');
        }

        $gudang->delete();

        return redirect()->route('gudang.index')
            ->with('success', 'Data gudang berhasil dihapus.');
    }
}
