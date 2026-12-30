@php
    $currentUser = auth()->user();
    $officialAssignments = $myAssignments
        ->where('status', \App\Enums\ProkerAssignmentStatus::Ditetapkan)
        ->sortBy(fn ($item) => match ($item->level) {
            \App\Enums\ProkerMemberLevel::BphProker => 1, // BPH Proker (sudah tahu sejak Raker) keluar cepat duluan
            \App\Enums\ProkerMemberLevel::Anggota => 2,
            \App\Enums\ProkerMemberLevel::Co => 3, // CO Divisi jadi klimaks terakhir
            default => 2,
        })
        ->values();

    $boardingTasks = $officialAssignments->map(function ($item): array {
        $proker = $item->proker;
        $divName = trim((string) ($item->prokerDivision?->name ?? 'Panitia'));
        $isBph = $item->level === \App\Enums\ProkerMemberLevel::BphProker;

        [$stamp, $stampColor, $roleLine] = match ($item->level) {
            \App\Enums\ProkerMemberLevel::BphProker => ['BPH PROKER', '#0B2538', $divName],
            \App\Enums\ProkerMemberLevel::Co => ['CO DIVISI', '#8C2518', 'CO '.preg_replace('/^SIE\.?\s*/i', '', $divName)],
            default => ['DITUGASKAN', '#8C2518', $divName],
        };

        return [
            'id' => $item->id,
            'proker' => (string) ($proker?->name ?? 'Program Kerja'),
            'sie' => $divName,
            'role_line' => $roleLine,
            'stamp' => $stamp,
            'stamp_color' => $stampColor,
            'skip_spin' => $isBph,
            'proker_url' => $proker ? route('dashboard.pengurus.prokers.edit', $proker) : route('dashboard.pengurus.prokers.index'),
        ];
    })->values()->all();

    $isWithinAnnouncementWindow = (bool) $window?->is_finalized
        && ($window->finalized_at === null || ! $window->finalized_at->copy()->addDays(7)->isPast());

    $poolNames = ($prokers ?? collect())
        ->pluck('name')
        ->filter()
        ->unique()
        ->values()
        ->all();

    if (count($poolNames) < 4) {
        $poolNames = array_values(array_unique(array_merge(
            $poolNames,
            ['ITDEV', 'DIESGREET', 'PEMILU', 'COD', 'TIC', 'TALK IN TECH', 'ITEC', 'MAKRAB']
        )));
    }

    $boardingUserName = $currentUser?->name ?? 'Pengurus HIMATIF';
    $boardingPeriodLabel = $activePeriod?->cabinet_name ?: ($activePeriod?->name ?? '2026 / 2027');
    $boardingStorageKey = 'himatif_boarding_pass_seen_'.($activePeriod?->id ?? '0').'_'.($currentUser?->id ?? '0');
@endphp

