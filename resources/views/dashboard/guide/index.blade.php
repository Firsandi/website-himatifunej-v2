<x-dashboard.layout title="Panduan" header="Panduan">
    <div class="space-y-6 max-w-5xl" x-data="{
        tab: @js($initialTab),
        section: @js($initialSection),
        copiedSop: false,
        waSopSummary: @js($waSopSummary),
        go(nextTab, nextSection = null) {
            this.tab = nextTab;
            if (nextSection) {
                this.section = nextSection;
            }
            const url = new URL(window.location.href);
            url.searchParams.set('tab', nextTab);
            if (nextTab === 'layanan' && this.section) {
                url.searchParams.set('section', this.section);
            } else {
                url.searchParams.delete('section');
            }
            window.history.replaceState({}, '', url);
            this.$nextTick(() => {
                document.getElementById('panduan-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        },
        copySop() {
            navigator.clipboard?.writeText(this.waSopSummary).then(() => {
                this.copiedSop = true;
                setTimeout(() => { this.copiedSop = false; }, 2500);
            });
        }
    }">
        <x-dashboard.page-header
            eyebrow="Buku Saku Pengurus HIMATIF"
            title="Panduan"
            description="Panduan mandiri lengkap per modul untuk seluruh alur kerja HIMATIF: mulai dari akun, plotting, jobdesk, arsip, rapat, publikasi 7 tahap, hingga layanan event.">
            <x-slot:actions>
                <form action="{{ route('dashboard.account.reset-tour') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                        Putar Ulang Tur Interaktif
                    </button>
                </form>
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- Kartu Pintar: Mulai dari Tugas Anda Saat Ini -->
        <section class="rounded-[28px] bg-[#0B2538] text-white p-5 sm:p-7 space-y-5 shadow-[0_18px_36px_-22px_rgba(11,37,56,0.55)]">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#8C2518] text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-white">
                        Mulai dari Tugas Anda
                    </div>
                    <h2 class="font-display text-xl sm:text-2xl font-extrabold leading-tight">
                        Pintasan Sesuai Peran Aktif Anda
                    </h2>
                    <p class="text-xs sm:text-sm text-[#C7D4DF] max-w-2xl leading-relaxed">
                        Sistem otomatis menampilkan ringkasan yang paling relevan dengan jabatan Anda saat ini. Seluruh tab modul di bawah tetap bisa dibuka kapan saja untuk mempelajari alur divisi lain.
                    </p>
                </div>
                <div class="flex flex-wrap gap-1.5 md:justify-end max-w-sm">
                    @foreach ($roleProfile['badges'] as $roleBadge)
                        <span class="px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold text-[#FAF5EB]">
                            {{ $roleBadge }}
                        </span>
                    @endforeach
                </div>
            </div>

            @php
                $quickTaskGridCols = match (min(4, max(2, count($roleProfile['quickTasks'])))) {
                    2 => 'lg:grid-cols-2',
                    3 => 'lg:grid-cols-3',
                    default => 'lg:grid-cols-4',
                };
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $quickTaskGridCols }} gap-3">
                @foreach ($roleProfile['quickTasks'] as $task)
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <span class="inline-block px-2 py-0.5 rounded-full bg-[#FAF5EB] text-[#0B2538] text-[10px] font-extrabold uppercase tracking-wider">
                                {{ $task['badge'] }}
                            </span>
                            <div class="font-display text-sm font-bold text-white leading-snug">{{ $task['title'] }}</div>
                            <p class="text-[11.5px] text-[#C7D4DF] leading-relaxed">{{ $task['desc'] }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button"
                                @click="go(@js($task['tab']), @js($task['section']))"
                                class="px-3 py-1.5 rounded-full bg-[#FAF5EB] hover:bg-white text-[#0B2538] text-[11px] font-bold cursor-pointer transition">
                                Baca Caranya
                            </button>
                            <a href="{{ $task['url'] }}"
                                class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-[#FAF5EB] text-[11px] font-semibold transition">
                                {{ $task['urlLabel'] }} &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Navigasi Tab Panduan -->
        @php
            $guideTabs = [
                ['id' => 'akun', 'label' => 'Akun & Notif', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                ['id' => 'plotting', 'label' => 'Plotting Proker', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['id' => 'proker', 'label' => 'Proker & Rapat', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['id' => 'publikasi', 'label' => 'Publikasi', 'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                ['id' => 'layanan', 'label' => 'Event & Layanan', 'icon' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z'],
            ];
            if ($canSeeSystemTab) {
                $guideTabs[] = ['id' => 'sistem', 'label' => 'Sistem & PEMTEK', 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'];
            }
        @endphp
        <div id="panduan-tabs" class="scroll-mt-6 overflow-x-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
            <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#EFE8DA] border border-[#DDD4C0]/70">
                @foreach ($guideTabs as $gt)
                    <button type="button" @click="{{ $gt['id'] === 'layanan' ? 'go(\'layanan\', section)' : 'go(\'' . $gt['id'] . '\')' }}"
                        class="inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer"
                        :class="tab === '{{ $gt['id'] }}' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $gt['icon'] }}" />
                        </svg>
                        <span>{{ $gt['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Tab 1: Akun, PWA & Notifikasi -->
        <div x-show="tab === 'akun'" class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
            <div>
                <h2 class="font-display text-xl font-bold text-[#0B2538]">Akun Kampus, Install App &amp; Notifikasi Push</h2>
                <p class="text-xs sm:text-sm text-[#5F6368] mt-1">Pastikan tiga hal dasar ini beres agar tidak ketinggalan jadwal rapat, plotting, atau revisi konten.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-[#5F6368]">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="dash-badge dash-badge-info">Semua Pengurus</span>
                        <div class="font-bold text-[#0B2538]">Cara 1: Google Email Kampus</div>
                    </div>
                    <p class="text-xs leading-relaxed">Klik <strong>Masuk dengan Google</strong> di halaman login memakai email kampus (<code>&lt;NIM&gt;@mail.unej.ac.id</code>) yang sudah didaftarkan PEMTEK. Email pribadi akan ditolak otomatis.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="dash-badge dash-badge-info">Semua Pengurus</span>
                        <div class="font-bold text-[#0B2538]">Cara 2: NIM + Password Pribadi</div>
                    </div>
                    <p class="text-xs leading-relaxed">Saat login pertama, selesaikan <strong>Aktivasi Akun</strong> dan buat password minimal 8 karakter (huruf besar, huruf kecil, dan angka). Selanjutnya Anda bisa login memakai NIM + password atau memakai fitur <em>Lupa Password</em>.</p>
                </div>
            </div>

            <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4 space-y-1.5 text-xs text-[#102332]">
                <div class="font-bold text-[#0B2538]">Avatar Internal vs Foto Resmi Website</div>
                <p class="text-[#5F6368] leading-relaxed">Foto avatar yang diunggah di menu <strong>Akun Saya</strong> hanya tampil di dalam dashboard internal dan <strong>tidak mengubah</strong> foto/video PDH resmi Anda di halaman publik <code>/pengurus</code>.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[#F2ECE0]">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-2">
                    <div class="font-bold text-sm text-[#0B2538]">Install Portal di HP (PWA)</div>
                    <ul class="text-xs text-[#5F6368] space-y-1.5 list-disc list-inside leading-relaxed">
                        <li><strong>Android (Chrome / Brave / Edge):</strong> Ketuk tombol <em>Install App</em> di kanan atas atau menu titik tiga &rarr; <em>Tambahkan ke layar utama / Install app</em>.</li>
                        <li><strong>iPhone / iPad (Safari):</strong> Ketuk ikon <em>Bagikan (Share)</em> &rarr; pilih <em>Tambah ke Layar Utama</em>.</li>
                    </ul>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-2">
                    <div class="font-bold text-sm text-[#0B2538]">Aktifkan Notifikasi Push (Web Push)</div>
                    <ul class="text-xs text-[#5F6368] space-y-1.5 list-disc list-inside leading-relaxed">
                        <li>Klik banner <strong>Aktifkan Notifikasi</strong> di bagian atas dashboard atau atur melalui menu lonceng <strong>Notifikasi</strong>, lalu pilih <em>Izinkan (Allow)</em>.</li>
                        <li><strong>Khusus pengguna Brave:</strong> Aktifkan dahulu <em>Use Google services for push messaging</em> di pengaturan Privacy &amp; Security Brave agar notifikasi masuk normal.</li>
                        <li><strong>Pengguna iPhone:</strong> Web Push aktif setelah portal ditambahkan ke Layar Utama melalui Safari (iOS 16.4+).</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Tab 2: Plotting Proker -->
        <div x-show="tab === 'plotting'" x-cloak class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
            <div>
                <h2 class="font-display text-xl font-bold text-[#0B2538]">Alur Plotting Kepanitiaan Proker</h2>
                <p class="text-xs sm:text-sm text-[#5F6368] mt-1">Pemilihan SIE kepanitiaan disesuaikan otomatis dengan masa periode dan jabatan tiap pengurus.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="dash-badge dash-badge-success">Pengurus Periode 1 - 2</span>
                        <h3 class="font-bold text-sm text-[#0B2538]">Plotting Mandiri (Pilih SIE)</h3>
                    </div>
                    <ol class="space-y-2.5 text-xs text-[#102332] list-decimal list-inside leading-relaxed">
                        <li>Buka menu <strong>Plotting Proker</strong> lalu cek status jadwal (Sedang Dibuka) serta batas pilihan sesuai aturan pemerataan.</li>
                        <li>Klik proker bertanda <strong>Plotting Terbuka</strong> untuk membaca gambaran kegiatan, sisa kuota tiap SIE, dan tupoksi utamanya.</li>
                        <li>Klik <strong>Pilih SIE</strong> (status <strong>Diajukan</strong>). Pembatalan mandiri hanya bisa dilakukan selama jadwal masih dibuka dan status belum <strong>Ditetapkan</strong>.</li>
                        <li>Setelah diverifikasi <strong>BPH Proker</strong> dan difinalisasi <strong>BPH Inti</strong>, status berubah menjadi <strong>Ditetapkan</strong> dan proker otomatis muncul di menu <strong>Proker Saya</strong>.</li>
                    </ol>
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-[11.5px] text-amber-900">
                        <strong>Catatan Periode ke-3:</strong> Pengurus yang sudah memasuki periode ke-3 tidak mengikuti plotting mandiri (menu otomatis disembunyikan). Pengurus lebih dari 3 periode dinonaktifkan otomatis lewat sinkronisasi periode tahunan.
                    </div>
                </div>

                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="dash-badge dash-badge-danger">BPH Inti &amp; BPH Umum</span>
                        <h3 class="font-bold text-sm text-[#0B2538]">Panel Plotting &amp; Penetapan BPH Proker</h3>
                    </div>
                    <ol class="space-y-2.5 text-xs text-[#102332] list-decimal list-inside leading-relaxed">
                        <li><strong>BPH Inti</strong> (Ketua Umum, Sekretaris, Bendahara) membuka menu <strong>Panel Plotting</strong> untuk mengatur jadwal buka/tutup window dan aturan pemerataan proker.</li>
                        <li>Atur daftar SIE preset umum (atau SIE khusus per proker), tetapkan <strong>BPH Proker</strong>, dan atur kuota internal tiap SIE.</li>
                        <li>Aktifkan toggle <strong>Buka Panitia Eksternal</strong> hanya pada proker yang menerima volunteer luar (proker internal-only akan otomatis menyembunyikan kuota eksternal).</li>
                        <li><strong>BPH Umum</strong> (Kadiv/Kasubdiv) memantau progres lewat <em>Mode Pantau</em>, <strong>BPH Proker</strong> memverifikasi pengajuan SIE, lalu <strong>BPH Inti</strong> mengklik <strong>Finalisasi</strong> setelah jadwal ditutup (tersedia tombol <em>Buka Kembali / Override BPH</em> bila perlu revisi).</li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Tab 3: Proker, Jobdesk, Arsip & Rapat -->
        <div x-show="tab === 'proker'" x-cloak class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
            <div>
                <h2 class="font-display text-xl font-bold text-[#0B2538]">Kelola Proker 4 Tab, Jobdesk, Arsip &amp; Rapat</h2>
                <p class="text-xs sm:text-sm text-[#5F6368] mt-1">Setiap proker memiliki satu ruang kerja terpadu agar dokumen, kepanitiaan, tugas, dan arsip tidak tercecer.</p>
            </div>

            <!-- Matriks Peran -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-neutral">Anggota SIE</span>
                    <div class="font-bold text-[#0B2538] pt-1">Pelaksana Tugas Divisi</div>
                    <p class="text-[#5F6368] leading-relaxed">Melihat jobdesk proker, mengumpulkan link dokumen atau unggah file privat pada divisinya, serta mengikuti jadwal rapat proker.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-info">CO Divisi</span>
                    <div class="font-bold text-[#0B2538] pt-1">Pengelola &amp; Reviewer Divisi</div>
                    <p class="text-[#5F6368] leading-relaxed">Tambah/impor jobdesk divisinya, review cepat <strong>ACC Selesai</strong> / <strong>Minta Revisi</strong>, serta tambah arsip fleksibel. CO Humas &amp; PDD terhubung ke Approval Publikasi.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-danger">BPH Proker</span>
                    <div class="font-bold text-[#0B2538] pt-1">Pengendali Penuh Proker</div>
                    <p class="text-[#5F6368] leading-relaxed">Kelola info &amp; pendaftaran, kepanitiaan + panitia eksternal, seluruh divisi jobdesk, 6 slot arsip inti, formulir, e-sertifikat proker, dan pengajuan publikasi Tahap 5.</p>
                </div>
            </div>

            <!-- 4 Tab -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="rounded-2xl border border-[#DDD4C0]/80 bg-white p-4 space-y-1.5">
                    <div class="font-extrabold text-[#0B2538]">Tab 1 - Info &amp; Pendaftaran</div>
                    <p class="text-[#5F6368] leading-relaxed">Perbarui deskripsi, Instagram, dan Contact Person. Bila proker sudah ditautkan ke HIMATIF Forms aktif, badge <strong>Buka</strong> di <code>/proker</code> dan kedua tombol <strong>Daftar Sekarang</strong> di halaman detail otomatis mengarah ke formulir tersebut (link eksternal hanya cadangan).</p>
                </div>
                <div class="rounded-2xl border border-[#DDD4C0]/80 bg-white p-4 space-y-1.5">
                    <div class="font-extrabold text-[#0B2538]">Tab 2 - Kepanitiaan &amp; Panitia Eksternal</div>
                    <p class="text-[#5F6368] leading-relaxed">Lihat susunan resmi dan tambahkan <strong>Panitia Eksternal</strong> (bila toggle di Panel Plotting aktif) lewat input satuan, paste teks, CSV, atau tarik dari HIMATIF Forms. Akun eksternal mendapat portal terisolasi 4 menu di <code>/dashboard/panitia</code> dan selalu dikunci di level Anggota SIE.</p>
                </div>
                <div class="rounded-2xl border border-[#DDD4C0]/80 bg-white p-4 space-y-1.5">
                    <div class="font-extrabold text-[#0B2538]">Tab 3 - Jobdesk, Upload Privat &amp; Transfer</div>
                    <p class="text-[#5F6368] leading-relaxed">Tugas dipisah per divisi dan tahap. Kumpulkan link Google Docs/Drive/Canva/Figma atau unggah file langsung ke penyimpanan <strong>privat</strong> (hanya bisa dibuka panitia berwenang). CO/BPH bisa impor lewat CSV/Google Sheets/Tempel Cepat atau memakai <strong>Salin Jobdesk dari Periode Lalu</strong>.</p>
                </div>
                <div class="rounded-2xl border border-[#DDD4C0]/80 bg-white p-4 space-y-1.5">
                    <div class="font-extrabold text-[#0B2538]">Tab 4 - Arsip &amp; Bank Referensi</div>
                    <p class="text-[#5F6368] leading-relaxed">Simpan 6 arsip inti (Proposal, RAB, LPJ, Notulensi, Dokumentasi, Sertifikat) dan arsip fleksibel lainnya (Skrip MC, ToR, Surat, Desain). Seluruh arsip otomatis menjadi referensi lintas periode di menu <strong>Bank Referensi Arsip</strong> (<code>/dashboard/arsip-proker</code>).</p>
                </div>
            </div>

            <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="space-y-1">
                    <div class="font-bold text-[#0B2538]">Jadwal Rapat &amp; Notulensi (<code>/dashboard/rapat</code>)</div>
                    <p class="text-[#5F6368] leading-relaxed">Jadwalkan rapat pengurus umum atau rapat proker tertentu, catat notulensi langsung, dan biarkan sistem mengirim reminder otomatis H-1 dan 1 jam sebelum rapat.</p>
                </div>
                <a href="{{ route('dashboard.meetings.index') }}" class="dash-btn-sm dash-btn-secondary shrink-0">Buka Jadwal Rapat &rarr;</a>
            </div>
        </div>

        <!-- Tab 4: Publikasi 7 Tahap & Timeline Share -->
        <div x-show="tab === 'publikasi'" x-cloak class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-bold text-[#0B2538]">SOP 7 Tahap Approval Publikasi &amp; Timeline Share</h2>
                    <p class="text-xs sm:text-sm text-[#5F6368] mt-1">Semua konsultasi konten dan booking tanggal upload wajib melalui Portal agar tidak tercecer di chat pribadi.</p>
                </div>
                <button type="button" @click="copySop()" class="dash-btn-sm dash-btn-secondary cursor-pointer">
                    <span x-text="copiedSop ? 'Ringkasan Tersalin!' : 'Salin Ringkasan SOP ke WA'"></span>
                </button>
            </div>

            <!-- 7 Tahap -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-danger">CO Humas Proker</span>
                    <div class="font-extrabold text-[#0B2538]">1. Skrip (CO Humas Proker)</div>
                    <p class="text-[#5F6368] leading-relaxed">Anggota atau CO menyusun skrip/caption, tetapi yang mengajukan &amp; mengonsulkan ke Medsos hanya <strong>CO Humas Proker</strong> (atau BPH Proker).</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-info">Subdivisi Medsos</span>
                    <div class="font-extrabold text-[#0B2538]">2. Review Skrip</div>
                    <p class="text-[#5F6368] leading-relaxed">Tim Medsos memeriksa bahasa, caption, dan CTA. Klik <strong>ACC</strong> untuk lanjut ke tahap desain atau kirim catatan revisi balik ke CO Humas.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-danger">CO PDD Proker</span>
                    <div class="font-extrabold text-[#0B2538]">3. Desain (CO PDD Proker)</div>
                    <p class="text-[#5F6368] leading-relaxed">Setelah skrip ACC, hanya <strong>CO PDD Proker</strong> yang menyetor dan mengonsulkan link Canva/Figma/Drive desain sesuai skrip yang telah disetujui.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-info">Subdivisi Medfo</span>
                    <div class="font-extrabold text-[#0B2538]">4. Review Visual Desain</div>
                    <p class="text-[#5F6368] leading-relaxed">Tim Medfo memeriksa kualitas visual dan kesesuaian brand guideline HIMATIF (ACC atau kirim catatan revisi ke CO PDD).</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-danger">Ketupel / BPH Proker</span>
                    <div class="font-extrabold text-[#0B2538]">5. Pengajuan ke BPH Umum</div>
                    <p class="text-[#5F6368] leading-relaxed">Ketua Pelaksana atau BPH Proker mengajukan desain yang sudah lolos Medfo kepada BPH Umum untuk persetujuan final.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <span class="dash-badge dash-badge-success">BPH Umum &amp; CO / Medsos</span>
                    <div class="font-extrabold text-emerald-700">6-7. ACC Final &amp; Sudah Tayang</div>
                    <p class="text-[#5F6368] leading-relaxed">Setelah BPH Umum ACC final, status menjadi <strong>Siap Tayang</strong>. Usai diunggah sesuai jadwal Timeline Share, CO atau Medsos menandai <strong>Sudah Tayang</strong>.</p>
                </div>
            </div>

            <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 leading-relaxed">
                <strong>Pengingat Otomatis &amp; Akses:</strong> Sistem mengirim reminder otomatis pada <strong>6 jam</strong>, <strong>24 jam</strong>, dan eskalasi <strong>48 jam</strong> (menghormati jam tenang 22.00-07.00 WIB). Anggota biasa non-CO tidak dapat membuat tiket maupun menandai tayang.
            </div>

            <!-- Timeline Share -->
            <div class="rounded-2xl bg-[#0B2538]/5 border border-[#DDD4C0] p-4 sm:p-5 space-y-3 text-xs text-[#102332]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-extrabold text-sm text-[#0B2538]">SOP Timeline Share (Instagram &amp; WhatsApp Story)</div>
                    @if (auth()->user()?->canAccessPublicationTickets())
                        <a href="{{ route('dashboard.publications.timeline.index') }}" class="dash-btn-sm dash-btn-primary">Buka Timeline Share &rarr;</a>
                    @endif
                </div>
                <ul class="list-disc list-inside space-y-1.5 text-[#5F6368] leading-relaxed">
                    <li>Seluruh jadwal upload wajib diajukan terlebih dahulu di menu <strong>Approval Publikasi &rarr; Timeline Share (IG &amp; WA)</strong> untuk mendapatkan <strong>ACC eksklusif dari Tim Medsos</strong> (BPH Umum memantau dalam mode pantau).</li>
                    <li>Berlaku untuk seluruh jenis konten: <strong>Share Story WhatsApp</strong> (pembagian divisi: BPH, LITBANG, PSDM, HUMAS, MEDIATEK), <strong>Feed</strong>, <strong>Story</strong>, dan <strong>Reels / TikTok</strong>.</li>
                    <li>Jadwal upload wajib diajukan maksimal <strong>H-5</strong> sebelum tanggal upload untuk mencegah bentrokan jadwal antar proker.</li>
                    <li>Konsultasi konten bersama Medsos dibatasi pukul <strong>07.00 - 21.00 WIB</strong>. Pada hari-H, <strong>CO Humas Proker</strong> melakukan reminder ke Medsos sesuai jadwal yang sudah di-ACC.</li>
                    <li><strong>Sinkronisasi Dua Arah:</strong> Setiap jadwal bisa ditautkan ke Tiket Approval 7 Tahap sehingga caption dan desain final yang sudah ACC dapat langsung dilihat, disalin, dan ditandai tayang dari Timeline Share.</li>
                </ul>
            </div>
        </div>

        <!-- Tab 5: Event & Layanan (Accordion) -->
        <div x-show="tab === 'layanan'" x-cloak class="space-y-3">
            <!-- Accordion: HIMATIF Forms -->
            <div class="dash-card rounded-3xl overflow-hidden">
                <button type="button" @click="section = (section === 'forms' ? '' : 'forms')"
                    class="w-full px-5 sm:px-6 py-4 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-[#FAF8F4] transition">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="dash-badge dash-badge-info">BPH / PEMTEK</span>
                        <span class="font-display text-base font-bold text-[#0B2538]">HIMATIF Forms (Formulir Pendaftaran &amp; Survei)</span>
                    </div>
                    <span class="text-xs font-bold text-[#8C2518]" x-text="section === 'forms' ? 'Tutup' : 'Lihat Detail'"></span>
                </button>
                <div x-show="section === 'forms'" x-cloak class="px-5 sm:px-6 pb-5 pt-1 border-t border-[#F2ECE0] space-y-3 text-xs text-[#5F6368] leading-relaxed">
                    <ol class="list-decimal list-inside space-y-1.5 text-[#102332]">
                        <li>Pilih template cepat (<em>Event</em>, <em>Oprek</em>, <em>Survei</em>, <em>Mode Pemilu</em>, atau <em>Form Kosong</em>) lalu susun pertanyaan di tab <strong>Pertanyaan</strong>.</li>
                        <li>Di tab <strong>Pengaturan</strong>, pilih <strong>Program Kerja</strong> terkait. Selama formulir berstatus aktif, badge <strong>Buka</strong> di <code>/proker</code> dan kedua tombol <strong>Daftar Sekarang</strong> di halaman detail proker otomatis mengarah ke <code>/f/{slug}</code>.</li>
                        <li>Atur jadwal buka-tutup (WIB), kuota responden, banner header, tema warna, serta webhook Google Sheets bila diperlukan.</li>
                        <li>Buka menu <strong>Respon</strong> untuk melihat grafik, mengunduh file lampiran responden dari penyimpanan <strong>privat</strong>, atau ekspor CSV / Excel / JSON / salin TSV.</li>
                    </ol>
                </div>
            </div>

            <!-- Accordion: E-Sertifikat Dinamis -->
            <div class="dash-card rounded-3xl overflow-hidden">
                <button type="button" @click="section = (section === 'sertifikat' ? '' : 'sertifikat')"
                    class="w-full px-5 sm:px-6 py-4 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-[#FAF8F4] transition">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="dash-badge dash-badge-info">PDD / BPH / PEMTEK</span>
                        <span class="font-display text-base font-bold text-[#0B2538]">E-Sertifikat Dinamis (HTML5 Canvas)</span>
                    </div>
                    <span class="text-xs font-bold text-[#8C2518]" x-text="section === 'sertifikat' ? 'Tutup' : 'Lihat Detail'"></span>
                </button>
                <div x-show="section === 'sertifikat'" x-cloak class="px-5 sm:px-6 pb-5 pt-1 border-t border-[#F2ECE0] space-y-3 text-xs text-[#5F6368] leading-relaxed">
                    <ol class="list-decimal list-inside space-y-1.5 text-[#102332]">
                        <li><strong>Tab 1 (Template &amp; Editor):</strong> Minta PDD menyiapkan gambar template kosong ukuran <strong>2000 x 1414 px</strong> (A4 Landscape, PNG/JPG maks 8 MB) memakai generator patokan transparan safe area. Unggah, lalu klik langsung canvas untuk memposisikan teks Nama, Peran, dan Nomor.</li>
                        <li><strong>Tab 2 (Terbitkan Sertifikat):</strong> Gunakan 1 dari 4 jalur cepat: <strong>1-Klik Tarik Panitia Proker</strong>, <strong>1-Klik Tarik Pengurus Periode</strong>, <strong>Impor Massal</strong> (CSV/teks), atau <strong>Tambah Satuan</strong> (bisa untuk peserta eksternal tanpa NIM).</li>
                        <li><strong>Tab 3 (Daftar &amp; Distribusi):</strong> Gunakan tombol <em>Salin Link</em>, hapus massal bila perlu, atau arahkan penerima ke portal publik <code>/sertifikat</code>. File PNG &amp; PDF dirender langsung di browser sehingga hemat storage server.</li>
                    </ol>
                </div>
            </div>

            <!-- Accordion: Pemilu HIMATIF -->
            <div class="dash-card rounded-3xl overflow-hidden">
                <button type="button" @click="section = (section === 'pemilu' ? '' : 'pemilu')"
                    class="w-full px-5 sm:px-6 py-4 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-[#FAF8F4] transition">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="dash-badge dash-badge-danger">Panitia Pemilu &amp; BPH</span>
                        <span class="font-display text-base font-bold text-[#0B2538]">Pemilu HIMATIF (Online, TPS Operator &amp; Kiosk)</span>
                    </div>
                    <span class="text-xs font-bold text-[#8C2518]" x-text="section === 'pemilu' ? 'Tutup' : 'Lihat Detail'"></span>
                </button>
                <div x-show="section === 'pemilu'" x-cloak class="px-5 sm:px-6 pb-5 pt-1 border-t border-[#F2ECE0] space-y-3 text-xs text-[#5F6368] leading-relaxed">
                    <ol class="list-decimal list-inside space-y-1.5 text-[#102332]">
                        <li>Pastikan data <strong>NIM Checker</strong> mahasiswa TI berstatus <strong>Aktif</strong> (pola <code>XX24101020XX</code>) sudah mutakhir.</li>
                        <li>Buat formulir konfirmasi mode pilih (Template <em>Mode Pemilu</em>) yang tertaut ke pemilu aktif. Responden otomatis masuk DPT (formulir publik tidak dapat menimpa mode pilih NIM yang sudah terdaftar).</li>
                        <li>Token email pemilih mode <strong>Online</strong> dikirim otomatis oleh scheduler H-1 jam sebelum voting.</li>
                        <li>Untuk pemilih <strong>Offline</strong>, gunakan panel <strong>TPS Operator</strong> (scan/cari NIM + QR Fast-Lane) untuk membuka <strong>Bilik Suara Kiosk</strong>. Bilik Kiosk otomatis terkunci di luar jam voting.</li>
                        <li>Pengumuman pemenang tampil otomatis 1 jam pasca voting (rincian angka tetap rahasia kecuali BPH/Admin mengaktifkan toggle publikasi suara).</li>
                    </ol>
                </div>
            </div>

            <!-- Accordion: iThings Marketplace -->
            <div class="dash-card rounded-3xl overflow-hidden">
                <button type="button" @click="section = (section === 'ithings' ? '' : 'ithings')"
                    class="w-full px-5 sm:px-6 py-4 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-[#FAF8F4] transition">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="dash-badge dash-badge-warning">Panitia iThings</span>
                        <span class="font-display text-base font-bold text-[#0B2538]">iThings Marketplace (Batch PO &amp; Pesanan)</span>
                    </div>
                    <span class="text-xs font-bold text-[#8C2518]" x-text="section === 'ithings' ? 'Tutup' : 'Lihat Detail'"></span>
                </button>
                <div x-show="section === 'ithings'" x-cloak class="px-5 sm:px-6 pb-5 pt-1 border-t border-[#F2ECE0] space-y-3 text-xs text-[#5F6368] leading-relaxed">
                    <ol class="list-decimal list-inside space-y-1.5 text-[#102332]">
                        <li>Kelola kategori, produk, galeri foto, rentang ukuran, dan tipe <strong>Ready Stock</strong> vs <strong>Pre-Order (Batch PO)</strong>.</li>
                        <li>Setiap checkout pembeli mengirim email konfirmasi pesanan otomatis dan menyediakan halaman pelacakan publik di <code>/ithings/lacak</code>.</li>
                        <li>Verifikasi bukti pembayaran dari penyimpanan <strong>privat</strong>, perbarui status pesanan (termasuk opsi <strong>Ambil Sendiri</strong> atau pengiriman kurir), lalu unduh <strong>Rekap Produksi CSV</strong>.</li>
                        <li>Pengelolaan kode promo dibatasi khusus Admin, PEMTEK, dan BPH Umum.</li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Tab 6: Sistem & PEMTEK (Khusus Admin / PEMTEK / BPH Umum) -->
        @if ($canSeeSystemTab)
            <div x-show="tab === 'sistem'" x-cloak class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="font-display text-xl font-bold text-[#0B2538]">Administrasi Sistem &amp; Operasional PEMTEK</h2>
                    <p class="text-xs sm:text-sm text-[#5F6368] mt-1">Tab ini hanya tampil untuk akun PEMTEK, BPH Umum, dan Admin darurat (<em>break-glass</em>).</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                        <div class="font-bold text-[#0B2538]">Periode, Divisi &amp; Keanggotaan</div>
                        <p class="text-[#5F6368] leading-relaxed">Pisahkan tab <strong>Pengurus</strong> vs <strong>Panitia Eksternal</strong>. Impor massal pengurus selalu membuat password acak aman. Jangan pernah mengelola akun <code>Admin</code> melalui web UI.</p>
                    </div>
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                        <div class="font-bold text-[#0B2538]">Master Proker, Site Settings &amp; Review Alumni</div>
                        <p class="text-[#5F6368] leading-relaxed">Atur proker aktif, timeline/galeri publik, berita (impor <code>.docx</code>/Google Docs), review alumni, dan konten halaman dinamis (tersanitasi otomatis lewat <code>HtmlSanitizer</code>).</p>
                    </div>
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                        <div class="font-bold text-[#0B2538]">NIM Checker &amp; Short URL</div>
                        <p class="text-[#5F6368] leading-relaxed">NIM Checker mendukung filter angkatan, update status AJAX instan, aksi massal, dan tombol 1-klik <strong>PDDikti</strong>. Short URL (<code>/s/{kode}</code>) mencatat klik otomatis.</p>
                    </div>
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                        <div class="font-bold text-[#0B2538]">Pantauan Adopsi &amp; Deploy cPanel</div>
                        <p class="text-[#5F6368] leading-relaxed">Gunakan <strong>Pantauan Adopsi</strong> saat rapat pleno untuk memonitor login, password NIM, kontak WA/IG, dan aktivasi <strong>Notif Push HP</strong>. Deploy produksi cukup jalankan <code>bash scripts/deploy-cpanel.sh</code> di cPanel.</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('dashboard.adoption.index') }}" class="dash-btn-sm dash-btn-primary">Buka Pantauan Adopsi &rarr;</a>
                    @if ($user->canManageSystem())
                        <a href="{{ route('dashboard.admin.users.index') }}" class="dash-btn-sm dash-btn-secondary">Kelola Anggota &rarr;</a>
                        <a href="{{ route('dashboard.admin.nim-records.index') }}" class="dash-btn-sm dash-btn-secondary">NIM Checker &rarr;</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-dashboard.layout>
