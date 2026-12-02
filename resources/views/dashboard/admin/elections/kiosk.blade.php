<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bilik Suara · Pemilu HIMATIF {{ $election?->year ?? date('Y') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-32x32.png') }}" sizes="32x32" />
    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
    <style>
        html, body {
            height: 100%;
            margin: 0;
            background: #0B2538;
            color: #FAF5EB;
            user-select: none;
        }
    </style>
</head>
<body class="antialiased overflow-x-hidden">
    <div class="min-h-screen flex flex-col justify-between p-5 sm:p-8"
        x-data="pemiluKiosk({
            kiosks: {{ \Illuminate\Support\Js::from($kiosks->map(fn ($k) => [
                'id' => $k->id,
                'name' => $k->name,
                'code' => $k->code,
                'pairing_pin' => $k->pairing_pin,
            ])->values()) }},
            selectedKioskId: {{ $selectedKioskId ? $selectedKioskId : 'null' }},
            baseKioskUrl: '{{ url('/dashboard/admin/elections-kiosk') }}',
            tpsUrl: '{{ $election ? route('dashboard.admin.elections.tps.index', $election) : route('dashboard.admin.elections.index') }}',
            csrfToken: '{{ csrf_token() }}',
            initialPhase: '{{ $phase }}'
        })"
        x-init="init()"
        @click.once="if (screen !== 'setup' && !isFullscreen) enterFullscreen()">

        <!-- Minimalist Clean Header (Bebas distraksi teknis untuk Pemilih) -->
        <header class="flex items-center justify-between gap-4 max-w-6xl w-full mx-auto">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-full bg-[#FAF5EB] p-1.5 flex items-center justify-center shrink-0 shadow-xs">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-full h-full object-contain">
                </span>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-display font-bold text-base sm:text-lg tracking-tight text-white">
                        PEMILU HIMATIF {{ $election?->year ?? date('Y') }}
                    </span>
                    <span x-show="activeKiosk" x-cloak
                        class="px-3 py-1 rounded-full bg-[#E6DEC8] text-[#0B2538] font-mono text-[11px] font-bold uppercase tracking-wider"
                        x-text="activeKiosk?.name"></span>
                </div>
            </div>

            <!-- Subtle Panitia Controls (Hanya ikon gembok kecil agar tidak mengganggu pemilih) -->
            <div class="flex items-center gap-2" x-show="screen !== 'setup'" x-cloak>
                <span x-show="!connected" x-cloak
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/20 border border-red-400/40 text-red-200 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-400 animate-pulse"></span>
                    Menghubungkan ulang...
                </span>

                <button type="button" @click="openPinModal()" title="Keluar Kiosk (PIN Panitia)"
                    aria-label="Keluar Kiosk (PIN Panitia)"
                    class="w-9 h-9 rounded-full bg-white/[0.07] hover:bg-[#8C2518] text-white/55 hover:text-white flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </button>
            </div>
        </header>

        <!-- Main Viewport -->
        <main class="flex-1 flex items-center justify-center py-6">
            @if (! $election)
                <div class="max-w-lg w-full bg-[#FAF5EB] text-[#102332] rounded-[32px] p-9 text-center shadow-2xl space-y-4">
                    <h2 class="font-display text-2xl font-bold">Belum Ada Periode Pemilu</h2>
                    <p class="text-sm text-[#5F6368]">Buat dan aktifkan periode Pemilu terlebih dahulu di Dashboard Admin.</p>
                    <a href="{{ route('dashboard.admin.elections.index') }}" class="dash-btn dash-btn-secondary">
                        Kembali ke Dashboard
                    </a>
                </div>
            @else
                <!-- SCREEN 0: SETUP BILIK (Untuk Panitia) -->
                <div x-show="screen === 'setup'" class="max-w-2xl w-full bg-[#FAF5EB] text-[#102332] rounded-[36px] p-8 sm:p-10 shadow-2xl space-y-6">
                    <div class="text-center space-y-2.5">
                        <span class="inline-block px-4 py-1 rounded-full bg-[#8C2518] text-white text-[11px] font-bold uppercase tracking-[0.14em]">
                            Setup Laptop Bilik Suara
                        </span>
                        <h1 class="font-display text-2xl sm:text-3xl font-bold text-[#102332] tracking-tight">
                            Pilih Identitas Bilik untuk Laptop Ini
                        </h1>
                        <p class="text-sm text-[#5F6368] max-w-lg mx-auto leading-relaxed">
                            Layar akan otomatis masuk mode <strong>Layar Penuh (Fullscreen)</strong> yang bersih untuk pemilih dan hanya dapat keluar menggunakan PIN panitia.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <template x-for="kiosk in kiosks" :key="'setup-' + kiosk.id">
                            <button type="button" @click="startKiosk(kiosk, true)"
                                class="group p-5 rounded-[24px] border-[1.5px] border-[#DDD4C0] hover:border-[#8C2518] bg-white text-left transition cursor-pointer shadow-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-display text-lg font-bold text-[#102332] group-hover:text-[#8C2518] transition" x-text="kiosk.name"></span>
                                    <span class="px-2.5 py-1 rounded-full bg-[#F2ECE0] font-mono text-xs font-semibold text-[#0B2538]"
                                        x-text="'PIN ' + kiosk.pairing_pin"></span>
                                </div>
                                <div class="text-xs text-[#5F6368] mt-1.5">Klik untuk mulai mode layar penuh</div>
                            </button>
                        </template>
                    </div>

                    <div class="text-center pt-2">
                        <a href="{{ route('dashboard.admin.elections.tps.index', $election) }}"
                            class="text-xs font-semibold text-[#5F6368] hover:text-[#102332] underline">
                            &larr; Kembali ke Halaman Operator TPS
                        </a>
                    </div>
                </div>

                <!-- SCREEN 1: STANDBY (Clean untuk Pemilih) -->
                <div x-show="screen === 'standby'" x-cloak class="max-w-xl w-full text-center">
                    <div class="bg-[#FAF5EB] text-[#102332] rounded-[36px] p-10 sm:p-12 shadow-2xl space-y-6">
                        <div class="w-20 h-20 mx-auto rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center">
                            <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>

                        <div class="inline-block px-4 py-1.5 rounded-full bg-[#0B2538] text-white text-[11px] font-bold uppercase tracking-[0.16em]"
                            x-text="activeKiosk?.name || 'BILIK SUARA'"></div>

                        <template x-if="phase === 'voting'">
                            <div class="space-y-2.5">
                                <h1 class="font-display text-3xl sm:text-4xl font-bold text-[#102332] tracking-tight">Bilik Suara Siap</h1>
                                <p class="text-sm sm:text-base text-[#5F6368] max-w-md mx-auto leading-relaxed">
                                    Silakan tunjukkan NIM Anda kepada <strong class="text-[#102332]">panitia di pintu</strong> untuk membuka layar pemilihan di bilik ini.
                                </p>
                            </div>
                        </template>

                        <template x-if="phase !== 'voting'">
                            <div class="space-y-2.5">
                                <h1 class="font-display text-2xl sm:text-3xl font-bold text-[#8C2518] tracking-tight">Menunggu Jadwal Voting</h1>
                                <p class="text-sm text-[#5F6368] leading-relaxed">
                                    Layar bilik akan aktif otomatis saat jadwal pemungutan suara dibuka
                                    ({{ $election->voting_start_at?->format('d M Y H:i') }} s/d {{ $election->voting_end_at?->format('d M Y H:i') }} WIB).
                                </p>
                            </div>
                        </template>

                        <div x-show="!isFullscreen" x-cloak class="pt-2">
                            <button type="button" @click="enterFullscreen()"
                                class="dash-btn dash-btn-soft dash-btn-sm">
                                Aktifkan Layar Penuh
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SCREEN 2: VOTING (KARTU KANDIDAT + VISI MISI) -->
                <div x-show="screen === 'voting'" x-cloak class="w-full max-w-5xl space-y-6">
                    <!-- Verified Voter Bar -->
                    <div class="bg-white/[0.08] border border-white/15 rounded-[24px] px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-[10.5px] uppercase tracking-[0.16em] text-[#E6DEC8] font-bold">Pemilih Terverifikasi</div>
                            <div class="flex flex-wrap items-center gap-2.5 mt-0.5">
                                <span class="font-display text-lg sm:text-xl font-bold text-white" x-text="studentName"></span>
                                <span class="font-mono text-xs bg-white/15 text-[#FAF5EB] px-3 py-1 rounded-full" x-text="voterNim"></span>
                            </div>
                        </div>
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold"
                            :class="remainingSeconds <= 15 ? 'bg-[#8C2518] text-white animate-pulse' : 'bg-[#FAF5EB] text-[#102332]'">
                            <span class="opacity-75">Sisa Waktu</span>
                            <span class="font-mono font-bold text-[#8C2518]" :class="remainingSeconds <= 15 ? 'text-white' : 'text-[#8C2518]'" x-text="remainingSeconds + ' detik'"></span>
                        </div>
                    </div>

                    <div x-show="voteError" x-cloak
                        class="rounded-2xl bg-[#8C2518] text-white px-5 py-3 text-sm font-semibold text-center shadow-lg"
                        x-text="voteError"></div>

                    <!-- Candidate Cards Grid -->
                    <div class="grid gap-6 items-stretch justify-center"
                        style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                        @foreach ($candidates as $candidate)
                            @php
                                $photoUrl = $candidate->photo ? asset('storage/' . $candidate->photo) : '';
                                $initials = strtoupper(substr(trim($candidate->nama), 0, 2));
                            @endphp
                            <div class="bg-[#FAF5EB] text-[#102332] rounded-[32px] p-7 shadow-2xl border-2 border-transparent hover:border-[#E6DEC8] transition flex flex-col justify-between gap-5 text-center">
                                <div class="flex flex-col items-center space-y-4">
                                    <span class="px-4 py-1.5 rounded-full bg-[#8C2518] text-white text-xs font-bold uppercase tracking-[0.14em]">
                                        Kandidat {{ $candidate->nomor_urut }}
                                    </span>

                                    <!-- Foto Kandidat dengan fallback inisial rapi -->
                                    <div class="w-36 h-36 sm:w-40 sm:h-40 rounded-[24px] overflow-hidden border-2 border-[#8C2518]/80 bg-[#E6DEC8] shadow-sm flex items-center justify-center shrink-0">
                                        @if ($photoUrl)
                                            <img src="{{ $photoUrl }}"
                                                alt="{{ $candidate->nama }}"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                class="w-full h-full object-cover object-top">
                                            <span style="display:none;" class="w-full h-full items-center justify-center font-display text-4xl font-bold text-[#0B2538]">
                                                {{ $initials }}
                                            </span>
                                        @else
                                            <span class="font-display text-4xl font-bold text-[#0B2538]">
                                                {{ $initials }}
                                            </span>
                                        @endif
                                    </div>

                                    <div>
                                        <h2 class="font-display text-2xl font-bold text-[#102332] tracking-tight leading-snug">
                                            {{ $candidate->nama }}
                                        </h2>
                                        <p class="text-xs font-mono text-[#5F6368] mt-0.5">
                                            Calon Ketua Umum{{ $candidate->nim ? ' · ' . $candidate->nim : '' }}
                                        </p>
                                    </div>

                                    @if ($candidate->visi)
                                        <div class="w-full rounded-[20px] bg-white border border-[#DDD4C0]/80 px-4 py-3 text-left">
                                            <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#8C2518] mb-1">Visi Singkat</div>
                                            <p class="text-xs text-[#102332]/85 leading-relaxed line-clamp-3">{{ $candidate->visi }}</p>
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
                                            class="w-full py-2.5 px-4 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#0B2538] font-semibold text-xs transition cursor-pointer">
                                            Lihat Visi &amp; Misi Lengkap
                                        </button>
                                    @endif

                                    <button type="button"
                                        @click="selectCandidate({{ $candidate->id }}, '{{ $candidate->nomor_urut }}', {{ \Illuminate\Support\Js::from($candidate->nama) }}, {{ \Illuminate\Support\Js::from($photoUrl) }}, '{{ $initials }}')"
                                        class="w-full py-3.5 px-5 rounded-full bg-[#8C2518] hover:bg-[#721D13] text-white font-bold text-sm tracking-wide transition cursor-pointer shadow-sm">
                                        PILIH KANDIDAT {{ $candidate->nomor_urut }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- SCREEN 3: SUCCESS + 3s AUTO RESET -->
                <div x-show="screen === 'success'" x-cloak class="max-w-lg w-full text-center">
                    <div class="bg-[#FAF5EB] text-[#102332] rounded-[36px] p-10 shadow-2xl space-y-5">
                        <div class="w-20 h-20 mx-auto rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center text-4xl font-bold">
                            ✓
                        </div>
                        <h1 class="font-display text-3xl font-bold text-emerald-700 tracking-tight">Suara Anda Tercatat!</h1>
                        <p class="text-sm sm:text-base text-[#5F6368] leading-relaxed">
                            Terima kasih telah menggunakan hak pilih Anda pada Pemilu HIMATIF {{ $election->year }}.
                        </p>
                        <div class="pt-2">
                            <div class="text-xs font-semibold text-[#5F6368] mb-2">
                                Bilik otomatis terkunci kembali dalam <span class="font-mono font-bold text-[#8C2518]" x-text="resetCountdown"></span> detik...
                            </div>
                            <div class="w-full h-2 rounded-full bg-[#E6DEC8] overflow-hidden">
                                <div class="h-full bg-emerald-600 transition-all duration-1000"
                                    :style="'width: ' + ((resetCountdown / 3) * 100) + '%'"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </main>

        <footer class="text-center text-[11px] text-[#9CB0C1]/70 font-medium">
            Pemilu HIMATIF Universitas Jember &middot; Suara dienkripsi &amp; tersimpan secara anonim
        </footer>

        <!-- Modal Visi & Misi Lengkap -->
        <div x-show="visiMisiModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#071A28]/75 backdrop-blur-[3px] p-4">
            <div @click.away="visiMisiModal = null" class="bg-white text-[#102332] rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-7 sm:p-8 max-h-[85vh] overflow-y-auto space-y-5">
                <template x-if="visiMisiModal">
                    <div class="space-y-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[10.5px]" x-text="'Kandidat ' + visiMisiModal.nomor"></span>
                                <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-1.5" x-text="visiMisiModal.nama"></h3>
                                <p x-show="visiMisiModal.nim" class="text-xs font-mono text-[#5F6368]" x-text="'NIM ' + visiMisiModal.nim"></p>
                            </div>
                            <button type="button" @click="visiMisiModal = null"
                                class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                        </div>

                        <div x-show="visiMisiModal.visi" class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0]/70 p-4 space-y-1.5">
                            <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#8C2518]">Visi</div>
                            <p class="text-sm text-[#102332] leading-relaxed" x-text="visiMisiModal.visi"></p>
                        </div>

                        <div x-show="visiMisiModal.misi && visiMisiModal.misi.length > 0" class="space-y-2">
                            <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0B2538]">Misi</div>
                            <ol class="list-decimal list-outside pl-5 space-y-2 text-sm text-[#102332]/90 leading-relaxed">
                                <template x-for="(item, idx) in visiMisiModal.misi" :key="idx">
                                    <li x-text="item"></li>
                                </template>
                            </ol>
                        </div>

                        <div class="pt-3 border-t border-[#F2ECE0] flex justify-end">
                            <button type="button" @click="visiMisiModal = null" class="dash-btn dash-btn-secondary dash-btn-sm px-6 py-2.5">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Modal Konfirmasi Pilihan -->
        <div x-show="confirmModal" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#071A28]/80 backdrop-blur-[3px] p-4">
            <div class="bg-white text-[#102332] rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-md w-full p-7 sm:p-8 text-center space-y-5">
                <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[11px]">
                    Konfirmasi Pilihan
                </span>
                <h3 class="font-display text-2xl font-bold tracking-tight">Yakin memilih kandidat ini?</h3>
                <div class="flex flex-col items-center gap-3 py-1">
                    <div class="w-28 h-28 rounded-[22px] overflow-hidden border-2 border-[#8C2518] bg-[#E6DEC8] flex items-center justify-center shadow-sm">
                        <template x-if="pickedCandidate?.photo">
                            <img :src="pickedCandidate.photo" alt="Kandidat" class="w-full h-full object-cover object-top">
                        </template>
                        <template x-if="!pickedCandidate?.photo">
                            <span class="font-display text-3xl font-bold text-[#0B2538]" x-text="pickedCandidate?.initials || 'K'"></span>
                        </template>
                    </div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#8C2518]" x-text="'Kandidat ' + (pickedCandidate?.nomor || '')"></div>
                    <div class="font-display text-xl font-bold text-[#102332]" x-text="pickedCandidate?.nama"></div>
                </div>
                <p class="text-xs text-[#5F6368] leading-relaxed">
                    Pilihan bersifat <strong class="text-[#102332]">rahasia</strong> dan tidak dapat diubah setelah dikirim.
                </p>
                <div class="flex items-center justify-center gap-2.5 pt-3 border-t border-[#F2ECE0]">
                    <button type="button" @click="confirmModal = false" :disabled="submitting"
                        class="dash-btn dash-btn-soft px-6 py-3">
                        Batal
                    </button>
                    <button type="button" @click="submitKioskVote()" :disabled="submitting"
                        class="dash-btn dash-btn-primary px-7 py-3 disabled:opacity-60">
                        <span x-show="!submitting">Ya, Kirim Suara</span>
                        <span x-show="submitting" x-cloak>Mengirim...</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal PIN Keluar Kiosk (Muncul saat tombol gembok diklik atau saat keluar dari Fullscreen) -->
        <div x-show="pinModal" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#071A28]/80 backdrop-blur-[3px] p-4">
            <div class="bg-white text-[#102332] rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-sm w-full p-7 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Keamanan Bilik Suara</div>
                        <h3 class="font-display text-xl font-bold text-[#102332] mt-0.5">Masukkan PIN Panitia</h3>
                    </div>
                    <button type="button" @click="closePinModalAndResume()"
                        class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer shrink-0">✕</button>
                </div>
                <p class="text-xs text-[#5F6368] leading-relaxed">
                    Untuk keluar dari Mode Bilik Suara, masukkan PIN panitia. Atau klik tombol di bawah untuk kembali ke layar penuh.
                </p>
                <form @submit.prevent="verifyExitPin()" class="space-y-4">
                    <input type="password" inputmode="numeric" x-model="pinInput" x-ref="pinField" required
                        placeholder="Masukkan PIN..."
                        class="dash-input text-center text-lg font-mono font-bold tracking-widest">
                    <p x-show="pinError" x-cloak class="text-xs font-semibold text-[#8C2518] text-center" x-text="pinError"></p>
                    <div class="flex flex-col gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="submit" class="w-full dash-btn dash-btn-primary">
                            Buka Kunci &amp; Keluar
                        </button>
                        <button type="button" @click="closePinModalAndResume()" class="w-full dash-btn dash-btn-soft">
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

                init() {
                    document.addEventListener('fullscreenchange', () => {
                        const nowFs = Boolean(document.fullscreenElement);
                        this.isFullscreen = nowFs;
                        if (nowFs) {
                            this.wasInFullscreen = true;
                        } else if (this.wasInFullscreen && this.screen !== 'setup' && !this.pinModal) {
                            // Otomatis minta PIN Panitia jika keluar dari fullscreen (Esc)
                            this.openPinModal();
                        }
                    });

                    if (config.selectedKioskId) {
                        const found = this.kiosks.find(k => k.id === config.selectedKioskId);
                        if (found) {
                            this.startKiosk(found, true);
                        }
                    }
                },

                enterFullscreen() {
                    if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
                        document.documentElement.requestFullscreen().catch(() => {});
                    }
                },

                startKiosk(kiosk, requestFs) {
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

                async sendHeartbeat() {
                    if (!this.activeKiosk || this.screen === 'success') return;

                    try {
                        const res = await fetch(config.baseKioskUrl + '/' + this.activeKiosk.id + '/heartbeat', {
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

                        if (data.state === 'unlocked') {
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
                        const res = await fetch(config.baseKioskUrl + '/' + this.activeKiosk.id + '/vote', {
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

                async verifyExitPin() {
                    if (!this.activeKiosk) return;
                    this.pinError = '';
                    try {
                        const res = await fetch(config.baseKioskUrl + '/' + this.activeKiosk.id + '/verify-pin', {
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
                        this.wasInFullscreen = false;
                        if (document.fullscreenElement) {
                            await document.exitFullscreen?.().catch(() => {});
                        }
                        window.location.href = config.tpsUrl;
                    } catch (_) {
                        this.pinError = 'Gagal memeriksa PIN.';
                    }
                },
            };
        }
    </script>
</body>
</html>
