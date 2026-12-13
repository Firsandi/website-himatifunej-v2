<x-dashboard.layout title="NIM Checker" header="Data Mahasiswa (NIM Checker)">
    <x-dashboard.page-header
        eyebrow="Layanan Mahasiswa"
        title="NIM Checker"
        description="Database validasi NIM mahasiswa Teknologi Informasi untuk verifikasi kepesertaan dan pemilu." />

    @php
        $pageRecordIds = $records->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
    @endphp

    <div class="space-y-6"
        x-data="{
            pageIds: @js($pageRecordIds),
            selected: [],
            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every(id => this.selected.includes(id));
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.pageIds] : [];
            },
            toggleOne(id) {
                if (this.selected.includes(id)) {
                    this.selected = this.selected.filter(item => item !== id);
                } else {
                    this.selected = [...this.selected, id];
                }
            },
            clearSelection() {
                this.selected = [];
            }
        }">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form method="POST" action="{{ route('dashboard.admin.nim-records.store') }}"
                class="lg:col-span-2 dash-card p-6 space-y-4">
                @csrf
                <h3 class="text-sm font-extrabold text-[#0B2538]">Tambah / Update Data NIM</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <input type="text" name="nim" placeholder="NIM (242410102056)" required class="dash-input py-2 font-mono">
                    <input type="text" name="name" placeholder="Nama Lengkap" required class="sm:col-span-2 dash-input py-2">
                    <input type="text" name="angkatan" placeholder="Angkatan (2024)" required class="dash-input py-2">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <select name="status" class="dash-select py-2">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->value }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="dash-btn dash-btn-secondary py-2">Simpan NIM</button>
                </div>
            </form>

            <form method="POST" action="{{ route('dashboard.admin.nim-records.import') }}" enctype="multipart/form-data"
                class="dash-card p-6 space-y-3">
                @csrf
                <h3 class="text-sm font-extrabold text-[#0B2538]">Import CSV (; atau ,)</h3>
                <x-dashboard.file-input name="file" accept=".csv,.txt" required buttonLabel="Pilih CSV"
                    placeholder="Unggah file CSV" hint="Format: nim;name;angkatan;status" />
                <button type="submit" class="w-full dash-btn dash-btn-primary py-2">Import CSV</button>
            </form>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM / Nama / Angkatan..."
                class="w-full sm:w-64 dash-input py-2">
            <select name="angkatan" class="dash-select py-2">
                <option value="">Semua Angkatan</option>
                @foreach ($angkatans as $angk)
                    <option value="{{ $angk }}" @selected($angkatanFilter === (string) $angk)>Angkatan {{ $angk }}</option>
                @endforeach
            </select>
            <select name="status" class="dash-select py-2">
                <option value="">Semua Status</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->value }}</option>
                @endforeach
            </select>
            <select name="per_page" onchange="this.form.submit()" aria-label="Jumlah data per halaman" class="dash-select py-2">
                @foreach ([25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} / halaman</option>
                @endforeach
            </select>
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Filter</button>
            @if ($search !== '' || $statusFilter !== '' || $angkatanFilter !== '' || $perPage !== 25)
                <a href="{{ route('dashboard.admin.nim-records.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>

        {{-- Bulk Action Toolbar (muncul saat >= 1 baris dipilih) --}}
        <div x-show="selected.length > 0" x-cloak x-transition
            class="sticky top-20 z-20 rounded-2xl border border-[#0B2538]/20 bg-[#0B2538] text-white px-4 py-3 shadow-lg flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-sm">
                <span class="inline-flex items-center justify-center min-w-7 h-7 px-2 rounded-full bg-[#8C2518] text-white text-xs font-extrabold"
                    x-text="selected.length"></span>
                <span class="font-semibold">mahasiswa dipilih</span>
                <button type="button" @click="clearSelection()"
                    class="text-xs text-white/75 hover:text-white underline cursor-pointer ml-1">
                    Batal pilih
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('dashboard.admin.nim-records.bulk-status') }}"
                    class="flex flex-wrap items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <template x-for="id in selected" :key="'status-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <select name="status" aria-label="Pilih status massal"
                        class="rounded-xl border border-white/20 bg-white text-[#102332] px-3 py-1.5 text-xs font-bold cursor-pointer">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->value }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                        Terapkan Status
                    </button>
                </form>

                <form method="POST" action="{{ route('dashboard.admin.nim-records.bulk-destroy') }}"
                    @submit.prevent="if (confirm('Hapus ' + selected.length + ' data NIM yang dipilih? Tindakan ini tidak dapat dibatalkan.')) $el.submit()">
                    @csrf
                    @method('DELETE')
                    <template x-for="id in selected" :key="'delete-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit"
                        class="rounded-xl bg-[#8C2518] hover:bg-red-700 text-white px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                        Hapus Terpilih
                    </button>
                </form>
            </div>
        </div>

        <div class="dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th w-10">
                                <input type="checkbox"
                                    :checked="allSelected"
                                    @change="toggleAll($event.target.checked)"
                                    aria-label="Pilih semua data di halaman ini"
                                    class="h-4 w-4 rounded border-[#DDD4C0] text-[#0B2538] focus:ring-[#0B2538] cursor-pointer">
                            </th>
                            <th class="dash-th">NIM</th>
                            <th class="dash-th">Nama</th>
                            <th class="dash-th">Angkatan</th>
                            <th class="dash-th">Status</th>
                            <th class="dash-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($records as $record)
                            @php
                                $statusSelectClass = match ($record->status?->value) {
                                    'Aktif' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Cuti' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'Lulus' => 'bg-[#E6DEC8] text-[#102332] border-[#DDD4C0]',
                                    default => 'bg-[#F2ECE0] text-[#5F6368] border-[#DDD4C0]',
                                };
                            @endphp
                            <tr class="dash-tr transition-colors"
                                :class="selected.includes({{ $record->id }}) ? 'bg-[#F2ECE0]/70' : ''">
                                <td class="dash-td">
                                    <input type="checkbox"
                                        :checked="selected.includes({{ $record->id }})"
                                        @change="toggleOne({{ $record->id }})"
                                        aria-label="Pilih {{ $record->name }}"
                                        class="h-4 w-4 rounded border-[#DDD4C0] text-[#0B2538] focus:ring-[#0B2538] cursor-pointer">
                                </td>
                                <td class="dash-td font-bold font-mono text-[#0B2538]">{{ $record->nim }}</td>
                                <td class="dash-td font-semibold text-[#102332]">{{ $record->name }}</td>
                                <td class="dash-td text-[#5F6368]">{{ $record->angkatan }}</td>
                                <td class="dash-td">
                                    <form method="POST" action="{{ route('dashboard.admin.nim-records.update-status', $record) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" aria-label="Ubah status {{ $record->name }}"
                                            class="rounded-full border px-3 py-1 text-xs font-semibold cursor-pointer transition {{ $statusSelectClass }}">
                                            @foreach ($statuses as $st)
                                                <option value="{{ $st->value }}" @selected($record->status?->value === $st->value) class="bg-white text-[#102332]">
                                                    {{ $st->value }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="dash-td text-right">
                                    <form method="POST" action="{{ route('dashboard.admin.nim-records.destroy', $record) }}"
                                        data-confirm="Hapus data NIM ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data NIM.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$records" />
    </div>
</x-dashboard.layout>
