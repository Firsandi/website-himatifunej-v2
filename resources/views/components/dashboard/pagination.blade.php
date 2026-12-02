@props(['paginator'])

@if ($paginator->hasPages())
    <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-[#5F6368]">
        <div>
            Menampilkan <span class="font-bold text-[#102332]">{{ $paginator->firstItem() }}</span>
            – <span class="font-bold text-[#102332]">{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold text-[#102332]">{{ $paginator->total() }}</span> data
        </div>
        <div>
            {{ $paginator->links() }}
        </div>
    </div>
@endif
