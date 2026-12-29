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
        rollbackModal: null,
        publishModal: null,
        previewModal: null,
    }">
        <x-dashboard.page-header
            eyebrow="Alur 7 Tahap"
            title="Approval Publikasi"
            description="Pantau antrean skrip Humas, review Medsos, desain PDD, review Medfo, pengajuan Ketupel, feedback BPH Umum, hingga ACC final BPH Inti.">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <x-dashboard.help-button
                        eyebrow="SOP Approval Publikasi"
                        title="Alur 7 Tahap Publikasi"
                        summary="Ringkasan urutan review konten proker dari skrip hingga tayang."
                        guide-tab="publikasi"
                        :steps="[
                            ['icon' => 'doc', 'role' => 'CO Humas', 'title' => 'Buat Tiket & Setor Skrip', 'detail' => 'BPH Proker atau CO Humas membuat tiket dan menyetor draft skrip/caption.'],
                            ['icon' => 'eye', 'role' => 'Medsos', 'title' => 'Review Skrip', 'detail' => 'Tim Medsos mengecek bahasa & CTA lalu klik ACC atau kirim revisi.'],
                            ['icon' => 'spark', 'role' => 'CO PDD', 'title' => 'Setor Link Desain', 'detail' => 'CO PDD menyetor link Canva, Figma, atau Drive sesuai skrip ACC.'],
                            ['icon' => 'eye', 'role' => 'Medfo', 'title' => 'Review Visual', 'detail' => 'Tim Medfo mengecek kualitas visual dan standar brand HIMATIF.'],
                            ['icon' => 'send', 'role' => 'Ketupel', 'title' => 'Ajukan ke BPH', 'detail' => 'Ketupel atau BPH Proker mengajukan konten lolos Medfo untuk konsultasi BPH Umum & ACC BPH Inti.'],
                            ['icon' => 'lock', 'tone' => 'maroon', 'role' => 'BPH Inti', 'title' => 'ACC Final BPH Inti', 'detail' => 'BPH Umum memberi feedback atau react Aman; ACC final diberikan BPH Inti dan dapat di-rollback bila ada kejanggalan sebelum tayang.'],
                            ['icon' => 'check', 'tone' => 'emerald', 'role' => 'CO / Medsos', 'title' => 'Tandai Sudah Tayang', 'detail' => 'Tandai tiket Sudah Tayang dan sertakan tautan unggahan setelah dipublikasikan.'],
                        ]"
                        :tips="[
                            'Pengingat otomatis aktif di 6, 24, dan 48 jam (menghormati jam tenang 22.00-07.00 WIB).',
                            'Selaraskan tanggal unggah di tab Jadwal Upload (IG & WA) agar tidak bentrok.',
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
        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70">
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

        <!-- Ringkasan Statistik (Klik untuk Filter Cepat) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('dashboard.publications.index', ['scope' => 'action', 'proker_id' => $prokerId]) }}"
                class="rounded-[22px] sm:rounded-[26px] p-4 sm:p-5 border transition {{ $scope === 'action' ? 'bg-[#8C2518] text-white border-[#8C2518] shadow-sm' : 'bg-white text-[#0B2538] border-[#DDD4C0]/80 hover:border-[#8C2518]/50 shadow-[0_1px_2px_rgba(16,35,50,0.04)]' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider {{ $scope === 'action' ? 'text-[#F9ECEA]' : 'text-[#8C2518]' }}">Perlu Tindakan Saya</span>
                    <span class="w-2 h-2 rounded-full {{ $scope === 'action' ? 'bg-white' : 'bg-[#8C2518]' }}"></span>
                </div>
                <div class="font-display tabular-nums text-3xl font-extrabold mt-2 leading-none">{{ $actionRequiredCount }}</div>
                <div class="text-[11px] mt-1.5 {{ $scope === 'action' ? 'text-[#F9ECEA]/90' : 'text-[#5F6368]' }}">Menunggu giliran Anda</div>
            </a>

            <a href="{{ route('dashboard.publications.index', ['scope' => 'all', 'proker_id' => $prokerId]) }}"
                class="rounded-[22px] sm:rounded-[26px] p-4 sm:p-5 border transition {{ $scope !== 'action' && $statusFilter === '' ? 'bg-white border-[#0B2538]/40 ring-2 ring-[#0B2538]/10 shadow-xs' : 'bg-white border-[#DDD4C0]/80 hover:border-[#0B2538]/40 shadow-[0_1px_2px_rgba(16,35,50,0.04)]' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Dalam Review</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                </div>
                <div class="font-display tabular-nums text-3xl font-extrabold text-[#0B2538] mt-2 leading-none">{{ $inReviewCount }}</div>
                <div class="text-[11px] text-[#5F6368] mt-1.5">Berjalan lintas tim</div>
            </a>

            <a href="{{ route('dashboard.publications.index', ['scope' => 'all', 'status' => 'ready_to_publish', 'proker_id' => $prokerId]) }}"
                class="rounded-[22px] sm:rounded-[26px] p-4 sm:p-5 border transition {{ $statusFilter === 'ready_to_publish' ? 'bg-emerald-50/70 border-emerald-500/50 ring-2 ring-emerald-500/15' : 'bg-white border-[#DDD4C0]/80 hover:border-emerald-500/40 shadow-[0_1px_2px_rgba(16,35,50,0.04)]' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Siap Tayang</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                </div>
                <div class="font-display tabular-nums text-3xl font-extrabold text-emerald-700 mt-2 leading-none">{{ $readyCount }}</div>
                <div class="text-[11px] text-[#5F6368] mt-1.5">ACC final BPH selesai</div>
            </a>

            <a href="{{ route('dashboard.publications.index', ['scope' => 'all', 'status' => 'published', 'proker_id' => $prokerId]) }}"
                class="rounded-[22px] sm:rounded-[26px] p-4 sm:p-5 border transition {{ $statusFilter === 'published' ? 'bg-[#FAF5EB] border-[#0B2538]/40 ring-2 ring-[#0B2538]/10' : 'bg-white border-[#DDD4C0]/80 hover:border-[#0B2538]/40 shadow-[0_1px_2px_rgba(16,35,50,0.04)]' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#0B2538]">Sudah Tayang</span>
                    <span class="w-2 h-2 rounded-full bg-[#0B2538]"></span>
                </div>
                <div class="font-display tabular-nums text-3xl font-extrabold text-[#0B2538] mt-2 leading-none">{{ $publishedCount }}</div>
                <div class="text-[11px] text-[#5F6368] mt-1.5">Terpublikasi di kanal</div>
            </a>
        </div>

        <!-- Filter Bar -->
        @php
            $pubTicketFilters = ($scope === 'action' ? 1 : 0) + ($prokerId ? 1 : 0) + ($statusFilter !== '' ? 1 : 0);
        @endphp
        <x-dashboard.filter-bar
            :action="route('dashboard.publications.index')"
            :search-value="$search ?? ''"
            search-placeholder="Cari judul konten, jenis, atau proker..."
            :reset-url="route('dashboard.publications.index')"
            :active-count="$pubTicketFilters">
            <div>
                <label class="dash-label">Tampilkan Tiket</label>
                <select name="scope" class="dash-select w-full">
                    <option value="all" @selected($scope !== 'action')>Semua Tiket</option>
                    <option value="action" @selected($scope === 'action')>Perlu Tindakan Saya ({{ $actionRequiredCount }})</option>
                </select>
            </div>
            <div>
                <label class="dash-label">Program Kerja</label>
                <select name="proker_id" class="dash-select w-full">
                    <option value="">Semua Proker</option>
                    @foreach ($prokers as $pk)
                        <option value="{{ $pk->id }}" @selected((int) $prokerId === $pk->id)>{{ $pk->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="dash-label">Tahap Persetujuan</label>
                <select name="status" class="dash-select w-full">
                    <option value="">Semua Tahap</option>
                    @foreach (\App\Enums\PublicationTicketStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
        </x-dashboard.filter-bar>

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
                    $canRollback = $ticket->userCanRollbackApproval($user);
                    $canReactAman = $ticket->userCanReactAman($user);
                    $canPublish = $ticket->userCanMarkPublished($user);
                    $amanReactions = $ticket->reactions->where('reaction', \App\Models\PublicationTicketReaction::REACTION_AMAN)->values();
                    $amanNames = $amanReactions->map(fn ($r) => $r->user?->name ?? 'BPH')->values()->all();
                    $hasReactedAman = $amanReactions->contains(fn ($r) => (int) $r->user_id === (int) $user->id);
                    $chronologicalLogs = $ticket->logs->sortBy('id')->values();
                    $latestLog = $chronologicalLogs->last();
                    $commentCount = $chronologicalLogs->where('action', 'comment')->count();
                    $isActionable = $canSubmitScript || $canSubmitDesign || $canSubmitToBph || $canReview || $canPublish;
                @endphp

                <div class="dash-card rounded-3xl overflow-hidden {{ $isActionable ? 'border-[#8C2518]/45 ring-1 ring-[#8C2518]/10' : '' }}"
                    x-data="{
                        showLogs: {{ (int) session('open_discussion') === $ticket->id ? 'true' : 'false' }},
                        copiedCaption: false,
                        replyToId: null,
                        replyToAuthor: '',
                        replyToSnippet: '',
                        amanReacted: {{ $hasReactedAman ? 'true' : 'false' }},
                        amanCount: {{ count($amanNames) }},
                        amanUsers: @js($amanNames),
                        amanBusy: false,
                        async toggleAman(url) {
                            if (this.amanBusy) return;
                            this.amanBusy = true;
                            try {
                                const res = await fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    }
                                });
                                if (!res.ok) throw new Error('Gagal');
                                const data = await res.json();
                                this.amanReacted = Boolean(data.reacted);
                                this.amanCount = Number(data.count || 0);
                                this.amanUsers = Array.isArray(data.users) ? data.users : [];
                            } catch (e) {
                                window.location.reload();
                            } finally {
                                this.amanBusy = false;
                            }
                        },
                        copyCaption(text) {
                            navigator.clipboard?.writeText(text);
                            this.copiedCaption = true;
                            setTimeout(() => { this.copiedCaption = false; }, 1800);
                        },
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
                                    @if ($isActionable)
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#F9ECEA] border border-[#8C2518]/25 text-[#8C2518] text-[10.5px] font-bold">
                                            Giliran Anda
                                        </span>
                                    @endif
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
                                        Ajukan ke BPH &rarr;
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
                                        {{ $ticket->status === \App\Enums\PublicationTicketStatus::ReviewBph ? 'Review BPH Inti (ACC / Revisi)' : 'Review (ACC / Revisi)' }}
                                    </button>
                                @elseif ($ticket->status === \App\Enums\PublicationTicketStatus::ReviewBph && $canReactAman)
                                    <button type="button"
                                        @click="showLogs = true; $nextTick(() => $refs.commentInput?.focus())"
                                        class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                        Beri Feedback BPH Umum
                                    </button>
                                @endif

                                @if ($canRollback)
                                    <button type="button"
                                        @click="rollbackModal = {{ \Illuminate\Support\Js::from([
                                            'action' => route('dashboard.publications.rollback', $ticket),
                                            'title' => $ticket->title,
                                        ]) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold transition cursor-pointer">
                                        Rollback ACC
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

                        <!-- Stepper Visual 7 Tahap (Linear Desktop + Compact Mobile) -->
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] p-3.5 sm:px-5 sm:py-4">
                            <!-- Mobile Progress Header -->
                            <div class="flex items-center justify-between gap-2 md:hidden mb-2.5">
                                <span class="text-xs font-bold text-[#0B2538]">
                                    Tahap {{ $stepNum }} dari 7 - {{ $steps[$stepNum] ?? $ticket->status->label() }}
                                </span>
                                <span class="font-mono text-[11px] font-bold {{ $ticket->status === \App\Enums\PublicationTicketStatus::Published ? 'text-emerald-700' : ($isRevision ? 'text-[#8C2518]' : 'text-[#5F6368]') }}">
                                    {{ $ticket->status === \App\Enums\PublicationTicketStatus::Published ? '100%' : (int) round((($stepNum - 1) / 7) * 100) . '%' }}
                                </span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-[#EAE2D3] overflow-hidden md:hidden">
                                <div class="h-full rounded-full transition-all {{ $ticket->status === \App\Enums\PublicationTicketStatus::Published ? 'bg-emerald-600' : ($isRevision ? 'bg-[#8C2518]' : 'bg-[#0B2538]') }}"
                                    style="width: {{ $ticket->status === \App\Enums\PublicationTicketStatus::Published ? 100 : max(12, (int) round(($stepNum / 7) * 100)) }}%"></div>
                            </div>

                            <!-- Desktop 7-Column Linear Stepper -->
                            <div class="hidden md:grid grid-cols-7 gap-2 relative">
                                @foreach ($steps as $num => $stepLabel)
                                    @php
                                        $isDone = $stepNum > $num || $ticket->status === \App\Enums\PublicationTicketStatus::Published;
                                        $isCurrent = $stepNum === $num && $ticket->status !== \App\Enums\PublicationTicketStatus::Published;
                                    @endphp
                                    <div class="flex flex-col items-center text-center gap-1.5 relative">
                                        <span class="w-6 h-6 rounded-full text-[11px] font-bold flex items-center justify-center transition {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? ($isRevision ? 'bg-[#8C2518] text-white ring-4 ring-[#8C2518]/15' : 'bg-[#0B2538] text-white ring-4 ring-[#0B2538]/12') : 'bg-white text-[#5F6368] border border-[#DDD4C0]') }}">
                                            {{ $isDone ? '✓' : $num }}
                                        </span>
                                        <span class="text-[11px] leading-tight {{ $isDone ? 'font-semibold text-emerald-700' : ($isCurrent ? ($isRevision ? 'font-bold text-[#8C2518]' : 'font-bold text-[#0B2538]') : 'font-medium text-[#5F6368]') }}">
                                            {{ $num }}. {{ $stepLabel }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Skrip & Lampiran Desain -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#5F6368]">Skrip &amp; Caption (Humas)</div>
                                    @if ($ticket->script_content)
                                        <button type="button"
                                            @click="copyCaption({{ \Illuminate\Support\Js::from($ticket->script_content) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white border border-[#DDD4C0] hover:border-[#0B2538]/40 text-[10.5px] font-bold text-[#0B2538] transition cursor-pointer">
                                            <span x-text="copiedCaption ? 'Tersalin ✓' : 'Salin Caption'"></span>
                                        </button>
                                    @endif
                                </div>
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

                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] p-4 space-y-2.5">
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

                        @if ($canReactAman || $amanReactions->isNotEmpty())
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] px-4 py-2.5 text-xs">
                                <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                                    @if ($canReactAman)
                                        <button type="button"
                                            @click="toggleAman({{ \Illuminate\Support\Js::from(route('dashboard.publications.react', $ticket)) }})"
                                            :disabled="amanBusy"
                                            :class="amanReacted ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-[#0B2538] border-[#DDD4C0] hover:border-emerald-500/60 hover:text-emerald-700'"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-bold transition cursor-pointer disabled:opacity-60">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span x-text="amanReacted ? 'Aman' : 'Tandai Aman'"></span>
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums"
                                                :class="amanReacted ? 'bg-white/20 text-white' : 'bg-[#F2ECE0] text-[#0B2538]'"
                                                x-text="amanCount"></span>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>React Aman BPH: <span x-text="amanCount"></span></span>
                                        </span>
                                    @endif

                                    <div class="text-[11.5px] text-[#5F6368] min-w-0" x-show="amanCount > 0" x-cloak>
                                        <span>Ditandai aman oleh: </span>
                                        <span class="font-semibold text-[#102332]" x-text="amanUsers.join(', ')"></span>
                                    </div>
                                    <div class="text-[11.5px] text-[#5F6368] italic" x-show="amanCount === 0" x-cloak>
                                        Belum ada react Aman dari BPH Umum.
                                    </div>
                                </div>

                                @if ($ticket->status === \App\Enums\PublicationTicketStatus::ReviewBph && ! $canReview && $canReactAman)
                                    <span class="text-[11px] text-[#5F6368] shrink-0">ACC final diberikan oleh <strong class="text-[#0B2538]">BPH Inti</strong></span>
                                @endif
                            </div>
                        @endif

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
                                    $actionBadge = match (true) {
                                        $log->action === 'rollback_bph' => ['Rollback ACC', 'bg-amber-50 text-amber-800 border-amber-300'],
                                        str_starts_with((string) $log->action, 'approved') => ['ACC', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                        str_starts_with((string) $log->action, 'revised') => ['Revisi', 'bg-[#F9ECEA] text-[#8C2518] border-[#8C2518]/25'],
                                        $log->action === 'published' => ['Tayang', 'bg-emerald-100 text-emerald-800 border-emerald-300'],
                                        str_starts_with((string) $log->action, 'submitted') => ['Diajukan', 'bg-sky-50 text-sky-700 border-sky-200'],
                                        $log->action === 'created' => ['Dibuat', 'bg-[#F2ECE0] text-[#5F6368] border-[#DDD4C0]'],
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

        <!-- Bottom Sheet / Modal: Ajukan ke BPH (Ketua Pelaksana) -->
        <div x-show="submitBphModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="submitBphModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Pengajuan Ketua Pelaksana ke BPH</div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="submitBphModal?.title"></h3>
                    </div>
                    <button type="button" @click="submitBphModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="submitBphModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    <p class="text-xs text-[#5F6368] leading-relaxed">Desain sudah lolos review Medfo. Ajukan ke BPH agar BPH Umum dapat memberi feedback / react Aman dan BPH Inti memberikan ACC final sebelum dipublikasikan.</p>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Catatan Pengajuan untuk BPH (Opsional)</label>
                        <textarea name="note" rows="2" placeholder="Mis. Mohon review BPH Umum & ACC final BPH Inti untuk tayang besok pukul 19.00 WIB"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="submitBphModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Ajukan ke BPH &rarr;</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Sheet / Modal: Rollback ACC Final (BPH Inti) -->
        <div x-show="rollbackModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="rollbackModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-amber-700">Rollback ACC Final (BPH Inti)</div>
                        <h3 class="font-display text-lg font-bold text-[#102332]" x-text="rollbackModal?.title"></h3>
                    </div>
                    <button type="button" @click="rollbackModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="rollbackModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    <p class="text-xs text-[#5F6368] leading-relaxed">Tarik kembali status Siap Tayang apabila ditemukan kejanggalan setelah konsultasi dengan BPH Umum atau BPH Inti. Tanda Aman sebelumnya akan direset.</p>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Kembalikan ke Tahap *</label>
                        <select name="target" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                            <option value="review_bph">Review BPH (Tahan sementara untuk diskusi ulang)</option>
                            <option value="revision_design">Revisi Desain PDD (Minta PDD perbaiki konten)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Alasan Rollback *</label>
                        <textarea name="note" rows="3" required maxlength="1000" placeholder="Jelaskan bagian yang janggal atau perlu diperbaiki..."
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="rollbackModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Rollback ACC</button>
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
