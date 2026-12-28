<x-frontpage.layout :title="$post->title" page-class="berita">
    <div class="berita-header">
        <div class="max-w-[1000px] mx-auto mb-4 sm:mb-6 flex items-center gap-2 text-xs sm:text-sm font-bold text-[#013049]/75 text-left">
            <a href="{{ route('frontpage.berita') }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-3.5 py-1.5 text-xs font-extrabold transition shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Berita</span>
            </a>
            <span class="text-[#013049]/35">/</span>
            <span class="text-[#013049] font-extrabold truncate">{{ $post->category?->name ?? 'Artikel' }}</span>
        </div>

        <div class="header-title-section opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
            <span class="berita-title">BERITA TERKINI</span>
            <span class="berita-subtitle">TEKNOLOGI INFORMASI</span>
        </div>

        <div class="theme-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
            <h1 class="berita-show-title">{{ $post->title }}</h1>
            <div class="berita-meta">
                <span class="berita-date-header">{{ ($post->published_at ?? $post->created_at)?->diffForHumans() }}</span>
            </div>
        </div>
    </div>

    <div class="berita-wrapper">
        <div class="berita-content-section">
            <div class="berita-content-grid">
                <div class="berita-main-content">
                    <div class="berita-article-card opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate>
                        <div class="berita-featured-image">
                            @if ($post->photo)
                                <img loading="lazy" decoding="async" src="{{ asset('storage/' . $post->photo) }}" alt="{{ $post->title }}"
                                    class="article-image">
                            @else
                                <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                    alt="{{ $post->title }}" class="article-image">
                            @endif
                        </div>

                        <div class="berita-article-content opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200"
                            data-animate>
                            @php
                                $postBody = app(\App\Services\HtmlSanitizer::class)->sanitize($post->body);
                                $hasCkContentWrapper = preg_match('/^<div\b[^>]*class=(["\'])(?:(?!\1).)*\bck-content\b(?:(?!\1).)*\1[^>]*>/i', $postBody);
                            @endphp
                            <div class="article-body">
                                {!! $hasCkContentWrapper ? $postBody : '<div class="ck-content">' . $postBody . '</div>' !!}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="berita-sidebar opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-300"
                    data-animate>
                    <div class="sidebar-card">
                        <h3 class="sidebar-title">Berita Lainnya</h3>
                        <div class="sidebar-posts">
                            @foreach ($otherPosts as $otherPost)
                                <div class="sidebar-post-item opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                                    data-animate>
                                    <div class="sidebar-post-image">
                                        @if ($otherPost->photo)
                                            <img loading="lazy" decoding="async" src="{{ asset('storage/' . $otherPost->photo) }}"
                                                alt="{{ $otherPost->title }}">
                                        @else
                                            <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                                alt="{{ $otherPost->title }}">
                                        @endif
                                    </div>
                                    <div class="sidebar-post-content">
                                        <a href="{{ route('frontpage.berita.show', $otherPost->slug) }}"
                                            class="sidebar-post-title">
                                            {{ $otherPost->title }}
                                        </a>
                                        @php
                                            $otherPostExcerpt = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $otherPost->body)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                                        @endphp
                                        <div class="sidebar-post-excerpt">
                                            {{ Str::limit($otherPostExcerpt, 60) }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="sidebar-link opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                            data-animate>
                            <a href="{{ route('frontpage.berita') }}" class="view-all-link">
                                Tampilkan Semua Berita →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-image-section">
            <div class="footer-image-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="footer-image-wrapper">
                    <img loading="lazy" decoding="async" src="{{ asset('img/bagian/9.png') }}" alt="Bagian 9" class="footer-image">
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        @vite('resources/css/frontpage/ckeditor.css')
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
            .berita-wrapper { background-color: #013049; min-height: 100vh; width: 100%; padding: 0 20px; }
            .header-title-section {
                display: flex; align-items: center; gap: 20px; margin: 0 auto 30px auto;
                justify-content: flex-start; max-width: 1000px; flex-wrap: wrap;
            }
            .berita-title {
                font-size: 1.8rem; font-weight: 700; color: white; background: #910E19;
                padding: 15px 30px; border-radius: 50px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .berita-subtitle { font-size: 1.8rem; color: #000000; font-weight: 900; }
            .theme-card { max-width: 1000px; margin: 0 auto; text-align: left; }
            .berita-show-title { font-size: 2.5rem; font-weight: 900; color: #013049; margin-bottom: 15px; line-height: 1.2; text-align: left; }
            .berita-meta { display: flex; align-items: center; justify-content: flex-start; gap: 15px; margin-bottom: 10px; }
            .berita-date-header { color: #013049; font-size: 0.95rem; font-weight: 500; }
            .berita-content-section { padding: 60px 0; background-color: #013049; }
            .berita-content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 40px; max-width: 1400px; margin: 0 auto; }
            .berita-featured-image { width: 100%; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 20px; margin-bottom: 30px; background: rgba(254, 249, 241, 0.06); }
            .article-image { width: 100%; height: 100%; object-fit: cover; display: block; }
            .article-body { color: #FEF9F1; font-size: 1.08rem; line-height: 1.7; }
            .article-body h1, .article-body h2, .article-body h3, .article-body h4 { color: #FEF9F1; font-weight: 700; margin: 1.25em 0 0.45em 0; line-height: 1.35; }
            .article-body p, .article-body .ck-content p { margin-top: 0 !important; margin-bottom: 0.2em !important; color: #FEF9F1; line-height: 1.7; }
            .article-body p:last-child, .article-body .ck-content p:last-child { margin-bottom: 0 !important; }
            .article-body a { color: #93c5fd; text-decoration: underline; }
            .sidebar-title { color: #FEF9F1; font-size: 1.5rem; font-weight: 700; margin-bottom: 25px; text-align: center; }
            .sidebar-posts { display: flex; flex-direction: column; gap: 20px; }
            .sidebar-post-item { display: flex; gap: 15px; padding: 15px; background: #910E19; border-radius: 10px; transition: all 0.3s ease; }
            .sidebar-post-item:hover { background: rgba(145, 14, 25, 0.8); }
            .sidebar-post-image { width: 60px; height: 60px; flex-shrink: 0; border-radius: 8px; overflow: hidden; }
            .sidebar-post-image img { width: 100%; height: 100%; object-fit: cover; }
            .sidebar-post-content { flex: 1; }
            .sidebar-post-title { color: #FEF9F1; font-weight: 600; font-size: 0.95rem; text-decoration: none; display: block; margin-bottom: 8px; line-height: 1.3; }
            .sidebar-post-excerpt { color: rgba(254, 249, 241, 0.7); font-size: 0.85rem; line-height: 1.4; }
            .sidebar-link { margin-top: 25px; text-align: center; }
            .view-all-link {
                color: #910E19; text-decoration: none; font-weight: 600; padding: 12px 25px;
                background: #FEF9F1; border: 2px solid #FEF9F1; border-radius: 25px; display: inline-block; transition: all 0.3s ease;
            }
            .view-all-link:hover { background: rgba(254, 249, 241, 0.8); color: #910E19; }
            .footer-image-section { width: 100%; text-align: center; margin: 48px 0 0 0; }
            .footer-image-container {
                background: #FEF9F1; width: 100vw; position: relative; left: 50%; right: 50%;
                margin-left: -50vw; margin-right: -50vw; padding: 32px 0; display: flex; justify-content: center; align-items: center;
            }
            .footer-image-wrapper { width: 100%; text-align: center; position: relative; }
            .footer-image { max-width: 1600px; width: 100%; height: auto; display: block; margin: 0 auto; position: absolute; top: -40px; left: 50%; transform: translateX(-50%); }
            @media (max-width: 992px) {
                .berita-content-grid { grid-template-columns: 1fr; }
            }
            @media (max-width: 768px) {
                .footer-image-section { display: none; }
                .berita-header { padding: 28px 16px 36px; border-radius: 0 0 36px 36px; }
                .berita-wrapper { padding: 0 16px; }
                .header-title-section { gap: 10px; margin-bottom: 16px; }
                .berita-title { font-size: var(--fp-m-pill-title, 1.125rem); padding: 8px 20px; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22); }
                .berita-subtitle { font-size: var(--fp-m-subtitle, 0.9375rem); }
                .berita-show-title { font-size: var(--fp-m-hero-title, 1.5rem); line-height: 1.25; margin-bottom: 10px; }
                .berita-date-header { font-size: var(--fp-m-meta, 0.75rem); }
                .berita-content-section { padding: 28px 0 36px; }
                .berita-content-grid { gap: 28px; }
                .berita-featured-image { border-radius: 14px; margin-bottom: 20px; }
                .article-body { font-size: var(--fp-m-body, 0.875rem); line-height: 1.7; }
                .sidebar-title { font-size: var(--fp-m-section-title, 1.25rem); margin-bottom: 16px; text-align: left; }
                .sidebar-post-item { padding: 12px; gap: 12px; }
                .sidebar-post-title { font-size: var(--fp-m-body, 0.875rem); margin-bottom: 4px; }
                .sidebar-post-excerpt { font-size: var(--fp-m-meta, 0.75rem); }
                .view-all-link { font-size: var(--fp-m-body, 0.875rem); padding: 10px 22px; }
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
                }, 300);
            });
        </script>
    @endpush
</x-frontpage.layout>
