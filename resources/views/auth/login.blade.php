<x-layouts.guest title="Masuk">
    <div class="card shadow-2xl border-slate-200/60">
        <div class="card-body p-8 space-y-6">
            <div class="text-center space-y-2">
                <div class="mx-auto h-12 w-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-xl font-bold shadow-md">
                    A
                </div>
                <h1 class="text-2xl font-bold text-slate-900">{{ config('app.name') }}</h1>
                <p class="text-sm text-slate-500">Masuk dengan akun karyawan atau admin Anda</p>
            </div>

            <x-ui.alert />

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <x-form.field name="username" label="Username" placeholder="Masukkan username..." required autofocus />
                <x-form.field name="password" label="Password" type="password" placeholder="Masukkan password..." required />

                <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="btn btn-primary w-full btn-lg">
                    Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
