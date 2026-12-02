@props([
    'title' => 'Dashboard',
    'header' => 'Dashboard',
])

@php
    $user = auth()->user();
    $initials = strtoupper(substr($user?->name ?? 'AD', 0, 2));

    $navLink = fn (bool $active): string => $active
        ? 'bg-[#8C2518] text-white shadow-xs font-semibold'
        : 'text-[#D4DFE8] hover:bg-white/10 hover:text-white font-medium';

    $navIcon = fn (bool $active): string => $active
        ? 'bg-white/20 text-white'
        : 'bg-white/[0.08] text-[#C9D6E2] group-hover:text-white';

    $navCount = fn (bool $active): string => $active
        ? 'bg-white/20 text-white'
        : 'bg-white/[0.08] text-[#9CB0C1]';

    // Determine active top-level section & its sub-tabs (Admin)
    $isOrg = request()->routeIs('dashboard.admin.periods.*', 'dashboard.admin.divisions.*', 'dashboard.admin.users.*', 'dashboard.admin.prokers.*');
    $isPub = request()->routeIs('dashboard.admin.posts.*', 'dashboard.admin.categories.*', 'dashboard.admin.review-alumni.*', 'dashboard.admin.site-settings.*');
    $isPemilu = request()->routeIs('dashboard.admin.elections.*');
    $isIthings = request()->routeIs('dashboard.admin.ithings-products.*', 'dashboard.admin.ithings-categories.*');
    $isLayanan = request()->routeIs('dashboard.admin.nim-records.*', 'dashboard.admin.short-urls.*', 'dashboard.admin.certificates.*', 'dashboard.admin.forms.*');

    $sectionLabel = null;
    $sectionTabs = [];

    if ($user?->isAdmin()) {
        if ($isOrg) {
            $sectionLabel = 'Organisasi';
            $sectionTabs = [
                ['label' => 'Periode Kabinet', 'href' => route('dashboard.admin.periods.index'), 'active' => request()->routeIs('dashboard.admin.periods.*')],
                ['label' => 'Divisi', 'href' => route('dashboard.admin.divisions.index'), 'active' => request()->routeIs('dashboard.admin.divisions.*')],
                ['label' => 'Keanggotaan', 'href' => route('dashboard.admin.users.index'), 'active' => request()->routeIs('dashboard.admin.users.*')],
                ['label' => 'Program Kerja', 'href' => route('dashboard.admin.prokers.index'), 'active' => request()->routeIs('dashboard.admin.prokers.*')],
            ];
        } elseif ($isPub) {
            $sectionLabel = 'Publikasi';
            $sectionTabs = [
                ['label' => 'Berita / Blog', 'href' => route('dashboard.admin.posts.index'), 'active' => request()->routeIs('dashboard.admin.posts.*')],
                ['label' => 'Kategori Berita', 'href' => route('dashboard.admin.categories.index'), 'active' => request()->routeIs('dashboard.admin.categories.*')],
            ];
            if (Route::has('dashboard.admin.review-alumni.index')) {
                $sectionTabs[] = ['label' => 'Review Alumni', 'href' => route('dashboard.admin.review-alumni.index'), 'active' => request()->routeIs('dashboard.admin.review-alumni.*')];
            }
            if (Route::has('dashboard.admin.site-settings.index')) {
                $sectionTabs[] = ['label' => 'Konten Halaman', 'href' => route('dashboard.admin.site-settings.index'), 'active' => request()->routeIs('dashboard.admin.site-settings.*')];
            }
        } elseif ($isPemilu) {
            $sectionLabel = 'Pemilu';
        } elseif ($isIthings && Route::has('dashboard.admin.ithings-products.index')) {
            $sectionLabel = 'iThings';
            $sectionTabs = [
                ['label' => 'Produk iThings', 'href' => route('dashboard.admin.ithings-products.index'), 'active' => request()->routeIs('dashboard.admin.ithings-products.*')],
                ['label' => 'Kategori iThings', 'href' => route('dashboard.admin.ithings-categories.index'), 'active' => request()->routeIs('dashboard.admin.ithings-categories.*')],
            ];
        } elseif ($isLayanan && Route::has('dashboard.admin.nim-records.index')) {
            $sectionLabel = 'Layanan';
            $sectionTabs = [
                ['label' => 'NIM Checker', 'href' => route('dashboard.admin.nim-records.index'), 'active' => request()->routeIs('dashboard.admin.nim-records.*')],
                ['label' => 'Short URL', 'href' => route('dashboard.admin.short-urls.index'), 'active' => request()->routeIs('dashboard.admin.short-urls.*')],
                ['label' => 'Formulir', 'href' => route('dashboard.admin.forms.index'), 'active' => request()->routeIs('dashboard.admin.forms.*')],
                ['label' => 'E-Sertifikat', 'href' => route('dashboard.admin.certificates.index'), 'active' => request()->routeIs('dashboard.admin.certificates.*')],
            ];
        } else {
            $sectionLabel = 'Utama';
        }
    } else {
        $sectionLabel = 'Pengurus';
    }
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>HIMATIF | {{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
    @stack('styles')
</head>

<body class="bg-[#FAF5EB] text-[#102332] antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 bg-[#0B2538]/55 backdrop-blur-[2px] z-40 lg:hidden"></div>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-[260px] bg-[#0B2538] text-[#D4DFE8] flex flex-col transition-transform duration-200 lg:static lg:translate-x-0 shrink-0 shadow-2xl lg:shadow-none"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="px-5 pt-6 pb-6 flex items-center justify-between">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-3 group">
                    <span class="w-11 h-11 rounded-full bg-[#FAF5EB] flex items-center justify-center shrink-0 p-1.5 shadow-xs">
                        <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                    </span>
                    <div>
                        <div class="font-display font-bold text-xl leading-none tracking-tight text-white group-hover:text-[#E6DEC8] transition">HIMATIF</div>
                        <div class="text-[10px] text-[#9CB0C1] font-bold uppercase tracking-[0.14em] mt-1">Dashboard</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false"
                    class="lg:hidden w-8 h-8 rounded-full flex items-center justify-center text-[#9CB0C1] hover:bg-white/10 hover:text-white cursor-pointer">
                    ✕
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3.5 py-1 space-y-1.5 text-[13.5px]">
                <p class="px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-[#9CB0C1] mb-2.5">Navigasi</p>

                @if ($user?->isAdmin())
                    <a href="{{ route('dashboard.admin.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.admin.index')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.admin.index')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                        </span>
                        <span class="flex-1">Dashboard</span>
                    </a>

                    <a href="{{ route('dashboard.admin.periods.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isOrg) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isOrg) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <span class="flex-1">Organisasi</span>
                    </a>

                    <a href="{{ route('dashboard.admin.posts.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isPub) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isPub) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2" />
                            </svg>
                        </span>
                        <span class="flex-1">Publikasi</span>
                    </a>

                    @if (Route::has('dashboard.admin.elections.index'))
                        <a href="{{ route('dashboard.admin.elections.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isPemilu) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isPemilu) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <span class="flex-1">Pemilu</span>
                        </a>

                        <a href="{{ route('dashboard.admin.ithings-products.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isIthings) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isIthings) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </span>
                            <span class="flex-1">iThings</span>
                        </a>

                        <a href="{{ route('dashboard.admin.nim-records.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isLayanan) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isLayanan) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <span class="flex-1">Layanan</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('dashboard.pengurus.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.pengurus.index')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.pengurus.index')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                        </span>
                        <span class="flex-1">Dashboard</span>
                    </a>

                    <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.pengurus.prokers.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.pengurus.prokers.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </span>
                        <span class="flex-1">Proker Saya</span>
                    </a>
                @endif
            </nav>

            <div class="p-4 mx-2 border-t border-white/10 text-xs text-[#D4DFE8] space-y-1.5">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-2 hover:text-white font-medium transition py-1">
                    <span>&larr; Lihat Website Publik</span>
                </a>
                <div class="text-[11px] text-[#9CB0C1]">&copy; {{ date('Y') }} HIMATIF UNEJ</div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar -->
            <header class="px-4 sm:px-8 lg:px-10 pt-5 pb-2 flex items-center justify-between gap-4 sticky top-0 z-30 bg-[#FAF5EB]/85 backdrop-blur-md">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true"
                        class="lg:hidden w-10 h-10 rounded-full bg-white border border-[#DDD4C0] flex items-center justify-center text-[#102332] hover:bg-[#F2ECE0] cursor-pointer shrink-0 shadow-2xs">
                        ☰
                    </button>
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-[#DDD4C0]/70 text-xs shadow-[0_1px_2px_rgba(16,35,50,0.04)] min-w-0">
                        <span class="text-[#5F6368] font-medium shrink-0">{{ $sectionLabel }}</span>
                        <span class="text-[#DDD4C0]">/</span>
                        <span class="text-[#102332] font-semibold truncate">{{ $header }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2.5 p-1 pr-1.5 rounded-full bg-white border border-[#DDD4C0]/70 shadow-[0_1px_2px_rgba(16,35,50,0.05)]">
                        <div class="w-8 h-8 rounded-full bg-[#0B2538] text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                        <div class="hidden sm:block text-left pr-1">
                            <div class="text-xs font-semibold text-[#102332] leading-tight">{{ $user?->name }}</div>
                            <div class="text-[10.5px] text-[#5F6368] leading-tight">{{ $user?->role?->label() }}</div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="px-3.5 py-1.5 rounded-full bg-[#F2ECE0] hover:bg-[#F9ECEA] hover:text-[#8C2518] text-[#102332] text-xs font-semibold transition cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 px-4 sm:px-8 lg:px-10 py-5 max-w-7xl w-full mx-auto">
                @if (count($sectionTabs) > 0)
                    <div class="mb-6 overflow-x-auto">
                        <nav aria-label="Submenu {{ $sectionLabel }}" class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
                            @foreach ($sectionTabs as $tab)
                                <a href="{{ $tab['href'] }}"
                                    class="inline-flex items-center h-9 px-4 rounded-full text-xs sm:text-sm whitespace-nowrap transition {{ $tab['active'] ? 'bg-white text-[#102332] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium' }}">
                                    {{ $tab['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                @endif

                <x-dashboard.alert />

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
