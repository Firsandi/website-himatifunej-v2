@php
    $tourUser = auth()->user();
    $shouldShowTour = $tourUser
        && ! request()->routeIs('dashboard.onboarding.*')
        && $tourUser->tour_completed_at === null
        && $tourUser->onboarded_at !== null;

    $rawSteps = [];
    if ($shouldShowTour) {
        $activeAssignment = $tourUser->activePeriodAssignment();
        $roleSnippet = $tourUser->isAdmin()
            ? 'sebagai Admin Sistem'
            : ($activeAssignment
                ? 'sebagai '.($activeAssignment->position?->label() ?? 'Pengurus').' '.($activeAssignment->division?->short_name ?: ($activeAssignment->division?->name ?? ''))
                : 'sebagai Pengurus HIMATIF');

        $rawSteps[] = [
            'title' => 'Selamat Datang di Portal HIMATIF!',
            'body' => 'Akun Anda aktif '.$roleSnippet.'. Portal ini menyatukan plotting kepanitiaan, jobdesk, arsip, jadwal rapat, hingga ACC publikasi dalam satu tempat.',
            'ctaLabel' => null,
            'ctaHref' => null,
        ];

        if ($tourUser->isBphUmum()) {
            $rawSteps[] = [
                'title' => 'Panel Plotting & Monitoring BPH',
                'body' => 'Atur jadwal pemilihan SIE, tetapkan BPH Proker dan kuota tiap divisi, aktifkan toggle Panitia Eksternal bila diperlukan, lalu finalisasi susunan kepanitiaan.',
                'ctaLabel' => 'Buka Panel Plotting',
                'ctaHref' => route('dashboard.plotting.index'),
            ];
        } elseif ($tourUser->canParticipateInPlotting()) {
            $rawSteps[] = [
                'title' => 'Plotting Kepanitiaan Proker',
                'body' => 'Saat jadwal dibuka BPH Umum, pelajari tupoksi tiap SIE dan pilih divisi kepanitiaan yang paling sesuai dengan minat serta kuota yang tersedia.',
                'ctaLabel' => 'Lihat Plotting',
                'ctaHref' => route('dashboard.pengurus.plotting.index'),
            ];
        }

        if ($tourUser->isPengurus()) {
            $rawSteps[] = [
                'title' => 'Kelola Proker, Jobdesk & Rapat',
                'body' => 'Di menu Proker Saya, kumpulkan link dokumen atau file lampiran privat per tahap, pantau review CO, lengkapi arsip, dan cek pengingat jadwal rapat.',
                'ctaLabel' => 'Buka Proker Saya',
                'ctaHref' => route('dashboard.pengurus.prokers.index'),
            ];
        }

        if ($tourUser->isMedsos()) {
            $rawSteps[] = [
                'title' => 'Review Skrip & Timeline Share (IG & WA)',
                'body' => 'Kelola ACC/revisi skrip Tahap 2 serta setujui jadwal upload Instagram dan WhatsApp Story (maksimal H-5) langsung dari Timeline Share.',
                'ctaLabel' => 'Buka Timeline Share',
                'ctaHref' => route('dashboard.publications.timeline.index'),
            ];
        } elseif ($tourUser->canAccessPublicationTickets()) {
            $rawSteps[] = [
                'title' => 'Approval Publikasi 7 Tahap & Timeline Share',
                'body' => 'Pantau alur konten dari skrip CO Humas, review Medsos, desain CO PDD, review Medfo, pengajuan Ketupel ke BPH, hingga jadwal upload Timeline Share.',
                'ctaLabel' => 'Buka Approval Publikasi',
                'ctaHref' => route('dashboard.publications.index'),
            ];
        }

        if ($tourUser->canManageSystem()) {
            $rawSteps[] = [
                'title' => 'Manajemen Sistem PEMTEK & Adopsi',
                'body' => 'Pantau persentase pengurus yang sudah login, mengatur password NIM, dan menyalakan notifikasi push di menu Pantauan Adopsi.',
                'ctaLabel' => 'Pantauan Adopsi',
                'ctaHref' => route('dashboard.adoption.index'),
            ];
        }

        $rawSteps[] = [
            'title' => 'Notifikasi Push, Install App & Panduan',
            'body' => 'Aktifkan banner Notifikasi Push di dashboard dan install portal ini ke layar utama HP. Kapan pun bingung, klik tombol Cara Pakai di tiap halaman atau buka menu Panduan.',
            'ctaLabel' => 'Buka Panduan',
            'ctaHref' => route('dashboard.guide.index'),
        ];
    }

    $tourSteps = array_values(array_map(
        fn (array $item, int $idx): array => array_merge($item, [
            'badge' => 'Langkah '.($idx + 1),
        ]),
        $rawSteps,
        array_keys($rawSteps)
    ));
@endphp

@if ($shouldShowTour && count($tourSteps) > 0)
    <div x-data="{
            open: true,
            step: 0,
            steps: @js($tourSteps),
            async finish() {
                this.open = false;
                try {
                    await fetch(@js(route('dashboard.onboarding.tour-complete')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || @js(csrf_token()),
                            'Accept': 'application/json',
                        },
                    });
                } catch (e) {}
            }
        }"
        x-show="open"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 !mt-0 z-[70] flex items-end sm:items-center justify-center bg-[#0B2538]/70 backdrop-blur-[3px] p-0 sm:p-4">
        <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl max-w-md w-full p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-5">
            <div class="flex justify-center sm:hidden -mt-2"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>

            <div class="flex items-center justify-between gap-2">
                <span class="px-3 py-1 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[11px] font-extrabold uppercase tracking-wider"
                    x-text="steps[step].badge + ' dari ' + steps.length"></span>
                <button type="button" @click="finish()" class="text-xs font-semibold text-[#5F6368] hover:text-[#0B2538] cursor-pointer">
                    Lewati Tur
                </button>
            </div>

            <div class="space-y-2">
                <h3 class="font-display text-xl font-extrabold text-[#0B2538] leading-snug" x-text="steps[step].title"></h3>
                <p class="text-sm text-[#5F6368] leading-relaxed" x-text="steps[step].body"></p>
            </div>

            <!-- Indikator Progress -->
            <div class="flex items-center gap-1.5">
                <template x-for="(item, idx) in steps" :key="idx">
                    <span class="h-1.5 rounded-full transition-all"
                        :class="idx === step ? 'w-7 bg-[#8C2518]' : (idx < step ? 'w-3 bg-[#0B2538]' : 'w-2 bg-[#DDD4C0]')"></span>
                </template>
            </div>

            <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#F2ECE0]">
                <button type="button" x-show="step > 0" @click="step--"
                    class="dash-btn-sm dash-btn-secondary cursor-pointer">
                    &larr; Sebelumnya
                </button>
                <div x-show="step === 0"></div>

                <div class="flex items-center gap-2">
                    <a x-show="steps[step].ctaHref" :href="steps[step].ctaHref" @click="finish()"
                        class="dash-btn-sm dash-btn-soft" x-text="steps[step].ctaLabel"></a>
                    <button type="button" x-show="step < steps.length - 1" @click="step++"
                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                        Lanjut &rarr;
                    </button>
                    <button type="button" x-show="step === steps.length - 1" @click="finish()"
                        class="dash-btn-sm dash-btn-primary cursor-pointer">
                        Mulai Pakai Portal &check;
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
