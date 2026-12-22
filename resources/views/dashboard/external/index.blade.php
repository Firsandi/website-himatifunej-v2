<x-dashboard.layout title="Beranda Panitia Eksternal" header="Beranda">
    @php
        $firstAssignment = $assignments->first();
        $nextMeeting = $upcomingMeetings->first();
    @endphp

    <div x-data="{
        submitModalOpen: false,
        modalAction: '',
        modalTitle: '',
        modalMeta: '',
        modalUrl: '',
        modalNote: '',
        detectedLabel: '',
        busyCertId: null,
        async downloadCertPng(payload) {
            if (!window.HimatifCert) return;
            this.busyCertId = payload.id + '-png';
            try {
                await window.HimatifCert.downloadCertificatePng(payload);
            } finally {
                this.busyCertId = null;
            }
        },
        async downloadCertPdf(payload) {
            if (!window.HimatifCert) return;
            this.busyCertId = payload.id + '-pdf';
            try {
                await window.HimatifCert.downloadCertificatePdf(payload);
            } finally {
                this.busyCertId = null;
            }
        },
        openSubmit(payload) {
            this.modalAction = payload.action;
            this.modalTitle = payload.title;
            this.modalMeta = payload.meta;
            this.modalUrl = payload.url || '';
            this.modalNote = payload.note || '';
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

        {{-- Hero Banner --}}
        <section class="rounded-[24px] bg-[#0B2538] text-white p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 shadow-[0_18px_40px_-26px_rgba(16,35,50,0.45)]">
            <div class="space-y-3 max-w-2xl">
                <div class="inline-flex flex-wrap items-center gap-2 px-3.5 py-1 rounded-full bg-[#1C3F59] text-[#E6DEC8] font-mono text-[11px] font-bold uppercase tracking-wider">
                    <span>Panitia Eksternal</span>
                    @if ($firstAssignment)
                        <span>—</span>
                        <span>{{ $firstAssignment->proker?->name }}</span>
                        <span>—</span>
                        <span>{{ $firstAssignment->prokerDivision?->name }}</span>
                    @endif
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">
                    Halo, {{ $user->name }}
                </h1>
                <p class="text-sm text-[#C9D6E2] leading-relaxed">
                    Berikut ringkasan tugas dan jadwal rapat program kerja yang Anda ikuti. Akses portal tetap aktif selama proker berlangsung.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0 self-start lg:self-center">
                <x-dashboard.help-button
                    eyebrow="Panduan Panitia Eksternal"
                    title="Cara Menggunakan Portal Panitia"
                    summary="Portal ini khusus menampilkan tugas dan jadwal rapat proker aktif yang Anda ikuti."
                    label="Cara Pakai Portal"
                    variant="dark"
                    :steps="[
                        ['role' => 'Panitia', 'title' => 'Cek Daftar Jobdesk Divisi Anda', 'detail' => 'Buka menu Proker Saya atau klik Lihat Jobdesk Saya untuk melihat seluruh tugas divisi beserta batas waktu (deadline).'],
                        ['role' => 'Panitia', 'title' => 'Kumpulkan Tautan atau File Tugas', 'detail' => 'Klik tombol Kumpulkan, tempel link Google Docs/Drive/Canva atau unggah file lampiran privat, lalu simpan catatan bila perlu.'],
                        ['role' => 'CO / Panitia', 'title' => 'Pantau Revisi & Unduh E-Sertifikat', 'detail' => 'Jika muncul label Perlu Revisi CO, perbaiki sesuai catatan lalu kumpulkan ulang. Setelah terbit, E-Sertifikat dapat diunduh langsung (PNG/PDF) di beranda ini.'],
                    ]"
                    :tips="[
                        'Lampiran tugas Anda bersifat privat dan hanya dapat dibuka oleh panitia berwenang pada divisi Anda.',
                        'Akses portal otomatis berakhir ketika seluruh proker yang Anda ikuti sudah dinonaktifkan.',
                    ]" />
                @if ($firstAssignment)
                    <a href="{{ $assignments->count() === 1 ? route('dashboard.external.prokers.show', $firstAssignment->proker_id) : route('dashboard.external.prokers.index') }}"
                        class="dash-btn dash-btn-primary">
                        <span>Lihat Jobdesk Saya</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                @endif
            </div>
        </section>

        {{-- Maksimal 3 KPI Inti --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
            <div class="rounded-[20px] bg-white border border-[#DDD4C0] p-5 space-y-2 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#5F6368]">Proker Aktif</p>
                <div class="flex items-baseline gap-3">
                    <span class="font-display text-3xl font-bold text-[#0B2538]">{{ $assignments->count() }}</span>
                    <span class="text-xs text-[#5F6368] truncate">
                        {{ $firstAssignment ? $firstAssignment->proker?->name . ' — ' . $firstAssignment->prokerDivision?->name : 'Belum ada penugasan' }}
                    </span>
                </div>
            </div>

            <div class="rounded-[20px] bg-[#8C2518] text-white p-5 space-y-2 shadow-[0_12px_28px_-16px_rgba(140,37,24,0.6)]">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#F3D8D4]">Tugas Belum Selesai</p>
                <div class="flex items-baseline gap-3">
                    <span class="font-display text-3xl font-bold">{{ $activeJobdeskCount }}</span>
                    <span class="text-xs text-[#F3D8D4]">dari {{ $totalJobdeskCount }} jobdesk divisi</span>
                </div>
            </div>

            <div class="rounded-[20px] bg-white border border-[#DDD4C0] p-5 space-y-2 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#5F6368]">Rapat Terdekat</p>
                @if ($nextMeeting)
                    <div>
                        <p class="font-display text-2xl font-bold text-[#0B2538] leading-tight">
                            {{ $nextMeeting->scheduled_at->translatedFormat('D, d M') }}
                        </p>
                        <p class="text-xs text-[#5F6368] mt-1">
                            {{ $nextMeeting->scheduled_at->format('H.i') }} WIB — {{ $nextMeeting->location_type === 'online' ? 'Online' : 'Offline' }}
                        </p>
                    </div>
                @else
                    <div>
                        <p class="font-display text-2xl font-bold text-[#0B2538] leading-tight">Belum Ada</p>
                        <p class="text-xs text-[#5F6368] mt-1">Tidak ada rapat terjadwal</p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Tugas Mendesak & Jadwal Rapat --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Daftar Tugas --}}
            <div class="lg:col-span-7 rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-4 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <div class="space-y-1">
                    <h2 class="font-display text-lg font-bold text-[#0B2538]">Tugas Mendesak Anda</h2>
                    <p class="text-xs text-[#5F6368]">
                        Fokus menyelesaikan tugas divisi yang masih berjalan sebelum batas waktu.
                    </p>
                </div>

                <div class="space-y-3">
                    @forelse ($urgentJobdesks as $job)
                        @php
                            $isDone = $job->status === \App\Enums\JobdeskStatus::Done;
                            $isInProgress = $job->status === \App\Enums\JobdeskStatus::InProgress;
                            $needsRevision = $isInProgress && str_starts_with(trim((string) $job->submission_note), '[Revisi CO]:');
                            $platform = $job->submissionPlatform();
                            $metaParts = array_filter([
                                filled($job->section) ? $job->section : null,
                                $job->deadline_at ? 'Deadline ' . $job->deadline_at->translatedFormat('d M Y') : 'Tanpa deadline',
                            ]);
                            $metaText = implode(' — ', $metaParts);
                            $submitUrl = route('dashboard.external.prokers.jobdesks.submit', [$job->proker_id, $job->id]);
                        @endphp
                        <div class="rounded-2xl border border-[#DDD4C0] {{ $isDone ? 'bg-white' : 'bg-[#FAF5EB]' }} p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <p class="text-sm font-semibold text-[#102332] truncate">{{ $job->title }}</p>
                                <p class="text-xs text-[#5F6368]">
                                    @if ($isDone && $platform)
                                        Dikumpulkan via {{ $platform['label'] }}
                                        @if ($job->submitted_at)
                                            — {{ $job->submitted_at->translatedFormat('d M Y') }}
                                        @endif
                                    @else
                                        {{ $job->proker?->name }} — {{ $metaText }}
                                    @endif
                                </p>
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
                                        'meta' => ($job->proker?->name ?? '') . ' — ' . $metaText,
                                        'url' => $job->submission_url,
                                        'note' => $job->submission_note,
                                    ]))"
                                    class="dash-btn-sm {{ $isDone ? 'dash-btn-soft' : ($isInProgress ? 'dash-btn-primary' : 'dash-btn-outline') }}">
                                    {{ $isDone ? 'Lihat' : 'Kumpulkan' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#DDD4C0] bg-[#FAF5EB] p-6 text-center text-sm text-[#5F6368]">
                            Belum ada tugas jobdesk yang ditambahkan untuk divisi Anda.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Jadwal Rapat Proker --}}
            <div class="lg:col-span-5 rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-4 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <div class="space-y-1">
                    <h2 class="font-display text-lg font-bold text-[#0B2538]">Jadwal Rapat Proker</h2>
                    <p class="text-xs text-[#5F6368]">Khusus rapat program kerja yang Anda ikuti.</p>
                </div>

                <div class="space-y-3">
                    @forelse ($upcomingMeetings as $meeting)
                        <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-4 space-y-3">
                            <div class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#1D4ED8] font-mono text-[10px] font-bold uppercase tracking-wider">
                                {{ $meeting->location_type === 'online' ? 'Online' : 'Offline' }} — {{ $meeting->proker?->name }}
                            </div>
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-[#0B2538]">{{ $meeting->title }}</p>
                                <p class="text-xs text-[#5F6368]">
                                    {{ $meeting->scheduled_at->translatedFormat('l, d M Y') }} | {{ $meeting->scheduled_at->format('H.i') }} WIB
                                    @if ($meeting->location)
                                        — {{ $meeting->location }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($meeting->meeting_url)
                                    <a href="{{ $meeting->meeting_url }}" target="_blank" rel="noopener noreferrer"
                                        class="dash-btn-sm dash-btn-secondary">
                                        Buka Link Rapat
                                    </a>
                                @endif
                                @if ($meeting->notulensi_url)
                                    <a href="{{ $meeting->notulensi_url }}" target="_blank" rel="noopener noreferrer"
                                        class="dash-btn-sm dash-btn-outline">
                                        Notulensi
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#DDD4C0] bg-[#FAF5EB] p-5 text-sm text-[#5F6368]">
                            Belum ada jadwal rapat proker mendatang.
                        </div>
                    @endforelse

                    @foreach ($pastMeetings as $past)
                        <div class="rounded-2xl border border-[#DDD4C0] bg-white p-4 space-y-1.5">
                            <p class="text-sm font-semibold text-[#102332]">{{ $past->title }}</p>
                            <p class="text-xs text-[#5F6368]">{{ $past->scheduled_at->translatedFormat('d M Y') }} — Selesai</p>
                            @if ($past->notulensi_url)
                                <a href="{{ $past->notulensi_url }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-[#8C2518] hover:underline pt-1">
                                    <span>Baca Notulensi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- E-Sertifikat Saya --}}
        @if ($myCertificates->isNotEmpty())
            <section class="rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-4 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="space-y-0.5">
                        <h2 class="font-display text-lg font-bold text-[#0B2538]">E-Sertifikat Saya</h2>
                        <p class="text-xs text-[#5F6368]">Sertifikat kepanitiaan atau kegiatan HIMATIF yang sudah diterbitkan untuk akun Anda.</p>
                    </div>
                    <a href="{{ route('frontpage.certificates.index', ['q' => $user->nim ?: $user->name]) }}" target="_blank" rel="noopener noreferrer"
                        class="dash-btn-sm dash-btn-outline">
                        Buka Portal Sertifikat &nearr;
                    </a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($myCertificates as $cert)
                        @php $certPayload = $cert->renderPayload(); @endphp
                        <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="dash-badge dash-badge-info">{{ $cert->category }}</span>
                                    @if ($cert->recipient_role)
                                        <span class="text-[11px] font-semibold text-[#8C2518]">{{ $cert->recipient_role }}</span>
                                    @endif
                                </div>
                                <p class="text-sm font-bold text-[#0B2538] truncate">{{ $cert->title }}</p>
                                @if ($cert->certificate_number)
                                    <p class="text-[11px] font-mono text-[#5F6368]">No. {{ $cert->certificate_number }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($cert->usesTemplate())
                                    <button type="button" @click="downloadCertPng(@js($certPayload))"
                                        :disabled="busyCertId === '{{ $cert->id }}-png'"
                                        class="dash-btn-sm dash-btn-secondary disabled:opacity-60">
                                        <span x-text="busyCertId === '{{ $cert->id }}-png' ? 'Menyiapkan...' : 'Unduh PNG'"></span>
                                    </button>
                                    <button type="button" @click="downloadCertPdf(@js($certPayload))"
                                        :disabled="busyCertId === '{{ $cert->id }}-pdf'"
                                        class="dash-btn-sm dash-btn-primary disabled:opacity-60">
                                        <span x-text="busyCertId === '{{ $cert->id }}-pdf' ? 'Menyiapkan...' : 'Unduh PDF'"></span>
                                    </button>
                                @elseif ($cert->fileUrl())
                                    <a href="{{ $cert->fileUrl() }}" download class="dash-btn-sm dash-btn-primary">Unduh</a>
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
                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Pengumpulan Tugas</p>
                    <h3 class="font-display text-xl font-bold text-[#0B2538]" x-text="modalTitle"></h3>
                    <p class="text-xs text-[#5F6368]" x-text="modalMeta"></p>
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
                        <p class="mt-1 text-[11px] text-[#5F6368]">Format: PDF, PNG, JPG, WebP, DOCX, XLSX, PPTX, atau ZIP.</p>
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
