@extends('layouts.app')

@section('title', 'Kartu Stok - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canViewAuditFisik = $user?->can('viewAny', \App\Models\PenghitunganFisik::class) ?? false;
  $hasAuditRoute = \Illuminate\Support\Facades\Route::has('audit-fisik.index');

  $mutasiOptions = [
    ['id' => 'MASUK', 'nama' => 'Masuk'],
    ['id' => 'KELUAR', 'nama' => 'Keluar'],
    ['id' => 'PENYESUAIAN', 'nama' => 'Penyesuaian'],
  ];

  $barangFilterOptions = collect([
    ['id' => '', 'label' => 'Semua Barang', 'sub' => 'Semua SKU'],
  ])->merge(
    collect($barangList ?? [])->map(fn($b) => [
      'id' => (string) $b->id,
      'label' => $b->kode_sku . ' - ' . $b->nama_barang,
      'sub' => $b->satuan ?? 'Pcs',
    ])
  )->values();

  $gudangFilterOptions = collect([
    ['id' => '', 'label' => 'Semua Gudang', 'sub' => 'Semua lokasi'],
  ])->merge(
    collect($gudangList ?? [])->map(fn($g) => [
      'id' => (string) $g->id,
      'label' => $g->nama_gudang,
      'sub' => $g->kode_gudang ?? '',
    ])
  )->values();

  $mutasiArray = collect($mutasiList ?? [])->map(function ($row) {
    $jenis = strtoupper((string) ($row->jenis_mutasi ?? ''));
    return [
      'id' => $row->id,
      'waktu' => $row->waktu_transaksi ? \Illuminate\Support\Carbon::parse($row->waktu_transaksi)->format('d M Y H:i') : '-',
      'kode_sku' => $row->barang->kode_sku ?? '-',
      'nama_barang' => $row->barang->nama_barang ?? '-',
      'satuan' => $row->barang->satuan ?? 'Pcs',
      'kode_rak' => $row->lokasiRak->kode_rak ?? '-',
      'gudang' => $row->lokasiRak->gudang->nama_gudang ?? '-',
      'nomor_kelompok' => $row->nomor_kelompok ?? '-',
      'jenis_dokumen' => $row->jenis_dokumen ?? '-',
      'dokumen_id' => $row->dokumen_id ?? '-',
      'jenis_mutasi' => $jenis,
      'jumlah' => (int) ($row->jumlah ?? 0),
      'stok_sebelum' => (int) ($row->stok_sebelum ?? 0),
      'stok_sesudah' => (int) ($row->stok_sesudah ?? 0),
      'pengguna' => $row->pengguna->nama_lengkap ?? '-',
    ];
  })->values();

  $totalMasuk = (int) ($ringkasan['total_masuk'] ?? 0);
  $totalKeluar = (int) ($ringkasan['total_keluar'] ?? 0);
  $totalAdjust = (int) ($ringkasan['total_adjust'] ?? 0);
  $nettoMutasi = $totalMasuk - $totalKeluar;
  $hasServerFilter = request()->filled('barang_id') || request()->filled('gudang_id') || request()->filled('dari_tanggal') || request()->filled('sampai_tanggal');
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($mutasiArray) }},
      searchKeys: ['kode_sku', 'nama_barang', 'kode_rak', 'nomor_kelompok', 'jenis_dokumen', 'pengguna'],
      filterKey: 'jenis_mutasi',
      defaultSort: 'waktu',
      defaultDir: 'desc',
      perPage: 15
    }),

    filterBarang: @js((string) request('barang_id', '')),
    filterGudang: @js((string) request('gudang_id', '')),
    dariTanggal: @js((string) request('dari_tanggal', '')),
    sampaiTanggal: @js((string) request('sampai_tanggal', '')),

    badgeClass(jenis) {
      if (jenis === 'MASUK') return 'bg-emerald-50 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/30';
      if (jenis === 'KELUAR') return 'bg-rose-50 text-rose-700 ring-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-500/30';
      return 'bg-amber-50 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/30';
    },
    dotClass(jenis) {
      if (jenis === 'MASUK') return 'bg-emerald-500';
      if (jenis === 'KELUAR') return 'bg-rose-500';
      return 'bg-amber-500';
    }
  }"
  @keydown.escape.window="window.dispatchEvent(new CustomEvent('wms-close-pickers'))"
  class="space-y-6"
