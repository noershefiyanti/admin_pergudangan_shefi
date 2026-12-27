<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPenerimaanBarang extends Model
{
    public const STATUS_BELUM_DISIMPAN = 'BELUM_DISIMPAN';
    public const STATUS_SUDAH_DISIMPAN = 'SUDAH_DISIMPAN';

    protected $table = 'rincian_penerimaan_barang';
    public $timestamps = false;

    protected $fillable = [
        'penerimaan_barang_id',
        'barang_id',
        'lokasi_rak_tujuan_id',
        'nomor_kelompok',
        'tanggal_kedaluwarsa',
        'jumlah_lolos',
        'jumlah_ditolak',
        'status_penempatan',
    ];

    protected $casts = [
        'tanggal_kedaluwarsa' => 'date',
        'jumlah_lolos'       => 'integer',
        'jumlah_ditolak'     => 'integer',
    ];

    public function penerimaanBarang()
    {
        return $this->belongsTo(PenerimaanBarang::class, 'penerimaan_barang_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function lokasiRakTujuan()
    {
        return $this->belongsTo(LokasiRak::class, 'lokasi_rak_tujuan_id');
    }
}