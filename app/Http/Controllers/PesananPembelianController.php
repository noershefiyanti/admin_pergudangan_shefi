<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\PesananPembelian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PesananPembelianController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $pesanan = PesananPembelian::with(['pemasok', 'pembuat', 'penyetuju', 'rincian.barang'])
            ->orderByDesc('dibuat_pada')
            ->get();

        $pemasokList = Pemasok::orderBy('nama_pemasok')->get();
        $barangList = Barang::orderBy('nama_barang')->get();

        // Generate saran nomor PO otomatis
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $last = PesananPembelian::where('nomor_po', 'like', $prefix . '%')->orderByDesc('id')->first();
        $nextSeq = $last ? ((int) substr($last->nomor_po, -3)) + 1 : 1;
        $suggestedNomorPo = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        return view('pesanan_pembelian.index', compact('pesanan', 'pemasokList', 'barangList', 'suggestedNomorPo'));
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
            'nomor_po'                 => ['required', 'string', 'max:50', 'unique:pesanan_pembelian,nomor_po'],
            'pemasok_id'               => ['required', 'exists:pemasok,id'],
            'tanggal_pesan'            => ['required', 'date'],
            'items'                    => ['required', 'array', 'min:1'],
            'items.*.barang_id'        => ['required', 'exists:barang,id'],
            'items.*.jumlah_dipesan'   => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan'     => ['required', 'numeric', 'min:0'],
        ], [
            'nomor_po.required'        => 'Nomor PO wajib diisi.',
            'nomor_po.unique'          => 'Nomor PO sudah digunakan.',
            'pemasok_id.required'      => 'Pemasok wajib dipilih.',
            'tanggal_pesan.required'   => 'Tanggal pesan wajib diisi.',
            'items.required'           => 'Minimal harus ada 1 barang dalam PO.',
            'items.min'                => 'Minimal harus ada 1 barang dalam PO.',
        ]);

        DB::transaction(function () use ($validated) {
            $po = PesananPembelian::create([
                'nomor_po'      => $validated['nomor_po'],
                'pemasok_id'    => $validated['pemasok_id'],
                'tanggal_pesan' => $validated['tanggal_pesan'],
                'status'        => 'draft',
                'dibuat_oleh'   => Auth::id(),
            ]);

            foreach ($validated['items'] as $item) {
                $po->rincian()->create([
                    'barang_id'       => $item['barang_id'],
                    'jumlah_dipesan'  => $item['jumlah_dipesan'],
                    'jumlah_diterima' => 0,
                    'harga_satuan'    => $item['harga_satuan'],
                ]);
            }
        });

        return redirect()->route('pesanan-pembelian.index')
            ->with('success', 'Pesanan Pembelian (PO) berhasil dibuat.');
    }

    public function approve(PesananPembelian $pesananPembelian)
    {
        if ($pesananPembelian->status !== 'draft') {
            return back()->with('error', 'Hanya PO berstatus Draft yang dapat disetujui.');
        }

        $pesananPembelian->update([
            'status'         => 'disetujui',
            'disetujui_oleh' => Auth::id(),
        ]);

        return redirect()->route('pesanan-pembelian.index')
            ->with('success', "PO {$pesananPembelian->nomor_po} berhasil disetujui.");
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
    public function destroy(PesananPembelian $pesananPembelian)
    {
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
