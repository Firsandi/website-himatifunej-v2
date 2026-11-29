<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>HIMATIF | Login Dashboard</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>

<body class="min-h-screen bg-[#FEF9F1] text-[#002F49] flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl border border-slate-200/80 p-8">
        <div class="text-center mb-8">
            <a href="{{ route('frontpage.homepage') }}" class="inline-flex flex-col items-center gap-3">
                <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-16 h-16 object-contain">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#002F49] tracking-tight">HIMATIF UNEJ</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Masuk ke Dashboard Pengurus &amp; Admin</p>
                </div>
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="nama@himatif.test"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-[#002F49] focus:ring-2 focus:ring-[#002F49]/20 focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                <input id="password" type="password" name="password" required
                    placeholder="••••••••"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-[#002F49] focus:ring-2 focus:ring-[#002F49]/20 focus:outline-none">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 cursor-pointer text-slate-600">
                    <input type="checkbox" name="remember" value="1"
                        class="rounded border-slate-300 text-[#910E19] focus:ring-[#910E19]">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('frontpage.homepage') }}" class="text-[#002F49] font-semibold hover:underline">
                    ← Beranda
                </a>
            </div>

            <button type="submit"
                class="w-full py-3 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white font-bold text-sm transition cursor-pointer">
                Masuk Dashboard
            </button>
        </form>
    </div>
</body>

</html>
