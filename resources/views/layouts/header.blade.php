@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $peranLabels = [
    \App\Models\Pengguna::PERAN_ADMIN_SISTEM     => 'Admin Sistem',
    \App\Models\Pengguna::PERAN_MANAJER          => 'Manajer',
    \App\Models\Pengguna::PERAN_ADMIN_GUDANG     => 'Admin Gudang',
    \App\Models\Pengguna::PERAN_PEMERIKSA_KUALITAS => 'Pemeriksa Kualitas',
    \App\Models\Pengguna::PERAN_OPERATOR         => 'Operator',
  ];
  $peranRaw = strtolower((string) ($user?->peran ?? \App\Models\Pengguna::PERAN_ADMIN_GUDANG));
  $peranLabel = $peranLabels[$peranRaw] ?? str_replace('_', ' ', $peranRaw);
  $inisial = strtoupper(mb_substr($user?->nama_lengkap ?? 'AG', 0, 2));
  $terdaftar = !empty($user?->dibuat_pada)
    ? \Illuminate\Support\Carbon::parse($user->dibuat_pada)->format('d M Y')
    : '-';
  $itemsNotif = $peringatanGudang ?? [];
  $totalNotif = (int) ($jumlahPeringatan ?? count($itemsNotif));
@endphp

<header
  x-data="{ isApplicationMenuOpen: false, profileModal: false, showPass: false, isDesktop: window.innerWidth >= 1280 }"
  @resize.window="isDesktop = window.innerWidth >= 1280"
  @keydown.window="(e) => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); $refs.searchInput?.focus(); }
    if (e.key === 'Escape') { profileModal = false; showPass = false; }
  }"
  class="sticky top-0 z-40 flex w-full shrink-0 border-b border-gray-200/80 bg-white/90 backdrop-blur-md dark:border-gray-800 dark:bg-gray-900/90"
