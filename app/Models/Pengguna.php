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

    protected $casts = [
        'aktif' => 'boolean',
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

    public function pesananPembelianDisetujui()
    {
        return $this->hasMany(PesananPembelian::class, 'disetujui_oleh');
    }

    public function pesananPenjualanDibuat()
    {
        return $this->hasMany(PesananPenjualan::class, 'dibuat_oleh');
    }

    public function penerimaanDiterima()
    {
        return $this->hasMany(PenerimaanBarang::class, 'diterima_oleh');
    }

    public function penerimaanDiperiksa()
    {
        return $this->hasMany(PenerimaanBarang::class, 'diperiksa_oleh');
    }

    public function daftarAmbilBarang()
    {
        return $this->hasMany(DaftarAmbilBarang::class, 'diambil_oleh');
    }

    public function suratJalanDikirim()
    {
        return $this->hasMany(SuratJalan::class, 'dikirim_oleh');
    }

    public function penghitunganFisikDibuat()
    {
        return $this->hasMany(PenghitunganFisik::class, 'dibuat_oleh');
    }

    public function penghitunganFisikDisetujui()
    {
        return $this->hasMany(PenghitunganFisik::class, 'disetujui_oleh');
    }
}