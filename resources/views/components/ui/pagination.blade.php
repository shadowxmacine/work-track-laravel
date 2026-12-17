@props(['paginator'])

@if ($paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages())
    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
        <span>
            Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong>
            dari <strong class="text-slate-700 dark:text-slate-200">{{ $paginator->total() }}</strong> data
        </span>
        <div>
            {{ $paginator->links() }}
        </div>
    </div>
@endif
