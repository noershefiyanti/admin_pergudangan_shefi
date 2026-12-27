<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\SuratJalan;

class SuratJalanPolicy extends BaseGudangPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $this->punyaPeran(
            $user,
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_PEMERIKSA_KUALITAS
        );
    }

    public function create(Pengguna $user): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG);
    }

    public function tandaiTerkirim(Pengguna $user, SuratJalan $sj): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && $sj->status !== SuratJalan::STATUS_TERKIRIM;
    }

    public function delete(Pengguna $user, SuratJalan $sj): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && $sj->status !== SuratJalan::STATUS_TERKIRIM;
    }
}