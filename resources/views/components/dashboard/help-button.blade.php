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
                        @php
                            $iconPaths = [
                                'calendar' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                                'users' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                                'doc' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                                'upload' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
                                'check' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                                'send' => 'M12 19l9 2-9-18-9 18 9-2zm0 0v-8',
                                'lock' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
                                'link' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1',
                                'eye' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
                                'spark' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                                'folder' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
                                'award' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
                            ];
                            $stepCount = count($steps);
                        @endphp
                        <ol class="space-y-2.5">
                            @foreach ($steps as $idx => $step)
                                @php
                                    $iconKey = $step['icon'] ?? null;
                                    $iconPath = $iconKey && isset($iconPaths[$iconKey]) ? $iconPaths[$iconKey] : null;
                                    $isLast = $idx === $stepCount - 1;
                                    $tone = $step['tone'] ?? 'navy';
                                    $iconBg = match ($tone) {
                                        'maroon' => 'bg-[#F9ECEA] text-[#8C2518] border border-[#8C2518]/20',
                                        'emerald' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                        default => 'bg-[#0B2538] text-white',
                                    };
                                @endphp
                                <li class="relative flex items-start gap-3">
                                    <div class="relative flex flex-col items-center shrink-0">
                                        <span class="relative w-9 h-9 rounded-xl {{ $iconBg }} flex items-center justify-center shadow-2xs">
                                            @if ($iconPath)
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                                                </svg>
                                                <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-white border border-[#DDD4C0] text-[#0B2538] font-mono text-[9px] font-extrabold flex items-center justify-center leading-none">
                                                    {{ $idx + 1 }}
                                                </span>
                                            @else
                                                <span class="font-mono text-xs font-extrabold">{{ $idx + 1 }}</span>
                                            @endif
                                        </span>
                                        @if (! $isLast)
                                            <span aria-hidden="true" class="w-px flex-1 min-h-[16px] bg-[#DDD4C0] mt-1"></span>
                                        @endif
                                    </div>
                                    <div class="flex-1 min-w-0 rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] px-3.5 py-2.5 space-y-0.5">
                                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                                            <span class="font-bold text-[13px] text-[#0B2538] leading-snug">{{ $step['title'] }}</span>
                                            @if (! empty($step['role']))
                                                <span class="px-2 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[9.5px] font-extrabold uppercase tracking-wider shrink-0">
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
                        <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0]/80 p-3.5 space-y-2">
                            <div class="flex items-center gap-1.5 text-[10.5px] font-extrabold uppercase tracking-wider text-[#0B2538]">
                                <svg class="w-3.5 h-3.5 text-[#8C2518] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Catatan Penting</span>
                            </div>
                            <div class="space-y-1.5">
                                @foreach ($tips as $tip)
                                    <div class="flex items-start gap-2 text-xs text-[#5F6368] leading-relaxed">
                                        <svg class="w-3.5 h-3.5 text-emerald-700 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ $tip }}</span>
                                    </div>
                                @endforeach
                            </div>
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
