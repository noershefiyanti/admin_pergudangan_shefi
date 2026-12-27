<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    public const DOKUMEN_PENERIMAAN = 'PENERIMAAN';
    public const DOKUMEN_SURAT_JALAN = 'SURAT_JALAN';
    public const DOKUMEN_PINDAH_RAK = 'PINDAH_RAK';
    public const DOKUMEN_PENYESUAIAN = 'PENYESUAIAN';

    public const MUTASI_MASUK = 'MASUK';
    public const MUTASI_KELUAR = 'KELUAR';
    public const MUTASI_PENYESUAIAN = 'PENYESUAIAN';

    protected $table = 'mutasi_stok';
    public $timestamps = false;

    protected $fillable = [
        'barang_id',
        'lokasi_rak_id',
        'nomor_kelompok',
        'jenis_dokumen',
        'dokumen_id',
        'jenis_mutasi',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'pengguna_id',
        'waktu_transaksi',
    ];

    protected $casts = [
        'dokumen_id'      => 'integer',
        'jumlah'          => 'integer',
        'stok_sebelum'    => 'integer',
        'stok_sesudah'    => 'integer',
        'waktu_transaksi' => 'datetime',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function lokasiRak()
    {
        return $this->belongsTo(LokasiRak::class, 'lokasi_rak_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}