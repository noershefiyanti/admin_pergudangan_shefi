<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenghitunganFisik extends Model
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_BERLANGSUNG = 'BERLANGSUNG';
    public const STATUS_MENUNGGU_PERSETUJUAN = 'MENUNGGU_PERSETUJUAN';
    public const STATUS_DISETUJUI = 'DISETUJUI';
    public const STATUS_DITOLAK = 'DITOLAK';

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

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isBerlangsung(): bool
    {
        return $this->status === self::STATUS_BERLANGSUNG;
    }

    public function isDisetujui(): bool
    {
        return $this->status === self::STATUS_DISETUJUI;
    }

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