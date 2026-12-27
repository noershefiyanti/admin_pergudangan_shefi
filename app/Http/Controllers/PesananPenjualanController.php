<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DaftarAmbilBarang;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use App\Models\PesananPenjualan;
use App\Models\StokPersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananPenjualanController extends Controller
{
    private function ensureAdminGudang(
        Request $request,
        string $message = 'Hanya admin gudang yang dapat mengelola pesanan penjualan (SO).'
    ): void {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, $message);
        }
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user?->hasPeran(
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_SISTEM
        )) {
            abort(403, 'Anda tidak memiliki akses ke pesanan penjualan (SO).');
        }

        $pesanan = PesananPenjualan::with([
            'pelanggan',
            'pembuat',
            'rincian.barang',
            'daftarAmbilBarang.stokPersediaan.lokasiRak.gudang',
            'daftarAmbilBarang.stokPersediaan.barang',
            'suratJalan',
        ])
            ->orderByDesc('id')
            ->get();

        $pelangganList = Pelanggan::orderBy('nama_pelanggan')->get();
        $barangList = Barang::orderBy('nama_barang')->get();

        $stokTersedia = StokPersediaan::with(['barang', 'lokasiRak.gudang'])
            ->whereHas('lokasiRak', fn ($q) => $q->where('status_terkunci', false))
            ->get()
            ->groupBy('barang_id')
            ->map(fn ($rows) => $rows->sum(fn ($r) => max(0, (int) $r->jumlah_fisik - (int) $r->jumlah_dipesan)));

        $prefix = 'SO-' . now()->format('Ymd') . '-';
        $last = PesananPenjualan::where('nomor_so', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_so, -3)) + 1 : 1;
        $suggestedNomor = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $canManageSo = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('pesanan_penjualan.index', compact(
            'pesanan',
            'pelangganList',
            'barangList',
            'stokTersedia',
            'suggestedNomor',
            'canManageSo'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminGudang($request);

        $validated = $request->validate([
            'nomor_so'               => ['required', 'string', 'max:50', 'unique:pesanan_penjualan,nomor_so'],
            'pelanggan_id'           => ['required', 'integer', 'exists:pelanggan,id'],
            'tanggal_pesan'          => ['required', 'date'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.barang_id'      => ['required', 'integer', 'exists:barang,id'],
            'items.*.jumlah_dipesan' => ['required', 'integer', 'min:1'],
        ], [
            'nomor_so.required'     => 'Nomor SO wajib diisi.',
            'nomor_so.unique'       => 'Nomor SO sudah digunakan.',
            'pelanggan_id.required' => 'Pelanggan wajib dipilih.',
            'items.required'        => 'Minimal tambahkan 1 barang.',
        ]);

        $mergedItems = [];
        foreach ($validated['items'] as $item) {
            $barangId = (int) $item['barang_id'];
            $mergedItems[$barangId] = ($mergedItems[$barangId] ?? 0) + (int) $item['jumlah_dipesan'];
        }

        $userId = (int) ($request->user()?->id ?? Auth::id());

        DB::transaction(function () use ($validated, $mergedItems, $userId) {
            $so = PesananPenjualan::create([
                'nomor_so'      => $validated['nomor_so'],
                'pelanggan_id'  => (int) $validated['pelanggan_id'],
                'tanggal_pesan' => $validated['tanggal_pesan'],
                'status'        => PesananPenjualan::STATUS_MENUNGGU,
                'dibuat_oleh'   => $userId,
            ]);

            foreach ($mergedItems as $barangId => $qty) {
                $so->rincian()->create([
                    'barang_id'      => $barangId,
                    'jumlah_dipesan' => $qty,
                    'jumlah_diambil' => 0,
                ]);
            }
        });

        return redirect()->route('pesanan-penjualan.index')
            ->with('success', 'Pesanan penjualan (SO) berhasil dibuat.');
    }

    public function prosesAmbil(Request $request, PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        $this->ensureAdminGudang($request, 'Hanya admin gudang yang dapat mengalokasikan SO ke daftar ambil.');

        if ($pesananPenjualan->status !== PesananPenjualan::STATUS_MENUNGGU) {
            return back()->with('error', 'Hanya SO berstatus MENUNGGU yang dapat dialokasikan ke daftar ambil.');
        }

        try {
            DB::transaction(function () use ($pesananPenjualan) {
                $so = PesananPenjualan::with('rincian.barang')
                    ->where('id', $pesananPenjualan->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($so->rincian->isEmpty()) {
                    abort(422, 'SO tidak memiliki rincian barang.');
                }

                foreach ($so->rincian as $rincian) {
                    $barang = $rincian->barang;
                    $sisaButuh = max(0, (int) $rincian->jumlah_dipesan - (int) $rincian->jumlah_diambil);
                    if ($sisaButuh === 0) {
                        continue;
                    }

                    $queryStok = StokPersediaan::where('barang_id', $rincian->barang_id)
                        ->whereHas('lokasiRak', fn ($q) => $q->where('status_terkunci', false))
                        ->lockForUpdate();

                    if (($barang->metode_keluar ?? Barang::METODE_FIFO) === Barang::METODE_FEFO) {
                        $queryStok
                            ->orderByRaw('tanggal_kedaluwarsa IS NULL, tanggal_kedaluwarsa ASC')
                            ->orderBy('dibuat_pada')
                            ->orderBy('id');
                    } else {
                        $queryStok
                            ->orderBy('dibuat_pada')
                            ->orderBy('id');
                    }

                    $batches = $queryStok->get();

                    foreach ($batches as $batch) {
                        if ($sisaButuh <= 0) {
                            break;
                        }

                        $tersedia = max(0, (int) $batch->jumlah_fisik - (int) $batch->jumlah_dipesan);
                        if ($tersedia <= 0) {
                            continue;
                        }

                        $ambilQty = min($sisaButuh, $tersedia);

                        $batch->increment('jumlah_dipesan', $ambilQty);

                        DaftarAmbilBarang::create([
                            'pesanan_penjualan_id' => $so->id,
                            'stok_persediaan_id'   => $batch->id,
                            'jumlah_harus_diambil' => $ambilQty,
                            'jumlah_sudah_diambil' => 0,
                            'diambil_oleh'         => null,
                            'status'               => DaftarAmbilBarang::STATUS_MENUNGGU,
                        ]);

                        $sisaButuh -= $ambilQty;
                    }

                    if ($sisaButuh > 0) {
                        abort(422, "Stok tersedia tidak cukup untuk {$barang->nama_barang} (kurang {$sisaButuh} {$barang->satuan}).");
                    }
                }

                $so->update(['status' => PesananPenjualan::STATUS_PENGAMBILAN]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Alokasi FIFO/FEFO berhasil dibuat. SO {$pesananPenjualan->nomor_so} masuk ke PENGAMBILAN.");
    }

    public function batalkan(Request $request, PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        $this->ensureAdminGudang($request, 'Hanya admin gudang yang dapat membatalkan SO.');

        if (in_array($pesananPenjualan->status, [
            PesananPenjualan::STATUS_DIKEMAS,
            PesananPenjualan::STATUS_DIKIRIM,
            PesananPenjualan::STATUS_DIBATALKAN,
        ], true)) {
            return back()->with('error', 'SO yang sudah dikemas, dikirim, atau dibatalkan tidak dapat diubah.');
        }

        if ($pesananPenjualan->suratJalan()->exists()) {
            return back()->with('error', 'SO tidak dapat dibatalkan karena sudah memiliki Surat Jalan.');
        }

        $sudahDiambil = (int) $pesananPenjualan->daftarAmbilBarang()->sum('jumlah_sudah_diambil');
        if ($sudahDiambil > 0) {
            return back()->with('error', 'SO tidak dapat dibatalkan karena sebagian barang sudah diambil dari rak.');
        }

        DB::transaction(function () use ($pesananPenjualan) {
            $so = PesananPenjualan::with('daftarAmbilBarang')
                ->where('id', $pesananPenjualan->id)
                ->lockForUpdate()
                ->firstOrFail();

            foreach ($so->daftarAmbilBarang as $tugas) {
                $sisaKunci = max(0, (int) $tugas->jumlah_harus_diambil - (int) $tugas->jumlah_sudah_diambil);
                if ($sisaKunci > 0) {
                    $stok = StokPersediaan::where('id', $tugas->stok_persediaan_id)
                        ->lockForUpdate()
                        ->first();
                    if ($stok) {
                        $stok->update([
                            'jumlah_dipesan' => max(0, (int) $stok->jumlah_dipesan - $sisaKunci),
                        ]);
                    }
                }
            }

            $so->daftarAmbilBarang()->where('status', DaftarAmbilBarang::STATUS_MENUNGGU)->delete();
            $so->update(['status' => PesananPenjualan::STATUS_DIBATALKAN]);
        });

        return back()->with('success', "SO {$pesananPenjualan->nomor_so} dibatalkan dan reservasi stok dilepas.");
    }

    public function destroy(Request $request, PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        $this->ensureAdminGudang($request, 'Hanya admin gudang yang dapat menghapus SO.');

        if (
            $pesananPenjualan->status !== PesananPenjualan::STATUS_MENUNGGU
            || $pesananPenjualan->daftarAmbilBarang()->exists()
            || $pesananPenjualan->suratJalan()->exists()
        ) {
            return back()->with('error', 'SO tidak dapat dihapus karena sudah diproses atau memiliki dokumen terkait.');
        }

        DB::transaction(function () use ($pesananPenjualan) {
            $pesananPenjualan->rincian()->delete();
            $pesananPenjualan->delete();
        });

        return redirect()->route('pesanan-penjualan.index')
            ->with('success', 'Pesanan penjualan berhasil dihapus.');
    }
}