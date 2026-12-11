import axios from 'axios';
import { storage } from '../lib/storage';

/**
 * Pengingat lewat Web Push (muncul walau aplikasi ditutup).
 *
 * Safari iPhone/iPad: hanya bisa setelah aplikasi ditambahkan ke Layar Utama
 * (iOS 16.4+) dan dibuka dari ikon tersebut. Status itu dideteksi di sini
 * agar UI bisa memberi petunjuk yang tepat.
 */
const urlBase64ToUint8Array = (base64) => {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
};

export const isIos = () =>
    /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
export const isStandalone = () => window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true;

export async function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) return null;
    try {
        return await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    } catch {
        return null;
    }
}

export default ({ vapidKey, storeUrl, destroyUrl } = {}) => ({
    supported: false,
    needsInstall: false,
    permission: 'default',
    subscribed: false,
    busy: false,

    async init() {
        const hasApis = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        this.needsInstall = isIos() && !isStandalone();
        this.supported = hasApis && Boolean(vapidKey);
        this.permission = 'Notification' in window ? Notification.permission : 'denied';

        if (!this.supported) return;

        const registration = await registerServiceWorker();
        const subscription = await registration?.pushManager.getSubscription();
        this.subscribed = Boolean(subscription);
        this.remember();
    },

    /** Dipakai halaman trip agar tidak menampilkan notifikasi ganda. */
    remember() {
        if (this.subscribed) storage.set('it-push', '1');
        else storage.remove('it-push');
    },

    async enable() {
        if (!this.supported || this.busy) return;
        this.busy = true;

        try {
            const permission = await Notification.requestPermission();
            this.permission = permission;

            if (permission !== 'granted') {
                this.$store.toast.error('Izin notifikasi ditolak. Aktifkan lewat pengaturan browser ya.');
                return;
            }

            const registration = (await navigator.serviceWorker.getRegistration()) || (await registerServiceWorker());
            const subscription =
                (await registration.pushManager.getSubscription()) ||
                (await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidKey),
                }));

            const json = subscription.toJSON();
            const encoding = (PushManager.supportedContentEncodings || ['aes128gcm'])[0];
            const { data } = await axios.post(storeUrl, { ...json, content_encoding: encoding });
            this.subscribed = true;
            this.remember();
            this.$store.toast.show(data.message);
        } catch (error) {
            this.$store.toast.error(error?.response?.data?.message || 'Gagal mengaktifkan notifikasi di perangkat ini.');
        } finally {
            this.busy = false;
        }
    },

    async disable() {
        if (this.busy) return;
        this.busy = true;

        try {
            const registration = await navigator.serviceWorker.getRegistration();
            const subscription = await registration?.pushManager.getSubscription();

            if (subscription) {
                await axios.delete(destroyUrl, { data: { endpoint: subscription.endpoint } });
                await subscription.unsubscribe();
            }

            this.subscribed = false;
            this.remember();
            this.$store.toast.show('Notifikasi pengingat dimatikan di perangkat ini.');
        } catch {
            this.$store.toast.error('Gagal mematikan notifikasi. Coba lagi.');
        } finally {
            this.busy = false;
        }
    },
});
