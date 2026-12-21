@php
    $tourUser = auth()->user();
    $shouldShowTour = $tourUser
        && ! request()->routeIs('dashboard.onboarding.*')
        && $tourUser->tour_completed_at === null
        && $tourUser->onboarded_at !== null;

    $tourSteps = [];
    if ($shouldShowTour) {
        $tourSteps[] = [
            'badge' => 'Langkah 1',
            'title' => 'Selamat Datang di Portal HIMATIF!',
            'body' => 'Ini adalah pusat kerja internal HIMATIF: mulai dari plotting kepanitiaan, daftar jobdesk, hingga ACC publikasi dalam satu aplikasi.',
            'ctaLabel' => null,
            'ctaHref' => null,
        ];

        if ($tourUser->isPengurus()) {
            $tourSteps[] = [
                'badge' => 'Langkah 2',
                'title' => 'Plotting Kepanitiaan Proker',
                'body' => 'Saat jadwal dibuka BPH Umum, pilih SIE kepanitiaan yang kamu minati langsung dari menu Plotting Proker sesuai kuota yang tersedia.',
                'ctaLabel' => 'Lihat Plotting',
                'ctaHref' => route('dashboard.pengurus.plotting.index'),
            ];
            $tourSteps[] = [
                'badge' => 'Langkah 3',
                'title' => 'Kelola Proker & Setor Jobdesk',
                'body' => 'Setiap jobdesk dikelompokkan per divisi dan tahap acara. Cukup setor tautan Google Docs, Drive, atau Canva tanpa repot kirim file berulang.',
                'ctaLabel' => 'Buka Proker Saya',
                'ctaHref' => route('dashboard.pengurus.prokers.index'),
            ];
        }

        if ($tourUser->canAccessPublicationTickets()) {
            $tourSteps[] = [
                'badge' => $tourUser->isPengurus() ? 'Langkah 4' : 'Langkah 2',
                'title' => 'Pipeline Approval Publikasi',
                'body' => 'Pantau alur konten dari skrip CO Humas, review Medsos, desain CO PDD, review Medfo, pengajuan Ketupel ke BPH, sampai siap tayang.',
                'ctaLabel' => 'Buka Approval Publikasi',
                'ctaHref' => route('dashboard.publications.index'),
            ];
        }

        $tourSteps[] = [
            'badge' => $tourUser->isPengurus() ? 'Langkah 5' : 'Langkah 3',
            'title' => 'Akun Saya, Panduan & Install App',
            'body' => 'Ubah password, lengkapi kontak, lihat riwayat kepanitiaan di menu Akun Saya, atau baca Panduan kapan saja. Kamu juga bisa install portal ini ke layar utama HP!',
            'ctaLabel' => 'Buka Panduan',
            'ctaHref' => route('dashboard.guide.index'),
        ];
    }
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
