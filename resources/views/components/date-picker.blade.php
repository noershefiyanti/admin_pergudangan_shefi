@props([
  'name' => 'tanggal_pesan',
  'model' => 'selectedDate',
  'placeholder' => 'Pilih tanggal',
  'required' => false,
  'heightClass' => 'h-11',
  'textClass' => 'text-sm',
])

@php
  $modelExpr = trim((string) $model);
  $isExpression = str_contains($modelExpr, '.') || str_contains($modelExpr, '[') || str_contains($modelExpr, "'");
@endphp

<div
  x-data="wmsDatePicker({
    model: {{ $modelExpr }},
    placeholder: @js($placeholder),
    onCloseOthers: () => window.dispatchEvent(new CustomEvent('wms-close-pickers', { detail: { except: $id('wms-date') } })),
  })"
  :id="$id('wms-date')"
  @if(!$isExpression)
    x-init="$watch('model', v => { if (v !== {{ $modelExpr }}) {{ $modelExpr }} = v; }); $watch('{{ $modelExpr }}', v => { if (v !== model) model = v; })"
  @endif
  @wms-close-pickers.window="if ($event.detail?.except !== $id('wms-date')) close()"
  class="relative"
>
  @if($name)
    <input type="hidden" name="{{ $name }}" :value="model ?? ''" />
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
      :class="model ? 'font-medium text-gray-900 dark:text-white' : 'text-gray-400'"
      x-text="formattedDate"
    ></span>
    <svg class="size-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
      <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
    </svg>
  </button>

  <template x-teleport="body">
    <div
      x-ref="panel"
      x-show="open"
      x-cloak
      @click.stop
      @mousedown.stop
      :style="stylePos"
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
      x-transition:enter-end="opacity-100 translate-y-0 scale-100"
      x-transition:leave="transition ease-in duration-100"
      x-transition:leave-start="opacity-100 translate-y-0 scale-100"
      x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
      style="display: none;"
      class="fixed z-[9999] w-72 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-2xl dark:border-gray-700 dark:bg-gray-900"
    >
      <div class="mb-2.5 flex items-center justify-between">
        <button type="button" @click="prevMonth()" aria-label="Bulan sebelumnya" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800">‹</button>
        <div class="text-xs font-bold text-gray-900 dark:text-white" x-text="monthNames[calMonth] + ' ' + calYear"></div>
        <button type="button" @click="nextMonth()" aria-label="Bulan berikutnya" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800">›</button>
      </div>

      <div class="mb-1 grid grid-cols-7 text-center text-[10px] font-semibold text-gray-400">
        <template x-for="d in dayNames" :key="d"><span x-text="d"></span></template>
      </div>

      <div class="grid grid-cols-7 gap-1 text-center text-xs">
        <template x-for="(day, idx) in calendarDays" :key="calYear + '-' + calMonth + '-' + idx">
          <button
            type="button"
            :disabled="!day"
            @click="selectDay(day)"
            :class="[
              !day ? 'invisible' : '',
              isSelected(day)
                ? 'bg-blue-600 font-bold text-white'
                : (isToday(day)
                  ? 'bg-blue-50 font-semibold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'
                  : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800')
            ]"
            class="flex size-8 items-center justify-center rounded-lg transition"
            x-text="day || ''"
          ></button>
        </template>
      </div>

      <div class="mt-2.5 flex items-center justify-between border-t border-gray-100 pt-2 text-xs dark:border-gray-800">
        <button type="button" @click="selectToday()" class="font-semibold text-blue-600 hover:underline dark:text-blue-400">Hari ini</button>
        <button type="button" @click="close()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Tutup</button>
      </div>
    </div>
  </template>
</div>