<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPenghitunganFisik extends Model
{
    protected $table = 'rincian_penghitungan_fisik';
    public $timestamps = false;

    protected $fillable = [
        'penghitungan_fisik_id',
        'barang_id',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'keterangan',
    ];

    public function penghitunganFisik()
    {
        return $this->belongsTo(PenghitunganFisik::class, 'penghitungan_fisik_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}