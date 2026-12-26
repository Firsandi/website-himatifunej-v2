@php
    $isHome = request()->routeIs('frontpage.homepage');
    $isAbout = request()->routeIs('frontpage.about');
    $isPengurus = request()->routeIs('frontpage.pengurus*');
    $isProker = request()->routeIs('frontpage.proker*');
    $isBerita = request()->routeIs('frontpage.berita*');
    $isIthings = request()->routeIs('frontpage.ithings*');
    $isNimChecker = request()->routeIs('frontpage.nim-checker');
    $isPemilu = request()->routeIs('frontpage.pemilu*');
    $isCertificates = request()->routeIs('frontpage.certificates*');
    $isLainnya = $isNimChecker || $isPemilu || $isCertificates;
    $dashboardHomeUrl = auth()->check()
        ? (auth()->user()->isAdmin()
            ? route('dashboard.admin.index')
            : (auth()->user()->isExternal()
                ? route('dashboard.external.index')
                : route('dashboard.pengurus.index')))
        : route('login');
@endphp

<nav class="bg-[#FEF9F1] relative z-40 px-8 pt-0 pb-4"
    x-data="{ mobileOpen: false, lainnyaOpen: {{ $isLainnya ? 'true' : 'false' }} }"
    @click.outside="mobileOpen = false">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
        <!-- Logo -->
        <a class="flex items-center space-x-3 mt-4" href="{{ route('frontpage.homepage') }}">
            <img src="{{ asset('img/logo.png') }}" class="h-12 w-12" alt="Logo Himatif">
            <div class="text-3xl font-bold text-[#00101A]">HIMATIF</div>
        </a>

        <!-- Desktop Menu (Custom Native CSS Shapes) -->
        <div class="desktop-nav hidden xl:flex">
            <div class="nav-outer-shape">
                <div class="nav-inner-pill">
                    <a id="beranda" href="{{ route('frontpage.homepage') }}" class="nav-item nav-link whitespace-nowrap {{ $isHome ? 'active' : '' }}">Beranda</a>
                    <a id="tentang" href="{{ route('frontpage.about') }}" class="nav-item nav-link whitespace-nowrap {{ $isAbout ? 'active' : '' }}">Tentang</a>
                    <a id="pengurus" href="{{ route('frontpage.pengurus') }}" class="nav-item nav-link whitespace-nowrap {{ $isPengurus ? 'active' : '' }}">Divisi &amp; Pengurus</a>
                    <a id="proker" href="{{ route('frontpage.proker') }}" class="nav-item nav-link whitespace-nowrap {{ $isProker ? 'active' : '' }}">Proker</a>
                    <a id="berita" href="{{ route('frontpage.berita') }}" class="nav-item nav-link whitespace-nowrap {{ $isBerita ? 'active' : '' }}">Berita</a>
                    <a id="ithings" href="{{ route('frontpage.ithings.index') }}" class="nav-item nav-link whitespace-nowrap {{ $isIthings ? 'active' : '' }}">Produk kami</a>
                    <div class="dropdown-wrapper">
                        <a id="lainnya" class="nav-item nav-link whitespace-nowrap dropdown-toggle {{ $isLainnya ? 'active' : '' }}">Lainnya ▾</a>
                        <div class="dropdown-menu">
                            <ul class="dropdown-menu-inner">
                                <li><a id="nim-checker" href="{{ route('frontpage.nim-checker') }}" class="dropdown-item {{ $isNimChecker ? 'active' : '' }}">NIM CHECKER</a></li>
                                <li><a id="pemilu" href="{{ route('frontpage.pemilu') }}" class="dropdown-item {{ $isPemilu ? 'active' : '' }}">PEMILU</a></li>
                                <li><a id="sertifikat" href="{{ route('frontpage.certificates.index') }}" class="dropdown-item {{ $isCertificates ? 'active' : '' }}">E-SERTIFIKAT</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desktop Login / Dashboard CTA -->
        <div class="hidden xl:flex items-center mt-4">
            @auth
                <a href="{{ $dashboardHomeUrl }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] text-sm font-bold shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Dashboard</span>
                </a>
            @else
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#910E19] hover:bg-[#750B14] text-white text-sm font-bold shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Masuk</span>
                </a>
            @endauth
        </div>

        <!-- Mobile Menu Button -->
        <div class="xl:hidden mt-4">
            <button id="mobileMenuToggle" type="button" @click="mobileOpen = !mobileOpen"
                class="w-10 h-10 flex items-center justify-center bg-[#00101A] text-white rounded-full">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="xl:hidden mt-6" x-show="mobileOpen" x-cloak>
        <div class="bg-[#00101A] rounded-2xl p-4">
            <div class="flex flex-col space-y-3">
                <a id="beranda-mobile"
                    class="nav-item px-6 py-3 rounded-full text-center font-medium transition-all duration-300 {{ $isHome ? 'bg-[#FEF9F1] text-[#00101A]' : 'text-white hover:bg-[#333333]' }}"
                    href="{{ route('frontpage.homepage') }}">Beranda</a>
                <a id="tentang-mobile"
                    class="nav-item px-6 py-3 rounded-full text-center font-medium transition-all duration-300 {{ $isAbout ? 'bg-[#FEF9F1] text-[#00101A]' : 'text-white hover:bg-[#333333]' }}"
                    href="{{ route('frontpage.about') }}">Tentang</a>
                <a id="pengurus-mobile"
                    class="nav-item px-6 py-3 rounded-full text-center font-medium transition-all duration-300 {{ $isPengurus ? 'bg-[#FEF9F1] text-[#00101A]' : 'text-white hover:bg-[#333333]' }}"
                    href="{{ route('frontpage.pengurus') }}">Divisi &amp; Pengurus</a>
                <a id="proker-mobile"
                    class="nav-item px-6 py-3 rounded-full text-center font-medium transition-all duration-300 {{ $isProker ? 'bg-[#FEF9F1] text-[#00101A]' : 'text-white hover:bg-[#333333]' }}"
                    href="{{ route('frontpage.proker') }}">Proker</a>
                <a id="berita-mobile"
                    class="nav-item px-6 py-3 rounded-full text-center font-medium transition-all duration-300 {{ $isBerita ? 'bg-[#FEF9F1] text-[#00101A]' : 'text-white hover:bg-[#333333]' }}"
                    href="{{ route('frontpage.berita') }}">Berita</a>
                <a id="ithings-mobile"
                    class="nav-item px-6 py-3 rounded-full text-center font-medium transition-all duration-300 {{ $isIthings ? 'bg-[#FEF9F1] text-[#00101A]' : 'text-white hover:bg-[#333333]' }}"
                    href="{{ route('frontpage.ithings.index') }}">Produk kami</a>

                <!-- Dropdown Mobile -->
                <div>
                    <button id="lainnyaMobileToggle" type="button" @click="lainnyaOpen = !lainnyaOpen"
                        class="w-full nav-item text-white px-6 py-3 rounded-full text-center font-medium hover:bg-[#333333] transition-all duration-300 flex justify-between items-center">
                        <span>Lainnya</span>
                        <svg id="arrowIcon" xmlns="http://www.w3.org/2000/svg"
                            class="h-5 w-5 transform transition-transform duration-300"
                            :class="{ 'rotate-180': lainnyaOpen }"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div id="lainnyaMobileMenu" class="flex flex-col mt-3 space-y-3" x-show="lainnyaOpen">
                        <div>
                            <a id="nim-checker-mobile" href="{{ route('frontpage.nim-checker') }}"
                                class="block w-full px-5 py-3 rounded-xl text-center text-sm font-medium transition-all duration-300 {{ $isNimChecker ? 'bg-[#FEF9F1] text-[#00101A]' : 'bg-gray-100 text-[#00101A] hover:bg-gray-200' }}">
                                NIM CHECKER
                            </a>
                        </div>
                        <div>
                            <a id="pemilu-mobile" href="{{ route('frontpage.pemilu') }}"
                                class="block w-full px-5 py-3 rounded-xl text-center text-sm font-medium transition-all duration-300 {{ $isPemilu ? 'bg-[#FEF9F1] text-[#00101A]' : 'bg-gray-100 text-[#00101A] hover:bg-gray-200' }}">
                                PEMILU
                            </a>
                        </div>
                        <div>
                            <a id="sertifikat-mobile" href="{{ route('frontpage.certificates.index') }}"
                                class="block w-full px-5 py-3 rounded-xl text-center text-sm font-medium transition-all duration-300 {{ $isCertificates ? 'bg-[#FEF9F1] text-[#00101A]' : 'bg-gray-100 text-[#00101A] hover:bg-gray-200' }}">
                                E-SERTIFIKAT
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Mobile Login / Dashboard CTA -->
                <div class="pt-2 border-t border-white/15">
                    @auth
                        <a href="{{ $dashboardHomeUrl }}"
                            class="flex items-center justify-center gap-2 w-full px-6 py-3 rounded-full bg-[#FEF9F1] text-[#013049] font-bold text-sm transition hover:opacity-90">
                            <span>Buka Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="flex items-center justify-center gap-2 w-full px-6 py-3 rounded-full bg-[#910E19] hover:bg-[#750B14] text-white font-bold text-sm transition">
                            <span>Masuk Dashboard</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</nav>
