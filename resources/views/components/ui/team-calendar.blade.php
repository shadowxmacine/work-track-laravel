@props(['matrix', 'baseUrl'])

<x-ui.card :title="'Kalender Cuti &amp; Libur Tim — ' . ($matrix['month_label'] ?? '')">
    <x-slot:actions>
        <div class="inline-flex items-center gap-1.5">
            <a href="{{ $baseUrl }}?view=calendar&month={{ $matrix['prev_month'] }}" class="btn btn-secondary btn-sm">
                <x-ui.icon name="chevron-left" class="w-4 h-4" />
            </a>
            <a href="{{ $baseUrl }}?view=calendar&month={{ now()->format('Y-m') }}" class="btn btn-secondary btn-sm">Bulan Ini</a>
            <a href="{{ $baseUrl }}?view=calendar&month={{ $matrix['next_month'] }}" class="btn btn-secondary btn-sm">
                <x-ui.icon name="chevron-right" class="w-4 h-4" />
            </a>
        </div>
    </x-slot:actions>

    <div class="overflow-x-auto">
        <div class="min-w-[700px] cal-grid">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                <div class="cal-head">{{ $dayName }}</div>
            @endforeach

            @foreach ($matrix['weeks'] as $week)
                @foreach ($week as $cell)
                    <div @class(['cal-day', 'cal-day-muted' => ! $cell['in_month'] || $cell['is_weekend']])>
                        <div class="flex items-center justify-between gap-1">
                            <span @class([
                                'inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-semibold',
                                'bg-indigo-600 text-white' => $cell['is_today'],
                                'text-slate-700 dark:text-slate-300' => ! $cell['is_today'] && $cell['in_month'],
                            ])>
                                {{ $cell['day'] }}
                            </span>
                            @if ($cell['holiday'])
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-medium bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 truncate max-w-24" data-tooltip="{{ $cell['holiday']->name }}">
                                    Libur
                                </span>
                            @endif
                        </div>

                        @if ($cell['holiday'])
                            <p class="text-[10px] font-medium text-rose-600 dark:text-rose-300 truncate">{{ $cell['holiday']->name }}</p>
                        @endif

                        @foreach ($cell['leaves']->take(3) as $leaveItem)
                            <div
                                @class([
                                    'rounded px-1.5 py-0.5 text-[10px] font-medium truncate',
                                    'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $leaveItem->status->value === 'Disetujui',
                                    'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300' => $leaveItem->status->value !== 'Disetujui',
                                ])
                                data-tooltip="{{ $leaveItem->user?->name }} — {{ $leaveItem->display_category }}"
                            >
                                {{ $leaveItem->user?->name }}
                            </div>
                        @endforeach

                        @if ($cell['leaves']->count() > 3)
                            <span class="text-[10px] text-slate-400">+{{ $cell['leaves']->count() - 3 }} lainnya</span>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</x-ui.card>
