<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaanBarang extends Model
{
    public const STATUS_MENUNGGU_QC = 'MENUNGGU_QC';
    public const STATUS_SIAP_SIMPAN_RAK = 'SIAP_SIMPAN_RAK';
    public const STATUS_SELESAI = 'SELESAI';

    protected $table = 'penerimaan_barang';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_penerimaan',
        'pesanan_pembelian_id',
        'tanggal_terima',
        'nomor_surat_jalan_pemasok',
        'status',
        'diterima_oleh',
        'diperiksa_oleh',
    ];

    protected $casts = [
        'tanggal_terima' => 'date',
    ];

    public function pesananPembelian()
    {
        return $this->belongsTo(PesananPembelian::class, 'pesanan_pembelian_id');
    }

    public function penerima()
    {
        return $this->belongsTo(Pengguna::class, 'diterima_oleh');
    }

    public function pemeriksa()
    {
        return $this->belongsTo(Pengguna::class, 'diperiksa_oleh');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPenerimaanBarang::class, 'penerimaan_barang_id');
    }
}