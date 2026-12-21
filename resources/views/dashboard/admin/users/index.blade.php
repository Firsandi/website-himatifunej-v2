<x-dashboard.layout title="Keanggotaan" header="Manajemen Keanggotaan">
    <div x-data="{ importOpen: {{ $errors->hasAny(['bulk_import', 'csv_file']) ? 'true' : 'false' }} }">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Manajemen Keanggotaan"
        description="Kelola data pengurus, peran akun, penempatan divisi per periode, dan ekspor daftar anggota.">
        <x-slot:actions>
            <a href="{{ route('dashboard.adoption.index') }}" class="dash-btn dash-btn-soft">
                Pantauan Adopsi
            </a>
            <button type="button" @click="importOpen = true" class="dash-btn dash-btn-secondary cursor-pointer">
                Import Massal
            </button>
            <a href="{{ route('dashboard.admin.users.transfer') }}" class="dash-btn dash-btn-secondary">
                Transfer Pengurus
            </a>
            <a href="{{ route('dashboard.admin.users.export', request()->only(['q', 'period_id', 'role'])) }}" class="dash-btn dash-btn-outline">
                Export CSV
            </a>
            <a href="{{ route('dashboard.admin.users.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Anggota
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#E6DEC8] mb-4">
        <a href="{{ route('dashboard.admin.users.index', ['role' => 'pengurus']) }}"
            class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $roleFilter === 'pengurus' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]' }}">
            Pengurus ({{ $pengurusCount }})
        </a>
        <a href="{{ route('dashboard.admin.users.index', ['role' => 'external']) }}"
            class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $roleFilter === 'external' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]' }}">
            Panitia Eksternal ({{ $externalCount }})
        </a>
        <a href="{{ route('dashboard.admin.users.index', ['role' => 'all']) }}"
            class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $roleFilter === 'all' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]' }}">
            Semua ({{ $pengurusCount + $externalCount }})
        </a>
    </div>

    <div class="dash-card p-4 mb-5">
        <form action="{{ route('dashboard.admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="role" value="{{ $roleFilter }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIM, atau email..."
                class="flex-1 min-w-[220px] dash-input py-2">
            <select name="period_id" class="dash-select py-2">
                <option value="">Semua Periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected((string) $periodId === (string) $period->id)>
                        {{ $period->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Filter</button>
            @if ($search !== '' || $periodId)
                <a href="{{ route('dashboard.admin.users.index', ['role' => $roleFilter]) }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>
    </div>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th !px-3">Anggota</th>
                        <th class="dash-th !px-3">Role &amp; Status</th>
                        <th class="dash-th !px-3">Periode / Divisi</th>
                        <th class="dash-th !px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($users as $user)
                        @php
                            $latestAssignment = $user->periodAssignments->sortByDesc('id')->first();
                        @endphp
                        <tr class="dash-tr">
                            <td class="dash-td !px-3">
                                <div class="flex items-center gap-3">
                                    @if ($user->photo)
                                        <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                            class="w-9 h-9 rounded-full object-cover border border-[#DDD4C0]/70 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0B2538] truncate max-w-[200px]">{{ $user->name }}</div>
                                        <div class="text-xs text-[#5F6368] font-mono truncate max-w-[200px]">{{ $user->nim ?: $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td !px-3 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="dash-badge {{ $user->isExternal() ? 'dash-badge-warning' : 'dash-badge-info' }}">
                                        {{ $user->isExternal() ? 'Panitia Eksternal' : 'Pengurus' }}
                                    </span>
                                    <span class="dash-badge {{ $user->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                            </td>
                            <td class="dash-td !px-3 text-[#5F6368] text-xs">
                                @if ($latestAssignment)
                                    <div class="font-semibold text-[#102332]">{{ $latestAssignment->division?->name ?? '-' }}</div>
                                    <div class="text-[#5F6368]">{{ $latestAssignment->period?->name ?? '-' }}</div>
                                @else
                                    <span class="text-slate-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="dash-td !px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <form action="{{ route('dashboard.admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="dash-btn-sm dash-btn-soft !px-2.5">
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('dashboard.account.member', $user) }}" class="dash-btn-sm dash-btn-soft !px-2.5">
                                        Profil
                                    </a>
                                    <a href="{{ route('dashboard.admin.users.edit', $user) }}" class="dash-btn-sm dash-btn-outline !px-2.5">
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$users" />

    <!-- Modal Import Pengurus Massal -->
    <div x-show="importOpen" x-cloak x-transition.opacity
        class="fixed inset-0 !mt-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
        <div @click.away="importOpen = false"
            class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-xl w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Aktivasi Anggota Baru</div>
                    <h3 class="font-display text-lg font-bold text-[#102332]">Import Akun Pengurus Massal</h3>
                </div>
                <button type="button" @click="importOpen = false" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
            </div>

            <form action="{{ route('dashboard.admin.users.bulk-import') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @if ($errors->hasAny(['bulk_import', 'csv_file', 'period_id']))
                    <div class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 text-[#8C2518] px-3.5 py-2.5 text-xs font-semibold space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Periode Penempatan *</label>
                        <select name="period_id" required class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected($period->is_active)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">File CSV (Opsional)</label>
                        <input type="file" name="csv_file" accept=".csv,.txt" class="w-full text-xs text-[#5F6368]">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B2538] mb-1">Atau Tempel Langsung (Nama, NIM, Divisi, Jabatan — Email otomatis &lt;NIM&gt;@mail.unej.ac.id)</label>
                    <textarea name="raw_lines" rows="6"
                        placeholder="Budi Santoso, 252410102001, PEMTEK, Anggota&#10;Siti Aminah, 252410102002, 252410102002@mail.unej.ac.id, Medsos, Kepala Subdivisi"
                        class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-xs font-mono"></textarea>
                    <p class="text-[11px] text-[#5F6368] mt-1">
                        Akun baru dibuat dengan password acak aman; pengurus masuk via <strong>Google Email Kampus (&lt;NIM&gt;@mail.unej.ac.id)</strong> atau Reset Password. Akun yang sudah ada tidak akan tertimpa password, foto, maupun riwayat periode sebelumnya.
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                    <button type="button" @click="importOpen = false" :disabled="submitting" class="dash-btn-sm dash-btn-secondary cursor-pointer disabled:opacity-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-60">
                        <span x-text="submitting ? 'Memproses import...' : 'Proses Import'">Proses Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-dashboard.layout>
