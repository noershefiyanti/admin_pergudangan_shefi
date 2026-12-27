@props([
  'columns' => [],            // [['label' => 'Nama', 'sort' => 'nama', 'align' => 'left'], ...]
  'searchPlaceholder' => 'Cari data...',
  'filterLabel' => 'Semua Filter',
  'filterOptions' => null,    // [['id' => '1', 'nama' => 'Opsi A'], ...] (opsional)
  'emptyTitle' => 'Belum ada data',
  'emptySubtitle' => 'Mulai tambahkan data pertama untuk ditampilkan di sini.',
  'emptyAction' => null,      // Contoh: "openAddModal()"
  'emptyActionLabel' => '+ Tambah Data Pertama',
  'perPageOptions' => [5, 10, 25, 50, 100],
])

@php
  $columnsList = collect($columns ?? [])->values();
  $perPageList = collect($perPageOptions ?? [5, 10, 25, 50, 100])
    ->map(fn($n) => (int) $n)
    ->filter(fn($n) => $n > 0)
    ->unique()
    ->values();
  $filterList = is_null($filterOptions) ? null : collect($filterOptions)->values();
@endphp

<div
  x-data="{
    perPageOpen: false,
    filterOpen: false,
    perPageChoices: {{ Js::from($perPageList) }},
    filterChoices: {{ Js::from($filterList ?? []) }},
    emptyTitleText: @js($emptyTitle),
    emptySubtitleText: @js($emptySubtitle),
    filterLabelText: @js($filterLabel),
    get activeFilterLabel() {
      if (this.filterVal === '' || this.filterVal === null || this.filterVal === undefined) {
        return this.filterLabelText;
      }
      const found = this.filterChoices.find(o => String(o.id) === String(this.filterVal));
      return found ? found.nama : this.filterLabelText;
    }
  }"
  @keydown.escape.window="perPageOpen = false; filterOpen = false"
  class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)] dark:border-gray-800 dark:bg-gray-900"
