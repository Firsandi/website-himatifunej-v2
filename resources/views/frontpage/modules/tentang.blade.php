<x-frontpage.layout title="TENTANG" page-class="about">
    <main class="relative bg-white">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="z-10 hidden transition-all duration-1000 ease-out -translate-x-8 opacity-0 header-decoration-left md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="z-10 hidden transition-all duration-1000 ease-out translate-x-8 opacity-0 header-decoration-right md:block"
            data-animate-right alt="">

        <!-- Tentang HIMATIF Section -->
        <section class="bg-[#FEF9F1] px-4 py-10 sm:py-24 md:py-32 lg:py-40 z-20">
            <div class="container mx-auto max-w-7xl">
                <div class="flex flex-col items-center gap-6 sm:gap-12 lg:gap-16 xl:flex-row">
                    <!-- Left Content -->
                    <div class="flex-1 w-full text-center xl:text-left">
                        <div class="inline-block px-5 py-2.5 sm:px-6 sm:py-4 lg:px-8 lg:py-4 mb-3 sm:mb-6 text-white rounded-full bg-[#910E19] opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                            data-animate>
                            <span
                                class="text-lg font-bold sm:text-2xl md:text-4xl lg:text-5xl xl:text-6xl">TENTANG</span>
                        </div>
                        <h1 class="mb-3 text-2xl font-black text-gray-900 transition-all duration-1000 ease-out delay-200 translate-y-8 opacity-0 sm:mb-6 sm:text-4xl md:text-6xl lg:text-7xl xl:text-8xl"
                            data-animate>
                            HIMATIF
                        </h1>
                        <p class="z-20 max-w-4xl mx-auto text-sm leading-relaxed text-justify transition-all duration-1000 ease-out translate-y-8 opacity-0 sm:text-base md:text-lg lg:text-xl xl:mx-0 delay-400"
                            data-animate>
                            {{ $header['2-text2']['content'] ?? 'HIMATIF (Himpunan Mahasiswa Teknologi Informasi) adalah Salah satu Organisasi Mahasiswa di Fakultas Ilmu Komputer Universitas Jember yang didirikan pada tanggal 6 Agustus 2017.' }}
                        </p>
                    </div>

                    <!-- Right Logo -->
                    <div class="flex items-center justify-center flex-1 transition-all duration-1000 ease-out translate-y-8 opacity-0 xl:justify-end delay-600"
                        data-animate>
                        <img loading="lazy" decoding="async" src="{{ asset('img/logo.png') }}" alt="HIMATIF Logo"
                            class="object-contain w-32 h-32 sm:w-40 sm:h-40 md:w-48 md:h-48 lg:w-64 lg:h-64 xl:w-80 xl:h-80">
                    </div>
                </div>
            </div>
        </section>

        <!-- Filosofi Logo Section -->
        <section class="relative bg-[#FEF9F1] px-4 py-16 md:px-6 overflow-hidden">
            <div class="container mx-auto max-w-7xl">
                <div class="flex justify-center mb-8 text-center sm:mb-12 md:mb-16 sm:justify-end">
                    <div class="inline-block px-4 py-3 sm:px-6 sm:py-4 lg:px-8 lg:py-4 text-white rounded-full bg-[#910E19] opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        data-animate-scroll>
                        <span class="text-lg font-bold sm:text-xl md:text-2xl lg:text-3xl xl:text-4xl">FILOSOFI LOGO</span>
                    </div>
                </div>

                <div class="grid items-start grid-cols-1 gap-8 transition-all duration-1000 ease-out delay-200 translate-y-8 opacity-0 lg:grid-cols-3 sm:gap-10 md:gap-12 lg:items-center"
                    data-animate-scroll>
                    <!-- Left Content -->
                    <div class="space-y-4 sm:space-y-6 md:space-y-8">
                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 left-4 sm:left-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2">Lambang Universitas Jember</h3>
                            <p class="text-sm leading-relaxed text-gray-700 sm:text-base">Menandakan kebanggaan HIMATIF sebagai bagian dari Program Studi Teknologi Informasi UNIVERSITAS JEMBER</p>
                        </div>

                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 left-4 sm:left-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2">Orang Mengelilingi Lambang UNEJ</h3>
                            <p class="text-sm leading-relaxed text-gray-700 sm:text-base">Melambangkan HIMATIF berada dalam naungan Universitas Jember dan merupakan bagian dari keluarga Universitas Jember</p>
                        </div>

                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 left-4 sm:left-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2">Lambang Orang yang Saling Merangkul</h3>
                            <p class="text-sm leading-relaxed text-gray-700 sm:text-base">Mengartikan rasa kekeluargaan, solidaritas yang tinggi, dan kebersamaan, berjumlah enam melambangkan tanggal terbentuknya HIMATIF yaitu tanggal 06</p>
                        </div>

                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 left-4 sm:left-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2">Warna Abu-Abu</h3>
                            <p class="text-sm leading-relaxed text-gray-700 sm:text-base">Bermakna kemantapan kejayaan dan kesejahteraan</p>
                        </div>
                    </div>

                    <!-- Logo in the Middle -->
                    <div class="flex items-center justify-center order-first mb-8 lg:order-none lg:mb-0">
                        <div class="relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-[#910E19] to-[#BFB4A0] rounded-full blur-2xl sm:blur-3xl opacity-20 scale-110"></div>
                            <div class="relative w-48 h-48 sm:w-64 sm:h-64 md:w-72 md:h-72 lg:w-80 lg:h-80 flex items-center justify-center bg-white rounded-full shadow-xl sm:shadow-2xl border-2 sm:border-4 border-[#910E19]">
                                <img loading="lazy" decoding="async" src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="object-contain w-32 h-32 sm:w-40 sm:h-40 md:w-48 md:h-48 lg:w-64 lg:h-64">
                            </div>
                        </div>
                    </div>

                    <!-- Right Content -->
                    <div class="space-y-4 sm:space-y-6 md:space-y-8">
                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 right-4 sm:right-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2 text-center sm:text-right">Warna Putih</h3>
                            <p class="text-sm leading-relaxed text-center text-gray-700 sm:text-base sm:text-right">Bermakna kesucian dan kejujuran</p>
                        </div>

                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 right-4 sm:right-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2 text-center sm:text-right">Segi Delapan</h3>
                            <p class="text-sm leading-relaxed text-center text-gray-700 sm:text-base sm:text-right">Melambangkan bulan terbentuknya HIMATIF yaitu bulan Agustus</p>
                        </div>

                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 right-4 sm:right-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2 text-center sm:text-right">Warna Abu-abu dan Putih</h3>
                            <p class="text-sm leading-relaxed text-center text-gray-700 sm:text-base sm:text-right">Melambangkan Fakultas Ilmu Komputer yang menaungi HIMATIF</p>
                        </div>

                        <div class="relative p-4 bg-white border-2 border-gray-200 shadow-lg sm:p-5 md:p-6 rounded-xl sm:rounded-2xl">
                            <div class="absolute -top-2 sm:-top-3 right-4 sm:right-6 w-4 h-4 sm:w-6 sm:h-6 bg-[#910E19] rounded-full"></div>
                            <h3 class="text-base sm:text-lg md:text-xl font-bold text-[#02314A] mb-2 sm:mb-3 pt-1 sm:pt-2 text-center sm:text-right">Garis Berwarna Kuning</h3>
                            <p class="text-sm leading-relaxed text-center text-gray-700 sm:text-base sm:text-right">Melambangkan sikap optimis dan selalu berpikiran positif</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Vision & Mission Section -->
        <section class="relative px-4 sm:px-6 md:px-8 bg-[#02314A] pt-16 sm:pt-24 md:pt-32 pb-16">
            <div class="absolute top-0 left-0 w-full overflow-hidden leading-none">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
                    <path fill="#FEF9F1" fill-opacity="1"
                        d="M0,256L80,213.3C160,171,320,85,480,48C640,11,800,21,960,74.7C1120,128,1280,224,1360,272L1440,320L1440,0L1360,0C1280,0,1120,0,960,0C800,0,640,0,480,0C320,0,160,0,80,0L0,0Z">
                    </path>
                </svg>
            </div>
            <div class="container pt-8 mx-auto sm:pt-12 md:pt-18">
                <div class="flex flex-col items-center gap-8 sm:gap-12 lg:gap-16 xl:flex-row">
                    <div class="flex justify-center pb-0 mb-0 transition-all duration-1000 ease-out translate-y-8 opacity-0 lg:w-1/3"
                        data-animate-scroll>
                        <div class="flex items-center justify-center w-48 h-48 text-gray-600 md:w-full md:h-full rounded-xl">
                            <img loading="lazy" decoding="async" src="{{ $homeBphPhotos['hero']['url'] ?? asset('img/hanif.png') }}" alt="{{ $homeBphPhotos['hero']['alt'] ?? 'Foto BPH HIMATIF' }}" class="person-image">
                        </div>
                    </div>

                    <div class="w-full space-y-6 transition-all duration-1000 ease-out delay-200 translate-y-8 opacity-0 sm:space-y-8 lg:w-2/3"
                        data-animate-scroll>
                        <!-- Vision -->
                        <div class="relative p-4 sm:p-6 md:p-8 bg-[#FEF9F1] border-2 sm:border-4 border-gray-600 rounded-2xl sm:rounded-3xl w-full sm:w-5/6 md:w-2/3 shadow-lg">
                            <div class="absolute -right-3 sm:-right-6 top-1/2 -translate-y-1/2 w-4 h-16 sm:w-8 sm:h-32 bg-[#BFB4A0] rounded-full"></div>
                            <div class="relative z-10">
                                <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold text-[#910E19] mb-3 sm:mb-4 md:mb-6">VISI</h2>
                                <p class="text-sm leading-relaxed text-justify text-gray-800 sm:text-base md:text-lg">
                                    Terwujudnya mahasiswa berkarakter serta menjadi media untuk mengembangkan potensi mahasiswa di bidang IPTEK yang didasari tanggung jawab dan sikap profesionalisme.
                                </p>
                            </div>
                        </div>

                        <!-- Mission -->
                        <div class="relative w-full p-4 border-2 border-gray-600 shadow-lg sm:p-6 md:p-8 bg-gradient-to-br from-gray-50 to-white sm:border-4 rounded-2xl sm:rounded-3xl">
                            <div class="absolute -top-2 sm:-top-4 left-1/2 -translate-x-1/2 w-16 sm:w-24 md:w-32 h-4 sm:h-6 md:h-8 bg-[#BFB4A0] rounded-full"></div>
                            <div class="relative z-10 pt-2 sm:pt-4">
                                <div class="flex justify-center sm:justify-end">
                                    <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold text-[#910E19] mb-3 sm:mb-4 md:mb-6">MISI</h2>
                                </div>
                                <div class="space-y-2 text-sm leading-relaxed text-gray-800 sm:space-y-3 md:space-y-4 sm:text-base md:text-lg">
                                    @if (! empty($visionMission['4-mission_text2']['content']))
                                        {!! app(\App\Services\HtmlSanitizer::class)->sanitize($visionMission['4-mission_text2']['content']) !!}
                                    @else
                                        <div class="flex items-start gap-3">
                                            <span class="font-semibold text-gray-700 mt-0.5">1.</span>
                                            <p class="flex-1 text-justify">Menyelenggarakan kegiatan yang bermanfaat untuk mengembangkan IPTEK.</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="font-semibold text-gray-700 mt-0.5">2.</span>
                                            <p class="flex-1 text-justify">Meningkatkan kualitas sumber daya manusia di bidang teknologi, kepemimpinan dan profesional.</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="font-semibold text-gray-700 mt-0.5">3.</span>
                                            <p class="flex-1 text-justify">Mempersiapkan Program Studi Teknologi Informasi di lingkungan masyarakat luas.</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="font-semibold text-gray-700 mt-0.5">4.</span>
                                            <p class="flex-1 text-justify">Memfasilitasi dan mengembangkan kerjasama antar dosen, mahasiswa, dan alumni dengan industri organisasi baik di dalam maupun di luar Program Studi Teknologi Informasi.</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="font-semibold text-gray-700 mt-0.5">5.</span>
                                            <p class="flex-1 text-justify">Melaksanakan setiap kegiatan dengan berlandaskan kepribadian yang penuh tanggung jawab, profesional dan berakhlak sebagai bentuk pengabdian kepada masyarakat Universitas maupun anggota HIMATIF.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full h-full bg-[#FEF9F1] hidden md:block">
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/horizontal-pattern.png') }}" alt="">
        </div>

        <!-- Struktur Kepengurusan Section -->
        <section class="px-4 py-12 sm:py-16 md:py-20 lg:py-24 bg-[#FEF9F1]">
            <div class="container mx-auto text-center">
                <div class="inline-block px-4 py-3 sm:px-6 sm:py-4 md:px-8 md:py-4 mb-4 sm:mb-6 text-white rounded-full bg-[#910E19] opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                    data-animate-scroll>
                    <span class="text-lg font-semibold sm:text-xl md:text-3xl lg:text-4xl xl:text-6xl">STRUKTUR KEPENGURUSAN</span>
                </div>

                <div class="w-full h-full max-w-4xl mx-auto my-8 transition-all duration-1000 ease-out delay-200 translate-y-8 opacity-0 sm:max-w-5xl sm:my-12 md:my-16"
                    data-animate-scroll>
                    <img loading="lazy" decoding="async" src="{{ asset('img/bagian/struktur-pengurus.png') }}" class="object-contain w-full h-full" alt="Struktur Kepengurusan HIMATIF">
                </div>

                <div class="p-4 mx-auto transition-all duration-1000 ease-out translate-y-8 opacity-0 max-w-7xl sm:p-6 md:p-8 lg:p-10 delay-400"
                    data-animate-scroll>
                    <div class="grid grid-cols-1 gap-4 sm:gap-6 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] opacity-0 -translate-x-8 transition-all duration-1000 ease-out" data-animate-left>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-1.png') }}" alt="BPH">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">BPH</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Badan Pengurus Harian</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] rounded-lg opacity-0 -translate-x-8 transition-all duration-1000 ease-out" data-animate-left>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-8.png') }}" alt="PSDM">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">PSDM</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Pengembangan Sumber Daya Mahasiswa</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] rounded-lg opacity-0 translate-x-8 transition-all duration-1000 ease-out" data-animate-right>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-7.png') }}" alt="MEDIATEK">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">MEDIATEK</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Media &amp; Teknologi</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] rounded-lg opacity-0 translate-x-8 transition-all duration-1000 ease-out" data-animate-right>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-3.png') }}" alt="MEDFO">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">MEDFO</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Media &amp; Informasi</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] rounded-lg opacity-0 translate-x-8 transition-all duration-1000 ease-out" data-animate-right>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-2.png') }}" alt="PEMTEK">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">PEMTEK</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Pengembangan Minat &amp; Teknologi</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] opacity-0 -translate-x-8 transition-all duration-1000 ease-out" data-animate-left>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-9.png') }}" alt="LITBANG">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">LITBANG</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Penelitian dan Pengembangan</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] opacity-0 -translate-x-8 transition-all duration-1000 ease-out" data-animate-left>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-4.png') }}" alt="HUMAS">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">HUMAS</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Hubungan Masyarakat</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] rounded-lg opacity-0 translate-x-8 transition-all duration-1000 ease-out" data-animate-right>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-5.png') }}" alt="HUBLU">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">HUBLU</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Hubungan Luar</small>
                            </div>
                        </div>

                        <div class="flex items-center p-3 sm:p-4 font-semibold text-left text-[#02314A] rounded-lg opacity-0 translate-x-8 transition-all duration-1000 ease-out" data-animate-right>
                            <img loading="lazy" decoding="async" class="object-contain w-8 h-8 mr-3 sm:mr-4 sm:w-10 sm:h-10 md:w-12 md:h-12" src="{{ asset('img/bagian/logo-divisi/lodiv-6.png') }}" alt="MEDSOS">
                            <div class="flex flex-col items-start">
                                <h3 class="text-sm font-bold text-left sm:text-base md:text-lg">MEDSOS</h3>
                                <small class="text-xs font-normal leading-tight text-left text-gray-600 sm:text-sm line-clamp-2">Media Sosial</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @push('styles')
        <style>
            .person-image {
                width: 100%;
                height: 100%;
                object-position: center top;
                object-fit: cover;
                transform: scale(2.5) translateY(-15px);
            }

            @media (min-width: 640px) {
                .person-image { transform: scale(1); }
            }

            @media (min-width: 768px) {
                .person-image { transform: scale(1) translateY(40px); }
            }

            @media (min-width: 1024px) {
                .person-image { transform: scale(1.4) translateY(-107px); }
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
