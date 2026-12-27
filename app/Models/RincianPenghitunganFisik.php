<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPenghitunganFisik extends Model
{
    protected $table = 'rincian_penghitungan_fisik';
    public $timestamps = false;

    protected $fillable = [
        'penghitungan_fisik_id',
        'stok_persediaan_id',
        'jumlah_sistem',
        'jumlah_fisik',
        'catatan',
    ];

    protected $guarded = [
        'selisih',
    ];

    protected $casts = [
        'jumlah_sistem' => 'integer',
        'jumlah_fisik'  => 'integer',
        'selisih'       => 'integer',
    ];

    public function penghitunganFisik()
    {
        return $this->belongsTo(PenghitunganFisik::class, 'penghitungan_fisik_id');
    }

    public function stokPersediaan()
    {
        return $this->belongsTo(StokPersediaan::class, 'stok_persediaan_id');
    }
}