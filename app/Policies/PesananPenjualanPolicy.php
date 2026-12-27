<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\PesananPenjualan;

class PesananPenjualanPolicy extends BaseGudangPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $this->punyaPeran(
            $user,
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG
        );
    }

    public function create(Pengguna $user): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG);
    }

    public function prosesAmbil(Pengguna $user, PesananPenjualan $so): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && $so->status === PesananPenjualan::STATUS_MENUNGGU;
    }

    public function batalkan(Pengguna $user, PesananPenjualan $so): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && !in_array($so->status, [
                PesananPenjualan::STATUS_DIKEMAS,
                PesananPenjualan::STATUS_DIKIRIM,
                PesananPenjualan::STATUS_DIBATALKAN,
            ], true);
    }

    public function delete(Pengguna $user, PesananPenjualan $so): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && $so->status === PesananPenjualan::STATUS_MENUNGGU;
    }
}