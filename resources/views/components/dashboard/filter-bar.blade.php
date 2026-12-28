@props([
    'action' => '',
    'searchName' => 'q',
    'searchValue' => '',
    'searchPlaceholder' => 'Cari data...',
    'resetUrl' => null,
    'activeCount' => 0,
    'hasFilters' => true,
])

<div class="mb-5" x-data="{ filterOpen: false }" @keydown.escape.window="filterOpen = false">
    <form method="GET" @if ($action !== '') action="{{ $action }}" @endif class="flex items-center gap-2">
        {{ $hidden ?? '' }}

        <!-- Pill Search Input (iThings-style, Dashboard Palette) -->
        <div class="relative flex-1 min-w-0">
            <input type="search" name="{{ $searchName }}" value="{{ $searchValue }}"
                placeholder="{{ $searchPlaceholder }}"
                class="w-full h-10 sm:h-11 rounded-full border border-[#DDD4C0] bg-white pl-4 pr-11 text-xs sm:text-sm font-medium text-[#102332] placeholder:text-[#5F6368]/75 focus:border-[#0B2538] focus:ring-4 focus:ring-[#0B2538]/10 outline-none transition shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
            <button type="submit" aria-label="Cari"
                class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full text-[#0B2538]/75 hover:bg-[#FAF5EB] hover:text-[#0B2538] flex items-center justify-center transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </button>
        </div>

        @if ($hasFilters)
            <!-- Compact Filter Icon Button + Responsive Modal (Mobile = Cara Pakai style / Desktop = Popover) -->
            <div class="relative shrink-0" @click.outside="if (window.matchMedia('(min-width: 640px)').matches) filterOpen = false">
                <button type="button" @click="filterOpen = !filterOpen"
                    :aria-expanded="filterOpen"
                    class="h-10 sm:h-11 inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-full border text-xs sm:text-sm font-bold transition cursor-pointer shadow-[0_1px_2px_rgba(16,35,50,0.04)] {{ $activeCount > 0 ? 'bg-[#0B2538] border-[#0B2538] text-white' : 'bg-white border-[#DDD4C0] text-[#0B2538] hover:bg-[#FAF5EB]' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <span>Filter</span>
                    @if ($activeCount > 0)
                        <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-[#8C2518] text-white text-[10px] font-extrabold inline-flex items-center justify-center leading-none">
                            {{ $activeCount }}
                        </span>
                    @endif
                </button>

                <!-- Mobile Backdrop (matches Cara Pakai modal) -->
                <div x-show="filterOpen" x-cloak x-transition.opacity
                    @click="filterOpen = false"
                    class="fixed inset-0 z-[75] bg-[#0B2538]/65 backdrop-blur-[3px] sm:hidden"></div>

                <!-- Filter Sheet (Mobile Cara Pakai style / Desktop Popover) -->
                <div x-show="filterOpen" x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:-translate-y-1 sm:scale-[0.98]"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:-translate-y-1 sm:scale-[0.98]"
                    class="fixed inset-x-0 bottom-0 z-[80] max-h-[85vh] flex flex-col rounded-t-[28px] bg-white border-t border-[#DDD4C0] shadow-2xl overflow-hidden sm:overflow-visible sm:absolute sm:inset-auto sm:right-0 sm:mt-2 sm:w-80 sm:max-h-none sm:rounded-2xl sm:border sm:z-40">
                    <!-- Header -->
                    <div class="px-5 pt-4 pb-3.5 sm:px-4 sm:pt-3.5 sm:pb-2.5 border-b border-[#F2ECE0] shrink-0">
                        <div class="flex justify-center sm:hidden mb-3">
                            <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="sm:hidden text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-[#8C2518]">
                                    Penyaringan
                                </div>
                                <span class="block font-display text-base sm:text-xs font-extrabold sm:uppercase sm:tracking-wider text-[#0B2538]">
                                    Filter Data
                                </span>
                            </div>
                            <button type="button" @click="filterOpen = false"
                                class="w-8 h-8 sm:w-auto sm:h-auto rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] sm:bg-transparent text-xs font-bold text-[#0B2538] sm:text-[#5F6368] hover:text-[#0B2538] flex items-center justify-center shrink-0 cursor-pointer transition"
                                aria-label="Tutup">✕</button>
                        </div>
                    </div>

                    <!-- Scrollable Filter Controls -->
                    <div class="px-5 py-4 sm:p-4 overflow-y-auto sm:overflow-visible space-y-3 sm:space-y-2.5">
                        {{ $slot }}
                    </div>

                    <!-- Actions Footer -->
                    <div class="px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-4 sm:py-3 border-t border-[#F2ECE0] bg-[#FAF8F4] sm:bg-transparent flex items-center gap-2 shrink-0">
                        <button type="submit" class="dash-btn dash-btn-secondary flex-1 justify-center">
                            Terapkan
                        </button>
                        @if ($resetUrl)
                            <a href="{{ $resetUrl }}" class="dash-btn dash-btn-soft justify-center">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @elseif ($resetUrl && $searchValue !== '')
            <a href="{{ $resetUrl }}"
                class="h-10 sm:h-11 inline-flex items-center px-3.5 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] text-xs font-bold transition shrink-0">
                Reset
            </a>
        @endif
    </form>
</div>
