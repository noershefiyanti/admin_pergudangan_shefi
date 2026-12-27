<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemasok extends Model
{
    protected $table = 'pemasok';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_pemasok',
        'nama_pemasok',
        'telepon',
        'alamat',
    ];

    public function pesananPembelian()
    {
        return $this->hasMany(PesananPembelian::class, 'pemasok_id');
    }
}