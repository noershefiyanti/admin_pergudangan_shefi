<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaanBarang extends Model
{
    protected $table = 'penerimaan_barang';
    public $timestamps = false;

    protected $fillable = [
        'nomor_penerimaan',
        'pesanan_pembelian_id',
        'gudang_id',
        'pengguna_id',
        'tanggal_terima',
        'status',
        'catatan',
    ];

    public function pesananPembelian()
    {
        return $this->belongsTo(PesananPembelian::class, 'pesanan_pembelian_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPenerimaanBarang::class, 'penerimaan_barang_id');
    }
}