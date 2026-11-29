<x-dashboard.layout title="Proker Saya" header="Proker Saya">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                <tr>
                    <th class="px-6 py-3.5">Program Kerja</th>
                    <th class="px-6 py-3.5">Divisi</th>
                    <th class="px-6 py-3.5">Pendaftaran</th>
                    <th class="px-6 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($prokers as $proker)
                    <tr>
                        <td class="px-6 py-4 font-bold text-slate-900">{{ $proker->name }}</td>
                        <td class="px-6 py-4 text-slate-600">{{ $proker->division?->name ?? '-' }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $proker->is_registration_open ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $proker->is_registration_open ? 'Dibuka' : 'Tutup' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('dashboard.pengurus.prokers.edit', $proker) }}"
                                class="px-3 py-1.5 rounded-lg bg-[#002F49] text-white text-xs font-bold">Kelola</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-slate-500">Anda belum ditugaskan pada program kerja mana pun.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-dashboard.pagination :paginator="$prokers" />
</x-dashboard.layout>
