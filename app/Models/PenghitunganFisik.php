<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenghitunganFisik extends Model
{
    protected $table = 'penghitungan_fisik';
    public $timestamps = false;

    protected $fillable = [
        'nomor_opname',
        'gudang_id',
        'pengguna_id',
        'tanggal_opname',
        'status',
        'catatan',
    ];

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPenghitunganFisik::class, 'penghitungan_fisik_id');
    }
}