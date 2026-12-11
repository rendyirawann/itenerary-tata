{{-- Kepala bottom sheet. $title = ekspresi Alpine. --}}
<div class="flex shrink-0 items-center gap-2 px-5 pt-3 pb-3">
    <span class="absolute top-2 left-1/2 h-1.5 w-10 -translate-x-1/2 rounded-full bg-brand-100 sm:hidden" aria-hidden="true"></span>
    <h2 id="{{ $titleId }}" class="mt-3 min-w-0 flex-1 truncate text-xl font-black text-brand-950" x-text="{{ $title }}"></h2>
    <button type="button" class="btn-icon mt-2 -mr-2" @click="close()" aria-label="Tutup">
        <x-icon name="x" class="size-6" />
    </button>
</div>
