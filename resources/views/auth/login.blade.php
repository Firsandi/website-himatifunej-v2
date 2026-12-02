<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIMATIF | Login Dashboard</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>

<body class="min-h-screen bg-[#FAF5EB] text-[#102332] flex items-center justify-center p-4 sm:p-8 antialiased">
    <div class="w-full max-w-4xl bg-white rounded-[36px] shadow-[0_1px_2px_rgba(16,35,50,0.05),0_24px_48px_-24px_rgba(16,35,50,0.22)] border border-[#DDD4C0]/70 overflow-hidden grid grid-cols-1 md:grid-cols-12">
        <!-- Left Brand Panel (PDH Navy + Maroon) -->
        <div class="md:col-span-5 bg-[#0B2538] text-white p-8 sm:p-10 flex flex-col justify-between gap-8">
            <div class="space-y-5">
                <div class="flex items-center gap-3">
                    <span class="w-11 h-11 rounded-full bg-[#FAF5EB] p-1.5 flex items-center justify-center shrink-0">
                        <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                    </span>
                    <span class="px-3.5 py-1.5 rounded-full bg-[#8C2518] text-white text-[10px] font-bold uppercase tracking-[0.14em]">
                        Himpunan Mahasiswa
                    </span>
                </div>

                <div>
                    <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight leading-[1.08] text-white">
                        TEKNOLOGI INFORMASI
                    </h1>
                    <p class="text-sm text-[#9CB0C1] mt-3 leading-relaxed">
                        Portal internal manajemen organisasi, program kerja, publikasi, dan pemilu HIMATIF Universitas Jember.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/[0.08] px-4 py-3 text-xs font-medium text-[#E6DEC8]">
                Fakultas Ilmu Komputer &middot; Universitas Jember
            </div>
        </div>

        <!-- Right Form Panel -->
        <div class="md:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
            <div class="mb-7 space-y-1.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Portal Internal</div>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#102332] tracking-tight">Masuk ke Dashboard</h2>
                <p class="text-sm text-[#5F6368]">Gunakan akun pengurus atau administrator terdaftar.</p>
            </div>

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-5">
                @csrf

                @if ($errors->any())
                    <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label for="email" class="block text-xs font-bold text-[#102332] mb-1.5">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        placeholder="nama@himatif.id"
                        class="w-full rounded-2xl border border-[#DDD4C0] bg-[#F2ECE0]/60 focus:bg-white px-4 py-3 text-sm text-[#102332] placeholder:text-[#5F6368]/70 focus:border-[#0B2538] focus:ring-4 focus:ring-[#0B2538]/10 outline-none transition">
                </div>

                <div x-data="{ showPassword: false }">
                    <label for="password" class="block text-xs font-bold text-[#102332] mb-1.5">Password</label>
                    <div class="relative">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full rounded-2xl border border-[#DDD4C0] bg-[#F2ECE0]/60 focus:bg-white pl-4 pr-11 py-3 text-sm text-[#102332] placeholder:text-[#5F6368]/70 focus:border-[#0B2538] focus:ring-4 focus:ring-[#0B2538]/10 outline-none transition">
                        <button type="button" @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                            :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-[#5F6368] hover:text-[#0B2538] transition cursor-pointer focus:outline-none">
                            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-[#5F6368] cursor-pointer">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                            class="rounded border-[#DDD4C0] text-[#8C2518] focus:ring-[#8C2518]">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('frontpage.homepage') }}" class="text-[#0B2538] font-semibold hover:underline">
                        Kembali ke Beranda
                    </a>
                </div>

                <button type="submit"
                    class="w-full rounded-full bg-[#8C2518] hover:bg-[#721D13] text-white font-semibold py-3.5 text-sm transition cursor-pointer shadow-sm">
                    Masuk ke Dashboard &rarr;
                </button>
            </form>
        </div>
    </div>
</body>

</html>
