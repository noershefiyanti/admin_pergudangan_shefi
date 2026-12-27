<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananPembelian extends Model
{
    protected $table = 'pesanan_pembelian';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_po',
        'pemasok_id',
        'tanggal_pesan',
        'status',
        'dibuat_oleh',
        'disetujui_oleh',
    ];

    protected $casts = [
        'tanggal_pesan' => 'date',
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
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
        return $this->hasMany(RincianPesananPembelian::class, 'pesanan_pembelian_id');
    }

    public function penerimaanBarang()
    {
        return $this->hasMany(PenerimaanBarang::class, 'pesanan_pembelian_id');
    }
}