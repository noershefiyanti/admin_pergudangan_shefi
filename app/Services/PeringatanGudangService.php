<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DaftarAmbilBarang;
use App\Models\LokasiRak;
use App\Models\Pengguna;
use App\Models\RincianPenerimaanBarang;
use App\Models\StokPersediaan;
use App\Models\SuratJalan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class PeringatanGudangService
{
    public const PERAN_LIST = [
        'admin_sistem',
        'manajer',
        'admin_gudang',
        'pemeriksa_kualitas',
        'operator',
    ];

    public function ambilUntukPengguna(?Pengguna $user): array
    {
        if (!$user) {
            return ['items' => [], 'total' => 0];
        }

        $peran = strtolower((string) ($user->peran ?? 'operator'));
        $cacheKey = $this->cacheKey($peran);

        return Cache::remember($cacheKey, now()->addSeconds(30), function () use ($peran) {
            $items = [];

            $canStok     = in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang', 'pemeriksa_kualitas'], true);
            $canInbound  = in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang', 'pemeriksa_kualitas'], true);
            $canOutbound = in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang', 'operator'], true);
            $canAudit    = in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang', 'pemeriksa_kualitas'], true);

            if ($canStok) {
                $stokPerBarang = StokPersediaan::query()
                    ->select('barang_id', DB::raw('SUM(jumlah_fisik) as total_fisik'))
                    ->groupBy('barang_id')
                    ->pluck('total_fisik', 'barang_id');

                $barangMenipis = Barang::query()
                    ->where('stok_minimum', '>', 0)
                    ->get(['id', 'kode_sku', 'nama_barang', 'satuan', 'stok_minimum'])
                    ->filter(fn ($b) => (int) ($stokPerBarang[$b->id] ?? 0) <= (int) $b->stok_minimum)
                    ->take(3);

                foreach ($barangMenipis as $b) {
                    $fisik = (int) ($stokPerBarang[$b->id] ?? 0);
                    $items[] = [
                        'judul'   => "Stok menipis: {$b->nama_barang}",
                        'detail'  => "SKU {$b->kode_sku} • Sisa {$fisik}/{$b->stok_minimum} {$b->satuan}",
                        'tingkat' => $fisik === 0 ? 'danger' : 'warning',
                        'url'     => Route::has('barang.index') ? route('barang.index') : '#',
                    ];
                }

                $batasExp = now()->addDays(30)->toDateString();
                $expBatches = StokPersediaan::with(['barang', 'lokasiRak'])
                    ->where('jumlah_fisik', '>', 0)
                    ->whereNotNull('tanggal_kedaluwarsa')
                    ->whereDate('tanggal_kedaluwarsa', '<=', $batasExp)
                    ->orderBy('tanggal_kedaluwarsa')
                    ->limit(3)
                    ->get();

                foreach ($expBatches as $batch) {
                    $tgl = $batch->tanggal_kedaluwarsa->format('d M Y');
                    $sudahLewat = $batch->tanggal_kedaluwarsa->isPast();
                    $items[] = [
                        'judul'   => $sudahLewat
                            ? "Batch kedaluwarsa: {$batch->nomor_kelompok}"
                            : "Segera kedaluwarsa: {$batch->nomor_kelompok}",
                        'detail'  => ($batch->barang->nama_barang ?? '-') . ' • Rak ' . ($batch->lokasiRak->kode_rak ?? '-') . " • {$tgl}",
                        'tingkat' => $sudahLewat ? 'danger' : 'warning',
                        'url'     => Route::has('kartu-stok.index') ? route('kartu-stok.index') : '#',
                    ];
                }
            }

            if ($canInbound) {
                $pendingPutaway = RincianPenerimaanBarang::query()
                    ->where('jumlah_lolos', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('status_penempatan')
                            ->orWhere('status_penempatan', '!=', 'SELESAI');
                    })
                    ->count();

                if ($pendingPutaway > 0) {
                    $items[] = [
                        'judul'   => "{$pendingPutaway} item menunggu penempatan rak",
                        'detail'  => 'Barang lolos QC belum selesai di-putaway ke lokasi rak.',
                        'tingkat' => 'info',
                        'url'     => Route::has('penempatan-rak.index') ? route('penempatan-rak.index') : '#',
                    ];
                }
            }

            if ($canOutbound) {
                $pendingPick = DaftarAmbilBarang::query()
                    ->where('status', 'MENUNGGU')
                    ->whereHas('pesananPenjualan', fn ($q) => $q->where('status', 'PENGAMBILAN'))
                    ->count();

                if ($pendingPick > 0) {
                    $items[] = [
                        'judul'   => "{$pendingPick} tugas ambil barang menunggu",
                        'detail'  => 'SO berstatus PENGAMBILAN perlu konfirmasi operator.',
                        'tingkat' => 'warning',
                        'url'     => Route::has('daftar-ambil.index') ? route('daftar-ambil.index') : '#',
                    ];
                }

                $pendingSj = SuratJalan::query()
                    ->where('status', 'SIAP_KIRIM')
                    ->count();

                if ($pendingSj > 0) {
                    $items[] = [
                        'judul'   => "{$pendingSj} surat jalan siap kirim",
                        'detail'  => 'Menunggu konfirmasi pengiriman menjadi TERKIRIM.',
                        'tingkat' => 'info',
                        'url'     => Route::has('surat-jalan.index') ? route('surat-jalan.index') : '#',
                    ];
                }
            }

            if ($canAudit) {
                $rakTerkunci = LokasiRak::query()->where('status_terkunci', true)->count();
                if ($rakTerkunci > 0) {
                    $items[] = [
                        'judul'   => "{$rakTerkunci} rak terkunci audit fisik",
                        'detail'  => 'Mutasi & picking pada rak ini dibekukan sementara.',
                        'tingkat' => 'warning',
                        'url'     => Route::has('audit-fisik.index') ? route('audit-fisik.index') : '#',
                    ];
                }
            }

            if ($peran === 'admin_sistem') {
                $akunNonaktif = Pengguna::query()->where('aktif', false)->count();
                if ($akunNonaktif > 0) {
                    $items[] = [
                        'judul'   => "{$akunNonaktif} akun pengguna nonaktif",
                        'detail'  => 'Periksa status akses pada Manajemen Pengguna.',
                        'tingkat' => 'info',
                        'url'     => Route::has('pengguna.index') ? route('pengguna.index') : '#',
                    ];
                }
            }

            return [
                'items' => array_slice($items, 0, 8),
                'total' => count($items),
            ];
        });
    }

    public function bersihkanCache(?string $peran = null): void
    {
        if ($peran !== null) {
            Cache::forget($this->cacheKey(strtolower($peran)));
            return;
        }

        foreach (self::PERAN_LIST as $role) {
            Cache::forget($this->cacheKey($role));
        }
    }

    private function cacheKey(string $peran): string
    {
        return "wms_peringatan_gudang_{$peran}";
    }
}