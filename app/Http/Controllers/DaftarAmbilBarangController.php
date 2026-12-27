<?php

namespace App\Http\Controllers;

use App\Models\DaftarAmbilBarang;
use App\Models\MutasiStok;
use App\Models\PesananPenjualan;
use App\Models\RincianPesananPenjualan;
use App\Models\StokPersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DaftarAmbilBarangController extends Controller
{
    public function index(): View
    {
        $daftarAmbil = DaftarAmbilBarang::with([
            'pesananPenjualan.pelanggan',
            'pesananPenjualan.rincian',
            'stokPersediaan.barang',
            'stokPersediaan.lokasiRak.gudang',
            'operator',
        ])
            ->whereHas('pesananPenjualan', function ($q) {
                $q->whereIn('status', ['PENGAMBILAN', 'DIKEMAS', 'DIKIRIM']);
            })
            ->orderByRaw("CASE WHEN status = 'MENUNGGU' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $soSiapAmbil = PesananPenjualan::with('pelanggan')
            ->where('status', 'PENGAMBILAN')
            ->whereHas('daftarAmbilBarang', fn($q) => $q->where('status', 'MENUNGGU'))
            ->orderBy('tanggal_pesan')
            ->get();

        return view('daftar_ambil.index', compact('daftarAmbil', 'soSiapAmbil'));
    }

    public function konfirmasi(Request $request, DaftarAmbilBarang $daftarAmbil): RedirectResponse
    {
        if ($daftarAmbil->status === 'SELESAI') {
            return back()->with('error', 'Tugas ambil ini sudah berstatus SELESAI.');
        }

        $sisaHarusDiambil = max(0, (int) $daftarAmbil->jumlah_harus_diambil - (int) $daftarAmbil->jumlah_sudah_diambil);
        if ($sisaHarusDiambil <= 0) {
            return back()->with('error', 'Tidak ada sisa kuantitas yang perlu diambil.');
        }

        $validated = $request->validate([
            'jumlah_ambil' => ['required', 'integer', 'min:1', 'max:' . $sisaHarusDiambil],
        ], [
            'jumlah_ambil.required' => 'Jumlah diambil wajib diisi.',
            'jumlah_ambil.min'      => 'Jumlah diambil minimal 1.',
            'jumlah_ambil.max'      => 'Jumlah diambil melebihi sisa tugas (' . $sisaHarusDiambil . ').',
        ]);

        try {
            DB::transaction(function () use ($daftarAmbil, $validated) {
                $this->prosesSatuTugas($daftarAmbil->id, (int) $validated['jumlah_ambil']);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengambilan barang berhasil dikonfirmasi dan stok diperbarui.');
    }

    public function selesaikanSo(PesananPenjualan $pesananPenjualan): RedirectResponse
    {
        if ($pesananPenjualan->status !== 'PENGAMBILAN') {
            return back()->with('error', 'Hanya SO berstatus PENGAMBILAN yang dapat diselesaikan sekaligus.');
        }

        try {
            DB::transaction(function () use ($pesananPenjualan) {
                $tugasList = DaftarAmbilBarang::where('pesanan_penjualan_id', $pesananPenjualan->id)
                    ->where('status', 'MENUNGGU')
                    ->lockForUpdate()
                    ->get();

                if ($tugasList->isEmpty()) {
                    abort(422, 'Tidak ada tugas ambil yang menunggu untuk SO ini.');
                }

                foreach ($tugasList as $tugas) {
                    $sisa = max(0, (int) $tugas->jumlah_harus_diambil - (int) $tugas->jumlah_sudah_diambil);
                    if ($sisa > 0) {
                        $this->prosesSatuTugas($tugas->id, $sisa);
                    }
                }
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Seluruh daftar ambil untuk {$pesananPenjualan->nomor_so} selesai. Status SO menjadi DIKEMAS.");
    }

    private function prosesSatuTugas(int $tugasId, int $qtyAmbil): void
    {
        $tugas = DaftarAmbilBarang::with(['pesananPenjualan', 'stokPersediaan.lokasiRak'])
            ->where('id', $tugasId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($tugas->status === 'SELESAI') {
            return;
        }

        $sisaTugas = max(0, (int) $tugas->jumlah_harus_diambil - (int) $tugas->jumlah_sudah_diambil);
        if ($qtyAmbil <= 0 || $qtyAmbil > $sisaTugas) {
            abort(422, 'Jumlah pengambilan tidak valid.');
        }

        $stok = StokPersediaan::with('lokasiRak')
            ->where('id', $tugas->stok_persediaan_id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($stok->lokasiRak && $stok->lokasiRak->status_terkunci) {
            abort(422, "Rak {$stok->lokasiRak->kode_rak} sedang dikunci untuk audit fisik.");
        }

        $stokSebelum = (int) $stok->jumlah_fisik;
        if ($stokSebelum < $qtyAmbil) {
            abort(422, "Stok fisik pada batch {$stok->nomor_kelompok} tidak mencukupi.");
        }

        $stokSesudah = $stokSebelum - $qtyAmbil;
        $kunciBaru = max(0, (int) $stok->jumlah_dipesan - $qtyAmbil);

        $stok->update([
            'jumlah_fisik'   => $stokSesudah,
            'jumlah_dipesan' => $kunciBaru,
        ]);

        MutasiStok::create([
            'barang_id'       => $stok->barang_id,
            'lokasi_rak_id'   => $stok->lokasi_rak_id,
            'nomor_kelompok'  => $stok->nomor_kelompok,
            'jenis_dokumen'   => 'SURAT_JALAN',
            'dokumen_id'      => $tugas->pesanan_penjualan_id,
            'jenis_mutasi'    => 'KELUAR',
            'jumlah'          => $qtyAmbil,
            'stok_sebelum'    => $stokSebelum,
            'stok_sesudah'    => $stokSesudah,
            'pengguna_id'     => Auth::id(),
            'waktu_transaksi' => now(),
        ]);

        $diambilBaru = (int) $tugas->jumlah_sudah_diambil + $qtyAmbil;
        $statusTugas = $diambilBaru >= (int) $tugas->jumlah_harus_diambil ? 'SELESAI' : 'MENUNGGU';

        $tugas->update([
            'jumlah_sudah_diambil' => $diambilBaru,
            'diambil_oleh'         => Auth::id(),
            'status'               => $statusTugas,
        ]);

        // Sinkronkan jumlah_diambil pada rincian SO
        $rincianSo = RincianPesananPenjualan::where('pesanan_penjualan_id', $tugas->pesanan_penjualan_id)
            ->where('barang_id', $stok->barang_id)
            ->lockForUpdate()
            ->first();

        if ($rincianSo) {
            $rincianSo->increment('jumlah_diambil', $qtyAmbil);
        }

        // Jika semua tugas ambil SO sudah SELESAI, ubah status SO ke DIKEMAS
        $so = PesananPenjualan::with('daftarAmbilBarang')
            ->where('id', $tugas->pesanan_penjualan_id)
            ->lockForUpdate()
            ->first();

        if ($so && $so->daftarAmbilBarang->isNotEmpty()) {
            $semuaSelesai = $so->daftarAmbilBarang->every(fn($d) => $d->status === 'SELESAI');
            if ($semuaSelesai && $so->status === 'PENGAMBILAN') {
                $so->update(['status' => 'DIKEMAS']);
            }
        }
    }
}