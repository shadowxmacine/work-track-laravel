@if (session('success'))
    <div class="alert-banner alert-success" data-toast role="alert">
        <div class="flex items-center gap-2.5">
            <x-ui.icon name="check-circle" class="w-5 h-5 shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" data-toast-close class="p-1 rounded-lg hover:bg-emerald-100 dark:hover:bg-emerald-500/20" aria-label="Tutup">
            <x-ui.icon name="x" class="w-4 h-4" />
        </button>
    </div>
@endif

@if ($errors->any())
    <div class="alert-banner alert-danger" data-toast role="alert">
        <div class="flex items-start gap-2.5">
            <x-ui.icon name="warning" class="w-5 h-5 shrink-0 mt-0.5" />
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" data-toast-close class="p-1 rounded-lg hover:bg-rose-100 dark:hover:bg-rose-500/20" aria-label="Tutup">
            <x-ui.icon name="x" class="w-4 h-4" />
        </button>
    </div>
@endif
