<x-dashboard.layout title="Admin Dashboard" header="Dashboard Admin">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-7">
        <x-dashboard.stat-card label="Anggota Aktif" :value="$stats['users']" accent="navy" />
        <x-dashboard.stat-card label="Proker Aktif" :value="$stats['prokers']" accent="red" />
        <x-dashboard.stat-card label="Berita Terbit" :value="$stats['posts']" accent="green" />
        <x-dashboard.stat-card label="Produk iThings" :value="$stats['products']" accent="amber" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="dash-card p-6 flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="dash-badge dash-badge-info">Kabinet</span>
                    @if ($activePeriod)
                        <span class="dash-badge dash-badge-success">Aktif</span>
                    @endif
                </div>
                <h2 class="text-base font-extrabold text-[#002F49]">Periode Kepengurusan Aktif</h2>
                @if ($activePeriod)
                    <p class="text-lg font-extrabold text-slate-900 mt-1">{{ $activePeriod->name }}</p>
                    <p class="text-xs text-slate-500 font-mono mt-0.5">Slug: {{ $activePeriod->slug }}</p>
                @else
                    <p class="text-slate-500 text-sm mt-1">Belum ada periode aktif.</p>
                @endif
            </div>
            <div class="pt-3 border-t border-slate-100">
                <a href="{{ route('dashboard.admin.periods.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-extrabold text-[#910E19] hover:underline">
                    Kelola Periode &rarr;
                </a>
            </div>
        </div>

        <div class="dash-card p-6 flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="dash-badge dash-badge-warning">Demokrasi</span>
                    @if ($activeElection)
                        <span class="dash-badge dash-badge-success">Aktif</span>
                    @endif
                </div>
                <h2 class="text-base font-extrabold text-[#002F49]">Status Pemilu Aktif</h2>
                @if ($activeElection)
                    <p class="text-lg font-extrabold text-slate-900 mt-1">Pemilu HIMATIF {{ $activeElection->year }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Voting: {{ format_time_range($activeElection->voting_start_at, $activeElection->voting_end_at) }}
                    </p>
                @else
                    <p class="text-slate-500 text-sm mt-1">Belum ada pemilu aktif.</p>
                @endif
            </div>
            @if (Route::has('dashboard.admin.elections.index'))
                <div class="pt-3 border-t border-slate-100">
                    <a href="{{ route('dashboard.admin.elections.index') }}"
                        class="inline-flex items-center gap-1 text-xs font-extrabold text-[#910E19] hover:underline">
                        Kelola Pemilu &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-dashboard.layout>
