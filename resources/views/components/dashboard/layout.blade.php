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
    $isOrg = request()->routeIs('dashboard.admin.periods.*', 'dashboard.admin.divisions.*', 'dashboard.admin.users.*', 'dashboard.admin.prokers.*', 'dashboard.plotting.*');
    $isPub = request()->routeIs('dashboard.admin.posts.*', 'dashboard.admin.categories.*', 'dashboard.admin.review-alumni.*', 'dashboard.admin.site-settings.*', 'dashboard.publications.*');
    $isPemilu = request()->routeIs('dashboard.admin.elections.*');
    $isIthings = request()->routeIs('dashboard.admin.ithings-orders.*', 'dashboard.admin.ithings-batches.*', 'dashboard.admin.ithings-products.*', 'dashboard.admin.ithings-categories.*', 'dashboard.admin.ithings-promos.*', 'dashboard.admin.ithings-settings.*');
    $isLayanan = request()->routeIs('dashboard.admin.nim-records.*', 'dashboard.admin.short-urls.*', 'dashboard.admin.certificates.*', 'dashboard.admin.forms.*', 'dashboard.admin.audit-logs.*');

    $sectionLabel = null;
    $sectionTabs = [];

    if ($user?->isAdmin()) {
        if ($isOrg) {
            $sectionLabel = 'Organisasi';
            $sectionTabs = [
                ['label' => 'Periode', 'href' => route('dashboard.admin.periods.index'), 'active' => request()->routeIs('dashboard.admin.periods.*')],
                ['label' => 'Divisi', 'href' => route('dashboard.admin.divisions.index'), 'active' => request()->routeIs('dashboard.admin.divisions.*')],
                ['label' => 'Keanggotaan', 'href' => route('dashboard.admin.users.index'), 'active' => request()->routeIs('dashboard.admin.users.*')],
                ['label' => 'Program Kerja', 'href' => route('dashboard.admin.prokers.index'), 'active' => request()->routeIs('dashboard.admin.prokers.*')],
                ['label' => 'Plotting Proker', 'href' => route('dashboard.plotting.index'), 'active' => request()->routeIs('dashboard.plotting.*')],
            ];
        } elseif ($isPub) {
            $sectionLabel = 'Berita & Web';
            $sectionTabs = [
                ['label' => 'Publikasi Proker', 'href' => route('dashboard.publications.index'), 'active' => request()->routeIs('dashboard.publications.*')],
                ['label' => 'Berita', 'href' => route('dashboard.admin.posts.index'), 'active' => request()->routeIs('dashboard.admin.posts.*')],
                ['label' => 'Kategori Berita', 'href' => route('dashboard.admin.categories.index'), 'active' => request()->routeIs('dashboard.admin.categories.*')],
            ];
            if (Route::has('dashboard.admin.review-alumni.index')) {
                $sectionTabs[] = ['label' => 'Review Alumni', 'href' => route('dashboard.admin.review-alumni.index'), 'active' => request()->routeIs('dashboard.admin.review-alumni.*')];
            }
            if (Route::has('dashboard.admin.site-settings.index')) {
                $sectionTabs[] = ['label' => 'Konten Website', 'href' => route('dashboard.admin.site-settings.index'), 'active' => request()->routeIs('dashboard.admin.site-settings.*')];
            }
        } elseif ($isPemilu) {
            $sectionLabel = 'Pemilu';
        } elseif ($isIthings && Route::has('dashboard.admin.ithings-orders.index')) {
            $sectionLabel = 'iThings';
            $sectionTabs = [
                ['label' => 'Pesanan', 'href' => route('dashboard.admin.ithings-orders.index'), 'active' => request()->routeIs('dashboard.admin.ithings-orders.*')],
                ['label' => 'Batch PO', 'href' => route('dashboard.admin.ithings-batches.index'), 'active' => request()->routeIs('dashboard.admin.ithings-batches.*')],
                ['label' => 'Produk', 'href' => route('dashboard.admin.ithings-products.index'), 'active' => request()->routeIs('dashboard.admin.ithings-products.*')],
                ['label' => 'Kategori', 'href' => route('dashboard.admin.ithings-categories.index'), 'active' => request()->routeIs('dashboard.admin.ithings-categories.*')],
                ['label' => 'Kode Promo', 'href' => route('dashboard.admin.ithings-promos.index'), 'active' => request()->routeIs('dashboard.admin.ithings-promos.*')],
                ['label' => 'Pengaturan Toko', 'href' => route('dashboard.admin.ithings-settings.edit'), 'active' => request()->routeIs('dashboard.admin.ithings-settings.*')],
            ];
        } elseif ($isLayanan && Route::has('dashboard.admin.nim-records.index')) {
            $sectionLabel = 'Layanan';
            $sectionTabs = [
                ['label' => 'Data NIM', 'href' => route('dashboard.admin.nim-records.index'), 'active' => request()->routeIs('dashboard.admin.nim-records.*')],
                ['label' => 'Short URL', 'href' => route('dashboard.admin.short-urls.index'), 'active' => request()->routeIs('dashboard.admin.short-urls.*')],
                ['label' => 'Formulir', 'href' => route('dashboard.admin.forms.index'), 'active' => request()->routeIs('dashboard.admin.forms.*')],
                ['label' => 'E-Sertifikat', 'href' => route('dashboard.admin.certificates.index'), 'active' => request()->routeIs('dashboard.admin.certificates.*')],
                ['label' => 'Log Aktivitas', 'href' => route('dashboard.admin.audit-logs.index'), 'active' => request()->routeIs('dashboard.admin.audit-logs.*')],
            ];
        } else {
            $sectionLabel = 'Utama';
        }
    } elseif ($user?->isExternal()) {
        $sectionLabel = 'Panitia Eksternal';
    } else {
        if ($isIthings && $user?->canManageIthings() && Route::has('dashboard.admin.ithings-orders.index')) {
            $sectionLabel = 'iThings';
            $sectionTabs = [
                ['label' => 'Pesanan', 'href' => route('dashboard.admin.ithings-orders.index'), 'active' => request()->routeIs('dashboard.admin.ithings-orders.*')],
                ['label' => 'Batch PO', 'href' => route('dashboard.admin.ithings-batches.index'), 'active' => request()->routeIs('dashboard.admin.ithings-batches.*')],
                ['label' => 'Produk', 'href' => route('dashboard.admin.ithings-products.index'), 'active' => request()->routeIs('dashboard.admin.ithings-products.*')],
                ['label' => 'Kategori', 'href' => route('dashboard.admin.ithings-categories.index'), 'active' => request()->routeIs('dashboard.admin.ithings-categories.*')],
            ];
            if ($user?->canManageIthingsPromos() && Route::has('dashboard.admin.ithings-promos.index')) {
                $sectionTabs[] = ['label' => 'Kode Promo', 'href' => route('dashboard.admin.ithings-promos.index'), 'active' => request()->routeIs('dashboard.admin.ithings-promos.*')];
            }
            if ($user?->canManageIthingsSettings() && Route::has('dashboard.admin.ithings-settings.edit')) {
                $sectionTabs[] = ['label' => 'Pengaturan Toko', 'href' => route('dashboard.admin.ithings-settings.edit'), 'active' => request()->routeIs('dashboard.admin.ithings-settings.*')];
            }
        } elseif ($isOrg && $user?->canManageSystem()) {
            $sectionLabel = 'Organisasi';
            $sectionTabs = [
                ['label' => 'Periode', 'href' => route('dashboard.admin.periods.index'), 'active' => request()->routeIs('dashboard.admin.periods.*')],
                ['label' => 'Divisi', 'href' => route('dashboard.admin.divisions.index'), 'active' => request()->routeIs('dashboard.admin.divisions.*')],
                ['label' => 'Keanggotaan', 'href' => route('dashboard.admin.users.index'), 'active' => request()->routeIs('dashboard.admin.users.*')],
                ['label' => 'Program Kerja', 'href' => route('dashboard.admin.prokers.index'), 'active' => request()->routeIs('dashboard.admin.prokers.*')],
            ];
            if ($user?->isBphUmum() && Route::has('dashboard.plotting.index')) {
                $sectionTabs[] = ['label' => 'Plotting Proker', 'href' => route('dashboard.plotting.index'), 'active' => request()->routeIs('dashboard.plotting.*')];
            }
        } elseif ($isPemilu && $user?->canManagePemilu()) {
            $sectionLabel = 'Pemilu';
        } elseif ($isPub && $user?->canManagePublication()) {
            $sectionLabel = 'Berita & Web';
            $sectionTabs = [
                ['label' => 'Publikasi Proker', 'href' => route('dashboard.publications.index'), 'active' => request()->routeIs('dashboard.publications.*')],
                ['label' => 'Berita', 'href' => route('dashboard.admin.posts.index'), 'active' => request()->routeIs('dashboard.admin.posts.*')],
                ['label' => 'Kategori Berita', 'href' => route('dashboard.admin.categories.index'), 'active' => request()->routeIs('dashboard.admin.categories.*')],
            ];
            if (Route::has('dashboard.admin.review-alumni.index')) {
                $sectionTabs[] = ['label' => 'Review Alumni', 'href' => route('dashboard.admin.review-alumni.index'), 'active' => request()->routeIs('dashboard.admin.review-alumni.*')];
            }
            if (Route::has('dashboard.admin.site-settings.index')) {
                $sectionTabs[] = ['label' => 'Konten Website', 'href' => route('dashboard.admin.site-settings.index'), 'active' => request()->routeIs('dashboard.admin.site-settings.*')];
            }
        } elseif ($isLayanan && ($user?->canManageSystem() || $user?->canManageShortUrls() || $user?->canAccessForms() || $user?->canManageFormsAndCertificates() || $user?->canManageCriticalSystem())) {
            $sectionLabel = 'Layanan';
            if ($user?->canManageSystem() && Route::has('dashboard.admin.nim-records.index')) {
                $sectionTabs[] = ['label' => 'Data NIM', 'href' => route('dashboard.admin.nim-records.index'), 'active' => request()->routeIs('dashboard.admin.nim-records.*')];
            }
            if ($user?->canManageShortUrls() && Route::has('dashboard.admin.short-urls.index')) {
                $sectionTabs[] = ['label' => 'Short URL', 'href' => route('dashboard.admin.short-urls.index'), 'active' => request()->routeIs('dashboard.admin.short-urls.*')];
            }
            if ($user?->canAccessForms() && Route::has('dashboard.admin.forms.index')) {
                $sectionTabs[] = ['label' => 'Formulir', 'href' => route('dashboard.admin.forms.index'), 'active' => request()->routeIs('dashboard.admin.forms.*')];
            }
            if ($user?->canManageFormsAndCertificates() && Route::has('dashboard.admin.certificates.index')) {
                $sectionTabs[] = ['label' => 'E-Sertifikat', 'href' => route('dashboard.admin.certificates.index'), 'active' => request()->routeIs('dashboard.admin.certificates.*')];
            }
            if ($user?->canManageCriticalSystem() && Route::has('dashboard.admin.audit-logs.index')) {
                $sectionTabs[] = ['label' => 'Log Aktivitas', 'href' => route('dashboard.admin.audit-logs.index'), 'active' => request()->routeIs('dashboard.admin.audit-logs.*')];
            }
        } else {
            $sectionLabel = 'Pengurus';
        }
    }
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B2538">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="HIMATIF">
    <title>HIMATIF | {{ $title }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/pwa-192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
    @stack('styles')
</head>

<body class="bg-[#FAF5EB] text-[#102332] antialiased"
    x-data="{
        sidebarOpen: false,
        moduleSheetOpen: false,
        pwaPrompt: null,
        canInstallPwa: false,
        initPwa() {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            }
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.pwaPrompt = e;
                this.canInstallPwa = true;
            });
            window.addEventListener('appinstalled', () => {
                this.pwaPrompt = null;
                this.canInstallPwa = false;
            });
        },
        async installPwa() {
            if (!this.pwaPrompt) return;
            this.pwaPrompt.prompt();
            await this.pwaPrompt.userChoice;
            this.pwaPrompt = null;
            this.canInstallPwa = false;
        }
    }"
    x-init="initPwa()">
    @if (session('show_dashboard_splash') || request()->query('splash') === '1')
        <x-frontpage.splash-screen
            session-key="himatif_dashboard_splash_seen_v1"
            :force-play="(bool) session('show_dashboard_splash')"
            :replay-on-reload="false" />
    @endif
    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 bg-[#0B2538]/55 backdrop-blur-[2px] z-40 lg:hidden"></div>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-[260px] bg-[#0B2538] text-[#D4DFE8] flex flex-col -translate-x-full transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 shrink-0 shadow-2xl lg:shadow-none"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="px-5 pt-6 pb-5 flex items-center justify-between shrink-0">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-3 group">
                    <span class="w-11 h-11 rounded-full bg-[#FAF5EB] flex items-center justify-center shrink-0 p-1.5 shadow-xs">
                        <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                    </span>
                    <div>
                        <div class="font-display font-bold text-xl leading-none tracking-tight text-white group-hover:text-[#E6DEC8] transition">HIMATIF</div>
                        <div class="text-[10px] text-[#9CB0C1] font-bold uppercase tracking-[0.14em] mt-1">{{ $user?->isExternal() ? 'Portal Panitia' : 'Dashboard' }}</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false"
                    class="lg:hidden w-8 h-8 rounded-full flex items-center justify-center text-[#9CB0C1] hover:bg-white/10 hover:text-white cursor-pointer">
                    ✕
                </button>
            </div>

            <nav class="dash-sidebar-scroll flex-1 overflow-y-auto px-3.5 py-1 pb-4 space-y-1.5 text-[13.5px]">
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

                        <a href="{{ route('dashboard.admin.ithings-orders.index') }}"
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
                @elseif ($user?->isExternal())
                    <a href="{{ route('dashboard.external.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.external.index')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.external.index')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                        </span>
                        <span class="flex-1">Beranda</span>
                    </a>

                    <a href="{{ route('dashboard.external.prokers.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.external.prokers.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.external.prokers.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </span>
                        <span class="flex-1">Proker Saya</span>
                    </a>

                    <a href="{{ route('dashboard.meetings.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.meetings.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.meetings.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <span class="flex-1">Jadwal Rapat</span>
                    </a>

                    <a href="{{ route('dashboard.account.show') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.account.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.account.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </span>
                        <span class="flex-1">Akun Saya</span>
                    </a>

                    <div class="pt-4 mt-4 border-t border-white/10">
                        <div class="rounded-2xl bg-[#13344D] p-3.5 space-y-1">
                            <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#E6DEC8]">Akses Terbatas</p>
                            <p class="text-[11px] text-[#9CB0C1] leading-relaxed">
                                Hanya menampilkan proker yang Anda ikuti. Data internal HIMATIF disembunyikan.
                            </p>
                        </div>
                    </div>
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

                    @if ($user?->canParticipateInPlotting())
                        <a href="{{ route('dashboard.pengurus.plotting.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.pengurus.plotting.*')) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.pengurus.plotting.*')) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <span class="flex-1">Plotting Proker</span>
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

                    @if ($user?->isPemtek())
                        @php
                            $isOrgMenuActive = $isOrg && ! ($user?->isBphUmum() && request()->routeIs('dashboard.plotting.*'));
                        @endphp
                        <a href="{{ route('dashboard.admin.users.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isOrgMenuActive) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isOrgMenuActive) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <span class="flex-1">Organisasi</span>
                        </a>

                        <a href="{{ route('dashboard.admin.nim-records.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.admin.nim-records.*')) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.admin.nim-records.*')) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                                </svg>
                            </span>
                            <span class="flex-1">Data NIM</span>
                        </a>
                    @endif

                    @if ($user?->canAccessPublicationTickets())
                        <a href="{{ route('dashboard.publications.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.publications.*')) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.publications.*')) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                </svg>
                            </span>
                            <span class="flex-1">Publikasi Proker</span>
                        </a>
                    @endif

                    @if ($user?->canManagePemilu() && Route::has('dashboard.admin.elections.index'))
                        <a href="{{ route('dashboard.admin.elections.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isPemilu) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isPemilu) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <span class="flex-1">Pemilu</span>
                        </a>
                    @endif

                    @if ($user?->canManageIthings() && Route::has('dashboard.admin.ithings-orders.index'))
                        <a href="{{ route('dashboard.admin.ithings-orders.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isIthings) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isIthings) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </span>
                            <span class="flex-1">iThings</span>
                        </a>
                    @endif

                    @if ($user?->canManagePublication() && Route::has('dashboard.admin.posts.index'))
                        @php
                            $isPubMenuActive = $isPub && ! request()->routeIs('dashboard.publications.*');
                        @endphp
                        <a href="{{ route('dashboard.admin.posts.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isPubMenuActive) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isPubMenuActive) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2" />
                                </svg>
                            </span>
                            <span class="flex-1">Berita &amp; Web</span>
                        </a>
                    @endif

                    @if (($user?->canAccessForms() || $user?->canManageFormsAndCertificates() || $user?->canManageShortUrls()) && Route::has('dashboard.admin.forms.index'))
                        @php
                            $isLayananMenuActive = $isLayanan && ! ($user?->isPemtek() && request()->routeIs('dashboard.admin.nim-records.*'));
                        @endphp
                        <a href="{{ $user?->canAccessForms() ? route('dashboard.admin.forms.index') : route('dashboard.admin.short-urls.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink($isLayananMenuActive) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon($isLayananMenuActive) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </span>
                            <span class="flex-1">{{ $user?->canManageFormsAndCertificates() ? 'Form & Sertifikat' : 'Formulir' }}</span>
                        </a>
                    @endif

                    @if ($user?->isBphUmum())
                        <a href="{{ route('dashboard.plotting.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.plotting.*')) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.plotting.*')) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                </svg>
                            </span>
                            <span class="flex-1">Plotting Proker</span>
                        </a>
                    @endif
                @endif

                @if (! $user?->isExternal())
                <div class="pt-2 mt-2 border-t border-white/10 space-y-1">
                    @if ($user?->canViewAdoptionMonitor())
                        <a href="{{ route('dashboard.adoption.index') }}"
                            class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.adoption.*')) }}">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.adoption.*')) }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </span>
                            <span class="flex-1">Status Akun</span>
                        </a>
                    @endif

                    <a href="{{ route('dashboard.meetings.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.meetings.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.meetings.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <span class="flex-1">Jadwal Rapat</span>
                    </a>

                    <a href="{{ route('dashboard.archives.bank.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.archives.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.archives.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                            </svg>
                        </span>
                        <span class="flex-1">Arsip Proker</span>
                    </a>

                    <a href="{{ route('dashboard.account.show') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.account.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.account.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </span>
                        <span class="flex-1">Akun Saya</span>
                    </a>

                    <a href="{{ route('dashboard.guide.index') }}"
                        class="group flex items-center gap-3 p-1.5 pr-3.5 rounded-full transition {{ $navLink(request()->routeIs('dashboard.guide.*')) }}">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 transition {{ $navIcon(request()->routeIs('dashboard.guide.*')) }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </span>
                        <span class="flex-1">Panduan</span>
                    </a>
                </div>
                @endif
            </nav>

            <div class="p-4 mx-2 border-t border-white/10 text-xs text-[#D4DFE8] space-y-1.5 shrink-0 bg-[#0B2538]">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-2 hover:text-white font-medium transition py-1">
                    <span>&larr; Lihat Website Publik</span>
                </a>
                <div class="text-[11px] text-[#9CB0C1]">&copy; {{ date('Y') }} HIMATIF UNEJ</div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Mobile Native App Bar (< lg) -->
            <header class="lg:hidden px-4 pt-3.5 pb-2.5 flex items-center justify-between gap-3 sticky top-0 z-30 bg-[#FAF5EB]/92 backdrop-blur-md border-b border-[#DDD4C0]/50">
                <a href="{{ $user?->dashboardRoute() ?? route('dashboard.pengurus.index') }}"
                    class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-[#0B2538] flex items-center justify-center shrink-0 p-1.5 shadow-2xs">
                        <img src="{{ asset('img/logo.png') }}" alt="HIMATIF" class="w-full h-full object-contain">
                    </span>
                    <div class="min-w-0">
                        <div class="font-display font-bold text-sm text-[#0B2538] leading-tight truncate">{{ $header }}</div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#8C2518] leading-tight">HIMATIF App</div>
                    </div>
                </a>

                @php
                    $unreadNotifCount = $user ? $user->portalNotifications()->whereNull('read_at')->count() : 0;
                    $recentNotifs = $user ? $user->portalNotifications()->take(6)->get() : collect();
                @endphp

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" x-show="canInstallPwa" x-cloak @click="installPwa()"
                        class="px-3 py-1.5 rounded-full bg-[#8C2518] text-white text-[11px] font-bold shadow-xs cursor-pointer">
                        Install App
                    </button>
                    <button type="button" @click="$dispatch('toggle-notif-drawer')"
                        class="relative w-9 h-9 rounded-full bg-white border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shadow-2xs cursor-pointer"
                        aria-label="Notifikasi">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if ($unreadNotifCount > 0)
                            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#8C2518] text-white text-[10px] font-extrabold flex items-center justify-center">
                                {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                            </span>
                        @endif
                    </button>
                    <button type="button" @click.stop="moduleSheetOpen = true"
                        class="w-9 h-9 rounded-full bg-[#0B2538] text-white text-xs font-bold flex items-center justify-center shadow-2xs cursor-pointer"
                        aria-label="Menu Akun dan Modul">
                        {{ $initials }}
                    </button>
                </div>
            </header>

            <!-- Desktop Topbar (lg+) -->
            <header class="hidden lg:flex px-4 sm:px-8 lg:px-10 py-3.5 items-center justify-between gap-4 sticky top-0 z-30 bg-[#FAF5EB]/90 backdrop-blur-md border-b border-[#DDD4C0]/50">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-[#DDD4C0]/80 text-xs shadow-[0_1px_2px_rgba(16,35,50,0.04)] min-w-0">
                        <span class="text-[#5F6368] font-medium shrink-0">{{ $sectionLabel }}</span>
                        <span class="text-[#5F6368]/60">/</span>
                        <span class="text-[#102332] font-semibold truncate">{{ $header }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <!-- Quick Search Command Palette (Ctrl+K) -->
                    <div x-data="{
                        cmdOpen: false,
                        query: '',
                        selectedIndex: 0,
                        items: [],
                        collectLinks() {
                            const seen = new Set();
                            const links = [];
                            document.querySelectorAll('nav.dash-sidebar-scroll a[href]').forEach((a) => {
                                const href = a.getAttribute('href');
                                const label = (a.innerText || '').replace(/\s+/g, ' ').trim();
                                if (!href || href === '#' || !label || seen.has(href)) return;
                                seen.add(href);
                                links.push({ label, href });
                            });
                            this.items = links;
                        },
                        openPalette() {
                            if (this.items.length === 0) this.collectLinks();
                            this.query = '';
                            this.selectedIndex = 0;
                            this.cmdOpen = true;
                            this.$nextTick(() => this.$refs.cmdInput?.focus());
                        },
                        get filtered() {
                            const q = this.query.trim().toLowerCase();
                            if (!q) return this.items.slice(0, 12);
                            return this.items.filter((i) => i.label.toLowerCase().includes(q)).slice(0, 12);
                        },
                        go(idx) {
                            const target = this.filtered[idx];
                            if (target?.href) {
                                this.cmdOpen = false;
                                window.location.href = target.href;
                            }
                        }
                    }"
                        @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); cmdOpen ? (cmdOpen = false) : openPalette(); }"
                        @keydown.escape.window="cmdOpen = false">
                        <button type="button" @click="openPalette()"
                            class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-full bg-white border border-[#DDD4C0]/80 hover:border-[#0B2538]/40 text-xs text-[#5F6368] shadow-[0_1px_2px_rgba(16,35,50,0.04)] transition cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-[#0B2538]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <span class="font-medium">Cari menu cepat...</span>
                            <kbd class="px-1.5 py-0.5 rounded bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-bold text-[#0B2538]">Ctrl+K</kbd>
                        </button>

                        <template x-teleport="body">
                            <div x-show="cmdOpen" x-cloak class="fixed inset-0 z-[110] flex items-start justify-center pt-[12vh] px-4">
                                <div @click="cmdOpen = false" class="fixed inset-0 bg-[#0B2538]/50 backdrop-blur-[2px]"></div>
                                <div class="relative w-full max-w-lg rounded-2xl bg-white border border-[#DDD4C0] shadow-2xl overflow-hidden">
                                    <div class="flex items-center gap-3 px-4 py-3 border-b border-[#F2ECE0]">
                                        <svg class="w-4 h-4 text-[#5F6368] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                        </svg>
                                        <input x-ref="cmdInput" x-model="query" type="text"
                                            @input="selectedIndex = 0"
                                            @keydown.arrow-down.prevent="selectedIndex = Math.min(filtered.length - 1, selectedIndex + 1)"
                                            @keydown.arrow-up.prevent="selectedIndex = Math.max(0, selectedIndex - 1)"
                                            @keydown.enter.prevent="go(selectedIndex)"
                                            placeholder="Ketik nama menu (mis: Pemilu, iThings, Proker, Sertifikat, Rapat)..."
                                            class="w-full text-sm text-[#102332] placeholder-[#5F6368]/70 focus:outline-none">
                                        <button type="button" @click="cmdOpen = false" class="text-[11px] font-bold text-[#5F6368] hover:text-[#0B2538] px-2 py-1 rounded-lg bg-[#FAF5EB] cursor-pointer">ESC</button>
                                    </div>
                                    <div class="max-h-80 overflow-y-auto py-1.5">
                                        <template x-if="filtered.length === 0">
                                            <div class="px-4 py-8 text-center text-xs text-[#5F6368]">Menu tidak ditemukan.</div>
                                        </template>
                                        <template x-for="(item, idx) in filtered" :key="item.href">
                                            <button type="button" @click="go(idx)" @mouseenter="selectedIndex = idx"
                                                :class="idx === selectedIndex ? 'bg-[#FAF5EB] text-[#8C2518]' : 'text-[#102332]'"
                                                class="w-full px-4 py-2.5 text-left text-sm font-semibold flex items-center justify-between transition cursor-pointer">
                                                <span x-text="item.label"></span>
                                                <span class="text-[11px] text-[#5F6368]">Buka &rarr;</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" x-show="canInstallPwa" x-cloak @click="installPwa()"
                        class="px-3.5 py-1.5 rounded-full bg-[#8C2518] hover:bg-[#721D13] text-white text-xs font-bold transition cursor-pointer">
                        Install App
                    </button>

                    <!-- Lonceng Notifikasi Desktop & Shared Right Drawer -->
                    <div class="relative" x-data="{ notifOpen: false }"
                        @toggle-notif-drawer.window="notifOpen = !notifOpen"
                        @keydown.escape.window="notifOpen = false">
                        <button type="button" @click="notifOpen = !notifOpen"
                            class="relative w-10 h-10 rounded-full bg-white border border-[#DDD4C0]/70 hover:border-[#0B2538]/40 text-[#0B2538] flex items-center justify-center shadow-[0_1px_2px_rgba(16,35,50,0.05)] transition cursor-pointer"
                            aria-label="Notifikasi">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @if ($unreadNotifCount > 0)
                                <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#8C2518] text-white text-[10px] font-extrabold flex items-center justify-center">
                                    {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                                </span>
                            @endif
                        </button>

                        <template x-teleport="body">
                            <div x-show="notifOpen" x-cloak class="fixed inset-0 z-[100]">
                                <div x-show="notifOpen"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    @click="notifOpen = false"
                                    class="fixed inset-0 bg-[#0B2538]/45 backdrop-blur-[1px]"></div>

                                <aside x-show="notifOpen"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="translate-x-full"
                                    x-transition:enter-end="translate-x-0"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="translate-x-0"
                                    x-transition:leave-end="translate-x-full"
                                    class="fixed inset-y-0 right-0 w-[86vw] max-w-[340px] sm:w-full sm:max-w-md bg-white border-l border-[#DDD4C0] shadow-2xl flex flex-col">
                                    <div class="px-5 py-4 border-b border-[#F2ECE0] flex items-center justify-between gap-3 bg-[#FAF8F4] shrink-0">
                                        <div>
                                            <span class="font-display text-base font-bold text-[#0B2538]">Notifikasi ({{ $unreadNotifCount }})</span>
                                            <div class="text-[11px] text-[#5F6368]">Klik notifikasi untuk langsung membuka detail</div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            @if ($unreadNotifCount > 0)
                                                <form action="{{ route('dashboard.notifications.read-all') }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="text-[11px] font-bold text-[#8C2518] hover:underline cursor-pointer">
                                                        Tandai semua dibaca
                                                    </button>
                                                </form>
                                            @endif
                                            <button type="button" @click="notifOpen = false"
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-[#5F6368] hover:bg-[#F2ECE0] hover:text-[#0B2538] cursor-pointer"
                                                aria-label="Tutup panel notifikasi">
                                                ✕
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex-1 overflow-y-auto divide-y divide-[#F2ECE0]">
                                        @forelse ($recentNotifs as $rn)
                                            <a href="{{ route('dashboard.notifications.open', $rn) }}"
                                                class="block px-5 py-3.5 transition {{ $rn->isUnread() ? 'bg-[#FAF5EB]/75 hover:bg-[#FAF5EB]' : 'hover:bg-[#FAF8F4]' }}">
                                                <div class="flex items-start gap-2.5">
                                                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $rn->isUnread() ? 'bg-[#8C2518]' : 'bg-[#DDD4C0]' }}"></span>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-xs font-bold text-[#0B2538] leading-snug">{{ $rn->title }}</div>
                                                        @if ($rn->body)
                                                            <div class="text-[11px] text-[#5F6368] mt-0.5 leading-relaxed">{{ $rn->body }}</div>
                                                        @endif
                                                        <div class="text-[10px] text-[#5F6368] mt-1">{{ $rn->created_at->diffForHumans() }}</div>
                                                    </div>
                                                </div>
                                            </a>
                                        @empty
                                            <div class="px-5 py-12 text-center text-xs text-[#5F6368]">Belum ada notifikasi.</div>
                                        @endforelse
                                    </div>
                                    <a href="{{ route('dashboard.notifications.index') }}"
                                        class="block text-center py-3.5 text-xs font-bold text-[#0B2538] bg-[#FAF8F4] hover:bg-[#F2ECE0] border-t border-[#F2ECE0] shrink-0">
                                        Lihat notifikasi selengkapnya
                                    </a>
                                </aside>
                            </div>
                        </template>
                    </div>
                    <div class="flex items-center gap-2.5 p-1 pr-1.5 rounded-full bg-white border border-[#DDD4C0]/70 shadow-[0_1px_2px_rgba(16,35,50,0.05)]">
                        <a href="{{ route('dashboard.account.show') }}" class="flex items-center gap-2.5 group">
                            @if ($user?->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                                    class="w-8 h-8 rounded-full object-cover border border-[#DDD4C0] shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-full bg-[#0B2538] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $initials }}
                                </div>
                            @endif
                            <div class="hidden sm:block text-left pr-1">
                                <div class="text-xs font-semibold text-[#102332] group-hover:text-[#8C2518] transition leading-tight">{{ $user?->name }}</div>
                                <div class="text-[10.5px] text-[#5F6368] leading-tight">{{ $user?->role?->label() }}</div>
                            </div>
                        </a>
                        <form action="{{ route('logout') }}" method="POST"
                            data-confirm="Apakah Anda yakin ingin keluar dari sistem dashboard HIMATIF?"
                            data-confirm-title="Konfirmasi Keluar"
                            data-confirm-ok="Ya, Keluar"
                            data-confirm-variant="danger">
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
            <main class="flex-1 px-4 sm:px-8 lg:px-10 py-5 pb-24 lg:pb-8 max-w-7xl w-full mx-auto">
                @if (count($sectionTabs) > 0)
                    <div class="mb-6 overflow-x-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                        <nav aria-label="Submenu {{ $sectionLabel }}" class="inline-flex items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70">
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

                @if ($user && ! request()->routeIs('dashboard.notifications.*') && Route::has('dashboard.notifications.push.subscribe'))
                    @php
                        $bannerVapidKey = app(\App\Services\WebPushService::class)->getPublicKey();
                    @endphp
                    <div x-data="{
                            show: false,
                            busy: false,
                            msg: '',
                            isError: false,
                            vapidKey: @js($bannerVapidKey),
                            urlBase64ToUint8Array(base64String) {
                                const padding = '='.repeat((4 - base64String.length % 4) % 4);
                                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                                const rawData = window.atob(base64);
                                const outputArray = new Uint8Array(rawData.length);
                                for (let i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
                                return outputArray;
                            },
                            async init() {
                                if (!('serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window)) return;
                                if (Notification.permission === 'denied') return;
                                try {
                                    if (sessionStorage.getItem('himatif_push_banner_dismissed') === '1') return;
                                } catch (e) {}
                                try {
                                    const reg = await navigator.serviceWorker.ready;
                                    const sub = await reg.pushManager.getSubscription();
                                    if (!sub) this.show = true;
                                } catch (e) {}
                            },
                            dismiss() {
                                this.show = false;
                                try { sessionStorage.setItem('himatif_push_banner_dismissed', '1'); } catch (e) {}
                            },
                            async activate() {
                                this.busy = true;
                                this.msg = '';
                                this.isError = false;
                                try {
                                    const perm = await Notification.requestPermission();
                                    if (perm !== 'granted') {
                                        this.msg = 'Izin notifikasi ditolak di perangkat ini.';
                                        this.isError = true;
                                        return;
                                    }
                                    const reg = await navigator.serviceWorker.register('/sw.js');
                                    await navigator.serviceWorker.ready;
                                    let sub = await reg.pushManager.getSubscription();
                                    if (!sub) {
                                        sub = await reg.pushManager.subscribe({
                                            userVisibleOnly: true,
                                            applicationServerKey: this.urlBase64ToUint8Array(this.vapidKey),
                                        });
                                    }
                                    const json = sub.toJSON();
                                    const res = await fetch('{{ route('dashboard.notifications.push.subscribe') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                        },
                                        body: JSON.stringify({
                                            endpoint: json.endpoint,
                                            keys: json.keys,
                                            content_encoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
                                        }),
                                    });
                                    if (res.ok) {
                                        this.show = false;
                                    } else {
                                        this.msg = 'Gagal menyimpan langganan notifikasi.';
                                        this.isError = true;
                                    }
                                } catch (e) {
                                    this.msg = 'Gagal mengaktifkan notifikasi. Jika memakai Brave, aktifkan brave://settings/privacy lalu nyalakan Use Google services for push messaging. Pastikan juga bukan mode Incognito dan situs menggunakan HTTPS.';
                                    this.isError = true;
                                } finally {
                                    this.busy = false;
                                }
                            }
                        }"
                        x-show="show" x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-3"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-3"
                        class="fixed bottom-20 lg:bottom-5 right-4 sm:right-6 z-50 w-[calc(100%-2rem)] max-w-sm rounded-2xl bg-[#0B2538] text-[#FAF5EB] border border-white/15 p-4 shadow-xl">
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4 text-[#FAF5EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-sm font-bold leading-snug">Aktifkan Notifikasi</div>
                                    <button type="button" @click="dismiss()" aria-label="Tutup"
                                        class="text-[#C9D6E2] hover:text-white transition cursor-pointer -mt-0.5">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                                <p class="text-xs text-[#C9D6E2] mt-1 leading-relaxed">
                                    Terima peringatan instan untuk pesanan, revisi, dan giliran ACC di perangkat ini.
                                </p>
                                <p x-show="msg" x-cloak x-text="msg" :class="isError ? 'text-amber-300' : 'text-emerald-300'" class="text-[11px] font-semibold mt-1.5"></p>
                                <div class="flex items-center gap-2 mt-3">
                                    <button type="button" @click="activate()" :disabled="busy"
                                        class="px-3.5 py-1.5 rounded-full bg-[#8C2518] hover:bg-[#a62d1e] text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                                        <span x-text="busy ? 'Memproses...' : 'Aktifkan'"></span>
                                    </button>
                                    <button type="button" @click="dismiss()"
                                        class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-[#FAF5EB] text-xs font-semibold transition cursor-pointer">
                                        Nanti
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Mobile Native Bottom Navigation Bar (< lg) -->
    <nav aria-label="Navigasi bawah"
        class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#DDD4C0] px-3 pt-2 pb-[max(0.6rem,env(safe-area-inset-bottom))] shadow-[0_-8px_24px_-12px_rgba(11,37,56,0.16)]">
        <div class="max-w-md mx-auto grid grid-cols-4 gap-1">
            @if ($user?->isAdmin())
                @php
                    $mHome = request()->routeIs('dashboard.admin.index');
                @endphp
                <a href="{{ route('dashboard.admin.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $mHome ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    <span class="text-[10.5px]">Beranda</span>
                </a>
                <a href="{{ route('dashboard.admin.periods.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $isOrg ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span class="text-[10.5px]">Organisasi</span>
                </a>
                <a href="{{ route('dashboard.admin.elections.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $isPemilu ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-[10.5px]">Pemilu</span>
                </a>
                <button type="button" @click="sidebarOpen = true"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl text-[#5F6368] font-medium cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span class="text-[10.5px]">Menu</span>
                </button>
            @elseif ($user?->isExternal())
                <a href="{{ route('dashboard.external.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ request()->routeIs('dashboard.external.index') ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span class="text-[10.5px]">Beranda</span>
                </a>
                <a href="{{ route('dashboard.external.prokers.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ request()->routeIs('dashboard.external.prokers.*') ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span class="text-[10.5px]">Proker</span>
                </a>
                <a href="{{ route('dashboard.meetings.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ request()->routeIs('dashboard.meetings.*') ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="text-[10.5px]">Rapat</span>
                </a>
                <a href="{{ route('dashboard.account.show') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ request()->routeIs('dashboard.account.*') ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="text-[10.5px]">Akun</span>
                </a>
            @else
                @php
                    $mBeranda = request()->routeIs('dashboard.pengurus.index');
                    $mProker = request()->routeIs('dashboard.pengurus.prokers.*');
                    $mPlotting = request()->routeIs('dashboard.pengurus.plotting.*', 'dashboard.plotting.*');
                    $mAkun = request()->routeIs('dashboard.account.*');
                    $mPub = request()->routeIs('dashboard.publications.*');
                    $mModul = $isPemilu || $isIthings || $isPub || $isLayanan || $isOrg;
                    $mCanPlot = $user?->canParticipateInPlotting();
                @endphp
                <a href="{{ route('dashboard.pengurus.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $mBeranda ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span class="text-[10.5px]">Beranda</span>
                </a>
                @if ($mCanPlot)
                    <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                        class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $mProker ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                        <span class="text-[10.5px]">Proker</span>
                    </a>
                    <a href="{{ route('dashboard.pengurus.plotting.index') }}"
                        class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $mPlotting ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span class="text-[10.5px]">Plotting</span>
                    </a>
                @else
                    <a href="{{ $user?->isBphUmum() ? route('dashboard.plotting.index') : route('dashboard.publications.index') }}"
                        class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ ($user?->isBphUmum() ? $mPlotting : $mPub) ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                        <span class="text-[10.5px]">{{ $user?->isBphUmum() ? 'Plotting' : 'Publikasi' }}</span>
                    </a>
                    <a href="{{ route('dashboard.account.show') }}"
                        class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition {{ $mAkun ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span class="text-[10.5px]">Akun</span>
                    </a>
                @endif
                <button type="button" @click.stop="moduleSheetOpen = true"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition cursor-pointer {{ $mModul ? 'bg-[#F9ECEA] text-[#8C2518] font-bold' : 'text-[#5F6368] font-medium' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span class="text-[10.5px]">Modul</span>
                </button>
            @endif
        </div>
    </nav>

    <!-- Mobile Bottom Sheet: Modul Terbuka & Akun (< lg) -->
    <div x-show="moduleSheetOpen" x-cloak x-transition.opacity
        class="lg:hidden fixed inset-0 z-50 flex items-end bg-[#0B2538]/65 backdrop-blur-[2px]">
        <div @click.away="moduleSheetOpen = false"
            class="w-full bg-white rounded-t-[28px] border-t border-[#DDD4C0] px-5 pt-3 pb-[max(1.5rem,env(safe-area-inset-bottom))] max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl">
            <div class="flex justify-center">
                <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
            </div>

            <!-- Profile Summary -->
            <div class="flex items-center justify-between gap-3 rounded-2xl bg-[#0B2538] text-white p-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-white/15 text-white text-sm font-bold flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <div class="font-display font-bold text-sm truncate">{{ $user?->name }}</div>
                        <div class="flex items-center gap-2 text-[11px] text-[#AEBBCB] truncate">
                            <span>{{ $user?->role?->label() }}</span>
                            @if ($user?->nim)
                                <span class="px-1.5 py-0.5 rounded bg-white/10 font-mono text-[10px]">{{ $user->nim }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST"
                    data-confirm="Apakah Anda yakin ingin keluar dari sistem dashboard HIMATIF?"
                    data-confirm-title="Konfirmasi Keluar"
                    data-confirm-ok="Ya, Keluar"
                    data-confirm-variant="danger">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-full bg-[#8C2518] text-white text-xs font-bold cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>

            <!-- Unlocked Modules Grid -->
            <div class="space-y-2">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#5F6368]">{{ $user?->isExternal() ? 'Menu Panitia Eksternal' : 'Modul & Pintasan' }}</div>
                @if ($user?->isExternal())
                    <div class="grid grid-cols-2 gap-2.5 text-xs font-bold">
                        <a href="{{ route('dashboard.external.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Beranda
                        </a>
                        <a href="{{ route('dashboard.external.prokers.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Proker Saya
                        </a>
                        <a href="{{ route('dashboard.meetings.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Jadwal Rapat
                        </a>
                        <a href="{{ route('dashboard.account.show') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Akun Saya
                        </a>
                        <a href="{{ route('frontpage.homepage') }}" class="col-span-2 rounded-2xl bg-[#F2ECE0] p-3.5 text-[#102332]">
                            Website Publik &nearr;
                        </a>
                    </div>
                @else
                <div class="grid grid-cols-2 gap-2.5 text-xs font-bold">
                @if ($user?->canAccessPublicationTickets())
                    <a href="{{ route('dashboard.publications.index') }}" class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 p-3.5 text-[#8C2518]">
                        Publikasi Proker
                    </a>
                @endif
                    @if ($user?->isBphUmum())
                        <a href="{{ route('dashboard.plotting.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Plotting Proker
                        </a>
                    @endif
                    @if ($user?->canManagePemilu() && Route::has('dashboard.admin.elections.index'))
                        <a href="{{ route('dashboard.admin.elections.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Pemilu
                        </a>
                    @endif
                    @if ($user?->canManageIthings() && Route::has('dashboard.admin.ithings-orders.index'))
                        <a href="{{ route('dashboard.admin.ithings-orders.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            iThings
                        </a>
                    @endif
                    @if ($user?->canManagePublication() && Route::has('dashboard.admin.posts.index'))
                        <a href="{{ route('dashboard.admin.posts.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Berita &amp; Web
                        </a>
                    @endif
                    @if ($user?->canAccessForms() && Route::has('dashboard.admin.forms.index'))
                        <a href="{{ route('dashboard.admin.forms.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Formulir
                        </a>
                    @endif
                    @if ($user?->canManageFormsAndCertificates() && Route::has('dashboard.admin.certificates.index'))
                        <a href="{{ route('dashboard.admin.certificates.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            E-Sertifikat
                        </a>
                    @endif
                    @if ($user?->canManageShortUrls() && Route::has('dashboard.admin.short-urls.index'))
                        <a href="{{ route('dashboard.admin.short-urls.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Short URL
                        </a>
                    @endif
                    @if ($user?->isPemtek())
                        <a href="{{ route('dashboard.admin.users.index') }}" class="rounded-2xl bg-[#0B2538] text-white p-3.5">
                            Keanggotaan
                        </a>
                        <a href="{{ route('dashboard.admin.prokers.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Program Kerja
                        </a>
                    @endif
                    <a href="{{ route('dashboard.meetings.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                        Jadwal Rapat
                    </a>
                    <a href="{{ route('dashboard.archives.bank.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                        Arsip Proker
                    </a>
                    <a href="{{ route('dashboard.account.show') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                        Akun Saya
                    </a>
                    <a href="{{ route('dashboard.guide.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                        Panduan
                    </a>
                    @if ($user?->canViewAdoptionMonitor())
                        <a href="{{ route('dashboard.adoption.index') }}" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 text-[#0B2538]">
                            Status Akun
                        </a>
                    @endif
                    <a href="{{ route('frontpage.homepage') }}" class="rounded-2xl bg-[#F2ECE0] p-3.5 text-[#102332]">
                        Website Publik &nearr;
                    </a>
                </div>
                @endif
            </div>

            <button type="button" x-show="canInstallPwa" x-cloak @click="installPwa(); moduleSheetOpen = false"
                class="w-full py-3 rounded-full bg-[#8C2518] text-white text-xs font-bold cursor-pointer">
                Install Aplikasi HIMATIF ke Layar Utama
            </button>
        </div>
    </div>

    <!-- Global Confirmation Modal (replaces native browser confirm()) -->
    <div id="dash-confirm-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0B2538]/60 backdrop-blur-xs"
        role="dialog" aria-modal="true" aria-labelledby="dash-confirm-title">
        <div class="w-full max-w-md rounded-3xl bg-white border border-[#DDD4C0] shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <div class="p-6 space-y-3">
                <div class="flex items-start gap-3.5">
                    <div id="dash-confirm-icon" class="w-10 h-10 rounded-2xl bg-[#F9ECEA] text-[#8C2518] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 id="dash-confirm-title" class="font-display text-base font-bold text-[#0B2538]">Konfirmasi Tindakan</h3>
                        <p id="dash-confirm-message" class="mt-1 text-sm text-[#5F6368] leading-relaxed"></p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-[#FAF8F4] border-t border-[#F2ECE0] flex items-center justify-end gap-2.5">
                <button type="button" id="dash-confirm-cancel"
                    class="px-4 py-2 rounded-xl bg-white border border-[#DDD4C0] hover:bg-[#F2ECE0] text-[#102332] text-xs font-bold transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="dash-confirm-ok"
                    class="px-4 py-2 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-xs font-bold transition cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const modal = document.getElementById('dash-confirm-modal');
            const titleEl = document.getElementById('dash-confirm-title');
            const messageEl = document.getElementById('dash-confirm-message');
            const okBtn = document.getElementById('dash-confirm-ok');
            const cancelBtn = document.getElementById('dash-confirm-cancel');
            const iconEl = document.getElementById('dash-confirm-icon');
            if (!modal) return;

            let pendingForm = null;

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                pendingForm = null;
            };

            const openModal = (form) => {
                pendingForm = form;
                const message = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
                const title = form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
                const okText = form.getAttribute('data-confirm-ok') || 'Ya, Lanjutkan';
                const variant = form.getAttribute('data-confirm-variant') || 'danger';

                titleEl.textContent = title;
                messageEl.textContent = message;
                okBtn.textContent = okText;

                if (variant === 'primary') {
                    okBtn.className = 'px-4 py-2 rounded-xl bg-[#0B2538] hover:bg-[#102332] text-white text-xs font-bold transition cursor-pointer';
                    iconEl.className = 'w-10 h-10 rounded-2xl bg-sky-100 text-[#0B2538] flex items-center justify-center shrink-0';
                } else {
                    okBtn.className = 'px-4 py-2 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-xs font-bold transition cursor-pointer';
                    iconEl.className = 'w-10 h-10 rounded-2xl bg-[#F9ECEA] text-[#8C2518] flex items-center justify-center shrink-0';
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                okBtn.focus();
            };

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) return;
                if (!form.hasAttribute('data-confirm')) return;
                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }
                event.preventDefault();
                openModal(form);
            });

            okBtn.addEventListener('click', () => {
                if (!pendingForm) return;
                const formToSubmit = pendingForm;
                closeModal();
                formToSubmit.dataset.confirmed = 'true';
                if (typeof formToSubmit.requestSubmit === 'function') {
                    formToSubmit.requestSubmit();
                } else {
                    formToSubmit.submit();
                }
            });

            cancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) closeModal();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>

    <x-dashboard.onboarding-tour />

    @stack('scripts')
</body>

</html>
