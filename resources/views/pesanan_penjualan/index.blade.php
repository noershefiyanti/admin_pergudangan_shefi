@extends('layouts.app')

@section('title', 'Pesanan Penjualan (SO) - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canCreateSo = $user?->can('create', \App\Models\PesananPenjualan::class) ?? false;

  $statusOptions = [
    ['id' => 'MENUNGGU', 'nama' => 'Menunggu'],
    ['id' => 'PENGAMBILAN', 'nama' => 'Pengambilan'],
    ['id' => 'DIKEMAS', 'nama' => 'Dikemas'],
    ['id' => 'DIKIRIM', 'nama' => 'Dikirim'],
    ['id' => 'DIBATALKAN', 'nama' => 'Dibatalkan'],
  ];

  $pesananCollection = collect($pesanan ?? []);
  $pelangganCollection = collect($pelangganList ?? []);
  $barangCollection = collect($barangList ?? []);
  $stokTersediaMap = collect($stokTersedia ?? []);

  $soArray = $pesananCollection->map(function ($row) use ($user) {
    $rincian = collect($row->rincian ?? []);
    $alokasi = collect($row->daftarAmbilBarang ?? []);
    $totalQty = $rincian->sum('jumlah_dipesan');
    $totalDiambil = $rincian->sum('jumlah_diambil');
    $status = strtoupper((string) ($row->status ?? 'MENUNGGU'));

    return [
      'id' => $row->id,
      'nomor_so' => $row->nomor_so,
      'pelanggan_nama' => $row->pelanggan->nama_pelanggan ?? '-',
      'pelanggan_kode' => $row->pelanggan->kode_pelanggan ?? '',
      'tanggal_pesan' => $row->tanggal_pesan ? \Illuminate\Support\Carbon::parse($row->tanggal_pesan)->format('d M Y') : '-',
      'status' => $status,
      'pembuat' => $row->pembuat->nama_lengkap ?? '-',
      'nomor_surat_jalan' => $row->suratJalan->nomor_surat_jalan ?? null,
      'total_item' => $rincian->count(),
      'total_qty' => (int) $totalQty,
      'total_diambil' => (int) $totalDiambil,
      'can_proses_ambil' => $status === 'MENUNGGU' && ($user?->can('prosesAmbil', $row) ?? ($user?->can('update', $row) ?? false)),
      'can_batalkan' => !in_array($status, ['DIKIRIM', 'DIBATALKAN'], true) && ($user?->can('batalkan', $row) ?? ($user?->can('update', $row) ?? false)),
      'proses_ambil_url' => route('pesanan-penjualan.proses-ambil', $row->id),
      'batalkan_url' => route('pesanan-penjualan.batalkan', $row->id),
      'delete_url' => route('pesanan-penjualan.destroy', $row->id),
      'rincian' => $rincian->map(fn($r) => [
        'kode_sku' => $r->barang->kode_sku ?? '-',
        'nama_barang' => $r->barang->nama_barang ?? '-',
        'satuan' => $r->barang->satuan ?? 'Pcs',
        'metode_keluar' => $r->barang->metode_keluar ?? 'FIFO',
        'jumlah_dipesan' => (int) ($r->jumlah_dipesan ?? 0),
        'jumlah_diambil' => (int) ($r->jumlah_diambil ?? 0),
      ])->values(),
      'alokasi' => $alokasi->map(fn($d) => [
        'kode_rak' => $d->stokPersediaan->lokasiRak->kode_rak ?? '-',
        'nomor_kelompok' => $d->stokPersediaan->nomor_kelompok ?? '-',
        'nama_barang' => $d->stokPersediaan->barang->nama_barang ?? '-',
        'jumlah_harus_diambil' => (int) ($d->jumlah_harus_diambil ?? 0),
        'jumlah_sudah_diambil' => (int) ($d->jumlah_sudah_diambil ?? 0),
        'status' => $d->status,
      ])->values(),
    ];
  })->values();

  $pelangganOptions = $pelangganCollection->map(fn($p) => [
    'id' => (string) $p->id,
    'label' => ($p->kode_pelanggan ?? '-') . ' - ' . ($p->nama_pelanggan ?? '-'),
    'sub' => $p->telepon ?? '',
  ])->values();

  $barangOptions = $barangCollection->map(function ($b) use ($stokTersediaMap) {
    $avail = (int) ($stokTersediaMap->get($b->id, 0));
    $satuan = $b->satuan ?? 'Pcs';
    $metode = $b->metode_keluar ?? 'FIFO';

    return [
      'id' => (string) $b->id,
      'label' => ($b->kode_sku ?? '-') . ' - ' . ($b->nama_barang ?? '-'),
      'sub' => 'Tersedia: ' . $avail . ' ' . $satuan . ' (' . $metode . ')',
    ];
  })->values();

  $defaultBarangId = (string) ($barangCollection->first()->id ?? '');
  $defaultDate = now()->format('Y-m-d');
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($soArray) }},
      searchKeys: ['nomor_so', 'pelanggan_nama', 'pelanggan_kode', 'nomor_surat_jalan'],
      filterKey: 'status',
      defaultSort: 'nomor_so',
      defaultDir: 'desc',
      perPage: 10
    }),

    barangOptions: {{ Js::from($barangOptions) }},
    defaultBarangId: @js($defaultBarangId),
    defaultDate: @js($defaultDate),

    addModal: false,
    detailModal: false,
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    pelangganId: @js((string) old('pelanggan_id', '')),
    tanggalPesan: @js((string) old('tanggal_pesan', $defaultDate)),
    formItems: [
      { _uid: 1, barang_id: @js($defaultBarangId), jumlah_dipesan: 1 }
    ],
    detailData: null,

    get countMenunggu() { return this.rows.filter(r => r.status === 'MENUNGGU').length; },
    get countPicking() { return this.rows.filter(r => ['PENGAMBILAN', 'DIKEMAS'].includes(r.status)).length; },
    get countDikirim() { return this.rows.filter(r => r.status === 'DIKIRIM').length; },
    get totalQtyAll() { return this.rows.filter(r => r.status !== 'DIBATALKAN').reduce((s, r) => s + (r.total_qty || 0), 0); },
    get draftTotalQty() { return this.formItems.reduce((s, r) => s + (parseInt(r.jumlah_dipesan, 10) || 0), 0); },
    get isFormValid() {
      return Boolean(this.pelangganId)
        && Boolean(this.tanggalPesan)
        && this.formItems.length > 0
        && this.formItems.every(i => Boolean(i.barang_id) && (parseInt(i.jumlah_dipesan, 10) || 0) >= 1);
    },

    addRow() {
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.formItems.push({
        _uid: Date.now() + Math.random(),
        barang_id: this.barangOptions[0]?.id ?? this.defaultBarangId,
        jumlah_dipesan: 1
      });
    },
    removeRow(idx) {
      if (this.formItems.length > 1) {
        window.dispatchEvent(new CustomEvent('wms-close-pickers'));
        this.formItems.splice(idx, 1);
      }
    },
    statusClass(st) {
      if (st === 'DIKIRIM') return 'bg-emerald-50 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400';
      if (st === 'PENGAMBILAN' || st === 'DIKEMAS') return 'bg-blue-50 text-blue-700 ring-blue-200/80 dark:bg-blue-500/15 dark:text-blue-400';
      if (st === 'DIBATALKAN') return 'bg-rose-50 text-rose-700 ring-rose-200/80 dark:bg-rose-500/15 dark:text-rose-400';
      return 'bg-amber-50 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400';
    },
    dotClass(st) {
      if (st === 'DIKIRIM') return 'bg-emerald-500';
      if (st === 'PENGAMBILAN' || st === 'DIKEMAS') return 'bg-blue-500';
      if (st === 'DIBATALKAN') return 'bg-rose-500';
      return 'bg-amber-500';
    },
    progressPct(item) {
      if (!item || !item.total_qty) return 0;
      if (item.status === 'DIKIRIM') return 100;
      return Math.min(100, Math.round((item.total_diambil / item.total_qty) * 100));
    },
    openAddModal() {
      @if(!$canCreateSo)
        return;
      @endif
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.addModal = true;
    },
    closeAddModal() {
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.addModal = false;
    },
    openDetail(item) {
      this.detailData = item;
      this.detailModal = true;
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="window.dispatchEvent(new CustomEvent('wms-close-pickers')); addModal = false; detailModal = false"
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

  <!-- Header Halaman -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <div class="flex items-center gap-2.5">
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Pesanan Penjualan (SO)</h1>
        <span class="hidden items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/80 sm:inline-flex dark:bg-blue-500/15 dark:text-blue-300">
          <span class="size-1.5 rounded-full bg-blue-500"></span>
          Outbound
        </span>
      </div>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        Buat pesanan pelanggan dan alokasikan batch stok otomatis (FIFO/FEFO).
      </p>
    </div>

    @if($canCreateSo)
      <button
        type="button"
        @click="openAddModal()"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:from-blue-700 hover:to-indigo-700"
      >
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Buat SO
      </button>
    @endif
  </div>

  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-bold">Periksa kembali input pesanan:</p>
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
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Menunggu Alokasi</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70 dark:bg-amber-500/15 dark:text-amber-400">⏳</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-amber-600 tabular-nums dark:text-amber-400" x-text="countMenunggu"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Siap diproses picking</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Picking / Packing</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400">📦</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-blue-600 tabular-nums dark:text-blue-400" x-text="countPicking"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Sedang disiapkan di rak</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Terkirim</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-400">✓</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-emerald-600 tabular-nums dark:text-emerald-400" x-text="countDikirim"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Surat jalan terbit</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-slate-700 to-gray-900"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Qty Aktif</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-200 dark:bg-gray-800 dark:text-gray-300">∑</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-gray-900 tabular-nums dark:text-white" x-text="totalQtyAll.toLocaleString('id-ID')"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Di luar SO dibatalkan</p>
    </div>
  </div>

  <!-- Tabel SO -->
  <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900">
    <x-datatable
      search-placeholder="Cari nomor SO, pelanggan, atau surat jalan..."
      filter-label="Semua Status"
      :filter-options="$statusOptions"
      empty-title="Belum ada pesanan penjualan"
      empty-subtitle="Klik Buat SO untuk memulai proses barang keluar."
      empty-action="openAddModal()"
      empty-action-label="+ Buat SO Pertama"
      :columns="[
        ['label' => 'No. SO & Tanggal', 'sort' => 'nomor_so'],
        ['label' => 'Pelanggan', 'sort' => 'pelanggan_nama'],
        ['label' => 'Item / Qty', 'sort' => 'total_qty', 'align' => 'center'],
        ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
        ['label' => 'Aksi', 'align' => 'right'],
      ]"
    >
      <template x-for="item in paginatedRows" :key="item.id">
        <tr class="transition-colors hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
          <td class="px-5 py-3.5">
            <p class="font-mono text-sm font-bold text-gray-900 dark:text-white" x-text="item.nomor_so"></p>
            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-gray-400">
              <span x-text="item.tanggal_pesan"></span>
              <template x-if="item.nomor_surat_jalan">
                <span class="inline-flex items-center rounded-md bg-gray-100 px-1.5 py-0.5 font-mono font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300" x-text="item.nomor_surat_jalan"></span>
              </template>
            </div>
          </td>
          <td class="px-5 py-3.5">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200" x-text="item.pelanggan_nama"></p>
            <p class="font-mono text-[11px] text-gray-400" x-text="item.pelanggan_kode || '-'"></p>
          </td>
          <td class="px-5 py-3.5 text-center">
            <p class="text-xs font-bold text-gray-800 tabular-nums dark:text-gray-200" x-text="item.total_item + ' item • ' + item.total_qty.toLocaleString('id-ID') + ' qty'"></p>
            <div class="mx-auto mt-1.5 h-1.5 w-24 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
              <div class="h-full rounded-full bg-blue-600 transition-all" :style="'width:' + progressPct(item) + '%'"></div>
            </div>
          </td>
          <td class="px-5 py-3.5 text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset" :class="statusClass(item.status)">
              <span class="size-1.5 rounded-full" :class="dotClass(item.status)"></span>
              <span x-text="item.status"></span>
            </span>
          </td>
          <td class="px-5 py-3.5 text-right">
            <div class="inline-flex items-center gap-1.5">
              <button
                type="button"
                @click="openDetail(item)"
                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
              >
                Detail
              </button>
              <template x-if="item.can_proses_ambil">
                <form
                  :action="item.proses_ambil_url"
                  method="POST"
                  @submit="if (!confirm('Proses alokasi ambil batch (FIFO/FEFO) untuk ' + item.nomor_so + '?')) $event.preventDefault()"
                  class="inline"
                >
                  @csrf
                  <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-blue-700">
                    Proses Ambil
                  </button>
                </form>
              </template>
              <template x-if="item.can_batalkan">
                <form
                  :action="item.batalkan_url"
                  method="POST"
                  @submit="if (!confirm('Batalkan pesanan ' + item.nomor_so + '?')) $event.preventDefault()"
                  class="inline"
                >
                  @csrf @method('PATCH')
                  <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-600 ring-1 ring-inset ring-rose-200/70 transition hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-400">
                    Batal
                  </button>
                </form>
              </template>
            </div>
          </td>
        </tr>
      </template>
    </x-datatable>
  </div>

  <!-- Modal Buat SO -->
  @if($canCreateSo)
  <template x-teleport="body">
    <div
      x-show="addModal"
      x-transition
      style="display: none;"
      @mousedown.self="closeAddModal()"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 780px;" class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/50">
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Buat Pesanan Penjualan (SO)</h3>
            <p class="text-[11px] text-gray-400">Alokasi batch FIFO/FEFO otomatis saat diproses</p>
          </div>
          <button type="button" @click="closeAddModal()" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-200/70 hover:text-gray-700 dark:hover:bg-gray-800">✕</button>
        </div>

        <form action="{{ route('pesanan-penjualan.store') }}" method="POST" class="flex flex-1 flex-col overflow-hidden">
          @csrf
          <div @scroll="window.dispatchEvent(new CustomEvent('wms-close-pickers'))" class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
              <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">No. SO *</label>
                <input type="text" name="nomor_so" value="{{ old('nomor_so', $suggestedNomor ?? '') }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 font-mono text-sm font-bold text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
              </div>
              <div data-picker="pelanggan" @wms-change="if ($event.target.closest('[data-picker=pelanggan]')) pelangganId = String($event.detail.value ?? '')">
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pelanggan *</label>
                <x-select-search name="pelanggan_id" model="pelangganId" :options="$pelangganOptions" placeholder="-- Pilih Pelanggan --" :required="true" />
              </div>
              <div data-picker="tgl-so" @wms-change="if ($event.target.closest('[data-picker=tgl-so]')) tanggalPesan = String($event.detail.value ?? '')">
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal Pesan *</label>
                <x-date-picker name="tanggal_pesan" model="tanggalPesan" :required="true" />
              </div>
            </div>

            <div class="space-y-2.5">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Rincian Barang</span>
                  <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 tabular-nums dark:bg-gray-800 dark:text-gray-300" x-text="formItems.length + ' baris • ' + draftTotalQty + ' qty'"></span>
                </div>
                <button type="button" @click="addRow()" class="rounded-xl bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-600 ring-1 ring-inset ring-blue-200/70 transition hover:bg-blue-100 dark:bg-blue-500/15 dark:text-blue-400">
                  + Tambah Baris
                </button>
              </div>

              <template x-for="(row, i) in formItems" :key="row._uid">
                <div class="grid grid-cols-12 items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-gray-50/40 p-2.5 dark:border-gray-800 dark:bg-gray-800/40" @wms-change.stop="row.barang_id = String($event.detail.value ?? '')">
                  <div class="col-span-8">
                    <x-select-search name-binding="'items[' + i + '][barang_id]'" model="row.barang_id" :options="$barangOptions" placeholder="-- Pilih Barang --" :required="true" height-class="h-10" text-class="text-xs" />
                  </div>
                  <div class="col-span-3">
                    <input type="number" :name="'items[' + i + '][jumlah_dipesan]'" x-model.number="row.jumlah_dipesan" min="1" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-center text-xs font-bold tabular-nums outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                  </div>
                  <div class="col-span-1 text-right">
                    <button type="button" @click="removeRow(i)" :disabled="formItems.length === 1" class="rounded-lg p-2 text-rose-500 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-rose-500/15">✕</button>
                  </div>
                </div>
              </template>
            </div>
          </div>

          <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50/50 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
            <button type="button" @click="closeAddModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">Batal</button>
            <button type="submit" :disabled="!isFormValid" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-blue-700 hover:to-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan SO</button>
          </div>
        </form>
      </div>
    </div>
  </template>
  @endif

  <!-- Modal Detail -->
  <template x-teleport="body">
    <div
      x-show="detailModal"
      x-transition
      style="display: none;"
      @mousedown.self="detailModal = false"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 720px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
          <div>
            <div class="flex items-center gap-2">
              <h3 class="font-mono text-base font-extrabold text-gray-900 dark:text-white" x-text="detailData?.nomor_so"></h3>
              <template x-if="detailData?.status">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset" :class="statusClass(detailData.status)" x-text="detailData.status"></span>
              </template>
            </div>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="(detailData?.pelanggan_nama || '-') + ' • ' + (detailData?.tanggal_pesan || '-')"></p>
          </div>
          <button type="button" @click="detailModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:hover:bg-gray-800">✕</button>
        </div>

        <div class="space-y-4 p-6">
          <p class="text-xs font-bold text-gray-700 dark:text-gray-300">Alokasi Daftar Ambil Barang</p>
          <div class="max-h-64 overflow-y-auto rounded-2xl border border-gray-200/80 dark:border-gray-800">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase dark:bg-gray-800/60 dark:text-gray-400">
                <tr>
                  <th class="px-4 py-2.5">Barang</th>
                  <th class="px-4 py-2.5">Rak / Batch</th>
                  <th class="px-4 py-2.5 text-center">Ambil</th>
                  <th class="px-4 py-2.5 text-center">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <template x-for="(a, idx) in (detailData?.alokasi || [])" :key="idx">
                  <tr>
                    <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-gray-200" x-text="a.nama_barang"></td>
                    <td class="px-4 py-2.5 font-mono text-gray-600 dark:text-gray-400" x-text="a.kode_rak + ' • ' + a.nomor_kelompok"></td>
                    <td class="px-4 py-2.5 text-center font-mono tabular-nums" x-text="a.jumlah_sudah_diambil + ' / ' + a.jumlah_harus_diambil"></td>
                    <td class="px-4 py-2.5 text-center">
                      <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300" x-text="a.status"></span>
                    </td>
                  </tr>
                </template>
                <template x-if="!(detailData?.alokasi || []).length">
                  <tr>
                    <td colspan="4" class="px-4 py-6 text-center text-gray-400">Belum ada alokasi batch untuk SO ini.</td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>

          <div class="flex justify-end pt-1">
            <button type="button" @click="detailModal = false" class="rounded-xl bg-gray-900 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-800 dark:bg-gray-800 dark:hover:bg-gray-700">Tutup</button>
          </div>
        </div>
      </div>
    </div>
  </template>
</div>
@endsection