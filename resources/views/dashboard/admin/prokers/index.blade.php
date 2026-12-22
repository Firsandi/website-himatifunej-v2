<x-dashboard.layout title="Program Kerja" header="Manajemen Program Kerja">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Program Kerja"
        description="Kelola agenda kerja tiap divisi, jadwal pelaksanaan, link pendaftaran, dan susunan kepanitiaan.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.prokers.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Proker
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="dash-card p-4 mb-5">
        <form action="{{ route('dashboard.admin.prokers.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama proker..."
                class="flex-1 min-w-[220px] dash-input py-2">
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Cari</button>
            @if ($search !== '')
                <a href="{{ route('dashboard.admin.prokers.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>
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
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($prokers as $proker)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($proker->logo)
                                        <img src="{{ asset('storage/' . $proker->logo) }}" alt="{{ $proker->name }}"
                                            class="w-10 h-10 rounded-xl object-cover border border-[#DDD4C0]/70 shrink-0">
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
                                <form action="{{ route('dashboard.admin.prokers.destroy', $proker) }}" method="POST" class="inline"
                                    data-confirm="Hapus program kerja ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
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
