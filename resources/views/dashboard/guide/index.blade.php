<x-dashboard.layout title="Panduan Pengurus" header="Panduan Penggunaan Portal">
    <div class="space-y-6 max-w-5xl" x-data="{ tab: 'akun' }">
        <x-dashboard.page-header
            eyebrow="Buku Saku Pengurus HIMATIF"
            title="Panduan Portal Internal"
            description="Ringkasan alur kerja HIMATIF mulai dari login, plotting kepanitiaan, setor jobdesk, hingga ACC publikasi dan install aplikasi di HP.">
            <x-slot:actions>
                <form action="{{ route('dashboard.account.reset-tour') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                        Putar Ulang Tur Interaktif
                    </button>
                </form>
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- Navigasi Tab Panduan -->
        <div class="overflow-x-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
            <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
                <button type="button" @click="tab = 'akun'"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer"
                    :class="tab === 'akun' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'">
                    1. Login &amp; Akun
                </button>
                <button type="button" @click="tab = 'plotting'"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer"
                    :class="tab === 'plotting' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'">
                    2. Plotting Proker
                </button>
                <button type="button" @click="tab = 'jobdesk'"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer"
                    :class="tab === 'jobdesk' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'">
                    3. Jobdesk Proker
                </button>
                <button type="button" @click="tab = 'publikasi'"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer"
                    :class="tab === 'publikasi' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'">
                    4. Approval Publikasi
                </button>
                <button type="button" @click="tab = 'pwa'"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer"
                    :class="tab === 'pwa' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'">
                    5. Install App di HP
                </button>
            </div>
        </div>

        <!-- Tab 1: Login & Akun -->
        <div x-show="tab === 'akun'" class="dash-card rounded-3xl p-6 space-y-4">
            <h2 class="font-display text-xl font-bold text-[#0B2538]">Cara Login &amp; Mengelola Akun Pribadi</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-[#5F6368]">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <div class="font-bold text-[#0B2538]">Cara 1: Masuk dengan Google Kampus</div>
                    <p class="text-xs leading-relaxed">Klik tombol <strong>Masuk dengan Google</strong> di halaman login menggunakan email kampus (<code>@mail.unej.ac.id</code>) yang sudah didaftarkan PEMTEK.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <div class="font-bold text-[#0B2538]">Cara 2: Login Pakai NIM + Password</div>
                    <p class="text-xs leading-relaxed">Setelah mengatur password pribadi di Wizard Sambutan atau menu <strong>Akun Saya</strong>, Anda cukup ketik NIM dan password untuk masuk kapan saja.</p>
                </div>
            </div>
            <p class="text-xs text-[#5F6368] bg-amber-50 border border-amber-200 rounded-2xl p-4 text-amber-900">
                <strong>Catatan Foto Profil:</strong> Avatar yang Anda unggah di menu <em>Akun Saya</em> khusus untuk tampilan dashboard internal dan tidak mengubah foto/video resmi PDH Anda di website publik.
            </p>
        </div>

        <!-- Tab 2: Plotting Proker -->
        <div x-show="tab === 'plotting'" x-cloak class="dash-card rounded-3xl p-6 space-y-4">
            <h2 class="font-display text-xl font-bold text-[#0B2538]">Alur Plotting Kepanitiaan Proker</h2>
            <ol class="space-y-3 text-sm text-[#102332]">
                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <strong>1. Cek Jadwal &amp; Kuota:</strong> Buka menu <em>Plotting Proker</em> untuk melihat proker yang membuka pemilihan mandiri serta sisa kuota tiap divisi (SIE).
                </li>
                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <strong>2. Pilih Divisi (SIE):</strong> Klik <em>Lihat Detail &amp; Divisi</em> pada kartu proker, baca daftar jobdesknya, lalu klik <em>Pilih SIE</em>. Sistem otomatis menjaga aturan pemerataan.
                </li>
                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <strong>3. Finalisasi BPH Umum:</strong> Setelah masa plotting ditutup dan difinalisasi, status kepanitiaan berubah menjadi <strong>Ditetapkan</strong> dan menu <em>Kelola Proker</em> otomatis terbuka.
                </li>
            </ol>
        </div>

        <!-- Tab 3: Jobdesk -->
        <div x-show="tab === 'jobdesk'" x-cloak class="dash-card rounded-3xl p-6 space-y-4">
            <h2 class="font-display text-xl font-bold text-[#0B2538]">Mengelola &amp; Menyetor Jobdesk Proker</h2>
            <ul class="space-y-3 text-sm text-[#102332]">
                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <strong>Per Divisi &amp; Tahap:</strong> Jobdesk dipisahkan per tab divisi (Acara, Humas, PDD, Perlengkapan, dll.) dan dikelompokkan berdasarkan tahap kegiatan agar mudah dipantau Ketua Pelaksana &amp; CO.
                </li>
                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <strong>Setor Link Dokumen:</strong> Cukup tempel link Google Docs, Sheets, Drive, Canva, atau Figma pada tombol <em>+ Link &amp; Catatan</em>. File berat tetap tersimpan aman di Google Drive HIMATIF.
                </li>
                <li class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <strong>Impor Cepat dari Spreadsheet:</strong> BPH Proker / CO bisa mengimpor daftar jobdesk lama langsung lewat link CSV Google Sheets atau fitur <em>Tempel Cepat</em>.
                </li>
            </ul>
        </div>

        <!-- Tab 4: Approval Publikasi -->
        <div x-show="tab === 'publikasi'" x-cloak class="dash-card rounded-3xl p-6 space-y-4">
            <h2 class="font-display text-xl font-bold text-[#0B2538]">SOP 7 Tahap Approval Publikasi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <div class="font-extrabold text-[#8C2518]">1. Skrip (CO Humas Proker)</div>
                    <p class="text-[#5F6368] mt-1">Anggota atau CO Humas proker menyusun skrip/caption, tetapi yang mengajukan &amp; mengonsulkan ke Medsos hanya <strong>CO Humas Proker</strong>.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <div class="font-extrabold text-[#0B2538]">2. Review Medsos</div>
                    <p class="text-[#5F6368] mt-1">Kasubdiv / Tim Medsos ACC skrip atau kirim catatan revisi balik ke CO Humas Proker.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <div class="font-extrabold text-[#8C2518]">3. Desain (CO PDD Proker)</div>
                    <p class="text-[#5F6368] mt-1">Anggota atau CO PDD proker membuat desain sesuai skrip ACC, lalu hanya <strong>CO PDD Proker</strong> yang setor &amp; konsul link Canva/Figma/Drive ke Medfo.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <div class="font-extrabold text-[#0B2538]">4. Review Medfo</div>
                    <p class="text-[#5F6368] mt-1">Tim Medfo cek kualitas visual &amp; brand guideline HIMATIF (ACC atau revisi).</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <div class="font-extrabold text-[#8C2518]">5. Pengajuan Ketua Pelaksana</div>
                    <p class="text-[#5F6368] mt-1">Ketua Pelaksana mengajukan desain lolos Medfo ke BPH Umum untuk ACC final.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4">
                    <div class="font-extrabold text-emerald-700">6–7. ACC BPH Umum &amp; Tayang</div>
                    <p class="text-[#5F6368] mt-1">Setelah BPH Umum ACC final, konten siap diunggah dan ditandai <em>Sudah Tayang</em>.</p>
                </div>
            </div>

            <div class="mt-4 rounded-2xl bg-[#0B2538]/5 border border-[#DDD4C0] p-4 space-y-2 text-xs text-[#102332]">
                <div class="font-extrabold text-[#0B2538]">SOP Timeline Share (Instagram &amp; WhatsApp Story)</div>
                <ul class="list-disc list-inside space-y-1 text-[#5F6368]">
                    <li>Seluruh jadwal upload wajib diajukan terlebih dahulu melalui menu <strong>Approval Publikasi &rarr; Timeline Share (IG &amp; WA)</strong> untuk mendapatkan ACC Medsos.</li>
                    <li>Berlaku untuk seluruh jenis konten: <strong>Share Story WhatsApp</strong> (pembagian divisi: BPH, LITBANG, PSDM, HUMAS, MEDIATEK), <strong>Feed</strong>, <strong>Story</strong>, dan <strong>Reels / TikTok</strong>.</li>
                    <li>Jadwal upload wajib diajukan maksimal <strong>H-5</strong> sebelum tanggal upload untuk menghindari bentrokan jadwal antar proker.</li>
                    <li>Konsultasi konten bersama Medsos dibatasi pukul <strong>07.00–21.00 WIB</strong>. Pada hari-H, CO Humas Proker melakukan reminder ke Medsos sesuai jadwal yang telah di-ACC.</li>
                </ul>
            </div>
        </div>

        <!-- Tab 5: Install PWA -->
        <div x-show="tab === 'pwa'" x-cloak class="dash-card rounded-3xl p-6 space-y-4">
            <h2 class="font-display text-xl font-bold text-[#0B2538]">Cara Install Portal HIMATIF di HP (PWA)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-[#5F6368]">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <div class="font-bold text-[#0B2538]">Android (Chrome / Brave / Edge)</div>
                    <p class="text-xs leading-relaxed">Buka portal di browser, klik tombol <strong>Install App</strong> di pojok kanan atas atau ketuk ikon titik tiga &rarr; <strong>Tambahkan ke layar utama / Install app</strong>.</p>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-1.5">
                    <div class="font-bold text-[#0B2538]">iPhone / iPad (Safari)</div>
                    <p class="text-xs leading-relaxed">Buka portal lewat Safari, ketuk ikon <strong>Bagikan (Share)</strong> di bawah layar &rarr; pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.</p>
                </div>
            </div>
        </div>
    </div>
</x-dashboard.layout>
