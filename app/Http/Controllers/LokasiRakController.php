<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LokasiRak;
use Illuminate\Http\Request;

class LokasiRakController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $lokasiRak = LokasiRak::with('gudang')
            ->withSum('stokPersediaan as total_terisi', 'jumlah_fisik')
            ->orderBy('kode_rak')
            ->get();

        $gudangList = Gudang::orderBy('nama_gudang')->get();

        return view('lokasi_rak.index', compact('lokasiRak', 'gudangList'));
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
            'gudang_id' => ['required', 'exists:gudang,id'],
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
    public function update(Request $request, LokasiRak $lokasiRak)
    {
        $validated = $request->validate([
            'gudang_id'       => ['required', 'exists:gudang,id'],
            'zona'            => ['required', 'string', 'max:50'],
            'kode_rak'        => ['required', 'string', 'max:30', 'unique:lokasi_rak,kode_rak,' . $lokasiRak->id],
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
    public function destroy(LokasiRak $lokasiRak)
    {
        if ($lokasiRak->stokPersediaan()->exists() || $lokasiRak->mutasiStok()->exists()) {
            return back()->with('error', 'Lokasi rak tidak dapat dihapus karena sudah berisi stok atau riwayat mutasi.');
        }

        $lokasiRak->delete();

        return redirect()->route('lokasi-rak.index')
            ->with('success', 'Lokasi rak berhasil dihapus.');
    }
}
