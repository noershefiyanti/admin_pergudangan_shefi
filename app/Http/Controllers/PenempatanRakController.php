<?php

namespace App\Http\Controllers;

use App\Models\LokasiRak;
use App\Models\MutasiStok;
use App\Models\PenerimaanBarang;
use App\Models\Pengguna;
use App\Models\PesananPembelian;
use App\Models\RincianPenerimaanBarang;
use App\Models\StokPersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenempatanRakController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user?->hasPeran(
            Pengguna::PERAN_OPERATOR,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_SISTEM
        )) {
            abort(403, 'Anda tidak memiliki akses ke penempatan rak.');
        }

        $penempatan = RincianPenerimaanBarang::with([
            'penerimaanBarang.pesananPembelian.pemasok',
            'barang',
            'lokasiRakTujuan.gudang',
        ])
            ->whereHas('penerimaanBarang', function ($q) {
                $q->whereIn('status', [
                    PenerimaanBarang::STATUS_SIAP_SIMPAN_RAK,
                    PenerimaanBarang::STATUS_SELESAI,
                ]);
            })
            ->orderByDesc('id')
            ->get();

        $rakList = LokasiRak::with('gudang')
            ->where('status_terkunci', false)
            ->orderBy('kode_rak')
            ->get();

        $canExecutePutaway = $user->hasPeran(Pengguna::PERAN_OPERATOR);

        return view('penempatan_rak.index', compact('penempatan', 'rakList', 'canExecutePutaway'));
    }

    public function updateRak(Request $request, RincianPenerimaanBarang $rincian): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_OPERATOR)) {
            abort(403, 'Hanya operator yang dapat mengubah lokasi rak tujuan.');
        }

        $validated = $request->validate([
            'lokasi_rak_tujuan_id' => ['required', 'integer', 'exists:lokasi_rak,id'],
        ], [
            'lokasi_rak_tujuan_id.required' => 'Lokasi rak tujuan wajib dipilih.',
            'lokasi_rak_tujuan_id.exists'   => 'Lokasi rak tujuan tidak valid.',
        ]);

        if ($rincian->status_penempatan === RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN) {
            return back()->with('error', 'Batch yang sudah tersimpan di rak tidak dapat dipindahkan.');
        }

        $rak = LokasiRak::findOrFail($validated['lokasi_rak_tujuan_id']);
        if ($rak->status_terkunci) {
            return back()->with('error', "Rak {$rak->kode_rak} sedang dikunci untuk audit fisik.");
        }

        $rincian->update([
            'lokasi_rak_tujuan_id' => $rak->id,
        ]);

        return back()->with('success', "Lokasi rak tujuan diperbarui ke {$rak->kode_rak}.");
    }

    public function simpan(Request $request, RincianPenerimaanBarang $rincian): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_OPERATOR)) {
            abort(403, 'Hanya operator yang dapat mengeksekusi penyimpanan ke rak.');
        }

        if ($rincian->status_penempatan === RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN) {
            return back()->with('error', 'Batch ini sudah berstatus SUDAH_DISIMPAN.');
        }

        $qtyLolos = (int) $rincian->jumlah_lolos;
        if ($qtyLolos <= 0) {
            return back()->with('error', 'Jumlah lolos QC nol; tidak ada stok yang disimpan.');
        }

        if (!$rincian->lokasi_rak_tujuan_id) {
            return back()->with('error', 'Lokasi rak tujuan wajib dipilih sebelum simpan ke rak.');
        }

        try {
            DB::transaction(function () use ($rincian, $qtyLolos, $user) {
                $detail = RincianPenerimaanBarang::with('penerimaanBarang')
                    ->where('id', $rincian->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($detail->status_penempatan === RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN) {
                    return;
                }

                $rak = LokasiRak::where('id', $detail->lokasi_rak_tujuan_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($rak->status_terkunci) {
                    abort(422, "Rak {$rak->kode_rak} sedang dikunci untuk audit fisik.");
                }

                $terpakaiRak = (int) StokPersediaan::where('lokasi_rak_id', $rak->id)
                    ->lockForUpdate()
                    ->sum('jumlah_fisik');

                if (($terpakaiRak + $qtyLolos) > (int) $rak->kapasitas) {
                    abort(422, "Kapasitas rak {$rak->kode_rak} tidak mencukupi (tersisa " . max(0, (int) $rak->kapasitas - $terpakaiRak) . ").");
                }

                $stok = StokPersediaan::where('barang_id', $detail->barang_id)
                    ->where('lokasi_rak_id', $rak->id)
                    ->where('nomor_kelompok', $detail->nomor_kelompok)
                    ->lockForUpdate()
                    ->first();

                $stokSebelum = $stok ? (int) $stok->jumlah_fisik : 0;
                $stokSesudah = $stokSebelum + $qtyLolos;

                if ($stok) {
                    $stok->update([
                        'jumlah_fisik'        => $stokSesudah,
                        'tanggal_kedaluwarsa' => $detail->tanggal_kedaluwarsa ?? $stok->tanggal_kedaluwarsa,
                    ]);
                } else {
                    StokPersediaan::create([
                        'barang_id'           => $detail->barang_id,
                        'lokasi_rak_id'       => $rak->id,
                        'nomor_kelompok'      => $detail->nomor_kelompok,
                        'tanggal_kedaluwarsa' => $detail->tanggal_kedaluwarsa,
                        'jumlah_fisik'        => $stokSesudah,
                        'jumlah_dipesan'      => 0,
                    ]);
                }

                MutasiStok::create([
                    'barang_id'       => $detail->barang_id,
                    'lokasi_rak_id'   => $rak->id,
                    'nomor_kelompok'  => $detail->nomor_kelompok,
                    'jenis_dokumen'   => MutasiStok::DOKUMEN_PENERIMAAN,
                    'dokumen_id'      => $detail->penerimaan_barang_id,
                    'jenis_mutasi'    => MutasiStok::MUTASI_MASUK,
                    'jumlah'          => $qtyLolos,
                    'stok_sebelum'    => $stokSebelum,
                    'stok_sesudah'    => $stokSesudah,
                    'pengguna_id'     => (int) $user->id ?: Auth::id(),
                    'waktu_transaksi' => now(),
                ]);

                $detail->update(['status_penempatan' => RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN]);

                $grn = PenerimaanBarang::with('rincian')
                    ->where('id', $detail->penerimaan_barang_id)
                    ->lockForUpdate()
                    ->first();

                if ($grn && $grn->rincian->isNotEmpty()) {
                    $semuaTersimpan = $grn->rincian->every(
                        fn ($r) => $r->status_penempatan === RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN
                    );

                    if ($semuaTersimpan && $grn->status !== PenerimaanBarang::STATUS_SELESAI) {
                        $grn->update(['status' => PenerimaanBarang::STATUS_SELESAI]);

                        $po = PesananPembelian::with('rincian')
                            ->where('id', $grn->pesanan_pembelian_id)
                            ->lockForUpdate()
                            ->first();

                        if ($po) {
                            $rpoMap = $po->rincian->keyBy('barang_id');
                            foreach ($grn->rincian as $itemGrn) {
                                $rpo = $rpoMap->get((int) $itemGrn->barang_id);
                                if ($rpo && (int) $itemGrn->jumlah_lolos > 0) {
                                    $rpo->increment('jumlah_diterima', (int) $itemGrn->jumlah_lolos);
                                }
                            }

                            $po->refresh();
                            $po->load('rincian');

                            $semuaPoSelesai = $po->rincian->every(
                                fn ($r) => (int) $r->jumlah_diterima >= (int) $r->jumlah_dipesan
                            );

                            $po->update([
                                'status' => $semuaPoSelesai
                                    ? PesananPembelian::STATUS_SELESAI
                                    : PesananPembelian::STATUS_DITERIMA_SEBAGIAN,
                            ]);
                        }
                    }
                }
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Batch berhasil disimpan ke rak & kartu stok diperbarui.');
    }
}