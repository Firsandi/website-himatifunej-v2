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
                                        $uploadedMeta = $jobdesk->uploadedFileMeta();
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
                                                                'fileName' => $uploadedMeta['name'] ?? '',
                                                            ]) }};
                                                            submitUrlDraft = submitModal.url;
                                                        "
                                                        class="px-3 py-1.5 rounded-full border border-[#0B2538]/25 bg-white hover:bg-[#0B2538] hover:text-white text-[#0B2538] text-xs font-bold transition cursor-pointer">
                                                        {{ $jobdesk->hasSubmission() || $jobdesk->submission_note ? 'Ubah Tugas' : '+ Kumpulkan Tugas' }}
                                                    </button>
                                                @endif

                                                @if ($canEditThisJobdesk && $jobdesk->hasSubmission() && $jobdesk->status !== \App\Enums\JobdeskStatus::Done)
                                                    <form action="{{ route('dashboard.pengurus.prokers.jobdesks.review', [$proker, $jobdesk]) }}" method="POST" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="decision" value="approve">
                                                        <button type="submit" class="px-3 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">
                                                            ACC Selesai
                                                        </button>
                                                    </form>
                                                    <button type="button"
                                                        @click="reviseModal = {{ \Illuminate\Support\Js::from([
                                                            'action' => route('dashboard.pengurus.prokers.jobdesks.review', [$proker, $jobdesk]),
                                                            'title' => $jobdesk->title,
                                                        ]) }}"
                                                        class="px-3 py-1.5 rounded-full bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-bold cursor-pointer transition">
                                                        Minta Revisi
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

                                        <!-- Tombol Dokumen Auto-Detect & File Terunggah -->
                                        @if ($platform || $uploadedMeta)
                                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                                @if ($platform)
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
                                                            <span>{{ $platform['label'] }}</span>
                                                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-[10px] font-bold">Pratinjau</span>
                                                        </button>
                                                    @else
                                                        <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold transition hover:shadow-xs {{ $platform['badge_class'] }}">
                                                            <span>{{ $platform['label'] }}</span>
                                                            <span class="opacity-70 font-semibold">&nearr;</span>
                                                        </a>
                                                    @endif
                                                @endif

                                                @if ($uploadedMeta)
                                                    <a href="{{ $uploadedMeta['url'] }}" target="_blank" rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-[#DDD4C0] bg-[#FAF5EB] text-[#0B2538] text-xs font-bold hover:border-[#8C2518] transition">
                                                        <span>File ({{ $uploadedMeta['ext'] }}): {{ \Illuminate\Support\Str::limit($uploadedMeta['name'], 32) }}</span>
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

