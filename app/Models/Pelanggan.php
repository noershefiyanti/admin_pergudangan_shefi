<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';
    public $timestamps = false;

    protected $fillable = [
        'kode_pelanggan',
        'nama_pelanggan',
        'no_telepon',
        'email',
        'alamat',
    ];

    public function pesananPenjualan()
    {
        return $this->hasMany(PesananPenjualan::class, 'pelanggan_id');
    }
}