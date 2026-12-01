@props(['title' => null, 'actions' => null])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || $actions)
        <div class="card-header">
            @if ($title)
                <h2 class="card-title">{{ $title }}</h2>
            @endif
            @if ($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</section>
