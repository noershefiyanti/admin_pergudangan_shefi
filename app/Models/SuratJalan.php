<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratJalan extends Model
{
    public const STATUS_SIAP_KIRIM = 'SIAP_KIRIM';
    public const STATUS_DALAM_PERJALANAN = 'DALAM_PERJALANAN';
    public const STATUS_TERKIRIM = 'TERKIRIM';
    public const STATUS_DIBATALKAN = 'DIBATALKAN';

    protected $table = 'surat_jalan';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_surat_jalan',
        'pesanan_penjualan_id',
        'tanggal_kirim',
        'nama_pengemudi',
        'nomor_kendaraan',
        'status',
        'dikirim_oleh',
    ];

    protected $casts = [
        'tanggal_kirim' => 'date',
    ];

    public function pesananPenjualan()
    {
        return $this->belongsTo(PesananPenjualan::class, 'pesanan_penjualan_id');
    }

    public function pengirim()
    {
        return $this->belongsTo(Pengguna::class, 'dikirim_oleh');
    }
}