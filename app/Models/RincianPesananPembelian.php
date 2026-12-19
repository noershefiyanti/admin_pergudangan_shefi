<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPesananPembelian extends Model
{
    protected $table = 'rincian_pesanan_pembelian';
    public $timestamps = false;

    protected $fillable = [
        'pesanan_pembelian_id',
        'barang_id',
        'jumlah',
        'harga_satuan',
        'subtotal',
    ];

    public function pesananPembelian()
    {
        return $this->belongsTo(PesananPembelian::class, 'pesanan_pembelian_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}