<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiRak extends Model
{
    protected $table = 'lokasi_rak';
    public $timestamps = false;

    protected $fillable = [
        'gudang_id',
        'kode_rak',
        'nama_rak',
        'keterangan',
    ];

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function stokPersediaan()
    {
        return $this->hasMany(StokPersediaan::class, 'lokasi_rak_id');
    }

    public function rincianPenerimaanBarang()
    {
        return $this->hasMany(RincianPenerimaanBarang::class, 'lokasi_rak_id');
    }

    public function daftarAmbilBarang()
    {
        return $this->hasMany(DaftarAmbilBarang::class, 'lokasi_rak_id');
    }
}