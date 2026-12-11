/**
 * HTTP client bersama.
 *
 * - X-CSRF-TOKEN dikirim otomatis dari <meta name="csrf-token">.
 * - 419 (sesi/token kedaluwarsa) → modal "Sesi kedaluwarsa" + tombol muat ulang.
 * - 401 → kembali ke halaman masuk.
 * - Token CSRF diperbarui berkala selama tab terbuka, agar form panjang tidak
 *   gagal 419 setelah lama didiamkan.
 *
 * Realtime (Laravel Echo / Reverb) tidak dimuat di sini; lihat resources/js/echo.js
 * bila suatu saat dibutuhkan.
 */
import axios from 'axios';

const meta = document.querySelector('meta[name="csrf-token"]');

window.axios = axios;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common.Accept = 'application/json';
axios.defaults.withCredentials = true;

export function csrfToken() {
    return meta?.getAttribute('content') ?? '';
}

export function setCsrfToken(token) {
    if (!token) return;
    meta?.setAttribute('content', token);
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        input.value = token;
    });
}

setCsrfToken(csrfToken());

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        const status = error?.response?.status;

        if (status === 419) {
            window.dispatchEvent(new CustomEvent('session-expired'));
        } else if (status === 401) {
            window.location.href = '/admin/login';
        }

        return Promise.reject(error);
    },
);

/** Perbarui token CSRF tiap 20 menit selama tab terlihat (juga menjaga sesi tetap hidup). */
const refreshUrl = document.querySelector('meta[name="csrf-refresh-url"]')?.getAttribute('content');

if (refreshUrl) {
    const refresh = () => {
        if (document.visibilityState !== 'visible') return;
        axios
            .get(refreshUrl)
            .then(({ data }) => setCsrfToken(data?.token))
            .catch(() => {});
    };

    window.setInterval(refresh, 20 * 60 * 1000);
    document.addEventListener('visibilitychange', () => {
        // Safari iOS sering membekukan tab; segarkan saat kembali dibuka.
        if (document.visibilityState === 'visible') refresh();
    });
}

/** Ambil pesan error ramah dari respon axios. */
export function errorMessage(error, fallback = 'Ups, ada yang salah. Coba lagi ya.') {
    if (!error?.response) {
        return 'Koneksi terputus. Periksa internet lalu coba lagi.';
    }

    return error.response.data?.message || fallback;
}

/** Ambil error per field ({field: [pesan]}) dari respon 422. */
export function fieldErrors(error) {
    return error?.response?.status === 422 ? (error.response.data?.errors ?? {}) : {};
}
