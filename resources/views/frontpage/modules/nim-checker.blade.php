<x-frontpage.layout title="NIM Checker" page-class="blog">
    <div class="nim-wrapper">
        <div class="side left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:flex" data-animate-left>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/1.png') }}" alt="kiri">
        </div>

        <main class="nim-main">
            <h1 class="title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>NIM CHECKER</h1>
            <h2 class="subtitle opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
                MAHASISWA TEKNOLOGI INFORMASI</h2>
            <p class="desc opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-300" data-animate>
                Gunakan Pencarian Untuk Menampilkan List Detail Mahasiswa</p>

            <form action="{{ route('frontpage.nim-checker') }}" method="GET" id="searchForm"
                class="search-form opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400" data-animate>
                <input type="search" name="q" id="searchInput" value="{{ $query }}"
                    placeholder="Masukan NIM atau Nama Mahasiswa" autocomplete="off">
                <button type="submit" aria-label="Cari NIM"></button>
                <input type="hidden" name="limit" id="limitInput" value="{{ $limit }}">
            </form>

            <div class="nim-list" id="nimList">
                @foreach ($nims as $nim)
                    <div class="nim-item">
                        <p><strong>Nama:</strong> {{ $nim->name }}</p>
                        <p><strong>NIM:</strong> {{ $nim->nim }}</p>
                        <p><strong>Angkatan:</strong> {{ $nim->angkatan }}</p>
                        <p><strong>Status:</strong> {{ $nim->status?->value ?? $nim->status }}</p>
                    </div>
                @endforeach
            </div>

            @if ($hasMore)
                <form action="{{ route('frontpage.nim-checker') }}" method="GET" id="moreForm" class="more-form mb-12">
                    <input type="hidden" name="q" value="{{ $query }}">
                    <input type="hidden" name="limit" value="{{ $limit + 8 }}">
                    <button type="button" id="moreBtn" class="more-btn">Tampilkan Lebih Banyak</button>
                </form>
            @endif
        </main>

        <div class="side right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:flex" data-animate-right>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/2.png') }}" alt="kanan">
        </div>
    </div>

    @push('styles')
        <style>
            body.blog { background: #FEF9F1; }
            .nim-wrapper {
                position: relative;
                display: flex;
                justify-content: center;
                align-items: flex-start;
                gap: 40px;
                padding: 20px 0 60px 0;
                min-height: 90vh;
            }
            .side {
                width: 35px;
                justify-content: center;
                align-items: flex-start;
                margin-top: -100px;
                z-index: 1000;
                pointer-events: none;
            }
            .side.left { margin-right: auto; }
            .side.right { margin-left: auto; }
            .side img { width: 35px !important; height: auto !important; }
            .nim-main { flex: 1; max-width: 900px; text-align: center; padding: 60px 16px 0 16px; }
            .title {
                margin-top: 40px;
                margin-bottom: 25px;
                display: inline-block;
                background: #910E19;
                color: #fff;
                font-size: 2.5rem;
                font-weight: 700;
                padding: 12px 30px;
                border-radius: 999px;
            }
            .subtitle { margin-top: 20px; margin-bottom: 10px; font-size: 3.2rem; font-weight: bold; color: #222; }
            .desc { margin-bottom: 30px; font-size: 1rem; color: #333; }
            .search-form {
                display: flex; justify-content: center; align-items: center; margin-bottom: 40px;
                width: 100%; max-width: 1000px; margin-left: auto; margin-right: auto; position: relative;
            }
            .search-form input[type="search"] {
                flex: 1; padding: 10px 55px 10px 24px; border: 3px solid #222; border-radius: 999px;
                font-size: 1.1rem; background: rgba(0, 16, 26, 0.05); outline: none; text-align: left;
            }
            .search-form input[type="search"]::placeholder { color: #222; font-size: 1.05rem; text-align: center; }
            .search-form input[type="search"]:focus::placeholder { opacity: 0; }
            .search-form button {
                position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
                background: none; border: none; cursor: pointer; width: 36px; height: 36px;
                display: flex; align-items: center; justify-content: center;
            }
            .search-form button::before {
                content: ''; display: inline-block; width: 22px; height: 22px;
                background-image: url('data:image/svg+xml;utf8,<svg fill="none" stroke="black" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>');
                background-size: contain; background-repeat: no-repeat;
            }
            .nim-list { display: grid; gap: 20px; margin-bottom: 40px; }
            .nim-item { background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 10px; text-align: left; }
            .more-form { text-align: center; }
            .more-btn {
                background: linear-gradient(to right, #910E19, #B11226); color: #fff; border: none;
                padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 0.95rem;
            }
            .more-btn:hover { background: #fff; color: #910E19; border: 1px solid #910E19; }
            @media (max-width: 768px) {
                .nim-wrapper { padding: 12px 0 36px; }
                .nim-main { padding: 24px 16px 0; }
                .title { font-size: var(--fp-m-pill-title, 1.125rem); padding: 10px 22px; margin-top: 12px; margin-bottom: 12px; }
                .subtitle { font-size: var(--fp-m-hero-title, 1.5rem); line-height: 1.25; margin-top: 8px; margin-bottom: 8px; }
                .desc { font-size: var(--fp-m-body, 0.875rem); margin-bottom: 20px; }
                .search-form { margin-bottom: 24px; }
                .search-form input[type="search"] { padding: 10px 44px 10px 16px; border-width: 2px; font-size: var(--fp-m-body, 0.875rem); }
                .search-form input[type="search"]::placeholder { font-size: var(--fp-m-body, 0.875rem); }
                .nim-list { gap: 12px; margin-bottom: 24px; }
                .nim-item { padding: 12px 14px; font-size: var(--fp-m-body, 0.875rem); line-height: 1.55; }
                .more-btn { font-size: var(--fp-m-body, 0.875rem); padding: 10px 20px; }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.nim-main [data-animate]').forEach((el) => {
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
                }, 200);

                let searchTimeout;
                const searchInput = document.getElementById('searchInput');
                const nimList = document.getElementById('nimList');
                let currentLimit = {{ $limit }};

                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimeout);
                    const query = this.value.trim();
                    searchTimeout = setTimeout(() => {
                        if (query.length > 0) {
                            currentLimit = 8;
                            performSearch(query, 8);
                        } else {
                            nimList.innerHTML = '';
                            document.getElementById('moreForm')?.remove();
                        }
                    }, 300);
                });

                document.getElementById('searchForm').addEventListener('submit', function (e) {
                    e.preventDefault();
                    const query = searchInput.value.trim();
                    if (query.length > 0) {
                        currentLimit = 8;
                        performSearch(query, 8);
                    }
                });

                document.addEventListener('click', function (e) {
                    if (e.target && e.target.id === 'moreBtn') {
                        e.preventDefault();
                        const query = searchInput.value.trim();
                        currentLimit += 8;
                        performSearch(query, currentLimit);
                    }
                });

                function performSearch(query, limit) {
                    const url = `{{ route('frontpage.nim-checker') }}?q=${encodeURIComponent(query)}&limit=${limit}`;
                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(res => res.text())
                        .then(html => {
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            const newNimList = doc.getElementById('nimList');
                            const newMoreForm = doc.getElementById('moreForm');

                            if (newNimList) {
                                nimList.innerHTML = newNimList.innerHTML;
                                const existingMoreForm = document.getElementById('moreForm');
                                if (newMoreForm) {
                                    if (existingMoreForm) {
                                        existingMoreForm.innerHTML = newMoreForm.innerHTML;
                                    } else {
                                        nimList.insertAdjacentHTML('afterend', newMoreForm.outerHTML);
                                    }
                                } else {
                                    existingMoreForm?.remove();
                                }
                            }
                        });
                }
            });
        </script>
    @endpush
</x-frontpage.layout>
