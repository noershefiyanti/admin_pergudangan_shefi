<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DaftarAmbilBarang;
use App\Models\Pelanggan;
use App\Models\PesananPenjualan;
use App\Models\StokPersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananPenjualanController extends Controller
{
    public function index(): View
    {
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
            ->whereHas('lokasiRak', fn($q) => $q->where('status_terkunci', false))
            ->get()
            ->groupBy('barang_id')
            ->map(fn($rows) => $rows->sum(fn($r) => max(0, (int) $r->jumlah_fisik - (int) $r->jumlah_dipesan)));

        $prefix = 'SO-' . now()->format('Ymd') . '-';
        $last = PesananPenjualan::where('nomor_so', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_so, -3)) + 1 : 1;
        $suggestedNomor = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        return view('pesanan_penjualan.index', compact(
            'pesanan',
            'pelangganList',
            'barangList',
            'stokTersedia',
            'suggestedNomor'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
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

        DB::transaction(function () use ($validated) {
            $so = PesananPenjualan::create([
                'nomor_so'      => $validated['nomor_so'],
                'pelanggan_id'  => $validated['pelanggan_id'],
                'tanggal_pesan' => $validated['tanggal_pesan'],
                'status'        => 'MENUNGGU',
                'dibuat_oleh'   => Auth::id(),
            ]);

            foreach ($validated['items'] as $item) {
                $so->rincian()->create([
                    'barang_id'      => (int) $item['barang_id'],
                    'jumlah_dipesan' => (int) $item['jumlah_dipesan'],
                    'jumlah_diambil' => 0,
                ]);
            }
        });

        return redirect()->route('pesanan-penjualan.index')
            ->with('success', 'Pesanan penjualan (SO) berhasil dibuat.');
    }

    public function prosesAmbil(PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        if ($pesananPenjualan->status !== 'MENUNGGU') {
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
                        ->whereHas('lokasiRak', fn($q) => $q->where('status_terkunci', false))
                        ->lockForUpdate();

                    if (($barang->metode_keluar ?? 'FIFO') === 'FEFO') {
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
                            'status'               => 'MENUNGGU',
                        ]);

                        $sisaButuh -= $ambilQty;
                    }

                    if ($sisaButuh > 0) {
                        abort(422, "Stok tersedia tidak cukup untuk {$barang->nama_barang} (kurang {$sisaButuh} {$barang->satuan}).");
                    }
                }

                $so->update(['status' => 'PENGAMBILAN']);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Alokasi FIFO/FEFO berhasil dibuat. SO {$pesananPenjualan->nomor_so} masuk ke PENGAMBILAN.");
    }

    public function batalkan(PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        if (in_array($pesananPenjualan->status, ['DIKIRIM', 'DIBATALKAN'], true)) {
            return back()->with('error', 'SO yang sudah dikirim atau dibatalkan tidak dapat diubah.');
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

            $so->daftarAmbilBarang()->where('status', 'MENUNGGU')->delete();
            $so->update(['status' => 'DIBATALKAN']);
        });

        return back()->with('success', "SO {$pesananPenjualan->nomor_so} dibatalkan dan reservasi stok dilepas.");
    }

    public function destroy(PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        if (
            $pesananPenjualan->status !== 'MENUNGGU'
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