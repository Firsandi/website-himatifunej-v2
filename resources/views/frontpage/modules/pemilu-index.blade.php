<x-frontpage.layout title="Pemilu Himatif" page-class="pemilu">
    <div class="pemilu-header">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <h1 class="pemilu-title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
            PEMILU HIMATIF {{ $tahun }}
        </h1>
        <p class="pemilu-subtitle opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
            Dengan Tema</p>
        <div class="theme-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400" data-animate>
            <p style="font-size: 1.5rem; line-height: 1.6; font-weight: 600;">
                {{ $tema }}
            </p>
        </div>

        @if ($election)
            @php
                $targetTime = $phase === 'campaign' ? $election->voting_start_at : $election->voting_end_at;
                $countdownLabel = $phase === 'campaign' ? 'Voting dibuka dalam' : 'Sisa waktu voting';
            @endphp
            <div class="mt-8 max-w-2xl mx-auto rounded-2xl bg-[#013049] text-[#FEF9F1] px-6 py-4 shadow-lg opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400"
                data-animate
                x-data="{
                    target: {{ $targetTime ? $targetTime->timestamp * 1000 : 'null' }},
                    text: '',
                    tick() {
                        if (!this.target) return;
                        const diff = this.target - Date.now();
                        if (diff <= 0) { this.text = '00j 00m 00d'; return; }
                        const d = Math.floor(diff / 86400000);
                        const h = Math.floor((diff % 86400000) / 3600000);
                        const m = Math.floor((diff % 3600000) / 60000);
                        const s = Math.floor((diff % 60000) / 1000);
                        this.text = (d > 0 ? d + ' hari ' : '') + String(h).padStart(2, '0') + 'j ' + String(m).padStart(2, '0') + 'm ' + String(s).padStart(2, '0') + 'd';
                    }
                }"
                x-init="tick(); setInterval(() => tick(), 1000)">
                <div class="text-xs uppercase tracking-widest text-[#FEF9F1]/75 font-bold">{{ $countdownLabel }}</div>
                <div class="text-xl sm:text-2xl font-extrabold mt-1 font-mono" x-text="text"></div>
                <div class="text-xs text-[#FEF9F1]/80 mt-2">
                    Jadwal Voting:
                    <strong>{{ $election->voting_start_at?->copy()->locale('id')->translatedFormat('d F Y H.i') }} WIB</strong>
                    s/d
                    <strong>{{ $election->voting_end_at?->copy()->locale('id')->translatedFormat('d F Y H.i') }} WIB</strong>
                </div>
            </div>
        @endif
    </div>

    <div class="pemilu-wrapper">
        <div style="text-align: center; padding: 40px 0;"
            class="opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
            <p style="color: #FEF9F1; margin-bottom: 15px;">Scroll kebawah untuk melihat Visi dan Misi mereka</p>
            <div style="width: 30px; height: 30px; margin: 0 auto; animation: bounce 2s infinite;">
                <svg viewBox="0 0 24 24" fill="#FEF9F1" style="width: 100%; height: 100%;">
                    <path d="M7 10l5 5 5-5z" />
                </svg>
            </div>
        </div>

        <div class="reasons-section">
            <h2 class="reasons-title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                3 Alasan Kenapa Jangan Sampai Golput
            </h2>
            <div class="reasons-grid">
                <div class="reason-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
                    <div class="reason-header">Partisipasi Aktif Mendorong Kepemimpinan yang Berkualitas</div>
                    <div class="reason-content">
                        Pemilihan umum adalah cara demokratis untuk menentukan pemimpin yang akan mewakili mahasiswa.
                        Dengan tidak Golput maka mahasiswa berpartisipasi aktif ini memastikan bahwa pemilihan dilakukan
                        secara adil dan demokratis.
                    </div>
                </div>

                <div class="reason-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400" data-animate>
                    <div class="reason-header">Menghormati Proses Demokrasi</div>
                    <div class="reason-content">
                        Dengan memberikan suara, mahasiswa ikut serta dalam pembentukan keputusan bersama dan
                        menunjukkan rasa tanggung jawab terhadap pilihan kepemimpinan yang akan mempengaruhi arah
                        himpunan.
                    </div>
                </div>

                <div class="reason-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-600" data-animate>
                    <div class="reason-header">Meningkatkan Legitimasi Pemimpin Terpilih</div>
                    <div class="reason-content">
                        Memastikan bahwa kepemimpinan yang terpilih memiliki dukungan luas dari anggota himpunan. Jika
                        banyak anggota memilih untuk golput, pemimpin terpilih mungkin menghadapi tantangan untuk
                        meyakinkan anggota bahwa mereka memiliki dukungan yang diperlukan.
                    </div>
                </div>
            </div>
        </div>

        <div class="divider"></div>

        <div class="candidates-section">
            @forelse ($candidates as $key => $candidate)
                @if ($key > 0)
                    <div class="divider opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate></div>
                @endif

                <div class="candidate-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                    <div class="candidate-grid" style="{{ $key % 2 === 1 ? 'direction: rtl;' : '' }}">
                        <div class="badge-wrapper" style="{{ $key % 2 === 1 ? 'direction: ltr;' : '' }}">
                            <div class="paslon-badge">Paslon {{ $candidate->nomor_urut }}</div>
                        </div>

                        <div class="candidate-photo-section" style="{{ $key % 2 === 1 ? 'direction: ltr;' : '' }}">
                            <div class="photo-name-card">
                                <div class="photo-section">
                                    <div class="candidate-photo-frame">
                                        <img loading="lazy" decoding="async" src="{{ $candidate->photo ? asset('storage/' . $candidate->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                            alt="Candidate {{ $candidate->nomor_urut }}" class="candidate-photo">
                                    </div>
                                </div>

                                <div class="candidate-name">
                                    {{ $candidate->nama }}
                                </div>

                                <div class="name-social-section">
                                    <div class="social-section">
                                        <div class="arrow-left">→</div>
                                        <div class="social-icons-right">
                                            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/icon.png') }}" alt="Social" class="social-icon-img">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="candidate-info" style="{{ $key % 2 === 1 ? 'direction: ltr;' : '' }}">
                            <div class="info-card">
                                <div class="info-header">Visi</div>
                                <div class="info-content">{{ $candidate->visi }}</div>
                            </div>

                            <div class="info-card">
                                <div class="info-header">Misi</div>
                                <div class="info-content">
                                    <ol>
                                        @foreach ($candidate->misi ?? [] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="max-w-xl mx-auto text-center rounded-2xl border-2 border-[#FEF9F1]/40 p-8 text-[#FEF9F1]">
                    <p class="text-lg font-bold">Belum ada kandidat yang dipublikasikan.</p>
                    <p class="text-sm text-[#FEF9F1]/80 mt-2">Silakan cek kembali secara berkala untuk melihat profil, visi, dan misi paslon.</p>
                </div>
            @endforelse
        </div>

        <div class="vote-section opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
            @if ($phase === 'voting')
                <p class="vote-text">Klik tombol, jika sudah siap memberikan suara</p>
                <a href="{{ route('frontpage.pemilu.vote') }}" class="vote-button inline-block no-underline">
                    Vote Sekarang
                </a>
            @else
                <p class="vote-text">Masa kampanye sedang berlangsung. Voting akan dibuka sesuai jadwal.</p>
                <span class="inline-block rounded-full bg-white/15 border border-white/30 text-[#FEF9F1] px-8 py-4 text-base font-bold cursor-not-allowed">
                    Voting Dibuka {{ $election?->voting_start_at?->copy()->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                </span>
            @endif
        </div>

        <div style="width:100%;text-align:center;margin:48px 0 0 0;"
            class="opacity-0 translate-y-8 transition-all duration-1000 ease-out hidden md:block" data-animate>
            <div style="background:#FEF9F1;width:100vw;max-width:100%;margin:0 auto;padding:32px 0;display:flex;justify-content:center;align-items:center;position:relative;">
                <div style="width:100%;text-align:center;position:relative;">
                    <img loading="lazy" decoding="async" src="{{ asset('img/bagian/9.png') }}" alt="Bagian 9"
                        style="max-width:1600px;width:100%;height:auto;display:block;margin:0 auto;position:absolute;top:-40px;left:50%;transform:translateX(-50%);">
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            body.pemilu { background-color: #013049 !important; }
            .pemilu-header {
                background-color: #FEF9F1; padding: 60px 20px 80px 20px; text-align: center;
                border-radius: 0 0 120px 120px; width: 100%; position: relative;
            }
            .pemilu-wrapper { background-color: #013049; min-height: 100vh; width: 100%; }
            .pemilu-title {
                font-size: 4rem; font-weight: 700; color: white; background: #910E19;
                padding: 20px 40px; border-radius: 50px; display: inline-block; margin: 0 0 30px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .pemilu-subtitle { font-size: 1.4rem; color: #013049; margin-bottom: 30px; font-weight: 600; }
            .theme-card { max-width: 900px; margin: 0 auto; color: #000; font-weight: 600; }
            .reasons-section { padding: 80px 20px; text-align: center; background-color: #013049; }
            .reasons-title { font-size: 2.5rem; font-weight: 800; color: #FEF9F1; margin-bottom: 50px; }
            .reasons-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto; }
            .reason-card { background: #910E19; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3); transition: all 0.3s ease; }
            .reason-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4); }
            .reason-header { background: #910E19; color: #FEF9F1; padding: 20px; font-weight: 700; font-size: 1.1rem; text-align: center; }
            .reason-content { background: #910E19; padding: 25px; color: #FEF9F1; font-size: 1rem; line-height: 1.6; text-align: left; }
            .candidates-section { padding: 80px 20px; background-color: #013049; }
            .candidate-container { max-width: 1400px; margin: 0 auto 60px; position: relative; }
            .paslon-badge { background: #910E19; color: #FEF9F1; padding: 12px 30px; border-radius: 30px; font-weight: 700; font-size: 1.2rem; display: inline-block; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3); }
            .candidate-grid { display: grid; grid-template-columns: 380px 1fr; grid-template-rows: auto 1fr; gap: 40px; align-items: start; justify-content: center; padding: 0 40px; }
            .badge-wrapper { grid-column: 1; grid-row: 1; text-align: center; margin-bottom: -20px; }
            .candidate-photo-section { grid-column: 1; grid-row: 2; display: flex; justify-content: center; }
            .photo-name-card {
                background: #910E19; border-radius: 25px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
                text-align: center; position: relative; width: 300px;
                clip-path: polygon(25% 0%, 100% 0%, 100% 100%, 0% 100%, 0% 25%);
            }
            .photo-section { background: #910E19; padding: 40px 40px 30px 40px; display: flex; justify-content: center; align-items: center; }
            .name-social-section { background: #FEF9F1; padding: 15px 20px; color: #013049; border-radius: 0 0 25px 25px; }
            .candidate-photo-frame { width: 220px; height: 220px; border-radius: 50%; overflow: hidden; margin: 0 auto; flex-shrink: 0; }
            .candidate-photo { width: 100%; height: 100%; display: block; object-fit: cover; object-position: center top; transform: scale(1.04); }
            .candidate-name { font-weight: 900; font-size: 1.3rem; text-align: center; margin-bottom: 20px; color: #FEF9F1; padding: 0 20px; }
            .social-section { display: flex; align-items: center; justify-content: space-between; gap: 15px; width: 100%; }
            .arrow-left { font-size: 3.5rem; color: #910E19; font-weight: 900; line-height: 1; margin-top: -10px; }
            .social-icons-right { display: flex; gap: 8px; }
            .social-icon-img { height: 35px; width: auto; object-fit: contain; }
            .candidate-info { grid-column: 2; grid-row: 1 / 3; display: flex; flex-direction: column; gap: 25px; margin-top: 70px; }
            .info-card { background: transparent; border: 2px solid #FEF9F1; border-radius: 15px; overflow: hidden; margin-bottom: 20px; }
            .info-header { color: #FEF9F1; padding: 15px 25px; font-size: 1.5rem; font-weight: 700; text-align: left; border-bottom: 2px solid #FEF9F1; }
            .info-content { padding: 25px; color: #FEF9F1; font-size: 1rem; line-height: 1.7; text-align: left; }
            .info-content ol { padding-left: 20px; list-style: decimal; color: #FEF9F1; }
            .info-content li { margin-bottom: 10px; color: #FEF9F1; }
            .vote-section { text-align: center; padding: 60px 20px; background-color: #013049; }
            .vote-text { font-size: 1.3rem; color: #FEF9F1; margin-bottom: 30px; font-weight: 600; }
            .vote-button {
                background: #910E19; color: #FEF9F1; padding: 18px 40px; border-radius: 50px;
                font-size: 1.2rem; font-weight: 700; transition: all 0.3s ease; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .vote-button:hover { background: #FEF9F1; color: #910E19; transform: translateY(-3px); }
            .divider { height: 2px; background: #FEF9F1; border-radius: 5px; margin: 60px auto; width: 80%; max-width: 600px; }
            @keyframes bounce {
                0%, 20%, 53%, 80%, 100% { transform: translateY(0); }
                40%, 43% { transform: translateY(-10px); }
                70% { transform: translateY(-5px); }
            }
            @media (max-width: 768px) {
                .pemilu-header { padding: 28px 16px 36px; border-radius: 0 0 36px 36px; margin-bottom: 24px; }
                .pemilu-wrapper { padding: 24px 12px 40px; }
                .pemilu-title { font-size: var(--fp-m-pill-title, 1.125rem); padding: 10px 22px; margin: 0 0 12px; }
                .pemilu-subtitle { font-size: var(--fp-m-subtitle, 0.9375rem); margin-bottom: 16px; }
                .candidate-grid { display: flex; flex-direction: column; align-items: center; gap: 18px; padding: 0 12px; }
                .badge-wrapper { order: 1; margin-bottom: 0; width: 100%; }
                .candidate-photo-section { order: 2; width: 100%; display: flex; justify-content: center; }
                .photo-name-card { width: 240px; }
                .candidate-name { font-size: var(--fp-m-card-title, 0.9375rem); margin-bottom: 14px; }
                .candidate-info { order: 3; width: 100%; padding: 0 4px; margin-top: 0; gap: 16px; }
                .candidate-photo-frame { width: 170px; height: 170px; }
                .info-header { padding: 12px 16px; font-size: var(--fp-m-section-title, 1.25rem); }
                .info-content { padding: 16px; font-size: var(--fp-m-body, 0.875rem); line-height: 1.65; }
                .vote-section { padding: 36px 16px; }
                .vote-text { font-size: var(--fp-m-subtitle, 0.9375rem); margin-bottom: 18px; }
                .vote-button { padding: 12px 28px; font-size: var(--fp-m-body, 0.875rem); }
                .reasons-grid { grid-template-columns: 1fr; }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.pemilu-header [data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                    document.querySelectorAll('.pemilu-header [data-animate-left]').forEach((el) => {
                        el.classList.remove('opacity-0', '-translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                    document.querySelectorAll('.pemilu-header [data-animate-right]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                }, 300);
            });
        </script>
    @endpush
</x-frontpage.layout>
