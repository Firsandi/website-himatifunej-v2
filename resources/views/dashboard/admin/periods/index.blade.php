<x-dashboard.layout title="Periode Kabinet" header="Periode Kepengurusan">
    <div class="flex justify-between items-center mb-6">
        <p class="text-sm text-slate-600">Kelola periode kepengurusan HIMATIF lintas tahun.</p>
        <a href="{{ route('dashboard.admin.periods.create') }}"
            class="px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-bold transition">
            + Tambah Periode
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Nama Periode</th>
                        <th class="px-6 py-3.5">Slug / Tahun</th>
                        <th class="px-6 py-3.5">Pengurus</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($periods as $period)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-bold text-slate-900">{{ $period->name }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $period->slug }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $period->assignments_count }} orang</td>
                            <td class="px-6 py-4">
                                @if ($period->is_active)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Arsip</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                @if (! $period->is_active)
                                    <form action="{{ route('dashboard.admin.periods.activate', $period) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                            Aktifkan
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('dashboard.admin.periods.edit', $period) }}"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">Edit</a>
                                <form action="{{ route('dashboard.admin.periods.destroy', $period) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus periode ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada periode.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$periods" />
</x-dashboard.layout>
