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

class PenerimaanBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user?->hasPeran(
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_PEMERIKSA_KUALITAS,
            Pengguna::PERAN_OPERATOR,
            Pengguna::PERAN_ADMIN_SISTEM
        )) {
            abort(403, 'Anda tidak memiliki akses ke penerimaan barang.');
        }

        $isOperator = $user->hasPeran(Pengguna::PERAN_OPERATOR);

        $penerimaan = PenerimaanBarang::with([
            'pesananPembelian.pemasok',
            'penerima',
            'pemeriksa',
            'rincian.barang',
            'rincian.lokasiRakTujuan',
        ])
            ->when($isOperator, fn ($q) => $q->whereIn('status', [
                PenerimaanBarang::STATUS_SIAP_SIMPAN_RAK,
                PenerimaanBarang::STATUS_SELESAI,
            ]))
            ->orderByDesc('dibuat_pada')
            ->get();

        $poAktif = PesananPembelian::with(['pemasok', 'rincian.barang'])
            ->whereIn('status', [
                PesananPembelian::STATUS_DISETUJUI,
                PesananPembelian::STATUS_DITERIMA_SEBAGIAN,
            ])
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
        $suggestedNomor = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $canCreateGrn = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);
        $canVerifyQc  = $user->hasPeran(Pengguna::PERAN_PEMERIKSA_KUALITAS);
        $canDeleteGrn = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('penerimaan_barang.index', compact(
            'penerimaan',
            'poAktif',
            'rakList',
            'suggestedNomor',
            'canCreateGrn',
            'canVerifyQc',
            'canDeleteGrn'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): never
    {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403);
        }
        abort(404);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, 'Hanya admin gudang yang dapat membuat dokumen GRN.');
        }

        $validated = $request->validate([
            'nomor_penerimaan'             => ['required', 'string', 'max:50', 'unique:penerimaan_barang,nomor_penerimaan'],
            'pesanan_pembelian_id'       => ['required', 'integer', 'exists:pesanan_pembelian,id'],
            'tanggal_terima'               => ['required', 'date'],
            'nomor_surat_jalan_pemasok'    => ['required', 'string', 'max:100'],
            'items'                        => ['required', 'array', 'min:1'],
            'items.*.barang_id'            => ['required', 'integer', 'exists:barang,id'],
            'items.*.lokasi_rak_tujuan_id' => ['nullable', 'integer', 'exists:lokasi_rak,id'],
            'items.*.nomor_kelompok'       => ['required', 'string', 'max:50'],
            'items.*.tanggal_kedaluwarsa'  => ['nullable', 'date'],
            'items.*.jumlah_lolos'         => ['required', 'integer', 'min:0'],
            'items.*.jumlah_ditolak'       => ['required', 'integer', 'min:0'],
        ], [
            'nomor_penerimaan.required'          => 'Nomor penerimaan wajib diisi.',
            'nomor_penerimaan.unique'            => 'Nomor penerimaan sudah digunakan.',
            'pesanan_pembelian_id.required'      => 'PO wajib dipilih.',
            'nomor_surat_jalan_pemasok.required' => 'Nomor surat jalan pemasok wajib diisi.',
        ]);

        try {
            DB::transaction(function () use ($validated, $user) {
                $po = PesananPembelian::with('rincian')
                    ->where('id', (int) $validated['pesanan_pembelian_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($po->status, [
                    PesananPembelian::STATUS_DISETUJUI,
                    PesananPembelian::STATUS_DITERIMA_SEBAGIAN,
                ], true)) {
                    abort(422, 'PO belum berstatus disetujui atau diterima sebagian.');
                }

                $grn = PenerimaanBarang::create([
                    'nomor_penerimaan'          => $validated['nomor_penerimaan'],
                    'pesanan_pembelian_id'    => $po->id,
                    'tanggal_terima'            => $validated['tanggal_terima'],
                    'nomor_surat_jalan_pemasok' => $validated['nomor_surat_jalan_pemasok'],
                    'status'                    => PenerimaanBarang::STATUS_MENUNGGU_QC,
                    'diterima_oleh'             => (int) $user->id ?: Auth::id(),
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
                        'barang_id'            => (int) $item['barang_id'],
                        'lokasi_rak_tujuan_id' => $item['lokasi_rak_tujuan_id'] ?? null,
                        'nomor_kelompok'       => $item['nomor_kelompok'],
                        'tanggal_kedaluwarsa'  => $item['tanggal_kedaluwarsa'] ?? null,
                        'jumlah_lolos'         => $lolos,
                        'jumlah_ditolak'       => $ditolak,
                        'status_penempatan'    => RincianPenerimaanBarang::STATUS_BELUM_DISIMPAN,
                    ]);
                }
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('penerimaan-barang.index')
            ->with('success', 'Dokumen penerimaan barang (GRN) berhasil dibuat dan menunggu QC.');
    }

    public function verifikasiQc(Request $request, PenerimaanBarang $penerimaanBarang): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_PEMERIKSA_KUALITAS)) {
            abort(403, 'Hanya pemeriksa kualitas (QC) yang dapat memverifikasi GRN.');
        }

        // Segregation of Duties: pemeriksa QC tidak boleh sama dengan penerima GRN
        if ((int) $penerimaanBarang->diterima_oleh === (int) $user->id) {
            abort(403, 'Pelanggaran Segregation of Duties: pemeriksa QC tidak boleh sama dengan penerima GRN.');
        }

        if ($penerimaanBarang->status !== PenerimaanBarang::STATUS_MENUNGGU_QC) {
            return back()->with('error', 'Hanya GRN berstatus MENUNGGU_QC yang dapat diverifikasi.');
        }

        $penerimaanBarang->update([
            'status'         => PenerimaanBarang::STATUS_SIAP_SIMPAN_RAK,
            'diperiksa_oleh' => (int) $user->id ?: Auth::id(),
        ]);

        return redirect()->route('penerimaan-barang.index')
            ->with('success', "QC {$penerimaanBarang->nomor_penerimaan} selesai. Siap disimpan ke rak.");
    }

    public function simpanKeRak(Request $request, PenerimaanBarang $penerimaanBarang): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_OPERATOR)) {
            abort(403, 'Hanya operator yang dapat menyimpan barang GRN ke rak.');
        }

        if ($penerimaanBarang->status !== PenerimaanBarang::STATUS_SIAP_SIMPAN_RAK) {
            return back()->with('error', 'GRN harus berstatus SIAP_SIMPAN_RAK sebelum disimpan.');
        }

        try {
            DB::transaction(function () use ($penerimaanBarang, $user) {
                $grn = PenerimaanBarang::with(['rincian', 'pesananPembelian.rincian'])
                    ->where('id', $penerimaanBarang->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($grn->status === PenerimaanBarang::STATUS_SELESAI) {
                    return;
                }

                $rpoMap = $grn->pesananPembelian->rincian->keyBy('barang_id');
                $waktuTransaksi = now();

                foreach ($grn->rincian as $rincian) {
                    if ($rincian->status_penempatan === RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN) {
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

                        $terpakaiRak = (int) StokPersediaan::where('lokasi_rak_id', $rak->id)
                            ->lockForUpdate()
                            ->sum('jumlah_fisik');

                        if (($terpakaiRak + $qtyLolos) > (int) $rak->kapasitas) {
                            abort(422, "Kapasitas rak {$rak->kode_rak} tidak mencukupi.");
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
                            'jenis_dokumen'   => MutasiStok::DOKUMEN_PENERIMAAN,
                            'dokumen_id'      => $grn->id,
                            'jenis_mutasi'    => MutasiStok::MUTASI_MASUK,
                            'jumlah'          => $qtyLolos,
                            'stok_sebelum'    => $stokSebelum,
                            'stok_sesudah'    => $stokSesudah,
                            'pengguna_id'     => (int) $user->id ?: Auth::id(),
                            'waktu_transaksi' => $waktuTransaksi,
                        ]);

                        $rpo = $rpoMap->get((int) $rincian->barang_id);
                        if ($rpo) {
                            $rpo->increment('jumlah_diterima', $qtyLolos);
                        }
                    }

                    $rincian->update(['status_penempatan' => RincianPenerimaanBarang::STATUS_SUDAH_DISIMPAN]);
                }

                $grn->update(['status' => PenerimaanBarang::STATUS_SELESAI]);

                $po = PesananPembelian::with('rincian')
                    ->where('id', $grn->pesanan_pembelian_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $semuaSelesai = $po->rincian->every(
                    fn ($r) => (int) $r->jumlah_diterima >= (int) $r->jumlah_dipesan
                );

                $po->update([
                    'status' => $semuaSelesai
                        ? PesananPembelian::STATUS_SELESAI
                        : PesananPembelian::STATUS_DITERIMA_SEBAGIAN,
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('penerimaan-barang.index')
            ->with('success', "Barang dari {$penerimaanBarang->nomor_penerimaan} berhasil disimpan ke rak & kartu stok diperbarui.");
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): never
    {
        abort(404);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, string $id): never
    {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403);
        }
        abort(404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): never
    {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403);
        }
        abort(404);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, PenerimaanBarang $penerimaanBarang): RedirectResponse
    {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, 'Hanya admin gudang yang dapat menghapus GRN.');
        }

        if ($penerimaanBarang->status !== PenerimaanBarang::STATUS_MENUNGGU_QC) {
            return back()->with('error', 'Hanya GRN berstatus MENUNGGU_QC yang dapat dihapus.');
        }

        DB::transaction(function () use ($penerimaanBarang) {
            $penerimaanBarang->rincian()->delete();
            $penerimaanBarang->delete();
        });

        return redirect()->route('penerimaan-barang.index')
            ->with('success', 'Dokumen penerimaan barang berhasil dihapus.');
    }
}