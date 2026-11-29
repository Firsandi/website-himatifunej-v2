<x-dashboard.layout title="NIM Checker" header="Data Mahasiswa (NIM Checker)">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <form method="POST" action="{{ route('dashboard.admin.nim-records.store') }}"
            class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-bold text-[#002F49]">Tambah / Update Data NIM</h3>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input type="text" name="nim" placeholder="NIM" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="name" placeholder="Nama Lengkap" required class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="angkatan" placeholder="Angkatan (2023)" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center justify-between gap-3">
                <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->value }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-semibold">
                    Simpan NIM
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('dashboard.admin.nim-records.import') }}" enctype="multipart/form-data"
            class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-bold text-[#002F49]">Import CSV (; atau ,)</h3>
            <p class="text-xs text-slate-500">Format: <code>nim;name;angkatan;status</code></p>
            <input type="file" name="file" accept=".csv,.txt" required class="w-full text-xs text-slate-600">
            <button type="submit" class="w-full py-2 rounded-xl bg-[#910E19] text-white text-sm font-semibold">
                Import CSV
            </button>
        </form>
    </div>

    <form method="GET" class="flex flex-wrap gap-3 mb-4">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM / Nama / Angkatan..."
            class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}" {{ $statusFilter === $st->value ? 'selected' : '' }}>{{ $st->value }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">NIM</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Angkatan</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $record)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-[#002F49]">{{ $record->nim }}</td>
                            <td class="px-5 py-3">{{ $record->name }}</td>
                            <td class="px-5 py-3">{{ $record->angkatan }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ $record->status?->value ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST" action="{{ route('dashboard.admin.nim-records.destroy', $record) }}"
                                    onsubmit="return confirm('Hapus data NIM ini?')">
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
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data NIM.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$records" />
    </div>
</x-dashboard.layout>
