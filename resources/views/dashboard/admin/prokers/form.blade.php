@php
    $timelineItems = is_array($proker->timeline) ? array_values($proker->timeline) : [];
    $galleryItems = is_array($proker->dokumentasi) ? array_values($proker->dokumentasi) : [];
    $linkedForms = $proker->exists && $proker->relationLoaded('forms') ? $proker->forms : collect();
@endphp

<x-dashboard.layout :title="$proker->exists ? 'Edit Proker' : 'Tambah Proker'" :header="$proker->exists ? 'Edit Proker: ' . $proker->name : 'Tambah Program Kerja'">
    <div class="space-y-5 max-w-4xl mx-auto"
        x-data="{
            saving: false,
            toast: null,
            toastType: 'success',
            toastTimer: null,
            showToast(msg, type = 'success') {
                this.toast = msg;
                this.toastType = type;
                clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => { this.toast = null; }, 4000);
            },
            async submitProkerForm(event) {
                @if (! $proker->exists)
                    return;
                @endif
                event.preventDefault();
                if (this.saving) return;
                const form = event.target;
                const hasGalleryChanges = (form.querySelector('input[name=&quot;dokumentasi_files[]&quot;]')?.files?.length ?? 0) > 0
                    || form.querySelectorAll('input[name=&quot;remove_dokumentasi[]&quot;]:checked').length > 0;
                this.saving = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.showToast(firstError || data?.message || 'Gagal menyimpan perubahan.', 'error');
                        return;
                    }
                    this.showToast(data?.message || 'Program kerja berhasil diperbarui.', 'success');
                    if (hasGalleryChanges) {
                        setTimeout(() => window.location.reload(), 650);
                    }
                } catch (e) {
                    this.showToast('Koneksi gagal saat menyimpan. Coba lagi.', 'error');
                } finally {
                    this.saving = false;
                }
            }
        }">
        <!-- Floating Toast Feedback (tanpa refresh halaman) -->
        <div x-show="toast" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            role="status"
            class="fixed top-20 right-4 sm:right-6 z-50 max-w-sm rounded-2xl border px-4 py-3 shadow-lg flex items-center gap-3 text-sm font-semibold"
            :class="toastType === 'error' ? 'bg-[#F9ECEA] border-[#8C2518]/30 text-[#8C2518]' : 'bg-emerald-50 border-emerald-200 text-emerald-800'">
            <span class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 text-xs font-bold"
                :class="toastType === 'error' ? 'bg-[#8C2518] text-white' : 'bg-emerald-600 text-white'"
                x-text="toastType === 'error' ? '!' : '✓'"></span>
            <span x-text="toast" class="flex-1"></span>
            <button type="button" @click="toast = null" aria-label="Tutup" class="opacity-60 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Compact Header + Tombol Kembali -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('dashboard.admin.prokers.index') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#F2ECE0] border border-[#DDD4C0] text-[#0B2538] text-xs font-bold transition shadow-xs shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali</span>
                </a>
                <div class="min-w-0">
                    <h2 class="font-display text-lg sm:text-xl font-extrabold text-[#0B2538] truncate">
                        {{ $proker->exists ? 'Edit Proker: ' . $proker->name : 'Tambah Program Kerja' }}
                    </h2>
                </div>
            </div>
            @if ($proker->exists)
                <button type="button" @click="$refs.prokerForm.requestSubmit()" :disabled="saving"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-xs font-bold transition cursor-pointer disabled:opacity-60 shrink-0">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                </button>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
            <form x-ref="prokerForm" @submit="submitProkerForm($event)"
                action="{{ $proker->exists ? route('dashboard.admin.prokers.update', $proker) : route('dashboard.admin.prokers.store') }}"
                method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @if ($proker->exists) @method('PUT') @endif
                <input type="hidden" name="timeline_submitted" value="1">

                <!-- Basic Info -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Nama Program Kerja</label>
                        <input type="text" name="name" value="{{ old('name', $proker->name) }}" required
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Logo Proker</label>
                        <x-dashboard.file-input name="logo" accept="image/*" button-label="Pilih Logo" hint="JPG/PNG maks 2 MB" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Periode</label>
                        <select name="period_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Umum / Lintas Periode --</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected(old('period_id', $proker->period_id) == $period->id)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Divisi Penanggung Jawab</label>
                        <select name="division_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}" @selected(old('division_id', $proker->division_id) == $division->id)>{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Deskripsi</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $proker->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Instagram</label>
                        <input type="text" name="link_instagram" value="{{ old('link_instagram', $proker->link_instagram) }}"
                            placeholder="https://instagram.com/..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Contact Person (08xxx)</label>
                        <input type="text" name="link_contact_person" value="{{ old('link_contact_person', $proker->link_contact_person) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Pendaftaran Eksternal (Opsional - Otomatis pakai HIMATIF Forms jika terhubung)</label>
                        <input type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                            placeholder="Kosongkan jika menggunakan Formulir HIMATIF di bawah"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                </div>

                <!-- Toggles (Modern Toggle Switch Cards) -->
                <div class="pt-4 border-t border-[#F2ECE0] space-y-2.5"
                    x-data="{
                        status: @js((bool) old('status', $proker->status)),
                        regOpen: @js((bool) old('is_registration_open', $proker->is_registration_open)),
                        timelineOpen: @js((bool) old('is_timeline_open', $proker->is_timeline_open)),
                        galleryOpen: @js((bool) old('is_dokumentasi_open', $proker->is_dokumentasi_open)),
                    }">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#0B2538]">Status &amp; Tampilan Publik</h3>
                        <p class="text-xs text-[#5F6368]">Atur visibilitas proker di plotting dan halaman website publik.</p>
                    </div>
                    <input type="hidden" name="status" :value="status ? 1 : 0">
                    <input type="hidden" name="is_registration_open" :value="regOpen ? 1 : 0">
                    <input type="hidden" name="is_timeline_open" :value="timelineOpen ? 1 : 0">
                    <input type="hidden" name="is_dokumentasi_open" :value="galleryOpen ? 1 : 0">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" @click="status = !status"
                            class="flex items-center justify-between gap-3 text-left rounded-2xl border p-3.5 cursor-pointer transition"
                            :class="status ? 'border-[#8C2518]/50 bg-[#F9ECEA]/50' : 'border-[#DDD4C0]/80 bg-[#FAF8F4] hover:border-[#8C2518]/40'">
                            <div>
                                <span class="block text-sm font-bold text-[#102332]">Proker Aktif</span>
                                <span class="block text-[11px] text-[#5F6368]">Tampil di website publik &amp; panel plotting</span>
                            </div>
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full shrink-0 transition-colors"
                                :class="status ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition-transform"
                                    :class="status ? 'translate-x-6' : 'translate-x-1'"></span>
                            </span>
                        </button>

                        <button type="button" @click="regOpen = !regOpen"
                            class="flex items-center justify-between gap-3 text-left rounded-2xl border p-3.5 cursor-pointer transition"
                            :class="regOpen ? 'border-[#8C2518]/50 bg-[#F9ECEA]/50' : 'border-[#DDD4C0]/80 bg-[#FAF8F4] hover:border-[#8C2518]/40'">
                            <div>
                                <span class="block text-sm font-bold text-[#102332]">Buka Pendaftaran</span>
                                <span class="block text-[11px] text-[#5F6368]">
                                    {{ $proker->exists && $proker->activeRegistrationForm() ? 'Otomatis aktif lewat HIMATIF Forms (toggle ini untuk cadangan link eksternal)' : 'Aktifkan tombol daftar peserta proker' }}
                                </span>
                            </div>
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full shrink-0 transition-colors"
                                :class="regOpen ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition-transform"
                                    :class="regOpen ? 'translate-x-6' : 'translate-x-1'"></span>
                            </span>
                        </button>

                        <button type="button" @click="timelineOpen = !timelineOpen"
                            class="flex items-center justify-between gap-3 text-left rounded-2xl border p-3.5 cursor-pointer transition"
                            :class="timelineOpen ? 'border-[#0B2538]/50 bg-sky-50/50' : 'border-[#DDD4C0]/80 bg-[#FAF8F4] hover:border-[#0B2538]/40'">
                            <div>
                                <span class="block text-sm font-bold text-[#102332]">Tampilkan Timeline</span>
                                <span class="block text-[11px] text-[#5F6368]">Tampilkan jadwal tahapan kegiatan</span>
                            </div>
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full shrink-0 transition-colors"
                                :class="timelineOpen ? 'bg-[#0B2538]' : 'bg-slate-300'">
                                <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition-transform"
                                    :class="timelineOpen ? 'translate-x-6' : 'translate-x-1'"></span>
                            </span>
                        </button>

                        <button type="button" @click="galleryOpen = !galleryOpen"
                            class="flex items-center justify-between gap-3 text-left rounded-2xl border p-3.5 cursor-pointer transition"
                            :class="galleryOpen ? 'border-[#0B2538]/50 bg-sky-50/50' : 'border-[#DDD4C0]/80 bg-[#FAF8F4] hover:border-[#0B2538]/40'">
                            <div>
                                <span class="block text-sm font-bold text-[#102332]">Tampilkan Galeri</span>
                                <span class="block text-[11px] text-[#5F6368]">Tampilkan dokumentasi foto kegiatan</span>
                            </div>
                            <span class="relative inline-flex h-6 w-11 items-center rounded-full shrink-0 transition-colors"
                                :class="galleryOpen ? 'bg-[#0B2538]' : 'bg-slate-300'">
                                <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition-transform"
                                    :class="galleryOpen ? 'translate-x-6' : 'translate-x-1'"></span>
                            </span>
                        </button>
                    </div>

                    @if ($proker->exists && auth()->user()?->canManageFormsAndCertificates())
                        @php $connectedForm = $proker->activeRegistrationForm(); @endphp
                        <div class="rounded-2xl border border-[#DDD4C0]/80 bg-[#FAF8F4] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <span class="block text-xs font-extrabold text-[#0B2538]">Formulir Pendaftaran (HIMATIF Forms)</span>
                                @if ($connectedForm)
                                    <span class="block text-[11px] text-emerald-700 font-semibold mt-0.5">
                                        Terhubung ke {{ $connectedForm->title }} (/f/{{ $connectedForm->slug }})
                                    </span>
                                @else
                                    <span class="block text-[11px] text-[#5F6368] mt-0.5">
                                        Belum ada formulir HIMATIF Forms aktif untuk proker ini.
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($connectedForm)
                                    <a href="{{ route('dashboard.admin.forms.edit', $connectedForm) }}"
                                        class="dash-btn-sm dash-btn-secondary">
                                        Edit Formulir
                                    </a>
                                    <a href="{{ route('dashboard.admin.forms.responses', $connectedForm) }}"
                                        class="dash-btn-sm dash-btn-outline">
                                        Respon
                                    </a>
                                @else
                                    <a href="{{ route('dashboard.admin.forms.create', ['proker_id' => $proker->id]) }}"
                                        class="dash-btn-sm dash-btn-primary">
                                        + Buat Formulir Proker
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if ($proker->exists)
                    <!-- Dynamic Timeline Builder -->
                    <div class="pt-4 border-t border-[#DDD4C0]/70 space-y-3"
                        x-data="{
                            rows: {{ \Illuminate\Support\Js::from(collect($timelineItems)->map(fn($t) => [
                                'title' => $t[0] ?? '',
                                'start' => $t[1] ?? '',
                                'end' => $t[2] ?? '',
                            ])->values()) }}
                        }">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-extrabold text-[#0B2538]">Timeline Kegiatan</h3>
                                <p class="text-xs text-[#5F6368]">Isi tahapan beserta tanggal mulai dan selesai.</p>
                            </div>
                            <button type="button" @click="rows.push({ title: '', start: '', end: '' })"
                                class="px-3 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold cursor-pointer">
                                + Tambah Tahap
                            </button>
                        </div>

                        <template x-if="rows.length === 0">
                            <p class="text-xs text-slate-400 italic">Belum ada tahap timeline. Klik "+ Tambah Tahap" untuk menambahkan.</p>
                        </template>

                        <div class="space-y-2.5">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-[#F2ECE0]/60 p-3 rounded-xl border border-[#DDD4C0]/70">
                                    <div class="sm:col-span-5">
                                        <input type="text" name="timeline_titles[]" x-model="row.title" placeholder="Nama tahap (mis: Pendaftaran)"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <input type="date" name="timeline_starts[]" x-model="row.start"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <input type="date" name="timeline_ends[]" x-model="row.end"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-1 text-right">
                                        <button type="button" @click="rows.splice(idx, 1)"
                                            class="px-2.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Gallery Upload & Preview -->
                    <div class="pt-4 border-t border-[#DDD4C0]/70 space-y-3" x-data="{ count: 0 }">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0B2538]">Galeri Dokumentasi Proker</h3>
                            <p class="text-xs text-[#5F6368]">Unggah beberapa foto sekaligus untuk tampil di galeri halaman detail Proker.</p>
                        </div>

                        <label class="flex items-center gap-3 w-full rounded-xl border border-dashed border-slate-300 bg-[#F2ECE0]/60 hover:border-[#0B2538] px-4 py-3 cursor-pointer transition">
                            <span class="px-3 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold shrink-0">Pilih Foto Galeri</span>
                            <span class="text-xs text-[#5F6368]" x-text="count > 0 ? count + ' foto siap diunggah' : 'Bisa pilih banyak foto sekaligus (JPG/PNG maks 5 MB/foto)'"></span>
                            <input type="file" name="dokumentasi_files[]" accept="image/*" multiple class="hidden"
                                @change="count = $event.target.files.length">
                        </label>

                        @if (count($galleryItems) > 0)
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                                @foreach ($galleryItems as $imgPath)
                                    <div class="rounded-xl border border-[#DDD4C0]/70 overflow-hidden bg-[#F2ECE0]/60">
                                        <img src="{{ asset('storage/' . $imgPath) }}" alt="Galeri"
                                            class="w-full h-24 object-cover">
                                        <label class="flex items-center gap-1.5 px-2.5 py-1.5 text-[11px] font-bold text-red-700 bg-red-50/70 cursor-pointer">
                                            <input type="checkbox" name="remove_dokumentasi[]" value="{{ $imgPath }}" class="rounded border-red-300">
                                            <span>Hapus foto</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" :disabled="saving"
                        class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-sm font-bold cursor-pointer disabled:opacity-60 transition">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                    </button>
                    <a href="{{ route('dashboard.admin.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#102332] text-sm font-bold transition">
                        Kembali
                    </a>
                </div>
            </form>
        </div>

        @if ($proker->exists)
            <!-- Linked HIMATIF Forms & E-Sertifikat Shortcuts -->
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-[#0B2538]">Formulir Pendaftaran Terhubung (HIMATIF Forms)</h3>
                        <p class="text-xs text-[#5F6368]">Jika ada formulir aktif di sini, tombol daftar di halaman publik Proker otomatis mengarah ke formulir tersebut.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('dashboard.admin.forms.create', ['template' => 'event', 'proker_id' => $proker->id]) }}"
                            class="px-3.5 py-2 rounded-xl bg-[#8C2518] text-white text-xs font-bold">
                            + Buat Formulir Proker
                        </a>
                        <a href="{{ route('dashboard.admin.certificates.index', ['proker_id' => $proker->id]) }}"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#102332] text-xs font-bold">
                            Kelola E-Sertifikat
                        </a>
                    </div>
                </div>

                @if ($linkedForms->isNotEmpty())
                    <div class="divide-y divide-[#F2ECE0] border border-[#DDD4C0]/70 rounded-xl overflow-hidden">
                        @foreach ($linkedForms as $lf)
                            <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 bg-[#F2ECE0]/60/40">
                                <div>
                                    <div class="text-sm font-bold text-[#102332]">{{ $lf->title }}</div>
                                    <div class="text-xs text-[#5F6368] font-mono">/f/{{ $lf->slug }} — {{ $lf->submissions_count }} pendaftar</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $lf->isAcceptingResponses() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-[#5F6368]' }}">
                                        {{ $lf->statusLabel() }}
                                    </span>
                                    <a href="{{ route('dashboard.admin.forms.responses', $lf) }}"
                                        class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-800 text-xs font-bold">Respon</a>
                                    <a href="{{ route('dashboard.admin.forms.edit', $lf) }}"
                                        class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 text-xs font-bold">Edit</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#5F6368]">Belum ada Formulir HIMATIF yang ditautkan ke proker ini.</p>
                @endif
            </div>

            <!-- Panitia Eksternal / Non-Pengurus (Tombol Darurat) -->
            <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-base font-extrabold text-[#0B2538]">Panitia Eksternal / Non-Pengurus (Darurat)</h3>
                        <p class="text-xs text-[#5F6368]">Khusus input manual volunteer atau panitia di luar pengurus HIMATIF. Kepanitiaan pengurus aktif dikelola melalui <strong>Panel Plotting</strong> &amp; <strong>BPH Proker</strong>.</p>
                    </div>
                    <span class="dash-badge dash-badge-warning">Mode Darurat Eksternal</span>
                </div>

                @if (session('external_credentials'))
                    @php
                        $extCred = session('external_credentials');
                    @endphp
                    <div x-data="{
                        copied: false,
                        copyInvite() {
                            const lines = [
                                'Halo ' + @js($extCred['name']) + ', selamat bergabung sebagai Panitia Eksternal ' + @js($extCred['proker_name']) + ' (' + @js($extCred['division_name']) + ').',
                                '',
                                'Silakan akses Portal Panitia HIMATIF melalui:',
                                @js($extCred['login_url']),
                                '',
                                @js($extCred['is_unej_email'])
                                    ? 'Login langsung dengan tombol Masuk dengan Google menggunakan Email Kampus UNEJ: ' + @js($extCred['email'])
                                    : 'Login menggunakan email: ' + @js($extCred['email']) + (@js($extCred['plain_password']) ? ' | Password sementara: ' + @js($extCred['plain_password']) : ''),
                            ];
                            navigator.clipboard.writeText(lines.join('\n')).then(() => {
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2500);
                            });
                        }
                    }" class="rounded-2xl border border-[#6EE7B7] bg-white p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="dash-badge dash-badge-success">Panitia Eksternal Terdaftar</span>
                            <span class="text-xs text-[#5F6368]">{{ $extCred['proker_name'] }} — {{ $extCred['division_name'] }}</span>
                        </div>
                        <div class="rounded-xl border border-[#DDD4C0] bg-[#FAF5EB] p-3.5 space-y-1">
                            <p class="font-mono text-sm font-bold text-[#0B2538]">{{ $extCred['email'] }}</p>
                            @if ($extCred['is_unej_email'])
                                <p class="text-xs text-[#5F6368]">Panitia langsung login memakai tombol Masuk dengan Google menggunakan Email Kampus UNEJ di atas.</p>
                            @elseif ($extCred['plain_password'])
                                <p class="text-xs text-[#5F6368]">Password sementara: <span class="font-mono font-bold text-[#8C2518]">{{ $extCred['plain_password'] }}</span></p>
                            @endif
                        </div>
                        <button type="button" @click="copyInvite()" class="dash-btn-sm dash-btn-primary">
                            <span x-text="copied ? 'Tersalin ke Clipboard' : 'Salin Undangan ke WhatsApp'"></span>
                        </button>
                    </div>
                @endif

                <form action="{{ route('dashboard.admin.prokers.committee.store', $proker) }}" method="POST"
                    class="grid grid-cols-1 sm:grid-cols-12 gap-3 bg-[#FAF8F4] p-4 rounded-xl border border-[#DDD4C0]/60">
                    @csrf
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi SIE</label>
                        <select name="proker_division_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($prokerDivisions->where('is_bph_proker', false) as $pd)
                                <option value="{{ $pd->id }}">{{ $pd->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Nama Panitia Eksternal</label>
                        <input type="text" name="name" placeholder="Nama lengkap..." required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">NIM</label>
                        <input type="text" name="nim" placeholder="NIM..." required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Email (Opsional)</label>
                        <input type="email" name="email" placeholder="Otomatis UNEJ"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex items-end">
                        <button type="submit" class="w-full px-4 py-2 rounded-xl bg-[#0B2538] text-white text-sm font-bold cursor-pointer">
                            + Tambah
                        </button>
                    </div>
                </form>

                @if ($proker->prokerUsers->isNotEmpty())
                    <div class="divide-y divide-[#F2ECE0] border border-[#DDD4C0]/70 rounded-xl overflow-hidden">
                        @foreach ($proker->prokerUsers as $member)
                            <div class="px-4 py-3 flex items-center justify-between gap-2 text-sm">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                    <span class="text-xs font-mono text-[#5F6368]">({{ $member->nim }})</span>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#102332] text-xs font-semibold">
                                        {{ $member->prokerDivision?->name ?? '-' }}
                                    </span>
                                    @if ($member->assigned_by === 'external')
                                        <span class="dash-badge dash-badge-warning">Eksternal</span>
                                    @endif
                                </div>
                                @if (auth()->user()?->canManageCriticalSystem())
                                    <form action="{{ route('dashboard.admin.prokers.committee.destroy', [$proker, $member]) }}" method="POST"
                                        data-confirm="Hapus panitia {{ $member->name }} dari proker ini?"
                                        data-confirm-title="Hapus Panitia"
                                        data-confirm-ok="Ya, Hapus">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#5F6368]">Belum ada anggota panitia tercatat.</p>
                @endif
            </div>
        @endif
    </div>
</x-dashboard.layout>
