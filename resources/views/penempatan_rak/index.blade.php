@extends('layouts.app')

@section('title', 'Penempatan ke Rak (Putaway) - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canViewGrn = $user?->can('viewAny', \App\Models\PenerimaanBarang::class) ?? false;

  $statusOptions = [
    ['id' => 'BELUM_DISIMPAN', 'nama' => 'Menunggu Rak'],
    ['id' => 'SUDAH_DISIMPAN', 'nama' => 'Tersimpan'],
  ];

  $itemsCollection = collect($penempatan ?? []);

  $putawayArray = $itemsCollection->map(function ($row) use ($user) {
    $status = strtoupper((string) ($row->status_penempatan ?? 'BELUM_DISIMPAN'));
    $qtyLolos = (int) ($row->jumlah_lolos ?? 0);
    $rakId = (string) ($row->lokasi_rak_tujuan_id ?? '');
    $isPending = $status !== 'SUDAH_DISIMPAN';

    return [
      'id' => $row->id,
      'nomor_penerimaan' => $row->penerimaanBarang->nomor_penerimaan ?? '-',
      'nomor_po' => $row->penerimaanBarang->pesananPembelian->nomor_po ?? '-',
      'pemasok_nama' => $row->penerimaanBarang->pesananPembelian->pemasok->nama_pemasok ?? '-',
      'kode_sku' => $row->barang->kode_sku ?? '-',
      'nama_barang' => $row->barang->nama_barang ?? '-',
      'satuan' => $row->barang->satuan ?? 'Pcs',
      'nomor_kelompok' => $row->nomor_kelompok ?? '-',
      'tanggal_kedaluwarsa' => !empty($row->tanggal_kedaluwarsa)
        ? \Illuminate\Support\Carbon::parse($row->tanggal_kedaluwarsa)->format('d M Y')
        : '-',
      'jumlah_lolos' => $qtyLolos,
      'jumlah_ditolak' => (int) ($row->jumlah_ditolak ?? 0),
      'lokasi_rak_id' => $rakId,
      'kode_rak' => $row->lokasiRakTujuan->kode_rak ?? '-',
      'nama_gudang' => $row->lokasiRakTujuan->gudang->nama_gudang ?? 'Gudang Utama',
      'zona' => $row->lokasiRakTujuan->zona ?? '-',
      'status' => $status,
      'can_update_rak' => $isPending && ($user?->can('updateRak', $row) ?? ($user?->can('update', $row) ?? false)),
      'can_simpan' => $isPending && ($user?->can('simpan', $row) ?? ($user?->can('update', $row) ?? false)),
      'simpan_url' => route('penempatan-rak.simpan', $row->id),
      'update_rak_url' => route('penempatan-rak.update-rak', $row->id),
    ];
  })->values();

  $rakOptions = collect($rakList ?? [])->map(function ($rak) {
    return [
      'id' => (string) $rak->id,
      'label' => $rak->kode_rak . ' (' . ($rak->gudang->nama_gudang ?? '-') . ')',
      'sub' => $rak->zona ?? '',
    ];
  })->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($putawayArray) }},
      searchKeys: ['nomor_penerimaan', 'nomor_po', 'kode_sku', 'nama_barang', 'nomor_kelompok', 'kode_rak'],
      filterKey: 'status',
      defaultSort: 'nomor_penerimaan',
      defaultDir: 'desc',
      perPage: 10
    }),

    rakOptions: {{ Js::from($rakOptions) }},

    editRakModal: false,
    detailModal: false,
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    editItem: null,
    editRakId: '',
    detailData: null,

    get countMenunggu() {
      return this.rows.filter(r => r.status !== 'SUDAH_DISIMPAN').length;
    },
    get countTersimpan() {
      return this.rows.filter(r => r.status === 'SUDAH_DISIMPAN').length;
    },
    get totalQtyMenunggu() {
      return this.rows
        .filter(r => r.status !== 'SUDAH_DISIMPAN')
        .reduce((sum, r) => sum + (r.jumlah_lolos || 0), 0);
    },
    get totalQtyTersimpan() {
      return this.rows
        .filter(r => r.status === 'SUDAH_DISIMPAN')
        .reduce((sum, r) => sum + (r.jumlah_lolos || 0), 0);
    },

    openEditRak(item) {
      if (!item || !item.can_update_rak) return;
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.editItem = item;
      const validIds = this.rakOptions.map(o => String(o.id));
      const currentId = String(item.lokasi_rak_id || '');
      this.editRakId = validIds.includes(currentId) ? currentId : (validIds[0] ?? '');
      this.editRakModal = true;
    },

    closeEditRak() {
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.editRakModal = false;
    },

    openDetail(item) {
      this.detailData = item;
      this.detailModal = true;
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="window.dispatchEvent(new CustomEvent('wms-close-pickers')); editRakModal = false; detailModal = false"
  class="space-y-6"
>

  <!-- Toast -->
  @if(session('success') || session('error'))
  <div
    x-show="toastShow"
    x-transition
    style="display: none;"
    class="fixed top-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-xl backdrop-blur-md {{ session('success') ? 'border-emerald-200/80 bg-white/95 text-emerald-700 dark:border-emerald-500/30 dark:bg-gray-900/95 dark:text-emerald-400' : 'border-rose-200/80 bg-white/95 text-rose-700 dark:border-rose-500/30 dark:bg-gray-900/95 dark:text-rose-400' }}"
  >
    <div class="flex size-8 shrink-0 items-center justify-center rounded-xl {{ session('success') ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15' : 'bg-rose-50 text-rose-600 dark:bg-rose-500/15' }}">
      @if(session('success'))
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
      @else
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
      @endif
    </div>
    <span class="flex-1">{{ session('success') ?? session('error') }}</span>
    <button type="button" @click="toastShow = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
  </div>
  @endif

  <!-- Header -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <div class="flex items-center gap-2.5">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Penempatan ke Rak</h1>
        <span class="hidden rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200/80 sm:inline-flex dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/30">
          Putaway
        </span>
      </div>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Atur rak tujuan batch lolos QC dan konfirmasi penyimpanan stok ke gudang.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      @if($canViewGrn)
        <a href="{{ route('penerimaan-barang.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
          Daftar GRN
        </a>
      @endif
    </div>
  </div>

  <!-- Error Validasi -->
  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-semibold">Periksa kembali input kamu:</p>
    <ul class="list-disc space-y-0.5 pl-4 text-xs">
      @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
    </ul>
  </div>
  @endif

  <!-- KPI -->
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/60 dark:bg-amber-500/15 dark:text-amber-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Menunggu Rak</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="countMenunggu.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-amber-600 dark:text-amber-400" x-text="totalQtyMenunggu.toLocaleString('id-ID') + ' unit'"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/60 dark:bg-emerald-500/15 dark:text-emerald-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Sudah Tersimpan</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="countTersimpan.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-emerald-600 dark:text-emerald-400" x-text="totalQtyTersimpan.toLocaleString('id-ID') + ' unit'"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-200/60 dark:bg-indigo-500/15 dark:text-indigo-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Batch</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="rows.length.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-gray-400">Dari GRN lolos QC</p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/60 dark:bg-blue-500/15 dark:text-blue-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 0 0 1 13.5 18v-2.25Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Rak Tersedia</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="rakOptions.length.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-blue-600 dark:text-blue-400">Lokasi putaway</p>
      </div>
    </div>
  </div>

  <!-- Strip Alur Kerja Putaway -->
  <div class="grid grid-cols-1 gap-2 rounded-2xl border border-gray-200/80 bg-gradient-to-r from-slate-50 via-white to-indigo-50/40 p-3 shadow-xs sm:grid-cols-3 dark:border-gray-800 dark:from-gray-900 dark:via-gray-900 dark:to-indigo-950/20">
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-[11px] font-bold text-white">1</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Cek &amp; Ubah Rak</p>
        <p class="truncate text-[10px] text-gray-400">Pastikan rak tidak terkunci</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[11px] font-bold text-white">2</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Simpan Batch</p>
        <p class="truncate text-[10px] text-gray-400">Upsert stok_persediaan</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">3</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Mutasi &amp; Status GRN</p>
        <p class="truncate text-[10px] text-gray-400">Catat MASUK &amp; sinkron PO</p>
      </div>
    </div>
  </div>

  <!-- Datatable -->
  <x-datatable
    search-placeholder="Cari nomor GRN, SKU, nama barang, batch, atau kode rak..."
    filter-label="Semua Status"
    :filter-options="$statusOptions"
    empty-title="Belum ada antrean penempatan rak"
    empty-subtitle="Batch yang lolos QC pada Penerimaan Barang akan muncul di sini."
    :columns="[
      ['label' => 'Barang & Batch', 'sort' => 'nama_barang'],
      ['label' => 'Referensi GRN / PO', 'sort' => 'nomor_penerimaan'],
      ['label' => 'Rak Tujuan', 'sort' => 'kode_rak'],
      ['label' => 'Qty Lolos', 'sort' => 'jumlah_lolos', 'align' => 'center'],
      ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
      ['label' => 'Aksi', 'align' => 'right'],
    ]"
  >
    <template x-for="item in paginatedRows" :key="item.id">
      <tr class="transition-colors duration-150 hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
        <td class="px-5 py-3.5">
          <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="item.nama_barang"></p>
          <p class="mt-0.5 font-mono text-[11px] text-gray-400" x-text="item.kode_sku + ' • ' + item.nomor_kelompok"></p>
        </td>
        <td class="px-5 py-3.5">
          <p class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400" x-text="item.nomor_penerimaan"></p>
          <p class="mt-0.5 text-xs text-gray-500" x-text="item.nomor_po + ' • ' + item.pemasok_nama"></p>
        </td>
        <td class="px-5 py-3.5">
          <span class="inline-flex items-center rounded-lg border border-indigo-200/80 bg-indigo-50/80 px-2.5 py-1 font-mono text-xs font-semibold text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300" x-text="item.kode_rak"></span>
          <p class="mt-0.5 text-[11px] text-gray-400" x-text="item.nama_gudang"></p>
        </td>
        <td class="px-5 py-3.5 text-center font-mono text-xs font-bold text-emerald-600 tabular-nums dark:text-emerald-400" x-text="item.jumlah_lolos + ' ' + item.satuan"></td>
        <td class="px-5 py-3.5 text-center">
          <span
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
            :class="item.status === 'SUDAH_DISIMPAN'
              ? 'bg-emerald-50/90 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/30'
              : 'bg-amber-50/90 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/30'"
          >
            <span class="size-1.5 rounded-full" :class="item.status === 'SUDAH_DISIMPAN' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
            <span x-text="item.status === 'SUDAH_DISIMPAN' ? 'Tersimpan' : 'Menunggu Rak'"></span>
          </span>
        </td>
        <td class="px-5 py-3.5 text-right">
          <div class="inline-flex items-center justify-end gap-1.5">
            <button type="button" @click="openDetail(item)" title="Detail Batch" class="flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-500/15">
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            </button>

            <template x-if="item.status !== 'SUDAH_DISIMPAN' && (item.can_update_rak || item.can_simpan)">
              <div class="inline-flex items-center gap-1.5">
                <template x-if="item.can_update_rak">
                  <button type="button" @click="openEditRak(item)" class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    Ubah Rak
                  </button>
                </template>
                <template x-if="item.can_simpan">
                  <form
                    :action="item.simpan_url"
                    method="POST"
                    @submit="if (!confirm('Simpan batch ' + item.nomor_kelompok + ' ke rak ' + item.kode_rak + '?')) $event.preventDefault()"
                    class="inline"
                  >
                    @csrf @method('PATCH')
                    <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
                      Simpan
                    </button>
                  </form>
                </template>
              </div>
            </template>
          </div>
        </td>
      </tr>
    </template>
  </x-datatable>

  <!-- Modal Ubah Rak -->
  <div x-show="editRakModal" x-transition.opacity.duration.200ms style="display: none;" @mousedown.self="closeEditRak()" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @mousedown.stop style="max-width: 480px;" class="w-full overflow-visible rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-base font-bold text-gray-900 dark:text-white">Ubah Rak Tujuan</h3>
          <p class="text-xs text-gray-500" x-text="(editItem?.nama_barang || '') + ' • ' + (editItem?.nomor_kelompok || '')"></p>
        </div>
        <button type="button" @click="closeEditRak()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
      </div>

      <form :action="editItem?.update_rak_url || '#'" method="POST" @submit="if (!editRakId) { $event.preventDefault(); }" class="space-y-4">
        @csrf @method('PATCH')
        <div data-picker="edit-rak" @wms-change="if ($event.target.closest('[data-picker=edit-rak]')) editRakId = String($event.detail.value ?? '')">
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Lokasi Rak Tujuan <span class="text-rose-500">*</span></label>
          <x-select-search
            name="lokasi_rak_tujuan_id"
            model="editRakId"
            :options="$rakOptions"
            placeholder="-- Pilih Rak --"
            search-placeholder="Cari kode rak atau gudang..."
            empty-text="Rak tidak ditemukan"
            :required="true"
          />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" @click="closeEditRak()" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium">Batal</button>
          <button type="submit" :disabled="!editRakId" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan Rak</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Detail -->
  <div x-show="detailModal" x-transition.opacity.duration.200ms style="display: none;" @mousedown.self="detailModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @mousedown.stop style="max-width: 520px;" class="w-full rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="detailData?.nama_barang"></h3>
          <p class="font-mono text-xs text-gray-400" x-text="detailData?.kode_sku + ' • Batch ' + detailData?.nomor_kelompok"></p>
        </div>
        <button type="button" @click="detailModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
      </div>
      <dl class="grid grid-cols-2 gap-3 text-xs">
        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
          <dt class="text-gray-400">No. GRN</dt>
          <dd class="mt-0.5 font-mono font-semibold text-gray-900 dark:text-white" x-text="detailData?.nomor_penerimaan"></dd>
        </div>
        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
          <dt class="text-gray-400">Kedaluwarsa</dt>
          <dd class="mt-0.5 font-semibold text-gray-900 dark:text-white" x-text="detailData?.tanggal_kedaluwarsa"></dd>
        </div>
        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
          <dt class="text-gray-400">Rak &amp; Zona</dt>
          <dd class="mt-0.5 font-mono font-semibold text-indigo-600 dark:text-indigo-400" x-text="(detailData?.kode_rak || '-') + ' (' + (detailData?.zona || '-') + ')'"></dd>
        </div>
        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
          <dt class="text-gray-400">Lolos / Ditolak</dt>
          <dd class="mt-0.5 font-semibold tabular-nums">
            <span class="text-emerald-600 dark:text-emerald-400" x-text="(detailData?.jumlah_lolos || 0) + ' ' + (detailData?.satuan || '')"></span>
            <span class="text-gray-400"> / </span>
            <span class="text-rose-600 dark:text-rose-400" x-text="detailData?.jumlah_ditolak || 0"></span>
          </dd>
        </div>
      </dl>
      <div class="mt-5 flex justify-end">
        <button type="button" @click="detailModal = false" class="rounded-xl bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200">Tutup</button>
      </div>
    </div>
  </div>
</div>
@endsection