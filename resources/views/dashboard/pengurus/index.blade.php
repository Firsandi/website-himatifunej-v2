<x-dashboard.layout title="Dashboard Pengurus" header="Dashboard Pengurus">
    <div class="dash-card p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="dash-badge dash-badge-danger">Selamat Datang</span>
            <h2 class="text-xl font-extrabold text-[#002F49] mt-2">{{ $user->name }}</h2>
            <p class="text-sm text-slate-500 mt-0.5">
                {{ $user->email }}
                @if ($user->nim)
                    &middot; <span class="font-mono">NIM {{ $user->nim }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="dash-btn dash-btn-primary">
            Kelola Proker Saya &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <x-dashboard.stat-card
            label="Program Kerja Terkait"
            :value="$myProkerCount"
            accent="navy"
            hint="Total program kerja di divisi Anda atau yang mencantumkan Anda sebagai panitia." />

        <div class="dash-card p-6 flex flex-col justify-between gap-4">
            <div>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Akses Cepat</p>
                <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                    Perbarui informasi proker, link pendaftaran, dokumentasi, dan susunan kepanitiaan langsung dari menu Proker Saya.
                </p>
            </div>
            <div class="pt-3 border-t border-slate-100">
                <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-extrabold text-[#910E19] hover:underline">
                    Buka Daftar Proker &rarr;
                </a>
            </div>
        </div>
    </div>
</x-dashboard.layout>
