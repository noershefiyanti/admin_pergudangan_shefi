<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\PesananPembelian;
use App\Models\StokPersediaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user?->peran;

        if (!$user?->hasPeran(
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_PEMERIKSA_KUALITAS,
            Pengguna::PERAN_OPERATOR
        )) {
            abort(403, 'Peran pengguna tidak dikenali.');
        }

        $hariIni = now()->toDateString();

        // KPI 1: Total jenis barang (SKU)
        $totalBarang = Barang::count();

        // KPI 2: Barang masuk hari ini
        $masukQuery = MutasiStok::where('jenis_mutasi', MutasiStok::MUTASI_MASUK)
            ->whereDate('waktu_transaksi', $hariIni);
        $masukHariIni = (int) (clone $masukQuery)->sum('jumlah');
        $dokumenMasukHariIni = (int) (clone $masukQuery)
            ->where('jenis_dokumen', MutasiStok::DOKUMEN_PENERIMAAN)
            ->distinct('dokumen_id')
            ->count('dokumen_id');

        // KPI 3: Barang keluar hari ini
        $keluarQuery = MutasiStok::where('jenis_mutasi', MutasiStok::MUTASI_KELUAR)
            ->whereDate('waktu_transaksi', $hariIni);
        $keluarHariIni = (int) (clone $keluarQuery)->sum('jumlah');
        $dokumenKeluarHariIni = (int) (clone $keluarQuery)
            ->where('jenis_dokumen', MutasiStok::DOKUMEN_SURAT_JALAN)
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
            ->havingRaw('COALESCE(SUM(stok_persediaan.jumlah_fisik), 0) <= barang.stok_minimum')
            ->orderBy('total_stok', 'asc')
            ->get();

        // Mutasi terbaru (5 terakhir)
        $mutasiTerbaru = MutasiStok::with(['barang', 'lokasiRak'])
            ->orderByDesc('waktu_transaksi')
            ->limit(5)
            ->get();

        // PO draft / menunggu persetujuan (hanya relevan untuk manajer, admin_gudang, admin_sistem)
        $poPending = $user->hasPeran(
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_ADMIN_SISTEM
        )
            ? PesananPembelian::where('status', PesananPembelian::STATUS_DRAFT)->count()
            : 0;

        // Persentase kapasitas rak terpakai
        $totalKapasitas = (int) DB::table('lokasi_rak')->sum('kapasitas');
        $totalTerpakai = (int) StokPersediaan::sum('jumlah_fisik');
        $persenKapasitas = $totalKapasitas > 0
            ? min(100, (int) round(($totalTerpakai / $totalKapasitas) * 100))
            : 0;

        $permissions = [
            'canManageUsers'  => $user->hasPeran(Pengguna::PERAN_ADMIN_SISTEM),
            'canManageMaster' => $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG),
            'canApprovePo'    => $user->hasPeran(Pengguna::PERAN_MANAJER),
            'canInspectQc'    => $user->hasPeran(Pengguna::PERAN_PEMERIKSA_KUALITAS),
            'canOperateFloor' => $user->hasPeran(Pengguna::PERAN_OPERATOR),
        ];

        return view('dashboard', compact(
            'role',
            'permissions',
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