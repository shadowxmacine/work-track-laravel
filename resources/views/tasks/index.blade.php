<x-layouts.app title="Tugas dari Manajer">
    <x-ui.page-header
        title="Daftar Tugas dari Manajer"
        subtitle="Pantau tugas yang diberikan Project Manajer, laporkan progres harian, atau tandai selesai dengan bukti."
    >
        <x-slot:actions>
            <a href="{{ route('activity.index') }}" class="btn btn-secondary">Lihat Rekap Aktivitas</a>
        </x-slot:actions>
    </x-ui.page-header>

    @forelse ($tasks as $task)
        <x-ui.card>
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="space-y-2 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-bold text-slate-900">{{ $task->title }}</h3>
                        <x-ui.badge :tone="$task->priority->badgeTone()">Prioritas {{ $task->priority->value }}</x-ui.badge>
                        <x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge>
                    </div>
                    <p class="text-sm text-slate-600">{{ $task->description }}</p>
                    <p class="text-xs text-slate-500">
                        Diberikan oleh <strong>{{ $task->assigner?->name }}</strong> ({{ $task->assigner?->display_job }})
                        &bull; Periode {{ $task->formatted_range }}
                    </p>
                </div>

                @unless ($task->isCompleted())
                    <div class="shrink-0">
                        <a href="{{ route('activity.create', ['task_id' => $task->id]) }}" class="btn btn-primary btn-sm">
                            <x-ui.icon name="plus" class="w-4 h-4" />
                            Catat Progres Hari Ini
                        </a>
                    </div>
                @endunless
            </div>

            @if ($task->activities->isNotEmpty())
                <div class="mt-5 pt-4 border-t border-slate-100 space-y-2.5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Catatan Aktivitas Terhubung ({{ $task->activities->count() }})
                    </p>
                    @foreach ($task->activities as $act)
                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <p class="text-sm font-medium text-slate-900">{{ $act->title }}</p>
                                <p class="text-xs text-slate-600">{{ $act->detail }}</p>
                                @if ($act->completion_proof)
                                    <p class="text-xs text-emerald-700">Bukti Selesai: {{ $act->completion_proof }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-xs text-slate-500">{{ $act->formatted_logged_date }}</span>
                                <x-ui.badge :tone="$act->status->badgeTone()">{{ $act->status->label() }}</x-ui.badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @empty
        <x-ui.empty-state title="Belum ada tugas dari Manajer" description="Tugas baru yang diberikan Project Manajer atau Manajer Anda akan muncul di sini." />
    @endforelse
</x-layouts.app>
