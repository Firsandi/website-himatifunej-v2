@props(['paginator'])

@if ($paginator->hasPages())
    <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-600">
        <div>
            Menampilkan <span class="font-bold text-slate-900">{{ $paginator->firstItem() }}</span>
            – <span class="font-bold text-slate-900">{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold text-slate-900">{{ $paginator->total() }}</span> data
        </div>
        <div>
            {{ $paginator->links() }}
        </div>
    </div>
@endif
