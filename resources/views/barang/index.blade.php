@extends('layouts.app')

@section('title', 'Katalog Barang - WMS Gudang')

@section('content')
@php
  $kategoriArray = $kategoriList->map(fn($k) => ['id' => (string) $k->id, 'nama' => $k->nama_kategori])->values();
  $barangArray = $barang->map(fn($item) => [
    'id' => $item->id,
    'kode_sku' => $item->kode_sku,
    'kode_batang' => $item->kode_batang ?? '',
    'nama_barang' => $item->nama_barang,
    'kategori_id' => (string) $item->kategori_id,
    'nama_kategori' => $item->kategori->nama_kategori ?? '-',
    'satuan' => $item->satuan,
    'stok_minimum' => (int) $item->stok_minimum,
    'total_stok' => (int) ($item->total_stok ?? 0),
    'metode_keluar' => $item->metode_keluar,
    'punya_kedaluwarsa' => (bool) $item->punya_kedaluwarsa,
    'delete_url' => route('barang.destroy', $item->id),
  ])->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($barangArray) }},
      searchKeys: ['kode_sku', 'nama_barang', 'kode_batang', 'nama_kategori'],
      filterKey: 'kategori_id',
      defaultSort: 'nama_barang',
      perPage: 10
    }),

    kategoriOptions: {{ Js::from($kategoriArray) }},

    // Modal States
    addModal: false,
    editModal: false,
    deleteModal: false,

    // Toast
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    // Add Form State
    addKatOpen: false,
    addKatId: '{{ old('kategori_id', '') }}',
    addMetodeOpen: false,
    addMetode: '{{ old('metode_keluar', 'FIFO') }}',

    // Edit Form State
    editId: null,
    editSku: '',
    editBarcode: '',
    editNama: '',
    editKategoriId: '',
    editKatOpen: false,
    editSatuan: '',
    editStokMin: 0,
    editMetode: 'FIFO',
    editMetodeOpen: false,
    editKedaluwarsa: false,

    // Quick Add Kategori State
    newKatName: '',
    quickAddKatLoading: false,
    quickAddKatError: '',

    // Delete State
    deleteUrl: '',
    deleteName: '',

    get jumlahMenipis() {
      return this.rows.filter(i => i.total_stok <= i.stok_minimum).length;
    },

    get jumlahFefo() {
      return this.rows.filter(i => i.metode_keluar === 'FEFO').length;
    },

    getKategoriLabel(id, fallback = '-- Pilih Kategori --') {
      const found = this.kategoriOptions.find(k => k.id === String(id));
      return found ? found.nama : fallback;
    },

    async quickAddKategori(target = 'add') {
      const nama = this.newKatName.trim();
      if (!nama) {
        this.quickAddKatError = 'Nama kategori wajib diisi.';
        return;
      }

      this.quickAddKatLoading = true;
      this.quickAddKatError = '';

      try {
        const res = await fetch('{{ route('kategori-barang.store') }}', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({ nama_kategori: nama })
        });

        const data = await res.json();

        if (!res.ok) {
          this.quickAddKatError = data.errors?.nama_kategori?.[0] || data.message || 'Gagal menambah kategori.';
          return;
        }

        // Masukkan ke opsi dropdown & langsung pilih otomatis
        this.kategoriOptions.push({ id: String(data.id), nama: data.nama });

        if (target === 'edit') {
          this.editKategoriId = String(data.id);
          this.editKatOpen = false;
        } else {
          this.addKatId = String(data.id);
          this.addKatOpen = false;
        }

        this.newKatName = '';
      } catch (e) {
        this.quickAddKatError = 'Terjadi kesalahan jaringan.';
      } finally {
        this.quickAddKatLoading = false;
      }
    },

    openEdit(item) {
      this.editId = item.id;
      this.editSku = item.kode_sku;
      this.editBarcode = item.kode_batang || '';
      this.editNama = item.nama_barang;
      this.editKategoriId = String(item.kategori_id);
      this.editSatuan = item.satuan;
      this.editStokMin = item.stok_minimum;
      this.editMetode = item.metode_keluar;
      this.editKedaluwarsa = Boolean(item.punya_kedaluwarsa);
      this.editKatOpen = false;
      this.editMetodeOpen = false;
      this.quickAddKatError = '';
      this.newKatName = '';
      this.editModal = true;
    },

    openDelete(url, name) {
      this.deleteUrl = url;
      this.deleteName = name;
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
      <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Katalog Barang</h1>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola seluruh SKU, aturan keluar (FIFO/FEFO), dan pantau stok fisik.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      <a href="{{ route('kategori-barang.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
        <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M3 12h18M3 17h12"/></svg>
        Kelola Kategori
      </a>
      <button
        type="button"
        @click="addModal = true; quickAddKatError = ''; newKatName = ''"
        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.98]"
      >
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Tambah Barang
      </button>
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
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total SKU Terdaftar</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="rows.length.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Stok Menipis</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="jumlahMenipis.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Produk FEFO</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white" x-text="jumlahFefo.toLocaleString('id-ID')"></p>
      </div>
    </div>
  </div>

  <!-- ===================== COMPONENT DATATABLE ===================== -->
  <x-datatable
    search-placeholder="Cari SKU, nama, atau barcode..."
    filter-label="Semua Kategori"
    :filter-options="$kategoriArray"
    empty-title="Belum ada data barang"
    empty-subtitle="Mulai tambahkan SKU pertama kamu untuk mengelola stok gudang."
    empty-action="addModal = true"
    empty-action-label="+ Tambah Barang Pertama"
    :columns="[
      ['label' => 'Barang & SKU', 'sort' => 'nama_barang'],
      ['label' => 'Kategori', 'sort' => 'nama_kategori'],
      ['label' => 'Metode', 'sort' => 'metode_keluar', 'align' => 'center'],
      ['label' => 'Ketersediaan Stok', 'sort' => 'total_stok'],
      ['label' => 'Aksi', 'align' => 'right'],
    ]"
  >
    <template x-for="item in paginatedRows" :key="item.id">
      <tr class="group transition-colors duration-150 hover:bg-blue-50/40 dark:hover:bg-gray-800/40">

        <!-- Kolom 1: Avatar Inisial + Nama + SKU Badge -->
        <td class="px-5 py-3.5">
          <div class="flex items-center gap-3.5">
            <div
              class="flex size-10 shrink-0 items-center justify-center rounded-xl text-xs font-bold uppercase ring-1 ring-inset"
              :class="item.metode_keluar === 'FEFO'
                ? 'bg-purple-50 text-purple-600 ring-purple-200/70 dark:bg-purple-500/15 dark:text-purple-400 dark:ring-purple-500/30'
                : 'bg-blue-50 text-blue-600 ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30'"
              x-text="item.nama_barang.substring(0, 2)"
            ></div>
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <p class="truncate font-semibold text-gray-900 dark:text-white" x-text="item.nama_barang"></p>
                <span
                  x-show="item.punya_kedaluwarsa"
                  class="inline-flex shrink-0 items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-amber-200/70 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/30"
                >
                  <span class="size-1.5 rounded-full bg-amber-500"></span> Exp
                </span>
              </div>
              <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-gray-400">
                <span class="font-mono font-medium text-gray-600 dark:text-gray-300" x-text="item.kode_sku"></span>
                <span>•</span>
                <span x-text="item.kode_batang || 'Tanpa barcode'"></span>
                <span>•</span>
                <span x-text="item.satuan"></span>
              </div>
            </div>
          </div>
        </td>

        <!-- Kolom 2: Kategori -->
        <td class="px-5 py-3.5">
          <span class="inline-flex items-center rounded-lg bg-gray-100/80 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300" x-text="item.nama_kategori"></span>
        </td>

        <!-- Kolom 3: Metode Keluar -->
        <td class="px-5 py-3.5 text-center">
          <span
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
            :class="item.metode_keluar === 'FEFO'
              ? 'bg-purple-50/80 text-purple-700 ring-purple-200/80 dark:bg-purple-500/15 dark:text-purple-400 dark:ring-purple-500/30'
              : 'bg-blue-50/80 text-blue-700 ring-blue-200/80 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30'"
          >
            <span class="size-1.5 rounded-full" :class="item.metode_keluar === 'FEFO' ? 'bg-purple-500' : 'bg-blue-500'"></span>
            <span x-text="item.metode_keluar"></span>
          </span>
        </td>

        <!-- Kolom 4: Stok + Progress Bar Mini -->
        <td class="px-5 py-3.5">
          <div class="w-36">
            <div class="flex items-baseline justify-between gap-2 text-xs">
              <span
                class="font-bold tabular-nums"
                :class="item.total_stok <= item.stok_minimum ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                x-text="item.total_stok.toLocaleString('id-ID') + ' ' + item.satuan"
              ></span>
              <span class="text-[11px] text-gray-400 tabular-nums" x-text="'Min ' + item.stok_minimum"></span>
            </div>
            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
              <div
                class="h-full rounded-full transition-all duration-300"
                :class="item.total_stok <= item.stok_minimum ? 'bg-rose-500' : 'bg-emerald-500'"
                :style="'width: ' + Math.min(100, item.stok_minimum > 0 ? Math.round((item.total_stok / (item.stok_minimum * 2)) * 100) : (item.total_stok > 0 ? 100 : 0)) + '%'"
              ></div>
            </div>
          </div>
        </td>

        <!-- Kolom 5: Tombol Aksi Ikon Minimalis -->
        <td class="px-5 py-3.5 text-right">
          <div class="inline-flex items-center justify-end gap-1">
            <button
              type="button"
              @click="openEdit(item)"
              title="Edit barang"
              class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-600 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/15 dark:hover:text-amber-400"
            >
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
            </button>
            <button
              type="button"
              @click="openDelete(item.delete_url, item.nama_barang)"
              title="Hapus barang"
              class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
            >
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
            </button>
          </div>
        </td>
      </tr>
    </template>
  </x-datatable>

  <!-- ===================== MODAL TAMBAH ===================== -->
  <div x-show="addModal" x-transition.opacity.duration.200ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @click.outside="addModal = false" x-show="addModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="w-full max-w-xl rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-5 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-lg font-bold text-gray-900 dark:text-white">Tambah Barang Baru</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">Isi informasi dasar SKU dan aturan pengeluaran.</p>
        </div>
        <button type="button" @click="addModal = false" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
      </div>

      <form action="{{ route('barang.store') }}" method="POST" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode SKU *</label>
            <input type="text" name="kode_sku" value="{{ old('kode_sku') }}" placeholder="SKU-001" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode Batang (Barcode)</label>
            <input type="text" name="kode_batang" value="{{ old('kode_batang') }}" placeholder="899..." class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Barang *</label>
          <input type="text" name="nama_barang" value="{{ old('nama_barang') }}" placeholder="Contoh: Beras Premium 5kg" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <!-- Dropdown Kategori + Quick Add Inline -->
          <div class="relative" @click.outside="addKatOpen = false">
            <div class="mb-1.5 flex items-center justify-between">
              <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Kategori *</label>
              <a href="{{ route('kategori-barang.index') }}" target="_blank" class="text-[11px] font-medium text-blue-600 hover:underline dark:text-blue-400">
                Kelola Kategori
              </a>
            </div>
            <input type="hidden" name="kategori_id" :value="addKatId" required>
            <button
              type="button"
              @click="addKatOpen = !addKatOpen; quickAddKatError = ''"
              class="flex h-11 w-full items-center justify-between rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 text-sm outline-none transition focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
              :class="addKatId ? 'text-gray-800 dark:text-white' : 'text-gray-400'"
            >
              <span class="truncate" x-text="getKategoriLabel(addKatId)"></span>
              <svg class="size-4 text-gray-400 transition-transform" :class="{ 'rotate-180': addKatOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
            </button>

            <div
              x-show="addKatOpen"
              x-transition.opacity
              style="display: none;"
              class="absolute z-50 mt-1.5 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900"
            >
              <div class="max-h-44 overflow-y-auto p-1.5">
                <template x-for="opt in kategoriOptions" :key="opt.id">
                  <button
                    type="button"
                    @click="addKatId = opt.id; addKatOpen = false"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition"
                    :class="addKatId === opt.id ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                  >
                    <span x-text="opt.nama"></span>
                    <svg x-show="addKatId === opt.id" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                  </button>
                </template>

                <div x-show="kategoriOptions.length === 0" class="px-3 py-4 text-center">
                  <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Belum ada kategori terdaftar</p>
                  <p class="mt-0.5 text-[11px] text-gray-400">Tambahkan langsung di bawah ini.</p>
                </div>
              </div>

              <div class="border-t border-gray-100 bg-gray-50/70 p-2 dark:border-gray-800 dark:bg-gray-800/50">
                <div class="flex items-center gap-1.5">
                  <input
                    type="text"
                    x-model="newKatName"
                    @keydown.enter.prevent="quickAddKategori('add')"
                    placeholder="Kategori baru..."
                    class="h-8 flex-1 rounded-lg border border-gray-200 bg-white px-2.5 text-xs text-gray-800 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                  />
                  <button
                    type="button"
                    @click="quickAddKategori('add')"
                    :disabled="quickAddKatLoading"
                    class="inline-flex h-8 shrink-0 items-center justify-center rounded-lg bg-blue-600 px-2.5 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                  >
                    <span x-show="!quickAddKatLoading">+ Tambah</span>
                    <span x-show="quickAddKatLoading">...</span>
                  </button>
                </div>
                <p x-show="quickAddKatError" x-text="quickAddKatError" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400"></p>
              </div>
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Satuan *</label>
            <input type="text" name="satuan" value="{{ old('satuan') }}" placeholder="Pcs / Dus / Karung" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Stok Minimum *</label>
            <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 0) }}" min="0" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>

          <div class="relative" @click.outside="addMetodeOpen = false">
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Metode Keluar *</label>
            <input type="hidden" name="metode_keluar" :value="addMetode">
            <button type="button" @click="addMetodeOpen = !addMetodeOpen" class="flex h-11 w-full items-center justify-between rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white">
              <span x-text="addMetode === 'FIFO' ? 'FIFO (First In First Out)' : 'FEFO (First Expired First Out)'"></span>
              <svg class="size-4 text-gray-400 transition-transform" :class="{ 'rotate-180': addMetodeOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
            </button>
            <div x-show="addMetodeOpen" x-transition.opacity style="display: none;" class="absolute z-40 mt-1.5 w-full rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
              <button type="button" @click="addMetode = 'FIFO'; addMetodeOpen = false" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm" :class="addMetode === 'FIFO' ? 'bg-blue-50 font-semibold text-blue-600' : 'text-gray-700 hover:bg-gray-100'">
                <span>FIFO (First In First Out)</span>
                <svg x-show="addMetode === 'FIFO'" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
              <button type="button" @click="addMetode = 'FEFO'; addMetodeOpen = false" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm" :class="addMetode === 'FEFO' ? 'bg-purple-50 font-semibold text-purple-600' : 'text-gray-700 hover:bg-gray-100'">
                <span>FEFO (First Expired First Out)</span>
                <svg x-show="addMetode === 'FEFO'" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
            </div>
          </div>
        </div>

        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-gray-200/80 bg-gray-50/60 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/50">
          <div>
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Punya Tanggal Kedaluwarsa</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Aktifkan jika barang wajib dicatat tanggal expired-nya.</p>
          </div>
          <div class="relative">
            <input type="checkbox" name="punya_kedaluwarsa" value="1" class="peer sr-only" />
            <div class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-blue-600 dark:bg-gray-700"></div>
            <div class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow-xs transition peer-checked:translate-x-5"></div>
          </div>
        </label>

        <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
          <button type="button" @click="addModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
          <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Barang</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================== MODAL EDIT ===================== -->
  <div x-show="editModal" x-transition.opacity.duration.200ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @click.outside="editModal = false" x-show="editModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="w-full max-w-xl rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-5 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="text-lg font-bold text-gray-900 dark:text-white">Edit Barang</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui detail SKU <span class="font-mono font-semibold text-gray-700 dark:text-gray-200" x-text="editSku"></span>.</p>
        </div>
        <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800">✕</button>
      </div>

      <form :action="'/barang/' + editId" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode SKU *</label>
            <input type="text" name="kode_sku" x-model="editSku" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kode Batang (Barcode)</label>
            <input type="text" name="kode_batang" x-model="editBarcode" class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Barang *</label>
          <input type="text" name="nama_barang" x-model="editNama" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <!-- Dropdown Kategori + Quick Add Inline -->
          <div class="relative" @click.outside="editKatOpen = false">
            <div class="mb-1.5 flex items-center justify-between">
              <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Kategori *</label>
              <a href="{{ route('kategori-barang.index') }}" target="_blank" class="text-[11px] font-medium text-blue-600 hover:underline dark:text-blue-400">
                Kelola Kategori
              </a>
            </div>
            <input type="hidden" name="kategori_id" :value="editKategoriId" required>
            <button
              type="button"
              @click="editKatOpen = !editKatOpen; quickAddKatError = ''"
              class="flex h-11 w-full items-center justify-between rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 text-sm text-gray-800 outline-none transition focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            >
              <span class="truncate" x-text="getKategoriLabel(editKategoriId)"></span>
              <svg class="size-4 text-gray-400 transition-transform" :class="{ 'rotate-180': editKatOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
            </button>

            <div
              x-show="editKatOpen"
              x-transition.opacity
              style="display: none;"
              class="absolute z-50 mt-1.5 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900"
            >
              <div class="max-h-44 overflow-y-auto p-1.5">
                <template x-for="opt in kategoriOptions" :key="opt.id">
                  <button
                    type="button"
                    @click="editKategoriId = opt.id; editKatOpen = false"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition"
                    :class="editKategoriId === opt.id ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                  >
                    <span x-text="opt.nama"></span>
                    <svg x-show="editKategoriId === opt.id" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                  </button>
                </template>

                <div x-show="kategoriOptions.length === 0" class="px-3 py-4 text-center">
                  <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Belum ada kategori terdaftar</p>
                  <p class="mt-0.5 text-[11px] text-gray-400">Tambahkan langsung di bawah ini.</p>
                </div>
              </div>

              <div class="border-t border-gray-100 bg-gray-50/70 p-2 dark:border-gray-800 dark:bg-gray-800/50">
                <div class="flex items-center gap-1.5">
                  <input
                    type="text"
                    x-model="newKatName"
                    @keydown.enter.prevent="quickAddKategori('edit')"
                    placeholder="Kategori baru..."
                    class="h-8 flex-1 rounded-lg border border-gray-200 bg-white px-2.5 text-xs text-gray-800 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                  />
                  <button
                    type="button"
                    @click="quickAddKategori('edit')"
                    :disabled="quickAddKatLoading"
                    class="inline-flex h-8 shrink-0 items-center justify-center rounded-lg bg-blue-600 px-2.5 text-xs font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                  >
                    <span x-show="!quickAddKatLoading">+ Tambah</span>
                    <span x-show="quickAddKatLoading">...</span>
                  </button>
                </div>
                <p x-show="quickAddKatError" x-text="quickAddKatError" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400"></p>
              </div>
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Satuan *</label>
            <input type="text" name="satuan" x-model="editSatuan" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Stok Minimum *</label>
            <input type="number" name="stok_minimum" x-model="editStokMin" min="0" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
          </div>

          <div class="relative" @click.outside="editMetodeOpen = false">
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Metode Keluar *</label>
            <input type="hidden" name="metode_keluar" :value="editMetode">
            <button type="button" @click="editMetodeOpen = !editMetodeOpen" class="flex h-11 w-full items-center justify-between rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 text-sm text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white">
              <span x-text="editMetode === 'FIFO' ? 'FIFO (First In First Out)' : 'FEFO (First Expired First Out)'"></span>
              <svg class="size-4 text-gray-400 transition-transform" :class="{ 'rotate-180': editMetodeOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
            </button>
            <div x-show="editMetodeOpen" x-transition.opacity style="display: none;" class="absolute z-40 mt-1.5 w-full rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
              <button type="button" @click="editMetode = 'FIFO'; editMetodeOpen = false" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm" :class="editMetode === 'FIFO' ? 'bg-blue-50 font-semibold text-blue-600' : 'text-gray-700 hover:bg-gray-100'">
                <span>FIFO (First In First Out)</span>
                <svg x-show="editMetode === 'FIFO'" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
              <button type="button" @click="editMetode = 'FEFO'; editMetodeOpen = false" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm" :class="editMetode === 'FEFO' ? 'bg-purple-50 font-semibold text-purple-600' : 'text-gray-700 hover:bg-gray-100'">
                <span>FEFO (First Expired First Out)</span>
                <svg x-show="editMetode === 'FEFO'" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
            </div>
          </div>
        </div>

        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-gray-200/80 bg-gray-50/60 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/50">
          <div>
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Punya Tanggal Kedaluwarsa</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Aktifkan jika barang wajib dicatat tanggal expired-nya.</p>
          </div>
          <div class="relative">
            <input type="checkbox" name="punya_kedaluwarsa" value="1" x-model="editKedaluwarsa" class="peer sr-only" />
            <div class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-blue-600 dark:bg-gray-700"></div>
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
      <h3 class="text-base font-bold text-gray-900 dark:text-white">Hapus Barang?</h3>
      <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
        Barang <strong class="text-gray-800 dark:text-gray-200" x-text="deleteName"></strong> akan dihapus permanen.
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