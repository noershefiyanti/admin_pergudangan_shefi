<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemasok extends Model
{
    protected $table = 'pemasok';
    public $timestamps = false;

    protected $fillable = [
        'kode_pemasok',
        'nama_pemasok',
        'no_telepon',
        'email',
        'alamat',
    ];

    public function pesananPembelian()
    {
        return $this->hasMany(PesananPembelian::class, 'pemasok_id');
    }
}