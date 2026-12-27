import './bootstrap';
import Alpine from 'alpinejs';

export function wmsTable({
  rows = [],
  searchKeys = [],
  filterKey = null,
  defaultSort = null,
  defaultDir = 'asc',
  perPage = 10,
} = {}) {
  const initialPerPage = Number(perPage) || 10;

  return {
    rows,
    searchKeys,
    filterKey,
    sortByKey: defaultSort,
    sortCol: defaultSort,
    sortDir: defaultDir === 'desc' ? 'desc' : 'asc',
    search: '',
    filterValue: '',
    filterVal: '',
    page: 1,
    perPage: initialPerPage,
    perPageOpen: false,
    filterOpen: false,

    get activeFilter() {
      return String(this.filterVal || this.filterValue || '');
    },

    get filteredRows() {
      const q = String(this.search ?? '').toLowerCase().trim();
      let list = Array.isArray(this.rows) ? [...this.rows] : [];

      if (this.filterKey && this.activeFilter) {
        list = list.filter((row) => String(row?.[this.filterKey] ?? '') === this.activeFilter);
      }

      if (q && Array.isArray(this.searchKeys) && this.searchKeys.length) {
        list = list.filter((row) =>
          this.searchKeys.some((key) => String(row?.[key] ?? '').toLowerCase().includes(q))
        );
      }

      if (this.sortByKey) {
        const dir = this.sortDir === 'desc' ? -1 : 1;
        list.sort((a, b) => {
          const av = a?.[this.sortByKey] ?? '';
          const bv = b?.[this.sortByKey] ?? '';
          if (typeof av === 'number' && typeof bv === 'number') return (av - bv) * dir;
          return String(av).localeCompare(String(bv), 'id', { numeric: true }) * dir;
        });
      }

      return list;
    },

    get totalPages() {
      if (this.filteredRows.length === 0) return 0;
      return Math.ceil(this.filteredRows.length / this.perPage);
    },

    get currentPage() {
      if (this.totalPages === 0) return 1;
      return Math.min(Math.max(1, this.page), this.totalPages);
    },

    set currentPage(value) {
      const num = Number(value);
      this.page = Number.isFinite(num) && num >= 1 ? Math.floor(num) : 1;
    },

    get pages() {
      return Array.from({ length: Math.max(1, this.totalPages) }, (_, i) => i + 1);
    },

    get totalEntries() {
      return this.filteredRows.length;
    },

    get startEntry() {
      if (this.filteredRows.length === 0) return 0;
      return (this.currentPage - 1) * this.perPage + 1;
    },

    get endEntry() {
      if (this.filteredRows.length === 0) return 0;
      return Math.min(this.currentPage * this.perPage, this.filteredRows.length);
    },

    get paginatedRows() {
      if (this.filteredRows.length === 0) return [];
      const start = (this.currentPage - 1) * this.perPage;
      return this.filteredRows.slice(start, start + this.perPage);
    },

    setPerPage(n) {
      this.perPage = Number(n) || 10;
      this.page = 1;
      this.perPageOpen = false;
    },

    setFilter(val) {
      const next = val ?? '';
      this.filterVal = next;
      this.filterValue = next;
      this.page = 1;
      this.filterOpen = false;
    },

    clearFilter() {
      this.setFilter('');
    },

    resetTable() {
      this.search = '';
      this.filterVal = '';
      this.filterValue = '';
      this.page = 1;
      this.perPageOpen = false;
      this.filterOpen = false;
    },

    goToPage(p) {
      const maxPage = Math.max(1, this.totalPages);
      const target = Number(p) || 1;
      this.page = Math.min(Math.max(1, target), maxPage);
    },

    prevPage() {
      this.goToPage(this.currentPage - 1);
    },

    nextPage() {
      this.goToPage(this.currentPage + 1);
    },

    sortBy(key) {
      if (!key) return;
      if (this.sortByKey === key) {
        this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
      } else {
        this.sortByKey = key;
        this.sortDir = 'asc';
      }
      this.sortCol = this.sortByKey;
      this.page = 1;
    },

    sort(key) {
      this.sortBy(key);
    },
  };
}

