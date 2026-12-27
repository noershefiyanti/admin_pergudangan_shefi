<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;
use Illuminate\Http\Request;

class PemasokController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $pemasok = Pemasok::withCount('pesananPembelian')
            ->orderBy('nama_pemasok')
            ->get();

        return view('pemasok.index', compact('pemasok'));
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
    public function update(Request $request, Pemasok $pemasok)
    {
        $validated = $request->validate([
            'kode_pemasok' => ['required', 'string', 'max:30', 'unique:pemasok,kode_pemasok,' . $pemasok->id],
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
    public function destroy(Pemasok $pemasok)
    {
        if ($pemasok->pesananPembelian()->exists()) {
            return back()->with('error', 'Pemasok tidak dapat dihapus karena sudah memiliki riwayat Pesanan Pembelian (PO).');
        }

        $pemasok->delete();

        return redirect()->route('pemasok.index')
            ->with('success', 'Data pemasok berhasil dihapus.');
    }   
}
