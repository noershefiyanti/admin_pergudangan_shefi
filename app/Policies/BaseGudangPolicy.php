<?php

namespace App\Policies;

use App\Models\Pengguna;

abstract class BaseGudangPolicy
{
    public function before(Pengguna $user, string $ability): ?bool
    {
        if (!$user->aktif) {
            return false;
        }

        return null;
    }

    protected function punyaPeran(Pengguna $user, string ...$peran): bool
    {
        return $user->hasPeran(...$peran);
    }
}