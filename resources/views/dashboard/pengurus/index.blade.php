<x-dashboard.layout title="Dashboard Pengurus" header="Dashboard Pengurus">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#910E19]">Selamat Datang</p>
            <h2 class="text-xl font-extrabold text-slate-900 mt-1">{{ $user->name }}</h2>
            <p class="text-sm text-slate-600 mt-1">
                {{ $user->email }}
                @if ($user->nim)
                    &middot; NIM {{ $user->nim }}
                @endif
            </p>
        </div>
        <a href="{{ route('dashboard.pengurus.prokers.index') }}"
            class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-bold transition">
            Kelola Proker Saya &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Program Kerja Terkait</p>
            <p class="text-3xl font-extrabold text-[#013049] mt-2">{{ $myProkerCount }}</p>
            <p class="text-xs text-slate-500 mt-2">Total program kerja di divisi Anda atau yang mencantumkan Anda sebagai panitia.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Akses Cepat</p>
                <p class="text-sm text-slate-600 mt-2">Perbarui informasi proker, link pendaftaran, dokumentasi, dan susunan kepanitiaan langsung dari menu Proker Saya.</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                    class="text-sm font-bold text-[#910E19] hover:underline">
                    Buka Daftar Proker &rarr;
                </a>
            </div>
        </div>
    </div>
</x-dashboard.layout>

