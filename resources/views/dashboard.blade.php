@extends('layouts.app')

@section('title', 'Beranda - Sistem Manajemen Gudang')
@section('page_id', 'dashboard')

@section('content')
@php
  $jumlahMenipis = $stokMenipis->count();
  $nettoHariIni = (int) $masukHariIni - (int) $keluarHariIni;
@endphp

<div class="space-y-5 md:space-y-6">

  <!-- Header Ringkas & Aksi Cepat -->
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-white">Ringkasan Gudang</h1>
      <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
        Pantauan stok, mutasi harian, dan batas minimum rak secara real-time.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      @if(\Illuminate\Support\Facades\Route::has('penerimaan-barang.index'))
        <a
          href="{{ route('penerimaan-barang.index') }}"
          class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3.5 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
        >
          <span>+ Barang Masuk</span>
        </a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('surat-jalan.index'))
        <a
          href="{{ route('surat-jalan.index') }}"
          class="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50/80 px-3.5 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300"
        >
          <span>Surat Jalan</span>
        </a>
      @endif
      @if(\Illuminate\Support\Facades\Route::has('kartu-stok.index'))
        <a
          href="{{ route('kartu-stok.index') }}"
          class="inline-flex items-center gap-1.5 rounded-xl bg-gray-900 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-gray-800 dark:bg-gray-700 dark:hover:bg-gray-600"
        >
          <span>Kartu Stok</span>
        </a>
      @endif
    </div>
  </div>

  <!-- Grid Utama -->
  <div class="grid grid-cols-12 gap-4 md:gap-6">

    <!-- Baris Kartu Ringkasan KPI (4 Kartu) -->
    <div class="col-span-12 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 md:gap-5">
      <!-- Kartu 1: Total SKU -->
      <div class="group relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md dark:border-gray-800 dark:bg-gray-900">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
        <div class="flex items-start justify-between">
          <div class="flex size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/20">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300">
            Aktif
          </span>
        </div>
        <div class="mt-4">
          <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Jenis Barang</p>
          <h4 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900 tabular-nums dark:text-white">
            {{ number_format($totalBarang) }} <span class="text-sm font-semibold text-gray-400">SKU</span>
          </h4>
        </div>
      </div>

      <!-- Kartu 2: Barang Masuk Hari Ini -->
      <div class="group relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md dark:border-gray-800 dark:bg-gray-900">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        <div class="flex items-start justify-between">
          <div class="flex size-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/20">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14" />
            </svg>
          </div>
          <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/70 tabular-nums dark:bg-emerald-500/15 dark:text-emerald-300">
            {{ $dokumenMasukHariIni }} Dokumen
          </span>
        </div>
        <div class="mt-4">
          <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Barang Masuk Hari Ini</p>
          <h4 class="mt-1 text-2xl font-extrabold tracking-tight text-emerald-600 tabular-nums dark:text-emerald-400">
            +{{ number_format($masukHariIni) }} <span class="text-sm font-semibold text-gray-400">Unit</span>
          </h4>
        </div>
      </div>

      <!-- Kartu 3: Barang Keluar Hari Ini -->
      <div class="group relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-md dark:border-gray-800 dark:bg-gray-900">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
        <div class="flex items-start justify-between">
          <div class="flex size-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-100 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/20">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7" />
            </svg>
          </div>
          <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 tabular-nums dark:bg-blue-500/15 dark:text-blue-300">
            {{ $dokumenKeluarHariIni }} Dokumen
          </span>
        </div>
        <div class="mt-4">
          <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Barang Keluar Hari Ini</p>
          <h4 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900 tabular-nums dark:text-white">
            -{{ number_format($keluarHariIni) }} <span class="text-sm font-semibold text-gray-400">Unit</span>
          </h4>
        </div>
      </div>

      <!-- Kartu 4: Stok Menipis -->
      <div class="group relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-rose-200 hover:shadow-md dark:border-gray-800 dark:bg-gray-900">
        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
        <div class="flex items-start justify-between">
          <div class="flex size-11 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/20">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
          </div>
          <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $jumlahMenipis > 0 ? 'bg-rose-50 text-rose-700 ring-rose-200/70 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 ring-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300' }}">
            {{ $jumlahMenipis > 0 ? 'Perlu Restok' : 'Aman' }}
          </span>
        </div>
        <div class="mt-4">
          <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Stok Menipis</p>
          <h4 class="mt-1 text-2xl font-extrabold tracking-tight tabular-nums {{ $jumlahMenipis > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
            {{ $jumlahMenipis }} <span class="text-sm font-semibold text-gray-400">Barang</span>
          </h4>
        </div>
      </div>
    </div>

    <!-- Tabel Aktivitas Mutasi Terbaru (8 Kolom) -->
    <div class="col-span-12 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs xl:col-span-8 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
        <div>
          <h3 class="text-sm font-bold text-gray-900 dark:text-white">Riwayat Mutasi Barang Terbaru</h3>
          <p class="text-[11px] text-gray-400">
            Selisih bersih hari ini:
            <span class="font-semibold tabular-nums {{ $nettoHariIni >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
              {{ $nettoHariIni >= 0 ? '+' : '' }}{{ number_format($nettoHariIni) }} Unit
            </span>
          </p>
        </div>
        <a
          href="{{ \Illuminate\Support\Facades\Route::has('kartu-stok.index') ? route('kartu-stok.index') : '#' }}"
          class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-600 transition hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-500/10"
        >
          Lihat Semua →
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold tracking-wider text-gray-400 uppercase dark:border-gray-800 dark:bg-gray-800/40">
              <th class="px-5 py-3">Dokumen</th>
              <th class="px-4 py-3">Nama Barang</th>
              <th class="px-4 py-3">Rak</th>
              <th class="px-4 py-3">Jenis</th>
              <th class="px-5 py-3 text-right">Jumlah</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($mutasiTerbaru as $mutasi)
              @php $isMasuk = $mutasi->jenis_mutasi === 'MASUK'; @endphp
              <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                <td class="px-5 py-3.5 font-mono text-xs font-bold text-gray-800 dark:text-white">
                  {{ str_replace('_', ' ', $mutasi->jenis_dokumen) }} #{{ $mutasi->dokumen_id }}
                </td>
                <td class="px-4 py-3.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                  {{ $mutasi->barang->nama_barang ?? '-' }}
                </td>
                <td class="px-4 py-3.5">
                  <span class="inline-flex rounded-md bg-gray-100 px-2 py-0.5 font-mono text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ $mutasi->lokasiRak->kode_rak ?? '-' }}
                  </span>
                </td>
                <td class="px-4 py-3.5">
                  @if($isMasuk)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300">
                      <span class="size-1.5 rounded-full bg-emerald-500"></span>
                      Masuk
                    </span>
                  @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300">
                      <span class="size-1.5 rounded-full bg-blue-500"></span>
                      Keluar
                    </span>
                  @endif
                </td>
                <td class="px-5 py-3.5 text-right font-mono text-xs font-bold tabular-nums {{ $isMasuk ? 'text-emerald-600 dark:text-emerald-400' : 'text-blue-600 dark:text-blue-400' }}">
                  {{ $isMasuk ? '+' : '-' }}{{ number_format($mutasi->jumlah) }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-5 py-10 text-center text-xs text-gray-400">
                  Belum ada riwayat mutasi stok.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- Panel Peringatan Batas Minimum (4 Kolom) -->
    <div class="col-span-12 flex flex-col overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs xl:col-span-4 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
        <div>
          <h3 class="text-sm font-bold text-gray-900 dark:text-white">Peringatan Stok Minimum</h3>
          <p class="text-[11px] text-gray-400">Ambang batas keamanan rak</p>
        </div>
        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold tabular-nums {{ $jumlahMenipis > 0 ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200/70' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200/70' }}">
          {{ $jumlahMenipis }} Item
        </span>
      </div>

      <div class="flex-1 space-y-2.5 p-4">
        @forelse($stokMenipis->take(5) as $item)
          @php $habis = (int) $item->total_stok === 0; @endphp
          <div class="flex items-center justify-between gap-3 rounded-xl border p-3.5 transition {{ $habis ? 'border-rose-200/80 bg-rose-50/60 dark:border-rose-500/25 dark:bg-rose-500/10' : 'border-amber-200/80 bg-amber-50/60 dark:border-amber-500/25 dark:bg-amber-500/10' }}">
            <div class="min-w-0">
              <p class="truncate text-xs font-bold text-gray-900 dark:text-white">{{ $item->nama_barang }}</p>
              <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                Min: <span class="font-semibold tabular-nums">{{ $item->stok_minimum }}</span> {{ $item->satuan }} • Rak <span class="font-mono font-semibold">{{ $item->kode_rak }}</span>
              </p>
            </div>
            <span class="shrink-0 rounded-lg px-2.5 py-1 font-mono text-xs font-extrabold tabular-nums {{ $habis ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white' }}">
              {{ $habis ? 'Habis' : 'Sisa ' . $item->total_stok }}
            </span>
          </div>
        @empty
          <div class="flex h-full min-h-36 flex-col items-center justify-center rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/50 p-6 text-center dark:border-emerald-500/25 dark:bg-emerald-500/10">
            <span class="flex size-9 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">
              ✓
            </span>
            <p class="mt-2.5 text-xs font-bold text-emerald-700 dark:text-emerald-300">Semua stok barang aman</p>
            <p class="mt-0.5 text-[11px] text-emerald-600/80 dark:text-emerald-400/80">Tidak ada SKU di bawah batas minimum.</p>
          </div>
        @endforelse
      </div>
    </div>

  </div>
</div>
@endsection