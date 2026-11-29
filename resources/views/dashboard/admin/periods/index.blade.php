<x-dashboard.layout title="Periode Kabinet" header="Periode Kepengurusan">
    <x-dashboard.page-header description="Kelola periode kepengurusan HIMATIF lintas tahun.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.periods.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Periode
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Nama Periode</th>
                        <th class="dash-th">Slug / Tahun</th>
                        <th class="dash-th">Pengurus</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($periods as $period)
                        <tr class="dash-tr">
                            <td class="dash-td font-bold text-[#002F49]">{{ $period->name }}</td>
                            <td class="dash-td text-slate-600 font-mono text-xs">{{ $period->slug }}</td>
                            <td class="dash-td text-slate-600">{{ $period->assignments_count }} orang</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $period->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $period->is_active ? 'Aktif' : 'Arsip' }}
                                </span>
                            </td>
                            <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                @if (! $period->is_active)
                                    <form action="{{ route('dashboard.admin.periods.activate', $period) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="dash-btn-sm dash-btn-success">Aktifkan</button>
                                    </form>
                                @endif
                                <a href="{{ route('dashboard.admin.periods.edit', $period) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form action="{{ route('dashboard.admin.periods.destroy', $period) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus periode ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada periode.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$periods" />
</x-dashboard.layout>
