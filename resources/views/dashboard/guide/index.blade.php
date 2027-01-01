<x-dashboard.layout title="Panduan" header="Panduan">
    <div class="w-full space-y-6" x-data="{
        query: @js($initialQuery),
        articles: @js($searchableArticles),
        get normalizedQuery() {
            return (this.query || '').trim().toLowerCase();
        },
        get isSearching() {
            return this.normalizedQuery.length > 0;
        },
        get filteredArticles() {
            if (!this.normalizedQuery) return this.articles;
            return this.articles.filter((item) => item.search_blob.includes(this.normalizedQuery));
        },
        startGuideTour() {
            if (window.HimatifWalkthrough) {
                window.HimatifWalkthrough.start('guide-center');
            }
        }
    }"
    @keydown.window="if ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) { $event.preventDefault(); $refs.guideSearchInput?.focus(); }">

        <!-- 1. Header Ringkas (Tanpa Eyebrow) -->
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0B2538] tracking-tight leading-tight">
                Panduan
            </h1>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 shrink-0">
                <button type="button" @click="startGuideTour()" class="dash-btn-sm dash-btn-secondary cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tur Halaman Ini</span>
                </button>
                <form action="{{ route('dashboard.account.reset-tour') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                        class="text-xs font-semibold text-[#5F6368] hover:text-[#0B2538] underline underline-offset-4 decoration-[#DDD4C0] hover:decoration-[#0B2538] transition cursor-pointer">
                        Ulangi tur sambutan beranda
                    </button>
                </form>
            </div>
        </header>

        <!-- 2. Kolom Pencarian Utama -->
        <section data-walkthrough="guide-search" aria-label="Pencarian panduan" class="w-full">
            <label for="guide-search-input" class="sr-only">Cari panduan HIMATIF</label>
            <div class="relative flex items-center">
                <svg class="w-5 h-5 text-[#5F6368] absolute left-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                </svg>
                <input id="guide-search-input"
                    x-ref="guideSearchInput"
                    x-model="query"
                    type="search"
                    placeholder="Cari panduan (mis. publikasi, plotting, e-sertifikat, notifikasi)..."
                    class="w-full rounded-2xl bg-white text-[#102332] placeholder:text-[#5F6368]/80 pl-12 pr-24 py-3.5 text-sm font-medium border border-[#DDD4C0] shadow-[0_1px_2px_rgba(16,35,50,0.04)] focus:border-[#0B2538] focus:ring-4 focus:ring-[#0B2538]/10 outline-none transition">
                <div class="absolute right-3 flex items-center gap-1.5">
                    <button type="button" x-show="query.length > 0" x-cloak @click="query = ''"
                        class="px-2.5 py-1 rounded-lg bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] text-xs font-bold cursor-pointer transition">
                        Reset
                    </button>
                    <kbd x-show="query.length === 0"
                        class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md bg-[#FAF5EB] border border-[#DDD4C0] text-[#5F6368] font-mono text-[11px] font-bold">/</kbd>
                </div>
            </div>
        </section>

        <!-- Hasil Pencarian (Deskripsi hanya tampil saat mencari) -->
        <section x-show="isSearching" x-cloak aria-label="Hasil pencarian panduan" class="space-y-3">
            <div x-show="filteredArticles.length > 0"
                class="dash-card rounded-3xl overflow-hidden divide-y divide-[#F2ECE0]">
                <template x-for="item in filteredArticles" :key="item.slug">
                    <a :href="item.url"
                        class="group flex items-center justify-between gap-4 px-5 py-3.5 hover:bg-[#FAF8F4] transition focus:outline-none focus-visible:bg-[#FAF5EB]">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="font-display text-sm sm:text-[15px] font-bold text-[#0B2538] group-hover:text-[#8C2518] transition leading-snug" x-text="item.title"></div>
                            <p class="text-xs sm:text-[13px] text-[#5F6368] leading-relaxed line-clamp-1" x-text="item.short_description"></p>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <span x-show="item.has_walkthrough"
                                role="img"
                                aria-label="Tersedia tur interaktif"
                                title="Tersedia tur interaktif"
                                class="w-7 h-7 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#8C2518] inline-flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                </svg>
                            </span>
                            <span aria-hidden="true" class="text-sm font-bold text-[#9CB0C1] group-hover:text-[#8C2518] transition">&rarr;</span>
                        </div>
                    </a>
                </template>
            </div>

            <!-- Empty State Pencarian -->
            <div x-show="filteredArticles.length === 0"
                class="dash-card rounded-3xl p-8 text-center space-y-3">
                <h2 class="font-display text-base font-extrabold text-[#0B2538]">Panduan tidak ditemukan</h2>
                <p class="text-xs sm:text-sm text-[#5F6368] max-w-md mx-auto">
                    Tidak ada panduan yang cocok dengan kata kunci <span class="font-bold text-[#102332]" x-text="'&quot;' + query + '&quot;'"></span>.
                </p>
                <div>
                    <button type="button" @click="query = ''" class="dash-btn-sm dash-btn-secondary cursor-pointer">
                        Reset Pencarian
                    </button>
                </div>
            </div>
        </section>

        <!-- 3. Untuk Peran Anda (Kartu hanya berisi judul) -->
        @if (! empty($roleProfile['quickTasks']))
            <section data-walkthrough="guide-role-shortcuts" x-show="!isSearching" class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display text-sm font-extrabold text-[#0B2538]">
                        Untuk peran Anda
                    </h2>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ($roleProfile['badges'] as $roleBadge)
                            <span class="px-2.5 py-0.5 rounded-full bg-[#EFE8DA] border border-[#DDD4C0] text-[11px] font-semibold text-[#0B2538]">
                                {{ $roleBadge }}
                            </span>
                        @endforeach
                    </div>
                </div>

                @php
                    $shortcutCols = count($roleProfile['quickTasks']) === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3';
                @endphp
                <div class="grid grid-cols-1 {{ $shortcutCols }} gap-3">
                    @foreach ($roleProfile['quickTasks'] as $task)
                        <a href="{{ route('dashboard.guide.show', $task['slug']) }}"
                            class="group rounded-2xl bg-white border border-[#DDD4C0]/90 px-4 py-3.5 flex items-center justify-between gap-3 hover:border-[#0B2538]/40 hover:bg-[#FAF8F4] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B2538]">
                            <span class="font-display text-sm font-bold text-[#0B2538] group-hover:text-[#8C2518] transition leading-snug">
                                {{ $task['title'] }}
                            </span>
                            <span aria-hidden="true" class="text-sm font-bold text-[#9CB0C1] group-hover:text-[#8C2518] transition shrink-0">
                                &rarr;
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- 4. Grup Panduan per Kategori (2 Kolom Desktop, 1 Kolom Mobile) -->
        @php
            $groupedByCategory = collect($categories)->map(function (array $cat) use ($articles): array {
                $cat['items'] = $articles->where('category', $cat['id'])->values()->all();

                return $cat;
            })->filter(fn (array $cat): bool => count($cat['items']) > 0)->values();
        @endphp
        <section data-walkthrough="guide-groups" x-show="!isSearching" aria-label="Daftar panduan per kategori"
            class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($groupedByCategory as $group)
                <div class="dash-card rounded-3xl overflow-hidden flex flex-col">
                    <div class="px-5 py-3.5 border-b border-[#F2ECE0] bg-[#FAF8F4]/70">
                        <h2 class="font-display text-sm font-extrabold text-[#0B2538]">
                            {{ $group['label'] }}
                        </h2>
                    </div>
                    <div class="divide-y divide-[#F2ECE0] flex-1">
                        @foreach ($group['items'] as $item)
                            <a href="{{ route('dashboard.guide.show', $item['slug']) }}"
                                class="group flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-[#FAF8F4] transition focus:outline-none focus-visible:bg-[#FAF5EB]">
                                <span class="font-medium text-sm text-[#102332] group-hover:text-[#8C2518] transition leading-snug min-w-0">
                                    {{ $item['title'] }}
                                </span>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if (! empty($item['walkthrough_id']))
                                        <span role="img"
                                            aria-label="Tersedia tur interaktif"
                                            title="Tersedia tur interaktif"
                                            class="w-6 h-6 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#8C2518] inline-flex items-center justify-center">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                            </svg>
                                        </span>
                                    @endif
                                    <span aria-hidden="true" class="text-xs font-bold text-[#9CB0C1] group-hover:text-[#8C2518] transition">&rarr;</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    </div>
</x-dashboard.layout>
