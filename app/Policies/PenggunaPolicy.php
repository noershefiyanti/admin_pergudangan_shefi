<?php

namespace App\Policies;

use App\Models\Pengguna;

class PenggunaPolicy extends BaseGudangPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }

    public function create(Pengguna $user): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }

    public function update(Pengguna $user, Pengguna $target): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM);
    }

    public function toggleAktif(Pengguna $user, Pengguna $target): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM)
            && (int) $user->id !== (int) $target->id;
    }

    public function delete(Pengguna $user, Pengguna $target): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM)
            && (int) $user->id !== (int) $target->id;
    }
}