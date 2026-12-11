{{-- Tombol aksi bottom sheet. $delete = ekspresi Alpine untuk hapus (opsional). --}}
<div class="flex shrink-0 gap-2 border-t border-brand-50 bg-white px-5 pt-3 pb-4">
    @if (! empty($delete))
        <button type="button" class="btn-danger !px-3" x-show="editing" @click="{{ $delete }}" :disabled="busy" aria-label="{{ $deleteLabel ?? 'Hapus' }}">
            <x-icon name="trash" />
            <span class="sr-only sm:not-sr-only">{{ $deleteLabel ?? 'Hapus' }}</span>
        </button>
    @endif
    <button type="submit" class="btn-primary flex-1" :disabled="busy">
        <span x-show="!busy">Simpan</span>
        <span x-show="busy" x-cloak class="flex items-center gap-2">
            <span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Menyimpan…
        </span>
    </button>
</div>
