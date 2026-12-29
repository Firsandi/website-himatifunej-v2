<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bilik Suara - Pemilu HIMATIF {{ $election?->year ?? date('Y') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/frontpage.css', 'resources/js/frontpage.js'])
    <style>
        html, body {
            height: 100%;
            margin: 0;
            background: #013049;
            color: #FEF9F1;
            font-family: "Nunito", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            user-select: none;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="antialiased overflow-x-hidden">
    <div class="min-h-screen flex flex-col justify-between p-5 sm:p-8 relative"
        x-data="pemiluKiosk({
            kiosks: {{ \Illuminate\Support\Js::from($kiosks->map(fn ($k) => [
                'id' => $k->id,
                'name' => $k->name,
                'code' => $k->code,
                'pairing_pin' => $k->pairing_pin,
                'standalone_url' => $k->standaloneUrl(),
            ])->values()) }},
            selectedKioskId: {{ $selectedKioskId ? $selectedKioskId : 'null' }},
            standaloneMode: {{ ($standaloneMode ?? false) ? 'true' : 'false' }},
            standaloneBaseUrl: {{ \Illuminate\Support\Js::from(! empty($standaloneToken) ? url('/pemilu/bilik/' . $standaloneToken) : null) }},
            baseKioskUrl: '{{ url('/dashboard/admin/elections-kiosk') }}',
            tpsUrl: '{{ $election ? route('dashboard.admin.elections.tps.index', $election) : route('dashboard.admin.elections.index') }}',
            csrfToken: '{{ csrf_token() }}',
            initialPhase: '{{ $phase }}'
        })"
        x-init="init()"
        @click.once="if (screen !== 'setup' && phase === 'voting' && !isFullscreen) enterFullscreen()">

        <!-- Minimalist Clean Header (Mengikuti identitas Frontpage HIMATIF) -->
        <header class="flex items-center justify-between gap-4 max-w-6xl w-full mx-auto">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-full bg-[#FEF9F1] p-1.5 flex items-center justify-center shrink-0 shadow-md">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                </span>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-black text-base sm:text-xl tracking-wide text-[#FEF9F1]">
                        PEMILU HIMATIF {{ $election?->year ?? date('Y') }}
                    </span>
                    <span x-show="activeKiosk" x-cloak
                        class="px-3.5 py-1 rounded-full bg-[#FEF9F1] text-[#013049] text-xs font-extrabold uppercase tracking-wider shadow-xs"
                        x-text="activeKiosk?.name"></span>
                </div>
            </div>

            <!-- Subtle Panitia Controls -->
            <div class="flex items-center gap-2" x-show="screen !== 'setup'" x-cloak>
                <span x-show="!connected" x-cloak
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/20 border border-red-400/40 text-red-200 text-xs font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-400 animate-pulse"></span>
                    Menghubungkan ulang...
                </span>

                <button type="button" @click="openPinModal()" title="Keluar Kiosk (PIN Panitia)"
                    aria-label="Keluar Kiosk (PIN Panitia)"
                    class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#910E19] text-white/70 hover:text-white flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </button>
            </div>
        </header>

        <!-- Main Viewport -->
        <main class="flex-1 flex items-center justify-center py-6">
            @if (! $election)
                <div class="max-w-lg w-full bg-[#FEF9F1] text-[#013049] rounded-3xl p-9 text-center shadow-2xl space-y-4">
                    <h2 class="text-2xl font-black">Belum Ada Periode Pemilu</h2>
                    <p class="text-sm text-slate-600">Buat dan aktifkan periode Pemilu terlebih dahulu di Dashboard.</p>
                    <a href="{{ route('dashboard.admin.elections.index') }}"
                        class="inline-flex items-center justify-center px-6 py-3 rounded-full bg-[#013049] hover:bg-[#02314A] text-white text-sm font-bold transition">
                        Kembali ke Dashboard
                    </a>
                </div>
            @elseif ($phase === 'ended')
                <div class="max-w-lg w-full bg-[#FEF9F1] text-[#013049] rounded-3xl p-10 text-center shadow-2xl space-y-5">
                    <div class="w-20 h-20 mx-auto rounded-full bg-[#910E19]/10 text-[#910E19] flex items-center justify-center">
                        <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <span class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider">
                        Pemilu {{ $election->year }} Ditutup
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black text-[#013049]">Masa Pemungutan Suara Telah Berakhir</h1>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Bilik suara offline otomatis dikunci karena jadwal pemungutan suara berakhir pada
                        <strong>{{ $election->voting_end_at?->format('d M Y H:i') }} WIB</strong>.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('dashboard.admin.elections.tps.index', $election) }}"
                            class="inline-flex items-center justify-center px-6 py-3 rounded-full bg-[#013049] hover:bg-[#02314A] text-white text-sm font-bold transition">
                            Kembali ke Operator TPS
                        </a>
                    </div>
                </div>
            @else
                <!-- SCREEN 0: SETUP BILIK (Untuk Panitia) -->
                <div x-show="screen === 'setup'" class="max-w-2xl w-full bg-[#FEF9F1] text-[#013049] rounded-3xl p-8 sm:p-10 shadow-2xl space-y-6">
                    <div class="text-center space-y-2.5">
                        <span class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider">
                            Setup Laptop Bilik Suara
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-black text-[#013049]">
                            Pilih Identitas Bilik untuk Laptop Ini
                        </h1>
                        <p class="text-sm text-slate-600 max-w-lg mx-auto leading-relaxed">
                            Layar akan otomatis masuk mode <strong>Layar Penuh (Fullscreen)</strong> yang bersih untuk pemilih dan hanya dapat keluar menggunakan PIN panitia.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <template x-for="kiosk in kiosks" :key="'setup-' + kiosk.id">
                            <button type="button" @click="startKiosk(kiosk, true)"
                                class="group p-5 rounded-2xl border-2 border-[#013049]/15 hover:border-[#910E19] bg-white text-left transition cursor-pointer shadow-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-lg font-extrabold text-[#013049] group-hover:text-[#910E19] transition" x-text="kiosk.name"></span>
                                    <span class="px-2.5 py-1 rounded-full bg-[#FEF9F1] border border-[#013049]/15 text-xs font-extrabold text-[#013049]"
                                        x-text="'PIN ' + kiosk.pairing_pin"></span>
                                </div>
                                <div class="text-xs text-slate-500 mt-1.5 font-semibold">Klik untuk mulai mode layar penuh</div>
                            </button>
                        </template>
                    </div>

                    <div class="rounded-2xl bg-white border border-[#013049]/15 p-4 text-left space-y-2">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Tips Keamanan Maksimal Hari-H (Anti-ESC &amp; Anti-Pindah Tab)</div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Browser biasa masih mengizinkan tahan lama tombol <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border text-[11px] font-mono">ESC</kbd> atau <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border text-[11px] font-mono">Alt+Tab</kbd>. Untuk mengunci laptop bilik secara penuh tanpa sesi login panitia, buka <strong>Link Bilik Terisolasi</strong> dari Panel Operator TPS dengan Chrome Kiosk Mode:
                        </p>
                        <code class="block rounded-xl bg-[#013049] text-[#FEF9F1] px-3 py-2 text-[11px] font-mono overflow-x-auto whitespace-nowrap">
                            chrome --kiosk --incognito --disable-pinch --overscroll-history-navigation=0 "&lt;LINK_BILIK_TERISOLASI&gt;"
                        </code>
                    </div>

                    <div class="text-center pt-1">
                        <a href="{{ route('dashboard.admin.elections.tps.index', $election) }}"
                            class="text-xs font-bold text-slate-600 hover:text-[#013049] underline">
                            &larr; Kembali ke Halaman Operator TPS
                        </a>
                    </div>
                </div>

                <!-- SCREEN 1: STANDBY (Clean untuk Pemilih) -->
                <div x-show="screen === 'standby'" x-cloak class="max-w-xl w-full text-center">
                    <div class="bg-[#FEF9F1] text-[#013049] rounded-3xl p-10 sm:p-12 shadow-2xl space-y-6">
                        <div class="w-20 h-20 mx-auto rounded-full flex items-center justify-center"
                            :class="phase === 'voting' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-[#910E19]/10 border border-[#910E19]/20 text-[#910E19]'">
                            <svg x-show="phase === 'voting'" class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <svg x-show="phase !== 'voting'" x-cloak class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>

                        <div class="inline-block px-4 py-1.5 rounded-full bg-[#013049] text-[#FEF9F1] text-xs font-extrabold uppercase tracking-wider"
                            x-text="activeKiosk?.name || 'BILIK SUARA'"></div>

                        <template x-if="phase === 'voting'">
                            <div class="space-y-2.5">
                                <h1 class="text-3xl sm:text-4xl font-black text-[#013049]">Bilik Suara Siap</h1>
                                <p class="text-sm sm:text-base text-slate-600 max-w-md mx-auto leading-relaxed">
                                    Silakan tunjukkan NIM Anda kepada <strong class="text-[#013049]">panitia di pintu</strong> untuk membuka layar pemilihan di bilik ini.
                                </p>
                            </div>
                        </template>

                        <template x-if="phase === 'ended'">
                            <div class="space-y-2.5">
                                <h1 class="text-2xl sm:text-3xl font-black text-[#910E19]">Pemungutan Suara Berakhir</h1>
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    Jadwal pemungutan suara Pemilu HIMATIF {{ $election->year }} telah ditutup. Terima kasih atas partisipasi Anda.
                                </p>
                            </div>
                        </template>

                        <template x-if="phase !== 'voting' && phase !== 'ended'">
                            <div class="space-y-2.5">
                                <h1 class="text-2xl sm:text-3xl font-black text-[#910E19]">Menunggu Jadwal Voting</h1>
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    Layar bilik akan aktif otomatis saat jadwal pemungutan suara dibuka
                                    ({{ $election->voting_start_at?->format('d M Y H:i') }} s/d {{ $election->voting_end_at?->format('d M Y H:i') }} WIB).
                                </p>
                            </div>
                        </template>

                        <div x-show="!isFullscreen && phase === 'voting'" x-cloak class="pt-2">
                            <button type="button" @click="enterFullscreen()"
                                class="px-5 py-2.5 rounded-full border border-[#013049]/20 bg-white hover:bg-slate-100 text-[#013049] text-xs font-extrabold transition cursor-pointer">
                                Aktifkan Layar Penuh
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SCREEN 2: VOTING (KARTU KANDIDAT + VISI MISI — GAYA FRONTPAGE HIMATIF) -->
                <div x-show="screen === 'voting'" x-cloak class="w-full max-w-5xl space-y-6">
                    <!-- Verified Voter Bar -->
                    <div class="bg-[#02314A] border border-[#FEF9F1]/20 rounded-2xl px-6 py-4 flex flex-wrap items-center justify-between gap-4 shadow-lg">
                        <div>
                            <div class="text-xs uppercase tracking-wider text-[#FEF9F1]/75 font-extrabold">Pemilih Terverifikasi</div>
                            <div class="flex flex-wrap items-center gap-2.5 mt-1">
                                <span class="text-lg sm:text-xl font-black text-[#FEF9F1]" x-text="studentName"></span>
                                <span class="text-xs font-bold bg-[#FEF9F1]/15 text-[#FEF9F1] px-3 py-1 rounded-full" x-text="'NIM ' + voterNim"></span>
                            </div>
                        </div>
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-extrabold shadow-xs"
                            :class="remainingSeconds <= 15 ? 'bg-[#910E19] text-white animate-pulse' : 'bg-[#FEF9F1] text-[#013049]'">
                            <span class="opacity-75">Sisa Waktu</span>
                            <span :class="remainingSeconds <= 15 ? 'text-white' : 'text-[#910E19]'" x-text="remainingSeconds + ' detik'"></span>
                        </div>
                    </div>

                    <div x-show="voteError" x-cloak
                        class="rounded-2xl bg-[#910E19] text-white px-5 py-3.5 text-sm font-bold text-center shadow-lg"
                        x-text="voteError"></div>

                    <!-- Candidate Cards Grid -->
                    <div class="grid gap-6 items-stretch justify-center"
                        style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                        @foreach ($candidates as $candidate)
                            @php
                                $photoUrl = $candidate->photo ? asset('storage/' . $candidate->photo) : '';
                                $initials = strtoupper(substr(trim($candidate->nama), 0, 2));
                            @endphp
                            <div class="bg-[#FEF9F1] text-[#013049] rounded-3xl p-7 shadow-2xl border-4 border-transparent hover:border-[#910E19]/40 transition flex flex-col justify-between gap-5 text-center">
                                <div class="flex flex-col items-center space-y-4">
                                    <span class="px-5 py-1.5 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider shadow-xs">
                                        Paslon {{ $candidate->nomor_urut }}
                                    </span>

                                    <!-- Foto Kandidat -->
                                    <div class="w-40 h-40 rounded-2xl overflow-hidden border-4 border-[#910E19] bg-white shadow-md flex items-center justify-center shrink-0">
                                        @if ($photoUrl)
                                            <img src="{{ $photoUrl }}"
                                                alt="{{ $candidate->nama }}"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                class="w-full h-full object-cover object-top">
                                            <span style="display:none;" class="w-full h-full items-center justify-center text-4xl font-black text-[#013049]">
                                                {{ $initials }}
                                            </span>
                                        @else
                                            <span class="text-4xl font-black text-[#013049]">
                                                {{ $initials }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="space-y-1">
                                        <h2 class="text-2xl font-black text-[#013049] leading-snug">
                                            {{ $candidate->nama }}
                                        </h2>
                                        <p class="text-xs font-bold text-slate-600">Calon Ketua Umum HIMATIF</p>
                                        @if ($candidate->nim)
                                            <span class="inline-block px-3 py-0.5 rounded-full bg-[#013049]/10 text-[#013049] text-xs font-bold">
                                                NIM {{ $candidate->nim }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($candidate->visi)
                                        <div class="w-full rounded-2xl bg-white border border-[#013049]/10 px-4 py-3.5 text-left">
                                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#910E19] mb-1">Visi Singkat</div>
                                            <p class="text-xs text-slate-700 leading-relaxed line-clamp-3">{{ $candidate->visi }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="space-y-2.5 pt-1">
                                    @if ($candidate->visi || ! empty($candidate->misi))
                                        <button type="button"
                                            @click="openVisiMisi({{ \Illuminate\Support\Js::from([
                                                'nomor' => $candidate->nomor_urut,
                                                'nama' => $candidate->nama,
                                                'nim' => $candidate->nim ?? '',
                                                'visi' => $candidate->visi ?? '',
                                                'misi' => $candidate->misi ?? [],
                                            ]) }})"
                                            class="w-full py-2.5 px-4 rounded-full border-2 border-[#013049]/20 bg-white hover:bg-[#013049] hover:text-white text-[#013049] font-extrabold text-xs transition cursor-pointer">
                                            Lihat Visi &amp; Misi Lengkap
                                        </button>
                                    @endif

                                    <button type="button"
                                        @click="selectCandidate({{ $candidate->id }}, '{{ $candidate->nomor_urut }}', {{ \Illuminate\Support\Js::from($candidate->nama) }}, {{ \Illuminate\Support\Js::from($photoUrl) }}, '{{ $initials }}')"
                                        class="w-full py-3.5 px-5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-white font-black text-sm tracking-wide transition cursor-pointer shadow-md">
                                        PILIH PASLON {{ $candidate->nomor_urut }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- SCREEN 3: SUCCESS + 3s AUTO RESET -->
                <div x-show="screen === 'success'" x-cloak class="max-w-lg w-full text-center">
                    <div class="bg-[#FEF9F1] text-[#013049] rounded-3xl p-10 shadow-2xl space-y-5">
                        <div class="w-20 h-20 mx-auto rounded-full bg-emerald-50 border-2 border-emerald-200 text-emerald-700 flex items-center justify-center text-4xl font-black">
                            ✓
                        </div>
                        <h1 class="text-3xl font-black text-emerald-700">Suara Anda Tercatat!</h1>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                            Terima kasih telah menggunakan hak pilih Anda pada Pemilu HIMATIF {{ $election->year }}.
                        </p>
                        <div class="pt-2">
                            <div class="text-xs font-bold text-slate-600 mb-2">
                                Bilik otomatis terkunci kembali dalam <span class="font-black text-[#910E19]" x-text="resetCountdown"></span> detik...
                            </div>
                            <div class="w-full h-2 rounded-full bg-[#013049]/10 overflow-hidden">
                                <div class="h-full bg-emerald-600 transition-all duration-1000"
                                    :style="'width: ' + ((resetCountdown / 3) * 100) + '%'"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </main>

        <footer class="text-center text-xs text-[#FEF9F1]/65 font-semibold space-y-0.5">
            <div>Pemilu HIMATIF Universitas Jember</div>
            <div class="text-[11px] opacity-80">Suara dienkripsi dan tersimpan secara anonim</div>
        </footer>

        <!-- Modal Visi & Misi Lengkap -->
        <div x-show="visiMisiModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-[2px] p-4">
            <div @click.away="visiMisiModal = null" class="bg-[#FEF9F1] text-[#013049] rounded-3xl shadow-2xl max-w-lg w-full p-7 sm:p-8 max-h-[85vh] overflow-y-auto space-y-5">
                <template x-if="visiMisiModal">
                    <div class="space-y-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="inline-block px-3.5 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider" x-text="'Paslon ' + visiMisiModal.nomor"></span>
                                <h3 class="text-2xl font-black text-[#013049] mt-2" x-text="visiMisiModal.nama"></h3>
                                <p x-show="visiMisiModal.nim" class="text-xs font-bold text-slate-600 mt-0.5" x-text="'NIM ' + visiMisiModal.nim"></p>
                            </div>
                            <button type="button" @click="visiMisiModal = null"
                                class="w-9 h-9 rounded-full bg-[#013049]/10 hover:bg-[#013049]/20 text-[#013049] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                        </div>

                        <div x-show="visiMisiModal.visi" class="rounded-2xl bg-white border border-[#013049]/10 p-4 space-y-1.5">
                            <div class="text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Visi</div>
                            <p class="text-sm text-slate-700 leading-relaxed" x-text="visiMisiModal.visi"></p>
                        </div>

                        <div x-show="visiMisiModal.misi && visiMisiModal.misi.length > 0" class="space-y-2">
                            <div class="text-xs font-extrabold uppercase tracking-wider text-[#013049]">Misi</div>
                            <ol class="list-decimal list-outside pl-5 space-y-2 text-sm text-slate-700 leading-relaxed">
                                <template x-for="(item, idx) in visiMisiModal.misi" :key="idx">
                                    <li x-text="item"></li>
                                </template>
                            </ol>
                        </div>

                        <div class="pt-3 border-t border-[#013049]/10 flex justify-end">
                            <button type="button" @click="visiMisiModal = null"
                                class="px-6 py-2.5 rounded-full bg-[#013049] hover:bg-[#02314A] text-white text-xs font-extrabold cursor-pointer transition">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Modal Konfirmasi Pilihan -->
        <div x-show="confirmModal" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-[2px] p-4">
            <div class="bg-[#FEF9F1] text-[#013049] rounded-3xl shadow-2xl max-w-md w-full p-7 sm:p-8 text-center space-y-5">
                <span class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider">
                    Konfirmasi Pilihan
                </span>
                <h3 class="text-2xl font-black">Yakin memilih kandidat ini?</h3>
                <div class="flex flex-col items-center gap-3 py-1">
                    <div class="w-28 h-28 rounded-full overflow-hidden border-4 border-[#910E19] bg-white flex items-center justify-center shadow-md">
                        <template x-if="pickedCandidate?.photo">
                            <img :src="pickedCandidate.photo" alt="Kandidat" class="w-full h-full object-cover object-top">
                        </template>
                        <template x-if="!pickedCandidate?.photo">
                            <span class="text-3xl font-black text-[#013049]" x-text="pickedCandidate?.initials || 'K'"></span>
                        </template>
                    </div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#910E19]" x-text="'Paslon ' + (pickedCandidate?.nomor || '')"></div>
                    <div class="text-xl font-black text-[#013049]" x-text="pickedCandidate?.nama"></div>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Pilihan bersifat <strong class="text-[#013049]">rahasia</strong> dan tidak dapat diubah setelah dikirim.
                </p>
                <div class="flex items-center justify-center gap-3 pt-3 border-t border-[#013049]/10">
                    <button type="button" @click="confirmModal = false" :disabled="submitting"
                        class="px-6 py-2.5 rounded-full border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm font-bold cursor-pointer transition">
                        Batal
                    </button>
                    <button type="button" @click="submitKioskVote()" :disabled="submitting"
                        class="px-7 py-2.5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-extrabold cursor-pointer transition disabled:opacity-60">
                        <span x-show="!submitting">Ya, Kirim Suara</span>
                        <span x-show="submitting" x-cloak>Mengirim...</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- SCREEN 4: EXITED CLEANLY (Standalone Mode) -->
        <div x-show="screen === 'exited'" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-[#013049] p-6">
            <div class="max-w-md w-full bg-[#FEF9F1] text-[#013049] rounded-3xl p-9 text-center shadow-2xl space-y-4">
                <div class="w-16 h-16 mx-auto rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center text-2xl font-black">✓</div>
                <h2 class="text-2xl font-black">Mode Bilik Ditutup Aman</h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Bilik suara telah dinonaktifkan oleh panitia dengan PIN. Anda dapat menutup jendela browser ini atau klik tombol di bawah untuk mengaktifkan bilik kembali.
                </p>
                <button type="button" @click="resumeFromExited()"
                    class="w-full py-3 rounded-full bg-[#013049] hover:bg-[#02314A] text-white text-sm font-extrabold cursor-pointer transition">
                    Aktifkan Bilik Kembali (Layar Penuh)
                </button>
            </div>
        </div>

        <!-- OVERLAY: TAMPER LOCK SCREEN (Keluar Fullscreen / Pindah Tab Terdeteksi) -->
        <div x-show="tamperLocked" x-cloak x-transition.opacity
            class="fixed inset-0 z-[60] flex items-center justify-center bg-[#910E19]/95 backdrop-blur-sm p-4">
            <div class="bg-[#FEF9F1] text-[#013049] rounded-3xl shadow-2xl max-w-md w-full p-7 sm:p-8 space-y-5 text-center border-4 border-white/80">
                <div class="w-16 h-16 mx-auto rounded-full bg-[#910E19] text-white flex items-center justify-center animate-pulse shadow-lg">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="space-y-1.5">
                    <span class="inline-block px-3.5 py-1 rounded-full bg-[#910E19] text-white text-[11px] font-extrabold uppercase tracking-wider">
                        Peringatan Keamanan Bilik
                    </span>
                    <h3 class="text-2xl font-black text-[#013049]">Bilik Terkunci Otomatis</h3>
                    <p class="text-xs font-bold text-[#910E19]" x-text="'Terdeteksi: ' + tamperReason"></p>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Notifikasi peringatan telah dikirim ke <strong>Meja Operator TPS</strong>. Hanya panitia dengan PIN keamanan yang dapat membuka kembali bilik ini.
                    </p>
                </div>
                <form @submit.prevent="verifyExitPin('resume')" class="space-y-3 text-left">
                    <input type="password" inputmode="numeric" x-model="pinInput" x-ref="tamperPinField" required
                        placeholder="Masukkan PIN Panitia..."
                        class="w-full rounded-xl border-2 border-[#013049]/25 bg-white px-4 py-3 text-center text-lg font-extrabold tracking-widest text-[#013049] focus:border-[#910E19] focus:outline-none">
                    <p x-show="pinError" x-cloak class="text-xs font-bold text-[#910E19] text-center" x-text="pinError"></p>
                    <div class="flex flex-col gap-2 pt-1">
                        <button type="submit"
                            class="w-full py-3 rounded-full bg-[#013049] hover:bg-[#02314A] text-white text-sm font-extrabold cursor-pointer transition">
                            Verifikasi PIN &amp; Lanjutkan Layar Penuh
                        </button>
                        <button type="button" @click="verifyExitPin('exit')"
                            class="w-full py-2.5 rounded-full border border-[#910E19]/30 bg-white hover:bg-[#910E19]/5 text-[#910E19] text-xs font-extrabold cursor-pointer transition">
                            Verifikasi PIN &amp; Keluar Mode Bilik
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal PIN Keluar Kiosk (Manual oleh Panitia) -->
        <div x-show="pinModal && !tamperLocked" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-[2px] p-4">
            <div class="bg-[#FEF9F1] text-[#013049] rounded-3xl shadow-2xl max-w-sm w-full p-7 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Keamanan Bilik Suara</div>
                        <h3 class="text-xl font-black text-[#013049] mt-0.5">Masukkan PIN Panitia</h3>
                    </div>
                    <button type="button" @click="closePinModalAndResume()"
                        class="w-9 h-9 rounded-full bg-[#013049]/10 hover:bg-[#013049]/20 text-[#013049] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Untuk keluar dari Mode Bilik Suara, masukkan PIN panitia. Atau klik tombol di bawah untuk kembali ke layar penuh.
                </p>
                <form @submit.prevent="verifyExitPin('exit')" class="space-y-4">
                    <input type="password" inputmode="numeric" x-model="pinInput" x-ref="pinField" required
                        placeholder="Masukkan PIN..."
                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-3 text-center text-lg font-extrabold tracking-widest text-[#013049] focus:border-[#910E19] focus:outline-none">
                    <p x-show="pinError" x-cloak class="text-xs font-bold text-[#910E19] text-center" x-text="pinError"></p>
                    <div class="flex flex-col gap-2 pt-2 border-t border-[#013049]/10">
                        <button type="submit"
                            class="w-full py-3 rounded-full bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-extrabold cursor-pointer transition">
                            Buka Kunci &amp; Keluar
                        </button>
                        <button type="button" @click="closePinModalAndResume()"
                            class="w-full py-2.5 rounded-full border border-[#013049]/20 bg-white hover:bg-slate-100 text-[#013049] text-xs font-bold cursor-pointer transition">
                            Kembali ke Layar Penuh
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function pemiluKiosk(config) {
            return {
                kiosks: config.kiosks,
                activeKiosk: null,
                pairingPin: '',
                screen: 'setup',
                phase: config.initialPhase,
                connected: true,
                isFullscreen: false,
                wasInFullscreen: false,
                verifiedExit: false,
                tamperLocked: false,
                tamperReason: '',
                lastTamperAt: 0,
                voterNim: '',
                studentName: '',
                remainingSeconds: 0,
                pickedCandidate: null,
                visiMisiModal: null,
                confirmModal: false,
                submitting: false,
                voteError: '',
                resetCountdown: 3,
                pinModal: false,
                pinInput: '',
                pinError: '',
                heartbeatTimer: null,
                countdownTimer: null,
                resetTimer: null,

                endpoint(action) {
                    if (config.standaloneMode && config.standaloneBaseUrl) {
                        return config.standaloneBaseUrl + '/' + action;
                    }
                    return config.baseKioskUrl + '/' + this.activeKiosk.id + '/' + action;
                },

                isGuardActive() {
                    return !this.verifiedExit
                        && this.screen !== 'setup'
                        && this.screen !== 'exited'
                        && this.phase === 'voting';
                },

                init() {
                    document.addEventListener('fullscreenchange', () => {
                        const nowFs = Boolean(document.fullscreenElement);
                        this.isFullscreen = nowFs;
                        if (nowFs) {
                            this.wasInFullscreen = true;
                            this.lockKeyboard();
                        } else if (this.wasInFullscreen && this.isGuardActive() && !this.pinModal) {
                            this.triggerTamper('Keluar dari layar penuh (ESC)');
                        }
                    });

                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden && this.isGuardActive()) {
                            this.triggerTamper('Pindah tab atau minimize browser');
                        }
                    });

                    window.addEventListener('blur', () => {
                        if (this.isGuardActive() && !this.pinModal && !this.tamperLocked) {
                            setTimeout(() => {
                                if (!document.hasFocus() && this.isGuardActive() && !this.pinModal) {
                                    this.triggerTamper('Pindah jendela aplikasi (Alt+Tab)');
                                }
                            }, 250);
                        }
                    });

                    document.addEventListener('contextmenu', (e) => {
                        if (this.screen !== 'setup' && this.screen !== 'exited') {
                            e.preventDefault();
                        }
                    });

                    document.addEventListener('keydown', (e) => {
                        if (!this.isGuardActive()) return;
                        const key = (e.key || '').toLowerCase();
                        const ctrlOrMeta = e.ctrlKey || e.metaKey;
                        const blockedSimple = ['f5', 'f11', 'f12'].includes(key);
                        const blockedCtrl = ctrlOrMeta && ['r', 'l', 't', 'n', 'w', 'u', 's', 'p'].includes(key);
                        const blockedDevtools = ctrlOrMeta && e.shiftKey && ['i', 'j', 'c'].includes(key);
                        const blockedNav = e.altKey && (key === 'arrowleft' || key === 'arrowright');
                        if (blockedSimple || blockedCtrl || blockedDevtools || blockedNav) {
                            e.preventDefault();
                            e.stopPropagation();
                        }
                    }, true);

                    window.addEventListener('beforeunload', (e) => {
                        if (this.isGuardActive()) {
                            e.preventDefault();
                            e.returnValue = 'Bilik suara masih aktif.';
                        }
                    });

                    if (config.selectedKioskId && this.phase !== 'ended') {
                        const found = this.kiosks.find(k => k.id === config.selectedKioskId);
                        if (found) {
                            this.startKiosk(found, true);
                        }
                    }
                },

                lockKeyboard() {
                    try {
                        if (navigator.keyboard && typeof navigator.keyboard.lock === 'function') {
                            navigator.keyboard.lock(['Escape', 'F11']).catch(() => {});
                        }
                    } catch (_) {}
                },

                unlockKeyboard() {
                    try {
                        if (navigator.keyboard && typeof navigator.keyboard.unlock === 'function') {
                            navigator.keyboard.unlock();
                        }
                    } catch (_) {}
                },

                enterFullscreen() {
                    if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
                        document.documentElement.requestFullscreen()
                            .then(() => this.lockKeyboard())
                            .catch(() => {});
                    } else if (document.fullscreenElement) {
                        this.lockKeyboard();
                    }
                },

                triggerTamper(reason) {
                    const now = Date.now();
                    this.tamperReason = reason;
                    this.tamperLocked = true;
                    this.pinInput = '';
                    this.pinError = '';
                    this.confirmModal = false;
                    this.visiMisiModal = null;

                    if (now - this.lastTamperAt > 2000) {
                        this.lastTamperAt = now;
                        this.playTamperAlarm();
                        this.reportTamperToServer(reason);
                    }

                    this.$nextTick(() => this.$refs.tamperPinField?.focus());
                },

                async reportTamperToServer(reason) {
                    if (!this.activeKiosk) return;
                    try {
                        await fetch(this.endpoint('tamper'), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ reason }),
                            keepalive: true,
                        });
                    } catch (_) {}
                },

                playTamperAlarm() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        [0, 0.22].forEach((delay) => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'sawtooth';
                            osc.frequency.setValueAtTime(640, ctx.currentTime + delay);
                            gain.gain.setValueAtTime(0.18, ctx.currentTime + delay);
                            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + delay + 0.16);
                            osc.connect(gain);
                            gain.connect(ctx.destination);
                            osc.start(ctx.currentTime + delay);
                            osc.stop(ctx.currentTime + delay + 0.16);
                        });
                    } catch (_) {}
                },

                startKiosk(kiosk, requestFs) {
                    if (this.phase === 'ended') return;
                    this.verifiedExit = false;
                    this.tamperLocked = false;
                    this.activeKiosk = kiosk;
                    this.pairingPin = kiosk.pairing_pin;
                    this.screen = 'standby';

                    if (requestFs) {
                        this.enterFullscreen();
                    }

                    this.sendHeartbeat();
                    clearInterval(this.heartbeatTimer);
                    this.heartbeatTimer = setInterval(() => this.sendHeartbeat(), 2500);
                },

                resumeFromExited() {
                    if (!this.activeKiosk) return;
                    this.startKiosk(this.activeKiosk, true);
                },

                async sendHeartbeat() {
                    if (!this.activeKiosk || this.screen === 'success' || this.screen === 'exited') return;

                    try {
                        const res = await fetch(this.endpoint('heartbeat'), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                        });
                        if (!res.ok) {
                            this.connected = false;
                            return;
                        }

                        const data = await res.json();
                        this.connected = true;
                        this.phase = data.phase;
                        this.pairingPin = data.pairing_pin || this.pairingPin;

                        if (data.phase === 'voting' && data.state === 'unlocked') {
                            const isNewSession = this.screen !== 'voting' || this.voterNim !== data.voter_nim;
                            this.voterNim = data.voter_nim;
                            this.studentName = data.student_name;
                            this.remainingSeconds = data.remaining_seconds;
                            if (isNewSession) {
                                this.voteError = '';
                                this.confirmModal = false;
                                this.visiMisiModal = null;
                                this.pickedCandidate = null;
                                this.screen = 'voting';
                                this.startLocalCountdown();
                            }
                        } else {
                            if (this.screen === 'voting') {
                                this.resetToStandby();
                            }
                        }
                    } catch (_) {
                        this.connected = false;
                    }
                },

                startLocalCountdown() {
                    clearInterval(this.countdownTimer);
                    this.countdownTimer = setInterval(() => {
                        if (this.screen === 'voting' && this.remainingSeconds > 0) {
                            this.remainingSeconds--;
                        }
                    }, 1000);
                },

                openVisiMisi(candidate) {
                    this.visiMisiModal = candidate;
                },

                selectCandidate(id, nomor, nama, photo, initials) {
                    this.visiMisiModal = null;
                    this.pickedCandidate = { id, nomor, nama, photo, initials };
                    this.confirmModal = true;
                },

                async submitKioskVote() {
                    if (!this.activeKiosk || !this.pickedCandidate || this.submitting) return;

                    this.submitting = true;
                    this.voteError = '';

                    try {
                        const res = await fetch(this.endpoint('vote'), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                candidate_id: this.pickedCandidate.id,
                            }),
                        });
                        const data = await res.json();
                        this.confirmModal = false;

                        if (!res.ok || !data.ok) {
                            this.voteError = data.message || 'Gagal mencatat suara.';
                            return;
                        }

                        this.playSuccessBeep();
                        this.showSuccessAndReset();
                    } catch (_) {
                        this.confirmModal = false;
                        this.voteError = 'Gagal mengirim suara karena gangguan koneksi. Coba lagi.';
                    } finally {
                        this.submitting = false;
                    }
                },

                showSuccessAndReset() {
                    clearInterval(this.countdownTimer);
                    this.screen = 'success';
                    this.resetCountdown = 3;
                    this.pickedCandidate = null;
                    this.visiMisiModal = null;
                    this.voterNim = '';
                    this.studentName = '';

                    clearInterval(this.resetTimer);
                    this.resetTimer = setInterval(() => {
                        this.resetCountdown--;
                        if (this.resetCountdown <= 0) {
                            clearInterval(this.resetTimer);
                            this.resetToStandby();
                        }
                    }, 1000);
                },

                resetToStandby() {
                    clearInterval(this.countdownTimer);
                    this.confirmModal = false;
                    this.visiMisiModal = null;
                    this.pickedCandidate = null;
                    this.voterNim = '';
                    this.studentName = '';
                    this.voteError = '';
                    this.screen = 'standby';
                    this.sendHeartbeat();
                },

                playSuccessBeep() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(880, ctx.currentTime);
                        osc.frequency.setValueAtTime(1174, ctx.currentTime + 0.12);
                        gain.gain.setValueAtTime(0.15, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.35);
                    } catch (_) {}
                },

                openPinModal() {
                    this.pinInput = '';
                    this.pinError = '';
                    this.pinModal = true;
                    this.$nextTick(() => this.$refs.pinField?.focus());
                },

                closePinModalAndResume() {
                    this.pinModal = false;
                    this.enterFullscreen();
                },

                async verifyExitPin(mode = 'exit') {
                    if (!this.activeKiosk) return;
                    this.pinError = '';
                    try {
                        const res = await fetch(this.endpoint('verify-pin'), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ pin: this.pinInput }),
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            this.pinError = data.message || 'PIN salah.';
                            return;
                        }
                        this.tamperLocked = false;
                        this.tamperReason = '';
                        this.pinModal = false;
                        this.pinInput = '';

                        if (mode === 'resume') {
                            this.enterFullscreen();
                            return;
                        }

                        this.verifiedExit = true;
                        this.wasInFullscreen = false;
                        this.unlockKeyboard();
                        clearInterval(this.heartbeatTimer);
                        if (document.fullscreenElement) {
                            await document.exitFullscreen?.().catch(() => {});
                        }
                        if (config.standaloneMode) {
                            this.screen = 'exited';
                        } else {
                            window.location.href = config.tpsUrl;
                        }
                    } catch (_) {
                        this.pinError = 'Gagal memeriksa PIN.';
                    }
                },
            };
        }
    </script>
</body>
</html>
