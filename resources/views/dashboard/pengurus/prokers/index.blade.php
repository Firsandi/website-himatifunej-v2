<x-dashboard.layout title="Proker Saya" header="Proker Saya">
    <x-dashboard.page-header
        eyebrow="Pengurus"
        title="Program Kerja Saya"
        help="prokers-list"
        description="Daftar program kerja di divisi Anda atau yang mencantumkan Anda sebagai BPH Proker / panitia.">
        <x-slot:actions>
            <form method="GET" action="{{ route('dashboard.pengurus.prokers.index') }}" class="flex items-center gap-2">
                <select name="period" onchange="this.form.submit()"
                    aria-label="Filter Periode"
                    class="h-10 rounded-full border border-[#DDD4C0] bg-white px-3.5 text-xs font-bold text-[#0B2538] focus:border-[#0B2538] outline-none cursor-pointer">
                    <option value="active" @selected($periodFilter === 'active')>
                        Periode Aktif{{ $activePeriod ? ' (' . $activePeriod->slug . ')' : '' }}
                    </option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected($periodFilter === (string) $period->id)>
                            {{ $period->name }}
                        </option>
                    @endforeach
                    <option value="all" @selected($periodFilter === 'all')>Semua Periode</option>
                </select>
            </form>
        </x-slot:actions>
    </x-dashboard.page-header>

    <!-- Mobile Card View (Native App Style) -->
    <div class="space-y-3 md:hidden" x-data="{ roleFilter: 'all' }">
        @if ($prokers->isNotEmpty())
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button type="button" @click="roleFilter = 'all'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition cursor-pointer"
                    :class="roleFilter === 'all' ? 'bg-[#0B2538] text-white' : 'bg-white border border-[#DDD4C0] text-[#5F6368]'">
                    Semua ({{ $prokers->count() }})
                </button>
                <button type="button" @click="roleFilter = 'bph'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition cursor-pointer"
                    :class="roleFilter === 'bph' ? 'bg-[#0B2538] text-white' : 'bg-white border border-[#DDD4C0] text-[#5F6368]'">
                    BPH Proker
                </button>
                <button type="button" @click="roleFilter = 'panitia'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition cursor-pointer"
                    :class="roleFilter === 'panitia' ? 'bg-[#0B2538] text-white' : 'bg-white border border-[#DDD4C0] text-[#5F6368]'">
                    Panitia
                </button>
            </div>
        @endif

        @forelse ($prokers as $proker)
            @php
                $myMembership = $proker->prokerUsers->first();
                $isBphProker = $myMembership?->level === \App\Enums\ProkerMemberLevel::BphProker;
                $divShort = $myMembership?->prokerDivision?->shortName();
                $roleLabel = $isBphProker
                    ? ($divShort ?: 'BPH Proker')
                    : ($myMembership
                        ? ($myMembership->level === \App\Enums\ProkerMemberLevel::Co ? 'CO ' . ($divShort ?: 'Divisi') : ($divShort ?: $myMembership->level?->label()))
                        : 'Divisi Terkait');
                $jTotal = $proker->jobdesks->count();
                $jDone = $proker->jobdesks->where('status', \App\Enums\JobdeskStatus::Done)->count();
                $jPct = $jTotal > 0 ? (int) round(($jDone / $jTotal) * 100) : 0;
                $activeForm = $proker->activeRegistrationForm();
                $isRegOpen = $proker->isEffectivelyRegistrationOpen();
            @endphp
            <div x-show="roleFilter === 'all' || (roleFilter === 'bph' && {{ $isBphProker ? 'true' : 'false' }}) || (roleFilter === 'panitia' && {{ $isBphProker ? 'false' : 'true' }})"
                class="dash-card rounded-[22px] p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-display text-base font-bold text-[#0B2538] leading-snug">{{ $proker->name }}</h3>
                        <p class="text-xs text-[#5F6368] mt-0.5">
                            {{ $proker->division?->name ?? 'Umum' }}
                            @if ($proker->period?->name)
                                | {{ $proker->period->name }}
                            @endif
                        </p>
                    </div>
                    <span class="dash-badge whitespace-nowrap shrink-0 {{ $isRegOpen ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                        {{ $activeForm ? 'Dibuka (Form)' : ($isRegOpen ? 'Dibuka' : 'Tutup') }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    @if ($isBphProker)
                        <span class="dash-badge dash-badge-danger whitespace-nowrap">{{ $roleLabel }}</span>
                    @elseif ($myMembership)
                        <span class="dash-badge dash-badge-info whitespace-nowrap">{{ $roleLabel }}</span>
                    @else
                        <span class="dash-badge dash-badge-neutral whitespace-nowrap">Divisi Terkait</span>
                    @endif

                    @if ($jTotal > 0)
                        <span class="text-[11px] font-semibold {{ $jPct === 100 ? 'text-emerald-700' : 'text-[#5F6368]' }}">
                            {{ $jDone }}/{{ $jTotal }} Jobdesk ({{ $jPct }}%)
                        </span>
                    @endif
                </div>

                @if ($jTotal > 0)
                    <div class="w-full h-1.5 rounded-full bg-[#F2ECE0] overflow-hidden">
                        <div class="h-full rounded-full {{ $jPct === 100 ? 'bg-emerald-600' : ($isBphProker ? 'bg-[#8C2518]' : 'bg-[#0B2538]') }}"
                            style="width: {{ $jPct }}%"></div>
                    </div>
                @endif

                <a href="{{ route('dashboard.pengurus.prokers.edit', ['proker' => $proker, 'tab' => $isBphProker ? 'info' : 'jobdesk']) }}"
                    class="w-full justify-center dash-btn-sm {{ $isBphProker ? 'dash-btn-primary' : 'dash-btn-secondary' }}">
                    {{ $isBphProker ? 'Kelola Kepanitiaan →' : 'Lihat Jobdesk →' }}
                </a>
            </div>
        @empty
            <div class="dash-card rounded-2xl p-8 text-center text-sm text-[#5F6368]">
                Anda belum ditugaskan pada program kerja mana pun.
            </div>
        @endforelse
    </div>

    <!-- Desktop Table View -->
    <div class="dash-table-wrap hidden md:block">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Program Kerja</th>
                        <th class="dash-th">Divisi</th>
                        <th class="dash-th">Peran Anda</th>
                        <th class="dash-th">Pendaftaran</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($prokers as $proker)
                        @php
                            $myMembership = $proker->prokerUsers->first();
                            $isBphProker = $myMembership?->level === \App\Enums\ProkerMemberLevel::BphProker;
                            $divShort = $myMembership?->prokerDivision?->shortName();
                            $roleLabel = $isBphProker
                                ? ($divShort ?: 'BPH Proker')
                                : ($myMembership
                                    ? ($myMembership->level === \App\Enums\ProkerMemberLevel::Co ? 'CO ' . ($divShort ?: 'Divisi') : ($divShort ?: $myMembership->level?->label()))
                                    : 'Divisi Terkait');
                            $activeForm = $proker->activeRegistrationForm();
                            $isRegOpen = $proker->isEffectivelyRegistrationOpen();
                        @endphp
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="font-bold text-[#0B2538]">{{ $proker->name }}</div>
                                @if ($proker->period?->name)
                                    <div class="text-[11px] text-[#5F6368]">{{ $proker->period->name }}</div>
                                @endif
                            </td>
                            <td class="dash-td text-[#5F6368]">{{ $proker->division?->name ?? '-' }}</td>
                            <td class="dash-td">
                                @if ($isBphProker)
                                    <span class="dash-badge dash-badge-danger whitespace-nowrap" title="BPH Proker {{ $roleLabel }}">
                                        {{ $roleLabel }}
                                    </span>
                                @elseif ($myMembership)
                                    <span class="dash-badge dash-badge-info whitespace-nowrap">
                                        {{ $roleLabel }}
                                    </span>
                                @else
                                    <span class="text-xs text-[#5F6368]">Divisi Terkait</span>
                                @endif
                            </td>
                            <td class="dash-td">
                                <span class="dash-badge whitespace-nowrap {{ $isRegOpen ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $activeForm ? 'Dibuka (Form)' : ($isRegOpen ? 'Dibuka' : 'Tutup') }}
                                </span>
                            </td>
                            <td class="dash-td text-right whitespace-nowrap">
                                <a href="{{ route('dashboard.pengurus.prokers.edit', $proker) }}"
                                    class="dash-btn-sm {{ $isBphProker ? 'dash-btn-primary' : 'dash-btn-secondary' }}">
                                    {{ $isBphProker ? 'Kelola Kepanitiaan' : 'Kelola' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[#5F6368]">Anda belum ditugaskan pada program kerja mana pun.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$prokers" />
</x-dashboard.layout>
