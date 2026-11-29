<x-dashboard.layout :title="'DPT & Token Pemilu '.$election->year" :header="'DPT & Token Voting — Pemilu '.$election->year">
    <div x-data="{ copiedId: null }" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('dashboard.admin.elections.show', $election) }}"
                class="text-sm font-semibold text-[#002F49] hover:underline">
                ← Kembali ke Ringkasan Pemilu {{ $election->year }}
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('dashboard.admin.elections.voters.sync-nim', $election) }}"
                    onsubmit="return confirm('Impor otomatis semua mahasiswa TI berstatus Aktif dari NIM Checker dan buat token voting unik untuk yang belum terdaftar?')">
                    @csrf
                    <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition cursor-pointer">
                        Sync NIM TI Aktif
                    </button>
                </form>

                <a href="{{ route('dashboard.admin.elections.voters.export', $election) }}"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    Export CSV
                </a>

                @if ($stats['failed'] > 0)
                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-failed', $election) }}"
                        onsubmit="return confirm('Kirim ulang email token ke semua pemilih berstatus Gagal?')">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition cursor-pointer">
                            Kirim Ulang Gagal ({{ $stats['failed'] }})
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-all', $election) }}"
                    onsubmit="return confirm('Kirim email token ke semua pemilih TI Aktif berstatus Pending?')">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-xs font-semibold transition cursor-pointer">
                        Kirim Semua Pending ({{ $stats['pending'] }})
                    </button>
                </form>
            </div>
        </div>

        <!-- Info Syarat NIM TI Aktif -->
        <div class="rounded-2xl bg-sky-50 border border-sky-200 px-5 py-3.5 text-xs text-sky-900">
            <strong>Validasi Ketat Pemilih &amp; Email Token:</strong> Hanya mahasiswa <strong>Teknologi Informasi</strong> dengan format NIM 12 digit
            (<code class="font-mono bg-white px-1.5 py-0.5 rounded border border-sky-200">XX24101020XX</code>, contoh <code class="font-mono">242410102056</code>)
            yang berstatus <strong>Aktif</strong> di <strong>NIM Checker</strong> yang dapat didaftarkan dan menerima email token ke <code class="font-mono">{nim}@mail.unej.ac.id</code>.
        </div>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <x-dashboard.stat-card label="Total DPT" :value="$stats['total']" />
            <x-dashboard.stat-card label="Sudah Vote" :value="$stats['voted']" />
            <x-dashboard.stat-card label="Email Pending" :value="$stats['pending']" />
            <x-dashboard.stat-card label="Email Terkirim" :value="$stats['sent']" />
            <x-dashboard.stat-card label="Email Gagal" :value="$stats['failed']" />
        </div>

        <!-- Form Tambah Satuan & Import CSV -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form method="POST" action="{{ route('dashboard.admin.elections.voters.store', $election) }}"
                class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-[#002F49]">Tambah Pemilih &amp; Token Satuan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">NIM Mahasiswa TI Aktif *</label>
                        <input type="text" name="nim" value="{{ old('nim') }}" placeholder="Contoh: 242410102056" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Token Custom (Opsional)</label>
                        <input type="text" name="token" value="{{ old('token') }}" placeholder="Kosongkan = auto 8 digit"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="send_email" value="1" class="rounded border-slate-300 text-[#910E19]">
                        Langsung kirim token ke email UNEJ
                    </label>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] hover:bg-[#001d2e] text-white text-xs font-semibold cursor-pointer">
                        + Tambah Pemilih
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('dashboard.admin.elections.voters.import', $election) }}"
                enctype="multipart/form-data"
                class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                @csrf
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-[#002F49]">Import DPT via CSV / TXT</h3>
                    <a href="{{ route('dashboard.admin.elections.voters.template', $election) }}"
                        class="text-xs font-semibold text-[#910E19] hover:underline">
                        Download Template CSV
                    </a>
                </div>
                <p class="text-xs text-slate-500">Format 1 kolom (<code class="font-mono">nim</code>) atau 2 kolom (<code class="font-mono">nim,token</code>). Baris non-TI atau tidak aktif otomatis ditolak.</p>
                <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center pt-1">
                    <input type="file" name="file" accept=".csv,.txt" required class="text-xs text-slate-600 flex-1">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] hover:bg-[#001d2e] text-white text-xs font-semibold cursor-pointer">
                        Import NIM
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter -->
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM..."
                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-mono">
            <select name="voted" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                <option value="">Semua Status Vote</option>
                <option value="1" {{ $votedFilter === '1' ? 'selected' : '' }}>Sudah Vote</option>
                <option value="0" {{ $votedFilter === '0' ? 'selected' : '' }}>Belum Vote</option>
            </select>
            <select name="email_status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                <option value="">Semua Status Email</option>
                <option value="0" {{ $emailFilter === '0' ? 'selected' : '' }}>Pending</option>
                <option value="1" {{ $emailFilter === '1' ? 'selected' : '' }}>Terkirim</option>
                <option value="2" {{ $emailFilter === '2' ? 'selected' : '' }}>Gagal</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
            @if ($search !== '' || $votedFilter !== null || $emailFilter !== null)
                <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}"
                    class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Reset</a>
            @endif
        </form>

        <!-- Tabel Pemilih -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">NIM</th>
                            <th class="px-5 py-3">Token Voting</th>
                            <th class="px-5 py-3">Status Vote</th>
                            <th class="px-5 py-3">Status Email</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($voters as $voter)
                            @php
                                $emailBadge = match ($voter->email_status?->value) {
                                    1 => 'bg-emerald-100 text-emerald-700',
                                    2 => 'bg-red-100 text-red-700',
                                    default => 'bg-amber-100 text-amber-800',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3 font-semibold font-mono text-[#002F49]">{{ $voter->nim }}</td>
                                <td class="px-5 py-3">
                                    <div class="inline-flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold bg-slate-100 px-2.5 py-1 rounded-lg tracking-wider">{{ $voter->token }}</span>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $voter->token }}'); copiedId = {{ $voter->id }}; setTimeout(() => { if (copiedId === {{ $voter->id }}) copiedId = null }, 1500)"
                                            class="text-[11px] font-semibold text-slate-500 hover:text-[#002F49] cursor-pointer">
                                            <span x-show="copiedId !== {{ $voter->id }}">Salin</span>
                                            <span x-show="copiedId === {{ $voter->id }}" x-cloak class="text-emerald-600">Tersalin ✓</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($voter->has_voted)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Sudah Vote</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Belum Vote</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $emailBadge }}">
                                        {{ $voter->email_status?->label() ?? 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-token', [$election, $voter]) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#002F49] hover:bg-[#001d2e] text-white text-xs font-semibold cursor-pointer">
                                            Kirim Email
                                        </button>
                                    </form>
                                    @if (! $voter->has_voted)
                                        <form method="POST" action="{{ route('dashboard.admin.elections.voters.regenerate-token', [$election, $voter]) }}" class="inline"
                                            onsubmit="return confirm('Buat token baru untuk NIM {{ $voter->nim }}? Token lama tidak akan berlaku lagi.')">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded-lg border border-amber-300 text-amber-800 hover:bg-amber-50 text-xs font-semibold cursor-pointer">
                                                Reset Token
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.destroy', [$election, $voter]) }}" class="inline"
                                        onsubmit="return confirm('Hapus pemilih ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold cursor-pointer">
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
    </div>
</x-dashboard.layout>
