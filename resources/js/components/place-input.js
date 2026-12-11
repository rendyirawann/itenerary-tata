import { mapsProvider, resolvePlace, searchPlaces } from '../lib/maps';

/**
 * Input lokasi: ketik bebas (manual) ATAU pilih hasil pencarian peta.
 *
 * Nilai: { name, address, lat, lng, place_id } atau null.
 *   <div x-data="placeInput({ value, recent })" x-modelable="value" x-model="form.from">
 *
 * Mengetik langsung mengisi nilai manual, jadi tanpa memilih saran pun
 * lokasi tetap tersimpan. Memilih saran menambahkan alamat & koordinat.
 */
export default ({ value = null, recent = [] } = {}) => ({
    value,
    recent,
    query: value?.name ?? '',
    results: [],
    open: false,
    loading: false,
    active: -1,
    provider: mapsProvider,
    _timer: null,
    _abort: null,

    init() {
        this.$watch('value', (v) => {
            if (!this.open && (v?.name ?? '') !== this.query) this.query = v?.name ?? '';
        });
    },

    get linked() {
        return this.value && this.value.lat != null && this.value.lng != null;
    },

    get recentMatches() {
        const q = this.query.trim().toLowerCase();
        const list = (Array.isArray(this.recent) ? this.recent : []).filter((p) => p?.name);
        const unique = list.filter((p, i) => list.findIndex((x) => x.name === p.name) === i);
        return unique
            .filter((p) => !q || p.name.toLowerCase().includes(q))
            .filter((p) => p.name.toLowerCase() !== q)
            .slice(0, 4);
    },

    /** Pecah teks jadi [sebelum, cocok, sesudah] untuk menebalkan bagian yang diketik. */
    highlight(text) {
        const source = String(text ?? '');
        const needle = this.query.trim().toLowerCase();
        const at = needle ? source.toLowerCase().indexOf(needle) : -1;
        if (at < 0) return [source, '', ''];
        return [source.slice(0, at), source.slice(at, at + needle.length), source.slice(at + needle.length)];
    },

    onInput() {
        const text = this.query.trim();
        this.open = true;
        this.active = -1;
        this.value = text ? { name: text, address: null, lat: null, lng: null, place_id: null } : null;

        clearTimeout(this._timer);
        if (text.length < 2 || this.provider === 'none') {
            this.results = [];
            this.loading = false;
            return;
        }

        this.loading = true;
        this._timer = setTimeout(() => this.search(text), 350);
    },

    async search(text) {
        this._abort?.abort();
        this._abort = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const results = await searchPlaces(text, this._abort?.signal);
        if (text === this.query.trim()) {
            this.results = results;
            this.loading = false;
        }
    },

    async pick(item) {
        this.loading = true;
        const place = await resolvePlace(item);
        this.value = place;
        this.query = place.name;
        this.loading = false;
        this.close();
    },

    useTyped() {
        this.close();
    },

    clear() {
        this.value = null;
        this.query = '';
        this.results = [];
        this.$nextTick(() => this.$refs.input?.focus());
    },

    close() {
        this.open = false;
        this.results = [];
        this.active = -1;
    },
});
