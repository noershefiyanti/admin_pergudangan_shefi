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
        'jumlah_dipesan',
        'jumlah_diterima',
        'harga_satuan',
    ];

    protected $casts = [
        'jumlah_dipesan'  => 'integer',
        'jumlah_diterima' => 'integer',
        'harga_satuan'    => 'decimal:2',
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