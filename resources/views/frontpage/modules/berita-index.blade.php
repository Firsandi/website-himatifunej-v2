<x-frontpage.layout title="Berita" page-class="berita">
    <!-- Header Section -->
    <div class="berita-header">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <h1 class="berita-title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>BERITA TERKINI</h1>
        <p class="berita-subtitle opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
            TEKNOLOGI INFORMASI</p>
        <div class="theme-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400" data-animate>
            <p class="text-xs sm:text-base md:text-lg leading-relaxed font-semibold text-[#013049]/85">
                Dapatkan informasi terbaru seputar kegiatan, prestasi, dan perkembangan
                Himpunan Mahasiswa Teknologi Informasi
            </p>
        </div>
    </div>

    <div class="berita-wrapper">
        <!-- Search Section -->
        <div class="search-section">
            <form id="berita-search-form" action="{{ route('frontpage.berita') }}" method="GET"
                class="search-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="search-input-wrapper">
                    <input type="search" name="q" value="{{ $search }}" class="search-input"
                        placeholder="Masukan Keyword Berita..." />
                    <button type="submit" class="search-button" aria-label="Cari Berita"></button>
                </div>
            </form>
        </div>

        <div id="berita-catalog-results" class="transition-all duration-300 ease-out">
        <!-- Berita Cards Grid -->
        <div class="berita-cards-section">
            <div class="berita-cards-grid">
                @forelse ($posts as $index => $post)
                    <div class="berita-card opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        style="transition-delay: {{ $index * 100 }}ms" data-animate>
                        <a href="{{ route('frontpage.berita.show', $post->slug) }}" class="berita-card-link">
                            <div class="berita-card-image">
                                @if ($post->photo)
                                    <img loading="lazy" decoding="async" src="{{ asset('storage/' . $post->photo) }}" alt="{{ $post->title }}" />
                                @else
                                    <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                        alt="{{ $post->title }}" />
                                @endif
                                @if ($post->category)
                                    <div class="berita-category-badge">
                                        {{ $post->category->name }}
                                    </div>
                                @endif
                            </div>
                            <div class="berita-card-content">
                                <div class="berita-date">
                                    {{ ($post->published_at ?? $post->created_at)?->diffForHumans() }}
                                </div>
                                <h3 class="berita-card-title">{{ $post->title }}</h3>
                                @php
                                    $excerpt = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $post->body)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                                @endphp
                                <p class="berita-card-excerpt">
                                    {{ Str::limit($excerpt, 120) }}
                                </p>
                                <div class="read-more-btn">
                                    Baca Selengkapnya →
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="text-center text-[#FEF9F1] py-16">
                        <p class="text-xl font-semibold">Belum ada berita ditemukan.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Pagination Section -->
        @if ($posts->lastPage() > 1)
            <div class="pagination-section">
                <div class="pagination-wrapper opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                    @if (! $posts->onFirstPage())
                        <a href="{{ $posts->url(1) }}" class="pagination-btn" aria-label="Halaman Pertama">«</a>
                        <a href="{{ $posts->previousPageUrl() }}" class="pagination-btn" aria-label="Sebelumnya">‹</a>
                    @endif

                    <div class="page-info">
                        {{ $posts->currentPage() }}/{{ $posts->lastPage() }}
                    </div>

                    @if ($posts->hasMorePages())
                        <a href="{{ $posts->nextPageUrl() }}" class="pagination-btn" aria-label="Berikutnya">›</a>
                        @if ($posts->lastPage() > 2)
                            <a href="{{ $posts->url($posts->lastPage()) }}" class="pagination-btn" aria-label="Halaman Terakhir">»</a>
                        @endif
                    @endif
                </div>
            </div>
        @endif
        </div>

        <!-- Footer Image -->
        <div class="footer-image-section">
            <div class="footer-image-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="footer-image-wrapper">
                    <img loading="lazy" decoding="async" src="{{ asset('img/bagian/9.png') }}" alt="Bagian 9" class="footer-image">
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            body.berita { background-color: #013049 !important; }
            .berita-header {
                background-color: #FEF9F1;
                padding: 60px 20px 80px 20px;
                text-align: center;
                border-radius: 0 0 120px 120px;
                width: 100%;
                position: relative;
            }
            .berita-wrapper {
                background-color: #013049;
                min-height: 100vh;
                width: 100%;
                padding: 0 20px;
            }
            .berita-title {
                font-size: 2.75rem;
                font-weight: 700;
                color: white;
                background: #910E19;
                padding: 14px 34px;
                border-radius: 50px;
                display: inline-block;
                margin: 0 0 20px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .berita-subtitle {
                font-size: 2.5rem;
                color: #013049;
                margin-bottom: 18px;
                font-weight: 900;
            }
            .theme-card { max-width: 900px; margin: 0 auto; color: #013049; font-weight: 600; }
            .search-section { padding: 60px 0 40px 0; text-align: center; background-color: #013049; }
            .search-container { max-width: 1000px; margin: 0 auto; width: 100%; }
            .search-input-wrapper { display: flex; justify-content: center; align-items: center; width: 100%; position: relative; }
            .search-input {
                flex: 1;
                padding: 10px 55px 10px 24px;
                border: 3px solid #FEF9F1;
                border-radius: 999px;
                font-size: 1.1rem;
                background: rgba(254, 249, 241, 0.05);
                color: #FEF9F1;
                outline: none;
                text-align: left;
                transition: border 0.2s;
            }
            .search-input::placeholder { color: #FEF9F1; font-size: 1.05rem; text-align: center; }
            .search-input:focus::placeholder { opacity: 0; }
            .search-input:focus { border-color: #910E19; }
            .search-button {
                position: absolute;
                right: 10px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                cursor: pointer;
                width: 36px;
                height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .search-button::before {
                content: '';
                display: inline-block;
                width: 22px;
                height: 22px;
                background-image: url('data:image/svg+xml;utf8,<svg fill="none" stroke="%23FEF9F1" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>');
                background-size: contain;
                background-repeat: no-repeat;
            }
            .berita-cards-section { padding: 40px 0; background-color: #013049; }
            .berita-cards-grid { display: flex; flex-wrap: wrap; gap: 30px; max-width: 1400px; margin: 0 auto; justify-content: center; }
            .berita-card {
                width: 350px;
                flex: 0 0 350px;
                background: #910E19;
                border-radius: 20px;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                transition: all 0.3s ease;
                position: relative;
            }
            .berita-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4); }
            .berita-card-link { display: flex; flex-direction: column; text-decoration: none; color: inherit; height: 100%; }
            .berita-card-image { position: relative; width: 100%; aspect-ratio: 16 / 9; overflow: hidden; flex-shrink: 0; }
            .berita-card-image img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.3s ease; }
            .berita-card:hover .berita-card-image img { transform: scale(1.1); }
            .berita-category-badge {
                position: absolute;
                top: 15px;
                left: 15px;
                background: #FEF9F1;
                color: #910E19;
                padding: 8px 16px;
                border-radius: 20px;
                font-size: 0.85rem;
                font-weight: 600;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            }
            .berita-card-content { padding: 25px; display: flex; flex-direction: column; flex: 1; }
            .berita-date { color: rgba(254, 249, 241, 0.8); font-size: 0.9rem; margin-bottom: 10px; font-weight: 500; }
            .berita-card-title { font-size: 1.3rem; font-weight: 700; color: #FEF9F1; margin-bottom: 15px; line-height: 1.4; }
            .berita-card-excerpt { color: rgba(254, 249, 241, 0.9); line-height: 1.6; margin-bottom: 20px; flex-grow: 1; font-size: 0.95rem; }
            .read-more-btn { color: #FEF9F1; font-weight: 600; font-size: 0.9rem; transition: all 0.3s ease; align-self: flex-start; }
            .berita-card:hover .read-more-btn { color: rgba(254, 249, 241, 0.8); transform: translateX(5px); }
            .pagination-section { text-align: center; padding: 60px 0; background-color: #013049; }
            .pagination-wrapper { display: flex; align-items: center; justify-content: center; gap: 8px; }
            .pagination-btn {
                background: #910E19; color: #FEF9F1; width: 40px; height: 40px; border-radius: 6px;
                font-size: 2.1rem; font-weight: 700; line-height: 1; display: flex; align-items: center; justify-content: center;
                text-decoration: none; transition: all 0.3s ease;
            }
            .pagination-btn:hover { background: rgba(145, 14, 25, 0.8); color: #FEF9F1; }
            .page-info {
                color: #FEF9F1; font-weight: 700; font-size: 1rem; background: #910E19;
                height: 40px; min-width: 60px; display: flex; align-items: center; justify-content: center; border-radius: 6px;
            }
            .footer-image-section { width: 100%; text-align: center; margin: 48px 0 0 0; }
            .footer-image-container {
                background: #FEF9F1; width: 100vw; position: relative; left: 50%; right: 50%;
                margin-left: -50vw; margin-right: -50vw; padding: 32px 0; display: flex; justify-content: center; align-items: center;
            }
            .footer-image-wrapper { width: 100%; text-align: center; position: relative; }
            .footer-image { max-width: 1600px; width: 100%; height: auto; display: block; margin: 0 auto; position: absolute; top: -40px; left: 50%; transform: translateX(-50%); }
            @media (max-width: 768px) {
                .footer-image-section { display: none; }
                .berita-header { padding: 28px 16px 36px; border-radius: 0 0 36px 36px; }
                .berita-wrapper { padding: 0 12px; }
                .berita-title { font-size: var(--fp-m-pill-title, 1.125rem); padding: 10px 22px; margin: 0 0 10px; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22); }
                .berita-subtitle { font-size: var(--fp-m-subtitle, 0.9375rem); margin-bottom: 12px; }
                .search-section { padding: 20px 0 12px; }
                .search-input {
                    height: 42px;
                    padding: 8px 42px 8px 16px;
                    border-width: 2px;
                    font-size: var(--fp-m-body, 0.875rem);
                }
                .search-input::placeholder { font-size: var(--fp-m-body, 0.875rem); }
                .search-button { right: 6px; width: 32px; height: 32px; }
                .search-button::before { width: 18px; height: 18px; }
                .berita-cards-section { padding: 14px 0 24px; }
                .berita-cards-grid {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 12px;
                }
                .berita-card {
                    width: 100%;
                    flex: none;
                    max-width: none;
                    border-radius: 14px;
                }
                .berita-card-image { aspect-ratio: 16 / 9; }
                .berita-category-badge {
                    top: 8px;
                    left: 8px;
                    padding: 3px 8px;
                    font-size: var(--fp-m-badge, 0.6875rem);
                    border-radius: 999px;
                }
                .berita-card-content {
                    padding: 10px 11px 12px;
                    flex: 1;
                }
                .berita-date { font-size: var(--fp-m-badge, 0.6875rem); margin-bottom: 4px; }
                .berita-card-title {
                    font-size: var(--fp-m-card-title-sm, 0.875rem);
                    line-height: 1.35;
                    margin-bottom: 6px;
                    display: -webkit-box;
                    -webkit-line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                }
                .berita-card-excerpt {
                    font-size: var(--fp-m-meta, 0.75rem);
                    line-height: 1.45;
                    margin-bottom: 8px;
                    display: -webkit-box;
                    -webkit-line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                }
                .read-more-btn { font-size: var(--fp-m-meta, 0.75rem); }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.berita-header [data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                    document.querySelectorAll('.berita-header [data-animate-left]').forEach((el) => {
                        el.classList.remove('opacity-0', '-translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                    document.querySelectorAll('.berita-header [data-animate-right]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                }, 300);

                const searchForm = document.getElementById('berita-search-form');
                const resultsContainer = document.getElementById('berita-catalog-results');
                let activeFetchController = null;

                function renderBeritaSkeleton(count = 6) {
                    const cards = Array.from({ length: count }, () => `
                        <div class="berita-card animate-pulse pointer-events-none">
                            <div class="berita-card-image bg-[#FEF9F1]/15"></div>
                            <div class="berita-card-content space-y-2.5">
                                <div class="h-3 bg-[#FEF9F1]/25 rounded w-1/3"></div>
                                <div class="h-4 bg-[#FEF9F1]/35 rounded w-11/12"></div>
                                <div class="h-4 bg-[#FEF9F1]/30 rounded w-3/4"></div>
                                <div class="h-3 bg-[#FEF9F1]/20 rounded w-full"></div>
                                <div class="h-3 bg-[#FEF9F1]/20 rounded w-5/6"></div>
                            </div>
                        </div>
                    `).join('');
                    return `<div class="berita-cards-section"><div class="berita-cards-grid">${cards}</div></div>`;
                }

                async function loadBerita(targetUrl, pushHistory = true) {
                    if (!resultsContainer) return;
                    const urlObj = targetUrl instanceof URL ? targetUrl : new URL(targetUrl, window.location.origin);

                    if (activeFetchController) activeFetchController.abort();
                    activeFetchController = new AbortController();

                    resultsContainer.innerHTML = renderBeritaSkeleton(6);

                    try {
                        const res = await fetch(urlObj.toString(), {
                            signal: activeFetchController.signal,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);

                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextResults = doc.getElementById('berita-catalog-results');
                        if (!nextResults) {
                            window.location.href = urlObj.toString();
                            return;
                        }

                        resultsContainer.innerHTML = nextResults.innerHTML;
                        resultsContainer.querySelectorAll('[data-animate]').forEach((el) => {
                            el.classList.remove('opacity-0', 'translate-y-8');
                            el.classList.add('opacity-100', 'translate-y-0');
                        });

                        if (pushHistory) {
                            window.history.pushState({ beritaUrl: urlObj.toString() }, '', urlObj.toString());
                        }
                    } catch (err) {
                        if (err.name === 'AbortError') return;
                        window.location.href = urlObj.toString();
                    }
                }

                if (searchForm) {
                    searchForm.addEventListener('submit', (e) => {
                        e.preventDefault();
                        const url = new URL(searchForm.action, window.location.origin);
                        const q = (searchForm.querySelector('[name="q"]')?.value || '').trim();
                        if (q) url.searchParams.set('q', q);
                        loadBerita(url);
                    });
                }

                if (resultsContainer) {
                    resultsContainer.addEventListener('click', (e) => {
                        const pageLink = e.target.closest('.pagination-btn');
                        if (pageLink && pageLink.getAttribute('href')) {
                            e.preventDefault();
                            loadBerita(pageLink.getAttribute('href'));
                            resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    });
                }

                window.addEventListener('popstate', () => {
                    loadBerita(window.location.href, false);
                });
            });
        </script>
    @endpush
</x-frontpage.layout>
