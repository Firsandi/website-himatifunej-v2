@props(['election', 'active' => 'overview'])

@php
    $phase = app(\App\Services\ElectionService::class)->getPhase($election);
    $phaseMeta = match ($phase) {
        'notstarted' => ['label' => 'Belum Dimulai', 'class' => 'border-[#C5CCD6] text-[#3E4A5C]'],
        'campaign' => ['label' => 'Masa Kampanye', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
        'voting' => ['label' => 'Voting Berlangsung', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-700'],
        default => ['label' => 'Selesai', 'class' => 'border-[#C5CCD6] text-[#3E4A5C]'],
    };

    $eyebrow = match ($active) {
        'candidates' => 'MANAJEMEN KANDIDAT',
        'settings' => 'PENGATURAN VOTE & JADWAL',
        'voters' => 'DAFTAR PEMILIH TETAP (DPT)',
        'tps' => 'OPERATOR TPS & BILIK SUARA',
        default => auth()->user()?->canViewPemiluResults() ? 'RINGKASAN & HASIL PEMILU' : 'RINGKASAN PEMILU',
    };

    $tabs = [
        [
            'key' => 'overview',
            'label' => 'Ringkasan',
            'href' => route('dashboard.admin.elections.show', $election),
        ],
        [
            'key' => 'candidates',
            'label' => 'Kandidat',
            'href' => route('dashboard.admin.elections.candidates.index', $election),
        ],
        [
            'key' => 'settings',
            'label' => 'Pengaturan Vote',
            'href' => route('dashboard.admin.elections.settings.edit', $election),
        ],
        [
            'key' => 'voters',
            'label' => 'Pemilih (DPT)',
            'href' => route('dashboard.admin.elections.voters.index', $election),
        ],
        [
            'key' => 'tps',
            'label' => 'TPS & Kiosk',
            'href' => route('dashboard.admin.elections.tps.index', $election),
        ],
    ];
@endphp

<div class="space-y-6">
    <!-- Top bar -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('dashboard.admin.elections.index') }}"
            class="inline-flex items-center gap-2.5 text-sm font-medium text-[#5F6368] hover:text-[#102332] transition">
            <span aria-hidden="true" class="w-9 h-9 rounded-full bg-white flex items-center justify-center text-[#0B2538] shadow-xs border border-[#DDD4C0]/80">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7" />
                </svg>
            </span>
            <span>Daftar Periode</span>
        </a>

        <a href="{{ route('dashboard.admin.elections.kiosk.index', ['election_id' => $election->id]) }}" target="_blank" rel="noopener noreferrer"
            class="inline-flex items-center gap-2 h-10 px-4 rounded-full bg-white border border-[#DDD4C0] hover:border-[#0B2538] text-xs font-semibold text-[#0B2538] transition shadow-xs">
            <svg class="w-4 h-4 text-[#5F6368]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <rect x="2" y="3" width="20" height="14" rx="2" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8M12 17v4" />
            </svg>
            <span>Layar Kiosk</span>
            <svg class="w-3.5 h-3.5 text-[#5F6368]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10v10M7 17 17 7" />
            </svg>
        </a>
    </div>

    <!-- Page header -->
    <header class="space-y-2.5">
        <div class="text-[11px] font-bold tracking-[0.16em] uppercase text-[#8C2518]">
            {{ $eyebrow }}
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#102332]">
                Pemilu {{ $election->year }}
            </h2>
            <span class="inline-flex items-center h-7 px-3 rounded-full border text-xs font-semibold {{ $phaseMeta['class'] }}">
                {{ $phaseMeta['label'] }}
            </span>
            @if ($election->is_active)
                <span class="inline-flex items-center gap-1.5 h-7 px-3 rounded-full bg-[#0B2538] text-white text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                    Periode Aktif
                </span>
            @endif
        </div>
        @if ($election->theme)
            <p class="max-w-2xl text-sm text-[#5F6368] leading-relaxed">
                {{ $election->theme }}
            </p>
        @endif
    </header>

    <!-- Segmented Pill Tabs + Optional Slot -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <nav aria-label="Bagian pemilu" class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
            @foreach ($tabs as $tab)
                @php
                    $isActive = $active === $tab['key'];
                @endphp
                <a href="{{ $tab['href'] }}"
                    class="inline-flex items-center h-9 px-4 rounded-full text-xs sm:text-sm whitespace-nowrap transition {{ $isActive ? 'bg-white text-[#102332] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium' }}">
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        @if (isset($actions))
            <div class="flex flex-wrap items-center gap-2.5">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
