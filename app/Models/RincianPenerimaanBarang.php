<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPenerimaanBarang extends Model
{
    protected $table = 'rincian_penerimaan_barang';
    public $timestamps = false;

    protected $fillable = [
        'penerimaan_barang_id',
        'barang_id',
        'lokasi_rak_id',
        'jumlah_diterima',
        'kondisi',
    ];

    public function penerimaanBarang()
    {
        return $this->belongsTo(PenerimaanBarang::class, 'penerimaan_barang_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function lokasiRak()
    {
        return $this->belongsTo(LokasiRak::class, 'lokasi_rak_id');
    }
}