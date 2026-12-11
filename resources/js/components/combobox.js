/**
 * Dropdown yang bisa dicari (dipakai untuk SEMUA pilihan di aplikasi).
 *
 * Pemakaian (lihat resources/views/components/select.blade.php):
 *   <div x-data="combobox({ options, value })" x-modelable="value" x-model="form.category">
 *
 * Opsi: [{ value, label, emoji?, hint? }]
 */
const normalize = (text) =>
    String(text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim();

export default ({ options = [], value = null, placeholder = 'Pilih…', search = 'Cari…', clearable = false } = {}) => ({
    options,
    value,
    placeholder,
    searchPlaceholder: search,
    clearable,
    open: false,
    query: '',
    active: 0,

    init() {
        this.$watch('open', (isOpen) => {
            if (!isOpen) return;
            this.query = '';
            this.active = Math.max(
                0,
                this.filtered.findIndex((o) => this.isSelected(o)),
            );

            // Pastikan panel terlihat (mis. dropdown di bagian bawah bottom sheet).
            this.$nextTick(() => this.$refs.list?.parentElement?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
            // Di HP keyboard tidak langsung dibuka agar daftar pilihan tetap terlihat;
            // kolom cari tinggal diketuk bila perlu.
            if (window.matchMedia?.('(pointer: fine)').matches) {
                this.$nextTick(() => this.$refs.search?.focus({ preventScroll: true }));
            }
        });
    },

    get selected() {
        return this.options.find((o) => this.isSelected(o)) ?? null;
    },

    get filtered() {
        const q = normalize(this.query);
        if (!q) return this.options;
        return this.options.filter((o) => normalize(`${o.label} ${o.hint ?? ''} ${o.value}`).includes(q));
    },

    isSelected(option) {
        return this.value !== null && this.value !== undefined && String(option.value) === String(this.value);
    },

    toggle() {
        this.open = !this.open;
    },

    choose(option) {
        this.value = option ? option.value : null;
        this.open = false;
        this.$nextTick(() => this.$refs.button?.focus({ preventScroll: true }));
    },

    move(step) {
        const count = this.filtered.length;
        if (count === 0) return;
        this.active = (this.active + step + count) % count;
        this.$nextTick(() => this.$refs.list?.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' }));
    },

    enter() {
        const option = this.filtered[this.active];
        if (option) this.choose(option);
    },
});
