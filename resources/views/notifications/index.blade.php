<x-layouts.app title="Pusat Notifikasi">
    <x-ui.page-header
        title="Pusat Notifikasi"
        subtitle="Pantau peringatan staf Alpha, pengajuan cuti, brief klien, tugas masuk, dan pembaruan HRD."
    >
        <x-slot:actions>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Tandai Semua Dibaca ({{ $unreadCount }})</button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($alphaAlerts->isNotEmpty())
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="warning" class="w-5 h-5 shrink-0" />
                <span><strong>Alpha Hari Ini (&gt;10:00 WIB):</strong> {{ $alphaAlerts->pluck('name')->join(', ') }} belum melakukan absen masuk.</span>
            </div>
            <a href="{{ route('dashboard') }}#alpha-alerts" class="btn btn-secondary btn-sm">Tinjau</a>
        </div>
    @endif

    <x-ui.card>
        <div class="flex items-center justify-between gap-3 mb-4">
            <div class="segmented-tabs">
                <a href="{{ route('notifications.index', ['filter' => 'all']) }}" @class(['segmented-tab', 'segmented-tab-active' => $filter === 'all'])>Semua</a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" @class(['segmented-tab', 'segmented-tab-active' => $filter === 'unread'])>Belum Dibaca ({{ $unreadCount }})</a>
            </div>
        </div>

        @if ($notifications->isEmpty())
            <x-ui.empty-state title="Tidak ada notifikasi" description="Semua aktivitas sistem, penugasan, dan persetujuan akan muncul di sini." />
        @else
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($notifications as $notif)
                    <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <span @class([
                                'mt-1.5 h-2.5 w-2.5 rounded-full shrink-0',
                                'bg-indigo-600' => $notif->isUnread(),
                                'bg-slate-300 dark:bg-slate-700' => ! $notif->isUnread(),
                            ])></span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $notif->title }}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">{{ $notif->message }}</p>
                                <p class="text-[11px] text-slate-400 mt-1">{{ $notif->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-secondary btn-sm">
                                {{ $notif->action_url ? 'Buka & Tandai Dibaca' : 'Tandai Dibaca' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$notifications" />
        @endif
    </x-ui.card>
</x-layouts.app>
