<header
  x-data="{ isApplicationMenuOpen: false }"
  @keydown.window="(e) => { if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); $refs.searchInput?.focus(); } }"
  class="sticky top-0 z-40 flex w-full shrink-0 border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900"
>
  <div class="flex grow flex-col items-center justify-between xl:flex-row xl:px-6">
    
    <!-- Sisi Kiri Header -->
    <div class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-4 dark:border-gray-800">
      
      <!-- Tombol Buka/Tutup Sidebar -->
      <button
        type="button"
        @click.stop="sidebarToggle = !sidebarToggle"
        aria-label="Buka/Tutup Menu Samping"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-gray-300 bg-transparent text-gray-500 transition-all hover:bg-gray-50 hover:text-gray-800 lg:size-11 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white"
      >
        <svg x-show="sidebarToggle && window.innerWidth < 1280" class="size-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 6L6 18M6 6l12 12" />
        </svg>
        <svg x-show="!sidebarToggle || window.innerWidth >= 1280" width="16" height="12" viewBox="0 0 16 12" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M0.583252 1C0.583252 0.585788 0.919038 0.25 1.33325 0.25H14.6666C15.0808 0.25 15.4166 0.585786 15.4166 1C15.4166 1.41421 15.0808 1.75 14.6666 1.75L1.33325 1.75C0.919038 1.75 0.583252 1.41422 0.583252 1ZM0.583252 11C0.583252 10.5858 0.919038 10.25 1.33325 10.25L14.6666 10.25C15.0808 10.25 15.4166 10.5858 15.4166 11C15.4166 11.4142 15.0808 11.75 14.6666 11.75L1.33325 11.75C0.919038 11.75 0.583252 11.4142 0.583252 11ZM1.33325 5.25C0.919038 5.25 0.583252 5.58579 0.583252 6C0.583252 6.41421 0.919038 6.75 1.33325 6.75L7.99992 6.75C8.41413 6.75 8.74992 6.41421 8.74992 6C8.74992 5.58579 8.41413 5.25 7.99992 5.25L1.33325 5.25Z" fill="currentColor" />
        </svg>
      </button>

      <!-- Logo Mobile -->
      <a href="{{ route('dashboard') }}" class="xl:hidden font-bold text-lg text-gray-800 dark:text-white">
        WMS <span class="text-blue-600">GUDANG</span>
      </a>

      <!-- Tombol Menu Mobile Kanan -->
      <button
        type="button"
        @click="isApplicationMenuOpen = !isApplicationMenuOpen"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl text-gray-700 hover:bg-gray-50 xl:hidden dark:text-gray-400 dark:hover:bg-gray-800"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /><circle cx="5" cy="12" r="1" />
        </svg>
      </button>

      <!-- Kolom Pencarian Cepat (Desktop) -->
      <div class="hidden xl:block">
        <form action="#" method="GET">
          <div class="w-96">
            <div class="relative flex h-11 w-full items-center rounded-xl border border-gray-200 bg-transparent px-3.5 focus-within:border-blue-500 dark:border-gray-800 dark:bg-white/5">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 20 20" class="size-5 text-gray-500">
                <path d="M14.382 14.383l3.325 3.326m-1.249-8.334a7.082 7.082 0 01-7.083 7.081 7.082 7.082 0 110-14.163 7.082 7.082 0 017.083 7.082z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              <input
                x-ref="searchInput"
                type="text"
                name="q"
                placeholder="Cari kode SKU, nomor PO, atau rak..."
                class="h-full flex-1 border-0 bg-transparent px-2.5 text-sm text-gray-800 outline-none placeholder:text-gray-400 dark:text-white"
              />
              <span @click="$refs.searchInput.focus()" class="cursor-pointer rounded-lg border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-medium text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                Ctrl K
              </span>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Sisi Kanan Header -->
    <div
      class="w-full items-center justify-between gap-4 px-5 py-4 xl:flex xl:justify-end xl:px-0"
      :class="isApplicationMenuOpen ? 'flex' : 'hidden'"
    >
      <div class="flex items-center gap-3">
        
        <!-- Tombol Mode Gelap / Terang -->
        <button
          type="button"
          @click.prevent="darkMode = !darkMode"
          class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-gray-300 bg-transparent text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
          aria-label="Ubah Tema"
        >
          <svg x-show="darkMode" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.5" />
            <path d="M12 2v2m0 16v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42 1.42M2 12h2m16 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
          </svg>
          <svg x-show="!darkMode" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 20 20">
            <path d="M6.247 6.668a6.668 6.668 0 0011.207 4.885A7.708 7.708 0 118.03 2.129a6.645 6.645 0 00-1.783 4.54z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>

        @php
          $jmlMenipis = isset($stokMenipis) ? $stokMenipis->count() : 0;
          $jmlPoPending = $poPending ?? 0;
          $totalNotif = $jmlMenipis + $jmlPoPending;
        @endphp

        <!-- Dropdown Notifikasi Peringatan Stok -->
        <div class="relative" x-data="{ notifOpen: false, hasUnread: {{ $totalNotif > 0 ? 'true' : 'false' }} }" @click.outside="notifOpen = false">
          <button
            type="button"
            @click="notifOpen = !notifOpen; hasUnread = false"
            class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-gray-300 bg-transparent text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
          >
            <span x-show="hasUnread" class="absolute right-0 -top-0.5 z-10 flex h-2.5 w-2.5">
              <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-orange-400 opacity-75"></span>
              <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-orange-500"></span>
            </span>
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 20 20">
              <path d="M9.861 1.876v1.25m0 0a5.625 5.625 0 015.625 5.625v6.041H4.236V8.751a5.625 5.625 0 015.625-5.625zm-1.25 14.166h2.5m-7.917-2.5h13.334" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>

          <!-- Isi Dropdown Notifikasi -->
          <div
            x-show="notifOpen"
            x-transition
            style="display: none;"
            class="absolute right-0 mt-2 w-80 rounded-2xl border border-gray-200 bg-white p-3 shadow-lg dark:border-gray-800 dark:bg-gray-900"
          >
            <div class="flex items-center justify-between border-b border-gray-100 pb-2.5 dark:border-gray-800">
              <h5 class="text-sm font-semibold text-gray-800 dark:text-white">Peringatan Gudang</h5>
              <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-600">{{ $totalNotif }} Info</span>
            </div>
            <div class="mt-2 max-h-72 space-y-2 overflow-y-auto">
              @if($jmlMenipis > 0)
                <a href="{{ route('dashboard') }}" class="block rounded-lg p-2.5 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <p class="text-xs font-semibold text-rose-600">Stok Minimum Tercapai</p>
                  <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">Ada {{ $jmlMenipis }} barang yang perlu segera di-restok.</p>
                </a>
              @endif
              @if($jmlPoPending > 0)
                <a href="{{ route('dashboard') }}" class="block rounded-lg p-2.5 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <p class="text-xs font-semibold text-amber-600">Menunggu Persetujuan PO</p>
                  <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ $jmlPoPending }} Pesanan Pembelian menunggu persetujuan.</p>
                </a>
              @endif
              @if($totalNotif === 0)
                <p class="py-4 text-center text-xs text-gray-400">Tidak ada peringatan baru.</p>
              @endif
            </div>
          </div>
        </div>
      </div>

      <!-- Dropdown Profil Pengguna -->
      <div class="relative" x-data="{ userOpen: false }" @click.outside="userOpen = false">
        <button
          type="button"
          @click="userOpen = !userOpen"
          class="flex items-center gap-3 text-gray-700 dark:text-gray-300"
        >
          <span class="flex size-10 items-center justify-center rounded-xl bg-blue-600 font-bold uppercase text-white">
            {{ substr(Auth::user()->nama_lengkap ?? 'AG', 0, 2) }}
          </span>
          <div class="text-left hidden sm:block">
            <span class="block text-sm font-medium">{{ Auth::user()->nama_lengkap ?? 'Admin Gudang' }}</span>
            <span class="block text-xs text-gray-400 capitalize">{{ str_replace('_', ' ', Auth::user()->peran ?? 'admin_gudang') }}</span>
          </div>
          <svg class="size-4 text-gray-500 transition-transform" :class="userOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 20 20">
            <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>

        <!-- Menu Profil -->
        <div
          x-show="userOpen"
          x-transition
          style="display: none;"
          class="absolute right-0 mt-2 w-60 rounded-2xl border border-gray-200 bg-white p-2 shadow-lg dark:border-gray-800 dark:bg-gray-900"
        >
          <div class="border-b border-gray-100 px-3 py-2 dark:border-gray-800">
            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ Auth::user()->nama_lengkap ?? 'Admin Gudang' }}</p>
            <p class="text-xs text-gray-500">{{ Auth::user()->email ?? 'admin@gudang.id' }}</p>
          </div>
          <div class="py-1">
            <a href="#" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              Profil Saya
            </a>
            <a href="#" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              Pengaturan Akun
            </a>
          </div>
          <div class="border-t border-gray-100 pt-1 dark:border-gray-800">
            <form action="{{ route('logout') }}" method="POST">
              @csrf
              <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10">
                Keluar Sistem
              </button>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>
</header>