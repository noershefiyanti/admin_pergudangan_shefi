<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokPersediaan extends Model
{
    protected $table = 'stok_persediaan';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'barang_id',
        'lokasi_rak_id',
        'nomor_kelompok',
        'tanggal_kedaluwarsa',
        'jumlah_fisik',
        'jumlah_dipesan',
    ];

    protected $casts = [
        'tanggal_kedaluwarsa' => 'date',
        'jumlah_fisik'       => 'integer',
        'jumlah_dipesan'     => 'integer',
    ];

    public function jumlahTersedia(): int
    {
        return max(0, (int) $this->jumlah_fisik - (int) $this->jumlah_dipesan);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function lokasiRak()
    {
        return $this->belongsTo(LokasiRak::class, 'lokasi_rak_id');
    }

    public function daftarAmbilBarang()
    {
        return $this->hasMany(DaftarAmbilBarang::class, 'stok_persediaan_id');
    }

    public function rincianPenghitunganFisik()
    {
        return $this->hasMany(RincianPenghitunganFisik::class, 'stok_persediaan_id');
    }
}