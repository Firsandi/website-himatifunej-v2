<x-dashboard.layout title="Plotting Proker" header="Plotting Proker">
    @php
        $isHistoricalPeriod = $activePeriod && ! $activePeriod->is_active;
        $canEditPlotting = ! $isHistoricalPeriod && (auth()->user()?->can('manage-plotting-actions') ?? false);
        $stage = $stage ?? ($window ? $window->stage() : \App\Models\PlottingWindow::STAGE_NOT_STARTED);
        $stageLabel = $stageLabel ?? ($window ? $window->stageLabel() : 'Belum Dibuka');
        $isAnnounced = $stage === \App\Models\PlottingWindow::STAGE_PENGUMUMAN;

        $stageBadgeClass = match ($stage) {
            \App\Models\PlottingWindow::STAGE_PEMILIHAN => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            \App\Models\PlottingWindow::STAGE_PENETAPAN => 'bg-amber-50 border-amber-200 text-amber-900',
            \App\Models\PlottingWindow::STAGE_PENGUMUMAN => 'bg-[#0B2538] border-[#0B2538] text-white',
            default => 'bg-[#F2ECE0] border-[#DDD4C0] text-[#5F6368]',
        };

        $scheduleSummary = 'Belum dibuka';
        if ($window) {
            if ($stage === \App\Models\PlottingWindow::STAGE_PENGUMUMAN) {
                $scheduleSummary = $window->finalized_at
                    ? 'Diumumkan '.$window->finalized_at->translatedFormat('j M Y')
                    : 'Hasil telah diumumkan (final)';
            } elseif ($stage === \App\Models\PlottingWindow::STAGE_PEMILIHAN) {
                $scheduleSummary = $window->ends_at
                    ? 'Pemilihan dibuka sampai '.$window->ends_at->translatedFormat('j M Y, H:i')
                    : 'Pemilihan sedang dibuka';
            } elseif ($stage === \App\Models\PlottingWindow::STAGE_PENETAPAN) {
                $scheduleSummary = 'Pemilihan selesai, sedang tahap penetapan BPH';
            } elseif ($window->starts_at && now()->lt($window->starts_at)) {
                $scheduleSummary = 'Mulai '.$window->starts_at->translatedFormat('j M Y, H:i');
            }
        }
    @endphp

    <!-- Header Ringkas + 1 Baris Ringkasan (Menggantikan 3 Kartu Statistik) -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-[#0B2538] tracking-tight leading-tight">
                    Plotting Proker
                </h1>
                @if ($window)
                    <span class="inline-flex items-center px-3 py-1 rounded-full border text-xs font-extrabold {{ $stageBadgeClass }}">
                        {{ $stageLabel }}
                    </span>
                @endif
                <x-dashboard.help-button feature="bph-plotting" />
            </div>
            @if ($activePeriod)
                <p class="text-xs sm:text-sm text-[#5F6368] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span>Periode {{ $activePeriod->name }}</span>
                    <span class="text-[#DDD4C0]" aria-hidden="true">|</span>
                    <span>{{ $scheduleSummary }}</span>
                    <span class="text-[#DDD4C0]" aria-hidden="true">|</span>
                    <span>{{ ($eligibleUsers ?? collect())->count() }} pengurus</span>
                    @if (! $canEditPlotting && ! $isHistoricalPeriod)
                        <span class="text-[#DDD4C0]" aria-hidden="true">|</span>
                        <span class="font-semibold text-[#0B2538]">Mode Pantau</span>
                    @endif
                </p>
            @endif
        </div>

        @if (($periods ?? collect())->count() > 1)
            <form action="{{ route('dashboard.plotting.index') }}" method="GET" class="flex items-center gap-2 shrink-0">
                <label for="plotting-period-select" class="text-xs font-bold text-[#5F6368] whitespace-nowrap">Periode:</label>
                <select id="plotting-period-select" name="period_id" onchange="this.form.submit()"
                    class="rounded-full border border-[#DDD4C0] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#0B2538] cursor-pointer">
                    @foreach ($periods as $optPeriod)
                        <option value="{{ $optPeriod->id }}" @selected($optPeriod->id === $activePeriod?->id)>
                            {{ $optPeriod->name }}{{ $optPeriod->is_active ? ' (Aktif)' : ' (Riwayat)' }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($isHistoricalPeriod)
        <div class="mb-5 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-3 text-xs sm:text-sm text-[#0B2538] flex flex-wrap items-center justify-between gap-2.5">
            <span>Anda sedang melihat arsip plotting periode <strong>{{ $activePeriod->name }}</strong> (hanya baca).</span>
            <a href="{{ route('dashboard.plotting.index') }}" class="dash-btn-sm dash-btn-primary shrink-0">Kembali ke Periode Aktif</a>
        </div>
    @endif

    @if (! $activePeriod || ! $window)
        <div class="dash-card rounded-3xl p-8 text-center text-sm text-[#5F6368]">
            Belum ada periode kepengurusan aktif. Aktifkan periode terlebih dahulu pada menu Periode.
        </div>
    @else
        <div x-data="{
            activeTab: @js(in_array(request('tab'), ['assignments', 'matrix'], true) ? request('tab') : ($isHistoricalPeriod ? 'matrix' : 'plotting')),
            stage: @js($stage),
            isAnnounced: @js($isAnnounced),
            pendingTotal: {{ (int) $pendingCount }},
            resetModalOpen: false,
            resetConfirmText: '',
            announceModalOpen: false,
            manageProkerId: null,
            sieManagerOpen: false,
            // Penetapan filters & modals
            filterProker: '',
            filterStatus: 'all',
            searchQuery: '',
            overrideModal: null,
            overrideReason: '',
            overrideError: '',
            overrideSaving: false,
            correctionModal: null,
            correctionReason: '',
            correctionError: '',
            correctionSaving: false,
            manualAssignModal: null,
            manualProkerId: '',
            manualDivId: '',
            manualLevel: 'anggota',
            manualCorrectionReason: '',
            manualError: '',
            manualSaving: false,
            autoFillModalOpen: false,
            autoFillLoading: false,
            autoFillSaving: false,
            autoFillError: '',
            autoFillPlan: { placements: [], remaining_under_min: 0, total_open_seats_left: 0 },
            transferModal: null,
            transferTargetProkerId: '',
            transferTargetDivId: '',
            transferCorrectionReason: '',
            transferError: '',
            transferSaving: false,
            openDivisions: @js($openDivisionOptions),
            // Pemerataan state (Daftar default)
            recapView: 'list',
            recapFilter: 'all',

            init() {
                try {
                    const savedProker = sessionStorage.getItem('plotting_filter_proker');
                    const savedStatus = sessionStorage.getItem('plotting_filter_status');
                    const savedSearch = sessionStorage.getItem('plotting_search');
                    const savedScroll = sessionStorage.getItem('plotting_scroll_y');
                    if (savedProker !== null) {
                        this.filterProker = savedProker;
                        sessionStorage.removeItem('plotting_filter_proker');
                    }
                    if (savedStatus !== null) {
                        this.filterStatus = savedStatus;
                        sessionStorage.removeItem('plotting_filter_status');
                    }
                    if (savedSearch !== null) {
                        this.searchQuery = savedSearch;
                        sessionStorage.removeItem('plotting_search');
                    }
                    if (savedScroll !== null) {
                        sessionStorage.removeItem('plotting_scroll_y');
                        this.$nextTick(() => {
                            requestAnimationFrame(() => window.scrollTo({ top: Number(savedScroll) || 0, behavior: 'instant' }));
                        });
                    }
                } catch {}
            },
            reloadPreservingState() {
                try {
                    sessionStorage.setItem('plotting_scroll_y', String(window.scrollY));
                    sessionStorage.setItem('plotting_filter_proker', String(this.filterProker || ''));
                    sessionStorage.setItem('plotting_filter_status', String(this.filterStatus || 'all'));
                    sessionStorage.setItem('plotting_search', String(this.searchQuery || ''));
                } catch {}
                window.location.href = '{{ route('dashboard.plotting.index', ['tab' => 'assignments']) }}';
            },

            openOverrideModal(payload) {
                this.overrideModal = payload;
                this.overrideReason = '';
                this.overrideError = '';
            },
            async submitOverride() {
                if (!this.overrideModal || this.overrideSaving) return;
                if (this.overrideReason.trim().length < 3) {
                    this.overrideError = 'Masukkan alasan singkat minimal 3 karakter.';
                    return;
                }
                this.overrideSaving = true;
                this.overrideError = '';
                try {
                    const fd = new FormData();
                    fd.append('_method', 'PATCH');
                    fd.append('proker_id', this.overrideModal.proker_id);
                    fd.append('proker_division_id', this.overrideModal.proker_division_id);
                    fd.append('level', this.overrideModal.level);
                    fd.append('status', 'ditetapkan');
                    fd.append('priority_override_reason', this.overrideReason.trim());

                    const res = await fetch(this.overrideModal.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.overrideError = data.message || 'Gagal menyimpan penetapan.';
                        return;
                    }
                    this.reloadPreservingState();
                } catch {
                    this.overrideError = 'Koneksi terputus.';
                } finally {
                    this.overrideSaving = false;
                }
            },
            openCorrectionModal(payload) {
                this.correctionModal = payload;
                this.correctionReason = '';
                this.correctionError = '';
            },
            async submitCorrection() {
                if (!this.correctionModal || this.correctionSaving) return;
                if (this.correctionReason.trim().length < 3) {
                    this.correctionError = 'Alasan koreksi wajib diisi (minimal 3 karakter).';
                    return;
                }
                this.correctionSaving = true;
                this.correctionError = '';
                try {
                    const fd = new FormData();
                    fd.append('_method', 'PATCH');
                    fd.append('proker_id', this.correctionModal.proker_id);
                    fd.append('proker_division_id', this.correctionModal.proker_division_id);
                    fd.append('level', this.correctionModal.level);
                    fd.append('status', this.correctionModal.status);
                    fd.append('correction_reason', this.correctionReason.trim());

                    const res = await fetch(this.correctionModal.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.correctionError = data.message || 'Gagal menyimpan koreksi.';
                        return;
                    }
                    this.reloadPreservingState();
                } catch {
                    this.correctionError = 'Koneksi terputus.';
                } finally {
                    this.correctionSaving = false;
                }
            },
            openManualAssignModal(userId, userName) {
                this.manualAssignModal = { user_id: userId, name: userName };
                this.manualProkerId = this.openDivisions.length > 0 ? String(this.openDivisions[0].proker_id) : '';
                this.manualDivId = '';
                this.manualLevel = 'anggota';
                this.manualCorrectionReason = '';
                this.manualError = '';
            },
            async submitManualAssign() {
                if (!this.manualAssignModal || this.manualSaving) return;
                if (!this.manualProkerId || !this.manualDivId) {
                    this.manualError = 'Pilih proker dan SIE tujuan terlebih dahulu.';
                    return;
                }
                if (this.isAnnounced && this.manualCorrectionReason.trim().length < 3) {
                    this.manualError = 'Alasan koreksi pasca pengumuman wajib diisi (minimal 3 karakter).';
                    return;
                }
                this.manualSaving = true;
                this.manualError = '';
                try {
                    const fd = new FormData();
                    fd.append('user_id', this.manualAssignModal.user_id);
                    fd.append('proker_id', this.manualProkerId);
                    fd.append('proker_division_id', this.manualDivId);
                    fd.append('level', this.manualLevel);
                    if (this.isAnnounced) {
                        fd.append('correction_reason', this.manualCorrectionReason.trim());
                    }

                    const res = await fetch('{{ route('dashboard.plotting.manual-assign') }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.manualError = data.message || 'Gagal menempatkan peserta.';
                        return;
                    }
                    this.reloadPreservingState();
                } catch {
                    this.manualError = 'Koneksi terputus.';
                } finally {
                    this.manualSaving = false;
                }
            },
            async openAutoFillPreview() {
                this.autoFillModalOpen = true;
                this.autoFillLoading = true;
                this.autoFillError = '';
                this.autoFillPlan = { placements: [], remaining_under_min: 0, total_open_seats_left: 0 };
                try {
                    const fd = new FormData();
                    fd.append('period_id', '{{ $activePeriod->id }}');
                    const res = await fetch('{{ route('dashboard.plotting.auto-fill.preview') }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.autoFillError = data.message || 'Gagal membuat pratinjau penempatan otomatis.';
                        return;
                    }
                    this.autoFillPlan = data;
                } catch {
                    this.autoFillError = 'Koneksi terputus.';
                } finally {
                    this.autoFillLoading = false;
                }
            },
            async submitAutoFillCommit() {
                if (this.autoFillSaving || !this.autoFillPlan.placements?.length) return;
                this.autoFillSaving = true;
                this.autoFillError = '';
                try {
                    const res = await fetch('{{ route('dashboard.plotting.auto-fill.commit') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            period_id: {{ $activePeriod->id }},
                            placements: this.autoFillPlan.placements.map((p) => ({
                                user_id: p.user_id,
                                proker_id: p.proker_id,
                                proker_division_id: p.proker_division_id,
                                note: p.note,
                            })),
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.autoFillError = data.message || 'Gagal menerapkan penempatan otomatis.';
                        return;
                    }
                    this.reloadPreservingState();
                } catch {
                    this.autoFillError = 'Koneksi terputus.';
                } finally {
                    this.autoFillSaving = false;
                }
            },
            openTransferModal(payload) {
                this.transferModal = payload;
                this.transferTargetProkerId = String(payload.proker_id);
                this.transferTargetDivId = '';
                this.transferCorrectionReason = '';
                this.transferError = '';
            },
            selectQuickTransfer(prokerId, divId) {
                this.transferTargetProkerId = String(prokerId);
                this.transferTargetDivId = String(divId);
            },
            async submitTransfer() {
                if (!this.transferModal || this.transferSaving) return;
                if (!this.transferTargetProkerId || !this.transferTargetDivId) {
                    this.transferError = 'Pilih proker dan SIE tujuan terlebih dahulu.';
                    return;
                }
                if (this.isAnnounced && this.transferCorrectionReason.trim().length < 3) {
                    this.transferError = 'Alasan koreksi pasca pengumuman wajib diisi (minimal 3 karakter).';
                    return;
                }
                this.transferSaving = true;
                this.transferError = '';
                try {
                    const fd = new FormData();
                    fd.append('_method', 'PATCH');
                    fd.append('proker_id', this.transferTargetProkerId);
                    fd.append('proker_division_id', this.transferTargetDivId);
                    fd.append('level', this.transferModal.level || 'anggota');
                    fd.append('status', 'ditetapkan');
                    fd.append('is_transfer', '1');
                    if (this.isAnnounced) {
                        fd.append('correction_reason', this.transferCorrectionReason.trim());
                    }

                    const res = await fetch(this.transferModal.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.transferError = data.message || 'Pengalihan ditolak oleh validasi server.';
                        return;
                    }
                    this.reloadPreservingState();
                } catch {
                    this.transferError = 'Koneksi terputus.';
                } finally {
                    this.transferSaving = false;
                }
            }
        }"
        @keydown.escape.window="resetModalOpen = false; announceModalOpen = false; autoFillModalOpen = false; manageProkerId = null; overrideModal = null; correctionModal = null; manualAssignModal = null; transferModal = null"
        class="space-y-6">

            <!-- 3 Tab Underline Minimalis -->
            <div class="border-b border-[#DDD4C0] flex items-center gap-6 overflow-x-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                <button type="button" @click="activeTab = 'plotting'"
                    :class="activeTab === 'plotting' ? 'border-[#8C2518] text-[#0B2538] font-bold' : 'border-transparent text-[#5F6368] hover:text-[#102332] font-semibold'"
                    class="pb-3 border-b-2 text-sm whitespace-nowrap transition cursor-pointer">
                    Pengaturan
                </button>
                <button type="button" @click="activeTab = 'assignments'"
                    :class="activeTab === 'assignments' ? 'border-[#8C2518] text-[#0B2538] font-bold' : 'border-transparent text-[#5F6368] hover:text-[#102332] font-semibold'"
                    class="pb-3 border-b-2 text-sm whitespace-nowrap inline-flex items-center gap-1.5 transition cursor-pointer">
                    <span>Penetapan</span>
                    <span x-show="pendingTotal > 0" x-cloak
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums bg-[#F9ECEA] text-[#8C2518]"
                        x-text="pendingTotal"></span>
                </button>
                <button type="button" @click="activeTab = 'matrix'"
                    :class="activeTab === 'matrix' ? 'border-[#8C2518] text-[#0B2538] font-bold' : 'border-transparent text-[#5F6368] hover:text-[#102332] font-semibold'"
                    class="pb-3 border-b-2 text-sm whitespace-nowrap transition cursor-pointer">
                    Pemerataan
                </button>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 1: PENGATURAN (2 Kolom Ringkas: Jadwal & Kuota Proker) -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'plotting'" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- Kolom Kiri: Jadwal & Aturan + Finalisasi + Reset Terpisah -->
                    <div class="lg:col-span-5 dash-card rounded-3xl p-5 sm:p-6 space-y-5"
                        x-data="{
                            windowSaving: false,
                            windowSaved: '',
                            windowError: '',
                            async saveWindow() {
                                if (this.windowSaving) return;
                                this.windowSaving = true;
                                this.windowSaved = '';
                                this.windowError = '';
                                try {
                                    const form = this.$refs.windowForm;
                                    const res = await fetch(form.action, {
                                        method: 'POST',
                                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: new FormData(form),
                                    });
                                    const data = await res.json().catch(() => ({}));
                                    if (!res.ok) {
                                        this.windowError = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal menyimpan pengaturan.');
                                        return;
                                    }
                                    this.windowSaved = data.message || 'Pengaturan tersimpan.';
                                    setTimeout(() => { this.windowSaved = ''; }, 3000);
                                } catch {
                                    this.windowError = 'Koneksi terputus saat menyimpan.';
                                } finally {
                                    this.windowSaving = false;
                                }
                            }
                        }">
                        <div>
                            <h2 class="font-display text-base font-extrabold text-[#0B2538]">Jadwal &amp; aturan</h2>
                        </div>

                        <form x-ref="windowForm" action="{{ route('dashboard.plotting.window.update') }}" method="POST"
                            @submit.prevent="saveWindow()" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Mulai pemilihan</label>
                                    <input type="datetime-local" name="starts_at" @disabled(! $canEditPlotting || $isAnnounced)
                                        value="{{ old('starts_at', $window->starts_at?->format('Y-m-d\TH:i')) }}"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs sm:text-sm disabled:opacity-70">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Selesai pemilihan</label>
                                    <input type="datetime-local" name="ends_at" @disabled(! $canEditPlotting || $isAnnounced)
                                        value="{{ old('ends_at', $window->ends_at?->format('Y-m-d\TH:i')) }}"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs sm:text-sm disabled:opacity-70">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#102332] mb-1">Target pengumuman</label>
                                <input type="datetime-local" name="announcement_target_at" @disabled(! $canEditPlotting || $isAnnounced)
                                    value="{{ old('announcement_target_at', $window->announcement_target_at?->format('Y-m-d\TH:i')) }}"
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs sm:text-sm disabled:opacity-70">
                                <p class="text-[10.5px] text-[#5F6368] mt-1 leading-snug">Hanya informasi untuk pengurus, tidak memicu pengumuman otomatis.</p>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Min. proker</label>
                                    <input type="number" name="min_prokers" min="0" max="20" @disabled(! $canEditPlotting || $isAnnounced)
                                        value="{{ old('min_prokers', $window->min_prokers) }}"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm disabled:opacity-70">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Maks. proker</label>
                                    <input type="number" name="max_prokers" min="1" max="20" @disabled(! $canEditPlotting || $isAnnounced)
                                        value="{{ old('max_prokers', $window->max_prokers) }}"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm disabled:opacity-70">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Maks. SIE sama</label>
                                    <input type="number" name="max_same_division" min="1" max="20" @disabled(! $canEditPlotting || $isAnnounced)
                                        value="{{ old('max_same_division', $window->max_same_division) }}"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm disabled:opacity-70">
                                    <p class="text-[10.5px] text-[#5F6368] mt-1 leading-snug">Batas maksimal pengurus memilih SIE yang sama di beberapa proker.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Maks. panitia/proker</label>
                                    <input type="number" name="max_internal_per_proker" min="3" max="200" @disabled(! $canEditPlotting || $isAnnounced)
                                        value="{{ old('max_internal_per_proker', $window->max_internal_per_proker) }}"
                                        placeholder="Opsional"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm disabled:opacity-70">
                                </div>
                            </div>

                            <div class="space-y-2 pt-1">
                                <label class="flex items-center gap-2 text-xs text-[#102332] cursor-pointer">
                                    <input type="checkbox" name="is_open" value="1" @checked(old('is_open', $window->is_open)) @disabled(! $canEditPlotting || $isAnnounced)
                                        class="rounded border-[#DDD4C0] text-[#0B2538]">
                                    <span class="font-semibold">Buka jadwal pemilihan mandiri</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs text-[#102332] cursor-pointer">
                                    <input type="checkbox" name="count_bph_proker_toward_limit" value="1" @checked(old('count_bph_proker_toward_limit', $window->count_bph_proker_toward_limit)) @disabled(! $canEditPlotting || $isAnnounced)
                                        class="rounded border-[#DDD4C0] text-[#0B2538]">
                                    <span class="font-semibold">Hitung BPH Proker ke batas proker</span>
                                </label>
                                @if (! $isAnnounced)
                                    <p class="text-[10.5px] text-[#5F6368] leading-snug">
                                        Sebelum pengumuman, Anda dapat memperpanjang batas selesai pemilihan. Penetapan yang sudah ada tetap aman dan tidak dapat ditimpa peserta.
                                    </p>
                                @endif
                            </div>

                            <div x-show="windowSaved" x-cloak class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-800" x-text="windowSaved"></div>
                            <div x-show="windowError" x-cloak class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3 py-2 text-xs font-semibold text-[#8C2518]" x-text="windowError"></div>

                            @if ($canEditPlotting && ! $isAnnounced)
                                <button type="submit" :disabled="windowSaving"
                                    class="w-full dash-btn dash-btn-secondary justify-center cursor-pointer disabled:opacity-50">
                                    <span x-text="windowSaving ? 'Menyimpan...' : 'Simpan pengaturan'"></span>
                                </button>
                            @endif
                        </form>

                        @if ($canEditPlotting)
                            <!-- Pengumuman Hasil / Status Final -->
                            <div class="pt-4 border-t border-[#F2ECE0] flex flex-wrap items-center justify-between gap-2">
                                @if ($stage === \App\Models\PlottingWindow::STAGE_PENETAPAN)
                                    <div class="text-xs text-[#5F6368]">Umumkan hasil plotting ke seluruh pengurus &amp; buat jobdesk bawaan.</div>
                                    <button type="button" @click="announceModalOpen = true"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                                        Umumkan hasil
                                    </button>
                                @elseif ($stage === \App\Models\PlottingWindow::STAGE_PENGUMUMAN)
                                    <div class="text-xs text-[#0B2538] leading-relaxed flex-1 min-w-[200px]">
                                        <strong>Hasil telah diumumkan (final).</strong> Perubahan hanya melalui Koreksi di tab Penetapan (wajib alasan).
                                    </div>
                                    <button type="button" disabled
                                        class="dash-btn-sm dash-btn-outline opacity-45 cursor-not-allowed shrink-0">
                                        Umumkan hasil
                                    </button>
                                @else
                                    <div class="text-xs text-[#5F6368] leading-snug flex-1 min-w-[200px]">
                                        @if ($stage === \App\Models\PlottingWindow::STAGE_NOT_STARTED)
                                            Tersedia di Tahap 2: Penetapan setelah masa pemilihan dibuka dan selesai.
                                        @else
                                            Tersedia di Tahap 2: Penetapan setelah masa pemilihan selesai.
                                        @endif
                                    </div>
                                    <button type="button" disabled
                                        class="dash-btn-sm dash-btn-outline opacity-45 cursor-not-allowed shrink-0">
                                        Umumkan hasil
                                    </button>
                                @endif
                            </div>

                            @if (! $isAnnounced)
                                <!-- Zona Reset Terpisah (Wajib Ketik RESET, hanya sebelum pengumuman) -->
                                <div class="pt-4 border-t border-[#F2ECE0] flex items-center justify-between gap-3">
                                    <p class="text-xs text-[#5F6368]">Menghapus BPH Proker, panitia SIE, pengajuan, dan draft periode ini.</p>
                                    <button type="button" @click="resetConfirmText = ''; resetModalOpen = true"
                                        class="px-3.5 py-1.5 rounded-xl border border-[#DDD4C0] bg-white hover:bg-[#F9ECEA] hover:border-[#8C2518]/30 text-xs font-bold text-[#8C2518] cursor-pointer transition shrink-0">
                                        Reset...
                                    </button>
                                </div>
                            @endif
                        @endif
                    </div>

                    <!-- Kolom Kanan: Kuota per Proker + Divisi SIE -->
                    <div class="lg:col-span-7 space-y-5">
                        <div class="dash-card rounded-3xl overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#F2ECE0] flex items-center justify-between gap-2">
                                <h2 class="font-display text-base font-extrabold text-[#0B2538]">Kuota per proker</h2>
                                <span class="text-xs text-[#5F6368]">{{ $prokers->count() }} proker aktif</span>
                            </div>

                            <div class="divide-y divide-[#F2ECE0]">
                                @foreach ($prokers as $proker)
                                    @php
                                        $sieQuotaTotal = (int) $proker->quotas
                                            ->filter(fn ($q) => $q->prokerDivision && ! $q->prokerDivision->is_bph_proker)
                                            ->sum('quota');
                                        $bphCountHere = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::BphProker)->count();
                                        $totalSeats = $sieQuotaTotal > 0 ? $sieQuotaTotal : 0;
                                    @endphp
                                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[#FAF8F4]/70 transition">
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-display text-sm font-extrabold text-[#0B2538]">{{ $proker->name }}</span>
                                                @if ($proker->allows_external_committee)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-semibold text-[#0B2538]">Buka Eksternal</span>
                                                @endif
                                                @if (! ($proker->counts_toward_plotting_limit ?? true))
                                                    <span class="px-2 py-0.5 rounded-full bg-[#EFE8DA] text-[10px] font-semibold text-[#5F6368]">Non-batas</span>
                                                @endif
                                                @if ($proker->allowed_year_entry)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#EFE8DA] text-[10px] font-semibold text-[#0B2538]">Khusus Periode 2</span>
                                                @endif
                                                @if ($proker->allow_first_period_co)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-semibold text-[#0B2538]">CO P1</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-[#5F6368]">
                                                BPH Proker: {{ $bphCountHere }}/3
                                                @if (! $proker->is_self_plotting_open)
                                                    | Penunjukan langsung
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-3 shrink-0">
                                            <span class="text-xs font-semibold {{ $totalSeats > 0 ? 'text-[#102332]' : 'text-[#5F6368]' }}">
                                                {{ $totalSeats > 0 ? $totalSeats.' kursi' : 'Belum diatur' }}
                                            </span>
                                            <button type="button" @click="manageProkerId = {{ $proker->id }}"
                                                class="px-3.5 py-1.5 rounded-xl border border-[#DDD4C0] bg-white hover:bg-[#FAF5EB] text-xs font-bold text-[#0B2538] cursor-pointer transition">
                                                Kelola
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Kelola Divisi SIE Preset (Dipertahankan) -->
                        <div class="dash-card rounded-3xl overflow-hidden">
                            <button type="button" @click="sieManagerOpen = !sieManagerOpen"
                                class="w-full px-5 py-3.5 flex items-center justify-between gap-2 text-left hover:bg-[#FAF8F4] transition cursor-pointer">
                                <div>
                                    <div class="font-display text-sm font-extrabold text-[#0B2538]">Divisi SIE</div>
                                    <div class="text-xs text-[#5F6368]">{{ $memberDivisions->count() }} divisi SIE umum tersedia untuk kuota proker.</div>
                                </div>
                                <span class="text-xs font-bold text-[#8C2518]" x-text="sieManagerOpen ? 'Tutup' : 'Kelola SIE'"></span>
                            </button>

                            <div x-show="sieManagerOpen" x-cloak class="px-5 pb-5 pt-3 border-t border-[#F2ECE0] space-y-4">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($memberDivisions as $mDiv)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-xs font-semibold text-[#0B2538]">
                                            <span>{{ $mDiv->name }}</span>
                                            @if ($canEditPlotting)
                                                <form action="{{ route('dashboard.plotting.divisions.destroy', $mDiv) }}" method="POST" class="inline"
                                                    data-confirm="Hapus divisi SIE {{ $mDiv->name }}?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-[#8C2518] hover:text-red-800 font-bold cursor-pointer" aria-label="Hapus {{ $mDiv->name }}">&times;</button>
                                                </form>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>

                                @if ($canEditPlotting)
                                    <form action="{{ route('dashboard.plotting.divisions.store') }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                        @csrf
                                        <input type="text" name="name" required placeholder="Tambah nama SIE baru (mis. SIE Konsumsi)..."
                                            class="flex-1 rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-xs">
                                        <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer shrink-0">+ Tambah SIE</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- TAB 2: PENETAPAN (Per Proker & Per Divisi, Prioritas & Alihkan) -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'assignments'" x-cloak class="space-y-5">
                <!-- Banner Status Tahap Aktif di Penetapan -->
                @if (in_array($stage, [\App\Models\PlottingWindow::STAGE_NOT_STARTED, \App\Models\PlottingWindow::STAGE_PEMILIHAN], true))
                    <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-3 text-xs sm:text-sm text-[#0B2538] leading-relaxed">
                        <strong>{{ $stageLabel }}:</strong> BPH hanya melihat pilihan masuk untuk proker plotting mandiri. Penetapan SIE, pengalihan, dan penempatan manual aktif otomatis setelah jadwal pemilihan selesai (Tahap 2: Penetapan). Pengaturan BPH Proker dan proker penunjukan langsung tetap dapat dilakukan.
                    </div>
                @elseif ($stage === \App\Models\PlottingWindow::STAGE_PENETAPAN)
                    <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs sm:text-sm text-amber-950 leading-relaxed">
                        <strong>Tahap 2: Penetapan aktif.</strong> Pilihan peserta sudah terkunci. Draft peserta dianggap belum mengisi (gunakan <em>Tempatkan Manual</em>). Hasil penetapan dan notifikasi ditahan sampai Anda menekan <strong>Umumkan hasil</strong> di tab Pengaturan.
                    </div>
                @elseif ($stage === \App\Models\PlottingWindow::STAGE_PENGUMUMAN)
                    <div class="rounded-2xl bg-[#0B2538]/5 border border-[#0B2538]/20 px-4 py-3 text-xs sm:text-sm text-[#0B2538] leading-relaxed">
                        <strong>Tahap 3: Pengumuman (Final).</strong> Hasil telah diumumkan ke peserta. Koreksi penetapan hanya dapat dilakukan oleh BPH Inti / Admin, wajib menyertakan alasan koreksi, tercatat di log aktivitas, dan otomatis memberi tahu peserta terdampak.
                    </div>
                @endif

                @if (($announcementSummary['draft_originated_count'] ?? 0) > 0)
                    <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-xs text-[#8C2518] font-semibold">
                        Perhatian: Ada {{ $announcementSummary['draft_originated_count'] }} penetapan existing yang berasal dari pilihan Draft sebelum aturan 3 tahap berlaku. Data dibiarkan tetap aman dan ditandai <em>Berasal dari Draft - Perlu Tinjau</em> di daftar bawah.
                    </div>
                @endif

                <!-- Filter Bar Penetapan -->
                <div class="dash-card rounded-2xl p-4 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
                    <select x-model="filterProker" class="rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs font-semibold text-[#0B2538]">
                        <option value="">Semua Proker</option>
                        @foreach ($prokers as $pOpt)
                            <option value="{{ $pOpt->id }}">{{ $pOpt->name }}</option>
                        @endforeach
                    </select>
                    <select x-model="filterStatus" class="rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs font-semibold text-[#0B2538]">
                        <option value="all">Semua Status</option>
                        <option value="diajukan">Menunggu Penetapan</option>
                        <option value="ditetapkan">Sudah Ditetapkan</option>
                    </select>
                    <input type="search" x-model="searchQuery" placeholder="Cari nama atau NIM peserta..."
                        class="flex-1 min-w-[200px] rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-xs">
                </div>

                @if ($assignmentGroups->isEmpty())
                    <div class="dash-card rounded-3xl p-8 text-center text-xs sm:text-sm text-[#5F6368]">
                        Belum ada pengajuan atau panitia SIE pada periode ini.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($assignmentGroups as $group)
                            @php $grpProker = $group['proker']; @endphp
                            <section x-show="filterProker === '' || String(filterProker) === '{{ $grpProker->id }}'"
                                class="dash-card rounded-3xl overflow-hidden">
                                <div class="px-5 py-3.5 bg-[#FAF5EB] border-b border-[#EDE6D6] flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-display text-base font-extrabold text-[#0B2538]">{{ $grpProker->name }}</h3>
                                        @if ($group['pending_count'] > 0)
                                            <span class="dash-badge dash-badge-warning text-[10.5px]">{{ $group['pending_count'] }} menunggu</span>
                                        @endif
                                        <span class="text-xs text-[#5F6368]">Ditetapkan: <strong class="text-[#0B2538]">{{ $group['official_count'] }}</strong></span>
                                    </div>
                                    @if ($grpProker->allow_first_period_co)
                                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#DDD4C0] text-[10.5px] font-bold text-[#0B2538]">CO Periode 1 Diizinkan</span>
                                    @endif
                                </div>

                                <div class="divide-y divide-[#EDE6D6]">
                                    @foreach ($group['divisions'] as $divGroup)
                                        @if ($divGroup['candidates']->isEmpty())
                                            @continue
                                        @endif
                                        <div class="p-4 sm:p-5 space-y-3">
                                            <!-- Header Divisi SIE: Kursi Terisi & Peringatan Kelebihan Kuota -->
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h4 class="font-display text-sm font-extrabold text-[#0B2538]">{{ $divGroup['division']->name }}</h4>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $divGroup['is_over_quota'] ? 'bg-[#F9ECEA] text-[#8C2518] border border-[#8C2518]/25' : 'bg-[#F2ECE0] text-[#102332]' }}">
                                                        Terisi {{ $divGroup['filled_count'] }} / {{ $divGroup['quota'] }} kursi
                                                    </span>
                                                    @if ($divGroup['is_over_quota'])
                                                        <span class="px-2.5 py-0.5 rounded-full bg-[#8C2518] text-white text-[10.5px] font-extrabold">
                                                            Kelebihan kuota!
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="text-[11px] text-[#5F6368]">Urutan: prioritas, lalu terpenuhi paling sedikit</span>
                                            </div>

                                            <!-- Daftar Kandidat pada SIE ini -->
                                            <div class="space-y-2">
                                                @foreach ($divGroup['candidates'] as $cand)
                                                    @php
                                                        $member = $cand['member'];
                                                        $haystack = mb_strtolower(($member->name ?? '').' '.($member->nim ?? '').' '.$grpProker->name.' '.$divGroup['division']->name);
                                                        $canActOnRow = $canEditPlotting && (
                                                            in_array($stage, [\App\Models\PlottingWindow::STAGE_PENETAPAN, \App\Models\PlottingWindow::STAGE_PENGUMUMAN], true)
                                                            || ! $grpProker->is_self_plotting_open
                                                        );
                                                    @endphp
                                                    <div x-data="{
                                                            initialLevel: @js($member->level === \App\Enums\ProkerMemberLevel::Co ? 'co' : 'anggota'),
                                                            level: @js($member->level === \App\Enums\ProkerMemberLevel::Co ? 'co' : 'anggota'),
                                                            status: @js($member->status->value),
                                                            isDraft: @js($member->isDraft()),
                                                            saving: false,
                                                            errorMsg: '',
                                                            haystack: @js($haystack),
                                                            visible() {
                                                                if (filterStatus !== 'all' && this.status !== filterStatus) return false;
                                                                const q = searchQuery.trim().toLowerCase();
                                                                if (q !== '' && !this.haystack.includes(q)) return false;
                                                                return true;
                                                            },
                                                            async saveRow(nextStatus) {
                                                                if (this.saving) return;
                                                                const hasHigher = @js((bool) $cand['has_higher_priority_waiting']);
                                                                if (isAnnounced) {
                                                                    openCorrectionModal({
                                                                        action: @js(route('dashboard.plotting.assignments.update', $member)),
                                                                        proker_id: {{ $grpProker->id }},
                                                                        proker_division_id: {{ $divGroup['division']->id }},
                                                                        level: this.level,
                                                                        status: nextStatus,
                                                                        name: @js($member->name),
                                                                    });
                                                                    return;
                                                                }
                                                                if (nextStatus === 'ditetapkan' && this.status !== 'ditetapkan' && hasHigher) {
                                                                    openOverrideModal({
                                                                        action: @js(route('dashboard.plotting.assignments.update', $member)),
                                                                        proker_id: {{ $grpProker->id }},
                                                                        proker_division_id: {{ $divGroup['division']->id }},
                                                                        level: this.level,
                                                                        name: @js($member->name),
                                                                        priority: @js($member->priority),
                                                                    });
                                                                    return;
                                                                }
                                                                this.saving = true;
                                                                this.errorMsg = '';
                                                                try {
                                                                    const fd = new FormData();
                                                                    fd.append('_method', 'PATCH');
                                                                    fd.append('proker_id', '{{ $grpProker->id }}');
                                                                    fd.append('proker_division_id', '{{ $divGroup['division']->id }}');
                                                                    fd.append('level', this.level);
                                                                    fd.append('status', nextStatus);
                                                                    const res = await fetch(@js(route('dashboard.plotting.assignments.update', $member)), {
                                                                        method: 'POST',
                                                                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                                                        body: fd,
                                                                    });
                                                                    const data = await res.json().catch(() => ({}));
                                                                    if (!res.ok) {
                                                                        if (data.requires_correction_reason) {
                                                                            openCorrectionModal({
                                                                                action: @js(route('dashboard.plotting.assignments.update', $member)),
                                                                                proker_id: {{ $grpProker->id }},
                                                                                proker_division_id: {{ $divGroup['division']->id }},
                                                                                level: this.level,
                                                                                status: nextStatus,
                                                                                name: @js($member->name),
                                                                            });
                                                                            return;
                                                                        }
                                                                        if (data.requires_override_reason) {
                                                                            openOverrideModal({
                                                                                action: @js(route('dashboard.plotting.assignments.update', $member)),
                                                                                proker_id: {{ $grpProker->id }},
                                                                                proker_division_id: {{ $divGroup['division']->id }},
                                                                                level: this.level,
                                                                                name: @js($member->name),
                                                                                priority: @js($member->priority),
                                                                            });
                                                                            return;
                                                                        }
                                                                        this.errorMsg = data.message || 'Gagal menyimpan perubahan.';
                                                                        return;
                                                                    }
                                                                    this.reloadPreservingState();
                                                                } catch {
                                                                    this.errorMsg = 'Koneksi terputus.';
                                                                } finally {
                                                                    this.saving = false;
                                                                }
                                                            }
                                                        }"
                                                        x-show="visible()"
                                                        class="rounded-2xl bg-[#FAF8F4] border border-[#EDE6D6] px-3.5 py-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                                                        <div class="min-w-0 space-y-0.5">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                @if ($member->priority)
                                                                    <span class="px-1.5 py-0.5 rounded-md bg-[#0B2538] text-white font-mono text-[10px] font-bold" title="Prioritas pilihan">
                                                                        #{{ $member->priority }}
                                                                    </span>
                                                                @endif
                                                                <span class="font-bold text-sm text-[#0B2538]">{{ $member->name }}</span>
                                                                @if ($member->wants_co)
                                                                    <span class="px-2 py-0.5 rounded-full bg-[#F9ECEA] border border-[#8C2518]/20 text-[#8C2518] text-[10px] font-extrabold">Minat CO</span>
                                                                @endif
                                                                @if ($member->isDraft())
                                                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-extrabold">Draft (Dianggap belum mengisi)</span>
                                                                @endif
                                                                @if ($cand['is_draft_originated'] ?? false)
                                                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-950 text-[10px] font-extrabold">Berasal dari Draft - Perlu Tinjau</span>
                                                                @endif
                                                                @if ($member->status === \App\Enums\ProkerAssignmentStatus::Ditetapkan)
                                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold">
                                                                        Ditetapkan ({{ $member->level === \App\Enums\ProkerMemberLevel::Co ? 'CO' : 'Anggota' }})
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-[#5F6368]">
                                                                <span class="font-mono">{{ $member->nim }}</span>
                                                                <span>|</span>
                                                                <span>Periode {{ $cand['tenure'] }}</span>
                                                                <span>|</span>
                                                                <span>Terpenuhi {{ $cand['fulfilled_count'] }}/{{ $window->max_prokers }}</span>
                                                            </div>
                                                            @if (filled($member->priority_override_reason))
                                                                <div class="text-[11px] text-[#0B2538] bg-[#EFE8DA]/70 rounded-lg px-2 py-1 mt-1">
                                                                    <strong>Alasan mendahului prioritas:</strong> {{ $member->priority_override_reason }}
                                                                </div>
                                                            @endif
                                                            @if (filled($member->note) && str_starts_with($member->note, 'Ditempatkan otomatis'))
                                                                <div class="text-[11px] text-[#5F6368] bg-[#F2ECE0]/80 rounded-lg px-2 py-1 mt-1">
                                                                    {{ $member->note }}
                                                                </div>
                                                            @endif
                                                            <p x-show="errorMsg" x-cloak class="text-[11px] font-semibold text-[#8C2518] mt-1" x-text="errorMsg"></p>
                                                        </div>

                                                        @if ($canActOnRow)
                                                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                                                @if ($member->isDraft() && $stage === \App\Models\PlottingWindow::STAGE_PENETAPAN)
                                                                    <button type="button"
                                                                        @click="openManualAssignModal({{ (int) $member->user_id }}, @js($member->name))"
                                                                        class="dash-btn-sm dash-btn-outline cursor-pointer">
                                                                        Tempatkan Manual
                                                                    </button>
                                                                @else
                                                                    <select x-model="level" title="Jabatan"
                                                                        class="rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0B2538]">
                                                                        <option value="anggota">Anggota</option>
                                                                        <option value="co" @disabled(! $cand['can_be_co'])>
                                                                            CO{{ ! $cand['can_be_co'] ? ' (P1 nonaktif)' : '' }}
                                                                        </option>
                                                                    </select>

                                                                    @if ($member->status !== \App\Enums\ProkerAssignmentStatus::Ditetapkan)
                                                                        <button type="button" @click="saveRow('ditetapkan')" :disabled="saving"
                                                                            class="dash-btn-sm dash-btn-secondary cursor-pointer disabled:opacity-50">
                                                                            {{ $isAnnounced ? 'Koreksi: Tetapkan' : 'Tetapkan' }}
                                                                        </button>
                                                                    @else
                                                                        <button type="button" x-show="level !== initialLevel" x-cloak @click="saveRow('ditetapkan')" :disabled="saving"
                                                                            class="dash-btn-sm dash-btn-outline cursor-pointer disabled:opacity-50">
                                                                            {{ $isAnnounced ? 'Koreksi Posisi' : 'Simpan Posisi' }}
                                                                        </button>
                                                                    @endif

                                                                    <button type="button"
                                                                        @click="openTransferModal({
                                                                            action: @js(route('dashboard.plotting.assignments.update', $member)),
                                                                            name: @js($member->name),
                                                                            proker_id: {{ $grpProker->id }},
                                                                            proker_name: @js($grpProker->name),
                                                                            division_name: @js($divGroup['division']->name),
                                                                            level: level,
                                                                            other_choices: @js($cand['other_choices']),
                                                                        })"
                                                                        class="dash-btn-sm dash-btn-outline cursor-pointer">
                                                                        Alihkan
                                                                    </button>

                                                                    @if ($member->status !== \App\Enums\ProkerAssignmentStatus::Ditolak)
                                                                        <button type="button" @click="saveRow('ditolak')" :disabled="saving"
                                                                            class="dash-btn-sm dash-btn-danger cursor-pointer disabled:opacity-50">
                                                                            Tolak
                                                                        </button>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                        @elseif ($canEditPlotting)
                                                            <span class="text-[11px] font-semibold text-[#5F6368] shrink-0">Pantau (Tahap Pemilihan)</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endif

                <!-- Daftar Belum Mengisi & Masih Draft (Terlipat Default) -->
                @if (($notYetFilledUsers ?? collect())->isNotEmpty() || ($draftOnlyUsers ?? collect())->isNotEmpty())
                    <div x-data="{ unfilledOpen: false }" class="dash-card rounded-3xl overflow-hidden bg-[#FAF8F4]">
                        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-2.5">
                            <button type="button" @click="unfilledOpen = !unfilledOpen"
                                class="flex-1 min-w-0 flex items-center justify-between gap-3 text-left cursor-pointer"
                                :aria-expanded="unfilledOpen">
                                <div class="min-w-0">
                                    <h3 class="font-display text-sm font-extrabold text-[#0B2538]">
                                        Belum Mengisi Plotting ({{ ($notYetFilledUsers ?? collect())->count() }})
                                        @if (($draftOnlyUsers ?? collect())->isNotEmpty())
                                            <span class="font-sans text-xs font-semibold text-amber-800 ml-1">| {{ $draftOnlyUsers->count() }} Draft</span>
                                        @endif
                                    </h3>
                                </div>
                                <span class="text-xs font-bold text-[#8C2518] shrink-0" x-text="unfilledOpen ? 'Tutup' : 'Lihat daftar'"></span>
                            </button>
                            @if ($canEditPlotting && $stage === \App\Models\PlottingWindow::STAGE_PENETAPAN)
                                <button type="button" @click="openAutoFillPreview()"
                                    class="dash-btn-sm dash-btn-secondary cursor-pointer shrink-0">
                                    Isi Otomatis...
                                </button>
                            @endif
                        </div>

                        <div x-show="unfilledOpen" x-cloak class="px-5 pb-5 pt-2 border-t border-[#EDE6D6] space-y-3">
                            @if (($notYetFilledUsers ?? collect())->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($notYetFilledUsers as $unfilled)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-[#DDD4C0] text-xs font-semibold text-[#102332]">
                                            <span>{{ $unfilled->name }}</span>
                                            @if ($canEditPlotting && in_array($stage, [\App\Models\PlottingWindow::STAGE_PENETAPAN, \App\Models\PlottingWindow::STAGE_PENGUMUMAN], true))
                                                <button type="button" @click="openManualAssignModal({{ $unfilled->id }}, @js($unfilled->name))"
                                                    class="text-[10.5px] font-extrabold text-[#8C2518] hover:underline cursor-pointer">
                                                    + Tempatkan
                                                </button>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            @if (($draftOnlyUsers ?? collect())->isNotEmpty())
                                <div class="pt-2 border-t border-[#EDE6D6] space-y-1.5">
                                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">Masih Draft (Belum Dikirim - Dianggap Belum Mengisi)</div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($draftOnlyUsers as $draftUser)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">
                                                <span>{{ $draftUser->name }}</span>
                                                @if ($canEditPlotting && in_array($stage, [\App\Models\PlottingWindow::STAGE_PENETAPAN, \App\Models\PlottingWindow::STAGE_PENGUMUMAN], true))
                                                    <button type="button" @click="openManualAssignModal({{ $draftUser->id }}, @js($draftUser->name))"
                                                        class="text-[10.5px] font-extrabold text-[#8C2518] hover:underline cursor-pointer">
                                                        + Tempatkan
                                                    </button>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- ========================================================= -->
            <!-- TAB 3: PEMERATAAN (Daftar Default + Filter Kurang/Cukup + Matriks) -->
            <!-- ========================================================= -->
            <div x-show="activeTab === 'matrix'" x-cloak>
                @if (($activityRecap ?? collect())->isNotEmpty())
                    <div class="dash-card rounded-3xl overflow-hidden">
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-display text-base font-extrabold text-[#0B2538]">Pemerataan Kepanitiaan</h2>
                                <p class="text-xs text-[#5F6368]">
                                    {{ $activityRecap->where('meets_min', false)->count() }} kurang dari batas minimal {{ $window->min_prokers }} proker
                                    | {{ $activityRecap->where('meets_min', true)->count() }} sudah cukup
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <!-- Filter Kurang / Cukup (aktif di mode Daftar) -->
                                <div x-show="recapView === 'list'" class="inline-flex items-center p-1 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-xs">
                                    <button type="button" @click="recapFilter = 'all'"
                                        :class="recapFilter === 'all' ? 'bg-[#0B2538] text-white' : 'text-[#5F6368] hover:text-[#102332]'"
                                        class="px-3 py-1 rounded-full font-bold transition cursor-pointer">Semua</button>
                                    <button type="button" @click="recapFilter = 'under'"
                                        :class="recapFilter === 'under' ? 'bg-[#8C2518] text-white' : 'text-[#5F6368] hover:text-[#102332]'"
                                        class="px-3 py-1 rounded-full font-bold transition cursor-pointer">Kurang</button>
                                    <button type="button" @click="recapFilter = 'enough'"
                                        :class="recapFilter === 'enough' ? 'bg-emerald-700 text-white' : 'text-[#5F6368] hover:text-[#102332]'"
                                        class="px-3 py-1 rounded-full font-bold transition cursor-pointer">Cukup</button>
                                </div>

                                <!-- Switcher Daftar (Default) vs Matriks -->
                                <div class="inline-flex items-center p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70 text-xs">
                                    <button type="button" @click="recapView = 'list'"
                                        :class="recapView === 'list' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                                        class="px-3 py-1 rounded-full font-bold transition cursor-pointer">Daftar</button>
                                    <button type="button" @click="recapView = 'matrix'"
                                        :class="recapView === 'matrix' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                                        class="px-3 py-1 rounded-full font-bold transition cursor-pointer">Matriks</button>
                                </div>
                            </div>
                        </div>

                        <!-- Mode 1 (Default): Daftar Pemerataan -->
                        <div x-show="recapView === 'list'" class="border-t border-[#F2ECE0] overflow-x-auto">
                            <table class="dash-table">
                                <thead class="dash-thead">
                                    <tr>
                                        <th class="dash-th">Pengurus</th>
                                        <th class="dash-th text-center">Proker</th>
                                        <th class="dash-th">Daftar Kepanitiaan</th>
                                        <th class="dash-th">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#F2ECE0]">
                                    @foreach ($activityRecap as $row)
                                        <tr class="dash-tr"
                                            x-show="recapFilter === 'all' || (recapFilter === 'under' && !{{ $row['meets_min'] ? 'true' : 'false' }}) || (recapFilter === 'enough' && {{ $row['meets_min'] ? 'true' : 'false' }})">
                                            <td class="dash-td" data-label="Pengurus">
                                                <a href="{{ route('dashboard.account.member', $row['user']) }}" class="font-bold text-[#0B2538] hover:text-[#8C2518] hover:underline">
                                                    {{ $row['user']->name }}
                                                </a>
                                                <div class="text-xs text-[#5F6368] font-mono">{{ $row['user']->nim ?: '-' }}</div>
                                            </td>
                                            <td class="dash-td text-center whitespace-nowrap" data-label="Proker">
                                                <span class="font-extrabold text-[#0B2538]">{{ $row['total_count'] }} / {{ $window->max_prokers }}</span>
                                                @if (($row['non_limit_count'] ?? 0) > 0)
                                                    <div class="text-[10.5px] font-semibold text-[#5F6368]">+{{ $row['non_limit_count'] }} non-batas</div>
                                                @endif
                                            </td>
                                            <td class="dash-td" data-label="Kepanitiaan">
                                                <div class="flex flex-wrap gap-1.5">
                                                    @forelse ($row['items'] as $item)
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $item['level'] === \App\Enums\ProkerMemberLevel::BphProker ? 'bg-[#8C2518] text-white' : ($item['status'] === \App\Enums\ProkerAssignmentStatus::Ditetapkan ? 'bg-[#0B2538]/10 text-[#0B2538]' : 'bg-[#FAF5EB] text-[#5F6368] border border-[#DDD4C0]') }}">
                                                            {{ $item['proker_name'] }}@if ($item['division_name']) ({{ $item['division_name'] }}) @endif
                                                        </span>
                                                    @empty
                                                        @if (($row['excluded_items'] ?? collect())->isEmpty())
                                                            <span class="text-xs text-[#5F6368] italic">Belum mengambil proker</span>
                                                        @endif
                                                    @endforelse
                                                    @foreach (($row['excluded_items'] ?? collect()) as $exItem)
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F2ECE0] text-[#5F6368] border border-[#DDD4C0]"
                                                            title="Tidak dihitung ke batas proker">
                                                            {{ $exItem['proker_name'] }}@if ($exItem['division_name']) ({{ $exItem['division_name'] }}) @endif (non-batas)
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="dash-td whitespace-nowrap" data-label="Status">
                                                @if (! $row['meets_min'])
                                                    @php $shortfall = max(1, (int) $window->min_prokers - (int) $row['total_count']); @endphp
                                                    <span class="dash-badge dash-badge-danger">Kurang {{ $shortfall }}</span>
                                                @elseif ($row['at_max'])
                                                    <span class="dash-badge dash-badge-info">Penuh</span>
                                                @else
                                                    <span class="dash-badge dash-badge-success">Cukup</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Mode 2: Matriks Alokasi (Dipertahankan) -->
                        <div x-show="recapView === 'matrix'" x-cloak class="border-t border-[#F2ECE0]">
                            <div class="px-5 py-2.5 bg-[#FAF8F4] border-b border-[#F2ECE0] flex flex-wrap items-center gap-3 text-[11px] text-[#5F6368]">
                                <span class="font-bold text-[#0B2538]">Keterangan:</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#8C2518]"></span> BPH Proker</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#0B2538]"></span> CO Divisi</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Anggota SIE</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full border border-dashed border-[#8C2518] bg-[#FAF5EB]"></span> Menunggu ACC</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-xs border-collapse" data-no-card-mobile>
                                    <thead class="bg-[#FAF5EB] text-[#0B2538]">
                                        <tr>
                                            <th class="sticky left-0 z-10 bg-[#FAF5EB] px-4 py-3 text-left font-bold border-b border-r border-[#EDE6D6] min-w-[200px]">Pengurus</th>
                                            @foreach ($prokers as $colProker)
                                                <th class="px-3 py-3 text-center font-bold border-b border-[#EDE6D6] min-w-[115px] align-top">
                                                    <div class="leading-snug">{{ $colProker->name }}</div>
                                                    @if (! ($colProker->counts_toward_plotting_limit ?? true))
                                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-[#EFE8DA] text-[9.5px] font-semibold text-[#5F6368]">Non-batas</span>
                                                    @endif
                                                </th>
                                            @endforeach
                                            <th class="px-3 py-3 text-center font-bold border-b border-l border-[#EDE6D6] whitespace-nowrap">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#F2ECE0] bg-white">
                                        @foreach ($activityRecap as $row)
                                            <tr class="hover:bg-[#FAF8F4]/70">
                                                <td class="sticky left-0 z-10 bg-white px-4 py-2.5 border-r border-[#EDE6D6] align-middle">
                                                    <a href="{{ route('dashboard.account.member', $row['user']) }}" class="font-bold text-[#0B2538] hover:text-[#8C2518] hover:underline leading-snug">
                                                        {{ $row['user']->name }}
                                                    </a>
                                                    <div class="text-[11px] text-[#5F6368] font-mono">{{ $row['user']->nim ?: '-' }}</div>
                                                </td>
                                                @foreach ($prokers as $colProker)
                                                    @php
                                                        $cell = ($row['by_proker'] ?? collect())->get($colProker->id);
                                                        $cellLabel = null;
                                                        $cellClass = '';
                                                        if ($cell) {
                                                            $shortDiv = preg_replace('/^SIE\.?\s*/i', '', (string) ($cell['division_name'] ?? 'Panitia'));
                                                            $isPending = $cell['status'] === \App\Enums\ProkerAssignmentStatus::Diajukan;
                                                            if ($cell['level'] === \App\Enums\ProkerMemberLevel::BphProker) {
                                                                $cellLabel = $shortDiv;
                                                                $cellClass = 'bg-[#8C2518] text-white';
                                                            } elseif ($cell['level'] === \App\Enums\ProkerMemberLevel::Co) {
                                                                $cellLabel = 'CO '.$shortDiv;
                                                                $cellClass = $isPending
                                                                    ? 'bg-[#FAF5EB] text-[#0B2538] border border-dashed border-[#0B2538]/50'
                                                                    : 'bg-[#0B2538] text-white';
                                                            } else {
                                                                $cellLabel = $shortDiv;
                                                                $cellClass = $isPending
                                                                    ? 'bg-[#FAF5EB] text-[#5F6368] border border-dashed border-[#8C2518]/45'
                                                                    : 'bg-emerald-50 text-emerald-800 border border-emerald-200';
                                                            }
                                                        }
                                                    @endphp
                                                    <td class="px-2 py-2.5 text-center align-middle">
                                                        @if ($cellLabel)
                                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10.5px] font-bold whitespace-nowrap {{ $cellClass }}">
                                                                {{ $cellLabel }}
                                                            </span>
                                                        @else
                                                            <span class="text-[#DDD4C0]">—</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td class="px-3 py-2.5 text-center font-extrabold border-l border-[#EDE6D6] whitespace-nowrap {{ ! $row['meets_min'] ? 'text-[#8C2518]' : ($row['at_max'] ? 'text-[#0B2538]' : 'text-emerald-700') }}">
                                                    {{ $row['total_count'] }} / {{ $window->max_prokers }}
                                                    @if (($row['non_limit_count'] ?? 0) > 0)
                                                        <div class="text-[10px] font-semibold text-[#5F6368]">+{{ $row['non_limit_count'] }} non-batas</div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- ========================================================= -->
            <!-- MODAL: KELOLA KUOTA, BPH PROKER & CO PERIODE 1 PER PROKER -->
            <!-- ========================================================= -->
            @foreach ($prokers as $proker)
                @php
                    $quotaByDiv = $proker->quotas->keyBy('proker_division_id');
                    $bphCurrent = $proker->prokerUsers
                        ->where('level', \App\Enums\ProkerMemberLevel::BphProker)
                        ->keyBy(fn ($pu) => $pu->prokerDivision?->slug);
                    $prokerDivList = $memberDivisions->merge($customDivisionsByProker->get($proker->id, collect()))->unique('id')->values();
                @endphp
                <template x-teleport="body">
                    <div x-show="manageProkerId === {{ $proker->id }}" x-cloak x-transition.opacity.duration.150ms
                        class="fixed inset-0 !m-0 z-[85] flex items-end sm:items-center justify-center bg-[#0B2538]/30 sm:p-4"
                        @click.self="manageProkerId = null"
                        role="dialog" aria-modal="true" aria-label="Kelola {{ $proker->name }}">
                        <form action="{{ route('dashboard.plotting.prokers.save-all', $proker) }}" method="POST"
                            x-data="{ allowsExt: @js((bool) $proker->allows_external_committee) }"
                            class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden">
                            @csrf
                            @method('PUT')
                            <div class="px-5 sm:px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between gap-2 shrink-0">
                                <div>
                                    <h3 class="font-display text-lg font-extrabold text-[#0B2538]">Kelola {{ $proker->name }}</h3>
                                    <p class="text-xs text-[#5F6368]">Atur BPH Proker, kuota SIE, dan kebijakan CO periode 1.</p>
                                </div>
                                <button type="button" @click="manageProkerId = null"
                                    class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                            </div>

                            <div class="px-5 sm:px-6 py-4 overflow-y-auto flex-1 space-y-5">
                                <!-- Pengaturan Mode & CO Periode 1 -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    <label class="flex items-center gap-2 rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] px-3 py-2.5 cursor-pointer">
                                        <input type="checkbox" name="is_self_plotting_open" value="1" @checked($proker->is_self_plotting_open) @disabled(! $canEditPlotting)>
                                        <span class="font-semibold text-[#102332]">Buka pilihan mandiri</span>
                                    </label>
                                    <label class="flex items-center gap-2 rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] px-3 py-2.5 cursor-pointer">
                                        <input type="checkbox" name="counts_toward_plotting_limit" value="1" @checked($proker->counts_toward_plotting_limit ?? true) @disabled(! $canEditPlotting)>
                                        <span class="font-semibold text-[#102332]">Hitung ke batas proker</span>
                                    </label>
                                    <label class="flex items-center gap-2 rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] px-3 py-2.5 cursor-pointer">
                                        <input type="checkbox" name="allows_external_committee" value="1" x-model="allowsExt" @disabled(! $canEditPlotting)>
                                        <span class="font-semibold text-[#102332]">Buka Panitia Eksternal</span>
                                    </label>
                                    <label class="flex items-center gap-2 rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] px-3 py-2.5 cursor-pointer">
                                        <input type="checkbox" name="second_year_only" value="1" @checked((bool) $proker->allowed_year_entry) @disabled(! $canEditPlotting)>
                                        <span class="font-semibold text-[#102332]">Khusus pengurus periode 2</span>
                                    </label>
                                    <label class="sm:col-span-2 flex items-center gap-2 rounded-xl bg-[#FAF5EB] border border-[#DDD4C0] px-3 py-2.5 cursor-pointer">
                                        <input type="hidden" name="allow_first_period_co" value="0">
                                        <input type="checkbox" name="allow_first_period_co" value="1" @checked((bool) $proker->allow_first_period_co) @disabled(! $canEditPlotting)>
                                        <span class="font-bold text-[#0B2538]">Izinkan CO periode 1 pada proker ini (default mati)</span>
                                    </label>
                                </div>

                                <!-- 3 Slot BPH Proker -->
                                <div class="space-y-2.5">
                                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#5F6368]">BPH Proker</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        @foreach ($bphSlots as $field => $slot)
                                            @php $currentBphUserId = $bphCurrent->get($slot['slug'])?->user_id; @endphp
                                            <div>
                                                <label class="block text-[11px] font-bold text-[#102332] mb-1">{{ $slot['label'] }}</label>
                                                <select name="{{ $field }}" @disabled(! $canEditPlotting)
                                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-2 text-xs disabled:opacity-70">
                                                    <option value="">-- Belum dipilih --</option>
                                                    @foreach ($eligibleBphUsers as $bphOpt)
                                                        <option value="{{ $bphOpt->id }}" @selected($currentBphUserId === $bphOpt->id)>
                                                            {{ $bphOpt->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Kuota per SIE -->
                                <div class="space-y-2.5">
                                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#5F6368]">Kuota Divisi SIE</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        @foreach ($prokerDivList as $pDiv)
                                            @php $qRow = $quotaByDiv->get($pDiv->id); @endphp
                                            <div class="rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] p-3 space-y-2">
                                                <div class="text-xs font-bold text-[#0B2538]">{{ $pDiv->name }}</div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-[10.5px] text-[#5F6368] mb-0.5">Internal</label>
                                                        <input type="number" name="quotas[{{ $pDiv->id }}]" min="0" max="200" @disabled(! $canEditPlotting)
                                                            value="{{ (int) ($qRow?->quota ?? 0) }}"
                                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                                    </div>
                                                    <div x-show="allowsExt">
                                                        <label class="block text-[10.5px] text-[#5F6368] mb-0.5">Eksternal</label>
                                                        <input type="number" name="external_quotas[{{ $pDiv->id }}]" min="0" max="200" @disabled(! $canEditPlotting)
                                                            value="{{ (int) ($qRow?->external_quota ?? 0) }}"
                                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="px-5 sm:px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2 shrink-0">
                                <button type="button" @click="manageProkerId = null" class="dash-btn-sm dash-btn-outline cursor-pointer">Tutup</button>
                                @if ($canEditPlotting)
                                    <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer">Simpan Proker</button>
                                @endif
                            </div>
                        </form>
                    </div>
                </template>
            @endforeach

            <!-- ========================================================= -->
            <!-- MODAL: KONFIRMASI RESET (Wajib Ketik "RESET" + Rincian Jumlah) -->
            <!-- ========================================================= -->
            <template x-teleport="body">
                <div x-show="resetModalOpen" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                    @click.self="resetModalOpen = false"
                    role="dialog" aria-modal="true" aria-label="Konfirmasi Reset Plotting">
                    <form action="{{ route('dashboard.plotting.reset') }}" method="POST"
                        class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-md overflow-hidden">
                        @csrf
                        <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">

                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between">
                            <h3 class="font-display text-lg font-extrabold text-[#8C2518]">Reset Plotting Periode</h3>
                            <button type="button" @click="resetModalOpen = false"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                        </div>

                        <div class="px-6 py-4 space-y-4 text-xs sm:text-sm text-[#5F6368]">
                            <p class="leading-relaxed">
                                Tindakan ini akan <strong class="text-[#8C2518]">menghapus seluruh data plotting termasuk BPH Proker</strong>, panitia SIE yang sudah ditetapkan, serta semua pengajuan dan draft pada periode <strong>{{ $activePeriod->name }}</strong>.
                            </p>

                            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/20 p-3.5 text-xs text-[#8C2518] space-y-1">
                                <div class="font-extrabold">Data yang akan dihapus ({{ $resetSummary['total'] }} baris):</div>
                                <div>BPH Proker: <strong>{{ $resetSummary['bph'] }}</strong></div>
                                <div>Panitia SIE Ditetapkan: <strong>{{ $resetSummary['sie_official'] }}</strong></div>
                                <div>Pengajuan &amp; Draft: <strong>{{ $resetSummary['pending'] }}</strong></div>
                            </div>

                            <div class="space-y-1.5">
                                <label for="confirm-reset-input" class="block text-xs font-bold text-[#102332]">
                                    Ketik <span class="font-mono text-[#8C2518]">RESET</span> untuk melanjutkan:
                                </label>
                                <input id="confirm-reset-input" type="text" name="confirm_text" x-model="resetConfirmText" required autocomplete="off"
                                    placeholder="RESET"
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-sm font-mono uppercase">
                            </div>
                        </div>

                        <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2">
                            <button type="button" @click="resetModalOpen = false" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                            <button type="submit" :disabled="resetConfirmText.trim() !== 'RESET'"
                                class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                Hapus Semua Plotting
                            </button>
                        </div>
                    </form>
                </div>
            </template>

            <!-- ========================================================= -->
            <!-- MODAL: ISI OTOMATIS (PRATINJAU BELUM MENGISI / DRAFT) -->
            <!-- ========================================================= -->
            @if ($canEditPlotting && $stage === \App\Models\PlottingWindow::STAGE_PENETAPAN)
                <template x-teleport="body">
                    <div x-show="autoFillModalOpen" x-cloak x-transition.opacity.duration.150ms
                        class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                        @click.self="autoFillModalOpen = false"
                        role="dialog" aria-modal="true" aria-label="Pratinjau Isi Otomatis">
                        <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden">
                            <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between shrink-0">
                                <div>
                                    <h3 class="font-display text-lg font-extrabold text-[#0B2538]">Isi Otomatis (Belum Mengisi &amp; Draft)</h3>
                                    <p class="text-xs text-[#5F6368]">Mengisi kursi SIE paling kosong sebagai Anggota sambil mematuhi seluruh aturan kuota &amp; batas proker.</p>
                                </div>
                                <button type="button" @click="autoFillModalOpen = false"
                                    class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                            </div>

                            <div class="px-6 py-4 overflow-y-auto flex-1 space-y-3 text-xs">
                                <div x-show="autoFillLoading" class="py-8 text-center text-[#5F6368] font-semibold">
                                    Menghitung usulan penempatan otomatis...
                                </div>

                                <div x-show="!autoFillLoading && autoFillError" x-cloak
                                    class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3.5 py-2.5 text-[#8C2518] font-semibold"
                                    x-text="autoFillError"></div>

                                <div x-show="!autoFillLoading && !autoFillError && autoFillPlan.placements.length === 0" x-cloak
                                    class="py-6 text-center text-[#5F6368]">
                                    Tidak ada penempatan otomatis yang dapat disarankan (semua pengurus belum mengisi sudah terpenuhi atau tidak ada kursi SIE kosong yang sesuai aturan).
                                </div>

                                <template x-if="!autoFillLoading && autoFillPlan.placements.length > 0">
                                    <div class="space-y-3">
                                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#0B2538] text-white font-bold"
                                                x-text="autoFillPlan.placements.length + ' usulan penempatan'"></span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#102332] font-semibold"
                                                x-text="'Sisa kursi kosong setelah diterapkan: ' + autoFillPlan.total_open_seats_left"></span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-900 font-semibold"
                                                x-text="'Masih di bawah min: ' + autoFillPlan.remaining_under_min + ' orang'"></span>
                                        </div>

                                        <div class="divide-y divide-[#F2ECE0] rounded-2xl border border-[#EDE6D6] overflow-hidden">
                                            <template x-for="(p, idx) in autoFillPlan.placements" :key="idx">
                                                <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 bg-[#FAF8F4]">
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="font-bold text-[#0B2538]" x-text="p.user_name"></span>
                                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-[10px] font-bold"
                                                                x-text="p.origin_label"></span>
                                                        </div>
                                                        <div class="text-[11px] text-[#5F6368]" x-text="p.note"></div>
                                                    </div>
                                                    <span class="text-xs font-bold text-[#0B2538] shrink-0"
                                                        x-text="p.proker_name + ' - ' + p.division_name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex flex-wrap justify-between gap-2 shrink-0">
                                <button type="button" @click="openAutoFillPreview()" :disabled="autoFillLoading || autoFillSaving"
                                    class="dash-btn-sm dash-btn-outline cursor-pointer disabled:opacity-45">
                                    Acak Ulang
                                </button>
                                <div class="flex gap-2">
                                    <button type="button" @click="autoFillModalOpen = false" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                                    <button type="button" @click="submitAutoFillCommit()"
                                        :disabled="autoFillLoading || autoFillSaving || autoFillPlan.placements.length === 0"
                                        class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-45">
                                        <span x-text="autoFillSaving ? 'Menerapkan...' : ('Terapkan ' + autoFillPlan.placements.length + ' Penempatan')"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            @endif

            <!-- ========================================================= -->
            <!-- MODAL: UMUMKAN HASIL (RINGKASAN KURSI KOSONG & DI BAWAH MIN) -->
            <!-- ========================================================= -->
            @if ($canEditPlotting && $stage === \App\Models\PlottingWindow::STAGE_PENETAPAN)
                <template x-teleport="body">
                    <div x-show="announceModalOpen" x-cloak x-transition.opacity.duration.150ms
                        class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                        @click.self="announceModalOpen = false"
                        role="dialog" aria-modal="true" aria-label="Umumkan Hasil Plotting">
                        <form action="{{ route('dashboard.plotting.finalize') }}" method="POST"
                            class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-lg max-h-[88vh] flex flex-col overflow-hidden">
                        @csrf
                        <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">

                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between shrink-0">
                            <h3 class="font-display text-lg font-extrabold text-[#0B2538]">Umumkan Hasil Plotting?</h3>
                            <button type="button" @click="announceModalOpen = false"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                        </div>

                        <div class="px-6 py-4 overflow-y-auto flex-1 space-y-4 text-xs text-[#5F6368]">
                            <p class="leading-relaxed text-[#102332]">
                                Setelah diumumkan, hasil plotting periode <strong>{{ $activePeriod->name }}</strong> akan <strong>bersifat final</strong>, notifikasi pengumuman dikirim ke seluruh panitia, dan jobdesk bawaan otomatis dibuat. Jadwal tidak dapat dibuka kembali atau direset.
                            </p>

                            <!-- Ringkasan Kursi Kosong -->
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-[#0B2538]">Kursi SIE Kosong</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($announcementSummary['empty_seats_total'] ?? 0) > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $announcementSummary['empty_seats_total'] ?? 0 }} kursi
                                    </span>
                                </div>
                                @if (($announcementSummary['empty_seats'] ?? collect())->isNotEmpty())
                                    <div class="max-h-32 overflow-y-auto space-y-1 text-[11px]">
                                        @foreach ($announcementSummary['empty_seats'] as $seat)
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="truncate">{{ $seat['proker_name'] }} - {{ $seat['division_name'] }}</span>
                                                <span class="font-semibold text-[#0B2538] shrink-0">sisa {{ $seat['remaining'] }}/{{ $seat['quota'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-[11px] text-emerald-800">Semua kursi SIE yang dibuka telah terisi.</p>
                                @endif
                            </div>

                            <!-- Ringkasan Pilihan Belum Diproses (Warning Non-Blocking) -->
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-3.5 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-extrabold text-[#0B2538]">Pilihan Belum Diproses</div>
                                    <div class="text-[11px] text-[#5F6368]">Pilihan terkirim berstatus menunggu (akan tampil <em>Tidak terpilih</em> setelah diumumkan).</div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ ($announcementSummary['pending_submitted_count'] ?? 0) > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $announcementSummary['pending_submitted_count'] ?? 0 }} pilihan
                                </span>
                            </div>

                            <!-- Ringkasan Pengurus di Bawah Minimal -->
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-[#0B2538]">Pengurus di Bawah Minimal ({{ $window->min_prokers }} proker)</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($announcementSummary['under_min_count'] ?? 0) > 0 ? 'bg-[#F9ECEA] text-[#8C2518]' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $announcementSummary['under_min_count'] ?? 0 }} orang
                                    </span>
                                </div>
                                @if (($announcementSummary['under_min_users'] ?? collect())->isNotEmpty())
                                    <div class="max-h-32 overflow-y-auto space-y-1 text-[11px]">
                                        @foreach ($announcementSummary['under_min_users'] as $under)
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="truncate">{{ $under['name'] }}</span>
                                                <span class="font-semibold text-[#8C2518] shrink-0">{{ $under['official_count'] }}/{{ $under['min_prokers'] }} ditetapkan</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-[11px] text-emerald-800">Seluruh pengurus sudah memenuhi batas minimal proker.</p>
                                @endif
                            </div>
                        </div>

                        <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2 shrink-0">
                            <button type="button" @click="announceModalOpen = false" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                            <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">
                                Ya, Umumkan Hasil
                            </button>
                        </div>
                    </form>
                </div>
            </template>
            @endif

            <!-- ========================================================= -->
            <!-- MODAL: KOREKSI PASCA PENGUMUMAN (WAJIB ALASAN) -->
            <!-- ========================================================= -->
            <template x-teleport="body">
                <div x-show="correctionModal" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                    @click.self="correctionModal = null"
                    role="dialog" aria-modal="true" aria-label="Koreksi Pasca Pengumuman">
                    <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-md overflow-hidden">
                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between">
                            <h3 class="font-display text-base font-extrabold text-[#8C2518]">Koreksi Pasca Pengumuman</h3>
                            <button type="button" @click="correctionModal = null"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                        </div>

                        <div class="px-6 py-4 space-y-3 text-xs text-[#5F6368]">
                            <p class="leading-relaxed">
                                Anda akan mengubah penetapan <strong class="text-[#0B2538]" x-text="correctionModal?.name"></strong> setelah pengumuman resmi. Perubahan ini akan <strong>dicatat di log aktivitas</strong> dan <strong>notifikasi dikirim ke peserta terdampak</strong>.
                            </p>
                            <textarea x-model="correctionReason" rows="2" maxlength="255"
                                placeholder="Tuliskan alasan koreksi (wajib, minimal 3 karakter)..."
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs text-[#102332]"></textarea>
                            <p x-show="correctionError" x-cloak class="text-xs font-semibold text-[#8C2518]" x-text="correctionError"></p>
                        </div>

                        <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2">
                            <button type="button" @click="correctionModal = null" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                            <button type="button" @click="submitCorrection()" :disabled="correctionSaving"
                                class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-50">
                                <span x-text="correctionSaving ? 'Menyimpan...' : 'Simpan Koreksi'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- ========================================================= -->
            <!-- MODAL: TEMPATKAN MANUAL (UNTUK BELUM MENGISI / DRAFT) -->
            <!-- ========================================================= -->
            <template x-teleport="body">
                <div x-show="manualAssignModal" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                    @click.self="manualAssignModal = null"
                    role="dialog" aria-modal="true" aria-label="Tempatkan Manual">
                    <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-md overflow-hidden">
                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between">
                            <div>
                                <h3 class="font-display text-base font-extrabold text-[#0B2538]">Tempatkan Manual</h3>
                                <p class="text-xs text-[#5F6368]" x-text="manualAssignModal?.name"></p>
                            </div>
                            <button type="button" @click="manualAssignModal = null"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                        </div>

                        <div class="px-6 py-4 space-y-3 text-xs">
                            <div>
                                <label class="block text-[11px] font-bold text-[#102332] mb-1">Proker Tujuan</label>
                                <select x-model="manualProkerId" @change="manualDivId = ''"
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                    <option value="">-- Pilih Proker --</option>
                                    @foreach ($prokers as $mProker)
                                        <option value="{{ $mProker->id }}">{{ $mProker->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#102332] mb-1">Divisi SIE (Tersedia)</label>
                                <select x-model="manualDivId"
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                    <option value="">-- Pilih SIE kosong --</option>
                                    <template x-for="opt in openDivisions.filter((o) => String(o.proker_id) === String(manualProkerId))" :key="opt.proker_division_id">
                                        <option :value="opt.proker_division_id" x-text="opt.division_name + ' (sisa ' + opt.remaining + ' kursi)'"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#102332] mb-1">Posisi</label>
                                <select x-model="manualLevel" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                    <option value="anggota">Anggota</option>
                                    <option value="co">CO</option>
                                </select>
                            </div>
                            <div x-show="isAnnounced" x-cloak>
                                <label class="block text-[11px] font-bold text-[#8C2518] mb-1">Alasan Koreksi Pasca Pengumuman (Wajib)</label>
                                <textarea x-model="manualCorrectionReason" rows="2" maxlength="255"
                                    placeholder="Tuliskan alasan penempatan pasca pengumuman..."
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs text-[#102332]"></textarea>
                            </div>
                            <p x-show="manualError" x-cloak class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3 py-2 text-xs font-semibold text-[#8C2518]" x-text="manualError"></p>
                        </div>

                        <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2">
                            <button type="button" @click="manualAssignModal = null" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                            <button type="button" @click="submitManualAssign()" :disabled="manualSaving || !manualDivId"
                                class="dash-btn-sm dash-btn-secondary cursor-pointer disabled:opacity-45">
                                <span x-text="manualSaving ? 'Menyimpan...' : 'Tempatkan &amp; Tetapkan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- ========================================================= -->
            <!-- MODAL: ALASAN MENDAHULUI PRIORITAS LEBIH TINGGI -->
            <!-- ========================================================= -->
            <template x-teleport="body">
                <div x-show="overrideModal" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                    @click.self="overrideModal = null"
                    role="dialog" aria-modal="true" aria-label="Konfirmasi Mendahului Prioritas">
                    <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-md overflow-hidden">
                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between">
                            <h3 class="font-display text-base font-extrabold text-[#0B2538]">Mendahului Prioritas Lebih Tinggi</h3>
                            <button type="button" @click="overrideModal = null"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                        </div>

                        <div class="px-6 py-4 space-y-3 text-xs text-[#5F6368]">
                            <p class="leading-relaxed">
                                Masih ada kandidat lain pada SIE ini dengan prioritas lebih tinggi daripada <strong class="text-[#0B2538]" x-text="overrideModal?.name"></strong>
                                (<span class="font-mono" x-text="'#' + (overrideModal?.priority ?? '-')"></span>). Tuliskan alasan singkat penetapan ini (hanya terlihat oleh BPH).
                            </p>
                            <textarea x-model="overrideReason" rows="2" maxlength="255"
                                placeholder="Contoh: Pengalaman relevan atau pemerataan beban proker..."
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs text-[#102332]"></textarea>
                            <p x-show="overrideError" x-cloak class="text-xs font-semibold text-[#8C2518]" x-text="overrideError"></p>
                        </div>

                        <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2">
                            <button type="button" @click="overrideModal = null" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                            <button type="button" @click="submitOverride()" :disabled="overrideSaving"
                                class="dash-btn-sm dash-btn-secondary cursor-pointer disabled:opacity-50">
                                <span x-text="overrideSaving ? 'Menyimpan...' : 'Tetapkan dengan Alasan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- ========================================================= -->
            <!-- MODAL: ALIHKAN PESERTA (Pilihan Lain Peserta / Divisi Kosong) -->
            <!-- ========================================================= -->
            <template x-teleport="body">
                <div x-show="transferModal" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/40 sm:p-4"
                    @click.self="transferModal = null"
                    role="dialog" aria-modal="true" aria-label="Alihkan Peserta">
                    <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden">
                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between shrink-0">
                            <div>
                                <h3 class="font-display text-base font-extrabold text-[#0B2538]">Alihkan <span x-text="transferModal?.name"></span></h3>
                                <p class="text-xs text-[#5F6368]" x-text="'Dari ' + (transferModal?.proker_name || '') + ' - ' + (transferModal?.division_name || '')"></p>
                            </div>
                            <button type="button" @click="transferModal = null"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer">✕</button>
                        </div>

                        <div class="px-6 py-4 overflow-y-auto flex-1 space-y-4 text-xs">
                            <!-- Pilihan lain milik peserta -->
                            <div x-show="transferModal?.other_choices?.length > 0" class="space-y-1.5">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#5F6368]">Pilihan Lain Peserta Ini</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="ch in (transferModal?.other_choices || [])" :key="ch.proker_user_id">
                                        <button type="button" @click="selectQuickTransfer(ch.proker_id, ch.proker_division_id)"
                                            class="px-3 py-1.5 rounded-xl border text-left transition cursor-pointer"
                                            :class="String(transferTargetProkerId) === String(ch.proker_id) && String(transferTargetDivId) === String(ch.proker_division_id)
                                                ? 'bg-[#0B2538] text-white border-[#0B2538]'
                                                : 'bg-[#FAF8F4] border-[#DDD4C0] text-[#0B2538] hover:bg-[#EFE8DA]'">
                                            <span class="font-bold" x-text="(ch.priority ? '#' + ch.priority + ' ' : '') + ch.proker_name"></span>
                                            <span class="opacity-80" x-text="' - ' + ch.division_name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Divisi Kosong (Sisa Kursi > 0) -->
                            <div class="space-y-2">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#5F6368]">Pilih Proker &amp; Divisi Kosong</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">Proker Tujuan</label>
                                        <select x-model="transferTargetProkerId" @change="transferTargetDivId = ''"
                                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                            @foreach ($prokers as $tProker)
                                                <option value="{{ $tProker->id }}">{{ $tProker->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">Divisi SIE (Tersedia)</label>
                                        <select x-model="transferTargetDivId"
                                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                            <option value="">-- Pilih SIE kosong --</option>
                                            <template x-for="opt in openDivisions.filter((o) => String(o.proker_id) === String(transferTargetProkerId))" :key="opt.proker_division_id">
                                                <option :value="opt.proker_division_id" x-text="opt.division_name + ' (sisa ' + opt.remaining + ' kursi)'"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div x-show="isAnnounced" x-cloak class="space-y-1">
                                <label class="block text-[11px] font-bold text-[#8C2518]">Alasan Koreksi Pasca Pengumuman (Wajib)</label>
                                <textarea x-model="transferCorrectionReason" rows="2" maxlength="255"
                                    placeholder="Tuliskan alasan pengalihan pasca pengumuman..."
                                    class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs text-[#102332]"></textarea>
                            </div>

                            <p x-show="transferError" x-cloak class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3 py-2 text-xs font-semibold text-[#8C2518]" x-text="transferError"></p>
                        </div>

                        <div class="px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end gap-2 shrink-0">
                            <button type="button" @click="transferModal = null" class="dash-btn-sm dash-btn-outline cursor-pointer">Batal</button>
                            <button type="button" @click="submitTransfer()" :disabled="transferSaving || !transferTargetDivId"
                                class="dash-btn-sm dash-btn-secondary cursor-pointer disabled:opacity-45">
                                <span x-text="transferSaving ? 'Mengalihkan...' : 'Alihkan &amp; Tetapkan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endif
</x-dashboard.layout>