export function wmsSelect({
  options = [],
  model = null,
  placeholder = '-- Pilih Data --',
  searchPlaceholder = 'Cari...',
  emptyText = 'Data tidak ditemukan',
  onCloseOthers = null,
} = {}) {
  return {
    options: Array.isArray(options) ? options : [],
    model: model !== null && model !== undefined ? String(model) : '',
    placeholder,
    searchPlaceholder,
    emptyText,
    onCloseOthers,
    open: false,
    search: '',
    stylePos: '',
    _onCloseEvent: null,
    _onReposition: null,
    _onPageHide: null,

    init() {
      this._onCloseEvent = (e) => {
        const exceptId = e?.detail?.except;
        if (exceptId && this.$el?.id === exceptId) return;
        this.close();
      };
      this._onReposition = () => {
        if (this.open) this.updatePosition();
      };
      this._onPageHide = () => this.close();

      window.addEventListener('wms-close-pickers', this._onCloseEvent);
      window.addEventListener('resize', this._onReposition);
      window.addEventListener('scroll', this._onReposition, true);
      window.addEventListener('pagehide', this._onPageHide);
    },

    destroy() {
      if (this._onCloseEvent) window.removeEventListener('wms-close-pickers', this._onCloseEvent);
      if (this._onReposition) {
        window.removeEventListener('resize', this._onReposition);
        window.removeEventListener('scroll', this._onReposition, true);
      }
      if (this._onPageHide) window.removeEventListener('pagehide', this._onPageHide);
    },

    get selectedValue() {
      return this.model !== null && this.model !== undefined ? String(this.model) : '';
    },

    get filteredOptions() {
      const list = Array.isArray(this.options) ? this.options : [];
      const q = String(this.search ?? '').toLowerCase().trim();
      if (!q) return list;
      return list.filter((opt) => {
        const label = String(opt?.label ?? '').toLowerCase();
        const sub = String(opt?.sub ?? '').toLowerCase();
        return label.includes(q) || sub.includes(q);
      });
    },

    get selectedLabel() {
      const list = Array.isArray(this.options) ? this.options : [];
      const found = list.find((opt) => String(opt?.id ?? '') === this.selectedValue);
      return found ? String(found.label ?? '') : '';
    },

    updatePosition() {
      const trigger = this.$refs.trigger;
      if (!trigger) return;

      const rect = trigger.getBoundingClientRect();
      const width = Math.max(rect.width, 240);
      const gap = 8;
      const desiredHeight = 290;
      const maxPanelHeight = Math.min(desiredHeight, window.innerHeight - 24);

      let left = rect.left;
      if (left + width > window.innerWidth - 12) {
        left = Math.max(12, window.innerWidth - width - 12);
      }

      const spaceBelow = window.innerHeight - rect.bottom - gap - 12;
      const spaceAbove = rect.top - gap - 12;

      const top =
        spaceBelow >= Math.min(maxPanelHeight, 170) || spaceBelow >= spaceAbove
          ? rect.bottom + gap
          : Math.max(12, rect.top - maxPanelHeight - gap);

      this.stylePos = `position: fixed; top: ${Math.round(top)}px; left: ${Math.round(left)}px; width: ${Math.round(width)}px; max-height: ${Math.round(maxPanelHeight)}px; z-index: 9999;`;
    },

    toggle() {
      const nextOpen = !this.open;
      if (nextOpen) {
        if (typeof this.onCloseOthers === 'function') {
          this.onCloseOthers();
        } else {
          const id = this.$el?.id || null;
          window.dispatchEvent(new CustomEvent('wms-close-pickers', { detail: { except: id } }));
        }
      }
      this.open = nextOpen;
      if (this.open) {
        this.search = '';
        this.$nextTick(() => {
          this.updatePosition();
          requestAnimationFrame(() => this.updatePosition());
          this.$refs.searchInput?.focus({ preventScroll: true });
        });
      }
    },

    selectOption(opt) {
      const nextVal = String(opt?.id ?? '');
      this.model = nextVal;
      this.open = false;
      this.search = '';
      this.$dispatch('wms-change', { value: nextVal, option: opt });
    },

    close() {
      this.open = false;
      this.search = '';
    },
  };
}

