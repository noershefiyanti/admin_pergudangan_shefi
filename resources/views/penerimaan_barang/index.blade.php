@extends('layouts.app')

@section('title', 'Penerimaan Barang (GRN) - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canViewPo = $user?->can('viewAny', \App\Models\PesananPembelian::class) ?? false;
  $canCreateGrn = $user?->can('create', \App\Models\PenerimaanBarang::class) ?? false;

  $statusOptions = [
    ['id' => 'MENUNGGU_QC', 'nama' => 'Menunggu QC'],
    ['id' => 'SIAP_SIMPAN_RAK', 'nama' => 'Siap Simpan Rak'],
    ['id' => 'SELESAI', 'nama' => 'Selesai'],
  ];

  $grnCollection = collect($penerimaan ?? []);
  $poAktifCollection = collect($poAktif ?? []);
  $rakListCollection = collect($rakList ?? []);

  $grnArray = $grnCollection->map(function ($row) use ($user) {
    $rincian = collect($row->rincian ?? []);
    $totalLolos = $rincian->sum('jumlah_lolos');
    $totalDitolak = $rincian->sum('jumlah_ditolak');
    $status = strtoupper((string) ($row->status ?? 'MENUNGGU_QC'));

    return [
      'id' => $row->id,
      'nomor_penerimaan' => $row->nomor_penerimaan,
      'nomor_po' => $row->pesananPembelian->nomor_po ?? '-',
      'pemasok_nama' => $row->pesananPembelian->pemasok->nama_pemasok ?? '-',
      'pemasok_kode' => $row->pesananPembelian->pemasok->kode_pemasok ?? '',
      'nomor_surat_jalan_pemasok' => $row->nomor_surat_jalan_pemasok,
      'tanggal_terima' => $row->tanggal_terima ? $row->tanggal_terima->format('d M Y') : '-',
      'status' => $status,
      'penerima' => $row->penerima->nama_lengkap ?? '-',
      'pemeriksa' => $row->pemeriksa->nama_lengkap ?? '-',
      'total_item' => $rincian->count(),
      'total_lolos' => (int) $totalLolos,
      'total_ditolak' => (int) $totalDitolak,
      'can_qc' => $status === 'MENUNGGU_QC' && ($user?->can('verifyQc', $row) ?? ($user?->can('update', $row) ?? false)),
      'can_simpan_rak' => $status === 'SIAP_SIMPAN_RAK' && ($user?->can('simpanRak', $row) ?? ($user?->can('update', $row) ?? false)),
      'can_delete' => $status !== 'SELESAI' && ($user?->can('delete', $row) ?? false),
      'qc_url' => route('penerimaan-barang.qc', $row->id),
      'simpan_rak_url' => route('penerimaan-barang.simpan-rak', $row->id),
      'delete_url' => route('penerimaan-barang.destroy', $row->id),
      'rincian' => $rincian->map(fn($r) => [
        'kode_sku' => $r->barang->kode_sku ?? '-',
        'nama_barang' => $r->barang->nama_barang ?? '-',
        'satuan' => $r->barang->satuan ?? 'Pcs',
        'kode_rak' => $r->lokasiRakTujuan->kode_rak ?? '-',
        'nomor_kelompok' => $r->nomor_kelompok,
        'tanggal_kedaluwarsa' => $r->tanggal_kedaluwarsa ? $r->tanggal_kedaluwarsa->format('d M Y') : '-',
        'jumlah_lolos' => (int) $r->jumlah_lolos,
        'jumlah_ditolak' => (int) $r->jumlah_ditolak,
        'status_penempatan' => $r->status_penempatan,
      ])->values(),
    ];
  })->values();

  $poOptions = $poAktifCollection->map(fn($po) => [
    'id' => (string) $po->id,
    'label' => $po->nomor_po . ' - ' . ($po->pemasok->nama_pemasok ?? '-'),
    'sub' => strtoupper((string) $po->status),
  ])->values();

  $rakOptions = $rakListCollection->map(fn($rak) => [
    'id' => (string) $rak->id,
    'label' => $rak->kode_rak . ' (' . ($rak->gudang->nama_gudang ?? '-') . ')',
    'sub' => $rak->zona ?? '',
  ])->values();

  $poCatalog = $poAktifCollection->mapWithKeys(function ($po) {
    return [
      (string) $po->id => collect($po->rincian ?? [])->map(function ($r) {
        $sisa = max(0, (int) $r->jumlah_dipesan - (int) $r->jumlah_diterima);
        return [
          'barang_id' => (string) $r->barang_id,
          'kode_sku' => $r->barang->kode_sku ?? '-',
          'nama_barang' => $r->barang->nama_barang ?? '-',
          'satuan' => $r->barang->satuan ?? 'Pcs',
          'jumlah_dipesan' => (int) $r->jumlah_dipesan,
          'jumlah_diterima' => (int) $r->jumlah_diterima,
          'sisa' => $sisa,
        ];
      })->values(),
    ];
  });
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($grnArray) }},
      searchKeys: ['nomor_penerimaan', 'nomor_po', 'pemasok_nama', 'nomor_surat_jalan_pemasok'],
      filterKey: 'status',
      defaultSort: 'nomor_penerimaan',
      defaultDir: 'desc',
      perPage: 10
    }),

    poCatalog: {{ Js::from($poCatalog) }},
    rakOptions: {{ Js::from($rakOptions) }},

    addModal: false,
    detailModal: false,
    deleteModal: false,

    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    selectedPoId: @js((string) old('pesanan_pembelian_id', '')),
    selectedDate: @js((string) old('tanggal_terima', now()->format('Y-m-d'))),
    formItems: [],

    detailData: null,
    deleteUrl: '',
    deleteName: '',

    get countMenungguQc() {
      return this.rows.filter(r => r.status === 'MENUNGGU_QC').length;
    },
    get countSiapSimpan() {
      return this.rows.filter(r => r.status === 'SIAP_SIMPAN_RAK').length;
    },
    get countSelesai() {
      return this.rows.filter(r => r.status === 'SELESAI').length;
    },
    get totalLolosAll() {
      return this.rows.reduce((sum, r) => sum + (r.total_lolos || 0), 0);
    },
    get totalDitolakAll() {
      return this.rows.reduce((sum, r) => sum + (r.total_ditolak || 0), 0);
    },
    get draftLolos() {
      return this.formItems.reduce((sum, i) => sum + (Number(i.jumlah_lolos) || 0), 0);
    },
    get draftDitolak() {
      return this.formItems.reduce((sum, i) => sum + (Number(i.jumlah_ditolak) || 0), 0);
    },

    statusBadgeClass(status) {
      if (status === 'SELESAI') return 'bg-emerald-50/90 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/30';
      if (status === 'SIAP_SIMPAN_RAK') return 'bg-blue-50/90 text-blue-700 ring-blue-200/80 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30';
      return 'bg-amber-50/90 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/30';
    },

    statusDotClass(status) {
      if (status === 'SELESAI') return 'bg-emerald-500';
      if (status === 'SIAP_SIMPAN_RAK') return 'bg-blue-500';
      return 'bg-amber-500';
    },

    statusLabel(status) {
      const map = {
        MENUNGGU_QC: 'Menunggu QC',
        SIAP_SIMPAN_RAK: 'Siap Simpan Rak',
        SELESAI: 'Selesai',
      };
      return map[status] || status;
    },

    passRate(item) {
      const total = (item.total_lolos || 0) + (item.total_ditolak || 0);
      if (!total) return 0;
      return Math.round(((item.total_lolos || 0) / total) * 100);
    },

    loadPoItems(poId) {
      const key = String(poId || '');
      const list = this.poCatalog[key] || [];
      const today = @js(now()->format('Ymd'));
      const defaultRak = this.rakOptions.length ? String(this.rakOptions[0].id) : '';

      this.formItems = list.map((item, idx) => ({
        _uid: Date.now() + idx,
        barang_id: String(item.barang_id),
        kode_sku: item.kode_sku,
        nama_barang: item.nama_barang,
        satuan: item.satuan,
        sisa: item.sisa,
        lokasi_rak_tujuan_id: defaultRak,
        nomor_kelompok: 'BATCH-' + today + '-' + (idx + 1),
        tanggal_kedaluwarsa: '',
        jumlah_lolos: item.sisa,
        jumlah_ditolak: 0,
      }));
    },

    openAddModal() {
      @if(!$canCreateGrn)
        return;
      @endif
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      const poKeys = Object.keys(this.poCatalog);
      if (!this.selectedPoId && poKeys.length) {
        this.selectedPoId = String(poKeys[0]);
      }
      this.loadPoItems(this.selectedPoId);
      this.addModal = true;
    },

    closeAddModal() {
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.addModal = false;
    },

    openDetail(item) {
      this.detailData = item;
      this.detailModal = true;
    },

    openDelete(item) {
      if (!item || !item.can_delete) return;
      this.deleteUrl = item.delete_url;
      this.deleteName = item.nomor_penerimaan;
      this.deleteModal = true;
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="window.dispatchEvent(new CustomEvent('wms-close-pickers')); addModal = false; detailModal = false; deleteModal = false"
  class="space-y-6"
>

  <!-- Toast -->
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
    <button type="button" @click="toastShow = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
  </div>
  @endif

  <!-- Header -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <div class="flex items-center gap-2.5">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Penerimaan Barang (GRN)</h1>
        <span class="hidden rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200/80 sm:inline-flex dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/30">
          Inbound &amp; QC
        </span>
      </div>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Catat kedatangan barang dari PO, verifikasi kualitas, dan simpan ke lokasi rak.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      @if($canViewPo)
        <a href="{{ route('pesanan-pembelian.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
          <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
          Daftar PO
        </a>
      @endif

      @if($canCreateGrn)
        <button
          type="button"
          @click="openAddModal()"
          class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/25 transition hover:from-blue-700 hover:to-indigo-700 active:scale-[0.98]"
        >
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
          Terima Barang
        </button>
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

  <!-- KPI Cards dengan Ikon -->
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-blue-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/60 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/25">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total GRN</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="rows.length.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-gray-400" x-text="countSelesai + ' selesai'"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-amber-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/60 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/25">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Menunggu QC</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="countMenungguQc.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-amber-600 dark:text-amber-400">Perlu inspeksi</p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-indigo-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-200/60 dark:bg-indigo-500/15 dark:text-indigo-400 dark:ring-indigo-500/25">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Siap Simpan Rak</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="countSiapSimpan.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-indigo-600 dark:text-indigo-400">Putaway rak</p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-emerald-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/60 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/25">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Qty Lolos</p>
        <p class="text-xl font-bold text-gray-900 tabular-nums dark:text-white" x-text="totalLolosAll.toLocaleString('id-ID')"></p>
        <p class="text-[11px] text-rose-500" x-text="totalDitolakAll + ' ditolak'"></p>
      </div>
    </div>
  </div>

  <!-- Strip Alur Kerja GRN -->
  <div class="grid grid-cols-1 gap-2 rounded-2xl border border-gray-200/80 bg-gradient-to-r from-slate-50 via-white to-blue-50/40 p-3 shadow-xs sm:grid-cols-4 dark:border-gray-800 dark:from-gray-900 dark:via-gray-900 dark:to-blue-950/20">
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">1</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Input GRN</p>
        <p class="truncate text-[10px] text-gray-400">Tarik PO &amp; surat jalan</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-white">2</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Verifikasi QC</p>
        <p class="truncate text-[10px] text-gray-400">Lolos vs ditolak</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-[11px] font-bold text-white">3</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Simpan ke Rak</p>
        <p class="truncate text-[10px] text-gray-400">Upsert batch &amp; rak</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-gray-200/60 dark:bg-gray-800/50 dark:ring-gray-700/60">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[11px] font-bold text-white">4</span>
      <div class="min-w-0">
        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-200">Kartu Stok &amp; PO</p>
        <p class="truncate text-[10px] text-gray-400">Mutasi MASUK tercatat</p>
      </div>
    </div>
  </div>

  <!-- Datatable -->
  <x-datatable
    search-placeholder="Cari nomor GRN, nomor PO, surat jalan, atau pemasok..."
    filter-label="Semua Status"
    :filter-options="$statusOptions"
    empty-title="Belum ada penerimaan barang"
    empty-subtitle="Klik Terima Barang untuk memproses PO yang sudah disetujui."
    empty-action="openAddModal()"
    empty-action-label="+ Terima Barang Pertama"
    :columns="[
      ['label' => 'No. GRN & Tanggal', 'sort' => 'nomor_penerimaan'],
      ['label' => 'PO & Pemasok', 'sort' => 'nomor_po'],
      ['label' => 'Surat Jalan', 'sort' => 'nomor_surat_jalan_pemasok'],
      ['label' => 'QC Lolos / Ditolak', 'sort' => 'total_lolos'],
      ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
      ['label' => 'Aksi', 'align' => 'right'],
    ]"
  >
    <template x-for="item in paginatedRows" :key="item.id">
      <tr class="group transition-colors duration-150 hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
        <td class="px-5 py-3.5">
          <div class="flex items-center gap-3.5">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30">
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            </div>
            <div class="min-w-0">
              <p class="font-mono text-sm font-bold text-gray-900 dark:text-white" x-text="item.nomor_penerimaan"></p>
              <p class="mt-0.5 text-xs text-gray-400" x-text="item.tanggal_terima + ' • ' + item.total_item + ' item'"></p>
            </div>
          </div>
        </td>
        <td class="px-5 py-3.5">
          <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300" x-text="item.nomor_po"></span>
          <p class="mt-1 text-sm font-semibold text-gray-800 dark:text-gray-200" x-text="item.pemasok_nama"></p>
        </td>
        <td class="px-5 py-3.5">
          <span class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 font-mono text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" x-text="item.nomor_surat_jalan_pemasok"></span>
        </td>
        <td class="px-5 py-3.5">
          <div class="w-36">
            <div class="flex items-baseline justify-between text-xs font-semibold tabular-nums">
              <span>
                <span class="text-emerald-600 dark:text-emerald-400" x-text="item.total_lolos"></span>
                <span class="text-gray-400"> / </span>
                <span class="text-rose-600 dark:text-rose-400" x-text="item.total_ditolak"></span>
              </span>
              <span class="text-[11px] text-gray-400" x-text="passRate(item) + '%'"></span>
            </div>
            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
              <div
                class="h-full rounded-full transition-all duration-300"
                :class="passRate(item) === 100 ? 'bg-emerald-500' : (passRate(item) > 0 ? 'bg-amber-500' : 'bg-rose-500')"
                :style="'width: ' + passRate(item) + '%'"
              ></div>
            </div>
          </div>
        </td>
        <td class="px-5 py-3.5 text-center">
          <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset" :class="statusBadgeClass(item.status)">
            <span class="size-1.5 rounded-full" :class="statusDotClass(item.status)"></span>
            <span x-text="statusLabel(item.status)"></span>
          </span>
        </td>
        <td class="px-5 py-3.5 text-right">
          <div class="inline-flex items-center justify-end gap-1.5">
            <button type="button" @click="openDetail(item)" title="Detail GRN" class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 dark:hover:border-blue-500/30 dark:hover:bg-blue-500/15">
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            </button>

            <template x-if="item.can_qc">
              <form
                :action="item.qc_url"
                method="POST"
                @submit="if (!confirm('Verifikasi QC untuk ' + item.nomor_penerimaan + '?')) $event.preventDefault()"
                class="inline"
              >
                @csrf @method('PATCH')
                <button type="submit" title="Verifikasi QC" class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200/80 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/30">
                  <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                  QC
                </button>
              </form>
            </template>

            <template x-if="item.can_simpan_rak">
              <form
                :action="item.simpan_rak_url"
                method="POST"
                @submit="if (!confirm('Simpan seluruh batch lolos dari ' + item.nomor_penerimaan + ' ke rak?')) $event.preventDefault()"
                class="inline"
              >
                @csrf @method('PATCH')
                <button type="submit" title="Simpan ke Rak" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700">
                  <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5"/></svg>
                  Simpan Rak
                </button>
              </form>
            </template>

            <template x-if="item.can_delete">
              <button type="button" @click="openDelete(item)" title="Hapus GRN" class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/15">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
              </button>
            </template>
          </div>
        </td>
      </tr>
    </template>
  </x-datatable>

  <!-- Modal Buat GRN -->
  @if($canCreateGrn)
  <div
    x-show="addModal"
    x-transition.opacity.duration.200ms
    style="display: none;"
    @mousedown.self="closeAddModal()"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
  >
    <div
      @mousedown.stop
      style="max-width: 980px;"
      class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900"
    >
      <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
        <div class="flex items-center gap-3">
          <div class="flex size-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-600/20">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
          </div>
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Buat Penerimaan Barang (GRN)</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">Pilih PO aktif, isi surat jalan pemasok, batch, rak tujuan, dan hasil QC.</p>
          </div>
        </div>
        <button type="button" @click="closeAddModal()" class="flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-200/70 dark:hover:bg-gray-800">✕</button>
      </div>

      <form action="{{ route('penerimaan-barang.store') }}" method="POST" class="flex flex-1 flex-col overflow-hidden">
        @csrf
        <div @scroll="window.dispatchEvent(new CustomEvent('wms-close-pickers'))" class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">No. Penerimaan <span class="text-rose-500">*</span></label>
              <input type="text" name="nomor_penerimaan" value="{{ old('nomor_penerimaan', $suggestedNomor ?? '') }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 font-mono text-sm font-semibold text-gray-900 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>

            <div data-picker="po" @wms-change="if ($event.target.closest('[data-picker=po]')) { selectedPoId = String($event.detail.value ?? ''); loadPoItems(selectedPoId); }">
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Referensi PO <span class="text-rose-500">*</span></label>
              <x-select-search
                name="pesanan_pembelian_id"
                model="selectedPoId"
                :options="$poOptions"
                placeholder="-- Pilih PO --"
                search-placeholder="Cari nomor PO atau pemasok..."
                empty-text="PO tidak ditemukan"
                :required="true"
              />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">No. Surat Jalan Pemasok <span class="text-rose-500">*</span></label>
              <input type="text" name="nomor_surat_jalan_pemasok" value="{{ old('nomor_surat_jalan_pemasok') }}" required placeholder="SJ-SUP-001" class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>

            <div data-picker="tgl-terima" @wms-change="if ($event.target.closest('[data-picker=tgl-terima]')) selectedDate = $event.detail.value">
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal Terima <span class="text-rose-500">*</span></label>
              <x-date-picker name="tanggal_terima" model="selectedDate" :required="true" />
            </div>
          </div>

          <div class="overflow-visible rounded-2xl border border-gray-200 dark:border-gray-800">
            <div class="overflow-x-auto overflow-y-visible">
              <table class="w-full text-left text-xs">
                <thead class="border-b border-gray-200 bg-gray-50 font-semibold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/60">
                  <tr>
                    <th class="px-3 py-2.5">Barang (Sisa PO)</th>
                    <th class="px-3 py-2.5" style="min-width: 170px;">Rak Tujuan</th>
                    <th class="px-3 py-2.5" style="width: 150px;">No. Kelompok</th>
                    <th class="px-3 py-2.5" style="min-width: 165px;">Kedaluwarsa</th>
                    <th class="px-3 py-2.5 text-center" style="width: 90px;">Lolos</th>
                    <th class="px-3 py-2.5 text-center" style="width: 90px;">Ditolak</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
                  <template x-if="formItems.length === 0">
                    <tr>
                      <td colspan="6" class="px-4 py-6 text-center text-xs text-gray-400">
                        Tidak ada item sisa pada PO terpilih, atau belum ada PO aktif.
                      </td>
                    </tr>
                  </template>
                  <template x-for="(row, index) in formItems" :key="row._uid">
                    <tr>
                      <td class="px-3 py-2.5">
                        <input type="hidden" :name="'items[' + index + '][barang_id]'" :value="row.barang_id">
                        <p class="font-semibold text-gray-900 dark:text-white" x-text="row.nama_barang"></p>
                        <p class="font-mono text-[11px] text-gray-400" x-text="row.kode_sku + ' • Sisa: ' + row.sisa + ' ' + row.satuan"></p>
                      </td>
                      <td class="px-3 py-2.5" @wms-change.stop="row.lokasi_rak_tujuan_id = String($event.detail.value ?? '')">
                        <x-select-search
                          name-binding="'items[' + index + '][lokasi_rak_tujuan_id]'"
                          model="row.lokasi_rak_tujuan_id"
                          :options="$rakOptions"
                          placeholder="-- Rak --"
                          search-placeholder="Cari kode rak atau gudang..."
                          empty-text="Rak tidak ditemukan"
                          :required="true"
                          height-class="h-9"
                          text-class="text-xs"
                        />
                      </td>
                      <td class="px-3 py-2.5">
                        <input type="text" :name="'items[' + index + '][nomor_kelompok]'" x-model="row.nomor_kelompok" required class="h-9 w-full rounded-lg border border-gray-200 px-2.5 font-mono text-xs dark:border-gray-700 dark:bg-gray-800" />
                      </td>
                      <td class="px-3 py-2.5" @wms-change.stop="row.tanggal_kedaluwarsa = $event.detail.value ?? ''">
                        <x-date-picker
                          name-binding="'items[' + index + '][tanggal_kedaluwarsa]'"
                          model="row.tanggal_kedaluwarsa"
                          placeholder="Pilih tgl exp"
                          height-class="h-9"
                          text-class="text-xs"
                        />
                      </td>
                      <td class="px-3 py-2.5">
                        <input type="number" :name="'items[' + index + '][jumlah_lolos]'" x-model.number="row.jumlah_lolos" min="0" :max="row.sisa" required class="h-9 w-full rounded-lg border border-gray-200 px-2 text-center text-xs font-semibold tabular-nums dark:border-gray-700 dark:bg-gray-800" />
                      </td>
                      <td class="px-3 py-2.5">
                        <input type="number" :name="'items[' + index + '][jumlah_ditolak]'" x-model.number="row.jumlah_ditolak" min="0" required class="h-9 w-full rounded-lg border border-gray-200 px-2 text-center text-xs font-semibold tabular-nums dark:border-gray-700 dark:bg-gray-800" />
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-gray-800/40">
          <div class="flex items-center gap-4 text-xs">
            <span class="font-semibold text-emerald-700 dark:text-emerald-400">Lolos: <span class="tabular-nums" x-text="draftLolos"></span></span>
            <span class="font-semibold text-rose-600 dark:text-rose-400">Ditolak: <span class="tabular-nums" x-text="draftDitolak"></span></span>
          </div>
          <div class="flex items-center justify-end gap-2.5">
            <button type="button" @click="closeAddModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">Batal</button>
            <button type="submit" :disabled="formItems.length === 0" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan GRN</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  @endif

  <!-- Modal Detail -->
  <div x-show="detailModal" x-transition.opacity.duration.200ms style="display: none;" @mousedown.self="detailModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @mousedown.stop style="max-width: 780px;" class="w-full rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="font-mono text-lg font-bold text-gray-900 dark:text-white" x-text="detailData?.nomor_penerimaan"></h3>
          <p class="text-xs text-gray-500" x-text="(detailData?.nomor_po || '') + ' • SJ: ' + (detailData?.nomor_surat_jalan_pemasok || '')"></p>
        </div>
        <button type="button" @click="detailModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-gray-100 uppercase text-gray-400 dark:border-gray-800">
            <tr>
              <th class="py-2">Barang</th>
              <th class="py-2">Rak</th>
              <th class="py-2">Kelompok</th>
              <th class="py-2">Exp</th>
              <th class="py-2 text-center">Lolos</th>
              <th class="py-2 text-center">Ditolak</th>
              <th class="py-2 text-center">Simpan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <template x-for="(r, idx) in (detailData?.rincian || [])" :key="idx">
              <tr>
                <td class="py-2 font-semibold" x-text="r.nama_barang"></td>
                <td class="py-2 font-mono" x-text="r.kode_rak"></td>
                <td class="py-2 font-mono" x-text="r.nomor_kelompok"></td>
                <td class="py-2" x-text="r.tanggal_kedaluwarsa"></td>
                <td class="py-2 text-center font-semibold text-emerald-600" x-text="r.jumlah_lolos"></td>
                <td class="py-2 text-center font-semibold text-rose-600" x-text="r.jumlah_ditolak"></td>
                <td class="py-2 text-center" x-text="r.status_penempatan"></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <div class="mt-4 flex justify-between border-t border-gray-100 pt-3 text-xs text-gray-500 dark:border-gray-800">
        <span x-text="'Diterima: ' + (detailData?.penerima || '-') + ' | QC: ' + (detailData?.pemeriksa || '-')"></span>
        <button type="button" @click="detailModal = false" class="rounded-lg bg-gray-100 px-3 py-1.5 font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200">Tutup</button>
      </div>
    </div>
  </div>

  <!-- Modal Hapus -->
  <div x-show="deleteModal" x-transition.opacity.duration.200ms style="display: none;" @mousedown.self="deleteModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
    <div @mousedown.stop style="max-width: 400px;" class="w-full rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-2xl dark:border-gray-800 dark:bg-gray-900">
      <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
      </div>
      <h3 class="text-base font-bold text-gray-900 dark:text-white">Hapus Dokumen GRN?</h3>
      <p class="mt-1.5 text-sm text-gray-500"><strong class="font-mono text-gray-800 dark:text-gray-200" x-text="deleteName"></strong> akan dihapus permanen.</p>
      <form :action="deleteUrl" method="POST" class="mt-6 flex gap-2.5">
        @csrf @method('DELETE')
        <button type="button" @click="deleteModal = false" class="flex-1 rounded-xl border border-gray-200 py-2.5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</button>
        <button type="submit" class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
      </form>
    </div>
  </div>
</div>
@endsection