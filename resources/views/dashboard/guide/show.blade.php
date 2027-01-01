<x-dashboard.layout :title="$article['title'] . ' - Panduan'" header="Panduan">
    <div class="w-full space-y-5" x-data="{
        mobileNavOpen: false,
        mobileTocOpen: false,
        activeToc: 'pengenalan',
        openFaq: 0,
        copiedSop: false,
        waSopSummary: @js($waSopSummary),
        initTocSpy() {
            const ids = @js(array_column($tocItems, 'id'));
            const sections = ids.map((id) => document.getElementById(id)).filter(Boolean);
            if (!sections.length || !('IntersectionObserver' in window)) return;
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        this.activeToc = entry.target.id;
                    }
                });
            }, { rootMargin: '-18% 0px -65% 0px', threshold: 0.05 });
            sections.forEach((el) => observer.observe(el));
        },
        copySop() {
            if (!this.waSopSummary) return;
            navigator.clipboard?.writeText(this.waSopSummary).then(() => {
                this.copiedSop = true;
                setTimeout(() => { this.copiedSop = false; }, 2500);
            });
        }
    }" x-init="initTocSpy()">

        <!-- Top Breadcrumb & Mobile Category Drawer Trigger -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs font-semibold text-[#5F6368] min-w-0">
                <a href="{{ route('dashboard.guide.index') }}" class="hover:text-[#0B2538] transition">Panduan</a>
                <svg class="w-3.5 h-3.5 text-[#9CB0C1] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
                <a href="{{ route('dashboard.guide.index', ['tab' => $article['category']]) }}" class="hover:text-[#0B2538] transition">
                    {{ $article['category_label'] }}
                </a>
                <svg class="w-3.5 h-3.5 text-[#9CB0C1] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
                <span class="text-[#0B2538] font-bold truncate max-w-[200px] sm:max-w-md">{{ $article['title'] }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" @click="mobileNavOpen = !mobileNavOpen"
                    class="lg:hidden dash-btn-sm dash-btn-outline cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                    <span x-text="mobileNavOpen ? 'Tutup Daftar' : 'Daftar Panduan'"></span>
                </button>
                <a href="{{ route('dashboard.guide.index') }}" class="dash-btn-sm dash-btn-soft">
                    &larr; Pusat Panduan
                </a>
            </div>
        </div>

        <!-- Mobile Collapsible Sidebar Navigation -->
        <div x-show="mobileNavOpen" x-cloak x-transition
            class="lg:hidden dash-card rounded-3xl p-4 space-y-4">
            @foreach ($sidebarCategories as $cat)
                <div class="space-y-1.5">
                    <div class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#5F6368] px-2">
                        {{ $cat['label'] }}
                    </div>
                    <div class="space-y-1">
                        @foreach ($cat['articles'] as $navItem)
                            @php $isCurrent = $navItem['slug'] === $article['slug']; @endphp
                            <a href="{{ route('dashboard.guide.show', $navItem['slug']) }}"
                                class="block px-3 py-2 rounded-xl text-xs font-semibold transition {{ $isCurrent ? 'bg-[#8C2518] text-white' : 'text-[#102332] hover:bg-[#FAF5EB]' }}">
                                {{ $navItem['title'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <!-- 3-Column Documentation Workspace -->
        <div class="grid grid-cols-1 lg:grid-cols-[240px_minmax(0,1fr)] xl:grid-cols-[240px_minmax(0,1fr)_220px] gap-6 items-start">

            <!-- Left Sidebar: Category & Article Navigation -->
            <aside class="hidden lg:block sticky top-6 space-y-4">
                <div class="dash-card rounded-3xl p-4 space-y-4 max-h-[calc(100vh-5rem)] overflow-y-auto">
                    <div class="px-2 pb-2 border-b border-[#F2ECE0]">
                        <div class="text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-[#8C2518]">Panduan HIMATIF</div>
                        <div class="font-display text-sm font-extrabold text-[#0B2538] mt-0.5">Navigasi Modul</div>
                    </div>

                    @foreach ($sidebarCategories as $cat)
                        <div class="space-y-1.5">
                            <div class="px-2 flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-[0.1em] text-[#5F6368]">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#0B2538]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $cat['icon'] }}" />
                                </svg>
                                <span>{{ $cat['label'] }}</span>
                            </div>
                            <ul class="space-y-1">
                                @foreach ($cat['articles'] as $navItem)
                                    @php $isCurrent = $navItem['slug'] === $article['slug']; @endphp
                                    <li>
                                        <a href="{{ route('dashboard.guide.show', $navItem['slug']) }}"
                                            class="block px-3 py-2 rounded-xl text-xs leading-snug transition {{ $isCurrent ? 'bg-[#8C2518] text-white font-bold shadow-2xs' : 'text-[#102332] hover:bg-[#FAF5EB] font-medium' }}">
                                            {{ $navItem['title'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </aside>

            <!-- Center Column: Full Documentation Article -->
            <article class="min-w-0 space-y-6">
                <!-- Article Header Card -->
                <header class="dash-card rounded-3xl p-5 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="dash-badge dash-badge-danger">{{ $article['category_label'] }}</span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-xs font-semibold text-[#102332]">
                            <svg class="w-3.5 h-3.5 text-[#8C2518] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $article['reading_time'] }}</span>
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0B2538] leading-tight">
                            {{ $article['title'] }}
                        </h1>
                        <p class="text-sm sm:text-base text-[#5F6368] leading-relaxed">
                            {{ $article['short_description'] }}
                        </p>
                    </div>

                    <!-- Allowed Roles -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-xs font-bold text-[#5F6368]">Peran Terkait:</span>
                        @foreach ($article['roles'] as $roleLabel)
                            <span class="px-2.5 py-1 rounded-full bg-[#F2ECE0] border border-[#DDD4C0] text-xs font-bold text-[#0B2538]">
                                {{ $roleLabel }}
                            </span>
                        @endforeach
                    </div>

                    <!-- Primary Action Bar (Permission-Checked) -->
                    @if (! empty($article['action_url']) || ! empty($article['walkthrough_url']))
                        <div class="flex flex-wrap items-center gap-2.5 pt-4 border-t border-[#F2ECE0]">
                            @if (! empty($article['action_url']))
                                <a href="{{ $article['action_url'] }}" class="dash-btn-sm dash-btn-primary">
                                    <span>{{ $article['action_label'] ?? 'Buka Fitur Terkait' }}</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (! empty($article['walkthrough_url']))
                                <a href="{{ $article['walkthrough_url'] }}" class="dash-btn-sm dash-btn-secondary">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Mulai Tur Interaktif</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </header>

                <!-- Mobile & Tablet Collapsible Table of Contents (< xl) -->
                <div class="xl:hidden dash-card rounded-2xl overflow-hidden">
                    <button type="button" @click="mobileTocOpen = !mobileTocOpen"
                        class="w-full px-4 py-3 flex items-center justify-between gap-2 text-left text-xs font-extrabold uppercase tracking-[0.12em] text-[#0B2538] cursor-pointer hover:bg-[#FAF8F4] transition"
                        :aria-expanded="mobileTocOpen">
                        <span>Di Halaman Ini</span>
                        <svg class="w-4 h-4 text-[#8C2518] transition-transform duration-200"
                            :class="mobileTocOpen ? 'rotate-180' : ''"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <nav x-show="mobileTocOpen" x-cloak aria-label="Daftar Isi Artikel"
                        class="px-3 pb-3 pt-1 border-t border-[#F2ECE0] space-y-1">
                        @foreach ($tocItems as $toc)
                            <a href="#{{ $toc['id'] }}"
                                @click="activeToc = @js($toc['id']); mobileTocOpen = false"
                                class="block px-3 py-1.5 rounded-xl text-xs transition"
                                :class="activeToc === @js($toc['id']) ? 'bg-[#FAF5EB] text-[#8C2518] font-bold' : 'text-[#5F6368] hover:text-[#0B2538] font-medium'">
                                {{ $toc['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                <!-- Body Content -->
                <div class="dash-card rounded-3xl p-5 sm:p-8 space-y-9">
                    <!-- 1. Pengenalan Fitur -->
                    <section id="pengenalan" class="scroll-mt-8 space-y-3">
                        <h2 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538]">Pengenalan Fitur</h2>
                        <div class="space-y-3 text-sm text-[#102332]/90 leading-relaxed">
                            @foreach ($article['intro'] as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    </section>

                    <!-- 2. Persyaratan & Hak Akses -->
                    @if (! empty($article['prerequisites']))
                        <section id="persyaratan" class="scroll-mt-8 space-y-3.5 pt-7 border-t border-[#F2ECE0]">
                            <h2 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538]">Persyaratan &amp; Hak Akses</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($article['prerequisites'] as $prereq)
                                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] p-4 space-y-1.5">
                                        <div class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#8C2518]">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                            <span>{{ $prereq['role'] }}</span>
                                        </div>
                                        <p class="text-xs sm:text-[13px] text-[#5F6368] leading-relaxed">{{ $prereq['access'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <!-- 3. Tutorial Step-by-Step -->
                    @if (! empty($article['steps']))
                        <section id="langkah" class="scroll-mt-8 space-y-4 pt-7 border-t border-[#F2ECE0]">
                            <div>
                                <h2 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538]">Tutorial Langkah demi Langkah</h2>
                                <p class="text-xs sm:text-sm text-[#5F6368] mt-1">Ikuti urutan berikut secara berurutan agar proses berjalan lancar sesuai SOP.</p>
                            </div>

                            <ol class="space-y-4">
                                @foreach ($article['steps'] as $idx => $step)
                                    @php $isLast = $idx === count($article['steps']) - 1; @endphp
                                    <li class="relative flex items-start gap-3 sm:gap-4">
                                        <div class="relative flex flex-col items-center shrink-0">
                                            <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#0B2538] text-white font-mono text-xs font-extrabold flex items-center justify-center shadow-2xs">
                                                {{ $idx + 1 }}
                                            </span>
                                            @if (! $isLast)
                                                <span aria-hidden="true" class="w-px flex-1 min-h-[24px] bg-[#DDD4C0] mt-1.5"></span>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0 rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] p-4 sm:p-5 space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="font-display text-sm sm:text-base font-extrabold text-[#0B2538] leading-snug">
                                                    {{ $step['title'] }}
                                                </h3>
                                                @if (! empty($step['role']))
                                                    <span class="px-2.5 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[10.5px] font-extrabold uppercase tracking-wider shrink-0">
                                                        {{ $step['role'] }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs sm:text-sm text-[#5F6368] leading-relaxed">
                                                {{ $step['detail'] }}
                                            </p>
                                            @if (! empty($step['note']))
                                                <div class="rounded-xl bg-[#FAF5EB] border border-[#DDD4C0] px-3.5 py-2.5 text-xs text-[#102332] leading-relaxed">
                                                    <span class="font-bold text-[#8C2518]">Catatan:</span> {{ $step['note'] }}
                                                </div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @endif

                    <!-- 4. Screenshot Aktual Dashboard (Hanya tampil jika file gambar aktual tersedia) -->
                    @if (! empty($validScreenshots))
                        <section id="tampilan" class="scroll-mt-8 space-y-4 pt-7 border-t border-[#F2ECE0]">
                            <h2 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538]">Tampilan Aktual Dashboard</h2>
                            <div class="space-y-4">
                                @foreach ($validScreenshots as $shot)
                                    <figure class="rounded-2xl overflow-hidden border border-[#DDD4C0] bg-[#FAF8F4]">
                                        <img src="{{ asset($shot['path']) }}" alt="{{ $shot['caption'] ?? $article['title'] }}" class="w-full h-auto block" loading="lazy">
                                        @if (! empty($shot['caption']))
                                            <figcaption class="px-4 py-2.5 text-xs text-[#5F6368] border-t border-[#EDE6D6]">
                                                {{ $shot['caption'] }}
                                            </figcaption>
                                        @endif
                                    </figure>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <!-- 5. Catatan Penting -->
                    @if (! empty($article['important_notes']))
                        <section id="catatan" class="scroll-mt-8 pt-7 border-t border-[#F2ECE0]">
                            <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-5 space-y-3">
                                <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-[0.12em] text-[#8C2518]">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Catatan Penting</span>
                                </div>
                                <ul class="space-y-2 text-xs sm:text-sm text-[#102332] leading-relaxed">
                                    @foreach ($article['important_notes'] as $note)
                                        <li class="flex items-start gap-2.5">
                                            <svg class="w-4 h-4 text-[#0B2538] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>{{ $note }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </section>
                    @endif

                    <!-- Box Kontekstual: Salin Ringkasan SOP Publikasi ke WA (Khusus Artikel Publikasi) -->
                    @if ($waSopSummary)
                        <section class="pt-7 border-t border-[#F2ECE0]">
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#8C2518]">
                                        Siap Bagikan ke Grup Kepanitiaan
                                    </div>
                                    <div class="font-display text-sm sm:text-base font-extrabold text-[#0B2538]">
                                        Ringkasan SOP Publikasi &amp; Timeline Share
                                    </div>
                                    <p class="text-xs text-[#5F6368] leading-relaxed">
                                        Salin format singkat 7 tahap publikasi dan aturan H-5 Timeline Share untuk dibagikan ke grup WhatsApp proker.
                                    </p>
                                </div>
                                <button type="button" @click="copySop()" class="dash-btn-sm dash-btn-secondary cursor-pointer shrink-0">
                                    <span x-text="copiedSop ? 'Ringkasan Tersalin!' : 'Salin Ringkasan SOP ke WA'"></span>
                                </button>
                            </div>
                        </section>
                    @endif

                    <!-- 6. FAQ & Troubleshooting -->
                    @if (! empty($article['faqs']))
                        <section id="faq" class="scroll-mt-8 space-y-3.5 pt-7 border-t border-[#F2ECE0]">
                            <h2 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538]">FAQ &amp; Troubleshooting</h2>
                            <div class="space-y-2.5">
                                @foreach ($article['faqs'] as $faqIdx => $faq)
                                    <div class="rounded-2xl border border-[#DDD4C0]/80 bg-[#FAF8F4] overflow-hidden">
                                        <button type="button" @click="openFaq = (openFaq === {{ $faqIdx }} ? -1 : {{ $faqIdx }})"
                                            class="w-full px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-[#FAF5EB] transition"
                                            :aria-expanded="openFaq === {{ $faqIdx }}">
                                            <span class="font-bold text-xs sm:text-sm text-[#0B2538] leading-snug">{{ $faq['q'] }}</span>
                                            <svg class="w-4 h-4 text-[#8C2518] shrink-0 transition-transform duration-200"
                                                :class="openFaq === {{ $faqIdx }} ? 'rotate-180' : ''"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div x-show="openFaq === {{ $faqIdx }}" x-cloak
                                            class="px-4 sm:px-5 pb-4 pt-1 border-t border-[#EDE6D6] text-xs sm:text-sm text-[#5F6368] leading-relaxed bg-white">
                                            {{ $faq['a'] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <!-- Prev / Next Navigation -->
                @if ($prevArticle || $nextArticle)
                    <nav aria-label="Navigasi Artikel" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if ($prevArticle)
                            <a href="{{ route('dashboard.guide.show', $prevArticle['slug']) }}"
                                class="dash-card rounded-2xl p-4 hover:border-[#0B2538]/35 transition flex flex-col gap-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">&larr; Sebelumnya</span>
                                <span class="font-display text-sm font-extrabold text-[#0B2538]">{{ $prevArticle['title'] }}</span>
                            </a>
                        @else
                            <div></div>
                        @endif

                        @if ($nextArticle)
                            <a href="{{ route('dashboard.guide.show', $nextArticle['slug']) }}"
                                class="dash-card rounded-2xl p-4 hover:border-[#0B2538]/35 transition flex flex-col gap-1 sm:text-right">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Berikutnya &rarr;</span>
                                <span class="font-display text-sm font-extrabold text-[#0B2538]">{{ $nextArticle['title'] }}</span>
                            </a>
                        @endif
                    </nav>
                @endif

                <!-- Related Articles -->
                @if ($relatedArticles->isNotEmpty())
                    <section id="terkait" class="scroll-mt-8 space-y-3">
                        <h2 class="font-display text-lg font-extrabold text-[#0B2538]">Artikel Terkait</h2>
                        <div class="dash-card rounded-2xl overflow-hidden divide-y divide-[#F2ECE0]">
                            @foreach ($relatedArticles as $rel)
                                <a href="{{ route('dashboard.guide.show', $rel['slug']) }}"
                                    class="group flex items-center justify-between gap-4 px-4 py-3.5 hover:bg-[#FAF8F4] transition">
                                    <div class="min-w-0">
                                        <div class="font-display text-sm font-bold text-[#0B2538] group-hover:text-[#8C2518] transition leading-snug">
                                            {{ $rel['title'] }}
                                        </div>
                                        <div class="text-xs text-[#5F6368] mt-0.5">{{ $rel['category_label'] }} - {{ $rel['reading_time'] }}</div>
                                    </div>
                                    <span aria-hidden="true" class="text-sm font-bold text-[#9CB0C1] group-hover:text-[#8C2518] shrink-0">&rarr;</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </article>

            <!-- Right Sidebar: Sticky Table of Contents -->
            <aside class="hidden xl:block sticky top-6">
                <div class="dash-card rounded-3xl p-4 space-y-3">
                    <div class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-[#5F6368] px-2">
                        Di Halaman Ini
                    </div>
                    <nav aria-label="Daftar Isi Artikel" class="space-y-1">
                        @foreach ($tocItems as $toc)
                            <a href="#{{ $toc['id'] }}"
                                @click="activeToc = @js($toc['id'])"
                                class="block px-3 py-1.5 rounded-xl text-xs transition border-l-2"
                                :class="activeToc === @js($toc['id']) ? 'border-[#8C2518] bg-[#FAF5EB] text-[#8C2518] font-bold' : 'border-transparent text-[#5F6368] hover:text-[#0B2538] hover:bg-[#FAF8F4] font-medium'">
                                {{ $toc['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>
            </aside>
        </div>
    </div>
</x-dashboard.layout>
