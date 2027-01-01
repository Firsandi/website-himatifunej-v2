<x-dashboard.layout :title="'Pemilih (DPT) & Token Pemilu '.$election->year" :header="'Pemilih (DPT) & Token Pemilu '.$election->year">
    <div x-data="{
        copiedId: null,
        selectedIds: [],
        addPanelOpen: {{ $errors->any() ? 'true' : 'false' }},
        dangerMenuOpen: false,
        resetModalOpen: false,
        confirmResetText: '',
        toggleAll(checked, ids) {
            this.selectedIds = checked ? ids : [];
        }
    }" class="space-y-5">
        <x-dashboard.election-tabs :election="$election" active="voters">
            <x-slot:actions>
                <x-dashboard.help-button feature="election-voters" />
            </x-slot:actions>
        </x-dashboard.election-tabs>

        <!-- Ringkasan Statistik (4 Kartu Ringkas) -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4 min-h-[144px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Total Pemilih (DPT)</div>
                <div class="text-4xl font-extrabold tracking-tight text-[#0B2538] leading-none">{{ $stats['total'] }}</div>
                <div class="text-xs text-[#5F6368]">Terdaftar di periode ini</div>
            </div>

            <div class="rounded-[28px] bg-[#0B2538] text-white p-6 shadow-[0_18px_40px_-22px_rgba(11,32,56,0.55)] flex flex-col justify-between gap-4 min-h-[144px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#AEBBCB]">Sudah Vote</div>
                <div class="text-4xl font-extrabold tracking-tight leading-none">{{ $stats['voted'] }}</div>
                <div class="text-xs text-[#AEBBCB]">Suara masuk terverifikasi</div>
            </div>

            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4 min-h-[144px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Mode Online / TPS</div>
                <div class="flex items-baseline gap-1.5 leading-none">
                    <span class="text-4xl font-extrabold tracking-tight text-[#0B2538]">{{ $stats['online'] }}</span>
                    <span class="text-2xl font-medium text-[#8A95A5]">/ {{ $stats['offline'] }}</span>
                </div>
                <div class="text-xs text-[#5F6368]">Pemilih Online vs TPS</div>
            </div>

            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4 min-h-[144px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Email Pending / Gagal</div>
                <div class="flex items-baseline gap-1.5 leading-none">
                    <span class="text-4xl font-extrabold tracking-tight text-[#0B2538]">{{ $stats['pending'] }}</span>
                    <span class="text-2xl font-medium text-[#8C2518]">/ {{ $stats['failed'] }}</span>
                </div>
                <div class="text-xs text-[#5F6368]">Khusus pemilih mode Online</div>
            </div>
        </section>

        <!-- Toolbar Aksi Utama -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="addPanelOpen = !addPanelOpen"
                    class="h-10 px-4 rounded-full bg-[#0B2538] hover:bg-[#132f4f] text-white text-xs font-semibold transition cursor-pointer">
                    <span x-text="addPanelOpen ? 'Tutup Form Tambah' : '+ Tambah / Import'"></span>
                </button>

                <form method="POST" action="{{ route('dashboard.admin.elections.voters.sync-nim', $election) }}"
                    data-confirm="Impor otomatis semua mahasiswa TI berstatus Aktif dari NIM Checker dan buat token voting unik untuk yang belum terdaftar?">
                    @csrf
                    <button type="submit"
                        class="h-10 px-4 rounded-full border-[1.5px] border-[#DDD4C0] bg-white hover:border-[#0B2538] text-[#0B2538] text-xs font-semibold transition cursor-pointer">
                        Sync NIM TI Aktif
                    </button>
                </form>

                <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-all', $election) }}"
                    data-confirm="Kirim email token ke semua pemilih mode ONLINE berstatus Pending? (Pemilih Offline otomatis dilewati)">
                    @csrf
                    <button type="submit"
                        class="h-10 px-4 rounded-full bg-[#8C2518] hover:bg-[#821528] text-white text-xs font-semibold transition cursor-pointer">
                        Kirim Online Pending ({{ $stats['pending'] }})
                    </button>
                </form>

                @if ($stats['failed'] > 0)
                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-failed', $election) }}"
                        data-confirm="Kirim ulang email token ke semua pemilih berstatus Gagal?">
                        @csrf
                        <button type="submit"
                            class="h-10 px-4 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition cursor-pointer">
                            Ulang Gagal ({{ $stats['failed'] }})
                        </button>
                    </form>
                @endif

                <a href="{{ route('dashboard.admin.elections.voters.export', $election) }}"
                    class="inline-flex items-center h-10 px-4 rounded-full border-[1.5px] border-[#DDD4C0] bg-white hover:border-[#0B2538] text-[#0B2538] text-xs font-semibold transition">
                    Export CSV
                </a>
            </div>

            <!-- Dropdown Hapus Massal -->
            <div class="flex items-center gap-2">
                <form id="bulk-delete-form" method="POST" action="{{ route('dashboard.admin.elections.voters.bulk-destroy', $election) }}"
                    data-confirm="Hapus pemilih yang dicentang? Pemilih yang sudah voting otomatis dilewati.">
                    @csrf
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="voter_ids[]" :value="id">
                    </template>
                    <button type="submit" x-show="selectedIds.length > 0" x-cloak
                        class="h-10 px-4 rounded-full bg-[#8C2518] hover:bg-[#821528] text-white text-xs font-semibold transition cursor-pointer">
                        Hapus Terpilih (<span x-text="selectedIds.length"></span>)
                    </button>
                </form>

                @if ($stats['total'] > 0)
                    <div class="relative" @click.away="dangerMenuOpen = false">
                        <button type="button" @click="dangerMenuOpen = !dangerMenuOpen"
                            class="h-10 px-4 rounded-full border-[1.5px] border-[#8C2518]/30 bg-white hover:bg-[#8C2518]/5 text-[#8C2518] text-xs font-semibold transition cursor-pointer inline-flex items-center gap-1.5">
                            <span>Hapus Massal</span>
                            <span class="text-[10px]">&#9662;</span>
                        </button>
                        <div x-show="dangerMenuOpen" x-cloak
                            class="absolute right-0 mt-1.5 w-52 bg-white rounded-2xl border border-[#E6E9EE] shadow-xl py-1.5 z-30">
                            <form method="POST" action="{{ route('dashboard.admin.elections.voters.destroy-unvoted', $election) }}"
                                data-confirm="Hapus SEMUA pemilih yang BELUM melakukan voting pada periode ini? Pemilih yang sudah vote tetap aman.">
                                @csrf
                                <button type="submit"
                                    class="w-full text-left px-4 py-2 text-xs font-semibold text-[#0B2538] hover:bg-[#8C2518]/5 hover:text-[#8C2518] cursor-pointer">
                                    Hapus Belum Vote
                                </button>
                            </form>
                            @if (auth()->user()?->canManagePemiluFull())
                                <button type="button" @click.stop="dangerMenuOpen = false; resetModalOpen = true; confirmResetText = ''"
                                    class="w-full text-left px-4 py-2 text-xs font-bold text-[#8C2518] hover:bg-[#8C2518]/5 cursor-pointer">
                                    Reset Semua DPT...
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Panel Tambah Satuan & Import CSV (Collapsible) -->
        <div x-show="addPanelOpen" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <form method="POST" action="{{ route('dashboard.admin.elections.voters.store', $election) }}"
                class="bg-white rounded-2xl border border-[#DDD4C0]/70 p-5 space-y-4">
                @csrf
                <div>
                    <h3 class="text-sm font-bold text-[#0B2538]">Tambah Pemilih Satuan</h3>
                    <p class="text-xs text-[#5F6368]">Hanya menerima NIM mahasiswa TI berstatus Aktif.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#5F6368] mb-1">NIM TI Aktif *</label>
                        <input type="text" name="nim" value="{{ old('nim') }}" required placeholder="242410102001"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono focus:border-[#0B2538] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#5F6368] mb-1">Mode Voting</label>
                        <select name="voting_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0B2538] focus:outline-none">
                            <option value="online">Online (Email)</option>
                            <option value="offline">Offline (TPS)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#5F6368] mb-1">Token (Opsional)</label>
                        <input type="text" name="token" value="{{ old('token') }}" placeholder="Auto"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase focus:border-[#0B2538] focus:outline-none">
                    </div>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-[#5F6368] cursor-pointer">
                        <input type="checkbox" name="send_email" value="1" class="rounded border-slate-300 text-[#8C2518]">
                        <span>Langsung kirim email (Online)</span>
                    </label>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-[#0B2538] hover:bg-[#001d2e] text-white text-xs font-semibold transition cursor-pointer">
                        + Tambah
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('dashboard.admin.elections.voters.import', $election) }}" enctype="multipart/form-data"
                class="bg-white rounded-2xl border border-[#DDD4C0]/70 p-5 space-y-4">
                @csrf
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-[#0B2538]">Import CSV Pemilih</h3>
                        <p class="text-xs text-[#5F6368]">Kolom: <code class="font-mono">nim, token, mode</code> (<code class="font-mono">online</code> / <code class="font-mono">offline</code>).</p>
                    </div>
                    <a href="{{ route('dashboard.admin.elections.voters.template', $election) }}"
                        class="text-xs font-semibold text-[#8C2518] hover:underline shrink-0">
                        Template CSV
                    </a>
                </div>
                <input type="file" name="file" accept=".csv,.txt" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#5F6368] bg-[#F2ECE0]/60">
                <div class="flex justify-end">
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-[#0B2538] hover:bg-[#001d2e] text-white text-xs font-semibold transition cursor-pointer">
                        Import CSV
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter & Search -->
        @php
            $activeVoterFilters = ($modeFilter !== null && $modeFilter !== '' ? 1 : 0)
                + ($votedFilter !== null && $votedFilter !== '' ? 1 : 0)
                + ($emailFilter !== null && $emailFilter !== '' ? 1 : 0);
        @endphp
        <x-dashboard.filter-bar
            :search-value="$search"
            search-placeholder="Cari NIM pemilih..."
            :reset-url="route('dashboard.admin.elections.voters.index', $election)"
            :active-count="$activeVoterFilters">
            <div>
                <label class="dash-label">Mode Voting</label>
                <select name="voting_mode" class="dash-select w-full">
                    <option value="">Semua Mode</option>
                    <option value="online" {{ $modeFilter === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ $modeFilter === 'offline' ? 'selected' : '' }}>Offline (TPS)</option>
                </select>
            </div>
            <div>
                <label class="dash-label">Status Vote</label>
                <select name="voted" class="dash-select w-full">
                    <option value="">Semua Status Vote</option>
                    <option value="1" {{ $votedFilter === '1' ? 'selected' : '' }}>Sudah Memilih</option>
                    <option value="0" {{ $votedFilter === '0' ? 'selected' : '' }}>Belum Memilih</option>
                </select>
            </div>
            <div>
                <label class="dash-label">Status Email Token</label>
                <select name="email_status" class="dash-select w-full">
                    <option value="">Semua Status Email</option>
                    <option value="0" {{ $emailFilter === '0' ? 'selected' : '' }}>Belum Dikirim</option>
                    <option value="1" {{ $emailFilter === '1' ? 'selected' : '' }}>Terkirim</option>
                    <option value="2" {{ $emailFilter === '2' ? 'selected' : '' }}>Gagal</option>
                </select>
            </div>
        </x-dashboard.filter-bar>

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-2.5">
            @forelse ($voters as $voter)
                @php
                    $isOffline = $voter->voting_mode?->value === 'offline';
                    $emailBadge = match ($voter->email_status?->value) {
                        1 => 'bg-emerald-50 text-emerald-700',
                        2 => 'bg-red-50 text-red-700',
                        default => 'bg-amber-50 text-amber-800',
                    };
                @endphp
                <div class="dash-card p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if (! $voter->has_voted)
                                <input type="checkbox" value="{{ $voter->id }}"
                                    x-model.number="selectedIds"
                                    class="rounded border-slate-300 text-[#8C2518] focus:ring-[#8C2518] shrink-0">
                            @endif
                            <span class="font-mono font-bold text-sm text-[#0B2538]">{{ $voter->nim }}</span>
                        </div>
                        <div class="flex flex-wrap justify-end gap-1">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $isOffline ? 'bg-amber-50 text-amber-800' : 'bg-sky-50 text-sky-700' }}">
                                {{ $isOffline ? 'TPS' : 'Online' }}
                            </span>
                            @if ($voter->has_voted)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700">Sudah Vote</span>
                            @else
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-[#5F6368]">Belum</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div class="inline-flex items-center gap-1.5">
                            <span class="font-mono text-[11px] font-bold bg-slate-100 px-2 py-0.5 rounded-lg tracking-wider">{{ $voter->token }}</span>
                            <button type="button"
                                @click="navigator.clipboard.writeText('{{ $voter->token }}'); copiedId = {{ $voter->id }}; setTimeout(() => { if (copiedId === {{ $voter->id }}) copiedId = null }, 1500)"
                                class="text-[11px] font-semibold text-[#5F6368] hover:text-[#0B2538] cursor-pointer">
                                <span x-show="copiedId !== {{ $voter->id }}">Salin</span>
                                <span x-show="copiedId === {{ $voter->id }}" x-cloak class="text-emerald-600">Tersalin</span>
                            </button>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $emailBadge }}">
                            {{ ($isOffline && $voter->email_status?->value === 0) ? 'TPS' : ($voter->email_status?->label() ?? 'Pending') }}
                        </span>
                    </div>
                    <div class="pt-2 border-t border-[#F2ECE0] flex flex-wrap items-center justify-end gap-1.5">
                        @if (! $voter->has_voted)
                            <form method="POST" action="{{ route('dashboard.admin.elections.voters.toggle-mode', [$election, $voter]) }}" class="inline">
                                @csrf
                                <button type="submit" class="dash-btn-sm dash-btn-outline cursor-pointer">{{ $isOffline ? 'Ke Online' : 'Ke TPS' }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-token', [$election, $voter]) }}" class="inline">
                            @csrf
                            <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer">Kirim</button>
                        </form>
                        <form method="POST" action="{{ route('dashboard.admin.elections.voters.destroy', [$election, $voter]) }}" class="inline"
                            data-confirm="Hapus pemilih ini?">
                            @csrf @method('DELETE')
                            <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada data pemilih.</div>
            @endforelse
        </div>

        <!-- Tabel Pemilih -->
        <div class="hidden md:block dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th w-10">
                                @php
                                    $pageUnvotedIds = $voters->getCollection()->where('has_voted', false)->pluck('id')->values()->all();
                                @endphp
                                <input type="checkbox"
                                    @change="toggleAll($event.target.checked, {{ \Illuminate\Support\Js::from($pageUnvotedIds) }})"
                                    :checked="{{ count($pageUnvotedIds) }} > 0 && selectedIds.length === {{ count($pageUnvotedIds) }}"
                                    class="rounded border-slate-300 text-[#8C2518] focus:ring-[#8C2518]"
                                    title="Pilih semua yang belum vote di halaman ini">
                            </th>
                            <th class="dash-th">NIM</th>
                            <th class="dash-th">Token</th>
                            <th class="dash-th">Mode</th>
                            <th class="dash-th">Status Vote</th>
                            <th class="dash-th">Email</th>
                            <th class="dash-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($voters as $voter)
                            @php
                                $emailBadge = match ($voter->email_status?->value) {
                                    1 => 'bg-emerald-50 text-emerald-700',
                                    2 => 'bg-red-50 text-red-700',
                                    default => 'bg-amber-50 text-amber-800',
                                };
                            @endphp
                            <tr class="hover:bg-[#F2ECE0]/60/60">
                                <td class="px-5 py-3">
                                    @if (! $voter->has_voted)
                                        <input type="checkbox" value="{{ $voter->id }}"
                                            x-model.number="selectedIds"
                                            class="rounded border-slate-300 text-[#8C2518] focus:ring-[#8C2518]">
                                    @endif
                                </td>
                                <td class="px-5 py-3 font-semibold font-mono text-sm text-[#0B2538]">{{ $voter->nim }}</td>
                                <td class="px-5 py-3">
                                    <div class="inline-flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold bg-slate-100 px-2.5 py-1 rounded-lg tracking-wider">{{ $voter->token }}</span>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $voter->token }}'); copiedId = {{ $voter->id }}; setTimeout(() => { if (copiedId === {{ $voter->id }}) copiedId = null }, 1500)"
                                            class="text-[11px] font-semibold text-slate-400 hover:text-[#0B2538] cursor-pointer">
                                            <span x-show="copiedId !== {{ $voter->id }}">Salin</span>
                                            <span x-show="copiedId === {{ $voter->id }}" x-cloak class="text-emerald-600">Tersalin</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @php
                                        $isOffline = $voter->voting_mode?->value === 'offline';
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $isOffline ? 'bg-amber-50 text-amber-800' : 'bg-sky-50 text-sky-700' }}">
                                        {{ $isOffline ? 'TPS' : 'Online' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($voter->has_voted)
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700">
                                            Sudah {{ $voter->vote_channel === 'kiosk' ? '(TPS)' : '(Online)' }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-[#5F6368]">Belum</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($voter->voting_mode?->value === 'offline' && $voter->email_status?->value === 0)
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-[#5F6368]">TPS</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $emailBadge }}">
                                            {{ $voter->email_status?->label() ?? 'Pending' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1">
                                    @if (! $voter->has_voted)
                                        <form method="POST" action="{{ route('dashboard.admin.elections.voters.toggle-mode', [$election, $voter]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#DDD4C0]/70 text-[#5F6368] hover:bg-[#F2ECE0]/60 text-xs font-semibold cursor-pointer">
                                                {{ $voter->voting_mode?->value === 'offline' ? 'Ke Online' : 'Ke TPS' }}
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.send-token', [$election, $voter]) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0B2538] hover:bg-[#001d2e] text-white text-xs font-semibold cursor-pointer">
                                            Kirim
                                        </button>
                                    </form>
                                    @if (! $voter->has_voted)
                                        <form method="POST" action="{{ route('dashboard.admin.elections.voters.regenerate-token', [$election, $voter]) }}" class="inline"
                                            data-confirm="Buat token baru untuk NIM {{ $voter->nim }}?">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#DDD4C0]/70 text-[#5F6368] hover:bg-[#F2ECE0]/60 text-xs font-semibold cursor-pointer">
                                                Reset Token
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.destroy', [$election, $voter]) }}" class="inline"
                                        data-confirm="Hapus pemilih ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-[#5F6368]">Belum ada data pemilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            <x-dashboard.pagination :paginator="$voters" />
        </div>

        @if (auth()->user()?->canManagePemiluFull())
            <!-- Modal Konfirmasi Reset Semua DPT -->
            <div x-show="resetModalOpen" x-cloak x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
                <div @click.away="resetModalOpen = false" class="bg-white rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-md w-full p-7 space-y-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Konfirmasi Berbahaya</div>
                            <h3 class="font-display text-xl font-bold text-[#102332] mt-0.5">Reset Seluruh Daftar Pemilih (DPT)</h3>
                        </div>
                        <button type="button" @click="resetModalOpen = false"
                            class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer transition shrink-0">✕</button>
                    </div>
                    <p class="text-xs text-[#5F6368] leading-relaxed">
                        Tindakan ini akan menghapus <strong>semua {{ $stats['total'] }} pemilih</strong> pada Pemilu {{ $election->year }}, termasuk pemilih yang sudah melakukan voting.
                    </p>
                    <form method="POST" action="{{ route('dashboard.admin.elections.voters.reset-all', $election) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="dash-label">Ketik <code class="font-mono bg-[#F9ECEA] text-[#8C2518] px-1.5 py-0.5 rounded">RESET</code> untuk konfirmasi:</label>
                            <input type="text" name="confirm_text" x-model="confirmResetText" required autocomplete="off"
                                placeholder="RESET"
                                class="dash-input font-mono uppercase">
                        </div>
                        <div class="flex justify-end gap-2.5 pt-3 border-t border-[#F2ECE0]">
                            <button type="button" @click="resetModalOpen = false" class="dash-btn dash-btn-soft dash-btn-sm px-5 py-2.5">Batal</button>
                            <button type="submit"
                                :disabled="confirmResetText.trim().toUpperCase() !== 'RESET'"
                                :class="confirmResetText.trim().toUpperCase() === 'RESET' ? 'bg-[#8C2518] hover:bg-[#721D13] text-white cursor-pointer' : 'bg-[#F2ECE0] text-[#5F6368]/60 cursor-not-allowed'"
                                class="px-5 py-2.5 rounded-full text-xs font-semibold transition">
                                Hapus Semua Pemilih
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-dashboard.layout>
