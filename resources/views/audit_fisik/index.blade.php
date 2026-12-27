@extends('layouts.app')

@section('title', 'Audit Fisik (Stocktake) - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canCreateAudit = $user?->can('create', \App\Models\PenghitunganFisik::class) ?? false;

  $statusOptions = [
    ['id' => 'DRAFT', 'nama' => 'Draft'],
    ['id' => 'BERLANGSUNG', 'nama' => 'Berlangsung'],
    ['id' => 'DISETUJUI', 'nama' => 'Disetujui'],
  ];

  $auditArray = collect($auditList ?? [])->map(function ($row) use ($user) {
    $rincian = $row->rincian->map(function ($r) {
      $sistem = (int) $r->jumlah_sistem;
      $fisik = (int) $r->jumlah_fisik;
      return [
        'id' => $r->id,
        'kode_sku' => $r->stokPersediaan->barang->kode_sku ?? '-',
        'nama_barang' => $r->stokPersediaan->barang->nama_barang ?? '-',
        'kode_rak' => $r->stokPersediaan->lokasiRak->kode_rak ?? '-',
        'nomor_kelompok' => $r->stokPersediaan->nomor_kelompok ?? '-',
        'jumlah_sistem' => $sistem,
        'jumlah_fisik' => $fisik,
        'selisih' => $fisik - $sistem,
        'catatan' => $r->catatan ?? '',
      ];
    })->values();

    $status = strtoupper((string) ($row->status ?? 'DRAFT'));

    return [
      'id' => $row->id,
      'nomor_audit' => $row->nomor_audit,
      'gudang' => $row->gudang->nama_gudang ?? '-',
      'tanggal_audit' => $row->tanggal_audit ? \Illuminate\Support\Carbon::parse($row->tanggal_audit)->format('d M Y') : '-',
      'status' => $status,
      'pembuat' => $row->pembuat->nama_lengkap ?? '-',
      'penyetuju' => $row->penyetuju->nama_lengkap ?? '-',
      'total_item' => $rincian->count(),
      'total_selisih' => (int) $rincian->sum(fn($x) => abs($x['selisih'])),
      'can_mulai' => ($user?->can('mulai', $row) ?? false) && $status === 'DRAFT',
      'can_update_rincian' => ($user?->can('updateRincian', $row) ?? false) && $status === 'BERLANGSUNG',
      'can_setujui' => ($user?->can('setujui', $row) ?? false) && $status === 'BERLANGSUNG',
      'can_delete' => ($user?->can('delete', $row) ?? false) && $status !== 'DISETUJUI',
      'mulai_url' => route('audit-fisik.mulai', $row->id),
      'rincian_url' => route('audit-fisik.update-rincian', $row->id),
      'setujui_url' => route('audit-fisik.setujui', $row->id),
      'delete_url' => route('audit-fisik.destroy', $row->id),
      'rincian' => $rincian,
    ];
  })->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($auditArray) }},
      searchKeys: ['nomor_audit', 'gudang', 'pembuat'],
      filterKey: 'status',
      defaultSort: 'nomor_audit',
      defaultDir: 'desc',
      perPage: 10
    }),

    addModal: false,
    rincianModal: false,
    activeAudit: null,
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    get countDraft() { return this.rows.filter(r => r.status === 'DRAFT').length; },
    get countBerlangsung() { return this.rows.filter(r => r.status === 'BERLANGSUNG').length; },
    get countDisetujui() { return this.rows.filter(r => r.status === 'DISETUJUI').length; },
    get totalSelisihAll() { return this.rows.reduce((s, r) => s + (r.total_selisih || 0), 0); },

    statusClass(st) {
      if (st === 'DISETUJUI') return 'bg-emerald-50 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/30';
      if (st === 'BERLANGSUNG') return 'bg-amber-50 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/30';
      return 'bg-gray-100 text-gray-700 ring-gray-200/80 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700';
    },
    dotClass(st) {
      if (st === 'DISETUJUI') return 'bg-emerald-500';
      if (st === 'BERLANGSUNG') return 'bg-amber-500';
      return 'bg-gray-500';
    },
    openRincian(audit) {
      this.activeAudit = JSON.parse(JSON.stringify(audit));
      this.rincianModal = true;
    },
    selisihRow(r) {
      return (parseInt(r.jumlah_fisik, 10) || 0) - (parseInt(r.jumlah_sistem, 10) || 0);
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="addModal = false; rincianModal = false"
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
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Audit Fisik (Stocktake)</h1>
        <span class="hidden items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200/80 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/30 sm:inline-flex">
          <span class="size-1.5 rounded-full bg-indigo-500"></span>
          Stock Opname
        </span>
      </div>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        Kunci rak sementara, catat hasil hitung fisik, lalu setujui penyesuaian stok.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      @if(\Illuminate\Support\Facades\Route::has('kartu-stok.index'))
        <a
          href="{{ route('kartu-stok.index') }}"
          class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
        >
          ← Kartu Stok
        </a>
      @endif

      @if($canCreateAudit)
        <button
          type="button"
          @click="addModal = true"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:from-blue-700 hover:to-indigo-700"
        >
          <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
          </svg>
          Buat Sesi Audit
        </button>
      @endif
    </div>
  </div>

  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-bold">Periksa kembali input sesi audit:</p>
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
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-slate-500 to-gray-700"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Draft</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-200">📝</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-gray-900 tabular-nums dark:text-white" x-text="countDraft"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Belum dimulai</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Berlangsung</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">🔒</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-amber-600 tabular-nums" x-text="countBerlangsung"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Rak sedang dikunci</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Disetujui</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/70">✓</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-emerald-600 tabular-nums" x-text="countDisetujui"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Stok disesuaikan</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-blue-600"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Akumulasi Selisih</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-200/70">Δ</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-indigo-600 tabular-nums" x-text="totalSelisihAll.toLocaleString('id-ID')"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Total deviasi unit</p>
    </div>
  </div>

  <!-- Datatable -->
  <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900">
    <x-datatable
      search-placeholder="Cari nomor audit, gudang, atau petugas..."
      filter-label="Semua Status"
      :filter-options="$statusOptions"
      empty-title="Belum ada sesi audit fisik"
      empty-subtitle="Buat sesi audit untuk mencocokkan stok sistem dengan kondisi rak."
      :columns="[
        ['label' => 'No. Audit & Tanggal', 'sort' => 'nomor_audit'],
        ['label' => 'Gudang', 'sort' => 'gudang'],
        ['label' => 'Item / Selisih', 'sort' => 'total_item', 'align' => 'center'],
        ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
        ['label' => 'Aksi', 'align' => 'right'],
      ]"
    >
      <template x-for="item in paginatedRows" :key="item.id">
        <tr class="transition-colors hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
          <td class="px-5 py-3.5">
            <p class="font-mono text-sm font-bold text-gray-900 dark:text-white" x-text="item.nomor_audit"></p>
            <p class="mt-0.5 text-[11px] text-gray-400" x-text="item.tanggal_audit"></p>
          </td>
          <td class="px-5 py-3.5">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200" x-text="item.gudang"></p>
            <p class="mt-0.5 text-[11px] text-gray-400" x-text="'Petugas: ' + item.pembuat"></p>
          </td>
          <td class="px-5 py-3.5 text-center font-mono text-xs tabular-nums">
            <p class="font-bold text-gray-800 dark:text-gray-200" x-text="item.total_item + ' item'"></p>
            <span
              class="mt-1 inline-flex rounded-md px-1.5 py-0.5 text-[11px] font-semibold"
              :class="item.total_selisih > 0 ? 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200/70' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
              x-text="'Δ ' + item.total_selisih"
            ></span>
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
                @click="openRincian(item)"
                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
              >
                Rincian
              </button>

              <template x-if="item.can_mulai">
                <form :action="item.mulai_url" method="POST" class="inline">
                  @csrf @method('PATCH')
                  <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-indigo-700">
                    Mulai Audit
                  </button>
                </form>
              </template>

              <template x-if="item.can_setujui">
                <form
                  :action="item.setujui_url"
                  method="POST"
                  class="inline"
                  onsubmit="return confirm('Setujui penyesuaian stok audit ini? Mutasi stok akan dicatat otomatis.')"
                >
                  @csrf @method('PATCH')
                  <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-emerald-700">
                    Setujui
                  </button>
                </form>
              </template>

              <template x-if="item.can_delete">
                <form
                  :action="item.delete_url"
                  method="POST"
                  class="inline"
                  onsubmit="return confirm('Hapus sesi audit ini?')"
                >
                  @csrf @method('DELETE')
                  <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-600 ring-1 ring-inset ring-rose-200/70 transition hover:bg-rose-100">
                    Hapus
                  </button>
                </form>
              </template>
            </div>
          </td>
        </tr>
      </template>
    </x-datatable>
  </div>

  <!-- Modal Buat Audit -->
  @if($canCreateAudit)
  <template x-teleport="body">
    <div
      x-show="addModal"
      x-transition
      style="display: none;"
      @mousedown.self="addModal = false"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 480px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/50">
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Buat Sesi Audit Fisik</h3>
            <p class="text-[11px] text-gray-400">Snapshot stok sistem akan dibuat otomatis</p>
          </div>
          <button type="button" @click="addModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700">✕</button>
        </div>

        <form action="{{ route('audit-fisik.store') }}" method="POST" class="space-y-4 p-6">
          @csrf
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nomor Audit *</label>
            <input type="text" name="nomor_audit" value="{{ old('nomor_audit', $suggestedNomorAudit) }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 font-mono text-sm font-bold text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Gudang *</label>
            <select name="gudang_id" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
              @foreach($gudangList as $g)
                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal Audit *</label>
            <input type="date" name="tanggal_audit" value="{{ old('tanggal_audit', date('Y-m-d')) }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
          </div>
          <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
            <button type="button" @click="addModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
            <button type="submit" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-blue-700 hover:to-indigo-700">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </template>
  @endif

  <!-- Modal Rincian Hitung -->
  <template x-teleport="body">
    <div
      x-show="rincianModal"
      x-transition
      style="display: none;"
      @mousedown.self="rincianModal = false"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 840px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/50">
          <div>
            <div class="flex items-center gap-2">
              <h3 class="font-mono text-base font-extrabold text-gray-900 dark:text-white" x-text="activeAudit?.nomor_audit"></h3>
              <template x-if="activeAudit?.status">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset" :class="statusClass(activeAudit.status)" x-text="activeAudit.status"></span>
              </template>
            </div>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="(activeAudit?.gudang || '') + ' • ' + (activeAudit?.tanggal_audit || '') + (activeAudit?.penyetuju && activeAudit?.penyetuju !== '-' ? ' • Disetujui: ' + activeAudit.penyetuju : '')"></p>
          </div>
          <button type="button" @click="rincianModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700">✕</button>
        </div>

        <form :action="activeAudit?.rincian_url || '#'" method="POST" class="p-6">
          @csrf @method('PATCH')
          <div class="max-h-80 overflow-y-auto rounded-2xl border border-gray-200/80 dark:border-gray-800">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase dark:bg-gray-800/70 dark:text-gray-400">
                <tr>
                  <th class="px-4 py-2.5">Barang / Batch</th>
                  <th class="px-3 py-2.5">Rak</th>
                  <th class="px-3 py-2.5 text-center">Sistem</th>
                  <th class="px-3 py-2.5 text-center">Fisik</th>
                  <th class="px-3 py-2.5 text-center">Selisih</th>
                  <th class="px-4 py-2.5">Catatan</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <template x-for="(r, idx) in (activeAudit?.rincian || [])" :key="r.id">
                  <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                    <td class="px-4 py-2.5">
                      <p class="font-bold text-gray-800 dark:text-gray-200" x-text="r.nama_barang"></p>
                      <p class="font-mono text-[10px] text-gray-400" x-text="r.kode_sku + ' • ' + r.nomor_kelompok"></p>
                    </td>
                    <td class="px-3 py-2.5">
                      <span class="rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-[11px] font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300" x-text="r.kode_rak"></span>
                    </td>
                    <td class="px-3 py-2.5 text-center font-mono font-semibold text-gray-700 tabular-nums dark:text-gray-300" x-text="r.jumlah_sistem"></td>
                    <td class="px-3 py-2.5 text-center">
                      <input type="hidden" :name="`items[${idx}][id]`" :value="r.id">
                      <input
                        type="number"
                        min="0"
                        :name="`items[${idx}][jumlah_fisik]`"
                        x-model.number="r.jumlah_fisik"
                        :disabled="!activeAudit?.can_update_rincian"
                        class="h-8 w-20 rounded-lg border border-gray-200 bg-white px-2 text-center font-mono font-bold tabular-nums outline-none focus:border-blue-500 disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:disabled:bg-gray-800/50"
                      >
                    </td>
                    <td class="px-3 py-2.5 text-center font-mono text-[11px] font-extrabold tabular-nums">
                      <span
                        class="inline-flex rounded-full px-2 py-0.5"
                        :class="selisihRow(r) === 0 ? 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' : (selisihRow(r) > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700')"
                        x-text="(selisihRow(r) > 0 ? '+' : '') + selisihRow(r)"
                      ></span>
                    </td>
                    <td class="px-4 py-2.5">
                      <input
                        type="text"
                        :name="`items[${idx}][catatan]`"
                        x-model="r.catatan"
                        :disabled="!activeAudit?.can_update_rincian"
                        placeholder="Catatan..."
                        class="h-8 w-full rounded-lg border border-gray-200 bg-white px-2.5 text-xs outline-none focus:border-blue-500 disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:disabled:bg-gray-800/50"
                      >
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>

          <div class="mt-4 flex justify-end gap-2">
            <button type="button" @click="rincianModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Tutup</button>
            <template x-if="activeAudit?.can_update_rincian">
              <button type="submit" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-blue-700 hover:to-indigo-700">
                Simpan Hitung
              </button>
            </template>
          </div>
        </form>
      </div>
    </div>
  </template>
</div>
@endsection