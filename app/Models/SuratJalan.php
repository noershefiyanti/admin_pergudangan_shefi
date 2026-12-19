<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratJalan extends Model
{
    protected $table = 'surat_jalan';
    public $timestamps = false;

    protected $fillable = [
        'nomor_surat_jalan',
        'pesanan_penjualan_id',
        'tanggal_kirim',
        'kurir',
        'nomor_resi',
        'status_pengiriman',
    ];

    public function pesananPenjualan()
    {
        return $this->belongsTo(PesananPenjualan::class, 'pesanan_penjualan_id');
    }
}