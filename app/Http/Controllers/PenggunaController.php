<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public const PERAN_LIST = [
        'admin_sistem',
        'manajer',
        'admin_gudang',
        'pemeriksa_kualitas',
        'operator',
    ];

    public function index(): View
    {
        $penggunaList = Pengguna::orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->get();

        $peranList = self::PERAN_LIST;

        return view('pengguna.index', compact('penggunaList', 'peranList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:150', 'unique:pengguna,email'],
            'kata_sandi'   => ['required', 'string', 'min:8', 'max:100'],
            'peran'        => ['required', 'string', Rule::in(self::PERAN_LIST)],
            'aktif'        => ['nullable', 'boolean'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email sudah terdaftar.',
            'kata_sandi.required'   => 'Kata sandi wajib diisi.',
            'kata_sandi.min'      => 'Kata sandi minimal 8 karakter.',
            'peran.required'        => 'Peran wajib dipilih.',
            'peran.in'              => 'Peran tidak valid.',
        ]);

        DB::transaction(function () use ($validated, $request) {
            Pengguna::create([
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'email'        => strtolower(trim($validated['email'])),
                'kata_sandi'   => Hash::make($validated['kata_sandi']),
                'peran'        => $validated['peran'],
                'aktif'        => $request->boolean('aktif', true),
            ]);
        });

        return redirect()->route('pengguna.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('pengguna', 'email')->ignore($pengguna->id)],
            'kata_sandi'   => ['nullable', 'string', 'min:8', 'max:100'],
            'peran'        => ['required', 'string', Rule::in(self::PERAN_LIST)],
            'aktif'        => ['nullable', 'boolean'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email sudah digunakan pengguna lain.',
            'kata_sandi.min'      => 'Kata sandi minimal 8 karakter.',
            'peran.required'        => 'Peran wajib dipilih.',
            'peran.in'              => 'Peran tidak valid.',
        ]);

        $aktifBaru = $request->boolean('aktif', (bool) $pengguna->aktif);

        if ((int) Auth::id() === (int) $pengguna->id && !$aktifBaru) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        DB::transaction(function () use ($pengguna, $validated, $aktifBaru) {
            $payload = [
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'email'        => strtolower(trim($validated['email'])),
                'peran'        => $validated['peran'],
                'aktif'        => $aktifBaru,
            ];

            if (!empty($validated['kata_sandi'])) {
                $payload['kata_sandi'] = Hash::make($validated['kata_sandi']);
            }

            $pengguna->update($payload);
        });

        return redirect()->route('pengguna.index')
            ->with('success', "Data pengguna {$pengguna->nama_lengkap} berhasil diperbarui.");
    }

    public function toggleAktif(Pengguna $pengguna): RedirectResponse
    {
        if ((int) Auth::id() === (int) $pengguna->id) {
            return back()->with('error', 'Anda tidak dapat mengubah status aktif akun sendiri.');
        }

        $pengguna->update(['aktif' => !(bool) $pengguna->aktif]);

        $statusLabel = $pengguna->aktif ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun {$pengguna->nama_lengkap} berhasil {$statusLabel}.");
    }

    public function destroy(Pengguna $pengguna): RedirectResponse
    {
        if ((int) Auth::id() === (int) $pengguna->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $punyaRiwayat = $pengguna->mutasiStok()->exists()
            || $pengguna->pesananPembelianDibuat()->exists()
            || $pengguna->pesananPembelianDisetujui()->exists()
            || $pengguna->pesananPenjualanDibuat()->exists()
            || $pengguna->penerimaanDiterima()->exists()
            || $pengguna->penerimaanDiperiksa()->exists()
            || $pengguna->daftarAmbilBarang()->exists()
            || $pengguna->suratJalanDikirim()->exists()
            || $pengguna->penghitunganFisikDibuat()->exists()
            || $pengguna->penghitunganFisikDisetujui()->exists();

        if ($punyaRiwayat) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena sudah memiliki riwayat transaksi. Nonaktifkan akun saja.');
        }

        $pengguna->delete();

        return redirect()->route('pengguna.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}