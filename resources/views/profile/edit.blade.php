<x-layouts.app title="Profil & Keamanan Akun">
    <x-ui.page-header
        title="Profil Pribadi & Keamanan Akun"
        subtitle="Informasi kepegawaian, sisa kuota cuti tahunan, serta pengaturan foto dan password mandiri."
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card class="lg:col-span-1">
            <div class="flex flex-col items-center text-center space-y-3 pb-5 border-b border-slate-100 dark:border-slate-800">
                <x-ui.avatar :user="$user" size="md" class="!h-20 !w-20 !text-2xl" />
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $user->display_job }}</p>
                </div>
                <div class="flex flex-wrap justify-center gap-1.5">
                    <x-ui.badge :tone="$user->role->badgeTone()">Level {{ $user->role->level() }} &bull; {{ $user->role->label() }}</x-ui.badge>
                    @if ($user->employment_type)
                        <x-ui.badge :tone="$user->employment_type->badgeTone()">{{ $user->employment_type->value }}</x-ui.badge>
                    @endif
                </div>
            </div>

            <dl class="mt-4 space-y-2.5 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Kode Karyawan / NIP</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white">{{ $user->employee_code ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Username</dt>
                    <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $user->username }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Email</dt>
                    <dd class="font-medium text-slate-800 dark:text-slate-200 truncate">{{ $user->email }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Bidang / Divisi</dt>
                    <dd class="font-medium text-slate-800 dark:text-slate-200 text-right">{{ $user->division_name }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Jenis Kelamin</dt>
                    <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $user->isFemale() ? 'Perempuan' : 'Laki-laki' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Tanggal Bergabung</dt>
                    <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $user->joined_at?->format('d M Y') ?? '-' }}</dd>
                </div>
                @if ($user->contract_ends_at)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Akhir Kontrak / PKL</dt>
                        <dd class="font-semibold text-amber-600 dark:text-amber-400">{{ $user->contract_ends_at->format('d M Y') }}</dd>
                    </div>
                @endif
            </dl>

            @if ($quotaSummary)
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-slate-600 dark:text-slate-300">Sisa Kuota Cuti ({{ now()->year }})</span>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $quotaSummary['remaining'] }} / {{ $quotaSummary['quota'] }} hari</span>
                    </div>
                    <div class="progress-track !w-full">
                        @php
                            $qWidth = match (true) {
                                $quotaSummary['percent'] >= 80 => 'w-4/5',
                                $quotaSummary['percent'] >= 50 => 'w-1/2',
                                $quotaSummary['percent'] >= 25 => 'w-1/4',
                                $quotaSummary['used'] > 0 => 'w-1/6',
                                default => 'w-0',
                            };
                        @endphp
                        <div class="progress-fill {{ $qWidth }}"></div>
                    </div>
                    <p class="text-[11px] text-slate-400">Terpakai: {{ $quotaSummary['used'] }} hari kerja.</p>
                </div>
            @endif
        </x-ui.card>

        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Perbarui Profil & Foto">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form.field name="name" label="Nama Lengkap" :value="$user->name" required />
                        <x-form.field name="phone" label="No. HP / WhatsApp" :value="$user->phone" placeholder="08xx-xxxx-xxxx" />
                    </div>
                    <x-form.field name="avatar" label="Ganti Foto Profil (JPG/PNG/WEBP)" type="file" accept=".jpg,.jpeg,.png,.webp" />
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">Simpan Profil</button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Ubah Password Mandiri">
                <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                    @csrf @method('PUT')
                    <x-form.field name="current_password" label="Password Saat Ini" type="password" required />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form.field name="password" label="Password Baru (Min. 6 karakter)" type="password" required />
                        <x-form.field name="password_confirmation" label="Konfirmasi Password Baru" type="password" required />
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-secondary">Perbarui Password</button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
