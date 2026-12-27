@php
  $rawItems = $peringatanGudang ?? [];
  $items = $rawItems instanceof \Illuminate\Support\Collection ? $rawItems->all() : (array) $rawItems;
  $total = (int) ($jumlahPeringatan ?? count($items));
@endphp

<div
  x-data="{ open: false }"
  @click.outside="open = false"
  @keydown.escape.window="open = false"
  class="relative"
>
  <button
    type="button"
    @click="open = !open"
    :aria-expanded="open.toString()"
    aria-haspopup="true"
    aria-label="Peringatan Gudang"
    class="relative flex size-10 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 shadow-2xs transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
  >
    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
      <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
    </svg>
    @if($total > 0)
      <span class="absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white tabular-nums dark:ring-gray-900">
        {{ $total > 99 ? '99+' : $total }}
      </span>
    @endif
  </button>

  <div
    x-show="open"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
    x-transition:leave="transition ease-in duration-100"
    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
    style="display: none;"
    class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-800 dark:bg-gray-900"
  >
    <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-gray-800">
      <span class="text-sm font-bold text-gray-900 dark:text-white">Peringatan Gudang</span>
      <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums {{ $total > 0 ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' }}">
        {{ $total }} Info
      </span>
    </div>

    @if(empty($items))
      <div class="px-4 py-6 text-center text-xs text-gray-400 dark:text-gray-500">
        Tidak ada peringatan baru.
      </div>
    @else
      <ul class="max-h-80 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
        @foreach($items as $item)
          @php
            $tingkat = strtolower((string) data_get($item, 'tingkat', 'info'));
            $dot = match($tingkat) {
              'danger'  => 'bg-rose-500',
              'warning' => 'bg-amber-500',
              default   => 'bg-blue-500',
            };
            $rawUrl = (string) data_get($item, 'url', '#');
            $safeUrl = (\Illuminate\Support\Str::startsWith($rawUrl, ['/', '#']) || filter_var($rawUrl, FILTER_VALIDATE_URL))
              ? $rawUrl
              : '#';
            $judul = (string) data_get($item, 'judul', 'Peringatan');
            $detail = (string) data_get($item, 'detail', '');
          @endphp
          <li>
            <a href="{{ $safeUrl }}" class="flex items-start gap-3 px-4 py-3 text-left transition hover:bg-gray-50 dark:hover:bg-gray-800/60">
              <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $dot }}"></span>
              <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-semibold text-gray-900 dark:text-white">{{ $judul }}</p>
                @if($detail !== '')
                  <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">{{ $detail }}</p>
                @endif
              </div>
            </a>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</div>