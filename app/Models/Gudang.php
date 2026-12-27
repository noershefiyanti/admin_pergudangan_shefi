<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gudang extends Model
{
    protected $table = 'gudang';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_gudang',
        'nama_gudang',
        'alamat',
    ];

    public function lokasiRak()
    {
        return $this->hasMany(LokasiRak::class, 'gudang_id');
    }

    public function penghitunganFisik()
    {
        return $this->hasMany(PenghitunganFisik::class, 'gudang_id');
    }
}