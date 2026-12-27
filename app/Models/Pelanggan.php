<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_pelanggan',
        'nama_pelanggan',
        'telepon',
        'alamat',
    ];

    public function pesananPenjualan()
    {
        return $this->hasMany(PesananPenjualan::class, 'pelanggan_id');
    }
}