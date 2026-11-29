<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIMATIF | Login Dashboard</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>

<body class="min-h-screen bg-[#FEF9F1] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
        <div class="bg-[#002F49] px-8 py-8 text-center text-white">
            <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-16 h-16 mx-auto mb-3 object-contain">
            <h1 class="text-2xl font-extrabold tracking-wide">HIMATIF</h1>
            <p class="text-sm text-white/80 mt-1">Masuk ke Dashboard Organisasi</p>
        </div>

        <form action="{{ route('login.attempt') }}" method="POST" class="p-8 space-y-5">
            @csrf

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="block text-sm font-bold text-[#002F49] mb-1.5">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    placeholder="nama@himatif.id"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-[#002F49] focus:ring-2 focus:ring-[#002F49]/20 outline-none">
            </div>

            <div x-data="{ showPassword: false }">
                <label for="password" class="block text-sm font-bold text-[#002F49] mb-1.5">Password</label>
                <div class="relative">
                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-300 pl-4 pr-11 py-2.5 text-sm text-slate-900 focus:border-[#002F49] focus:ring-2 focus:ring-[#002F49]/20 outline-none">
                    <button type="button" @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                        :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                        class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-[#002F49] transition cursor-pointer focus:outline-none">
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
                <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                        class="rounded border-slate-300 text-[#910E19] focus:ring-[#910E19]">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('frontpage.homepage') }}" class="text-[#002F49] font-semibold hover:underline">
                    Kembali ke Beranda
                </a>
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white font-bold py-3 text-sm transition cursor-pointer shadow-md">
                Masuk
            </button>
        </form>
    </div>
</body>

</html>
