<div class="space-y-6" x-data="{ showMembers: true, orgFilterOpen: false }" @keydown.escape.window="orgFilterOpen = false">
    @php
        $activeOrgFilters = ($statusFilter !== 'all' ? 1 : 0) + ($periodId ? 1 : 0);
    @endphp
    <!-- Bar Kontrol Bagan Struktur -->
    <div class="dash-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Unified Filter Icon Button (Mobile Modal / Desktop Popover) -->
            <div class="relative shrink-0" @click.outside="if (window.matchMedia('(min-width: 640px)').matches) orgFilterOpen = false">
                <button type="button" @click="orgFilterOpen = !orgFilterOpen"
                    :aria-expanded="orgFilterOpen"
                    class="h-10 inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-full border text-xs sm:text-sm font-bold transition cursor-pointer shadow-[0_1px_2px_rgba(16,35,50,0.04)] {{ $activeOrgFilters > 0 ? 'bg-[#0B2538] border-[#0B2538] text-white' : 'bg-white border-[#DDD4C0] text-[#0B2538] hover:bg-[#FAF5EB]' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <span>Filter</span>
                    @if ($activeOrgFilters > 0)
                        <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-[#8C2518] text-white text-[10px] font-extrabold inline-flex items-center justify-center leading-none">
                            {{ $activeOrgFilters }}
                        </span>
                    @endif
                </button>

                <!-- Mobile Backdrop -->
                <div x-show="orgFilterOpen" x-cloak x-transition.opacity
                    @click="orgFilterOpen = false"
                    class="fixed inset-0 z-[75] bg-[#0B2538]/65 backdrop-blur-[3px] sm:hidden"></div>

                <!-- Responsive Filter Sheet -->
                <form action="{{ route('dashboard.admin.users.index') }}" method="GET"
                    x-show="orgFilterOpen" x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:-translate-y-1 sm:scale-[0.98]"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:-translate-y-1 sm:scale-[0.98]"
                    class="fixed inset-x-0 bottom-0 z-[80] max-h-[85vh] flex flex-col rounded-t-[28px] bg-white border-t border-[#DDD4C0] shadow-2xl overflow-hidden sm:overflow-visible sm:absolute sm:inset-auto sm:left-0 sm:mt-2 sm:w-80 sm:max-h-none sm:rounded-2xl sm:border sm:z-40">
                    <input type="hidden" name="view" value="org">
                    <input type="hidden" name="role" value="pengurus">

                    <div class="px-5 pt-4 pb-3.5 sm:px-4 sm:pt-3.5 sm:pb-2.5 border-b border-[#F2ECE0] shrink-0">
                        <div class="flex justify-center sm:hidden mb-3">
                            <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="sm:hidden text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-[#8C2518]">Bagan Struktur</div>
                                <span class="block font-display text-base sm:text-xs font-extrabold sm:uppercase sm:tracking-wider text-[#0B2538]">Filter Struktur</span>
                            </div>
                            <button type="button" @click="orgFilterOpen = false"
                                class="w-8 h-8 sm:w-auto sm:h-auto rounded-full bg-[#F2ECE0] sm:bg-transparent text-xs font-bold text-[#0B2538] sm:text-[#5F6368] flex items-center justify-center cursor-pointer"
                                aria-label="Tutup">✕</button>
                        </div>
                    </div>

                    <div class="px-5 py-4 sm:p-4 overflow-y-auto sm:overflow-visible space-y-3">
                        <div>
                            <label for="org_period_id" class="dash-label">Periode Kepengurusan</label>
                            <select id="org_period_id" name="period_id" class="dash-select w-full">
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}" @selected((int) ($orgPeriod?->id) === (int) $period->id)>
                                        {{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="org_status" class="dash-label">Status Akun</label>
                            <select id="org_status" name="status" class="dash-select w-full">
                                <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                                <option value="active" @selected($statusFilter === 'active')>Aktif Saja</option>
                                <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif Saja</option>
                            </select>
                        </div>
                    </div>

                    <div class="px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-4 sm:py-3 border-t border-[#F2ECE0] bg-[#FAF8F4] sm:bg-transparent flex items-center gap-2 shrink-0">
                        <button type="submit" class="dash-btn dash-btn-secondary flex-1 justify-center">Terapkan</button>
                        <a href="{{ route('dashboard.admin.users.index', ['view' => 'org', 'role' => 'pengurus']) }}"
                            class="dash-btn dash-btn-soft justify-center">Reset</a>
                    </div>
                </form>
            </div>

            @if ($orgPeriod)
                <span class="dash-badge dash-badge-neutral">{{ $orgPeriod->name }}</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex flex-wrap items-center gap-1.5 text-xs">
                <span class="dash-badge dash-badge-navy">{{ $orgChart['summary']['total'] }} Pengurus</span>
                <span class="dash-badge dash-badge-success">{{ $orgChart['summary']['active'] }} Aktif</span>
                <span class="dash-badge dash-badge-danger">{{ $orgChart['summary']['inactive'] }} Nonaktif</span>
            </div>
            <button type="button" @click="showMembers = !showMembers"
                class="dash-btn-sm dash-btn-outline cursor-pointer">
                <span x-text="showMembers ? 'Hanya Pimpinan & Kadiv/Kasubdiv' : 'Tampilkan Semua Anggota'"></span>
            </button>
        </div>
    </div>

    @if (! $orgPeriod || $orgChart['summary']['total'] === 0)
        <div class="dash-card p-10 text-center space-y-2">
            <div class="font-display text-lg font-bold text-[#0B2538]">Belum Ada Struktur Pengurus</div>
            <p class="text-xs text-[#5F6368]">
                Tidak ada data pengurus untuk periode dan filter status ini. Coba ganti periode atau pilih <strong>Semua Status</strong>.
            </p>
        </div>
    @else
        <!-- Tree Container -->
        <div class="space-y-0">
            <!-- LEVEL 1: KETUA UMUM -->
            @if ($orgChart['ketuaUmum']->isNotEmpty())
                <div class="flex flex-col items-center">
                    <div class="flex flex-wrap justify-center gap-4 w-full">
                        @foreach ($orgChart['ketuaUmum'] as $assignment)
                            @php $member = $assignment->user; @endphp
                            @if ($member)
                                <div class="w-full max-w-sm rounded-[24px] bg-[#0B2538] text-white p-5 shadow-[0_18px_36px_-22px_rgba(11,37,56,0.55)] border border-[#1C3F59]">
                                    <div class="flex items-center gap-3.5">
                                        @if ($member->photo)
                                            <img src="{{ asset('storage/' . $member->photo) }}" alt="{{ $member->name }}"
                                                class="w-14 h-14 rounded-2xl object-cover border-2 border-[#FAF5EB]/80 shrink-0">
                                        @else
                                            <div class="w-14 h-14 rounded-2xl bg-[#8C2518] text-white font-display font-extrabold text-lg flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($member->name, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-2.5 py-0.5 rounded-full bg-[#8C2518] text-white text-[10px] font-extrabold uppercase tracking-wider">
                                                    Ketua Umum
                                                </span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $member->is_active ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30' : 'bg-white/10 text-[#C9D6E2]' }}">
                                                    {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </div>
                                            <div class="font-display text-base font-extrabold leading-snug truncate">{{ $member->name }}</div>
                                            <div class="text-[11px] font-mono text-[#C9D6E2]">{{ $member->nim ?: $member->email }}</div>
                                        </div>
                                    </div>
                                    <div class="mt-3.5 pt-3 border-t border-white/10 flex items-center justify-end gap-2">
                                        <a href="{{ route('dashboard.account.member', $member) }}"
                                            class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-[#FAF5EB] transition">
                                            Profil
                                        </a>
                                        <a href="{{ route('dashboard.admin.users.edit', $member) }}"
                                            class="px-3 py-1 rounded-full bg-[#FAF5EB] hover:bg-white text-[11px] font-bold text-[#0B2538] transition">
                                            Edit
                                        </a>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Konektor dari Ketua Umum ke Sekretaris & Bendahara -->
            @if ($orgChart['sekretarisBendahara']->isNotEmpty())
                @if ($orgChart['ketuaUmum']->isNotEmpty())
                    <div class="flex justify-center" aria-hidden="true">
                        <div class="w-0.5 h-6 bg-[#DDD4C0]"></div>
                    </div>
                @endif

                <div class="flex flex-col items-center">
                    <div class="relative w-full max-w-2xl">
                        @if ($orgChart['sekretarisBendahara']->count() > 1)
                            <div class="hidden sm:block absolute top-0 left-1/4 right-1/4 h-0.5 bg-[#DDD4C0]" aria-hidden="true"></div>
                        @endif
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($orgChart['sekretarisBendahara'] as $assignment)
                                @php $member = $assignment->user; @endphp
                                @if ($member)
                                    <div class="flex flex-col items-center">
                                        <div class="hidden sm:block w-0.5 h-4 bg-[#DDD4C0]" aria-hidden="true"></div>
                                        <div class="w-full rounded-2xl bg-white border border-[#DDD4C0] p-4 shadow-xs">
                                            <div class="flex items-center gap-3">
                                                @if ($member->photo)
                                                    <img src="{{ asset('storage/' . $member->photo) }}" alt="{{ $member->name }}"
                                                        class="w-11 h-11 rounded-xl object-cover border border-[#DDD4C0] shrink-0">
                                                @else
                                                    <div class="w-11 h-11 rounded-xl bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0 flex-1 space-y-0.5">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="px-2 py-0.5 rounded-full bg-[#E6DEC8] text-[#0B2538] text-[10px] font-extrabold uppercase tracking-wider">
                                                            {{ $assignment->position?->label() }}
                                                        </span>
                                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold {{ $member->is_active ? 'text-emerald-700' : 'text-[#8C2518]' }}">
                                                            <span class="w-1.5 h-1.5 rounded-full {{ $member->is_active ? 'bg-emerald-500' : 'bg-[#8C2518]' }}"></span>
                                                            {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                                                        </span>
                                                    </div>
                                                    <div class="font-bold text-sm text-[#0B2538] truncate">{{ $member->name }}</div>
                                                    <div class="text-[11px] font-mono text-[#5F6368] truncate">{{ $member->nim ?: $member->email }}</div>
                                                </div>
                                            </div>
                                            <div class="mt-3 pt-2.5 border-t border-[#F2ECE0] flex items-center justify-end gap-1.5">
                                                <a href="{{ route('dashboard.account.member', $member) }}" class="dash-btn-sm dash-btn-soft !py-1 !px-2.5 text-[11px]">Profil</a>
                                                <a href="{{ route('dashboard.admin.users.edit', $member) }}" class="dash-btn-sm dash-btn-outline !py-1 !px-2.5 text-[11px]">Edit</a>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Konektor menuju Grid Divisi Induk -->
            @if (count($orgChart['divisions']) > 0)
                @if ($orgChart['ketuaUmum']->isNotEmpty() || $orgChart['sekretarisBendahara']->isNotEmpty())
                    <div class="flex justify-center" aria-hidden="true">
                        <div class="w-0.5 h-7 bg-[#DDD4C0]"></div>
                    </div>
                    <div class="hidden md:block h-0.5 w-5/6 mx-auto bg-[#DDD4C0] rounded-full mb-5" aria-hidden="true"></div>
                @endif

                <!-- LEVEL 2: DIVISI INDUK -->
                @php
                    $divisionCount = count($orgChart['divisions']);
                    $divisionGridClass = match (true) {
                        $divisionCount === 1 => 'grid-cols-1 max-w-2xl mx-auto',
                        $divisionCount === 2 => 'grid-cols-1 md:grid-cols-2',
                        $divisionCount === 3 => 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3',
                        default => 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-4',
                    };
                @endphp
                <div class="grid {{ $divisionGridClass }} gap-5 items-start">
                    @foreach ($orgChart['divisions'] as $node)
                        @php
                            $div = $node['division'];
                        @endphp
                        <section class="dash-card rounded-[26px] overflow-hidden border-t-4 border-t-[#0B2538]">
                            <!-- Header Divisi -->
                            <div class="px-5 py-4 bg-[#FAF8F4] border-b border-[#F2ECE0] flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#8C2518]">
                                        {{ $div->short_name ?: 'DIVISI' }}
                                    </div>
                                    <h3 class="font-display text-base font-extrabold text-[#0B2538] leading-snug">
                                        {{ $div->name }}
                                    </h3>
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span class="dash-badge dash-badge-success !py-0.5 !px-2.5 text-[10.5px]">
                                        {{ $node['active_count'] }} aktif
                                    </span>
                                    @if ($node['inactive_count'] > 0)
                                        <span class="dash-badge dash-badge-danger !py-0.5 !px-2.5 text-[10.5px]">
                                            {{ $node['inactive_count'] }} nonaktif
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="p-4 sm:p-5 space-y-4">
                                <!-- Kepala Divisi -->
                                @if ($node['kadiv']->isNotEmpty())
                                    <div class="space-y-2">
                                        @foreach ($node['kadiv'] as $kadivAssignment)
                                            @php $kadiv = $kadivAssignment->user; @endphp
                                            @if ($kadiv)
                                                <div class="rounded-2xl bg-[#F9ECEA]/70 border border-[#8C2518]/20 p-3 flex items-center gap-3">
                                                    @if ($kadiv->photo)
                                                        <img src="{{ asset('storage/' . $kadiv->photo) }}" alt="{{ $kadiv->name }}"
                                                            class="w-10 h-10 rounded-xl object-cover border border-[#8C2518]/25 shrink-0">
                                                    @else
                                                        <div class="w-10 h-10 rounded-xl bg-[#8C2518] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                                            {{ strtoupper(substr($kadiv->name, 0, 2)) }}
                                                        </div>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="px-2 py-0.5 rounded-full bg-[#8C2518] text-white text-[9.5px] font-extrabold uppercase tracking-wider">
                                                                Kepala Divisi
                                                            </span>
                                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold {{ $kadiv->is_active ? 'text-emerald-700' : 'text-[#8C2518]' }}">
                                                                <span class="w-1.5 h-1.5 rounded-full {{ $kadiv->is_active ? 'bg-emerald-500' : 'bg-[#8C2518]' }}"></span>
                                                                {{ $kadiv->is_active ? 'Aktif' : 'Nonaktif' }}
                                                            </span>
                                                        </div>
                                                        <a href="{{ route('dashboard.account.member', $kadiv) }}"
                                                            class="block font-bold text-sm text-[#0B2538] hover:text-[#8C2518] truncate mt-0.5">
                                                            {{ $kadiv->name }}
                                                        </a>
                                                        <div class="text-[10.5px] font-mono text-[#5F6368] truncate">{{ $kadiv->nim ?: $kadiv->email }}</div>
                                                    </div>
                                                    <a href="{{ route('dashboard.admin.users.edit', $kadiv) }}"
                                                        class="text-[11px] font-bold text-[#8C2518] hover:underline shrink-0">
                                                        Edit
                                                    </a>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <div class="rounded-2xl border border-dashed border-[#DDD4C0] bg-[#FAF8F4] px-3.5 py-2.5 text-xs text-[#5F6368] italic">
                                        Kepala Divisi belum ditetapkan
                                    </div>
                                @endif

                                <!-- Anggota Langsung di Divisi Induk -->
                                @if ($node['directMembers']->isNotEmpty())
                                    <div x-show="showMembers" x-transition class="space-y-1.5">
                                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5F6368] px-1">
                                            Anggota ({{ $node['directMembers']->count() }})
                                        </div>
                                        <div class="space-y-1.5">
                                            @foreach ($node['directMembers'] as $memAssignment)
                                                @php $mem = $memAssignment->user; @endphp
                                                @if ($mem)
                                                    <div class="flex items-center justify-between gap-2 rounded-xl bg-[#FAF8F4] border border-[#F2ECE0] px-3 py-2">
                                                        <div class="flex items-center gap-2.5 min-w-0">
                                                            <span class="w-2 h-2 rounded-full shrink-0 {{ $mem->is_active ? 'bg-emerald-500' : 'bg-[#8C2518]' }}"
                                                                title="{{ $mem->is_active ? 'Aktif' : 'Nonaktif' }}"></span>
                                                            <div class="min-w-0">
                                                                <a href="{{ route('dashboard.account.member', $mem) }}"
                                                                    class="block text-xs font-bold text-[#102332] hover:text-[#8C2518] truncate">
                                                                    {{ $mem->name }}
                                                                </a>
                                                                <div class="text-[10px] font-mono text-[#5F6368] truncate">{{ $mem->nim ?: $mem->email }}</div>
                                                            </div>
                                                        </div>
                                                        <a href="{{ route('dashboard.admin.users.edit', $mem) }}"
                                                            class="text-[10.5px] font-semibold text-[#5F6368] hover:text-[#0B2538] shrink-0">
                                                            Edit
                                                        </a>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- LEVEL 3: SUBDIVISI (CABANG POHON KE BAWAH) -->
                                @if (count($node['subdivisions']) > 0)
                                    <div class="border-l-2 border-[#DDD4C0] pl-4 ml-3 space-y-3 pt-1">
                                        @foreach ($node['subdivisions'] as $subNode)
                                            @php $subDiv = $subNode['division']; @endphp
                                            <div class="relative rounded-2xl bg-[#FAF5EB]/80 border border-[#DDD4C0]/80 p-3 space-y-2.5">
                                                <span class="hidden sm:block absolute -left-4 top-5 w-4 h-0.5 bg-[#DDD4C0]" aria-hidden="true"></span>
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-display text-xs font-extrabold text-[#0B2538] truncate">
                                                            {{ $subDiv->name }}
                                                        </div>
                                                    </div>
                                                    <span class="px-2 py-0.5 rounded-full bg-white border border-[#DDD4C0] text-[10px] font-bold text-[#5F6368] shrink-0">
                                                        {{ $subNode['active_count'] }}/{{ $subNode['total_count'] }} aktif
                                                    </span>
                                                </div>

                                                @if ($subNode['kasubdiv']->isNotEmpty())
                                                    @foreach ($subNode['kasubdiv'] as $kasubAssignment)
                                                        @php $kasub = $kasubAssignment->user; @endphp
                                                        @if ($kasub)
                                                            <div class="rounded-xl bg-white border border-[#0B2538]/15 p-2.5 flex items-center gap-2.5">
                                                                @if ($kasub->photo)
                                                                    <img src="{{ asset('storage/' . $kasub->photo) }}" alt="{{ $kasub->name }}"
                                                                        class="w-8 h-8 rounded-lg object-cover border border-[#DDD4C0] shrink-0">
                                                                @else
                                                                    <div class="w-8 h-8 rounded-lg bg-[#0B2538] text-white text-[10px] font-extrabold flex items-center justify-center shrink-0">
                                                                        {{ strtoupper(substr($kasub->name, 0, 2)) }}
                                                                    </div>
                                                                @endif
                                                                <div class="min-w-0 flex-1">
                                                                    <div class="flex flex-wrap items-center gap-1">
                                                                        <span class="px-1.5 py-0.5 rounded bg-[#0B2538] text-white text-[9px] font-extrabold uppercase tracking-wider">
                                                                            Kasubdiv
                                                                        </span>
                                                                        <span class="text-[9.5px] font-bold {{ $kasub->is_active ? 'text-emerald-700' : 'text-[#8C2518]' }}">
                                                                            {{ $kasub->is_active ? 'Aktif' : 'Nonaktif' }}
                                                                        </span>
                                                                    </div>
                                                                    <a href="{{ route('dashboard.account.member', $kasub) }}"
                                                                        class="block text-xs font-bold text-[#0B2538] hover:text-[#8C2518] truncate mt-0.5">
                                                                        {{ $kasub->name }}
                                                                    </a>
                                                                </div>
                                                                <a href="{{ route('dashboard.admin.users.edit', $kasub) }}"
                                                                    class="text-[10.5px] font-semibold text-[#5F6368] hover:text-[#0B2538] shrink-0">
                                                                    Edit
                                                                </a>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                @else
                                                    <div class="text-[11px] text-[#5F6368] italic px-1">
                                                        Kasubdiv belum ditetapkan
                                                    </div>
                                                @endif

                                                @if ($subNode['members']->isNotEmpty())
                                                    <div x-show="showMembers" x-transition class="space-y-1">
                                                        @foreach ($subNode['members'] as $subMemAssignment)
                                                            @php $subMem = $subMemAssignment->user; @endphp
                                                            @if ($subMem)
                                                                <div class="flex items-center justify-between gap-2 rounded-lg bg-white/90 border border-[#F2ECE0] px-2.5 py-1.5">
                                                                    <div class="flex items-center gap-2 min-w-0">
                                                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $subMem->is_active ? 'bg-emerald-500' : 'bg-[#8C2518]' }}"
                                                                            title="{{ $subMem->is_active ? 'Aktif' : 'Nonaktif' }}"></span>
                                                                        <a href="{{ route('dashboard.account.member', $subMem) }}"
                                                                            class="text-[11.5px] font-semibold text-[#102332] hover:text-[#8C2518] truncate">
                                                                            {{ $subMem->name }}
                                                                        </a>
                                                                    </div>
                                                                    <a href="{{ route('dashboard.admin.users.edit', $subMem) }}"
                                                                        class="text-[10px] font-semibold text-[#5F6368] hover:text-[#0B2538] shrink-0">
                                                                        Edit
                                                                    </a>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif

            <!-- Pengurus Lainnya / Demisioner / Belum Ditempatkan -->
            @if ($orgChart['otherMembers']->isNotEmpty())
                <div class="pt-6">
                    <div class="dash-card p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="font-display text-base font-bold text-[#0B2538]">Pengurus Lainnya &amp; Demisioner</h3>
                                <p class="text-xs text-[#5F6368]">Tercatat pada periode {{ $orgPeriod->name }} namun belum masuk struktur divisi di atas.</p>
                            </div>
                            <span class="dash-badge dash-badge-neutral">{{ $orgChart['otherMembers']->count() }} orang</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach ($orgChart['otherMembers'] as $otherAssignment)
                                @php $other = $otherAssignment->user; @endphp
                                @if ($other)
                                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <a href="{{ route('dashboard.account.member', $other) }}"
                                                class="block font-bold text-xs text-[#0B2538] hover:text-[#8C2518] truncate">
                                                {{ $other->name }}
                                            </a>
                                            <div class="text-[10.5px] text-[#5F6368] truncate">
                                                {{ $otherAssignment->position?->label() ?? 'Pengurus' }} - {{ $otherAssignment->division?->name ?? 'Tanpa Divisi' }}
                                            </div>
                                        </div>
                                        <span class="dash-badge !py-0.5 !px-2 text-[10px] shrink-0 {{ $other->is_active ? 'dash-badge-success' : 'dash-badge-danger' }}">
                                            {{ $other->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
