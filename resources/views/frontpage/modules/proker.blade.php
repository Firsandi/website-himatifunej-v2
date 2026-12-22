<x-frontpage.layout title="PROKER" page-class="proker">
    <main class="relative bg-white">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <!-- Hero Section -->
        <section class="bg-[#FEF9F1] relative px-4 py-16 overflow-hidden md:px-6 md:py-24">
            <div class="container relative z-10 mx-auto flex justify-center">
                <div class="flex flex-col items-center">
                    <div class="inline-block px-8 py-4 mb-6 text-white rounded-full bg-[#910E19] opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate>
                        <span class="proker-title text-xl md:text-6xl font-bold">PROGRAM KERJA</span>
                    </div>
                    <h1 class="mb-6 text-xl font-black text-gray-900 md:text-8xl opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200"
                        data-animate>
                        HIMATIF
                    </h1>
                    <p class="max-w-6xl text-lg leading-relaxed text-gray-600 text-center opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                        data-animate>
                        {{ $header['2-text2']['content'] ?? 'Program kerja HIMATIF merupakan sejumlah kegiatan dan inisiatif yang ditujukan untuk meningkatkan kualitas mahasiswa Teknologi Informasi.' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Program Kerja Section -->
        <section class="bg-[#02314A] px-4 py-16 md:px-6 rounded-t-[4rem]">
            <div class="container mx-auto">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($prokers as $index => $proker)
                        @php
                            $divisionName = $proker->division?->short_name ?? $proker->division?->name ?? 'PSDM';
                            if ($proker->prokerUsers->isNotEmpty() && $proker->prokerUsers->first()?->prokerDivision) {
                                $divisionName = $proker->prokerUsers->first()->prokerDivision->name;
                            }

                            $nameLength = strlen($proker->name);
                            $fontClass = match (true) {
                                $nameLength <= 14 => 'text-3xl',
                                $nameLength <= 18 => 'text-2xl',
                                $nameLength <= 22 => 'text-xl',
                                default => 'text-lg',
                            };
                        @endphp

                        <a href="{{ route('frontpage.proker.show', $proker->slug) }}"
                            class="relative block group opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                            style="transition-delay: {{ $index * 100 }}ms"
                            data-animate>

                            <div class="overflow-hidden shadow-lg proker-card rounded-br-[8rem] rounded-t-3xl rounded-bl-3xl hover:shadow-2xl transition-all duration-300 h-[420px] flex flex-col bg-[#910E19]">
                                <div class="absolute top-6 left-1/2 transform -translate-x-1/2 w-38 h-38 flex items-center justify-center">
                                    @if ($proker->logo)
                                        <img loading="lazy" decoding="async" src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                            class="w-32 h-32 object-cover rounded-lg border-2 border-white/20">
                                    @else
                                        <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                            alt="placeholder" class="w-32 h-32 object-contain">
                                    @endif
                                </div>

                                <div class="relative z-10 flex flex-col flex-1 p-6">
                                    <h3 class="mt-40 mb-4 font-bold text-white {{ $fontClass }}"
                                        style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $proker->name }}
                                    </h3>

                                    <p class="flex-1 mb-4 text-base leading-relaxed text-white text-opacity-90">
                                        {{ Str::limit(strip_tags($proker->description), 85) }}
                                    </p>

                                    <div class="flex items-end justify-between mt-auto">
                                        <span class="px-4 py-2 text-sm font-bold tracking-wide text-gray-900 bg-white rounded-full">
                                            {{ $divisionName }}
                                        </span>
                                    </div>

                                    @if ($proker->isEffectivelyRegistrationOpen())
                                        <div class="absolute top-6 right-6">
                                            <span class="inline-block px-3 py-1 text-xs font-semibold text-green-900 bg-green-200 rounded-full">
                                                Buka
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="absolute bottom-10 right-5 z-20 flex items-center justify-center w-16 h-16 transition-transform duration-300 bg-white rounded-full group-hover:scale-110 group-hover:-rotate-12 translate-x-1/3 translate-y-1/3">
                                <svg class="w-8 h-8 text-gray-900 transition-transform duration-300 group-hover:-translate-x-1 group-hover:-translate-y-1"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7M7 7H17M7 7V17" />
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>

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
