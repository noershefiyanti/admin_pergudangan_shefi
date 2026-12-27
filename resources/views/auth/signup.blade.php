<!DOCTYPE html>
<html lang="id" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }" :class="{ 'dark': darkMode }">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign Up | WMS Gudang</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans antialiased dark:bg-gray-900">
  <div class="relative flex min-h-screen w-full flex-col justify-center lg:flex-row">

    <!-- Panel Kiri: Form Register -->
    <div class="flex flex-1 flex-col justify-center px-6 py-10 sm:px-12 lg:w-1/2 lg:px-16 xl:px-24">
      <div class="mx-auto w-full max-w-md">

        <!-- Logo (Gaya Dashboard) & Toggle Dark Mode -->
        <div class="mb-7 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="flex size-10 items-center justify-center rounded-xl bg-brand-500 text-white shadow-lg shadow-brand-500/30">
              <svg class="size-5.5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="4" y="10" width="3.5" height="9" rx="1.5" fill="currentColor" />
                <rect x="10.25" y="5" width="3.5" height="14" rx="1.5" fill="currentColor" fill-opacity="0.85" />
                <rect x="16.5" y="12" width="3.5" height="7" rx="1.5" fill="currentColor" fill-opacity="0.7" />
              </svg>
              <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 font-bold text-white">
                    W
            </div>
            </div>
            <div>
              <span class="block text-lg font-bold leading-tight tracking-tight text-gray-900 dark:text-white">WMS Gudang</span>
              <span class="block text-xs font-medium text-gray-500 dark:text-gray-400">Warehouse Management</span>
            </div>
          </div>

          {{-- <button
            type="button"
            @click="darkMode = !darkMode; localStorage.setItem('darkMode', darkMode)"
            class="flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
            aria-label="Toggle Dark Mode"
          >
            <svg x-show="!darkMode" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
            <svg x-show="darkMode" x-cloak class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="4" />
              <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
            </svg>
          </button> --}}
        </div>

        <!-- Judul -->
        <div class="mb-6">
          <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl dark:text-white/90">
            Buat Akun Baru
          </h1>
          <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
            Lengkapi data di bawah untuk mulai mengelola operasional gudang.
          </p>
        </div>

        <!-- Alert Error -->
        @if ($errors->any())
          <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-600 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <ul class="space-y-0.5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <!-- Form -->
        <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
          @csrf

          <!-- Nama Lengkap -->
          <div>
            <label for="nama" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
              Nama Lengkap <span class="text-red-500">*</span>
            </label>
            <div class="relative flex items-center">
              <span class="pointer-events-none absolute inset-s-3.5 text-gray-400 dark:text-gray-500">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
              </span>
              <input
                id="nama"
                type="text"
                name="nama"
                value="{{ old('nama') }}"
                placeholder="Contoh: Budi Santoso"
                required
                class="h-11 w-full rounded-[10px] border border-gray-300 bg-white ps-11 pe-4 text-sm text-gray-800 shadow-theme-xs outline-hidden transition placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40"
              />
            </div>
          </div>

          <!-- Email -->
          <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
              Email <span class="text-red-500">*</span>
            </label>
            <div class="relative flex items-center">
              <span class="pointer-events-none absolute inset-s-3.5 text-gray-400 dark:text-gray-500">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="20" height="16" x="2" y="4" rx="2" />
                  <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                </svg>
              </span>
              <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="budi@gudang.com"
                required
                class="h-11 w-full rounded-[10px] border border-gray-300 bg-white ps-11 pe-4 text-sm text-gray-800 shadow-theme-xs outline-hidden transition placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40"
              />
            </div>
          </div>

          <!-- No Telepon -->
          <div>
            <label for="no_telepon" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
              No. Telepon
            </label>
            <div class="relative flex items-center">
              <span class="pointer-events-none absolute inset-s-3.5 text-gray-400 dark:text-gray-500">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                </svg>
              </span>
              <input
                id="no_telepon"
                type="text"
                name="no_telepon"
                value="{{ old('no_telepon') }}"
                placeholder="08xxxxxxxxxx"
                class="h-11 w-full rounded-[10px] border border-gray-300 bg-white ps-11 pe-4 text-sm text-gray-800 shadow-theme-xs outline-hidden transition placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40"
              />
            </div>
          </div>

          <!-- Grid Password & Konfirmasi -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" x-data="{ showPass: false }">
            <div>
              <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                Password <span class="text-red-500">*</span>
              </label>
              <div class="relative flex items-center">
                <span class="pointer-events-none absolute inset-s-3.5 text-gray-400 dark:text-gray-500">
                  <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                  </svg>
                </span>
                <input
                  id="password"
                  :type="showPass ? 'text' : 'password'"
                  name="password"
                  placeholder="Min. 6 karakter"
                  required
                  class="h-11 w-full rounded-[10px] border border-gray-300 bg-white ps-10 pe-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40"
                />
              </div>
            </div>

            <div>
              <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                Konfirmasi <span class="text-red-500">*</span>
              </label>
              <div class="relative flex items-center">
                <span class="pointer-events-none absolute inset-s-3.5 text-gray-400 dark:text-gray-500">
                  <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    <path d="m9 12 2 2 4-4" />
                  </svg>
                </span>
                <input
                  id="password_confirmation"
                  :type="showPass ? 'text' : 'password'"
                  name="password_confirmation"
                  placeholder="Ulangi password"
                  required
                  class="h-11 w-full rounded-[10px] border border-gray-300 bg-white ps-10 pe-9 text-sm text-gray-800 shadow-theme-xs outline-hidden transition placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40"
                />
                <button
                  type="button"
                  @click="showPass = !showPass"
                  class="absolute inset-e-2.5 text-gray-400 transition hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                  aria-label="Toggle Password"
                >
                  <svg x-show="!showPass" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                  <svg x-show="showPass" x-cloak class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                    <line x1="2" x2="22" y1="2" y2="22" />
                  </svg>
                </button>
              </div>
            </div>
          </div>

          <!-- Tombol Submit -->
          <button
            type="submit"
            class="mt-2 inline-flex h-11 w-full items-center justify-center gap-2 rounded-[10px] bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/25 transition hover:bg-brand-600 focus-visible:ring-3 focus-visible:ring-brand-500/30 active:translate-y-px"
          >
            <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <line x1="19" x2="19" y1="8" y2="14" />
              <line x1="22" x2="16" y1="11" y2="11" />
            </svg>
            <span>Daftar Akun</span>
          </button>
        </form>

        <!-- Link ke Login -->
        <p class="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">
          Sudah punya akun?
          <a href="{{ route('login') }}" class="font-semibold text-brand-500 hover:text-brand-600 hover:underline dark:text-brand-400">
            Masuk di sini
          </a>
        </p>
      </div>
    </div>

    <!-- Panel Kanan: Background Mewah & Glassmorphism -->
    <div class="relative hidden flex-1 overflow-hidden bg-slate-950 lg:flex lg:w-1/2">
      <!-- Mesh Gradient Mewah -->
      <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-900/60 via-slate-950 to-slate-950"></div>
      <div class="pointer-events-none absolute -top-32 -right-32 size-[520px] rounded-full bg-brand-500/25 blur-[110px]"></div>
      <div class="pointer-events-none absolute -bottom-32 -left-32 size-[460px] rounded-full bg-cyan-500/15 blur-[110px]"></div>

      <!-- Pola Grid Halus -->
      <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.035)_1px,transparent_1px)] bg-[size:44px_44px] [mask-image:radial-gradient(ellipse_80%_75%_at_50%_50%,#000_60%,transparent_100%)]"></div>

      <!-- Konten Visual -->
      <div class="relative z-10 flex h-full w-full flex-col items-center justify-center p-12 text-center">
        <div class="w-full max-w-md space-y-6">

          <!-- Logo Glass Card -->
          <div class="mx-auto flex size-16 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-white shadow-2xl backdrop-blur-xl">
            <svg class="size-8" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="4" y="10" width="3.5" height="9" rx="1.5" fill="currentColor" />
              <rect x="10.25" y="5" width="3.5" height="14" rx="1.5" fill="#60A5FA" />
              <rect x="16.5" y="12" width="3.5" height="7" rx="1.5" fill="currentColor" fill-opacity="0.7" />
            </svg>
          </div>

          <div class="space-y-3">
            <h2 class="bg-gradient-to-b from-white to-gray-300 bg-clip-text text-3xl font-bold tracking-tight text-transparent">
              Akses Aman & Terkontrol Sesuai Peran
            </h2>
            <p class="text-sm leading-relaxed text-slate-300">
              Setiap pengguna mendapatkan hak akses khusus sesuai tugasnya—mulai dari Admin, Manajer, hingga Staff Gudang.
            </p>
          </div>

          <!-- Checklist Glass Card -->
          <div class="space-y-2.5 rounded-2xl border border-white/10 bg-white/[0.06] p-5 text-left text-sm text-slate-200 shadow-2xl backdrop-blur-xl">
            <div class="flex items-center gap-3 rounded-xl border border-white/5 bg-slate-900/50 p-3">
              <svg class="size-5 shrink-0 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12" />
              </svg>
              <span>Integrasi penuh ke 19 tabel database MySQL</span>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-white/5 bg-slate-900/50 p-3">
              <svg class="size-5 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12" />
              </svg>
              <span>Pencatatan otomatis PO, Penerimaan & Surat Jalan</span>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-white/5 bg-slate-900/50 p-3">
              <svg class="size-5 shrink-0 text-cyan-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12" />
              </svg>
              <span>Dukungan penuh Dark Mode & responsif</span>
            </div>
          </div>

        </div>
      </div>
    </div>

  </div>
</body>
</html>