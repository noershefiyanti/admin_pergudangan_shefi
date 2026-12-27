@extends('layouts.app')

@section('title', 'Manajemen Pengguna - WMS Gudang')

@section('content')
@php
  /** @var \App\Models\Pengguna|null $user */
  $user = Auth::user();
  $canCreatePengguna = $user?->can('create', \App\Models\Pengguna::class) ?? false;

  $statusOptions = [
    ['id' => 'AKTIF', 'nama' => 'Aktif'],
    ['id' => 'NONAKTIF', 'nama' => 'Nonaktif'],
  ];

  $peranLabels = [
    'admin_sistem' => 'Admin Sistem',
    'manajer' => 'Manajer',
    'admin_gudang' => 'Admin Gudang',
    'pemeriksa_kualitas' => 'Pemeriksa Kualitas',
    'operator' => 'Operator',
  ];

  $roles = collect($peranList ?? array_keys($peranLabels))->values();

  $usersArray = collect($penggunaList ?? [])->map(function ($u) use ($peranLabels, $user) {
    $aktif = (bool) ($u->aktif ?? false);
    $nama = (string) ($u->nama_lengkap ?? '');
    $parts = preg_split('/\s+/', trim($nama));
    $initials = strtoupper(
      mb_substr($parts[0] ?? '', 0, 1) .
      (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '')
    ) ?: 'U';

    $isSelf = $user && (int) $user->id === (int) $u->id;

    return [
      'id' => $u->id,
      'nama_lengkap' => $u->nama_lengkap,
      'initials' => $initials,
      'email' => $u->email,
      'peran' => $u->peran,
      'peran_label' => $peranLabels[$u->peran] ?? $u->peran,
      'aktif' => $aktif,
      'status_filter' => $aktif ? 'AKTIF' : 'NONAKTIF',
      'dibuat_pada' => $u->dibuat_pada ? \Illuminate\Support\Carbon::parse($u->dibuat_pada)->format('d M Y') : '-',
      'can_update' => $user?->can('update', $u) ?? false,
      'can_toggle' => !$isSelf && ($user?->can('toggleAktif', $u) ?? ($user?->can('update', $u) ?? false)),
      'can_delete' => !$isSelf && ($user?->can('delete', $u) ?? false),
      'update_url' => route('pengguna.update', $u->id),
      'toggle_url' => route('pengguna.toggle-aktif', $u->id),
      'delete_url' => route('pengguna.destroy', $u->id),
    ];
  })->values();
@endphp

