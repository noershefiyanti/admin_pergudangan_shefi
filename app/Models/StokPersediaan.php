<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokPersediaan extends Model
{
    protected $table = 'stok_persediaan';
    public $timestamps = false;

    protected $fillable = [
        'barang_id',
        'gudang_id',
        'lokasi_rak_id',
        'jumlah_stok',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function lokasiRak()
    {
        return $this->belongsTo(LokasiRak::class, 'lokasi_rak_id');
    }
}