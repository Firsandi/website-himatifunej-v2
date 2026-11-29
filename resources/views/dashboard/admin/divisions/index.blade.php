<x-dashboard.layout title="Divisi" header="Manajemen Divisi">
    <x-dashboard.page-header description="Urutan tampil divisi pada halaman publik mengikuti nilai Sort Order.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.divisions.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Divisi
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Urutan</th>
                        <th class="dash-th">Nama Divisi</th>
                        <th class="dash-th">Singkatan</th>
                        <th class="dash-th">Induk</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($divisions as $division)
                        <tr class="dash-tr">
                            <td class="dash-td text-slate-500 font-mono text-xs">{{ $division->sort_order }}</td>
                            <td class="dash-td font-bold text-[#002F49]">{{ $division->name }}</td>
                            <td class="dash-td text-slate-600">{{ $division->short_name ?? '-' }}</td>
                            <td class="dash-td text-slate-600">{{ $division->parent?->name ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $division->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $division->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.divisions.edit', $division) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form action="{{ route('dashboard.admin.divisions.destroy', $division) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus divisi ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada divisi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$divisions" />
</x-dashboard.layout>
