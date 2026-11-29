<x-dashboard.layout title="E-Sertifikat" header="Manajemen E-Sertifikat HIMATIF">
    <div class="space-y-6"
        x-data="{
            selectedUserId: '',
            recipientName: '{{ old('recipient_name') }}',
            nim: '{{ old('nim') }}',
            pengurusList: {{ \Illuminate\Support\Js::from($users->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'nim' => $u->nim ?? ''])->values()) }},
            pickPengurus() {
                const found = this.pengurusList.find(u => String(u.id) === String(this.selectedUserId));
                if (found) {
                    this.recipientName = found.name;
                    this.nim = found.nim;
                }
            }
        }">

        <!-- Top Link to Public Portal -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Unggah sertifikat kepanitiaan, peserta internal maupun eksternal (seperti lomba nasional TIC), pemateri, atau juara agar penerima bisa mencari, pratinjau, dan kirim ke email sendiri.</p>
            <a href="{{ route('frontpage.certificates.index') }}" target="_blank" rel="noopener noreferrer"
                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold">
                Buka Portal Publik (/sertifikat) &nearr;
            </a>
        </div>

        <!-- Upload Certificate Form -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-base font-extrabold text-[#002F49] mb-4">Tambah E-Sertifikat Baru</h3>
            <form action="{{ route('dashboard.admin.certificates.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Judul Kegiatan / Sertifikat *</label>
                        <input type="text" name="title" value="{{ old('title') }}" required
                            placeholder="Contoh: Panitia Coding Day 2026"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kategori *</label>
                        <select name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Proker Terkait (Opsional)</label>
                        <select name="proker_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Umum / Non-Proker --</option>
                            @foreach ($prokers as $p)
                                <option value="{{ $p->id }}" @selected((string) old('proker_id', $prokerId) === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Pilih dari Pengurus Aktif (Opsional)</label>
                        <select x-model="selectedUserId" @change="pickPengurus()"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm">
                            <option value="">-- Ketik Manual / Pilih Pengurus --</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} {{ $u->nim ? '(' . $u->nim . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Penerima *</label>
                        <input type="text" name="recipient_name" x-model="recipientName" required placeholder="Nama lengkap penerima"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">NIM / ID Peserta <span class="font-normal text-slate-400">(Opsional untuk Eksternal)</span></label>
                        <input type="text" name="nim" x-model="nim" placeholder="Contoh: 242410102056 atau kosongkan"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Asal Instansi / Universitas / Sekolah <span class="font-normal text-slate-400">(Opsional)</span></label>
                        <input type="text" name="institution" value="{{ old('institution') }}"
                            placeholder="Contoh: Universitas Jember / Universitas Brawijaya / Umum"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Penerima <span class="font-normal text-slate-400">(Opsional, untuk pre-fill)</span></label>
                        <input type="email" name="recipient_email" value="{{ old('recipient_email') }}"
                            placeholder="peserta@email.com"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">No. Sertifikat (Opsional)</label>
                        <input type="text" name="certificate_number" value="{{ old('certificate_number') }}"
                            placeholder="001/HIMATIF/2026"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Terbit (Opsional)</label>
                        <input type="date" name="issued_at" value="{{ old('issued_at') }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">File Sertifikat (PDF/JPG/PNG) *</label>
                        <x-dashboard.file-input name="file" accept=".pdf,image/*" :required="true" button-label="Pilih Sertifikat" hint="PDF, JPG, PNG maks 5 MB" />
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-bold cursor-pointer">
                        + Simpan E-Sertifikat
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter -->
        <form action="{{ route('dashboard.admin.certificates.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIM, atau kegiatan..."
                class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
            <select name="category" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="proker_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Proker</option>
                @foreach ($prokers as $p)
                    <option value="{{ $p->id }}" @selected((string) $prokerId === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-bold cursor-pointer">Filter</button>
            @if ($search !== '' || $prokerId || $category !== '')
                <a href="{{ route('dashboard.admin.certificates.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Reset</a>
            @endif
        </form>

        <!-- Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">Penerima</th>
                            <th class="px-6 py-3.5">Kegiatan / Sertifikat</th>
                            <th class="px-6 py-3.5">Kategori</th>
                            <th class="px-6 py-3.5">File</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($certificates as $cert)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $cert->recipient_name }}</div>
                                    <div class="text-xs text-slate-500">
                                        @if ($cert->nim)
                                            <span class="font-mono">{{ $cert->nim }}</span>
                                        @endif
                                        @if ($cert->nim && $cert->institution)
                                            &middot;
                                        @endif
                                        @if ($cert->institution)
                                            <span>{{ $cert->institution }}</span>
                                        @endif
                                        @if (! $cert->nim && ! $cert->institution)
                                            <span class="italic text-slate-400">Peserta Eksternal / Umum</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-800">{{ $cert->title }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $cert->proker?->name ?? 'Umum' }}
                                        @if ($cert->certificate_number) &middot; {{ $cert->certificate_number }} @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-800">{{ $cert->category }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ $cert->fileUrl() }}" target="_blank" rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-lg bg-[#002F49] text-white text-xs font-bold">
                                        Preview &nearr;
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <form action="{{ route('dashboard.admin.certificates.destroy', $cert) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Hapus sertifikat ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">Belum ada data E-Sertifikat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$certificates" />
    </div>
</x-dashboard.layout>
