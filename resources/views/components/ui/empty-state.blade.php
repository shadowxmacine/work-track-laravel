@props(['title' => 'Belum ada data', 'description' => 'Data akan tampil di sini setelah ditambahkan.'])

<div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <x-ui.icon name="document" class="w-6 h-6" />
    </div>
    <h3 class="mt-3 text-sm font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