export function wmsDatePicker({
  model = '',
  placeholder = 'Pilih tanggal',
  onCloseOthers = null,
} = {}) {
  const parseIso = (val) => {
    if (!val || !/^\d{4}-\d{2}-\d{2}$/.test(String(val))) return new Date();
    const [y, m, d] = String(val).split('-').map(Number);
    return new Date(y, m - 1, d);
  };

  const initial = parseIso(model);

  return {
    model: model ? String(model) : '',
    placeholder,
    onCloseOthers,
    open: false,
    stylePos: '',
    calMonth: initial.getMonth(),
    calYear: initial.getFullYear(),
    _onCloseEvent: null,
    _onReposition: null,
    _onPageHide: null,
    monthNames: [
      'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ],
    monthShort: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
    dayNames: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],

    init() {
      this._onCloseEvent = (e) => {
        const exceptId = e?.detail?.except;
        if (exceptId && this.$el?.id === exceptId) return;
        this.close();
      };
      this._onReposition = () => {
        if (this.open) this.updatePosition();
      };
      this._onPageHide = () => this.close();

      window.addEventListener('wms-close-pickers', this._onCloseEvent);
      window.addEventListener('resize', this._onReposition);
      window.addEventListener('scroll', this._onReposition, true);
      window.addEventListener('pagehide', this._onPageHide);
    },

    destroy() {
      if (this._onCloseEvent) window.removeEventListener('wms-close-pickers', this._onCloseEvent);
      if (this._onReposition) {
        window.removeEventListener('resize', this._onReposition);
        window.removeEventListener('scroll', this._onReposition, true);
      }
      if (this._onPageHide) window.removeEventListener('pagehide', this._onPageHide);
    },

    get formattedDate() {
      if (!this.model) return this.placeholder;
      const parts = String(this.model).split('-').map(Number);
      if (parts.length !== 3 || parts.some(Number.isNaN)) return String(this.model);
      const [y, m, d] = parts;
      return `${d} ${this.monthShort[m - 1] ?? ''} ${y}`.trim();
    },

    get calendarDays() {
      const firstDay = new Date(this.calYear, this.calMonth, 1).getDay();
      const daysInMonth = new Date(this.calYear, this.calMonth + 1, 0).getDate();
      const cells = [];
      for (let i = 0; i < firstDay; i++) cells.push(null);
      for (let d = 1; d <= daysInMonth; d++) cells.push(d);
      return cells;
    },

    dateIso(day) {
      const m = String(this.calMonth + 1).padStart(2, '0');
      const d = String(day).padStart(2, '0');
      return `${this.calYear}-${m}-${d}`;
    },

    isToday(day) {
      if (!day) return false;
      const now = new Date();
      return (
        day === now.getDate() &&
        this.calMonth === now.getMonth() &&
        this.calYear === now.getFullYear()
      );
    },

    isSelected(day) {
      if (!day) return false;
      return this.dateIso(day) === String(this.model || '');
    },

    updatePosition() {
      const trigger = this.$refs.trigger;
      if (!trigger) return;
      const rect = trigger.getBoundingClientRect();
      const calWidth = 288;
      const calHeight = 320;
      const gap = 8;

      let left = rect.right - calWidth;
      if (left < 12) left = 12;
      if (left + calWidth > window.innerWidth - 12) {
        left = Math.max(12, window.innerWidth - calWidth - 12);
      }

      const spaceBelow = window.innerHeight - rect.bottom - gap - 12;
      const spaceAbove = rect.top - gap - 12;
      const top =
        spaceBelow >= 240 || spaceBelow >= spaceAbove
          ? rect.bottom + gap
          : Math.max(12, rect.top - calHeight - gap);

      this.stylePos = `position: fixed; top: ${Math.round(top)}px; left: ${Math.round(left)}px; z-index: 9999;`;
    },

    toggle() {
      const nextOpen = !this.open;
      if (nextOpen) {
        if (typeof this.onCloseOthers === 'function') {
          this.onCloseOthers();
        } else {
          const id = this.$el?.id || null;
          window.dispatchEvent(new CustomEvent('wms-close-pickers', { detail: { except: id } }));
        }
      }
      this.open = nextOpen;
      if (this.open) {
        const current = parseIso(this.model);
        this.calMonth = current.getMonth();
        this.calYear = current.getFullYear();

        this.$nextTick(() => {
          this.updatePosition();
          requestAnimationFrame(() => this.updatePosition());
        });
      }
    },

    selectDay(day) {
      if (!day) return;
      this.model = this.dateIso(day);
      this.open = false;
      this.$dispatch('wms-change', { value: this.model });
    },

    selectToday() {
      const now = new Date();
      this.calMonth = now.getMonth();
      this.calYear = now.getFullYear();
      this.model = this.dateIso(now.getDate());
      this.open = false;
      this.$dispatch('wms-change', { value: this.model });
    },

    prevMonth() {
      if (this.calMonth === 0) {
        this.calMonth = 11;
        this.calYear--;
      } else {
        this.calMonth--;
      }
    },

    nextMonth() {
      if (this.calMonth === 11) {
        this.calMonth = 0;
        this.calYear++;
      } else {
        this.calMonth++;
      }
    },

    close() {
      this.open = false;
    },
  };
}

function registerWmsComponents() {
  Alpine.data('wmsTable', wmsTable);
  Alpine.data('wmsSelect', wmsSelect);
  Alpine.data('wmsDatePicker', wmsDatePicker);
}

window.Alpine = Alpine;
window.wmsTable = wmsTable;
window.wmsSelect = wmsSelect;
window.wmsDatePicker = wmsDatePicker;

document.addEventListener('alpine:init', registerWmsComponents, { once: true });

if (!window.__alpineStarted) {
  window.__alpineStarted = true;
  registerWmsComponents();
  Alpine.start();
}