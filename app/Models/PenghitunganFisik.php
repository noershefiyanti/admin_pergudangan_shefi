<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenghitunganFisik extends Model
{
    protected $table = 'penghitungan_fisik';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_audit',
        'gudang_id',
        'tanggal_audit',
        'status',
        'dibuat_oleh',
        'disetujui_oleh',
    ];

    protected $casts = [
        'tanggal_audit' => 'date',
    ];

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function penyetuju()
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPenghitunganFisik::class, 'penghitungan_fisik_id');
    }
}