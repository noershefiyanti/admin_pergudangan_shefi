<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarAmbilBarang extends Model
{
    public const STATUS_MENUNGGU = 'MENUNGGU';
    public const STATUS_SELESAI = 'SELESAI';

    protected $table = 'daftar_ambil_barang';
    public $timestamps = false;

    protected $fillable = [
        'pesanan_penjualan_id',
        'stok_persediaan_id',
        'jumlah_harus_diambil',
        'jumlah_sudah_diambil',
        'diambil_oleh',
        'status',
    ];

    protected $casts = [
        'jumlah_harus_diambil' => 'integer',
        'jumlah_sudah_diambil' => 'integer',
    ];

    public function pesananPenjualan()
    {
        return $this->belongsTo(PesananPenjualan::class, 'pesanan_penjualan_id');
    }

    public function stokPersediaan()
    {
        return $this->belongsTo(StokPersediaan::class, 'stok_persediaan_id');
    }

    public function operator()
    {
        return $this->belongsTo(Pengguna::class, 'diambil_oleh');
    }
}