import { digits, thousands } from '../lib/format';

/**
 * Input rupiah dengan pemisah ribuan otomatis ("1.750.000").
 *   <div x-data="moneyInput(1750000)" x-modelable="amount" x-model="form.estimated_cost">
 * Nilai yang dikirim ke server tetap angka murni.
 */
export default (initial = null) => ({
    amount: initial === '' ? null : initial,
    display: thousands(initial),

    init() {
        this.$watch('amount', (value) => {
            const formatted = thousands(value);
            if (formatted !== this.display) this.display = formatted;
        });
    },

    onInput(event) {
        const value = digits(event.target.value);
        this.amount = value;
        this.display = thousands(value);
        event.target.value = this.display;
    },

    preset(value) {
        this.amount = value;
    },
});
