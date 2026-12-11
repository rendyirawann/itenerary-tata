import axios from 'axios';
import { errorMessage, fieldErrors } from '../bootstrap';
import { percent, rupiah, rupiahShort, timeRange } from '../lib/format';
import { directionsLink, mapsLink } from '../lib/maps';
import { storage } from '../lib/storage';

/**
 * Halaman detail trip: jadwal per hari, kegiatan, centang selesai,
 * pengeluaran, budget, anggota, dan pengingat saat aplikasi terbuka.
 *
 * Setiap perubahan dikirim ke server lalu state diganti dengan payload trip
 * terbaru dari respon, sehingga angka budget selalu sama dengan server.
 */

const EXPENSE_FOR_ACTIVITY = {
    food: 'food',
    transport: 'transport',
    stay: 'stay',
    shopping: 'shopping',
    sightseeing: 'ticket',
    activity: 'ticket',
    other: 'other',
};

const emptyPlace = () => null;

export default ({ trip, options, urls, initialDay = null }) => ({
    trip,
    options,
    urls,
    tab: 'schedule',
    dayId: null,
    expanded: null,
    sheet: null,
    form: {},
    errors: {},
    editing: null,
    busy: false,
    _timers: [],

    // Formatter untuk template.
    rupiah,
    rupiahShort,
    percent,
    timeRange,
    mapsLink,

    init() {
        const days = this.trip.days || [];
        this.dayId = days.some((d) => d.id === initialDay) ? initialDay : this.todayDayId() || days[0]?.id || null;

        const hash = window.location.hash.replace('#', '');
        if (hash === 'budget') this.tab = 'budget';

        this.$watch('tab', (value) => history.replaceState(null, '', value === 'budget' ? '#budget' : ' '));
        this.$watch('sheet', (value) => document.body.classList.toggle('overflow-hidden', Boolean(value)));

        this.scheduleReminders();

        // Data bisa diubah anggota lain; segarkan saat tab kembali dibuka.
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && !this.sheet) this.refresh();
        });

        this.$nextTick(() => this.scrollChipIntoView());
    },

    /* ------------------------------------------------------------------ */
    /* Data turunan                                                        */
    /* ------------------------------------------------------------------ */

    get day() {
        return (this.trip.days || []).find((d) => d.id === this.dayId) ?? null;
    },

    /** "14 – 16 Mar 2027" (tanggal disimpan tanpa jam, jadi dibaca sebagai UTC). */
    get dateRange() {
        const { start_date: start, end_date: end } = this.trip;
        if (!start) return '';
        const format = (iso, options) =>
            new Intl.DateTimeFormat('id-ID', { ...options, timeZone: 'UTC' }).format(new Date(`${iso}T00:00:00Z`));
        const full = { day: 'numeric', month: 'short', year: 'numeric' };
        if (!end || end === start) return format(start, full);

        const sameYear = start.slice(0, 4) === end.slice(0, 4);
        const sameMonth = sameYear && start.slice(0, 7) === end.slice(0, 7);
        const first = sameMonth ? { day: 'numeric' } : sameYear ? { day: 'numeric', month: 'short' } : full;
        return `${format(start, first)} – ${format(end, full)}`;
    },

    get summary() {
        return this.trip.summary;
    },

    get activities() {
        return (this.trip.days || []).flatMap((d) => d.activities || []);
    },

    get allExpenses() {
        const fromActivities = this.activities.flatMap((a) => (a.expenses || []).map((e) => ({ ...e, activity: a })));
        const general = (this.trip.general_expenses || []).map((e) => ({ ...e, activity: null }));
        return [...general, ...fromActivities];
    },

    get recentPlaces() {
        return this.activities.flatMap((a) => [a.from, a.to]).filter(Boolean);
    },

    get spentByCategory() {
        const totals = {};
        for (const e of this.allExpenses) {
            totals[e.category] ??= { value: e.category, label: e.category_label, emoji: e.category_emoji, amount: 0 };
            totals[e.category].amount += e.amount;
        }
        return Object.values(totals).sort((a, b) => b.amount - a.amount);
    },

    get dayOptions() {
        return (this.trip.days || []).map((d) => ({
            value: d.id,
            label: `Day ${d.position}${d.title ? ` · ${d.title}` : ''}`,
            hint: d.date_label || '',
        }));
    },

    get activityOptions() {
        return [
            { value: '', label: 'Pengeluaran umum', emoji: '🧾', hint: 'Tidak terkait kegiatan tertentu' },
            ...(this.trip.days || []).flatMap((d) =>
                (d.activities || []).map((a) => ({
                    value: a.id,
                    label: a.title,
                    emoji: a.category_emoji,
                    hint: `Day ${d.position}${a.start_time ? ` · ${a.start_time}` : ''}`,
                })),
            ),
        ];
    },

    get reminderOptions() {
        return [{ value: '', label: 'Tanpa pengingat', emoji: '🔕' }, ...this.options.reminders.map((r) => ({ ...r, emoji: '⏰' }))];
    },

    dayStats(day) {
        const list = day?.activities || [];
        const done = list.filter((a) => a.is_done).length;
        return { total: list.length, done, percent: percent(done, list.length) };
    },

    dayRoute(day) {
        const stops = [];
        for (const a of day?.activities || []) {
            for (const place of [a.from, a.to]) {
                if (place && stops[stops.length - 1]?.name !== place.name) stops.push(place);
            }
        }
        return stops.length >= 2 ? directionsLink(stops) : null;
    },

    activityRoute(a) {
        if (a.from && a.to) return directionsLink([a.from, a.to]);
        return mapsLink(a.to || a.from);
    },

    /** Hari trip yang jatuh hari ini (zona waktu perangkat cukup untuk sorot awal). */
    todayDayId() {
        const today = new Date();
        const iso = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
        return (this.trip.days || []).find((d) => d.date === iso)?.id ?? null;
    },

    selectDay(id) {
        this.dayId = id;
        this.expanded = null;
        this.$nextTick(() => this.scrollChipIntoView());
    },

    scrollChipIntoView() {
        this.$refs.chips?.querySelector('[data-active="true"]')?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
    },

    url(name, id = '') {
        return this.urls[name].replace('__ID__', id);
    },

    /* ------------------------------------------------------------------ */
    /* Komunikasi server                                                   */
    /* ------------------------------------------------------------------ */

    async send(method, url, data = {}, { toast = true } = {}) {
        this.busy = true;
        this.errors = {};

        try {
            const { data: response } = await axios({ method, url, data });
            if (response.trip) {
                this.trip = response.trip;
                this.scheduleReminders();
            }
            if (toast) this.$store.toast.show(response.message);
            return response;
        } catch (error) {
            this.errors = fieldErrors(error);
            if (error?.response?.status !== 419) this.$store.toast.error(errorMessage(error));
            throw error;
        } finally {
            this.busy = false;
        }
    },

    async refresh() {
        try {
            const { data } = await axios.get(this.urls.data);
            this.trip = data.trip;
            if (!this.day) this.dayId = this.trip.days[0]?.id ?? null;
            this.scheduleReminders();
        } catch {
            /* diam — data lama tetap tampil */
        }
    },

    open(name) {
        this.errors = {};
        this.sheet = name;
    },

    close() {
        this.sheet = null;
        this.errors = {};
    },

    error(field) {
        return this.errors[field]?.[0] ?? '';
    },

    /* ------------------------------------------------------------------ */
    /* Kegiatan                                                            */
    /* ------------------------------------------------------------------ */

    newActivity() {
        const last = (this.day?.activities || []).filter((a) => a.end_time || a.start_time).at(-1);
        const lastPlace = last?.to || last?.from || null;

        this.editing = null;
        this.form = {
            trip_day_id: this.dayId,
            title: '',
            category: 'sightseeing',
            start_time: last?.end_time || '',
            end_time: '',
            from: lastPlace ? { ...lastPlace } : emptyPlace(),
            to: emptyPlace(),
            estimated_cost: null,
            reminder_minutes: '',
            notes: '',
        };
        this.open('activity');
    },

    editActivity(a) {
        this.editing = a.id;
        this.form = {
            trip_day_id: a.trip_day_id,
            title: a.title,
            category: a.category,
            start_time: a.start_time || '',
            end_time: a.end_time || '',
            from: a.from ? { ...a.from } : emptyPlace(),
            to: a.to ? { ...a.to } : emptyPlace(),
            estimated_cost: a.estimated_cost || null,
            reminder_minutes: a.reminder_minutes ?? '',
            notes: a.notes || '',
        };
        this.open('activity');
    },

    activityPayload() {
        const f = this.form;
        const place = (prefix, p) => ({
            [`${prefix}_name`]: p?.name || null,
            [`${prefix}_address`]: p?.address || null,
            [`${prefix}_lat`]: p?.lat ?? null,
            [`${prefix}_lng`]: p?.lng ?? null,
            [`${prefix}_place_id`]: p?.place_id || null,
        });

        return {
            trip_day_id: f.trip_day_id,
            title: f.title,
            category: f.category,
            start_time: f.start_time || null,
            end_time: f.end_time || null,
            estimated_cost: f.estimated_cost ?? null,
            reminder_minutes: f.reminder_minutes === '' || f.reminder_minutes === null ? null : Number(f.reminder_minutes),
            notes: f.notes || null,
            ...place('from', f.from),
            ...place('to', f.to),
        };
    },

    async saveActivity() {
        if (this.busy) return;
        const payload = this.activityPayload();

        try {
            if (this.editing) {
                await this.send('patch', this.url('activity', this.editing), payload);
            } else {
                await this.send('post', this.urls.activities, payload);
            }
            this.dayId = payload.trip_day_id;
            this.close();
        } catch {
            /* error per field sudah ditampilkan */
        }
    },

    async toggleDone(a) {
        const next = !a.is_done;
        a.is_done = next; // optimis, langsung terasa di HP

        try {
            await this.send('patch', this.url('toggle', a.id), { is_done: next }, { toast: next });
        } catch {
            a.is_done = !next;
        }
    },

    async deleteActivity(a) {
        const ok = await this.$store.confirm.ask({
            title: 'Hapus kegiatan?',
            message: `"${a.title}" beserta catatan pengeluarannya akan dihapus.`,
            confirmLabel: 'Hapus',
            danger: true,
        });
        if (!ok) return;

        try {
            await this.send('delete', this.url('activity', a.id));
            this.close();
        } catch {
            /* sudah ditangani */
        }
    },

    /* ------------------------------------------------------------------ */
    /* Pengeluaran                                                         */
    /* ------------------------------------------------------------------ */

    newExpense(activity = null) {
        this.editing = null;
        this.form = {
            title: '',
            amount: null,
            category: activity ? EXPENSE_FOR_ACTIVITY[activity.category] || 'other' : 'other',
            activity_id: activity?.id ?? '',
        };
        this.open('expense');
    },

    editExpense(e) {
        this.editing = e.id;
        this.form = { title: e.title, amount: e.amount, category: e.category, activity_id: e.activity_id ?? '' };
        this.open('expense');
    },

    async saveExpense() {
        if (this.busy) return;
        const payload = { ...this.form, activity_id: this.form.activity_id || null };

        try {
            if (this.editing) {
                await this.send('patch', this.url('expense', this.editing), payload);
            } else {
                await this.send('post', this.urls.expenses, payload);
            }
            this.close();
        } catch {
            /* sudah ditangani */
        }
    },

    async deleteExpense(e) {
        const ok = await this.$store.confirm.ask({
            title: 'Hapus pengeluaran?',
            message: `"${e.title}" (${rupiah(e.amount)}) akan dihapus.`,
            confirmLabel: 'Hapus',
            danger: true,
        });
        if (!ok) return;

        try {
            await this.send('delete', this.url('expense', e.id));
            this.close();
        } catch {
            /* sudah ditangani */
        }
    },

    /* ------------------------------------------------------------------ */
    /* Hari                                                                */
    /* ------------------------------------------------------------------ */

    async addDay() {
        try {
            const response = await this.send('post', this.urls.days, {});
            this.selectDay(response.day_id);
        } catch {
            /* sudah ditangani */
        }
    },

    editDay(day) {
        this.editing = day.id;
        this.form = { title: day.title || '', notes: day.notes || '' };
        this.open('day');
    },

    async saveDay() {
        try {
            await this.send('patch', this.url('day', this.editing), this.form);
            this.close();
        } catch {
            /* sudah ditangani */
        }
    },

    async deleteDay(day) {
        const count = day.activities?.length || 0;
        const ok = await this.$store.confirm.ask({
            title: `Hapus Day ${day.position}?`,
            message: count
                ? `${count} kegiatan di hari ini ikut terhapus. Nomor hari setelahnya akan bergeser.`
                : 'Nomor hari setelahnya akan bergeser.',
            confirmLabel: 'Hapus hari',
            danger: true,
        });
        if (!ok) return;

        try {
            await this.send('delete', this.url('day', day.id));
            this.dayId = this.trip.days[Math.max(0, day.position - 2)]?.id ?? this.trip.days[0]?.id ?? null;
            this.close();
        } catch {
            /* sudah ditangani */
        }
    },

    /* ------------------------------------------------------------------ */
    /* Budget                                                              */
    /* ------------------------------------------------------------------ */

    editBudget() {
        this.form = { budget: this.trip.budget || null };
        this.open('budget');
    },

    async saveBudget() {
        const t = this.trip;

        try {
            await this.send('put', this.urls.update, {
                title: t.title,
                destination: t.destination,
                cover_emoji: t.cover_emoji,
                start_date: t.start_date,
                end_date: t.end_date,
                timezone: t.timezone,
                notes: t.notes,
                budget: this.form.budget ?? 0,
            });
            this.close();
        } catch {
            /* sudah ditangani */
        }
    },

    /* ------------------------------------------------------------------ */
    /* Anggota                                                             */
    /* ------------------------------------------------------------------ */

    openMembers() {
        this.form = { identifier: '' };
        this.open('members');
    },

    async addMember() {
        try {
            await this.send('post', this.urls.members, this.form);
            this.form.identifier = '';
        } catch {
            /* sudah ditangani */
        }
    },

    async removeMember(member) {
        const ok = await this.$store.confirm.ask({
            title: 'Keluarkan anggota?',
            message: `${member.name} tidak bisa melihat dan mengedit trip ini lagi.`,
            confirmLabel: 'Keluarkan',
            danger: true,
        });
        if (!ok) return;

        try {
            await this.send('delete', this.url('member', member.id));
        } catch {
            /* sudah ditangani */
        }
    },

    /* ------------------------------------------------------------------ */
    /* Pengingat saat aplikasi terbuka                                     */
    /* ------------------------------------------------------------------ */

    scheduleReminders() {
        this._timers.forEach(clearTimeout);
        this._timers = [];

        const horizon = 24 * 60 * 60 * 1000;
        const now = Date.now();

        for (const a of this.activities) {
            if (!a.remind_at || a.is_done) continue;
            const delay = Date.parse(a.remind_at) - now;
            if (delay > 0 && delay < horizon) {
                this._timers.push(setTimeout(() => this.fireReminder(a), delay));
            }
        }
    },

    async fireReminder(a) {
        const body = `Mulai pukul ${a.start_time}${a.from?.name || a.to?.name ? ` di ${a.from?.name || a.to?.name}` : ''}`;
        this.$store.toast.show(`⏰ ${a.title} — ${body}`, 'reminder', 10000);

        // Bila Web Push aktif, server sudah mengirim notifikasi sistem.
        if (storage.get('it-push') === '1') return;
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        try {
            const registration = await navigator.serviceWorker?.getRegistration();
            const options = { body, icon: '/android-chrome-192x192.png', badge: '/favicon-32x32.png', tag: `activity-${a.id}` };
            if (registration) {
                await registration.showNotification(`⏰ ${a.title}`, options);
            } else {
                new Notification(`⏰ ${a.title}`, options);
            }
        } catch {
            /* toast di dalam aplikasi sudah cukup */
        }
    },
});
