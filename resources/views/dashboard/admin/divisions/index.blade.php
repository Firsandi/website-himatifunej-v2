<x-dashboard.layout title="Divisi" header="Manajemen Divisi">
    <div class="flex justify-between items-center mb-6">
        <p class="text-sm text-slate-600">Urutan tampil divisi pada halaman publik mengikuti nilai Sort Order.</p>
        <a href="{{ route('dashboard.admin.divisions.create') }}"
            class="px-4 py-2.5 rounded-xl bg-[#910E19] text-white text-sm font-bold">
            + Tambah Divisi
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Urutan</th>
                        <th class="px-6 py-3.5">Nama Divisi</th>
                        <th class="px-6 py-3.5">Singkatan</th>
                        <th class="px-6 py-3.5">Induk</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($divisions as $division)
                        <tr>
                            <td class="px-6 py-4 text-slate-500">{{ $division->sort_order }}</td>
                            <td class="px-6 py-4 font-bold text-slate-900">{{ $division->name }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $division->short_name ?? '-' }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $division->parent?->name ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $division->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $division->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('dashboard.admin.divisions.edit', $division) }}"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">Edit</a>
                                <form action="{{ route('dashboard.admin.divisions.destroy', $division) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus divisi ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$divisions" />
</x-dashboard.layout>