<div
  x-data="{
    ...wmsTable({
      rows: {{ Js::from($usersArray) }},
      searchKeys: ['nama_lengkap', 'email', 'peran', 'peran_label'],
      filterKey: 'status_filter',
      defaultSort: 'nama_lengkap',
      defaultDir: 'asc',
      perPage: 10
    }),

    addModal: false,
    editModal: false,
    editData: null,
    currentUserId: {{ (int) (auth()->id() ?? 0) }},
    toastShow: {{ session('success') || session('error') ? 'true' : 'false' }},

    get countAktif() { return this.rows.filter(r => r.aktif).length; },
    get countNonaktif() { return this.rows.filter(r => !r.aktif).length; },
    get countAdmin() { return this.rows.filter(r => r.peran === 'admin_sistem').length; },

    roleBadgeClass(peran) {
      if (peran === 'admin_sistem') return 'bg-blue-50 text-blue-700 ring-blue-200/80 dark:bg-blue-500/15 dark:text-blue-300 dark:ring-blue-500/30';
      if (peran === 'manajer') return 'bg-violet-50 text-violet-700 ring-violet-200/80 dark:bg-violet-500/15 dark:text-violet-300 dark:ring-violet-500/30';
      if (peran === 'admin_gudang') return 'bg-indigo-50 text-indigo-700 ring-indigo-200/80 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/30';
      if (peran === 'pemeriksa_kualitas') return 'bg-teal-50 text-teal-700 ring-teal-200/80 dark:bg-teal-500/15 dark:text-teal-300 dark:ring-teal-500/30';
      return 'bg-slate-100 text-slate-700 ring-slate-200/80 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700';
    },

    avatarClass(peran) {
      if (peran === 'admin_sistem') return 'from-blue-600 to-indigo-600';
      if (peran === 'manajer') return 'from-violet-600 to-purple-600';
      if (peran === 'admin_gudang') return 'from-indigo-600 to-sky-600';
      if (peran === 'pemeriksa_kualitas') return 'from-teal-600 to-emerald-600';
      return 'from-slate-600 to-gray-700';
    },

    openEdit(user) {
      if (!user || !user.can_update) return;
      this.editData = { ...user, kata_sandi: '' };
      this.editModal = true;
    },

    closeEdit() {
      this.editModal = false;
      setTimeout(() => {
        if (!this.editModal) this.editData = null;
      }, 200);
    }
  }"
  x-init="if (toastShow) setTimeout(() => toastShow = false, 3500)"
  @keydown.escape.window="addModal = false; closeEdit()"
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
        <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">Manajemen Pengguna</h1>
        <span class="hidden items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200/80 sm:inline-flex dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/30">
          <span class="size-1.5 rounded-full bg-indigo-500"></span>
          RBAC
        </span>
      </div>
      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        Kelola akun, peran akses (RBAC), dan status aktif pengguna WMS Gudang.
      </p>
    </div>

    @if($canCreatePengguna)
      <button
        type="button"
        @click="addModal = true"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:from-blue-700 hover:to-indigo-700"
      >
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Tambah Pengguna
      </button>
    @endif
  </div>

  @if($errors->any())
  <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">
    <p class="mb-1 font-bold">Periksa kembali data pengguna:</p>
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
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-slate-600 to-gray-800"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Pengguna</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700">👥</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-gray-900 tabular-nums dark:text-white" x-text="rows.length"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Akun terdaftar</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Akun Aktif</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-400">✓</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-emerald-600 tabular-nums dark:text-emerald-400" x-text="countAktif"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Dapat login ke sistem</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Akun Nonaktif</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200/70 dark:bg-rose-500/15 dark:text-rose-400">✕</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-rose-600 tabular-nums dark:text-rose-400" x-text="countNonaktif"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Akses ditangguhkan</p>
    </div>

    <div class="relative overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs dark:border-gray-800 dark:bg-gray-900">
      <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-600 to-indigo-600"></div>
      <div class="flex items-center justify-between">
        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Admin Sistem</p>
        <span class="flex size-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-400">🛡️</span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-blue-600 tabular-nums dark:text-blue-400" x-text="countAdmin"></p>
      <p class="mt-0.5 text-[11px] text-gray-400">Hak akses penuh</p>
    </div>
  </div>

  <!-- Datatable -->
  <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900">
    <x-datatable
      search-placeholder="Cari nama, email, atau peran..."
      filter-label="Semua Status"
      :filter-options="$statusOptions"
      empty-title="Belum ada pengguna"
      empty-subtitle="Tambahkan pengguna untuk mengatur akses operasional gudang."
      empty-action="addModal = true"
      empty-action-label="+ Tambah Pengguna"
      :columns="[
        ['label' => 'Pengguna', 'sort' => 'nama_lengkap'],
        ['label' => 'Peran', 'sort' => 'peran_label'],
        ['label' => 'Status', 'sort' => 'status_filter', 'align' => 'center'],
        ['label' => 'Terdaftar', 'sort' => 'dibuat_pada'],
        ['label' => 'Aksi', 'align' => 'right'],
      ]"
    >
      <template x-for="item in paginatedRows" :key="item.id">
        <tr class="transition-colors hover:bg-blue-50/40 dark:hover:bg-gray-800/40">
          <td class="px-5 py-3.5">
            <div class="flex items-center gap-3">
              <div
                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-xs font-extrabold text-white shadow-2xs"
                :class="avatarClass(item.peran)"
                x-text="item.initials"
              ></div>
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <p class="truncate text-sm font-bold text-gray-900 dark:text-white" x-text="item.nama_lengkap"></p>
                  <template x-if="item.id === currentUserId">
                    <span class="rounded-md bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 ring-1 ring-inset ring-blue-200/70 dark:bg-blue-500/15 dark:text-blue-300">Anda</span>
                  </template>
                </div>
                <p class="truncate text-xs text-gray-500 dark:text-gray-400" x-text="item.email"></p>
              </div>
            </div>
          </td>
          <td class="px-5 py-3.5">
            <span
              class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
              :class="roleBadgeClass(item.peran)"
              x-text="item.peran_label"
            ></span>
          </td>
          <td class="px-5 py-3.5 text-center">
            <span
              class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
              :class="item.aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 ring-rose-200/80 dark:bg-rose-500/15 dark:text-rose-400'"
            >
              <span class="size-1.5 rounded-full" :class="item.aktif ? 'bg-emerald-500' : 'bg-rose-500'"></span>
              <span x-text="item.aktif ? 'Aktif' : 'Nonaktif'"></span>
            </span>
          </td>
          <td class="px-5 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400" x-text="item.dibuat_pada"></td>
          <td class="px-5 py-3.5 text-right">
            <div class="inline-flex items-center gap-1.5">
              <template x-if="item.can_update">
                <button
                  type="button"
                  @click="openEdit(item)"
                  class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                >
                  Edit
                </button>
              </template>

              <template x-if="item.can_toggle">
                <form :action="item.toggle_url" method="POST" class="inline">
                  @csrf @method('PATCH')
                  <button
                    type="submit"
                    class="rounded-lg px-2.5 py-1.5 text-xs font-semibold ring-1 ring-inset transition"
                    :class="item.aktif ? 'bg-amber-50 text-amber-700 ring-amber-200/70 hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 ring-emerald-200/70 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300'"
                    x-text="item.aktif ? 'Nonaktifkan' : 'Aktifkan'"
                  ></button>
                </form>
              </template>

              <template x-if="item.can_delete">
                <form :action="item.delete_url" method="POST" class="inline" @submit.prevent="if (confirm('Hapus pengguna ' + item.nama_lengkap + '?')) $el.submit()">
                  @csrf @method('DELETE')
                  <button
                    type="submit"
                    class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-600 ring-1 ring-inset ring-rose-200/70 transition hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-400"
                  >
                    Hapus
                  </button>
                </form>
              </template>

              <span x-show="!item.can_update && !item.can_toggle && !item.can_delete" class="text-xs text-gray-400">Hanya lihat</span>
            </div>
          </td>
        </tr>
      </template>
    </x-datatable>
  </div>

  <!-- Modal Tambah -->
  @if($canCreatePengguna)
  <template x-teleport="body">
    <div
      x-show="addModal"
      x-transition
      style="display: none;"
      @mousedown.self="addModal = false"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <div @mousedown.stop style="max-width: 480px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
          <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Tambah Pengguna</h3>
            <p class="text-[11px] text-gray-400">Buat akun baru dan tentukan peran RBAC</p>
          </div>
          <button type="button" @click="addModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:hover:bg-gray-800">✕</button>
        </div>

        <form action="{{ route('pengguna.store') }}" method="POST" class="space-y-4 p-6">
          @csrf
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Lengkap *</label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Email *</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Kata Sandi *</label>
            <input type="password" name="kata_sandi" required minlength="8" class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Peran *</label>
            <select name="peran" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
              @foreach($roles as $p)
                <option value="{{ $p }}" @selected(old('peran') === $p)>{{ $peranLabels[$p] ?? $p }}</option>
              @endforeach
            </select>
          </div>
          <label class="flex items-center gap-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') == '1') class="size-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            Akun aktif
          </label>
          <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
            <button type="button" @click="addModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
            <button type="submit" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-blue-700 hover:to-indigo-700">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </template>
  @endif

  <!-- Modal Edit -->
  <template x-teleport="body">
    <div
      x-show="editModal && editData"
      x-transition
      style="display: none;"
      @mousedown.self="closeEdit()"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
    >
      <template x-if="editData">
        <div @mousedown.stop style="max-width: 480px;" class="w-full overflow-hidden rounded-3xl border border-gray-200/90 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
          <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-gray-800 dark:bg-gray-800/40">
            <div>
              <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Pengguna</h3>
              <p class="text-[11px] text-gray-400" x-text="editData.email"></p>
            </div>
            <button type="button" @click="closeEdit()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:hover:bg-gray-800">✕</button>
          </div>

          <form :action="editData.update_url" method="POST" class="space-y-4 p-6">
            @csrf @method('PUT')
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Lengkap *</label>
              <input type="text" name="nama_lengkap" x-model="editData.nama_lengkap" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Email *</label>
              <input type="email" name="email" x-model="editData.email" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                Kata Sandi Baru <span class="font-normal text-gray-400">(kosongkan jika tidak diubah)</span>
              </label>
              <input type="password" name="kata_sandi" x-model="editData.kata_sandi" minlength="8" class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Peran *</label>
              <select name="peran" x-model="editData.peran" required class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 text-sm font-medium text-gray-900 outline-none focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                @foreach($roles as $p)
                  <option value="{{ $p }}">{{ $peranLabels[$p] ?? $p }}</option>
                @endforeach
              </select>
            </div>
            <label class="flex items-center gap-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
              <input type="hidden" name="aktif" value="0">
              <input type="checkbox" name="aktif" value="1" :checked="editData.aktif" class="size-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
              Akun aktif
            </label>
            <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
              <button type="button" @click="closeEdit()" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</button>
              <button type="submit" class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:from-blue-700 hover:to-indigo-700">Update</button>
            </div>
          </form>
        </div>
      </template>
    </div>
  </template>
</div>
@endsection