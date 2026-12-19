<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'kata_sandi',
        'peran',
        'aktif',
    ];

    protected $hidden = [
        'kata_sandi',
    ];

    // Wajib agar Auth::attempt() membaca kolom `kata_sandi`
    public function getAuthPassword()
    {
        return $this->kata_sandi;
    }

    public function mutasiStok()
    {
        return $this->hasMany(MutasiStok::class, 'pengguna_id');
    }

    public function pesananPembelianDibuat()
    {
        return $this->hasMany(PesananPembelian::class, 'dibuat_oleh');
    }

    public function pesananPenjualanDibuat()
    {
        return $this->hasMany(PesananPenjualan::class, 'dibuat_oleh');
    }

    public function penghitunganFisikDibuat()
    {
        return $this->hasMany(PenghitunganFisik::class, 'dibuat_oleh');
    }
}