<x-dashboard.layout title="Plotting Proker" header="Plotting Proker">
    <x-dashboard.page-header
        eyebrow="Panel Plotting BPH"
        title="Plotting Proker"
        description="Atur jadwal, BPH Proker, dan kuota kepanitiaan periode aktif.">
        <x-slot:actions>
            <x-dashboard.help-button
                eyebrow="Panduan Panel Plotting"
                title="Alur Plotting Kepanitiaan"
                summary="Empat langkah mengatur pemilihan SIE dan menetapkan struktur proker periode aktif."
                guide-tab="plotting"
                :steps="[
                    ['icon' => 'calendar', 'role' => 'BPH Inti', 'title' => 'Atur Jadwal & Batas Kuota', 'detail' => 'Tentukan waktu buka/tutup plotting serta batas min/maks proker pengurus periode 1 dan 2.'],
                    ['icon' => 'users', 'role' => 'BPH Inti', 'title' => 'Kelola SIE & Tetapkan BPH Proker', 'detail' => 'Atur SIE preset/khusus, tunjuk BPH Proker, isi kuota tiap SIE, dan aktifkan toggle Panitia Eksternal bila perlu.'],
                    ['icon' => 'eye', 'role' => 'BPH Proker & Umum', 'title' => 'Pantau & Verifikasi Pengajuan', 'detail' => 'BPH Umum memantau progres (Mode Pantau), sementara BPH Proker memverifikasi pengajuan SIE masuk.'],
                    ['icon' => 'lock', 'tone' => 'emerald', 'role' => 'BPH Inti', 'title' => 'Finalisasi Plotting Periode', 'detail' => 'Kunci penetapan agar template jobdesk dibuat otomatis dan menu Proker Saya terbuka bagi panitia.'],
                ]"
                :tips="[
                    'Aksi edit, reset, finalisasi, dan Buka Kembali (Override BPH) khusus BPH Inti.',
                    'Pengurus periode ke-3 dan BPH Umum otomatis dikecualikan dari plotting mandiri.',
                ]" />
        </x-slot:actions>
    </x-dashboard.page-header>

    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $isHistoricalPeriod = $activePeriod && ! $activePeriod->is_active;
        $canEditPlotting = ! $isHistoricalPeriod && (auth()->user()?->can('manage-plotting-actions') ?? false);
    @endphp

    @if ($isHistoricalPeriod)
        <div class="mb-5 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-3 text-xs sm:text-sm text-[#0B2538] flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-start gap-2.5">
                <span class="dash-badge dash-badge-neutral shrink-0 mt-0.5">Arsip Riwayat</span>
                <span>Anda sedang melihat arsip plotting periode <strong>{{ $activePeriod->name }}</strong> (mode baca saja sebagai referensi).</span>
            </div>
            <a href="{{ route('dashboard.plotting.index') }}" class="dash-btn-sm dash-btn-primary shrink-0">Kembali ke Periode Aktif</a>
        </div>
    @elseif (! $canEditPlotting)
        <div class="mb-5 rounded-2xl bg-[#0B2538]/5 border border-[#0B2538]/15 px-4 py-3 text-xs sm:text-sm text-[#0B2538] flex items-start gap-2.5">
            <span class="dash-badge dash-badge-info shrink-0 mt-0.5">Mode Pantau</span>
            <span>Anda dapat memantau seluruh progres, kuota, dan susunan kepanitiaan secara transparan. Pengaturan jadwal, penetapan BPH Proker, kuota SIE, dan finalisasi plotting khusus dilakukan oleh <strong>BPH Inti (Ketua Umum, Sekretaris, Bendahara)</strong>.</span>
        </div>
    @endif

    @if (! $activePeriod)
        <div class="dash-card rounded-3xl p-8 text-center text-[#5F6368]">
            Belum ada periode kepengurusan.
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-5">
            <x-dashboard.stat-card label="Periode Aktif" :value="$activePeriod->cabinet_name ?: $activePeriod->name" accent="navy" tag="PERIODE" :href="auth()->user()?->canManageSystem() ? route('dashboard.admin.periods.index') : null" />
            <x-dashboard.stat-card label="Menunggu ACC" :value="$pendingCount" accent="maroon" tag="PENGAJUAN" />
            <x-dashboard.stat-card
                label="Panitia Ditetapkan"
                :value="$officialCount"
                accent="navy"
                tag="RESMI"
                :hint="$latestCohorts !== [] ? 'Peserta: Angkatan ' . implode(' & ', $latestCohorts) : 'Peserta: Pengurus Aktif Non-BPH Umum'" />
        </div>

        @php
            $allSieAssignments = $prokers
                ->flatMap(fn ($pk) => $pk->prokerUsers
                    ->where('level', '!=', \App\Enums\ProkerMemberLevel::BphProker)
                    ->map(fn ($pu) => [
                        'member' => $pu,
                        'proker' => $pk,
                    ])
                )
                ->sortBy(fn ($row) => ($row['member']->status === \App\Enums\ProkerAssignmentStatus::Diajukan ? '0_' : '1_') . $row['proker']->name . '_' . $row['member']->name)
                ->values();
            $allAssignableDivisions = $memberDivisions
                ->merge($customDivisionsByProker->flatten(1))
                ->unique('id')
                ->values();
        @endphp

        <div x-data="{
            activeTab: @js(in_array(request('tab'), ['assignments', 'matrix'], true) ? request('tab') : ($isHistoricalPeriod ? 'matrix' : 'plotting')),
            pendingTotal: {{ (int) $pendingCount }},
        }" class="space-y-6">
            <!-- Tab Halaman Plotting + Pemilih Periode -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70">
                    <button type="button" @click="activeTab = 'plotting'"
                        :class="activeTab === 'plotting' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                        class="px-4 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                        Pengaturan
                    </button>
                    <button type="button" @click="activeTab = 'assignments'"
                        :class="activeTab === 'assignments' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                        class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                        <span>Penetapan</span>
                        <span x-show="pendingTotal > 0" x-cloak
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums"
                            :class="activeTab === 'assignments' ? 'bg-[#8C2518] text-white' : 'bg-[#8C2518]/15 text-[#8C2518]'"
                            x-text="pendingTotal"></span>
                    </button>
                    <button type="button" @click="activeTab = 'matrix'"
                        :class="activeTab === 'matrix' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                        class="px-4 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                        Matriks Alokasi ({{ ($activityRecap ?? collect())->count() }})
                    </button>
                </div>

                @if (($periods ?? collect())->count() > 1)
                    <form action="{{ route('dashboard.plotting.index') }}" method="GET" class="flex items-center gap-2">
                        <label class="text-xs font-bold text-[#5F6368] whitespace-nowrap">Periode:</label>
                        <select name="period_id" onchange="this.form.submit()"
                            class="rounded-full border border-[#DDD4C0] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#0B2538] cursor-pointer">
                            @foreach ($periods as $optPeriod)
                                <option value="{{ $optPeriod->id }}" @selected($optPeriod->id === $activePeriod->id)>
                                    {{ $optPeriod->name }}{{ $optPeriod->is_active ? ' (Aktif)' : ' (Riwayat)' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>

            <!-- TAB 1: Pengaturan (Jadwal, Divisi SIE & Setup Proker) -->
            <div x-show="activeTab === 'plotting'" class="space-y-6">
        <!-- Pengaturan Jadwal & Aturan Plotting -->
        <div id="plotting-window-section" class="dash-card rounded-3xl p-6 mb-6"
            x-data="{
                windowSaving: false,
                windowSaved: '',
                windowError: '',
                isFinalized: @js((bool) $window->is_finalized),
                isCurrentlyOpen: @js((bool) $window->isCurrentlyOpen()),
                async saveWindow() {
                    if (this.windowSaving) return;
                    this.windowSaving = true;
                    this.windowSaved = '';
                    this.windowError = '';
                    try {
                        const form = this.$refs.windowForm;
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: new FormData(form)
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.windowError = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal menyimpan pengaturan.');
                            return;
                        }
                        this.isFinalized = Boolean(data.is_finalized);
                        this.isCurrentlyOpen = Boolean(data.is_currently_open);
                        this.windowSaved = data.message || 'Pengaturan tersimpan.';
                        window.dispatchEvent(new CustomEvent('plotting-limits-changed'));
                        setTimeout(() => { this.windowSaved = ''; }, 3000);
                    } catch (e) {
                        this.windowError = 'Koneksi terputus saat menyimpan.';
                    } finally {
                        this.windowSaving = false;
                    }
                }
            }">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B2538]">Jadwal &amp; Aturan Plotting</h2>
                    <p class="text-xs text-[#5F6368]">Status saat ini:
                        <span class="dash-badge"
                            :class="isFinalized || isCurrentlyOpen ? 'dash-badge-success' : 'dash-badge-neutral'"
                            x-text="isFinalized ? 'Difinalisasi' : (isCurrentlyOpen ? 'Dibuka' : 'Ditutup')"></span>
                    </p>
                </div>

                @if ($canEditPlotting)
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('dashboard.plotting.reset') }}" method="POST"
                        data-confirm="Hapus seluruh pengajuan dan penetapan panitia (BPH Proker & SIE) pada seluruh proker aktif di periode ini? Tindakan ini tidak dapat dibatalkan."
                        data-confirm-title="Reset Plotting Periode"
                        data-confirm-ok="Ya, Hapus Semua Plotting">
                        @csrf
                        <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">
                        <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">
                            Reset Plotting
                        </button>
                    </form>
                    @if (! $window->is_finalized)
                        @php
                            $minTarget = (int) ($window->min_prokers ?? 0);
                            $underMinRows = ($activityRecap ?? collect())->filter(fn ($row): bool => (int) ($row['official_count'] ?? 0) < $minTarget)->values();
                            $underMinCount = $underMinRows->count();
                            $finalizeWarnings = [];
                            if ($pendingCount > 0) {
                                $finalizeWarnings[] = "{$pendingCount} pengajuan masih Menunggu ACC";
                            }
                            if ($underMinCount > 0) {
                                $sampleNames = $underMinRows->take(5)->map(fn ($row): string => (string) $row['user']->name)->implode(', ');
                                $extraCount = $underMinCount > 5 ? ' (+'.($underMinCount - 5).' lainnya)' : '';
                                $finalizeWarnings[] = "{$underMinCount} pengurus belum mencapai minimal {$minTarget} proker resmi ({$sampleNames}{$extraCount})";
                            }
                            $finalizeConfirmMsg = $finalizeWarnings !== []
                                ? 'Perhatian: masih ada '.implode(' dan ', $finalizeWarnings).'. Tetap lanjutkan finalisasi plotting? Jadwal pemilihan akan ditutup dan jobdesk template otomatis dibuat.'
                                : 'Semua pengurus sudah memenuhi minimal proker dan tidak ada pengajuan tertunda. Lanjutkan finalisasi plotting? Jadwal pemilihan akan ditutup dan jobdesk template otomatis dibuat.';
                            $finalizeConfirmTitle = $finalizeWarnings !== []
                                ? 'Peringatan Sebelum Finalisasi'
                                : 'Finalisasi Plotting Periode';
                            $finalizeConfirmOk = $finalizeWarnings !== []
                                ? 'Tetap Finalisasi'
                                : 'Ya, Finalisasi Sekarang';
                        @endphp
                        <form action="{{ route('dashboard.plotting.finalize') }}" method="POST"
                            data-confirm="{{ $finalizeConfirmMsg }}"
                            data-confirm-title="{{ $finalizeConfirmTitle }}"
                            data-confirm-ok="{{ $finalizeConfirmOk }}">
                            @csrf
                            <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">
                            <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">
                                Finalisasi Plotting &rarr;
                            </button>
                        </form>
                    @else
                        <form action="{{ route('dashboard.plotting.reopen') }}" method="POST">
                            @csrf
                            <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">
                            <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                Buka Kembali Plotting
                            </button>
                        </form>
                    @endif
                </div>
                @endif
            </div>

            <form x-ref="windowForm" action="{{ route('dashboard.plotting.window.update') }}" method="POST" @submit.prevent="saveWindow()">
                @csrf
                @method('PUT')
                <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">
                <fieldset @disabled(! $canEditPlotting) class="grid grid-cols-1 md:grid-cols-2 gap-4 disabled:opacity-75">

                <div>
                    <label class="block text-xs font-bold text-[#102332] mb-1">Mulai Pemilihan</label>
                    <input type="datetime-local" name="starts_at"
                        value="{{ old('starts_at', $window->starts_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#102332] mb-1">Selesai Pemilihan</label>
                    <input type="datetime-local" name="ends_at"
                        value="{{ old('ends_at', $window->ends_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                </div>

                <div class="md:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1">Maks Divisi Sama</label>
                        <input type="number" name="max_same_division" min="1" max="20"
                            value="{{ old('max_same_division', $window->max_same_division) }}"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1">Min Proker</label>
                        <input id="input-min-prokers" type="number" name="min_prokers" min="0" max="20"
                            value="{{ old('min_prokers', $window->min_prokers) }}"
                            oninput="window.dispatchEvent(new CustomEvent('plotting-limits-changed'))"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1">Maks Proker</label>
                        <input id="input-max-prokers" type="number" name="max_prokers" min="1" max="20"
                            value="{{ old('max_prokers', $window->max_prokers) }}"
                            oninput="window.dispatchEvent(new CustomEvent('plotting-limits-changed'))"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#8C2518] mb-1">Maks Panitia / Proker</label>
                        <input id="input-max-internal-per-proker" type="number" name="max_internal_per_proker" min="3" max="200"
                            placeholder="Bebas (mis. 14)"
                            value="{{ old('max_internal_per_proker', $window->max_internal_per_proker) }}"
                            oninput="window.dispatchEvent(new CustomEvent('plotting-limits-changed'))"
                            class="w-full rounded-xl border border-[#8C2518]/35 bg-[#F9ECEA]/25 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-4 pt-1">
                    <div class="flex flex-wrap gap-5 text-sm">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_open" value="1" @checked(old('is_open', $window->is_open))
                                class="rounded border-[#DDD4C0] text-[#8C2518]">
                            <span class="font-semibold text-[#102332]">Buka Jadwal Pemilihan</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="count_bph_proker_toward_limit" value="1"
                                @checked(old('count_bph_proker_toward_limit', $window->count_bph_proker_toward_limit))
                                class="rounded border-[#DDD4C0] text-[#8C2518]">
                            <span class="text-[#5F6368]">Jabatan BPH Proker ikut dihitung ke batas maks proker</span>
                        </label>
                    </div>
                    @if ($canEditPlotting)
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span x-show="windowSaved !== ''" x-cloak
                                class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold"
                                x-text="windowSaved"></span>
                            <span x-show="windowError !== ''" x-cloak
                                class="inline-flex items-center px-3 py-1 rounded-full bg-[#F9ECEA] border border-[#8C2518]/25 text-[#8C2518] text-xs font-bold"
                                x-text="windowError"></span>
                            <button type="submit" :disabled="windowSaving"
                                class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-60">
                                <span x-text="windowSaving ? 'Menyimpan...' : 'Simpan Pengaturan'"></span>
                            </button>
                        </div>
                    @endif
                </div>
                </fieldset>
            </form>
        </div>

        <!-- Kelola Divisi SIE (Tambah SIE baru seperti Konsumsi, Keamanan, dll.) -->
        <div class="dash-card rounded-3xl p-6 mb-6" x-data="{ openAddSie: false }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B2538]">Divisi Panitia (SIE)</h2>
                    <p class="text-xs text-[#5F6368]">Berlaku di semua proker; SIE khusus bisa ditambah di dalam masing-masing proker.</p>
                </div>
                @if ($canEditPlotting)
                    <button type="button" @click="openAddSie = !openAddSie"
                        class="dash-btn-sm dash-btn-secondary cursor-pointer">
                        <span x-text="openAddSie ? 'Tutup Form' : '+ Tambah Divisi SIE'"></span>
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 mt-4">
                @foreach ($memberDivisions as $div)
                    <div class="inline-flex items-center gap-2 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] px-3 py-1.5 text-xs">
                        <span class="font-bold text-[#102332]">{{ $div->name }}</span>
                        @if ($canEditPlotting)
                            <form action="{{ route('dashboard.plotting.divisions.destroy', $div) }}" method="POST" class="inline"
                                data-confirm="Hapus divisi {{ $div->name }}? Divisi yang sudah memiliki panitia/jobdesk tidak dapat dihapus."
                                data-confirm-title="Hapus Divisi SIE"
                                data-confirm-ok="Ya, Hapus">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[#8C2518] hover:text-red-700 font-extrabold cursor-pointer" title="Hapus divisi">&times;</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($canEditPlotting)
            <form x-show="openAddSie" x-cloak action="{{ route('dashboard.plotting.divisions.store') }}" method="POST"
                class="mt-4 pt-4 border-t border-[#F2ECE0] grid grid-cols-1 md:grid-cols-12 gap-3">
                @csrf
                <div class="md:col-span-4">
                    <label class="block text-xs font-bold text-[#102332] mb-1">Nama Divisi SIE</label>
                    <input type="text" name="name" required placeholder="Contoh: SIE. Konsumsi"
                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-6">
                    <label class="block text-xs font-bold text-[#102332] mb-1">Gambaran Tugas / Default Jobdesk (Opsional, 1 baris = 1 poin)</label>
                    <textarea name="default_jobdesk" rows="2" placeholder="Menyiapkan konsumsi panitia dan pemateri&#10;Mengatur distribusi konsumsi saat hari-H"
                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs"></textarea>
                </div>
                <div class="md:col-span-2 flex items-end">
                    <button type="submit" class="w-full dash-btn-sm dash-btn-primary justify-center cursor-pointer">Simpan SIE</button>
                </div>
            </form>
            @endif
        </div>

        <!-- Daftar Proker Aktif: Penetapan 3 BPH Proker & Kuota Divisi -->
        <div class="space-y-4">
            @forelse ($prokers as $proker)
                @php
                    $quotasByDiv = $proker->quotas->keyBy('proker_division_id');
                    $bphMembers = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::BphProker);
                    $sieMembers = $proker->prokerUsers->where('level', '!=', \App\Enums\ProkerMemberLevel::BphProker);
                    $prokerCustomDivs = $customDivisionsByProker->get($proker->id, collect());
                    $prokerMemberDivisions = $memberDivisions->merge($prokerCustomDivs);
                    $prokerPendingCount = $sieMembers->where('status', \App\Enums\ProkerAssignmentStatus::Diajukan)->count();
                    $prokerTotalJobdesks = $proker->jobdesks->count();
                    $prokerDoneJobdesks = $proker->jobdesks->where('status', \App\Enums\JobdeskStatus::Done)->count();
                    $prokerJobdeskPct = $prokerTotalJobdesks > 0 ? (int) round(($prokerDoneJobdesks / $prokerTotalJobdesks) * 100) : 0;
                    $logoUrl = $proker->logo
                        ? (str_starts_with($proker->logo, 'http') ? $proker->logo : asset('storage/' . ltrim($proker->logo, '/')))
                        : null;
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $proker->name) ?: 'PR', 0, 2));
                    $currentHolders = [];
                    foreach ($bphSlots as $field => $slot) {
                        $slotDiv = $slot['division'];
                        $holder = $slotDiv ? $bphMembers->firstWhere('proker_division_id', $slotDiv->id) : null;
                        $currentHolders[$field] = $holder?->user_id ? (string) $holder->user_id : '';
                    }
                    $initialBphSummary = $bphMembers
                        ->map(fn ($bph): string => ($bph->prokerDivision?->name ?? 'BPH').': '.$bph->name)
                        ->values()
                        ->all();
                    $secondPeriodIds = $eligibleBphUsers
                        ->filter(fn ($u): bool => $u->tenureInPeriod($activePeriod) === 2)
                        ->pluck('id')
                        ->map(fn ($id): string => (string) $id)
                        ->values()
                        ->all();
                    $initialProkerIntQuota = (int) $proker->quotas->filter(fn ($q) => ! $q->prokerDivision?->is_bph_proker)->sum('quota');
                    $initialProkerExtQuota = $proker->allows_external_committee
                        ? (int) $proker->quotas->filter(fn ($q) => ! $q->prokerDivision?->is_bph_proker)->sum('external_quota')
                        : 0;
                @endphp
                <div class="dash-card rounded-3xl overflow-hidden"
                    @plotting-limits-changed.window="(() => { const v = document.getElementById('input-max-internal-per-proker')?.value; maxInternalPerProker = v && parseInt(v, 10) >= 3 ? parseInt(v, 10) : null; })()"
                    x-data="{
                        expanded: {{ (int) session('open_proker') === $proker->id ? 'true' : 'false' }},
                        addCustomSie: false,
                        selfOpen: @js((bool) $proker->is_self_plotting_open),
                        secondYearOnly: @js((bool) $proker->allowed_year_entry),
                        allowsExternal: @js((bool) $proker->allows_external_committee),
                        countsTowardLimit: @js((bool) ($proker->counts_toward_plotting_limit ?? true)),
                        selected: @js($currentHolders),
                        secondPeriodIds: @js($secondPeriodIds),
                        bphSummary: @js($initialBphSummary),
                        totalIntQuota: {{ $initialProkerIntQuota }},
                        totalExtQuota: {{ $initialProkerExtQuota }},
                        liveSieTotal: {{ $initialProkerIntQuota }},
                        maxInternalPerProker: @js($window?->max_internal_per_proker ? (int) $window->max_internal_per_proker : null),
                        saving: false,
                        savedMessage: '',
                        errorMessage: '',
                        recalcSieTotal() {
                            const form = this.$refs.prokerForm;
                            if (!form) return;
                            let sum = 0;
                            form.querySelectorAll('input[data-sie-internal]').forEach(el => {
                                sum += Math.max(0, parseInt(el.value || '0', 10) || 0);
                            });
                            this.liveSieTotal = sum;
                        },
                        overProkerCap() {
                            return this.countsTowardLimit && this.maxInternalPerProker !== null && (3 + this.liveSieTotal) > this.maxInternalPerProker;
                        },
                        remainingProkerCap() {
                            if (this.maxInternalPerProker === null) return null;
                            return this.maxInternalPerProker - (3 + this.liveSieTotal);
                        },
                        isTakenElsewhere(field, userId) {
                            const id = String(userId);
                            if (!id) return false;
                            return Object.entries(this.selected).some(([k, v]) => k !== field && String(v) === id);
                        },
                        isOptionDisabled(field, userId) {
                            if (this.isTakenElsewhere(field, userId)) return true;
                            if (this.secondYearOnly && !this.secondPeriodIds.includes(String(userId))) return true;
                            return false;
                        },
                        hasDuplicate() {
                            const vals = Object.values(this.selected).filter(v => v !== '');
                            return vals.length !== new Set(vals).size;
                        },
                        async saveAll() {
                            if (this.saving || this.hasDuplicate() || this.overProkerCap()) return;
                            this.saving = true;
                            this.savedMessage = '';
                            this.errorMessage = '';
                            try {
                                const form = this.$refs.prokerForm;
                                const formData = new FormData(form);
                                const res = await fetch(form.action, {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    },
                                    body: formData
                                });
                                const data = await res.json().catch(() => ({}));
                                if (!res.ok) {
                                    this.errorMessage = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal menyimpan perubahan proker.');
                                    return;
                                }
                                if (data.proker) {
                                    this.selfOpen = Boolean(data.proker.is_self_plotting_open);
                                    this.allowsExternal = Boolean(data.proker.allows_external_committee);
                                    this.countsTowardLimit = Boolean(data.proker.counts_toward_plotting_limit);
                                    this.secondYearOnly = Boolean(data.proker.second_year_only);
                                    this.bphSummary = Array.isArray(data.proker.bph_summary) ? data.proker.bph_summary : [];
                                    this.totalIntQuota = Number(data.proker.total_internal_quota || 0);
                                    this.totalExtQuota = Number(data.proker.total_external_quota || 0);
                                }
                                if (data.quota_balance) {
                                    window.dispatchEvent(new CustomEvent('plotting-balance-updated', { detail: data.quota_balance }));
                                }
                                this.savedMessage = data.message || 'Perubahan proker tersimpan.';
                                setTimeout(() => { this.savedMessage = ''; }, 3500);
                            } catch (e) {
                                this.errorMessage = 'Koneksi terputus saat menyimpan. Coba ulangi.';
                            } finally {
                                this.saving = false;
                            }
                        }
                    }">
                    <!-- Ringkasan Proker (Default Tertutup, klik tombol untuk buka pengaturan plotting) -->
                    <div class="p-5 sm:p-6 bg-gradient-to-br from-white via-white to-[#FAF5EB]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo {{ $proker->name }}"
                                    class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border border-[#DDD4C0] bg-white shadow-xs shrink-0">
                            @else
                                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#0B2538] text-white font-display font-bold text-sm sm:text-base flex items-center justify-center shadow-xs shrink-0">
                                    {{ $initials }}
                                </div>
                            @endif

                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-display text-lg font-bold text-[#0B2538] tracking-tight">{{ $proker->name }}</h3>
                                    <span class="dash-badge whitespace-nowrap"
                                        :class="selfOpen ? 'dash-badge-success' : 'dash-badge-danger'"
                                        x-text="selfOpen ? 'Terbuka' : 'Penunjukan'">
                                    </span>
                                    <span x-show="!countsTowardLimit" x-cloak class="dash-badge dash-badge-neutral whitespace-nowrap">
                                        Non-batas
                                    </span>
                                    @if ($prokerPendingCount > 0)
                                        <span class="dash-badge dash-badge-warning whitespace-nowrap">
                                            {{ $prokerPendingCount }} Menunggu ACC
                                        </span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-[#5F6368]">
                                    <span>Kuota SIE: <strong class="text-[#102332]" x-text="totalIntQuota"></strong><span x-show="totalExtQuota > 0" x-cloak class="text-[#8C2518] font-semibold"> (+<span x-text="totalExtQuota"></span> eks)</span></span>
                                    <span>Terplot: <strong class="text-[#102332]">{{ $sieMembers->count() }}</strong></span>
                                    <span x-show="secondYearOnly" x-cloak class="text-amber-800 font-semibold">Khusus Periode 2</span>
                                    <span class="truncate">
                                        BPH:
                                        <template x-if="bphSummary.length > 0">
                                            <span class="font-semibold text-[#102332]" x-text="bphSummary.join(' | ')"></span>
                                        </template>
                                        <template x-if="bphSummary.length === 0">
                                            <span class="italic">Belum ditetapkan</span>
                                        </template>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="expanded = !expanded"
                                class="w-full sm:w-auto justify-center dash-btn-sm dash-btn-secondary cursor-pointer inline-flex items-center gap-1.5">
                                <span x-text="expanded ? 'Tutup Detail' : 'Kelola Plotting'"></span>
                                <span class="text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''">&#9660;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Detail Pengaturan Plotting Proker (Muncul saat tombol diklik) -->
                    <div x-show="expanded" x-cloak class="border-t border-[#F2ECE0] p-5 sm:p-6 space-y-5 bg-white">
                        <!-- Form Terpadu: Mode Plotting + 3 BPH Proker + Kuota Divisi SIE (1 Tombol Simpan, Tanpa Refresh) -->
                        <form x-ref="prokerForm"
                            action="{{ route('dashboard.plotting.prokers.save-all', $proker) }}"
                            method="POST"
                            @submit.prevent="saveAll()"
                            class="space-y-5">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="is_self_plotting_open" :value="selfOpen ? 1 : 0">
                            <input type="hidden" name="second_year_only" :value="secondYearOnly ? 1 : 0">
                            <input type="hidden" name="allows_external_committee" :value="allowsExternal ? 1 : 0">
                            <input type="hidden" name="counts_toward_plotting_limit" :value="countsTowardLimit ? 1 : 0">

                            <!-- A. Pengaturan Mode Proker -->
                            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 bg-[#FAF5EB] rounded-2xl p-3.5 text-xs">
                                <button type="button" @disabled(! $canEditPlotting) @click="selfOpen = !selfOpen"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none">
                                    <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                        :class="selfOpen ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="selfOpen ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Pilih Mandiri</span>
                                </button>

                                <button type="button" @disabled(! $canEditPlotting) @click="secondYearOnly = !secondYearOnly"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none">
                                    <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                        :class="secondYearOnly ? 'bg-[#0B2538]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="secondYearOnly ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Khusus Periode 2</span>
                                </button>

                                <button type="button" @disabled(! $canEditPlotting) @click="allowsExternal = !allowsExternal"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none">
                                    <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                        :class="allowsExternal ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="allowsExternal ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Panitia Eksternal</span>
                                </button>

                                <button type="button" @disabled(! $canEditPlotting) @click="countsTowardLimit = !countsTowardLimit"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none"
                                    title="Matikan untuk proker khusus seperti Medtra atau Makrab agar tidak memotong jatah proker pengurus">
                                    <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                        :class="countsTowardLimit ? 'bg-emerald-600' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="countsTowardLimit ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Masuk Batas Proker</span>
                                </button>
                            </div>

                            <!-- B. Penunjukan 3 BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) -->
                            <div class="bg-[#FAF5EB] rounded-2xl p-4 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <p class="text-xs font-bold uppercase tracking-wider text-[#0B2538]">
                                        Penunjukan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara)
                                    </p>
                                    <span class="text-[11px] text-[#5F6368]"
                                        x-text="secondYearOnly ? 'Khusus pengurus periode ke-2 non-BPH Umum (proker khusus periode ke-2)' : 'Pengurus aktif periode ke-1 dan ke-2 non-BPH Umum'">
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    @foreach ($bphSlots as $field => $slot)
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">
                                                {{ $slot['label'] }}
                                            </label>
                                            <select name="{{ $field }}" x-model="selected['{{ $field }}']" @disabled(! $canEditPlotting)
                                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm disabled:opacity-75">
                                                <option value="">-- Belum Ditunjuk --</option>
                                                @foreach ($eligibleBphUsers as $u)
                                                    @php $isLateSenior = $u->isLateEntrySecondPeriod($activePeriod); @endphp
                                                    @if ($isLateSenior && $field !== 'ketua_pelaksana_id')
                                                        @continue
                                                    @endif
                                                    <option value="{{ $u->id }}"
                                                        :disabled="isOptionDisabled('{{ $field }}', '{{ $u->id }}')">
                                                        {{ $u->name }}{{ $u->resolvedYearEntry() ? ' (' . $u->resolvedYearEntry() . ')' : '' }}{{ $isLateSenior ? ' - Ketupel 1 Proker' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                </div>

                                <template x-if="hasDuplicate()">
                                    <p class="text-xs font-semibold text-[#8C2518]">
                                        Satu pengurus tidak boleh merangkap lebih dari satu jabatan BPH Proker.
                                    </p>
                                </template>

                                <p class="text-[11px] text-[#5F6368]">
                                    BPH Proker otomatis mendapat akses kelola panitia di menu <strong>Proker Saya</strong>.
                                </p>
                            </div>

                            <!-- C. Kuota Divisi Panitia (SIE) -->
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Kuota Divisi Panitia (SIE)</p>
                                        <span class="text-[11px] text-[#5F6368]">Isi <strong>0</strong> untuk divisi yang tidak dibuka. Aktifkan <strong>Buka Panitia Eksternal</strong> di atas untuk mengisi kuota eksternal.</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-bold"
                                            :class="overProkerCap() ? 'bg-[#F9ECEA] border-[#8C2518]/35 text-[#8C2518]' : (maxInternalPerProker !== null && remainingProkerCap() === 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-[#FAF5EB] border-[#DDD4C0] text-[#0B2538]')">
                                            <span>3 BPH + <span x-text="liveSieTotal"></span> SIE = <span x-text="3 + liveSieTotal"></span><span x-show="maxInternalPerProker !== null" x-cloak> / <span x-text="maxInternalPerProker"></span></span> org</span>
                                            <span x-show="maxInternalPerProker !== null && remainingProkerCap() > 0" x-cloak class="font-normal text-[#5F6368]" x-text="'(sisa ' + remainingProkerCap() + ')'"></span>
                                            <span x-show="maxInternalPerProker !== null && remainingProkerCap() === 0" x-cloak>(Pas)</span>
                                            <span x-show="overProkerCap()" x-cloak x-text="'(lebih ' + Math.abs(remainingProkerCap()) + '!)'"></span>
                                        </span>
                                        @if ($canEditPlotting)
                                            <button type="button" @click="addCustomSie = !addCustomSie"
                                                class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                                <span x-text="addCustomSie ? 'Tutup Form SIE Khusus' : '+ SIE Khusus ' + @js($proker->name)"></span>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <fieldset @disabled(! $canEditPlotting) class="disabled:opacity-80">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                        @foreach ($prokerMemberDivisions as $div)
                                            @php
                                                $quotaRow = $quotasByDiv->get($div->id);
                                            @endphp
                                            <div class="rounded-xl border {{ $div->isProkerSpecific() ? 'border-[#8C2518]/30 bg-[#F9ECEA]/35' : 'border-[#F2ECE0] bg-[#FAF8F4]/60' }} p-3 space-y-2">
                                                <div class="flex items-center justify-between gap-1">
                                                    <label class="block text-xs font-bold text-[#102332] truncate">{{ $div->name }}</label>
                                                    @if ($div->isProkerSpecific())
                                                        <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-[#8C2518]/10 text-[#8C2518] shrink-0">Khusus</span>
                                                    @endif
                                                </div>
                                                <div class="grid gap-2" :class="allowsExternal ? 'grid-cols-2' : 'grid-cols-1'">
                                                    <div>
                                                        <span class="block text-[10px] font-bold uppercase text-[#0B2538] mb-0.5"
                                                            x-text="allowsExternal ? 'Internal' : 'Kuota Internal'"></span>
                                                        <input type="number" name="quotas[{{ $div->id }}]" min="0" max="200"
                                                            data-sie-internal="1"
                                                            @focus="$el.select()"
                                                            @input="recalcSieTotal()"
                                                            @blur="if ($el.value !== '') { $el.value = String(Math.max(0, parseInt($el.value, 10) || 0)); recalcSieTotal(); }"
                                                            value="{{ $quotaRow?->quota ?? 0 }}"
                                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-sm">
                                                    </div>
                                                    <div x-show="allowsExternal" x-cloak>
                                                        <span class="block text-[10px] font-bold uppercase text-[#8C2518] mb-0.5">Eksternal</span>
                                                        <input type="number" name="external_quotas[{{ $div->id }}]" min="0" max="200"
                                                            @focus="$el.select()"
                                                            @blur="if ($el.value !== '') { $el.value = String(Math.max(0, parseInt($el.value, 10) || 0)); }"
                                                            value="{{ $quotaRow?->external_quota ?? 0 }}"
                                                            :disabled="!allowsExternal"
                                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-sm">
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </div>

                            <!-- Baris Aksi Simpan Terpadu -->
                            @if ($canEditPlotting)
                                <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t border-[#F2ECE0]">
                                    <span x-show="savedMessage !== ''" x-cloak
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold"
                                        x-text="savedMessage"></span>
                                    <span x-show="errorMessage !== ''" x-cloak
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F9ECEA] border border-[#8C2518]/25 text-[#8C2518] text-xs font-bold"
                                        x-text="errorMessage"></span>
                                    <button type="submit" :disabled="saving || hasDuplicate() || overProkerCap()"
                                        :class="(saving || hasDuplicate() || overProkerCap()) ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'"
                                        class="dash-btn-sm dash-btn-primary shrink-0">
                                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                    </button>
                                </div>
                            @endif
                        </form>

                        <!-- Form Tambah / Hapus SIE Khusus Proker (di luar form terpadu agar tidak nested) -->
                        @if ($canEditPlotting)
                            <form x-show="addCustomSie" x-cloak action="{{ route('dashboard.plotting.divisions.store') }}" method="POST"
                                class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-4 grid grid-cols-1 md:grid-cols-12 gap-3">
                                @csrf
                                <input type="hidden" name="proker_id" value="{{ $proker->id }}">
                                <div class="md:col-span-4">
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Nama SIE Khusus ({{ $proker->name }})</label>
                                    <input type="text" name="name" required placeholder="Contoh: SIE. Juri / SIE. LO"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                </div>
                                <div class="md:col-span-6">
                                    <label class="block text-xs font-bold text-[#102332] mb-1">Default Jobdesk (Opsional, 1 baris = 1 poin)</label>
                                    <textarea name="default_jobdesk" rows="2" placeholder="Menghubungi dan mendampingi juri lomba"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs"></textarea>
                                </div>
                                <div class="md:col-span-2 flex items-end">
                                    <button type="submit" class="w-full dash-btn-sm dash-btn-primary justify-center cursor-pointer">Tambah</button>
                                </div>
                            </form>
                        @endif

                        @if ($prokerCustomDivs->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="text-[11px] font-bold text-[#8C2518] uppercase tracking-wider">SIE Khusus Proker Ini:</span>
                                @foreach ($prokerCustomDivs as $customDiv)
                                    <div class="inline-flex items-center gap-1.5 rounded-full bg-[#F9ECEA] border border-[#8C2518]/25 px-2.5 py-1">
                                        <span class="font-bold text-[#8C2518]">{{ $customDiv->name }}</span>
                                        @if ($canEditPlotting)
                                            <form action="{{ route('dashboard.plotting.divisions.destroy', $customDiv) }}" method="POST" class="inline"
                                                data-confirm="Hapus SIE khusus {{ $customDiv->name }} dari {{ $proker->name }}?">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-[#8C2518] hover:text-red-700 font-extrabold cursor-pointer" title="Hapus SIE khusus">&times;</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="dash-card rounded-3xl p-8 text-center text-[#5F6368]">
                    Belum ada program kerja aktif pada periode {{ $activePeriod->name }}.
                </div>
            @endforelse
        </div>
            </div>

            <!-- TAB 2: Penetapan (ACC, Tolak, Angkat CO & Pindah Proker) -->
            <div x-show="activeTab === 'assignments'" x-cloak
                x-data="{
                    filterStatus: '{{ $pendingCount > 0 ? 'diajukan' : 'all' }}',
                    filterProker: '',
                    searchQuery: '',
                }"
                class="space-y-4">
                <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display text-lg font-bold text-[#0B2538]">Penetapan Panitia SIE</h2>
                            <p class="text-xs text-[#5F6368]">ACC, tolak, angkat CO, atau pindahkan pendaftar ke proker lain dalam satu layar.</p>
                        </div>
                        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70 text-xs self-start lg:self-auto">
                            <button type="button" @click="filterStatus = 'diajukan'"
                                :class="filterStatus === 'diajukan' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                                class="px-3 py-1 rounded-full font-bold transition cursor-pointer">
                                Menunggu ACC (<span x-text="pendingTotal"></span>)
                            </button>
                            <button type="button" @click="filterStatus = 'ditetapkan'"
                                :class="filterStatus === 'ditetapkan' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                                class="px-3 py-1 rounded-full font-bold transition cursor-pointer">
                                Ditetapkan
                            </button>
                            <button type="button" @click="filterStatus = 'all'"
                                :class="filterStatus === 'all' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                                class="px-3 py-1 rounded-full font-bold transition cursor-pointer">
                                Semua ({{ $allSieAssignments->count() }})
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" x-model="searchQuery" placeholder="Cari nama atau NIM pengurus..."
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-xs">
                        <select x-model="filterProker"
                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-xs">
                            <option value="">Semua Proker</option>
                            @foreach ($prokers as $fp)
                                <option value="{{ $fp->id }}">{{ $fp->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-4">
                        @php
                            $hasAnyAssignment = $allSieAssignments->isNotEmpty();
                        @endphp
                        @if (! $hasAnyAssignment)
                            <div class="rounded-2xl border border-dashed border-[#DDD4C0] p-8 text-center text-xs text-[#5F6368]">
                                Belum ada pengajuan atau panitia SIE pada periode ini.
                            </div>
                        @else
                            @foreach ($prokers as $grpProker)
                                @php
                                    $grpMembers = $grpProker->prokerUsers
                                        ->where('level', '!=', \App\Enums\ProkerMemberLevel::BphProker)
                                        ->sortBy(fn ($pu) => ($pu->status === \App\Enums\ProkerAssignmentStatus::Diajukan ? '0_' : '1_') . $pu->name)
                                        ->values();
                                    if ($grpMembers->isEmpty()) {
                                        continue;
                                    }
                                    $grpPending = $grpMembers->where('status', \App\Enums\ProkerAssignmentStatus::Diajukan)->count();
                                    $grpOfficial = $grpMembers->where('status', \App\Enums\ProkerAssignmentStatus::Ditetapkan)->count();
                                    $grpDivisions = $memberDivisions->merge($customDivisionsByProker->get($grpProker->id, collect()))->unique('id')->values();
                                @endphp
                                <div x-show="filterProker === '' || String(filterProker) === '{{ $grpProker->id }}'"
                                    x-data="{ openGroup: true, groupPending: {{ $grpPending }}, groupOfficial: {{ $grpOfficial }} }"
                                    class="rounded-2xl border border-[#DDD4C0]/80 overflow-hidden bg-white">
                                    <button type="button" @click="openGroup = !openGroup"
                                        class="w-full px-4 py-3 bg-[#FAF5EB] hover:bg-[#F3EBDC] flex flex-wrap items-center justify-between gap-2 text-left transition cursor-pointer">
                                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                                            <span class="font-display font-bold text-sm text-[#0B2538]">{{ $grpProker->name }}</span>
                                            <span x-show="groupPending > 0" x-cloak class="dash-badge dash-badge-warning text-[10.5px]">
                                                <span x-text="groupPending"></span> Menunggu ACC
                                            </span>
                                            <span class="text-xs text-[#5F6368]">
                                                Ditetapkan: <strong class="text-[#102332]" x-text="groupOfficial"></strong>
                                            </span>
                                        </div>
                                        <span class="text-[10px] text-[#5F6368] transition-transform" :class="openGroup ? 'rotate-180' : ''">&#9660;</span>
                                    </button>

                                    <div x-show="openGroup" class="p-3 space-y-2">
                                        @foreach ($grpMembers as $member)
                                            @php
                                                $searchHaystack = mb_strtolower(($member->name ?? '').' '.($member->nim ?? '').' '.$grpProker->name);
                                            @endphp
                                            <form action="{{ route('dashboard.plotting.assignments.update', $member) }}" method="POST"
                                                x-data="{
                                                    currentStatus: @js($member->status->value),
                                                    currentProkerId: @js((string) $member->proker_id),
                                                    movedNote: '',
                                                    rowState: '',
                                                    rowError: '',
                                                    haystack: @js($searchHaystack),
                                                    matchesFilter() {
                                                        if (filterStatus !== 'all' && this.currentStatus !== filterStatus) return false;
                                                        const q = searchQuery.trim().toLowerCase();
                                                        if (q !== '' && !this.haystack.includes(q)) return false;
                                                        return true;
                                                    },
                                                    async submitAction(formEl, overrideStatus = null) {
                                                        if (this.rowState === 'saving') return;
                                                        this.rowState = 'saving';
                                                        this.rowError = '';
                                                        const fd = new FormData(formEl);
                                                        if (overrideStatus !== null) {
                                                            fd.set('status', overrideStatus);
                                                        }
                                                        const nextStatus = String(fd.get('status') || this.currentStatus);
                                                        const prevStatus = this.currentStatus;
                                                        try {
                                                            const res = await fetch(formEl.action, {
                                                                method: 'POST',
                                                                headers: {
                                                                    'Accept': 'application/json',
                                                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                                },
                                                                body: fd
                                                            });
                                                            const data = await res.json().catch(() => ({}));
                                                            if (!res.ok) {
                                                                this.rowState = 'error';
                                                                this.rowError = data.message || 'Gagal menyimpan.';
                                                                return;
                                                            }
                                                            if (prevStatus === 'diajukan' && nextStatus !== 'diajukan') {
                                                                pendingTotal = Math.max(0, pendingTotal - 1);
                                                                groupPending = Math.max(0, groupPending - 1);
                                                            } else if (prevStatus !== 'diajukan' && nextStatus === 'diajukan') {
                                                                pendingTotal += 1;
                                                                groupPending += 1;
                                                            }
                                                            if (prevStatus !== 'ditetapkan' && nextStatus === 'ditetapkan') {
                                                                groupOfficial += 1;
                                                            } else if (prevStatus === 'ditetapkan' && nextStatus !== 'ditetapkan') {
                                                                groupOfficial = Math.max(0, groupOfficial - 1);
                                                            }
                                                            this.currentStatus = nextStatus;
                                                            this.currentProkerId = String(fd.get('proker_id') || this.currentProkerId);
                                                            if (data.moved) {
                                                                this.movedNote = 'Dipindahkan ke proker lain ✓';
                                                            }
                                                            this.rowState = 'saved';
                                                            setTimeout(() => { if (this.rowState === 'saved') this.rowState = ''; }, 1500);
                                                        } catch (e) {
                                                            this.rowState = 'error';
                                                            this.rowError = 'Koneksi terputus.';
                                                        }
                                                    }
                                                }"
                                                x-show="matchesFilter()"
                                                @submit.prevent="submitAction($el)"
                                                class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-center rounded-xl bg-[#FAF8F4] border border-[#F2ECE0] px-3 py-2 text-sm">
                                                @csrf
                                                @method('PATCH')
                                                <div class="lg:col-span-3 min-w-0">
                                                    <div class="font-bold text-[#0B2538] truncate">{{ $member->name }}</div>
                                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-[#5F6368] mt-0.5">
                                                        <span class="font-mono">{{ $member->nim }}</span>
                                                        <span>|</span>
                                                        <span>{{ $member->assigned_by === 'self' ? 'Pilih Sendiri' : ($member->assigned_by === 'external' ? 'Eksternal' : 'Ditunjuk BPH') }}</span>
                                                    </div>
                                                    <span x-show="movedNote !== ''" x-cloak class="block text-[11px] font-semibold text-emerald-700 mt-0.5" x-text="movedNote"></span>
                                                    <span x-show="rowError !== ''" x-cloak class="block text-[11px] font-semibold text-[#8C2518] mt-0.5" x-text="rowError"></span>
                                                </div>
                                                <div class="lg:col-span-2">
                                                    <select name="proker_id" x-model="currentProkerId" @disabled(! $canEditPlotting) title="Pindah Proker"
                                                        class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs disabled:opacity-75">
                                                        @foreach ($prokers as $optProker)
                                                            <option value="{{ $optProker->id }}">{{ $optProker->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="lg:col-span-2">
                                                    <select name="proker_division_id" @disabled(! $canEditPlotting) title="Divisi SIE"
                                                        class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs disabled:opacity-75">
                                                        @foreach ($allAssignableDivisions as $div)
                                                            <option value="{{ $div->id }}" @selected($member->proker_division_id === $div->id)>{{ $div->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="lg:col-span-2">
                                                    <select name="level" @disabled(! $canEditPlotting) title="Jabatan"
                                                        class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs disabled:opacity-75">
                                                        <option value="co" @selected($member->level === \App\Enums\ProkerMemberLevel::Co)>CO Divisi</option>
                                                        <option value="anggota" @selected($member->level !== \App\Enums\ProkerMemberLevel::Co)>Anggota</option>
                                                    </select>
                                                </div>
                                                <div class="lg:col-span-3 flex flex-wrap items-center justify-end gap-1.5">
                                                    <input type="hidden" name="status" :value="currentStatus">
                                                    @if ($canEditPlotting)
                                                        <template x-if="currentStatus === 'diajukan'">
                                                            <div class="flex items-center gap-1.5">
                                                                <button type="submit" :disabled="rowState === 'saving'"
                                                                    :class="rowState === 'saved' ? 'bg-emerald-600' : 'bg-[#0B2538] hover:bg-[#102332]'"
                                                                    class="min-w-[74px] px-2.5 py-1.5 rounded-lg text-white text-xs font-bold cursor-pointer transition disabled:opacity-60 text-center">
                                                                    <span x-text="rowState === 'saving' ? '...' : (rowState === 'saved' ? 'Tersimpan' : 'Simpan')"></span>
                                                                </button>
                                                                <button type="button" :disabled="rowState === 'saving'"
                                                                    @click="submitAction($el.closest('form'), 'ditetapkan')"
                                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition disabled:opacity-60">
                                                                    ACC
                                                                </button>
                                                                <button type="button" :disabled="rowState === 'saving'"
                                                                    @click="submitAction($el.closest('form'), 'ditolak')"
                                                                    class="px-2.5 py-1.5 rounded-lg border border-[#8C2518]/30 bg-white hover:bg-[#F9ECEA] text-[#8C2518] text-xs font-bold cursor-pointer transition disabled:opacity-60">
                                                                    Tolak
                                                                </button>
                                                            </div>
                                                        </template>
                                                        <template x-if="currentStatus !== 'diajukan'">
                                                            <div class="flex items-center gap-1.5">
                                                                <select x-model="currentStatus"
                                                                    class="rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                                                    @foreach (\App\Enums\ProkerAssignmentStatus::cases() as $st)
                                                                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" :disabled="rowState === 'saving'"
                                                                    :class="rowState === 'saved' ? 'bg-emerald-600' : 'bg-[#0B2538] hover:bg-[#102332]'"
                                                                    class="min-w-[78px] px-3 py-1.5 rounded-lg text-white text-xs font-bold cursor-pointer transition disabled:opacity-60 text-center">
                                                                    <span x-text="rowState === 'saving' ? '...' : (rowState === 'saved' ? 'Tersimpan' : 'Simpan')"></span>
                                                                </button>
                                                            </div>
                                                        </template>
                                                    @else
                                                        <span class="dash-badge"
                                                            :class="currentStatus === 'ditetapkan' ? 'dash-badge-success' : (currentStatus === 'ditolak' ? 'dash-badge-danger' : 'dash-badge-warning')"
                                                            x-text="currentStatus === 'ditetapkan' ? 'Ditetapkan' : (currentStatus === 'ditolak' ? 'Ditolak' : 'Diajukan')"></span>
                                                    @endif
                                                </div>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            <!-- TAB 2: Matriks Alokasi & Rekap Pengurus -->
            <div x-show="activeTab === 'matrix'" x-cloak>
        @if (($activityRecap ?? collect())->isNotEmpty())
            <div class="dash-card rounded-3xl overflow-hidden" x-data="{ recapView: 'matrix' }">
                <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-bold text-[#0B2538]">Matriks Alokasi Pengurus</h2>
                        <p class="text-xs text-[#5F6368]">
                            Pantau pembagian kepanitiaan tiap pengurus ({{ $activityRecap->where('meets_min', false)->count() }} belum memenuhi batas minimal {{ $window->min_prokers }} proker).
                        </p>
                    </div>
                    <div class="inline-flex items-center p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70 text-xs shrink-0 self-start sm:self-auto">
                        <button type="button" @click="recapView = 'matrix'"
                            :class="recapView === 'matrix' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                            class="px-3 py-1 rounded-full font-bold transition cursor-pointer">
                            Matriks
                        </button>
                        <button type="button" @click="recapView = 'list'"
                            :class="recapView === 'list' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                            class="px-3 py-1 rounded-full font-bold transition cursor-pointer">
                            Daftar
                        </button>
                    </div>
                </div>

                <!-- Mode 1: Daftar Ringkas -->
                <div x-show="recapView === 'list'" x-cloak class="border-t border-[#F2ECE0] overflow-x-auto">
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
                                <tr class="dash-tr">
                                    <td class="dash-td">
                                        <a href="{{ route('dashboard.account.member', $row['user']) }}" class="font-bold text-[#0B2538] hover:text-[#8C2518] hover:underline">
                                            {{ $row['user']->name }}
                                        </a>
                                        <div class="text-xs text-[#5F6368] font-mono">{{ $row['user']->nim ?: '-' }}</div>
                                    </td>
                                    <td class="dash-td text-center font-extrabold text-[#0B2538] whitespace-nowrap">
                                        {{ $row['total_count'] }} / {{ $window->max_prokers }}
                                    </td>
                                    <td class="dash-td">
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse ($row['items'] as $item)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $item['status'] === \App\Enums\ProkerAssignmentStatus::Ditetapkan ? 'bg-[#0B2538]/10 text-[#0B2538]' : 'bg-[#FAF5EB] text-[#5F6368] border border-[#DDD4C0]' }}">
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
                                    <td class="dash-td whitespace-nowrap">
                                        @if (! $row['meets_min'])
                                            <span class="dash-badge dash-badge-danger">Belum Memenuhi Min</span>
                                        @elseif ($row['at_max'])
                                            <span class="dash-badge dash-badge-info">Kuota Penuh</span>
                                        @else
                                            <span class="dash-badge dash-badge-success">Memenuhi</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mode 2: Matriks Alokasi (Pengurus x Proker) -->
                <div x-show="recapView === 'matrix'" class="border-t border-[#F2ECE0]">
                    <div class="px-5 py-2.5 bg-[#FAF8F4] border-b border-[#F2ECE0] flex flex-wrap items-center gap-3 text-[11px] text-[#5F6368]">
                        <span class="font-bold text-[#0B2538]">Keterangan:</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#8C2518]"></span> BPH Proker</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#0B2538]"></span> CO Divisi</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Anggota SIE</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full border border-dashed border-[#8C2518] bg-[#FAF5EB]"></span> Menunggu ACC</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs border-collapse">
                            <thead class="bg-[#FAF5EB] text-[#0B2538]">
                                <tr>
                                    <th class="sticky left-0 z-10 bg-[#FAF5EB] px-4 py-3 text-left font-bold border-b border-r border-[#EDE6D6] min-w-[200px]">
                                        Pengurus
                                    </th>
                                    @foreach ($prokers as $colProker)
                                        <th class="px-3 py-3 text-center font-bold border-b border-[#EDE6D6] min-w-[115px] align-top">
                                            <div class="leading-snug">{{ $colProker->name }}</div>
                                            @if (! ($colProker->counts_toward_plotting_limit ?? true))
                                                <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-[#EFE8DA] text-[9.5px] font-semibold text-[#5F6368]">Non-batas</span>
                                            @endif
                                        </th>
                                    @endforeach
                                    <th class="px-3 py-3 text-center font-bold border-b border-l border-[#EDE6D6] whitespace-nowrap">
                                        Total
                                    </th>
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
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-[#FAF5EB]/80 font-bold text-[#0B2538]">
                                <tr>
                                    <td class="sticky left-0 z-10 bg-[#FAF5EB] px-4 py-2.5 border-t border-r border-[#EDE6D6]">
                                        Total Panitia Terplot
                                    </td>
                                    @foreach ($prokers as $colProker)
                                        @php
                                            $colCount = $colProker->prokerUsers
                                                ->whereIn('status', [\App\Enums\ProkerAssignmentStatus::Diajukan, \App\Enums\ProkerAssignmentStatus::Ditetapkan])
                                                ->count();
                                        @endphp
                                        <td class="px-2 py-2.5 text-center border-t border-[#EDE6D6]">
                                            {{ $colCount }} org
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2.5 text-center border-t border-l border-[#EDE6D6]">—</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="dash-card rounded-3xl p-8 text-center text-[#5F6368]">
                Belum ada pengurus aktif yang masuk dalam alokasi plotting periode ini.
            </div>
        @endif
            </div>
        </div>
    @endif
</x-dashboard.layout>
