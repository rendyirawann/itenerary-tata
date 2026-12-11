/**
 * Store global: toast, konfirmasi, dan sesi kedaluwarsa.
 */
export function registerStores(Alpine) {
    Alpine.store('toast', {
        items: [],
        _id: 0,

        show(message, type = 'success', timeout = 3200) {
            if (!message) return;
            const id = ++this._id;
            this.items.push({ id, message, type });
            setTimeout(() => this.remove(id), timeout);
        },

        error(message) {
            this.show(message, 'error', 5000);
        },

        remove(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Ya, lanjut',
        danger: false,
        _resolve: null,

        ask({ title = 'Yakin?', message = '', confirmLabel = 'Ya, lanjut', danger = false } = {}) {
            this.title = title;
            this.message = message;
            this.confirmLabel = confirmLabel;
            this.danger = danger;
            this.open = true;
            return new Promise((resolve) => {
                this._resolve = resolve;
            });
        },

        answer(value) {
            this.open = false;
            this._resolve?.(value);
            this._resolve = null;
        },
    });

    Alpine.store('session', { expired: false });
    window.addEventListener('session-expired', () => {
        Alpine.store('session').expired = true;
    });
}

/**
 * Form biasa (POST) yang butuh konfirmasi, mis. hapus trip:
 *   <form x-data x-confirm="{ title, message }">
 */
export function registerConfirmDirective(Alpine) {
    Alpine.directive('confirm', (el, { expression }, { evaluate }) => {
        el.addEventListener('submit', async (event) => {
            if (el.dataset.confirmed === '1') return;
            event.preventDefault();
            const options = expression ? evaluate(expression) : {};
            const ok = await Alpine.store('confirm').ask({ danger: true, ...options });
            if (ok) {
                el.dataset.confirmed = '1';
                el.requestSubmit ? el.requestSubmit() : el.submit();
            }
        });
    });
}
