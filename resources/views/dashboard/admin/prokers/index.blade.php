<x-dashboard.layout title="Program Kerja" header="Manajemen Program Kerja">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <form action="{{ route('dashboard.admin.prokers.index') }}" method="GET" class="flex items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama proker..."
                class="w-full sm:w-72 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
            <button type="submit"
                class="px-4 py-2 rounded-xl bg-[#013049] hover:bg-[#012438] text-white text-sm font-bold cursor-pointer transition">
                Cari
            </button>
            @if ($search !== '')
                <a href="{{ route('dashboard.admin.prokers.index') }}"
                    class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">
                    Reset
                </a>
            @endif
        </form>

        <a href="{{ route('dashboard.admin.prokers.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-bold transition">
            + Tambah Proker
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Program Kerja</th>
                        <th class="px-6 py-3.5">Periode</th>
                        <th class="px-6 py-3.5">Divisi</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($prokers as $proker)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($proker->logo)
                                        <img src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                            class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold flex items-center justify-center shrink-0">
                                            PK
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate">{{ $proker->name }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ $proker->is_registration_open ? 'Registrasi Dibuka' : 'Registrasi Tutup' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $proker->period?->name ?? '-' }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $proker->division?->name ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $proker->status ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $proker->status ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.prokers.edit', $proker) }}"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                                    Edit
                                </a>
                                <form action="{{ route('dashboard.admin.prokers.destroy', $proker) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus program kerja ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada program kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$prokers" />
</x-dashboard.layout>

