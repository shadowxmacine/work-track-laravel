@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'options' => [],
    'placeholder' => '',
    'required' => false,
    'rows' => 3,
    'hint' => null,
    'accept' => null,
])

@php
    $id = $attributes->get('id', $name);
    $resolved = old($name, $value);
    $hasError = $errors->has($name);
    $controlClass = ($type === 'file' ? 'form-file' : 'form-control') . ($hasError ? ' form-control-error' : '');
@endphp

<div class="form-group">
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }}
            @if ($hint)
                <span class="text-xs font-normal text-slate-400" {{ $attributes->has('data-password-hint') ? 'data-password-hint' : '' }}>{{ $hint }}</span>
            @endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            placeholder="{{ $placeholder }}"
            @required($required)
            {{ $attributes->except('data-password-hint')->class([$controlClass]) }}
        >{{ $resolved }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->class([$controlClass]) }}>
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected((string) $resolved === (string) $optValue)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'file')
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="file"
            @if ($accept) accept="{{ $accept }}" @endif
            @required($required)
            {{ $attributes->except('data-password-hint')->class([$controlClass]) }}
        >
    @else
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $type === 'password' ? '' : $resolved }}"
            placeholder="{{ $placeholder }}"
            @required($required)
            {{ $attributes->except('data-password-hint')->class([$controlClass]) }}
        >
    @endif

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
