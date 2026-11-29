<x-dashboard.layout :title="'DPT Pemilu '.$election->year" :header="'Daftar Pemilih Tetap — Pemilu '.$election->year">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <a href="{{ route('dashboard.admin.elections.show', $election) }}"
            class="text-sm font-semibold text-[#002F49] hover:underline">
            ← Kembali ke Ringkasan Pemilu {{ $election->year }}
        </a>

        <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-all', $election) }}"
            onsubmit="return confirm('Kirim email token ke semua pemilih berstatus Pending?')">
            @csrf
            <button type="submit"
                class="px-4 py-2 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold transition">
                Kirim Semua Token Pending
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <form method="POST" action="{{ route('dashboard.admin.elections.voters.store', $election) }}"
            class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-bold text-[#002F49]">Tambah Pemilih Satuan</h3>
            <div class="flex gap-2">
                <input type="text" name="nim" placeholder="Masukkan NIM" required
                    class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-semibold">
                    Tambah
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('dashboard.admin.elections.voters.import', $election) }}"
            enctype="multipart/form-data"
            class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-bold text-[#002F49]">Import DPT via CSV / TXT</h3>
            <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center">
                <input type="file" name="file" accept=".csv,.txt" required class="text-xs text-slate-600 flex-1">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-semibold">
                    Import NIM
                </button>
            </div>
        </form>
    </div>

    <!-- Filter -->
    <form method="GET" class="flex flex-wrap gap-3 mb-4">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM..."
            class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
        <select name="voted" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <option value="">Semua Status Vote</option>
            <option value="1" {{ $votedFilter === '1' ? 'selected' : '' }}>Sudah Vote</option>
            <option value="0" {{ $votedFilter === '0' ? 'selected' : '' }}>Belum Vote</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">NIM</th>
                        <th class="px-5 py-3">Token</th>
                        <th class="px-5 py-3">Status Vote</th>
                        <th class="px-5 py-3">Status Email</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($voters as $voter)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-[#002F49]">{{ $voter->nim }}</td>
                            <td class="px-5 py-3 font-mono text-xs bg-slate-50">{{ $voter->token }}</td>
                            <td class="px-5 py-3">
                                @if ($voter->has_voted)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Sudah Vote</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Belum Vote</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs font-semibold">
                                {{ $voter->email_status?->label() ?? 'Pending' }}
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-token', [$election, $voter]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-[#002F49] text-white text-xs font-semibold">
                                        Kirim Token
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.admin.elections.voters.destroy', [$election, $voter]) }}" class="inline"
                                    onsubmit="return confirm('Hapus pemilih ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-red-600 text-xs font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data pemilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$voters" />
    </div>
</x-dashboard.layout>
