@props(['leaves', 'title' => "Sedang Cuti Hari Ini (Who's Out)"])

<x-ui.card :title="$title">
    <x-slot:actions>
        <x-ui.badge tone="info">{{ $leaves->count() }} Anggota</x-ui.badge>
    </x-slot:actions>

    @if ($leaves->isEmpty())
        <p class="text-xs text-slate-500 dark:text-slate-400">Semua anggota tim tersedia hari ini (tidak ada yang sedang cuti).</p>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach ($leaves as $item)
                <div class="flex items-center gap-2.5 rounded-lg border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-2.5">
                    <x-ui.avatar :user="$item->user" />
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $item->user?->name }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                            {{ $item->leave_detail ?: $item->leave_type->value }} &bull; s/d {{ $item->end_date->format('d M') }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-ui.card>
