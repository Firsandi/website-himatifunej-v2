@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $windowStart = max(1, $currentPage - 2);
        $windowEnd = min($lastPage, $currentPage + 2);
    @endphp

    <nav role="navigation" aria-label="Navigasi Halaman"
        class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-[#5F6368]">
        <div class="text-xs sm:text-sm">
            Menampilkan <span class="font-bold text-[#102332]">{{ $paginator->firstItem() }}</span>
            – <span class="font-bold text-[#102332]">{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold text-[#102332]">{{ $paginator->total() }}</span> data
        </div>

        {{-- Mobile Compact Controls --}}
        <div class="flex sm:hidden items-center justify-between gap-2 w-full">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#DDD4C0] bg-[#FAF7F0] px-3.5 py-2 text-xs font-semibold text-[#5F6368]/50 cursor-not-allowed select-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-xs font-semibold text-[#0B2538] hover:bg-[#F2ECE0] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            <span class="text-xs font-bold text-[#0B2538]">
                {{ $currentPage }} / {{ $lastPage }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-xs font-semibold text-[#0B2538] hover:bg-[#F2ECE0] transition">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#DDD4C0] bg-[#FAF7F0] px-3.5 py-2 text-xs font-semibold text-[#5F6368]/50 cursor-not-allowed select-none">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </span>
            @endif
        </div>

        {{-- Desktop Numbered Controls --}}
        <div class="hidden sm:inline-flex items-center gap-1">
            {{-- Previous Arrow --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-[#DDD4C0] bg-[#FAF7F0] text-[#5F6368]/45 cursor-not-allowed select-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-[#DDD4C0] bg-white text-[#0B2538] hover:bg-[#F2ECE0] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </a>
            @endif

            {{-- First Page + Leading Ellipsis --}}
            @if ($windowStart > 1)
                <a href="{{ $paginator->url(1) }}"
                    class="inline-flex items-center justify-center min-w-9 h-9 px-2.5 rounded-xl border border-[#DDD4C0] bg-white text-xs font-semibold text-[#0B2538] hover:bg-[#F2ECE0] transition">
                    1
                </a>
                @if ($windowStart > 2)
                    <span class="inline-flex items-center justify-center w-7 h-9 text-xs text-[#5F6368] select-none">&hellip;</span>
                @endif
            @endif

            {{-- Page Window --}}
            @for ($page = $windowStart; $page <= $windowEnd; $page++)
                @if ($page === $currentPage)
                    <span aria-current="page"
                        class="inline-flex items-center justify-center min-w-9 h-9 px-2.5 rounded-xl border border-[#0B2538] bg-[#0B2538] text-xs font-bold text-white shadow-xs select-none">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}"
                        class="inline-flex items-center justify-center min-w-9 h-9 px-2.5 rounded-xl border border-[#DDD4C0] bg-white text-xs font-semibold text-[#0B2538] hover:bg-[#F2ECE0] transition">
                        {{ $page }}
                    </a>
                @endif
            @endfor

            {{-- Trailing Ellipsis + Last Page --}}
            @if ($windowEnd < $lastPage)
                @if ($windowEnd < $lastPage - 1)
                    <span class="inline-flex items-center justify-center w-7 h-9 text-xs text-[#5F6368] select-none">&hellip;</span>
                @endif
                <a href="{{ $paginator->url($lastPage) }}"
                    class="inline-flex items-center justify-center min-w-9 h-9 px-2.5 rounded-xl border border-[#DDD4C0] bg-white text-xs font-semibold text-[#0B2538] hover:bg-[#F2ECE0] transition">
                    {{ $lastPage }}
                </a>
            @endif

            {{-- Next Arrow --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-[#DDD4C0] bg-white text-[#0B2538] hover:bg-[#F2ECE0] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-[#DDD4C0] bg-[#FAF7F0] text-[#5F6368]/45 cursor-not-allowed select-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
