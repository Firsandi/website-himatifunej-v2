<x-dashboard.layout title="Plotting Proker" header="Plotting Proker">
    <x-dashboard.page-header
        eyebrow="BPH Umum & PEMTEK"
        title="Plotting Proker"
        description="Atur jadwal pemilihan, tetapkan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara), dan atur kuota divisi untuk proker aktif. Kepanitiaan SIE selanjutnya diatur oleh masing-masing BPH Proker.">
        <x-slot:actions>
            <x-dashboard.help-button
                eyebrow="Panduan Panel Plotting"
                title="Alur Plotting Kepanitiaan (BPH Umum)"
                summary="Empat langkah singkat mengatur pemilihan SIE dan menetapkan struktur BPH Proker pada periode aktif."
                guide-tab="plotting"
                :steps="[
                    ['role' => 'BPH Umum', 'title' => 'Atur Jadwal & Aturan Pemerataan', 'detail' => 'Tentukan waktu buka dan tutup plotting serta batas jumlah proker yang dapat dipilih pengurus periode 1 dan 2.'],
                    ['role' => 'BPH Umum', 'title' => 'Tetapkan BPH Proker & Kuota SIE', 'detail' => 'Tunjuk Ketua Pelaksana, Sekretaris, dan Bendahara Proker, atur kuota tiap SIE, serta aktifkan toggle Buka Panitia Eksternal bila proker menerima volunteer luar.'],
                    ['role' => 'BPH Umum', 'title' => 'Pantau Pengajuan Masuk', 'detail' => 'Cek daftar pengajuan SIE dari pengurus. Pengurus periode ke-3 dan BPH Umum otomatis dikecualikan dari plotting mandiri.'],
                    ['role' => 'BPH Umum', 'title' => 'Finalisasi Plotting', 'detail' => 'Setelah jadwal ditutup, klik Finalisasi agar status kepanitiaan berubah menjadi Ditetapkan dan menu Kelola Proker langsung terbuka bagi panitia.'],
                ]"
                :tips="[
                    'Proker internal-only akan otomatis menyembunyikan input kuota eksternal.',
                    'Jika ada revisi pasca penutupan, gunakan tombol Buka Kembali (Reopen) tanpa menghapus penetapan yang sudah ada.',
                ]" />
        </x-slot:actions>
    </x-dashboard.page-header>

    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $canEditPlotting = auth()->user()?->can('manage-plotting-actions') ?? false;
    @endphp

    @if (! $canEditPlotting)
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
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
            <x-dashboard.stat-card label="Periode Aktif" :value="$activePeriod->cabinet_name ?: $activePeriod->name" accent="navy" tag="PERIODE" :href="auth()->user()?->canManageSystem() ? route('dashboard.admin.periods.index') : null" />
            <x-dashboard.stat-card label="Menunggu ACC BPH Proker" :value="$pendingCount" accent="maroon" tag="PENGAJUAN" />
            <x-dashboard.stat-card
                label="Panitia Ditetapkan"
                :value="$officialCount"
                accent="navy"
                tag="RESMI"
                :hint="$latestCohorts !== [] ? 'Otomatis dapat ikut plotting: Non-BPH Umum Angkatan ' . implode(' & ', $latestCohorts) : 'Otomatis dapat ikut plotting: Pengurus Aktif Non-BPH Umum'" />
        </div>

        <!-- Pengaturan Jadwal & Aturan Plotting -->
        <div class="dash-card rounded-3xl p-6 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B2538]">1. Jadwal &amp; Aturan Pemerataan Plotting</h2>
                    <p class="text-xs text-[#5F6368]">Status saat ini:
                        @if ($window->is_finalized)
                            <span class="dash-badge dash-badge-success">Difinalisasi</span>
                        @elseif ($window->isCurrentlyOpen())
                            <span class="dash-badge dash-badge-success">Dibuka</span>
                        @else
                            <span class="dash-badge dash-badge-neutral">Ditutup</span>
                        @endif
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
                        <form action="{{ route('dashboard.plotting.finalize') }}" method="POST"
                            data-confirm="Finalisasi plotting periode ini? Jadwal pemilihan akan ditutup dan jobdesk template otomatis dibuat.">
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
                                Buka Kembali (Override BPH)
                            </button>
                        </form>
                    @endif
                </div>
                @endif
            </div>

            <form action="{{ route('dashboard.plotting.window.update') }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">
                <fieldset @disabled(! $canEditPlotting) class="grid grid-cols-1 md:grid-cols-3 gap-4 disabled:opacity-75">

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

                <div class="grid grid-cols-3 gap-2 items-end">
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1">Maks Divisi Sama</label>
                        <input type="number" name="max_same_division" min="1" max="20"
                            value="{{ old('max_same_division', $window->max_same_division) }}"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1">Min Proker</label>
                        <input type="number" name="min_prokers" min="0" max="20"
                            value="{{ old('min_prokers', $window->min_prokers) }}"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1">Maks Proker</label>
                        <input type="number" name="max_prokers" min="1" max="20"
                            value="{{ old('max_prokers', $window->max_prokers) }}"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-4 pt-1">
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
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Simpan Pengaturan</button>
                    @endif
                </div>
                </fieldset>
            </form>
        </div>

        <!-- Kelola Divisi SIE (Tambah SIE baru seperti Konsumsi, Keamanan, dll.) -->
        <div class="dash-card rounded-3xl p-6 mb-6" x-data="{ openAddSie: false }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B2538]">2. Daftar Divisi Panitia (SIE) — Preset Umum</h2>
                    <p class="text-xs text-[#5F6368]">SIE preset umum tersedia di seluruh proker. Untuk SIE yang hanya dibutuhkan proker tertentu, tambahkan langsung di dalam detail masing-masing proker di bawah.</p>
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

        <!-- Keseimbangan Kuota (Supply vs Demand) -->
        @if (isset($quotaBalance))
            @php
                $qbStatus = $quotaBalance['status'];
                $qbBadgeClass = $qbStatus === 'balanced'
                    ? 'dash-badge-success'
                    : ($qbStatus === 'shortage' ? 'dash-badge-danger' : 'dash-badge-warning');
                $qbBadgeLabel = $qbStatus === 'balanced'
                    ? 'Seimbang'
                    : ($qbStatus === 'shortage' ? 'Slot Internal Melebihi Kapasitas' : 'Slot Internal di Bawah Minimal');
            @endphp
            <div class="dash-card p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg font-bold text-[#0B2538]">Keseimbangan Kuota (Supply vs Demand)</h2>
                        <p class="text-xs text-[#5F6368]">Ringkasan total kebutuhan slot seluruh proker aktif dibanding kapasitas pengurus eligible sebelum plotting dibuka.</p>
                    </div>
                    <span class="dash-badge {{ $qbBadgeClass }} self-start sm:self-auto">{{ $qbBadgeLabel }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-4 space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Kapasitas Pengurus Eligible</p>
                        <p class="font-display text-2xl font-bold text-[#0B2538]">{{ $quotaBalance['min_capacity'] }} – {{ $quotaBalance['max_capacity'] }} <span class="text-xs font-sans font-normal text-[#5F6368]">slot</span></p>
                        <p class="text-xs text-[#5F6368]">{{ $quotaBalance['eligible_count'] }} pengurus aktif ({{ $window?->min_prokers ?? 1 }}–{{ $window?->max_prokers ?? 3 }} proker/orang)</p>
                    </div>

                    <div class="rounded-2xl border border-[#DDD4C0] bg-white p-4 space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Total Slot Internal Dibuka</p>
                        <p class="font-display text-2xl font-bold text-[#0B2538]">{{ $quotaBalance['total_internal_slots'] }} <span class="text-xs font-sans font-normal text-[#5F6368]">slot</span></p>
                        <p class="text-xs text-[#5F6368]">Dari {{ $prokers->count() }} proker aktif periode ini</p>
                    </div>

                    <div class="rounded-2xl border border-[#DDD4C0] bg-white p-4 space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Total Slot Panitia Eksternal</p>
                        <p class="font-display text-2xl font-bold text-[#8C2518]">{{ $quotaBalance['total_external_slots'] }} <span class="text-xs font-sans font-normal text-[#5F6368]">slot</span></p>
                        <p class="text-xs text-[#5F6368]">Terpisah dari kuota plotting internal pengurus</p>
                    </div>
                </div>

                @if ($quotaBalance['by_division']->isNotEmpty())
                    <div class="pt-2 border-t border-[#F2ECE0] space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Rekap Kebutuhan per Divisi SIE</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($quotaBalance['by_division'] as $divStat)
                                <div class="inline-flex items-center gap-2 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] px-3 py-1.5 text-xs">
                                    <span class="font-bold text-[#0B2538]">{{ $divStat['name'] }}</span>
                                    <span class="text-[#5F6368]">Internal: <strong class="text-[#102332]">{{ $divStat['internal'] }}</strong></span>
                                    @if ($divStat['external'] > 0)
                                        <span class="px-1.5 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] font-bold text-[10px]">+{{ $divStat['external'] }} eksternal</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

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
                @endphp
                <div class="dash-card rounded-3xl overflow-hidden" x-data="{ expanded: false }">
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
                                    <span class="dash-badge whitespace-nowrap {{ $proker->is_self_plotting_open ? 'dash-badge-success' : 'dash-badge-danger' }}">
                                        {{ $proker->is_self_plotting_open ? 'Plotting Terbuka' : 'Penunjukan Langsung' }}
                                    </span>
                                    <span class="dash-badge whitespace-nowrap {{ $proker->allows_external_committee ? 'dash-badge-info' : 'dash-badge-neutral' }}">
                                        {{ $proker->allows_external_committee ? 'Panitia Eksternal Aktif' : 'Khusus Internal' }}
                                    </span>
                                    @if ($proker->allowed_year_entry)
                                        <span class="dash-badge dash-badge-warning whitespace-nowrap">
                                            Khusus Periode Ke-2
                                        </span>
                                    @elseif ($latestCohorts !== [])
                                        <span class="dash-badge dash-badge-neutral whitespace-nowrap">
                                            Angkatan {{ implode(' & ', $latestCohorts) }}
                                        </span>
                                    @endif
                                    <span class="dash-badge dash-badge-neutral whitespace-nowrap">
                                        {{ $sieMembers->count() }} Panitia SIE
                                    </span>
                                    @if ($prokerPendingCount > 0)
                                        <span class="dash-badge dash-badge-warning whitespace-nowrap">
                                            {{ $prokerPendingCount }} Menunggu ACC
                                        </span>
                                    @endif
                                    @if ($prokerTotalJobdesks > 0)
                                        <span class="dash-badge whitespace-nowrap {{ $prokerJobdeskPct === 100 ? 'dash-badge-success' : 'dash-badge-info' }}">
                                            Jobdesk: {{ $prokerDoneJobdesks }}/{{ $prokerTotalJobdesks }} ({{ $prokerJobdeskPct }}%)
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-[#5F6368] truncate">
                                    BPH Proker:
                                    @forelse ($bphMembers as $bph)
                                        <span class="inline-block mr-2 font-semibold text-[#102332]">{{ $bph->prokerDivision?->name }}: {{ $bph->name }}</span>
                                    @empty
                                        <span class="italic">Belum ditetapkan</span>
                                    @endforelse
                                </p>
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
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-4 border-b border-[#F2ECE0]">
                            <div class="text-xs text-[#5F6368]">
                                <span class="font-bold text-[#0B2538] uppercase tracking-wider">Mode Plotting &amp; Kelayakan</span>
                                @if (! $proker->allowed_year_entry && $latestCohorts !== [])
                                    <span class="block mt-0.5">Otomatis: Angkatan {{ implode(' & ', $latestCohorts) }} (Non-BPH Umum)</span>
                                @endif
                            </div>

                            <form action="{{ route('dashboard.plotting.prokers.settings', $proker) }}" method="POST"
                                x-data="{
                                    selfOpen: @js((bool) $proker->is_self_plotting_open),
                                    secondYearOnly: @js((bool) $proker->allowed_year_entry),
                                    allowsExternal: @js((bool) $proker->allows_external_committee),
                                }"
                                class="flex flex-wrap items-center gap-3 bg-[#FAF5EB] rounded-2xl px-3.5 py-2.5 text-xs">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_self_plotting_open" :value="selfOpen ? 1 : 0">
                                <input type="hidden" name="second_year_only" :value="secondYearOnly ? 1 : 0">
                                <input type="hidden" name="allows_external_committee" :value="allowsExternal ? 1 : 0">

                                <button type="button" @disabled(! $canEditPlotting) @click="selfOpen = !selfOpen"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none">
                                    <span class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors"
                                        :class="selfOpen ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="selfOpen ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Boleh Pilih Sendiri</span>
                                </button>

                                <button type="button" @disabled(! $canEditPlotting) @click="secondYearOnly = !secondYearOnly"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none">
                                    <span class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors"
                                        :class="secondYearOnly ? 'bg-[#0B2538]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="secondYearOnly ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Khusus Periode Ke-2 (mis. COD)</span>
                                </button>

                                <button type="button" @disabled(! $canEditPlotting) @click="allowsExternal = !allowsExternal"
                                    class="inline-flex items-center gap-2 font-semibold text-[#102332] {{ $canEditPlotting ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed' }} select-none">
                                    <span class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors"
                                        :class="allowsExternal ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                            :class="allowsExternal ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                    </span>
                                    <span>Buka Panitia Eksternal</span>
                                </button>

                                @if ($canEditPlotting)
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0B2538] hover:bg-[#102332] text-white font-bold cursor-pointer">Simpan Mode</button>
                                @endif
                            </form>
                        </div>

                    <!-- Penunjukan 3 BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) — Khusus Tahun Ke-2 + Anti-Rangkap -->
                    @php
                        $currentHolders = [];
                        foreach ($bphSlots as $field => $slot) {
                            $slotDiv = $slot['division'];
                            $holder = $slotDiv ? $bphMembers->firstWhere('proker_division_id', $slotDiv->id) : null;
                            $currentHolders[$field] = $holder?->user_id ? (string) $holder->user_id : '';
                        }
                    @endphp
                    <form action="{{ route('dashboard.plotting.bph.assign', $proker) }}" method="POST"
                        x-data="{
                            selected: @js($currentHolders),
                            isTakenElsewhere(field, userId) {
                                const id = String(userId);
                                if (!id) return false;
                                return Object.entries(this.selected).some(([k, v]) => k !== field && String(v) === id);
                            },
                            hasDuplicate() {
                                const vals = Object.values(this.selected).filter(v => v !== '');
                                return vals.length !== new Set(vals).size;
                            }
                        }"
                        class="bg-[#FAF5EB] rounded-2xl p-4 space-y-3">
                        @csrf
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#0B2538]">
                                Penunjukan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara)
                            </p>
                            <span class="text-[11px] text-[#5F6368]">
                                Khusus pengurus periode ke-2 non-BPH Umum (sudah menjalani 1 periode sebelumnya)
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
                                            <option value="{{ $u->id }}"
                                                :disabled="isTakenElsewhere('{{ $field }}', '{{ $u->id }}')">
                                                {{ $u->name }}{{ $u->resolvedYearEntry() ? ' (' . $u->resolvedYearEntry() . ')' : '' }}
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

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <p class="text-[11px] text-[#5F6368]">
                                Pengurus yang ditunjuk sebagai BPH Proker otomatis mendapatkan akses mengatur kepanitiaan SIE (Acara, Perlengkapan, Humas, PDD, CO &amp; Anggota) di menu <strong>Proker Saya</strong>.
                            </p>
                            @if ($canEditPlotting)
                                <button type="submit" :disabled="hasDuplicate()"
                                    :class="hasDuplicate() ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'"
                                    class="dash-btn-sm dash-btn-primary">Simpan BPH Proker</button>
                            @endif
                        </div>
                    </form>

                    <!-- Kuota Divisi Panitia (Internal & Eksternal) + SIE Khusus Proker -->
                    <div class="space-y-3" x-data="{ addCustomSie: false }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Kuota Divisi Panitia (SIE)</p>
                                <span class="text-[11px] text-[#5F6368]">Isi <strong>Eksternal = 0</strong> jika divisi khusus pengurus internal saja.</span>
                            </div>
                            @if ($canEditPlotting)
                                <button type="button" @click="addCustomSie = !addCustomSie"
                                    class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                    <span x-text="addCustomSie ? 'Tutup Form SIE Khusus' : '+ SIE Khusus ' + @js($proker->name)"></span>
                                </button>
                            @endif
                        </div>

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

                        <form action="{{ route('dashboard.plotting.quotas.update', $proker) }}" method="POST" class="space-y-3">
                            @csrf
                            @method('PUT')
                            <fieldset @disabled(! $canEditPlotting) class="space-y-3 disabled:opacity-80">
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
                                        @if ($proker->allows_external_committee)
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <span class="block text-[10px] font-bold uppercase text-[#0B2538] mb-0.5">Internal</span>
                                                    <input type="number" name="quotas[{{ $div->id }}]" min="0" max="200"
                                                        value="{{ $quotaRow?->quota ?? 0 }}"
                                                        class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-sm">
                                                </div>
                                                <div>
                                                    <span class="block text-[10px] font-bold uppercase text-[#8C2518] mb-0.5">Eksternal</span>
                                                    <input type="number" name="external_quotas[{{ $div->id }}]" min="0" max="200"
                                                        value="{{ $quotaRow?->external_quota ?? 0 }}"
                                                        class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-sm">
                                                </div>
                                            </div>
                                        @else
                                            <div>
                                                <span class="block text-[10px] font-bold uppercase text-[#0B2538] mb-0.5">Kuota Internal</span>
                                                <input type="number" name="quotas[{{ $div->id }}]" min="0" max="200"
                                                    value="{{ $quotaRow?->quota ?? 0 }}"
                                                    class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-sm">
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if ($canEditPlotting)
                                <div class="text-right">
                                    <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer">Simpan Kuota</button>
                                </div>
                            @endif
                            </fieldset>
                        </form>
                    </div>

                    <!-- Daftar Pendaftar & Penetapan CO / Anggota oleh BPH Umum -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">
                                Daftar Pendaftar &amp; Penetapan CO / Anggota SIE ({{ $sieMembers->count() }})
                            </p>
                            <span class="text-[11px] text-[#5F6368]">
                                @if ($proker->allowsBphProkerCommitteeManagement())
                                    BPH Umum &amp; BPH Proker (khusus COD/penunjukan langsung) dapat menetapkan CO &amp; panitia SIE
                                @else
                                    Penetapan CO Divisi &amp; ACC pendaftar dilakukan oleh BPH Umum
                                @endif
                            </span>
                        </div>
                        <div class="space-y-2">
                            @forelse ($sieMembers as $member)
                                <form action="{{ route('dashboard.plotting.assignments.update', $member) }}" method="POST"
                                    class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center rounded-xl bg-[#F2ECE0]/50 px-3 py-2.5 text-sm">
                                    @csrf
                                    @method('PATCH')
                                    <div class="md:col-span-4">
                                        <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs text-[#5F6368] mt-0.5">
                                            <span class="font-mono">{{ $member->nim }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-white border border-[#DDD4C0] text-[10px] font-semibold">{{ $member->assigned_by === 'self' ? 'Pilih Sendiri' : ($member->assigned_by === 'external' ? 'Eksternal' : 'Ditunjuk BPH') }}</span>
                                        </div>
                                    </div>
                                    <div class="md:col-span-3">
                                        <select name="proker_division_id" @disabled(! $canEditPlotting) class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs disabled:opacity-75">
                                            @foreach ($prokerMemberDivisions as $div)
                                                <option value="{{ $div->id }}" @selected($member->proker_division_id === $div->id)>{{ $div->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <select name="level" @disabled(! $canEditPlotting) class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs disabled:opacity-75">
                                            <option value="co" @selected($member->level === \App\Enums\ProkerMemberLevel::Co)>CO Divisi</option>
                                            <option value="anggota" @selected($member->level !== \App\Enums\ProkerMemberLevel::Co)>Anggota</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <select name="status" @disabled(! $canEditPlotting) class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs disabled:opacity-75">
                                            @foreach (\App\Enums\ProkerAssignmentStatus::cases() as $st)
                                                <option value="{{ $st->value }}" @selected($member->status === $st)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-1 text-right">
                                        @if ($canEditPlotting)
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold cursor-pointer">Simpan</button>
                                        @endif
                                    </div>
                                </form>
                            @empty
                                <p class="text-xs text-[#5F6368] italic">Belum ada pendaftar atau panitia SIE di proker ini.</p>
                            @endforelse
                        </div>
                    </div>
                    </div>
                </div>
            @empty
                <div class="dash-card rounded-3xl p-8 text-center text-[#5F6368]">
                    Belum ada program kerja aktif pada periode {{ $activePeriod->name }}.
                </div>
            @endforelse
        </div>

        <!-- 3. Rekap Keaktifan & Pemerataan Pengurus (Collapsible) -->
        @if (($activityRecap ?? collect())->isNotEmpty())
            <div class="dash-card rounded-3xl overflow-hidden mt-6" x-data="{ openRecap: false }">
                <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-bold text-[#0B2538]">3. Rekap Keaktifan &amp; Pemerataan Pengurus</h2>
                        <p class="text-xs text-[#5F6368]">
                            Pantau jumlah kepanitiaan tiap pengurus eligible ({{ $activityRecap->where('meets_min', false)->count() }} belum memenuhi batas minimal {{ $window->min_prokers }} proker).
                        </p>
                    </div>
                    <button type="button" @click="openRecap = !openRecap"
                        class="dash-btn-sm dash-btn-secondary cursor-pointer inline-flex items-center gap-1.5 shrink-0">
                        <span x-text="openRecap ? 'Tutup Rekap' : 'Lihat Rekap (' + {{ $activityRecap->count() }} + ' Pengurus)'"></span>
                        <span class="text-[10px] transition-transform" :class="openRecap ? 'rotate-180' : ''">&#9660;</span>
                    </button>
                </div>

                <div x-show="openRecap" x-cloak class="border-t border-[#F2ECE0] overflow-x-auto">
                    <table class="dash-table">
                        <thead class="dash-thead">
                            <tr>
                                <th class="dash-th">Pengurus</th>
                                <th class="dash-th text-center">Proker</th>
                                <th class="dash-th">Daftar Kepanitiaan</th>
                                <th class="dash-th">Status Pemerataan</th>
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
                                                <span class="text-xs text-[#5F6368] italic">Belum mengambil proker</span>
                                            @endforelse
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
            </div>
        @endif
    @endif
</x-dashboard.layout>
