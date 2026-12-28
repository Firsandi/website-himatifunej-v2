<x-frontpage.layout title="Pemilu Himatif" page-class="pemilu">
    @php
        $status = request()->query('status');
    @endphp

    <div class="pemilu-info-bg min-h-screen w-full flex items-center justify-center py-12 px-4">
        <div class="pemilu-info-card bg-white rounded-3xl shadow-2xl p-8 md:p-14 max-w-4xl w-full mx-auto opacity-0 translate-y-8 transition-all duration-1000 ease-out"
            data-animate>
            <div class="text-center flex flex-col items-center">
                @if ($status === 'campaign')
                    <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-6">Periode Voting Belum Dimulai</h2>
                    @if ($election?->voting_start_at)
                        <div class="inline-block rounded-full bg-[#013049]/10 text-[#013049] px-5 py-2 text-sm font-bold mb-4">
                            Voting dibuka: {{ $election->voting_start_at->copy()->locale('id')->translatedFormat('l, d F Y, \p\u\k\u\l H.i') }} WIB
                        </div>
                    @endif
                    <img loading="lazy" decoding="async" src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-8 rounded-2xl shadow-lg" />
                    <p class="text-lg md:text-xl text-[#013049]">
                        Silahkan klik
                        <a href="{{ route('frontpage.pemilu') }}"
                            class="bg-[#910E19] px-5 py-2 rounded-full text-white font-semibold hover:bg-[#013049] transition">
                            Link
                        </a>
                        berikut untuk melihat visi &amp; misi kandidat Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @elseif ($status === 'ended')
                    @if ($announcementState === 'waiting' && $announcementStart)
                        <span class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider mb-4">
                            Pemilu HIMATIF {{ $tahun }}
                        </span>
                        <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-4">Voting Telah Berakhir</h2>
                        <p class="text-base md:text-lg text-slate-600 max-w-xl mb-6">
                            Terima kasih atas partisipasi mahasiswa Teknologi Informasi. Penghitungan suara sedang diproses — pengumuman pemenang akan ditampilkan secara otomatis pada:
                        </p>
                        <div class="w-full max-w-md rounded-2xl bg-[#013049] text-[#FEF9F1] p-6 shadow-lg mb-8"
                            x-data="{
                                target: {{ $announcementStart->timestamp * 1000 }},
                                display: '--:--:--',
                                tick() {
                                    const diff = this.target - Date.now();
                                    if (diff <= 0) {
                                        this.display = '00:00:00';
                                        window.location.reload();
                                        return;
                                    }
                                    const h = Math.floor(diff / 3600000);
                                    const m = Math.floor((diff % 3600000) / 60000);
                                    const s = Math.floor((diff % 60000) / 1000);
                                    this.display = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                                }
                            }"
                            x-init="tick(); setInterval(() => tick(), 1000)">
                            <div class="text-xs uppercase tracking-widest text-[#FEF9F1]/75 font-bold">Pengumuman Pemenang Dalam</div>
                            <div class="text-4xl font-extrabold font-mono mt-2 tracking-wider" x-text="display"></div>
                            <div class="text-xs text-[#FEF9F1]/80 mt-2">
                                {{ $announcementStart->copy()->locale('id')->translatedFormat('l, d F Y, \p\u\k\u\l H.i') }} WIB
                            </div>
                        </div>
                    @elseif ($announcementState === 'active')
                        <span class="inline-block px-5 py-1.5 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-widest mb-4">
                            Pengumuman Resmi Pemilu HIMATIF {{ $tahun }}
                        </span>

                        @if ($winner)
                            <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-3">
                                Selamat Kepada Ketua Umum Terpilih!
                            </h2>
                            @if ($election?->theme)
                                <p class="text-sm md:text-base text-slate-500 mb-8 max-w-2xl">&ldquo;{{ $election->theme }}&rdquo;</p>
                            @endif

                            <div class="w-full max-w-lg rounded-3xl bg-[#013049] text-[#FEF9F1] p-8 shadow-xl relative overflow-hidden mb-8">
                                <div class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider mb-5">
                                    Paslon Nomor Urut {{ $winner->nomor_urut }}
                                </div>
                                <div class="w-44 h-44 sm:w-52 sm:h-52 mx-auto rounded-full overflow-hidden border-4 border-[#FEF9F1] shadow-2xl mb-5">
                                    <img loading="lazy" decoding="async" src="{{ $winner->photo ? asset('storage/' . $winner->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                        alt="{{ $winner->nama }}" class="w-full h-full object-cover object-top">
                                </div>
                                <h3 class="text-2xl sm:text-3xl font-extrabold text-white">{{ $winner->nama }}</h3>
                                <p class="text-sm text-[#FEF9F1]/80 mt-2">
                                    Ketua Umum Terpilih HIMATIF UNEJ Periode {{ $tahun }}
                                </p>
                            </div>

                            @if ($election?->show_results_publicly && $candidates->isNotEmpty())
                                <div class="w-full max-w-xl text-left bg-[#FEF9F1] rounded-2xl border border-slate-200 p-6 mb-6 space-y-4">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-sm font-extrabold uppercase tracking-wider text-[#013049]">Rekapitulasi Perolehan Suara</h4>
                                        <span class="text-xs font-bold text-slate-500">Total {{ $totalBallots }} suara</span>
                                    </div>
                                    @foreach ($candidates as $candidate)
                                        @php
                                            $pct = $totalBallots > 0 ? round(($candidate->ballots_count / $totalBallots) * 100, 1) : 0;
                                        @endphp
                                        <div>
                                            <div class="flex items-center justify-between text-sm mb-1">
                                                <span class="font-bold text-[#013049]">Paslon {{ $candidate->nomor_urut }} — {{ $candidate->nama }}</span>
                                                <span class="font-extrabold text-[#910E19]">{{ $candidate->ballots_count }} suara ({{ $pct }}%)</span>
                                            </div>
                                            <div class="w-full h-3 bg-white rounded-full overflow-hidden border border-slate-200">
                                                <div class="h-full bg-[#910E19] rounded-full" style="width: {{ $pct }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <p class="text-sm text-slate-600 max-w-xl">
                                Terima kasih kepada seluruh mahasiswa Teknologi Informasi UNEJ yang telah berpartisipasi dalam Pemilu HIMATIF {{ $tahun }}.
                            </p>
                        @else
                            <h2 class="font-extrabold text-2xl sm:text-3xl md:text-5xl text-[#013049] mb-4 sm:mb-6">Periode Pemilu Telah Berakhir</h2>
                            <img loading="lazy" decoding="async" src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                                class="w-2/3 max-w-lg my-6 sm:my-8 rounded-2xl shadow-lg" />
                            <p class="text-sm sm:text-base md:text-xl text-[#013049]">
                                Hasil akhir Pemilu HIMATIF {{ $tahun }} sedang dalam proses penetapan resmi oleh panitia.
                            </p>
                        @endif
                    @else
                        <h2 class="font-extrabold text-2xl sm:text-3xl md:text-5xl text-[#013049] mb-6 sm:mb-10">Periode Pemilu Telah Berakhir</h2>
                        <img loading="lazy" decoding="async" src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                            class="w-2/3 max-w-lg my-6 sm:my-10 rounded-2xl shadow-lg" />
                        <p class="text-sm sm:text-base md:text-xl text-[#013049]">
                            Terima kasih sudah mengikuti kegiatan Pemilu HIMATIF {{ $tahun }}.
                        </p>
                    @endif
                @elseif ($status === 'notstarted')
                    <h2 class="font-extrabold text-2xl sm:text-3xl md:text-5xl text-[#013049] mb-4 sm:mb-6">Periode Pemilu Belum Dimulai</h2>
                    @if ($election?->campaign_start_at)
                        <div class="inline-block rounded-full bg-[#013049]/10 text-[#013049] px-4 py-1.5 sm:px-5 sm:py-2 text-xs sm:text-sm font-bold mb-4">
                            Kampanye dimulai: {{ $election->campaign_start_at->copy()->locale('id')->translatedFormat('l, d F Y, \p\u\k\u\l H.i') }} WIB
                        </div>
                    @endif
                    <img loading="lazy" decoding="async" src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-6 sm:my-8 rounded-2xl shadow-lg" />
                    <p class="text-sm sm:text-base md:text-xl text-[#013049]">
                        Silahkan menunggu informasi lebih lanjut terkait PEMILU HIMATIF {{ $tahun }}.
                    </p>
                @elseif ($status === 'success')
                    <h2 class="font-extrabold text-2xl sm:text-3xl md:text-5xl text-[#013049] mb-6 sm:mb-10">Suara Berhasil Disimpan ✔</h2>
                    <img loading="lazy" decoding="async" src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-6 sm:my-10 rounded-2xl shadow-lg" />
                    <p class="text-sm sm:text-base md:text-xl text-[#013049]">
                        Terima kasih sudah mengikuti kegiatan Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @else
                    <h2 class="font-extrabold text-2xl sm:text-3xl md:text-5xl text-[#013049] mb-6 sm:mb-10">Pemilu HIMATIF {{ $tahun }}</h2>
                    <img loading="lazy" decoding="async" src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-6 sm:my-10 rounded-2xl shadow-lg" />
                    <p class="text-sm sm:text-base md:text-xl text-[#013049]">
                        Silahkan nantikan informasi lebih lanjut terkait Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @endif
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .pemilu-info-bg { background: #FEF9F1 !important; }
            .pemilu-info-card { box-shadow: 0 12px 48px rgba(1, 48, 73, 0.16); }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('[data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                }, 200);
            });
        </script>
    @endpush
</x-frontpage.layout>
