        @php
            $dbTimelineItems = is_array($proker->timeline) ? array_values($proker->timeline) : [];
            if (old('timeline_submitted')) {
                $oldTitles = (array) old('timeline_titles', []);
                $oldStarts = (array) old('timeline_starts', []);
                $oldEnds = (array) old('timeline_ends', []);
                $pengurusTimelineRows = collect($oldTitles)
                    ->map(fn ($title, $idx): array => [
                        'title' => (string) ($title ?? ''),
                        'start' => (string) ($oldStarts[$idx] ?? ''),
                        'end' => (string) ($oldEnds[$idx] ?? ''),
                    ])
                    ->values()
                    ->all();
            } else {
                $pengurusTimelineRows = collect($dbTimelineItems)
                    ->map(fn ($t): array => [
                        'title' => (string) ($t[0] ?? ''),
                        'start' => (string) ($t[1] ?? ''),
                        'end' => (string) ($t[2] ?? ''),
                    ])
                    ->values()
                    ->all();
            }
            $timelineIsOpen = (bool) old('is_timeline_open', $proker->is_timeline_open);
            $timelineErrorsByRow = [];
            foreach ($errors->getMessages() as $key => $messages) {
                if (preg_match('/^timeline_(titles|starts|ends)\.(\d+)$/', $key, $m)) {
                    $timelineErrorsByRow[(int) $m[2]][] = $messages[0];
                }
            }
        @endphp

        <div x-show="activeTab === 'info'" x-cloak class="space-y-6">
            {{-- Kartu 1: Informasi & Pendaftaran (Khusus BPH Proker / Divisi Pemilik / BPH Umum / Admin) --}}
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
                @if ($canEditProker ?? false)
                    <form action="{{ route('dashboard.pengurus.prokers.update', $proker) }}" method="POST" class="space-y-5"
                        x-data="{ regOpen: @js((bool) old('is_registration_open', $proker->is_registration_open)) }">
                        @csrf @method('PUT')

                        <div>
                            <label for="proker_description" class="block text-sm font-bold text-[#102332] mb-1.5">Deskripsi</label>
                            <textarea id="proker_description" name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $proker->description) }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="proker_link_instagram" class="block text-sm font-bold text-[#102332] mb-1.5">Link Instagram</label>
                                <input id="proker_link_instagram" type="text" name="link_instagram" value="{{ old('link_instagram', $proker->link_instagram) }}"
                                    placeholder="https://instagram.com/..."
                                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                            </div>
                            <div>
                                <label for="proker_link_cp" class="block text-sm font-bold text-[#102332] mb-1.5">Contact Person (08xxx)</label>
                                <input id="proker_link_cp" type="text" name="link_contact_person" value="{{ old('link_contact_person', $proker->link_contact_person) }}"
                                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                            </div>
                        </div>

                        <!-- Integrasi Pendaftaran (HIMATIF Forms atau Cadangan Eksternal) -->
                        <div class="rounded-2xl border border-[#DDD4C0]/80 bg-[#FAF8F4] p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-extrabold text-[#0B2538]">Pendaftaran Peserta &amp; Layanan Proker</h3>
                                    <p class="text-xs text-[#5F6368]">Tombol daftar di halaman publik otomatis terintegrasi dengan HIMATIF Forms jika sudah ditautkan.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($activeRegistrationForm ?? null)
                                        <span class="dash-badge dash-badge-success">Terintegrasi HIMATIF Forms</span>
                                    @endif
                                    @if (auth()->user()?->canManageFormsAndCertificates())
                                        @if (! ($activeRegistrationForm ?? null))
                                            <a href="{{ route('dashboard.admin.forms.create', ['proker_id' => $proker->id]) }}"
                                                class="dash-btn-sm dash-btn-primary">
                                                + Buat Formulir
                                            </a>
                                        @endif
                                        <a href="{{ route('dashboard.admin.forms.index', ['proker_id' => $proker->id]) }}"
                                            class="dash-btn-sm dash-btn-secondary">
                                            Kelola Formulir
                                        </a>
                                        <a href="{{ route('dashboard.admin.certificates.index', ['proker_id' => $proker->id]) }}"
                                            class="dash-btn-sm dash-btn-secondary">
                                            E-Sertifikat
                                        </a>
                                    @endif
                                </div>
                            </div>

                            @if ($activeRegistrationForm ?? null)
                                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold">{{ $activeRegistrationForm->title }}</span>
                                        <div class="flex flex-wrap items-center gap-2 font-mono text-emerald-700 mt-1">
                                            <span>/f/{{ $activeRegistrationForm->slug }}</span>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-sans font-bold text-[10.5px]">{{ $activeRegistrationForm->submissions_count }} pendaftar</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('frontpage.forms.show', $activeRegistrationForm->slug) }}" target="_blank"
                                        class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-bold hover:bg-emerald-100 transition">
                                        Lihat Form &rarr;
                                    </a>
                                </div>
                                <input type="hidden" name="is_registration_open" value="{{ $proker->is_registration_open ? 1 : 0 }}">
                                <input type="hidden" name="link_registration" value="{{ $proker->link_registration }}">
                            @else
                                <input type="hidden" name="is_registration_open" :value="regOpen ? 1 : 0">
                                <button type="button" @click="regOpen = !regOpen"
                                    class="w-full flex items-center justify-between gap-3 text-left rounded-xl border p-3 cursor-pointer transition"
                                    :class="regOpen ? 'border-[#8C2518]/50 bg-[#F9ECEA]/50' : 'border-[#DDD4C0] bg-white'">
                                    <div>
                                        <span class="block text-xs font-bold text-[#102332]">Buka Pendaftaran (Link Eksternal)</span>
                                        <span class="block text-[11px] text-[#5F6368]">Aktifkan hanya jika pendaftaran belum memakai HIMATIF Forms</span>
                                    </div>
                                    <span class="relative inline-flex h-5 w-9 items-center rounded-full shrink-0 transition-colors"
                                        :class="regOpen ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="regOpen ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                </button>

                                <div x-show="regOpen" x-cloak>
                                    <label for="proker_link_registration" class="block text-xs font-bold text-[#102332] mb-1">Link Pendaftaran Eksternal</label>
                                    <input id="proker_link_registration" type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                                        placeholder="https://forms.gle/..."
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                                </div>
                            @endif
                        </div>

                        <div class="flex gap-3 pt-2">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">Simpan Info Proker</button>
                            <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">Kembali</a>
                        </div>
                    </form>
                @else
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-[#0B2538]">Informasi &amp; Pendaftaran Proker</h3>
                            <span class="dash-badge dash-badge-neutral">Hanya Lihat</span>
                        </div>
                        <p class="text-xs text-[#5F6368]">
                            Perubahan deskripsi, Instagram, contact person, dan link pendaftaran hanya dapat dilakukan oleh BPH Proker, divisi pemilik proker, BPH Umum, atau Admin.
                            @if ($canEditTimeline ?? false)
                                Anda tetap dapat mengelola <strong>Timeline Kegiatan</strong> di bawah ini.
                            @endif
                        </p>
                        @if (filled($proker->description))
                            <div class="rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/70 p-3.5 text-sm text-[#102332]">
                                {{ strip_tags($proker->description) }}
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Kartu 2: Endpoint Terpisah Timeline Kegiatan (CO Divisi Proker + BPH Proker + Pengelola) --}}
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6"
                x-data="{
                    maxRows: 20,
                    timelineOpen: @js($timelineIsOpen),
                    rows: {{ Js::from($pengurusTimelineRows) }},
                    rowErrors: {{ Js::from($timelineErrorsByRow) }},
                    addRow() {
                        if (this.rows.length < this.maxRows) {
                            this.rows.push({ title: '', start: '', end: '' });
                        }
                    },
                    removeRow(idx) {
                        this.rows.splice(idx, 1);
                        this.rowErrors = {};
                    }
                }">
                @if ($canEditTimeline ?? false)
                    <form action="{{ route('dashboard.pengurus.prokers.timeline.update', $proker) }}" method="POST" class="space-y-4">
                        @csrf @method('PUT')
                        <input type="hidden" name="timeline_submitted" value="1">
                        <input type="hidden" name="is_timeline_open" :value="timelineOpen ? 1 : 0">

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-extrabold text-[#0B2538]">Timeline Kegiatan</h3>
                                <p class="text-xs text-[#5F6368]">Atur tahapan beserta tanggal mulai dan selesai yang tampil di halaman publik proker (maksimal 20 tahap, 120 karakter per nama tahap).</p>
                            </div>
                            <button type="button" @click="addRow()" :disabled="rows.length >= maxRows"
                                class="px-3 py-1.5 rounded-lg bg-[#0B2538] hover:bg-[#163a54] disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-bold cursor-pointer transition">
                                + Tambah Tahap (<span x-text="rows.length"></span>/20)
                            </button>
                        </div>

                        <button type="button" @click="timelineOpen = !timelineOpen"
                            class="w-full flex items-center justify-between gap-3 text-left rounded-xl border p-3 cursor-pointer transition"
                            :class="timelineOpen ? 'border-[#0B2538]/50 bg-sky-50/70' : 'border-[#DDD4C0] bg-white'">
                            <div>
                                <span class="block text-xs font-bold text-[#102332]">Tampilkan Timeline di Halaman Publik</span>
                                <span class="block text-[11px] text-[#5F6368]">Aktifkan agar jadwal tahapan proker terlihat oleh mahasiswa</span>
                            </div>
                            <span class="relative inline-flex h-5 w-9 items-center rounded-full shrink-0 transition-colors"
                                :class="timelineOpen ? 'bg-[#0B2538]' : 'bg-slate-300'">
                                <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                    :class="timelineOpen ? 'translate-x-4.5' : 'translate-x-1'"></span>
                            </span>
                        </button>

                        <template x-if="rows.length === 0">
                            <p class="text-xs text-slate-400 italic">Belum ada tahap timeline. Klik "+ Tambah Tahap" untuk menambahkan.</p>
                        </template>

                        <div class="space-y-2.5">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <div class="bg-[#FAF8F4] p-3.5 rounded-xl border border-[#DDD4C0]/80 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                        <div class="sm:col-span-5">
                                            <label :for="'timeline_title_' + idx" class="block text-[11px] font-bold text-[#102332] mb-1">Nama Tahap</label>
                                            <input :id="'timeline_title_' + idx" type="text" name="timeline_titles[]" x-model="row.title" maxlength="120"
                                                placeholder="Contoh: Pendaftaran Peserta"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label :for="'timeline_start_' + idx" class="block text-[11px] font-bold text-[#102332] mb-1">Tanggal Mulai</label>
                                            <input :id="'timeline_start_' + idx" type="date" name="timeline_starts[]" x-model="row.start"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label :for="'timeline_end_' + idx" class="block text-[11px] font-bold text-[#102332] mb-1">Tanggal Selesai</label>
                                            <input :id="'timeline_end_' + idx" type="date" name="timeline_ends[]" x-model="row.end" :min="row.start || null"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                        </div>
                                        <div class="sm:col-span-1 text-right">
                                            <button type="button" @click="removeRow(idx)" :aria-label="'Hapus tahap ' + (idx + 1)"
                                                class="px-2.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                                ✕
                                            </button>
                                        </div>
                                    </div>
                                    <template x-if="rowErrors[idx]">
                                        <p class="text-[11px] font-semibold text-[#8C2518]" x-text="rowErrors[idx].join(' ')"></p>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0B2538] hover:bg-[#163a54] text-white text-sm font-bold cursor-pointer transition">Simpan Timeline</button>
                        </div>
                    </form>
                @else
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-[#0B2538]">Timeline Kegiatan</h3>
                            <span class="dash-badge dash-badge-neutral">Hanya Lihat</span>
                        </div>
                        @if ($dbTimelineItems !== [])
                            <div class="space-y-2">
                                @foreach ($dbTimelineItems as $item)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/70 px-3.5 py-2.5 text-xs">
                                        <span class="font-bold text-[#102332]">{{ $item[0] ?? '-' }}</span>
                                        <span class="font-mono text-[#5F6368]">{{ $item[1] ?? '-' }} s.d. {{ $item[2] ?? '-' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-slate-400 italic">Belum ada jadwal timeline kegiatan.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
