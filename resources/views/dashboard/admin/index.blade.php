<x-dashboard.layout title="Admin Dashboard" header="Dashboard Admin">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-dashboard.stat-card label="Anggota Aktif" :value="$stats['users']" accent="navy" />
        <x-dashboard.stat-card label="Proker Aktif" :value="$stats['prokers']" accent="red" />
        <x-dashboard.stat-card label="Berita Terbit" :value="$stats['posts']" accent="green" />
        <x-dashboard.stat-card label="Produk iThings" :value="$stats['products']" accent="amber" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-extrabold text-[#002F49] mb-2">Periode Kepengurusan Aktif</h2>
            @if ($activePeriod)
                <p class="text-slate-700 font-semibold">{{ $activePeriod->name }}</p>
                <p class="text-xs text-slate-500 mt-1">Slug: {{ $activePeriod->slug }}</p>
            @else
                <p class="text-slate-500 text-sm">Belum ada periode aktif.</p>
            @endif
            <a href="{{ route('dashboard.admin.periods.index') }}"
                class="inline-block mt-4 text-sm font-bold text-[#910E19] hover:underline">
                Kelola Periode →
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-extrabold text-[#002F49] mb-2">Status Pemilu Aktif</h2>
            @if ($activeElection)
                <p class="text-slate-700 font-semibold">Pemilu HIMATIF {{ $activeElection->year }}</p>
                <p class="text-xs text-slate-500 mt-1">
                    Voting: {{ format_time_range($activeElection->voting_start_at, $activeElection->voting_end_at) }}
                </p>
            @else
                <p class="text-slate-500 text-sm">Belum ada pemilu aktif.</p>
            @endif
            @if (Route::has('dashboard.admin.elections.index'))
                <a href="{{ route('dashboard.admin.elections.index') }}"
                    class="inline-block mt-4 text-sm font-bold text-[#910E19] hover:underline">
                    Kelola Pemilu →
                </a>
            @endif
        </div>
    </div>
</x-dashboard.layout>
