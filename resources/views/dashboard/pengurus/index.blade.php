<x-dashboard.layout title="Dashboard Pengurus" header="Dashboard Pengurus">
    <div class="dash-card rounded-[32px] p-7 sm:p-8 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
        <div class="space-y-2">
            <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[11px]">Selamat Datang Kembali</span>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#102332] tracking-tight">{{ $user->name }}</h2>
            <p class="text-sm text-[#5F6368] font-mono">
                {{ $user->email }}
                @if ($user->nim)
                    &middot; NIM {{ $user->nim }}
                @endif
            </p>
        </div>
        <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="dash-btn dash-btn-primary shrink-0">
            Kelola Proker Saya &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <x-dashboard.stat-card
            label="Program Kerja Terkait"
            :value="$myProkerCount"
            accent="navy"
            tag="PROKER"
            hint="Total program kerja di divisi Anda atau yang mencantumkan Anda sebagai panitia." />

        <div class="rounded-[32px] bg-[#E6DEC8] border border-[#DDD4C0] shadow-[0_1px_2px_rgba(16,35,50,0.04),0_18px_40px_-26px_rgba(16,35,50,0.20)] p-7 flex flex-col justify-between gap-5">
            <div class="space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0B2538]">Akses Cepat Pengurus</p>
                <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight">Pembaruan Data Proker</h3>
                <p class="text-sm text-[#102332]/80 leading-relaxed">
                    Perbarui informasi proker, link pendaftaran, dokumentasi, dan susunan kepanitiaan langsung dari menu Proker Saya.
                </p>
            </div>
            <div>
                <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="dash-btn dash-btn-secondary dash-btn-sm">
                    Buka Daftar Proker &rarr;
                </a>
            </div>
        </div>
    </div>
</x-dashboard.layout>
