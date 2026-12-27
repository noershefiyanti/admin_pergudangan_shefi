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
        Pengguna::PERAN_ADMIN_SISTEM,
        Pengguna::PERAN_MANAJER,
        Pengguna::PERAN_ADMIN_GUDANG,
        Pengguna::PERAN_PEMERIKSA_KUALITAS,
        Pengguna::PERAN_OPERATOR,
    ];

    private function ensureAdminSistem(
        Request $request,
        string $message = 'Hanya admin sistem yang dapat mengelola pengguna.'
    ): void {
        if (!$request->user()?->hasPeran(Pengguna::PERAN_ADMIN_SISTEM)) {
            abort(403, $message);
        }
    }

    public function index(Request $request): View
    {
        $this->ensureAdminSistem($request);

        $penggunaList = Pengguna::orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->get();

        $peranList = self::PERAN_LIST;

        return view('pengguna.index', compact('penggunaList', 'peranList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminSistem($request);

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
        $this->ensureAdminSistem($request);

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

        $aktifBaru = $request->has('aktif')
            ? $request->boolean('aktif')
            : (bool) $pengguna->aktif;

        $isSelf = (int) Auth::id() === (int) $pengguna->id;

        if ($isSelf && !$aktifBaru) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if (
            $isSelf
            && $pengguna->peran === Pengguna::PERAN_ADMIN_SISTEM
            && $validated['peran'] !== Pengguna::PERAN_ADMIN_SISTEM
        ) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran admin_sistem pada akun sendiri.');
        }

        try {
            DB::transaction(function () use ($pengguna, $validated, $aktifBaru) {
                $target = Pengguna::where('id', $pengguna->id)->lockForUpdate()->firstOrFail();

                $kehilanganAdminAktif = $target->peran === Pengguna::PERAN_ADMIN_SISTEM
                    && (bool) $target->aktif
                    && ($validated['peran'] !== Pengguna::PERAN_ADMIN_SISTEM || !$aktifBaru);

                if ($kehilanganAdminAktif) {
                    $jumlahAdminAktifLain = Pengguna::where('peran', Pengguna::PERAN_ADMIN_SISTEM)
                        ->where('aktif', true)
                        ->where('id', '!=', $target->id)
                        ->lockForUpdate()
                        ->count();

                    if ($jumlahAdminAktifLain === 0) {
                        throw new \RuntimeException('Minimal harus ada 1 akun admin_sistem yang aktif.');
                    }
                }

                $payload = [
                    'nama_lengkap' => trim($validated['nama_lengkap']),
                    'email'        => strtolower(trim($validated['email'])),
                    'peran'        => $validated['peran'],
                    'aktif'        => $aktifBaru,
                ];

                if (!empty($validated['kata_sandi'])) {
                    $payload['kata_sandi'] = Hash::make($validated['kata_sandi']);
                }

                $target->update($payload);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pengguna.index')
            ->with('success', "Data pengguna {$pengguna->nama_lengkap} berhasil diperbarui.");
    }

    public function toggleAktif(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        if ((int) Auth::id() === (int) $pengguna->id) {
            return back()->with('error', 'Anda tidak dapat mengubah status aktif akun sendiri.');
        }

        try {
            $statusBaru = false;

            DB::transaction(function () use ($pengguna, &$statusBaru) {
                $target = Pengguna::where('id', $pengguna->id)->lockForUpdate()->firstOrFail();
                $aktifSekarang = (bool) $target->aktif;

                if ($aktifSekarang && $target->peran === Pengguna::PERAN_ADMIN_SISTEM) {
                    $jumlahAdminAktifLain = Pengguna::where('peran', Pengguna::PERAN_ADMIN_SISTEM)
                        ->where('aktif', true)
                        ->where('id', '!=', $target->id)
                        ->lockForUpdate()
                        ->count();

                    if ($jumlahAdminAktifLain === 0) {
                        throw new \RuntimeException('Minimal harus ada 1 akun admin_sistem yang aktif.');
                    }
                }

                $statusBaru = !$aktifSekarang;
                $target->update(['aktif' => $statusBaru]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $statusLabel = $statusBaru ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$pengguna->nama_lengkap} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $this->ensureAdminSistem($request);

        if ((int) Auth::id() === (int) $pengguna->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        try {
            DB::transaction(function () use ($pengguna) {
                $target = Pengguna::where('id', $pengguna->id)->lockForUpdate()->firstOrFail();

                if ($target->peran === Pengguna::PERAN_ADMIN_SISTEM && (bool) $target->aktif) {
                    $jumlahAdminAktifLain = Pengguna::where('peran', Pengguna::PERAN_ADMIN_SISTEM)
                        ->where('aktif', true)
                        ->where('id', '!=', $target->id)
                        ->lockForUpdate()
                        ->count();

                    if ($jumlahAdminAktifLain === 0) {
                        throw new \RuntimeException('Akun admin_sistem aktif terakhir tidak dapat dihapus.');
                    }
                }

                $punyaRiwayat = $target->mutasiStok()->exists()
                    || $target->pesananPembelianDibuat()->exists()
                    || $target->pesananPembelianDisetujui()->exists()
                    || $target->pesananPenjualanDibuat()->exists()
                    || $target->penerimaanDiterima()->exists()
                    || $target->penerimaanDiperiksa()->exists()
                    || $target->daftarAmbilBarang()->exists()
                    || $target->suratJalanDikirim()->exists()
                    || $target->penghitunganFisikDibuat()->exists()
                    || $target->penghitunganFisikDisetujui()->exists();

                if ($punyaRiwayat) {
                    throw new \RuntimeException('Pengguna tidak dapat dihapus karena sudah memiliki riwayat transaksi. Nonaktifkan akun saja.');
                }

                $target->delete();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pengguna.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}