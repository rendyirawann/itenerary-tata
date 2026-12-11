/**
 * localStorage yang aman untuk Safari. Saat "Blokir Semua Cookie" aktif atau
 * penyimpanan penuh, menyentuh localStorage melempar error. Di sini error itu
 * diabaikan supaya halaman tetap jalan (fitur kecil seperti "akun tersimpan"
 * saja yang tidak aktif).
 */
export const storage = {
    get(key) {
        try {
            return window.localStorage.getItem(key);
        } catch {
            return null;
        }
    },
    set(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch {
            /* abaikan: penyimpanan tidak tersedia */
        }
    },
    remove(key) {
        try {
            window.localStorage.removeItem(key);
        } catch {
            /* abaikan: penyimpanan tidak tersedia */
        }
    },
};
