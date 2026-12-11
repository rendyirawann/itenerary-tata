/** Format angka & teks untuk UI berbahasa Indonesia. */

const rupiahFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

/** 1750000 → "Rp 1.750.000" */
export function rupiah(value) {
    return `Rp ${rupiahFormatter.format(Math.round(Number(value) || 0))}`;
}

/** 1750000 → "1,75 jt" (ringkas, untuk chip kecil). */
export function rupiahShort(value) {
    const n = Number(value) || 0;
    if (Math.abs(n) >= 1_000_000) return `${(n / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 2 })} jt`;
    if (Math.abs(n) >= 1_000) return `${(n / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} rb`;
    return rupiahFormatter.format(n);
}

/** "Rp 1.750.000" → 1750000 */
export function digits(value) {
    const only = String(value ?? '').replace(/\D+/g, '');
    return only === '' ? null : Number(only);
}

/** 1750000 → "1.750.000" (untuk isi input). */
export function thousands(value) {
    const n = digits(value);
    return n === null ? '' : rupiahFormatter.format(n);
}

/** Persentase 0–100 yang aman dari pembagian nol. */
export function percent(part, total) {
    if (!total || total <= 0) return 0;
    return Math.max(0, Math.min(100, Math.round((part / total) * 100)));
}

/** Rentang jam "08:00 – 10:00" / "08:00". */
export function timeRange(start, end) {
    if (!start && !end) return '';
    if (start && end) return `${start} – ${end}`;
    return start || `s/d ${end}`;
}
