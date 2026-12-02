@php
    $timelineItems = is_array($proker->timeline) ? array_values($proker->timeline) : [];
    $galleryItems = is_array($proker->dokumentasi) ? array_values($proker->dokumentasi) : [];
    $linkedForms = $proker->exists && $proker->relationLoaded('forms') ? $proker->forms : collect();
@endphp

<x-dashboard.layout :title="$proker->exists ? 'Edit Proker' : 'Tambah Proker'" :header="$proker->exists ? 'Edit Proker: ' . $proker->name : 'Tambah Program Kerja'">
    <div class="space-y-6 max-w-4xl">
        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
            <form action="{{ $proker->exists ? route('dashboard.admin.prokers.update', $proker) : route('dashboard.admin.prokers.store') }}"
                method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @if ($proker->exists) @method('PUT') @endif
                <input type="hidden" name="timeline_submitted" value="1">

                <!-- Basic Info -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Nama Program Kerja</label>
                        <input type="text" name="name" value="{{ old('name', $proker->name) }}" required
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Logo Proker</label>
                        <x-dashboard.file-input name="logo" accept="image/*" button-label="Pilih Logo" hint="JPG/PNG maks 2 MB" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Periode</label>
                        <select name="period_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Umum / Lintas Periode --</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected(old('period_id', $proker->period_id) == $period->id)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Divisi Penanggung Jawab</label>
                        <select name="division_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}" @selected(old('division_id', $proker->division_id) == $division->id)>{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Deskripsi</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $proker->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Instagram</label>
                        <input type="text" name="link_instagram" value="{{ old('link_instagram', $proker->link_instagram) }}"
                            placeholder="https://instagram.com/..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Contact Person (08xxx)</label>
                        <input type="text" name="link_contact_person" value="{{ old('link_contact_person', $proker->link_contact_person) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Pendaftaran Eksternal (Opsional · Otomatis pakai HIMATIF Forms jika terhubung)</label>
                        <input type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                            placeholder="Kosongkan jika menggunakan Formulir HIMATIF di bawah"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                </div>

                <!-- Toggles -->
                <div class="flex flex-wrap gap-6 pt-2 border-t border-[#F2ECE0]">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                        <input type="checkbox" name="status" value="1" @checked(old('status', $proker->status)) class="rounded border-slate-300 text-[#8C2518]">
                        <span>Proker Aktif</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                        <input type="checkbox" name="is_registration_open" value="1" @checked(old('is_registration_open', $proker->is_registration_open)) class="rounded border-slate-300 text-[#8C2518]">
                        <span>Buka Pendaftaran</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                        <input type="checkbox" name="is_timeline_open" value="1" @checked(old('is_timeline_open', $proker->is_timeline_open)) class="rounded border-slate-300 text-[#8C2518]">
                        <span>Tampilkan Timeline</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                        <input type="checkbox" name="is_dokumentasi_open" value="1" @checked(old('is_dokumentasi_open', $proker->is_dokumentasi_open)) class="rounded border-slate-300 text-[#8C2518]">
                        <span>Tampilkan Galeri</span>
                    </label>
                </div>

                @if ($proker->exists)
                    <!-- Dynamic Timeline Builder -->
                    <div class="pt-4 border-t border-[#DDD4C0]/70 space-y-3"
                        x-data="{
                            rows: {{ \Illuminate\Support\Js::from(collect($timelineItems)->map(fn($t) => [
                                'title' => $t[0] ?? '',
                                'start' => $t[1] ?? '',
                                'end' => $t[2] ?? '',
                            ])->values()) }}
                        }">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-extrabold text-[#0B2538]">Timeline Kegiatan</h3>
                                <p class="text-xs text-[#5F6368]">Isi tahapan beserta tanggal mulai dan selesai.</p>
                            </div>
                            <button type="button" @click="rows.push({ title: '', start: '', end: '' })"
                                class="px-3 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold cursor-pointer">
                                + Tambah Tahap
                            </button>
                        </div>

                        <template x-if="rows.length === 0">
                            <p class="text-xs text-slate-400 italic">Belum ada tahap timeline. Klik "+ Tambah Tahap" untuk menambahkan.</p>
                        </template>

                        <div class="space-y-2.5">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-[#F2ECE0]/60 p-3 rounded-xl border border-[#DDD4C0]/70">
                                    <div class="sm:col-span-5">
                                        <input type="text" name="timeline_titles[]" x-model="row.title" placeholder="Nama tahap (mis: Pendaftaran)"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <input type="date" name="timeline_starts[]" x-model="row.start"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <input type="date" name="timeline_ends[]" x-model="row.end"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-1 text-right">
                                        <button type="button" @click="rows.splice(idx, 1)"
                                            class="px-2.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Gallery Upload & Preview -->
                    <div class="pt-4 border-t border-[#DDD4C0]/70 space-y-3" x-data="{ count: 0 }">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0B2538]">Galeri Dokumentasi Proker</h3>
                            <p class="text-xs text-[#5F6368]">Unggah beberapa foto sekaligus untuk tampil di galeri halaman detail Proker.</p>
                        </div>

                        <label class="flex items-center gap-3 w-full rounded-xl border border-dashed border-slate-300 bg-[#F2ECE0]/60 hover:border-[#0B2538] px-4 py-3 cursor-pointer transition">
                            <span class="px-3 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold shrink-0">Pilih Foto Galeri</span>
                            <span class="text-xs text-[#5F6368]" x-text="count > 0 ? count + ' foto siap diunggah' : 'Bisa pilih banyak foto sekaligus (JPG/PNG maks 5 MB/foto)'"></span>
                            <input type="file" name="dokumentasi_files[]" accept="image/*" multiple class="hidden"
                                @change="count = $event.target.files.length">
                        </label>

                        @if (count($galleryItems) > 0)
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                                @foreach ($galleryItems as $imgPath)
                                    <div class="rounded-xl border border-[#DDD4C0]/70 overflow-hidden bg-[#F2ECE0]/60">
                                        <img src="{{ asset('storage/' . $imgPath) }}" alt="Galeri"
                                            class="w-full h-24 object-cover">
                                        <label class="flex items-center gap-1.5 px-2.5 py-1.5 text-[11px] font-bold text-red-700 bg-red-50/70 cursor-pointer">
                                            <input type="checkbox" name="remove_dokumentasi[]" value="{{ $imgPath }}" class="rounded border-red-300">
                                            <span>Hapus foto</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-sm font-bold cursor-pointer">
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('dashboard.admin.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">
                        Kembali
                    </a>
                </div>
            </form>
        </div>

        @if ($proker->exists)
            <!-- Linked HIMATIF Forms & E-Sertifikat Shortcuts -->
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-[#0B2538]">Formulir Pendaftaran Terhubung (HIMATIF Forms)</h3>
                        <p class="text-xs text-[#5F6368]">Jika ada formulir aktif di sini, tombol daftar di halaman publik Proker otomatis mengarah ke formulir tersebut.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('dashboard.admin.forms.create', ['template' => 'event', 'proker_id' => $proker->id]) }}"
                            class="px-3.5 py-2 rounded-xl bg-[#8C2518] text-white text-xs font-bold">
                            + Buat Formulir Proker
                        </a>
                        <a href="{{ route('dashboard.admin.certificates.index', ['proker_id' => $proker->id]) }}"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#102332] text-xs font-bold">
                            Kelola E-Sertifikat
                        </a>
                    </div>
                </div>

                @if ($linkedForms->isNotEmpty())
                    <div class="divide-y divide-[#F2ECE0] border border-[#DDD4C0]/70 rounded-xl overflow-hidden">
                        @foreach ($linkedForms as $lf)
                            <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 bg-[#F2ECE0]/60/40">
                                <div>
                                    <div class="text-sm font-bold text-[#102332]">{{ $lf->title }}</div>
                                    <div class="text-xs text-[#5F6368] font-mono">/f/{{ $lf->slug }} &middot; {{ $lf->submissions_count }} pendaftar</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $lf->isAcceptingResponses() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-[#5F6368]' }}">
                                        {{ $lf->statusLabel() }}
                                    </span>
                                    <a href="{{ route('dashboard.admin.forms.responses', $lf) }}"
                                        class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-800 text-xs font-bold">Respon</a>
                                    <a href="{{ route('dashboard.admin.forms.edit', $lf) }}"
                                        class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 text-xs font-bold">Edit</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#5F6368]">Belum ada Formulir HIMATIF yang ditautkan ke proker ini.</p>
                @endif
            </div>

            <!-- Kepanitiaan Proker (Pick from Active Pengurus) -->
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-4"
                x-data="{
                    selectedUserId: '',
                    name: '',
                    nim: '',
                    pengurusList: {{ \Illuminate\Support\Js::from($users->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'nim' => $u->nim ?? ''])->values()) }},
                    pickPengurus() {
                        const found = this.pengurusList.find(u => String(u.id) === String(this.selectedUserId));
                        if (found) {
                            this.name = found.name;
                            this.nim = found.nim;
                        }
                    }
                }">
                <div>
                    <h3 class="text-base font-extrabold text-[#0B2538]">Kepanitiaan Proker</h3>
                    <p class="text-xs text-[#5F6368]">Pilih langsung dari Pengurus Aktif (otomatis mengisi Nama &amp; NIM), atau ketik manual untuk non-pengurus.</p>
                </div>

                <form action="{{ route('dashboard.admin.prokers.committee.store', $proker) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <select name="proker_division_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($prokerDivisions as $pd)
                                <option value="{{ $pd->id }}">{{ $pd->name }}</option>
                            @endforeach
                        </select>

                        <select name="user_id" x-model="selectedUserId" @change="pickPengurus()"
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-[#F2ECE0]/60">
                            <option value="">-- Pilih dari Pengurus Aktif (Opsional) --</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} {{ $u->nim ? '(' . $u->nim . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="name" x-model="name" placeholder="Nama Panitia" required
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <input type="text" name="nim" x-model="nim" placeholder="NIM" required
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0B2538] text-white text-sm font-bold cursor-pointer">
                            + Tambah Panitia
                        </button>
                    </div>
                </form>

                @if ($proker->prokerUsers->isNotEmpty())
                    <div class="divide-y divide-[#F2ECE0] border border-[#DDD4C0]/70 rounded-xl overflow-hidden">
                        @foreach ($proker->prokerUsers as $member)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-sm">
                                <div>
                                    <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                    <span class="text-xs font-mono text-[#5F6368] ml-1">({{ $member->nim }})</span>
                                    <span class="ml-2 px-2 py-0.5 rounded-md bg-slate-100 text-[#102332] text-xs font-semibold">
                                        {{ $member->prokerDivision?->name ?? '-' }}
                                    </span>
                                </div>
                                <form action="{{ route('dashboard.admin.prokers.committee.destroy', [$proker, $member]) }}" method="POST"
                                    onsubmit="return confirm('Hapus panitia ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#5F6368]">Belum ada anggota panitia tercatat.</p>
                @endif
            </div>
        @endif
    </div>
</x-dashboard.layout>
