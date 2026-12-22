@php
    $user = auth()->user();
    $steps = [
        1 => 'Skrip',
        2 => 'Medsos',
        3 => 'Desain',
        4 => 'Medfo',
        5 => 'Ajukan BPH',
        6 => 'BPH',
        7 => 'Tayang',
    ];
@endphp

<x-dashboard.layout title="Publikasi Proker" header="Publikasi Proker">
    <div class="space-y-6" x-data="{
        createModalOpen: {{ ($errors->any() && old('title')) || isset($prefillSchedule) ? 'true' : 'false' }},
        scriptModal: null,
        designModal: null,
        submitBphModal: null,
        reviewModal: null,
        publishModal: null,
        previewModal: null,
    }">
        <x-dashboard.page-header
            eyebrow="Publikasi Proker"
            title="Publikasi Proker"
            description="Pantau antrean skrip CO Humas, review Medsos, desain CO PDD, review Medfo, pengajuan Ketupel ke BPH, hingga ACC final BPH Umum dalam satu tempat.">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <x-dashboard.help-button
                        eyebrow="SOP Approval Publikasi"
                        title="Alur 7 Tahap Approval Publikasi"
                        summary="Seluruh pengajuan dan revisi konten wajib melewati tiket ini agar jejak review dan jadwal tayang tercatat rapi."
                        guide-tab="publikasi"
                        :steps="[
                            ['role' => 'CO Humas', 'title' => 'Tahap 1: Buat Tiket & Kirim Skrip', 'detail' => 'BPH Proker atau CO Humas membuat tiket dan menyetor draft skrip/caption. Anggota biasa non-CO tidak mengajukan langsung ke Medsos.'],
                            ['role' => 'Medsos', 'title' => 'Tahap 2: Review Skrip oleh Medsos', 'detail' => 'Tim Medsos memeriksa bahasa, CTA, dan kesesuaian konten lalu klik ACC atau kirim catatan revisi balik ke CO Humas.'],
                            ['role' => 'CO PDD', 'title' => 'Tahap 3: Setor Link Desain', 'detail' => 'Setelah skrip ACC, CO PDD menyetor link Canva, Figma, atau Drive sesuai skrip yang telah disetujui.'],
                            ['role' => 'Medfo', 'title' => 'Tahap 4: Review Visual oleh Medfo', 'detail' => 'Tim Medfo memeriksa kualitas visual dan brand guideline HIMATIF (ACC atau minta revisi desain).'],
                            ['role' => 'Ketupel', 'title' => 'Tahap 5: Pengajuan ke BPH Umum', 'detail' => 'Ketua Pelaksana atau BPH Proker mengajukan konten yang sudah lolos Medfo kepada BPH Umum untuk persetujuan final.'],
                            ['role' => 'BPH Umum', 'title' => 'Tahap 6: ACC Final BPH Umum', 'detail' => 'BPH Umum memberikan ACC final. Status tiket berubah menjadi Siap Tayang.'],
                            ['role' => 'CO / Medsos', 'title' => 'Tahap 7: Tandai Sudah Tayang', 'detail' => 'Setelah konten diunggah sesuai jadwal Timeline Share, tandai tiket Sudah Tayang dan sertakan link unggahan bila ada.'],
                        ]"
                        :tips="[
                            'Sistem mengirim pengingat otomatis 6 jam, 24 jam, dan eskalasi 48 jam bagi tiket yang belum direview (menghormati jam tenang 22.00-07.00 WIB).',
                            'Selaraskan tanggal unggah dengan tab Timeline Share (IG & WA) agar tidak bentrok dengan proker lain.',
                        ]" />
                    @if ($creatableProkers->isNotEmpty())
                        <button type="button" @click="createModalOpen = true" class="dash-btn dash-btn-primary cursor-pointer">
                            + Buat Tiket Publikasi
                        </button>
                    @endif
                </div>
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- Sub-navigation Switcher -->
        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
            <a href="{{ route('dashboard.publications.index') }}"
                class="px-4 py-1.5 rounded-full text-xs font-bold bg-white text-[#0B2538] shadow-xs transition">
                Pengajuan Konten
            </a>
            <a href="{{ route('dashboard.publications.timeline.index') }}"
                class="px-4 py-1.5 rounded-full text-xs font-bold text-[#5F6368] hover:text-[#102332] transition">
                Jadwal Upload (IG &amp; WA)
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('dashboard.publications.index', ['scope' => 'action', 'proker_id' => $prokerId]) }}"
                class="rounded-2xl sm:rounded-3xl p-4 sm:p-5 border transition {{ $scope === 'action' ? 'bg-[#8C2518] text-white border-[#8C2518] shadow-md' : 'bg-white text-[#0B2538] border-[#DDD4C0] hover:border-[#8C2518]/50' }}">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $scope === 'action' ? 'text-[#F9ECEA]' : 'text-[#8C2518]' }}">Perlu Tindakan Saya</div>
                <div class="font-display text-3xl font-extrabold mt-1">{{ $actionRequiredCount }}</div>
            </a>

            <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Dalam Review</div>
                <div class="font-display text-3xl font-extrabold text-[#0B2538] mt-1">{{ $inReviewCount }}</div>
            </div>

            <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Siap Tayang</div>
                <div class="font-display text-3xl font-extrabold text-emerald-700 mt-1">{{ $readyCount }}</div>
            </div>

            <div class="rounded-2xl sm:rounded-3xl bg-[#0B2538] text-white p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#AEBBCB]">Sudah Tayang</div>
                <div class="font-display text-3xl font-extrabold mt-1">{{ $publishedCount }}</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('dashboard.publications.index') }}"
            class="dash-card rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8] self-start">
                <a href="{{ route('dashboard.publications.index', ['scope' => 'all', 'proker_id' => $prokerId, 'status' => $statusFilter]) }}"
                    class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $scope !== 'action' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]' }}">
                    Semua Tiket
                </a>
                <a href="{{ route('dashboard.publications.index', ['scope' => 'action', 'proker_id' => $prokerId, 'status' => $statusFilter]) }}"
                    class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $scope === 'action' ? 'bg-white text-[#8C2518] shadow-xs' : 'text-[#5F6368]' }}">
                    Perlu Tindakan ({{ $actionRequiredCount }})
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="scope" value="{{ $scope }}">
                <select name="proker_id" onchange="this.form.submit()" class="rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-3.5 py-1.5 text-xs font-semibold text-[#102332]">
                    <option value="">Semua Proker</option>
                    @foreach ($prokers as $pk)
                        <option value="{{ $pk->id }}" @selected((int) $prokerId === $pk->id)>{{ $pk->name }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()" class="rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-3.5 py-1.5 text-xs font-semibold text-[#102332]">
                    <option value="">Semua Tahap</option>
                    @foreach (\App\Enums\PublicationTicketStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- Daftar Tiket Publikasi -->
        <div class="space-y-4">
            @forelse ($tickets as $ticket)
                @php
                    $stepNum = $ticket->status->stepNumber();
                    $isRevision = in_array($ticket->status, [\App\Enums\PublicationTicketStatus::RevisionScript, \App\Enums\PublicationTicketStatus::RevisionDesign], true);
                    $scriptPlatform = $ticket->scriptPlatform();
                    $designPlatform = $ticket->designPlatform();
                    $canSubmitScript = $ticket->userCanSubmitScript($user);
                    $canSubmitDesign = $ticket->userCanSubmitDesign($user);
                    $canSubmitToBph = $ticket->userCanSubmitToBph($user);
                    $canReview = $ticket->userCanReviewCurrentStage($user);
                    $canPublish = $ticket->userCanMarkPublished($user);
                    $chronologicalLogs = $ticket->logs->sortBy('id')->values();
                    $latestLog = $chronologicalLogs->last();
                    $commentCount = $chronologicalLogs->where('action', 'comment')->count();
                @endphp

                <div class="dash-card rounded-3xl overflow-hidden"
                    x-data="{
                        showLogs: {{ (int) session('open_discussion') === $ticket->id ? 'true' : 'false' }},
                        replyToId: null,
                        replyToAuthor: '',
                        replyToSnippet: '',
                        setReply(id, author, snippet) {
                            this.replyToId = id;
                            this.replyToAuthor = author;
                            this.replyToSnippet = snippet;
                            this.showLogs = true;
                            this.$nextTick(() => this.$refs.commentInput?.focus());
                        },
                        clearReply() {
                            this.replyToId = null;
                            this.replyToAuthor = '';
                            this.replyToSnippet = '';
                        }
                    }">
                    <div class="p-5 sm:p-6 space-y-4">
                        <!-- Header Tiket -->
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#0B2538] text-white text-[10.5px] font-bold">
                                        {{ $ticket->proker?->name }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#102332] text-[10.5px] font-semibold">
                                        {{ $ticket->content_type }}
                                    </span>
                                    <span class="dash-badge whitespace-nowrap {{ $ticket->status->badgeClass() }}">
                                        {{ $ticket->status->label() }}
                                    </span>
                                </div>
                                <h3 class="font-display text-lg font-bold text-[#0B2538] leading-snug">{{ $ticket->title }}</h3>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#5F6368]">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Giliran: <strong class="text-[#102332]">{{ $ticket->status->waitingActorLabel() }}</strong></span>
                                    </span>
                                    @if ($ticket->target_publish_at)
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>Target: <strong class="text-[#0B2538]">{{ $ticket->target_publish_at->format('d M Y') }}</strong></span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Aksi Sesuai Peran & Tahap -->
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($canSubmitScript)
                                    <button type="button"
                                        @click="scriptModal = {{ \Illuminate\Support\Js::from([
                                            'action' => route('dashboard.publications.submit-script', $ticket),
                                            'title' => $ticket->title,
                                            'script_content' => $ticket->script_content ?? '',
                                            'script_url' => $ticket->script_url ?? '',
                                        ]) }}"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                                        {{ $ticket->status === \App\Enums\PublicationTicketStatus::RevisionScript ? 'Kirim Revisi Skrip' : 'Ajukan ke Medsos' }}
                                    </button>
                                @endif

                                @if ($canSubmitDesign)
                                    <button type="button"
                                        @click="designModal = {{ \Illuminate\Support\Js::from([
                                            'action' => route('dashboard.publications.submit-design', $ticket),
                                            'title' => $ticket->title,
                                            'design_url' => $ticket->design_url ?? '',
                                            'design_note' => $ticket->design_note ?? '',
                                        ]) }}"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                                        {{ $ticket->status === \App\Enums\PublicationTicketStatus::RevisionDesign ? 'Kirim Revisi Desain' : 'Kirim Desain ke Medfo' }}
                                    </button>
                                @endif

                                @if ($canSubmitToBph)
                                    <button type="button"
                                        @click="submitBphModal = {{ \Illuminate\Support\Js::from([
                                            'action' => route('dashboard.publications.submit-bph', $ticket),
                                            'title' => $ticket->title,
                                        ]) }}"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                                        Ajukan ke BPH Umum &rarr;
                                    </button>
                                @endif

                                @if ($canReview)
                                    <button type="button"
                                        @click="reviewModal = {{ \Illuminate\Support\Js::from([
                                            'action' => route('dashboard.publications.review', $ticket),
                                            'title' => $ticket->title,
                                            'stage' => $ticket->status->label(),
                                        ]) }}"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                                        Review (ACC / Revisi)
                                    </button>
                                @endif

                                @if ($canPublish)
                                    <button type="button"
                                        @click="publishModal = {{ \Illuminate\Support\Js::from([
                                            'action' => route('dashboard.publications.publish', $ticket),
                                            'title' => $ticket->title,
                                        ]) }}"
                                        class="dash-btn-sm dash-btn-success cursor-pointer">
                                        Tandai Sudah Tayang
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Stepper Visual 7 Tahap -->
                        <div class="overflow-x-auto pb-1">
                            <div class="flex items-center gap-1.5 min-w-max">
                                @foreach ($steps as $num => $stepLabel)
                                    @php
                                        $isDone = $stepNum > $num || $ticket->status === \App\Enums\PublicationTicketStatus::Published;
                                        $isCurrent = $stepNum === $num && $ticket->status !== \App\Enums\PublicationTicketStatus::Published;
                                    @endphp
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $isDone ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($isCurrent ? ($isRevision ? 'bg-[#F9ECEA] text-[#8C2518] border border-[#8C2518]/30' : 'bg-[#0B2538] text-white') : 'bg-[#FAF5EB] text-[#5F6368] border border-[#F2ECE0]') }}">
                                        <span>{{ $isDone ? '✓' : $num }}</span>
                                        <span>{{ $stepLabel }}</span>
                                    </div>
                                    @if ($num < 7)
                                        <span class="text-[#DDD4C0] text-xs">&rarr;</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <!-- Skrip & Lampiran Desain -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 space-y-2">
                                <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#5F6368]">Skrip &amp; Caption (Humas)</div>
                                @if ($ticket->script_content)
                                    <p class="text-xs text-[#102332] whitespace-pre-line leading-relaxed">{{ \Illuminate\Support\Str::limit($ticket->script_content, 240) }}</p>
                                @elseif (! $scriptPlatform)
                                    <p class="text-xs text-[#5F6368] italic">Belum ada skrip.</p>
                                @endif
                                @if ($scriptPlatform)
                                    @if ($scriptPlatform['embed_url'])
                                        <button type="button"
                                            @click="previewModal = {{ \Illuminate\Support\Js::from(['title' => 'Skrip: ' . $ticket->title, 'label' => $scriptPlatform['label'], 'embed_url' => $scriptPlatform['embed_url'], 'open_url' => $scriptPlatform['url']]) }}"
                                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer {{ $scriptPlatform['badge_class'] }}">
                                            <span>{{ $scriptPlatform['label'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-white/70 text-[10px]">Pratinjau</span>
                                        </button>
                                    @else
                                        <a href="{{ $scriptPlatform['url'] }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold {{ $scriptPlatform['badge_class'] }}">
                                            <span>{{ $scriptPlatform['label'] }} &nearr;</span>
                                        </a>
                                    @endif
                                @endif
                            </div>

                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 space-y-2">
                                <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#5F6368]">Desain / Video (PDD)</div>
                                @if ($designPlatform)
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($designPlatform['embed_url'])
                                            <button type="button"
                                                @click="previewModal = {{ \Illuminate\Support\Js::from(['title' => 'Desain: ' . $ticket->title, 'label' => $designPlatform['label'], 'embed_url' => $designPlatform['embed_url'], 'open_url' => $designPlatform['url']]) }}"
                                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer {{ $designPlatform['badge_class'] }}">
                                                <span>{{ $designPlatform['label'] }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-white/70 text-[10px]">Pratinjau</span>
                                            </button>
                                        @else
                                            <a href="{{ $designPlatform['url'] }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold {{ $designPlatform['badge_class'] }}">
                                                <span>{{ $designPlatform['label'] }} &nearr;</span>
                                            </a>
                                        @endif
                                    </div>
                                    @if ($ticket->design_note)
                                        <p class="text-xs text-[#5F6368]">Catatan PDD: {{ $ticket->design_note }}</p>
                                    @endif
                                @else
                                    <p class="text-xs text-[#5F6368] italic">Menunggu ACC skrip atau unggahan tautan desain PDD.</p>
                                @endif

                                @if ($ticket->published_url)
                                    <div class="pt-1">
                                        <a href="{{ $ticket->published_url }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                                            <span>Lihat Postingan Tayang &nearr;</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Catatan Terakhir & Toggle Riwayat -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#F2ECE0] text-xs">
                            <div class="text-[#5F6368] min-w-0">
                                @if ($latestLog)
                                    <span class="font-bold text-[#102332]">{{ $latestLog->user?->name ?? 'Sistem' }}:</span>
                                    <span>{{ $latestLog->note }}</span>
                                    <span class="text-[11px] opacity-75">({{ $latestLog->created_at?->format('d M H:i') }})</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <button type="button" @click="showLogs = !showLogs"
                                    class="inline-flex items-center gap-1.5 font-bold text-[#0B2538] hover:text-[#8C2518] cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                    </svg>
                                    <span x-text="showLogs ? 'Tutup Diskusi' : 'Diskusi & Riwayat ({{ $chronologicalLogs->count() }})'"></span>
                                    @if ($commentCount > 0)
                                        <span class="px-1.5 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[10px] font-extrabold">{{ $commentCount }}</span>
                                    @endif
                                </button>
                                @if ($user->isAdmin() || $user->isBphUmum() || $user->isBphProker($ticket->proker))
                                    <form action="{{ route('dashboard.publications.destroy', $ticket) }}" method="POST" class="inline"
                                        data-confirm="Hapus tiket publikasi {{ $ticket->title }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="font-bold text-red-600 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Diskusi & Riwayat Review Collapsible -->
                    <div x-show="showLogs" x-cloak class="border-t border-[#DDD4C0]/70 bg-[#FAF8F4] px-5 py-4 space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#5F6368]">Diskusi &amp; Riwayat Review</div>
                            <span class="text-[11px] text-[#5F6368]">Klik <strong>Balas</strong> untuk menanggapi catatan atau komentar tertentu</span>
                        </div>

                        <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                            @foreach ($chronologicalLogs as $log)
                                @php
                                    $isComment = $log->action === 'comment';
                                    $isOwn = (int) $log->user_id === (int) $user->id;
                                    $authorName = $log->user?->name ?? 'Sistem';
                                    $snippet = \Illuminate\Support\Str::limit(trim((string) $log->note), 90);
                                    $actionBadge = match ($log->action) {
                                        'approved' => ['ACC', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                        'revised' => ['Revisi', 'bg-[#F9ECEA] text-[#8C2518] border-[#8C2518]/25'],
                                        'published' => ['Tayang', 'bg-emerald-100 text-emerald-800 border-emerald-300'],
                                        'submitted' => ['Diajukan', 'bg-sky-50 text-sky-700 border-sky-200'],
                                        'created' => ['Dibuat', 'bg-[#F2ECE0] text-[#5F6368] border-[#DDD4C0]'],
                                        default => ['Komentar', 'bg-[#F2ECE0] text-[#0B2538] border-[#DDD4C0]'],
                                    };
                                @endphp

                                <div class="rounded-2xl border p-3 text-xs space-y-1.5 {{ $isComment ? ($isOwn ? 'bg-[#F2ECE0]/70 border-[#DDD4C0]' : 'bg-white border-[#DDD4C0]/80') : 'bg-white/75 border-[#DDD4C0]/60' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-extrabold text-[#0B2538]">{{ $authorName }}</span>
                                            <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $actionBadge[1] }}">{{ $actionBadge[0] }}</span>
                                        </div>
                                        <div class="flex items-center gap-2.5 shrink-0">
                                            <span class="font-mono text-[10.5px] text-[#5F6368]">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                            <button type="button"
                                                @click="setReply({{ $log->id }}, @js($authorName), @js($snippet))"
                                                class="text-[11px] font-bold text-[#0B2538] hover:text-[#8C2518] cursor-pointer">
                                                Balas
                                            </button>
                                        </div>
                                    </div>

                                    @if ($log->parent)
                                        <div class="rounded-xl bg-[#FAF5EB] border-l-3 border-[#8C2518] px-3 py-1.5 text-[11px] text-[#5F6368]">
                                            <span class="font-bold text-[#0B2538]">Membalas {{ $log->parent->user?->name ?? 'Sistem' }}:</span>
                                            <span>"{{ \Illuminate\Support\Str::limit(trim((string) $log->parent->note), 110) }}"</span>
                                        </div>
                                    @endif

                                    <p class="text-[#102332] whitespace-pre-line leading-relaxed">{{ $log->note }}</p>
                                </div>
                            @endforeach
                        </div>

                        <!-- Form Kirim Komentar / Balasan -->
                        <form action="{{ route('dashboard.publications.comment', $ticket) }}" method="POST" class="pt-2 border-t border-[#DDD4C0]/70 space-y-2">
                            @csrf
                            <input type="hidden" name="parent_id" :value="replyToId ?? ''">

                            <div x-show="replyToId !== null" x-cloak
                                class="flex items-start justify-between gap-2 rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3 py-2 text-[11px] text-[#8C2518]">
                                <div class="min-w-0">
                                    <span class="font-bold">Membalas <span x-text="replyToAuthor"></span>:</span>
                                    <span class="italic" x-text="'&quot;' + replyToSnippet + '&quot;'"></span>
                                </div>
                                <button type="button" @click="clearReply()" class="font-extrabold hover:underline shrink-0 cursor-pointer">Batal</button>
                            </div>

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2">
                                <textarea x-ref="commentInput" name="note" rows="2" required maxlength="1500"
                                    @keydown.ctrl.enter="$el.closest('form').submit()"
                                    @keydown.meta.enter="$el.closest('form').submit()"
                                    placeholder="Tulis komentar, pertanyaan, atau tanggapan revisi di sini..."
                                    class="dash-input flex-1 !bg-white !py-2 !px-3.5 text-xs"></textarea>
                                <button type="submit" class="dash-btn-sm dash-btn-primary shrink-0 !py-2.5 !px-4 cursor-pointer"
                                    x-text="replyToId !== null ? 'Kirim Balasan' : 'Kirim Komentar'">
                                    Kirim Komentar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="dash-card rounded-3xl p-10 text-center space-y-3">
                    <p class="text-sm font-semibold text-[#5F6368]">
                        {{ $scope === 'action' ? 'Tidak ada tiket publikasi yang menunggu tindakan Anda saat ini.' : 'Belum ada tiket publikasi pada filter ini.' }}
                    </p>
                    @if ($creatableProkers->isNotEmpty())
                        <button type="button" @click="createModalOpen = true" class="dash-btn-sm dash-btn-primary cursor-pointer">
                            + Buat Tiket Publikasi Pertama
                        </button>
                    @endif
                </div>
            @endforelse
        </div>

        <!-- Bottom Sheet / Modal: Buat Tiket Publikasi Baru -->
        <div x-show="createModalOpen" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="createModalOpen = false" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] max-h-[90vh] overflow-y-auto space-y-4">
                <div class="flex justify-center sm:hidden -mt-1">
                    <span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Tahap 1 — Skrip Humas</div>
                        <h3 class="font-display text-xl font-bold text-[#102332] mt-0.5">Buat Tiket Publikasi</h3>
                    </div>
                    <button type="button" @click="createModalOpen = false" class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#102332] font-bold cursor-pointer">✕</button>
                </div>

                <form action="{{ route('dashboard.publications.store') }}" method="POST" class="space-y-3.5">
                    @csrf
                    @if (isset($prefillSchedule) && $prefillSchedule)
                        <input type="hidden" name="schedule_id" value="{{ $prefillSchedule->id }}">
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                            Terhubung ke jadwal Timeline Share: <strong>{{ $prefillSchedule->notes }}</strong> ({{ $prefillSchedule->channelLabel() }} - {{ $prefillSchedule->publish_date?->format('d M Y') }}).
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Program Kerja *</label>
                            <select name="proker_id" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                                @foreach ($creatableProkers as $pk)
                                    <option value="{{ $pk->id }}" @selected((int) ($prefillSchedule?->proker_id ?: ($prokerId ?: old('proker_id'))) === $pk->id)>{{ $pk->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Jenis Konten *</label>
                            <select name="content_type" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\PublicationTicket::CONTENT_TYPES as $ct)
                                    <option value="{{ $ct }}" @selected(old('content_type') === $ct)>{{ $ct }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Judul Konten *</label>
                            <input type="text" name="title" value="{{ old('title', $prefillSchedule?->notes) }}" required placeholder="Mis. Pamflet Open Registration Pemilu"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Target Tayang</label>
                            <input type="date" name="target_publish_at" value="{{ old('target_publish_at', $prefillSchedule?->publish_date?->format('Y-m-d')) }}"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Skrip / Caption</label>
                        <textarea name="script_content" rows="4" placeholder="Tulis draft caption / poin teks poster..."
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">{{ old('script_content') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautan Google Docs Skrip (Opsional)</label>
                        <input type="url" name="script_url" value="{{ old('script_url') }}" placeholder="https://docs.google.com/document/d/..."
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="submit" name="submit_now" value="0" class="dash-btn-sm dash-btn-secondary cursor-pointer">Simpan Draft</button>
                        <button type="submit" name="submit_now" value="1" class="dash-btn-sm dash-btn-primary cursor-pointer">Langsung Ajukan ke Medsos</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Sheet / Modal: Kirim / Revisi Skrip -->
        <div x-show="scriptModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="scriptModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Ajukan Skrip ke Medsos</div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="scriptModal?.title"></h3>
                    </div>
                    <button type="button" @click="scriptModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="scriptModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Teks Skrip / Caption</label>
                        <textarea name="script_content" rows="4" :value="scriptModal?.script_content || ''" class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautan Google Docs (Opsional)</label>
                        <input type="url" name="script_url" :value="scriptModal?.script_url || ''" placeholder="https://docs.google.com/document/d/..."
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan Pengajuan (Opsional)</label>
                        <input type="text" name="note" placeholder="Mis. Sudah disesuaikan dengan masukan Medsos" class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="scriptModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Kirim ke Medsos</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Sheet / Modal: Kirim Desain PDD -->
        <div x-show="designModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="designModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Kirim Desain PDD ke Medfo</div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="designModal?.title"></h3>
                    </div>
                    <button type="button" @click="designModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="designModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautan Desain / Video (Canva / Figma / Google Drive) *</label>
                        <input type="url" name="design_url" required :value="designModal?.design_url || ''" placeholder="https://www.canva.com/... atau https://drive.google.com/..."
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan untuk Medfo (Opsional)</label>
                        <textarea name="design_note" rows="2" :value="designModal?.design_note || ''" placeholder="Mis. Sudah pakai font & palet HIMATIF"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="designModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Kirim ke Medfo</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Sheet / Modal: Ajukan ke BPH Umum (Ketua Pelaksana) -->
        <div x-show="submitBphModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="submitBphModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Pengajuan Ketua Pelaksana ke BPH Umum</div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="submitBphModal?.title"></h3>
                    </div>
                    <button type="button" @click="submitBphModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="submitBphModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    <p class="text-xs text-[#5F6368] leading-relaxed">Desain sudah lolos review Medfo. Ajukan ke BPH Umum untuk mendapatkan ACC final sebelum dipublikasikan.</p>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan Pengajuan untuk BPH Umum (Opsional)</label>
                        <textarea name="note" rows="2" placeholder="Mis. Mohon ACC final untuk tayang besok pukul 19.00 WIB"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="submitBphModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Ajukan ke BPH Umum &rarr;</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Sheet / Modal: Review ACC / Revisi -->
        <div x-show="reviewModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="reviewModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]" x-text="reviewModal?.stage"></div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="reviewModal?.title"></h3>
                    </div>
                    <button type="button" @click="reviewModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="reviewModal?.action" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan Review (Wajib jika meminta revisi)</label>
                        <textarea name="note" rows="3" placeholder="Tulis masukan revisi atau catatan persetujuan..."
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="reviewModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" name="decision" value="revise" class="dash-btn-sm dash-btn-danger cursor-pointer">Minta Revisi</button>
                        <button type="submit" name="decision" value="approve" class="dash-btn-sm dash-btn-success cursor-pointer">ACC &amp; Lanjutkan &rarr;</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Sheet / Modal: Tandai Sudah Tayang -->
        <div x-show="publishModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="publishModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-emerald-700">Publikasi Selesai</div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="publishModal?.title"></h3>
                    </div>
                    <button type="button" @click="publishModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="publishModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Link Postingan IG / TikTok / Website (Opsional)</label>
                        <input type="url" name="published_url" placeholder="https://www.instagram.com/p/..."
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan (Opsional)</label>
                        <input type="text" name="note" placeholder="Sudah tayang di IG @himatifunej" class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="publishModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-success cursor-pointer">Tandai Sudah Tayang</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Pratinjau Dokumen -->
        <div x-show="previewModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-center justify-center bg-[#0B2538]/75 backdrop-blur-[3px] p-3 sm:p-6">
            <div @click.away="previewModal = null" class="bg-white rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-5xl w-full h-[85vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-[#F2ECE0] flex items-center justify-between gap-3 bg-[#FAF8F4]">
                    <div class="min-w-0">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]" x-text="previewModal?.label"></div>
                        <h3 class="font-display text-base font-bold text-[#0B2538] truncate" x-text="previewModal?.title"></h3>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a :href="previewModal?.open_url" target="_blank" rel="noopener noreferrer" class="dash-btn-sm dash-btn-primary">Buka Tab Baru &nearr;</a>
                        <button type="button" @click="previewModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                    </div>
                </div>
                <div class="flex-1 bg-slate-100">
                    <template x-if="previewModal">
                        <iframe :src="previewModal.embed_url" class="w-full h-full border-0 bg-white" allowfullscreen></iframe>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-dashboard.layout>
