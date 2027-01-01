<x-dashboard.layout title="Divisi" header="Divisi">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Divisi"
        help="divisions"
        description="Daftar divisi dan badan pengurus harian. Urutan tampil pada halaman publik mengikuti nilai Sort Order.">
        <x-slot:actions>
            @if (auth()->user()?->canManageCriticalSystem())
                <a href="{{ route('dashboard.admin.divisions.create') }}" class="dash-btn dash-btn-primary">
                    + Tambah Divisi
                </a>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse ($divisions as $division)
            <div class="dash-card p-6 flex flex-col justify-between gap-5">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="dash-badge dash-badge-navy uppercase tracking-wider text-[11px]">
                            {{ $division->short_name ?: 'DIV' }}
                        </span>
                        <div class="flex items-center gap-1.5">
                            <span class="dash-badge dash-badge-info font-mono text-[11px]">#{{ $division->sort_order }}</span>
                            <span class="dash-badge {{ $division->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                {{ $division->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <h3 class="font-display text-xl font-bold text-[#102332] tracking-tight">{{ $division->name }}</h3>
                        @if ($division->parent)
                            <p class="text-xs text-[#5F6368] mt-1">Induk: <span class="font-semibold text-[#0B2538]">{{ $division->parent->name }}</span></p>
                        @endif
                    </div>
                </div>

                @if (auth()->user()?->canManageCriticalSystem())
                    <div class="pt-4 border-t border-[#F2ECE0] flex items-center justify-between gap-2">
                        <a href="{{ route('dashboard.admin.divisions.edit', $division) }}" class="dash-btn-sm dash-btn-soft">Edit Divisi</a>
                        <form action="{{ route('dashboard.admin.divisions.destroy', $division) }}" method="POST" class="inline"
                            data-confirm="Hapus divisi ini?">
                            @csrf @method('DELETE')
                            <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="md:col-span-2 xl:col-span-3 dash-card p-10 text-center text-[#5F6368]">
                Belum ada divisi.
            </div>
        @endforelse
    </div>

    <x-dashboard.pagination :paginator="$divisions" />
</x-dashboard.layout>
