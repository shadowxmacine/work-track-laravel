@props([
    'name' => 'q',
    'value' => null,
    'placeholder' => 'Cari data...',
])

<div {{ $attributes->only('class')->merge(['class' => 'search-input-wrap']) }}>
    <x-ui.icon name="search" class="search-input-icon" />
    <input
        type="search"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->except('class')->merge(['class' => 'search-input-control']) }}
    >
</div>
