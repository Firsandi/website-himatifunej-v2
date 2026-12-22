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
        reviseModal: null,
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
                <x-dashboard.help-button
                    eyebrow="Panduan Kelola Proker"
                    title="Empat Tab Ruang Kerja Proker"
                    summary="Semua operasional proker terpusat dalam empat tab sesuai peran Anda di kepanitiaan."
                    guide-tab="proker"
                    :steps="[
                        ['role' => 'BPH Proker', 'title' => 'Tab Info & Pendaftaran', 'detail' => 'Perbarui deskripsi, Instagram, dan Contact Person. Jika proker sudah ditautkan ke HIMATIF Forms aktif, tombol daftar di /proker otomatis tersinkronisasi.'],
                        ['role' => 'BPH Proker', 'title' => 'Tab Kepanitiaan', 'detail' => 'Kelola anggota SIE resmi serta impor massal Panitia Eksternal (paste, CSV, atau tarik dari formulir) bila toggle eksternal aktif.'],
                        ['role' => 'Anggota & CO', 'title' => 'Tab Jobdesk', 'detail' => 'Setor link dokumen atau unggah file langsung ke penyimpanan privat. CO Divisi dapat memberi review cepat ACC Selesai atau Minta Revisi.'],
                        ['role' => 'BPH & CO', 'title' => 'Tab Arsip & Dokumen', 'detail' => 'Lengkapi 6 slot arsip inti (Proposal, RAB, LPJ, Notulensi, Dokumentasi, Sertifikat) dan arsip fleksibel sebagai referensi periode berikutnya.'],
                    ]"
                    :tips="[
                        'File lampiran jobdesk disimpan secara privat dan hanya bisa diakses panitia yang berwenang.',
                        'Gunakan tombol Referensi Periode Lalu atau fitur Salin Jobdesk dari Periode Lalu agar tidak menyusun daftar tugas dari nol.',
                    ]" />
                <a href="{{ route('dashboard.archives.bank.index', ['q' => trim((string) preg_replace('/\s*20\d{2}.*$/', '', $proker->name))]) }}"
                    class="dash-btn-sm dash-btn-soft">
                    Referensi Periode Lalu &rarr;
                </a>
                @if (auth()->user()?->canAccessPublicationTickets())
                    <a href="{{ route('dashboard.publications.index', ['proker_id' => $proker->id]) }}"
                        class="dash-btn-sm dash-btn-secondary">
                        Approval Publikasi &rarr;
                    </a>
                @endif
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

        @include('dashboard.pengurus.prokers.partials._tab-info')

        @include('dashboard.pengurus.prokers.partials._tab-committee')

        @include('dashboard.pengurus.prokers.partials._tab-jobdesk', [
            'sheetDivisions' => $sheetDivisions,
            'totalJobdesks' => $totalJobdesks,
            'doneJobdesks' => $doneJobdesks,
            'inProgressJobdesks' => $inProgressJobdesks,
            'pendingJobdesks' => $pendingJobdesks,
            'jobdeskPct' => $jobdeskPct,
            'myDivisionId' => $myDivisionId,
            'existingSections' => $existingSections,
        ])

        @include('dashboard.pengurus.prokers.partials._tab-archive', [
            'coreArchives' => $coreArchives,
            'customArchives' => $customArchives,
            'coreDoneCount' => $coreDoneCount,
            'totalArchivesCount' => $totalArchivesCount,
        ])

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

                <form :action="submitModal?.action" method="POST" enctype="multipart/form-data" class="space-y-4">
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

                    <div class="rounded-2xl bg-[#FAF8F4] border border-dashed border-[#C9BCA2] p-4 space-y-2">
                        <label class="block text-xs font-bold text-[#0B2538]">Atau Upload File Langsung (Opsional, Maks 10 MB)</label>
                        <input type="file" name="submission_file"
                            class="block w-full text-xs text-[#5F6368] file:mr-3 file:rounded-full file:border-0 file:bg-[#0B2538] file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-white cursor-pointer">
                        <template x-if="submitModal?.fileName">
                            <div class="flex items-center justify-between gap-2 text-xs text-[#5F6368] pt-1">
                                <span x-text="'File saat ini: ' + submitModal.fileName"></span>
                                <label class="inline-flex items-center gap-1.5 text-[#8C2518] font-semibold cursor-pointer">
                                    <input type="checkbox" name="remove_file" value="1" class="rounded">
                                    <span>Hapus file</span>
                                </label>
                            </div>
                        </template>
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

        <!-- Modal Minta Revisi Jobdesk oleh CO / BPH -->
        <div x-show="reviseModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
            <div @click.away="reviseModal = null" class="bg-white rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Review CO Divisi</div>
                        <h3 class="font-display text-lg font-bold text-[#0B2538] mt-0.5" x-text="reviseModal?.title"></h3>
                    </div>
                    <button type="button" @click="reviseModal = null"
                        class="w-8 h-8 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                </div>
                <form :action="reviseModal?.action" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="revise">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan Revisi untuk Pengumpul Tugas</label>
                        <textarea name="review_note" rows="3" required
                            placeholder="Tuliskan bagian yang perlu diperbaiki..."
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="reviseModal = null" class="dash-btn-sm dash-btn-soft cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Kirim Permintaan Revisi</button>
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
