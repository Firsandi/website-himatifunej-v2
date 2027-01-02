<x-dashboard.layout title="Plotting Proker" header="Plotting Proker">
    <x-dashboard.page-header
        eyebrow="Pemilihan Program Kerja"
        title="Plotting Proker Periode Aktif"
        help="pengurus-plotting"
        description="Pilih proker dan SIE yang diminati, atur urutan prioritas, lalu kirim sebelum batas waktu berakhir." />

    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    @if (! $activePeriod || ! $window)
        <div class="dash-card rounded-3xl p-8 text-center text-sm text-[#5F6368]">
            Jadwal plotting proker belum dibuka oleh BPH Umum.
        </div>
    @else
        @include('dashboard.pengurus.plotting._gacha-reveal')

        @php
            $plottingConfig['storage_key'] = 'himatif_plotting_draft_u'.auth()->id().'_p'.$activePeriod->id;
            $plottingConfig['has_initial_draft'] = $editableSelections->contains(fn ($pu): bool => $pu->submitted_at === null);
        @endphp

        <div x-data="voterPlottingApp(@js($prokerCatalog), @js($initialSelections), @js($plottingConfig))"
            x-init="init()"
            @keydown.escape.window="detailProker = null; confirmModalOpen = false; mobileSheetOpen = false"
            class="space-y-5 pb-40 lg:pb-6">

            <!-- 1. Blok Status & Aturan Ringkas (Maksimal 2 Baris) -->
            @php
                $voterStage = $stage ?? ($window ? $window->stage() : \App\Models\PlottingWindow::STAGE_NOT_STARTED);
                $voterStageLabel = $stageLabel ?? ($window ? $window->stageLabel() : 'Belum Dibuka');
                $voterStageBadgeClass = match ($voterStage) {
                    \App\Models\PlottingWindow::STAGE_PEMILIHAN => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                    \App\Models\PlottingWindow::STAGE_PENETAPAN => 'bg-amber-50 border-amber-200 text-amber-900',
                    \App\Models\PlottingWindow::STAGE_PENGUMUMAN => 'bg-[#0B2538] border-[#0B2538] text-white',
                    default => 'bg-[#F2ECE0] border-[#DDD4C0] text-[#5F6368]',
                };
            @endphp
            <section class="dash-card rounded-2xl px-4 py-3.5 sm:px-5 space-y-2.5">
                <!-- Baris 1: Tahap Aktif, Batas Waktu & Status Pengisian Terpadu -->
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs sm:text-sm">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-extrabold {{ $voterStageBadgeClass }}">
                            {{ $voterStageLabel }}
                        </span>
                        <span class="text-[#DDD4C0] hidden sm:inline">|</span>
                        <span class="text-xs text-[#5F6368]">
                            Batas pemilihan:
                            <strong class="text-[#102332]">
                                @if ($window->ends_at)
                                    {{ $window->ends_at->translatedFormat('d M Y, H:i') }} WIB
                                @else
                                    Belum ditentukan
                                @endif
                            </strong>
                        </span>
                        @if ($window->announcement_target_at && ! $isAnnounced)
                            <span class="text-[#DDD4C0] hidden sm:inline">|</span>
                            <span class="text-xs text-[#5F6368]">
                                Target pengumuman:
                                <strong class="text-[#102332]">{{ $window->announcement_target_at->translatedFormat('d M Y, H:i') }} WIB</strong>
                            </span>
                        @endif
                    </div>

                    <!-- Status Pengisian Terpadu (Draft / Terkirim / Ditetapkan) -->
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shrink-0"
                        :class="statusBadgeClass()"
                        x-text="unifiedStatusLabel()"></span>
                </div>

                <!-- Baris 2: Aturan Dinamis dari Pengaturan Plotting -->
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#F2ECE0] text-[11.5px]">
                    <span class="font-bold text-[#5F6368]">Aturan:</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] font-semibold text-[#0B2538]">
                        Min {{ $window->min_prokers }} proker
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] font-semibold text-[#0B2538]">
                        Maks {{ $window->max_prokers }} proker
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] font-semibold text-[#0B2538]">
                        Maks {{ $window->max_same_division }} SIE sama
                    </span>
                </div>

                @if (! $isWindowOpen)
                    <div class="rounded-xl bg-[#FAF5EB] border border-[#DDD4C0] px-3.5 py-2.5 text-xs text-[#102332] leading-relaxed">
                        <span class="font-extrabold text-[#8C2518]">Mode hanya baca:</span>
                        {{ $windowClosedReason }}
                    </div>
                @elseif (! ($eligibility['eligible'] ?? false) && ! empty($eligibility['reason']))
                    <div class="rounded-xl bg-[#F9ECEA] border border-[#8C2518]/25 px-3.5 py-2.5 text-xs text-[#8C2518] font-medium leading-relaxed">
                        <span class="font-extrabold">Informasi Kelayakan:</span>
                        {{ $eligibility['reason'] }}
                    </div>
                @endif

                <div x-show="feedback.message" x-cloak
                    class="rounded-xl px-3.5 py-2.5 text-xs font-semibold border"
                    :class="feedback.type === 'error' ? 'bg-[#F9ECEA] border-[#8C2518]/25 text-[#8C2518]' : 'bg-emerald-50 border-emerald-200 text-emerald-800'"
                    x-text="feedback.message"></div>
            </section>

            <!-- 5. Hasil Penetapan (Hasil SIE hanya tampil setelah Tahap 3 Pengumuman) -->
            @if ($officialAssignments->isNotEmpty())
                <section class="dash-card rounded-3xl p-4 sm:p-5 space-y-3 border-[#0B2538]/20">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-base font-extrabold text-[#0B2538]">
                            {{ $isAnnounced ? 'Hasil Resmi Penetapan Plotting Anda' : 'Penetapan BPH Proker & Penunjukan Langsung' }}
                        </h2>
                        <span class="dash-badge dash-badge-success">{{ $officialAssignments->count() }} Proker Ditetapkan</span>
                    </div>

                    <div class="divide-y divide-[#F2ECE0] rounded-2xl border border-[#EDE6D6] overflow-hidden bg-white">
                        @foreach ($officialAssignments as $official)
                            @php
                                $posLabel = match ($official->level) {
                                    \App\Enums\ProkerMemberLevel::BphProker => 'BPH Proker',
                                    \App\Enums\ProkerMemberLevel::Co => 'CO',
                                    default => 'Anggota',
                                };
                                $posBadge = match ($official->level) {
                                    \App\Enums\ProkerMemberLevel::BphProker => 'bg-[#0B2538] text-white',
                                    \App\Enums\ProkerMemberLevel::Co => 'bg-[#F9ECEA] text-[#8C2518] border border-[#8C2518]/20',
                                    default => 'bg-[#F2ECE0] text-[#102332]',
                                };
                            @endphp
                            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-display text-sm font-extrabold text-[#0B2538]">
                                        {{ $official->proker?->name ?? 'Proker' }}
                                    </div>
                                    <div class="text-xs text-[#5F6368] mt-0.5">
                                        SIE: <span class="font-semibold text-[#102332]">{{ $official->prokerDivision?->name ?? '-' }}</span>
                                    </div>
                                    @if (filled($official->note) && str_starts_with($official->note, 'Ditempatkan otomatis'))
                                        <div class="text-[11px] text-[#5F6368] mt-0.5 italic">
                                            {{ $official->note }}
                                        </div>
                                    @endif
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold shrink-0 self-start sm:self-center {{ $posBadge }}">
                                    Posisi: {{ $posLabel }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($isAnnounced && ($notSelectedSelections ?? collect())->isNotEmpty())
                <section class="dash-card rounded-3xl p-4 sm:p-5 space-y-3 border-[#DDD4C0]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-base font-extrabold text-[#0B2538]">Pilihan Tidak Terpilih</h2>
                        <span class="dash-badge dash-badge-neutral">{{ $notSelectedSelections->count() }} Pilihan</span>
                    </div>

                    <div class="divide-y divide-[#F2ECE0] rounded-2xl border border-[#EDE6D6] overflow-hidden bg-white">
                        @foreach ($notSelectedSelections as $notSel)
                            <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
                                <div class="min-w-0">
                                    <span class="font-bold text-[#0B2538]">{{ $notSel->proker?->name ?? 'Program Kerja' }}</span>
                                    <span class="text-[#5F6368] ml-1">| {{ $notSel->prokerDivision?->name ?? 'SIE' }}</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#F2ECE0] text-[#5F6368] text-[11px] font-bold shrink-0">
                                    Tidak terpilih
                                </span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- 2 & 3. Workspace 2 Kolom: Daftar Proker Ringkas (Kiri) + Panel Pilihan Saya Sticky (Kanan) -->
            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_350px] gap-5 items-start">

                <!-- Kolom Kiri: Daftar Proker Ringkas -->
                <section aria-label="Daftar Program Kerja" class="space-y-5 min-w-0">
                    <!-- Grup Utama: Proker dengan Kuota SIE -->
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-display text-sm sm:text-base font-extrabold text-[#0B2538]">Daftar Program Kerja</h2>
                            @if ($isWindowOpen)
                                <span class="text-xs text-[#5F6368]">Pilih SIE, lalu atur urutan di Pilihan Saya.</span>
                            @endif
                        </div>

                        <div class="space-y-2.5">
                            <template x-for="proker in openQuotaProkers()" :key="proker.id">
                                <article class="dash-card rounded-2xl p-4 space-y-2.5 transition"
                                    :class="selectedForProker(proker.id) ? 'border-[#0B2538]/45 bg-white' : (proker.selectable ? 'bg-white' : 'bg-[#FAF8F4]/80')">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <h3 class="font-display text-sm sm:text-[15px] font-extrabold text-[#0B2538] leading-snug" x-text="proker.name"></h3>
                                                <span x-show="selectedForProker(proker.id)" x-cloak
                                                    class="px-2 py-0.5 rounded-full bg-[#0B2538] text-white font-mono text-[10px] font-bold"
                                                    x-text="'Prioritas #' + priorityOfProker(proker.id)"></span>
                                                <span x-show="!proker.counts_toward_limit" x-cloak
                                                    class="px-2 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-semibold text-[#5F6368]">
                                                    Tidak dihitung kuota
                                                </span>
                                            </div>
                                            <p x-show="!proker.selectable && proker.disabled_reason"
                                                class="text-xs text-[#8C2518] font-medium leading-snug"
                                                x-text="proker.disabled_reason"></p>
                                        </div>

                                        <button type="button" @click="detailProker = proker"
                                            class="dash-btn-sm dash-btn-outline shrink-0 cursor-pointer">
                                            Detail
                                        </button>
                                    </div>

                                    <!-- Chip Pilihan SIE dengan Label "Kuota" -->
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="div in proker.divisions" :key="div.id">
                                            <button type="button"
                                                @click="toggleSelection(proker, div)"
                                                :disabled="!isDivisionClickable(proker, div)"
                                                :title="divisionBlockReason(proker, div) || ('Pilih ' + div.name)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                                                :class="isSelected(proker.id, div.id)
                                                    ? 'bg-[#0B2538] text-white border-[#0B2538] cursor-pointer'
                                                    : (isDivisionClickable(proker, div)
                                                        ? 'bg-[#FAF8F4] hover:bg-[#EFE8DA] text-[#102332] border-[#DDD4C0] cursor-pointer'
                                                        : 'bg-[#F2ECE0]/70 text-[#5F6368]/70 border-[#DDD4C0]/60 cursor-not-allowed')">
                                                <span x-text="div.short_name"></span>
                                                <span class="text-[10.5px] font-normal px-1.5 py-0.5 rounded-full"
                                                    :class="isSelected(proker.id, div.id) ? 'bg-white/15 text-white' : 'bg-white/80 text-[#5F6368]'"
                                                    x-text="'Kuota ' + div.quota"></span>
                                            </button>
                                        </template>
                                    </div>

                                    <p x-show="proker.selectable && !selectedForProker(proker.id) && prokerLimitReason(proker)"
                                        x-cloak
                                        class="text-[11.5px] text-[#5F6368] leading-snug"
                                        x-text="prokerLimitReason(proker)"></p>
                                </article>
                            </template>
                        </div>
                    </div>

                    <!-- Grup Bawah: Proker Tanpa Kuota SIE -->
                    <div x-show="noQuotaProkers().length > 0" class="space-y-2.5 pt-2 border-t border-[#E6DEC8]">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display text-xs font-extrabold uppercase tracking-[0.12em] text-[#5F6368]">
                                Proker Tanpa Kuota SIE (<span x-text="noQuotaProkers().length"></span>)
                            </h2>
                        </div>
                        <div class="dash-card rounded-2xl overflow-hidden divide-y divide-[#F2ECE0]">
                            <template x-for="proker in noQuotaProkers()" :key="proker.id">
                                <div class="px-4 py-3 flex items-center justify-between gap-3 bg-[#FAF8F4]/70">
                                    <div class="min-w-0">
                                        <div class="font-display text-sm font-bold text-[#0B2538] truncate" x-text="proker.name"></div>
                                        <p class="text-xs text-[#5F6368] leading-snug mt-0.5"
                                            x-text="proker.disabled_reason || 'Belum ada kuota SIE dibuka untuk proker ini.'"></p>
                                    </div>
                                    <button type="button" @click="detailProker = proker"
                                        class="dash-btn-sm dash-btn-outline shrink-0 cursor-pointer">
                                        Detail
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>

                <!-- Kolom Kanan (Desktop): Panel "Pilihan Saya" Sticky, Tombol Kirim Selalu Terlihat -->
                <aside class="hidden lg:block sticky top-20">
                    <div class="dash-card rounded-3xl overflow-hidden max-h-[calc(100vh-6.5rem)] flex flex-col">
                        <!-- Header Panel (Fixed) -->
                        <div class="px-4 py-3.5 border-b border-[#F2ECE0] flex items-center justify-between gap-2 shrink-0">
                            <div>
                                <h2 class="font-display text-sm font-extrabold text-[#0B2538]">Pilihan Saya</h2>
                                <p class="text-[11.5px] text-[#5F6368]">
                                    <span class="font-bold text-[#0B2538]" x-text="countedTotal()"></span>
                                    dari <span x-text="config.min_prokers + '-' + config.max_prokers"></span> proker
                                </p>
                            </div>
                            <span class="text-[11px] font-semibold"
                                :class="savingDraft ? 'text-amber-700' : 'text-[#5F6368]'"
                                x-text="draftSyncHint()"></span>
                        </div>

                        <!-- Daftar Pilihan Ringkas (Scrollable di dalam panel) -->
                        <div class="px-3.5 py-3 overflow-y-auto flex-1 min-h-0 space-y-2">
                            <div x-show="selections.length === 0"
                                class="rounded-2xl bg-[#FAF8F4] border border-dashed border-[#DDD4C0] p-4 text-center text-xs text-[#5F6368] leading-relaxed">
                                Klik chip SIE pada daftar proker untuk menyusun urutan prioritas Anda.
                            </div>

                            <ol x-show="selections.length > 0" class="space-y-1.5">
                                <template x-for="(item, idx) in selections" :key="item.proker_id">
                                    <li class="rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] px-3 py-2 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-5 h-5 rounded-full bg-[#0B2538] text-white font-mono text-[10px] font-bold flex items-center justify-center shrink-0"
                                                    x-text="idx + 1"></span>
                                                <div class="min-w-0">
                                                    <div class="font-display text-xs font-extrabold text-[#0B2538] truncate" x-text="item.proker_name"></div>
                                                    <div class="text-[11px] text-[#5F6368] truncate" x-text="item.division_short_name"></div>
                                                </div>
                                            </div>

                                            <div x-show="config.can_edit" class="flex items-center gap-1 shrink-0">
                                                <button type="button" @click="moveUp(idx)" :disabled="idx === 0"
                                                    class="w-6 h-6 rounded-md bg-white border border-[#DDD4C0] text-[#0B2538] text-[11px] font-bold disabled:opacity-30 cursor-pointer hover:bg-[#FAF5EB] transition"
                                                    aria-label="Naikkan prioritas">&uarr;</button>
                                                <button type="button" @click="moveDown(idx)" :disabled="idx === selections.length - 1"
                                                    class="w-6 h-6 rounded-md bg-white border border-[#DDD4C0] text-[#0B2538] text-[11px] font-bold disabled:opacity-30 cursor-pointer hover:bg-[#FAF5EB] transition"
                                                    aria-label="Turunkan prioritas">&darr;</button>
                                                <button type="button" @click="removeSelection(idx)"
                                                    class="w-6 h-6 rounded-md bg-[#F9ECEA] text-[#8C2518] text-[11px] font-bold cursor-pointer hover:bg-red-100 transition"
                                                    aria-label="Hapus pilihan">✕</button>
                                            </div>
                                        </div>

                                        <label class="inline-flex items-center gap-1.5 text-[11px] text-[#102332] pl-7 select-none"
                                            :class="config.can_edit ? 'cursor-pointer' : 'opacity-70'">
                                            <input type="checkbox"
                                                x-model="item.wants_co"
                                                @change="onSelectionsChanged()"
                                                :disabled="!config.can_edit"
                                                class="w-3.5 h-3.5 rounded border-[#DDD4C0] text-[#8C2518] focus:ring-[#8C2518]">
                                            <span class="font-medium">Mau jadi CO</span>
                                        </label>
                                    </li>
                                </template>
                            </ol>
                        </div>

                        <!-- Footer Aksi (Sticky di bawah panel, selalu terlihat tanpa scroll) -->
                        <div x-show="config.can_edit" class="px-4 py-3 border-t border-[#F2ECE0] bg-[#FAF8F4] space-y-2 shrink-0">
                            <p x-show="validationError()" x-cloak
                                class="text-[11px] font-semibold text-amber-800 leading-snug"
                                x-text="validationError()"></p>
                            <button type="button"
                                @click="openConfirmModal()"
                                :disabled="busy || Boolean(validationError())"
                                class="w-full dash-btn-sm py-2.5 dash-btn-primary justify-center disabled:opacity-45 disabled:cursor-not-allowed">
                                <span x-text="status === 'submitted' ? 'Tinjau & Kirim Ulang' : 'Tinjau & Kirim Pilihan'"></span>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>

            <!-- Mobile Bottom Bar (< lg, tepat di atas Bottom Nav) -->
            <div class="lg:hidden fixed inset-x-0 bottom-[calc(66px+env(safe-area-inset-bottom))] z-30 px-3 pointer-events-none">
                <div class="pointer-events-auto rounded-2xl bg-[#0B2538] text-white px-3.5 py-2.5 shadow-xl flex items-center justify-between gap-2.5 max-w-md mx-auto">
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold leading-tight truncate">
                            Pilihan Saya (<span x-text="selections.length"></span>)
                        </div>
                        <div class="text-[11px] text-[#C7D4DF] truncate"
                            x-text="countedTotal() + '/' + config.min_prokers + '-' + config.max_prokers + ' proker' + (savingDraft ? ' - Menyimpan...' : '')"></div>
                    </div>
                    <button type="button" @click="mobileSheetOpen = true"
                        class="px-3.5 py-1.5 rounded-full bg-[#FAF5EB] text-[#0B2538] text-xs font-extrabold cursor-pointer shrink-0">
                        Atur &amp; Kirim
                    </button>
                </div>
            </div>

            <!-- Mobile Bottom Sheet "Pilihan Saya" -->
            <template x-teleport="body">
                <div x-show="mobileSheetOpen" x-cloak x-transition.opacity.duration.150ms
                    class="lg:hidden fixed inset-0 !m-0 z-[80] flex items-end bg-[#0B2538]/35"
                    @click.self="mobileSheetOpen = false"
                    role="dialog" aria-modal="true" aria-label="Pilihan Saya">
                    <div class="bg-white rounded-t-[28px] border-t border-[#DDD4C0] w-full max-h-[82vh] flex flex-col overflow-hidden">
                        <div class="flex justify-center pt-3 shrink-0"><span class="w-10 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                        <div class="px-5 pt-2.5 pb-3 border-b border-[#F2ECE0] flex items-center justify-between gap-2 shrink-0">
                            <div class="min-w-0">
                                <h2 class="font-display text-base font-extrabold text-[#0B2538]">Pilihan Saya</h2>
                                <p class="text-xs text-[#5F6368]" x-text="countedTotal() + ' dari ' + config.min_prokers + '-' + config.max_prokers + ' proker'"></p>
                            </div>
                            <button type="button" @click="mobileSheetOpen = false"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center shrink-0 cursor-pointer"
                                aria-label="Tutup panel pilihan">✕</button>
                        </div>

                        <div class="px-4 py-3 overflow-y-auto flex-1 min-h-0 space-y-2">
                            <div x-show="selections.length === 0" class="rounded-2xl bg-[#FAF8F4] border border-dashed border-[#DDD4C0] p-4 text-center text-xs text-[#5F6368]">
                                Belum ada pilihan. Tutup panel ini lalu pilih chip SIE pada daftar proker.
                            </div>
                            <ol x-show="selections.length > 0" class="space-y-1.5">
                                <template x-for="(item, idx) in selections" :key="item.proker_id">
                                    <li class="rounded-xl bg-[#FAF8F4] border border-[#EDE6D6] px-3 py-2 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-5 h-5 rounded-full bg-[#0B2538] text-white font-mono text-[10px] font-bold flex items-center justify-center shrink-0"
                                                    x-text="idx + 1"></span>
                                                <div class="min-w-0">
                                                    <div class="font-display text-xs font-extrabold text-[#0B2538] truncate" x-text="item.proker_name"></div>
                                                    <div class="text-[11px] text-[#5F6368] truncate" x-text="item.division_short_name"></div>
                                                </div>
                                            </div>
                                            <div x-show="config.can_edit" class="flex items-center gap-1 shrink-0">
                                                <button type="button" @click="moveUp(idx)" :disabled="idx === 0"
                                                    class="w-7 h-7 rounded-md bg-white border border-[#DDD4C0] text-[#0B2538] text-xs font-bold disabled:opacity-30">&uarr;</button>
                                                <button type="button" @click="moveDown(idx)" :disabled="idx === selections.length - 1"
                                                    class="w-7 h-7 rounded-md bg-white border border-[#DDD4C0] text-[#0B2538] text-xs font-bold disabled:opacity-30">&darr;</button>
                                                <button type="button" @click="removeSelection(idx)"
                                                    class="w-7 h-7 rounded-md bg-[#F9ECEA] text-[#8C2518] text-xs font-bold">✕</button>
                                            </div>
                                        </div>
                                        <label class="inline-flex items-center gap-1.5 text-xs text-[#102332] pl-7">
                                            <input type="checkbox" x-model="item.wants_co" @change="onSelectionsChanged()" :disabled="!config.can_edit"
                                                class="w-3.5 h-3.5 rounded border-[#DDD4C0] text-[#8C2518]">
                                            <span>Mau jadi CO</span>
                                        </label>
                                    </li>
                                </template>
                            </ol>
                        </div>

                        <div x-show="config.can_edit" class="px-4 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] border-t border-[#F2ECE0] bg-[#FAF8F4] space-y-2 shrink-0">
                            <p x-show="validationError()" x-cloak
                                class="text-xs font-semibold text-amber-800"
                                x-text="validationError()"></p>
                            <button type="button" @click="mobileSheetOpen = false; openConfirmModal()" :disabled="busy || Boolean(validationError())"
                                class="w-full dash-btn-sm py-2.5 dash-btn-primary justify-center disabled:opacity-45">
                                <span x-text="status === 'submitted' ? 'Tinjau & Kirim Ulang' : 'Tinjau & Kirim Pilihan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Modal Detail Proker -->
            <template x-teleport="body">
                <div x-show="detailProker" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[85] flex items-end sm:items-center justify-center bg-[#0B2538]/25 sm:p-4"
                    @click.self="detailProker = null"
                    role="dialog" aria-modal="true" aria-label="Detail Program Kerja">
                    <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden">
                        <div class="px-5 sm:px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-display text-lg font-extrabold text-[#0B2538]" x-text="detailProker?.name"></h3>
                                <p x-show="detailProker?.disabled_reason" class="text-xs text-[#8C2518] font-medium mt-1" x-text="detailProker?.disabled_reason"></p>
                            </div>
                            <button type="button" @click="detailProker = null"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center shrink-0 cursor-pointer"
                                aria-label="Tutup detail proker">✕</button>
                        </div>

                        <div class="px-5 sm:px-6 py-4 overflow-y-auto space-y-4 text-xs sm:text-sm text-[#5F6368]">
                            <div>
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#0B2538] mb-1">Gambaran Kegiatan</div>
                                <p class="leading-relaxed" x-text="detailProker?.description || 'Belum ada deskripsi singkat untuk program kerja ini.'"></p>
                            </div>

                            <div x-show="detailProker?.bph?.length > 0">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#0B2538] mb-1.5">BPH Proker</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="(b, bIdx) in (detailProker?.bph || [])" :key="bIdx">
                                        <span class="px-2.5 py-1 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-xs font-semibold text-[#0B2538]"
                                            x-text="b.role + ': ' + b.name"></span>
                                    </template>
                                </div>
                            </div>

                            <div x-show="detailProker?.divisions?.length > 0" class="space-y-2">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#0B2538]">Daftar SIE &amp; Tupoksi</div>
                                <div class="divide-y divide-[#F2ECE0] rounded-2xl border border-[#EDE6D6] overflow-hidden">
                                    <template x-for="d in (detailProker?.divisions || [])" :key="d.id">
                                        <div class="p-3 bg-[#FAF8F4] space-y-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-[#0B2538]" x-text="d.name"></span>
                                                <span class="font-mono text-[11px] text-[#5F6368]" x-text="'Kuota ' + d.quota"></span>
                                            </div>
                                            <p class="text-xs text-[#5F6368] leading-relaxed whitespace-pre-line"
                                                x-text="d.jobdesk || 'Tupoksi standar divisi kepanitiaan.'"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 sm:px-6 py-3.5 border-t border-[#F2ECE0] bg-[#FAF8F4] flex justify-end">
                            <button type="button" @click="detailProker = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Tutup</button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- 4. Modal Ringkasan Sebelum Kirim -->
            <template x-teleport="body">
                <div x-show="confirmModalOpen" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 !m-0 z-[90] flex items-end sm:items-center justify-center bg-[#0B2538]/35 sm:p-4"
                    @click.self="confirmModalOpen = false"
                    role="dialog" aria-modal="true" aria-label="Ringkasan Pilihan Plotting">
                    <div class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0] shadow-2xl w-full max-w-md overflow-hidden">
                        <div class="px-6 pt-5 pb-4 border-b border-[#F2ECE0] flex items-center justify-between">
                            <h3 class="font-display text-lg font-extrabold text-[#0B2538]">Ringkasan Pilihan Anda</h3>
                            <button type="button" @click="confirmModalOpen = false"
                                class="w-8 h-8 rounded-full bg-[#F2ECE0] text-[#0B2538] font-bold flex items-center justify-center cursor-pointer"
                                aria-label="Tutup ringkasan">✕</button>
                        </div>

                        <div class="px-6 py-4 space-y-4">
                            <p class="text-xs text-[#5F6368] leading-relaxed">
                                Pastikan urutan prioritas sudah sesuai. Anda tetap bisa mengubah dan mengirim ulang pilihan selama jadwal belum ditutup.
                            </p>

                            <ol class="divide-y divide-[#F2ECE0] rounded-2xl border border-[#EDE6D6] overflow-hidden">
                                <template x-for="(item, idx) in selections" :key="item.proker_id">
                                    <li class="px-4 py-3 flex items-center justify-between gap-2 bg-[#FAF8F4]">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-6 h-6 rounded-full bg-[#0B2538] text-white font-mono text-[11px] font-bold flex items-center justify-center shrink-0"
                                                x-text="idx + 1"></span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-xs text-[#0B2538] truncate" x-text="item.proker_name"></div>
                                                <div class="text-[11px] text-[#5F6368]" x-text="item.division_name"></div>
                                            </div>
                                        </div>
                                        <span x-show="item.wants_co"
                                            class="px-2 py-0.5 rounded-full bg-[#F9ECEA] text-[#8C2518] text-[10px] font-extrabold shrink-0">
                                            Minat CO
                                        </span>
                                    </li>
                                </template>
                            </ol>
                        </div>

                        <div class="px-6 py-4 border-t border-[#F2ECE0] bg-[#FAF8F4] flex items-center justify-end gap-2">
                            <button type="button" @click="confirmModalOpen = false" class="dash-btn-sm dash-btn-outline cursor-pointer">
                                Periksa Lagi
                            </button>
                            <button type="button" @click="submitSelections()" :disabled="busy"
                                class="dash-btn-sm dash-btn-primary cursor-pointer disabled:opacity-50">
                                <span x-text="busy ? 'Mengirim...' : 'Kirim Pilihan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        @push('scripts')
            <script>
                function voterPlottingApp(prokers, initialSelections, config) {
                    return {
                        prokers,
                        selections: initialSelections,
                        config,
                        status: config.submission_status,
                        hasSavedDraft: Boolean(config.has_initial_draft),
                        savingDraft: false,
                        draftTimer: null,
                        detailProker: null,
                        confirmModalOpen: false,
                        mobileSheetOpen: false,
                        busy: false,
                        feedback: { type: 'success', message: '' },

                        init() {
                            if (!this.config.can_edit || !this.config.storage_key) return;
                            // Restore local backup ONLY if server has no selections yet (e.g. refreshed mid-autosave)
                            if (this.selections.length === 0) {
                                try {
                                    const raw = window.localStorage.getItem(this.config.storage_key);
                                    if (raw) {
                                        const parsed = JSON.parse(raw);
                                        if (Array.isArray(parsed) && parsed.length > 0) {
                                            this.selections = parsed;
                                            this.scheduleAutoDraft();
                                        }
                                    }
                                } catch {}
                            }
                        },

                        openQuotaProkers() {
                            return this.prokers.filter((p) => Array.isArray(p.divisions) && p.divisions.length > 0);
                        },

                        noQuotaProkers() {
                            return this.prokers.filter((p) => !Array.isArray(p.divisions) || p.divisions.length === 0);
                        },

                        unifiedStatusLabel() {
                            if (this.status === 'finalized') return 'Sudah ditetapkan';
                            if (this.savingDraft) return 'Menyimpan draft...';
                            if (this.status === 'submitted') return 'Terkirim, menunggu BPH Umum';
                            if (this.hasSavedDraft && this.selections.length > 0) return 'Draft tersimpan (belum dikirim)';
                            return 'Belum dikirim';
                        },

                        draftSyncHint() {
                            if (!this.config.can_edit) return '';
                            if (this.savingDraft) return 'Menyimpan...';
                            if (this.status === 'submitted') return 'Terkirim';
                            if (this.hasSavedDraft && this.selections.length > 0) return 'Draft tersimpan';
                            return '';
                        },

                        statusBadgeClass() {
                            if (this.status === 'finalized') return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                            if (this.savingDraft) return 'bg-amber-50 text-amber-800 border border-amber-200';
                            if (this.status === 'submitted') return 'bg-[#E6DEC8] text-[#0B2538] border border-[#DDD4C0]';
                            if (this.hasSavedDraft && this.selections.length > 0) return 'bg-[#FAF5EB] text-[#0B2538] border border-[#DDD4C0]';
                            return 'bg-[#F9ECEA] text-[#8C2518] border border-[#8C2518]/20';
                        },

                        selectedForProker(prokerId) {
                            return this.selections.find((s) => s.proker_id === prokerId) || null;
                        },

                        priorityOfProker(prokerId) {
                            const idx = this.selections.findIndex((s) => s.proker_id === prokerId);
                            return idx >= 0 ? idx + 1 : null;
                        },

                        isSelected(prokerId, divisionId) {
                            const found = this.selectedForProker(prokerId);
                            return Boolean(found && found.proker_division_id === divisionId);
                        },

                        countedTotal() {
                            const selectedCounted = this.selections.filter((s) => s.counts_toward_limit).length;
                            return (this.config.official_counted || 0) + selectedCounted;
                        },

                        divisionCount(divisionId, excludeProkerId = null) {
                            const base = Number((this.config.official_division_counts || {})[divisionId] || 0);
                            const added = this.selections.filter(
                                (s) => s.counts_toward_limit && s.proker_division_id === divisionId && s.proker_id !== excludeProkerId
                            ).length;
                            return base + added;
                        },

                        divisionBlockReason(proker, div) {
                            if (!this.config.can_edit || !proker.selectable) {
                                return proker.disabled_reason || 'Pilihan tidak dapat diubah saat ini.';
                            }
                            if (this.isSelected(proker.id, div.id)) {
                                return null;
                            }
                            const existingInProker = this.selectedForProker(proker.id);
                            if (proker.counts_toward_limit && !existingInProker && this.countedTotal() >= this.config.max_prokers) {
                                return `Batas maksimal ${this.config.max_prokers} proker sudah tercapai.`;
                            }
                            if (proker.counts_toward_limit && this.divisionCount(div.id, proker.id) >= this.config.max_same_division) {
                                return `Batas maksimal ${this.config.max_same_division} SIE ${div.short_name} sudah tercapai.`;
                            }
                            return null;
                        },

                        isDivisionClickable(proker, div) {
                            return this.divisionBlockReason(proker, div) === null;
                        },

                        prokerLimitReason(proker) {
                            if (proker.counts_toward_limit && this.countedTotal() >= this.config.max_prokers) {
                                return `Anda sudah memilih maksimal ${this.config.max_prokers} proker. Hapus salah satu pilihan untuk mengganti.`;
                            }
                            return '';
                        },

                        persistLocalBackup() {
                            if (!this.config.storage_key) return;
                            try {
                                if (this.selections.length > 0) {
                                    window.localStorage.setItem(this.config.storage_key, JSON.stringify(this.selections));
                                } else {
                                    window.localStorage.removeItem(this.config.storage_key);
                                }
                            } catch {}
                        },

                        onSelectionsChanged() {
                            this.status = 'draft';
                            this.feedback = { type: 'success', message: '' };
                            this.persistLocalBackup();
                            this.scheduleAutoDraft();
                        },

                        scheduleAutoDraft() {
                            if (!this.config.can_edit) return;
                            if (this.draftTimer) {
                                window.clearTimeout(this.draftTimer);
                            }
                            this.savingDraft = true;
                            this.draftTimer = window.setTimeout(() => {
                                this.saveDraftSilently();
                            }, 350);
                        },

                        toggleSelection(proker, div) {
                            if (!this.isDivisionClickable(proker, div)) return;

                            const existingIdx = this.selections.findIndex((s) => s.proker_id === proker.id);
                            if (existingIdx >= 0) {
                                if (this.selections[existingIdx].proker_division_id === div.id) {
                                    this.selections.splice(existingIdx, 1);
                                } else {
                                    this.selections[existingIdx].proker_division_id = div.id;
                                    this.selections[existingIdx].division_name = div.name;
                                    this.selections[existingIdx].division_short_name = div.short_name;
                                }
                            } else {
                                this.selections.push({
                                    proker_id: proker.id,
                                    proker_name: proker.name,
                                    proker_division_id: div.id,
                                    division_name: div.name,
                                    division_short_name: div.short_name,
                                    counts_toward_limit: proker.counts_toward_limit,
                                    wants_co: false,
                                });
                            }
                            this.onSelectionsChanged();
                        },

                        moveUp(idx) {
                            if (idx <= 0) return;
                            const [item] = this.selections.splice(idx, 1);
                            this.selections.splice(idx - 1, 0, item);
                            this.onSelectionsChanged();
                        },

                        moveDown(idx) {
                            if (idx >= this.selections.length - 1) return;
                            const [item] = this.selections.splice(idx, 1);
                            this.selections.splice(idx + 1, 0, item);
                            this.onSelectionsChanged();
                        },

                        removeSelection(idx) {
                            this.selections.splice(idx, 1);
                            this.onSelectionsChanged();
                        },

                        validationError() {
                            const total = this.countedTotal();
                            if (total < this.config.min_prokers) {
                                return `Pilih minimal ${this.config.min_prokers} proker sebelum mengirim (saat ini ${total}).`;
                            }
                            if (total > this.config.max_prokers) {
                                return `Pilihan melebihi batas maksimal ${this.config.max_prokers} proker.`;
                            }
                            return '';
                        },

                        openConfirmModal() {
                            if (this.validationError()) return;
                            this.confirmModalOpen = true;
                        },

                        async saveDraftSilently() {
                            try {
                                const response = await fetch(this.config.draft_url, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                    },
                                    body: JSON.stringify({
                                        selections: this.selections.map((s) => ({
                                            proker_id: s.proker_id,
                                            proker_division_id: s.proker_division_id,
                                            wants_co: Boolean(s.wants_co),
                                        })),
                                    }),
                                });
                                if (response.ok) {
                                    this.hasSavedDraft = this.selections.length > 0;
                                    this.status = 'draft';
                                    if (this.config.storage_key) {
                                        window.localStorage.removeItem(this.config.storage_key);
                                    }
                                }
                            } catch {
                                // Keep localStorage backup if offline
                            } finally {
                                this.savingDraft = false;
                            }
                        },

                        async submitSelections() {
                            if (this.draftTimer) {
                                window.clearTimeout(this.draftTimer);
                                this.draftTimer = null;
                            }
                            this.busy = true;
                            this.savingDraft = false;
                            this.feedback = { type: 'success', message: '' };
                            try {
                                const response = await fetch(this.config.submit_url, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                    },
                                    body: JSON.stringify({
                                        selections: this.selections.map((s) => ({
                                            proker_id: s.proker_id,
                                            proker_division_id: s.proker_division_id,
                                            wants_co: Boolean(s.wants_co),
                                        })),
                                    }),
                                });
                                const data = await response.json();
                                if (!response.ok) {
                                    this.feedback = { type: 'error', message: data.message || 'Gagal mengirim pilihan.' };
                                    return;
                                }
                                this.status = 'submitted';
                                this.hasSavedDraft = false;
                                if (this.config.storage_key) {
                                    window.localStorage.removeItem(this.config.storage_key);
                                }
                                this.feedback = { type: 'success', message: data.message };
                                this.confirmModalOpen = false;
                            } catch {
                                this.feedback = { type: 'error', message: 'Terjadi gangguan koneksi. Silakan coba lagi.' };
                            } finally {
                                this.busy = false;
                            }
                        },
                    };
                }
            </script>
        @endpush
    @endif
</x-dashboard.layout>
