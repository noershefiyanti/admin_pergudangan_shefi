@extends('layouts.app')

@section('title', 'Pesanan Pembelian (PO) - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canViewPemasok = $user?->can('viewAny', \App\Models\Pemasok::class) ?? false;
  $canCreatePo = $user?->can('create', \App\Models\PesananPembelian::class) ?? false;

  $statusOptions = [
    ['id' => 'draft', 'nama' => 'Draft'],
    ['id' => 'disetujui', 'nama' => 'Disetujui'],
    ['id' => 'diterima_sebagian', 'nama' => 'Diterima Sebagian'],
    ['id' => 'selesai', 'nama' => 'Selesai'],
    ['id' => 'dibatalkan', 'nama' => 'Dibatalkan'],
  ];

  $pesananCollection = collect($pesanan ?? []);
  $barangCollection = collect($barangList ?? []);
  $pemasokCollection = collect($pemasokList ?? []);

  $poArray = $pesananCollection->map(function ($row) use ($user) {
    $rincian = collect($row->rincian ?? []);
    $totalNilai = $rincian->sum(fn($r) => ($r->jumlah_dipesan ?? 0) * ($r->harga_satuan ?? 0));
    $totalQty = $rincian->sum('jumlah_dipesan');
    $totalDiterima = $rincian->sum('jumlah_diterima');
    $status = strtolower((string) ($row->status ?? 'draft'));

    return [
      'id' => $row->id,
      'nomor_po' => $row->nomor_po,
      'pemasok_nama' => $row->pemasok->nama_pemasok ?? '-',
      'pemasok_kode' => $row->pemasok->kode_pemasok ?? '',
      'tanggal_pesan' => $row->tanggal_pesan ? $row->tanggal_pesan->format('d M Y') : '-',
      'status' => $status,
      'pembuat' => $row->pembuat->nama_lengkap ?? '-',
      'penyetuju' => $row->penyetuju->nama_lengkap ?? '-',
      'total_item' => $rincian->count(),
      'total_qty' => (int) $totalQty,
      'total_diterima' => (int) $totalDiterima,
      'total_nilai' => (float) $totalNilai,
      'can_approve' => $status === 'draft' && ($user?->can('approve', $row) ?? ($user?->can('update', $row) ?? false)),
      'can_delete' => in_array($status, ['draft', 'dibatalkan'], true) && ($user?->can('delete', $row) ?? false),
      'approve_url' => route('pesanan-pembelian.approve', $row->id),
      'delete_url' => route('pesanan-pembelian.destroy', $row->id),
      'rincian' => $rincian->map(fn($r) => [
        'kode_sku' => $r->barang->kode_sku ?? '-',
        'nama_barang' => $r->barang->nama_barang ?? '-',
        'satuan' => $r->barang->satuan ?? 'Pcs',
        'jumlah_dipesan' => (int) ($r->jumlah_dipesan ?? 0),
        'jumlah_diterima' => (int) ($r->jumlah_diterima ?? 0),
        'harga_satuan' => (float) ($r->harga_satuan ?? 0),
      ])->values(),
    ];
  })->values();

  $barangOptions = $barangCollection->map(fn($b) => [
    'id' => (string) $b->id,
    'label' => $b->nama_barang . ' (' . ($b->satuan ?? 'Pcs') . ')',
    'sub' => $b->kode_sku ?? '',
  ])->values();

  $pemasokOptions = $pemasokCollection->map(fn($p) => [
    'id' => (string) $p->id,
    'label' => $p->nama_pemasok,
    'sub' => $p->kode_pemasok ?? '',
  ])->values();

  $defaultDate = now()->format('Y-m-d');
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($poArray) }},
      searchKeys: ['nomor_po', 'pemasok_nama', 'pemasok_kode'],
      filterKey: 'status',
      defaultSort: 'nomor_po',
      defaultDir: 'desc',
      perPage: 10
    }),

    barangOptions: {{ Js::from($barangOptions) }},
    defaultDate: @js($defaultDate),

    // Modal States
    addModal: false,
    detailModal: false,
    deleteModal: false,

    // Toast
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    // Form State
    nextRowId: 2,
    formItems: [{ _uid: 1, barang_id: '', jumlah_dipesan: 1, harga_satuan: 0 }],
    selectedPemasokId: @js((string) old('pemasok_id', '')),
    selectedDate: @js((string) old('tanggal_pesan', $defaultDate)),

    // Detail & Delete State
    detailData: null,
    deleteUrl: '',
    deleteName: '',

    get countDraft() {
      return this.rows.filter(r => r.status === 'draft').length;
    },
    get countDisetujui() {
      return this.rows.filter(r => r.status === 'disetujui').length;
    },
    get grandTotalNilai() {
      return this.rows.reduce((sum, r) => sum + (r.total_nilai || 0), 0);
    },
    get isFormValid() {
      return Boolean(this.selectedPemasokId)
        && Boolean(this.selectedDate)
        && this.formItems.length > 0
        && this.formItems.every(i => Boolean(i.barang_id) && (Number(i.jumlah_dipesan) || 0) >= 1);
    },

    formatRupiah(val) {
      return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
    },

    statusBadgeClass(status) {
      if (status === 'disetujui' || status === 'selesai') return 'bg-emerald-50/80 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400 dark:ring-emerald-500/30';
      if (status === 'diterima_sebagian') return 'bg-blue-50/80 text-blue-700 ring-blue-200/80 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30';
      if (status === 'dibatalkan') return 'bg-rose-50/80 text-rose-700 ring-rose-200/80 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/30';
      return 'bg-amber-50/80 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/30';
    },

    statusDotClass(status) {
      if (status === 'disetujui' || status === 'selesai') return 'bg-emerald-500';
      if (status === 'diterima_sebagian') return 'bg-blue-500';
      if (status === 'dibatalkan') return 'bg-rose-500';
      return 'bg-amber-500';
    },

    statusLabel(status) {
      const map = {
        draft: 'Draft',
        disetujui: 'Disetujui',
        diterima_sebagian: 'Diterima Sebagian',
        selesai: 'Selesai',
        dibatalkan: 'Dibatalkan',
      };
      return map[status] || status;
    },

    openAddModal() {
      @if(!$canCreatePo)
        return;
      @endif
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.addModal = true;
    },
    closeAddModal() {
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.addModal = false;
    },
    resetForm() {
      this.nextRowId = 2;
      this.formItems = [{ _uid: 1, barang_id: '', jumlah_dipesan: 1, harga_satuan: 0 }];
      this.selectedPemasokId = '';
      this.selectedDate = this.defaultDate;
    },

    addItemRow() {
      window.dispatchEvent(new CustomEvent('wms-close-pickers'));
      this.formItems.push({ _uid: this.nextRowId++, barang_id: '', jumlah_dipesan: 1, harga_satuan: 0 });
    },
    removeItemRow(index) {
      if (this.formItems.length > 1) {
        window.dispatchEvent(new CustomEvent('wms-close-pickers'));
        this.formItems.splice(index, 1);
      }
    },
    get formTotal() {
      return this.formItems.reduce((sum, i) => sum + ((Number(i.jumlah_dipesan) || 0) * (Number(i.harga_satuan) || 0)), 0);
    },

    openDetail(item) {
      this.detailData = item;
      this.detailModal = true;
    },
    openDelete(item) {
      if (!item || !item.can_delete) return;
      this.deleteUrl = item.delete_url;
      this.deleteName = item.nomor_po;
      this.deleteModal = true;
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="window.dispatchEvent(new CustomEvent('wms-close-pickers')); addModal = false; detailModal = false; deleteModal = false"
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
      <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Pesanan Pembelian (PO)</h1>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Buat, setujui, dan pantau pesanan pembelian barang ke pemasok.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      @if($canViewPemasok)
        <a href="{{ route('pemasok.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
          <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
          Data Pemasok
        </a>
      @endif

      @if($canCreatePo)
        <button
          type="button"
          @click="openAddModal()"
          class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.98]"
        >
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
          Buat PO Baru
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
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-blue-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total PO</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white tabular-nums" x-text="rows.length.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-amber-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Draft (Pending)</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white tabular-nums" x-text="countDraft.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-emerald-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Siap Diterima</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white tabular-nums" x-text="countDisetujui.toLocaleString('id-ID')"></p>
      </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-xs transition hover:border-purple-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400">
        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Nilai PO</p>
        <p class="truncate text-lg font-bold text-gray-900 dark:text-white tabular-nums" x-text="formatRupiah(grandTotalNilai)"></p>
      </div>
    </div>
  </div>

  <!-- ===================== COMPONENT DATATABLE ===================== -->
  <x-datatable
    search-placeholder="Cari nomor PO atau nama pemasok..."
    filter-label="Semua Status"
    :filter-options="$statusOptions"
    empty-title="Belum ada pesanan pembelian"
    empty-subtitle="Klik Buat PO Baru untuk memulai pencatatan transaksi barang masuk."
    empty-action="openAddModal()"
    empty-action-label="+ Buat PO Pertama"
    :columns="[
      ['label' => 'Nomor PO & Tanggal', 'sort' => 'nomor_po'],
      ['label' => 'Pemasok', 'sort' => 'pemasok_nama'],
      ['label' => 'Progres Terima', 'sort' => 'total_diterima'],
      ['label' => 'Total Nilai', 'sort' => 'total_nilai', 'align' => 'right'],
      ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
      ['label' => 'Aksi', 'align' => 'right'],
    ]"
  >
    <template x-for="item in paginatedRows" :key="item.id">
      <tr class="group transition-colors duration-150 hover:bg-blue-50/40 dark:hover:bg-gray-800/40">

        <!-- Kolom 1: Nomor PO & Tanggal -->
        <td class="px-5 py-3.5">
          <div class="flex items-center gap-3.5">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30">
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
            </div>
            <div class="min-w-0">
              <p class="font-mono text-sm font-bold text-gray-900 dark:text-white" x-text="item.nomor_po"></p>
              <p class="mt-0.5 text-xs text-gray-400" x-text="item.tanggal_pesan + ' • ' + item.total_item + ' item'"></p>
            </div>
          </div>
        </td>

        <!-- Kolom 2: Pemasok -->
        <td class="px-5 py-3.5">
          <div class="min-w-0">
            <p class="truncate font-semibold text-gray-800 dark:text-gray-200" x-text="item.pemasok_nama"></p>
            <p class="font-mono text-[11px] text-gray-400" x-text="item.pemasok_kode || '-'"></p>
          </div>
        </td>

        <!-- Kolom 3: Progres Terima + Progress Bar -->
        <td class="px-5 py-3.5">
          <div class="w-36">
            <div class="flex items-baseline justify-between text-xs">
              <span class="font-semibold text-gray-700 dark:text-gray-300 tabular-nums" x-text="item.total_diterima + ' / ' + item.total_qty"></span>
              <span class="text-[11px] text-gray-400 tabular-nums" x-text="(item.total_qty > 0 ? Math.min(100, Math.round((item.total_diterima / item.total_qty) * 100)) : 0) + '%'"></span>
            </div>
            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
              <div
                class="h-full rounded-full transition-all duration-300"
                :class="item.total_diterima >= item.total_qty && item.total_qty > 0 ? 'bg-emerald-500' : (item.total_diterima > 0 ? 'bg-blue-500' : 'bg-gray-300 dark:bg-gray-700')"
                :style="'width: ' + (item.total_qty > 0 ? Math.min(100, Math.round((item.total_diterima / item.total_qty) * 100)) : 0) + '%'"
              ></div>
            </div>
          </div>
        </td>

        <!-- Kolom 4: Total Nilai -->
        <td class="px-5 py-3.5 text-right font-bold tabular-nums text-gray-900 dark:text-white" x-text="formatRupiah(item.total_nilai)"></td>

        <!-- Kolom 5: Status -->
        <td class="px-5 py-3.5 text-center">
          <span
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
            :class="statusBadgeClass(item.status)"
          >
            <span class="size-1.5 rounded-full" :class="statusDotClass(item.status)"></span>
            <span x-text="statusLabel(item.status)"></span>
          </span>
        </td>

        <!-- Kolom 6: Tombol Aksi Ikon Minimalis -->
        <td class="px-5 py-3.5 text-right">
          <div class="inline-flex items-center justify-end gap-1">
            <button
              type="button"
              @click="openDetail(item)"
              title="Lihat detail PO"
              class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 dark:hover:border-blue-500/30 dark:hover:bg-blue-500/15 dark:hover:text-blue-400"
            >
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            </button>

            <template x-if="item.can_approve">
              <form
                :action="item.approve_url"
                method="POST"
                @submit="if (!confirm('Setujui PO ' + item.nomor_po + '?')) $event.preventDefault()"
                class="inline"
              >
                @csrf @method('PATCH')
                <button
                  type="submit"
                  title="Setujui PO"
                  class="flex size-8 items-center justify-center rounded-lg border border-transparent text-emerald-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 dark:hover:border-emerald-500/30 dark:hover:bg-emerald-500/15 dark:hover:text-emerald-400"
                >
                  <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                </button>
              </form>
            </template>

            <template x-if="item.can_delete">
              <button
                type="button"
                @click="openDelete(item)"
                title="Hapus PO"
                class="flex size-8 items-center justify-center rounded-lg border border-transparent text-gray-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
              >
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
              </button>
            </template>
          </div>
        </td>
      </tr>
    </template>
  </x-datatable>

  <!-- ===================== MODAL BUAT PO BARU ===================== -->
  @if($canCreatePo)
  <div
    x-show="addModal"
    x-transition.opacity.duration.200ms
    style="display: none;"
    @mousedown.self="closeAddModal()"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
  >
    <div
      @mousedown.stop
      x-show="addModal"
      x-transition:enter="transition ease-out duration-200"
      x-transition:enter-start="opacity-0 scale-95 translate-y-2"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      style="max-width: 860px;"
      class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900"
    >
      <!-- Header Modal -->
      <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
        <div class="flex items-center gap-3">
          <div class="flex size-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-600/20">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
          </div>
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Buat Pesanan Pembelian (PO)</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">Lengkapi informasi dokumen dan daftar barang yang akan dipesan ke pemasok.</p>
          </div>
        </div>
        <button
          type="button"
          @click="closeAddModal()"
          class="flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-200/70 hover:text-gray-600 dark:hover:bg-gray-800"
        >
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- Body Form -->
      <form action="{{ route('pesanan-pembelian.store') }}" method="POST" class="flex flex-1 flex-col overflow-hidden">
        @csrf
        <div
          @scroll="window.dispatchEvent(new CustomEvent('wms-close-pickers'))"
          class="flex-1 space-y-6 overflow-y-auto px-6 py-5"
        >

          <!-- Bagian 1: Informasi Dokumen -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <!-- Nomor PO -->
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                Nomor PO <span class="text-rose-500">*</span>
              </label>
              <input
                type="text"
                name="nomor_po"
                value="{{ old('nomor_po', $suggestedNomorPo ?? '') }}"
                required
                class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 font-mono text-sm font-semibold text-gray-900 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/15 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
              />
            </div>

            <!-- Helper Dropdown Pemasok -->
            <div data-picker="pemasok" @wms-change="if ($event.target.closest('[data-picker=pemasok]')) selectedPemasokId = String($event.detail.value ?? '')">
              <div class="mb-1.5 flex items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                  Pemasok (Supplier) <span class="text-rose-500">*</span>
                </label>
                @if($canViewPemasok)
                  <a
                    href="{{ route('pemasok.index') }}"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 transition hover:text-blue-700 hover:underline dark:text-blue-400"
                  >
                    <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Add Pemasok
                  </a>
                @endif
              </div>
              <x-select-search
                name="pemasok_id"
                model="selectedPemasokId"
                :options="$pemasokOptions"
                placeholder="-- Pilih Pemasok --"
                search-placeholder="Cari kode atau nama pemasok..."
                empty-text="Pemasok tidak ditemukan"
                :required="true"
              />
            </div>

            <!-- Helper Date Picker Tanggal Pesan -->
            <div data-picker="tanggal" @wms-change="if ($event.target.closest('[data-picker=tanggal]')) selectedDate = String($event.detail.value ?? '')">
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                Tanggal Pesan <span class="text-rose-500">*</span>
              </label>
              <x-date-picker
                name="tanggal_pesan"
                model="selectedDate"
                :required="true"
              />
            </div>
          </div>

          <!-- Bagian 2: Tabel Daftar Barang -->
          <div>
            <div class="mb-2.5 flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-400">
                  Daftar Barang <span class="text-rose-500">*</span>
                </label>
                <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400" x-text="formItems.length + ' item'"></span>
              </div>
              <div class="flex items-center gap-2">
                <a
                  href="{{ route('barang.index') }}"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                  <svg class="size-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                  Add Barang
                </a>
                <button
                  type="button"
                  @click="addItemRow()"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-600 transition hover:bg-blue-100 active:scale-[0.98] dark:bg-blue-500/15 dark:text-blue-400"
                >
                  <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                  Tambah Baris
                </button>
              </div>
            </div>

            <div class="overflow-visible rounded-2xl border border-gray-200 dark:border-gray-800">
              <div class="overflow-x-auto overflow-y-visible">
                <table class="w-full text-left text-sm">
                  <thead class="border-b border-gray-200 bg-gray-50 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/60 dark:text-gray-400">
                    <tr>
                      <th class="px-3.5 py-2.5" style="min-width: 240px;">Barang (SKU)</th>
                      <th class="px-3 py-2.5 text-center" style="width: 100px;">Qty</th>
                      <th class="px-3 py-2.5" style="width: 165px;">Harga Satuan</th>
                      <th class="px-3 py-2.5 text-right" style="width: 145px;">Subtotal</th>
                      <th class="px-3 py-2.5 text-center" style="width: 52px;"></th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
                    <template x-for="(row, index) in formItems" :key="row._uid">
                      <tr class="transition hover:bg-gray-50/60 dark:hover:bg-gray-800/30">
                        <!-- Helper Dropdown Barang -->
                        <td class="px-3.5 py-2.5" @wms-change.stop="row.barang_id = String($event.detail.value ?? '')">
                          <x-select-search
                            name-binding="'items[' + index + '][barang_id]'"
                            model="row.barang_id"
                            :options="$barangOptions"
                            placeholder="-- Pilih Barang --"
                            search-placeholder="Cari SKU atau nama barang..."
                            empty-text="Barang tidak ditemukan"
                            :required="true"
                            height-class="h-10"
                            text-class="text-xs"
                          />
                          <div class="mt-1 flex justify-end">
                            <a
                              href="{{ route('barang.index') }}"
                              class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-600 hover:underline dark:text-blue-400"
                            >
                              + Add Barang
                            </a>
                          </div>
                        </td>

                        <!-- Qty -->
                        <td class="px-3 py-2.5">
                          <input
                            type="number"
                            :name="'items[' + index + '][jumlah_dipesan]'"
                            x-model.number="row.jumlah_dipesan"
                            min="1"
                            required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-2.5 text-center text-xs font-semibold tabular-nums text-gray-900 outline-none transition focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </td>

                        <!-- Harga Satuan -->
                        <td class="px-3 py-2.5">
                          <div class="relative">
                            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[11px] font-semibold text-gray-400">Rp</span>
                            <input
                              type="number"
                              :name="'items[' + index + '][harga_satuan]'"
                              x-model.number="row.harga_satuan"
                              min="0"
                              step="0.01"
                              placeholder="0"
                              required
                              class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 pr-3 pl-9 text-right text-xs font-semibold tabular-nums text-gray-900 outline-none transition focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                          </div>
                        </td>

                        <!-- Subtotal -->
                        <td class="px-3 py-2.5 text-right text-xs font-bold tabular-nums text-gray-900 dark:text-white">
                          <span x-text="formatRupiah((Number(row.jumlah_dipesan) || 0) * (Number(row.harga_satuan) || 0))"></span>
                        </td>

                        <!-- Tombol Hapus Baris -->
                        <td class="px-3 py-2.5 text-center">
                          <button
                            type="button"
                            @click="removeItemRow(index)"
                            :disabled="formItems.length === 1"
                            title="Hapus baris"
                            class="inline-flex size-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
                          >
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                          </button>
                        </td>
                      </tr>
                    </template>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer Modal: Total & Tombol Simpan -->
        <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-gray-800/40">
          <div class="flex items-baseline gap-2">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Estimasi PO:</span>
            <span class="text-xl font-extrabold tracking-tight text-blue-600 tabular-nums dark:text-blue-400" x-text="formatRupiah(formTotal)"></span>
          </div>
          <div class="flex items-center justify-end gap-2.5">
            <button
              type="button"
              @click="closeAddModal()"
              class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="!isFormValid"
              class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
            >
              <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              Simpan PO
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
  @endif

  <!-- ===================== MODAL DETAIL PO ===================== -->
  <div
    x-show="detailModal"
    x-transition.opacity.duration.200ms
    style="display: none;"
    @mousedown.self="detailModal = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
  >
    <div
      @mousedown.stop
      x-show="detailModal"
      x-transition:enter="transition ease-out duration-200"
      x-transition:enter-start="opacity-0 scale-95 translate-y-2"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      style="max-width: 680px;"
      class="w-full rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900"
    >
      <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
          <h3 class="font-mono text-lg font-bold text-gray-900 dark:text-white" x-text="detailData?.nomor_po"></h3>
          <p class="text-xs text-gray-500" x-text="(detailData?.pemasok_nama || '-') + ' • ' + (detailData?.tanggal_pesan || '-')"></p>
        </div>
        <button type="button" @click="detailModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-gray-100 text-gray-400 uppercase dark:border-gray-800">
            <tr>
              <th class="py-2.5">Barang</th>
              <th class="py-2.5 text-center">Dipesan</th>
              <th class="py-2.5 text-center">Diterima</th>
              <th class="py-2.5 text-right">Harga</th>
              <th class="py-2.5 text-right">Subtotal</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <template x-for="(r, idx) in (detailData?.rincian || [])" :key="idx">
              <tr>
                <td class="py-2.5">
                  <p class="font-semibold text-gray-800 dark:text-gray-200" x-text="r.nama_barang"></p>
                  <p class="font-mono text-[11px] text-gray-400" x-text="r.kode_sku"></p>
                </td>
                <td class="py-2.5 text-center tabular-nums" x-text="r.jumlah_dipesan + ' ' + r.satuan"></td>
                <td class="py-2.5 text-center tabular-nums" x-text="r.jumlah_diterima + ' ' + r.satuan"></td>
                <td class="py-2.5 text-right tabular-nums" x-text="formatRupiah(r.harga_satuan)"></td>
                <td class="py-2.5 text-right font-semibold tabular-nums" x-text="formatRupiah(r.jumlah_dipesan * r.harga_satuan)"></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3 text-sm dark:border-gray-800">
        <span class="text-xs text-gray-500" x-text="'Dibuat: ' + (detailData?.pembuat || '-') + ' | Disetujui: ' + (detailData?.penyetuju || '-')"></span>
        <span class="text-base font-bold text-gray-900 dark:text-white tabular-nums" x-text="formatRupiah(detailData?.total_nilai)"></span>
      </div>
    </div>
  </div>

  <!-- ===================== MODAL KONFIRMASI HAPUS ===================== -->
  <div
    x-show="deleteModal"
    x-transition.opacity.duration.200ms
    style="display: none;"
    @mousedown.self="deleteModal = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
  >
    <div
      @mousedown.stop
      x-show="deleteModal"
      x-transition:enter="transition ease-out duration-200"
      x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      style="max-width: 400px;"
      class="w-full rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-2xl dark:border-gray-800 dark:bg-gray-900"
    >
      <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
      </div>
      <h3 class="text-base font-bold text-gray-900 dark:text-white">Hapus Pesanan Pembelian?</h3>
      <p class="mt-1.5 text-sm text-gray-500">PO <strong class="font-mono text-gray-800 dark:text-gray-200" x-text="deleteName"></strong> akan dihapus permanen.</p>
      <form :action="deleteUrl" method="POST" class="mt-6 flex gap-2.5">
        @csrf @method('DELETE')
        <button type="button" @click="deleteModal = false" class="flex-1 rounded-xl border border-gray-200 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Batal</button>
        <button type="submit" class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700">Ya, Hapus</button>
      </form>
    </div>
  </div>

</div>
@endsection