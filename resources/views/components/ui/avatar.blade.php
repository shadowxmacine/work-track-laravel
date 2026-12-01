@props(['user', 'size' => 'sm'])

@php
    $sizeClass = $size === 'md' ? 'avatar-md' : 'avatar-sm';
@endphp

@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" {{ $attributes->merge(['class' => "avatar-circle {$sizeClass}"]) }}>
@else
    <div {{ $attributes->merge(['class' => "avatar-circle {$sizeClass}"]) }}>
        {{ strtoupper(substr($user->name, 0, 1)) }}
    </div>
@endif
