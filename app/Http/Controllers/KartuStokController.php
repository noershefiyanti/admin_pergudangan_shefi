<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Gudang;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KartuStokController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user?->hasPeran(
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_PEMERIKSA_KUALITAS,
            Pengguna::PERAN_OPERATOR
        )) {
            abort(403, 'Anda tidak memiliki akses ke kartu stok.');
        }

        $canViewAdjustment = $user->hasPeran(
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_MANAJER
        );
        $canExport = $canViewAdjustment;

        $query = MutasiStok::with(['barang', 'lokasiRak.gudang', 'pengguna'])
            ->orderByDesc('waktu_transaksi')
            ->orderByDesc('id');

        if (!$canViewAdjustment) {
            $query->where('jenis_mutasi', '!=', MutasiStok::MUTASI_PENYESUAIAN);
        }

        if ($request->filled('barang_id')) {
            $query->where('barang_id', (int) $request->input('barang_id'));
        }

        if ($request->filled('gudang_id')) {
            $gudangId = (int) $request->input('gudang_id');
            $query->whereHas('lokasiRak', fn ($q) => $q->where('gudang_id', $gudangId));
        }

        if ($request->filled('jenis_mutasi')) {
            $jenis = strtoupper((string) $request->input('jenis_mutasi'));
            $allowedJenis = [MutasiStok::MUTASI_MASUK, MutasiStok::MUTASI_KELUAR];
            if ($canViewAdjustment) {
                $allowedJenis[] = MutasiStok::MUTASI_PENYESUAIAN;
            }

            if (in_array($jenis, $allowedJenis, true)) {
                $query->where('jenis_mutasi', $jenis);
            }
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
            'total_masuk'  => (int) $mutasiList->where('jenis_mutasi', MutasiStok::MUTASI_MASUK)->sum('jumlah'),
            'total_keluar' => (int) $mutasiList->where('jenis_mutasi', MutasiStok::MUTASI_KELUAR)->sum('jumlah'),
            'total_adjust' => $canViewAdjustment
                ? (int) $mutasiList->where('jenis_mutasi', MutasiStok::MUTASI_PENYESUAIAN)->count()
                : 0,
        ];

        return view('kartu_stok.index', compact(
            'mutasiList',
            'barangList',
            'gudangList',
            'ringkasan',
            'canViewAdjustment',
            'canExport'
        ));
    }
}