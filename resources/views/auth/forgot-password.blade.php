<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIMATIF | Lupa Password</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>
<body class="min-h-screen bg-[#FAF5EB] text-[#102332] flex items-center justify-center p-4 sm:p-8 antialiased">
    <div class="w-full max-w-md bg-white rounded-[32px] shadow-[0_24px_48px_-24px_rgba(16,35,50,0.22)] border border-[#DDD4C0]/70 p-7 sm:p-9 space-y-6">
        <div class="space-y-1.5">
            <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Pemulihan Akun</div>
            <h1 class="font-display text-2xl font-bold text-[#0B2538]">Lupa Password?</h1>
            <p class="text-sm text-[#5F6368]">Masukkan NIM atau email kampus UNEJ Anda untuk menerima tautan reset password.</p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 font-semibold">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="identifier" class="block text-xs font-bold text-[#102332] mb-1.5">NIM atau Email Kampus UNEJ</label>
                <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required autofocus
                    placeholder="24241010xxxx atau 24241010xxxx@mail.unej.ac.id"
                    class="w-full rounded-2xl border border-[#DDD4C0] bg-[#F2ECE0]/60 focus:bg-white px-4 py-3 text-sm outline-none focus:border-[#0B2538]">
            </div>
            <button type="submit"
                class="w-full rounded-full bg-[#8C2518] hover:bg-[#721D13] text-white font-semibold py-3 text-sm transition cursor-pointer">
                Kirim Tautan Reset Password &rarr;
            </button>
        </form>

        @if (config('services.google.client_id') && config('services.google.client_secret'))
            <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-4 space-y-2.5 text-center">
                <p class="text-xs text-[#5F6368]">Cara paling cepat tanpa menunggu email: langsung masuk dengan Google Kampus lalu ubah password di menu <strong>Akun Saya</strong>.</p>
                <a href="{{ route('auth.google.redirect') }}"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-full border border-[#DDD4C0] bg-white hover:bg-[#F2ECE0]/70 text-[#102332] font-semibold py-2.5 text-xs transition">
                    Masuk dengan Google (Email Kampus)
                </a>
            </div>
        @endif

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-xs font-bold text-[#0B2538] hover:underline">&larr; Kembali ke Halaman Login</a>
        </div>
    </div>
</body>
</html>
