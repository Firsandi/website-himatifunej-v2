<x-frontpage.layout title="PROKER" page-class="proker">
    <main class="relative bg-white">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <!-- Hero Section -->
        <section class="bg-[#FEF9F1] relative px-4 py-10 overflow-hidden md:px-6 md:py-24">
            <div class="container relative z-10 mx-auto flex justify-center">
                <div class="flex flex-col items-center">
                    <div class="inline-block px-5 py-2.5 sm:px-8 sm:py-4 mb-3 sm:mb-6 text-white rounded-full bg-[#910E19] opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate>
                        <span class="proker-title text-lg sm:text-xl md:text-6xl font-bold">PROGRAM KERJA</span>
                    </div>
                    <h1 class="mb-3 sm:mb-6 text-2xl sm:text-4xl font-black text-gray-900 md:text-8xl opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200"
                        data-animate>
                        HIMATIF
                    </h1>
                    <p class="max-w-6xl text-sm sm:text-base md:text-lg leading-relaxed text-gray-600 text-center opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                        data-animate>
                        {{ $header['2-text2']['content'] ?? 'Program kerja HIMATIF merupakan sejumlah kegiatan dan inisiatif yang ditujukan untuk meningkatkan kualitas mahasiswa Teknologi Informasi.' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Program Kerja Section -->
        <section class="bg-[#02314A] px-3 py-10 md:px-6 md:py-16 rounded-t-[2.25rem] md:rounded-t-[4rem]">
            <div class="container mx-auto">
                <!-- Quick Filter Pills -->
                <div class="flex flex-wrap items-center justify-center gap-2.5 mb-7 md:mb-10">
                    <a href="{{ route('frontpage.proker') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-extrabold transition {{ ($filter ?? 'all') === 'all' ? 'bg-[#FEF9F1] text-[#013049] shadow-md' : 'bg-white/10 text-[#FEF9F1] hover:bg-white/20' }}">
                        <span>Semua Proker</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] {{ ($filter ?? 'all') === 'all' ? 'bg-[#013049]/10 text-[#013049]' : 'bg-white/15 text-[#FEF9F1]' }}">
                            {{ $totalCount ?? $prokers->total() }}
                        </span>
                    </a>
                    <a href="{{ route('frontpage.proker', ['filter' => 'open']) }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-extrabold transition {{ ($filter ?? 'all') === 'open' ? 'bg-[#910E19] text-[#FEF9F1] shadow-md' : 'bg-white/10 text-[#FEF9F1] hover:bg-white/20' }}">
                        <span>Sedang Buka Pendaftaran</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] {{ ($filter ?? 'all') === 'open' ? 'bg-white/20 text-[#FEF9F1]' : 'bg-emerald-300/25 text-emerald-200' }}">
                            {{ $openCount ?? 0 }}
                        </span>
                    </a>
                </div>

                @if ($prokers->isEmpty())
                    <div class="max-w-lg mx-auto rounded-3xl bg-white/10 border border-white/15 px-6 py-10 text-center text-[#FEF9F1]">
                        <p class="text-base sm:text-lg font-extrabold">Belum ada proker yang sedang membuka pendaftaran.</p>
                        <p class="text-xs sm:text-sm text-[#FEF9F1]/75 mt-2">Pantau terus halaman ini atau lihat seluruh program kerja aktif HIMATIF.</p>
                        @if (($filter ?? 'all') === 'open')
                            <a href="{{ route('frontpage.proker') }}"
                                class="inline-block mt-5 px-5 py-2.5 rounded-full bg-[#FEF9F1] text-[#013049] text-xs sm:text-sm font-extrabold">
                                Lihat Semua Proker
                            </a>
                        @endif
                    </div>
                @else
                <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4 md:gap-6">
                    @foreach ($prokers as $index => $proker)
                        @php
                            $divisionName = $proker->division?->short_name ?? $proker->division?->name ?? 'PSDM';
                            if ($proker->prokerUsers->isNotEmpty() && $proker->prokerUsers->first()?->prokerDivision) {
                                $divisionName = $proker->prokerUsers->first()->prokerDivision->name;
                            }

                            $nameLength = strlen($proker->name);
                            $fontClass = match (true) {
                                $nameLength <= 14 => 'text-sm sm:text-base md:text-3xl',
                                $nameLength <= 18 => 'text-sm sm:text-base md:text-2xl',
                                $nameLength <= 22 => 'text-xs sm:text-sm md:text-xl',
                                default => 'text-xs sm:text-sm md:text-lg',
                            };
                        @endphp

                        <a href="{{ route('frontpage.proker.show', $proker->slug) }}"
                            class="relative block group opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                            style="transition-delay: {{ $index * 100 }}ms"
                            data-animate>

                            <div class="overflow-hidden shadow-lg proker-card rounded-br-[3.5rem] md:rounded-br-[8rem] rounded-t-2xl md:rounded-t-3xl rounded-bl-2xl md:rounded-bl-3xl hover:shadow-2xl transition-all duration-300 h-[235px] sm:h-[260px] md:h-[420px] flex flex-col bg-[#910E19]">
                                <div class="absolute top-3 md:top-6 left-1/2 transform -translate-x-1/2 w-16 h-16 md:w-38 md:h-38 flex items-center justify-center">
                                    @if ($proker->logo)
                                        <img loading="lazy" decoding="async" src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                            class="w-14 h-14 md:w-32 md:h-32 object-cover rounded-lg border-2 border-white/20">
                                    @else
                                        <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                            alt="placeholder" class="w-14 h-14 md:w-32 md:h-32 object-contain">
                                    @endif
                                </div>

                                <div class="relative z-10 flex flex-col flex-1 p-3 md:p-6">
                                    <h3 class="mt-[4.5rem] sm:mt-20 md:mt-40 mb-1.5 md:mb-4 font-bold text-white {{ $fontClass }}"
                                        style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $proker->name }}
                                    </h3>

                                    <p class="flex-1 mb-2 md:mb-4 text-xs md:text-base leading-snug md:leading-relaxed text-white text-opacity-90 line-clamp-2 md:line-clamp-none">
                                        {{ Str::limit(strip_tags($proker->description), 85) }}
                                    </p>

                                    <div class="flex items-end justify-between mt-auto pr-5 md:pr-0">
                                        <span class="px-2.5 py-1 md:px-4 md:py-2 text-[11px] md:text-sm font-bold tracking-wide text-gray-900 bg-white rounded-full truncate max-w-full">
                                            {{ $divisionName }}
                                        </span>
                                    </div>

                                    @if ($proker->isEffectivelyRegistrationOpen())
                                        <div class="absolute top-2.5 right-2.5 md:top-6 md:right-6">
                                            <span class="inline-block px-2 py-0.5 md:px-3 md:py-1 text-[11px] md:text-xs font-semibold text-green-900 bg-green-200 rounded-full">
                                                Buka
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="absolute bottom-5 right-3 md:bottom-10 md:right-5 z-20 flex items-center justify-center w-9 h-9 md:w-16 md:h-16 transition-transform duration-300 bg-white rounded-full group-hover:scale-110 group-hover:-rotate-12 translate-x-1/3 translate-y-1/3">
                                <svg class="w-4 h-4 md:w-8 md:h-8 text-gray-900 transition-transform duration-300 group-hover:-translate-x-1 group-hover:-translate-y-1"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7M7 7H17M7 7V17" />
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>
                @endif

                <!-- Pagination Section -->
                @if ($prokers->lastPage() > 1)
                    <div class="pagination-section">
                        <div class="pagination-wrapper opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                            data-animate>
                            @if (! $prokers->onFirstPage())
                                <a href="{{ $prokers->url(1) }}" class="pagination-btn" aria-label="Halaman Pertama">«</a>
                                <a href="{{ $prokers->previousPageUrl() }}" class="pagination-btn" aria-label="Sebelumnya">‹</a>
                            @endif

                            <div class="page-info">
                                {{ $prokers->currentPage() }}/{{ $prokers->lastPage() }}
                            </div>

                            @if ($prokers->hasMorePages())
                                <a href="{{ $prokers->nextPageUrl() }}" class="pagination-btn" aria-label="Berikutnya">›</a>
                                @if ($prokers->lastPage() > 2)
                                    <a href="{{ $prokers->url($prokers->lastPage()) }}" class="pagination-btn" aria-label="Halaman Terakhir">»</a>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <div class="w-full h-full bg-[#FEF9F1] opacity-0 translate-y-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/horizontal-pattern.png') }}" alt="">
        </div>
    </main>

    @push('styles')
        <style>
            .proker-card { transition: all 0.3s ease; }
            .proker-card:hover { transform: translateY(-5px); }
            .pagination-section { text-align: center; padding: 60px 0 20px 0; background-color: #02314A; }
            .pagination-wrapper { display: flex; align-items: center; justify-content: center; gap: 8px; }
            .pagination-btn {
                background: #910E19;
                color: #FEF9F1;
                width: 40px;
                height: 40px;
                border-radius: 6px;
                font-size: 2.1rem;
                font-weight: 700;
                line-height: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                transition: all 0.3s ease;
            }
            .pagination-btn:hover { background: rgba(145, 14, 25, 0.8); color: #FEF9F1; }
            .page-info {
                color: #FEF9F1;
                font-weight: 700;
                font-size: 1rem;
                background: #910E19;
                height: 40px;
                min-width: 60px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 6px;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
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
            });
        </script>
    @endpush
</x-frontpage.layout>
