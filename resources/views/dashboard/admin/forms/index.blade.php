<x-dashboard.layout title="Formulir" header="Formulir HIMATIF">
    <x-dashboard.page-header
        eyebrow="Layanan Internal"
        title="Formulir"
        description="Buat formulir pendaftaran kegiatan, kuesioner, dan pantau responden langsung dari dashboard.">
        <x-slot:actions>
            <x-dashboard.help-button
                eyebrow="Panduan HIMATIF Forms"
                title="Membuat & Menautkan Formulir Publik"
                summary="Formulir di sini otomatis terhubung ke tombol Daftar Sekarang di halaman proker publik."
                guide-tab="layanan"
                guide-section="forms"
                :steps="[
                    ['role' => 'BPH / PEMTEK', 'title' => 'Pilih Template atau Form Kosong', 'detail' => 'Gunakan template siap pakai (Event, Oprek, Survei, atau Mode Pemilu) lalu susun pertanyaan di tab Pertanyaan.'],
                    ['role' => 'BPH / PEMTEK', 'title' => 'Tautkan ke Proker di Tab Pengaturan', 'detail' => 'Pilih Program Kerja agar badge Buka dan kedua tombol Daftar Sekarang di /proker otomatis mengarah ke /f/{slug} tanpa isi link eksternal.'],
                    ['role' => 'BPH / PEMTEK', 'title' => 'Kelola Respon & Ekspor Data', 'detail' => 'Pantau grafik ringkasan, unduh lampiran file responden secara privat, ekspor CSV/Excel/JSON/TSV, atau hubungkan webhook Google Sheets.'],
                ]"
                :tips="[
                    'File unggahan responden disimpan di penyimpanan privat dan hanya bisa dibuka oleh pengelola formulir yang berwenang.',
                    'Untuk formulir DPT Pemilu, hanya panitia dengan izin kelola Pemilu yang dapat menautkan election_id.',
                ]" />
        </x-slot:actions>
    </x-dashboard.page-header>

    <div x-data="{ copiedSlug: null }" class="space-y-6">
        <!-- Template Gallery (Google Forms Home Style) -->
        <div class="dash-card rounded-[32px] p-6">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-extrabold text-[#0B2538]">Mulai Formulir Baru</h3>
                    <p class="text-xs text-[#5F6368]">Pilih dari template siap pakai atau mulai dari formulir kosong.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'blank']) }}"
                    class="group rounded-xl border-2 border-dashed border-slate-300 hover:border-[#8C2518] bg-[#FAF5EB]/70 hover:bg-white p-4 transition">
                    <div class="w-9 h-9 rounded-lg bg-[#8C2518]/10 text-[#8C2518] font-extrabold text-lg flex items-center justify-center mb-2">+</div>
                    <div class="text-sm font-bold text-[#102332] group-hover:text-[#8C2518]">Form Kosong</div>
                    <div class="text-xs text-[#5F6368] mt-0.5">Susun pertanyaan bebas dari awal.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'pemilu']) }}"
                    class="group rounded-xl border border-[#DDD4C0]/70 hover:border-[#0B2538] bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-[#0B2538] mb-3"></div>
                    <div class="text-sm font-bold text-[#102332] group-hover:text-[#0B2538]">Mode Pemilu (Online/TPS)</div>
                    <div class="text-xs text-[#5F6368] mt-0.5">Sinkron otomatis NIM &amp; mode pilih ke DPT Pemilu.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'event']) }}"
                    class="group rounded-xl border border-[#DDD4C0]/70 hover:border-[#8C2518] bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-[#8C2518] mb-3"></div>
                    <div class="text-sm font-bold text-[#102332] group-hover:text-[#8C2518]">Pendaftaran Event</div>
                    <div class="text-xs text-[#5F6368] mt-0.5">Nama, NIM, Email, Angkatan, Upload KTM.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'oprek']) }}"
                    class="group rounded-xl border border-[#DDD4C0]/70 hover:border-[#0B2538] bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-[#0B2538] mb-3"></div>
                    <div class="text-sm font-bold text-[#102332] group-hover:text-[#0B2538]">Open Recruitment</div>
                    <div class="text-xs text-[#5F6368] mt-0.5">Divisi, keahlian, motivasi, upload CV.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'survei']) }}"
                    class="group rounded-xl border border-[#DDD4C0]/70 hover:border-teal-700 bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-teal-700 mb-3"></div>
                    <div class="text-sm font-bold text-[#102332] group-hover:text-teal-700">Survei &amp; Aspirasi</div>
                    <div class="text-xs text-[#5F6368] mt-0.5">Skala kepuasan, minat topik, masukan.</div>
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <x-dashboard.filter-bar
            :action="route('dashboard.admin.forms.index')"
            :search-value="$search"
            search-placeholder="Cari judul atau kode formulir..."
            :reset-url="route('dashboard.admin.forms.index')"
            :active-count="$prokerId ? 1 : 0">
            <div>
                <label class="dash-label">Program Kerja</label>
                <select name="proker_id" class="dash-select w-full">
                    <option value="">Semua Proker / Mandiri</option>
                    @foreach ($prokers as $proker)
                        <option value="{{ $proker->id }}" @selected((string) $prokerId === (string) $proker->id)>
                            {{ $proker->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </x-dashboard.filter-bar>

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3 mb-4">
            @forelse ($forms as $form)
                @php
                    $status = $form->statusLabel();
                    $publicUrl = $form->publicUrl();
                    $badgeClass = match ($status) {
                        'Dibuka' => 'bg-emerald-100 text-emerald-700',
                        'Belum Dibuka' => 'bg-amber-100 text-amber-800',
                        'Kuota Penuh' => 'bg-red-100 text-red-700',
                        default => 'bg-slate-100 text-[#5F6368]',
                    };
                @endphp
                <div class="dash-card p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0" style="background: {{ $form->accent_color ?? '#8C2518' }}"></span>
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-[#102332] leading-snug">{{ $form->title }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="text-[11px] text-[#5F6368]">{{ $form->fields_count }} pertanyaan</span>
                                    @if ($form->proker)
                                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                                            Proker: {{ $form->proker->name }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $badgeClass }}">{{ $status }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-2 rounded-xl bg-[#FAF5EB] px-3 py-2 border border-[#DDD4C0]/60">
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                            class="font-mono text-xs font-bold text-[#8C2518] hover:underline truncate">
                            /f/{{ $form->slug }}
                        </a>
                        <button type="button"
                            @click="navigator.clipboard.writeText('{{ $publicUrl }}'); copiedSlug = '{{ $form->slug }}'; setTimeout(() => { if (copiedSlug === '{{ $form->slug }}') copiedSlug = null; }, 2000)"
                            class="px-2.5 py-1 rounded-lg bg-white border border-[#DDD4C0] text-[#0B2538] text-[11px] font-bold shrink-0 cursor-pointer">
                            <span x-show="copiedSlug !== '{{ $form->slug }}'">Salin</span>
                            <span x-show="copiedSlug === '{{ $form->slug }}'" x-cloak class="text-emerald-700">Tersalin!</span>
                        </button>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#F2ECE0]">
                        <a href="{{ route('dashboard.admin.forms.responses', $form) }}"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-50 text-sky-800 text-xs font-bold">
                            {{ $form->submissions_count }}@if($form->max_responses) / {{ $form->max_responses }}@endif Respon
                        </a>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('dashboard.admin.forms.edit', $form) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                            <form action="{{ route('dashboard.admin.forms.destroy', $form) }}" method="POST" class="inline"
                                data-confirm="Hapus formulir ini beserta seluruh jawabannya?">
                                @csrf @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="dash-card p-6 text-center text-sm text-[#5F6368]">
                    Belum ada formulir. Pilih salah satu template di atas untuk memulai.
                </div>
            @endforelse
        </div>

        <!-- Forms Table (Desktop >= md) -->
        <div class="hidden md:block dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th">Formulir</th>
                            <th class="dash-th">Link Publik</th>
                            <th class="dash-th">Responden</th>
                            <th class="dash-th">Status</th>
                            <th class="dash-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($forms as $form)
                            @php
                                $status = $form->statusLabel();
                                $publicUrl = $form->publicUrl();
                                $badgeClass = match ($status) {
                                    'Dibuka' => 'bg-emerald-100 text-emerald-700',
                                    'Belum Dibuka' => 'bg-amber-100 text-amber-800',
                                    'Kuota Penuh' => 'bg-red-100 text-red-700',
                                    default => 'bg-slate-100 text-[#5F6368]',
                                };
                            @endphp
                            <tr class="hover:bg-[#F2ECE0]/60/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0" style="background: {{ $form->accent_color ?? '#8C2518' }}"></span>
                                        <div>
                                            <div class="font-bold text-[#102332]">{{ $form->title }}</div>
                                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                                <span class="text-[11px] text-[#5F6368]">{{ $form->fields_count }} pertanyaan</span>
                                                @if ($form->proker)
                                                    <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                                                        Proker: {{ $form->proker->name }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                                            class="font-mono text-xs font-bold text-[#8C2518] hover:underline">
                                            /f/{{ $form->slug }}
                                        </a>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $publicUrl }}'); copiedSlug = '{{ $form->slug }}'; setTimeout(() => { if (copiedSlug === '{{ $form->slug }}') copiedSlug = null; }, 2000)"
                                            class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-[#102332] text-[11px] font-bold cursor-pointer">
                                            <span x-show="copiedSlug !== '{{ $form->slug }}'">Salin</span>
                                            <span x-show="copiedSlug === '{{ $form->slug }}'" x-cloak class="text-emerald-700">Tersalin!</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('dashboard.admin.forms.responses', $form) }}"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 text-xs font-bold">
                                        {{ $form->submissions_count }}@if($form->max_responses) / {{ $form->max_responses }}@endif Respon
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">{{ $status }}</span>
                                </td>
                                <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                    <a href="{{ route('dashboard.admin.forms.responses', $form) }}" class="dash-btn-sm dash-btn-secondary">Respon</a>
                                    <a href="{{ route('dashboard.admin.forms.edit', $form) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                    <form action="{{ route('dashboard.admin.forms.destroy', $form) }}" method="POST" class="inline"
                                        data-confirm="Hapus formulir ini beserta seluruh jawabannya?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-[#5F6368]">
                                    Belum ada formulir. Pilih salah satu template di atas untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$forms" />
    </div>
</x-dashboard.layout>
