<?php

namespace App\Policies;

use App\Models\PenerimaanBarang;
use App\Models\Pengguna;

class PenerimaanBarangPolicy extends BaseGudangPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $this->punyaPeran(
            $user,
            Pengguna::PERAN_ADMIN_SISTEM,
            Pengguna::PERAN_MANAJER,
            Pengguna::PERAN_ADMIN_GUDANG,
            Pengguna::PERAN_PEMERIKSA_KUALITAS,
            Pengguna::PERAN_OPERATOR
        );
    }

    public function create(Pengguna $user): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG);
    }

    public function verifikasiQc(Pengguna $user, PenerimaanBarang $grn): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_PEMERIKSA_KUALITAS)
            && $grn->status === PenerimaanBarang::STATUS_MENUNGGU_QC
            && (int) $grn->diterima_oleh !== (int) $user->id;
    }

    public function simpanKeRak(Pengguna $user, PenerimaanBarang $grn): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_OPERATOR)
            && $grn->status === PenerimaanBarang::STATUS_SIAP_SIMPAN_RAK;
    }

    public function delete(Pengguna $user, PenerimaanBarang $grn): bool
    {
        return $this->punyaPeran($user, Pengguna::PERAN_ADMIN_SISTEM, Pengguna::PERAN_ADMIN_GUDANG)
            && $grn->status === PenerimaanBarang::STATUS_MENUNGGU_QC;
    }
}