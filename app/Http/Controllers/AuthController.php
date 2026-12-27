<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.signin');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = strtolower(trim($credentials['email']));
        $pengguna = Pengguna::where('email', $email)->first();

        if ($pengguna && !$pengguna->aktif) {
            return back()->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin Sistem.',
            ])->onlyInput('email');
        }

        if (Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            $request->session()->regenerate();

            if (!Auth::user()?->aktif) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin Sistem.',
                ])->onlyInput('email');
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function showRegister(): View
    {
        return view('auth.signup');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama'     => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email', 'max:150', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'nama.required'      => 'Nama lengkap wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah terdaftar.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $pengguna = DB::transaction(function () use ($validated) {
            return Pengguna::create([
                'nama_lengkap' => trim($validated['nama']),
                'email'        => strtolower(trim($validated['email'])),
                'kata_sandi'   => Hash::make($validated['password']),
                'peran'        => Pengguna::PERAN_OPERATOR,
                'aktif'        => true,
            ]);
        });

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var Pengguna|null $user */
        $user = $request->user();

        if (!$user || !$user->aktif) {
            abort(403, 'Akun tidak aktif.');
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'kata_sandi'   => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'kata_sandi.min'      => 'Kata sandi minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $payload = [
                'nama_lengkap' => trim($validated['nama_lengkap']),
            ];

            if (!empty($validated['kata_sandi'])) {
                $payload['kata_sandi'] = Hash::make($validated['kata_sandi']);
            }

            $user->update($payload);
        });

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}