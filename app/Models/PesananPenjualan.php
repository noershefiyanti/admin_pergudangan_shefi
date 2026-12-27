<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananPenjualan extends Model
{
    public const STATUS_MENUNGGU = 'MENUNGGU';
    public const STATUS_PENGAMBILAN = 'PENGAMBILAN';
    public const STATUS_DIKEMAS = 'DIKEMAS';
    public const STATUS_DIKIRIM = 'DIKIRIM';
    public const STATUS_DIBATALKAN = 'DIBATALKAN';

    protected $table = 'pesanan_penjualan';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_so',
        'pelanggan_id',
        'tanggal_pesan',
        'status',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal_pesan' => 'date',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPesananPenjualan::class, 'pesanan_penjualan_id');
    }

    public function daftarAmbilBarang()
    {
        return $this->hasMany(DaftarAmbilBarang::class, 'pesanan_penjualan_id');
    }

    public function suratJalan()
    {
        return $this->hasOne(SuratJalan::class, 'pesanan_penjualan_id');
    }
}