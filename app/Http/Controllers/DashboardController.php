<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\PesananPembelian;
use App\Models\StokPersediaan;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = now()->toDateString();

        // KPI 1: Total jenis barang (SKU)
        $totalBarang = Barang::count();

        // KPI 2: Barang masuk hari ini
        $masukHariIni = MutasiStok::where('jenis_mutasi', 'MASUK')
            ->whereDate('waktu_transaksi', $hariIni)
            ->sum('jumlah');
        $dokumenMasukHariIni = MutasiStok::where('jenis_mutasi', 'MASUK')
            ->whereDate('waktu_transaksi', $hariIni)
            ->distinct('dokumen_id')
            ->count('dokumen_id');

        // KPI 3: Barang keluar hari ini
        $keluarHariIni = MutasiStok::where('jenis_mutasi', 'KELUAR')
            ->whereDate('waktu_transaksi', $hariIni)
            ->sum('jumlah');
        $dokumenKeluarHariIni = MutasiStok::where('jenis_mutasi', 'KELUAR')
            ->whereDate('waktu_transaksi', $hariIni)
            ->distinct('dokumen_id')
            ->count('dokumen_id');

        // KPI 4: Daftar barang dengan stok di bawah/sama dengan stok_minimum
        $stokMenipis = DB::table('barang')
            ->leftJoin('stok_persediaan', 'barang.id', '=', 'stok_persediaan.barang_id')
            ->leftJoin('lokasi_rak', 'stok_persediaan.lokasi_rak_id', '=', 'lokasi_rak.id')
            ->select(
                'barang.id',
                'barang.nama_barang',
                'barang.satuan',
                'barang.stok_minimum',
                DB::raw('COALESCE(SUM(stok_persediaan.jumlah_fisik), 0) as total_stok'),
                DB::raw('COALESCE(MAX(lokasi_rak.kode_rak), "-") as kode_rak')
            )
            ->groupBy('barang.id', 'barang.nama_barang', 'barang.satuan', 'barang.stok_minimum')
            ->havingRaw('total_stok <= barang.stok_minimum')
            ->orderBy('total_stok', 'asc')
            ->get();

        // Mutasi terbaru (5 terakhir)
        $mutasiTerbaru = MutasiStok::with(['barang', 'lokasiRak'])
            ->orderByDesc('waktu_transaksi')
            ->limit(5)
            ->get();

        // PO menunggu persetujuan (untuk notifikasi header)
        $poPending = PesananPembelian::where('status', 'MENUNGGU_PERSETUJUAN')->count();

        // Persentase kapasitas rak terpakai
        $totalKapasitas = DB::table('lokasi_rak')->sum('kapasitas');$totalTerpakai = StokPersediaan::sum('jumlah_fisik');
        $persenKapasitas =$totalKapasitas > 0
            ? min(100, round(($totalTerpakai / $totalKapasitas) * 100))
            : 0;

        return view('dashboard', compact(
            'totalBarang',
            'masukHariIni',
            'dokumenMasukHariIni',
            'keluarHariIni',
            'dokumenKeluarHariIni',
            'stokMenipis',
            'mutasiTerbaru',
            'poPending',
            'persenKapasitas'
        ));
    }
}