@if ($isWithinAnnouncementWindow && count($boardingTasks) > 0)
    <div x-data="{
            open: false,
            nama: @js($boardingUserName),
            periode: @js($boardingPeriodLabel),
            tugas: @js($boardingTasks),
            pool: @js($poolNames),
            storageKey: @js($boardingStorageKey),
            printing: false,
            printedOnce: false,
            session: 0,
            init() {
                try {
                    if (!localStorage.getItem(this.storageKey)) {
                        this.openModal();
                    }
                } catch (e) {}
            },
            markSeen() {
                try { localStorage.setItem(this.storageKey, '1'); } catch (e) {}
            },
            openModal() {
                this.open = true;
            },
            closeModal() {
                this.session++;
                this.printing = false;
                this.markSeen();
                this.open = false;
            },
            reducedMotion() {
                return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            },
            wait(ms, instant = false) {
                if (instant || this.reducedMotion()) return Promise.resolve();
                return new Promise(r => setTimeout(r, ms));
            },
            drawTicket(canvas, task, prokerText, stamped) {
                const g = canvas.getContext('2d');
                if (!g) return;
                const teks = (s, x, y, ukuran, warna, tebal = 700, maxW = null) => {
                    g.fillStyle = warna;
                    g.font = `${tebal} ${ukuran}px system-ui, -apple-system, sans-serif`;
                    if (maxW) g.fillText(String(s), x, y, maxW);
                    else g.fillText(String(s), x, y);
                };

                // Kartu Cream HIMATIF
                g.fillStyle = '#FAF5EB';
                g.fillRect(0, 0, 1200, 480);

                // Header Navy + Maroon
                g.fillStyle = '#0B2538';
                g.fillRect(0, 0, 1200, 96);
                g.fillStyle = '#8C2518';
                g.fillRect(870, 0, 330, 96);

                teks('HIMATIF UNEJ  |  BOARDING PASS', 40, 62, 34, '#FAF5EB', 800);
                teks(this.periode.toUpperCase(), 902, 62, 26, '#FAF5EB', 800, 265);

                // Informasi Penumpang & Tujuan
                teks('PENUMPANG', 40, 152, 21, '#5F6368', 700);
                teks(this.nama.toUpperCase(), 40, 198, 38, '#0B2538', 800, 790);

                teks('TUJUAN (PROGRAM KERJA)', 40, 262, 21, '#5F6368', 700);
                teks(prokerText, 40, 342, 72, '#0B2538', 900, 790);

                teks('DIVISI / JABATAN', 40, 402, 21, '#5F6368', 700);
                teks(stamped ? task.role_line : '---', 40, 446, 34, '#8C2518', 800, 790);

                // Garis sobekan tiket
                g.setLineDash([12, 10]);
                g.strokeStyle = '#0B2538';
                g.lineWidth = 3;
                g.beginPath();
                g.moveTo(870, 96);
                g.lineTo(870, 480);
                g.stroke();
                g.setLineDash([]);

                // Notch sobekan atas & bawah
                g.fillStyle = '#0B2538';
                g.beginPath();
                g.arc(870, 96, 14, 0, Math.PI * 2);
                g.arc(870, 480, 14, 0, Math.PI * 2);
                g.fill();

                // Sisi kanan: Gate & Barcode
                teks('GATE', 905, 152, 21, '#5F6368', 700);
                teks('HIMATIF', 905, 198, 38, '#0B2538', 900);

                teks('STATUS', 905, 262, 21, '#5F6368', 700);
                teks(stamped ? 'RESMI' : 'PROSES', 905, 304, 30, stamped ? '#047857' : '#8C2518', 800);

                g.fillStyle = '#0B2538';
                for (let x = 905, i = 0; x < 1160; i++) {
                    const lebar = 3 + ((i * 7) % 4) * 3;
                    g.fillRect(x, 348, lebar, 94);
                    x += lebar + 6;
                }

                // Stempel Miring saat hasil berhenti
                if (stamped) {
                    g.save();
                    g.translate(710, 224);
                    g.rotate(-0.18);
                    g.strokeStyle = task.stamp_color || '#8C2518';
                    g.lineWidth = 7;
                    g.strokeRect(-142, -46, 284, 82);
                    g.textAlign = 'center';
                    teks(task.stamp || 'DITUGASKAN', 0, 8, 34, task.stamp_color || '#8C2518', 900, 256);
                    g.restore();
                }
            },
            async printOne(task, isLast, s, instant = false) {
                const container = this.$refs.ticketList;
                if (!container || s !== this.session) return;

                const wrap = document.createElement('div');
                wrap.className = 'mb-5 last:mb-0';

                const win = document.createElement('div');
                win.className = 'overflow-hidden rounded-2xl shadow-xl';

                const canvas = document.createElement('canvas');
                canvas.width = 1200;
                canvas.height = 480;
                canvas.className = 'block w-full h-auto';
                canvas.setAttribute('aria-label', `Boarding pass ${task.proker}, ${task.role_line}`);

                win.appendChild(canvas);
                wrap.appendChild(win);
                container.prepend(wrap);

                this.drawTicket(canvas, task, task.skip_spin ? task.proker : '??????', Boolean(task.skip_spin));

                if (!instant && !this.reducedMotion()) {
                    await canvas.animate(
                        [{ transform: 'translateY(-100%)' }, { transform: 'none' }],
                        { duration: task.skip_spin ? 650 : 850, easing: 'steps(18)' }
                    ).finished.catch(() => {});
                    if (s !== this.session) return;

                    if (!task.skip_spin) {
                        const steps = isLast ? 24 : 15;
                        for (let i = 0; i < steps; i++) {
                            if (s !== this.session) return;
                            this.drawTicket(canvas, task, this.pool[i % this.pool.length], false);
                            await this.wait(45 + Math.pow(i / steps, 3) * (isLast ? 360 : 200));
                        }
                    }
                }

                if (s !== this.session) return;
                this.drawTicket(canvas, task, task.proker, true);

                if (!instant && !this.reducedMotion()) {
                    canvas.animate(
                        [{ transform: 'scale(1.03)' }, { transform: 'none' }],
                        { duration: 240 }
                    );
                }

                const actions = document.createElement('div');
                actions.className = 'mt-2.5 flex flex-wrap items-center justify-between gap-2 px-1';

                const saveBtn = document.createElement('button');
                saveBtn.type = 'button';
                saveBtn.className = 'px-3.5 py-1.5 rounded-xl bg-white/12 hover:bg-white/22 text-[#FAF5EB] text-xs font-bold cursor-pointer transition';
                saveBtn.textContent = 'Simpan Gambar (PNG)';
                saveBtn.onclick = () => {
                    const a = document.createElement('a');
                    a.href = canvas.toDataURL('image/png');
                    a.download = `boarding-pass-${task.proker.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.png`;
                    a.click();
                };

                const openLink = document.createElement('a');
                openLink.href = task.proker_url;
                openLink.className = 'text-xs font-extrabold text-[#FAF5EB] hover:underline';
                openLink.textContent = 'Buka Proker →';

                actions.append(saveBtn, openLink);
                wrap.appendChild(actions);

                await this.wait(360, instant);
            },
            async startPrinting(instant = false) {
                const s = ++this.session;
                this.printing = true;
                this.printedOnce = true;
                const container = this.$refs.ticketList;
                if (container) container.textContent = '';

                for (let i = 0; i < this.tugas.length; i++) {
                    if (s !== this.session) return;
                    await this.printOne(this.tugas[i], i === this.tugas.length - 1, s, instant);
                }

                if (s === this.session) {
                    this.printing = false;
                    this.markSeen();
                }
            }
        }"
        @keydown.escape.window="if (open) closeModal()">

        <!-- Banner Ringkas di Halaman Utama Plotting Pengurus -->
        <div class="mb-6 rounded-3xl bg-gradient-to-r from-[#0B2538] via-[#133852] to-[#8C2518] text-[#FAF5EB] p-5 sm:p-6 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative overflow-hidden">
            <div class="space-y-1 relative z-10">
                <span class="inline-block px-3 py-0.5 rounded-full bg-white/15 border border-white/25 text-[#FAF5EB] text-[10.5px] font-extrabold uppercase tracking-wider">
                    Pengumuman Resmi Plotting
                </span>
                <h2 class="font-display text-lg sm:text-xl font-bold text-white tracking-tight">
                    Boarding Pass {{ $boardingPeriodLabel }} Siap Dicetak!
                </h2>
                <p class="text-xs sm:text-sm text-[#FAF5EB]/85">
                    Kamu resmi ditugaskan di <strong>{{ count($boardingTasks) }} program kerja</strong>. Buka mesin cetak boarding pass untuk melihat &amp; menyimpan tiketmu.
                </p>
            </div>
            <button type="button" @click="openModal()"
                class="relative z-10 shrink-0 px-5 py-2.5 rounded-xl bg-[#FAF5EB] hover:bg-white text-[#0B2538] text-xs sm:text-sm font-extrabold shadow-md cursor-pointer transition">
                Buka Boarding Pass &rarr;
            </button>
        </div>

        <!-- Fullscreen Overlay Mesin Cetak Boarding Pass -->
        <div x-show="open" x-cloak
            x-transition.opacity.duration.220ms
            :class="open ? 'pointer-events-auto' : 'pointer-events-none'"
            class="fixed inset-0 z-50 bg-[#04101B]/95 backdrop-blur-md overflow-y-auto">

            <div class="min-h-full flex flex-col items-center justify-start sm:justify-center p-4 sm:p-8">
                <div class="w-full max-w-3xl rounded-3xl bg-gradient-to-br from-[#071826] via-[#0B2538] to-[#12334E] border border-[#DDD4C0]/25 shadow-2xl p-5 sm:p-8 text-[#FAF5EB] relative">

                    <!-- Tombol Tutup Pojok Kanan Atas -->
                    <button type="button" @click="closeModal()" aria-label="Tutup"
                        class="absolute top-4 right-4 sm:top-5 sm:right-5 w-9 h-9 rounded-full bg-white/12 hover:bg-white/25 text-white text-sm font-bold flex items-center justify-center cursor-pointer transition">
                        ✕
                    </button>

                    <div class="text-center space-y-4">
                        <div class="space-y-1.5 pr-8 sm:pr-0">
                            <span class="inline-block px-3.5 py-1 rounded-full bg-[#8C2518]/80 border border-white/20 text-[#FAF5EB] text-[10.5px] font-extrabold uppercase tracking-[0.18em]">
                                Pengumuman Resmi Plotting | {{ $boardingPeriodLabel }}
                            </span>
                            <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                                Boarding Pass Penugasan Proker
                            </h2>
                            <p class="text-xs sm:text-sm text-[#FAF5EB]/80">
                                Halo <strong>{{ \Illuminate\Support\Str::words($boardingUserName, 2, '') }}</strong>, cetak <strong>{{ count($boardingTasks) }} tiket boarding pass</strong> penugasan resmimu di periode ini.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-2.5">
                            <button type="button" @click="startPrinting(false)" :disabled="printing"
                                class="px-6 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-[#FAF5EB] text-xs sm:text-sm font-extrabold shadow-lg cursor-pointer transition disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-text="printing ? 'Sedang Mencetak...' : (printedOnce ? 'Cetak Ulang Tiket' : 'Cetak Tiket Penugasan')"></span>
                            </button>
                            <button type="button" @click="startPrinting(true)" :disabled="printing"
                                class="px-4 py-2.5 rounded-xl bg-[#FAF5EB] hover:bg-white text-[#0B2538] text-xs font-extrabold cursor-pointer transition disabled:opacity-50">
                                Tampilkan Langsung
                            </button>
                            <button type="button" @click="closeModal()"
                                class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-[#FAF5EB]/85 text-xs font-bold cursor-pointer transition">
                                Masuk Dashboard
                            </button>
                        </div>

                        <!-- Slot Printer Boarding Pass -->
                        <div class="pt-3">
                            <div class="h-3.5 rounded-full bg-[#02080F] border border-[#DDD4C0]/55 shadow-inner relative z-10"></div>
                            <div x-ref="ticketList" class="pt-4 text-left"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
