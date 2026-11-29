<x-dashboard.layout title="NIM Checker" header="Data Mahasiswa (NIM Checker)">
    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form method="POST" action="{{ route('dashboard.admin.nim-records.store') }}"
                class="lg:col-span-2 dash-card p-6 space-y-4">
                @csrf
                <h3 class="text-sm font-extrabold text-[#002F49]">Tambah / Update Data NIM</h3>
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
                <h3 class="text-sm font-extrabold text-[#002F49]">Import CSV (; atau ,)</h3>
                <p class="text-xs text-slate-500">Format: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">nim;name;angkatan;status</code></p>
                <input type="file" name="file" accept=".csv,.txt" required class="w-full text-xs text-slate-600">
                <button type="submit" class="w-full dash-btn dash-btn-primary py-2">Import CSV</button>
            </form>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM / Nama / Angkatan..."
                class="w-full sm:w-64 dash-input py-2">
            <select name="status" class="dash-select py-2">
                <option value="">Semua Status</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" {{ $statusFilter === $st->value ? 'selected' : '' }}>{{ $st->value }}</option>
                @endforeach
            </select>
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Filter</button>
            @if ($search !== '' || $statusFilter !== '')
                <a href="{{ route('dashboard.admin.nim-records.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>

        <div class="dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th">NIM</th>
                            <th class="dash-th">Nama</th>
                            <th class="dash-th">Angkatan</th>
                            <th class="dash-th">Status</th>
                            <th class="dash-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($records as $record)
                            @php
                                $statusBadge = match ($record->status?->value) {
                                    'Aktif' => 'dash-badge-success',
                                    'Cuti' => 'dash-badge-warning',
                                    'Lulus' => 'dash-badge-info',
                                    default => 'dash-badge-neutral',
                                };
                            @endphp
                            <tr class="dash-tr">
                                <td class="dash-td font-bold font-mono text-[#002F49]">{{ $record->nim }}</td>
                                <td class="dash-td font-semibold text-slate-800">{{ $record->name }}</td>
                                <td class="dash-td text-slate-600">{{ $record->angkatan }}</td>
                                <td class="dash-td">
                                    <span class="dash-badge {{ $statusBadge }}">{{ $record->status?->value ?? '-' }}</span>
                                </td>
                                <td class="dash-td text-right">
                                    <form method="POST" action="{{ route('dashboard.admin.nim-records.destroy', $record) }}"
                                        onsubmit="return confirm('Hapus data NIM ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada data NIM.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$records" />
    </div>
</x-dashboard.layout>
