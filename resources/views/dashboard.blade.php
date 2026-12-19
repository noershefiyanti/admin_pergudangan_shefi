@extends('layouts.app')

@section('title', 'Beranda - Sistem Manajemen Gudang')
@section('page_id', 'dashboard')

@section('content')
<div class="grid grid-cols-12 gap-4 md:gap-6">
  
  <!-- Baris Kartu Ringkasan KPI (4 Kartu) -->
  <div class="col-span-12 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 md:gap-6">
    <!-- Kartu 1 -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
      </div>
      <div class="mt-5 flex items-end justify-between">
        <div>
          <span class="text-sm text-gray-500 dark:text-gray-400">Total Jenis Barang</span>
          <h4 class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($totalBarang) }} SKU</h4>
        </div>
        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-600 dark:bg-emerald-500/15">Aktif</span>
      </div>
    </div>

    <!-- Kartu 2 -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14" />
        </svg>
      </div>
      <div class="mt-5 flex items-end justify-between">
        <div>
          <span class="text-sm text-gray-500 dark:text-gray-400">Barang Masuk Hari Ini</span>
          <h4 class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">+{{ number_format($masukHariIni) }} Unit</h4>
        </div>
        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-600 dark:bg-emerald-500/15">{{ $dokumenMasukHariIni }} Dokumen</span>
      </div>
    </div>

    <!-- Kartu 3 -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7" />
        </svg>
      </div>
      <div class="mt-5 flex items-end justify-between">
        <div>
          <span class="text-sm text-gray-500 dark:text-gray-400">Barang Keluar Hari Ini</span>
          <h4 class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">-{{ number_format($keluarHariIni) }} Unit</h4>
        </div>
        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-600 dark:bg-blue-500/15">{{ $dokumenKeluarHariIni }} Dokumen</span>
      </div>
    </div>

    <!-- Kartu 4 -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/15">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
      </div>
      <div class="mt-5 flex items-end justify-between">
        <div>
          <span class="text-sm text-gray-500 dark:text-gray-400">Stok Menipis</span>
          <h4 class="mt-1 text-2xl font-bold text-rose-600">{{ $stokMenipis->count() }} Barang</h4>
        </div>
        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-600 dark:bg-rose-500/15">Perlu Restok</span>
      </div>
    </div>
  </div>

  <!-- Tabel Aktivitas Mutasi Terbaru (8 Kolom) -->
  <div class="col-span-12 xl:col-span-8 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
    <div class="mb-4 flex items-center justify-between">
      <h3 class="text-base font-semibold text-gray-800 dark:text-white">Riwayat Mutasi Barang Terbaru</h3>
      <a href="#" class="text-sm font-medium text-blue-600 hover:underline">Lihat Semua</a>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-gray-100 text-xs uppercase text-gray-400 dark:border-gray-800">
            <th class="py-3">Dokumen</th>
            <th class="py-3">Nama Barang</th>
            <th class="py-3">Rak</th>
            <th class="py-3">Jenis</th>
            <th class="py-3 text-right">Jumlah</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse($mutasiTerbaru as $mutasi)
          <tr>
            <td class="py-3 font-medium text-gray-800 dark:text-white">
              {{ str_replace('_', ' ', $mutasi->jenis_dokumen) }} #{{ $mutasi->dokumen_id }}
            </td>
            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $mutasi->barang->nama_barang ?? '-' }}</td>
            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $mutasi->lokasiRak->kode_rak ?? '-' }}</td>
            <td class="py-3">
              @if($mutasi->jenis_mutasi === 'MASUK')
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-600">Masuk</span>
              @else
                <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-600">Keluar</span>
              @endif
            </td>
            <td class="py-3 text-right font-semibold {{ $mutasi->jenis_mutasi === 'MASUK' ? 'text-emerald-600' : 'text-blue-600' }}">
              {{ $mutasi->jenis_mutasi === 'MASUK' ? '+' : '-' }}{{ number_format($mutasi->jumlah) }}
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="5" class="py-6 text-center text-gray-400">Belum ada riwayat mutasi stok.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Panel Peringatan Batas Minimum (4 Kolom) -->
  <div class="col-span-12 xl:col-span-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
    <h3 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">Peringatan Stok Minimum</h3>
    <div class="space-y-3">
      @forelse($stokMenipis->take(5) as $item)
      <div class="flex items-center justify-between rounded-xl border {{ $item->total_stok == 0 ? 'border-rose-100 bg-rose-50/50 dark:border-rose-500/20 dark:bg-rose-500/10' : 'border-amber-100 bg-amber-50/50 dark:border-amber-500/20 dark:bg-amber-500/10' }} p-3">
        <div>
          <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $item->nama_barang }}</p>
          <p class="text-xs text-gray-500">Min: {{ $item->stok_minimum }} {{ $item->satuan }} | Rak: {{ $item->kode_rak }}</p>
        </div>
        <span class="text-sm font-bold {{ $item->total_stok == 0 ? 'text-rose-600' : 'text-amber-600' }}">
          Sisa {{ $item->total_stok }}
        </span>
      </div>
      @empty
      <div class="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4 text-center text-sm text-emerald-600 dark:border-emerald-500/20 dark:bg-emerald-500/10">
        Semua stok barang dalam kondisi aman.
      </div>
      @endforelse
    </div>
  </div>

</div>
@endsection