<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LokasiRak;
use App\Models\MutasiStok;
use App\Models\PenghitunganFisik;
use App\Models\RincianPenghitunganFisik;
use App\Models\StokPersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditFisikController extends Controller
{
    public function index(): View
    {
        $auditList = PenghitunganFisik::with([
            'gudang',
            'pembuat',
            'penyetuju',
            'rincian.stokPersediaan.barang',
            'rincian.stokPersediaan.lokasiRak',
        ])
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->get();

        $gudangList = Gudang::orderBy('nama_gudang')->get();

        $prefix = 'AUD-' . now()->format('Ymd') . '-';
        $last = PenghitunganFisik::where('nomor_audit', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_audit, -3)) + 1 : 1;
        $suggestedNomorAudit = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        return view('audit_fisik.index', compact(
            'auditList',
            'gudangList',
            'suggestedNomorAudit'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_audit'   => ['required', 'string', 'max:50', 'unique:penghitungan_fisik,nomor_audit'],
            'gudang_id'     => ['required', 'integer', 'exists:gudang,id'],
            'tanggal_audit' => ['required', 'date'],
        ], [
            'nomor_audit.required'   => 'Nomor audit wajib diisi.',
            'nomor_audit.unique'     => 'Nomor audit sudah digunakan.',
            'gudang_id.required'     => 'Gudang wajib dipilih.',
            'tanggal_audit.required' => 'Tanggal audit wajib diisi.',
        ]);

        DB::transaction(function () use ($validated) {
            $audit = PenghitunganFisik::create([
                'nomor_audit'   => $validated['nomor_audit'],
                'gudang_id'     => (int) $validated['gudang_id'],
                'tanggal_audit' => $validated['tanggal_audit'],
                'status'        => 'DRAFT',
                'dibuat_oleh'   => Auth::id(),
            ]);

            $stokGudang = StokPersediaan::whereHas('lokasiRak', function ($q) use ($validated) {
                $q->where('gudang_id', (int) $validated['gudang_id']);
            })->get();

            foreach ($stokGudang as $stok) {
                RincianPenghitunganFisik::create([
                    'penghitungan_fisik_id' => $audit->id,
                    'stok_persediaan_id'    => $stok->id,
                    'jumlah_sistem'         => (int) $stok->jumlah_fisik,
                    'jumlah_fisik'          => (int) $stok->jumlah_fisik,
                    'catatan'               => null,
                ]);
            }
        });

        return redirect()->route('audit-fisik.index')
            ->with('success', 'Sesi audit fisik berhasil dibuat.');
    }

    public function mulai(PenghitunganFisik $auditFisik): RedirectResponse
    {
        if ($auditFisik->status !== 'DRAFT') {
            return back()->with('error', 'Hanya audit berstatus DRAFT yang dapat dimulai.');
        }

        DB::transaction(function () use ($auditFisik) {
            $audit = PenghitunganFisik::with('rincian.stokPersediaan')
                ->where('id', $auditFisik->id)
                ->lockForUpdate()
                ->firstOrFail();

            $rakIds = [];

            foreach ($audit->rincian as $rincian) {
                $stok = StokPersediaan::where('id', $rincian->stok_persediaan_id)
                    ->lockForUpdate()
                    ->first();

                if ($stok) {
                    $rincian->update([
                        'jumlah_sistem' => (int) $stok->jumlah_fisik,
                    ]);
                    if ($stok->lokasi_rak_id) {
                        $rakIds[] = (int) $stok->lokasi_rak_id;
                    }
                }
            }

            if (!empty($rakIds)) {
                LokasiRak::whereIn('id', array_unique($rakIds))
                    ->update(['status_terkunci' => true]);
            }

            $audit->update(['status' => 'BERLANGSUNG']);
        });

        return back()->with('success', "Audit {$auditFisik->nomor_audit} dimulai & rak terkait dikunci.");
    }

    public function updateRincian(Request $request, PenghitunganFisik $auditFisik): RedirectResponse
    {
        if (!in_array($auditFisik->status, ['DRAFT', 'BERLANGSUNG'], true)) {
            return back()->with('error', 'Hasil hitung tidak dapat diubah setelah audit disetujui.');
        }

        $validated = $request->validate([
            'items'                => ['required', 'array', 'min:1'],
            'items.*.id'           => ['required', 'integer', 'exists:rincian_penghitungan_fisik,id'],
            'items.*.jumlah_fisik' => ['required', 'integer', 'min:0'],
            'items.*.catatan'      => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($auditFisik, $validated) {
            foreach ($validated['items'] as $row) {
                RincianPenghitunganFisik::where('id', (int) $row['id'])
                    ->where('penghitungan_fisik_id', $auditFisik->id)
                    ->update([
                        'jumlah_fisik' => (int) $row['jumlah_fisik'],
                        'catatan'      => $row['catatan'] ?? null,
                    ]);
            }
        });

        return back()->with('success', 'Hasil penghitungan fisik berhasil disimpan.');
    }

    public function setujui(PenghitunganFisik $auditFisik): RedirectResponse
    {
        if ($auditFisik->status === 'DISETUJUI') {
            return back()->with('error', 'Audit fisik ini sudah disetujui.');
        }

        DB::transaction(function () use ($auditFisik) {
            $audit = PenghitunganFisik::with('rincian')
                ->where('id', $auditFisik->id)
                ->lockForUpdate()
                ->firstOrFail();

            $rakIds = [];

            foreach ($audit->rincian as $rincian) {
                $stok = StokPersediaan::where('id', $rincian->stok_persediaan_id)
                    ->lockForUpdate()
                    ->first();

                if (!$stok) {
                    continue;
                }

                if ($stok->lokasi_rak_id) {
                    $rakIds[] = (int) $stok->lokasi_rak_id;
                }

                $stokSebelum = (int) $stok->jumlah_fisik;
                $stokSesudah = (int) $rincian->jumlah_fisik;
                $selisih = $stokSesudah - $stokSebelum;

                if ($selisih !== 0) {
                    $stok->update(['jumlah_fisik' => $stokSesudah]);

                    MutasiStok::create([
                        'barang_id'       => $stok->barang_id,
                        'lokasi_rak_id'   => $stok->lokasi_rak_id,
                        'nomor_kelompok'  => $stok->nomor_kelompok,
                        'jenis_dokumen'   => 'PENYESUAIAN',
                        'dokumen_id'      => $audit->id,
                        'jenis_mutasi'    => 'PENYESUAIAN',
                        'jumlah'          => abs($selisih),
                        'stok_sebelum'    => $stokSebelum,
                        'stok_sesudah'    => $stokSesudah,
                        'pengguna_id'     => Auth::id(),
                        'waktu_transaksi' => now(),
                    ]);
                }
            }

            if (!empty($rakIds)) {
                LokasiRak::whereIn('id', array_unique($rakIds))
                    ->update(['status_terkunci' => false]);
            }

            $audit->update([
                'status'        => 'DISETUJUI',
                'disetujui_oleh' => Auth::id(),
            ]);
        });

        return back()->with('success', "Audit {$auditFisik->nomor_audit} disetujui, stok disesuaikan, dan rak dibuka kembali.");
    }

    public function destroy(PenghitunganFisik $auditFisik): RedirectResponse
    {
        if ($auditFisik->status === 'DISETUJUI') {
            return back()->with('error', 'Audit yang sudah DISETUJUI tidak dapat dihapus.');
        }

        DB::transaction(function () use ($auditFisik) {
            $rakIds = $auditFisik->rincian()
                ->with('stokPersediaan:id,lokasi_rak_id')
                ->get()
                ->pluck('stokPersediaan.lokasi_rak_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (!empty($rakIds)) {
                LokasiRak::whereIn('id', $rakIds)->update(['status_terkunci' => false]);
            }

            $auditFisik->rincian()->delete();
            $auditFisik->delete();
        });

        return redirect()->route('audit-fisik.index')
            ->with('success', 'Sesi audit fisik berhasil dihapus.');
    }
}