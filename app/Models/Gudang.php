<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gudang extends Model
{
    protected $table = 'gudang';
    public $timestamps = false;

    protected $fillable = [
        'kode_gudang',
        'nama_gudang',
        'alamat',
        'kota',
        'penanggung_jawab',
    ];

    public function lokasiRak()
    {
        return $this->hasMany(LokasiRak::class, 'gudang_id');
    }

    public function stokPersediaan()
    {
        return $this->hasMany(StokPersediaan::class, 'gudang_id');
    }

    public function mutasiStok()
    {
        return $this->hasMany(MutasiStok::class, 'gudang_id');
    }

    public function penghitunganFisik()
    {
        return $this->hasMany(PenghitunganFisik::class, 'gudang_id');
    }
}