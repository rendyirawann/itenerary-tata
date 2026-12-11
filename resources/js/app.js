/**
 * Entry point aplikasi (beranda, auth, dan aplikasi trip).
 * Panel admin lama memakai aset Metronic sendiri dan tidak memuat file ini.
 */
import './bootstrap';
import Alpine from 'alpinejs';
import combobox from './components/combobox';
import moneyInput from './components/money-input';
import notifications from './components/notifications';
import placeInput from './components/place-input';
import push, { registerServiceWorker } from './components/push';
import { registerConfirmDirective, registerStores } from './components/stores';
import tripPage from './pages/trip';
import { storage } from './lib/storage';

registerStores(Alpine);
registerConfirmDirective(Alpine);

Alpine.data('combobox', combobox);
Alpine.data('placeInput', placeInput);
Alpine.data('moneyInput', moneyInput);
Alpine.data('notifications', notifications);
Alpine.data('push', push);
Alpine.data('tripPage', tripPage);

/** Tampilkan / sembunyikan password. */
Alpine.data('passwordField', () => ({
    show: false,
    toggle() {
        this.show = !this.show;
    },
}));

/** Hitung mundur saat login dikunci sementara (429). */
Alpine.data('countdown', (seconds = 0) => ({
    left: Number(seconds) || 0,
    init() {
        if (this.left <= 0) return;
        const timer = setInterval(() => {
            this.left -= 1;
            if (this.left <= 0) clearInterval(timer);
        }, 1000);
    },
}));

/** Akun yang pernah masuk di perangkat ini (hanya identitas, tidak pernah password). */
Alpine.data('savedAccounts', () => ({
    key: 'it-accounts',
    accounts: [],
    init() {
        try {
            this.accounts = JSON.parse(storage.get(this.key) || '[]').slice(0, 4);
        } catch {
            this.accounts = [];
        }
    },
    remember(identifier) {
        const value = String(identifier || '').trim();
        if (!value) return;
        const next = [value, ...this.accounts.filter((a) => a !== value)].slice(0, 4);
        storage.set(this.key, JSON.stringify(next));
    },
    forget() {
        storage.remove(this.key);
        this.accounts = [];
    },
}));

// Alpine menolak promise internal {isFromCancelledTransition} saat transisi
// x-show dibatalkan (elemen disembunyikan lagi sebelum animasinya selesai, mis.
// tombol + yang ikut hilang ketika dialog konfirmasi menutup). Itu bukan error,
// jadi jangan sampai tercatat sebagai error di console Safari.
window.addEventListener('unhandledrejection', (event) => {
    if (event.reason && event.reason.isFromCancelledTransition) {
        event.preventDefault();
    }
});

window.Alpine = Alpine;
Alpine.start();

// Tanda untuk jaring pengaman di layouts/base: skrip berhasil jalan.
document.documentElement.setAttribute('data-app-ready', '');

// Service worker dipakai untuk notifikasi pengingat & ikon PWA.
if (document.querySelector('meta[name="app-auth"]')) {
    registerServiceWorker();
}
