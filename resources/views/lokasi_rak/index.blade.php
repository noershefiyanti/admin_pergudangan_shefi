@extends('layouts.app')

@section('title', 'Lokasi Rak - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canCreateRak   = $user?->can('create', \App\Models\LokasiRak::class) ?? false;
  $canViewGudang  = $user?->can('viewAny', \App\Models\Gudang::class) ?? false;

  $updateUrlTemplate = route('lokasi-rak.update', ['lokasi_rak' => '__ID__']);

  $sourceRak = method_exists($lokasiRak, 'getCollection') ? $lokasiRak->getCollection() : $lokasiRak;
  $gudangOptions = $gudangList->map(fn($g) => [
    'id' => (string) $g->id,
    'nama' => $g->kode_gudang . ' - ' . $g->nama_gudang,
  ])->values();

  $rakArray = $sourceRak->map(function ($row) use ($user) {
    return [
      'id' => $row->id,
      'gudang_id' => (string) $row->gudang_id,
      'nama_gudang' => $row->gudang->nama_gudang ?? '-',
      'kode_gudang' => $row->gudang->kode_gudang ?? '-',
      'zona' => $row->zona,
      'kode_rak' => $row->kode_rak,
      'total_terisi' => (int) ($row->total_terisi ?? 0),
      'kapasitas' => (int) $row->kapasitas,
      'status_terkunci' => (bool) $row->status_terkunci,
      'can_update' => $user?->can('update', $row) ?? false,
      'can_delete' => $user?->can('delete', $row) ?? false,
      'delete_url' => route('lokasi-rak.destroy', $row->id),
    ];
  })->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($rakArray) }},
      searchKeys: ['kode_rak', 'zona', 'nama_gudang', 'kode_gudang'],
      filterKey: 'gudang_id',
      defaultSort: 'kode_rak',
      perPage: 10
    }),

    gudangOptions: {{ Js::from($gudangOptions) }},
    updateUrlTemplate: @js($updateUrlTemplate),

    // Modal States
    addModal: false,
    editModal: false,
    deleteModal: false,

    // Toast
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    // Add Form State
    addGudangId: @js((string) old('gudang_id', '')),
    addGudangOpen: false,

    // Edit Form State
    editId: null,
    editGudangId: '',
    editGudangOpen: false,
    editZona: '',
    editKode: '',
    editKapasitas: 100,
    editTerkunci: false,

    // Delete State
    deleteUrl: '',
    deleteName: '',
    deleteTerisi: 0,

    get totalKapasitas() {
      return this.rows.reduce((sum, item) => sum + (item.kapasitas || 0), 0);
    },

    get totalTerisiSemua() {
      return this.rows.reduce((sum, item) => sum + (item.total_terisi || 0), 0);
    },

    get jumlahTerkunci() {
      return this.rows.filter(item => item.status_terkunci).length;
    },

    get editActionUrl() {
      if (!this.editId) return '#';
      return this.updateUrlTemplate.replace('__ID__', String(this.editId));
    },

    getGudangLabel(id, fallback = '-- Pilih Gudang --') {
      const found = this.gudangOptions.find(g => g.id === String(id));
      return found ? found.nama : fallback;
    },

    openEdit(item) {
      if (!item || !item.can_update) return;
      this.editId = item.id;
      this.editGudangId = String(item.gudang_id);
      this.editGudangOpen = false;
      this.editZona = item.zona;
      this.editKode = item.kode_rak;
      this.editKapasitas = item.kapasitas;
      this.editTerkunci = Boolean(item.status_terkunci);
      this.editModal = true;
    },

    openDelete(item) {
      if (!item || !item.can_delete) return;
      this.deleteUrl = item.delete_url;
      this.deleteName = item.kode_rak;
      this.deleteTerisi = item.total_terisi;
      this.deleteModal = true;
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="addModal = false; editModal = false; deleteModal = false"
  class="space-y-6"
>

  <!-- Floating Toast Notification -->
  @if(session('success') || session('error'))
  <div
    x-show="toastShow"
    x-transition:enter="transition ease-out duration-250"
    x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4"
    x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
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
    <button type="button" @click="toastShow = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
  </div>
  @endif

  <!-- Header -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Lokasi Rak</h1>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola zona penyimpanan, kode rak, kapasitas, dan status penguncian.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      @if($canViewGudang)
        <a href="{{ route('gudang.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
          <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
          Kembali ke Gudang
        </a>
      @endif

      @if($canCreateRak)
        <button
          type="button"
          @click="addModal = true; addGudangOpen = false"
          class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.98]"
        >
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
          Tambah Rak
        </button>
      @endif
    </div>
  </div>

  <!-- Error Validasi Server -->
  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-semibold">Periksa kembali input kamu:</p>
    <ul class="list-disc space-y-0.5 pl-4 text-xs">
      @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
    </ul>
  </div>
  @endif

  <!-- Mini KPI Ringkasan -->
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Lokasi Rak</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="rows.length.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Terisi / Total Kapasitas</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="totalTerisiSemua.toLocaleString('id-ID') + ' / ' + totalKapasitas.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Rak Terkunci (Audit)</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="jumlahTerkunci.toLocaleString('id-ID')"></p>
      </div>
    </div>
  </div>

  <!-- ===================== COMPONENT DATATABLE ===================== -->
  <x-datatable
    search-placeholder="Cari kode rak, zona, atau gudang..."
    filter-label="Semua Gudang"
    :filter-options="$gudangOptions"
    empty-title="Belum ada data lokasi rak"
    empty-subtitle="Mulai tambahkan rak untuk memetakan penyimpanan di gudang."
    empty-action="addModal = true"
    empty-action-label="+ Tambah Rak Pertama"
    :columns="[
      ['label' => 'Kode Rak & Zona', 'sort' => 'kode_rak'],
      ['label' => 'Gudang', 'sort' => 'nama_gudang'],
      ['label' => 'Kapasitas Terpakai', 'sort' => 'total_terisi'],
      ['label' => 'Status', 'sort' => 'status_terkunci', 'align' => 'center'],
      ['label' => 'Aksi', 'align' => 'right'],
    ]"
  >
    <template x-for="item in paginatedRows" :key="item.id">
      <tr class="group transition-colors duration-150 hover:bg-blue-50/40 dark:hover:bg-gray-800/40">

        <!-- Kolom 1: Ikon/Avatar + Kode Rak + Zona -->
        <td class="px-5 py-3.5">
          <div class="flex items-center gap-3.5">
            <div
              class="flex size-10 shrink-0 items-center justify-center rounded-xl text-xs font-bold uppercase ring-1 ring-inset"
              :class="item.status_terkunci
                ? 'bg-rose-50 text-rose-600 ring-rose-200/70 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/30'
                : 'bg-blue-50 text-blue-600 ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30'"
              x-text="item.kode_rak.substring(0, 2)"
            ></div>
            <div class="min-w-0">
              <p class="font-mono text-sm font-bold text-gray-900 dark:text-white" x-text="item.kode_rak"></p>
              <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="item.zona"></p>
            </div>
          </div>
        </td>

        <!-- Kolom 2: Gudang -->
        <td class="px-5 py-3.5">
          <div class="min-w-0">
            <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-200" x-text="item.nama_gudang"></p>
            <p class="font-mono text-[11px] text-gray-400" x-text="item.kode_gudang"></p>
          </div>
        </td>

        <!-- Kolom 3: Terisi / Kapasitas + Progress Bar -->
        <td class="px-5 py-3.5">
          <div class="w-40">
            <div class="flex items-baseline justify-between gap-2 text-xs">
              <span
                class="font-bold tabular-nums"
                :class="item.total_terisi >= item.kapasitas && item.kapasitas > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-800 dark:text-gray-200'"
                x-text="item.total_terisi.toLocaleString('id-ID') + ' / ' + item.kapasitas.toLocaleString('id-ID')"
              ></span>
              <span
                class="text-[11px] text-gray-400 tabular-nums"
                x-text="(item.kapasitas > 0 ? Math.min(100, Math.round((item.total_terisi / item.kapasitas) * 100)) : 0) + '%'"
              ></span>
            </div>
            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
              <div
                class="h-full rounded-full transition-all duration-300"
                :class="item.kapasitas > 0 && (item.total_terisi / item.kapasitas) >= 0.9 ? 'bg-rose-500' : (item.kapasitas > 0 && (item.total_terisi / item.kapasitas) >= 0.7 ? 'bg-amber-500' : 'bg-emerald-500')"
                :style="'width: ' + (item.kapasitas > 0 ? Math.min(100, Math.round((item.total_terisi / item.kapasitas) * 100)) : 0) + '%'"
              ></div>
            </div>
          </div>
        </td>

        <!-- Kolom 4: Status -->
        <td class="px-5 py-3.5 text-center">
          <span
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
            :class="item.status_terkunci
              ? 'bg-rose-50/80 text-rose-700 ring-rose-200/80 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/30'
              : 'bg-emerald-50/80 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/30'"
          >
            <span class="size-1.5 rounded-full" :class="item.status_terkunci ? 'bg-rose-500' : 'bg-emerald-500'"></span>
            <span x-text="item.status_terkunci ? 'Terkunci' : 'Aktif'"></span>
          </span>
        </td>

        <!-- Kolom 5: Tombol Aksi Ikon Minimalis -->
        <td class="px-5 py-3.5 text-right">
          <div class="inline-flex items-center justify-end gap-1">
            <template x-if="item.can_update">
              <button
                type="button"
                @click="openEdit(item)"
                title="Edit rak"
                class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-600 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/15 dark:hover:text-amber-400"
              >
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
              </button>
            </template>

            <template x-if="item.can_delete">
              <button
                type="button"
                @click="openDelete(item)"
                title="Hapus rak"
                class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
              >
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
              </button>
            </template>

            <span x-show="!item.can_update && !item.can_delete" class="text-xs text-gray-400">Hanya lihat</span>
          </div>
        </td>
      </tr>
    </template>
  </x-datatable>

  <!-- ===================== MODAL TAMBAH ===================== -->
  @if($canCreateRak)
  <div x-show="addModal" x-transition.opacity.duration.200ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @click.outside="addModal = false" x-show="addModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-5 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-lg font-bold text-gray-900 dark:text-white">Tambah Lokasi Rak</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan kode rak, zona, dan kapasitas maksimal.</p>
        </div>
        <button type="button" @click="addModal = false" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
      </div>

      <form action="{{ route('lokasi-rak.store') }}" method="POST" @submit="if (!addGudangId) { $event.preventDefault(); addGudangOpen = true; }" class="space-y-4">
        @csrf
        <!-- Custom Dropdown Gudang -->
        <div class="relative" @click.outside="addGudangOpen = false">
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Gudang *</label>
          <input type="hidden" name="gudang_id" :value="addGudangId">
          <button
            type="button"
            @click="addGudangOpen = !addGudangOpen"
            class="flex h-11 w-full items-center justify-between rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 text-sm outline-none transition focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            :class="addGudangId ? 'text-gray-800 dark:text-white' : 'text-gray-400'"
          >
            <span class="truncate" x-text="getGudangLabel(addGudangId)"></span>
            <svg class="size-4 text-gray-400 transition-transform" :class="{ 'rotate-180': addGudangOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
          </button>
          <div x-show="addGudangOpen" x-transition.opacity style="display: none;" class="absolute z-50 mt-1.5 max-h-48 w-full overflow-y-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
            <template x-for="opt in gudangOptions" :key="opt.id">
              <button
                type="button"
                @click="addGudangId = opt.id; addGudangOpen = false"
                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition"
                :class="addGudangId === opt.id ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
              >
                <span x-text="opt.nama"></span>
                <svg x-show="addGudangId === opt.id" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
            </template>
          </div>
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Zona *</label>
          <input type="text" name="zona" value="{{ old('zona') }}" placeholder="Zona Kering / Dingin / Karantina" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode Rak *</label>
          <input type="text" name="kode_rak" value="{{ old('kode_rak') }}" placeholder="A-01-01" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kapasitas (Unit) *</label>
          <input type="number" name="kapasitas" value="{{ old('kapasitas', 100) }}" min="1" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
          <button type="button" @click="addModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
          <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Rak</button>
        </div>
      </form>
    </div>
  </div>
  @endif

  <!-- ===================== MODAL EDIT ===================== -->
  <div x-show="editModal" x-transition.opacity.duration.200ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @click.outside="editModal = false" x-show="editModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-5 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-lg font-bold text-gray-900 dark:text-white">Edit Lokasi Rak</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui detail rak <span class="font-mono font-semibold text-gray-700 dark:text-gray-200" x-text="editKode"></span>.</p>
        </div>
        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
      </div>

      <form :action="editActionUrl" method="POST" @submit="if (!editGudangId) { $event.preventDefault(); editGudangOpen = true; }" class="space-y-4">
        @csrf @method('PUT')
        <!-- Custom Dropdown Gudang -->
        <div class="relative" @click.outside="editGudangOpen = false">
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Gudang *</label>
          <input type="hidden" name="gudang_id" :value="editGudangId">
          <button
            type="button"
            @click="editGudangOpen = !editGudangOpen"
            class="flex h-11 w-full items-center justify-between rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 text-sm text-gray-800 outline-none transition focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
          >
            <span class="truncate" x-text="getGudangLabel(editGudangId)"></span>
            <svg class="size-4 text-gray-400 transition-transform" :class="{ 'rotate-180': editGudangOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
          </button>
          <div x-show="editGudangOpen" x-transition.opacity style="display: none;" class="absolute z-50 mt-1.5 max-h-48 w-full overflow-y-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
            <template x-for="opt in gudangOptions" :key="opt.id">
              <button
                type="button"
                @click="editGudangId = opt.id; editGudangOpen = false"
                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition"
                :class="editGudangId === opt.id ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
              >
                <span x-text="opt.nama"></span>
                <svg x-show="editGudangId === opt.id" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
            </template>
          </div>
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Zona *</label>
          <input type="text" name="zona" x-model="editZona" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode Rak *</label>
          <input type="text" name="kode_rak" x-model="editKode" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kapasitas *</label>
          <input type="number" name="kapasitas" x-model="editKapasitas" min="1" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>

        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-gray-200/80 bg-gray-50/60 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/50">
          <div>
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Kunci Rak</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Aktifkan saat rak sedang menjalani audit fisik.</p>
          </div>
          <div class="relative">
            <input type="checkbox" name="status_terkunci" value="1" x-model="editTerkunci" class="peer sr-only" />
            <div class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-rose-600 dark:bg-gray-700"></div>
            <div class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow-xs transition peer-checked:translate-x-5"></div>
          </div>
        </label>

        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
          <button type="button" @click="editModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
          <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================== MODAL KONFIRMASI HAPUS ===================== -->
  <div x-show="deleteModal" x-transition.opacity.duration.200ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @click.outside="deleteModal = false" x-show="deleteModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
      </div>
      <h3 class="text-base font-bold text-gray-900 dark:text-white">Hapus Lokasi Rak?</h3>
      <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
        Rak <strong class="font-mono text-gray-800 dark:text-gray-200" x-text="deleteName"></strong> akan dihapus permanen.
      </p>
      <p x-show="deleteTerisi > 0" class="mt-2 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
        Perhatian: rak ini masih berisi <span x-text="deleteTerisi.toLocaleString('id-ID')"></span> unit barang.
      </p>
      <form :action="deleteUrl" method="POST" class="mt-6 flex gap-2.5">
        @csrf
        @method('DELETE')
        <button type="button" @click="deleteModal = false" class="flex-1 rounded-xl border border-gray-200 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Batal</button>
        <button type="submit" class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700">Ya, Hapus</button>
      </form>
    </div>
  </div>

</div>
@endsection