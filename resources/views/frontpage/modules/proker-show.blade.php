<x-frontpage.layout title="PROKER DETAIL" page-class="proker">
    @php
        $timelineActive = -1;
        $dokumentasiList = is_array($proker->dokumentasi) ? array_values($proker->dokumentasi) : [];
        $activeForm = $proker->activeRegistrationForm();
        $registrationUrl = $proker->effectiveRegistrationUrl();
    @endphp

    <main class="bg-[#02314A] relative">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <!-- Hero Section -->
        <section class="bg-[#FEF9F1] relative overflow-hidden text-white rounded-b-[2.5rem] sm:rounded-b-[6rem]">
            <div class="relative z-10 container px-4 pt-6 pb-10 mx-auto sm:py-16 md:px-6 md:py-24">
                <div class="mb-5 sm:mb-8 lg:ml-16 flex items-center gap-2 text-xs sm:text-sm font-bold text-[#013049]/75">
                    <a href="{{ route('frontpage.proker') }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-3.5 py-1.5 text-xs font-extrabold transition shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Kembali ke Proker</span>
                    </a>
                    <span class="text-[#013049]/35">/</span>
                    <span class="text-[#013049] font-extrabold truncate">{{ $proker->division?->short_name ?? $proker->division?->name ?? 'Program Kerja' }}</span>
                </div>
                <div class="flex flex-col items-center gap-8 sm:gap-12 lg:flex-row">
                    <div class="flex-1 text-center lg:text-left lg:ml-16">
                        <div class="inline-block mb-3 sm:mb-6 opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                            data-animate>
                            <span class="text-lg sm:text-2xl md:text-3xl text-red-700 font-bold">Program Kerja</span>
                        </div>

                        <div class="flex justify-center mb-5 sm:mb-8 lg:justify-start opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200"
                            data-animate>
                            <div class="flex items-center justify-center w-24 h-24 sm:w-32 sm:h-32 p-3 sm:p-4 bg-white shadow-lg rounded-2xl">
                                @if ($proker->logo)
                                    <img loading="lazy" decoding="async" src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }} Logo"
                                        class="object-contain w-full h-full">
                                @else
                                    <div class="flex items-center justify-center w-full h-full text-3xl sm:text-4xl text-gray-400">
                                        💼
                                    </div>
                                @endif
                            </div>
                        </div>

                        <h1 class="mb-4 sm:mb-6 text-2xl sm:text-4xl font-black text-gray-900 md:text-5xl lg:text-6xl leading-tight opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                            data-animate>
                            {{ $proker->name }}
                        </h1>

                        @if ($registrationUrl)
                            <a href="{{ $registrationUrl }}"
                                @if (! $activeForm) target="_blank" rel="noopener noreferrer" @endif
                                class="inline-flex items-center px-5 py-2.5 sm:px-6 sm:py-3 text-sm sm:text-base border rounded-full bg-red-700 opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-600 cursor-pointer hover:bg-red-800 focus:outline-none focus:ring-4 focus:ring-red-300"
                                data-animate>
                                <span class="font-semibold">
                                    {{ strtolower($proker->name) === 'ithings' ? 'Pesan Sekarang' : 'Daftar Sekarang' }}
                                </span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- Content Section -->
        <section class="py-10 sm:py-16 bg-[#02314A]">
            <div class="container px-4 mx-auto md:px-6">
                <div class="max-w-6xl mx-auto">
                    <div class="prose prose-sm sm:prose-lg max-w-6xl opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate>
                        <div class="space-y-4 sm:space-y-6 text-sm sm:text-base md:text-lg leading-relaxed text-white">
                            {!! app(\App\Services\HtmlSanitizer::class)->sanitize($proker->description) !!}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Timeline and Documentation Section -->
        <section class="pb-16 bg-[#02314A]">
            <div class="container px-4 mx-auto md:px-6">
                <div class="max-w-6xl mx-auto"
                    x-data="{ timelineOpen: true, galleryOpen: false, slide: 0, totalSlides: {{ count($dokumentasiList) }} }">

                    @if ($proker->is_timeline_open && ! empty($proker->timeline))
                        <div id="accordion-timeline" class="px-2">
                            <button type="button" @click="timelineOpen = !timelineOpen"
                                class="flex items-center justify-between w-full py-5 font-medium text-white border-b border-gray-200 gap-3">
                                <span class="text-base sm:text-lg font-semibold">Timeline</span>
                                <svg class="w-4 h-4 shrink-0 transition-transform duration-200"
                                    :class="{ 'rotate-180': timelineOpen }"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="2" d="M9 5 5 1 1 5" />
                                </svg>
                            </button>

                            <div x-show="timelineOpen" class="px-4">
                                <div class="py-5 border-b border-gray-200">
                                    <ol class="relative border-s border-gray-200">
                                        @foreach ($proker->timeline as $key => $timeline)
                                            @php
                                                $startTs = strtotime($timeline[1] ?? '');
                                                $endTs = strtotime($timeline[2] ?? '');
                                                $isUpcoming = $endTs && time() < $endTs;
                                                if ($isUpcoming && $timelineActive === -1) {
                                                    $timelineActive = $key;
                                                }
                                                $dotColor = ! $isUpcoming
                                                    ? 'bg-red-400'
                                                    : ($key === $timelineActive ? 'bg-green-600' : 'bg-yellow-400');
                                            @endphp
                                            <li class="mb-10 ms-4">
                                                <div class="absolute w-3 h-3 {{ $dotColor }} rounded-full mt-1.5 -start-1.5 border border-white"></div>
                                                <time class="mb-1 text-xs sm:text-sm font-normal leading-none text-gray-300">
                                                    @if ($startTs && $endTs)
                                                        @if (date('d-m-Y', $endTs) === date('d-m-Y', $startTs))
                                                            {{ tgl_indo(date('Y-m-d', $endTs)) }}
                                                        @else
                                                            {{ tgl_indo(date('Y-m-d', $startTs)) }} - {{ tgl_indo(date('Y-m-d', $endTs)) }}
                                                        @endif
                                                    @endif
                                                </time>
                                                <h3 class="text-sm sm:text-lg font-semibold text-white">{{ $timeline[0] ?? '' }}</h3>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($proker->is_dokumentasi_open && count($dokumentasiList) > 0)
                        <div class="px-2 mt-4">
                            <button type="button" @click="galleryOpen = !galleryOpen"
                                class="flex items-center justify-between w-full py-5 font-medium text-white border-b border-gray-200 gap-3">
                                <span class="text-base sm:text-lg font-semibold">Galeri</span>
                                <svg class="w-4 h-4 shrink-0 transition-transform duration-200"
                                    :class="{ 'rotate-180': galleryOpen }"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="2" d="M9 5 5 1 1 5" />
                                </svg>
                            </button>

                            <div x-show="galleryOpen" class="px-4 py-5 border-b border-gray-200">
                                <div class="relative w-full">
                                    <div class="relative h-56 overflow-hidden rounded-lg md:h-96 bg-black/20">
                                        @foreach ($dokumentasiList as $key => $dokumentasi)
                                            <div x-show="slide === {{ $key }}" class="h-full w-full flex items-center justify-center">
                                                <img loading="lazy" decoding="async" src="{{ asset('storage/' . $dokumentasi) }}"
                                                    alt="Dokumentasi {{ $key + 1 }}"
                                                    class="max-h-full max-w-full object-contain">
                                            </div>
                                        @endforeach
                                    </div>

                                    @if (count($dokumentasiList) > 1)
                                        <button type="button"
                                            @click="slide = (slide - 1 + totalSlides) % totalSlides"
                                            class="absolute top-1/2 left-4 -translate-y-1/2 z-30 inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/40 hover:bg-white/70 text-white">
                                            ‹
                                        </button>
                                        <button type="button"
                                            @click="slide = (slide + 1) % totalSlides"
                                            class="absolute top-1/2 right-4 -translate-y-1/2 z-30 inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/40 hover:bg-white/70 text-white">
                                            ›
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Social Media Links and Action Buttons -->
                    <div class="mt-12 space-y-8 opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate>
                        <div class="flex flex-wrap justify-center gap-4">
                            @if (! empty($proker->link_instagram))
                                <a target="_blank" rel="noopener noreferrer" href="{{ $proker->link_instagram }}"
                                    class="flex items-center space-x-3 px-6 py-3 border border-pink-500 text-pink-500 hover:bg-gradient-to-r hover:from-pink-500 hover:to-yellow-500 hover:text-white rounded-full transition-all duration-300 hover:scale-105">
                                    <span class="font-semibold">Instagram</span>
                                </a>
                            @endif

                            @if (! empty($proker->link_contact_person))
                                @php
                                    $rawCp = trim((string) $proker->link_contact_person);
                                    if (preg_match('/^https?:\/\/(wa\.me|api\.whatsapp\.com)\//i', $rawCp)) {
                                        $cpHref = $rawCp;
                                    } else {
                                        $normalizedWa = app(\App\Services\IthingsSettingsService::class)->normalizeWhatsapp($rawCp);
                                        $cpHref = $normalizedWa !== '' ? 'https://wa.me/' . $normalizedWa : null;
                                    }
                                @endphp
                                @if ($cpHref)
                                    <a target="_blank" rel="noopener noreferrer"
                                        href="{{ $cpHref }}"
                                        class="flex items-center space-x-3 px-6 py-3 border border-green-500 text-green-500 hover:bg-gradient-to-r hover:from-green-400 hover:to-green-600 hover:text-white rounded-full transition-all duration-300 hover:scale-105">
                                        <span class="font-semibold">Contact Person</span>
                                    </a>
                                @endif
                            @endif
                        </div>

                        <div class="flex flex-wrap justify-center gap-4">
                            @if (! empty($proker->link_storage_certificate))
                                <a target="_blank" rel="noopener noreferrer" href="{{ $proker->link_storage_certificate }}"
                                    class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-red-600 to-red-800 text-white font-semibold rounded-full hover:from-red-700 hover:to-red-900 transition-all duration-300 hover:scale-105 shadow-lg">
                                    Sertifikat
                                </a>
                            @endif

                            @if ($registrationUrl)
                                <a href="{{ $registrationUrl }}"
                                    @if (! $activeForm) target="_blank" rel="noopener noreferrer" @endif
                                    class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-red-600 to-red-800 text-white font-semibold rounded-full hover:from-red-700 hover:to-red-900 transition-all duration-300 hover:scale-105 shadow-lg">
                                    {{ strtolower($proker->name) === 'ithings' ? 'Pesan Sekarang' : 'Daftar Sekarang' }}
                                </a>
                            @endif

                            @if (! empty($proker->link_storage_document))
                                <a target="_blank" rel="noopener noreferrer" href="{{ $proker->link_storage_document }}"
                                    class="inline-flex items-center px-6 py-3 bg-white/10 text-white border border-white/30 font-semibold rounded-full hover:bg-white/20 transition-all duration-300">
                                    Dokumen
                                </a>
                            @endif

                            @if (! empty($proker->link_storage_pdd_documentation))
                                <a target="_blank" rel="noopener noreferrer" href="{{ $proker->link_storage_pdd_documentation }}"
                                    class="inline-flex items-center px-6 py-3 bg-white/10 text-white border border-white/30 font-semibold rounded-full hover:bg-white/20 transition-all duration-300">
                                    Dokumentasi
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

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
