<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    public const PERAN_ADMIN_SISTEM = 'admin_sistem';
    public const PERAN_MANAJER = 'manajer';
    public const PERAN_ADMIN_GUDANG = 'admin_gudang';
    public const PERAN_PEMERIKSA_KUALITAS = 'pemeriksa_kualitas';
    public const PERAN_OPERATOR = 'operator';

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
        'remember_token',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public static function daftarPeran(): array
    {
        return [
            self::PERAN_ADMIN_SISTEM,
            self::PERAN_MANAJER,
            self::PERAN_ADMIN_GUDANG,
            self::PERAN_PEMERIKSA_KUALITAS,
            self::PERAN_OPERATOR,
        ];
    }

    // Wajib agar Auth::attempt() membaca kolom `kata_sandi`
    public function getAuthPassword(): string
    {
        return (string) $this->kata_sandi;
    }

    public function hasPeran(string ...$peran): bool
    {
        if (!$this->aktif) {
            return false;
        }

        return in_array($this->peran, $peran, true);
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'pengguna_id');
    }

    public function pesananPembelianDibuat(): HasMany
    {
        return $this->hasMany(PesananPembelian::class, 'dibuat_oleh');
    }

    public function pesananPembelianDisetujui(): HasMany
    {
        return $this->hasMany(PesananPembelian::class, 'disetujui_oleh');
    }

    public function pesananPenjualanDibuat(): HasMany
    {
        return $this->hasMany(PesananPenjualan::class, 'dibuat_oleh');
    }

    public function penerimaanDiterima(): HasMany
    {
        return $this->hasMany(PenerimaanBarang::class, 'diterima_oleh');
    }

    public function penerimaanDiperiksa(): HasMany
    {
        return $this->hasMany(PenerimaanBarang::class, 'diperiksa_oleh');
    }

    public function daftarAmbilBarang(): HasMany
    {
        return $this->hasMany(DaftarAmbilBarang::class, 'diambil_oleh');
    }

    public function suratJalanDikirim(): HasMany
    {
        return $this->hasMany(SuratJalan::class, 'dikirim_oleh');
    }

    public function penghitunganFisikDibuat(): HasMany
    {
        return $this->hasMany(PenghitunganFisik::class, 'dibuat_oleh');
    }

    public function penghitunganFisikDisetujui(): HasMany
    {
        return $this->hasMany(PenghitunganFisik::class, 'disetujui_oleh');
    }
}