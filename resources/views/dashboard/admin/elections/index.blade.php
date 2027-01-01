@php
    $canManageFull = (bool) auth()->user()?->canManagePemiluFull();
@endphp

<x-dashboard.layout title="Pemilu" header="Pemilu">
    <x-dashboard.page-header
        eyebrow="Demokrasi"
        title="Pemilu"
        help="elections"
        description="Kelola jadwal kampanye, voting, pengumuman pemenang, kandidat, dan DPT/token mahasiswa TI Aktif.">
        @if ($canManageFull)
            <x-slot:actions>
                <a href="{{ route('dashboard.admin.elections.create') }}" class="dash-btn dash-btn-primary">
                    + Buat Pemilu Baru
                </a>
            </x-slot:actions>
        @endif
    </x-dashboard.page-header>

    <!-- Mobile Stacked Cards (< md) -->
    <div class="md:hidden space-y-3 mb-4">
        @forelse ($elections as $election)
            <div class="dash-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-display text-base font-extrabold text-[#0B2538]">Pemilu {{ $election->year }}</div>
                        <div class="text-xs text-[#5F6368] truncate">{{ $election->theme ?? '-' }}</div>
                    </div>
                    <span class="dash-badge shrink-0 {{ $election->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                        {{ $election->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="text-[11px] text-[#5F6368] space-y-0.5">
                    <div>Voting: <strong class="text-[#102332]">{{ $election->voting_start_at?->format('d M Y H:i') }}</strong> s/d {{ $election->voting_end_at?->format('d M Y H:i') }}</div>
                    <div>Kandidat: <strong class="text-[#102332]">{{ $election->candidates_count }}</strong> | Suara: <strong class="text-[#0B2538]">{{ $election->ballots_count }}/{{ $election->voters_count }}</strong></div>
                </div>
                <div class="pt-2.5 border-t border-[#F2ECE0] flex flex-wrap items-center justify-end gap-1.5">
                    <a href="{{ route('dashboard.admin.elections.show', $election) }}" class="dash-btn-sm dash-btn-secondary">Kelola</a>
                    <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}" class="dash-btn-sm dash-btn-primary">DPT</a>
                    @if ($canManageFull)
                        @if (! $election->is_active)
                            <form method="POST" action="{{ route('dashboard.admin.elections.activate', $election) }}" class="inline">
                                @csrf
                                <button type="submit" class="dash-btn-sm dash-btn-success">Aktifkan</button>
                            </form>
                        @endif
                        <a href="{{ route('dashboard.admin.elections.edit', $election) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada data pemilu.</div>
        @endforelse
    </div>

    <div class="hidden md:block bg-white rounded-[28px] shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Tahun</th>
                        <th class="dash-th">Tema</th>
                        <th class="dash-th">Jadwal Voting</th>
                        <th class="dash-th text-center">Kandidat</th>
                        <th class="dash-th text-center">DPT / Suara</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($elections as $election)
                        <tr class="dash-tr">
                            <td class="dash-td font-extrabold text-[#0B2538]">{{ $election->year }}</td>
                            <td class="dash-td text-[#102332] max-w-xs truncate">{{ $election->theme ?? '-' }}</td>
                            <td class="dash-td text-xs text-[#5F6368]">
                                <div class="font-semibold">{{ $election->voting_start_at?->format('d M Y H:i') }}</div>
                                <div class="text-slate-400">s/d {{ $election->voting_end_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="dash-td text-center font-bold text-[#102332]">{{ $election->candidates_count }}</td>
                            <td class="dash-td text-center">
                                <span class="font-extrabold text-[#0B2538]">{{ $election->ballots_count }}</span>
                                <span class="text-slate-400">/ {{ $election->voters_count }}</span>
                            </td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $election->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $election->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="dash-td text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('dashboard.admin.elections.show', $election) }}" class="dash-btn-sm dash-btn-secondary">
                                    Kelola
                                </a>
                                <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}" class="dash-btn-sm dash-btn-primary">
                                    DPT &amp; Token
                                </a>
                                @if ($canManageFull)
                                    @if (! $election->is_active)
                                        <form method="POST" action="{{ route('dashboard.admin.elections.activate', $election) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="dash-btn-sm dash-btn-success">Aktifkan</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('dashboard.admin.elections.edit', $election) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                    <form method="POST" action="{{ route('dashboard.admin.elections.destroy', $election) }}" class="inline"
                                        data-confirm="Hapus periode Pemilu {{ $election->year }} beserta seluruh kandidat, DPT, dan suara?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data pemilu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$elections" />
</x-dashboard.layout>
