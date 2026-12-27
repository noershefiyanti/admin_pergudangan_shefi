<!-- Backdrop Mobile -->
<div
  x-show="sidebarToggle"
  x-transition:enter="transition-opacity duration-200"
  x-transition:enter-start="opacity-0"
  x-transition:enter-end="opacity-100"
  x-transition:leave="transition-opacity duration-150"
  x-transition:leave-start="opacity-100"
  x-transition:leave-end="opacity-0"
  style="display: none;"
  class="fixed inset-0 z-40 bg-gray-950/50 backdrop-blur-xs xl:hidden"
  @click="sidebarToggle = false"
></div>

@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $isAktif = (bool) ($user?->aktif ?? false);
  $kapasitas = max(0, min(100, (int) ($persenKapasitas ?? 0)));

  $barColor = match (true) {
    $kapasitas >= 95 => 'from-rose-500 to-red-600',
    $kapasitas >= 80 => 'from-amber-400 to-orange-500',
    default          => 'from-blue-600 to-indigo-600',
  };

  $masukActive  = request()->routeIs('pesanan-pembelian.*', 'penerimaan-barang.*', 'penempatan-rak.*');
  $keluarActive = request()->routeIs('pesanan-penjualan.*', 'daftar-ambil.*', 'surat-jalan.*');
  $stokActive   = request()->routeIs('kartu-stok.*', 'audit-fisik.*');
  $defaultSelected = $masukActive ? 'Masuk' : ($keluarActive ? 'Keluar' : '');

  $canMasterData = $isAktif && (
    $user->can('viewAny', \App\Models\Barang::class)
    || $user->can('viewAny', \App\Models\Gudang::class)
    || $user->can('viewAny', \App\Models\Pemasok::class)
  );

  $canBarangMasuk = $isAktif && (
    $user->can('viewAny', \App\Models\PesananPembelian::class)
    || $user->can('viewAny', \App\Models\PenerimaanBarang::class)
    || $user->can('viewAny', \App\Models\LokasiRak::class)
  );

  $canBarangKeluar = $isAktif && (
    $user->can('viewAny', \App\Models\PesananPenjualan::class)
    || $user->can('viewAny', \App\Models\SuratJalan::class)
    || $user->hasPeran(\App\Models\Pengguna::PERAN_OPERATOR, \App\Models\Pengguna::PERAN_PEMERIKSA_KUALITAS)
  );
@endphp

<aside
  x-data="{ isDesktop: window.innerWidth >= 1280 }"
  @resize.window="isDesktop = window.innerWidth >= 1280"
  :class="sidebarToggle ? 'translate-x-0 xl:w-20 xl:px-3' : '-translate-x-full xl:w-72 xl:px-4'"
  class="fixed top-0 left-0 z-50 flex h-screen w-72 flex-col border-r border-gray-200/80 bg-white/95 px-4 transition-all duration-300 xl:static xl:translate-x-0 dark:border-gray-800 dark:bg-gray-900"
