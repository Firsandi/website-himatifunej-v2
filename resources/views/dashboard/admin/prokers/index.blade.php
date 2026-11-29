<x-dashboard.layout title="Program Kerja" header="Manajemen Program Kerja">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <form action="{{ route('dashboard.admin.prokers.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama proker..."
                class="w-full sm:w-72 dash-input py-2">
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Cari</button>
            @if ($search !== '')
                <a href="{{ route('dashboard.admin.prokers.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>

        <a href="{{ route('dashboard.admin.prokers.create') }}" class="dash-btn dash-btn-primary">
            + Tambah Proker
        </a>
    </div>

    <div class="dash-table-wrap">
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
                <tbody class="divide-y divide-slate-100">
                    @forelse ($prokers as $proker)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($proker->logo)
                                        <img src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                            class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 text-xs font-extrabold flex items-center justify-center shrink-0">
                                            PK
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#002F49] truncate">{{ $proker->name }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ $proker->is_registration_open ? 'Registrasi Dibuka' : 'Registrasi Tutup' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td text-slate-600">{{ $proker->period?->name ?? '-' }}</td>
                            <td class="dash-td text-slate-600">{{ $proker->division?->name ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $proker->status ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $proker->status ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.prokers.edit', $proker) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form action="{{ route('dashboard.admin.prokers.destroy', $proker) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus program kerja ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada data program kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$prokers" />
</x-dashboard.layout>
