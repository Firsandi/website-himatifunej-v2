<x-dashboard.layout title="Periode" header="Periode">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Periode"
        help="periods"
        description="Periode kepengurusan dibuat otomatis mengikuti tahun kalender ({{ $currentYear }} / {{ $currentYear + 1 }}). Admin cukup mengatur nama kabinet dan menetapkan periode aktif saat kabinet resmi dilantik.">
        <x-slot:actions>
            @if (auth()->user()?->canManageCriticalSystem())
                @if (! $hasNextYearPeriod)
                    <form action="{{ route('dashboard.admin.periods.store') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="dash-btn dash-btn-primary">
                            + Siapkan Periode {{ $nextYear }} / {{ $nextYear + 1 }}
                        </button>
                    </form>
                @else
                    <span class="dash-badge dash-badge-info px-3 py-2 text-xs">
                        Periode {{ $nextYear }} / {{ $nextYear + 1 }} sudah disiapkan
                    </span>
                @endif
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse ($periods as $period)
            <div class="dash-card p-6 flex flex-col justify-between gap-5 {{ $period->is_active ? 'ring-2 ring-[#8C2518]/75' : '' }}">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="dash-badge dash-badge-info font-mono text-[11px]">{{ $period->slug }}</span>
                        <span class="dash-badge {{ $period->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                            @if ($period->is_active)
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            @endif
                            {{ $period->is_active ? 'Aktif' : 'Arsip' }}
                        </span>
                    </div>

                    <div>
                        <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight">{{ $period->name }}</h3>
                        @if ($period->cabinet_name)
                            <p class="text-sm font-semibold text-[#8C2518] mt-0.5">{{ $period->cabinet_name }}</p>
                        @endif
                        <p class="text-xs text-[#5F6368] mt-1 font-medium">{{ $period->assignments_count }} pengurus terdaftar</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-[#F2ECE0] flex flex-wrap items-center gap-2">
                    @if (! $period->is_active && auth()->user()?->canManageCriticalSystem())
                        <form action="{{ route('dashboard.admin.periods.activate', $period) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="dash-btn-sm dash-btn-secondary">Set Aktif</button>
                        </form>
                    @endif
                    <a href="{{ route('dashboard.admin.periods.edit', $period) }}" class="dash-btn-sm dash-btn-soft">Edit Kabinet</a>
                    @if (auth()->user()?->canManageCriticalSystem() && $period->canBeDeleted(auth()->user()))
                        <form action="{{ route('dashboard.admin.periods.destroy', $period) }}" method="POST" class="inline ml-auto"
                            data-confirm-title="Hapus Periode"
                            data-confirm-ok="Ya, Hapus Periode"
                            data-confirm="{{ $period->is_active || $period->assignments_count > 0 ? 'PERHATIAN: Periode ini berstatus aktif atau memiliki data pengurus. Yakin ingin menghapus periode ' . $period->name . '?' : 'Hapus periode ' . $period->name . '?' }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="md:col-span-2 xl:col-span-3 dash-card p-10 text-center text-[#5F6368]">
                Belum ada periode kepengurusan.
            </div>
        @endforelse
    </div>

    <x-dashboard.pagination :paginator="$periods" />
</x-dashboard.layout>
