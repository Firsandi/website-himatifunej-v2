@php
    $initialTab = in_array(request('tab'), ['info', 'committee', 'jobdesk', 'archive'], true) ? request('tab') : 'info';
    $coreArchives = ($proker->archives ?? collect())->whereNotNull('slot_key')->keyBy('slot_key');
    $customArchives = ($proker->archives ?? collect())->whereNull('slot_key')->values();
    $coreDoneCount = $coreArchives->count();
    $totalArchivesCount = ($proker->archives ?? collect())->count();
    $totalJobdesks = $proker->jobdesks->count();
    $doneJobdesks = $proker->jobdesks->where('status', \App\Enums\JobdeskStatus::Done)->count();
    $inProgressJobdesks = $proker->jobdesks->where('status', \App\Enums\JobdeskStatus::InProgress)->count();
    $pendingJobdesks = $totalJobdesks - $doneJobdesks - $inProgressJobdesks;
    $jobdeskPct = $totalJobdesks > 0 ? (int) round(($doneJobdesks / $totalJobdesks) * 100) : 0;
    $committeeTotal = $proker->prokerUsers->count();

    // Build ordered list of SIE sheets relevant to this proker
    $activeDivisionIds = collect()
        ->merge($proker->jobdesks->pluck('proker_division_id'))
        ->merge($proker->prokerUsers->pluck('proker_division_id'))
        ->merge($proker->quotas->filter(fn ($q) => $q->quota > 0 || $q->external_quota > 0)->pluck('proker_division_id'))
        ->merge(($manageableDivisions ?? collect())->pluck('id'))
        ->filter()
        ->unique()
        ->values();

    $sheetDivisions = ($prokerDivisions ?? collect())
        ->whereIn('id', $activeDivisionIds)
        ->values();

    $myDivisionId = $myMembership?->proker_division_id;
    $requestedDivision = request('division');
    if ($requestedDivision && $sheetDivisions->contains('id', (int) $requestedDivision)) {
        $initialDivision = (string) (int) $requestedDivision;
    } elseif (! ($canManageAllJobdesks ?? false) && $myDivisionId && $sheetDivisions->contains('id', (int) $myDivisionId)) {
        $initialDivision = (string) $myDivisionId;
    } else {
        $initialDivision = 'overview';
    }

    $existingSections = $proker->jobdesks
        ->pluck('section')
        ->filter(fn ($s) => filled($s))
        ->unique()
        ->values();
@endphp