>
  <!-- Header -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <div class="flex items-center gap-2.5">
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Kartu Stok</h1>
        <span class="hidden items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/80 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/30 sm:inline-flex">
          <span class="size-1.5 rounded-full bg-blue-500"></span>
          Ledger
        </span>
      </div>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        Buku besar mutasi masuk, keluar, dan penyesuaian stok per batch &amp; rak.
      </p>
    </div>

    @if($hasAuditRoute && $canViewAuditFisik)
      <a
        href="{{ route('audit-fisik.index') }}"
        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 shadow-2xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
      >
        <span>Audit Fisik</span>
        <span>→</span>
      </a>
    @endif
  </div>

  <!-- Filter Server -->
  <form
    method="GET"
    action="{{ route('kartu-stok.index') }}"
    class="overflow-visible rounded-2xl border border-gray-200/80 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
  >
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
      <div
        data-picker="ks-barang"
        @wms-change="if ($event.target.closest('[data-picker=ks-barang]')) filterBarang = String($event.detail?.value ?? '')"
        class="lg:col-span-3"
      >
        <label class="mb-1 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Barang / SKU</label>
        <x-select-search
          name="barang_id"
          model="filterBarang"
          :options="$barangFilterOptions"
          placeholder="Semua Barang"
          search-placeholder="Cari SKU atau nama barang..."
          height-class="h-10"
          text-class="text-xs"
        />
      </div>

      <div
        data-picker="ks-gudang"
        @wms-change="if ($event.target.closest('[data-picker=ks-gudang]')) filterGudang = String($event.detail?.value ?? '')"
        class="lg:col-span-3"
      >
        <label class="mb-1 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Gudang</label>
        <x-select-search
          name="gudang_id"
          model="filterGudang"
          :options="$gudangFilterOptions"
          placeholder="Semua Gudang"
          search-placeholder="Cari gudang..."
          height-class="h-10"
          text-class="text-xs"
        />
      </div>

      <div
        data-picker="ks-dari"
        @wms-change="if ($event.target.closest('[data-picker=ks-dari]')) dariTanggal = String($event.detail?.value ?? '')"
        class="lg:col-span-2"
      >
        <label class="mb-1 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Dari Tanggal</label>
        <x-date-picker
          name="dari_tanggal"
          model="dariTanggal"
          placeholder="Dari tanggal"
          height-class="h-10"
          text-class="text-xs"
        />
      </div>

      <div
        data-picker="ks-sampai"
        @wms-change="if ($event.target.closest('[data-picker=ks-sampai]')) sampaiTanggal = String($event.detail?.value ?? '')"
        class="lg:col-span-2"
      >
        <label class="mb-1 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Sampai Tanggal</label>
        <x-date-picker
          name="sampai_tanggal"
          model="sampaiTanggal"
          placeholder="Sampai tanggal"
          height-class="h-10"
          text-class="text-xs"
        />
      </div>

      <div class="flex items-center gap-2 lg:col-span-2">
        <button
          type="submit"
          class="h-10 flex-1 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:from-blue-700 hover:to-indigo-700"
        >
          Filter
        </button>
        @if($hasServerFilter)
          <a
            href="{{ route('kartu-stok.index') }}"
            class="inline-flex h-10 items-center rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
          >
            Reset
          </a>
        @endif
      </div>
    </div>
  </form>

  <!-- 3 Kartu KPI -->
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Mutasi Masuk</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/70">↓</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-emerald-600 tabular-nums">+{{ number_format($totalMasuk) }}</p>
      <p class="mt-0.5 text-[11px] text-gray-400">Akumulasi penerimaan &amp; putaway</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Mutasi Keluar</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200/70">↑</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-rose-600 tabular-nums">-{{ number_format($totalKeluar) }}</p>
      <p class="mt-0.5 text-[11px] text-gray-400">Akumulasi picking &amp; pengiriman</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Penyesuaian Audit</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">±</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-amber-600 tabular-nums">{{ number_format($totalAdjust) }}</p>
      <p class="mt-0.5 text-[11px] text-gray-400">
        Netto mutasi:
        <span class="font-semibold tabular-nums {{ $nettoMutasi >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
          {{ $nettoMutasi >= 0 ? '+' : '' }}{{ number_format($nettoMutasi) }}
        </span>
      </p>
    </div>
  </div>

  <!-- Datatable -->
  <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900">
    <x-datatable
      search-placeholder="Cari SKU, barang, rak, batch, dokumen, atau petugas..."
      filter-label="Semua Jenis"
      :filter-options="$mutasiOptions"
      empty-title="Belum ada mutasi stok"
      empty-subtitle="Transaksi penerimaan, pengambilan, atau audit fisik akan tercatat di sini."
      :columns="[
        ['label' => 'Waktu', 'sort' => 'waktu'],
        ['label' => 'Barang & Batch', 'sort' => 'nama_barang'],
        ['label' => 'Rak / Dokumen', 'sort' => 'kode_rak'],
        ['label' => 'Jenis', 'sort' => 'jenis_mutasi', 'align' => 'center'],
        ['label' => 'Saldo', 'sort' => 'stok_sesudah', 'align' => 'right'],
      ]"
    >
      <template x-for="item in paginatedRows" :key="item.id">
        <tr class="transition-colors hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
          <td class="px-5 py-3.5">
            <p class="font-mono text-xs font-semibold text-gray-700 dark:text-gray-300" x-text="item.waktu"></p>
            <p class="mt-0.5 text-[11px] text-gray-400" x-text="item.pengguna"></p>
          </td>
          <td class="px-5 py-3.5">
            <p class="text-sm font-bold text-gray-900 dark:text-white" x-text="item.nama_barang"></p>
            <p class="mt-0.5 font-mono text-[11px] text-gray-400" x-text="item.kode_sku + ' • ' + item.nomor_kelompok"></p>
          </td>
          <td class="px-5 py-3.5">
            <span class="inline-flex rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-xs font-bold text-indigo-700 ring-1 ring-inset ring-indigo-200/70 dark:bg-indigo-500/15 dark:text-indigo-300" x-text="item.kode_rak"></span>
            <p class="mt-1 font-mono text-[11px] text-gray-400" x-text="item.jenis_dokumen + ' #' + item.dokumen_id"></p>
          </td>
          <td class="px-5 py-3.5 text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset" :class="badgeClass(item.jenis_mutasi)">
              <span class="size-1.5 rounded-full" :class="dotClass(item.jenis_mutasi)"></span>
              <span x-text="item.jenis_mutasi"></span>
            </span>
          </td>
          <td class="px-5 py-3.5 text-right font-mono text-xs tabular-nums">
            <span
              class="text-sm font-extrabold"
              :class="item.jenis_mutasi === 'MASUK' ? 'text-emerald-600 dark:text-emerald-400' : (item.jenis_mutasi === 'KELUAR' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400')"
              x-text="(item.jenis_mutasi === 'MASUK' ? '+' : (item.jenis_mutasi === 'KELUAR' ? '-' : '±')) + item.jumlah.toLocaleString('id-ID')"
            ></span>
            <p class="mt-0.5 text-[11px] text-gray-400" x-text="item.stok_sebelum + ' → ' + item.stok_sesudah + ' ' + item.satuan"></p>
          </td>
        </tr>
      </template>
    </x-datatable>
  </div>
</div>
@endsection