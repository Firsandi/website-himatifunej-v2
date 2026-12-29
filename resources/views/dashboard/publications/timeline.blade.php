<x-dashboard.layout title="Jadwal Upload (IG & WA)" header="Jadwal Upload">
    @php
        $currentUser = auth()->user();
        $calendarEventsByDate = $schedules
            ->groupBy(fn ($s) => $s->publish_date?->format('Y-m-d') ?? '')
            ->filter(fn ($group, $dateKey) => $dateKey !== '')
            ->map(function ($group) use ($conflictKeys) {
                return $group->map(function ($s) use ($conflictKeys): array {
                    $slotKey = $s->channel.'|'.$s->publish_date?->format('Y-m-d').'|'.trim((string) $s->publish_time);
                    $isClash = $s->status !== 'revision' && filled($s->publish_time) && in_array($slotKey, $conflictKeys, true);

                    return [
                        'id' => $s->id,
                        'proker' => $s->proker?->name ?? 'Proker',
                        'channel' => $s->channel,
                        'time' => trim((string) ($s->publish_time ?? '')),
                        'content_type' => $s->content_type,
                        'status' => $s->status,
                        'status_label' => $s->statusLabel(),
                        'notes' => $s->notes,
                        'is_clash' => $isClash,
                    ];
                })->values()->all();
            })
            ->all();
    @endphp
    <div class="space-y-6" x-data="{
        viewMode: 'list',
        calendarEvents: @js($calendarEventsByDate),
        selectedDayIso: null,
        createOpen: {{ $errors->any() && old('notes') && ! old('_method') ? 'true' : 'false' }},
        channelInput: '{{ old('channel', 'instagram') }}',
        createProkerId: '{{ old('proker_id', $creatableProkers->first()?->id ?? '') }}',
        selectedDates: @js(array_values(array_filter((array) old('publish_dates', old('publish_date') ? [old('publish_date')] : [])))),
        calYear: (new Date()).getFullYear(),
        calMonth: (new Date()).getMonth(),
        dateError: '',
        editModal: null,
        editChannel: 'instagram',
        revisionModal: null,
        contentModal: null,
        copiedId: null,
        monthNames: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
        shortMonths: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
        prevMonth() {
            if (this.calMonth === 0) { this.calMonth = 11; this.calYear--; } else { this.calMonth--; }
        },
        nextMonth() {
            if (this.calMonth === 11) { this.calMonth = 0; this.calYear++; } else { this.calMonth++; }
        },
        calendarCells() {
            const firstDay = new Date(this.calYear, this.calMonth, 1);
            const startOffset = (firstDay.getDay() + 6) % 7; // Monday = 0
            const daysInMonth = new Date(this.calYear, this.calMonth + 1, 0).getDate();
            const today = new Date();
            const todayIso = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
            const cells = [];
            for (let i = 0; i < startOffset; i++) cells.push(null);
            for (let d = 1; d <= daysInMonth; d++) {
                const iso = this.calYear + '-' + String(this.calMonth + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
                cells.push({ day: d, iso, isToday: iso === todayIso });
            }
            return cells;
        },
        toggleCalendarDate(iso) {
            this.dateError = '';
            const idx = this.selectedDates.indexOf(iso);
            if (idx >= 0) {
                this.selectedDates.splice(idx, 1);
            } else if (this.selectedDates.length < 31) {
                this.selectedDates.push(iso);
                this.selectedDates.sort();
            }
        },
        removeScheduleDate(idx) {
            this.selectedDates.splice(idx, 1);
        },
        formatDateChip(iso) {
            if (!iso) return '';
            const parts = iso.split('-');
            if (parts.length !== 3) return iso;
            const m = parseInt(parts[1], 10) - 1;
            return parseInt(parts[2], 10) + ' ' + (this.shortMonths[m] || parts[1]) + ' ' + parts[0];
        },
        validateCreateDates(e) {
            if (this.selectedDates.length === 0) {
                e.preventDefault();
                this.dateError = 'Pilih minimal 1 tanggal upload pada kalender di atas.';
            }
        },
        copyText(id, text) {
            navigator.clipboard?.writeText(text);
            this.copiedId = id;
            setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 2000);
        }
    }">
        <x-dashboard.page-header
            eyebrow="Publikasi Proker"
            title="Jadwal Upload (IG & WA)"
            description="Pengajuan jadwal upload Instagram & WhatsApp Story oleh CO Humas Proker, direview Tim Medsos, dan terhubung langsung ke pengajuan konten.">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <x-dashboard.help-button
                        eyebrow="SOP Timeline Share"
                        title="Aturan Jadwal Upload IG & WA"
                        summary="Semua jadwal upload wajib diajukan dan di-ACC Medsos agar tidak bentrok."
                        guide-tab="publikasi"
                        :steps="[
                            ['icon' => 'calendar', 'role' => 'CO Humas', 'title' => 'Ajukan Jadwal Maks. H-5', 'detail' => 'Pilih proker, tanggal, kanal (IG atau WA Story per divisi), lalu tautkan ke Tiket 7 Tahap bila ada.'],
                            ['icon' => 'eye', 'role' => 'Medsos', 'title' => 'Review Slot oleh Tim Medsos', 'detail' => 'Tim Medsos mengecek slot tanggal dan memberi ACC atau Revisi. BPH Umum memantau read-only.'],
                            ['icon' => 'send', 'role' => 'CO Humas', 'title' => 'Konsultasi & Reminder Hari-H', 'detail' => 'Jam konsultasi 07.00-21.00 WIB. Pada hari-H, CO Humas mengingatkan Medsos sesuai jadwal ACC.'],
                            ['icon' => 'link', 'tone' => 'emerald', 'role' => 'Sinkron', 'title' => 'Terhubung ke Tiket 7 Tahap', 'detail' => 'Caption dan desain final yang sudah ACC dapat langsung dilihat dan disalin dari jadwal ini.'],
                        ]"
                        :tips="[
                            'Pembagian WA Story mengikuti divisi: BPH, LITBANG, PSDM, HUMAS, dan MEDIATEK.',
                            'Hindari pesan slot mendadak lewat chat pribadi tanpa mengajukan di Timeline Share.',
                        ]" />
                    @if ($creatableProkers->isNotEmpty())
                        <button type="button" @click="createOpen = true" class="dash-btn dash-btn-primary cursor-pointer">
                            + Ajukan Jadwal Upload
                        </button>
                    @elseif ($isReadOnlyBph)
                        <span class="dash-badge dash-badge-info px-3.5 py-2 text-xs">Mode Pantau (BPH Umum)</span>
                    @endif
                </div>
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- Sub-navigation & View Mode Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70">
                <a href="{{ route('dashboard.publications.index') }}"
                    class="px-4 py-1.5 rounded-full text-xs font-bold text-[#5F6368] hover:text-[#102332] transition">
                    Pengajuan Konten
                </a>
                <a href="{{ route('dashboard.publications.timeline.index') }}"
                    class="px-4 py-1.5 rounded-full text-xs font-bold bg-white text-[#0B2538] shadow-xs transition">
                    Jadwal Upload (IG &amp; WA)
                </a>
            </div>

            <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70">
                <button type="button" @click="viewMode = 'list'"
                    :class="viewMode === 'list' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                    Tampilan Daftar
                </button>
                <button type="button" @click="viewMode = 'calendar'"
                    :class="viewMode === 'calendar' ? 'bg-white text-[#0B2538] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                    Kalender Bulanan
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Ringkasan SOP Humas Proker -->
        <div class="dash-card p-4 bg-[#FAF8F4] border-[#DDD4C0]" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="w-full flex items-center justify-between gap-3 text-left cursor-pointer">
                <div class="text-xs font-extrabold text-[#0B2538] uppercase tracking-wider">
                    SOP Humas Proker - Timeline Upload (Maks. H-5 | Review Medsos | Konsultasi 07.00-21.00 WIB)
                </div>
                <span class="text-xs font-bold text-[#8C2518]" x-text="open ? 'Tutup' : 'Lihat SOP'"></span>
            </button>
            <ul x-show="open" x-cloak class="mt-3 list-disc list-inside space-y-1 text-xs text-[#5F6368] leading-relaxed">
                <li>Jadwal diajukan oleh <strong>CO Humas Proker</strong> (atau <strong>BPH Proker</strong> sebagai cadangan). Review &amp; ACC dilakukan penuh oleh <strong>Tim Medsos</strong>; BPH Umum hanya memantau.</li>
                <li>Berlaku untuk seluruh jenis konten: <strong>Share Story WhatsApp</strong> (BPH, LITBANG, PSDM, HUMAS, MEDIATEK), <strong>Feed</strong>, <strong>Story</strong>, dan <strong>Reels / TikTok</strong>.</li>
                <li>Timeline wajib dikirim maksimal <strong>H-5</strong> sebelum tanggal upload untuk menghindari bentrokan antar proker.</li>
                <li>Setiap jadwal dapat langsung dihubungkan ke <strong>Tiket Approval 7 Tahap</strong> sehingga caption &amp; desain final yang sudah ACC dapat langsung dilihat &amp; ditayangkan dari sini.</li>
            </ul>
        </div>

        <!-- KPI Ringkas -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-[22px] bg-white border border-[#DDD4C0]/80 shadow-[0_1px_2px_rgba(16,35,50,0.04)] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Menunggu ACC Medsos</div>
                <div class="font-display tabular-nums text-2xl sm:text-3xl font-extrabold text-amber-700 mt-1.5 leading-none">{{ $stats['pending'] }}</div>
            </div>
            <div class="rounded-[22px] bg-white border border-[#DDD4C0]/80 shadow-[0_1px_2px_rgba(16,35,50,0.04)] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Sudah ACC</div>
                <div class="font-display tabular-nums text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1.5 leading-none">{{ $stats['approved'] }}</div>
            </div>
            <div class="rounded-[22px] bg-white border border-[#DDD4C0]/80 shadow-[0_1px_2px_rgba(16,35,50,0.04)] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#8C2518]">Instagram</div>
                <div class="font-display tabular-nums text-2xl sm:text-3xl font-extrabold text-[#0B2538] mt-1.5 leading-none">{{ $stats['instagram'] }}</div>
            </div>
            <div class="rounded-[22px] bg-white border border-[#DDD4C0]/80 shadow-[0_1px_2px_rgba(16,35,50,0.04)] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#0B2538]">WhatsApp Story</div>
                <div class="font-display tabular-nums text-2xl sm:text-3xl font-extrabold text-[#0B2538] mt-1.5 leading-none">{{ $stats['whatsapp'] }}</div>
            </div>
        </div>

        <!-- Filter Bar -->
        @php
            $timelineFilters = ($channel !== '' ? 1 : 0) + ($month !== '' ? 1 : 0) + ($prokerId ? 1 : 0) + ($statusFilter !== '' ? 1 : 0);
        @endphp
        <x-dashboard.filter-bar
            :action="route('dashboard.publications.timeline.index')"
            :search-value="$search ?? ''"
            search-placeholder="Cari proker, catatan, atau judul konten..."
            :reset-url="route('dashboard.publications.timeline.index')"
            :active-count="$timelineFilters">
            <div>
                <label class="dash-label">Kanal Publikasi</label>
                <select name="channel" class="dash-select w-full">
                    <option value="" @selected($channel === '')>Semua Kanal</option>
                    <option value="instagram" @selected($channel === 'instagram')>Instagram</option>
                    <option value="whatsapp" @selected($channel === 'whatsapp')>WhatsApp Story</option>
                </select>
            </div>
            <div>
                <label class="dash-label">Bulan Upload</label>
                <input type="month" name="month" value="{{ $month }}" class="dash-input w-full">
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
                <label class="dash-label">Status Jadwal</label>
                <select name="status" class="dash-select w-full">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Menunggu ACC</option>
                    <option value="approved" @selected($statusFilter === 'approved')>ACC Medsos</option>
                    <option value="revision" @selected($statusFilter === 'revision')>Perlu Revisi</option>
                    <option value="published" @selected($statusFilter === 'published')>Sudah Tayang</option>
                </select>
            </div>
        </x-dashboard.filter-bar>

        <!-- Monthly Calendar View -->
        <div x-show="viewMode === 'calendar'" x-cloak class="dash-card p-4 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-extrabold text-[#0B2538]" x-text="monthNames[calMonth] + ' ' + calYear"></h2>
                    <p class="text-xs text-[#5F6368]">Klik tanggal untuk melihat detail jadwal upload pada hari tersebut.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="prevMonth()" class="dash-btn dash-btn-outline text-xs py-1.5 px-3 cursor-pointer">&larr; Bulan Lalu</button>
                    <button type="button" @click="calYear = (new Date()).getFullYear(); calMonth = (new Date()).getMonth();" class="dash-btn dash-btn-outline text-xs py-1.5 px-3 cursor-pointer">Hari Ini</button>
                    <button type="button" @click="nextMonth()" class="dash-btn dash-btn-outline text-xs py-1.5 px-3 cursor-pointer">Bulan Depan &rarr;</button>
                </div>
            </div>

            <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-extrabold uppercase tracking-wider text-[#5F6368]">
                <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div>
            </div>

            <div class="grid grid-cols-7 gap-1.5">
                <template x-for="(cell, idx) in calendarCells()" :key="idx">
                    <div class="min-h-[82px] sm:min-h-[104px]">
                        <template x-if="cell === null">
                            <div class="h-full rounded-xl bg-[#FAF8F4]/50"></div>
                        </template>
                        <template x-if="cell !== null">
                            <button type="button" @click="selectedDayIso = (selectedDayIso === cell.iso ? null : cell.iso)"
                                :class="[
                                    selectedDayIso === cell.iso ? 'ring-2 ring-[#8C2518] border-[#8C2518]' : 'border-[#DDD4C0]/80 hover:border-[#0B2538]/40',
                                    cell.isToday ? 'bg-[#FFFDF6]' : 'bg-white'
                                ]"
                                class="w-full h-full rounded-xl border p-1.5 sm:p-2 text-left flex flex-col gap-1 transition cursor-pointer">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-extrabold"
                                        :class="cell.isToday ? 'text-[#8C2518]' : 'text-[#0B2538]'"
                                        x-text="cell.day"></span>
                                    <span x-show="(calendarEvents[cell.iso] || []).length > 0"
                                        class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-[#FAF5EB] text-[#0B2538]"
                                        x-text="(calendarEvents[cell.iso] || []).length"></span>
                                </div>
                                <div class="space-y-1 overflow-hidden">
                                    <template x-for="ev in (calendarEvents[cell.iso] || []).slice(0, 2)" :key="ev.id">
                                        <div class="truncate rounded-md px-1.5 py-0.5 text-[10px] font-bold"
                                            :class="ev.is_clash ? 'bg-red-100 text-red-800' : (ev.channel === 'instagram' ? 'bg-[#8C2518]/10 text-[#8C2518]' : 'bg-emerald-100 text-emerald-800')"
                                            x-text="(ev.channel === 'instagram' ? 'IG ' : 'WA ') + (ev.time ? ev.time + ' ' : '') + ev.proker"></div>
                                    </template>
                                    <div x-show="(calendarEvents[cell.iso] || []).length > 2"
                                        class="text-[10px] font-bold text-[#5F6368] px-1"
                                        x-text="'+' + ((calendarEvents[cell.iso] || []).length - 2) + ' lainnya'"></div>
                                </div>
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <div x-show="selectedDayIso" x-cloak class="pt-4 border-t border-[#F2ECE0] space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-[#0B2538]" x-text="'Detail Jadwal Tanggal ' + formatDateChip(selectedDayIso)"></h3>
                    <button type="button" @click="selectedDayIso = null" class="text-xs font-bold text-[#5F6368] hover:text-[#0B2538] cursor-pointer">Tutup</button>
                </div>
                <template x-if="(calendarEvents[selectedDayIso] || []).length === 0">
                    <p class="text-xs text-[#5F6368]">Belum ada jadwal upload pada tanggal ini (slot kosong).</p>
                </template>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <template x-for="ev in (calendarEvents[selectedDayIso] || [])" :key="ev.id">
                        <div class="rounded-xl border border-[#DDD4C0] bg-[#FAF8F4] p-3 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#0B2538]" x-text="ev.proker"></span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                    :class="ev.channel === 'instagram' ? 'bg-[#8C2518]/10 text-[#8C2518]' : 'bg-emerald-100 text-emerald-800'"
                                    x-text="(ev.channel === 'instagram' ? 'Instagram' : 'WhatsApp') + ' - ' + ev.content_type"></span>
                            </div>
                            <div class="text-xs text-[#5F6368]" x-text="(ev.time ? 'Jam ' + ev.time + ' WIB | ' : '') + ev.status_label + (ev.is_clash ? ' | Bentrok Jam' : '')"></div>
                            <div class="text-xs text-[#102332]" x-text="ev.notes"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Mobile Stacked Cards (< md) -->
        <div x-show="viewMode === 'list'" class="md:hidden space-y-3">
            @forelse ($schedules as $schedule)
                @php
                    $slotKey = $schedule->channel.'|'.$schedule->publish_date?->format('Y-m-d').'|'.trim((string) $schedule->publish_time);
                    $isClash = $schedule->status !== 'revision' && filled($schedule->publish_time) && in_array($slotKey, $conflictKeys, true);
                    $consultText = $schedule->buildWhatsappConsultText();
                    $linkedTicket = $schedule->ticket;
                    $canEditSchedule = $canReview || (
                        in_array($schedule->status, ['pending', 'revision'], true)
                        && ((int) $schedule->created_by === (int) $currentUser->id || $creatableProkers->contains('id', $schedule->proker_id))
                    );
                    $canCreateTicketForRow = $schedule->proker && \App\Models\PublicationTicket::userCanCreateForProker($currentUser, $schedule->proker);
                @endphp
                <div class="dash-card p-3.5 space-y-3">
                    <!-- Baris 1: Tanggal & Status -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#0B2538]">{{ $schedule->publish_date?->format('d M Y') ?? '-' }}</div>
                            <div class="text-[11px] font-semibold text-[#5F6368]">{{ $schedule->publish_time ? $schedule->publish_time . ' WIB' : 'Jam belum diisi' }}</div>
                        </div>
                        <span class="dash-badge {{ $schedule->statusBadgeClass() }} shrink-0">{{ $schedule->statusLabel() }}</span>
                    </div>

                    @if ($isClash || ($schedule->isLateSubmission() && $schedule->status === 'pending'))
                        <div class="flex flex-wrap gap-1.5">
                            @if ($isClash)
                                <span class="dash-badge dash-badge-danger">Bentrok Jadwal</span>
                            @endif
                            @if ($schedule->isLateSubmission() && $schedule->status === 'pending')
                                <span class="dash-badge dash-badge-warning">Kurang dari H-5</span>
                            @endif
                        </div>
                    @endif

                    <!-- Baris 2: Proker, Kanal & Catatan -->
                    <div class="space-y-1.5">
                        <div class="font-bold text-sm text-[#0B2538] leading-snug">{{ $schedule->proker?->name ?? '-' }}</div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="dash-badge {{ $schedule->channel === 'whatsapp' ? 'dash-badge-success' : 'dash-badge-info' }}">
                                {{ $schedule->channelLabel() }}
                            </span>
                            <span class="text-xs font-bold text-[#102332]">{{ $schedule->content_type }}</span>
                        </div>
                        @if ($schedule->notes)
                            <div class="text-xs text-[#5F6368] leading-relaxed">{{ $schedule->notes }}</div>
                        @endif
                        @if ($schedule->channel === 'whatsapp' && is_array($schedule->target_divisions) && count($schedule->target_divisions) > 0)
                            <div class="flex flex-wrap gap-1 pt-0.5">
                                @foreach ($schedule->target_divisions as $div)
                                    <span class="px-2 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-bold text-[#0B2538]">{{ $div }}</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="text-[11px] text-[#5F6368]">Pengaju: {{ $schedule->creator?->name ?? '-' }}</div>
                        @if ($schedule->review_note)
                            <div class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/20 px-2.5 py-1.5 text-[11px] text-[#8C2518] font-semibold">
                                Catatan Medsos: {{ $schedule->review_note }}
                            </div>
                        @endif
                    </div>

                    <!-- Baris 3: Konten Terhubung -->
                    <div class="rounded-xl bg-[#FAF5EB] border border-[#DDD4C0]/70 p-2.5 space-y-1.5">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#5F6368]">Konten (Tiket 7 Tahap)</div>
                        @if ($linkedTicket)
                            <div class="text-xs font-bold text-[#0B2538]">{{ $linkedTicket->title }}</div>
                            @if ($linkedTicket->status === \App\Enums\PublicationTicketStatus::ReadyToPublish)
                                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                    <span class="dash-badge dash-badge-success">Konten Siap Up!</span>
                                    <button type="button" @click="contentModal = {{ $schedule->id }}"
                                        class="dash-btn-sm bg-[#0B2538] text-white cursor-pointer">
                                        Lihat Caption &amp; Desain
                                    </button>
                                </div>
                            @elseif ($linkedTicket->status === \App\Enums\PublicationTicketStatus::Published)
                                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                    <span class="dash-badge dash-badge-info">Sudah Tayang</span>
                                    @if ($linkedTicket->published_url)
                                        <a href="{{ $linkedTicket->published_url }}" target="_blank" rel="noopener noreferrer"
                                            class="text-[11px] font-bold text-emerald-700 hover:underline">
                                            Lihat Postingan &nearr;
                                        </a>
                                    @endif
                                </div>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                    <span class="dash-badge dash-badge-warning">
                                        {{ $linkedTicket->status->label() }} ({{ $linkedTicket->status->stepNumber() }}/7)
                                    </span>
                                    <a href="{{ route('dashboard.publications.index', ['proker_id' => $linkedTicket->proker_id]) }}"
                                        class="text-[11px] font-bold text-[#8C2518] hover:underline">
                                        Buka Tiket &rarr;
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs text-[#5F6368] italic">Belum Ada Tiket</span>
                                @if ($schedule->status === 'approved' && $canCreateTicketForRow)
                                    <a href="{{ route('dashboard.publications.index', ['from_schedule' => $schedule->id]) }}"
                                        class="dash-btn-sm dash-btn-outline">
                                        + Buat Tiket Konten
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Baris 4: Aksi -->
                    <div class="flex flex-wrap items-center justify-end gap-1.5 pt-2 border-t border-[#F2ECE0]">
                        <button type="button"
                            @click="copyText({{ $schedule->id }}, @js($consultText))"
                            class="dash-btn-sm dash-btn-soft cursor-pointer">
                            <span x-text="copiedId === {{ $schedule->id }} ? 'Tersalin!' : 'Salin Konsul WA'">Salin Konsul WA</span>
                        </button>

                        @if ($canEditSchedule)
                            <button type="button"
                                @click="editChannel = '{{ $schedule->channel }}'; editModal = {{ $schedule->id }}"
                                class="dash-btn-sm dash-btn-outline cursor-pointer">
                                {{ $schedule->status === 'revision' && ! $canReview ? 'Ajukan Ulang' : 'Edit' }}
                            </button>
                        @endif

                        @if ($canReview)
                            @if ($schedule->status !== 'approved' && $schedule->status !== 'published')
                                <form method="POST" action="{{ route('dashboard.publications.timeline.review', $schedule) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="decision" value="approved">
                                    <button type="submit" class="dash-btn-sm bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">ACC</button>
                                </form>
                            @endif
                            @if ($schedule->status !== 'published')
                                <button type="button" @click="revisionModal = {{ $schedule->id }}" class="dash-btn-sm dash-btn-outline cursor-pointer">Revisi</button>
                            @endif
                            @if ($schedule->status === 'approved')
                                <form method="POST" action="{{ route('dashboard.publications.timeline.review', $schedule) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="decision" value="published">
                                    <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Tandai Tayang</button>
                                </form>
                            @endif
                        @endif

                        @if ($canReview || ((int) $schedule->created_by === (int) $currentUser->id && in_array($schedule->status, ['pending', 'revision'], true)))
                            <form method="POST" action="{{ route('dashboard.publications.timeline.destroy', $schedule) }}" class="inline"
                                data-confirm="Hapus jadwal upload ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="dash-card p-6 text-center text-sm text-[#5F6368]">
                    Belum ada jadwal upload yang sesuai filter.
                </div>
            @endforelse
        </div>

        <!-- Tabel Jadwal (Desktop >= md) -->
        <div x-show="viewMode === 'list'" class="hidden md:block dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th">Tanggal &amp; Jam</th>
                            <th class="dash-th">Proker &amp; Kanal</th>
                            <th class="dash-th">Status Jadwal</th>
                            <th class="dash-th">Konten (Tiket 7 Tahap)</th>
                            <th class="dash-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($schedules as $schedule)
                            @php
                                $slotKey = $schedule->channel.'|'.$schedule->publish_date?->format('Y-m-d').'|'.trim((string) $schedule->publish_time);
                                $isClash = $schedule->status !== 'revision' && filled($schedule->publish_time) && in_array($slotKey, $conflictKeys, true);
                                $consultText = $schedule->buildWhatsappConsultText();
                                $linkedTicket = $schedule->ticket;
                                $canEditSchedule = $canReview || (
                                    in_array($schedule->status, ['pending', 'revision'], true)
                                    && ((int) $schedule->created_by === (int) $currentUser->id || $creatableProkers->contains('id', $schedule->proker_id))
                                );
                                $canCreateTicketForRow = $schedule->proker && \App\Models\PublicationTicket::userCanCreateForProker($currentUser, $schedule->proker);
                            @endphp
                            <tr class="dash-tr">
                                <td class="dash-td whitespace-nowrap align-top">
                                    <div class="font-bold text-[#0B2538]">{{ $schedule->publish_date?->format('d M Y') ?? '-' }}</div>
                                    <div class="text-xs text-[#5F6368]">{{ $schedule->publish_time ? $schedule->publish_time . ' WIB' : 'Jam belum diisi' }}</div>
                                    @if ($isClash)
                                        <span class="dash-badge dash-badge-danger mt-1">Bentrok Jadwal</span>
                                    @endif
                                    @if ($schedule->isLateSubmission() && $schedule->status === 'pending')
                                        <span class="dash-badge dash-badge-warning mt-1">Kurang dari H-5</span>
                                    @endif
                                </td>
                                <td class="dash-td align-top">
                                    <div class="font-bold text-[#0B2538]">{{ $schedule->proker?->name ?? '-' }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        <span class="dash-badge {{ $schedule->channel === 'whatsapp' ? 'dash-badge-success' : 'dash-badge-info' }}">
                                            {{ $schedule->channelLabel() }}
                                        </span>
                                        <span class="text-xs font-bold text-[#102332]">{{ $schedule->content_type }}</span>
                                    </div>
                                    <div class="text-xs font-semibold text-[#5F6368] mt-1">{{ $schedule->notes }}</div>
                                    @if ($schedule->channel === 'whatsapp' && is_array($schedule->target_divisions) && count($schedule->target_divisions) > 0)
                                        <div class="flex flex-wrap gap-1 mt-1.5">
                                            @foreach ($schedule->target_divisions as $div)
                                                <span class="px-2 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-bold text-[#0B2538]">{{ $div }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="text-[11px] text-[#5F6368] mt-1">Pengaju: {{ $schedule->creator?->name ?? '-' }}</div>
                                </td>
                                <td class="dash-td align-top">
                                    <span class="dash-badge {{ $schedule->statusBadgeClass() }}">{{ $schedule->statusLabel() }}</span>
                                    @if ($schedule->review_note)
                                        <div class="text-[11px] text-[#8C2518] font-semibold mt-1.5 max-w-[220px]">
                                            Catatan Medsos: {{ $schedule->review_note }}
                                        </div>
                                    @endif
                                </td>
                                <td class="dash-td align-top">
                                    @if ($linkedTicket)
                                        <div class="space-y-1.5">
                                            <div class="text-xs font-bold text-[#0B2538]">{{ $linkedTicket->title }}</div>
                                            @if ($linkedTicket->status === \App\Enums\PublicationTicketStatus::ReadyToPublish)
                                                <span class="dash-badge dash-badge-success">Konten Siap Up!</span>
                                                <div>
                                                    <button type="button" @click="contentModal = {{ $schedule->id }}"
                                                        class="dash-btn-sm bg-[#0B2538] hover:bg-[#102332] text-white cursor-pointer mt-1">
                                                        Lihat Caption &amp; Desain
                                                    </button>
                                                </div>
                                            @elseif ($linkedTicket->status === \App\Enums\PublicationTicketStatus::Published)
                                                <span class="dash-badge dash-badge-info">Sudah Tayang</span>
                                                @if ($linkedTicket->published_url)
                                                    <div>
                                                        <a href="{{ $linkedTicket->published_url }}" target="_blank" rel="noopener noreferrer"
                                                            class="text-[11px] font-bold text-emerald-700 hover:underline">
                                                            Lihat Postingan &nearr;
                                                        </a>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="dash-badge dash-badge-warning">
                                                        {{ $linkedTicket->status->label() }} ({{ $linkedTicket->status->stepNumber() }}/7)
                                                    </span>
                                                </div>
                                                <a href="{{ route('dashboard.publications.index', ['proker_id' => $linkedTicket->proker_id]) }}"
                                                    class="inline-block text-[11px] font-bold text-[#8C2518] hover:underline">
                                                    Buka Tiket &rarr;
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <div class="space-y-1.5">
                                            <span class="text-xs text-[#5F6368] italic">Belum Ada Tiket</span>
                                            @if ($schedule->status === 'approved' && $canCreateTicketForRow)
                                                <div>
                                                    <a href="{{ route('dashboard.publications.index', ['from_schedule' => $schedule->id]) }}"
                                                        class="dash-btn-sm dash-btn-outline inline-block">
                                                        + Buat Tiket Konten
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="dash-td text-right align-top whitespace-nowrap">
                                    <div class="inline-flex flex-wrap justify-end items-center gap-1.5 max-w-[260px]">
                                        <button type="button"
                                            @click="copyText({{ $schedule->id }}, @js($consultText))"
                                            class="dash-btn-sm dash-btn-soft cursor-pointer">
                                            <span x-text="copiedId === {{ $schedule->id }} ? 'Tersalin!' : 'Salin Konsul WA'">Salin Konsul WA</span>
                                        </button>

                                        @if ($canEditSchedule)
                                            <button type="button"
                                                @click="editChannel = '{{ $schedule->channel }}'; editModal = {{ $schedule->id }}"
                                                class="dash-btn-sm dash-btn-outline cursor-pointer">
                                                {{ $schedule->status === 'revision' && ! $canReview ? 'Edit & Ajukan Ulang' : 'Edit' }}
                                            </button>
                                        @endif

                                        @if ($canReview)
                                            @if ($schedule->status !== 'approved' && $schedule->status !== 'published')
                                                <form method="POST" action="{{ route('dashboard.publications.timeline.review', $schedule) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="decision" value="approved">
                                                    <button type="submit" class="dash-btn-sm bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">ACC</button>
                                                </form>
                                            @endif
                                            @if ($schedule->status !== 'published')
                                                <button type="button" @click="revisionModal = {{ $schedule->id }}" class="dash-btn-sm dash-btn-outline cursor-pointer">Revisi</button>
                                            @endif
                                            @if ($schedule->status === 'approved')
                                                <form method="POST" action="{{ route('dashboard.publications.timeline.review', $schedule) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="decision" value="published">
                                                    <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Tandai Tayang</button>
                                                </form>
                                            @endif
                                        @endif

                                        @if ($canReview || ((int) $schedule->created_by === (int) $currentUser->id && in_array($schedule->status, ['pending', 'revision'], true)))
                                            <form method="POST" action="{{ route('dashboard.publications.timeline.destroy', $schedule) }}" class="inline"
                                                data-confirm="Hapus jadwal upload ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-[#5F6368]">Belum ada jadwal Timeline Share yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Ajukan Jadwal Baru -->
        <div x-show="createOpen" x-cloak x-transition.opacity
            class="fixed inset-0 !mt-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="createOpen = false"
                class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Timeline Share</div>
                        <h3 class="font-display text-lg font-bold text-[#0B2538]">Ajukan Jadwal Upload</h3>
                    </div>
                    <button type="button" @click="createOpen = false" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>

                <form method="POST" action="{{ route('dashboard.publications.timeline.store') }}" @submit="validateCreateDates($event)" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Program Kerja *</label>
                        <select name="proker_id" x-model="createProkerId" required class="dash-input w-full">
                            @foreach ($creatableProkers as $pk)
                                <option value="{{ $pk->id }}">{{ $pk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Kanal *</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 rounded-xl border border-[#DDD4C0] px-3 py-2 text-xs font-bold cursor-pointer">
                                <input type="radio" name="channel" value="instagram" x-model="channelInput" class="text-[#8C2518]">
                                Instagram
                            </label>
                            <label class="flex items-center gap-2 rounded-xl border border-[#DDD4C0] px-3 py-2 text-xs font-bold cursor-pointer">
                                <input type="radio" name="channel" value="whatsapp" x-model="channelInput" class="text-[#8C2518]">
                                WhatsApp Story
                            </label>
                        </div>
                    </div>
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-bold text-[#0B2538]">Pilih Tanggal Upload * <span class="font-normal text-[#5F6368]">(klik langsung beberapa tanggal)</span></label>
                            <div class="w-28 shrink-0">
                                <input type="text" name="publish_time" value="{{ old('publish_time', '09.00') }}" placeholder="Jam (09.00)" aria-label="Jam Upload"
                                    class="dash-input w-full !py-1.5 !px-3 text-xs text-center font-semibold">
                            </div>
                        </div>

                        <!-- Interactive Mini Calendar Multi-Date Picker -->
                        <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF8F4] p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <button type="button" @click="prevMonth()"
                                    class="w-8 h-8 rounded-full bg-white border border-[#DDD4C0] hover:bg-[#F2ECE0] text-[#0B2538] font-bold text-xs flex items-center justify-center cursor-pointer transition">
                                    &lsaquo;
                                </button>
                                <div class="font-display text-sm font-bold text-[#0B2538]" x-text="monthNames[calMonth] + ' ' + calYear"></div>
                                <button type="button" @click="nextMonth()"
                                    class="w-8 h-8 rounded-full bg-white border border-[#DDD4C0] hover:bg-[#F2ECE0] text-[#0B2538] font-bold text-xs flex items-center justify-center cursor-pointer transition">
                                    &rsaquo;
                                </button>
                            </div>

                            <div class="grid grid-cols-7 gap-1 text-center text-[10.5px] font-bold uppercase tracking-wider text-[#5F6368]">
                                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                            </div>

                            <div class="grid grid-cols-7 gap-1">
                                <template x-for="(cell, cIdx) in calendarCells()" :key="cIdx">
                                    <div>
                                        <template x-if="cell !== null">
                                            <button type="button" @click="toggleCalendarDate(cell.iso)"
                                                class="w-full aspect-square rounded-xl text-xs font-bold flex items-center justify-center transition cursor-pointer"
                                                :class="selectedDates.includes(cell.iso)
                                                    ? 'bg-[#8C2518] text-white shadow-xs scale-[1.03]'
                                                    : (cell.isToday
                                                        ? 'bg-white text-[#0B2538] ring-2 ring-[#0B2538]/40 hover:bg-[#F2ECE0]'
                                                        : 'bg-white/75 text-[#102332] hover:bg-[#EAE2D2]')"
                                                x-text="cell.day">
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <template x-for="d in selectedDates" :key="'hidden-' + d">
                            <input type="hidden" name="publish_dates[]" :value="d">
                        </template>

                        <div x-show="dateError !== ''" x-cloak class="text-xs font-semibold text-[#8C2518]" x-text="dateError"></div>

                        <div x-show="selectedDates.length > 0" x-cloak class="flex flex-wrap items-center gap-1.5">
                            <template x-for="(d, idx) in selectedDates" :key="'chip-' + d">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F2ECE0] border border-[#DDD4C0] px-3 py-1 text-xs font-bold text-[#0B2538]">
                                    <span x-text="formatDateChip(d)"></span>
                                    <button type="button" @click="removeScheduleDate(idx)" title="Hapus tanggal"
                                        class="text-[#8C2518] hover:text-red-700 font-extrabold leading-none cursor-pointer">✕</button>
                                </span>
                            </template>
                            <button type="button" @click="selectedDates = []"
                                class="text-[11px] font-semibold text-[#5F6368] hover:text-[#8C2518] underline ml-1 cursor-pointer">
                                Bersihkan
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Jenis Konten *</label>
                        <select name="content_type" x-show="channelInput === 'instagram'" :disabled="channelInput !== 'instagram'" class="dash-input w-full">
                            @foreach (\App\Models\PublicationSchedule::IG_CONTENT_TYPES as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                        <select name="content_type" x-show="channelInput === 'whatsapp'" x-cloak :disabled="channelInput !== 'whatsapp'" class="dash-input w-full">
                            @foreach (\App\Models\PublicationSchedule::WA_CONTENT_TYPES as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="channelInput === 'whatsapp'" x-cloak>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Pembagian Divisi (Share WA) *</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\PublicationSchedule::WA_DIVISIONS as $div)
                                <label class="inline-flex items-center gap-1.5 rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-3 py-1 text-xs font-bold cursor-pointer">
                                    <input type="checkbox" name="target_divisions[]" value="{{ $div }}" class="rounded text-[#8C2518]">
                                    {{ $div }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Keterangan / Judul Konten *</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" required placeholder="Contoh: Poster Oprec, Selamat Tahun Baru, Close PO" class="dash-input w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautkan ke Tiket Approval (Opsional)</label>
                        <select name="ticket_id" class="dash-input w-full text-xs">
                            <option value="">Belum ditautkan / buat tiket nanti</option>
                            @foreach ($linkableTickets as $lt)
                                <option value="{{ $lt->id }}" x-show="String(createProkerId) === '{{ $lt->proker_id }}'">
                                    {{ $lt->title }} ({{ $lt->status->label() }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="createOpen = false" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer"
                            x-text="selectedDates.length > 1 ? ('Simpan ' + selectedDates.length + ' Jadwal Sekaligus') : 'Simpan Jadwal'">
                            Simpan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Per-row Modals: Edit / Revisi / Lihat Caption & Desain -->
        @foreach ($schedules as $schedule)
            @php
                $rowTickets = $linkableTickets->where('proker_id', $schedule->proker_id);
            @endphp

            <!-- Modal Edit & Ajukan Ulang -->
            <div x-show="editModal === {{ $schedule->id }}" x-cloak x-transition.opacity
                class="fixed inset-0 !mt-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
                <div @click.away="editModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">{{ $schedule->proker?->name }}</div>
                            <h3 class="font-display text-lg font-bold text-[#0B2538]">
                                {{ $schedule->status === 'revision' && ! $canReview ? 'Edit & Ajukan Ulang Jadwal' : 'Edit Jadwal Timeline Share' }}
                            </h3>
                        </div>
                        <button type="button" @click="editModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                    </div>

                    @if ($schedule->review_note)
                        <div class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3.5 py-2.5 text-xs font-semibold text-[#8C2518]">
                            Catatan Revisi Medsos: {{ $schedule->review_note }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('dashboard.publications.timeline.update', $schedule) }}" class="space-y-3.5">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 rounded-xl border border-[#DDD4C0] px-3 py-2 text-xs font-bold cursor-pointer">
                                <input type="radio" name="channel" value="instagram" x-model="editChannel" class="text-[#8C2518]">
                                Instagram
                            </label>
                            <label class="flex items-center gap-2 rounded-xl border border-[#DDD4C0] px-3 py-2 text-xs font-bold cursor-pointer">
                                <input type="radio" name="channel" value="whatsapp" x-model="editChannel" class="text-[#8C2518]">
                                WhatsApp Story
                            </label>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Tanggal Upload *</label>
                                <input type="date" name="publish_date" value="{{ $schedule->publish_date?->format('Y-m-d') }}" required class="dash-input w-full">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Jam Upload</label>
                                <input type="text" name="publish_time" value="{{ $schedule->publish_time }}" class="dash-input w-full">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Jenis Konten *</label>
                            <select name="content_type" x-show="editChannel === 'instagram'" :disabled="editChannel !== 'instagram'" class="dash-input w-full">
                                @foreach (\App\Models\PublicationSchedule::IG_CONTENT_TYPES as $type)
                                    <option value="{{ $type }}" @selected($schedule->content_type === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            <select name="content_type" x-show="editChannel === 'whatsapp'" x-cloak :disabled="editChannel !== 'whatsapp'" class="dash-input w-full">
                                @foreach (\App\Models\PublicationSchedule::WA_CONTENT_TYPES as $type)
                                    <option value="{{ $type }}" @selected($schedule->content_type === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="editChannel === 'whatsapp'" x-cloak>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Pembagian Divisi (Share WA) *</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Models\PublicationSchedule::WA_DIVISIONS as $div)
                                    <label class="inline-flex items-center gap-1.5 rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-3 py-1 text-xs font-bold cursor-pointer">
                                        <input type="checkbox" name="target_divisions[]" value="{{ $div }}"
                                            @checked(is_array($schedule->target_divisions) && in_array($div, $schedule->target_divisions, true))
                                            class="rounded text-[#8C2518]">
                                        {{ $div }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Keterangan / Judul Konten *</label>
                            <input type="text" name="notes" value="{{ $schedule->notes }}" required class="dash-input w-full">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautkan ke Tiket Approval (Opsional)</label>
                            <select name="ticket_id" class="dash-input w-full text-xs">
                                <option value="">Tidak ditautkan</option>
                                @foreach ($rowTickets as $rt)
                                    <option value="{{ $rt->id }}" @selected((int) $schedule->ticket_id === (int) $rt->id)>
                                        {{ $rt->title }} ({{ $rt->status->label() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                            <button type="button" @click="editModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                            <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">
                                {{ $schedule->status === 'revision' && ! $canReview ? 'Simpan & Ajukan Ulang' : 'Simpan Perubahan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Revisi -->
            @if ($canReview)
                <div x-show="revisionModal === {{ $schedule->id }}" x-cloak x-transition.opacity
                    class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
                    <div @click.away="revisionModal = null" class="bg-white rounded-3xl border border-[#DDD4C0] shadow-2xl max-w-md w-full p-6 space-y-4">
                        <h3 class="font-display text-lg font-bold text-[#0B2538]">Minta Revisi Jadwal</h3>
                        <form method="POST" action="{{ route('dashboard.publications.timeline.review', $schedule) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="revision">
                            <textarea name="review_note" rows="3" required placeholder="Contoh: Bentrok dengan proker lain, geser ke jam 15.00" class="dash-input w-full"></textarea>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="revisionModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                                <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Kirim Revisi</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modal Lihat Caption & Desain Siap Tayang -->
            @if ($schedule->ticket)
                <div x-show="contentModal === {{ $schedule->id }}" x-cloak x-transition.opacity
                    class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
                    <div @click.away="contentModal = null" class="bg-white rounded-3xl border border-[#DDD4C0] shadow-2xl max-w-xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[10.5px] font-bold uppercase tracking-wider text-emerald-700">Konten Siap Up - {{ $schedule->proker?->name }}</div>
                                <h3 class="font-display text-lg font-bold text-[#0B2538]">{{ $schedule->ticket->title }}</h3>
                            </div>
                            <button type="button" @click="contentModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                        </div>

                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#0B2538] uppercase">Caption / Skrip Final</span>
                                @if ($schedule->ticket->script_content)
                                    <button type="button" @click="copyText('cap-{{ $schedule->id }}', @js($schedule->ticket->script_content))"
                                        class="dash-btn-sm dash-btn-soft cursor-pointer">
                                        <span x-text="copiedId === 'cap-{{ $schedule->id }}' ? 'Caption Disalin!' : 'Salin Caption'">Salin Caption</span>
                                    </button>
                                @endif
                            </div>
                            @if ($schedule->ticket->script_content)
                                <p class="text-xs text-[#102332] whitespace-pre-line leading-relaxed">{{ $schedule->ticket->script_content }}</p>
                            @else
                                <p class="text-xs text-[#5F6368] italic">Caption berupa tautan dokumen di bawah.</p>
                            @endif
                            @if ($schedule->ticket->script_url)
                                <a href="{{ $schedule->ticket->script_url }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center text-xs font-bold text-blue-700 hover:underline">
                                    Buka Dokumen Skrip &nearr;
                                </a>
                            @endif
                        </div>

                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0] p-4 space-y-2">
                            <div class="text-xs font-extrabold text-[#0B2538] uppercase">Link Desain / Video Final</div>
                            @if ($schedule->ticket->design_url)
                                <a href="{{ $schedule->ticket->design_url }}" target="_blank" rel="noopener noreferrer"
                                    class="dash-btn-sm dash-btn-primary inline-block">
                                    Buka Desain Final &nearr;
                                </a>
                            @else
                                <p class="text-xs text-[#5F6368] italic">Belum ada tautan desain.</p>
                            @endif
                            @if ($schedule->ticket->design_note)
                                <p class="text-xs text-[#5F6368]">Catatan PDD: {{ $schedule->ticket->design_note }}</p>
                            @endif
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                            <button type="button" @click="contentModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Tutup</button>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</x-dashboard.layout>
