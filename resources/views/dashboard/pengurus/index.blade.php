<x-dashboard.layout title="Dashboard Pengurus" header="Beranda">
    @if ($user->onboarded_at === null)
        <div class="mb-5 rounded-3xl bg-[#F9ECEA] border border-[#8C2518]/25 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-0.5">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#8C2518]">Aktivasi Akun Baru</div>
                <p class="text-sm font-semibold text-[#102332]">Lengkapi aktivasi singkat untuk mengatur password login NIM &amp; kontak internal Anda.</p>
            </div>
            <a href="{{ route('dashboard.onboarding.show') }}" class="dash-btn-sm dash-btn-primary shrink-0">
                Mulai Aktivasi &rarr;
            </a>
        </div>
    @endif

    <!-- Hero Banner (Navy Native Card on Mobile, Light Bento Card on Desktop) -->
    <div class="rounded-[26px] sm:rounded-[32px] bg-[#0B2538] text-white sm:bg-white sm:text-[#102332] sm:dash-card p-5 sm:p-8 mb-5 sm:mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-md sm:shadow-none">
        <div class="space-y-1.5 sm:space-y-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($activeAssignment?->position)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 text-[#E6DEC8] sm:bg-[#F9ECEA] sm:text-[#8C2518] uppercase tracking-wider text-[10px] sm:text-[11px] font-bold">
                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>{{ $activeAssignment->position->label() }}</span>
                    </span>
                    @if ($activeAssignment->division)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 text-white/90 sm:bg-[#FAF5EB] sm:text-[#0B2538] sm:border sm:border-[#DDD4C0] text-[10.5px] sm:text-[11px] font-semibold">
                            <svg class="w-3 h-3 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>{{ $activeAssignment->division->name }}</span>
                        </span>
                    @endif
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 text-[#E6DEC8] sm:bg-[#F9ECEA] sm:text-[#8C2518] uppercase tracking-wider text-[10px] sm:text-[11px] font-bold">
                        Pengurus Aktif
                    </span>
                @endif
            </div>
            <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">Halo, {{ explode(' ', $user->name)[0] }}</h2>
            <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1 text-xs sm:text-sm text-[#AEBBCB] sm:text-[#5F6368]">
                @if ($user->nim)
                    <span class="inline-flex items-center gap-1.5 font-mono">
                        <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                        </svg>
                        <span>{{ $user->nim }}</span>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>{{ $activePeriod?->name ?? $user->email }}</span>
                </span>
            </div>
        </div>
        <div class="hidden sm:flex flex-wrap gap-2.5 shrink-0">
            @if ($user->canParticipateInPlotting($activePeriod))
                <a href="{{ route('dashboard.pengurus.plotting.index') }}" class="dash-btn dash-btn-secondary">
                    Plotting Proker
                </a>
                <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="dash-btn dash-btn-primary">
                    Proker Saya &rarr;
                </a>
            @else
                @if ($user->isPemtek($activePeriod))
                    <a href="{{ route('dashboard.admin.users.index') }}" class="dash-btn dash-btn-secondary">
                        Organisasi &amp; Anggota
                    </a>
                @endif
                @if ($user->isBphUmum($activePeriod))
                    <a href="{{ route('dashboard.plotting.index') }}" class="dash-btn dash-btn-primary">
                        Panel Plotting BPH &rarr;
                    </a>
                @else
                    <a href="{{ route('dashboard.publications.index') }}" class="dash-btn dash-btn-primary">
                        Approval Publikasi &rarr;
                    </a>
                @endif
            @endif
        </div>
    </div>

    <!-- Mobile 3-Col Compact Bento Stats (< md) -->
    <div class="grid grid-cols-3 gap-2.5 mb-5 md:hidden">
        @if ($showPlottingMode ?? false)
            <a href="{{ route('dashboard.pengurus.plotting.index') }}" class="group rounded-2xl bg-[#8C2518] text-white p-3.5 shadow-2xs flex flex-col justify-between gap-2 transition active:scale-[0.98]">
                <div class="flex items-start justify-between gap-1">
                    <div class="font-display text-2xl font-extrabold leading-none">{{ $window ? ($plottingTakenCount . '/' . $window->max_prokers) : $plottingTakenCount }}</div>
                    <span class="w-6 h-6 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17" /></svg>
                    </span>
                </div>
                <div class="text-[11px] font-semibold text-[#F9ECEA]">Plotting</div>
            </a>
        @else
            <a href="{{ route('dashboard.publications.index', ['scope' => 'action']) }}" class="group rounded-2xl {{ ($pendingPubCount ?? 0) > 0 ? 'bg-[#8C2518] text-white' : 'bg-white border border-[#DDD4C0] text-[#0B2538]' }} p-3.5 shadow-2xs flex flex-col justify-between gap-2 transition active:scale-[0.98]">
                <div class="flex items-start justify-between gap-1">
                    <div class="font-display text-2xl font-extrabold leading-none">{{ $pendingPubCount ?? 0 }}</div>
                    <span class="w-6 h-6 rounded-full {{ ($pendingPubCount ?? 0) > 0 ? 'bg-white/15 text-white' : 'bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538]' }} flex items-center justify-center shrink-0">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17" /></svg>
                    </span>
                </div>
                <div class="text-[11px] font-semibold {{ ($pendingPubCount ?? 0) > 0 ? 'text-[#F9ECEA]' : 'text-[#5F6368]' }}">Aksi Pub</div>
            </a>
        @endif
        <a href="{{ route('dashboard.meetings.index') }}" class="group rounded-2xl bg-white border border-[#DDD4C0] p-3.5 shadow-2xs flex flex-col justify-between gap-2 transition active:scale-[0.98]">
            <div class="flex items-start justify-between gap-1">
                <div class="font-display text-2xl font-extrabold text-[#0B2538] leading-none">{{ ($upcomingMeetings ?? collect())->count() }}</div>
                <span class="w-6 h-6 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17" /></svg>
                </span>
            </div>
            <div class="text-[11px] font-semibold text-[#5F6368]">Rapat</div>
        </a>
        <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="group rounded-2xl bg-white border border-[#DDD4C0] p-3.5 shadow-2xs flex flex-col justify-between gap-2 transition active:scale-[0.98]">
            <div class="flex items-start justify-between gap-1">
                <div class="font-display text-2xl font-extrabold text-[#0B2538] leading-none">{{ $activeJobdeskCount }}</div>
                <span class="w-6 h-6 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17" /></svg>
                </span>
            </div>
            <div class="text-[11px] font-semibold text-[#5F6368]">Jobdesk</div>
        </a>
    </div>

    <!-- Desktop Ringkasan Statistik Adaptif (md+) -->
    <div class="hidden md:grid grid-cols-3 gap-4 mb-6">
        @if ($showPlottingMode ?? false)
            <x-dashboard.stat-card
                label="Kuota Plotting Aktif"
                :value="$window ? ($plottingTakenCount . ' / ' . $window->max_prokers) : $plottingTakenCount"
                accent="maroon"
                tag="DIBUKA"
                :href="route('dashboard.pengurus.plotting.index')"
                :hint="'Minimal ' . $window->min_prokers . ' proker pada periode ' . ($activePeriod?->name ?? 'aktif') . '.'" />
        @else
            <x-dashboard.stat-card
                label="Perlu Tindakan Publikasi"
                :value="$pendingPubCount ?? 0"
                :accent="($pendingPubCount ?? 0) > 0 ? 'maroon' : 'navy'"
                tag="PUBLIKASI"
                :href="auth()->user()?->canAccessPublicationTickets() ? route('dashboard.publications.index', ['scope' => 'action']) : null"
                hint="Tiket publikasi yang saat ini menunggu giliran Anda." />
        @endif

        <x-dashboard.stat-card
            label="Rapat Terdekat"
            :value="($upcomingMeetings ?? collect())->count()"
            accent="navy"
            tag="AGENDA"
            :href="route('dashboard.meetings.index')"
            hint="Agenda rapat organisasi, divisi, dan proker mendatang." />

        <x-dashboard.stat-card
            label="Jobdesk Aktif Saya"
            :value="$activeJobdeskCount"
            accent="navy"
            tag="JOBDESK"
            :href="route('dashboard.pengurus.prokers.index')"
            :hint="$doneJobdeskCount . ' jobdesk sudah selesai dikerjakan.'" />
    </div>

    <!-- Rapat Terdekat & Perlu Tindakan Publikasi -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="dash-card rounded-[28px] p-5 sm:p-6 space-y-3.5">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#F2ECE0]">
                <div>
                    <h3 class="font-display text-base sm:text-lg font-bold text-[#0B2538]">Rapat Terdekat Anda</h3>
                    <p class="text-xs text-[#5F6368]">Pengingat otomatis aktif H-1 dan 1 jam sebelum rapat.</p>
                </div>
                <a href="{{ route('dashboard.meetings.index') }}" class="text-xs font-bold text-[#8C2518] hover:underline shrink-0">
                    Semua &rarr;
                </a>
            </div>
            <div class="space-y-2.5">
                @forelse (($upcomingMeetings ?? collect()) as $mtg)
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-[10.5px] font-bold uppercase text-[#8C2518]">{{ $mtg->scopeLabel() }}</div>
                            <div class="font-bold text-sm text-[#0B2538] truncate">{{ $mtg->title }}</div>
                            <div class="text-xs text-[#5F6368] mt-0.5">
                                {{ $mtg->scheduled_at->translatedFormat('d M Y — H:i') }} WIB
                                @if ($mtg->location) ({{ $mtg->location }}) @endif
                            </div>
                        </div>
                        @if ($mtg->meeting_url)
                            <a href="{{ $mtg->meeting_url }}" target="_blank" rel="noopener noreferrer"
                                class="dash-btn-sm dash-btn-primary shrink-0">Gabung &nearr;</a>
                        @else
                            <a href="{{ route('dashboard.meetings.index') }}" class="dash-btn-sm dash-btn-soft shrink-0">Detail</a>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-[#5F6368] italic py-4 text-center">Belum ada jadwal rapat mendatang.</p>
                @endforelse
            </div>
        </div>

        <div class="dash-card rounded-[28px] p-5 sm:p-6 space-y-3.5">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#F2ECE0]">
                <div>
                    <h3 class="font-display text-base sm:text-lg font-bold text-[#0B2538]">
                        {{ ($pendingPubCount ?? 0) > 0 ? 'Antrean Publikasi (Giliran Anda)' : ($isSupervisor ? 'Monitoring Proker Berlangsung' : 'Proker Berlangsung Anda') }}
                    </h3>
                    <p class="text-xs text-[#5F6368]">
                        {{ ($pendingPubCount ?? 0) > 0 ? 'Segera ACC, revisi, atau lanjutkan konten berikut.' : 'Progress jobdesk dan kelengkapan 6 arsip utama.' }}
                    </p>
                </div>
                <a href="{{ ($pendingPubCount ?? 0) > 0 ? route('dashboard.publications.index', ['scope' => 'action']) : route('dashboard.archives.bank.index') }}"
                    class="text-xs font-bold text-[#8C2518] hover:underline shrink-0">
                    Buka &rarr;
                </a>
            </div>
            <div class="space-y-2.5">
                @if (($pendingPubCount ?? 0) > 0)
                    @foreach ($pendingPubTickets as $pt)
                        <a href="{{ route('dashboard.publications.index', ['scope' => 'action', 'proker_id' => $pt->proker_id]) }}"
                            class="flex items-center justify-between gap-3 rounded-2xl bg-[#FAF5EB] border border-[#8C2518]/25 hover:border-[#8C2518] p-3.5 transition">
                            <div class="min-w-0">
                                <div class="text-[10.5px] font-bold uppercase text-[#8C2518]">{{ $pt->proker?->name }}</div>
                                <div class="font-bold text-sm text-[#0B2538] truncate">{{ $pt->title }}</div>
                            </div>
                            <span class="dash-badge dash-badge-warning shrink-0">{{ $pt->status->label() }}</span>
                        </a>
                    @endforeach
                @else
                    @forelse (($ongoingProkers ?? collect()) as $op)
                        @php $pct = $op->jobdesks_count > 0 ? (int) round(($op->done_jobdesks_count / $op->jobdesks_count) * 100) : 0; @endphp
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-[#0B2538] truncate">{{ $op->name }}</span>
                                <span class="text-[11px] font-bold text-[#5F6368] shrink-0">
                                    Jobdesk {{ $op->done_jobdesks_count }}/{{ $op->jobdesks_count }} | Arsip {{ $op->core_archives_count }}/6
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[#E6DEC8] overflow-hidden">
                                <div class="h-full rounded-full {{ $pct === 100 ? 'bg-emerald-600' : 'bg-[#0B2538]' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#5F6368] italic py-4 text-center">Belum ada proker berlangsung saat ini.</p>
                    @endforelse
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Daftar Jobdesk Aktif / Mendatang -->
        <div class="lg:col-span-7 dash-card rounded-[28px] p-6 space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#F2ECE0]">
                <div>
                    <h3 class="font-display text-lg font-bold text-[#0B2538]">Jobdesk Aktif Anda</h3>
                    <p class="text-xs text-[#5F6368]">Daftar tugas kepanitiaan yang belum selesai pada proker Anda.</p>
                </div>
                <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="text-xs font-bold text-[#8C2518] hover:underline shrink-0">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="space-y-2.5">
                @forelse ($upcomingJobdesks as $jobdesk)
                    <a href="{{ route('dashboard.pengurus.prokers.edit', ['proker' => $jobdesk->proker_id, 'tab' => 'jobdesk']) }}"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-2xl border border-[#F2ECE0] bg-[#FAF8F4] hover:border-[#8C2518]/40 px-4 py-3 transition">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#0B2538] truncate">{{ $jobdesk->title }}</div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-[#5F6368] mt-1">
                                <span class="font-semibold text-[#0B2538]">{{ $jobdesk->proker?->name }}</span>
                                @if ($jobdesk->prokerDivision)
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-[#DDD4C0] text-[10.5px] font-semibold text-[#5F6368]">
                                        {{ $jobdesk->prokerDivision->shortName() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if ($jobdesk->deadline_at)
                                <span class="text-[11px] font-mono text-[#5F6368]">
                                    {{ $jobdesk->deadline_at->format('d M Y') }}
                                </span>
                            @endif
                            <span class="dash-badge whitespace-nowrap {{ $jobdesk->status === \App\Enums\JobdeskStatus::InProgress ? 'dash-badge-warning' : 'dash-badge-neutral' }}">
                                {{ $jobdesk->status?->label() ?? 'Pending' }}
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl bg-[#FAF8F4] border border-dashed border-[#DDD4C0] p-6 text-center text-xs text-[#5F6368]">
                        Tidak ada jobdesk tertunda saat ini. Mantap!
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Akses Modul Terbuka -->
        <div class="lg:col-span-5 rounded-[28px] bg-[#E6DEC8] border border-[#DDD4C0] p-6 flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0B2538]">Akses Modul Anda</p>
                    <h3 class="font-display text-lg font-bold text-[#102332]">Pintasan Fitur Terbuka</h3>
                </div>

                <div class="grid grid-cols-1 gap-2.5">
                    @if ($user->canAccessPublicationTickets())
                        <a href="{{ route('dashboard.publications.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#8C2518] hover:bg-[#F9ECEA] shadow-2xs transition">
                            <span>Approval Publikasi Konten</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    @if ($user->isBphUmum())
                        <a href="{{ route('dashboard.plotting.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#0B2538] hover:text-[#8C2518] shadow-2xs transition">
                            <span>Panel Plotting BPH Umum</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    @if ($user->canManagePemilu())
                        <a href="{{ route('dashboard.admin.elections.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#0B2538] hover:text-[#8C2518] shadow-2xs transition">
                            <span>Kelola Pemilu <span class="text-[11px] font-normal text-[#5F6368]">({{ $user->canManagePemiluFull() ? 'Penuh' : 'Operasional CO' }})</span></span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    @if ($user->canManageIthings())
                        <a href="{{ route('dashboard.admin.ithings-products.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#0B2538] hover:text-[#8C2518] shadow-2xs transition">
                            <span>Kelola Produk iThings</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    @if ($user->canManagePublication())
                        <a href="{{ route('dashboard.admin.posts.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#0B2538] hover:text-[#8C2518] shadow-2xs transition">
                            <span>Publikasi &amp; Berita</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    @if ($user->canAccessForms())
                        <a href="{{ route('dashboard.admin.forms.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#0B2538] hover:text-[#8C2518] shadow-2xs transition">
                            <span>{{ $user->canManageFormsAndCertificates() ? 'HIMATIF Forms & E-Sertifikat' : 'HIMATIF Forms' }}</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    @if ($user->canManageShortUrls())
                        <a href="{{ route('dashboard.admin.short-urls.index') }}"
                            class="flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-bold text-[#0B2538] hover:text-[#8C2518] shadow-2xs transition">
                            <span>Short URL HIMATIF</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                    @endif

                    <a href="{{ route('dashboard.pengurus.prokers.index') }}"
                        class="flex items-center justify-between rounded-2xl bg-[#0B2538] px-4 py-3 text-sm font-bold text-white hover:bg-[#8C2518] transition">
                        <span>Kelola Kepanitiaan &amp; Jobdesk</span>
                        <span class="text-xs">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-dashboard.layout>
