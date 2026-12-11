@props(['name', 'bag' => 'default'])

@error($name, $bag)
    <p {{ $attributes->merge(['class' => 'field-error']) }} role="alert">
        <x-icon name="info" class="mt-0.5 size-4" /> <span>{{ $message }}</span>
    </p>
@enderror
