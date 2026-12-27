@props([
  'name' => null,
  'nameBinding' => null,
  'model' => null,
  'options' => [],
  'placeholder' => '-- Pilih Data --',
  'searchPlaceholder' => 'Cari...',
  'emptyText' => 'Data tidak ditemukan',
  'required' => false,
  'heightClass' => 'h-11',
  'textClass' => 'text-sm',
])

@php
  $modelExpr = trim((string) ($model ?? ''));
  $hasModel = $modelExpr !== '';
  $pickerId = 'wms-sel-' . \Illuminate\Support\Str::uuid();
  $optionsList = collect($options ?? [])->values();
@endphp

<div
  id="{{ $pickerId }}"
  x-data="wmsSelect({
    options: {{ Js::from($optionsList) }},
    model: {{ $hasModel ? $modelExpr : 'null' }},
    placeholder: @js($placeholder),
    searchPlaceholder: @js($searchPlaceholder),
    emptyText: @js($emptyText),
    onCloseOthers: () => window.dispatchEvent(new CustomEvent('wms-close-pickers', { detail: { except: '{{ $pickerId }}' } })),
  })"
  @if($hasModel)
    x-init="
      try {
        $watch('{{ $modelExpr }}', (val) => {
          const next = val === null || val === undefined ? '' : String(val);
          if (String(model ?? '') !== next) {
            model = next;
          }
        });
      } catch (e) {}
    "
  @endif
  @click.outside="if (open && !$refs.panel?.contains($event.target)) close()"
  @wms-close-pickers.window="if ($event.detail?.except !== '{{ $pickerId }}') close()"
  @resize.window="if (open) updatePosition()"
  @scroll.window.capture="if (open && !$el.contains($event.target) && !$refs.panel?.contains($event.target)) close()"
  class="relative"
>
  @if($nameBinding)
    <input type="hidden" :name="{{ $nameBinding }}" :value="selectedValue ?? ''" />
  @elseif($name)
    <input type="hidden" name="{{ $name }}" :value="selectedValue ?? ''" />
  @endif

  <button
    type="button"
    x-ref="trigger"
    @click.stop="toggle()"
    :aria-expanded="open"
    aria-label="{{ $placeholder }}"
    class="flex {{ $heightClass }} w-full items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 text-left {{ $textClass }} transition hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/15 focus:outline-none dark:border-gray-700 dark:bg-gray-800"
  >
    <span
      class="truncate"
      :class="selectedValue ? 'font-medium text-gray-900 dark:text-white' : 'text-gray-400'"
      x-text="selectedLabel || placeholder"
    ></span>
    <svg class="size-4 shrink-0 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-blue-600 dark:text-blue-400' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
    </svg>
  </button>

  <template x-teleport="body">
    <div
      x-ref="panel"
      x-show="open"
      x-cloak
      :style="stylePos"
      @mousedown.stop
      @click.stop
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
      x-transition:enter-end="opacity-100 translate-y-0 scale-100"
      x-transition:leave="transition ease-in duration-100"
      x-transition:leave-start="opacity-100 translate-y-0 scale-100"
      x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
      style="display: none;"
      class="fixed z-[9999] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900"
    >
      <div class="border-b border-gray-100 p-2 dark:border-gray-800">
        <div class="relative">
          <svg class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
          </svg>
          <input
            type="text"
            x-ref="searchInput"
            x-model="search"
            @keydown.escape.prevent.stop="close()"
            :placeholder="searchPlaceholder"
            class="h-8 w-full rounded-lg border border-gray-200 bg-gray-50 pr-2.5 pl-8 text-xs text-gray-800 outline-none focus:border-blue-500 focus:bg-white dark:border-gray-700 dark:bg-gray-800 dark:text-white"
          />
        </div>
      </div>

      <div class="max-h-52 overflow-y-auto p-1.5">
        <template x-for="opt in filteredOptions" :key="String(opt.id)">
          <button
            type="button"
            @mousedown.prevent.stop="selectOption(opt)"
            class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs transition"
            :class="String(selectedValue ?? '') === String(opt.id ?? '') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800'"
          >
            <div class="min-w-0">
              <p class="truncate" x-text="opt.label"></p>
              <p x-show="opt.sub" class="font-mono text-[10px] text-gray-400" x-text="opt.sub"></p>
            </div>
            <svg x-show="String(selectedValue ?? '') === String(opt.id ?? '')" class="size-4 shrink-0 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
            </svg>
          </button>
        </template>
        <p x-show="filteredOptions.length === 0" class="py-4 text-center text-xs text-gray-400" x-text="emptyText"></p>
      </div>
    </div>
  </template>
</div>