>
  <div class="flex grow flex-col items-center justify-between xl:flex-row xl:px-6">

    <!-- Sisi Kiri Header -->
    <div class="flex w-full items-center justify-between gap-3 border-b border-gray-200/70 px-3 py-3 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-3.5 dark:border-gray-800">
      <button
        type="button"
        @click.stop="sidebarToggle = !sidebarToggle"
        aria-label="Buka/Tutup Menu Samping"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50/70 text-gray-600 transition hover:border-gray-300 hover:bg-gray-100 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800/80 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white"
      >
        <svg x-show="sidebarToggle && !isDesktop" style="display: none;" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 6L6 18M6 6l12 12" />
        </svg>
        <svg x-show="!sidebarToggle || isDesktop" width="16" height="12" viewBox="0 0 16 12" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M0.583252 1C0.583252 0.585788 0.919038 0.25 1.33325 0.25H14.6666C15.0808 0.25 15.4166 0.585786 15.4166 1C15.4166 1.41421 15.0808 1.75 14.6666 1.75L1.33325 1.75C0.919038 1.75 0.583252 1.41422 0.583252 1ZM0.583252 11C0.583252 10.5858 0.919038 10.25 1.33325 10.25L14.6666 10.25C15.0808 10.25 15.4166 10.5858 15.4166 11C15.4166 11.4142 15.0808 11.75 14.6666 11.75L1.33325 11.75C0.919038 11.75 0.583252 11.4142 0.583252 11ZM1.33325 5.25C0.919038 5.25 0.583252 5.58579 0.583252 6C0.583252 6.41421 0.919038 6.75 1.33325 6.75L7.99992 6.75C8.41413 6.75 8.74992 6.41421 8.74992 6C8.74992 5.58579 8.41413 5.25 7.99992 5.25L1.33325 5.25Z" fill="currentColor" />
        </svg>
      </button>

      <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-base font-extrabold tracking-tight text-gray-900 xl:hidden dark:text-white">
        <span class="flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-600 to-indigo-600 text-xs text-white shadow-xs">W</span>
        <span>WMS <span class="text-blue-600">GUDANG</span></span>
      </a>

      <div class="hidden items-center gap-2.5 xl:flex">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/80 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
          <span class="size-1.5 rounded-full bg-emerald-500"></span>
          Sistem Aktif
        </span>
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500">
          {{ \Illuminate\Support\Carbon::now('Asia/Jakarta')->format('d M Y') }} • WIB
        </span>
      </div>

      <button
        type="button"
        @click="isApplicationMenuOpen = !isApplicationMenuOpen"
        aria-label="Menu Aksi"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 text-gray-700 transition hover:bg-gray-50 xl:hidden dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="1.25" /><circle cx="19" cy="12" r="1.25" /><circle cx="5" cy="12" r="1.25" />
        </svg>
      </button>
    </div>

    <!-- Sisi Kanan Header -->
    <div
      class="w-full items-center justify-between gap-3 px-4 py-3 xl:flex xl:justify-end xl:px-0"
      :class="isApplicationMenuOpen ? 'flex' : 'hidden'"
    >
      <div class="flex items-center gap-2.5">

        <!-- Notifikasi Peringatan Gudang -->
        <div class="relative" x-data="{ notifOpen: false, hasUnread: {{ $totalNotif > 0 ? 'true' : 'false' }} }" @click.outside="notifOpen = false">
          <button
            type="button"
            @click="notifOpen = !notifOpen; hasUnread = false"
            aria-label="Peringatan Gudang"
            class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 transition hover:border-blue-200 hover:bg-blue-50/50 hover:text-blue-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
          >
            @if($totalNotif > 0)
              <span class="absolute -top-1.5 -right-1.5 z-10 flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white shadow-xs tabular-nums">
                {{ $totalNotif > 99 ? '99+' : $totalNotif }}
              </span>
            @else
              <span x-show="hasUnread" class="absolute top-1.5 right-1.5 flex size-2">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex size-2 rounded-full bg-amber-500"></span>
              </span>
            @endif
            <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" fill="none" viewBox="0 0 20 20">
              <path d="M9.861 1.876v1.25m0 0a5.625 5.625 0 015.625 5.625v6.041H4.236V8.751a5.625 5.625 0 015.625-5.625zm-1.25 14.166h2.5m-7.917-2.5h13.334" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>

          <div
            x-show="notifOpen"
            x-transition
            style="display: none;"
            class="absolute right-0 mt-2.5 w-80 overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-xl ring-1 ring-black/5 dark:border-gray-800 dark:bg-gray-900"
          >
            <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/50">
              <div>
                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-800 dark:text-white">Peringatan Gudang</h5>
                <p class="text-[11px] text-gray-400">Ringkasan operasional real-time</p>
              </div>
              <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $totalNotif > 0 ? 'bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' }}">
                {{ $totalNotif }} Info
              </span>
            </div>

            <div class="max-h-72 divide-y divide-gray-100 overflow-y-auto p-1.5 dark:divide-gray-800">
              @if(empty($itemsNotif))
                <div class="py-7 text-center">
                  <p class="text-xs font-medium text-gray-500">Tidak ada peringatan baru.</p>
                  <p class="mt-0.5 text-[11px] text-gray-400">Stok, rak, dan pengiriman aman.</p>
                </div>
              @else
                @foreach($itemsNotif as $item)
                  @php
                    $warna = match($item['tingkat'] ?? 'info') {
                      'danger'  => ['dot' => 'bg-rose-500',  'title' => 'text-rose-700 dark:text-rose-400',  'bg' => 'hover:bg-rose-50/60 dark:hover:bg-rose-500/10'],
                      'warning' => ['dot' => 'bg-amber-500', 'title' => 'text-amber-700 dark:text-amber-400', 'bg' => 'hover:bg-amber-50/60 dark:hover:bg-amber-500/10'],
                      default   => ['dot' => 'bg-blue-500',  'title' => 'text-blue-700 dark:text-blue-400',  'bg' => 'hover:bg-blue-50/60 dark:hover:bg-blue-500/10'],
                    };
                  @endphp
                  <a href="{{ $item['url'] ?? '#' }}" class="flex items-start gap-2.5 rounded-xl p-2.5 transition {{ $warna['bg'] }}">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $warna['dot'] }}"></span>
                    <div class="min-w-0 flex-1">
                      <p class="truncate text-xs font-semibold {{ $warna['title'] }}">{{ $item['judul'] }}</p>
                      <p class="mt-0.5 text-[11px] leading-snug text-gray-600 dark:text-gray-300">{{ $item['detail'] }}</p>
                    </div>
                  </a>
                @endforeach
              @endif
            </div>
          </div>
        </div>

        <div class="mx-1 hidden h-6 w-px bg-gray-200 sm:block dark:bg-gray-800"></div>

        <!-- Dropdown Profil Pengguna -->
        <div class="relative" x-data="{ userOpen: false }" @click.outside="userOpen = false">
          <button
            type="button"
            @click="userOpen = !userOpen"
            class="flex items-center gap-2.5 rounded-xl border border-gray-200/80 bg-gray-50/60 py-1.5 pr-3 pl-1.5 text-gray-700 transition hover:border-gray-300 hover:bg-gray-100/80 dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-200 dark:hover:bg-gray-800"
          >
            <span class="flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-600 to-indigo-600 text-xs font-bold uppercase text-white shadow-xs">
              {{ $inisial }}
            </span>
            <div class="hidden text-left sm:block">
              <span class="block text-xs font-semibold leading-tight text-gray-900 dark:text-white">{{ $user?->nama_lengkap ?? 'Admin Gudang' }}</span>
              <span class="block text-[11px] leading-tight text-gray-500 dark:text-gray-400">{{ $peranLabel }}</span>
            </div>
            <svg class="size-4 text-gray-400 transition-transform duration-150" :class="userOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 20 20">
              <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>

          <div
            x-show="userOpen"
            x-transition
            style="display: none;"
            class="absolute right-0 mt-2.5 w-64 overflow-hidden rounded-2xl border border-gray-200/90 bg-white p-1.5 shadow-xl ring-1 ring-black/5 dark:border-gray-800 dark:bg-gray-900"
          >
            <div class="border-b border-gray-100 px-3 py-2.5 dark:border-gray-800">
              <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $user?->nama_lengkap ?? 'Admin Gudang' }}</p>
              <p class="truncate text-xs text-gray-500">{{ $user?->email ?? 'admin@gudang.id' }}</p>
            </div>
            <div class="py-1">
              <button
                type="button"
                @click="userOpen = false; showPass = false; profileModal = true"
                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium text-gray-700 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
              >
                <svg class="size-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
                Profil &amp; Edit Akun
              </button>
              <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-gray-700 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                Beranda Gudang
              </a>
              @if(Route::has('kartu-stok.index'))
                <a href="{{ route('kartu-stok.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-gray-700 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                  Kartu Stok
                </a>
              @endif
            </div>
            <div class="border-t border-gray-100 pt-1 dark:border-gray-800">
              <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:hover:bg-rose-500/10">
                  Keluar Sistem
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Teleport ke <body> agar tidak terpotong sticky/overflow header -->
  <template x-teleport="body">
    <div
      x-show="profileModal"
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in duration-100"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      style="display: none;"
      @mousedown.self="profileModal = false; showPass = false"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div
        @mousedown.stop
        class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl ring-1 ring-black/5 dark:border-gray-800 dark:bg-gray-900"
      >
        <!-- Banner Atas -->
        <div class="relative bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 px-6 py-5 text-white">
          <button
            type="button"
            @click="profileModal = false; showPass = false"
            aria-label="Tutup Modal Profil"
            class="absolute top-4 right-4 inline-flex size-8 items-center justify-center rounded-xl bg-white/15 text-sm text-white transition hover:bg-white/25"
          >
            ✕
          </button>
          <div class="flex items-center gap-4 pr-8">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-lg font-extrabold tracking-wide text-white ring-2 ring-white/40 backdrop-blur-xs">
              {{ $inisial }}
            </span>
            <div class="min-w-0">
              <h3 class="truncate text-base font-bold">{{ $user?->nama_lengkap ?? 'Admin Gudang' }}</h3>
              <p class="truncate text-xs text-blue-100">{{ $user?->email ?? 'admin@gudang.id' }}</p>
              <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <span class="inline-flex rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                  {{ $peranLabel }}
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-100 ring-1 ring-inset ring-emerald-300/40">
                  <span class="size-1.5 rounded-full bg-emerald-300"></span>
                  {{ ($user?->aktif ?? true) ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Isi Scrollable -->
        <div class="space-y-5 overflow-y-auto p-6">
          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-2xl border border-gray-100 bg-gray-50/80 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/60">
              <p class="text-[11px] font-medium text-gray-400">Kode Peran</p>
              <p class="mt-0.5 font-mono text-xs font-bold text-gray-800 dark:text-gray-200">{{ $peranRaw }}</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-gray-50/80 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/60">
              <p class="text-[11px] font-medium text-gray-400">Terdaftar Sejak</p>
              <p class="mt-0.5 text-xs font-bold text-gray-800 dark:text-gray-200">{{ $terdaftar }}</p>
            </div>
          </div>

          @if(Route::has('profil.update'))
            <form action="{{ route('profil.update') }}" method="POST" class="space-y-4">
              @csrf
              @method('PATCH')

              <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Lengkap</label>
                <input
                  type="text"
                  name="nama_lengkap"
                  value="{{ old('nama_lengkap', $user?->nama_lengkap ?? '') }}"
                  required
                  class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 transition outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
              </div>

              <div>
                <div class="mb-1.5 flex items-center justify-between">
                  <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Kata Sandi Baru</label>
                  <span class="text-[11px] text-gray-400">Opsional • min. 8 karakter</span>
                </div>
                <div class="relative">
                  <input
                    :type="showPass ? 'text' : 'password'"
                    name="kata_sandi"
                    minlength="8"
                    placeholder="Kosongkan jika tidak ingin mengubah"
                    class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 pr-11 pl-3.5 text-sm text-gray-900 transition outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                  <button
                    type="button"
                    @click="showPass = !showPass"
                    :aria-label="showPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                    class="absolute inset-y-0 right-2 my-auto inline-flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                  >
                    <svg x-show="showPass" style="display: none;" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                    <svg x-show="!showPass" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                  </button>
                </div>
              </div>

              <div class="flex items-center justify-between border-t border-gray-100 pt-4 dark:border-gray-800">
                @can('viewAny', \App\Models\Pengguna::class)
                  @if(Route::has('pengguna.index'))
                    <a href="{{ route('pengguna.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                      Kelola Pengguna →
                    </a>
                  @endif
                @else
                  <span class="text-[11px] text-gray-400">Perubahan peran diatur Admin Sistem.</span>
                @endcan

                <div class="flex items-center gap-2">
                  <button
                    type="button"
                    @click="profileModal = false; showPass = false"
                    class="rounded-xl border border-gray-200 px-4 py-2.5 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                  >
                    Batal
                  </button>
                  <button
                    type="submit"
                    class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700"
                  >
                    Simpan Profil
                  </button>
                </div>
              </div>
            </form>
          @else
            <div class="flex items-center justify-between border-t border-gray-100 pt-4 dark:border-gray-800">
              <span class="text-[11px] text-gray-400">Tambahkan route <code class="font-mono">profil.update</code> untuk mengaktifkan simpan.</span>
              <button
                type="button"
                @click="profileModal = false; showPass = false"
                class="rounded-xl bg-gray-900 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-800 dark:bg-gray-700"
              >
                Tutup
              </button>
            </div>
          @endif
        </div>
      </div>
    </div>
  </template>
</header>