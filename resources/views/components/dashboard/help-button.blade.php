@props([
    'feature' => null,
    'title' => null,
    'eyebrow' => null,
    'summary' => '',
    'steps' => [],
    'tips' => [],
    'roles' => [],
    'guideTab' => null,
    'guideSection' => null,
    'guideSlug' => null,
    'walkthrough' => null,
    'label' => 'Cara pakai',
    'variant' => 'soft',
])

@php
    $catalogEntry = $feature ? \App\Support\FeatureHelpCatalog::get((string) $feature) : null;

    $resolvedTitle = $catalogEntry['title'] ?? ($title ?: 'Cara pakai');
    $resolvedSteps = $catalogEntry['steps'] ?? array_slice($steps, 0, 5);
    $resolvedNotes = $catalogEntry['notes'] ?? array_slice($tips, 0, 2);
    $resolvedWalkthrough = $catalogEntry['walkthrough'] ?? $walkthrough;

    $resolvedSlug = $catalogEntry !== null
        ? ($catalogEntry['guide_slug'] ?? null)
        : $guideSlug;
    if (! $resolvedSlug && $catalogEntry === null && $guideTab) {
        $resolvedSlug = \App\Support\GuideCatalog::defaultSlugForTab((string) $guideTab, $guideSection ? (string) $guideSection : null);
    }

    $guideUrl = $resolvedSlug && \Illuminate\Support\Facades\Route::has('dashboard.guide.show')
        ? route('dashboard.guide.show', $resolvedSlug)
        : ($catalogEntry === null && $guideTab
            ? route('dashboard.guide.index', array_filter([
                'tab' => $guideTab,
                'section' => $guideSection,
            ]))
            : null);

    $buttonClasses = $variant === 'dark'
        ? 'inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 hover:bg-white/20 px-3 py-1.5 text-xs font-semibold text-[#FAF5EB] transition cursor-pointer whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60'
        : 'inline-flex items-center gap-1.5 rounded-full border border-[#DDD4C0] bg-white hover:bg-[#FAF5EB] px-3 py-1.5 text-xs font-semibold text-[#0B2538] transition cursor-pointer whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B2538]';

    $drawerId = 'help-drawer-'.\Illuminate\Support\Str::slug((string) ($feature ?: $resolvedTitle)).'-'.substr(md5((string) ($feature ?: $resolvedTitle)), 0, 6);
@endphp

