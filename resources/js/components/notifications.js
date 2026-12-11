import axios from 'axios';

/**
 * Lonceng notifikasi di header: daftar pengingat terbaru.
 * Polling ringan tiap 60 detik hanya saat tab terlihat.
 */
export default ({ url, readUrl } = {}) => ({
    open: false,
    unread: 0,
    items: [],
    loaded: false,

    init() {
        this.fetch();
        setInterval(() => document.visibilityState === 'visible' && this.fetch(), 60_000);
    },

    async fetch() {
        try {
            const { data } = await axios.get(url);
            this.unread = data.unread ?? 0;
            this.items = data.items ?? [];
            this.loaded = true;
        } catch {
            /* diam: lonceng bukan fitur kritis */
        }
    },

    async toggle() {
        this.open = !this.open;
        if (this.open && this.unread > 0) {
            try {
                await axios.post(readUrl);
                this.unread = 0;
            } catch {
                /* abaikan */
            }
        }
    },
});
