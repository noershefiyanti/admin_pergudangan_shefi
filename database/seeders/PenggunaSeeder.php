<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'nama_lengkap' => 'Admin Sistem',
                'email'        => 'admin@gudang.com',
                'kata_sandi'   => Hash::make('password123'),
                'peran'        => 'admin_sistem',
                'aktif'        => 1,
            ],
            [
                'nama_lengkap' => 'Manajer Gudang',
                'email'        => 'manajer@gudang.com',
                'kata_sandi'   => Hash::make('password123'),
                'peran'        => 'manajer',
                'aktif'        => 1,
            ],
            [
                'nama_lengkap' => 'Admin Gudang',
                'email'        => 'admingudang@gudang.com',
                'kata_sandi'   => Hash::make('password123'),
                'peran'        => 'admin_gudang',
                'aktif'        => 1,
            ],
            [
                'nama_lengkap' => 'Pemeriksa Kualitas',
                'email'        => 'qc@gudang.com',
                'kata_sandi'   => Hash::make('password123'),
                'peran'        => 'pemeriksa_kualitas',
                'aktif'        => 1,
            ],
            [
                'nama_lengkap' => 'Operator Gudang',
                'email'        => 'operator@gudang.com',
                'kata_sandi'   => Hash::make('password123'),
                'peran'        => 'operator',
                'aktif'        => 1,
            ],
        ];

        foreach ($users as $user) {
            Pengguna::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}