>

  <!-- Toolbar DataTable -->
  <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800/80">
    <!-- Kiri: Show Entries + Jumlah Data -->
    <div class="flex items-center gap-3">
      <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
        <span>Tampilkan</span>
        <div class="relative">
          <button
            type="button"
            @click="filterOpen = false; perPageOpen = !perPageOpen"
            @click.outside="perPageOpen = false"
            class="flex h-8.5 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-700 shadow-2xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
          >
            <span x-text="perPage"></span>
            <svg class="size-3.5 text-gray-400 transition-transform duration-150" :class="{ 'rotate-180': perPageOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
          </button>
          <div
            x-show="perPageOpen"
            x-transition.opacity.duration.120ms
            style="display: none;"
            class="absolute left-0 z-30 mt-1.5 w-20 rounded-xl border border-gray-200 bg-white p-1 shadow-xl dark:border-gray-700 dark:bg-gray-900"
          >
            <template x-for="n in perPageChoices" :key="n">
              <button
                type="button"
                @click="perPage = n; currentPage = 1; perPageOpen = false"
                class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition"
                :class="perPage === n ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
              >
                <span x-text="n"></span>
                <svg x-show="perPage === n" class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
            </template>
          </div>
        </div>
        <span>baris</span>
      </div>

      <span class="hidden h-4 w-px bg-gray-200 sm:block dark:bg-gray-700"></span>
      <span class="hidden text-xs font-medium text-gray-400 sm:inline">
        <span class="text-gray-700 tabular-nums dark:text-gray-200" x-text="filteredRows.length"></span> data ditemukan
      </span>
    </div>

    <!-- Kanan: Live Search & Optional Filter -->
    <div class="flex flex-1 flex-col gap-2 sm:max-w-lg sm:flex-row sm:items-center sm:justify-end">
      <div class="relative flex-1">
        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/>
        </svg>
        <input
          type="text"
          x-model="search"
          @input="currentPage = 1"
          placeholder="{{ $searchPlaceholder }}"
          class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50/70 pr-8 pl-9 text-xs text-gray-800 placeholder-gray-400 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-3 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-800/60 dark:text-white dark:focus:bg-gray-900"
        />
        <button
          type="button"
          x-show="search"
          @click="search = ''; currentPage = 1"
          aria-label="Hapus pencarian"
          class="absolute top-1/2 right-2.5 flex size-4 -translate-y-1/2 items-center justify-center rounded-full bg-gray-200 text-[10px] text-gray-600 transition hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-300"
        >✕</button>
      </div>

      @if(!is_null($filterList))
        <div class="relative w-full sm:w-48">
          <button
            type="button"
            @click="perPageOpen = false; filterOpen = !filterOpen"
            @click.outside="filterOpen = false"
            class="flex h-9 w-full items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50/70 px-3 text-xs font-medium text-gray-700 outline-none transition hover:border-gray-300 hover:bg-gray-100/70 focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800/60 dark:text-white"
          >
            <span class="truncate" x-text="activeFilterLabel"></span>
            <svg class="size-3.5 shrink-0 text-gray-400 transition-transform duration-150" :class="{ 'rotate-180': filterOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
          </button>

          <div
            x-show="filterOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            style="display: none;"
            class="absolute right-0 left-0 z-30 mt-1.5 max-h-56 overflow-y-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl dark:border-gray-700 dark:bg-gray-900"
          >
            <button
              type="button"
              @click="filterVal = ''; currentPage = 1; filterOpen = false"
              class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs transition"
              :class="!filterVal ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
            >
              <span x-text="filterLabelText"></span>
              <svg x-show="!filterVal" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            </button>
            <template x-for="opt in filterChoices" :key="String(opt.id)">
              <button
                type="button"
                @click="filterVal = opt.id; currentPage = 1; filterOpen = false"
                class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs transition"
                :class="String(filterVal) === String(opt.id) ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
              >
                <span class="truncate" x-text="opt.nama"></span>
                <svg x-show="String(filterVal) === String(opt.id)" class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
              </button>
            </template>
          </div>
        </div>
      @endif

      <!-- Slot filter tambahan jika suatu halaman butuh tombol custom -->
      {{ $toolbar ?? '' }}

      <button
        type="button"
        x-show="search || filterVal"
        @click="resetTable()"
        class="inline-flex h-9 items-center justify-center rounded-xl px-2.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
      >Reset</button>
    </div>
  </div>

  <!-- Tabel Modern -->
  <div class="overflow-x-auto">
    <table class="w-full border-collapse text-left text-sm">
      <thead>
        <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-semibold tracking-wider text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-800/40 dark:text-gray-400">
          @foreach($columnsList as $col)
            @php
              $alignClass = match($col['align'] ?? 'left') {
                'center' => 'text-center',
                'right' => 'text-right',
                default => 'text-left',
              };
              $sortKey = $col['sort'] ?? null;
            @endphp
            <th
              @if($sortKey) @click="sortBy('{{ $sortKey }}')" @endif
              class="{{ $sortKey ? 'cursor-pointer select-none transition hover:text-gray-900 dark:hover:text-white' : '' }} px-5 py-3.5 {{ $alignClass }}"
            >
              @if($sortKey)
                <div class="inline-flex items-center gap-1.5">
                  <span>{{ $col['label'] }}</span>
                  <span
                    class="text-[10px]"
                    :class="sortCol === '{{ $sortKey }}' ? 'text-blue-600' : 'text-gray-300 dark:text-gray-600'"
                    x-text="sortCol === '{{ $sortKey }}' ? (sortDir === 'asc' ? '▲' : '▼') : '↕'"
                  ></span>
                </div>
              @else
                {{ $col['label'] }}
              @endif
            </th>
          @endforeach
        </tr>
      </thead>

      <tbody class="divide-y divide-gray-100/90 dark:divide-gray-800/80">
        <!-- Baris Data dari halaman pemanggil -->
        {{ $slot }}

        <!-- Empty State Otomatis -->
        <tr x-show="paginatedRows.length === 0">
          <td colspan="{{ max(1, $columnsList->count()) }}" class="px-5 py-16 text-center">
            <div class="mx-auto flex max-w-xs flex-col items-center">
              <div class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100 dark:bg-blue-500/15 dark:text-blue-400 dark:ring-blue-500/30">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
              </div>
              <p class="text-sm font-semibold text-gray-800 dark:text-white" x-text="search || filterVal ? 'Data tidak ditemukan' : emptyTitleText"></p>
              <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-text="search || filterVal ? 'Coba ubah kata kunci pencarian atau reset filter.' : emptySubtitleText"></p>
              <button type="button" x-show="search || filterVal" @click="resetTable()" class="mt-4 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">Reset Filter</button>
              @if($emptyAction)
                <button type="button" x-show="!search && !filterVal" @click="{{ $emptyAction }}" class="mt-4 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700">{{ $emptyActionLabel }}</button>
              @endif
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Footer Pagination Modern -->
  <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/40 px-5 py-3.5 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
    <div>
      Menampilkan <strong class="font-semibold text-gray-800 tabular-nums dark:text-white" x-text="startEntry"></strong>
      – <strong class="font-semibold text-gray-800 tabular-nums dark:text-white" x-text="endEntry"></strong>
      dari <strong class="font-semibold text-gray-800 tabular-nums dark:text-white" x-text="filteredRows.length"></strong> data
    </div>

    <div class="flex items-center gap-1">
      <button
        type="button"
        @click="if (currentPage > 1) currentPage--"
        :disabled="currentPage <= 1"
        class="flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
      >
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
      </button>

      <template x-for="page in Array.from({ length: totalPages }, (_, i) => i + 1)" :key="page">
        <button
          type="button"
          x-show="page === 1 || page === totalPages || Math.abs(page - currentPage) <= 1"
          @click="currentPage = page"
          class="flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold tabular-nums transition"
          :class="currentPage === page
            ? 'bg-blue-600 text-white shadow-xs shadow-blue-600/20'
            : 'border border-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
          x-text="page"
        ></button>
      </template>

      <button
        type="button"
        @click="if (currentPage < totalPages) currentPage++"
        :disabled="totalPages === 0 || currentPage >= totalPages"
        class="flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
      >
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
      </button>
    </div>
  </div>
</div>