<x-dashboard.layout :title="'Kelola Proker: ' . $proker->name" :header="'Kelola Proker: ' . $proker->name">
    <div class="space-y-6 max-w-5xl" x-data="{
        activeTab: @js($initialTab),
        activeDivision: @js($initialDivision),
        filterStatus: 'all',
        showAddJobdesk: false,
        addJobdeskDivisionId: @js($initialDivision !== 'overview' ? $initialDivision : (string) (($manageableDivisions ?? collect())->first()?->id ?? '')),
        addJobdeskSection: '',
        importModalOpen: false,
        transferModalOpen: false,
        showAddArchive: false,
        importMode: 'spreadsheet',
        importLoading: false,
        importError: '',
        importSheetUrl: '',
        importPreviewData: null,
        importDivisionId: @js($initialDivision !== 'overview' ? $initialDivision : (string) (($manageableDivisions ?? collect())->first()?->id ?? '')),
        importDefaultSection: '',
        colMap: { title: 0, section: '', deadline: '', status: '', url: '' },
        submitModal: null,
        submitUrlDraft: '',
        previewModal: null,
        openAddFor(divId, sectionName = '') {
            this.addJobdeskDivisionId = String(divId);
            this.addJobdeskSection = sectionName;
            this.showAddJobdesk = true;
        },
        openImportModal(divId = null) {
            if (divId && divId !== 'overview') {
                this.importDivisionId = String(divId);
            }
            this.importError = '';
            this.importModalOpen = true;
        },
        async fetchImportPreview(fileInput) {
            this.importError = '';
            this.importLoading = true;
            this.importPreviewData = null;
            try {
                const fd = new FormData();
                fd.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');
                if (fileInput?.files?.length) {
                    fd.append('csv_file', fileInput.files[0]);
                } else if (this.importSheetUrl.trim() !== '') {
                    fd.append('sheet_url', this.importSheetUrl.trim());
                } else {
                    this.importError = 'Tempel link Google Sheets atau pilih file CSV terlebih dahulu.';
                    this.importLoading = false;
                    return;
                }
                const res = await fetch(@js(route('dashboard.pengurus.prokers.jobdesks.import-preview', $proker)), {
                    method: 'POST',
                    body: fd,
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) {
                    this.importError = data.message || 'Gagal membaca data.';
                } else {
                    this.importPreviewData = data;
                    this.colMap = {
                        title: data.guess?.title ?? 0,
                        section: data.guess?.section ?? '',
                        deadline: data.guess?.deadline ?? '',
                        status: data.guess?.status ?? '',
                        url: data.guess?.url ?? '',
                    };
                }
            } catch (e) {
                this.importError = 'Terjadi kendala koneksi saat memuat preview.';
            } finally {
                this.importLoading = false;
            }
        },
        detectPlatform(url) {
            const u = (url || '').trim().toLowerCase();
            if (!u) return null;
            if (u.includes('docs.google.com/document')) return { label: 'Google Docs (Pratinjau Langsung)', cls: 'bg-blue-50 text-blue-700 border-blue-200' };
            if (u.includes('docs.google.com/spreadsheets')) return { label: 'Google Sheets (Pratinjau Langsung)', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
            if (u.includes('docs.google.com/presentation')) return { label: 'Google Slides (Pratinjau Langsung)', cls: 'bg-amber-50 text-amber-800 border-amber-200' };
            if (u.includes('drive.google.com/file')) return { label: 'Google Drive (Pratinjau Langsung)', cls: 'bg-sky-50 text-sky-700 border-sky-200' };
            if (u.includes('drive.google.com')) return { label: 'Folder Google Drive', cls: 'bg-sky-50 text-sky-700 border-sky-200' };
            if (u.includes('canva.com')) return { label: 'Desain Canva', cls: 'bg-purple-50 text-purple-700 border-purple-200' };
            if (u.includes('figma.com')) return { label: 'Desain Figma', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
            if (u.includes('notion.so') || u.includes('notion.site')) return { label: 'Dokumen Notion', cls: 'bg-slate-100 text-slate-800 border-slate-300' };
            if (u.includes('github.com')) return { label: 'Repositori GitHub', cls: 'bg-slate-100 text-slate-800 border-slate-300' };
            if (u.endsWith('.pdf')) return { label: 'Dokumen PDF (Pratinjau Langsung)', cls: 'bg-red-50 text-red-700 border-red-200' };
            return { label: 'Dokumen Eksternal', cls: 'bg-[#FAF5EB] text-[#0B2538] border-[#DDD4C0]' };
        }
    }">
        <!-- Header & Segmented Navigation Tabs -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <nav aria-label="Bagian kelola proker" class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8] overflow-x-auto max-w-full [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                <button type="button" @click="activeTab = 'info'"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs sm:text-sm whitespace-nowrap transition cursor-pointer"
                    :class="activeTab === 'info' ? 'bg-white text-[#102332] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'">
                    <span>Info &amp; Pendaftaran</span>
                </button>
                <button type="button" @click="activeTab = 'committee'"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs sm:text-sm whitespace-nowrap transition cursor-pointer"
                    :class="activeTab === 'committee' ? 'bg-white text-[#102332] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'">
                    <span>Kepanitiaan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#0B2538]/10 text-[#0B2538]">{{ $committeeTotal }}</span>
                </button>
                <button type="button" @click="activeTab = 'jobdesk'"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs sm:text-sm whitespace-nowrap transition cursor-pointer"
                    :class="activeTab === 'jobdesk' ? 'bg-white text-[#102332] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'">
                    <span>Jobdesk</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $totalJobdesks > 0 && $doneJobdesks === $totalJobdesks ? 'bg-emerald-100 text-emerald-700' : 'bg-[#8C2518]/10 text-[#8C2518]' }}">
                        {{ $doneJobdesks }}/{{ $totalJobdesks }}
                    </span>
                </button>
                <button type="button" @click="activeTab = 'archive'"
                    class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs sm:text-sm whitespace-nowrap transition cursor-pointer"
                    :class="activeTab === 'archive' ? 'bg-white text-[#102332] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'">
                    <span>Arsip &amp; Dokumen</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $coreDoneCount >= 6 ? 'bg-emerald-100 text-emerald-700' : 'bg-[#0B2538]/10 text-[#0B2538]' }}">
                        {{ $coreDoneCount }}/6
                    </span>
                </button>
            </nav>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('dashboard.archives.bank.index', ['q' => trim((string) preg_replace('/\s*20\d{2}.*$/', '', $proker->name))]) }}"
                    class="dash-btn-sm dash-btn-soft">
                    Referensi Periode Lalu &rarr;
                </a>
                <a href="{{ route('dashboard.publications.index', ['proker_id' => $proker->id]) }}"
                    class="dash-btn-sm dash-btn-secondary">
                    Approval Publikasi &rarr;
                </a>
                <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5F6368] hover:text-[#0B2538]">
                    &larr; Kembali ke Proker Saya
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-show="activeTab === 'info'" x-cloak class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
            <form action="{{ route('dashboard.pengurus.prokers.update', $proker) }}" method="POST" class="space-y-5"
                x-data="{ regOpen: @js((bool) old('is_registration_open', $proker->is_registration_open)) }">
                @csrf @method('PUT')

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
                            <label class="block text-xs font-bold text-[#102332] mb-1">Link Pendaftaran Eksternal</label>
                            <input type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                                placeholder="https://forms.gle/..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                        </div>
                    @endif
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">Simpan</button>
                    <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">Kembali</a>
                </div>
            </form>
        </div>

        @php
            $bphMembers = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::BphProker);
            $sieMembers = $proker->prokerUsers->where('level', '!=', \App\Enums\ProkerMemberLevel::BphProker);
        @endphp

        <div x-show="activeTab === 'committee'" x-cloak class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-[#0B2538] mb-1">Kepanitiaan Proker</h2>
                <p class="text-xs text-[#5F6368]">
                    BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) ditetapkan oleh BPH Umum dan memiliki akses penuh untuk mengatur kepanitiaan SIE (Acara, Perlengkapan, Humas, PDD, CO &amp; Anggota).
                    @if (! empty($latestCohorts))
                        Panitia otomatis disaring dari pengurus aktif non-BPH Umum Angkatan {{ implode(' & ', $latestCohorts) }}.
                    @endif
                </p>
            </div>

            <!-- BPH Proker (Ditetapkan BPH Umum) -->
            <div class="rounded-xl bg-[#FAF5EB] border border-[#DDD4C0]/70 p-4 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B2538]">BPH Proker (Ditetapkan BPH Umum)</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @forelse ($bphMembers as $bph)
                        <div class="rounded-xl bg-white border border-[#F2ECE0] px-3 py-2 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-[#8C2518]">{{ $bph->prokerDivision?->name }}</span>
                            <span class="font-bold text-[#102332]">{{ $bph->name }}</span>
                            <span class="block text-[#5F6368]">{{ $bph->nim }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-[#5F6368] italic sm:col-span-3">BPH Proker belum ditetapkan oleh BPH Umum.</p>
                    @endforelse
                </div>
            </div>

            @if (($canAssignCommittee ?? false) && $proker->quotas->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach ($proker->quotas->filter(fn ($q) => $q->quota > 0 || $q->external_quota > 0) as $q)
                        @php
                            $intUsed = $sieMembers->where('proker_division_id', $q->proker_division_id)->whereNotNull('user_id')->count();
                            $extUsed = $sieMembers->where('proker_division_id', $q->proker_division_id)->whereNull('user_id')->count();
                        @endphp
                        <div class="rounded-xl border border-[#F2ECE0] bg-[#FAF8F4] px-3 py-2 text-xs">
                            <span class="block font-bold text-[#0B2538] truncate">{{ $q->prokerDivision?->name }}</span>
                            <span class="block text-[#5F6368] mt-0.5">Internal: <strong>{{ $intUsed }}/{{ $q->quota }}</strong></span>
                            @if ($q->external_quota > 0)
                                <span class="block text-[#8C2518]">Eksternal: <strong>{{ $extUsed }}/{{ $q->external_quota }}</strong></span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Form Tambah Panitia SIE oleh BPH Proker (Hanya untuk mode Penunjukan Langsung) -->
            @if ($canAssignCommittee ?? false)
                @if (! $proker->is_self_plotting_open)
                    <form action="{{ route('dashboard.pengurus.prokers.committee.store', $proker) }}" method="POST"
                        class="grid grid-cols-1 sm:grid-cols-12 gap-3 bg-[#FAF5EB] p-4 rounded-xl">
                        @csrf
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Pilih Pengurus (Penunjukan Langsung)</label>
                            <select name="user_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Pilih Pengurus...</option>
                                @foreach ($eligibleUsers ?? [] as $u)
                                    <option value="{{ $u->id }}">
                                        {{ $u->name }}{{ $u->resolvedYearEntry() ? ' (' . $u->resolvedYearEntry() . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi SIE</label>
                            <select name="proker_division_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach ($memberDivisions ?? [] as $sie)
                                    <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Jabatan</label>
                            <select name="level" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="co">CO Divisi</option>
                                <option value="anggota" selected>Anggota</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 flex items-end">
                            <button type="submit" class="w-full px-4 py-2 rounded-xl bg-[#0B2538] text-white text-sm font-bold cursor-pointer">+ Tetapkan</button>
                        </div>
                    </form>
                @else
                    <div class="rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/70 px-4 py-3 text-xs text-[#5F6368]">
                        Proker ini menggunakan mode <strong class="text-[#0B2538]">Plotting Terbuka</strong>. Pengurus mendaftar mandiri lewat menu <strong>Plotting Proker</strong>; BPH Proker cukup meng-ACC, menentukan CO Divisi, atau memindahkan SIE pada daftar pendaftar di bawah.
                    </div>
                @endif

                <!-- Tombol Darurat: Tambah Panitia Eksternal / Non-Pengurus -->
                <div x-data="{ openExternal: false }" class="rounded-xl border border-dashed border-[#DDD4C0] bg-[#FAF8F4] p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-[#5F6368]">Butuh menambahkan panitia eksternal / volunteer non-pengurus?</span>
                        <button type="button" @click="openExternal = !openExternal"
                            class="px-3 py-1.5 rounded-lg bg-white border border-[#DDD4C0] hover:border-[#8C2518] text-[#102332] text-xs font-bold cursor-pointer transition">
                            <span x-text="openExternal ? 'Tutup Form Eksternal' : '+ Tambah Panitia Eksternal (Darurat)'"></span>
                        </button>
                    </div>
                    <form x-show="openExternal" x-cloak action="{{ route('dashboard.pengurus.prokers.committee.store', $proker) }}" method="POST"
                        class="grid grid-cols-1 sm:grid-cols-12 gap-3 mt-3 pt-3 border-t border-[#F2ECE0]">
                        @csrf
                        <input type="hidden" name="is_external" value="1">
                        <div class="sm:col-span-3">
                            <select name="proker_division_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach ($memberDivisions ?? [] as $sie)
                                    <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="name" placeholder="Nama panitia eksternal..." required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" name="nim" placeholder="NIM..." required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="w-full px-3 py-2 rounded-xl bg-[#8C2518] text-white text-xs font-bold cursor-pointer">Simpan</button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Daftar Panitia SIE & Pendaftar -->
            <div class="space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Panitia SIE &amp; Pendaftar</p>
                @forelse ($sieMembers as $member)
                    @if ($canAssignCommittee ?? false)
                        <div class="rounded-xl bg-[#F2ECE0]/60 border border-[#F2ECE0] p-3 text-sm space-y-2">
                            <form action="{{ route('dashboard.pengurus.prokers.committee.update', [$proker, $member]) }}" method="POST"
                                class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                                @csrf
                                @method('PATCH')
                                <div class="md:col-span-4">
                                    <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-[#5F6368] mt-0.5">
                                        <span class="font-mono">{{ $member->nim }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-[#DDD4C0] text-[10px] font-semibold">{{ $member->assigned_by === 'self' ? 'Pilih Sendiri' : 'Ditunjuk BPH Proker' }}</span>
                                    </div>
                                </div>
                                <div class="md:col-span-3">
                                    <select name="proker_division_id" class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                        @foreach ($memberDivisions ?? [] as $sie)
                                            <option value="{{ $sie->id }}" @selected($member->proker_division_id === $sie->id)>{{ $sie->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="level" class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                        <option value="co" @selected($member->level === \App\Enums\ProkerMemberLevel::Co)>CO Divisi</option>
                                        <option value="anggota" @selected($member->level !== \App\Enums\ProkerMemberLevel::Co)>Anggota</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="status" class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                        @foreach (\App\Enums\ProkerAssignmentStatus::cases() as $st)
                                            <option value="{{ $st->value }}" @selected($member->status === $st)>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-1 flex items-center justify-end gap-2">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold cursor-pointer">Simpan</button>
                                </div>
                            </form>
                            <div class="text-right">
                                <form action="{{ route('dashboard.pengurus.prokers.committee.destroy', [$proker, $member]) }}" method="POST" class="inline"
                                    data-confirm="Hapus anggota panitia ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-red-600 hover:underline cursor-pointer">Hapus dari Panitia</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-[#F2ECE0]/60 border border-[#F2ECE0] text-sm">
                            <div>
                                <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                <span class="text-[#5F6368]">({{ $member->nim }})</span>
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-[#0B2538]">
                                    {{ $member->prokerDivision?->name }}
                                </span>
                                @if ($member->level)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-[#E6DEC8] text-[#102332]">
                                        {{ $member->level->label() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-[#5F6368] italic">Belum ada anggota panitia SIE.</p>
                @endforelse
            </div>
        </div>

        <!-- Tab 3: Jobdesk — Per Divisi & Tahap -->
        @php
            $jobdesksByDivision = $proker->jobdesks->groupBy(fn ($j) => (int) ($j->proker_division_id ?: 0));
        @endphp
        <div x-show="activeTab === 'jobdesk'" x-cloak class="space-y-5">
            <!-- Header & Tab Divisi -->
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm overflow-hidden">
                <div class="p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-[#0B2538]">Papan Jobdesk per Divisi &amp; Tahap</h2>
                            <p class="text-xs text-[#5F6368] mt-0.5">
                                Pilih divisi untuk melihat dan memantau tugas per tahap beserta tautan dokumen dan catatan progress.
                            </p>
                        </div>
                        @if (($manageableDivisions ?? collect())->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if (($canManageAllJobdesks ?? false) && ($transferableProkers ?? collect())->isNotEmpty())
                                    <button type="button" @click="transferModalOpen = true"
                                        class="dash-btn-sm dash-btn-soft cursor-pointer">
                                        Salin Periode Lalu
                                    </button>
                                @endif
                                <button type="button" @click="openImportModal(activeDivision)"
                                    class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                    Impor Jobdesk
                                </button>
                                <button type="button" @click="showAddJobdesk = !showAddJobdesk"
                                    class="dash-btn-sm dash-btn-primary cursor-pointer">
                                    <span x-text="showAddJobdesk ? 'Tutup Form' : '+ Tambah Jobdesk'"></span>
                                </button>
                            </div>
                        @endif
                    </div>

                    @if ($totalJobdesks > 0)
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-extrabold text-[#0B2538]">Progress Proker: {{ $doneJobdesks }} / {{ $totalJobdesks }} Selesai ({{ $jobdeskPct }}%)</span>
                                <div class="flex items-center gap-2 text-[#5F6368]">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-semibold text-[11px]">{{ $inProgressJobdesks }} berjalan</span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#F2ECE0] text-[#5F6368] font-semibold text-[11px]">{{ $pendingJobdesks }} belum</span>
                                </div>
                            </div>
                            <div class="w-full h-2 rounded-full bg-[#F2ECE0] overflow-hidden">
                                <div class="h-full rounded-full {{ $jobdeskPct === 100 ? 'bg-emerald-600' : 'bg-[#8C2518]' }} transition-all"
                                    style="width: {{ $jobdeskPct }}%"></div>
                            </div>
                        </div>
                    @endif

                    <!-- Form Tambah Jobdesk (dengan input Tahap/Section + saran autocomplete) -->
                    @if (($manageableDivisions ?? collect())->isNotEmpty())
                        <form x-show="showAddJobdesk" x-cloak action="{{ route('dashboard.pengurus.prokers.jobdesks.store', $proker) }}" method="POST"
                            class="grid grid-cols-1 sm:grid-cols-12 gap-3 bg-[#FAF5EB] border border-[#DDD4C0]/70 p-4 rounded-2xl">
                            @csrf
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi</label>
                                <select name="proker_division_id" x-model="addJobdeskDivisionId" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    @foreach ($manageableDivisions as $div)
                                        <option value="{{ $div->id }}">{{ $div->shortName() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Tahap / Bagian</label>
                                <input type="text" name="section" x-model="addJobdeskSection" list="jobdesk-sections-list"
                                    placeholder="Mis. Pra-Sosialisasi / Kampanye"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                <datalist id="jobdesk-sections-list">
                                    @foreach ($existingSections as $sec)
                                        <option value="{{ $sec }}"></option>
                                    @endforeach
                                    <option value="Pra-Acara / Persiapan"></option>
                                    <option value="Sosialisasi"></option>
                                    <option value="Masa Kampanye"></option>
                                    <option value="Hari-H Pelaksanaan"></option>
                                    <option value="Pasca-Acara & LPJ"></option>
                                </datalist>
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Judul Jobdesk</label>
                                <input type="text" name="title" placeholder="Contoh: Sebar pamflet & surat undangan" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Deadline</label>
                                <input type="date" name="deadline_at" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-12 flex justify-end">
                                <button type="submit" class="px-5 py-2 rounded-xl bg-[#0B2538] hover:bg-[#8C2518] text-white text-xs font-bold cursor-pointer transition">
                                    Simpan Jobdesk
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                <!-- Baris Tab Divisi -->
                <div class="border-t border-[#F2ECE0] bg-[#FAF8F4] px-4 pt-3 flex items-center gap-1.5 overflow-x-auto">
                    <button type="button" @click="activeDivision = 'overview'"
                        class="px-4 py-2.5 rounded-t-xl text-xs font-bold whitespace-nowrap border border-b-0 transition cursor-pointer"
                        :class="activeDivision === 'overview' ? 'bg-white text-[#0B2538] border-[#DDD4C0] shadow-2xs' : 'bg-transparent text-[#5F6368] border-transparent hover:text-[#0B2538] hover:bg-white/50'">
                        Ringkasan
                    </button>

                    @foreach ($sheetDivisions as $div)
                        @php
                            $divItems = $jobdesksByDivision->get($div->id, collect());
                            $dTotal = $divItems->count();
                            $dDone = $divItems->where('status', \App\Enums\JobdeskStatus::Done)->count();
                            $isMine = $myDivisionId !== null && (int) $div->id === (int) $myDivisionId;
                        @endphp
                        <button type="button" @click="activeDivision = '{{ $div->id }}'; addJobdeskDivisionId = '{{ $div->id }}'"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-t-xl text-xs font-bold whitespace-nowrap border border-b-0 transition cursor-pointer"
                            :class="activeDivision === '{{ $div->id }}' ? 'bg-white text-[#0B2538] border-[#DDD4C0] shadow-2xs' : 'bg-transparent text-[#5F6368] border-transparent hover:text-[#0B2538] hover:bg-white/50'">
                            <span>{{ $div->shortName() }}</span>
                            @if ($isMine)
                                <span class="w-1.5 h-1.5 rounded-full bg-[#8C2518]" title="Divisi Anda"></span>
                            @endif
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $dTotal > 0 && $dDone === $dTotal ? 'bg-emerald-100 text-emerald-700' : 'bg-[#E6DEC8] text-[#102332]' }}">
                                {{ $dDone }}/{{ $dTotal }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- RINGKASAN SEMUA DIVISI -->
            <div x-show="activeDivision === 'overview'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($sheetDivisions as $div)
                    @php
                        $divItems = $jobdesksByDivision->get($div->id, collect());
                        $dTotal = $divItems->count();
                        $dDone = $divItems->where('status', \App\Enums\JobdeskStatus::Done)->count();
                        $dProg = $divItems->where('status', \App\Enums\JobdeskStatus::InProgress)->count();
                        $dPend = $dTotal - $dDone - $dProg;
                        $dPct = $dTotal > 0 ? (int) round(($dDone / $dTotal) * 100) : 0;
                        $secCount = $divItems->pluck('section')->filter()->unique()->count();
                        $isMine = $myDivisionId !== null && (int) $div->id === (int) $myDivisionId;
                    @endphp
                    <button type="button" @click="activeDivision = '{{ $div->id }}'; addJobdeskDivisionId = '{{ $div->id }}'"
                        class="text-left bg-white rounded-2xl border border-[#DDD4C0]/80 hover:border-[#8C2518]/50 p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between gap-4 cursor-pointer">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-display text-base font-bold text-[#0B2538]">{{ $div->shortName() }}</span>
                                @if ($isMine)
                                    <span class="dash-badge dash-badge-danger text-[10px]">Divisi Anda</span>
                                @endif
                            </div>
                            <p class="text-xs text-[#5F6368]">
                                @if ($dTotal === 0)
                                    Belum ada jobdesk
                                @else
                                    {{ $dTotal }} tugas @if ($secCount > 0) ({{ $secCount }} tahap) @endif
                                @endif
                            </p>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-[#102332]">{{ $dDone }}/{{ $dTotal }} selesai</span>
                                <span class="font-extrabold {{ $dPct === 100 && $dTotal > 0 ? 'text-emerald-700' : 'text-[#8C2518]' }}">{{ $dPct }}%</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-[#F2ECE0] overflow-hidden">
                                <div class="h-full rounded-full {{ $dPct === 100 && $dTotal > 0 ? 'bg-emerald-600' : 'bg-[#8C2518]' }}" style="width: {{ $dPct }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#5F6368] pt-1">
                                <span>{{ $dProg }} berjalan, {{ $dPend }} belum</span>
                                <span class="font-bold text-[#0B2538]">Lihat Jobdesk &rarr;</span>
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 bg-white rounded-2xl border border-dashed border-[#DDD4C0] p-10 text-center text-sm text-[#5F6368]">
                        Belum ada divisi aktif untuk proker ini.
                    </div>
                @endforelse
            </div>

            <!-- HALAMAN PER DIVISI (Hanya menampilkan jobdesk divisi tersebut, dikelompokkan per Tahap) -->
            @foreach ($sheetDivisions as $div)
                @php
                    $divJobdesks = $jobdesksByDivision->get($div->id, collect());
                    $dTotal = $divJobdesks->count();
                    $dDone = $divJobdesks->where('status', \App\Enums\JobdeskStatus::Done)->count();
                    $dPct = $dTotal > 0 ? (int) round(($dDone / $dTotal) * 100) : 0;
                    $canManageThisDiv = \Illuminate\Support\Facades\Gate::allows('manageJobdesk', [$proker, $div->id]);
                    $divShort = $div->shortName();

                    $sections = $divJobdesks->groupBy(fn ($j) => filled($j->section) ? $j->section : 'Umum / Tanpa Tahap');
                @endphp
                <div x-show="activeDivision === '{{ $div->id }}'" x-cloak class="space-y-4">
                    <!-- Toolbar Divisi -->
                    <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-display text-lg font-bold text-[#0B2538]">{{ $divShort }}</h3>
                                <span class="dash-badge {{ $dPct === 100 && $dTotal > 0 ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $dDone }}/{{ $dTotal }} Selesai ({{ $dPct }}%)
                                </span>
                            </div>
                            <p class="text-xs text-[#5F6368]">Daftar tugas dan tahap pelaksanaan khusus divisi <strong>{{ $divShort }}</strong>.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <select x-model="filterStatus" class="rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-3 py-1.5 text-xs font-semibold text-[#102332]">
                                <option value="all">Semua Status</option>
                                @foreach (\App\Enums\JobdeskStatus::cases() as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>

                            @if ($canManageThisDiv)
                                <button type="button" @click="openImportModal('{{ $div->id }}')"
                                    class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                    Impor
                                </button>
                                <button type="button" @click="openAddFor('{{ $div->id }}', '')"
                                    class="dash-btn-sm dash-btn-primary cursor-pointer">
                                    + Tugas {{ $divShort }}
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Daftar Section / Tahap di dalam Divisi ini -->
                    @forelse ($sections as $sectionName => $sectionJobdesks)
                        @php
                            $sTotal = $sectionJobdesks->count();
                            $sDone = $sectionJobdesks->where('status', \App\Enums\JobdeskStatus::Done)->count();
                            $sPct = $sTotal > 0 ? (int) round(($sDone / $sTotal) * 100) : 0;
                            $rawSectionVal = $sectionName === 'Umum / Tanpa Tahap' ? '' : $sectionName;
                        @endphp
                        <div x-data="{ secOpen: true }" class="bg-white rounded-2xl border border-[#DDD4C0]/80 shadow-xs overflow-hidden">
                            <!-- Header Section / Tahap -->
                            <div class="px-5 py-3.5 bg-[#FAF5EB] border-b border-[#F2ECE0] flex flex-wrap items-center justify-between gap-2">
                                <button type="button" @click="secOpen = !secOpen" class="flex items-center gap-2.5 text-left cursor-pointer">
                                    <span class="text-[10px] text-[#8C2518] transition-transform" :class="secOpen ? '' : '-rotate-90'">&#9660;</span>
                                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#0B2538]">{{ $sectionName }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $sPct === 100 ? 'bg-emerald-100 text-emerald-700' : 'bg-white text-[#5F6368] border border-[#DDD4C0]' }}">
                                        {{ $sDone }}/{{ $sTotal }}
                                    </span>
                                </button>

                                @if ($canManageThisDiv)
                                    <button type="button" @click="openAddFor('{{ $div->id }}', @js($rawSectionVal))"
                                        class="text-[11px] font-bold text-[#8C2518] hover:underline cursor-pointer">
                                        + Tambah di tahap ini
                                    </button>
                                @endif
                            </div>

                            <!-- Item Jobdesk di dalam Section -->
                            <div x-show="secOpen" x-cloak class="divide-y divide-[#F2ECE0]">
                                @foreach ($sectionJobdesks as $jobdesk)
                                    @php
                                        $canEditThisJobdesk = \Illuminate\Support\Facades\Gate::allows('manageJobdesk', [$proker, $jobdesk->proker_division_id]);
                                        $canSubmitThisJobdesk = \Illuminate\Support\Facades\Gate::allows('submitJobdesk', [$proker, $jobdesk->proker_division_id]);
                                        $platform = $jobdesk->submissionPlatform();
                                    @endphp
                                    <div x-show="filterStatus === 'all' || filterStatus === '{{ $jobdesk->status?->value }}'"
                                        class="p-4 sm:px-5 space-y-2.5 hover:bg-[#FAF8F4]/70 transition">
                                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                            <div class="min-w-0 space-y-1">
                                                <div class="font-bold text-sm text-[#102332] leading-snug">{{ $jobdesk->title }}</div>
                                                <div class="flex flex-wrap items-center gap-2 text-xs text-[#5F6368]">
                                                    @if ($jobdesk->deadline_at)
                                                        <span>Deadline: <strong class="text-[#0B2538]">{{ $jobdesk->deadline_at->format('d M Y') }}</strong></span>
                                                    @endif
                                                    @if ($jobdesk->is_from_template)
                                                        <span class="italic text-[11px]">Template</span>
                                                    @endif
                                                    @if ($jobdesk->submitted_at)
                                                        <span class="inline-flex items-center gap-1 text-[11px] text-emerald-700 font-medium">
                                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                            <span>Diperbarui {{ $jobdesk->submitter?->name ? 'oleh ' . $jobdesk->submitter->name : '' }} ({{ $jobdesk->submitted_at->format('d M H:i') }})</span>
                                                        </span>
                                                    @endif
                                                </div>
                                                @if ($jobdesk->submission_note)
                                                    <p class="text-xs text-[#5F6368] bg-[#FAF5EB] rounded-lg px-2.5 py-1.5 inline-block">
                                                        Catatan: {{ $jobdesk->submission_note }}
                                                    </p>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                @if ($canSubmitThisJobdesk)
                                                    <button type="button"
                                                        @click="
                                                            submitModal = {{ \Illuminate\Support\Js::from([
                                                                'action' => route('dashboard.pengurus.prokers.jobdesks.submit', [$proker, $jobdesk]),
                                                                'title' => $jobdesk->title,
                                                                'division' => $divShort . ($rawSectionVal !== '' ? ' — ' . $rawSectionVal : ''),
                                                                'url' => $jobdesk->submission_url ?? '',
                                                                'note' => $jobdesk->submission_note ?? '',
                                                            ]) }};
                                                            submitUrlDraft = submitModal.url;
                                                        "
                                                        class="px-3 py-1.5 rounded-full border border-[#0B2538]/25 bg-white hover:bg-[#0B2538] hover:text-white text-[#0B2538] text-xs font-bold transition cursor-pointer">
                                                        {{ $jobdesk->hasSubmission() || $jobdesk->submission_note ? 'Ubah Link / Catatan' : '+ Link & Catatan' }}
                                                    </button>
                                                @endif

                                                @if ($canEditThisJobdesk)
                                                    <form action="{{ route('dashboard.pengurus.prokers.jobdesks.update', [$proker, $jobdesk]) }}" method="POST" class="inline">
                                                        @csrf @method('PATCH')
                                                        <select name="status" onchange="this.form.submit()" class="rounded-full border border-[#DDD4C0] bg-white px-3 py-1.5 text-xs font-semibold">
                                                            @foreach (\App\Enums\JobdeskStatus::cases() as $st)
                                                                <option value="{{ $st->value }}" @selected($jobdesk->status === $st)>{{ $st->label() }}</option>
                                                            @endforeach
                                                        </select>
                                                    </form>
                                                    <form action="{{ route('dashboard.pengurus.prokers.jobdesks.destroy', [$proker, $jobdesk]) }}" method="POST" class="inline"
                                                        data-confirm="Hapus jobdesk {{ $jobdesk->title }}?">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="text-xs font-bold text-red-600 hover:underline cursor-pointer px-1">Hapus</button>
                                                    </form>
                                                @else
                                                    <span class="dash-badge whitespace-nowrap {{ $jobdesk->status === \App\Enums\JobdeskStatus::Done ? 'dash-badge-success' : ($jobdesk->status === \App\Enums\JobdeskStatus::InProgress ? 'dash-badge-warning' : 'dash-badge-neutral') }}">
                                                        {{ $jobdesk->status?->label() }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Tombol Dokumen Auto-Detect (Bukan URL Mentah) -->
                                        @if ($platform)
                                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                                @if ($platform['embed_url'])
                                                    <button type="button"
                                                        @click="previewModal = {{ \Illuminate\Support\Js::from([
                                                            'title' => $jobdesk->title,
                                                            'label' => $platform['label'],
                                                            'embed_url' => $platform['embed_url'],
                                                            'open_url' => $platform['url'],
                                                            'is_image' => false,
                                                        ]) }}"
                                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold transition hover:shadow-xs cursor-pointer {{ $platform['badge_class'] }}">
                                                        <span>&#128196;</span>
                                                        <span>{{ $platform['label'] }}</span>
                                                        <span class="px-1.5 py-0.5 rounded bg-white/70 text-[10px] font-bold">Pratinjau</span>
                                                    </button>
                                                @else
                                                    <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold transition hover:shadow-xs {{ $platform['badge_class'] }}">
                                                        <span>&#128279;</span>
                                                        <span>{{ $platform['label'] }}</span>
                                                        <span class="opacity-70 font-semibold">&nearr;</span>
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-2xl border border-dashed border-[#DDD4C0] p-10 text-center space-y-3">
                            <p class="text-sm font-semibold text-[#5F6368]">Belum ada jobdesk untuk divisi {{ $divShort }}.</p>
                            @if ($canManageThisDiv)
                                <div class="flex flex-wrap items-center justify-center gap-2">
                                    <button type="button" @click="openImportModal('{{ $div->id }}')"
                                        class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                        Impor dari Spreadsheet / Tempel Cepat
                                    </button>
                                    <button type="button" @click="openAddFor('{{ $div->id }}', '')"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                                        + Buat Tugas Pertama
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforelse
                </div>
            @endforeach
        </div>

        <!-- TAB 4: ARSIP & DOKUMEN PROKER (6 Slot Utama + Arsip Kebutuhan Fleksibel) -->
        <div x-show="activeTab === 'archive'" x-cloak class="space-y-6">
            <!-- 6 Slot Arsip Utama -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0B2538]">6 Arsip Utama Proker</h2>
                        <p class="text-xs text-[#5F6368] mt-0.5">Kelengkapan dokumen wajib (Google Docs / Sheets / Drive) agar mudah diakses &amp; jadi referensi periode berikutnya.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $coreDoneCount >= 6 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#FAF5EB] text-[#0B2538] border border-[#DDD4C0]' }} self-start sm:self-auto">
                        {{ $coreDoneCount }}/6 Terarsip
                    </span>
                </div>

                @if ($canManageCoreArchives ?? false)
                    <form action="{{ route('dashboard.pengurus.prokers.archives.core', $proker) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @foreach (\App\Models\ProkerArchive::CORE_SLOTS as $slotKey => $meta)
                                @php
                                    $item = $coreArchives->get($slotKey);
                                    $platform = $item?->platform();
                                @endphp
                                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="text-xs font-bold text-[#0B2538]">{{ $meta['label'] }}</label>
                                        @if ($platform)
                                            @if ($platform['embed_url'])
                                                <button type="button"
                                                    @click="previewModal = {{ \Illuminate\Support\Js::from(['title' => $meta['label'], 'label' => $platform['label'], 'embed_url' => $platform['embed_url'], 'open_url' => $platform['url'], 'is_image' => false]) }}"
                                                    class="px-2 py-0.5 rounded-lg border text-[10.5px] font-bold cursor-pointer {{ $platform['badge_class'] }}">
                                                    {{ $platform['label'] }} (Pratinjau)
                                                </button>
                                            @else
                                                <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                                    class="px-2 py-0.5 rounded-lg border text-[10.5px] font-bold {{ $platform['badge_class'] }}">
                                                    {{ $platform['label'] }} &nearr;
                                                </a>
                                            @endif
                                        @endif
                                    </div>
                                    <input type="url" name="slots[{{ $slotKey }}]" value="{{ old('slots.' . $slotKey, $item?->url) }}"
                                        placeholder="{{ $meta['hint'] }} (https://...)"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                                Simpan 6 Arsip Utama
                            </button>
                        </div>
                    </form>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach (\App\Models\ProkerArchive::CORE_SLOTS as $slotKey => $meta)
                            @php
                                $item = $coreArchives->get($slotKey);
                                $platform = $item?->platform();
                            @endphp
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-[#0B2538]">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-[#5F6368]">{{ $item ? 'Tersedia' : 'Belum diarsipkan' }}</div>
                                </div>
                                @if ($platform)
                                    <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-xl border text-xs font-bold shrink-0 {{ $platform['badge_class'] }}">
                                        Buka &nearr;
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Arsip Kebutuhan Proker Fleksibel (Skrip MC, Rundown, Surat, ToR, MoU, dll.) -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0B2538]">Arsip Kebutuhan Proker Lainnya</h2>
                        <p class="text-xs text-[#5F6368] mt-0.5">Simpan seluruh tautan kebutuhan proker: Skrip MC, Rundown, Surat Peminjaman, ToR, MoU, Desain, dll.</p>
                    </div>
                    @if ($canManageAnyArchive ?? false)
                        <button type="button" @click="showAddArchive = !showAddArchive"
                            class="dash-btn-sm dash-btn-primary cursor-pointer self-start sm:self-auto">
                            <span x-text="showAddArchive ? 'Tutup Form' : '+ Tambah Dokumen'"></span>
                        </button>
                    @endif
                </div>

                @if ($canManageAnyArchive ?? false)
                    <form x-show="showAddArchive" x-cloak action="{{ route('dashboard.pengurus.prokers.archives.store', $proker) }}" method="POST"
                        class="grid grid-cols-1 sm:grid-cols-12 gap-3 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4">
                        @csrf
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Judul Dokumen *</label>
                            <input type="text" name="title" required placeholder="Mis. Skrip MC & Rundown Hari-H"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Kategori / Divisi *</label>
                            <select name="category" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\ProkerArchive::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Tautan Dokumen (Docs/Drive/Canva) *</label>
                            <input type="url" name="url" required placeholder="https://docs.google.com/..."
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-9">
                            <input type="text" name="note" placeholder="Catatan singkat (opsional)"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                        </div>
                        <div class="sm:col-span-3 flex justify-end">
                            <button type="submit" class="w-full dash-btn-sm dash-btn-primary cursor-pointer">Simpan Arsip</button>
                        </div>
                    </form>
                @endif

                <div class="space-y-2.5">
                    @forelse ($customArchives as $arc)
                        @php $arcPlatform = $arc->platform(); @endphp
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full bg-[#0B2538]/10 text-[#0B2538] text-[10.5px] font-bold">{{ $arc->category }}</span>
                                    <span class="font-bold text-sm text-[#0B2538]">{{ $arc->title }}</span>
                                </div>
                                @if ($arc->note)
                                    <p class="text-xs text-[#5F6368]">{{ $arc->note }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($arcPlatform && $arcPlatform['embed_url'])
                                    <button type="button"
                                        @click="previewModal = {{ \Illuminate\Support\Js::from(['title' => $arc->title, 'label' => $arcPlatform['label'], 'embed_url' => $arcPlatform['embed_url'], 'open_url' => $arcPlatform['url'], 'is_image' => false]) }}"
                                        class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer {{ $arcPlatform['badge_class'] }}">
                                        {{ $arcPlatform['label'] }} (Pratinjau)
                                    </button>
                                @elseif ($arcPlatform)
                                    <a href="{{ $arcPlatform['url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="px-3 py-1.5 rounded-xl border text-xs font-bold {{ $arcPlatform['badge_class'] }}">
                                        {{ $arcPlatform['label'] }} &nearr;
                                    </a>
                                @endif
                                @if (($canManageCoreArchives ?? false) || (int) $arc->created_by === (int) auth()->id())
                                    <form action="{{ route('dashboard.pengurus.prokers.archives.destroy', [$proker, $arc]) }}" method="POST"
                                        data-confirm="Hapus dokumen arsip ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-white border border-[#DDD4C0] hover:border-[#8C2518] text-xs font-bold text-[#8C2518] cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#5F6368] italic py-4 text-center">Belum ada arsip kebutuhan proker tambahan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Modal Transfer / Salin Jobdesk dari Proker Periode Lalu -->
        @if (($canManageAllJobdesks ?? false) && ($transferableProkers ?? collect())->isNotEmpty())
            <div x-show="transferModalOpen" x-cloak x-transition.opacity
                class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
                <div @click.away="transferModalOpen = false" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                    <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Replikasi Cepat</div>
                            <h3 class="font-display text-lg font-bold text-[#102332]">Salin Jobdesk dari Periode Lalu</h3>
                        </div>
                        <button type="button" @click="transferModalOpen = false" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                    </div>
                    <form action="{{ route('dashboard.pengurus.prokers.jobdesks.transfer', $proker) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Pilih Proker Sumber *</label>
                            <select name="source_proker_id" required class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2.5 text-sm">
                                @foreach ($transferableProkers as $src)
                                    <option value="{{ $src->id }}">
                                        {{ $src->name }} {{ $src->period ? '(' . $src->period->name . ')' : '' }} — {{ $src->jobdesks_count }} jobdesk
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-[#5F6368] mt-1.5">Seluruh divisi, tahap, dan judul jobdesk akan disalin dengan status bersih (<strong>Pending</strong>, tanpa deadline/link lama, anti-duplikat).</p>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                            <button type="button" @click="transferModalOpen = false" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                            <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Salin Jobdesk &rarr;</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- Modal Impor Jobdesk (2 Mode: Google Sheets/CSV + Tempel Cepat) -->
        @if (($manageableDivisions ?? collect())->isNotEmpty())
            <div x-show="importModalOpen" x-cloak x-transition.opacity
                class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
                <div @click.away="importModalOpen = false" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-2xl w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] max-h-[90vh] overflow-y-auto space-y-5">
                    <div class="flex justify-center sm:hidden -mt-1">
                        <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Impor Massal</div>
                            <h3 class="font-display text-xl font-bold text-[#102332] mt-0.5">Impor Jobdesk Cepat</h3>
                        </div>
                        <button type="button" @click="importModalOpen = false"
                            class="w-8 h-8 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                    </div>

                    <!-- Mode Switcher -->
                    <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
                        <button type="button" @click="importMode = 'spreadsheet'"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                            :class="importMode === 'spreadsheet' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'">
                            Google Sheets / CSV
                        </button>
                        <button type="button" @click="importMode = 'bulk'"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                            :class="importMode === 'bulk' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'">
                            Tempel Cepat (Bulk Paste)
                        </button>
                    </div>

                    <!-- Mode 1: Google Sheets / CSV dengan Mapping Kolom -->
                    <div x-show="importMode === 'spreadsheet'" x-cloak class="space-y-4">
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0]/80 p-4 space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Tempel Link Google Sheets (opsional)</label>
                                <input type="url" x-model="importSheetUrl" placeholder="https://docs.google.com/spreadsheets/d/..."
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-sm">
                                <p class="text-[11px] text-[#5F6368] mt-1">Pastikan akses Google Sheets diset <em>Anyone with the link can view</em>. Jika punya beberapa tab, buka tab divisi yang diinginkan lalu salin URL-nya (mengandung <code class="font-mono">gid=...</code>).</p>
                            </div>
                            <div class="text-center text-[11px] font-bold uppercase text-[#5F6368]">atau unggah file CSV</div>
                            <div>
                                <input type="file" x-ref="csvFileInput" accept=".csv,.txt"
                                    class="w-full text-xs text-[#5F6368] file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#0B2538] file:text-white cursor-pointer">
                            </div>
                            <div class="flex justify-end">
                                <button type="button" @click="fetchImportPreview($refs.csvFileInput)" :disabled="importLoading"
                                    class="dash-btn-sm dash-btn-primary cursor-pointer">
                                    <span x-text="importLoading ? 'Membaca data...' : 'Muat Preview & Deteksi Kolom'"></span>
                                </button>
                            </div>
                        </div>

                        <template x-if="importError">
                            <div class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-2.5 text-xs font-semibold text-[#8C2518]" x-text="importError"></div>
                        </template>

                        <!-- Preview & Mapping Form -->
                        <template x-if="importPreviewData">
                            <form action="{{ route('dashboard.pengurus.prokers.jobdesks.import-commit', $proker) }}" method="POST" class="space-y-4">
                                @csrf
                                <input type="hidden" name="rows_json" :value="JSON.stringify(importPreviewData.rows)">

                                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 text-xs text-emerald-900 font-semibold">
                                    Berhasil membaca <span x-text="importPreviewData.total_rows"></span> baris data. Sesuaikan pemetaan kolom di bawah lalu klik Impor.
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi Tujuan *</label>
                                        <select name="proker_division_id" x-model="importDivisionId" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                            @foreach ($manageableDivisions as $div)
                                                <option value="{{ $div->id }}">{{ $div->shortName() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Kolom Judul Jobdesk *</label>
                                        <select name="title_col" x-model="colMap.title" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                            <template x-for="(h, idx) in importPreviewData.headers" :key="idx">
                                                <option :value="idx" x-text="h"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Kolom Tahap / Bagian (Opsional)</label>
                                        <select name="section_col" x-model="colMap.section" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                            <option value="">-- Tidak ada / pakai tahap default --</option>
                                            <template x-for="(h, idx) in importPreviewData.headers" :key="idx">
                                                <option :value="idx" x-text="h"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Tahap Default (Jika kolom tahap kosong)</label>
                                        <input type="text" name="default_section" x-model="importDefaultSection" list="jobdesk-sections-list" placeholder="Mis. Pra-Acara"
                                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Kolom Deadline (Opsional)</label>
                                        <select name="deadline_col" x-model="colMap.deadline" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                            <option value="">-- Abaikan --</option>
                                            <template x-for="(h, idx) in importPreviewData.headers" :key="idx">
                                                <option :value="idx" x-text="h"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Kolom Status / Link (Opsional)</label>
                                        <div class="grid grid-cols-2 gap-2">
                                            <select name="status_col" x-model="colMap.status" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2 py-2 text-xs">
                                                <option value="">Status: -</option>
                                                <template x-for="(h, idx) in importPreviewData.headers" :key="idx">
                                                    <option :value="idx" x-text="h"></option>
                                                </template>
                                            </select>
                                            <select name="url_col" x-model="colMap.url" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2 py-2 text-xs">
                                                <option value="">Link: -</option>
                                                <template x-for="(h, idx) in importPreviewData.headers" :key="idx">
                                                    <option :value="idx" x-text="h"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Preview Table -->
                                <div class="rounded-xl border border-[#F2ECE0] overflow-x-auto max-h-44">
                                    <table class="w-full text-left text-[11px]">
                                        <thead class="bg-[#FAF5EB] text-[#0B2538] font-bold">
                                            <tr>
                                                <template x-for="(h, idx) in importPreviewData.headers" :key="idx">
                                                    <th class="px-2.5 py-1.5 whitespace-nowrap" x-text="h"></th>
                                                </template>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#F2ECE0]">
                                            <template x-for="(row, rIdx) in importPreviewData.preview_rows" :key="rIdx">
                                                <tr>
                                                    <template x-for="(cell, cIdx) in row" :key="cIdx">
                                                        <td class="px-2.5 py-1.5 max-w-[160px] truncate text-[#5F6368]" x-text="cell"></td>
                                                    </template>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                                    <button type="button" @click="importModalOpen = false" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                                    <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Impor Sekarang</button>
                                </div>
                            </form>
                        </template>
                    </div>

                    <!-- Mode 2: Tempel Cepat (Bulk Paste) -->
                    <form x-show="importMode === 'bulk'" x-cloak action="{{ route('dashboard.pengurus.prokers.jobdesks.bulk', $proker) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi Tujuan</label>
                                <select name="proker_division_id" x-model="importDivisionId" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                    @foreach ($manageableDivisions as $div)
                                        <option value="{{ $div->id }}">{{ $div->shortName() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Tahap / Bagian</label>
                                <input type="text" name="section" list="jobdesk-sections-list" placeholder="Mis. Masa Sosialisasi"
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Deadline (Opsional)</label>
                                <input type="date" name="deadline_at" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Tempel Daftar Jobdesk (1 baris = 1 tugas)</label>
                            <textarea name="items_text" rows="6" required
                                placeholder="Blok daftar tugas dari Google Sheets lalu Ctrl+C dan Ctrl+V di sini...&#10;Contoh:&#10;Membuat pamflet sosialisasi&#10;Menyebarkan broadcast ke grup angkatan&#10;Konfirmasi narasumber"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2.5 text-sm"></textarea>
                            <p class="text-[11px] text-[#5F6368] mt-1">Nomor urut/bullet di awal baris otomatis dibersihkan dan duplikat otomatis dilewati.</p>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                            <button type="button" @click="importModalOpen = false" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                            <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Simpan Semua Tugas</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- Modal / Bottom Sheet Tautan Dokumen Drive/Docs & Catatan -->
        <div x-show="submitModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="submitModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] max-h-[90vh] overflow-y-auto space-y-5">
                <div class="flex justify-center sm:hidden -mt-1">
                    <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]" x-text="submitModal?.division || 'Jobdesk'"></div>
                        <h3 class="font-display text-xl font-bold text-[#102332] mt-0.5" x-text="submitModal?.title"></h3>
                    </div>
                    <button type="button" @click="submitModal = null"
                        class="w-8 h-8 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                </div>

                <form :action="submitModal?.action" method="POST" class="space-y-4">
                    @csrf

                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0]/80 p-4 space-y-2">
                        <label class="block text-xs font-bold text-[#0B2538]">Tautan Dokumen (Google Docs / Sheets / Slides / Drive / Canva / Figma)</label>
                        <input type="url" name="submission_url" x-model="submitUrlDraft"
                            placeholder="Tempel link Google Docs, Drive, Canva, atau Figma..."
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-sm">
                        <template x-if="detectPlatform(submitUrlDraft)">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold"
                                :class="detectPlatform(submitUrlDraft).cls">
                                <span>Terdeteksi otomatis:</span>
                                <span x-text="detectPlatform(submitUrlDraft).label"></span>
                            </div>
                        </template>
                        <p class="text-[11px] text-[#5F6368]">Link akan otomatis dikemas menjadi tombol dokumen rapi (bukan URL panjang). Pastikan akses file minimal <em>Anyone with the link can view</em> agar bisa dipratinjau.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan Progress (Opsional)</label>
                        <textarea name="submission_note" rows="3" :value="submitModal?.note || ''"
                            placeholder="Contoh: Draft final revisi ke-2 sudah masuk Drive HIMATIF, siap dicek BPH Proker"
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-sm"></textarea>
                    </div>

                    @if (($previousProkers ?? collect())->isNotEmpty())
                        <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#8C2518]">Referensi 1–2 Tahun Terakhir</span>
                                <a href="{{ route('dashboard.archives.bank.index', ['q' => trim((string) preg_replace('/\s*20\d{2}.*$/', '', $proker->name))]) }}"
                                    target="_blank" class="text-[11px] font-bold text-[#0B2538] hover:underline">
                                    Buka Bank Arsip &nearr;
                                </a>
                            </div>
                            <div class="space-y-1.5 max-h-36 overflow-y-auto">
                                @foreach ($previousProkers as $prev)
                                    <div class="rounded-xl bg-white border border-[#F2ECE0] p-2.5 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-[#0B2538]">{{ $prev->name }}</span>
                                            <span class="px-2 py-0.5 rounded-full bg-[#0B2538]/10 text-[#0B2538] text-[10px] font-bold">{{ $prev->period?->name ?? 'Periode Lalu' }}</span>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($prev->archives->take(4) as $prevArc)
                                                <a href="{{ $prevArc->url }}" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#FAF8F4] border border-[#DDD4C0] text-[10.5px] font-semibold text-[#0B2538] hover:border-[#8C2518]">
                                                    <span>{{ $prevArc->title }} &nearr;</span>
                                                </a>
                                            @endforeach
                                            @foreach ($prev->jobdesks->take(3) as $prevJob)
                                                <a href="{{ $prevJob->submission_url }}" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-blue-50 border border-blue-200 text-[10.5px] font-semibold text-blue-700 hover:bg-blue-100">
                                                    <span>{{ \Illuminate\Support\Str::limit($prevJob->title, 28) }} &nearr;</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="submitModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Pratinjau Dokumen Langsung (Google Docs/Sheets/Slides/Drive/PDF/Gambar) -->
        <div x-show="previewModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-center justify-center bg-[#0B2538]/75 backdrop-blur-[3px] p-3 sm:p-6">
            <div @click.away="previewModal = null" class="bg-white rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-5xl w-full h-[85vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-[#F2ECE0] flex items-center justify-between gap-3 bg-[#FAF8F4]">
                    <div class="min-w-0">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]" x-text="previewModal?.label"></div>
                        <h3 class="font-display text-base sm:text-lg font-bold text-[#0B2538] truncate" x-text="previewModal?.title"></h3>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a :href="previewModal?.open_url" target="_blank" rel="noopener noreferrer"
                            class="dash-btn-sm dash-btn-primary">
                            Buka di Tab Baru &nearr;
                        </a>
                        <button type="button" @click="previewModal = null"
                            class="w-8 h-8 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer">✕</button>
                    </div>
                </div>
                <div class="flex-1 bg-slate-100 overflow-auto flex items-center justify-center">
                    <template x-if="previewModal && previewModal.is_image">
                        <img :src="previewModal.embed_url" :alt="previewModal.title" class="max-w-full max-h-full object-contain p-4">
                    </template>
                    <template x-if="previewModal && !previewModal.is_image">
                        <iframe :src="previewModal.embed_url" class="w-full h-full border-0 bg-white" allowfullscreen></iframe>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-dashboard.layout>
