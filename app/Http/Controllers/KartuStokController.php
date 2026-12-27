<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Gudang;
use App\Models\MutasiStok;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KartuStokController extends Controller
{
    public function index(Request $request): View
    {
        $query = MutasiStok::with(['barang', 'lokasiRak.gudang', 'pengguna'])
            ->orderByDesc('waktu_transaksi')
            ->orderByDesc('id');

        if ($request->filled('barang_id')) {
            $query->where('barang_id', (int) $request->input('barang_id'));
        }

        if ($request->filled('gudang_id')) {
            $gudangId = (int) $request->input('gudang_id');
            $query->whereHas('lokasiRak', fn($q) => $q->where('gudang_id', $gudangId));
        }

        if ($request->filled('jenis_mutasi')) {
            $query->where('jenis_mutasi', strtoupper((string) $request->input('jenis_mutasi')));
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('waktu_transaksi', '>=', $request->input('dari_tanggal'));
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('waktu_transaksi', '<=', $request->input('sampai_tanggal'));
        }

        $mutasiList = $query->limit(500)->get();

        $barangList = Barang::orderBy('nama_barang')->get();
        $gudangList = Gudang::orderBy('nama_gudang')->get();

        $ringkasan = [
            'total_masuk'  => (int) $mutasiList->where('jenis_mutasi', 'MASUK')->sum('jumlah'),
            'total_keluar' => (int) $mutasiList->where('jenis_mutasi', 'KELUAR')->sum('jumlah'),
            'total_adjust' => (int) $mutasiList->where('jenis_mutasi', 'PENYESUAIAN')->count(),
        ];

        return view('kartu_stok.index', compact(
            'mutasiList',
            'barangList',
            'gudangList',
            'ringkasan'
        ));
    }
}