@php
    $announcementStart = $election->effectiveAnnouncementStart();
    $announcementEnd = $election->effectiveAnnouncementEnd();
@endphp

<x-dashboard.layout :title="'Pemilu '.$election->year" :header="'Pemilu HIMATIF '.$election->year">
    <div class="space-y-7">
        <x-dashboard.election-tabs :election="$election" active="overview" />

        <!-- Stat Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4 min-h-[156px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Total Pemilih (DPT)</div>
                <div class="text-4xl font-extrabold tracking-tight text-[#0B2538] leading-none">{{ $voterStats['total'] }}</div>
                <div class="text-xs text-[#5F6368]">Mahasiswa TI Aktif</div>
            </div>

            <div class="rounded-[28px] bg-[#0B2538] text-white p-6 shadow-[0_18px_40px_-22px_rgba(11,32,56,0.55)] flex flex-col justify-between gap-4 min-h-[156px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#AEBBCB]">Partisipasi</div>
                <div class="flex items-baseline gap-2 leading-none">
                    <span class="text-4xl font-extrabold tracking-tight">{{ $voterStats['voted'] }}</span>
                    <span class="text-lg font-semibold text-[#AEBBCB]">({{ $participationPct }}%)</span>
                </div>
                <div class="text-xs text-[#AEBBCB]">Total suara masuk</div>
            </div>

            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4 min-h-[156px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Mode Online / TPS</div>
                <div class="flex items-baseline gap-1.5 leading-none">
                    <span class="text-4xl font-extrabold tracking-tight text-[#0B2538]">{{ $voterStats['online'] }}</span>
                    <span class="text-2xl font-medium text-[#8A95A5]">/ {{ $voterStats['offline'] }}</span>
                </div>
                <div class="text-xs text-[#5F6368]">Terdaftar Online vs TPS</div>
            </div>

            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4 min-h-[156px]">
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Suara Online / Kiosk</div>
                <div class="flex items-baseline gap-1.5 leading-none">
                    <span class="text-4xl font-extrabold tracking-tight text-[#0B2538]">{{ $voterStats['voted_online'] }}</span>
                    <span class="text-2xl font-medium text-[#8A95A5]">/ {{ $voterStats['voted_kiosk'] }}</span>
                </div>
                <div class="text-xs text-[#5F6368]">Kanal pemungutan suara</div>
            </div>
        </section>

        <!-- Jadwal & Info Ringkas -->
        <div class="bg-white rounded-[28px] p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)]">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 divide-y md:divide-y-0 md:divide-x divide-[#F2ECE0]">
                <div class="pt-2 md:pt-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Kampanye</div>
                    <div class="text-sm font-bold text-[#0B2538] mt-1">
                        {{ $election->campaign_start_at?->format('d M Y, H:i') ?? '-' }} WIB
                    </div>
                </div>
                <div class="pt-3 md:pt-0 md:pl-5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Jadwal Voting</div>
                    <div class="text-sm font-bold text-[#0B2538] mt-1">
                        {{ $election->voting_start_at?->format('d M H:i') ?? '-' }}
                        <span class="text-slate-400 font-normal">&ndash;</span>
                        {{ $election->voting_end_at?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
                <div class="pt-3 md:pt-0 md:pl-5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Pengumuman</div>
                    <div class="text-sm font-bold text-[#0B2538] mt-1">
                        {{ $announcementStart?->format('d M H:i') ?? '-' }}
                        <span class="text-slate-400 font-normal">&ndash;</span>
                        {{ $announcementEnd?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
                <div class="pt-3 md:pt-0 md:pl-5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Token Otomatis &amp; PIN</div>
                    <div class="text-xs font-semibold text-[#5F6368] mt-1">
                        @if (! $election->auto_send_online_tokens)
                            Manual
                        @elseif ($election->auto_tokens_dispatched_at)
                            Terkirim {{ $election->auto_tokens_dispatched_at->format('d M H:i') }}
                        @else
                            Terjadwal H-1 Jam
                        @endif
                        &bull; PIN <span class="font-mono font-bold text-[#0B2538]">{{ $election->kiosk_pin ?? '1234' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rekapitulasi Perolehan Suara -->
        <div class="bg-white rounded-[32px] p-7 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-5 border-b border-[#F2ECE0]">
                <div>
                    <h3 class="text-base font-extrabold text-[#0B2538]">Rekapitulasi Perolehan Suara</h3>
                    <p class="text-xs text-[#5F6368] mt-0.5">
                        @if ($canViewResults)
                            Publikasi: {{ $election->show_results_publicly ? 'Pemenang + Rincian Suara' : 'Hanya Foto & Nama Pemenang' }}
                        @else
                            Akses terbatas untuk menjaga kerahasiaan pilihan peserta
                        @endif
                    </p>
                </div>
                @if ($canViewResults)
                    <span class="px-3 py-1 rounded-full bg-slate-100 text-[#102332] text-xs font-bold">
                        {{ $totalBallots }} Total Suara Masuk
                    </span>
                @endif
            </div>

            @if (! $canViewResults)
                <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-4 text-xs text-[#102332] space-y-1">
                    <div class="font-bold text-sm text-[#0B2538]">Kerahasiaan Hasil Suara</div>
                    <p class="leading-relaxed text-[#5F6368]">
                        Anda masuk dengan akses operasional panitia (CO Divisi Pemilu). Untuk menjaga kerahasiaan hasil pemilihan, rincian perolehan suara per kandidat hanya dapat dilihat oleh <strong>Admin</strong>, <strong>BPH Umum</strong>, dan <strong>BPH Proker Pemilu</strong>. Anda tetap dapat mengatur kandidat, jadwal, DPT/token, serta operasional TPS &amp; Kiosk.
                    </p>
                </div>
            @elseif ($phase === 'voting')
                <div class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-4 text-xs text-amber-900 space-y-1">
                    <div class="font-bold text-sm">Kerahasiaan Suara Dijaga Selama Voting Berlangsung</div>
                    <p class="leading-relaxed text-amber-800">
                        Untuk mencegah panitia atau operator TPS menebak pilihan pemilih dari kenaikan angka <em>live vote</em>, rincian suara per kandidat otomatis disembunyikan hingga masa voting berakhir pada
                        <strong>{{ $election->voting_end_at?->format('d M Y H:i') ?? '-' }} WIB</strong>.
                    </p>
                </div>
            @elseif ($candidates->isEmpty())
                <div class="py-6 text-center space-y-3">
                    <p class="text-sm text-[#5F6368]">Belum ada kandidat terdaftar pada periode ini.</p>
                    <a href="{{ route('dashboard.admin.elections.candidates.index', $election) }}"
                        class="inline-flex px-4 py-2 rounded-xl bg-[#8C2518] text-white text-xs font-bold">
                        Tambah Kandidat
                    </a>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($candidates as $candidate)
                        @php
                            $pct = $totalBallots > 0 ? round(($candidate->ballots_count / $totalBallots) * 100, 1) : 0;
                        @endphp
                        <div class="flex items-center gap-4">
                            <img src="{{ $candidate->photo ? asset('storage/'.$candidate->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                alt="{{ $candidate->nama }}"
                                class="w-11 h-11 rounded-full object-cover object-top border border-[#DDD4C0]/70 shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2 text-sm mb-1.5">
                                    <span class="font-bold text-[#0B2538] truncate">
                                        <span class="text-[#8C2518]">#{{ $candidate->nomor_urut }}</span> &mdash; {{ $candidate->nama }}
                                    </span>
                                    <span class="font-extrabold text-[#8C2518] shrink-0">
                                        {{ $candidate->ballots_count }} suara <span class="text-slate-400 font-semibold">({{ $pct }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-[#8C2518] rounded-full transition-all" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-dashboard.layout>
