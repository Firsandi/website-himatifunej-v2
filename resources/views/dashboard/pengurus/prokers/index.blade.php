<x-dashboard.layout title="Proker Saya" header="Proker Saya">
    <x-dashboard.page-header
        eyebrow="Pengurus"
        title="Program Kerja Saya"
        description="Daftar program kerja di divisi Anda atau yang mencantumkan Anda sebagai panitia." />

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Program Kerja</th>
                        <th class="dash-th">Divisi</th>
                        <th class="dash-th">Pendaftaran</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($prokers as $proker)
                        <tr class="dash-tr">
                            <td class="dash-td font-bold text-[#0B2538]">{{ $proker->name }}</td>
                            <td class="dash-td text-[#5F6368]">{{ $proker->division?->name ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $proker->is_registration_open ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $proker->is_registration_open ? 'Dibuka' : 'Tutup' }}
                                </span>
                            </td>
                            <td class="dash-td text-right">
                                <a href="{{ route('dashboard.pengurus.prokers.edit', $proker) }}" class="dash-btn-sm dash-btn-secondary">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-[#5F6368]">Anda belum ditugaskan pada program kerja mana pun.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$prokers" />
</x-dashboard.layout>
