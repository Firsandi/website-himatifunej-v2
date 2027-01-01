<x-dashboard.layout title="Program Kerja" header="Program Kerja">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Program Kerja"
        help="admin-prokers"
        description="Kelola agenda kerja tiap divisi, jadwal pelaksanaan, link pendaftaran, dan susunan kepanitiaan.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.prokers.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Proker
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <x-dashboard.filter-bar
        :action="route('dashboard.admin.prokers.index')"
        :search-value="$search"
        search-placeholder="Cari nama proker..."
        :reset-url="route('dashboard.admin.prokers.index')"
        :has-filters="true"
        :active-count="$periodFilter !== 'active' ? 1 : 0">
        <div>
            <label for="period-filter" class="block text-[11px] font-bold uppercase tracking-wider text-[#5F6368] mb-1">
                Periode Kepengurusan
            </label>
            <select id="period-filter" name="period"
                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs sm:text-sm font-medium text-[#102332] focus:border-[#0B2538] outline-none">
                <option value="active" @selected($periodFilter === 'active')>
                    Periode Aktif{{ $activePeriod ? ' (' . $activePeriod->name . ')' : '' }}
                </option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected($periodFilter === (string) $period->id)>
                        {{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}
                    </option>
                @endforeach
                <option value="all" @selected($periodFilter === 'all')>Semua Periode (Termasuk Arsip)</option>
            </select>
        </div>
    </x-dashboard.filter-bar>

    <!-- Mobile Stacked Cards (< md) -->
    <div class="md:hidden space-y-3 mb-4">
        @forelse ($prokers as $proker)
            @php
                $activeForm = $proker->activeRegistrationForm();
                $isRegOpen = $proker->isEffectivelyRegistrationOpen();
            @endphp
            <div class="dash-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($proker->logo)
                            <img src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                class="w-10 h-10 rounded-xl object-cover border border-[#DDD4C0]/70 shrink-0">
                        @else
                            <div class="w-10 h-10 rounded-xl bg-slate-100 text-[#5F6368] text-xs font-extrabold flex items-center justify-center shrink-0">
                                PK
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#0B2538] truncate">{{ $proker->name }}</div>
                            <div class="text-[11px] text-[#5F6368]">{{ $proker->division?->name ?? '-' }} | {{ $proker->period?->name ?? '-' }}</div>
                        </div>
                    </div>
                    <span class="dash-badge shrink-0 {{ $proker->status ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                        {{ $proker->status ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="pt-2.5 border-t border-[#F2ECE0] flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold {{ $isRegOpen ? 'text-emerald-700' : 'text-[#5F6368]' }}">
                        {{ $activeForm ? 'Pendaftaran Dibuka (Forms)' : ($isRegOpen ? 'Pendaftaran Dibuka' : 'Pendaftaran Tutup') }}
                    </span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('dashboard.admin.prokers.edit', $proker) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                        @if (auth()->user()?->canManageCriticalSystem())
                            <form action="{{ route('dashboard.admin.prokers.destroy', $proker) }}" method="POST" class="inline"
                                data-confirm="Hapus program kerja ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada data program kerja.</div>
        @endforelse
    </div>

    <div class="hidden md:block dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Program Kerja</th>
                        <th class="dash-th">Periode</th>
                        <th class="dash-th">Divisi</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($prokers as $proker)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($proker->logo)
                                        <img src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                            onerror="this.onerror=null;this.src='{{ asset('img/logo.png') }}';"
                                            class="w-10 h-10 rounded-xl object-cover border border-[#DDD4C0]/70 shrink-0 bg-[#FAF8F4]">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-[#5F6368] text-xs font-extrabold flex items-center justify-center shrink-0">
                                            PK
                                        </div>
                                    @endif
                                    @php
                                        $activeForm = $proker->activeRegistrationForm();
                                        $isRegOpen = $proker->isEffectivelyRegistrationOpen();
                                    @endphp
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0B2538] truncate">{{ $proker->name }}</div>
                                        <div class="text-xs text-[#5F6368]">
                                            {{ $activeForm ? 'Registrasi Dibuka (HIMATIF Forms)' : ($isRegOpen ? 'Registrasi Dibuka' : 'Registrasi Tutup') }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td text-[#5F6368]">{{ $proker->period?->name ?? '-' }}</td>
                            <td class="dash-td text-[#5F6368]">{{ $proker->division?->name ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $proker->status ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $proker->status ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.prokers.edit', $proker) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                @if (auth()->user()?->canManageCriticalSystem())
                                    <form action="{{ route('dashboard.admin.prokers.destroy', $proker) }}" method="POST" class="inline"
                                        data-confirm="Hapus program kerja ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data program kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$prokers" />
</x-dashboard.layout>
