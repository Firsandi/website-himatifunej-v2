<x-dashboard.layout title="Admin Dashboard" header="Dashboard Admin">
    <x-dashboard.page-header
        eyebrow="Ringkasan Organisasi"
        title="Dashboard Admin"
        description="Pantau statistik keanggotaan, program kerja, publikasi, serta status periode kabinet dan pemilu aktif." />

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-7">
        <x-dashboard.stat-card label="Anggota Aktif" :value="$stats['users']" accent="navy" hint="Pengurus & BPH terdaftar" tag="LIVE" :href="route('dashboard.admin.users.index')" />
        <x-dashboard.stat-card label="Proker Aktif" :value="$stats['prokers']" accent="maroon" hint="Berjalan di periode ini" tag="LIVE" :href="route('dashboard.pengurus.prokers.index')" />
        <x-dashboard.stat-card label="Berita Terbit" :value="$stats['posts']" accent="emerald" hint="Artikel & informasi publik" tag="LIVE" :href="route('dashboard.admin.posts.index')" />
        <x-dashboard.stat-card label="Produk iThings" :value="$stats['products']" accent="amber" hint="Katalog merchandise HIMATIF" tag="LIVE" :href="route('dashboard.admin.ithings-products.index')" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="dash-card rounded-[32px] p-7 flex flex-col justify-between gap-5">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="dash-badge dash-badge-info">Kabinet</span>
                    @if ($activePeriod)
                        <span class="dash-badge dash-badge-success">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Aktif
                        </span>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5F6368]">Periode Kepengurusan Aktif</p>
                    @if ($activePeriod)
                        <h2 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-1">{{ $activePeriod->name }}</h2>
                        <p class="text-xs text-[#5F6368] font-mono mt-1.5">slug: {{ $activePeriod->slug }}</p>
                    @else
                        <p class="text-[#5F6368] text-sm mt-2">Belum ada periode aktif.</p>
                    @endif
                </div>
            </div>
            <div class="pt-4 border-t border-[#F2ECE0]">
                <a href="{{ route('dashboard.admin.periods.index') }}" class="dash-btn dash-btn-secondary dash-btn-sm">
                    Kelola Periode &rarr;
                </a>
            </div>
        </div>

        <div class="dash-card rounded-[32px] p-7 flex flex-col justify-between gap-5">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="dash-badge dash-badge-danger">Demokrasi</span>
                    @if ($activeElection)
                        <span class="dash-badge dash-badge-success">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Aktif
                        </span>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5F6368]">Status Pemilu Aktif</p>
                    @if ($activeElection)
                        <h2 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-1">Pemilu HIMATIF {{ $activeElection->year }}</h2>
                        <p class="text-xs text-[#5F6368] mt-1.5">
                            Voting: {{ format_time_range($activeElection->voting_start_at, $activeElection->voting_end_at) }}
                        </p>
                    @else
                        <p class="text-[#5F6368] text-sm mt-2">Belum ada pemilu aktif.</p>
                    @endif
                </div>
            </div>
            @if (Route::has('dashboard.admin.elections.index'))
                <div class="pt-4 border-t border-[#F2ECE0]">
                    <a href="{{ route('dashboard.admin.elections.index') }}" class="dash-btn dash-btn-primary dash-btn-sm">
                        Kelola Pemilu &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-dashboard.layout>
