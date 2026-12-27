<?php

namespace App\Policies;

use App\Models\LokasiRak;
use App\Models\Pengguna;

class LokasiRakPolicy extends BaseGudangPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $this->punyaPeran(
            $user,
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_OPERATOR
        );
    }

    public function create(Pengguna $user): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }

    public function update(Pengguna $user, LokasiRak $lokasiRak): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }

    public function delete(Pengguna $user, LokasiRak $lokasiRak): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }
}