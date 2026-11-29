@props([
    'title' => 'Dashboard',
    'header' => 'Dashboard',
])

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
            class="fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-64 bg-[#002F49] text-white flex flex-col transition-transform duration-200 lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="px-6 py-5 border-b border-white/10 flex items-center justify-between">
                <a href="{{ route('frontpage.homepage') }}" class="flex items-center gap-3">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-9 h-9 object-contain">
                    <div>
                        <div class="font-extrabold text-lg leading-tight tracking-wide">HIMATIF</div>
                        <div class="text-[11px] text-white/60 uppercase tracking-wider">Dashboard v2</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-white/70 hover:text-white">
                    ✕
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-6 text-sm">
                @if (auth()->user()?->isAdmin())
                    <div>
                        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-white/50 mb-2">Utama</p>
                        <a href="{{ route('dashboard.admin.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition {{ request()->routeIs('dashboard.admin.index') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div>
                        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-white/50 mb-2">Organisasi</p>
                        <div class="space-y-1">
                            <a href="{{ route('dashboard.admin.periods.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.periods.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Periode Kabinet</span>
                            </a>
                            <a href="{{ route('dashboard.admin.divisions.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.divisions.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Divisi</span>
                            </a>
                            <a href="{{ route('dashboard.admin.users.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.users.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Keanggotaan</span>
                            </a>
                            <a href="{{ route('dashboard.admin.prokers.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.prokers.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Program Kerja</span>
                            </a>
                            <a href="{{ route('dashboard.admin.posts.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.posts.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Berita / Blog</span>
                            </a>
                            <a href="{{ route('dashboard.admin.categories.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.categories.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Kategori Berita</span>
                            </a>
                            @if (Route::has('dashboard.admin.review-alumni.index'))
                                <a href="{{ route('dashboard.admin.review-alumni.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.review-alumni.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Review Alumni</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    @if (Route::has('dashboard.admin.elections.index'))
                        <div>
                            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-white/50 mb-2">Pemilu &amp; Layanan</p>
                            <div class="space-y-1">
                                <a href="{{ route('dashboard.admin.elections.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.elections.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Pemilu</span>
                                </a>
                                <a href="{{ route('dashboard.admin.ithings-categories.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.ithings-categories.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Kategori iThings</span>
                                </a>
                                <a href="{{ route('dashboard.admin.ithings-products.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.ithings-products.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Produk iThings</span>
                                </a>
                                <a href="{{ route('dashboard.admin.nim-records.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.nim-records.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>NIM Checker</span>
                                </a>
                                <a href="{{ route('dashboard.admin.short-urls.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.short-urls.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Short URL</span>
                                </a>
                                <a href="{{ route('dashboard.admin.forms.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.forms.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Formulir (GForm)</span>
                                </a>
                                <a href="{{ route('dashboard.admin.certificates.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.certificates.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>E-Sertifikat</span>
                                </a>
                                <a href="{{ route('dashboard.admin.site-settings.index') }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.admin.site-settings.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                    <span>Konten Halaman</span>
                                </a>
                            </div>
                        </div>
                    @endif
                @else
                    <div>
                        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-white/50 mb-2">Pengurus</p>
                        <div class="space-y-1">
                            <a href="{{ route('dashboard.pengurus.index') }}"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition {{ request()->routeIs('dashboard.pengurus.index') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Dashboard</span>
                            </a>
                            <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('dashboard.pengurus.prokers.*') ? 'bg-[#910E19] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                <span>Proker Saya</span>
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            <div class="p-4 border-t border-white/10 text-xs text-white/70">
                <a href="{{ route('frontpage.homepage') }}" class="block hover:text-white mb-2 font-semibold">
                    ← Lihat Website Publik
                </a>
                <div>© {{ date('Y') }} HIMATIF UNEJ</div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar -->
            <header class="bg-white border-b border-slate-200 px-4 sm:px-8 py-4 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">
                        ☰
                    </button>
                    <h1 class="text-xl font-extrabold text-[#002F49] truncate">{{ $header }}</h1>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right hidden sm:block">
                        <div class="text-sm font-bold text-slate-800">{{ auth()->user()?->name }}</div>
                        <div class="text-xs text-slate-500">{{ auth()->user()?->role?->label() }}</div>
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
            <main class="flex-1 p-4 sm:p-8 max-w-7xl w-full mx-auto">
                <x-dashboard.alert />

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
