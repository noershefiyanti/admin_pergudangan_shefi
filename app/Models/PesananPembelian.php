<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananPembelian extends Model
{
    protected $table = 'pesanan_pembelian';
    public $timestamps = false;

    protected $fillable = [
        'nomor_po',
        'pemasok_id',
        'pengguna_id',
        'tanggal_pesanan',
        'status',
        'total_harga',
        'catatan',
    ];

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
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