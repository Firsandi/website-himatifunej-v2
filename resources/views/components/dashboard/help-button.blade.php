@props([
    'title',
    'eyebrow' => 'Panduan Cepat',
    'summary' => '',
    'steps' => [],
    'tips' => [],
    'guideTab' => null,
    'guideSection' => null,
    'label' => 'Cara Pakai',
    'variant' => 'soft',
])

@php
    $buttonClasses = $variant === 'dark'
        ? 'inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 hover:bg-white/20 px-3.5 py-2 text-xs font-bold text-[#FAF5EB] transition cursor-pointer whitespace-nowrap'
        : 'dash-btn-sm dash-btn-soft inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap';

    $guideUrl = $guideTab
        ? route('dashboard.guide.index', array_filter([
            'tab' => $guideTab,
            'section' => $guideSection,
        ]))
        : null;
@endphp

<div x-data="{ open: false }" class="inline-flex shrink-0" @keydown.escape.window="open = false">
    <button type="button" @click="open = true" class="{{ $buttonClasses }}" aria-haspopup="dialog">
        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ $label }}</span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-[80] flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4"
            @click.self="open = false"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $title }}">
            <div x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
                class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-xl max-h-[85vh] flex flex-col overflow-hidden">

                <!-- Header -->
                <div class="px-5 sm:px-6 pt-4 sm:pt-5 pb-4 border-b border-[#F2ECE0] shrink-0">
                    <div class="flex justify-center sm:hidden mb-3">
                        <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-[#8C2518]">
                                {{ $eyebrow }}
                            </div>
                            <h3 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538] leading-snug mt-0.5">
                                {{ $title }}
                            </h3>
                            @if ($summary !== '')
                                <p class="text-xs text-[#5F6368] leading-relaxed mt-1">{{ $summary }}</p>
                            @endif
                        </div>
                        <button type="button" @click="open = false"
                            class="w-8 h-8 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#0B2538] font-bold flex items-center justify-center shrink-0 cursor-pointer transition"
                            aria-label="Tutup panduan">
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Scrollable Body -->
                <div class="px-5 sm:px-6 py-4 overflow-y-auto space-y-4">
                    @if (! empty($steps))
                        <ol class="space-y-3">
                            @foreach ($steps as $idx => $step)
                                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 sm:p-4 flex items-start gap-3">
                                    <span class="w-7 h-7 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                                        {{ $idx + 1 }}
                                    </span>
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-sm text-[#0B2538] leading-snug">{{ $step['title'] }}</span>
                                            @if (! empty($step['role']))
                                                <span class="px-2 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[10px] font-extrabold uppercase tracking-wider">
                                                    {{ $step['role'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-[#5F6368] leading-relaxed">{{ $step['detail'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @if (! empty($tips))
                        <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4 space-y-1.5">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#0B2538]">Catatan Penting</div>
                            <ul class="space-y-1 text-xs text-[#5F6368] list-disc list-inside leading-relaxed">
                                @foreach ($tips as $tip)
                                    <li>{{ $tip }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <!-- Footer -->
                <div class="px-5 sm:px-6 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] border-t border-[#F2ECE0] bg-[#FAF8F4]/70 flex flex-wrap items-center justify-between gap-2.5 shrink-0">
                    @if ($guideUrl)
                        <a href="{{ $guideUrl }}"
                            class="text-xs font-bold text-[#8C2518] hover:underline inline-flex items-center gap-1">
                            <span>Buka Panduan Lengkap</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <span class="text-[11px] font-semibold text-[#5F6368]">Tekan Esc atau klik luar untuk menutup.</span>
                    @endif
                    <button type="button" @click="open = false" class="dash-btn-sm dash-btn-primary cursor-pointer">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
