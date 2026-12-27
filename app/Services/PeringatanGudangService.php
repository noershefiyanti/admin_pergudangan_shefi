<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DaftarAmbilBarang;
use App\Models\LokasiRak;
use App\Models\PenerimaanBarang;
use App\Models\Pengguna;
use App\Models\PesananPembelian;
use App\Models\PesananPenjualan;
use App\Models\RincianPenerimaanBarang;
use App\Models\StokPersediaan;
use App\Models\SuratJalan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class PeringatanGudangService
{
    public const PERAN_LIST = [
        Pengguna::PERAN_ADMIN_SISTEM,
        Pengguna::PERAN_MANAJER,
        Pengguna::PERAN_ADMIN_GUDANG,
        Pengguna::PERAN_PEMERIKSA_KUALITAS,
        Pengguna::PERAN_OPERATOR,
    ];

    public function ambilUntukPengguna(?Pengguna $user): array
    {
        if (!$user || !$user->aktif) {
            return ['items' => [], 'total' => 0];
        }

        $peran = strtolower((string) ($user->peran ?? Pengguna::PERAN_OPERATOR));
        $cacheKey = $this->cacheKey($peran, $peran === Pengguna::PERAN_PEMERIKSA_KUALITAS ? (int) $user->id : null);

        return Cache::remember($cacheKey, now()->addSeconds(30), function () use ($user, $peran) {
            $items = [];

            $canStok       = $user->hasPeran(Pengguna::PERAN_MANAJER, Pengguna::PERAN_ADMIN_GUDANG);
            $canQc         = $user->hasPeran(Pengguna::PERAN_PEMERIKSA_KUALITAS);
            $canApprovePo  = $user->hasPeran(Pengguna::PERAN_MANAJER);
            $canManageSoSj = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG);
            $canPutaway    = $user->hasPeran(Pengguna::PERAN_OPERATOR);
            $canPick       = $user->hasPeran(Pengguna::PERAN_OPERATOR);
            $canAudit      = $user->hasPeran(Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_MANAJER, Pengguna::PERAN_PEMERIKSA_KUALITAS, Pengguna::PERAN_OPERATOR);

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

            if ($canApprovePo) {
                $poDraft = PesananPembelian::query()
                    ->where('status', PesananPembelian::STATUS_DRAFT)
                    ->count();

                if ($poDraft > 0) {
                    $items[] = [
                        'judul'   => "{$poDraft} PO menunggu persetujuan",
                        'detail'  => 'Periksa draf PO sebelum masuk ke proses penerimaan (GRN).',
                        'tingkat' => 'warning',
                        'url'     => Route::has('pesanan-pembelian.index') ? route('pesanan-pembelian.index') : '#',
                    ];
                }
            }

            if ($canQc) {
                $grnQc = PenerimaanBarang::query()
                    ->where('status', PenerimaanBarang::STATUS_MENUNGGU_QC)
                    ->where(function ($q) use ($user) {
                        $q->whereNull('diterima_oleh')
                            ->orWhere('diterima_oleh', '!=', $user->id);
                    })
                    ->count();

                if ($grnQc > 0) {
                    $items[] = [
                        'judul'   => "{$grnQc} GRN menunggu verifikasi QC",
                        'detail'  => 'Tersedia untuk pemeriksaan kualitas sesuai aturan SoD.',
                        'tingkat' => 'warning',
                        'url'     => Route::has('penerimaan-barang.index') ? route('penerimaan-barang.index') : '#',
                    ];
                }
            }

            if ($canPutaway) {
                $pendingPutaway = RincianPenerimaanBarang::query()
                    ->where('jumlah_lolos', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('status_penempatan')
                            ->orWhere('status_penempatan', '!=', RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN);
                    })
                    ->whereHas('penerimaanBarang', function ($q) {
                        $q->whereIn('status', [
                            PenerimaanBarang::STATUS_SIAP_SIMPAN_RAK,
                            PenerimaanBarang::STATUS_SELESAI,
                        ]);
                    })
                    ->count();

                if ($pendingPutaway > 0) {
                    $items[] = [
                        'judul'   => "{$pendingPutaway} batch menunggu penempatan rak",
                        'detail'  => 'Barang lolos QC siap disimpan ke lokasi rak.',
                        'tingkat' => 'info',
                        'url'     => Route::has('penempatan-rak.index') ? route('penempatan-rak.index') : '#',
                    ];
                }
            }

            if ($canPick) {
                $pendingPick = DaftarAmbilBarang::query()
                    ->where('status', DaftarAmbilBarang::STATUS_MENUNGGU)
                    ->whereHas('pesananPenjualan', fn ($q) => $q->where('status', PesananPenjualan::STATUS_PENGAMBILAN))
                    ->count();

                if ($pendingPick > 0) {
                    $items[] = [
                        'judul'   => "{$pendingPick} tugas ambil barang menunggu",
                        'detail'  => 'SO berstatus PENGAMBILAN perlu konfirmasi operator.',
                        'tingkat' => 'warning',
                        'url'     => Route::has('daftar-ambil.index') ? route('daftar-ambil.index') : '#',
                    ];
                }
            }

            if ($canManageSoSj) {
                $pendingSj = PesananPenjualan::query()
                    ->where('status', PesananPenjualan::STATUS_DIKEMAS)
                    ->whereDoesntHave('suratJalan')
                    ->count();

                if ($pendingSj > 0) {
                    $items[] = [
                        'judul'   => "{$pendingSj} SO siap dibuatkan surat jalan",
                        'detail'  => 'Barang sudah dikemas dan menunggu penerbitan SJ.',
                        'tingkat' => 'info',
                        'url'     => Route::has('surat-jalan.index') ? route('surat-jalan.index') : '#',
                    ];
                }

                $siapKirim = SuratJalan::query()
                    ->where('status', SuratJalan::STATUS_SIAP_KIRIM)
                    ->count();

                if ($siapKirim > 0) {
                    $items[] = [
                        'judul'   => "{$siapKirim} surat jalan siap kirim",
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

            if ($user->hasPeran(Pengguna::PERAN_ADMIN_SISTEM)) {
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

            $sliced = array_slice($items, 0, 8);

            return [
                'items' => $sliced,
                'total' => count($sliced),
            ];
        });
    }

    public function bersihkanCache(?string $peran = null, ?int $userId = null): void
    {
        if ($peran !== null) {
            Cache::forget($this->cacheKey(strtolower($peran), $userId));
            return;
        }

        foreach (self::PERAN_LIST as $role) {
            Cache::forget($this->cacheKey($role, null));
        }
    }

    private function cacheKey(string $peran, ?int $userId = null): string
    {
        return $userId !== null
            ? "wms_peringatan_gudang_{$peran}_u{$userId}"
            : "wms_peringatan_gudang_{$peran}";
    }
}