<div x-data="{
        open: false,
        walkthroughId: @js($resolvedWalkthrough),
        canWalkthrough: false,
        getFocusable() {
            if (!this.$refs.panel) return [];
            return Array.from(
                this.$refs.panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])')
            ).filter((el) => el.offsetParent !== null);
        },
        openPanel() {
            this.open = true;
            this.canWalkthrough = Boolean(
                this.walkthroughId &&
                window.HimatifWalkthrough &&
                window.HimatifWalkthrough.hasValidSteps(this.walkthroughId)
            );
            this.$nextTick(() => {
                this.$refs.closeBtn?.focus();
            });
        },
        closePanel(restoreFocus = true) {
            if (!this.open) return;
            this.open = false;
            if (restoreFocus) {
                this.$nextTick(() => {
                    this.$refs.triggerBtn?.focus();
                });
            }
        },
        handleTab(event) {
            if (!this.open) return;
            const focusable = this.getFocusable();
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
        launchWalkthrough() {
            if (!this.walkthroughId || !window.HimatifWalkthrough) return;
            this.closePanel(false);
            window.setTimeout(() => {
                window.HimatifWalkthrough.start(this.walkthroughId);
            }, 200);
        }
    }"
    class="inline-flex shrink-0"
    @keydown.escape.window="closePanel(true)">

    <button type="button"
        x-ref="triggerBtn"
        @click="openPanel()"
        class="{{ $buttonClasses }}"
        aria-haspopup="dialog"
        :aria-expanded="open.toString()"
        aria-controls="{{ $drawerId }}">
        <svg class="w-3.5 h-3.5 text-[#8C2518] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ $label }}</span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
            class="fixed inset-0 !m-0 z-[80] flex items-end sm:items-stretch sm:justify-end bg-[#0B2538]/25 sm:bg-[#0B2538]/15 backdrop-blur-[1px] sm:backdrop-blur-none"
            @click.self="closePanel(true)"
            @keydown.tab="handleTab($event)"
            role="dialog"
            aria-modal="true"
            id="{{ $drawerId }}"
            aria-labelledby="{{ $drawerId }}-title">

            <div x-ref="panel"
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:translate-x-8"
                x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:translate-x-8"
                class="bg-white border-t sm:border-t-0 sm:border-l border-[#DDD4C0] rounded-t-[28px] sm:rounded-none shadow-2xl w-full sm:w-[400px] sm:max-w-[92vw] max-h-[85vh] sm:max-h-none sm:h-full flex flex-col overflow-hidden">

                <!-- Mobile Drag Handle -->
                <div class="flex justify-center pt-3 sm:hidden shrink-0">
                    <span class="w-10 h-1 rounded-full bg-[#DDD4C0]"></span>
                </div>

                <!-- Header -->
                <div class="px-5 sm:px-6 pt-3 sm:pt-6 pb-4 border-b border-[#F2ECE0] flex items-center justify-between gap-3 shrink-0">
                    <h2 id="{{ $drawerId }}-title" class="font-display text-lg font-extrabold text-[#0B2538] leading-snug">
                        {{ $resolvedTitle }}
                    </h2>
                    <button type="button"
                        x-ref="closeBtn"
                        @click="closePanel(true)"
                        class="w-8 h-8 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#0B2538] font-bold flex items-center justify-center shrink-0 cursor-pointer transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B2538]"
                        aria-label="Tutup panel cara pakai">
                        ✕
                    </button>
                </div>

                <!-- Body -->
                <div class="px-5 sm:px-6 py-5 overflow-y-auto flex-1 space-y-6">
                    @if (! empty($resolvedSteps))
                        <ol class="space-y-4">
                            @foreach ($resolvedSteps as $idx => $step)
                                @php
                                    $stepBadge = (string) ($step['badge'] ?? ($idx + 1));
                                    $stepTitle = $step['title'] ?? null;
                                    $stepText = $step['text'] ?? ($step['detail'] ?? '');
                                    $stepRole = $step['role'] ?? null;
                                @endphp
                                <li class="flex items-start gap-3">
                                    <span class="min-w-7 h-6 px-1.5 rounded-full bg-[#0B2538] text-white font-mono text-[10.5px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                        {{ $stepBadge }}
                                    </span>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        @if ($stepTitle || $stepRole)
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($stepTitle)
                                                    <span class="font-display text-sm font-bold text-[#0B2538] leading-snug">{{ $stepTitle }}</span>
                                                @endif
                                                @if ($stepRole)
                                                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[10px] font-extrabold uppercase tracking-wider">
                                                        {{ $stepRole }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                        @if ($stepText !== '')
                                            <p class="text-[13px] text-[#5F6368] leading-relaxed">{{ $stepText }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @if (! empty($resolvedNotes))
                        <div class="pt-4 border-t border-[#F2ECE0] space-y-2.5">
                            <div class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#8C2518]">
                                Catatan penting
                            </div>
                            <ul class="space-y-2">
                                @foreach ($resolvedNotes as $note)
                                    <li class="flex items-start gap-2 text-xs text-[#5F6368] leading-relaxed">
                                        <svg class="w-3.5 h-3.5 text-[#0B2538] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>{{ $note }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <!-- Footer -->
                @if ($guideUrl || $resolvedWalkthrough)
                    <div class="px-5 sm:px-6 pt-3.5 pb-[max(1rem,env(safe-area-inset-bottom))] border-t border-[#F2ECE0] bg-[#FAF8F4] flex flex-wrap items-center justify-between gap-3 shrink-0">
                        @if ($guideUrl)
                            <a href="{{ $guideUrl }}"
                                class="text-xs font-bold text-[#8C2518] hover:underline inline-flex items-center gap-1 focus:outline-none focus-visible:underline">
                                <span>Panduan lengkap</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @else
                            <span></span>
                        @endif

                        <button type="button"
                            x-show="canWalkthrough"
                            x-cloak
                            @click="launchWalkthrough()"
                            class="dash-btn-sm dash-btn-secondary cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B2538]">
                            Mulai tur
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </template>
</div>
