<x-frontpage.layout title="PENGURUS" page-class="pengurus">
    <main class="relative bg-white">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="hidden transition-all duration-1000 ease-out -translate-x-8 opacity-0 header-decoration-left md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="hidden transition-all duration-1000 ease-out translate-x-8 opacity-0 header-decoration-right md:block"
            data-animate-right alt="">

        <!-- Hero Section -->
        <section class="bg-[#FEF9F1] relative px-4 py-10 overflow-hidden md:px-6 md:py-24">
            <div class="relative z-10 flex justify-center container-responsive">
                <div class="flex flex-col items-center">
                    <div class="inline-block px-5 py-2.5 sm:px-8 sm:py-4 mb-3 sm:mb-6 text-white rounded-full bg-[#910E19] opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate>
                        <span class="text-lg font-bold pengurus-title sm:text-xl md:text-4xl lg:text-6xl">DIVISI &amp; PENGURUS</span>
                    </div>
                    <h1 class="mb-3 sm:mb-6 text-2xl sm:text-4xl font-black text-gray-900 transition-all duration-1000 ease-out delay-200 translate-y-8 opacity-0 md:text-8xl"
                        data-animate>
                        HIMATIF
                    </h1>
                    <p class="max-w-6xl text-sm sm:text-base md:text-lg leading-relaxed text-center text-gray-600 transition-all duration-1000 ease-out translate-y-8 opacity-0 delay-400"
                        data-animate>
                        {{ $header['2-text2']['content'] ?? 'HIMATIF memiliki struktur kepengurusan yang bertanggung jawab atas berbagai aspek dan kegiatan organisasi. Setiap divisi memiliki tugas pokok dan fungsi masing-masing untuk mencapai tujuan organisasi secara keseluruhan.' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Divisi Sections -->
        <section
            class="py-12 sm:py-16 bg-[#02314A] rounded-t-[2rem] sm:rounded-t-[4rem] translate-y-8 transition-all duration-1000 ease-out delay-600"
            data-animate>
            <div class="space-y-12 container-responsive sm:space-y-16">
                {{-- DROPDOWN PERIODE --}}
                @php
                    $periodItems = $periods->map(fn ($p) => [
                        'slug' => $p->slug,
                        'name' => $p->name,
                        'is_active' => (bool) ($p->is_active ?? false),
                    ])->values();
                @endphp
                <div class="relative z-30 flex justify-center px-3 sm:px-0 mb-10 sm:mb-14 transition-all duration-1000 ease-out translate-y-8 delay-800"
                    data-animate>
                    <div class="w-full sm:w-3/4 max-w-xl relative"
                        x-data="{
                            open: false,
                            periods: @js($periodItems),
                            selectedSlug: @js($initialYear),
                            get selectedPeriod() {
                                return this.periods.find((p) => p.slug === this.selectedSlug) || this.periods[0] || { slug: '', name: 'Pilih Periode' };
                            },
                            choose(period) {
                                this.open = false;
                                if (this.selectedSlug === period.slug) return;
                                this.selectedSlug = period.slug;
                                const hiddenInput = document.getElementById('yearSelect');
                                if (hiddenInput) hiddenInput.value = period.slug;
                                if (typeof loadPengurus === 'function') {
                                    loadPengurus(period.slug);
                                }
                            }
                        }"
                        @click.outside="open = false"
                        @keydown.escape.window="open = false">

                        <input type="hidden" id="yearSelect" value="{{ $initialYear }}" :value="selectedSlug">

                        <button type="button" @click="open = !open"
                            :aria-expanded="open"
                            aria-haspopup="listbox"
                            class="w-full flex items-center justify-between gap-3 bg-[#02314A] text-white font-semibold px-4 py-3 sm:px-6 sm:py-3 rounded-2xl shadow-lg border-2 border-[#FEF9F1] focus:outline-none focus:ring-2 focus:ring-white cursor-pointer text-left transition-all duration-200">
                            <span class="text-xs sm:text-base font-semibold leading-snug break-words flex-1 min-w-0"
                                x-text="selectedPeriod.name"></span>
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0 text-[#FEF9F1] transition-transform duration-200"
                                :class="open ? 'rotate-180' : ''"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.98]"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.98]"
                            role="listbox"
                            class="absolute left-0 right-0 mt-2 rounded-2xl bg-[#FEF9F1] shadow-2xl border border-[#013049]/15 p-1.5 sm:p-2 max-h-72 overflow-y-auto space-y-1">
                            <template x-for="period in periods" :key="period.slug">
                                <button type="button" role="option"
                                    :aria-selected="selectedSlug === period.slug"
                                    @click="choose(period)"
                                    class="w-full flex items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 sm:px-4 sm:py-3 text-left transition-all duration-150 cursor-pointer"
                                    :class="selectedSlug === period.slug
                                        ? 'bg-[#910E19] text-[#FEF9F1] shadow-md'
                                        : 'text-[#013049] hover:bg-[#013049]/8'">
                                    <span class="text-xs sm:text-sm font-bold leading-snug break-words" x-text="period.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- CONTAINER UTAMA --}}
                <div id="pengurus-container" class="relative z-10 transition-all duration-500 ease-out" aria-live="polite"
                    aria-busy="true">
                    <span class="sr-only" role="status">Memuat data pengurus...</span>
                    @foreach ($initialPengurus as $divisionName => $members)
                        @php
                            $divisionMembers = collect($members);
                            $heads = $divisionMembers->filter(
                                fn ($member) => str_contains(strtolower($member['position']), 'kepala divisi'),
                            );
                            $others = $divisionMembers->reject(
                                fn ($member) => str_contains(strtolower($member['position']), 'kepala divisi'),
                            );
                            $divisionLogo = $divisionMembers->first()['division_logo'] ?? null;
                            $isSubdivision = ! $divisionLogo;
                        @endphp

                        <div class="flex flex-col items-center p-6 mb-6 rounded-2xl md:p-8">
                            <div class="flex flex-col items-center gap-6 mb-10">
                                @if ($divisionLogo)
                                    <div class="w-40 h-40">
                                        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/logo-divisi/' . $divisionLogo) }}"
                                            class="object-contain w-full h-full" alt="Logo {{ $divisionName }}">
                                    </div>
                                @endif

                                @if ($isSubdivision)
                                    <h3 class="text-lg sm:text-2xl font-bold text-center text-white">{{ $divisionName }}</h3>
                                @else
                                    <h2 class="mb-8 sm:mb-12 text-xl sm:text-2xl font-bold text-center text-white md:text-3xl">
                                        {{ $divisionName }}
                                    </h2>
                                @endif
                            </div>

                            @if ($heads->isNotEmpty())
                                <div class="flex justify-center w-full mb-10">
                                    @foreach ($heads as $member)
                                        @include('frontpage.modules.partials.pengurus-card-skeleton')
                                    @endforeach
                                </div>
                            @endif

                            @if ($others->isNotEmpty())
                                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 pengurus-grid">
                                    @foreach ($others as $member)
                                        @include('frontpage.modules.partials.pengurus-card-skeleton')
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    @push('styles')
        <style>
            #pengurus-container {
                min-height: 24rem;
            }

            .pengurus-grid {
                display: grid;
                place-items: center;
                gap: 1.5rem;
                max-width: 100%;
                justify-content: center;
                grid-template-columns: repeat(1, 17rem);
            }

            @media (min-width: 640px) {
                .pengurus-grid {
                    grid-template-columns: repeat(2, 17rem);
                    gap: 2rem;
                }
            }

            @media (min-width: 1024px) {
                .pengurus-grid {
                    grid-template-columns: repeat(3, 17rem);
                    gap: 2rem;
                }
            }

            .member-card-fixed {
                width: 17rem !important;
                min-width: 17rem !important;
                max-width: 17rem !important;
                height: 19rem !important;
                min-height: 19rem !important;
                max-height: 19rem !important;
                display: flex !important;
                flex-direction: column !important;
                margin: 0 auto !important;
                flex-shrink: 0 !important;
                flex-grow: 0 !important;
                overflow: hidden !important;
            }

            .member-card-red-section {
                flex: 1 !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: flex-end !important;
                align-items: center !important;
                min-height: 11rem !important;
                padding: 0 !important;
                border-top-right-radius: 1rem !important;
                clip-path: polygon(20px 0, 100% 0, 100% 100%, 0 100%, 0 20px) !important;
            }

            .member-name-text {
                display: -webkit-box !important;
                -webkit-line-clamp: 2 !important;
                -webkit-box-orient: vertical !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                line-height: 1.3 !important;
                margin-bottom: 0.25rem !important;
            }

            .pengurus-loading {
                display: grid;
                grid-template-columns: repeat(1, minmax(0, 17rem));
                justify-content: center;
                gap: 1.5rem;
                padding: 2rem 0;
            }

            @media (min-width: 640px) {
                .pengurus-loading { grid-template-columns: repeat(2, minmax(0, 17rem)); }
            }

            @media (min-width: 1024px) {
                .pengurus-loading { grid-template-columns: repeat(3, minmax(0, 17rem)); }
            }

            .pengurus-loading-card {
                width: 17rem;
                height: 19rem;
                overflow: hidden;
                background: transparent;
                border-top-right-radius: 1rem !important;
                border-bottom-right-radius: 1rem !important;
                border-bottom-left-radius: 1rem !important;
                isolation: isolate;
            }

            .pengurus-loading-photo,
            .pengurus-loading-line,
            .pengurus-loading-arrow,
            .pengurus-loading-icon {
                position: relative;
                overflow: hidden;
                background: rgba(254, 249, 241, 0.18);
            }

            .pengurus-loading-photo {
                height: 15rem;
                background: #910E19;
                border-top-right-radius: 1rem !important;
            }

            .pengurus-loading-photo::before {
                position: absolute;
                top: 0;
                left: 0;
                z-index: 3;
                width: 20px;
                height: 20px;
                content: '';
                background: #02314A;
                clip-path: polygon(0 0, 100% 0, 0 100%);
            }

            .pengurus-loading-info {
                position: absolute;
                right: 1rem;
                bottom: 1rem;
                left: 1rem;
                z-index: 4;
            }

            .pengurus-loading-line {
                width: 70%;
                height: 0.75rem;
                margin: 0.55rem auto 0;
                border-radius: 9999px;
            }

            .pengurus-loading-line-short { width: 45%; }

            .pengurus-loading-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                height: 4rem;
                padding: 0 1.5rem;
                background: #910E19;
                border-bottom-right-radius: 1rem;
                border-bottom-left-radius: 1rem;
            }

            .pengurus-loading-arrow {
                width: 1.75rem;
                height: 0.3rem;
                border-radius: 9999px;
            }

            .pengurus-loading-icons { display: flex; gap: 0.75rem; }

            .pengurus-loading-icon {
                width: 2.5rem;
                height: 2.5rem;
                background: rgba(254, 249, 241, 0.75);
                border-radius: 0.375rem;
            }

            .pengurus-loading-photo::after,
            .pengurus-loading-line::after,
            .pengurus-loading-arrow::after,
            .pengurus-loading-icon::after,
            .profile-media-placeholder::after {
                position: absolute;
                inset: 0;
                content: '';
                transform: translateX(-100%);
                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
                animation: pengurus-shimmer 1.5s infinite;
            }

            @keyframes pengurus-shimmer {
                100% { transform: translateX(100%); }
            }

            .profile-media-placeholder {
                position: absolute;
                inset: 0;
                z-index: 10;
                overflow: hidden;
                background: #7f1d1d;
                border-top-right-radius: 1rem !important;
                transition: opacity 0.35s ease;
            }

            .profile-media-placeholder.is-hidden { opacity: 0; }

            .profile-image {
                opacity: 0;
                transition: opacity 0.45s cubic-bezier(0.4, 0, 0.2, 1) !important;
            }

            .profile-image.is-loaded { opacity: 1; }

            .member-info-overlay {
                background: transparent;
                text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
            }

            .profile-video {
                opacity: 0;
                transition: opacity 0.7s cubic-bezier(0.4, 0, 0.2, 1);
                z-index: 30;
            }

            .profile-video.show-video { opacity: 1; }
        </style>
    @endpush

    @push('scripts')
        <script>
            const pengurusEndpoint = @json(route('frontpage.pengurus.filter'));
            const storageBaseUrl = @json(asset('storage'));
            const memberPlaceholderUrl = @json(asset('img/placeholder/profile-placeholder.svg'));
            const initialPengurusYear = @json($initialYear);
            const initialPengurusData = @json($initialPengurus);
            const pengurusCache = new Map();
            pengurusCache.set(String(initialPengurusYear), initialPengurusData);

            let activePengurusRequest = null;
            let activeLoadId = 0;
            let profileVideoObserver = null;

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('section:first-of-type [data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                    document.querySelectorAll('[data-animate-left]').forEach((el) => {
                        el.classList.remove('opacity-0', '-translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                    document.querySelectorAll('[data-animate-right]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                }, 300);

                const select = document.getElementById('yearSelect');
                if (select) {
                    loadPengurus(select.value);
                    select.addEventListener('change', (event) => loadPengurus(event.target.value));
                }
            });

            function isHead(position) {
                return String(position || '').toLowerCase().includes('kepala divisi');
            }

            function escapeHtml(value) {
                const el = document.createElement('div');
                el.textContent = value == null ? '' : String(value);
                return el.innerHTML;
            }

            function buildStorageUrl(path) {
                if (!path) return memberPlaceholderUrl;
                const encodedPath = String(path).split('/').map(s => encodeURIComponent(s)).join('/');
                return `${storageBaseUrl}/${encodedPath}`;
            }

            function safeExternalUrl(value) {
                const raw = String(value || '').trim();
                if (!raw || /^(none|null|n\/a|-+|#+|https?:\/\/none\/?)$/i.test(raw)) return '';
                let normalized = raw;
                if (!/^https?:\/\//i.test(normalized)) {
                    if (/^(www\.|[a-z0-9-]+\.[a-z]{2,})(\/|$)/i.test(normalized)) {
                        normalized = 'https://' + normalized;
                    } else {
                        return '';
                    }
                }
                try {
                    const url = new URL(normalized);
                    if (!['http:', 'https:'].includes(url.protocol)) return '';
                    if (!url.hostname || !url.hostname.includes('.') || /^none$/i.test(url.hostname)) return '';
                    return url.href;
                } catch (_) {
                    return '';
                }
            }

            function renderDivisionHeader(name, members) {
                const logoFile = members?.[0]?.division_logo || null;
                const isSub = !logoFile;
                const titleTag = isSub ? 'h3' : 'h2';
                return `
                    <div class="flex flex-col items-center gap-6 mb-10">
                        ${logoFile ? `
                            <div class="w-40 h-40">
                                <img loading="lazy" decoding="async" src="/img/bagian/logo-divisi/${encodeURIComponent(logoFile)}"
                                     class="object-contain w-full h-full" alt="Logo ${escapeHtml(name)}" />
                            </div>
                        ` : ''}
                        <${titleTag} class="text-center text-white ${isSub ? 'text-lg sm:text-2xl font-bold' : 'text-xl sm:text-2xl md:text-3xl font-bold mb-8 sm:mb-12'}">
                            ${escapeHtml(name)}
                        </${titleTag}>
                    </div>
                `;
            }

            function renderSkeletonCard() {
                return `
                    <div class="pengurus-loading-card" aria-hidden="true">
                        <div class="pengurus-loading-photo">
                            <div class="pengurus-loading-info">
                                <div class="pengurus-loading-line"></div>
                                <div class="pengurus-loading-line pengurus-loading-line-short"></div>
                            </div>
                        </div>
                        <div class="pengurus-loading-footer">
                            <div class="pengurus-loading-arrow"></div>
                            <div class="pengurus-loading-icons">
                                <div class="pengurus-loading-icon"></div>
                                <div class="pengurus-loading-icon"></div>
                            </div>
                        </div>
                    </div>
                `;
            }

            function renderGroupedLoadingState(container, grouped) {
                container.innerHTML = Object.entries(grouped || {})
                    .map(([division, members]) => {
                        const heads = members.filter(u => isHead(u.position));
                        const others = members.filter(u => !isHead(u.position));
                        return `
                            <div class="flex flex-col items-center p-6 mb-6 rounded-2xl md:p-8">
                                ${renderDivisionHeader(division, members)}
                                ${heads.length ? `<div class="flex justify-center w-full mb-10">${heads.map(renderSkeletonCard).join('')}</div>` : ''}
                                ${others.length ? `<div class="pengurus-grid">${others.map(renderSkeletonCard).join('')}</div>` : ''}
                            </div>
                        `;
                    }).join('');
            }

            function renderSocial(user) {
                let html = '';
                const linkedinUrl = safeExternalUrl(user.linkedin);
                const instagramUrl = safeExternalUrl(user.instagram);

                if (linkedinUrl) {
                    html += `
                        <a href="${escapeHtml(linkedinUrl)}" target="_blank" rel="noopener noreferrer"
                           aria-label="LinkedIn ${escapeHtml(user.name)}"
                           class="w-10 h-10 flex items-center justify-center rounded-md bg-[#FEF9F1] text-[#910E19] hover:bg-[#e8dcc8] transition-colors duration-200">
                            <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                            </svg>
                        </a>`;
                }

                if (instagramUrl) {
                    html += `
                        <a href="${escapeHtml(instagramUrl)}" target="_blank" rel="noopener noreferrer"
                           aria-label="Instagram ${escapeHtml(user.name)}"
                           class="w-10 h-10 flex items-center justify-center rounded-md bg-[#FEF9F1] text-[#910E19] hover:bg-[#e8dcc8] transition-colors duration-200">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.80-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                            </svg>
                        </a>`;
                }

                return html;
            }

            function renderMemberCard(user) {
                const mediaContent = user.profile_video
                    ? `<video class="absolute inset-0 w-full h-full object-cover z-[30] profile-video" muted playsinline preload="none" data-src="${escapeHtml(buildStorageUrl(user.profile_video))}" aria-hidden="true"></video>`
                    : '';
                const photoUrl = buildStorageUrl(user.photo);
                const hasVideo = user.profile_video ? 'true' : 'false';

                return `
                    <div class="transition-opacity duration-500 ease-out opacity-0 member-card-animate video-card" data-has-video="${hasVideo}">
                        <div class="relative overflow-hidden shadow-lg member-card-fixed group">
                            <div class="relative flex flex-col justify-end member-card-red-section">
                                ${mediaContent}
                                <div class="profile-media-placeholder" aria-hidden="true"></div>
                                <img src="${escapeHtml(photoUrl)}"
                                     class="absolute inset-0 w-full h-full object-cover z-[20] profile-image transition-all duration-1000 ease-out"
                                     alt="${escapeHtml(user.name)}" loading="lazy">
                                <div class="relative z-[60] w-full px-4 py-3 text-center member-info-overlay">
                                    <h4 class="text-base sm:text-xl font-bold text-white member-name-text">${escapeHtml(user.name)}</h4>
                                    <p class="text-xs sm:text-sm text-white/90">${escapeHtml(user.position)}</p>
                                </div>
                            </div>
                            <div class="bg-[#910E19] flex justify-between px-6 py-3 rounded-b-2xl">
                                <span class="text-[#FEF9F1] text-3xl">→</span>
                                <div class="flex gap-3">${renderSocial(user)}</div>
                            </div>
                        </div>
                    </div>`;
            }

            function setupProfileImages(section) {
                section.querySelectorAll('.profile-image').forEach((image) => {
                    const showImage = () => {
                        image.classList.add('is-loaded');
                        image.previousElementSibling?.classList.add('is-hidden');
                    };
                    image.addEventListener('load', showImage, { once: true });
                    image.addEventListener('error', () => {
                        if (image.src !== memberPlaceholderUrl) {
                            image.src = memberPlaceholderUrl;
                        } else {
                            showImage();
                        }
                    }, { once: true });

                    if (image.complete && image.naturalWidth > 0) showImage();
                });
            }

            function stopProfileVideos() {
                if (profileVideoObserver) {
                    profileVideoObserver.disconnect();
                    profileVideoObserver = null;
                }
                document.querySelectorAll('#pengurus-container .profile-video').forEach((video) => {
                    video.pause();
                    video.removeAttribute('src');
                    video.load();
                });
            }

            function hydrateProfileVideo(video) {
                if (!video || video.hasAttribute('src') || !video.dataset.src) return;
                video.preload = 'metadata';
                video.src = video.dataset.src;
                video.load();
            }

            function setupVideoHoverControls(container) {
                const videoCards = container.querySelectorAll('.video-card[data-has-video="true"]');
                if (!videoCards.length) return;
                const supportsHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

                if (supportsHover && 'IntersectionObserver' in window) {
                    profileVideoObserver = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (!entry.isIntersecting) return;
                            hydrateProfileVideo(entry.target.querySelector('.profile-video'));
                            profileVideoObserver.unobserve(entry.target);
                        });
                    }, { rootMargin: '120px 0px', threshold: 0.01 });
                }

                videoCards.forEach((card) => {
                    const video = card.querySelector('.profile-video');
                    if (!video) return;
                    if (profileVideoObserver) profileVideoObserver.observe(card);
                    video.addEventListener('ended', () => video.classList.remove('show-video'));

                    card.addEventListener('mouseenter', () => {
                        if (!supportsHover) return;
                        hydrateProfileVideo(video);
                        const playVideo = () => {
                            if (!card.matches(':hover')) return;
                            video.currentTime = 0;
                            video.classList.add('show-video');
                            video.play().catch(() => {});
                        };
                        if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
                            playVideo();
                        } else {
                            video.addEventListener('loadeddata', playVideo, { once: true });
                        }
                    });

                    card.addEventListener('mouseleave', () => {
                        video.pause();
                        video.classList.remove('show-video');
                    });
                });
            }

            async function renderPengurus(grouped, loadId) {
                const container = document.getElementById('pengurus-container');
                container.innerHTML = '';
                const divisions = Object.entries(grouped || {});

                if (!divisions.length) {
                    container.innerHTML = '<p class="py-16 text-lg text-center text-white">Belum ada data pengurus untuk periode ini.</p>';
                    return;
                }

                for (const [division, members] of divisions) {
                    if (loadId !== activeLoadId) return;
                    const heads = members.filter(u => isHead(u.position));
                    const others = members.filter(u => !isHead(u.position));

                    const html = `
                        <div class="flex flex-col items-center p-6 mb-6 rounded-2xl md:p-8">
                            ${renderDivisionHeader(division, members)}
                            ${heads.length ? `<div class="flex justify-center w-full mb-10 gap-8 flex-wrap">${heads.map(renderMemberCard).join('')}</div>` : ''}
                            ${others.length ? `<div class="pengurus-grid">${others.map(renderMemberCard).join('')}</div>` : ''}
                        </div>`;

                    container.insertAdjacentHTML('beforeend', html);
                    setupProfileImages(container.lastElementChild);
                    await new Promise(resolve => requestAnimationFrame(resolve));
                    container.lastElementChild.querySelectorAll('.member-card-animate').forEach((card) => {
                        card.style.opacity = '1';
                    });
                }
            }

            async function loadPengurus(year, forceRefresh = false) {
                const container = document.getElementById('pengurus-container');
                const loadId = ++activeLoadId;

                if (activePengurusRequest) activePengurusRequest.abort();
                stopProfileVideos();
                container.setAttribute('aria-busy', 'true');

                try {
                    let grouped = forceRefresh ? null : pengurusCache.get(year);

                    if (grouped) {
                        renderGroupedLoadingState(container, grouped);
                        await new Promise(resolve => requestAnimationFrame(resolve));
                    } else {
                        container.style.opacity = '0.45';
                        container.style.pointerEvents = 'none';
                    }

                    if (!grouped) {
                        activePengurusRequest = new AbortController();
                        const url = new URL(pengurusEndpoint, window.location.origin);
                        url.searchParams.set('year', year);

                        const response = await fetch(url, {
                            signal: activePengurusRequest.signal,
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);

                        const json = await response.json();
                        grouped = json.data || {};
                        pengurusCache.set(year, grouped);
                    }

                    if (loadId !== activeLoadId) return;

                    container.style.opacity = '1';
                    container.style.pointerEvents = 'auto';
                    await renderPengurus(grouped, loadId);
                    if (loadId !== activeLoadId) return;

                    setupVideoHoverControls(container);
                    container.setAttribute('aria-busy', 'false');
                } catch (error) {
                    if (error.name === 'AbortError' || loadId !== activeLoadId) return;
                    container.style.opacity = '1';
                    container.style.pointerEvents = 'auto';
                    container.innerHTML = `
                        <div class="py-16 text-center text-white" role="alert">
                            <p class="mb-4 text-lg font-semibold">Data pengurus belum berhasil dimuat.</p>
                            <button type="button" onclick="loadPengurus(document.getElementById('yearSelect').value, true)"
                                class="px-5 py-2 font-semibold text-[#02314A] bg-[#FEF9F1] rounded-full">
                                Coba lagi
                            </button>
                        </div>`;
                    container.setAttribute('aria-busy', 'false');
                } finally {
                    if (loadId === activeLoadId) activePengurusRequest = null;
                }
            }
        </script>
    @endpush
</x-frontpage.layout>
