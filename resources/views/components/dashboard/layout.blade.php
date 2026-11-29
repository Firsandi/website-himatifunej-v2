@props([
    'title' => 'Dashboard',
    'header' => 'Dashboard',
])

@php
    $user = auth()->user();
    $initials = strtoupper(substr($user?->name ?? 'AD', 0, 2));
    $navLink = fn (bool $active): string => $active
        ? 'bg-[#910E19] text-white shadow-xs'
        : 'text-white/75 hover:bg-white/10 hover:text-white';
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

<body class="bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 bg-slate-950/50 backdrop-blur-[1px] z-40 lg:hidden"></div>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-64 bg-[#002F49] text-white flex flex-col transition-transform duration-200 lg:static lg:translate-x-0 shrink-0 shadow-xl lg:shadow-none"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-9 h-9 object-contain">
                    <div>
                        <div class="font-extrabold text-base leading-tight tracking-wide group-hover:text-[#FEF9F1] transition">HIMATIF</div>
                        <div class="text-[10px] text-white/55 font-bold uppercase tracking-widest">Dashboard v2</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false"
                    class="lg:hidden w-8 h-8 rounded-lg flex items-center justify-center text-white/70 hover:bg-white/10 hover:text-white cursor-pointer">
                    ✕
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-[13px]">
                @if ($user?->isAdmin())
                    <div>
                        <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-white/45 mb-2">Utama</p>
                        <a href="{{ route('dashboard.admin.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold transition {{ $navLink(request()->routeIs('dashboard.admin.index')) }}">
                            <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6" />
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div>
                        <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-white/45 mb-2">Organisasi</p>
                        <div class="space-y-1">
                            <a href="{{ route('dashboard.admin.periods.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.periods.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Periode Kabinet</span>
                            </a>
                            <a href="{{ route('dashboard.admin.divisions.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.divisions.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span>Divisi</span>
                            </a>
                            <a href="{{ route('dashboard.admin.users.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.users.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Keanggotaan</span>
                            </a>
                            <a href="{{ route('dashboard.admin.prokers.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.prokers.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                <span>Program Kerja</span>
                            </a>
                            <a href="{{ route('dashboard.admin.posts.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.posts.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2" />
                                </svg>
                                <span>Berita / Blog</span>
                            </a>
                            <a href="{{ route('dashboard.admin.categories.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.categories.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                                <span>Kategori Berita</span>
                            </a>
                            @if (Route::has('dashboard.admin.review-alumni.index'))
                                <a href="{{ route('dashboard.admin.review-alumni.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.review-alumni.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                    </svg>
                                    <span>Review Alumni</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    @if (Route::has('dashboard.admin.elections.index'))
                        <div>
                            <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-white/45 mb-2">Pemilu &amp; Layanan</p>
                            <div class="space-y-1">
                                <a href="{{ route('dashboard.admin.elections.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.elections.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Pemilu</span>
                                </a>
                                <a href="{{ route('dashboard.admin.ithings-categories.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.ithings-categories.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    <span>Kategori iThings</span>
                                </a>
                                <a href="{{ route('dashboard.admin.ithings-products.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.ithings-products.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                    <span>Produk iThings</span>
                                </a>
                                <a href="{{ route('dashboard.admin.nim-records.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.nim-records.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                    </svg>
                                    <span>NIM Checker</span>
                                </a>
                                <a href="{{ route('dashboard.admin.short-urls.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.short-urls.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                    </svg>
                                    <span>Short URL</span>
                                </a>
                                <a href="{{ route('dashboard.admin.forms.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.forms.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Formulir (GForm)</span>
                                </a>
                                <a href="{{ route('dashboard.admin.certificates.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.certificates.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                    </svg>
                                    <span>E-Sertifikat</span>
                                </a>
                                <a href="{{ route('dashboard.admin.site-settings.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.admin.site-settings.*')) }}">
                                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Konten Halaman</span>
                                </a>
                            </div>
                        </div>
                    @endif
                @else
                    <div>
                        <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-white/45 mb-2">Pengurus</p>
                        <div class="space-y-1">
                            <a href="{{ route('dashboard.pengurus.index') }}"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold transition {{ $navLink(request()->routeIs('dashboard.pengurus.index')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6" />
                                </svg>
                                <span>Dashboard</span>
                            </a>
                            <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-semibold transition {{ $navLink(request()->routeIs('dashboard.pengurus.prokers.*')) }}">
                                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                <span>Proker Saya</span>
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            <div class="p-4 border-t border-white/10 text-xs text-white/65 space-y-1.5">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-2 hover:text-white font-semibold transition">
                    <span>&larr; Lihat Website Publik</span>
                </a>
                <div class="text-[11px] text-white/45">&copy; {{ date('Y') }} HIMATIF UNEJ</div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar -->
            <header class="bg-white/95 backdrop-blur-sm border-b border-slate-200/90 px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true"
                        class="lg:hidden w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-100 cursor-pointer shrink-0">
                        ☰
                    </button>
                    <h1 class="text-lg sm:text-xl font-extrabold text-[#002F49] truncate">{{ $header }}</h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden sm:flex items-center gap-2.5 pr-2 border-r border-slate-200">
                        <div class="text-right">
                            <div class="text-xs font-extrabold text-slate-800 leading-tight">{{ $user?->name }}</div>
                            <div class="text-[11px] text-slate-500 font-semibold">{{ $user?->role?->label() }}</div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-[#002F49] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-red-50 hover:text-[#910E19] text-slate-700 text-xs font-bold transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 p-4 sm:p-7 lg:p-8 max-w-7xl w-full mx-auto">
                <x-dashboard.alert />

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