>
  <!-- Logo Sidebar -->
  <div
    :class="sidebarToggle ? 'xl:justify-center xl:px-0' : 'justify-between px-1'"
    class="flex shrink-0 items-center gap-2.5 pt-5 pb-6"
  >
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
      <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 font-extrabold text-white shadow-sm shadow-blue-600/20">
        W
      </div>
      <div :class="sidebarToggle ? 'xl:hidden' : ''" class="leading-tight">
        <span class="block text-lg font-extrabold tracking-tight text-gray-900 dark:text-white">
          WMS <span class="text-blue-600">GUDANG</span>
        </span>
        <span class="block text-[10px] font-medium tracking-wider text-gray-400 uppercase">
          Inventory Suite
        </span>
      </div>
    </a>
  </div>

  <!-- Daftar Navigasi -->
  <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto pr-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    <nav x-data="{ selected: '{{ $defaultSelected }}' }" class="space-y-5 pb-4">

      <!-- Kelompok 1: Utama -->
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-2 px-3 text-[11px] font-bold tracking-wider text-gray-400 uppercase">
          Menu Utama
        </h3>
        <ul class="space-y-1">
          <li>
            <a
              href="{{ route('dashboard') }}"
              title="Beranda"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ request()->routeIs('dashboard') ? 'bg-blue-50/90 font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/20' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <svg class="size-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-700 dark:group-hover:text-gray-200' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Beranda</span>
            </a>
          </li>
        </ul>
      </div>

      <!-- Kelompok 2: Data Induk -->
      @if($canMasterData)
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-2 px-3 text-[11px] font-bold tracking-wider text-gray-400 uppercase">
          Data Induk
        </h3>
        <ul class="space-y-1">
          @can('viewAny', \App\Models\Barang::class)
          <li>
            <a
              href="{{ route('barang.index') }}"
              title="Katalog Barang"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ request()->routeIs('barang.*', 'kategori-barang.*') ? 'bg-blue-50/90 font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/20' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <svg class="size-5 shrink-0 {{ request()->routeIs('barang.*', 'kategori-barang.*') ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-700 dark:group-hover:text-gray-200' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Katalog Barang</span>
            </a>
          </li>
          @endcan

          @can('viewAny', \App\Models\Gudang::class)
          <li>
            <a
              href="{{ route('gudang.index') }}"
              title="Gudang & Lokasi Rak"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ request()->routeIs('gudang.*', 'lokasi-rak.*') ? 'bg-blue-50/90 font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/20' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <svg class="size-5 shrink-0 {{ request()->routeIs('gudang.*', 'lokasi-rak.*') ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-700 dark:group-hover:text-gray-200' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Gudang &amp; Lokasi Rak</span>
            </a>
          </li>
          @endcan

          @can('viewAny', \App\Models\Pemasok::class)
          <li>
            <a
              href="{{ route('pemasok.index') }}"
              title="Pemasok & Pelanggan"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ request()->routeIs('pemasok.*', 'pelanggan.*') ? 'bg-blue-50/90 font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/20' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <svg class="size-5 shrink-0 {{ request()->routeIs('pemasok.*', 'pelanggan.*') ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-700 dark:group-hover:text-gray-200' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Pemasok &amp; Pelanggan</span>
            </a>
          </li>
          @endcan
        </ul>
      </div>
      @endif

      <!-- Kelompok 3: Operasional Gudang -->
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-2 px-3 text-[11px] font-bold tracking-wider text-gray-400 uppercase">
          Operasional
        </h3>
        <ul class="space-y-1">
          <!-- Dropdown Barang Masuk -->
          @if($canBarangMasuk)
          <li>
            <button
              type="button"
              title="Barang Masuk"
              @click="if (sidebarToggle && isDesktop) { sidebarToggle = false; selected = 'Masuk'; } else { selected = (selected === 'Masuk' ? '' : 'Masuk'); }"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ $masukActive ? 'bg-emerald-50/70 font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200/70 dark:bg-emerald-500/10 dark:text-emerald-300' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <span class="flex items-center gap-3">
                <span class="flex size-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                  <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                  </svg>
                </span>
                <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Barang Masuk</span>
              </span>
              <svg :class="[selected === 'Masuk' ? 'rotate-180' : '', sidebarToggle ? 'xl:hidden' : '']" class="size-4 text-gray-400 transition-transform duration-200" fill="none" viewBox="0 0 20 20">
                <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <ul x-show="selected === 'Masuk'" x-collapse :class="sidebarToggle ? 'xl:hidden' : ''" class="mt-1 ml-6 space-y-1 border-l border-gray-200 pl-3 dark:border-gray-700">
              @can('viewAny', \App\Models\PesananPembelian::class)
              <li>
                <a
                  href="{{ route('pesanan-pembelian.index') }}"
                  class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('pesanan-pembelian.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800' }}"
                >
                  Pesanan Pembelian (PO)
                </a>
              </li>
              @endcan

              @can('viewAny', \App\Models\PenerimaanBarang::class)
              <li>
                <a
                  href="{{ route('penerimaan-barang.index') }}"
                  class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('penerimaan-barang.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800' }}"
                >
                  Barang Masuk (GRN)
                </a>
              </li>
              @endcan

              @if(\Illuminate\Support\Facades\Route::has('penempatan-rak.index') && $user->can('viewAny', \App\Models\LokasiRak::class))
              <li>
                <a
                  href="{{ route('penempatan-rak.index') }}"
                  class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('penempatan-rak.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800' }}"
                >
                  Penempatan ke Rak
                </a>
              </li>
              @endif
            </ul>
          </li>
          @endif

          <!-- Dropdown Barang Keluar -->
          @if($canBarangKeluar)
          <li>
            <button
              type="button"
              title="Barang Keluar"
              @click="if (sidebarToggle && isDesktop) { sidebarToggle = false; selected = 'Keluar'; } else { selected = (selected === 'Keluar' ? '' : 'Keluar'); }"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ $keluarActive ? 'bg-blue-50/70 font-semibold text-blue-800 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/10 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <span class="flex items-center gap-3">
                <span class="flex size-7 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                  <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                  </svg>
                </span>
                <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Barang Keluar</span>
              </span>
              <svg :class="[selected === 'Keluar' ? 'rotate-180' : '', sidebarToggle ? 'xl:hidden' : '']" class="size-4 text-gray-400 transition-transform duration-200" fill="none" viewBox="0 0 20 20">
                <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <ul x-show="selected === 'Keluar'" x-collapse :class="sidebarToggle ? 'xl:hidden' : ''" class="mt-1 ml-6 space-y-1 border-l border-gray-200 pl-3 dark:border-gray-700">
              @if(\Illuminate\Support\Facades\Route::has('pesanan-penjualan.index') && $user->can('viewAny', \App\Models\PesananPenjualan::class))
              <li>
                <a
                  href="{{ route('pesanan-penjualan.index') }}"
                  class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('pesanan-penjualan.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800' }}"
                >
                  Pesanan Penjualan (SO)
                </a>
              </li>
              @endif

              @if(\Illuminate\Support\Facades\Route::has('daftar-ambil.index'))
              <li>
                <a
                  href="{{ route('daftar-ambil.index') }}"
                  class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('daftar-ambil.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800' }}"
                >
                  Daftar Ambil Barang
                </a>
              </li>
              @endif

              @if(\Illuminate\Support\Facades\Route::has('surat-jalan.index') && $user->can('viewAny', \App\Models\SuratJalan::class))
              <li>
                <a
                  href="{{ route('surat-jalan.index') }}"
                  class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('surat-jalan.*') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800' }}"
                >
                  Surat Jalan &amp; Pengiriman
                </a>
              </li>
              @endif
            </ul>
          </li>
          @endif

          <!-- Pengendalian Stok -->
          @if($isAktif)
          <li>
            <a
              href="{{ route('kartu-stok.index') }}"
              title="Kartu Stok & Audit Fisik"
              :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
              class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ $stokActive ? 'bg-amber-50/80 font-semibold text-amber-800 ring-1 ring-inset ring-amber-200/70 dark:bg-amber-500/15 dark:text-amber-300' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <svg class="size-5 shrink-0 {{ $stokActive ? 'text-amber-600 dark:text-amber-400' : 'text-amber-500/90 group-hover:text-amber-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Kartu Stok &amp; Audit Fisik</span>
            </a>
          </li>
          @endif
        </ul>
      </div>

      <!-- Kelompok 4: Pengaturan -->
      @if($isAktif)
        @can('viewAny', \App\Models\Pengguna::class)
        <div>
          <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-2 px-3 text-[11px] font-bold tracking-wider text-gray-400 uppercase">
            Sistem
          </h3>
          <ul class="space-y-1">
            <li>
              <a
                href="{{ \Illuminate\Support\Facades\Route::has('pengguna.index') ? route('pengguna.index') : '#' }}"
                title="Manajemen Pengguna"
                :class="sidebarToggle ? 'xl:justify-center xl:px-0' : ''"
                class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all {{ request()->routeIs('pengguna.*') ? 'bg-blue-50/90 font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/20' : 'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}"
              >
                <svg class="size-5 shrink-0 {{ request()->routeIs('pengguna.*') ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-gray-700 dark:group-hover:text-gray-200' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span :class="sidebarToggle ? 'xl:hidden' : ''" class="truncate">Manajemen Pengguna</span>
              </a>
            </li>
          </ul>
        </div>
        @endcan
      @endif

    </nav>
  </div>

  <!-- Kotak Status Gudang di Bawah Sidebar -->
  <div :class="sidebarToggle ? 'xl:hidden' : ''" class="shrink-0 border-t border-gray-100 pt-3 pb-5 dark:border-gray-800">
    <div class="rounded-2xl border border-gray-200/70 bg-gradient-to-br from-gray-50 to-slate-100/70 p-4 dark:border-gray-800 dark:from-gray-800/80 dark:to-gray-800/40">
      <div class="flex items-center justify-between gap-2">
        <h4 class="truncate text-xs font-bold text-gray-800 dark:text-white">Gudang Utama Pusat</h4>
        <span class="rounded-full bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-blue-600 shadow-2xs dark:bg-gray-900 dark:text-blue-400">
          {{ $kapasitas }}%
        </span>
      </div>
      <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Kapasitas rak terpakai</p>
      <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-gray-200/90 dark:bg-gray-700">
        <div class="h-full rounded-full bg-gradient-to-r {{ $barColor }} transition-all duration-500" style="width: {{ $kapasitas }}%"></div>
      </div>
    </div>
  </div>
</aside>