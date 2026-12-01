<x-layouts.app title="Input Aktivitas">
    <x-ui.page-header
        title="Input Progres Aktivitas"
        subtitle="Catat apa saja yang Anda kerjakan hari ini terhubung dengan tugas dari Manajer (status otomatis Dalam Proses)."
    >
        <x-slot:actions>
            <a href="{{ route('tasks.index') }}" class="btn btn-secondary">Lihat Tugas Manajer</a>
            <a href="{{ route('activity.index') }}" class="btn btn-secondary">Lihat Rekap Aktivitas</a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card title="Formulir Progres Aktivitas">
        @if ($tasks->isEmpty())
            <x-ui.empty-state title="Belum ada tugas tersedia" description="Aktivitas terhubung dengan tugas dari Manajer. Hubungi Manajer jika Anda belum mendapat penugasan." />
        @else
            @php
                $taskOptions = $tasks->mapWithKeys(fn ($t) => [$t->id => "{$t->title} ({$t->status->label()})"])->all();
            @endphp

            <form method="POST" action="{{ route('activity.store') }}" class="space-y-5 max-w-2xl">
                @csrf

                <x-form.field
                    name="task_id"
                    label="Tugas Terkait (Dari Manajer)"
                    type="select"
                    placeholder="-- Pilih Tugas yang Dikerjakan --"
                    :options="$taskOptions"
                    :value="$selectedTaskId"
                    required
                />

                <x-form.field
                    name="title"
                    label="Aktivitas yang Dikerjakan Hari Ini"
                    placeholder="Contoh: Implementasi API & Unit Test Modul Cuti"
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="start_date" label="Tanggal Mulai" type="date" :value="today()->toDateString()" required />
                    <x-form.field name="end_date" label="Target Selesai" type="date" :value="today()->toDateString()" required />
                </div>

                <x-form.field
                    name="detail"
                    label="Progres / Apa Saja yang Sudah Dikerjakan Hari Ini"
                    type="textarea"
                    rows="4"
                    placeholder="Jelaskan hasil pekerjaan atau progres yang sudah dicapai hari ini..."
                    required
                />

                <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-800">
                    Status aktivitas baru otomatis tercatat sebagai <strong>Dalam Proses</strong>. Anda dapat menandainya <strong>Selesai</strong> beserta bukti di halaman Rekap Aktivitas.
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn btn-primary">Simpan Progres Aktivitas</button>
                    <a href="{{ route('tasks.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        @endif
    </x-ui.card>
</x-layouts.app>
