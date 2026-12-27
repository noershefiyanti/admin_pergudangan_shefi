<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\PesananPembelian;

class PesananPembelianPolicy extends BaseGudangPolicy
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

    public function approve(Pengguna $user, PesananPembelian $po): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_MANAJER)
            && $po->status === PesananPembelian::STATUS_DRAFT
            && (int) $po->dibuat_oleh !== (int) $user->id;
    }

    public function delete(Pengguna $user, PesananPembelian $po): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && $po->status === PesananPembelian::STATUS_DRAFT;
    }
}