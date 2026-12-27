<?php

namespace App\Http\Controllers;

use App\Models\LokasiRak;
use App\Models\MutasiStok;
use App\Models\PenerimaanBarang;
use App\Models\PesananPembelian;
use App\Models\StokPersediaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenerimaanBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $penerimaan = PenerimaanBarang::with([
            'pesananPembelian.pemasok',
            'penerima',
            'pemeriksa',
            'rincian.barang',
            'rincian.lokasiRakTujuan',
        ])
            ->orderByDesc('dibuat_pada')
            ->get();

        $poAktif = PesananPembelian::with(['pemasok', 'rincian.barang'])
            ->whereIn('status', ['disetujui', 'diterima_sebagian'])
            ->orderByDesc('id')
            ->get();

        $rakList = LokasiRak::with('gudang')
            ->where('status_terkunci', false)
            ->orderBy('kode_rak')
            ->get();

        $prefix = 'GRN-' . now()->format('Ymd') . '-';
        $last = PenerimaanBarang::where('nomor_penerimaan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_penerimaan, -3)) + 1 : 1;
        $suggestedNomor = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        return view('penerimaan_barang.index', compact(
            'penerimaan',
            'poAktif',
            'rakList',
            'suggestedNomor'
        ));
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
            'nomor_penerimaan'              => ['required', 'string', 'max:50', 'unique:penerimaan_barang,nomor_penerimaan'],
            'pesanan_pembelian_id'        => ['required', 'exists:pesanan_pembelian,id'],
            'tanggal_terima'                => ['required', 'date'],
            'nomor_surat_jalan_pemasok'     => ['required', 'string', 'max:100'],
            'items'                         => ['required', 'array', 'min:1'],
            'items.*.barang_id'             => ['required', 'exists:barang,id'],
            'items.*.lokasi_rak_tujuan_id'  => ['nullable', 'exists:lokasi_rak,id'],
            'items.*.nomor_kelompok'        => ['required', 'string', 'max:50'],
            'items.*.tanggal_kedaluwarsa'   => ['nullable', 'date'],
            'items.*.jumlah_lolos'          => ['required', 'integer', 'min:0'],
            'items.*.jumlah_ditolak'        => ['required', 'integer', 'min:0'],
        ], [
            'nomor_penerimaan.required'             => 'Nomor penerimaan wajib diisi.',
            'nomor_penerimaan.unique'               => 'Nomor penerimaan sudah digunakan.',
            'pesanan_pembelian_id.required'         => 'PO wajib dipilih.',
            'nomor_surat_jalan_pemasok.required'    => 'Nomor surat jalan pemasok wajib diisi.',
        ]);

        DB::transaction(function () use ($validated) {
            $po = PesananPembelian::with('rincian')
                ->where('id', $validated['pesanan_pembelian_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($po->status, ['disetujui', 'diterima_sebagian'], true)) {
                abort(422, 'PO belum berstatus disetujui atau diterima sebagian.');
            }

            $grn = PenerimaanBarang::create([
                'nomor_penerimaan'          => $validated['nomor_penerimaan'],
                'pesanan_pembelian_id'    => $po->id,
                'tanggal_terima'            => $validated['tanggal_terima'],
                'nomor_surat_jalan_pemasok' => $validated['nomor_surat_jalan_pemasok'],
                'status'                    => 'MENUNGGU_QC',
                'diterima_oleh'             => Auth::id(),
                'diperiksa_oleh'            => null,
            ]);

            $rincianMap = $po->rincian->keyBy('barang_id');

            foreach ($validated['items'] as $item) {
                $lolos = (int) $item['jumlah_lolos'];
                $ditolak = (int) $item['jumlah_ditolak'];

                if ($lolos === 0 && $ditolak === 0) {
                    continue;
                }

                $rpo = $rincianMap->get((int) $item['barang_id']);
                if ($rpo) {
                    $sisaPo = max(0, (int) $rpo->jumlah_dipesan - (int) $rpo->jumlah_diterima);
                    if ($lolos > $sisaPo) {
                        abort(422, 'Jumlah lolos melebihi sisa pesanan PO.');
                    }
                }

                $grn->rincian()->create([
                    'barang_id'              => $item['barang_id'],
                    'lokasi_rak_tujuan_id'   => $item['lokasi_rak_tujuan_id'] ?? null,
                    'nomor_kelompok'         => $item['nomor_kelompok'],
                    'tanggal_kedaluwarsa'    => $item['tanggal_kedaluwarsa'] ?? null,
                    'jumlah_lolos'           => $lolos,
                    'jumlah_ditolak'         => $ditolak,
                    'status_penempatan'      => 'BELUM_DISIMPAN',
                ]);
            }
        });

        return redirect()->route('penerimaan-barang.index')
            ->with('success', 'Dokumen penerimaan barang (GRN) berhasil dibuat dan menunggu QC.');
    }

    public function verifikasiQc(PenerimaanBarang $penerimaanBarang)
    {
        if ($penerimaanBarang->status !== 'MENUNGGU_QC') {
            return back()->with('error', 'Hanya GRN berstatus MENUNGGU_QC yang dapat diverifikasi.');
        }

        $penerimaanBarang->update([
            'status'         => 'SIAP_SIMPAN_RAK',
            'diperiksa_oleh' => Auth::id(),
        ]);

        return redirect()->route('penerimaan-barang.index')
            ->with('success', "QC {$penerimaanBarang->nomor_penerimaan} selesai. Siap disimpan ke rak.");
    }

    public function simpanKeRak(PenerimaanBarang $penerimaanBarang)
    {
        if ($penerimaanBarang->status !== 'SIAP_SIMPAN_RAK') {
            return back()->with('error', 'GRN harus berstatus SIAP_SIMPAN_RAK sebelum disimpan.');
        }

        DB::transaction(function () use ($penerimaanBarang) {
            $grn = PenerimaanBarang::with(['rincian', 'pesananPembelian.rincian'])
                ->where('id', $penerimaanBarang->id)
                ->lockForUpdate()
                ->firstOrFail();

            $rpoMap = $grn->pesananPembelian->rincian->keyBy('barang_id');

            foreach ($grn->rincian as $rincian) {
                if ($rincian->status_penempatan === 'SUDAH_DISIMPAN') {
                    continue;
                }

                $qtyLolos = (int) $rincian->jumlah_lolos;
                if ($qtyLolos > 0) {
                    if (!$rincian->lokasi_rak_tujuan_id) {
                        abort(422, 'Lokasi rak tujuan wajib dipilih sebelum simpan ke rak.');
                    }

                    $rak = LokasiRak::where('id', $rincian->lokasi_rak_tujuan_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($rak->status_terkunci) {
                        abort(422, "Rak {$rak->kode_rak} sedang dikunci untuk audit fisik.");
                    }

                    $stok = StokPersediaan::where('barang_id', $rincian->barang_id)
                        ->where('lokasi_rak_id', $rak->id)
                        ->where('nomor_kelompok', $rincian->nomor_kelompok)
                        ->lockForUpdate()
                        ->first();

                    $stokSebelum = $stok ? (int) $stok->jumlah_fisik : 0;
                    $stokSesudah = $stokSebelum + $qtyLolos;

                    if ($stok) {
                        $stok->update([
                            'jumlah_fisik'        => $stokSesudah,
                            'tanggal_kedaluwarsa' => $rincian->tanggal_kedaluwarsa ?? $stok->tanggal_kedaluwarsa,
                        ]);
                    } else {
                        StokPersediaan::create([
                            'barang_id'           => $rincian->barang_id,
                            'lokasi_rak_id'       => $rak->id,
                            'nomor_kelompok'      => $rincian->nomor_kelompok,
                            'tanggal_kedaluwarsa' => $rincian->tanggal_kedaluwarsa,
                            'jumlah_fisik'        => $stokSesudah,
                            'jumlah_dipesan'      => 0,
                        ]);
                    }

                    MutasiStok::create([
                        'barang_id'       => $rincian->barang_id,
                        'lokasi_rak_id'   => $rak->id,
                        'nomor_kelompok'  => $rincian->nomor_kelompok,
                        'jenis_dokumen'   => 'PENERIMAAN',
                        'dokumen_id'      => $grn->id,
                        'jenis_mutasi'    => 'MASUK',
                        'jumlah'          => $qtyLolos,
                        'stok_sebelum'    => $stokSebelum,
                        'stok_sesudah'    => $stokSesudah,
                        'pengguna_id'     => Auth::id(),
                        'waktu_transaksi' => now(),
                    ]);

                    $rpo = $rpoMap->get((int) $rincian->barang_id);
                    if ($rpo) {
                        $rpo->increment('jumlah_diterima', $qtyLolos);
                    }
                }

                $rincian->update(['status_penempatan' => 'SUDAH_DISIMPAN']);
            }

            $grn->update(['status' => 'SELESAI']);

            $po = PesananPembelian::with('rincian')
                ->where('id', $grn->pesanan_pembelian_id)
                ->lockForUpdate()
                ->firstOrFail();

            $semuaSelesai = $po->rincian->every(
                fn($r) => (int) $r->jumlah_diterima >= (int) $r->jumlah_dipesan
            );
 
            $po->update([
                'status' => $semuaSelesai ? 'selesai' : 'diterima_sebagian',
            ]);
        });

        return redirect()->route('penerimaan-barang.index')
            ->with('success', "Barang dari {$penerimaanBarang->nomor_penerimaan} berhasil disimpan ke rak & kartu stok diperbarui.");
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
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PenerimaanBarang $penerimaanBarang)
    {
        if ($penerimaanBarang->status === 'SELESAI') {
            return back()->with('error', 'GRN yang sudah selesai tidak dapat dihapus.');
        }

        DB::transaction(function () use ($penerimaanBarang) {
            $penerimaanBarang->rincian()->delete();
            $penerimaanBarang->delete();
        });

        return redirect()->route('penerimaan-barang.index')
            ->with('success', 'Dokumen penerimaan barang berhasil dihapus.');
    }
}
