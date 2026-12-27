<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPesananPenjualan extends Model
{
    protected $table = 'rincian_pesanan_penjualan';
    public $timestamps = false;

    protected $fillable = [
        'pesanan_penjualan_id',
        'barang_id',
        'jumlah_dipesan',
        'jumlah_diambil',
    ];

    protected $casts = [
        'jumlah_dipesan' => 'integer',
        'jumlah_diambil' => 'integer',
    ];

    public function pesananPenjualan()
    {
        return $this->belongsTo(PesananPenjualan::class, 'pesanan_penjualan_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}