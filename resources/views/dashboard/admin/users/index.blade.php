<x-dashboard.layout title="Keanggotaan" header="Keanggotaan">
    <div x-data="{ importOpen: {{ $errors->hasAny(['bulk_import', 'csv_file']) ? 'true' : 'false' }} }">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Keanggotaan"
        help="users"
        description="Kelola data pengurus, peran akun, penempatan divisi per periode, dan ekspor daftar anggota.">
        <x-slot:actions>
            @php
                $exportRoleLabel = match ($roleFilter) {
                    'external' => 'Panitia Eksternal',
                    'all' => 'Semua',
                    default => 'Pengurus',
                };
            @endphp
            <div class="relative" x-data="{ moreOpen: false }"
                @click.outside="if (window.matchMedia('(min-width: 640px)').matches) moreOpen = false"
                @keydown.escape.window="moreOpen = false">
                <button type="button" @click="moreOpen = !moreOpen" :aria-expanded="moreOpen"
                    class="dash-btn dash-btn-outline cursor-pointer inline-flex items-center gap-1.5">
                    <span>Aksi Lainnya</span>
                    <svg class="w-3.5 h-3.5 transition-transform" :class="moreOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <!-- Mobile Backdrop -->
                <div x-show="moreOpen" x-cloak x-transition.opacity
                    @click="moreOpen = false"
                    class="fixed inset-0 z-[75] bg-[#0B2538]/65 backdrop-blur-[3px] sm:hidden"></div>

                <!-- Responsive Menu (Mobile Sheet Modal / Desktop Popover) -->
                <div x-show="moreOpen" x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:-translate-y-1 sm:scale-[0.98]"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:-translate-y-1 sm:scale-[0.98]"
                    class="fixed inset-x-0 bottom-0 z-[80] max-h-[80vh] flex flex-col rounded-t-[28px] bg-white border-t border-[#DDD4C0] shadow-2xl overflow-hidden text-left sm:absolute sm:inset-auto sm:right-0 sm:mt-2 sm:w-60 sm:max-h-none sm:rounded-2xl sm:border sm:p-1.5 sm:z-40">
                    <!-- Mobile Sheet Header -->
                    <div class="sm:hidden px-5 pt-4 pb-3 border-b border-[#F2ECE0] shrink-0">
                        <div class="flex justify-center mb-3">
                            <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-[#8C2518]">Keanggotaan</div>
                                <div class="font-display text-base font-extrabold text-[#0B2538]">Aksi Lainnya</div>
                            </div>
                            <button type="button" @click="moreOpen = false"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] text-xs font-bold flex items-center justify-center cursor-pointer"
                                aria-label="Tutup">✕</button>
                        </div>
                    </div>

                    <div class="p-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-1.5 overflow-y-auto sm:p-0 sm:space-y-0.5 sm:overflow-visible">
                        <a href="{{ route('dashboard.adoption.index') }}"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-3 sm:py-2 rounded-xl text-xs font-bold text-[#0B2538] bg-[#FAF8F4] sm:bg-transparent hover:bg-[#FAF5EB] transition">
                            <span>Status Akun Pengurus</span>
                            <span class="text-[10px] font-semibold text-[#5F6368] shrink-0">Pantau</span>
                        </a>
                        @if (auth()->user()?->canManageCriticalSystem())
                            <button type="button" @click.stop="moreOpen = false; importOpen = true"
                                class="w-full flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-3 sm:py-2 rounded-xl text-xs font-bold text-[#0B2538] bg-[#FAF8F4] sm:bg-transparent hover:bg-[#FAF5EB] transition cursor-pointer">
                                <span>Import Massal</span>
                                <span class="text-[10px] font-semibold text-[#5F6368] shrink-0">Batch</span>
                            </button>
                            <a href="{{ route('dashboard.admin.users.transfer') }}"
                                class="flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-3 sm:py-2 rounded-xl text-xs font-bold text-[#0B2538] bg-[#FAF8F4] sm:bg-transparent hover:bg-[#FAF5EB] transition">
                                <span>Transfer Pengurus</span>
                                <span class="text-[10px] font-semibold text-[#5F6368] shrink-0">Periode</span>
                            </a>
                        @endif
                        <div class="border-t border-[#F2ECE0] my-1.5 sm:my-1"></div>
                        <a href="{{ route('dashboard.admin.users.export', request()->only(['q', 'period_id', 'role', 'status', 'division_id'])) }}"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-3 sm:py-2 rounded-xl text-xs font-bold text-[#0B2538] bg-[#FAF8F4] sm:bg-transparent hover:bg-[#FAF5EB] transition">
                            <span>Ekspor Data ({{ $exportRoleLabel }})</span>
                            <span class="text-[10px] font-semibold text-[#5F6368] shrink-0">CSV</span>
                        </a>
                    </div>
                </div>
            </div>
            <a href="{{ route('dashboard.admin.users.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Anggota
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <!-- Ringkasan Statistik Aktif / Nonaktif -->
    @php
        $activePct = $stats['filtered_total'] > 0 ? (int) round(($stats['filtered_active'] / $stats['filtered_total']) * 100) : 0;
        $inactivePct = $stats['filtered_total'] > 0 ? max(0, 100 - $activePct) : 0;
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5">
        <div class="rounded-2xl sm:rounded-3xl bg-[#0B2538] text-white p-4 sm:p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#AEBBCB]">Total Pengurus</div>
            <div class="font-display text-2xl sm:text-3xl font-extrabold mt-1">{{ $stats['pengurus_total'] }}</div>
            <div class="text-[11.5px] text-[#C9D6E2] mt-1">
                {{ $stats['pengurus_active'] }} aktif | {{ $stats['pengurus_inactive'] }} nonaktif
            </div>
        </div>

        <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Status Aktif</div>
            <div class="font-display text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1">{{ $stats['filtered_active'] }}</div>
            <div class="text-[11.5px] text-[#5F6368] mt-1">{{ $activePct }}% dari daftar saat ini</div>
        </div>

        <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Status Nonaktif</div>
            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[#8C2518] mt-1">{{ $stats['filtered_inactive'] }}</div>
            <div class="text-[11.5px] text-[#5F6368] mt-1">{{ $inactivePct }}% dari daftar saat ini</div>
        </div>

        <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Panitia Eksternal</div>
            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[#0B2538] mt-1">{{ $stats['external_total'] }}</div>
            <div class="text-[11.5px] text-[#5F6368] mt-1">
                {{ $stats['external_active'] }} aktif | {{ $stats['external_inactive'] }} nonaktif
            </div>
        </div>
    </div>

    <!-- View Switcher (Tabel / Bagan Struktur) -->
    <div class="flex items-center justify-end mb-4">
        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
            <a href="{{ route('dashboard.admin.users.index', array_filter(['role' => $roleFilter, 'period_id' => $periodId, 'division_id' => $divisionId, 'status' => $statusFilter, 'q' => $search !== '' ? $search : null, 'view' => 'table'])) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $viewMode === 'table' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]' }}">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span>Daftar Tabel</span>
            </a>
            <a href="{{ route('dashboard.admin.users.index', array_filter(['role' => 'pengurus', 'period_id' => $periodId, 'status' => $statusFilter, 'view' => 'org'])) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $viewMode === 'org' ? 'bg-[#0B2538] text-white shadow-xs' : 'text-[#5F6368] hover:text-[#102332]' }}">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v4m0 0H7a2 2 0 00-2 2v2m7-4h5a2 2 0 012 2v2M5 17a2 2 0 100 4 2 2 0 000-4zm7 0a2 2 0 100 4 2 2 0 000-4zm7 0a2 2 0 100 4 2 2 0 000-4zM5 11v6m7-6v6m7-6v6" />
                </svg>
                <span>Bagan Struktur</span>
            </a>
        </div>
    </div>

    @if ($viewMode === 'org')
        @include('dashboard.admin.users._org-chart')
    @else
    @php
        $activeUserFilters = ($roleFilter !== 'pengurus' ? 1 : 0) + ($statusFilter !== 'all' ? 1 : 0) + ($periodId ? 1 : 0) + ($divisionId ? 1 : 0);
    @endphp
    <x-dashboard.filter-bar
        :action="route('dashboard.admin.users.index')"
        :search-value="$search"
        search-placeholder="Cari nama, NIM, atau email..."
        :reset-url="route('dashboard.admin.users.index', ['view' => 'table'])"
        :active-count="$activeUserFilters">
        <x-slot:hidden>
            <input type="hidden" name="view" value="table">
        </x-slot:hidden>

        <div>
            <label class="dash-label">Kategori Anggota</label>
            <select name="role" class="dash-select w-full">
                <option value="pengurus" @selected($roleFilter === 'pengurus')>Pengurus ({{ $pengurusCount }})</option>
                <option value="external" @selected($roleFilter === 'external')>Panitia Eksternal ({{ $externalCount }})</option>
                <option value="all" @selected($roleFilter === 'all')>Semua ({{ $pengurusCount + $externalCount }})</option>
            </select>
        </div>
        <div>
            <label class="dash-label">Status Akun</label>
            <select name="status" class="dash-select w-full">
                <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div>
            <label class="dash-label">Periode Kepengurusan</label>
            <select name="period_id" class="dash-select w-full">
                <option value="">Semua Periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected((string) $periodId === (string) $period->id)>
                        {{ $period->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="dash-label">Divisi</label>
            <select name="division_id" class="dash-select w-full">
                <option value="">Semua Divisi</option>
                @foreach ($divisions as $parentDiv)
                    <option value="{{ $parentDiv->id }}" @selected((int) $divisionId === (int) $parentDiv->id)>
                        {{ $parentDiv->name }}
                    </option>
                    @foreach ($parentDiv->children as $childDiv)
                        <option value="{{ $childDiv->id }}" data-subdivision="1" @selected((int) $divisionId === (int) $childDiv->id)>
                            ↳ {{ $childDiv->name }}
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
    </x-dashboard.filter-bar>

    <!-- Mobile Stacked Cards (< md) -->
    <div class="md:hidden space-y-3 mb-4">
        @forelse ($users as $user)
            @php
                $latestAssignment = $periodId
                    ? $user->periodAssignments->firstWhere('period_id', (int) $periodId)
                    : $user->periodAssignments->sortByDesc('id')->first();
            @endphp
            <div class="dash-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($user->photo)
                            <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                class="w-10 h-10 rounded-full object-cover border border-[#DDD4C0]/70 shrink-0">
                        @else
                            <div class="w-10 h-10 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#0B2538] truncate">{{ $user->name }}</div>
                            <div class="text-xs text-[#5F6368] font-mono truncate">{{ $user->nim ?: $user->email }}</div>
                        </div>
                    </div>
                    <span class="dash-badge shrink-0 {{ $user->is_active ? 'dash-badge-success' : 'dash-badge-danger' }}">
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="dash-badge {{ $user->isExternal() ? 'dash-badge-warning' : 'dash-badge-info' }}">
                        {{ $user->isExternal() ? 'Panitia Eksternal' : 'Pengurus' }}
                    </span>
                    @if ($latestAssignment)
                        <span class="text-[#102332] font-semibold">{{ $latestAssignment->division?->name ?? '-' }}</span>
                        <span class="text-[#5F6368]">({{ $latestAssignment->position?->label() ?? 'Pengurus' }})</span>
                    @endif
                </div>

                <div class="pt-2.5 border-t border-[#F2ECE0] flex flex-wrap items-center justify-end gap-1.5">
                    @if (auth()->user()?->canManageCriticalSystem())
                        @if ($periodId && $latestAssignment && ! $user->isExternal())
                            <form action="{{ route('dashboard.admin.users.period-assignments.destroy', [$user, $latestAssignment]) }}" method="POST" class="inline"
                                data-confirm="Keluarkan {{ $user->name }} dari periode {{ $latestAssignment->period?->name ?? '' }}? Akun anggota tetap tersimpan.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dash-btn-sm bg-[#F9ECEA] hover:bg-[#8C2518] text-[#8C2518] hover:text-white border border-[#8C2518]/25 !px-2.5 transition cursor-pointer">
                                    Keluarkan
                                </button>
                            </form>
                        @endif
                        <form action="{{ route('dashboard.admin.users.toggle-status', $user) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="dash-btn-sm dash-btn-soft !px-2.5">
                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('dashboard.account.member', $user) }}" class="dash-btn-sm dash-btn-soft !px-2.5">Profil</a>
                    <a href="{{ route('dashboard.admin.users.edit', $user) }}" class="dash-btn-sm dash-btn-outline !px-2.5">Edit</a>
                </div>
            </div>
        @empty
            <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada data anggota yang cocok dengan filter ini.</div>
        @endforelse
    </div>

    <div class="hidden md:block dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th !px-3">Anggota</th>
                        <th class="dash-th !px-3">Role &amp; Status</th>
                        <th class="dash-th !px-3">Periode / Divisi</th>
                        <th class="dash-th !px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($users as $user)
                        @php
                            $latestAssignment = $periodId
                                ? $user->periodAssignments->firstWhere('period_id', (int) $periodId)
                                : $user->periodAssignments->sortByDesc('id')->first();
                        @endphp
                        <tr class="dash-tr">
                            <td class="dash-td !px-3">
                                <div class="flex items-center gap-3">
                                    @if ($user->photo)
                                        <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                            class="w-9 h-9 rounded-full object-cover border border-[#DDD4C0]/70 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0B2538] truncate max-w-[200px]">{{ $user->name }}</div>
                                        <div class="text-xs text-[#5F6368] font-mono truncate max-w-[200px]">{{ $user->nim ?: $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td !px-3 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="dash-badge {{ $user->isExternal() ? 'dash-badge-warning' : 'dash-badge-info' }}">
                                        {{ $user->isExternal() ? 'Panitia Eksternal' : 'Pengurus' }}
                                    </span>
                                    <span class="dash-badge {{ $user->is_active ? 'dash-badge-success' : 'dash-badge-danger' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                            </td>
                            <td class="dash-td !px-3 text-[#5F6368] text-xs">
                                @if ($latestAssignment)
                                    <div class="font-semibold text-[#102332]">{{ $latestAssignment->division?->name ?? '-' }}</div>
                                    <div class="text-[#5F6368]">
                                        {{ $latestAssignment->position?->label() ?? 'Pengurus' }} | {{ $latestAssignment->period?->name ?? '-' }}
                                    </div>
                                @else
                                    <span class="text-slate-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="dash-td !px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if (auth()->user()?->canManageCriticalSystem())
                                        @if ($periodId && $latestAssignment && ! $user->isExternal())
                                            <form action="{{ route('dashboard.admin.users.period-assignments.destroy', [$user, $latestAssignment]) }}" method="POST" class="inline"
                                                data-confirm="Keluarkan {{ $user->name }} dari periode {{ $latestAssignment->period?->name ?? '' }}? Akun anggota tetap tersimpan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dash-btn-sm bg-[#F9ECEA] hover:bg-[#8C2518] text-[#8C2518] hover:text-white border border-[#8C2518]/25 !px-2.5 transition cursor-pointer">
                                                    Keluarkan
                                                </button>
                                            </form>
                                        @endif
                                        <form action="{{ route('dashboard.admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="dash-btn-sm dash-btn-soft !px-2.5">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('dashboard.account.member', $user) }}" class="dash-btn-sm dash-btn-soft !px-2.5">
                                        Profil
                                    </a>
                                    <a href="{{ route('dashboard.admin.users.edit', $user) }}" class="dash-btn-sm dash-btn-outline !px-2.5">
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data anggota yang cocok dengan filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$users" />
    @endif

    <!-- Modal Import Pengurus Massal -->
    <div x-show="importOpen" x-cloak x-transition.opacity
        class="fixed inset-0 !mt-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
        <div @click.away="importOpen = false"
            class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-xl w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Aktivasi Anggota Baru</div>
                    <h3 class="font-display text-lg font-bold text-[#102332]">Import Akun Pengurus Massal</h3>
                </div>
                <button type="button" @click="importOpen = false" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
            </div>

            <form action="{{ route('dashboard.admin.users.bulk-import') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @if ($errors->hasAny(['bulk_import', 'csv_file', 'period_id']))
                    <div class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 text-[#8C2518] px-3.5 py-2.5 text-xs font-semibold space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Periode Penempatan *</label>
                        <select name="period_id" required class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected($period->is_active)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">File CSV (Opsional)</label>
                        <input type="file" name="csv_file" accept=".csv,.txt" class="w-full text-xs text-[#5F6368]">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B2538] mb-1">Atau Tempel Langsung (Nama, NIM, Divisi, Jabatan — Email otomatis &lt;NIM&gt;@mail.unej.ac.id)</label>
                    <textarea name="raw_lines" rows="6"
                        placeholder="Budi Santoso, 252410102001, PEMTEK, Anggota&#10;Siti Aminah, 252410102002, 252410102002@mail.unej.ac.id, Medsos, Kepala Subdivisi"
                        class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-xs font-mono"></textarea>
                    <p class="text-[11px] text-[#5F6368] mt-1">
                        Akun baru dibuat dengan password acak aman; pengurus masuk via <strong>Google Email Kampus (&lt;NIM&gt;@mail.unej.ac.id)</strong> atau Reset Password. Akun yang sudah ada tidak akan tertimpa password, foto, maupun riwayat periode sebelumnya.
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                    <button type="button" @click="importOpen = false" :disabled="submitting" class="dash-btn-sm dash-btn-secondary cursor-pointer disabled:opacity-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-60">
                        <span x-text="submitting ? 'Memproses import...' : 'Proses Import'">Proses Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-dashboard.layout>
