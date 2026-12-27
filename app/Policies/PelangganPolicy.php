<?php

namespace App\Policies;

use App\Models\Pelanggan;
use App\Models\Pengguna;

class PelangganPolicy extends BaseGudangPolicy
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

    public function update(Pengguna $user, Pelanggan $pelanggan): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG);
    }

    public function delete(Pengguna $user, Pelanggan $pelanggan): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG);
    }
}