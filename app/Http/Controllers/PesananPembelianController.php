<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\PesananPembelian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananPembelianController extends Controller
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
            Pengguna::PERAN_ADMIN_SISTEM
        )) {
            abort(403, 'Anda tidak memiliki akses ke pesanan pembelian (PO).');
        }

        $pesanan = PesananPembelian::with(['pemasok', 'pembuat', 'penyetuju', 'rincian.barang'])
            ->orderByDesc('dibuat_pada')
            ->get();

        $pemasokList = Pemasok::orderBy('nama_pemasok')->get();
        $barangList = Barang::orderBy('nama_barang')->get();

        // Generate saran nomor PO otomatis
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $last = PesananPembelian::where('nomor_po', 'like', $prefix . '%')->orderByDesc('id')->first();
        $nextSeq = $last ? ((int) substr($last->nomor_po, -3)) + 1 : 1;
        $suggestedNomorPo = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $canCreatePo  = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);
        $canApprovePo = $user->hasPeran(Pengguna::PERAN_MANAJER);
        $canDeletePo  = $user->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM);

        return view('pesanan_pembelian.index', compact(
            'pesanan',
            'pemasokList',
            'barangList',
            'suggestedNomorPo',
            'canCreatePo',
            'canApprovePo',
            'canDeletePo'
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
            abort(403, 'Hanya admin gudang yang dapat membuat draf PO.');
        }

        $validated = $request->validate([
            'nomor_po'               => ['required', 'string', 'max:50', 'unique:pesanan_pembelian,nomor_po'],
            'pemasok_id'             => ['required', 'integer', 'exists:pemasok,id'],
            'tanggal_pesan'          => ['required', 'date'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.barang_id'      => ['required', 'integer', 'exists:barang,id'],
            'items.*.jumlah_dipesan' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan'   => ['required', 'numeric', 'min:0'],
        ], [
            'nomor_po.required'      => 'Nomor PO wajib diisi.',
            'nomor_po.unique'        => 'Nomor PO sudah digunakan.',
            'pemasok_id.required'    => 'Pemasok wajib dipilih.',
            'tanggal_pesan.required' => 'Tanggal pesan wajib diisi.',
            'items.required'         => 'Minimal harus ada 1 barang dalam PO.',
            'items.min'              => 'Minimal harus ada 1 barang dalam PO.',
        ]);

        DB::transaction(function () use ($validated, $user) {
            $po = PesananPembelian::create([
                'nomor_po'      => $validated['nomor_po'],
                'pemasok_id'    => (int) $validated['pemasok_id'],
                'tanggal_pesan' => $validated['tanggal_pesan'],
                'status'        => PesananPembelian::STATUS_DRAFT,
                'dibuat_oleh'   => (int) $user->id ?: Auth::id(),
            ]);

            foreach ($validated['items'] as $item) {
                $po->rincian()->create([
                    'barang_id'       => (int) $item['barang_id'],
                    'jumlah_dipesan'  => (int) $item['jumlah_dipesan'],
                    'jumlah_diterima' => 0,
                    'harga_satuan'    => $item['harga_satuan'],
                ]);
            }
        });

        return redirect()->route('pesanan-pembelian.index')
            ->with('success', 'Pesanan Pembelian (PO) berhasil dibuat.');
    }

    public function approve(Request $request, PesananPembelian $pesananPembelian): RedirectResponse
    {
        $user = $request->user();

        if (!$user?->hasPeran(Pengguna::PERAN_MANAJER)) {
            abort(403, 'Hanya manajer yang dapat menyetujui PO.');
        }

        try {
            DB::transaction(function () use ($pesananPembelian, $user) {
                $po = PesananPembelian::where('id', $pesananPembelian->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($po->status !== PesananPembelian::STATUS_DRAFT) {
                    abort(422, 'Hanya PO berstatus draft yang dapat disetujui.');
                }

                if ((int) $po->dibuat_oleh === (int) $user->id) {
                    abort(403, 'Segregation of Duties: tidak boleh menyetujui PO yang dibuat sendiri.');
                }

                $po->update([
                    'status'         => PesananPembelian::STATUS_DISETUJUI,
                    'disetujui_oleh' => (int) $user->id,
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pesanan-pembelian.index')
            ->with('success', "PO {$pesananPembelian->nomor_po} berhasil disetujui.");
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
    public function destroy(Request $request, PesananPembelian $pesananPembelian): RedirectResponse
    {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_GUDANG, Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, 'Hanya admin gudang yang dapat menghapus draf PO.');
        }

        if (in_array($pesananPembelian->status, [
            PesananPembelian::STATUS_DISETUJUI,
            PesananPembelian::STATUS_DITERIMA_SEBAGIAN,
            PesananPembelian::STATUS_SELESAI,
        ], true)) {
            return back()->with('error', 'PO yang sudah disetujui atau diproses tidak dapat dihapus.');
        }

        if ($pesananPembelian->penerimaanBarang()->exists()) {
            return back()->with('error', 'PO tidak dapat dihapus karena sudah memiliki riwayat penerimaan barang.');
        }

        DB::transaction(function () use ($pesananPembelian) {
            $pesananPembelian->rincian()->delete();
            $pesananPembelian->delete();
        });

        return redirect()->route('pesanan-pembelian.index')
            ->with('success', 'Pesanan Pembelian (PO) berhasil dihapus.');
    }
}