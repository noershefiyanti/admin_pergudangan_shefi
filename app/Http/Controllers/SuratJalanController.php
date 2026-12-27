<?php

namespace App\Http\Controllers;

use App\Models\DaftarAmbilBarang;
use App\Models\Pengguna;
use App\Models\PesananPenjualan;
use App\Models\SuratJalan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuratJalanController extends Controller
{
    private function ensureAdminGudang(
        Request $request,
        string $message = 'Hanya admin gudang yang dapat mengelola surat jalan.'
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
            Pengguna::PERAN_PEMERIKSA_KUALITAS,
            Pengguna::PERAN_ADMIN_SISTEM
        )) {
            abort(403, 'Anda tidak memiliki akses ke surat jalan.');
        }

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
            ->where('status', PesananPenjualan::STATUS_DIKEMAS)
            ->whereDoesntHave('suratJalan')
            ->whereHas('daftarAmbilBarang')
            ->whereDoesntHave(
                'daftarAmbilBarang',
                fn ($q) => $q->where('status', '!=', DaftarAmbilBarang::STATUS_SELESAI)
            )
            ->orderByDesc('id')
            ->get();

        $prefix = 'SJ-' . now()->format('Ymd') . '-';
        $last = SuratJalan::where('nomor_surat_jalan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();
        $nextSeq = $last ? ((int) substr($last->nomor_surat_jalan, -3)) + 1 : 1;
        $suggestedNomorSj = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $canManageSj = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('surat_jalan.index', compact(
            'suratJalan',
            'soSiapKirim',
            'suggestedNomorSj',
            'canManageSj'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminGudang($request);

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

        $userId = (int) ($request->user()?->id ?? Auth::id());

        try {
            DB::transaction(function () use ($validated, $userId) {
                $so = PesananPenjualan::with('daftarAmbilBarang')
                    ->where('id', (int) $validated['pesanan_penjualan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($so->status !== PesananPenjualan::STATUS_DIKEMAS) {
                    abort(422, 'Hanya SO berstatus DIKEMAS yang dapat dibuatkan surat jalan.');
                }

                if (
                    $so->daftarAmbilBarang->isEmpty()
                    || $so->daftarAmbilBarang->contains(fn ($d) => $d->status !== DaftarAmbilBarang::STATUS_SELESAI)
                ) {
                    abort(422, 'Seluruh daftar ambil barang pada SO harus berstatus SELESAI.');
                }

                SuratJalan::create([
                    'nomor_surat_jalan'    => $validated['nomor_surat_jalan'],
                    'pesanan_penjualan_id' => $so->id,
                    'tanggal_kirim'        => $validated['tanggal_kirim'],
                    'nama_pengemudi'       => $validated['nama_pengemudi'],
                    'nomor_kendaraan'      => strtoupper(trim($validated['nomor_kendaraan'])),
                    'status'               => SuratJalan::STATUS_SIAP_KIRIM,
                    'dikirim_oleh'         => $userId,
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('surat-jalan.index')
            ->with('success', 'Surat jalan berhasil dibuat dan siap dikirim.');
    }

    public function tandaiTerkirim(Request $request, SuratJalan $suratJalan): RedirectResponse
    {
        $this->ensureAdminGudang($request, 'Hanya admin gudang yang dapat menandai surat jalan TERKIRIM.');

        if ($suratJalan->status === SuratJalan::STATUS_TERKIRIM) {
            return back()->with('error', 'Surat jalan ini sudah berstatus TERKIRIM.');
        }

        $sudahTerkirim = false;
        $userId = (int) ($request->user()?->id ?? Auth::id());

        DB::transaction(function () use ($suratJalan, &$sudahTerkirim, $userId) {
            $sj = SuratJalan::with('pesananPenjualan')
                ->where('id', $suratJalan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sj->status === SuratJalan::STATUS_TERKIRIM) {
                $sudahTerkirim = true;
                return;
            }

            $sj->update([
                'status'       => SuratJalan::STATUS_TERKIRIM,
                'dikirim_oleh' => $userId,
            ]);

            if (
                $sj->pesananPenjualan
                && $sj->pesananPenjualan->status !== PesananPenjualan::STATUS_DIBATALKAN
            ) {
                $sj->pesananPenjualan->update(['status' => PesananPenjualan::STATUS_DIKIRIM]);
            }
        });

        if ($sudahTerkirim) {
            return back()->with('error', 'Surat jalan ini sudah berstatus TERKIRIM.');
        }

        return back()->with('success', "Surat jalan {$suratJalan->nomor_surat_jalan} ditandai TERKIRIM & status SO menjadi DIKIRIM.");
    }

    public function destroy(Request $request, SuratJalan $suratJalan): RedirectResponse
    {
        $this->ensureAdminGudang($request, 'Hanya admin gudang yang dapat menghapus surat jalan.');

        if ($suratJalan->status === SuratJalan::STATUS_TERKIRIM) {
            return back()->with('error', 'Surat jalan yang sudah TERKIRIM tidak dapat dihapus.');
        }

        DB::transaction(function () use ($suratJalan) {
            $sj = SuratJalan::with('pesananPenjualan')
                ->where('id', $suratJalan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sj->status === SuratJalan::STATUS_TERKIRIM) {
                abort(422, 'Surat jalan yang sudah TERKIRIM tidak dapat dihapus.');
            }

            if ($sj->pesananPenjualan && $sj->pesananPenjualan->status === PesananPenjualan::STATUS_DIKIRIM) {
                $sj->pesananPenjualan->update(['status' => PesananPenjualan::STATUS_DIKEMAS]);
            }

            $sj->delete();
        });

        return redirect()->route('surat-jalan.index')
            ->with('success', 'Surat jalan berhasil dihapus.');
    }
}