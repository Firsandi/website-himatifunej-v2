<x-dashboard.layout :title="$proker->name" :header="$proker->name">
    <div x-data="{
        statusFilter: 'all',
        submitModalOpen: false,
        modalAction: '',
        modalTitle: '',
        modalMeta: '',
        modalUrl: '',
        modalNote: '',
        modalFileName: '',
        detectedLabel: '',
        openSubmit(payload) {
            this.modalAction = payload.action;
            this.modalTitle = payload.title;
            this.modalMeta = payload.meta;
            this.modalUrl = payload.url || '';
            this.modalNote = payload.note || '';
            this.modalFileName = payload.fileName || '';
            this.detectPlatform();
            this.submitModalOpen = true;
        },
        detectPlatform() {
            const url = (this.modalUrl || '').toLowerCase().trim();
            if (!url) { this.detectedLabel = ''; return; }
            if (url.includes('docs.google.com/document')) this.detectedLabel = 'Google Docs';
            else if (url.includes('docs.google.com/spreadsheets')) this.detectedLabel = 'Google Sheets';
            else if (url.includes('docs.google.com/presentation')) this.detectedLabel = 'Google Slides';
            else if (url.includes('drive.google.com')) this.detectedLabel = 'Google Drive';
            else if (url.includes('canva.com')) this.detectedLabel = 'Desain Canva';
            else if (url.includes('figma.com')) this.detectedLabel = 'Desain Figma';
            else if (url.includes('notion.so') || url.includes('notion.site')) this.detectedLabel = 'Dokumen Notion';
            else if (url.includes('github.com')) this.detectedLabel = 'Repositori GitHub';
            else if (url.startsWith('http://') || url.startsWith('https://')) this.detectedLabel = 'Tautan Eksternal';
            else this.detectedLabel = '';
        }
    }" class="space-y-6">

        {{-- Breadcrumb & Header Card --}}
        <div class="space-y-4">
            <a href="{{ route('dashboard.external.prokers.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5F6368] hover:text-[#0B2538]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Proker Saya</span>
            </a>

            <section class="rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-4 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="space-y-1">
                        <h1 class="font-display text-2xl font-bold text-[#0B2538]">{{ $proker->name }}</h1>
                        <p class="text-xs sm:text-sm text-[#5F6368]">
                            Peran: Anggota {{ $membership->prokerDivision?->name }} (Panitia Eksternal) | Progres Divisi: {{ $doneCount }} dari {{ $totalCount }} Jobdesk ({{ $progressPercent }}%)
                        </p>
                    </div>
                    <span class="dash-badge dash-badge-success self-start">Proker Aktif</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-[#E6DEC8] overflow-hidden">
                    <div class="h-full rounded-full bg-[#8C2518] transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
                </div>
            </section>
        </div>

        {{-- Filter Tabs --}}
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="statusFilter = 'all'"
                :class="statusFilter === 'all' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#102332] border-[#DDD4C0] hover:bg-[#F2ECE0]'"
                class="px-4 py-2 rounded-full text-xs font-semibold border transition cursor-pointer">
                Semua ({{ $totalCount }})
            </button>
            <button type="button" @click="statusFilter = 'open'"
                :class="statusFilter === 'open' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#102332] border-[#DDD4C0] hover:bg-[#F2ECE0]'"
                class="px-4 py-2 rounded-full text-xs font-semibold border transition cursor-pointer">
                Belum / Berjalan ({{ $openCount }})
            </button>
            <button type="button" @click="statusFilter = 'done'"
                :class="statusFilter === 'done' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#102332] border-[#DDD4C0] hover:bg-[#F2ECE0]'"
                class="px-4 py-2 rounded-full text-xs font-semibold border transition cursor-pointer">
                Selesai ({{ $doneCount }})
            </button>
        </div>

        {{-- Daftar Jobdesk per Tahap --}}
        <section class="rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-6 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
            @forelse ($groupedJobdesks as $sectionName => $items)
                @php
                    $secDone = $items->where('status', \App\Enums\JobdeskStatus::Done)->count();
                    $secTotal = $items->count();
                @endphp
                <div class="space-y-3">
                    <h2 class="font-mono text-[11px] font-bold uppercase tracking-[0.12em] {{ $secDone === $secTotal ? 'text-[#5F6368]' : 'text-[#8C2518]' }}">
                        {{ $sectionName }} — ({{ $secDone }}/{{ $secTotal }} Selesai)
                    </h2>

                    <div class="space-y-3">
                        @foreach ($items as $job)
                            @php
                                $isDone = $job->status === \App\Enums\JobdeskStatus::Done;
                                $isInProgress = $job->status === \App\Enums\JobdeskStatus::InProgress;
                                $needsRevision = $isInProgress && str_starts_with(trim((string) $job->submission_note), '[Revisi CO]:');
                                $platform = $job->submissionPlatform();
                                $fileMeta = $job->uploadedFileMeta();
                                $deadlineLabel = $job->deadline_at ? 'Deadline: ' . $job->deadline_at->translatedFormat('d M Y') : 'Tanpa deadline';
                                $submitUrl = route('dashboard.external.prokers.jobdesks.submit', [$proker->id, $job->id]);
                            @endphp
                            <div x-show="statusFilter === 'all' || (statusFilter === 'done' && @js($isDone)) || (statusFilter === 'open' && !@js($isDone))"
                                class="rounded-2xl border border-[#DDD4C0] {{ $isDone ? 'bg-white' : 'bg-[#FAF5EB]' }} p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="min-w-0 space-y-1.5">
                                    <p class="text-sm font-semibold text-[#102332]">{{ $job->title }}</p>
                                    @if (filled($job->description))
                                        <p class="text-xs text-[#5F6368] leading-relaxed">{{ $job->description }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#5F6368]">
                                        <span>{{ $deadlineLabel }}</span>
                                        @if ($platform)
                                            <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $platform['badge_class'] }}">
                                                {{ $platform['label'] }}
                                            </a>
                                        @endif
                                        @if ($fileMeta)
                                            <a href="{{ $fileMeta['url'] }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-[#DDD4C0] bg-[#F2ECE0] text-[#0B2538] text-[11px] font-semibold">
                                                File: {{ $fileMeta['name'] }}
                                            </a>
                                        @endif
                                    </div>
                                    @if (filled($job->submission_note))
                                        <p class="text-xs text-[#5F6368] italic">Catatan: {{ $job->submission_note }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($needsRevision)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#F9ECEA] text-[#8C2518] border border-[#8C2518]/30">
                                            Perlu Revisi CO
                                        </span>
                                    @else
                                        <span class="dash-badge {{ $isDone ? 'dash-badge-success' : ($isInProgress ? 'dash-badge-warning' : 'dash-badge-neutral') }}">
                                            {{ $job->status->label() }}
                                        </span>
                                    @endif
                                    <button type="button"
                                        @click="openSubmit(@js([
                                            'action' => $submitUrl,
                                            'title' => $job->title,
                                            'meta' => ($membership->prokerDivision?->name ?? '') . ' — ' . $sectionName,
                                            'url' => $job->submission_url,
                                            'note' => $job->submission_note,
                                            'fileName' => $fileMeta['name'] ?? '',
                                        ]))"
                                        class="dash-btn-sm {{ $isDone ? 'dash-btn-soft' : ($isInProgress ? 'dash-btn-primary' : 'dash-btn-outline') }}">
                                        {{ $isDone ? 'Ubah Link' : 'Kumpulkan' }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-[#DDD4C0] bg-[#FAF5EB] p-8 text-center text-sm text-[#5F6368]">
                    Belum ada daftar jobdesk untuk divisi {{ $membership->prokerDivision?->name }}.
                </div>
            @endforelse
        </section>

        {{-- Jadwal Rapat Proker Terkait --}}
        @if ($meetings->isNotEmpty())
            <section class="rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-4 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <h2 class="font-display text-lg font-bold text-[#0B2538]">Jadwal Rapat {{ $proker->name }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($meetings as $meeting)
                        <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-4 space-y-2.5">
                            <p class="text-sm font-bold text-[#0B2538]">{{ $meeting->title }}</p>
                            <p class="text-xs text-[#5F6368]">
                                {{ $meeting->scheduled_at->translatedFormat('l, d M Y') }} | {{ $meeting->scheduled_at->format('H.i') }} WIB
                                @if ($meeting->location)
                                    — {{ $meeting->location }}
                                @endif
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @if ($meeting->meeting_url)
                                    <a href="{{ $meeting->meeting_url }}" target="_blank" rel="noopener noreferrer" class="dash-btn-sm dash-btn-secondary">
                                        Buka Link Rapat
                                    </a>
                                @endif
                                @if ($meeting->notulensi_url)
                                    <a href="{{ $meeting->notulensi_url }}" target="_blank" rel="noopener noreferrer" class="dash-btn-sm dash-btn-outline">
                                        Notulensi
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Modal Kumpulkan Tugas --}}
        <div x-show="submitModalOpen" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0B2538]/60 backdrop-blur-xs"
            @keydown.escape.window="submitModalOpen = false">
            <div @click.away="submitModalOpen = false"
                class="w-full max-w-lg rounded-[28px] bg-white border border-[#DDD4C0] shadow-2xl p-6 sm:p-7 space-y-5">
                <div class="space-y-1 pb-4 border-b border-[#DDD4C0]">
                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.14em] text-[#8C2518]" x-text="modalMeta"></p>
                    <h3 class="font-display text-xl font-bold text-[#0B2538]">Kumpulkan Tugas Jobdesk</h3>
                    <p class="text-xs text-[#5F6368]" x-text="modalTitle"></p>
                </div>

                <form :action="modalAction" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="dash-label">Tautan Dokumen (Google Drive / Docs / Canva / Figma)</label>
                        <input type="url" name="submission_url" x-model="modalUrl" @input="detectPlatform()"
                            placeholder="https://canva.com/design/... atau https://drive.google.com/..."
                            class="dash-input font-mono text-xs">
                        <template x-if="detectedLabel">
                            <span class="mt-2 inline-flex items-center px-3 py-1 rounded-full bg-[#F5F3FF] border border-[#DDD6FE] text-[#6D28D9] text-[11px] font-semibold"
                                x-text="'Terdeteksi otomatis: ' + detectedLabel"></span>
                        </template>
                    </div>

                    <div>
                        <label class="dash-label">Atau Upload File Langsung (Opsional, Maks 10 MB)</label>
                        <input type="file" name="submission_file"
                            class="block w-full text-xs text-[#5F6368] rounded-2xl border border-dashed border-[#C9BCA2] bg-[#FAF5EB] p-3 file:mr-3 file:rounded-full file:border-0 file:bg-[#0B2538] file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-white cursor-pointer">
                        <template x-if="modalFileName">
                            <div class="mt-2 flex items-center justify-between gap-2 text-xs text-[#5F6368]">
                                <span x-text="'File saat ini: ' + modalFileName"></span>
                                <label class="inline-flex items-center gap-1.5 text-[#8C2518] font-semibold cursor-pointer">
                                    <input type="checkbox" name="remove_file" value="1" class="rounded">
                                    <span>Hapus file</span>
                                </label>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="dash-label">Catatan Progress (Opsional)</label>
                        <textarea name="submission_note" rows="3" x-model="modalNote"
                            placeholder="Tambahkan catatan singkat untuk CO Divisi..."
                            class="dash-input"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" @click="submitModalOpen = false" class="dash-btn dash-btn-soft">
                            Batal
                        </button>
                        <button type="submit" class="dash-btn dash-btn-primary">
                            Simpan &amp; Kumpulkan Tugas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-dashboard.layout>
