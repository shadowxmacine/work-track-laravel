<x-layouts.guest title="Masuk">
    <div class="auth-card grid grid-cols-1 lg:grid-cols-5">
        <div class="lg:col-span-2 bg-gradient-to-br from-[#231f49] via-[#312872] to-[#4c35de] p-8 text-white flex flex-col justify-between gap-6">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <x-ui.brand-mark size="lg" />
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-indigo-200/80">Workforce Hub</p>
                        <p class="text-lg font-bold tracking-tight">{{ config('app.name') }}</p>
                    </div>
                </div>
                <p class="text-sm text-indigo-100/90 leading-relaxed">
                    Satu ruang kerja terpadu untuk absensi real-time seluruh jenjang, penugasan terstruktur per divisi, pemantauan progres harian, dan persetujuan cuti bertingkat.
                </p>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/15 space-y-1">
                    <p class="font-semibold text-white">Struktur 7 Level PT &amp; 10 Divisi</p>
                    <p class="text-indigo-100/80">Magang / PKL hingga Owner terhubung dalam alur wewenang, HRD &amp; brief klien yang jelas.</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/15 space-y-1">
                    <p class="font-semibold text-white">Progres Harian &amp; Lampiran Cepat</p>
                    <p class="text-indigo-100/80">Catat progres dan pratinjau bukti kerja langsung di pop-up modal.</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-3 p-8 sm:p-10 space-y-6 bg-white">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100">
                    Portal Karyawan &amp; Manajemen
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke Ruang Kerja</h1>
                <p class="text-sm text-slate-500">Gunakan username dan password akun perusahaan Anda.</p>
            </div>

            <x-ui.alert />

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <x-form.field name="username" label="Username" placeholder="Masukkan username..." required autofocus />
                <x-form.field name="password" label="Password" type="password" placeholder="Masukkan password..." required />

                <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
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
