<x-dashboard.layout :title="$form->exists ? 'Edit Formulir' : 'Buat Formulir'" :header="$form->exists ? 'Form Builder' : 'Buat Formulir Baru'">
    <div class="max-w-4xl mx-auto"
        x-data="formBuilder({{ \Illuminate\Support\Js::from($initialFields) }}, {{ \Illuminate\Support\Js::from($fieldTypes) }}, {{ \Illuminate\Support\Js::from($electionRoles) }}, {{ \Illuminate\Support\Js::from((string) old('accent_color', $form->accent_color ?? '#8C2518')) }}, {{ \Illuminate\Support\Js::from($form->banner_image ? asset('storage/' . $form->banner_image) : '') }}, {{ \Illuminate\Support\Js::from((string) old('election_id', $form->election_id ?? '')) }}, {{ \Illuminate\Support\Js::from((string) old('proker_id', $form->proker_id ?? '')) }}, {{ \Illuminate\Support\Js::from($prokerMeta) }}, {{ \Illuminate\Support\Js::from($canManagePemilu) }}, {{ \Illuminate\Support\Js::from((string) ($defaultElectionId ?? '')) }}, {{ \Illuminate\Support\Js::from((string) old('opens_at', $form->opens_at?->format('Y-m-d\TH:i') ?? '')) }}, {{ \Illuminate\Support\Js::from((string) old('closes_at', $form->closes_at?->format('Y-m-d\TH:i') ?? '')) }})">

        <!-- Top Workspace Bar (Google Forms 3-Tab Header) -->
        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm px-5 py-3 mb-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.admin.forms.index') }}"
                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#102332] text-xs font-bold">
                    &larr; Daftar
                </a>
                <div class="flex items-center bg-slate-100 p-1 rounded-xl text-xs font-bold">
                    <button type="button" @click="activeTab = 'questions'"
                        :class="activeTab === 'questions' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                        class="px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        Pertanyaan (<span x-text="fields.length"></span>)
                    </button>
                    <button type="button" @click="activeTab = 'settings'"
                        :class="activeTab === 'settings' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368] hover:text-[#102332]'"
                        class="px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        Pengaturan
                    </button>
                    @if ($form->exists)
                        <a href="{{ route('dashboard.admin.forms.responses', $form) }}"
                            class="px-3.5 py-1.5 rounded-lg text-[#5F6368] hover:text-[#102332] transition">
                            Respon ({{ $form->submissions_count ?? 0 }})
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($form->exists)
                    <a href="{{ $form->publicUrl() }}" target="_blank" rel="noopener noreferrer"
                        class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-[#F2ECE0]/60 text-[#102332] text-xs font-bold">
                        Pratinjau &nearr;
                    </a>
                @endif
                <button type="button" @click="$refs.mainForm.requestSubmit()"
                    class="px-4 py-1.5 rounded-xl text-white text-xs font-bold cursor-pointer shadow-xs transition"
                    :style="'background:' + accentColor">
                    Simpan Formulir
                </button>
            </div>
        </div>

        <form x-ref="mainForm"
            action="{{ $form->exists ? route('dashboard.admin.forms.update', $form) : route('dashboard.admin.forms.store') }}"
            method="POST" enctype="multipart/form-data" @submit="syncJson()" class="space-y-5">
            @csrf
            @if ($form->exists) @method('PUT') @endif
            <input type="hidden" name="fields_json" x-ref="fieldsJson">

            <!-- TAB 1: PERTANYAAN -->
            <div x-show="activeTab === 'questions'" class="space-y-4">
                <!-- Title & Description Card -->
                <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm overflow-hidden">
                    <div class="h-3 transition-colors" :style="'background:' + accentColor"></div>

                    <!-- Banner Header Preview & Quick Upload -->
                    <div class="relative bg-slate-100 border-b border-[#DDD4C0]/70">
                        <template x-if="bannerPreview">
                            <img :src="bannerPreview" alt="Banner Formulir" class="w-full h-44 object-cover">
                        </template>
                        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-2.5 bg-[#F2ECE0]/80">
                            <span class="text-xs font-semibold text-[#5F6368]" x-text="bannerPreview ? 'Banner header terpasang' : 'Belum ada banner header (opsional)'"></span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="$refs.bannerInput.click()"
                                    class="px-3 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-bold text-[#102332] cursor-pointer">
                                    <span x-text="bannerPreview ? 'Ganti Banner' : '+ Tambah Banner'"></span>
                                </button>
                                <button type="button" x-show="bannerPreview" x-cloak @click="clearBanner()"
                                    class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700 cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 space-y-3">
                        <input type="text" name="title" value="{{ old('title', $form->title) }}" required
                            placeholder="Judul Formulir Tanpa Judul"
                            class="w-full text-2xl font-extrabold text-[#102332] border-0 border-b border-[#DDD4C0]/70 focus:border-[#0B2538] focus:outline-none pb-2 bg-transparent">
                        @error('title') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                        <textarea name="description" rows="2" placeholder="Deskripsi formulir (opsional)..."
                            class="w-full text-sm text-[#5F6368] border-0 border-b border-[#F2ECE0] focus:border-slate-300 focus:outline-none bg-transparent resize-none">{{ old('description', $form->description) }}</textarea>
                    </div>
                </div>

                <!-- Question Cards -->
                <template x-for="(field, index) in fields" :key="field._key">
                    <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-5 space-y-4 transition"
                        :style="'border-left: 4px solid ' + accentColor">
                        <div class="flex flex-col md:flex-row gap-3">
                            <div class="flex-1">
                                <input type="text" x-model="field.label" required
                                    :placeholder="'Pertanyaan #' + (index + 1)"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-bold text-[#102332]">
                            </div>
                            <div class="w-full md:w-52">
                                <select x-model="field.type" @change="onTypeChange(field)"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-[#F2ECE0]/60 font-semibold text-[#102332]">
                                    <template x-for="(typeLabel, typeKey) in fieldTypes" :key="typeKey">
                                        <option :value="typeKey" x-text="typeLabel"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <input type="text" x-model="field.description" placeholder="Keterangan / petunjuk pengisian (opsional)"
                            class="w-full rounded-lg border border-[#DDD4C0]/70 bg-[#FAF5EB]/70 px-3 py-1.5 text-xs text-[#5F6368]">

                        <!-- Visual Field Preview / Options Editor -->
                        <template x-if="['radio', 'checkbox', 'select'].includes(field.type)">
                            <div class="rounded-xl bg-[#F2ECE0]/60 border border-[#DDD4C0]/70 p-4 space-y-2">
                                <template x-for="(opt, optIndex) in field.options" :key="optIndex">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-4 h-4 shrink-0 border border-slate-400 flex items-center justify-center text-[10px] text-slate-400"
                                            :class="field.type === 'radio' ? 'rounded-full' : (field.type === 'checkbox' ? 'rounded' : 'border-0 font-mono')"
                                            x-text="field.type === 'select' ? (optIndex + 1) + '.' : ''"></span>
                                        <input type="text" x-model="field.options[optIndex]" placeholder="Tulis opsi..."
                                            class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                                        <button type="button" @click="removeOption(field, optIndex)"
                                            class="px-2 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">✕</button>
                                    </div>
                                </template>
                                <button type="button" @click="addOption(field)"
                                    class="mt-1 px-3 py-1.5 rounded-lg border border-dashed border-slate-400 text-[#102332] hover:bg-white text-xs font-bold cursor-pointer">
                                    + Tambah Opsi
                                </button>
                            </div>
                        </template>

                        <template x-if="field.type === 'short_text' || field.type === 'email' || field.type === 'number'">
                            <div class="border-b border-dashed border-slate-300 pb-1.5 text-xs text-slate-400 w-2/3">
                                Teks jawaban singkat...
                            </div>
                        </template>

                        <template x-if="field.type === 'long_text'">
                            <div class="border-b border-dashed border-slate-300 pb-3 text-xs text-slate-400">
                                Teks jawaban panjang (paragraf)...
                            </div>
                        </template>

                        <template x-if="field.type === 'date'">
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-dashed border-slate-300 text-xs text-slate-400">
                                dd / mm / yyyy
                            </div>
                        </template>

                        <template x-if="field.type === 'file'">
                            <div class="rounded-xl bg-sky-50 border border-dashed border-sky-300 px-4 py-2.5 text-xs text-sky-800">
                                Responden mengunggah file (PDF, gambar, dokumen) maksimal <strong>5 MB</strong>.
                            </div>
                        </template>

                        <!-- Card Action Bar -->
                        <div class="pt-3 border-t border-[#F2ECE0] flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#102332] cursor-pointer">
                                    <input type="checkbox" x-model="field.is_required" class="rounded border-slate-300 text-[#8C2518]">
                                    <span>Wajib Diisi</span>
                                </label>
                                <div x-show="isPemiluMode" x-cloak class="flex items-center gap-1.5">
                                    <span class="text-[11px] font-bold text-[#0B2538]">Pemilu:</span>
                                    <select x-model="field.election_role" data-preserve-bg
                                        class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-[#0B2538]">
                                        <template x-for="(roleLabel, roleKey) in electionRoles" :key="roleKey">
                                            <option :value="roleKey" x-text="roleLabel"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="moveUp(index)" :disabled="index === 0"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 disabled:opacity-40 text-[#102332] text-xs font-bold cursor-pointer">↑</button>
                                <button type="button" @click="moveDown(index)" :disabled="index === fields.length - 1"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 disabled:opacity-40 text-[#102332] text-xs font-bold cursor-pointer">↓</button>
                                <button type="button" @click="duplicateField(index)"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#102332] text-xs font-bold cursor-pointer">Duplikat</button>
                                <button type="button" @click="removeField(index)" :disabled="fields.length <= 1"
                                    class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 disabled:opacity-40 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="flex items-center justify-between pt-2">
                    <button type="button" @click="addField()"
                        class="px-5 py-2.5 rounded-xl border-2 border-dashed border-[#0B2538] text-[#0B2538] hover:bg-[#0B2538] hover:text-white text-sm font-bold cursor-pointer transition">
                        + Tambah Pertanyaan
                    </button>
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl text-white text-sm font-bold cursor-pointer shadow-sm transition"
                        :style="'background:' + accentColor">
                        Simpan Formulir
                    </button>
                </div>
            </div>

            <!-- TAB 2: PENGATURAN -->
            <div x-show="activeTab === 'settings'" x-cloak class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-5">
                <h3 class="text-base font-extrabold text-[#0B2538]">Pengaturan Formulir &amp; Tampilan</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1.5">Tautkan ke Program Kerja (Opsional)</label>
                        <select name="proker_id" x-model="prokerId" @change="onProkerChange()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option value="">-- Formulir Mandiri (Tanpa Proker) --</option>
                            @foreach ($prokers as $proker)
                                <option value="{{ $proker->id }}" @selected((string) old('proker_id', $form->proker_id) === (string) $proker->id)>
                                    {{ $proker->name }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="election_id" :value="effectiveElectionId()">
                        @if ($form->exists && $form->proker_id)
                            @if ($form->proker_link_status === 'pending')
                                <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                                    <strong>Menunggu ACC Kasubdiv PEMTEK:</strong> Formulir belum tampil di halaman publik Proker sampai disetujui.
                                </p>
                            @elseif ($form->proker_link_status === 'rejected')
                                <p class="mt-2 rounded-xl border border-[#8C2518]/25 bg-[#F9ECEA] px-3 py-2 text-[11px] text-[#8C2518]">
                                    <strong>Perlu Revisi Penayangan Proker:</strong> {{ $form->proker_link_note ?: 'Silakan perbaiki lalu simpan ulang untuk mengajukan ACC.' }}
                                </p>
                            @elseif ($form->proker_link_status === 'approved')
                                <p class="mt-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] text-emerald-900">
                                    <strong>Sudah Tayang di Halaman Publik Proker.</strong>
                                </p>
                            @endif
                        @elseif (! auth()->user()?->canManageCriticalSystem())
                            <p x-show="prokerId" x-cloak class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                                Penautan ke Proker &amp; perubahan timeline akan dikirim untuk di-ACC <strong>Kasubdiv PEMTEK / Kadiv MEDIATEK</strong> sebelum tayang di website.
                            </p>
                        @endif
                        <p x-show="isPemiluMode" x-cloak class="mt-2 rounded-xl border border-sky-200 bg-sky-50/80 px-3 py-2 text-[11px] text-sky-900">
                            <strong>Otomatis Terintegrasi DPT Pemilu:</strong> karena ditautkan ke Proker Pemilu, jika di tab <strong>Pertanyaan</strong> terdapat field bertanda <strong>NIM Pemilih Pemilu</strong> dan <strong>Pilihan Mode (Online / Offline)</strong>, responden otomatis terdaftar ke DPT Pemilu aktif.
                        </p>
                        @error('election_id') <p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1.5">Alamat Tautan Formulir</label>
                        <div class="flex rounded-xl border border-slate-300 overflow-hidden bg-white">
                            <span class="px-3 py-2.5 bg-slate-100 text-[#5F6368] text-xs font-mono flex items-center border-r border-slate-300 shrink-0">
                                {{ rtrim(url('/f'), '/') }}/
                            </span>
                            <input type="text" name="slug" value="{{ old('slug', $form->slug) }}"
                                placeholder="otomatis-dari-judul"
                                class="w-full px-3 py-2.5 text-sm font-mono focus:outline-none">
                        </div>
                        <p class="text-[11px] text-[#5F6368] mt-1">Kosongkan agar dibuat otomatis dari judul. Gunakan huruf kecil, angka, dan tanda hubung.</p>
                        @error('slug') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Accent Color & Banner -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[#F2ECE0]">
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-2">Warna Tema Aksen</label>
                        <input type="hidden" name="accent_color" :value="accentColor">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($accentColors as $hex => $label)
                                <button type="button" @click="accentColor = '{{ $hex }}'" title="{{ $label }}"
                                    class="w-8 h-8 rounded-full border-2 transition cursor-pointer"
                                    :class="accentColor === '{{ $hex }}' ? 'border-slate-900 scale-110' : 'border-transparent'"
                                    style="background: {{ $hex }}"></button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1.5">Banner Header (Opsional, maks 5MB)</label>
                        <label class="flex items-center gap-3 w-full rounded-xl border border-slate-300 bg-[#F2ECE0]/60 hover:border-[#0B2538] px-3 py-2 cursor-pointer transition">
                            <span class="px-3 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold shrink-0">Pilih Banner</span>
                            <span class="text-xs text-[#5F6368] truncate" x-text="bannerFileName || (bannerPreview ? 'Banner terpasang' : 'Belum ada file dipilih')"></span>
                            <input x-ref="bannerInput" type="file" name="banner_image" accept="image/*"
                                @change="onBannerSelected($event)" class="hidden">
                        </label>
                        <input type="hidden" name="remove_banner" :value="removeBanner ? '1' : '0'">
                    </div>
                </div>

                <!-- Schedule & Quota -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-[#F2ECE0]">
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1.5">Jadwal Buka (WIB)</label>
                        <input type="datetime-local" name="opens_at" x-model="opensAt"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1.5">Jadwal Tutup (WIB)</label>
                        <input type="datetime-local" name="closes_at" x-model="closesAt"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#102332] mb-1.5">Kuota Maksimal Responden</label>
                        <input type="number" name="max_responses" min="1"
                            value="{{ old('max_responses', $form->max_responses) }}"
                            placeholder="Kosong = tanpa batas"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <p class="text-[11px] text-[#5F6368] mt-1">Formulir otomatis tertutup setelah jumlah pendaftar mencapai batas ini.</p>
                    </div>
                </div>

                <!-- Linked Proker Timeline (Collapsible, Optional) -->
                <div x-show="prokerId !== ''" x-cloak class="rounded-2xl border border-[#DDD4C0] bg-[#FAF8F4] overflow-hidden">
                    <input type="hidden" name="sync_proker_timeline" :value="timelinePanelOpen ? 1 : 0">
                    <input type="hidden" name="proker_is_timeline_open" :value="prokerTimelineOpen ? 1 : 0">

                    <button type="button" @click="timelinePanelOpen = !timelinePanelOpen"
                        class="w-full px-4 py-3.5 flex flex-wrap items-center justify-between gap-3 text-left hover:bg-[#F2ECE0]/60 transition cursor-pointer">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-extrabold text-[#0B2538]">Timeline Proker Terhubung</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E6DEC8] text-[#102332]"
                                    x-text="prokerTimelineRows.length > 0 ? (prokerTimelineRows.length + ' tahap') : 'Belum diatur'"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="prokerTimelineOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
                                    x-text="prokerTimelineOpen ? 'Tampil di Publik' : 'Tersembunyi'"></span>
                            </div>
                            <p class="text-[11px] text-[#5F6368] mt-0.5">
                                Atur seluruh rangkaian tahap proker (Sosialisasi, Pendaftaran, TM, Pelaksanaan) langsung dari sini tanpa pindah halaman. Biarkan tertutup jika tidak ingin mengubah timeline proker.
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white border border-[#DDD4C0] text-[11px] font-bold text-[#0B2538] shrink-0"
                            x-text="timelinePanelOpen ? 'Tutup Editor' : 'Kelola Timeline'"></span>
                    </button>

                    <div x-show="timelinePanelOpen" x-cloak class="px-4 pb-4 pt-2 border-t border-[#DDD4C0]/70 space-y-3 bg-white">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <button type="button" @click="prokerTimelineOpen = !prokerTimelineOpen"
                                class="inline-flex items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-bold cursor-pointer transition"
                                :class="prokerTimelineOpen ? 'border-[#0B2538]/50 bg-sky-50/60 text-[#0B2538]' : 'border-[#DDD4C0] bg-[#FAF8F4] text-[#5F6368]'">
                                <span class="relative inline-flex h-5 w-9 items-center rounded-full shrink-0 transition-colors"
                                    :class="prokerTimelineOpen ? 'bg-[#0B2538]' : 'bg-slate-300'">
                                    <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                        :class="prokerTimelineOpen ? 'translate-x-4.5' : 'translate-x-1'"></span>
                                </span>
                                <span>Tampilkan Timeline di Halaman Publik Proker</span>
                            </button>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="syncRegistrationStageFromForm()"
                                    class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-xs font-bold cursor-pointer transition">
                                    Sisipkan Tahap Pendaftaran dari Jadwal Form
                                </button>
                                <button type="button" @click="addTimelineRow()"
                                    class="px-3 py-1.5 rounded-xl bg-[#0B2538] hover:bg-[#13344D] text-white text-xs font-bold cursor-pointer transition">
                                    + Tambah Tahap
                                </button>
                            </div>
                        </div>

                        <template x-if="prokerTimelineRows.length === 0">
                            <p class="text-xs text-[#5F6368] italic py-2">
                                Belum ada tahap timeline. Klik <strong>+ Tambah Tahap</strong> (mis. Sosialisasi, Pendaftaran, Pelaksanaan) atau klik <strong>Sisipkan Tahap Pendaftaran</strong>.
                            </p>
                        </template>

                        <div class="space-y-2">
                            <template x-for="(row, tIdx) in prokerTimelineRows" :key="tIdx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/80 p-2.5">
                                    <div class="sm:col-span-5">
                                        <input type="text" name="proker_timeline_titles[]" x-model="row.title"
                                            placeholder="Nama tahap (mis: Sosialisasi, Pendaftaran, Pelaksanaan)"
                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-3 py-1.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <input type="date" name="proker_timeline_starts[]" x-model="row.start"
                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <input type="date" name="proker_timeline_ends[]" x-model="row.end"
                                            class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-1 flex justify-end">
                                        <button type="button" @click="removeTimelineRow(tIdx)" title="Hapus tahap"
                                            class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Duplicate Submission Guard -->
                <div class="rounded-xl border border-[#DDD4C0] bg-[#FAF5EB]/70 p-4 space-y-2">
                    <label for="prevent_duplicate_by" class="block text-xs font-bold text-[#0B2538]">
                        Batasi Duplikat Responden (Opsional)
                    </label>
                    <select id="prevent_duplicate_by" name="prevent_duplicate_by"
                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3.5 py-2 text-sm text-[#102332]">
                        @foreach (\App\Models\CustomForm::DUPLICATE_GUARD_OPTIONS as $guardValue => $guardLabel)
                            <option value="{{ $guardValue }}" @selected(old('prevent_duplicate_by', (string) ($form->prevent_duplicate_by ?? '')) === $guardValue)>
                                {{ $guardLabel }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-[#5F6368]">
                        Sistem otomatis mencocokkan pertanyaan bertipe Email atau berlabel NIM/Email agar responden yang sama tidak dapat mengirim jawaban ganda.
                    </p>
                </div>

                <!-- Google Sheets Auto-Sync -->
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-2">
                    <label class="block text-xs font-bold text-emerald-900">
                        Integrasi Google Sheets Otomatis (Opsional)
                    </label>
                    <input type="url" name="google_sheet_webhook_url"
                        value="{{ old('google_sheet_webhook_url', $form->google_sheet_webhook_url) }}"
                        placeholder="https://script.google.com/macros/s/.../exec"
                        class="w-full rounded-xl border border-emerald-300 bg-white px-3.5 py-2 text-sm font-mono">
                    <p class="text-[11px] text-emerald-800">
                        Tempel tautan Web App Google Apps Script jika ingin setiap jawaban baru masuk otomatis ke spreadsheet Anda.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#102332] mb-1.5">Pesan Konfirmasi Setelah Submit</label>
                    <textarea name="success_message" rows="2"
                        placeholder="Terima kasih! Jawaban Anda telah berhasil dikirim."
                        class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm">{{ old('success_message', $form->success_message) }}</textarea>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-[#F2ECE0]">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1"
                            @checked(old('is_active', $form->exists ? $form->is_active : true))
                            class="rounded border-slate-300 text-[#8C2518]">
                        <span>Terima Jawaban (Formulir Aktif)</span>
                    </label>
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl text-white text-sm font-bold cursor-pointer"
                        :style="'background:' + accentColor">
                        Simpan Pengaturan
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            function formBuilder(initialFields, fieldTypes, electionRoles, initialAccent, initialBanner, initialElectionId, initialProkerId, prokerMeta, canManagePemilu, defaultElectionId, initialOpensAt, initialClosesAt) {
                let uid = 1;
                const normalize = (f) => ({
                    _key: uid++,
                    id: f.id ?? null,
                    label: f.label ?? '',
                    description: f.description ?? '',
                    type: f.type ?? 'short_text',
                    election_role: f.election_role ?? '',
                    options: Array.isArray(f.options) && f.options.length ? [...f.options] : ['Pilihan 1', 'Pilihan 2'],
                    is_required: Boolean(f.is_required),
                });

                const initProkerKey = initialProkerId ? String(initialProkerId) : '';
                const cloneTimeline = (key) => {
                    const meta = key && prokerMeta[key] ? prokerMeta[key] : null;
                    return meta && Array.isArray(meta.timeline)
                        ? meta.timeline.map(r => ({ title: r.title || '', start: r.start || '', end: r.end || '' }))
                        : [];
                };

                return {
                    activeTab: 'questions',
                    accentColor: initialAccent || '#8C2518',
                    prokerId: initProkerKey,
                    prokerMeta: prokerMeta || {},
                    canManagePemilu: Boolean(canManagePemilu),
                    defaultElectionId: defaultElectionId ? String(defaultElectionId) : '',
                    initialElectionId: initialElectionId ? String(initialElectionId) : '',
                    opensAt: initialOpensAt || '',
                    closesAt: initialClosesAt || '',
                    timelinePanelOpen: false,
                    prokerTimelineOpen: Boolean(initProkerKey && prokerMeta[initProkerKey]?.is_timeline_open),
                    prokerTimelineRows: cloneTimeline(initProkerKey),
                    electionRoles,
                    bannerPreview: initialBanner || '',
                    bannerFileName: '',
                    removeBanner: false,
                    fieldTypes,
                    fields: (initialFields && initialFields.length ? initialFields : [{}]).map(normalize),

                    get isPemiluMode() {
                        if (!this.canManagePemilu) return false;
                        if (this.prokerId !== '') {
                            return Boolean(this.prokerMeta[this.prokerId]?.is_pemilu);
                        }
                        return this.initialElectionId !== '';
                    },

                    effectiveElectionId() {
                        if (!this.isPemiluMode) return '';
                        const roles = this.fields.map(f => f.election_role).filter(Boolean);
                        if (roles.includes('nim') && roles.includes('voting_mode')) {
                            return this.initialElectionId || this.defaultElectionId || '';
                        }
                        return '';
                    },

                    onProkerChange() {
                        const meta = this.prokerId && this.prokerMeta[this.prokerId] ? this.prokerMeta[this.prokerId] : null;
                        this.prokerTimelineOpen = Boolean(meta?.is_timeline_open);
                        this.prokerTimelineRows = cloneTimeline(this.prokerId);
                        this.timelinePanelOpen = false;
                    },

                    addTimelineRow() {
                        this.prokerTimelineRows.push({ title: '', start: '', end: '' });
                    },

                    removeTimelineRow(index) {
                        this.prokerTimelineRows.splice(index, 1);
                    },

                    syncRegistrationStageFromForm() {
                        const startDate = this.opensAt ? this.opensAt.slice(0, 10) : '';
                        const endDate = this.closesAt ? this.closesAt.slice(0, 10) : '';
                        const existingIdx = this.prokerTimelineRows.findIndex(r => (r.title || '').toLowerCase().includes('pendaftaran'));
                        if (existingIdx >= 0) {
                            this.prokerTimelineRows[existingIdx].start = startDate || this.prokerTimelineRows[existingIdx].start;
                            this.prokerTimelineRows[existingIdx].end = endDate || this.prokerTimelineRows[existingIdx].end;
                        } else {
                            this.prokerTimelineRows.push({ title: 'Pendaftaran', start: startDate, end: endDate });
                        }
                        this.prokerTimelineOpen = true;
                    },

                    onBannerSelected(event) {
                        const file = event.target.files[0];
                        if (file) {
                            this.bannerPreview = URL.createObjectURL(file);
                            this.bannerFileName = file.name;
                            this.removeBanner = false;
                        }
                    },
                    clearBanner() {
                        this.bannerPreview = '';
                        this.bannerFileName = '';
                        this.removeBanner = true;
                        if (this.$refs.bannerInput) this.$refs.bannerInput.value = '';
                    },

                    addField() {
                        this.fields.push(normalize({ label: '', type: 'short_text', is_required: false }));
                    },
                    duplicateField(index) {
                        const copy = { ...this.fields[index], id: null };
                        this.fields.splice(index + 1, 0, normalize(copy));
                    },
                    removeField(index) {
                        if (this.fields.length > 1) this.fields.splice(index, 1);
                    },
                    moveUp(index) {
                        if (index > 0) {
                            const item = this.fields.splice(index, 1)[0];
                            this.fields.splice(index - 1, 0, item);
                        }
                    },
                    moveDown(index) {
                        if (index < this.fields.length - 1) {
                            const item = this.fields.splice(index, 1)[0];
                            this.fields.splice(index + 1, 0, item);
                        }
                    },
                    onTypeChange(field) {
                        if (['radio', 'checkbox', 'select'].includes(field.type) && (!field.options || !field.options.length)) {
                            field.options = ['Pilihan 1', 'Pilihan 2'];
                        }
                    },
                    addOption(field) {
                        field.options.push('Pilihan ' + (field.options.length + 1));
                    },
                    removeOption(field, optIndex) {
                        if (field.options.length > 1) field.options.splice(optIndex, 1);
                    },
                    syncJson() {
                        this.$refs.fieldsJson.value = JSON.stringify(this.fields.map(f => ({
                            id: f.id,
                            label: f.label,
                            description: f.description,
                            type: f.type,
                            election_role: this.isPemiluMode ? (f.election_role || '') : '',
                            options: ['radio', 'checkbox', 'select'].includes(f.type) ? f.options : [],
                            is_required: f.is_required,
                        })));
                    },
                };
            }
        </script>
    @endpush
</x-dashboard.layout>
