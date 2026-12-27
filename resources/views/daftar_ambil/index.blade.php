@extends('layouts.app')

@section('title', 'Daftar Ambil Barang (Picking) - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canKonfirmasiPick = $user?->can('konfirmasi', \App\Models\DaftarAmbilBarang::class) ?? false;
  $canSelesaikanSo   = $user?->can('selesaikanSo', \App\Models\DaftarAmbilBarang::class) ?? false;

  $soList = collect($soSiapAmbil ?? []);
  $selesaikanSoTemplate = route('daftar-ambil.selesaikan-so', ['pesananPenjualan' => '__ID__']);
  $defaultSoId = $soList->first()?->id;

  $statusOptions = [
    ['id' => 'MENUNGGU', 'nama' => 'Menunggu'],
    ['id' => 'SELESAI', 'nama' => 'Selesai'],
  ];

  $pickArray = collect($daftarAmbil ?? [])->map(function ($row) use ($user) {
    $harus = (int) ($row->jumlah_harus_diambil ?? 0);
    $sudah = (int) ($row->jumlah_sudah_diambil ?? 0);
    $sisa = max(0, $harus - $sudah);
    $rakTerkunci = (bool) ($row->stokPersediaan->lokasiRak->status_terkunci ?? false);
    $status = strtoupper((string) ($row->status ?? 'MENUNGGU'));

    return [
      'id' => $row->id,
      'nomor_so' => $row->pesananPenjualan->nomor_so ?? '-',
      'pelanggan' => $row->pesananPenjualan->pelanggan->nama_pelanggan ?? '-',
      'status_so' => $row->pesananPenjualan->status ?? '-',
      'kode_sku' => $row->stokPersediaan->barang->kode_sku ?? '-',
      'nama_barang' => $row->stokPersediaan->barang->nama_barang ?? '-',
      'satuan' => $row->stokPersediaan->barang->satuan ?? 'Pcs',
      'kode_rak' => $row->stokPersediaan->lokasiRak->kode_rak ?? '-',
      'gudang' => $row->stokPersediaan->lokasiRak->gudang->nama_gudang ?? '-',
      'rak_terkunci' => $rakTerkunci,
      'nomor_kelompok' => $row->stokPersediaan->nomor_kelompok ?? '-',
      'kedaluwarsa' => !empty($row->stokPersediaan->tanggal_kedaluwarsa)
        ? \Illuminate\Support\Carbon::parse($row->stokPersediaan->tanggal_kedaluwarsa)->format('d M Y')
        : '-',
      'jumlah_harus_diambil' => $harus,
      'jumlah_sudah_diambil' => $sudah,
      'sisa' => $sisa,
      'operator' => $row->operator->nama_lengkap ?? '-',
      'status' => $status,
      'can_konfirmasi' => ($user?->can('konfirmasi', $row) ?? false) && $status === 'MENUNGGU' && !$rakTerkunci && $sisa > 0,
      'konfirmasi_url' => route('daftar-ambil.konfirmasi', $row->id),
    ];
  })->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($pickArray) }},
      searchKeys: ['nomor_so', 'pelanggan', 'kode_sku', 'nama_barang', 'kode_rak', 'nomor_kelompok'],
      filterKey: 'status',
      defaultSort: 'nomor_so',
      defaultDir: 'desc',
      perPage: 10
    }),

    selectedSoId: @js($defaultSoId ? (string) $defaultSoId : ''),
    selesaikanSoTemplate: @js($selesaikanSoTemplate),

    pickModal: false,
    activeItem: null,
    qtyAmbil: 1,
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    get selesaikanSoAction() {
      if (!this.selectedSoId) return '#';
      return this.selesaikanSoTemplate.replace('__ID__', String(this.selectedSoId));
    },

    get countMenunggu() { return this.rows.filter(r => r.status === 'MENUNGGU').length; },
    get countSelesai() { return this.rows.filter(r => r.status === 'SELESAI').length; },
    get totalSisaQty() { return this.rows.filter(r => r.status === 'MENUNGGU').reduce((s, r) => s + (r.sisa || 0), 0); },
    get totalDiambilQty() { return this.rows.reduce((s, r) => s + (r.jumlah_sudah_diambil || 0), 0); },

    progressPct(item) {
      if (!item || !item.jumlah_harus_diambil) return 0;
      return Math.min(100, Math.round((item.jumlah_sudah_diambil / item.jumlah_harus_diambil) * 100));
    },

    openPick(item) {
      if (!item || !item.can_konfirmasi) return;
      this.activeItem = item;
      this.qtyAmbil = Math.max(1, Number(item.sisa || 1));
      this.pickModal = true;
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="pickModal = false"
  class="space-y-6"
>
  @if(session('success') || session('error'))
  <div
    x-show="toastShow"
    x-transition
    style="display: none;"
    class="fixed top-5 right-5 z-[9999] flex max-w-sm items-center gap-3 rounded-2xl border px-4 py-3.5 text-xs font-semibold shadow-xl backdrop-blur-md {{ session('success') ? 'border-emerald-200 bg-white/95 text-emerald-700 dark:border-emerald-500/30 dark:bg-gray-900/95 dark:text-emerald-400' : 'border-rose-200 bg-white/95 text-rose-700 dark:border-rose-500/30 dark:bg-gray-900/95 dark:text-rose-400' }}"
  >
    <span class="flex size-6 shrink-0 items-center justify-center rounded-full {{ session('success') ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15' : 'bg-rose-100 text-rose-600 dark:bg-rose-500/15' }}">
      {{ session('success') ? '✓' : '!' }}
    </span>
    <span class="flex-1">{{ session('success') ?? session('error') }}</span>
    <button type="button" @click="toastShow = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">✕</button>
  </div>
  @endif

  <!-- Header -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <div class="flex items-center gap-2.5">
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Daftar Ambil Barang</h1>
        <span class="hidden items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200/80 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/30 sm:inline-flex">
          <span class="size-1.5 rounded-full bg-indigo-500"></span>
          Picking
        </span>
      </div>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        Konfirmasi pengambilan barang per rak &amp; batch sesuai alokasi FIFO/FEFO.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      @if($canSelesaikanSo && $soList->isNotEmpty())
      <form :action="selesaikanSoAction" method="POST" class="flex items-center gap-2">
        @csrf
        <select
          x-model="selectedSoId"
          class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 shadow-2xs outline-none focus:border-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
        >
          @foreach($soList as $so)
            <option value="{{ $so->id }}">{{ $so->nomor_so }} — {{ $so->pelanggan->nama_pelanggan ?? '-' }}</option>
          @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-emerald-700">
          Selesaikan 1 SO
        </button>
      </form>
      @endif

      <a
        href="{{ route('pesanan-penjualan.index') }}"
        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
      >
        Daftar SO →
      </a>
    </div>
  </div>

  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-bold">Periksa kembali input konfirmasi:</p>
    <ul class="list-disc space-y-0.5 pl-4">
      @foreach($errors->all() as $e)
        <li>{{ $e }}</li>
      @endforeach
    </ul>
  </div>
  @endif

  <!-- 4 Kartu KPI -->
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Tugas Menunggu</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">⏳</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-amber-600 tabular-nums" x-text="countMenunggu"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Perlu konfirmasi rak</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Tugas Selesai</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/70">✓</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-emerald-600 tabular-nums" x-text="countSelesai"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Siap dikemas / kirim</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-blue-600"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Sisa Harus Diambil</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-200/70">📥</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-indigo-600 tabular-nums" x-text="totalSisaQty.toLocaleString('id-ID')"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Total unit tersisa</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-slate-700 to-gray-900"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Sudah Diambil</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-200">∑</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-gray-900 tabular-nums dark:text-white" x-text="totalDiambilQty.toLocaleString('id-ID')"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Akumulasi picking</p>
    </div>
  </div>

  <!-- Datatable -->
  <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900">
    <x-datatable
      search-placeholder="Cari nomor SO, pelanggan, SKU, barang, rak, atau batch..."
      filter-label="Semua Status"
      :filter-options="$statusOptions"
      empty-title="Belum ada tugas ambil barang"
      empty-subtitle="Klik Proses Ambil pada halaman Pesanan Penjualan (SO)."
      :columns="[
        ['label' => 'SO & Pelanggan', 'sort' => 'nomor_so'],
        ['label' => 'Barang & Batch', 'sort' => 'nama_barang'],
        ['label' => 'Rak / EXP', 'sort' => 'kode_rak'],
        ['label' => 'Progress Ambil', 'sort' => 'jumlah_sudah_diambil', 'align' => 'center'],
        ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
        ['label' => 'Aksi', 'align' => 'right'],
      ]"
    >
      <template x-for="item in paginatedRows" :key="item.id">
        <tr class="transition-colors hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
          <td class="px-5 py-3.5">
            <p class="font-mono text-xs font-extrabold text-blue-600 dark:text-blue-400" x-text="item.nomor_so"></p>
            <p class="mt-0.5 text-xs font-semibold text-gray-800 dark:text-gray-200" x-text="item.pelanggan"></p>
          </td>
          <td class="px-5 py-3.5">
            <p class="text-sm font-bold text-gray-900 dark:text-white" x-text="item.nama_barang"></p>
            <p class="mt-0.5 font-mono text-[11px] text-gray-400" x-text="item.kode_sku + ' • ' + item.nomor_kelompok"></p>
          </td>
          <td class="px-5 py-3.5">
            <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2 py-0.5 font-mono text-xs font-bold text-indigo-700 ring-1 ring-inset ring-indigo-200/70 dark:bg-indigo-500/15 dark:text-indigo-300" x-text="item.kode_rak"></span>
            <p class="mt-1 text-[11px] text-gray-400" x-text="item.gudang + ' • EXP: ' + item.kedaluwarsa"></p>
          </td>
          <td class="px-5 py-3.5 text-center">
            <p class="font-mono text-xs font-bold text-gray-800 tabular-nums dark:text-gray-200" x-text="item.jumlah_sudah_diambil + ' / ' + item.jumlah_harus_diambil + ' ' + item.satuan"></p>
            <div class="mx-auto mt-1.5 h-1.5 w-24 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
              <div
                class="h-full rounded-full transition-all"
                :class="item.status === 'SELESAI' ? 'bg-emerald-500' : 'bg-indigo-600'"
                :style="'width:' + progressPct(item) + '%'"
              ></div>
            </div>
          </td>
          <td class="px-5 py-3.5 text-center">
            <span
              class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
              :class="item.status === 'SELESAI' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-amber-50 text-amber-700 ring-amber-200/80'"
            >
              <span class="size-1.5 rounded-full" :class="item.status === 'SELESAI' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
              <span x-text="item.status"></span>
            </span>
          </td>
          <td class="px-5 py-3.5 text-right">
            <template x-if="item.can_konfirmasi">
              <button
                type="button"
                @click="openPick(item)"
                class="rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:from-blue-700 hover:to-indigo-700"
              >
                Konfirmasi Ambil
              </button>
            </template>
            <template x-if="item.status === 'MENUNGGU' && item.rak_terkunci">
              <span class="inline-flex rounded-lg bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-600 ring-1 ring-inset ring-rose-200/70">Rak Dikunci</span>
            </template>
            <template x-if="item.status === 'MENUNGGU' && !item.rak_terkunci && !item.can_konfirmasi">
              <span class="inline-flex rounded-lg bg-gray-100 px-2.5 py-1 text-[11px] font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">Hanya lihat</span>
            </template>
            <template x-if="item.status === 'SELESAI'">
              <span class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300" x-text="item.operator"></span>
            </template>
          </td>
        </tr>
      </template>
    </x-datatable>
  </div>

  <!-- Modal Konfirmasi Ambil -->
  @if($canKonfirmasiPick)
  <template x-teleport="body">
    <div
      x-show="pickModal"
      x-transition
      style="display: none;"
      @mousedown.self="pickModal = false"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 460px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800">
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Konfirmasi Pengambilan</h3>
            <p class="text-xs text-gray-500" x-text="(activeItem?.nomor_so || '') + ' • Rak ' + (activeItem?.kode_rak || '')"></p>
          </div>
          <button type="button" @click="pickModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700">✕</button>
        </div>

        <form :action="activeItem?.konfirmasi_url || '#'" method="POST" class="space-y-4 p-6">
          @csrf @method('PATCH')
          <div class="rounded-2xl border border-gray-200/80 bg-gray-50/80 p-3.5 text-xs dark:border-gray-800 dark:bg-gray-800/60">
            <p class="font-bold text-gray-900 dark:text-white" x-text="activeItem?.nama_barang"></p>
            <p class="mt-1 text-gray-500" x-text="'Batch: ' + (activeItem?.nomor_kelompok || '-') + ' • Sisa: ' + (activeItem?.sisa || 0) + ' ' + (activeItem?.satuan || '')"></p>
          </div>

          <div>
            <div class="mb-1.5 flex items-center justify-between">
              <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Jumlah Diambil *</label>
              <button
                type="button"
                @click="qtyAmbil = Math.max(1, Number(activeItem?.sisa || 1))"
                class="text-[11px] font-semibold text-blue-600 hover:underline"
              >
                Isi Sisa Penuh
              </button>
            </div>
            <input
              type="number"
              name="jumlah_ambil"
              x-model.number="qtyAmbil"
              min="1"
              :max="Math.max(1, Number(activeItem?.sisa || 1))"
              required
              class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-bold text-gray-900 tabular-nums outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            >
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="pickModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
            <button type="submit" class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-emerald-700 hover:to-teal-700">Konfirmasi</button>
          </div>
        </form>
      </div>
    </div>
  </template>
  @endif
</div>
@endsection