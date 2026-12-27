<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';
    public $timestamps = false;

    protected $fillable = [
        'barang_id',
        'lokasi_rak_id',
        'nomor_kelompok',
        'jenis_dokumen',
        'dokumen_id',
        'jenis_mutasi',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'pengguna_id',
        'waktu_transaksi',
    ];

    protected $casts = [
        'waktu_transaksi' => 'datetime',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function lokasiRak()
    {
        return $this->belongsTo(LokasiRak::class, 'lokasi_rak_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}