<x-dashboard.layout title="Pemilu HIMATIF" header="Manajemen Pemilu">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-[#002F49]">Daftar Periode Pemilu</h2>
            <p class="text-sm text-slate-500">Kelola jadwal kampanye, voting, pengumuman pemenang, kandidat, dan DPT/token mahasiswa TI Aktif.</p>
        </div>
        <a href="{{ route('dashboard.admin.elections.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold transition">
            + Buat Pemilu Baru
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Tahun</th>
                        <th class="px-5 py-3.5">Tema</th>
                        <th class="px-5 py-3.5">Jadwal Voting</th>
                        <th class="px-5 py-3.5 text-center">Kandidat</th>
                        <th class="px-5 py-3.5 text-center">DPT / Suara</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($elections as $election)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-bold text-[#002F49]">{{ $election->year }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $election->theme ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <div>{{ $election->voting_start_at?->format('d M Y H:i') }}</div>
                                <div class="text-slate-400">s/d {{ $election->voting_end_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-center font-semibold">{{ $election->candidates_count }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="font-semibold text-[#002F49]">{{ $election->ballots_count }}</span>
                                <span class="text-slate-400">/ {{ $election->voters_count }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($election->is_active)
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('dashboard.admin.elections.show', $election) }}"
                                    class="inline-flex px-3 py-1.5 rounded-lg bg-[#002F49] text-white text-xs font-semibold hover:bg-[#001d2e]">
                                    Kelola
                                </a>
                                <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}"
                                    class="inline-flex px-3 py-1.5 rounded-lg bg-[#910E19] text-white text-xs font-semibold hover:bg-[#740a13]">
                                    DPT &amp; Token
                                </a>
                                @if (! $election->is_active)
                                    <form method="POST" action="{{ route('dashboard.admin.elections.activate', $election) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 cursor-pointer">
                                            Aktifkan
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('dashboard.admin.elections.edit', $election) }}"
                                    class="inline-flex px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('dashboard.admin.elections.destroy', $election) }}" class="inline"
                                    onsubmit="return confirm('Hapus periode Pemilu {{ $election->year }} beserta seluruh kandidat, DPT, dan suara?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada data pemilu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$elections" />
    </div>
</x-dashboard.layout>
