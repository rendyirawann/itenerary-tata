{{--
    Input rupiah dengan pemisah ribuan otomatis.
        Mode Alpine:  <x-money-input model="form.amount" />
        Mode form:    <x-money-input name="budget" :value="old('budget', $trip->budget)" />
--}}
@props(['model' => null, 'name' => null, 'value' => null, 'id' => null, 'placeholder' => '0', 'presets' => [], 'invalid' => false])

<div x-data="moneyInput({{ \Illuminate\Support\Js::from($value === '' ? null : $value) }})" x-modelable="amount"
     @if ($model) x-model="{{ $model }}" @endif {{ $attributes }}>
    <div class="relative">
        <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 font-extrabold text-brand-400">Rp</span>
        <input type="text" inputmode="numeric" autocomplete="off" @if ($id) id="{{ $id }}" @endif
               class="input pl-12 font-bold tabular-nums {{ $invalid ? 'is-invalid' : '' }}" placeholder="{{ $placeholder }}"
               :value="display" @input="onInput($event)" />
    </div>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="amount ?? ''" />
    @endif
    @if ($presets)
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($presets as $preset)
                <button type="button" class="chip min-h-9 px-3.5 text-sm hover:bg-brand-100" @click="preset({{ (int) $preset }})">
                    {{ $preset >= 1000000 ? rtrim(rtrim(number_format($preset / 1000000, 1, ',', '.'), '0'), ',') . ' jt' : number_format($preset / 1000, 0, ',', '.') . ' rb' }}
                </button>
            @endforeach
        </div>
    @endif
</div>
