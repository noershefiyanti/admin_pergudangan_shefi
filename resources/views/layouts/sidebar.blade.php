<!-- Backdrop Mobile -->
<div
  x-show="sidebarToggle"
  style="display: none;"
  class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-xs xl:hidden"
  @click="sidebarToggle = false"
></div>

@php
  $peran = Auth::user()->peran ?? 'operator';
@endphp

<aside
  :class="sidebarToggle ? 'translate-x-0 xl:w-20' : '-translate-x-full'"
  class="fixed top-0 left-0 z-50 flex h-screen w-72 flex-col border-r border-gray-200 bg-white px-5 transition-all duration-300 xl:static xl:translate-x-0 dark:border-gray-800 dark:bg-gray-900"
>
  <!-- Logo Sidebar -->
  <div :class="sidebarToggle ? 'xl:justify-center' : 'justify-between'" class="flex items-center gap-2 pt-6 pb-8">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
      <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 font-bold text-white">
        W
      </div>
      <span :class="sidebarToggle ? 'xl:hidden' : ''" class="text-xl font-bold tracking-tight text-gray-800 dark:text-white">
        WMS <span class="text-blue-600">GUDANG</span>
      </span>
    </a>
  </div>

  <!-- Daftar Navigasi -->
  <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto">
    <nav x-data="{ selected: '' }" class="space-y-6">
      
      <!-- Kelompok 1: Utama -->
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
          Menu Utama
        </h3>
        <ul class="space-y-1">
          <li>
            <a
              href="{{ route('dashboard') }}"
              class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' }}"
            >
              <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''">Beranda</span>
            </a>
          </li>
        </ul>
      </div>

      <!-- Kelompok 2: Data Induk (admin_sistem, manajer, admin_gudang) -->
      @if(in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang']))
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
          Data Induk
        </h3>
        <ul class="space-y-1">
          <li>
            <a href="#" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''">Katalog Barang</span>
            </a>
          </li>
          <li>
            <a href="#" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''">Gudang & Lokasi Rak</span>
            </a>
          </li>
          <li>
            <a href="#" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''">Pemasok & Pelanggan</span>
            </a>
          </li>
        </ul>
      </div>
      @endif

      <!-- Kelompok 3: Operasional Gudang -->
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
          Operasional
        </h3>
        <ul class="space-y-1">
          <!-- Dropdown Barang Masuk -->
          @if(in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang', 'pemeriksa_kualitas']))
          <li>
            <button
              type="button"
              @click="selected = (selected === 'Masuk' ? '' : 'Masuk')"
              class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
            >
              <span class="flex items-center gap-3">
                <svg class="size-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                <span :class="sidebarToggle ? 'xl:hidden' : ''">Barang Masuk</span>
              </span>
              <svg :class="[selected === 'Masuk' ? 'rotate-180' : '', sidebarToggle ? 'xl:hidden' : '']" class="size-4 transition-transform" fill="none" viewBox="0 0 20 20">
                <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <ul x-show="selected === 'Masuk'" :class="sidebarToggle ? 'xl:hidden' : ''" class="mt-1 space-y-1 pl-11">
              <li><a href="#" class="block rounded-lg py-1.5 text-sm text-gray-600 hover:text-blue-600 dark:text-gray-400">Pesanan Pembelian (PO)</a></li>
              <li><a href="#" class="block rounded-lg py-1.5 text-sm text-gray-600 hover:text-blue-600 dark:text-gray-400">Penerimaan & Cek Kualitas</a></li>
              <li><a href="#" class="block rounded-lg py-1.5 text-sm text-gray-600 hover:text-blue-600 dark:text-gray-400">Penempatan ke Rak</a></li>
            </ul>
          </li>
          @endif

          <!-- Dropdown Barang Keluar -->
          @if(in_array($peran, ['admin_sistem', 'manajer', 'admin_gudang', 'operator']))
          <li>
            <button
              type="button"
              @click="selected = (selected === 'Keluar' ? '' : 'Keluar')"
              class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
            >
              <span class="flex items-center gap-3">
                <svg class="size-5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span :class="sidebarToggle ? 'xl:hidden' : ''">Barang Keluar</span>
              </span>
              <svg :class="[selected === 'Keluar' ? 'rotate-180' : '', sidebarToggle ? 'xl:hidden' : '']" class="size-4 transition-transform" fill="none" viewBox="0 0 20 20">
                <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <ul x-show="selected === 'Keluar'" :class="sidebarToggle ? 'xl:hidden' : ''" class="mt-1 space-y-1 pl-11">
              <li><a href="#" class="block rounded-lg py-1.5 text-sm text-gray-600 hover:text-blue-600 dark:text-gray-400">Pesanan Penjualan (SO)</a></li>
              <li><a href="#" class="block rounded-lg py-1.5 text-sm text-gray-600 hover:text-blue-600 dark:text-gray-400">Daftar Ambil Barang</a></li>
              <li><a href="#" class="block rounded-lg py-1.5 text-sm text-gray-600 hover:text-blue-600 dark:text-gray-400">Surat Jalan & Pengiriman</a></li>
            </ul>
          </li>
          @endif

          <!-- Pengendalian Stok -->
          <li>
            <a href="#" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              <svg class="size-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''">Kartu Stok & Audit Fisik</span>
            </a>
          </li>
        </ul>
      </div>

      <!-- Kelompok 4: Pengaturan (khusus admin_sistem) -->
      @if($peran === 'admin_sistem')
      <div>
        <h3 :class="sidebarToggle ? 'xl:hidden' : ''" class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
          Sistem
        </h3>
        <ul class="space-y-1">
          <li>
            <a href="#" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
              <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
              </svg>
              <span :class="sidebarToggle ? 'xl:hidden' : ''">Manajemen Pengguna</span>
            </a>
          </li>
        </ul>
      </div>
      @endif

    </nav>
  </div>

  <!-- Kotak Status Gudang di Bawah Sidebar -->
  <div :class="sidebarToggle ? 'xl:hidden' : ''" class="pt-2 pb-5">
    <div class="rounded-2xl bg-gray-50 p-4 text-center dark:bg-gray-800/60">
      <h4 class="text-sm font-semibold text-gray-800 dark:text-white">Gudang Utama Pusat</h4>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kapasitas Rak Terpakai: {{ $persenKapasitas ?? 0 }}%</p>
      <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
        <div class="h-full rounded-full bg-blue-600 transition-all" style="width: {{ $persenKapasitas ?? 0 }}%"></div>
      </div>
    </div>
  </div>
</aside>