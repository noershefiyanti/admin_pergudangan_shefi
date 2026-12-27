<?php

namespace App\Http\Controllers;

use App\Models\PesananPenjualan;
use App\Models\SuratJalan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuratJalanController extends Controller
{
    public function index(): View
    {
        $suratJalan = SuratJalan::with([
            'pesananPenjualan.pelanggan',
            'pesananPenjualan.rincian.barang',
            'pesananPenjualan.daftarAmbilBarang.stokPersediaan.lokasiRak.gudang',
            'pesananPenjualan.daftarAmbilBarang.stokPersediaan.barang',
            'pengirim',
        ])
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->get();

        $soSiapKirim = PesananPenjualan::with(['pelanggan', 'rincian.barang', 'daftarAmbilBarang'])
            ->where('status', 'DIKEMAS')
            ->whereDoesntHave('suratJalan')
            ->whereHas('daftarAmbilBarang')
            ->whereDoesntHave('daftarAmbilBarang', fn($q) => $q->where('status', '!=', 'SELESAI'))
            ->orderByDesc('id')
            ->get();

        $prefix = 'SJ-' . now()->format('Ymd') . '-';
        $last = SuratJalan::where('nomor_surat_jalan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_surat_jalan, -3)) + 1 : 1;
        $suggestedNomorSj = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        return view('surat_jalan.index', compact(
            'suratJalan',
            'soSiapKirim',
            'suggestedNomorSj'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_surat_jalan'    => ['required', 'string', 'max:50', 'unique:surat_jalan,nomor_surat_jalan'],
            'pesanan_penjualan_id' => ['required', 'integer', 'exists:pesanan_penjualan,id', 'unique:surat_jalan,pesanan_penjualan_id'],
            'tanggal_kirim'        => ['required', 'date'],
            'nama_pengemudi'       => ['required', 'string', 'max:100'],
            'nomor_kendaraan'      => ['required', 'string', 'max:20'],
        ], [
            'nomor_surat_jalan.required'    => 'Nomor surat jalan wajib diisi.',
            'nomor_surat_jalan.unique'      => 'Nomor surat jalan sudah digunakan.',
            'pesanan_penjualan_id.required' => 'Pesanan penjualan (SO) wajib dipilih.',
            'pesanan_penjualan_id.unique'   => 'SO ini sudah memiliki surat jalan.',
            'tanggal_kirim.required'        => 'Tanggal kirim wajib diisi.',
            'nama_pengemudi.required'       => 'Nama pengemudi wajib diisi.',
            'nomor_kendaraan.required'      => 'Nomor kendaraan wajib diisi.',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $so = PesananPenjualan::with('daftarAmbilBarang')
                    ->where('id', $validated['pesanan_penjualan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($so->status !== 'DIKEMAS') {
                    abort(422, 'Hanya SO berstatus DIKEMAS yang dapat dibuatkan surat jalan.');
                }

                if ($so->daftarAmbilBarang->isEmpty() || $so->daftarAmbilBarang->contains(fn($d) => $d->status !== 'SELESAI')) {
                    abort(422, 'Seluruh daftar ambil barang pada SO harus berstatus SELESAI.');
                }

                SuratJalan::create([
                    'nomor_surat_jalan'    => $validated['nomor_surat_jalan'],
                    'pesanan_penjualan_id' => $so->id,
                    'tanggal_kirim'        => $validated['tanggal_kirim'],
                    'nama_pengemudi'       => $validated['nama_pengemudi'],
                    'nomor_kendaraan'      => strtoupper(trim($validated['nomor_kendaraan'])),
                    'status'               => 'SIAP_KIRIM',
                    'dikirim_oleh'         => Auth::id(),
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('surat-jalan.index')
            ->with('success', 'Surat jalan berhasil dibuat dan siap dikirim.');
    }

    public function tandaiTerkirim(SuratJalan $suratJalan): RedirectResponse
    {
        if ($suratJalan->status === 'TERKIRIM') {
            return back()->with('error', 'Surat jalan ini sudah berstatus TERKIRIM.');
        }

        DB::transaction(function () use ($suratJalan) {
            $sj = SuratJalan::with('pesananPenjualan')
                ->where('id', $suratJalan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sj->update([
                'status'       => 'TERKIRIM',
                'dikirim_oleh' => Auth::id(),
            ]);

            if ($sj->pesananPenjualan && $sj->pesananPenjualan->status !== 'DIBATALKAN') {
                $sj->pesananPenjualan->update(['status' => 'DIKIRIM']);
            }
        });

        return back()->with('success', "Surat jalan {$suratJalan->nomor_surat_jalan} ditandai TERKIRIM & status SO menjadi DIKIRIM.");
    }

    public function destroy(SuratJalan $suratJalan): RedirectResponse
    {
        if ($suratJalan->status === 'TERKIRIM') {
            return back()->with('error', 'Surat jalan yang sudah TERKIRIM tidak dapat dihapus.');
        }

        DB::transaction(function () use ($suratJalan) {
            $sj = SuratJalan::with('pesananPenjualan')
                ->where('id', $suratJalan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sj->pesananPenjualan && $sj->pesananPenjualan->status === 'DIKIRIM') {
                $sj->pesananPenjualan->update(['status' => 'DIKEMAS']);
            }

            $sj->delete();
        });

        return redirect()->route('surat-jalan.index')
            ->with('success', 'Surat jalan berhasil dihapus.');
    }
}