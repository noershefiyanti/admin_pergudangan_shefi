<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    public const METODE_FIFO = 'FIFO';
    public const METODE_FEFO = 'FEFO';

    protected $table = 'barang';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kategori_id',
        'kode_sku',
        'kode_batang',
        'nama_barang',
        'satuan',
        'stok_minimum',
        'metode_keluar',
        'punya_kedaluwarsa',
    ];

    protected $casts = [
        'stok_minimum'      => 'integer',
        'punya_kedaluwarsa' => 'boolean',
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriBarang::class, 'kategori_id');
    }

    public function stokPersediaan()
    {
        return $this->hasMany(StokPersediaan::class, 'barang_id');
    }

    public function mutasiStok()
    {
        return $this->hasMany(MutasiStok::class, 'barang_id');
    }

    public function rincianPesananPembelian()
    {
        return $this->hasMany(RincianPesananPembelian::class, 'barang_id');
    }

    public function rincianPenerimaanBarang()
    {
        return $this->hasMany(RincianPenerimaanBarang::class, 'barang_id');
    }

    public function rincianPesananPenjualan()
    {
        return $this->hasMany(RincianPesananPenjualan::class, 'barang_id');
    }
}