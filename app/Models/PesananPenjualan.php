<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananPenjualan extends Model
{
    protected $table = 'pesanan_penjualan';
    public $timestamps = false;

    protected $fillable = [
        'nomor_so',
        'pelanggan_id',
        'pengguna_id',
        'tanggal_pesanan',
        'status',
        'total_harga',
        'catatan',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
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