@php
  $items = $peringatanGudang ?? [];
  $total = (int) ($jumlahPeringatan ?? count($items));
@endphp

<div x-data="{ open: false }" @click.outside="open = false" class="relative">
  <button
    type="button"
    @click="open = !open"
    class="relative flex size-10 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50"
    aria-label="Peringatan Gudang"
  >
    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
      <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
    </svg>
    @if($total > 0)
      <span class="absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white tabular-nums">
        {{ $total > 99 ? '99+' : $total }}
      </span>
    @endif
  </button>

  <div
    x-show="open"
    style="display: none;"
    class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl"
  >
    <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
      <span class="text-sm font-bold text-gray-900">Peringatan Gudang</span>
      <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $total > 0 ? 'bg-rose-50 text-rose-600' : 'bg-gray-100 text-gray-500' }}">
        {{ $total }} Info
      </span>
    </div>

    @if(empty($items))
      <div class="px-4 py-6 text-center text-xs text-gray-400">
        Tidak ada peringatan baru.
      </div>
    @else
      <ul class="max-h-80 divide-y divide-gray-100 overflow-y-auto">
        @foreach($items as $item)
          @php
            $dot = match($item['tingkat'] ?? 'info') {
              'danger'  => 'bg-rose-500',
              'warning' => 'bg-amber-500',
              default   => 'bg-blue-500',
            };
          @endphp
          <li>
            <a href="{{ $item['url'] }}" class="flex items-start gap-3 px-4 py-3 text-left transition hover:bg-gray-50">
              <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $dot }}"></span>
              <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-semibold text-gray-900">{{ $item['judul'] }}</p>
                <p class="mt-0.5 text-[11px] text-gray-500">{{ $item['detail'] }}</p>
              </div>
            </a>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</div>