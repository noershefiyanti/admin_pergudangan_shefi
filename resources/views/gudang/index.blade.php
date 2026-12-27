@extends('layouts.app')

@section('title', 'Data Gudang - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canCreateGudang  = $user?->can('create', \App\Models\Gudang::class) ?? false;
  $canViewLokasiRak = $user?->can('viewAny', \App\Models\LokasiRak::class) ?? false;

  $updateUrlTemplate = route('gudang.update', ['gudang' => '__ID__']);

  $sourceGudang = method_exists($gudang, 'getCollection') ? $gudang->getCollection() : $gudang;
  $gudangArray = $sourceGudang->map(function ($row) use ($user) {
    return [
      'id' => $row->id,
      'kode_gudang' => $row->kode_gudang,
      'nama_gudang' => $row->nama_gudang,
      'alamat' => $row->alamat ?? '',
      'lokasi_rak_count' => (int) ($row->lokasi_rak_count ?? 0),
      'can_update' => $user?->can('update', $row) ?? false,
      'can_delete' => $user?->can('delete', $row) ?? false,
      'delete_url' => route('gudang.destroy', $row->id),
    ];
  })->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($gudangArray) }},
      searchKeys: ['kode_gudang', 'nama_gudang', 'alamat'],
      defaultSort: 'nama_gudang',
      perPage: 10
    }),

    updateUrlTemplate: @js($updateUrlTemplate),

    // Modal States
    addModal: false,
    editModal: false,
    deleteModal: false,

    // Toast
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    // Edit Form State
    editId: null,
    editKode: '',
    editNama: '',
    editAlamat: '',

    // Delete State
    deleteUrl: '',
    deleteName: '',
    deleteCount: 0,

    get totalRak() {
      return this.rows.reduce((sum, item) => sum + (item.lokasi_rak_count || 0), 0);
    },

    get gudangTanpaRak() {
      return this.rows.filter(item => item.lokasi_rak_count === 0).length;
    },

    get editActionUrl() {
      if (!this.editId) return '#';
      return this.updateUrlTemplate.replace('__ID__', String(this.editId));
    },

    openEdit(item) {
      if (!item || !item.can_update) return;
      this.editId = item.id;
      this.editKode = item.kode_gudang;
      this.editNama = item.nama_gudang;
      this.editAlamat = item.alamat || '';
      this.editModal = true;
    },

    openDelete(item) {
      if (!item || !item.can_delete) return;
      this.deleteUrl = item.delete_url;
      this.deleteName = item.nama_gudang;
      this.deleteCount = item.lokasi_rak_count;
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
      <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Gudang &amp; Lokasi Rak</h1>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola daftar gudang utama dan cabang beserta kapasitas rak.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      @if($canViewLokasiRak)
        <a href="{{ route('lokasi-rak.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
          Kelola Lokasi Rak
          <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
        </a>
      @endif

      @if($canCreateGudang)
        <button
          type="button"
          @click="addModal = true"
          class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.98]"
        >
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
          Tambah Gudang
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
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Gudang</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="rows.length.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 0 0 1 13.5 18v-2.25Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Lokasi Rak</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="totalRak.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Gudang Belum Ada Rak</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="gudangTanpaRak.toLocaleString('id-ID')"></p>
      </div>
    </div>
  </div>

  <!-- ===================== COMPONENT DATATABLE ===================== -->
  <x-datatable
    search-placeholder="Cari kode, nama, atau alamat gudang..."
    empty-title="Belum ada data gudang"
    empty-subtitle="Mulai tambahkan gudang utama atau cabang untuk mengatur lokasi rak."
    empty-action="addModal = true"
    empty-action-label="+ Tambah Gudang Pertama"
    :columns="[
      ['label' => 'Gudang & Kode', 'sort' => 'nama_gudang'],
      ['label' => 'Alamat', 'sort' => 'alamat'],
      ['label' => 'Jumlah Rak', 'sort' => 'lokasi_rak_count', 'align' => 'center'],
      ['label' => 'Aksi', 'align' => 'right'],
    ]"
  >
    <template x-for="item in paginatedRows" :key="item.id">
      <tr class="group transition-colors duration-150 hover:bg-blue-50/40 dark:hover:bg-gray-800/40">

        <!-- Kolom 1: Avatar Inisial + Nama + Kode -->
        <td class="px-5 py-3.5">
          <div class="flex items-center gap-3.5">
            <div
              class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-xs font-bold uppercase text-blue-600 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30"
              x-text="item.nama_gudang.substring(0, 2)"
            ></div>
            <div class="min-w-0">
              <p class="truncate font-semibold text-gray-900 dark:text-white" x-text="item.nama_gudang"></p>
              <p class="mt-0.5 font-mono text-xs font-medium text-gray-500 dark:text-gray-400" x-text="item.kode_gudang"></p>
            </div>
          </div>
        </td>

        <!-- Kolom 2: Alamat -->
        <td class="px-5 py-3.5">
          <p class="max-w-xs truncate text-xs text-gray-600 dark:text-gray-300" x-text="item.alamat || 'Alamat belum diisi'"></p>
        </td>

        <!-- Kolom 3: Jumlah Rak -->
        <td class="px-5 py-3.5 text-center">
          <span
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset tabular-nums"
            :class="item.lokasi_rak_count > 0
              ? 'bg-emerald-50/80 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/30'
              : 'bg-gray-100/80 text-gray-600 ring-gray-200/80 dark:bg-gray-800 dark:text-gray-400 dark:ring-gray-700'"
          >
            <span class="size-1.5 rounded-full" :class="item.lokasi_rak_count > 0 ? 'bg-emerald-500' : 'bg-gray-400'"></span>
            <span x-text="item.lokasi_rak_count + ' Rak'"></span>
          </span>
        </td>

        <!-- Kolom 4: Tombol Aksi Ikon Minimalis -->
        <td class="px-5 py-3.5 text-right">
          <div class="inline-flex items-center justify-end gap-1">
            <template x-if="item.can_update">
              <button
                type="button"
                @click="openEdit(item)"
                title="Edit gudang"
                class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-600 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/15 dark:hover:text-amber-400"
              >
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
              </button>
            </template>

            <template x-if="item.can_delete">
              <button
                type="button"
                @click="openDelete(item)"
                title="Hapus gudang"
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
  @if($canCreateGudang)
  <div x-show="addModal" x-transition.opacity.duration.200ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @click.outside="addModal = false" x-show="addModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-5 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-lg font-bold text-gray-900 dark:text-white">Tambah Gudang Baru</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">Isi kode, nama, dan alamat gudang.</p>
        </div>
        <button type="button" @click="addModal = false" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
      </div>

      <form action="{{ route('gudang.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode Gudang *</label>
          <input type="text" name="kode_gudang" value="{{ old('kode_gudang') }}" placeholder="GDG-01" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Gudang *</label>
          <input type="text" name="nama_gudang" value="{{ old('nama_gudang') }}" placeholder="Gudang Utama Pusat" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Alamat</label>
          <textarea name="alamat" rows="3" placeholder="Alamat lengkap gudang..." class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-2.5 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('alamat') }}</textarea>
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
          <button type="button" @click="addModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
          <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Gudang</button>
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
          <h3 class="text-lg font-bold text-gray-900 dark:text-white">Edit Gudang</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui detail gudang <span class="font-mono font-semibold text-gray-700 dark:text-gray-200" x-text="editKode"></span>.</p>
        </div>
        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
      </div>

      <form :action="editActionUrl" method="POST" class="space-y-4">
        @csrf @method('PUT')
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode Gudang *</label>
          <input type="text" name="kode_gudang" x-model="editKode" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Gudang *</label>
          <input type="text" name="nama_gudang" x-model="editNama" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Alamat</label>
          <textarea name="alamat" x-model="editAlamat" rows="3" class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-2.5 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
        </div>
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
      <h3 class="text-base font-bold text-gray-900 dark:text-white">Hapus Gudang?</h3>
      <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
        Gudang <strong class="text-gray-800 dark:text-gray-200" x-text="deleteName"></strong> akan dihapus permanen.
      </p>
      <p x-show="deleteCount > 0" class="mt-2 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
        Perhatian: masih ada <span x-text="deleteCount"></span> rak yang terhubung dengan gudang ini.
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