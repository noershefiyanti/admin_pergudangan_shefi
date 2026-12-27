<?php

namespace App\Policies;

use App\Models\Gudang;
use App\Models\Pengguna;

class GudangPolicy extends BaseGudangPolicy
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

    public function update(Pengguna $user, Gudang $gudang): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }

    public function delete(Pengguna $user, Gudang $gudang): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }
}