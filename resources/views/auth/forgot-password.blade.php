<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIMATIF | Lupa Password</title>
    <meta name="theme-color" content="#0B2538">
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>
<body class="min-h-screen bg-[#FAF5EB] text-[#102332] flex items-center justify-center p-4 sm:p-8 antialiased">
    @php
        $initialCooldown = (int) session('cooldown', 0);
        $sentTo = session('reset_sent_to');
    @endphp
    <div class="w-full max-w-md bg-white rounded-[32px] shadow-[0_24px_48px_-24px_rgba(16,35,50,0.22)] border border-[#DDD4C0]/70 p-6 sm:p-8 space-y-5"
        x-data="{
            submitting: false,
            showHint: false,
            cooldown: {{ $initialCooldown }},
            init() {
                if (this.cooldown > 0) {
                    const timer = setInterval(() => {
                        this.cooldown--;
                        if (this.cooldown <= 0) clearInterval(timer);
                    }, 1000);
                }
            }
        }">
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-1">
                <div class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Pemulihan Akun</div>
                <h1 class="font-display text-2xl font-bold text-[#0B2538]">Lupa Password?</h1>
            </div>
            <button type="button" @click="showHint = !showHint"
                class="px-3 py-1.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[11px] font-bold text-[#0B2538] hover:border-[#8C2518]/50 transition cursor-pointer shrink-0">
                <span x-text="showHint ? 'Tutup Petunjuk' : 'Petunjuk'"></span>
            </button>
        </div>

        <div x-show="showHint" x-cloak x-transition
            class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-3.5 text-xs text-[#5F6368] space-y-1.5">
            <p><strong class="text-[#0B2538]">1.</strong> Masukkan NIM atau email kampus (<code>@mail.unej.ac.id</code>).</p>
            <p><strong class="text-[#0B2538]">2.</strong> Tautan reset (berlaku 60 menit) dikirim ke email kampus Anda.</p>
            <p><strong class="text-[#0B2538]">3.</strong> Lebih cepat: langsung klik <strong>Masuk dengan Email Kampus UNEJ</strong> di bawah tanpa perlu password.</p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 space-y-1.5">
                <div class="flex items-center gap-2 text-emerald-800 font-bold text-sm">
                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-xs flex items-center justify-center shrink-0">&check;</span>
                    <span>Tautan Reset Terkirim!</span>
                </div>
                <p class="text-xs text-emerald-800 leading-relaxed">{{ session('status') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST"
            @submit="if (submitting || cooldown > 0) { $event.preventDefault(); return; } submitting = true;"
            class="space-y-4">
            @csrf
            <div>
                <label for="identifier" class="block text-xs font-bold text-[#102332] mb-1.5">NIM atau Email Kampus UNEJ</label>
                <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required autofocus
                    placeholder="24241010xxxx atau 24241010xxxx@mail.unej.ac.id"
                    class="w-full rounded-2xl border border-[#DDD4C0] bg-[#FAF8F4] focus:bg-white px-4 py-3 text-sm outline-none focus:border-[#0B2538] transition">
            </div>

            <button type="submit"
                :disabled="submitting || cooldown > 0"
                class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-[#8C2518] hover:bg-[#721D13] disabled:bg-[#9CB0C1] disabled:cursor-not-allowed text-white font-semibold py-3 text-sm transition cursor-pointer">
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-text="submitting ? 'Mengirim tautan...' : (cooldown > 0 ? 'Kirim ulang dalam ' + cooldown + 'd' : 'Kirim Tautan Reset')"></span>
            </button>
        </form>

        @if (config('services.google.client_id') && config('services.google.client_secret'))
            <div class="flex items-center gap-3 text-xs text-[#5F6368]">
                <span class="h-px flex-1 bg-[#DDD4C0]"></span>
                <span>atau masuk instan</span>
                <span class="h-px flex-1 bg-[#DDD4C0]"></span>
            </div>
            <a href="{{ route('auth.google.redirect') }}"
                class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-white hover:bg-[#F2ECE0]/70 border border-[#DDD4C0] text-[#102332] font-semibold py-3.5 px-4 text-sm transition shadow-xs">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.44a5.51 5.51 0 0 1-2.39 3.62v3h3.87c2.26-2.09 3.57-5.16 3.57-8.86z" />
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.94-2.9l-3.87-3c-1.07.72-2.44 1.14-4.07 1.14-3.13 0-5.78-2.11-6.73-4.96H1.27v3.1A12 12 0 0 0 12 24z" />
                    <path fill="#FBBC05" d="M5.27 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.37-2.28V6.62H1.27A12 12 0 0 0 0 12c0 1.94.46 3.77 1.27 5.38l4-3.1z" />
                    <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.27 6.62l4 3.1c.95-2.85 3.6-4.96 6.73-4.96z" />
                </svg>
                <span>Masuk dengan Email Kampus UNEJ</span>
            </a>
        @endif

        <div class="text-center pt-1">
            <a href="{{ route('login') }}" class="text-xs font-bold text-[#0B2538] hover:underline">&larr; Kembali ke Login</a>
        </div>
    </div>
</body>
</html>
