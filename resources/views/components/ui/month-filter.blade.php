@props(['selected' => null, 'exportUrl' => null, 'backUrl' => null])

<div class="flex flex-wrap items-center gap-2.5">
    <form method="GET" class="flex items-center gap-2">
        <input type="month" name="month" value="{{ $selected }}" class="form-control !w-auto !py-2">
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        @if ($selected)
            <a href="{{ url()->current() }}" class="btn btn-ghost btn-sm">Reset</a>
        @endif
    </form>

    @if ($exportUrl)
        <a href="{{ $exportUrl }}" class="btn btn-success btn-sm" data-tooltip="Unduh laporan dalam format Excel (.xlsx)">
            <x-ui.icon name="download" class="w-4 h-4" />
            Export Excel
        </a>
    @endif

    @if ($backUrl)
        <a href="{{ $backUrl }}" class="btn btn-secondary btn-sm">Kembali</a>
    @endif
</div>
