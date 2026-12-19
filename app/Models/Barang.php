<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';
    public $timestamps = false;

    protected $fillable = [
        'kategori_id',
        'kode_barang',
        'nama_barang',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'deskripsi',
        'gambar',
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

    public function rincianPenghitunganFisik()
    {
        return $this->hasMany(RincianPenghitunganFisik::class, 'barang_id');
    }
}