<x-dashboard.layout title="Plotting Proker" header="Plotting Proker">
    <x-dashboard.page-header
        eyebrow="Pemilihan Program Kerja"
        title="Plotting Proker Periode Aktif"
        description="Pelajari gambaran tiap program kerja, cek daftar divisi SIE beserta tupoksi/jobdesk-nya, lalu pilih divisi kepanitiaan yang paling sesuai dengan minat dan aturan pemerataan.">
        <x-slot:actions>
            <x-dashboard.help-button
                eyebrow="Panduan Plotting Mandiri"
                title="Cara Memilih Divisi (SIE) Proker"
                summary="Tiga langkah singkat mendaftar kepanitiaan saat jadwal dibuka BPH Inti."
                guide-tab="plotting"
                :steps="[
                    ['icon' => 'calendar', 'role' => 'Pengurus', 'title' => 'Cek Status & Sisa Kuota', 'detail' => 'Pastikan status Sedang Dibuka dan cek sisa kuota pada proker bertanda Plotting Terbuka.'],
                    ['icon' => 'doc', 'role' => 'Pengurus', 'title' => 'Baca Detail & Tupoksi SIE', 'detail' => 'Buka kartu proker untuk melihat gambaran acara, BPH Proker, dan tugas tiap SIE.'],
                    ['icon' => 'check', 'tone' => 'emerald', 'role' => 'Pengurus', 'title' => 'Ajukan SIE & Tunggu Penetapan', 'detail' => 'Kirim pilihan untuk ditinjau BPH Proker. Pembatalan mandiri bisa dilakukan selama jadwal dibuka dan belum Ditetapkan.'],
                ]"
                :tips="[
                    'Pengurus periode ke-3 dan BPH Umum tidak mengikuti plotting mandiri.',
                    'Proker bertanda Penunjukan Langsung ditentukan langsung oleh BPH Proker.',
                ]" />
        </x-slot:actions>
    </x-dashboard.page-header>

    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    @if (! ($eligibility['eligible'] ?? false) && ! empty($eligibility['reason']))
        <div class="mb-5 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-3 text-sm text-[#102332] font-medium">
            <span class="font-bold text-[#8C2518]">Informasi Kelayakan:</span>
            {{ $eligibility['reason'] }}
        </div>
    @endif

    @if (! $activePeriod || ! $window)
        <div class="dash-card rounded-3xl p-8 text-center text-[#5F6368]">
            Jadwal plotting proker belum dibuka oleh BPH Umum.
        </div>
    @else
        @include('dashboard.pengurus.plotting._gacha-reveal')

        <!-- Status & Aturan -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="dash-card rounded-3xl p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Status Pemilihan</p>
                <div class="mt-2">
                    @if ($window->is_finalized)
                        <span class="dash-badge dash-badge-success">Sudah Difinalisasi</span>
                    @elseif ($window->isCurrentlyOpen())
                        <span class="dash-badge dash-badge-success">Sedang Dibuka</span>
                    @else
                        <span class="dash-badge dash-badge-neutral">Ditutup</span>
                    @endif
                </div>
                @if ($window->starts_at || $window->ends_at)
                    <p class="text-xs text-[#5F6368] mt-2">
                        {{ $window->starts_at?->format('d M Y H:i') ?? '-' }} s.d. {{ $window->ends_at?->format('d M Y H:i') ?? '-' }}
                    </p>
                @endif
                @if ($latestCohorts !== [])
                    <p class="text-[11px] text-[#5F6368] mt-1">
                        Peserta: Pengurus aktif Non-BPH Umum Angkatan {{ implode(' & ', $latestCohorts) }}
                    </p>
                @endif
            </div>

            <x-dashboard.stat-card
                label="Proker Diambil"
                :value="$myTotalCount . ' / ' . $window->max_prokers"
                accent="navy"
                tag="KUOTA ANDA"
                :hint="'Minimal ' . $window->min_prokers . ' proker, maksimal ' . $window->max_same_division . 'x di divisi yang sama.'" />

            <div class="dash-card rounded-3xl p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368] mb-2">Pengajuan / Penetapan Anda</p>
                <div class="space-y-1.5 text-xs">
                    @forelse ($myAssignments as $item)
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-[#102332] truncate">
                                {{ $item->proker?->name }} ({{ $item->prokerDivision?->name }})
                            </span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="dash-badge {{ $item->status === \App\Enums\ProkerAssignmentStatus::Ditetapkan ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $item->status?->label() }}
                                </span>
                                @if ($window->isCurrentlyOpen() && $item->status === \App\Enums\ProkerAssignmentStatus::Diajukan)
                                    <form action="{{ route('dashboard.pengurus.plotting.cancel', $item) }}" method="POST"
                                        data-confirm="Anda yakin ingin membatalkan pengajuan pada {{ $item->proker?->name }} ({{ $item->prokerDivision?->name }})?"
                                        data-confirm-title="Batalkan Pengajuan"
                                        data-confirm-ok="Ya, Batalkan">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2 py-0.5 rounded-md bg-[#F9ECEA] hover:bg-[#8C2518] text-[#8C2518] hover:text-white text-[11px] font-bold transition cursor-pointer">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-[#5F6368] italic">Belum ada pilihan proker.</p>
                    @endforelse
                </div>
                @if ($window->isCurrentlyOpen())
                    <p class="text-[11px] text-[#5F6368] mt-3 pt-2.5 border-t border-[#F2ECE0]">
                        Pengajuan berstatus <strong>Menunggu ACC</strong> masih dapat dibatalkan sebelum jadwal pemilihan berakhir.
                    </p>
                @endif
            </div>
        </div>

        <!-- Daftar Proker Aktif -->
        <div class="space-y-6">
            @forelse ($prokers as $proker)
                @php
                    $bphList = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::BphProker);
                    $coList = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::Co);
                    $myProkerAssignment = $myAssignments->firstWhere('proker_id', $proker->id);
                    $alreadyJoined = in_array($proker->id, $myProkerIds, true);
                    $isMyBphProker = in_array($proker->id, $myBphProkerIds ?? [], true);
                    $openQuotas = $proker->quotas->where('quota', '>', 0);
                    $plainDescription = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $proker->description), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
                    $shortDescription = \Illuminate\Support\Str::limit($plainDescription, 220);
                    $hasLongDescription = mb_strlen($plainDescription) > 220;
                    $logoUrl = $proker->logo
                        ? (str_starts_with($proker->logo, 'http') ? $proker->logo : asset('storage/' . ltrim($proker->logo, '/')))
                        : null;
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $proker->name) ?: 'PR', 0, 2));
                @endphp

                <div class="dash-card rounded-3xl overflow-hidden" x-data="{ expanded: false }">
                    <!-- Ringkasan Proker (Compact, klik tombol untuk buka detail & pilihan divisi) -->
                    <div class="p-5 sm:p-6 bg-gradient-to-br from-white via-white to-[#FAF5EB]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo {{ $proker->name }}"
                                    class="w-14 h-14 rounded-2xl object-cover border border-[#DDD4C0] bg-white shadow-xs shrink-0">
                            @else
                                <div class="w-14 h-14 rounded-2xl bg-[#0B2538] text-white font-display font-bold text-base flex items-center justify-center shadow-xs shrink-0">
                                    {{ $initials }}
                                </div>
                            @endif

                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-display text-lg sm:text-xl font-bold text-[#0B2538] tracking-tight">{{ $proker->name }}</h3>
                                    <span class="dash-badge {{ $proker->is_self_plotting_open ? 'dash-badge-success' : 'dash-badge-warning' }}">
                                        {{ $proker->is_self_plotting_open ? 'Plotting Terbuka' : 'Penunjukan Langsung' }}
                                    </span>
                                    @if ($proker->allowed_year_entry)
                                        <span class="dash-badge dash-badge-info">Khusus Periode Ke-2</span>
                                    @endif
                                    @if ($openQuotas->isNotEmpty() && $proker->is_self_plotting_open)
                                        <span class="dash-badge dash-badge-neutral">{{ $openQuotas->count() }} Divisi Dibuka</span>
                                    @endif
                                </div>
                                <p class="text-xs text-[#5F6368] truncate">
                                    BPH Proker:
                                    @forelse ($bphList as $bph)
                                        <span class="font-semibold text-[#102332] mr-2">{{ $bph->prokerDivision?->name }}: {{ $bph->name }}</span>
                                    @empty
                                        <span class="italic">Belum diumumkan</span>
                                    @endforelse
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($isMyBphProker)
                                <a href="{{ route('dashboard.pengurus.prokers.edit', $proker) }}" class="dash-btn-sm dash-btn-primary">
                                    Kelola Proker &rarr;
                                </a>
                            @elseif ($myProkerAssignment && $myProkerAssignment->status === \App\Enums\ProkerAssignmentStatus::Diajukan)
                                <span class="dash-badge dash-badge-warning">Menunggu ACC ({{ $myProkerAssignment->prokerDivision?->name }})</span>
                                @if ($window->isCurrentlyOpen())
                                    <form action="{{ route('dashboard.pengurus.plotting.cancel', $myProkerAssignment) }}" method="POST"
                                        data-confirm="Anda yakin ingin membatalkan pengajuan pada {{ $proker->name }} ({{ $myProkerAssignment->prokerDivision?->name }})?"
                                        data-confirm-title="Batalkan Pengajuan"
                                        data-confirm-ok="Ya, Batalkan">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">
                                            Batalkan Pengajuan
                                        </button>
                                    </form>
                                @endif
                            @elseif ($alreadyJoined)
                                <span class="dash-badge dash-badge-success">Sudah Ditetapkan</span>
                            @endif
                            <button type="button" @click="expanded = !expanded"
                                class="dash-btn-sm dash-btn-secondary cursor-pointer inline-flex items-center gap-1.5">
                                <span x-text="expanded ? 'Tutup Detail' : 'Lihat Detail & Divisi'"></span>
                                <span class="text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''">&#9660;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Detail Proker & Pilihan Divisi SIE (Muncul saat tombol diklik) -->
                    <div x-show="expanded" x-cloak class="border-t border-[#F2ECE0] p-5 sm:p-6 space-y-5 bg-white">
                        <!-- Deskripsi Proker & Link Detail -->
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0]/70 p-4 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#8C2518]">Tentang {{ $proker->name }}</span>
                                <a href="{{ route('frontpage.proker.show', $proker) }}" target="_blank"
                                    class="text-xs font-bold text-[#0B2538] hover:text-[#8C2518] hover:underline">
                                    Buka Halaman Publik Proker &rarr;
                                </a>
                            </div>
                            @if ($plainDescription !== '')
                                <p class="text-xs sm:text-sm text-[#5F6368] leading-relaxed">{{ $plainDescription }}</p>
                            @else
                                <p class="text-xs text-[#5F6368] italic">Program kerja resmi HIMATIF pada periode {{ $activePeriod->name }}.</p>
                            @endif
                            @if ($coList->isNotEmpty())
                                <div class="pt-2 border-t border-[#F2ECE0] text-xs text-[#5F6368]">
                                    <span class="font-bold text-[#0B2538]">CO Divisi:</span>
                                    @foreach ($coList as $co)
                                        <span class="inline-block ml-1.5 font-semibold text-[#0B2538]">{{ $co->prokerDivision?->name }}: {{ $co->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if (! $proker->is_self_plotting_open)
                            <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-3 text-xs text-[#5F6368]">
                                <span class="font-bold text-[#8C2518]">Penunjukan Langsung:</span>
                                Panitia SIE proker ini ditunjuk langsung oleh BPH Proker / BPH Umum dan tidak dapat dipilih sendiri.
                            </div>
                        @elseif (! ($eligibility['eligible'] ?? false))
                            <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-3 text-xs text-[#5F6368]">
                                {{ $eligibility['reason'] }}
                            </div>
                        @elseif ($openQuotas->isEmpty())
                            <p class="text-xs text-[#5F6368] italic">Kuota divisi SIE untuk proker ini belum diatur oleh BPH Umum.</p>
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">
                                    Pilihan Divisi SIE ({{ $openQuotas->count() }} Divisi Dibuka)
                                </p>
                                <span class="text-[11px] text-[#5F6368]">Klik "Lihat Jobdesk" untuk melihat gambaran tugas tiap SIE</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($openQuotas as $quota)
                                    @php
                                        $div = $quota->prokerDivision;
                                        $taken = $proker->prokerUsers->where('proker_division_id', $div->id)->filter(fn ($pu) => $pu->assigned_by !== 'external')->count();
                                        $overQuota = $taken >= $quota->quota;
                                        $percent = $quota->quota > 0 ? min(100, (int) round(($taken / $quota->quota) * 100)) : 0;
                                        $sameDivCount = (int) ($myDivisionCounts->get($div->id) ?? 0);
                                        $overSameDiv = $sameDivCount >= $window->max_same_division;
                                        $overTotal = ($proker->counts_toward_plotting_limit ?? true) && $myTotalCount >= $window->max_prokers;
                                        $disabled = ! $window->isCurrentlyOpen() || $alreadyJoined || $overSameDiv || $overTotal;
                                        $rawJobdesk = trim((string) ($quota->custom_jobdesk ?: $div->default_jobdesk));
                                        $jobdeskLines = $rawJobdesk !== ''
                                            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawJobdesk) ?: [])))
                                            : [];
                                    @endphp
                                    <div x-data="{ showJobdesk: false }"
                                        class="rounded-2xl border border-[#DDD4C0]/80 bg-[#FAF8F4] p-4 flex flex-col justify-between gap-3 hover:border-[#8C2518]/40 transition">
                                        <div class="space-y-2.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <h4 class="font-bold text-sm text-[#0B2538]">{{ $div->name }}</h4>
                                                    <p class="text-[11px] text-[#5F6368] mt-0.5">
                                                        Peminat: <strong class="text-[#102332]">{{ $taken }}</strong> / Target Kuota: <strong class="text-[#102332]">{{ $quota->quota }}</strong>
                                                        @if ($proker->allows_external_committee && $quota->external_quota > 0)
                                                            <span class="ml-1.5 px-1.5 py-0.5 rounded bg-[#0B2538]/10 text-[#0B2538] font-semibold text-[10px]">+{{ $quota->external_quota }} eksternal</span>
                                                        @endif
                                                    </p>
                                                </div>
                                                <span class="dash-badge {{ $overQuota ? 'dash-badge-warning' : 'dash-badge-success' }}">
                                                    {{ $overQuota ? 'Peminat Ramai' : ($quota->quota - $taken) . ' Tersedia' }}
                                                </span>
                                            </div>

                                            <!-- Quota Progress Bar -->
                                            <div class="w-full h-1.5 rounded-full bg-[#E6DEC8] overflow-hidden">
                                                <div class="h-full rounded-full {{ $overQuota ? 'bg-amber-500' : 'bg-[#0B2538]' }}"
                                                    style="width: {{ $percent }}%"></div>
                                            </div>

                                            <!-- Toggle Jobdesk SIE -->
                                            @if ($jobdeskLines !== [])
                                                <div>
                                                    <button type="button" @click="showJobdesk = !showJobdesk"
                                                        class="text-[11px] font-bold text-[#8C2518] hover:underline cursor-pointer inline-flex items-center gap-1">
                                                        <span x-text="showJobdesk ? 'Sembunyikan Jobdesk' : 'Lihat Jobdesk (' + {{ count($jobdeskLines) }} + ' poin)'"></span>
                                                        <span class="text-[9px]" x-text="showJobdesk ? '▲' : '▼'"></span>
                                                    </button>
                                                    <div x-show="showJobdesk" x-cloak class="mt-2 rounded-xl bg-white border border-[#F2ECE0] p-3">
                                                        <ul class="space-y-1 text-xs text-[#5F6368] list-disc list-inside leading-relaxed">
                                                            @foreach ($jobdeskLines as $line)
                                                                <li>{{ $line }}</li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                </div>
                                            @endif

                                            @if ($overSameDiv && ! $alreadyJoined)
                                                <p class="text-[11px] text-[#8C2518] font-semibold">Batas maks {{ $window->max_same_division }}x divisi ini tercapai</p>
                                            @elseif ($overQuota && ! $alreadyJoined)
                                                <p class="text-[11px] text-amber-800 font-semibold">Peminat sudah melebihi target kuota; penempatan akhir ditetapkan BPH Inti.</p>
                                            @endif
                                        </div>

                                        <form action="{{ route('dashboard.pengurus.plotting.apply', $proker) }}" method="POST"
                                            @if (! $disabled)
                                                data-confirm="Anda yakin ingin mengajukan diri ke {{ $div->name }} pada proker {{ $proker->name }}? Pengajuan masih dapat dibatalkan sebelum jadwal pemilihan berakhir."
                                                data-confirm-title="Konfirmasi Pengajuan Proker"
                                                data-confirm-ok="Ya, Ajukan Sekarang"
                                            @endif>
                                            @csrf
                                            <input type="hidden" name="proker_division_id" value="{{ $div->id }}">
                                            <button type="submit" @disabled($disabled)
                                                class="w-full px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $disabled ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-[#0B2538] hover:bg-[#8C2518] text-white cursor-pointer' }}">
                                                {{ $alreadyJoined ? 'Sudah Mengajukan di Proker Ini' : 'Ajukan ' . $div->name }}
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="dash-card rounded-3xl p-8 text-center text-[#5F6368]">
                    Belum ada program kerja aktif untuk periode ini.
                </div>
            @endforelse
        </div>
    @endif
</x-dashboard.layout>
