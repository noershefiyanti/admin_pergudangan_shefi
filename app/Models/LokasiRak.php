<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiRak extends Model
{
    protected $table = 'lokasi_rak';

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'gudang_id',
        'zona',
        'kode_rak',
        'kapasitas',
        'status_terkunci',
    ];

    protected $casts = [
        'kapasitas'       => 'integer',
        'status_terkunci' => 'boolean',
    ];

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function stokPersediaan()
    {
        return $this->hasMany(StokPersediaan::class, 'lokasi_rak_id');
    }

    public function mutasiStok()
    {
        return $this->hasMany(MutasiStok::class, 'lokasi_rak_id');
    }

    public function rincianPenerimaanBarang()
    {
        return $this->hasMany(RincianPenerimaanBarang::class, 'lokasi_rak_tujuan_id');
    }
}