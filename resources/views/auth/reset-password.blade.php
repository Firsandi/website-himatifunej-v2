<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIMATIF | Atur Password Baru</title>
    <meta name="theme-color" content="#0B2538">
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>
<body class="min-h-screen bg-[#FAF5EB] text-[#102332] flex items-center justify-center p-4 sm:p-8 antialiased">
    <div class="w-full max-w-md bg-white rounded-[32px] shadow-[0_24px_48px_-24px_rgba(16,35,50,0.22)] border border-[#DDD4C0]/70 p-6 sm:p-8 space-y-5">
        <div class="space-y-1">
            <div class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Pemulihan Akun</div>
            <h1 class="font-display text-2xl font-bold text-[#0B2538]">Atur Password Baru</h1>
            <p class="text-xs text-[#5F6368]">Gunakan minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ old('email', $email) }}">

            <x-dashboard.password-fields />

            <button type="submit"
                class="w-full rounded-full bg-[#8C2518] hover:bg-[#721D13] text-white font-semibold py-3 text-sm transition cursor-pointer">
                Simpan Password Baru &rarr;
            </button>
        </form>
    </div>
</body>
</html>
