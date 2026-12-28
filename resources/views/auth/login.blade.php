<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIMATIF | Masuk</title>
    <meta name="theme-color" content="#0B2538">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="HIMATIF">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/pwa-192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
    @stack('styles')
</head>

<body class="min-h-screen bg-[#FAF5EB] text-[#102332] antialiased">
    <x-frontpage.splash-screen
        session-key="himatif_login_splash_seen_v1"
        :mobile-only="true"
        :replay-on-reload="true" />
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        <!-- Left Full-Height Brand Showcase (Desktop) -->
        <aside class="hidden lg:flex lg:col-span-5 relative bg-[#0B2538] text-white p-10 xl:p-14 flex-col justify-between overflow-hidden">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                <div class="absolute inset-0 opacity-20"
                    style="background-image: linear-gradient(to right, rgba(250, 245, 235, 0.09) 1px, transparent 1px), linear-gradient(to bottom, rgba(250, 245, 235, 0.09) 1px, transparent 1px); background-size: 40px 40px;"></div>
                <div class="absolute -bottom-28 -right-24 w-96 h-96 rounded-full blur-3xl opacity-45"
                    style="background: radial-gradient(circle, rgba(140, 37, 24, 0.75) 0%, rgba(140, 37, 24, 0) 70%);"></div>
                <div class="absolute -top-24 -left-24 w-80 h-80 rounded-full blur-3xl opacity-30"
                    style="background: radial-gradient(circle, rgba(230, 222, 200, 0.35) 0%, rgba(230, 222, 200, 0) 70%);"></div>
            </div>

            <!-- Brand Mark -->
            <a href="{{ route('frontpage.homepage') }}" class="relative inline-flex items-center gap-3 w-fit group">
                <span class="w-11 h-11 rounded-2xl bg-[#FAF5EB] p-2 flex items-center justify-center shadow-sm ring-4 ring-white/10 group-hover:scale-[1.03] transition">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                </span>
                <div>
                    <div class="font-display font-bold text-lg leading-none tracking-tight text-white">HIMATIF UNEJ</div>
                    <div class="text-[10.5px] font-semibold uppercase tracking-[0.16em] text-[#B9CAD8] mt-1">Teknologi Informasi</div>
                </div>
            </a>

            <!-- Editorial Headline & Feature Highlights -->
            <div class="relative space-y-8 my-10">
                <div class="space-y-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#8C2518] text-white text-[10.5px] font-bold uppercase tracking-[0.14em]">
                        Portal Internal V2
                    </span>
                    <h2 class="font-display text-3xl xl:text-4xl font-bold tracking-tight leading-[1.15] text-white">
                        Satu portal terpadu untuk seluruh operasional HIMATIF.
                    </h2>
                    <p class="text-sm text-[#B9CAD8] leading-relaxed max-w-md">
                        Kelola kepengurusan, kepanitiaan proker, publikasi, jadwal rapat, hingga layanan mahasiswa dalam satu tempat yang rapi.
                    </p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center gap-3.5 rounded-2xl bg-white/[0.06] border border-white/10 px-4 py-3 backdrop-blur-xs">
                        <span class="w-9 h-9 rounded-xl bg-[#FAF5EB]/15 text-[#E6DEC8] flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Organisasi &amp; Plotting Proker</div>
                            <div class="text-[11px] text-[#B9CAD8]">Struktur pengurus, panitia eksternal, jobdesk, dan arsip.</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 rounded-2xl bg-white/[0.06] border border-white/10 px-4 py-3 backdrop-blur-xs">
                        <span class="w-9 h-9 rounded-xl bg-[#FAF5EB]/15 text-[#E6DEC8] flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                            </svg>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Publikasi Proker &amp; Jadwal Upload</div>
                            <div class="text-[11px] text-[#B9CAD8]">Review konten 7 tahap, diskusi revisi, dan kalender share IG/WA.</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 rounded-2xl bg-white/[0.06] border border-white/10 px-4 py-3 backdrop-blur-xs">
                        <span class="w-9 h-9 rounded-xl bg-[#FAF5EB]/15 text-[#E6DEC8] flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Formulir, E-Sertifikat &amp; Pemilu</div>
                            <div class="text-[11px] text-[#B9CAD8]">Pendaftaran proker, sertifikat otomatis, iThings, dan bilik suara.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Caption -->
            <div class="relative text-xs text-[#9CB0C1] font-medium">
                HIMATIF Fakultas Ilmu Komputer, Universitas Jember
            </div>
        </aside>

        <!-- Right Spacious Clean Form Area -->
        <main class="lg:col-span-7 flex flex-col justify-between lg:justify-center min-h-screen px-5 sm:px-10 py-7 bg-[#FAF5EB]">
            <!-- Top Navigation Bar (Mobile Only) -->
            <div class="flex items-center justify-between lg:hidden">
                <a href="{{ route('frontpage.homepage') }}" class="inline-flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#DDD4C0] p-1.5 flex items-center justify-center">
                        <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                    </span>
                    <span class="font-display font-bold text-base text-[#0B2538]">HIMATIF UNEJ</span>
                </a>
            </div>

            <!-- Centered Precision Card Form -->
            <div class="w-full max-w-[440px] mx-auto my-auto py-6 lg:py-0">
                <div class="rounded-3xl bg-white/85 sm:bg-white border border-[#DDD4C0]/80 shadow-[0_20px_50px_-24px_rgba(11,37,56,0.16)] p-6 sm:p-8 space-y-6">
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Portal Pengurus &amp; Panitia</div>
                        <h1 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#0B2538]">Masuk ke Dashboard</h1>
                        <p class="text-sm text-[#5F6368] leading-relaxed">Gunakan Email Kampus UNEJ (@mail.unej.ac.id) atau NIM terdaftar.</p>
                    </div>

                    @if (session('status'))
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs sm:text-sm text-emerald-800 font-semibold">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-xs sm:text-sm text-[#8C2518] font-semibold">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @if (config('services.google.client_id') && config('services.google.client_secret'))
                        <a href="{{ route('auth.google.redirect') }}"
                            class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#FAF8F4] hover:bg-[#F2ECE0] border border-[#DDD4C0] text-[#102332] font-semibold py-3.5 px-4 text-sm transition shadow-xs">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.44a5.51 5.51 0 0 1-2.39 3.62v3h3.87c2.26-2.09 3.57-5.16 3.57-8.86z" />
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.94-2.9l-3.87-3c-1.07.72-2.44 1.14-4.07 1.14-3.13 0-5.78-2.11-6.73-4.96H1.27v3.1A12 12 0 0 0 12 24z" />
                                <path fill="#FBBC05" d="M5.27 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.37-2.28V6.62H1.27A12 12 0 0 0 0 12c0 1.94.46 3.77 1.27 5.38l4-3.1z" />
                                <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.27 6.62l4 3.1c.95-2.85 3.6-4.96 6.73-4.96z" />
                            </svg>
                            <span>Masuk dengan Email Kampus UNEJ</span>
                        </a>

                        <div class="flex items-center gap-3 text-xs text-[#5F6368]">
                            <span class="h-px flex-1 bg-[#E5DEC9]"></span>
                            <span>atau pakai NIM / password</span>
                            <span class="h-px flex-1 bg-[#E5DEC9]"></span>
                        </div>
                    @endif

                    <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="block text-xs font-bold text-[#102332] mb-1.5">Email Kampus atau NIM</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#5F6368]">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <input id="email" type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                    placeholder="24241010xxxx atau email@mail.unej.ac.id"
                                    class="w-full rounded-2xl border border-[#DDD4C0] bg-[#FAF8F4]/50 focus:bg-white pl-10 pr-4 py-3 text-sm text-[#102332] placeholder:text-[#5F6368]/70 focus:border-[#0B2538] focus:ring-4 focus:ring-[#0B2538]/10 outline-none transition">
                            </div>
                        </div>

                        <div x-data="{ showPassword: false }">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-[#102332]">Password</label>
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#8C2518] hover:underline">
                                    Lupa password?
                                </a>
                            </div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#5F6368]">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </span>
                                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="w-full rounded-2xl border border-[#DDD4C0] bg-[#FAF8F4]/50 focus:bg-white pl-10 pr-11 py-3 text-sm text-[#102332] placeholder:text-[#5F6368]/70 focus:border-[#0B2538] focus:ring-4 focus:ring-[#0B2538]/10 outline-none transition">
                                <button type="button" @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-[#5F6368] hover:text-[#0B2538] transition cursor-pointer focus:outline-none">
                                    <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-[#5F6368] cursor-pointer">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                                class="rounded border-[#DDD4C0] text-[#8C2518] focus:ring-[#8C2518]">
                            <span>Ingat saya</span>
                        </label>

                        <div class="space-y-2.5 pt-1">
                            <button type="submit"
                                class="w-full rounded-2xl bg-[#8C2518] hover:bg-[#721D13] text-white font-semibold py-3.5 text-sm transition cursor-pointer shadow-[0_10px_24px_-10px_rgba(140,37,24,0.6)]">
                                Masuk
                            </button>

                            <a href="{{ route('frontpage.homepage') }}"
                                class="w-full inline-flex items-center justify-center rounded-2xl bg-[#FAF8F4] hover:bg-[#F2ECE0] border border-[#DDD4C0] text-[#0B2538] font-bold py-3 px-4 text-xs transition">
                                Kembali ke Beranda
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Mobile Footer -->
            <div class="text-center text-[11px] text-[#5F6368] lg:hidden">
                HIMATIF Fakultas Ilmu Komputer, Universitas Jember
            </div>
        </main>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>

</html>
