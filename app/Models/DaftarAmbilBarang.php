<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarAmbilBarang extends Model
{
    protected $table = 'daftar_ambil_barang';
    public $timestamps = false;

    protected $fillable = [
        'pesanan_penjualan_id',
        'barang_id',
        'lokasi_rak_id',
        'jumlah_ambil',
        'status',
    ];

    public function pesananPenjualan()
    {
        return $this->belongsTo(PesananPenjualan::class, 'pesanan_penjualan_id');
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