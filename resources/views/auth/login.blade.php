<x-layouts.guest title="Masuk">
    <div class="auth-card grid grid-cols-1 lg:grid-cols-5">
        <div class="lg:col-span-2 bg-slate-900 dark:bg-slate-950 p-8 text-white flex flex-col justify-between gap-6 border-b lg:border-b-0 lg:border-r border-slate-800">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <x-ui.brand-mark size="lg" />
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-widest text-indigo-300">Workforce Hub</p>
                        <p class="text-lg font-bold tracking-tight">{{ config('app.name') }}</p>
                    </div>
                </div>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Platform HRIS terpadu untuk presensi WFO/WFH real-time, penugasan klien berantai, pengajuan cuti dengan kuota otomatis, dan struktur organisasi 7 level.
                </p>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="rounded-xl bg-white/5 p-3.5 border border-white/10 space-y-1">
                    <p class="font-semibold text-white">Struktur 7 Level &amp; 10 Divisi Perusahaan</p>
                    <p class="text-slate-400">Magang / PKL hingga Owner terhubung dalam alur wewenang, HRD &amp; brief klien yang jelas.</p>
                </div>
                <div class="rounded-xl bg-white/5 p-3.5 border border-white/10 space-y-1">
                    <p class="font-semibold text-white">Presensi Presisi &amp; Analitik Tim</p>
                    <p class="text-slate-400">Jendela waktu 07:00–10:00 WIB, notifikasi Alpha, dan kalender ketersediaan tim real-time.</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-3 p-8 sm:p-10 space-y-6 bg-white dark:bg-[#111827]">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300 ring-1 ring-indigo-200/70 dark:ring-indigo-500/30">
                    Portal Karyawan &amp; Manajemen
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Masuk ke Ruang Kerja</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">Gunakan username dan password akun perusahaan Anda.</p>
            </div>

            <x-ui.alert />

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <x-form.field name="username" label="Username" placeholder="Masukkan username..." required autofocus />
                <x-form.field name="password" label="Password" type="password" placeholder="Masukkan password..." required />

                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Ingat sesi saya</span>
                </label>

                <button type="submit" class="btn btn-primary w-full btn-lg">
                    Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
