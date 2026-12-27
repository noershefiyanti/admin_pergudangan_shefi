<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LokasiRak;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\PenghitunganFisik;
use App\Models\RincianPenghitunganFisik;
use App\Models\StokPersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuditFisikController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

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

        // Blind count: operator tidak melihat jumlah_sistem saat audit berlangsung
        if ($user?->hasPeran(Pengguna::PERAN_OPERATOR)) {
            $auditList->each(function (PenghitunganFisik $audit) {
                if ($audit->isBerlangsung()) {
                    $audit->rincian->each(function (RincianPenghitunganFisik $item) {
                        $item->jumlah_sistem = null;
                    });
                }
            });
        }

        $gudangList = Gudang::orderBy('nama_gudang')->get();

        $prefix = 'AUD-' . now()->format('Ymd') . '-';
        $last = PenghitunganFisik::where('nomor_audit', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_audit, -3)) + 1 : 1;
        $suggestedNomorAudit = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        return view('audit_fisik.index', compact(
            'auditList',
            'gudangList',
            'suggestedNomorAudit'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_MANAJER, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, 'Hanya manajer yang dapat menjadwalkan sesi audit fisik.');
        }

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

        DB::transaction(function () use ($validated, $user) {
            $audit = PenghitunganFisik::create([
                'nomor_audit'   => $validated['nomor_audit'],
                'gudang_id'     => (int) $validated['gudang_id'],
                'tanggal_audit' => $validated['tanggal_audit'],
                'status'        => PenghitunganFisik::STATUS_DRAFT,
                'dibuat_oleh'   => $user->id,
            ]);

            $stokGudang = StokPersediaan::whereHas('lokasiRak', function ($q) use ($validated) {
                $q->where('gudang_id', (int) $validated['gudang_id']);
            })->get();

            foreach ($stokGudang as $stok) {
                RincianPenghitunganFisik::create([
                    'penghitungan_fisik_id' => $audit->id,
                    'stok_persediaan_id'    => $stok->id,
                    'jumlah_sistem'         => (int) $stok->jumlah_fisik,
                    'jumlah_fisik'          => null, // blind count
                    'catatan'               => null,
                ]);
            }
        });

        return redirect()->route('audit-fisik.index')
            ->with('success', 'Sesi audit fisik berhasil dibuat.');
    }

    public function mulai(Request $request, PenghitunganFisik $auditFisik): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_MANAJER, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, 'Hanya manajer yang dapat memulai audit fisik.');
        }

        if (!$auditFisik->isDraft()) {
            return back()->with('error', 'Hanya audit berstatus DRAFT yang dapat dimulai.');
        }

        DB::transaction(function () use ($auditFisik) {
            $audit = PenghitunganFisik::with('rincian')
                ->where('id', $auditFisik->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$audit->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Status audit sudah berubah dan tidak dapat dimulai.',
                ]);
            }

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

            $audit->update(['status' => PenghitunganFisik::STATUS_BERLANGSUNG]);
        });

        return back()->with('success', "Audit {$auditFisik->nomor_audit} dimulai & rak terkait dikunci.");
    }

    public function updateRincian(Request $request, PenghitunganFisik $auditFisik): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_OPERATOR, Pengguna::PERAN_ADMIN_GUDANG)) {
            abort(403, 'Hanya operator yang dapat menginput hasil hitung fisik.');
        }

        if (!$auditFisik->isBerlangsung()) {
            return back()->with('error', 'Hasil hitung hanya dapat diinput saat audit berstatus BERLANGSUNG.');
        }

        $validated = $request->validate([
            'items'                => ['required', 'array', 'min:1'],
            'items.*.id'           => ['required', 'integer', 'exists:rincian_penghitungan_fisik,id'],
            'items.*.jumlah_fisik' => ['required', 'integer', 'min:0'],
            'items.*.catatan'      => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($auditFisik, $validated) {
            foreach ($validated['items'] as $row) {
                $rincian = RincianPenghitunganFisik::where('id', (int) $row['id'])
                    ->where('penghitungan_fisik_id', $auditFisik->id)
                    ->lockForUpdate()
                    ->first();

                if (!$rincian) {
                    throw ValidationException::withMessages([
                        'items' => "Rincian #{$row['id']} tidak termasuk dalam sesi audit ini.",
                    ]);
                }

                $rincian->update([
                    'jumlah_fisik' => (int) $row['jumlah_fisik'],
                    'catatan'      => $row['catatan'] ?? null,
                ]);
            }
        });

        return back()->with('success', 'Hasil penghitungan fisik berhasil disimpan.');
    }

    public function setujui(Request $request, PenghitunganFisik $auditFisik): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_MANAJER)) {
            abort(403, 'Hanya manajer yang dapat menyetujui penyesuaian audit fisik.');
        }

        // Segregation of Duties: pembuat audit tidak menyetujui penyesuaiannya sendiri
        if ((int) $auditFisik->dibuat_oleh === (int) $user->id) {
            abort(403, 'Pelanggaran Segregation of Duties: pembuat audit tidak boleh menyetujui hasil audit sendiri.');
        }

        if ($auditFisik->isDisetujui()) {
            return back()->with('error', 'Audit fisik ini sudah disetujui.');
        }

        if (!$auditFisik->isBerlangsung()) {
            return back()->with('error', 'Audit harus berstatus BERLANGSUNG sebelum disetujui.');
        }

        DB::transaction(function () use ($auditFisik, $user) {
            $audit = PenghitunganFisik::with('rincian')
                ->where('id', $auditFisik->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $audit->dibuat_oleh === (int) $user->id) {
                abort(403, 'Pelanggaran Segregation of Duties: pembuat audit tidak boleh menyetujui hasil audit sendiri.');
            }

            if ($audit->isDisetujui() || !$audit->isBerlangsung()) {
                throw ValidationException::withMessages([
                    'status' => 'Status audit tidak valid untuk disetujui.',
                ]);
            }

            $belumDihitung = $audit->rincian->contains(fn ($r) => $r->jumlah_fisik === null);
            if ($belumDihitung) {
                throw ValidationException::withMessages([
                    'rincian' => 'Masih ada rincian yang belum diinput jumlah fisiknya.',
                ]);
            }

            $rakIds = [];
            $waktuTransaksi = now();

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
                    if ($stokSesudah < (int) $stok->jumlah_dipesan) {
                        throw ValidationException::withMessages([
                            'rincian' => "Jumlah fisik stok #{$stok->id} ({$stokSesudah}) lebih kecil dari jumlah dipesan ({$stok->jumlah_dipesan}).",
                        ]);
                    }

                    $stok->update(['jumlah_fisik' => $stokSesudah]);

                    MutasiStok::create([
                        'barang_id'       => $stok->barang_id,
                        'lokasi_rak_id'   => $stok->lokasi_rak_id,
                        'nomor_kelompok'  => $stok->nomor_kelompok,
                        'jenis_dokumen'   => MutasiStok::DOKUMEN_PENYESUAIAN,
                        'dokumen_id'      => $audit->id,
                        'jenis_mutasi'    => MutasiStok::MUTASI_PENYESUAIAN,
                        'jumlah'          => abs($selisih),
                        'stok_sebelum'    => $stokSebelum,
                        'stok_sesudah'    => $stokSesudah,
                        'pengguna_id'     => $user->id,
                        'waktu_transaksi' => $waktuTransaksi,
                    ]);
                }
            }

            if (!empty($rakIds)) {
                LokasiRak::whereIn('id', array_unique($rakIds))
                    ->update(['status_terkunci' => false]);
            }

            $audit->update([
                'status'         => PenghitunganFisik::STATUS_DISETUJUI,
                'disetujui_oleh' => $user->id,
            ]);
        });

        return back()->with('success', "Audit {$auditFisik->nomor_audit} disetujui, stok disesuaikan, dan rak dibuka kembali.");
    }

    public function destroy(Request $request, PenghitunganFisik $auditFisik): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_MANAJER, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, 'Hanya manajer yang dapat menghapus sesi audit fisik.');
        }

        if (!$auditFisik->isDraft()) {
            return back()->with('error', 'Hanya audit berstatus DRAFT yang dapat dihapus.');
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