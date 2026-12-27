@extends('layouts.app')

@section('title', 'Surat Jalan & Pengiriman - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canCreateSj = $user?->can('create', \App\Models\SuratJalan::class) ?? false;

  $statusOptions = [
    ['id' => 'SIAP_KIRIM', 'nama' => 'Siap Kirim'],
    ['id' => 'TERKIRIM', 'nama' => 'Terkirim'],
  ];

  $suratJalanCollection = collect($suratJalan ?? []);
  $soSiapKirimCollection = collect($soSiapKirim ?? []);

  $sjArray = $suratJalanCollection->map(function ($row) use ($user) {
    $so = $row->pesananPenjualan;
    $rincian = $so ? collect($so->rincian ?? []) : collect();
    $totalQty = (int) $rincian->sum('jumlah_dipesan');
    $status = strtoupper((string) ($row->status ?? 'SIAP_KIRIM'));

    return [
      'id' => $row->id,
      'nomor_surat_jalan' => $row->nomor_surat_jalan,
      'nomor_so' => $so->nomor_so ?? '-',
      'status_so' => $so->status ?? '-',
      'pelanggan_nama' => $so->pelanggan->nama_pelanggan ?? '-',
      'pelanggan_alamat' => $so->pelanggan->alamat ?? '-',
      'tanggal_kirim' => $row->tanggal_kirim ? \Illuminate\Support\Carbon::parse($row->tanggal_kirim)->format('d M Y') : '-',
      'nama_pengemudi' => $row->nama_pengemudi,
      'nomor_kendaraan' => $row->nomor_kendaraan,
      'status' => $status,
      'pengirim' => $row->pengirim->nama_lengkap ?? '-',
      'total_item' => $rincian->count(),
      'total_qty' => $totalQty,
      'can_terkirim' => $status !== 'TERKIRIM' && ($user?->can('tandaiTerkirim', $row) ?? ($user?->can('update', $row) ?? false)),
      'can_delete' => $status !== 'TERKIRIM' && ($user?->can('delete', $row) ?? false),
      'terkirim_url' => route('surat-jalan.terkirim', $row->id),
      'delete_url' => route('surat-jalan.destroy', $row->id),
      'rincian' => $rincian->map(fn($r) => [
        'kode_sku' => $r->barang->kode_sku ?? '-',
        'nama_barang' => $r->barang->nama_barang ?? '-',
        'satuan' => $r->barang->satuan ?? 'Pcs',
        'jumlah_dipesan' => (int) ($r->jumlah_dipesan ?? 0),
        'jumlah_diambil' => (int) ($r->jumlah_diambil ?? 0),
      ])->values(),
    ];
  })->values();

  $soOptions = $soSiapKirimCollection->map(function ($so) {
    $rincian = collect($so->rincian ?? []);
    $qty = (int) $rincian->sum('jumlah_dipesan');
    return [
      'id' => (string) $so->id,
      'label' => ($so->nomor_so ?? '-') . ' - ' . ($so->pelanggan->nama_pelanggan ?? '-'),
      'sub' => $rincian->count() . ' item • ' . $qty . ' unit (DIKEMAS)',
    ];
  })->values();

  $defaultSoId = (string) old('pesanan_penjualan_id', $soOptions->first()['id'] ?? '');
  $defaultDate = now()->format('Y-m-d');
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($sjArray) }},
      searchKeys: ['nomor_surat_jalan', 'nomor_so', 'pelanggan_nama', 'nama_pengemudi', 'nomor_kendaraan'],
      filterKey: 'status',
      defaultSort: 'nomor_surat_jalan',
      defaultDir: 'desc',
      perPage: 10
    }),

    addModal: false,
    detailModal: false,
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    soId: @js($defaultSoId),
    tanggalKirim: @js((string) old('tanggal_kirim', $defaultDate)),
    detailData: null,

    get countSiapKirim() { return this.rows.filter(r => r.status === 'SIAP_KIRIM').length; },
    get countTerkirim() { return this.rows.filter(r => r.status === 'TERKIRIM').length; },
    get totalQtyKirim() { return this.rows.reduce((s, r) => s + (r.total_qty || 0), 0); },
    get isFormValid() { return Boolean(this.soId) && Boolean(this.tanggalKirim); },

    openAddModal() {
      @if(!$canCreateSj)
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

  <!-- Header -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <div class="flex items-center gap-2.5">
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Surat Jalan &amp; Pengiriman</h1>
        <span class="hidden items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/80 sm:inline-flex dark:bg-emerald-500/15 dark:text-emerald-300">
          <span class="size-1.5 rounded-full bg-emerald-500"></span>
          Shipment
        </span>
      </div>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        Terbitkan surat jalan untuk SO yang sudah dikemas dan pantau status pengiriman.
      </p>
    </div>

    @if($canCreateSj)
      <button
        type="button"
        @click="openAddModal()"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:from-blue-700 hover:to-indigo-700"
      >
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Buat Surat Jalan
      </button>
    @endif
  </div>

  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-bold">Periksa kembali input surat jalan:</p>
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
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Siap Kirim</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70 dark:bg-amber-500/15 dark:text-amber-400">🚚</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-amber-600 tabular-nums dark:text-amber-400" x-text="countSiapKirim"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Menunggu keberangkatan</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Terkirim</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-400">✓</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-emerald-600 tabular-nums dark:text-emerald-400" x-text="countTerkirim"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Diterima pelanggan</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-slate-700 to-gray-900"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Surat Jalan</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-200 dark:bg-gray-800 dark:text-gray-300">📄</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-gray-900 tabular-nums dark:text-white" x-text="rows.length"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Dokumen tercatat</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-600"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Unit Dikirim</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400">📦</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-blue-600 tabular-nums dark:text-blue-400" x-text="totalQtyKirim.toLocaleString('id-ID')"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Akumulasi muatan</p>
    </div>
  </div>

  <!-- Datatable -->
  <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900">
    <x-datatable
      search-placeholder="Cari nomor SJ, SO, pelanggan, pengemudi, atau plat..."
      filter-label="Semua Status"
      :filter-options="$statusOptions"
      empty-title="Belum ada surat jalan"
      empty-subtitle="SO berstatus DIKEMAS dengan picking selesai dapat dibuatkan surat jalan."
      empty-action="openAddModal()"
      empty-action-label="+ Buat Surat Jalan"
      :columns="[
        ['label' => 'No. SJ & Tanggal', 'sort' => 'nomor_surat_jalan'],
        ['label' => 'SO & Pelanggan', 'sort' => 'nomor_so'],
        ['label' => 'Pengemudi & Kendaraan', 'sort' => 'nama_pengemudi'],
        ['label' => 'Status', 'sort' => 'status', 'align' => 'center'],
        ['label' => 'Aksi', 'align' => 'right'],
      ]"
    >
      <template x-for="item in paginatedRows" :key="item.id">
        <tr class="transition-colors hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
          <td class="px-5 py-3.5">
            <p class="font-mono text-sm font-bold text-gray-900 dark:text-white" x-text="item.nomor_surat_jalan"></p>
            <p class="mt-0.5 text-[11px] text-gray-400" x-text="item.tanggal_kirim"></p>
          </td>
          <td class="px-5 py-3.5">
            <p class="font-mono text-xs font-extrabold text-blue-600 dark:text-blue-400" x-text="item.nomor_so"></p>
            <p class="mt-0.5 text-xs font-semibold text-gray-800 dark:text-gray-200" x-text="item.pelanggan_nama"></p>
          </td>
          <td class="px-5 py-3.5">
            <p class="text-xs font-bold text-gray-800 dark:text-gray-200" x-text="item.nama_pengemudi"></p>
            <span class="mt-1 inline-flex rounded-md bg-gray-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300" x-text="item.nomor_kendaraan"></span>
          </td>
          <td class="px-5 py-3.5 text-center">
            <span
              class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
              :class="item.status === 'TERKIRIM' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400'"
            >
              <span class="size-1.5 rounded-full" :class="item.status === 'TERKIRIM' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
              <span x-text="item.status === 'TERKIRIM' ? 'Terkirim' : 'Siap Kirim'"></span>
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
              <template x-if="item.can_terkirim">
                <form
                  :action="item.terkirim_url"
                  method="POST"
                  @submit="if (!confirm('Tandai surat jalan ' + item.nomor_surat_jalan + ' sebagai TERKIRIM?')) $event.preventDefault()"
                  class="inline"
                >
                  @csrf @method('PATCH')
                  <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-emerald-700">
                    Tandai Terkirim
                  </button>
                </form>
              </template>
              <template x-if="item.can_delete">
                <form
                  :action="item.delete_url"
                  method="POST"
                  @submit="if (!confirm('Hapus surat jalan ' + item.nomor_surat_jalan + '?')) $event.preventDefault()"
                  class="inline"
                >
                  @csrf @method('DELETE')
                  <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-600 ring-1 ring-inset ring-rose-200/70 transition hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-400">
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

  <!-- Modal Buat Surat Jalan -->
  @if($canCreateSj)
  <template x-teleport="body">
    <div
      x-show="addModal"
      x-transition
      style="display: none;"
      @mousedown.self="closeAddModal()"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 580px;" class="w-full overflow-visible rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between rounded-t-3xl border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Buat Surat Jalan</h3>
            <p class="text-[11px] text-gray-400">Pilih SO berstatus DIKEMAS yang sudah selesai dipicking.</p>
          </div>
          <button type="button" @click="closeAddModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:hover:bg-gray-800">✕</button>
        </div>

        <form action="{{ route('surat-jalan.store') }}" method="POST" class="space-y-4 p-6">
          @csrf
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">No. Surat Jalan *</label>
              <input type="text" name="nomor_surat_jalan" value="{{ old('nomor_surat_jalan', $suggestedNomorSj ?? '') }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 font-mono text-sm font-bold text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
            <div data-picker="tgl-sj" @wms-change="if ($event.target.closest('[data-picker=tgl-sj]')) tanggalKirim = String($event.detail.value ?? '')">
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal Kirim *</label>
              <x-date-picker name="tanggal_kirim" model="tanggalKirim" :required="true" />
            </div>
          </div>

          <div data-picker="so-sj" @wms-change="if ($event.target.closest('[data-picker=so-sj]')) soId = String($event.detail.value ?? '')">
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pesanan Penjualan (SO) *</label>
            <x-select-search name="pesanan_penjualan_id" model="soId" :options="$soOptions" placeholder="-- Pilih SO Siap Kirim --" :required="true" />
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Pengemudi *</label>
              <input type="text" name="nama_pengemudi" value="{{ old('nama_pengemudi') }}" required placeholder="Contoh: Budi Santoso" class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nomor Kendaraan *</label>
              <input type="text" name="nomor_kendaraan" value="{{ old('nomor_kendaraan') }}" required placeholder="Contoh: W 1234 XY" class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 font-mono text-sm uppercase outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
          </div>

          <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
            <button type="button" @click="closeAddModal()" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
            <button type="submit" :disabled="!isFormValid" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-blue-700 hover:to-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan Surat Jalan</button>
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
      <div @mousedown.stop style="max-width: 660px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
          <div>
            <div class="flex items-center gap-2">
              <h3 class="font-mono text-base font-extrabold text-gray-900 dark:text-white" x-text="detailData?.nomor_surat_jalan"></h3>
              <template x-if="detailData?.status">
                <span
                  class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                  :class="detailData.status === 'TERKIRIM' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400'"
                  x-text="detailData.status === 'TERKIRIM' ? 'Terkirim' : 'Siap Kirim'"
                ></span>
              </template>
            </div>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="(detailData?.nomor_so || '') + ' • ' + (detailData?.pelanggan_nama || '')"></p>
          </div>
          <button type="button" @click="detailModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:hover:bg-gray-800">✕</button>
        </div>

        <div class="space-y-4 p-6">
          <dl class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
            <div class="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 dark:border-gray-800 dark:bg-gray-800/50">
              <dt class="text-[11px] text-gray-400">Pengemudi &amp; Armada</dt>
              <dd class="mt-0.5 font-bold text-gray-900 dark:text-white" x-text="(detailData?.nama_pengemudi || '-') + ' • ' + (detailData?.nomor_kendaraan || '-')"></dd>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 dark:border-gray-800 dark:bg-gray-800/50">
              <dt class="text-[11px] text-gray-400">Alamat Tujuan</dt>
              <dd class="mt-0.5 font-bold text-gray-900 dark:text-white" x-text="detailData?.pelanggan_alamat || '-'"></dd>
            </div>
          </dl>

          <div class="max-h-56 overflow-y-auto rounded-2xl border border-gray-200/80 dark:border-gray-800">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase dark:bg-gray-800/60 dark:text-gray-400">
                <tr>
                  <th class="px-4 py-2.5">SKU</th>
                  <th class="px-4 py-2.5">Barang</th>
                  <th class="px-4 py-2.5 text-center">Dipesan / Diambil</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <template x-for="(r, i) in (detailData?.rincian || [])" :key="i">
                  <tr>
                    <td class="px-4 py-2.5 font-mono text-gray-600 dark:text-gray-400" x-text="r.kode_sku"></td>
                    <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-gray-200" x-text="r.nama_barang"></td>
                    <td class="px-4 py-2.5 text-center font-mono tabular-nums" x-text="r.jumlah_dipesan + ' / ' + r.jumlah_diambil + ' ' + r.satuan"></td>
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