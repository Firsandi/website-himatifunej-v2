<x-frontpage.layout title="BERANDA" page-class="homepage">
    <x-slot:splash>
        <x-frontpage.splash-screen />
    </x-slot:splash>

    <style>
        html,
        body {
            background-color: #FEF9F1 !important;
            background: #FEF9F1 !important;
        }
    </style>

    {{-- Preload gambar utama beranda --}}
    <link rel="preload" as="image" href="{{ asset('img/logo1.png') }}">
    <link rel="preload" as="image" href="{{ asset('img/logo2.png') }}">
    <link rel="preload" as="image" href="{{ asset('img/logo3.png') }}">
    <link rel="preload" as="image" href="{{ asset('img/logo4.png') }}">
    <link rel="preload" as="image" href="{{ asset('img/logo5.png') }}">
    <link rel="preload" as="image" href="{{ asset('img/ulul.png') }}">

    {{-- HERO SECTION --}}
    <section class="hero-section" style="background-color: #FEF9F1 !important;">
        <div class="decorative-side left-side opacity-0 -translate-x-8 transition-all duration-1000 ease-out"
            data-animate-left>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/1.png') }}" alt="decorative left">
        </div>

        <div class="hero-container">
            <div class="left-content opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="hero-badge">
                    <span class="badge-text font-black">HIMPUNAN MAHASISWA</span>
                </div>
                <h1 class="hero-title">TEKNOLOGI INFORMASI</h1>
                <div class="description-text">
                    <p>
                        HIMATIF (Himpunan Mahasiswa Teknologi Informasi) adalah<br>
                        Salah satu Organisasi Mahasiswa di Fakultas Ilmu Komputer<br>
                        Universitas Jember. Terbentuknya HIMATIF dirintis oleh 7 Orang<br>
                        Mahasiswa Teknologi Informasi pada tanggal 6 Agustus 2017.
                    </p>
                </div>
            </div>

            <div class="right-content opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-300" data-animate>
                <div class="person-wrapper">
                    <img loading="lazy" decoding="async" src="{{ $homeBphPhotos['hero']['url'] ?? asset('img/bagian/hanif.png') }}" alt="{{ $homeBphPhotos['hero']['alt'] ?? 'Foto BPH HIMATIF' }}" class="person-image">
                </div>
            </div>
        </div>
    </section>

    {{-- APA YANG KAMI LAKUKAN --}}
    <section class="apa-kami-lakukan relative py-20" style="background: linear-gradient(to bottom, #FEF9F1, #013049);">
        <div class="decorative-side right-side-apa opacity-0 translate-x-8 transition-all duration-1000 ease-out"
            data-animate-right>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/5.png') }}" alt="decorative right">
        </div>

        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center px-6 md:px-12">
            <div class="w-full md:w-2/3 order-2 md:order-2">
                <h2 class="title font-black opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                    APA YANG KAMI LAKUKAN.
                </h2>
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="bg-[#910E19] text-white px-6 py-6 rounded-[30px] shadow-lg relative opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-300"
                        data-animate>
                        <h3 class="font-black text-lg mb-3">Menyusun Proker</h3>
                        <p class="text-sm leading-relaxed">Program kerja dibuat dan dikelola oleh masing-masing divisi di
                            HIMATIF sesuai ruang lingkup masing-masing</p>
                        <span
                            class="absolute -top-3 -right-3 bg-[#5C0B11] text-white w-10 h-10 flex items-center justify-center rounded-full shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="7" y1="17" x2="17" y2="7"></line>
                                <polyline points="7 7 17 7 17 17"></polyline>
                            </svg>
                        </span>
                    </div>

                    <div class="bg-[#910E19] text-white px-6 py-6 rounded-[30px] shadow-lg relative opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-500"
                        data-animate>
                        <h3 class="font-black text-lg mb-3">Melaksanakan Proker</h3>
                        <p class="text-sm leading-relaxed">Program kerja yang telah dirancang, dilaksanakan dan diikuti oleh
                            seluruh elemen di HIMATIF</p>
                        <span
                            class="absolute -top-3 -right-3 bg-[#5C0B11] text-white w-10 h-10 flex items-center justify-center rounded-full shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="7" y1="17" x2="17" y2="7"></line>
                                <polyline points="7 7 17 7 17 17"></polyline>
                            </svg>
                        </span>
                    </div>

                    <div class="bg-[#910E19] text-white px-6 py-6 rounded-[30px] shadow-lg relative opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-700"
                        data-animate>
                        <h3 class="font-black text-lg mb-3">Meningkatkan Kualitas Sumber Daya Mahasiswa</h3>
                        <p class="text-sm leading-relaxed">Output yang diharapkan pada setiap proker yaitu meningkatnya
                            kualitas Sumber Daya Mahasiswa HIMATIF</p>
                        <span
                            class="absolute -top-3 -right-3 bg-[#5C0B11] text-white w-10 h-10 flex items-center justify-center rounded-full shadow-md">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="7" y1="17" x2="17" y2="7"></line>
                                <polyline points="7 7 17 7 17 17"></polyline>
                            </svg>
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex justify-center md:justify-start mb-10 md:mb-0 relative opacity-0 translate-y-8 transition-all duration-1000 ease-out order-1 md:order-1"
                data-animate>
                <img loading="lazy" decoding="async" src="{{ $homeBphPhotos['activities']['url'] ?? asset('img/bagian/karin.png') }}" alt="{{ $homeBphPhotos['activities']['alt'] ?? 'Foto BPH HIMATIF' }}"
                    class="adinadunadan-image z-10 relative" />
            </div>
        </div>
    </section>

    {{-- VISI MISI --}}
    <section class="visi-misi-section">
        <div class="decorative-side visi-misi-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out"
            data-animate-left>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/6.png') }}" alt="decorative left visi misi">
        </div>
        <div class="container">
            <h2 class="title font-black opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                VISI DAN MISI
            </h2>
            <div class="content">
                <div class="box visi opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
                    <h3>VISI</h3>
                    <p>Terwujudnya mahasiswa berkarakter serta menjadi media untuk mengembangkan potensi mahasiswa di bidang
                        IPTEK yang didasari tanggung jawab dan sikap profesionalisme.</p>
                </div>
                <div class="box misi opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400" data-animate>
                    <h3>MISI</h3>
                    <ol style="counter-reset: item; padding-left: 0;">
                        <li style="display: block; margin-bottom: 0.5em; padding-left: 2em; position: relative;">
                            <span style="position: absolute; left: 0; top: 0; font-weight: bold; color: #910E19;">1.</span>
                            Mengadakan kegiatan yang bertujuan untuk mengembangkan IPTEK.
                        </li>
                        <li style="display: block; margin-bottom: 0.5em; padding-left: 2em; position: relative;">
                            <span style="position: absolute; left: 0; top: 0; font-weight: bold; color: #910E19;">2.</span>
                            Meningkatkan kualitas sumber daya manusia di bidang akademis, kewirausahaan, dan keprofesian.
                        </li>
                        <li style="display: block; margin-bottom: 0.5em; padding-left: 2em; position: relative;">
                            <span style="position: absolute; left: 0; top: 0; font-weight: bold; color: #910E19;">3.</span>
                            Memperkenalkan Program Studi Teknologi Informasi di lingkungan masyarakat luas.
                        </li>
                        <li style="display: block; margin-bottom: 0.5em; padding-left: 2em; position: relative;">
                            <span style="position: absolute; left: 0; top: 0; font-weight: bold; color: #910E19;">4.</span>
                            Menjalin hubungan dan kerjasama atas dasar kekeluargaan dengan organisasi di dalam atau di luar
                            Program Studi Teknologi Informasi.
                        </li>
                        <li style="display: block; margin-bottom: 0.5em; padding-left: 2em; position: relative;">
                            <span style="position: absolute; left: 0; top: 0; font-weight: bold; color: #910E19;">5.</span>
                            Melaksanakan setiap kegiatan dengan berlandaskan disiplin dan penuh tanggung jawab.
                        </li>
                        <li style="display: block; margin-bottom: 0.5em; padding-left: 2em; position: relative;">
                            <span style="position: absolute; left: 0; top: 0; font-weight: bold; color: #910E19;">6.</span>
                            Mempererat tali persaudaraan antar mahasiswa khususnya anggota HIMATIF.
                        </li>
                    </ol>
                </div>
                <div class="photo opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-600" data-animate>
                    <img loading="lazy" decoding="async" src="{{ $homeBphPhotos['vision_mission']['url'] ?? asset('img/bagian/arifa.png') }}" alt="{{ $homeBphPhotos['vision_mission']['alt'] ?? 'Foto Pengurus HIMATIF' }}" />
                </div>
            </div>
        </div>
    </section>

    {{-- DIVISI --}}
    <section class="divisi-section">
        <div class="container">
            <h2 class="title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>DIVISI</h2>
            <div class="divisi-list">
                @forelse ($divisions as $index => $division)
                    <div class="divisi-item opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        style="transition-delay: {{ 200 + ($index * 100) }}ms" data-animate>
                        <div class="logo-wrapper">
                            <img loading="lazy" decoding="async" src="{{ asset('img/logo' . ($index + 1) . '.png') }}"
                                alt="{{ $division->short_name ?? $division->name }}">
                        </div>
                        <strong>{{ $division->short_name ?? strtoupper($division->name) }}</strong>
                        <p>{{ $division->name }}</p>
                    </div>
                @empty
                    <div class="divisi-item">
                        <div class="logo-wrapper"><img loading="lazy" decoding="async" src="{{ asset('img/logo1.png') }}" alt="BPH"></div>
                        <strong>BPH</strong>
                        <p>Badan Pengurus Harian</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- PROGRAM KERJA --}}
    <section id="proker-section">
        <div class="decorative-side proker-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out"
            data-animate-left>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/7.png') }}" alt="decorative left program kerja">
        </div>
        <div class="container">
            <h2 class="section-title font-black opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                data-animate>PROGRAM KERJA</h2>

            <div class="navigation-wrapper opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200"
                data-animate>
                <button type="button" class="swiper-button-prev proker-prev">
                    <span class="nav-button-inner">
                        <svg class="nav-arrow" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 1 1 5l4 4" />
                        </svg>
                    </span>
                </button>
                <button type="button" class="swiper-button-next proker-next">
                    <span class="nav-button-inner">
                        <svg class="nav-arrow" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 9 4-4-4-4" />
                        </svg>
                    </span>
                </button>
            </div>

            <div class="swiper proker-swiper opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                data-animate>
                <div class="swiper-wrapper">
                    @foreach ($prokers as $proker)
                        <div class="swiper-slide">
                            <div class="proker-card">
                                <div class="card-img">
                                    @if ($proker->logo)
                                        <img loading="lazy" decoding="async" src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}">
                                    @else
                                        <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                            alt="placeholder">
                                    @endif
                                </div>
                                <div class="card-content">
                                    <h3>{{ $proker->name }}</h3>
                                    <p>{{ Str::limit(strip_tags($proker->description), 60) }}</p>
                                </div>
                                <a href="{{ route('frontpage.proker.show', $proker->slug) }}" class="card-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                        stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <line x1="7" y1="17" x2="17" y2="7"></line>
                                        <polyline points="7 7 17 7 17 17"></polyline>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="swiper-pagination proker-pagination"></div>
            </div>
        </div>
    </section>

    {{-- REVIEW ALUMNI --}}
    <section id="alumni-section">
        <div class="decorative-side alumni-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out"
            data-animate-left>
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/8.png') }}" alt="decorative left alumni">
        </div>
        <div class="container">
            <h2 class="section-title font-black opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                data-animate>APA KATA ALUMNI KITA?</h2>

            <div class="navigation-wrapper opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200"
                data-animate>
                <button type="button" class="swiper-button-prev alumni-prev">
                    <span class="nav-button-inner">
                        <svg class="nav-arrow" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 1 1 5l4 4" />
                        </svg>
                    </span>
                </button>
                <button type="button" class="swiper-button-next alumni-next">
                    <span class="nav-button-inner">
                        <svg class="nav-arrow" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 9 4-4-4-4" />
                        </svg>
                    </span>
                </button>
            </div>

            <div class="swiper alumni-swiper opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                data-animate>
                <div class="swiper-wrapper">
                    @foreach ($reviews as $review)
                        <div class="swiper-slide">
                            <div class="alumni-card">
                                <div class="alumni-card-inner">
                                    <div class="alumni-card-front">
                                        <div class="alumni-image-content">
                                            <div class="alumni-card-image">
                                                @if ($review->photo)
                                                    <img loading="lazy" decoding="async" src="{{ asset('storage/' . $review->photo) }}"
                                                        alt="{{ $review->name }}" class="alumni-img">
                                                @else
                                                    <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/profile-placeholder.svg') }}"
                                                        alt="placeholder" class="alumni-img">
                                                @endif
                                            </div>
                                        </div>
                                        <div class="alumni-card-content">
                                            <h3 class="alumni-name">{{ $review->name }}</h3>
                                            @php
                                                $motivationLength = strlen($review->motivation);
                                                $lengthClass = 'short';
                                                if ($motivationLength > 200) {
                                                    $lengthClass = 'extra-long';
                                                } elseif ($motivationLength > 150) {
                                                    $lengthClass = 'long';
                                                } elseif ($motivationLength > 100) {
                                                    $lengthClass = 'medium';
                                                }
                                            @endphp
                                            <p class="alumni-motivation" data-length="{{ $lengthClass }}">
                                                {{ $review->motivation }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="alumni-card-back">
                                        <h4>Pengalaman Kerja</h4>
                                        <p class="alumni-workplace">({{ $review->tempat_kerja }})</p>
                                        <p class="alumni-experience">{{ $review->experience }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="swiper-pagination alumni-pagination"></div>
            </div>
        </div>
    </section>

    @push('styles')
        <style>
            body {
                background-color: #FEF9F1 !important;
            }

            .hero-section {
                background-color: #FEF9F1 !important;
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 80px 0;
                position: relative;
            }

            html {
                background-color: #FEF9F1;
            }

            #alumni-section,
            #proker-section,
            .visi-misi-section,
            .apa-kami-lakukan {
                position: relative;
            }

            .decorative-side.alumni-left,
            .decorative-side.proker-left,
            .visi-misi-section .visi-misi-left {
                position: absolute;
                top: 100px;
                left: 0;
                width: 35px;
                height: 100%;
                display: flex;
                align-items: flex-start;
                justify-content: center;
                z-index: 1;
                pointer-events: none;
            }

            .decorative-side.alumni-left img,
            .decorative-side.proker-left img,
            .visi-misi-section .visi-misi-left img {
                width: 35px;
                height: 100%;
                object-fit: cover;
            }

            .decorative-side {
                position: absolute;
                top: 0;
                width: 35px;
                height: calc(100% + 100px);
                display: flex;
                align-items: flex-start;
                justify-content: center;
                z-index: 1000;
                pointer-events: none;
                margin-top: -100px;
            }

            .decorative-side.left-side {
                left: 0;
            }

            .decorative-side img {
                width: 35px;
                height: 100%;
                object-fit: cover;
            }

            .decorative-side.right-side-apa {
                position: absolute;
                top: 120px;
                right: 0;
                width: 35px;
                height: 100%;
                display: flex;
                align-items: flex-start;
                justify-content: center;
                z-index: 1;
                pointer-events: none;
            }

            .decorative-side.right-side-apa img {
                width: 35px;
                height: 100%;
                object-fit: cover;
                transform: scaleX(-1);
            }

            .apa-kami-lakukan .title,
            .visi-misi-section .title,
            .divisi-section .title {
                background: #910E19;
                padding: 12px 35px;
                border-radius: 50px;
                font-size: 22px;
                font-weight: bold;
                color: #fff;
                margin-bottom: 40px;
                display: inline-block;
            }

            .hero-container {
                display: flex;
                align-items: center;
                max-width: 1300px;
                margin: 0 auto;
                padding: 0 60px;
                width: 100%;
            }

            .left-content {
                flex: 0 0 60%;
                padding-right: 60px;
            }

            .right-content {
                flex: 0 0 40%;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .hero-badge {
                margin-bottom: 30px;
                margin-left: 55px;
            }

            .badge-text {
                background: #910E19;
                color: #FEF9F1;
                padding: 20px 40px;
                border-radius: 60px;
                font-weight: 900;
                font-size: 32px;
                letter-spacing: 1px;
                display: inline-block;
            }

            .hero-title {
                font-size: 3rem;
                font-weight: 900;
                color: #1a1a1a;
                margin: 0 0 40px 50px;
                letter-spacing: -1px;
                text-align: left;
            }

            .description-text {
                max-width: 600px;
                margin: 0 0 0 8px;
                text-align: center;
            }

            .person-wrapper {
                width: 100%;
                display: flex;
                justify-content: center;
                align-items: flex-end;
            }

            .person-image {
                width: auto;
                max-width: 100%;
                height: auto;
                max-height: 520px;
                object-fit: contain;
                object-position: bottom center;
                border-radius: 12px;
                margin-top: -20px;
                mask: linear-gradient(to bottom, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 1) 50%, rgba(0, 0, 0, 0.7) 75%, rgba(0, 0, 0, 0.3) 90%, rgba(0, 0, 0, 0) 100%);
                -webkit-mask: linear-gradient(to bottom, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 1) 50%, rgba(0, 0, 0, 0.7) 75%, rgba(0, 0, 0, 0.3) 90%, rgba(0, 0, 0, 0) 100%);
            }

            .visi-misi-section {
                background: #013049;
                padding: 40px 20px;
                color: #fff;
            }

            .visi-misi-section .container {
                max-width: 1200px;
                margin: auto;
            }

            .visi-misi-section .content {
                display: grid;
                grid-template-columns: 1fr 1fr auto;
                gap: 20px;
                align-items: start;
            }

            .visi-misi-section .box {
                background: #FFFAF2;
                color: #000;
                padding: 20px;
                border-radius: 12px 12px 12px 0;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            }

            .visi-misi-section .box.visi {
                border-left: 6px solid #910E19;
            }

            .visi-misi-section .box.misi {
                border-left: 6px solid #910E19;
                border-right: 6px solid #013049;
            }

            .visi-misi-section .photo img {
                width: auto;
                max-width: 420px;
                height: auto;
                max-height: 480px;
                object-fit: contain;
                border-radius: 12px;
                transform: translateX(0);
                margin-left: 0;
                margin-top: -60px;
                mask: linear-gradient(to bottom, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 1) 50%, rgba(0, 0, 0, 0.7) 75%, rgba(0, 0, 0, 0.3) 90%, rgba(0, 0, 0, 0) 100%);
                -webkit-mask: linear-gradient(to bottom, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 1) 50%, rgba(0, 0, 0, 0.7) 75%, rgba(0, 0, 0, 0.3) 90%, rgba(0, 0, 0, 0) 100%);
            }

            .adinadunadan-image {
                width: auto !important;
                max-width: 100% !important;
                height: auto !important;
                max-height: 480px !important;
                object-fit: contain !important;
                border-radius: 12px 12px 0 0 !important;
                margin-left: 0 !important;
                margin-bottom: -40px !important;
                mask: linear-gradient(to bottom, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 1) 40%, rgba(0, 0, 0, 0.6) 65%, rgba(0, 0, 0, 0.3) 80%, rgba(0, 0, 0, 0.1) 90%, rgba(0, 0, 0, 0) 100%) !important;
                -webkit-mask: linear-gradient(to bottom, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 1) 40%, rgba(0, 0, 0, 0.6) 65%, rgba(0, 0, 0, 0.3) 80%, rgba(0, 0, 0, 0.1) 90%, rgba(0, 0, 0, 0) 100%) !important;
            }

            .divisi-section {
                background: linear-gradient(to bottom, #013049 0%, #FEF9F1 100%);
                padding: 60px 20px;
                text-align: center;
            }

            .divisi-section .divisi-list {
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                gap: 30px;
                justify-items: center;
            }

            .divisi-section .divisi-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .divisi-section .logo-wrapper {
                width: 120px;
                height: 120px;
                display: flex;
                justify-content: center;
                align-items: center;
                margin-bottom: 12px;
            }

            .divisi-section .logo-wrapper img {
                max-width: 100%;
                max-height: 100%;
                object-fit: contain;
            }

            .divisi-section .divisi-item strong {
                font-weight: bold;
                font-size: 15px;
                color: #013049;
                margin-bottom: 4px;
            }

            .divisi-section .divisi-item p {
                color: #013049;
                font-size: 13px;
                margin: 0;
            }

            #proker-section {
                background: linear-gradient(to bottom, #FEF9F1, #013049);
                padding: 60px 20px;
                overflow: hidden;
            }

            .container {
                max-width: 1200px;
                margin: 0 auto;
            }

            .section-title {
                display: inline-block;
                background: #9b0d18;
                color: #fff;
                font-size: 28px;
                font-weight: bold;
                padding: 10px 30px;
                border-radius: 50px;
                margin-bottom: 20px;
            }

            .navigation-wrapper {
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
                margin-bottom: 30px;
                padding: 0 20px;
            }

            .proker-swiper,
            .alumni-swiper {
                padding-bottom: 50px;
            }

            .swiper-button-prev,
            .swiper-button-next {
                position: static !important;
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                background: none !important;
                color: #fff !important;
                cursor: pointer;
                border: none;
                outline: none;
            }

            .swiper-button-prev::after,
            .swiper-button-next::after {
                display: none !important;
            }

            .nav-button-inner {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
                transition: all 0.3s ease;
            }

            .nav-button-inner:hover {
                opacity: 0.7;
            }

            .nav-arrow {
                width: 60%;
                height: auto;
                color: #fff;
            }

            .swiper-pagination-bullet {
                background: rgba(255, 255, 255, 0.5) !important;
            }

            .swiper-pagination-bullet-active {
                background: #9b0d18 !important;
            }

            .proker-card {
                flex: 0 0 250px;
                background: #9b0d18;
                border-radius: 20px;
                color: #fff;
                position: relative;
                overflow: hidden;
                padding-bottom: 40px;
                clip-path: path('M 0 0 L 250 0 L 250 calc(100% - 40px) Q 250 100% calc(100% - 40px) 100% L 0 100% Z');
            }

            .card-img {
                background: #FFFFFF;
                height: 220px;
                padding: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 20px 20px 0 0;
                overflow: hidden;
                position: relative;
            }

            .card-img img {
                width: 100%;
                height: 100%;
                object-fit: contain;
                object-position: center;
                display: block;
            }

            .card-content {
                padding: 15px;
            }

            .card-content h3 {
                font-size: 16px;
                font-weight: bold;
                margin-bottom: 8px;
            }

            .card-content p {
                font-size: 14px;
                line-height: 1.4;
            }

            .card-icon {
                position: absolute;
                bottom: 10px;
                right: 10px;
                background: #fff;
                color: #013049;
                font-size: 18px;
                border-radius: 50%;
                width: 32px;
                height: 32px;
                display: flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
            }

            #alumni-section {
                background: #013049;
                padding: 60px 20px;
                overflow: hidden;
            }

            .alumni-card {
                flex: 0 0 250px;
                height: 300px;
                perspective: 1000px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .alumni-card-inner {
                position: relative;
                width: 100%;
                height: 100%;
                transition: transform 0.6s;
                transform-style: preserve-3d;
                cursor: pointer;
            }

            .alumni-card-front,
            .alumni-card-back {
                position: absolute;
                width: 100%;
                height: 100%;
                backface-visibility: hidden;
                border-radius: 20px;
                clip-path: path('M 0 0 L 250 0 L 250 calc(100% - 40px) Q 250 100% calc(100% - 40px) 100% L 0 100% Z');
            }

            .alumni-card-front {
                background: #9b0d18;
                color: #fff;
                display: flex;
                flex-direction: column;
                align-items: center;
                overflow: hidden;
            }

            .alumni-card-back {
                background: #9b0d18;
                color: #fff;
                transform: rotateY(180deg);
                padding: 20px;
                display: flex;
                flex-direction: column;
            }

            .alumni-card:hover .alumni-card-inner {
                transform: rotateY(180deg);
            }

            .alumni-image-content {
                padding: 25px 20px 10px;
                text-align: center;
            }

            .alumni-card-image {
                width: 120px;
                height: 120px;
                border-radius: 50%;
                background-color: #f3f2eb;
                padding: 5px;
                border: 3px solid #fff;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto;
                overflow: hidden;
            }

            .alumni-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                border-radius: 50%;
            }

            .alumni-card-content {
                background-color: #f3f2eb;
                color: #000;
                padding: 8px 20px 20px 20px;
                text-align: center;
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
                border-radius: 20px 20px 0 0;
                margin-top: 10px;
                width: 85%;
                min-height: 120px;
                max-height: calc(100% - 100px);
                overflow: hidden;
            }

            .alumni-name {
                font-size: 16px;
                font-weight: bold;
                margin-bottom: 4px;
                color: #000;
            }

            .alumni-motivation {
                font-size: clamp(10px, 2vw, 13px);
                line-height: 1.4;
                color: #000;
                text-align: center;
                word-wrap: break-word;
                overflow-wrap: break-word;
                hyphens: auto;
                flex: 1;
                display: -webkit-box;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .alumni-motivation[data-length="short"] { font-size: 13px; -webkit-line-clamp: unset; }
            .alumni-motivation[data-length="medium"] { font-size: 12px; -webkit-line-clamp: 6; }
            .alumni-motivation[data-length="long"] { font-size: 11px; -webkit-line-clamp: 8; }
            .alumni-motivation[data-length="extra-long"] { font-size: 10px; -webkit-line-clamp: 10; }

            .alumni-card-back h4 {
                font-size: 16px;
                font-weight: bold;
                margin-bottom: 10px;
                color: #fff;
            }

            .alumni-workplace {
                font-size: 14px;
                margin-bottom: 15px;
                color: #fff;
                opacity: 0.9;
            }

            .alumni-experience {
                font-size: 14px;
                line-height: 1.5;
                text-align: justify;
                color: #fff;
                overflow: hidden;
                display: -webkit-box;
                -webkit-line-clamp: 10;
                -webkit-box-orient: vertical;
                text-overflow: ellipsis;
            }

            @media(max-width:1200px) {
                .hero-container { padding: 0 40px; }
                .hero-title { font-size: 2.8rem; }
                .person-image { max-height: 440px; }
                .visi-misi-section .content { grid-template-columns: 1fr 1fr; text-align: center; }
            }

            @media(max-width:992px) {
                .hero-container { flex-direction: column; text-align: center; padding: 0 30px; }
                .left-content { flex: none; padding-right: 0; margin-bottom: 50px; order: 2; }
                .right-content { flex: none; order: 1; margin-bottom: 30px; }
                .hero-badge { margin-left: 0; text-align: center; }
                .hero-title { font-size: 2.5rem; margin: 0 0 20px 0; white-space: normal; text-align: center; }
                .description-text { margin: 0 auto; }
                .description-text br { display: none; }
                .divisi-section .divisi-list { grid-template-columns: repeat(3, 1fr); }
                .visi-misi-section .content { grid-template-columns: 1fr; gap: 20px; }
                .visi-misi-section .photo { order: -1; text-align: center; margin-bottom: 20px; }
                .visi-misi-section .photo img { transform: none; margin: 0 auto; }
            }

            @media(max-width:768px) {
                .apa-kami-lakukan,
                .visi-misi-section,
                .divisi-section,
                #proker-section,
                #alumni-section {
                    margin-top: -2px;
                    border: 0 !important;
                }

                .hero-section { padding: 36px 0 44px; }
                .hero-container { padding: 0 16px; align-items: center; }
                .left-content { width: 100%; padding-right: 0; margin-bottom: 0; }
                .right-content { width: 100%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px auto; }
                .person-wrapper { width: 100%; display: flex; justify-content: center; align-items: center; }
                .hero-title { font-size: var(--fp-m-hero-title, 1.5rem); line-height: 1.25; margin: 0 auto 16px auto; }
                .person-image { width: auto; max-width: 100%; max-height: 340px; margin: 0 auto; display: block; }
                .badge-text { font-size: var(--fp-m-pill-title, 1.125rem); padding: 10px 24px; }
                .description-text p { font-size: var(--fp-m-body, 0.875rem); line-height: 1.65; }

                .apa-kami-lakukan .title,
                .visi-misi-section .title,
                .divisi-section .title,
                .section-title {
                    font-size: var(--fp-m-pill-title, 1.125rem) !important;
                    padding: 9px 22px !important;
                    margin-bottom: 18px !important;
                }

                .apa-kami-lakukan h2,
                .divisi-section h2,
                .visi-misi-section h2,
                .kata-mereka-section h2 { font-size: var(--fp-m-section-title, 1.25rem) !important; line-height: 1.3; }
                .apa-kami-lakukan h3 { font-size: var(--fp-m-card-title, 0.9375rem); }
                .apa-kami-lakukan p { font-size: var(--fp-m-body, 0.875rem); line-height: 1.6; }
                .apa-kami-lakukan .grid { grid-template-columns: 1fr; }
                .apa-kami-lakukan .max-w-7xl { flex-direction: column !important; }
                .apa-kami-lakukan .w-full { text-align: center !important; }
                .adinadunadan-image { width: auto !important; max-width: 100% !important; max-height: 300px !important; margin: 0 auto 24px auto !important; transform: none !important; position: relative !important; display: block !important; }

                .visi-misi-section { padding: 36px 16px; }
                .visi-misi-section .content { gap: 14px !important; }
                .visi-misi-section .box { padding: 14px 16px; font-size: var(--fp-m-body, 0.875rem); line-height: 1.6; }
                .visi-misi-section .box h3 { font-size: var(--fp-m-card-title, 0.9375rem); }
                .visi-misi-section .photo { margin-bottom: 12px !important; }
                .visi-misi-section .photo img { width: auto; max-width: 100%; max-height: 300px; margin: 0 auto; transform: none; }

                .divisi-section { padding: 36px 16px; }
                .divisi-section .divisi-list { grid-template-columns: 1fr; gap: 18px; }
                .divisi-section .logo-wrapper { width: 76px; height: 76px; margin-bottom: 8px; }
                .divisi-section .divisi-item strong { font-size: var(--fp-m-body, 0.875rem); }
                .divisi-section .divisi-item p { font-size: var(--fp-m-meta, 0.75rem); line-height: 1.4; }

                #proker-section,
                #alumni-section { padding: 36px 16px; }
                .navigation-wrapper { padding: 0 4px; margin-bottom: 16px; }
                .nav-button-inner { width: 32px; height: 32px; }
                .proker-swiper,
                .alumni-swiper { padding-bottom: 36px; }

                .proker-card { flex: unset; border-radius: 16px; padding-bottom: 34px; clip-path: none; }
                .card-img { height: 175px; padding: 12px; border-radius: 16px 16px 0 0; background: #FFFFFF; }
                .card-img img { object-fit: contain; }
                .card-content { padding: 12px 14px; }
                .card-content h3 { font-size: var(--fp-m-card-title, 0.9375rem); margin-bottom: 6px; line-height: 1.3; }
                .card-content p { font-size: var(--fp-m-meta, 0.75rem); line-height: 1.5; }
                .card-icon { width: 28px; height: 28px; font-size: 14px; bottom: 8px; right: 8px; }

                .alumni-card { flex: unset; height: 265px; }
                .alumni-card-front,
                .alumni-card-back { border-radius: 16px; clip-path: none; }
                .alumni-image-content { padding: 16px 14px 8px; }
                .alumni-card-image { width: 84px; height: 84px; border-width: 2px; }
                .alumni-card-content { padding: 10px 14px 14px; margin-top: 6px; width: 90%; min-height: 100px; border-radius: 14px 14px 0 0; }
                .alumni-name { font-size: var(--fp-m-card-title-sm, 0.875rem); margin-bottom: 4px; }
                .alumni-motivation { font-size: var(--fp-m-meta, 0.75rem) !important; line-height: 1.45; }
                .alumni-card-back { padding: 14px 16px; }
                .alumni-card-back h4 { font-size: var(--fp-m-card-title-sm, 0.875rem); margin-bottom: 6px; }
                .alumni-workplace { font-size: var(--fp-m-meta, 0.75rem); margin-bottom: 10px; }
                .alumni-experience { font-size: var(--fp-m-meta, 0.75rem); line-height: 1.5; }

                .decorative-side { display: none !important; }
            }

            @media(max-width:576px) {
                .hero-container { padding: 0 16px; }
                .hero-title { font-size: var(--fp-m-hero-title, 1.5rem); }
                .person-image { width: auto; max-width: 100%; max-height: 300px; margin: 0 auto; }
                .badge-text { font-size: var(--fp-m-pill-title, 1.125rem); padding: 9px 22px; }
                .description-text p { font-size: var(--fp-m-body, 0.875rem); }
                .divisi-section .divisi-list { grid-template-columns: 1fr; }
            }

            @media(min-width:769px) {
                .decorative-side { display: flex !important; }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.hero-section [data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });

                    document.querySelectorAll('.hero-section [data-animate-left]').forEach((el) => {
                        el.classList.remove('opacity-0', '-translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                }, 300);

                if (window.Swiper) {
                    new window.Swiper('.proker-swiper', {
                        slidesPerView: 1,
                        spaceBetween: 20,
                        loop: true,
                        autoplay: {
                            delay: 3000,
                            disableOnInteraction: false,
                        },
                        pagination: {
                            el: '.proker-pagination',
                            clickable: true,
                        },
                        navigation: {
                            nextEl: '.proker-next',
                            prevEl: '.proker-prev',
                        },
                        breakpoints: {
                            0: { slidesPerView: 1, spaceBetween: 10 },
                            768: { slidesPerView: 2, spaceBetween: 20 },
                            1024: { slidesPerView: 3, spaceBetween: 25 },
                            1200: { slidesPerView: 4, spaceBetween: 30 },
                        },
                    });

                    new window.Swiper('.alumni-swiper', {
                        slidesPerView: 1,
                        spaceBetween: 20,
                        loop: true,
                        autoplay: {
                            delay: 4000,
                            disableOnInteraction: false,
                        },
                        pagination: {
                            el: '.alumni-pagination',
                            clickable: true,
                        },
                        navigation: {
                            nextEl: '.alumni-next',
                            prevEl: '.alumni-prev',
                        },
                        breakpoints: {
                            0: { slidesPerView: 1, spaceBetween: 10 },
                            768: { slidesPerView: 2, spaceBetween: 20 },
                            1024: { slidesPerView: 3, spaceBetween: 25 },
                        },
                    });
                }
            });
        </script>
    @endpush
</x-frontpage.layout>
