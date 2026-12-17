@props(['breakdown', 'title' => 'Analitik Ketepatan Absensi (14 Hari Terakhir)'])

@php
    $counts = $breakdown['counts'] ?? ['on_time' => 0, 'present' => 0, 'late' => 0, 'alpha' => 0, 'total' => 0];
    $trend = $breakdown['trend'] ?? [];
    $total = max(1, (int) ($counts['total'] ?? 0));

    $circumference = 2 * pi() * 34;
    $segments = [
        ['key' => 'on_time', 'label' => 'Tepat Waktu', 'stroke' => 'stroke-emerald-500', 'dot' => 'bg-emerald-500', 'val' => $counts['on_time'] ?? 0],
        ['key' => 'present', 'label' => 'Hadir', 'stroke' => 'stroke-sky-500', 'dot' => 'bg-sky-500', 'val' => $counts['present'] ?? 0],
        ['key' => 'late', 'label' => 'Terlambat', 'stroke' => 'stroke-amber-500', 'dot' => 'bg-amber-500', 'val' => $counts['late'] ?? 0],
        ['key' => 'alpha', 'label' => 'Alpha', 'stroke' => 'stroke-rose-500', 'dot' => 'bg-rose-500', 'val' => $counts['alpha'] ?? 0],
    ];

    $offset = 0;
    $maxDay = max(1, collect($trend)->max('total') ?? 1);
@endphp

<x-ui.card :title="$title">
    <x-slot:actions>
        <span class="text-xs text-slate-500 dark:text-slate-400">Total {{ $counts['total'] }} catatan</span>
    </x-slot:actions>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
        <div class="md:col-span-5 flex items-center gap-5">
            <div class="relative w-24 h-24 shrink-0">
                <svg viewBox="0 0 88 88" class="w-24 h-24 -rotate-90" aria-hidden="true">
                    <circle cx="44" cy="44" r="34" fill="none" stroke-width="10" class="stroke-slate-100 dark:stroke-slate-800" />
                    @if (($counts['total'] ?? 0) > 0)
                        @foreach ($segments as $seg)
                            @php
                                $len = ($seg['val'] / $total) * $circumference;
                                $dashOffset = -$offset;
                                $offset += $len;
                            @endphp
                            @if ($seg['val'] > 0)
                                <circle
                                    cx="44"
                                    cy="44"
                                    r="34"
                                    fill="none"
                                    stroke-width="10"
                                    stroke-dasharray="{{ number_format($len, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"
                                    class="{{ $seg['stroke'] }}"
                                />
                            @endif
                        @endforeach
                    @endif
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="text-base font-bold text-slate-900 dark:text-white tabular-nums">{{ $counts['total'] }}</span>
                    <span class="text-[10px] text-slate-400">Log</span>
                </div>
            </div>

            <div class="space-y-1.5 flex-1 min-w-0">
                @foreach ($segments as $seg)
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                            <span class="w-2 h-2 rounded-full {{ $seg['dot'] }}"></span>
                            {{ $seg['label'] }}
                        </span>
                        <span class="font-semibold text-slate-900 dark:text-white tabular-nums">{{ $seg['val'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="md:col-span-7 border-t md:border-t-0 md:border-l border-slate-100 dark:border-slate-800 pt-4 md:pt-0 md:pl-6">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-3">
                Tren Kehadiran 7 Hari Terakhir
            </p>
            <svg viewBox="0 0 280 96" class="w-full h-24 overflow-visible" aria-label="Grafik kehadiran 7 hari terakhir">
                @foreach ($trend as $idx => $day)
                    @php
                        $x = ($idx * 40) + 8;
                        $chartHeight = 64;
                        $onTimeH = $day['total'] > 0 ? round(($day['on_time'] / $maxDay) * $chartHeight, 1) : 0;
                        $presentH = $day['total'] > 0 ? round(($day['present'] / $maxDay) * $chartHeight, 1) : 0;
                        $lateH = $day['total'] > 0 ? round(($day['late'] / $maxDay) * $chartHeight, 1) : 0;
                        $alphaH = $day['total'] > 0 ? round(($day['alpha'] / $maxDay) * $chartHeight, 1) : 0;
                        $cursorY = 72;
                    @endphp
                    <rect x="{{ $x }}" y="8" width="24" height="64" rx="4" class="fill-slate-100 dark:fill-slate-800/80" />
                    @if ($onTimeH > 0)
                        @php $cursorY -= $onTimeH; @endphp
                        <rect x="{{ $x }}" y="{{ $cursorY }}" width="24" height="{{ $onTimeH }}" rx="2" class="fill-emerald-500" />
                    @endif
                    @if ($presentH > 0)
                        @php $cursorY -= $presentH; @endphp
                        <rect x="{{ $x }}" y="{{ $cursorY }}" width="24" height="{{ $presentH }}" rx="2" class="fill-sky-500" />
                    @endif
                    @if ($lateH > 0)
                        @php $cursorY -= $lateH; @endphp
                        <rect x="{{ $x }}" y="{{ $cursorY }}" width="24" height="{{ $lateH }}" rx="2" class="fill-amber-500" />
                    @endif
                    @if ($alphaH > 0)
                        @php $cursorY -= $alphaH; @endphp
                        <rect x="{{ $x }}" y="{{ $cursorY }}" width="24" height="{{ $alphaH }}" rx="2" class="fill-rose-500" />
                    @endif
                    <text x="{{ $x + 12 }}" y="88" text-anchor="middle" class="fill-slate-500 dark:fill-slate-400 text-[9px] font-medium">
                        {{ $day['label'] }} {{ $day['day_num'] }}
                    </text>
                @endforeach
            </svg>
        </div>
    </div>
</x-ui.card>
