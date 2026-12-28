<x-dashboard.layout title="E-Sertifikat" header="E-Sertifikat">
    @php
        $templateList = $templates->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'category' => $t->category,
            'proker_id' => $t->proker_id,
            'proker_name' => $t->proker?->name ?? 'Umum',
            'image_url' => $t->imageUrl(),
            'layout' => $t->resolvedLayoutConfig(),
            'update_url' => route('dashboard.admin.certificates.templates.update', $t),
            'delete_url' => route('dashboard.admin.certificates.templates.destroy', $t),
            'certificates_count' => $t->certificates_count,
        ])->values();
    @endphp

    <div class="space-y-6"
        x-data="{
            activeTab: @js($initialTab),
            issueMode: @js($templates->isNotEmpty() ? 'sync' : 'single'),
            selectedUserId: '',
            recipientName: @js(old('recipient_name', '')),
            nim: @js(old('nim', '')),
            singleTemplateId: @js((string) old('certificate_template_id', $templates->first()?->id ?? '')),
            bulkSource: 'text',
            pengurusList: @js($users->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'nim' => $u->nim ?? ''])->values()),

            templates: @js($templateList),
            editingTemplate: null,
            editorSlot: 'name',
            showPddGuide: false,
            showEditorGuides: true,
            sampleName: 'Budi Utomo',
            sampleRole: 'Anggota - Pengembangan Media dan Teknologi',
            sampleNumber: '001/TIC/HIMATIF/2026',

            previewPayload: null,
            editCertModal: null,
            selectedCertIds: [],
            pageCertIds: @js($certificates->pluck('id')->values()),
            copiedCertId: null,

            pickPengurus() {
                const found = this.pengurusList.find(u => String(u.id) === String(this.selectedUserId));
                if (found) {
                    this.recipientName = found.name;
                    this.nim = found.nim;
                }
            },
            openTemplateEditor(tpl) {
                this.editingTemplate = JSON.parse(JSON.stringify(tpl));
                this.editorSlot = 'name';
                this.$nextTick(() => this.redrawEditor());
            },
            pickCanvasPosition(event) {
                if (!this.editingTemplate || !this.$refs.editorCanvas) return;
                const rect = this.$refs.editorCanvas.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const xPct = Math.round((((event.clientX - rect.left) / rect.width) * 100) * 2) / 2;
                const yPct = Math.round((((event.clientY - rect.top) / rect.height) * 100) * 2) / 2;
                this.editingTemplate.layout[this.editorSlot].x = Math.max(5, Math.min(95, xPct));
                this.editingTemplate.layout[this.editorSlot].y = Math.max(5, Math.min(95, yPct));
                this.redrawEditor();
            },
            previewReplacementImage(event) {
                const file = event.target.files?.[0];
                if (!file || !this.editingTemplate) return;
                this.editingTemplate.image_url = URL.createObjectURL(file);
                this.redrawEditor();
            },
            toggleAllCerts() {
                if (this.selectedCertIds.length === this.pageCertIds.length) {
                    this.selectedCertIds = [];
                } else {
                    this.selectedCertIds = [...this.pageCertIds];
                }
            },
            async copyLink(id, url) {
                try {
                    await navigator.clipboard.writeText(url);
                    this.copiedCertId = id;
                    setTimeout(() => { if (this.copiedCertId === id) this.copiedCertId = null; }, 2000);
                } catch (_) {}
            },
            async redrawEditor() {
                if (!this.editingTemplate || !this.$refs.editorCanvas || !window.HimatifCert) return;
                await window.HimatifCert.renderCertificateToCanvas(this.$refs.editorCanvas, {
                    template_url: this.editingTemplate.image_url,
                    layout: this.editingTemplate.layout,
                    recipient_name: this.sampleName,
                    recipient_role: this.sampleRole,
                    certificate_number: this.sampleNumber,
                }, { showGuides: this.showEditorGuides });
            },
            async downloadPddGuide(customLayout = null) {
                if (window.HimatifCert && window.HimatifCert.downloadPddGuideOverlay) {
                    await window.HimatifCert.downloadPddGuideOverlay(customLayout);
                }
            },
            async openCertPreview(payload) {
                this.previewPayload = payload;
                if (payload.uses_template) {
                    this.$nextTick(async () => {
                        if (this.$refs.adminPreviewCanvas && window.HimatifCert) {
                            await window.HimatifCert.renderCertificateToCanvas(this.$refs.adminPreviewCanvas, payload);
                        }
                    });
                }
            },
            async downloadPng(payload) {
                if (window.HimatifCert) await window.HimatifCert.downloadCertificatePng(payload);
            },
            async downloadPdf(payload) {
                if (window.HimatifCert) await window.HimatifCert.downloadCertificatePdf(payload);
            }
        }">

        <!-- Page Header -->
        <x-dashboard.page-header
            eyebrow="Layanan Internal"
            title="E-Sertifikat Dinamis"
            description="Unggah 1 template kosong per kegiatan, atur posisi teks dengan live preview, lalu terbitkan sertifikat massal atau tarik 1 klik dari panitia proker maupun pengurus periode.">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <x-dashboard.help-button
                        eyebrow="Panduan E-Sertifikat"
                        title="Penerbitan E-Sertifikat Dinamis"
                        summary="Render PNG dan PDF dilakukan langsung di browser penerima tanpa membebani storage server."
                        guide-tab="layanan"
                        guide-section="sertifikat"
                        :steps="[
                            ['role' => 'PDD / BPH', 'title' => '1. Unggah Template & Atur Posisi Teks', 'detail' => 'Gunakan gambar kosong ukuran 2000 x 1414 px (A4 Landscape, maks 8 MB) dengan patokan safe area PDD. Klik langsung canvas editor untuk mengatur posisi Nama, Peran, dan Nomor.'],
                            ['role' => 'BPH / PEMTEK', 'title' => '2. Terbitkan Sertifikat', 'detail' => 'Pilih jalur paling cepat: 1-Klik Tarik Panitia Proker, 1-Klik Tarik Pengurus Periode, Impor Massal (CSV/teks), atau Tambah Satuan.'],
                            ['role' => 'Penerima', 'title' => '3. Bagikan Link /sertifikat', 'detail' => 'Gunakan tombol Salin Link atau arahkan peserta internal dan eksternal ke portal /sertifikat untuk mengunduh PNG/PDF atau kirim ke email terdaftar.'],
                        ]"
                        :tips="[
                            'Email penerima selalu disembunyikan sebagian (masked) di halaman publik demi privasi.',
                            'Unduhan publik menggunakan token unik (public_token) dan tidak memakai ID numerik.',
                        ]" />
                    <a href="{{ route('frontpage.certificates.index') }}" target="_blank" rel="noopener noreferrer"
                        class="dash-btn dash-btn-outline dash-btn-sm">
                        Buka Portal Publik (/sertifikat) &nearr;
                    </a>
                </div>
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- Clean 3-Tab Navigation (Proportional 3-column on mobile, pill bar on desktop) -->
        <div class="grid grid-cols-3 sm:inline-flex sm:flex-wrap items-center gap-1 p-1 rounded-2xl sm:rounded-full bg-[#E6DEC8] w-full sm:w-auto">
            <button type="button" @click="activeTab = 'templates'"
                :class="activeTab === 'templates' ? 'bg-white text-[#0B2538] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'"
                class="px-2 py-2 sm:px-4 rounded-xl sm:rounded-full text-[11px] sm:text-sm transition cursor-pointer text-center truncate">
                <span class="sm:hidden">Template ({{ $templates->count() }})</span>
                <span class="hidden sm:inline">1. Template &amp; Editor ({{ $templates->count() }})</span>
            </button>
            <button type="button" @click="activeTab = 'issue'"
                :class="activeTab === 'issue' ? 'bg-white text-[#0B2538] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'"
                class="px-2 py-2 sm:px-4 rounded-xl sm:rounded-full text-[11px] sm:text-sm transition cursor-pointer text-center truncate">
                <span class="sm:hidden">Terbitkan</span>
                <span class="hidden sm:inline">2. Terbitkan Sertifikat</span>
            </button>
            <button type="button" @click="activeTab = 'list'"
                :class="activeTab === 'list' ? 'bg-white text-[#0B2538] font-bold shadow-xs' : 'text-[#5F6368] hover:text-[#102332] font-medium'"
                class="px-2 py-2 sm:px-4 rounded-xl sm:rounded-full text-[11px] sm:text-sm transition cursor-pointer text-center truncate">
                <span class="sm:hidden">Daftar ({{ $certificates->total() }})</span>
                <span class="hidden sm:inline">3. Daftar Sertifikat ({{ $certificates->total() }})</span>
            </button>
        </div>

        <!-- TAB 1: TEMPLATE & LIVE PREVIEW EDITOR -->
        <div x-show="activeTab === 'templates'" x-cloak class="space-y-6">
            <!-- Upload New Template -->
            <div class="dash-card p-6 space-y-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-[#0B2538]">Unggah Template Sertifikat Kosong</h3>
                    <p class="text-xs text-[#5F6368]">Cukup unggah 1 gambar template kosong (PNG/JPG resolusi tinggi) buatan PDD. Nama penerima akan ditempel otomatis oleh sistem saat diunduh.</p>
                </div>

                <form action="{{ route('dashboard.admin.certificates.templates.store') }}" method="POST" enctype="multipart/form-data"
                    class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    @csrf
                    <div class="md:col-span-3">
                        <label class="dash-label">Nama Template *</label>
                        <input type="text" name="name" required placeholder="Contoh: Template Panitia TIC 2026"
                            class="dash-input">
                    </div>
                    <div class="md:col-span-2">
                        <label class="dash-label">Kategori *</label>
                        <select name="category" required class="dash-select w-full">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="dash-label">Proker Terkait (Opsional)</label>
                        <select name="proker_id" class="dash-select w-full">
                            <option value="">Umum / Non-Proker</option>
                            @foreach ($prokers as $p)
                                <option value="{{ $p->id }}" @selected((string) $prokerId === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="dash-label">Gambar Template *</label>
                        <input type="file" name="template_image" accept="image/png,image/jpeg,image/webp" required
                            class="block w-full text-xs text-[#5F6368] rounded-xl border border-[#DDD4C0] bg-[#FAF5EB] p-2">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="dash-btn dash-btn-primary w-full">
                            + Simpan Template
                        </button>
                    </div>
                </form>

                <!-- Panduan & Patokan Desain PDD -->
                <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display text-sm font-bold text-[#0B2538]">Patokan Desain Template untuk PDD</span>
                                <span class="dash-badge dash-badge-info">2000 x 1414 px (A4 Landscape)</span>
                                <span class="dash-badge dash-badge-neutral">PNG / JPG Maks 8 MB</span>
                            </div>
                            <p class="text-xs text-[#5F6368]">
                                Bagikan file patokan PNG transparan ini ke PDD agar area Nama, Jabatan/Divisi, dan Nomor Sertifikat pas saat ditempel sistem.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="downloadPddGuide()"
                                class="dash-btn-sm dash-btn-secondary">
                                Unduh Patokan PNG Transparan
                            </button>
                            <button type="button" @click="showPddGuide = !showPddGuide"
                                class="dash-btn-sm dash-btn-outline"
                                x-text="showPddGuide ? 'Tutup Panduan' : 'Lihat Aturan Desain'">
                            </button>
                        </div>
                    </div>

                    <div x-show="showPddGuide" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 pt-2 border-t border-[#DDD4C0]/70 text-xs text-[#102332]">
                        <div class="rounded-xl bg-white border border-[#DDD4C0]/80 p-3 space-y-1">
                            <p class="font-bold text-[#0B2538]">1. Ukuran Kanvas Standar</p>
                            <p class="text-[#5F6368]">Gunakan <strong>2000 x 1414 px</strong> (rasio A4 Landscape 1.414 : 1) agar hasil cetak PDF dan PNG tajam.</p>
                        </div>
                        <div class="rounded-xl bg-white border border-[#DDD4C0]/80 p-3 space-y-1">
                            <p class="font-bold text-[#0B2538]">2. Kosongkan Area Dinamis</p>
                            <p class="text-[#5F6368]">Jangan tulis contoh Nama, Jabatan/Divisi, atau Nomor Sertifikat pada gambar final. Biarkan kosong sesuai kotak panduan.</p>
                        </div>
                        <div class="rounded-xl bg-white border border-[#DDD4C0]/80 p-3 space-y-1">
                            <p class="font-bold text-[#0B2538]">3. Ruang Nama Panjang</p>
                            <p class="text-[#5F6368]">Sisakan ruang horizontal minimal <strong>70% lebar kanvas</strong> di area Nama (Y: 48%) dan Jabatan (Y: 58%). Sistem otomatis mengecilkan font jika nama panjang.</p>
                        </div>
                        <div class="rounded-xl bg-white border border-[#DDD4C0]/80 p-3 space-y-1">
                            <p class="font-bold text-[#0B2538]">4. Cara Pakai PNG Patokan</p>
                            <p class="text-[#5F6368]">Taruh file PNG transparan di <strong>layer paling atas</strong> Figma atau Canva saat mendesain, lalu <strong>sembunyikan (hide)</strong> layer tersebut sebelum export.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Saved Templates Grid -->
            @if ($templates->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <template x-for="tpl in templates" :key="tpl.id">
                        <div class="rounded-[24px] bg-white border border-[#DDD4C0] overflow-hidden shadow-xs flex flex-col justify-between">
                            <div class="aspect-[16/11] bg-[#FAF5EB] border-b border-[#F2ECE0] overflow-hidden flex items-center justify-center">
                                <img :src="tpl.image_url" :alt="tpl.name" class="w-full h-full object-contain">
                            </div>
                            <div class="p-4 space-y-3">
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="dash-badge dash-badge-info" x-text="tpl.category"></span>
                                        <span class="text-xs font-mono text-[#5F6368]" x-text="tpl.certificates_count + ' sertifikat'"></span>
                                    </div>
                                    <h4 class="font-display text-base font-bold text-[#0B2538]" x-text="tpl.name"></h4>
                                    <p class="text-xs text-[#5F6368]" x-text="tpl.proker_name"></p>
                                </div>
                                <div class="flex items-center gap-2 pt-1">
                                    <button type="button" @click="openTemplateEditor(tpl)"
                                        class="dash-btn-sm dash-btn-secondary flex-1 justify-center">
                                        Atur Posisi Teks
                                    </button>
                                    <form :action="tpl.delete_url" method="POST"
                                        data-confirm="Hapus template ini? Template yang masih dipakai sertifikat tidak dapat dihapus.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            @else
                <div class="rounded-[24px] bg-white border border-dashed border-[#DDD4C0] p-10 text-center text-sm text-[#5F6368]">
                    Belum ada template sertifikat. Unggah 1 gambar template kosong dari PDD di form atas untuk memulai.
                </div>
            @endif

            <!-- Live Preview Visual Layout Editor -->
            <div x-show="editingTemplate !== null" x-cloak class="dash-card p-6 space-y-5 border-2 border-[#0B2538]/25">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#F2ECE0]">
                    <div>
                        <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#8C2518]">Live Preview Editor</p>
                        <h3 class="font-display text-xl font-bold text-[#0B2538]" x-text="editingTemplate?.name"></h3>
                    </div>
                    <button type="button" @click="editingTemplate = null" class="dash-btn-sm dash-btn-soft">Tutup Editor</button>
                </div>

                <template x-if="editingTemplate">
                    <form :action="editingTemplate.update_url" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="name" :value="editingTemplate.name">
                        <input type="hidden" name="category" :value="editingTemplate.category">
                        <input type="hidden" name="layout_json" :value="JSON.stringify(editingTemplate.layout)">

                        <!-- Left: Live Canvas -->
                        <div class="lg:col-span-7 space-y-3">
                            <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB] p-3 overflow-hidden space-y-2">
                                <canvas x-ref="editorCanvas" @click="pickCanvasPosition($event)"
                                    title="Klik langsung pada gambar untuk memindahkan posisi teks aktif"
                                    class="w-full h-auto rounded-xl shadow-xs bg-white cursor-crosshair"></canvas>
                                <p class="text-[11px] text-[#5F6368] text-center">
                                    Tip: Klik langsung di area gambar untuk memindahkan posisi teks slot aktif secara instan, atau haluskan lewat slider di samping.
                                </p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-[#FAF5EB] rounded-2xl p-3 border border-[#DDD4C0]/70">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-[#5F6368] mb-1">Uji Nama Penerima</label>
                                    <input type="text" x-model="sampleName" @input="redrawEditor()" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-[#5F6368] mb-1">Uji Peran / Divisi</label>
                                    <input type="text" x-model="sampleRole" @input="redrawEditor()" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-[#5F6368] mb-1">Uji No. Sertifikat</label>
                                    <input type="text" x-model="sampleNumber" @input="redrawEditor()" class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs font-mono">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" @click="sampleName = 'Budi Utomo'; redrawEditor()" class="dash-btn-sm dash-btn-outline">Contoh Nama Pendek</button>
                                    <button type="button" @click="sampleName = 'Muhammad Raditya Pradipta Kusuma Wijaya'; redrawEditor()" class="dash-btn-sm dash-btn-outline">Uji Auto-Shrink Nama Panjang</button>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <label class="inline-flex items-center gap-1.5 font-semibold text-[#0B2538] cursor-pointer">
                                        <input type="checkbox" x-model="showEditorGuides" @change="redrawEditor()" class="rounded">
                                        <span>Garis Bantu Safe Area</span>
                                    </label>
                                    <button type="button" @click="downloadPddGuide(editingTemplate.layout)" class="dash-btn-sm dash-btn-soft">
                                        Unduh Patokan Layout Ini
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Controls per Slot -->
                        <div class="lg:col-span-5 space-y-4">
                            <div class="flex items-center gap-1.5 p-1 rounded-full bg-[#F2ECE0]">
                                <button type="button" @click="editorSlot = 'name'"
                                    :class="editorSlot === 'name' ? 'bg-[#0B2538] text-white' : 'text-[#5F6368]'"
                                    class="flex-1 py-1.5 rounded-full text-xs font-bold cursor-pointer">Nama</button>
                                <button type="button" @click="editorSlot = 'role'"
                                    :class="editorSlot === 'role' ? 'bg-[#0B2538] text-white' : 'text-[#5F6368]'"
                                    class="flex-1 py-1.5 rounded-full text-xs font-bold cursor-pointer">Peran / Divisi</button>
                                <button type="button" @click="editorSlot = 'number'"
                                    :class="editorSlot === 'number' ? 'bg-[#0B2538] text-white' : 'text-[#5F6368]'"
                                    class="flex-1 py-1.5 rounded-full text-xs font-bold cursor-pointer">No. Sertifikat</button>
                            </div>

                            <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4 space-y-3.5">
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#0B2538] cursor-pointer">
                                    <input type="checkbox" x-model="editingTemplate.layout[editorSlot].enabled" @change="redrawEditor()" class="rounded">
                                    <span>Tampilkan teks ini pada sertifikat</span>
                                </label>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">
                                            Posisi Horizontal X (<span x-text="editingTemplate.layout[editorSlot].x"></span>%)
                                        </label>
                                        <input type="range" min="5" max="95" step="0.5" x-model.number="editingTemplate.layout[editorSlot].x" @input="redrawEditor()" class="w-full accent-[#8C2518]">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">
                                            Posisi Vertikal Y (<span x-text="editingTemplate.layout[editorSlot].y"></span>%)
                                        </label>
                                        <input type="range" min="5" max="95" step="0.5" x-model.number="editingTemplate.layout[editorSlot].y" @input="redrawEditor()" class="w-full accent-[#8C2518]">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">
                                            Ukuran Font (<span x-text="editingTemplate.layout[editorSlot].font_size"></span>px)
                                        </label>
                                        <input type="range" min="16" max="140" step="1" x-model.number="editingTemplate.layout[editorSlot].font_size" @input="redrawEditor()" class="w-full accent-[#0B2538]">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">
                                            Lebar Maks (<span x-text="editingTemplate.layout[editorSlot].max_width"></span>%)
                                        </label>
                                        <input type="range" min="25" max="92" step="1" x-model.number="editingTemplate.layout[editorSlot].max_width" @input="redrawEditor()" class="w-full accent-[#0B2538]">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-[#102332] mb-1">Jenis Font</label>
                                    <select x-model="editingTemplate.layout[editorSlot].font_family" @change="redrawEditor()"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                        @foreach ($fontOptions as $fontKey => $fontLabel)
                                            <option value="{{ $fontKey }}">{{ $fontLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="grid grid-cols-3 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">Ketebalan</label>
                                        <select x-model="editingTemplate.layout[editorSlot].font_weight" @change="redrawEditor()"
                                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-2 text-xs">
                                            <option value="400">Regular</option>
                                            <option value="500">Medium</option>
                                            <option value="600">SemiBold</option>
                                            <option value="700">Bold</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">Perataan</label>
                                        <select x-model="editingTemplate.layout[editorSlot].align" @change="redrawEditor()"
                                            class="w-full rounded-xl border border-[#DDD4C0] bg-white px-2.5 py-2 text-xs">
                                            <option value="center">Tengah</option>
                                            <option value="left">Kiri</option>
                                            <option value="right">Kanan</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-[#102332] mb-1">Warna</label>
                                        <input type="color" x-model="editingTemplate.layout[editorSlot].color" @input="redrawEditor()"
                                            class="w-full h-9 rounded-xl border border-[#DDD4C0] bg-white px-1 cursor-pointer">
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4 space-y-2">
                                <label class="block text-[11px] font-bold text-[#0B2538]">Ganti Gambar Background Template (Opsional)</label>
                                <input type="file" name="template_image" accept="image/png,image/jpeg,image/webp" @change="previewReplacementImage($event)"
                                    class="block w-full text-xs text-[#5F6368] rounded-xl border border-[#DDD4C0] bg-white p-2">
                                <p class="text-[11px] text-[#5F6368]">Berguna jika PDD mengirim revisi desain tanpa perlu menghapus sertifikat yang sudah terbit.</p>
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" @click="editingTemplate = null" class="dash-btn dash-btn-soft">Batal</button>
                                <button type="submit" class="dash-btn dash-btn-primary">Simpan Tata Letak</button>
                            </div>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        <!-- TAB 2: TERBITKAN SERTIFIKAT (3 JALUR) -->
        <div x-show="activeTab === 'issue'" x-cloak class="dash-card p-6 space-y-5">
            <div class="flex flex-wrap items-center gap-2 border-b border-[#F2ECE0] pb-4">
                <button type="button" @click="issueMode = 'sync'"
                    :class="issueMode === 'sync' ? 'bg-[#0B2538] text-white' : 'bg-[#FAF5EB] text-[#102332] border border-[#DDD4C0]'"
                    class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer transition">
                    1-Klik Tarik Panitia Proker
                </button>
                @if ($canManageAllCertificates)
                    <button type="button" @click="issueMode = 'pengurus'"
                        :class="issueMode === 'pengurus' ? 'bg-[#0B2538] text-white' : 'bg-[#FAF5EB] text-[#102332] border border-[#DDD4C0]'"
                        class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer transition">
                        1-Klik Tarik Pengurus Periode
                    </button>
                @endif
                <button type="button" @click="issueMode = 'bulk'"
                    :class="issueMode === 'bulk' ? 'bg-[#0B2538] text-white' : 'bg-[#FAF5EB] text-[#102332] border border-[#DDD4C0]'"
                    class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer transition">
                    Impor Massal (CSV / Tempel Teks)
                </button>
                <button type="button" @click="issueMode = 'single'"
                    :class="issueMode === 'single' ? 'bg-[#0B2538] text-white' : 'bg-[#FAF5EB] text-[#102332] border border-[#DDD4C0]'"
                    class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer transition">
                    Tambah Satuan (Template / Upload File)
                </button>
            </div>

            <!-- Mode A: 1-Klik Tarik Panitia Proker -->
            <form x-show="issueMode === 'sync'" x-cloak action="{{ route('dashboard.admin.certificates.sync-proker') }}" method="POST" class="space-y-4">
                @csrf
                <p class="text-xs text-[#5F6368]">
                    Otomatis menerbitkan E-Sertifikat untuk seluruh panitia resmi (internal maupun eksternal) pada proker yang dipilih beserta peran divisinya. Duplikat otomatis dilewati.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="dash-label">Pilih Proker *</label>
                        <select name="proker_id" required class="dash-select w-full">
                            <option value="">Pilih Proker...</option>
                            @foreach ($prokers as $p)
                                <option value="{{ $p->id }}" @selected((string) $prokerId === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="dash-label">Template Sertifikat *</label>
                        <select name="certificate_template_id" required class="dash-select w-full">
                            <option value="">Pilih Template...</option>
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }} ({{ $tpl->category }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="dash-label">Kategori *</label>
                        <select name="category" required class="dash-select w-full">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($cat === 'Kepanitiaan')>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="dash-label">Judul Sertifikat *</label>
                        <input type="text" name="title" required placeholder="Contoh: Panitia TIC 2026" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Format Suffix Nomor (Opsional)</label>
                        <input type="text" name="number_prefix" placeholder="Contoh: TIC/HIMATIF/2026" class="dash-input font-mono">
                    </div>
                    <div>
                        <label class="dash-label">Tanggal Terbit</label>
                        <input type="date" name="issued_at" value="{{ now()->toDateString() }}" class="dash-input">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="dash-btn dash-btn-primary">Tarik &amp; Terbitkan Sertifikat Panitia</button>
                </div>
            </form>

            @if ($canManageAllCertificates)
                <!-- Mode A2: 1-Klik Tarik Pengurus Periode -->
                <form x-show="issueMode === 'pengurus'" x-cloak action="{{ route('dashboard.admin.certificates.sync-pengurus') }}" method="POST" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[#5F6368]">
                        Otomatis menerbitkan E-Sertifikat untuk seluruh pengurus pada periode yang dipilih lengkap dengan nama, NIM, email, dan format peran <strong>Jabatan - Divisi</strong>. Duplikat otomatis dilewati.
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="dash-label">Pilih Periode *</label>
                            <select name="period_id" required class="dash-select w-full">
                                <option value="">Pilih Periode...</option>
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}" @selected($period->is_active)>
                                        {{ $period->cabinet_name ?: $period->name }} ({{ $period->assignments_count }} pengurus){{ $period->is_active ? ' - Aktif' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="dash-label">Filter Divisi (Opsional)</label>
                            <select name="division_id" class="dash-select w-full">
                                <option value="">Semua Divisi &amp; BPH</option>
                                @foreach ($divisions as $div)
                                    <option value="{{ $div->id }}">{{ $div->parent_id ? '- ' : '' }}{{ $div->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="dash-label">Template Sertifikat *</label>
                            <select name="certificate_template_id" required class="dash-select w-full">
                                <option value="">Pilih Template...</option>
                                @foreach ($templates as $tpl)
                                    <option value="{{ $tpl->id }}">{{ $tpl->name }} ({{ $tpl->category }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="dash-label">Kategori *</label>
                            <select name="category" required class="dash-select w-full">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}" @selected($cat === 'Pengurus')>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="dash-label">Judul Sertifikat *</label>
                            <input type="text" name="title" required placeholder="Contoh: Sertifikat Pengurus HIMATIF 2025/2026" class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label">Format Suffix Nomor (Opsional)</label>
                            <input type="text" name="number_prefix" placeholder="Contoh: PENGURUS/HIMATIF/2026" class="dash-input font-mono">
                        </div>
                        <div>
                            <label class="dash-label">Tanggal Terbit</label>
                            <input type="date" name="issued_at" value="{{ now()->toDateString() }}" class="dash-input">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="dash-btn dash-btn-primary">Tarik &amp; Terbitkan Sertifikat Pengurus</button>
                    </div>
                </form>
            @endif

            <!-- Mode B: Impor Massal CSV / Teks -->
            <form x-show="issueMode === 'bulk'" x-cloak action="{{ route('dashboard.admin.certificates.bulk-import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="source" :value="bulkSource">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="dash-label">Template Sertifikat *</label>
                        <select name="certificate_template_id" required class="dash-select w-full">
                            <option value="">Pilih Template...</option>
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="dash-label">Judul Sertifikat *</label>
                        <input type="text" name="title" required placeholder="Contoh: Peserta Talk In Tech 2026" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Kategori *</label>
                        <select name="category" required class="dash-select w-full">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($cat === 'Peserta')>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="dash-label">Proker Terkait (Opsional)</label>
                        <select name="proker_id" class="dash-select w-full">
                            <option value="">Umum / Non-Proker</option>
                            @foreach ($prokers as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="dash-label">Peran Default (Jika kolom peran kosong)</label>
                        <input type="text" name="default_role" placeholder="Contoh: Peserta" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Tanggal Terbit</label>
                        <input type="date" name="issued_at" value="{{ now()->toDateString() }}" class="dash-input">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="button" @click="bulkSource = 'text'"
                            :class="bulkSource === 'text' ? 'bg-[#0B2538] text-white' : 'bg-[#FAF5EB] text-[#102332] border border-[#DDD4C0]'"
                            class="px-3.5 py-2.5 rounded-xl text-xs font-bold cursor-pointer">Tempel Teks</button>
                        <button type="button" @click="bulkSource = 'csv'"
                            :class="bulkSource === 'csv' ? 'bg-[#0B2538] text-white' : 'bg-[#FAF5EB] text-[#102332] border border-[#DDD4C0]'"
                            class="px-3.5 py-2.5 rounded-xl text-xs font-bold cursor-pointer">Upload CSV</button>
                    </div>
                </div>

                <div x-show="bulkSource === 'text'">
                    <label class="dash-label">Daftar Penerima (1 baris = Nama, NIM, Peran, Instansi, Email, No. Sertifikat — cukup Nama saja juga bisa)</label>
                    <textarea name="bulk_rows" rows="5" placeholder="Budi Utomo, 242410102056, Peserta, Universitas Jember, budi@mail.unej.ac.id, 001/TIT/2026&#10;Siti Aminah, , Peserta, Universitas Brawijaya, siti@gmail.com, 002/TIT/2026"
                        class="dash-input font-mono text-xs"></textarea>
                </div>

                <div x-show="bulkSource === 'csv'" x-cloak>
                    <label class="dash-label">File CSV (Kolom: Nama, NIM, Peran, Instansi, Email, No. Sertifikat)</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" class="dash-input text-xs">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="dash-btn dash-btn-primary">Terbitkan Sertifikat Massal</button>
                </div>
            </form>

            <!-- Mode C: Tambah Satuan (Template Dinamis atau File Upload Lama) -->
            <form x-show="issueMode === 'single'" x-cloak action="{{ route('dashboard.admin.certificates.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="dash-label">Judul Kegiatan / Sertifikat *</label>
                        <input type="text" name="title" value="{{ old('title') }}" required
                            placeholder="Contoh: Panitia Coding Day 2026" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Kategori *</label>
                        <select name="category" required class="dash-select w-full">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="dash-label">Proker Terkait (Opsional)</label>
                        <select name="proker_id" class="dash-select w-full">
                            <option value="">Umum / Non-Proker</option>
                            @foreach ($prokers as $p)
                                <option value="{{ $p->id }}" @selected((string) old('proker_id', $prokerId) === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="dash-label">Pilih Pengurus (Opsional)</label>
                        <select x-model="selectedUserId" @change="pickPengurus()" class="dash-select w-full">
                            <option value="">Ketik Manual / Pilih</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} {{ $u->nim ? '(' . $u->nim . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="dash-label">Nama Penerima *</label>
                        <input type="text" name="recipient_name" x-model="recipientName" required placeholder="Nama lengkap penerima" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Peran / Jabatan (Opsional)</label>
                        <input type="text" name="recipient_role" value="{{ old('recipient_role') }}" placeholder="Contoh: Anggota SIE PDD" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">NIM / ID Peserta (Opsional)</label>
                        <input type="text" name="nim" x-model="nim" placeholder="24241010xxxx" class="dash-input font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="dash-label">Asal Instansi (Opsional)</label>
                        <input type="text" name="institution" value="{{ old('institution') }}" placeholder="Universitas Jember / Umum" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Email Penerima (Opsional)</label>
                        <input type="email" name="recipient_email" value="{{ old('recipient_email') }}" placeholder="peserta@email.com" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">No. Sertifikat &amp; Tanggal Terbit</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="certificate_number" value="{{ old('certificate_number') }}" placeholder="001/HIMATIF/2026" class="dash-input font-mono text-xs">
                            <input type="date" name="issued_at" value="{{ old('issued_at') }}" class="dash-input text-xs">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start pt-2 border-t border-[#F2ECE0]">
                    <div>
                        <label class="dash-label">Gunakan Template Dinamis (Disarankan — Hemat Storage)</label>
                        <select name="certificate_template_id" x-model="singleTemplateId" class="dash-select w-full">
                            <option value="">Tidak pakai template (unggah file manual)</option>
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }} ({{ $tpl->category }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="singleTemplateId === ''">
                        <label class="dash-label">Atau Upload File Sertifikat Manual (PDF/JPG/PNG)</label>
                        <x-dashboard.file-input name="file" accept=".pdf,image/*" :required="false" button-label="Pilih Sertifikat" hint="PDF, JPG, PNG maks 5 MB" />
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" class="dash-btn dash-btn-primary">+ Simpan E-Sertifikat</button>
                </div>
            </form>
        </div>

        <!-- TAB 3: DAFTAR SERTIFIKAT -->
        <div x-show="activeTab === 'list'" x-cloak class="space-y-4">
            @php
                $certFilterCount = collect([$category, $prokerId])->filter(fn ($v) => $v !== null && $v !== '')->count();
            @endphp
            <x-dashboard.filter-bar
                :action="route('dashboard.admin.certificates.index')"
                :search-value="$search"
                search-placeholder="Cari nama, NIM, atau kegiatan..."
                :reset-url="route('dashboard.admin.certificates.index', ['tab' => 'list'])"
                :active-count="$certFilterCount">
                <x-slot:hidden>
                    <input type="hidden" name="tab" value="list">
                </x-slot:hidden>
                <div>
                    <label class="dash-label">Kategori</label>
                    <select name="category" class="dash-select w-full">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="dash-label">Program Kerja</label>
                    <select name="proker_id" class="dash-select w-full">
                        <option value="">Semua Proker</option>
                        @foreach ($prokers as $p)
                            <option value="{{ $p->id }}" @selected((string) $prokerId === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
            </x-dashboard.filter-bar>

            <form x-show="selectedCertIds.length > 0" x-cloak action="{{ route('dashboard.admin.certificates.bulk-destroy') }}" method="POST"
                data-confirm="Hapus seluruh E-Sertifikat yang dipilih? Tindakan ini tidak dapat dibatalkan."
                class="flex items-center justify-between gap-2 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] px-4 py-2.5">
                @csrf
                @method('DELETE')
                <template x-for="id in selectedCertIds" :key="id">
                    <input type="hidden" name="certificate_ids[]" :value="id">
                </template>
                <span class="text-xs font-bold text-[#0B2538]" x-text="selectedCertIds.length + ' sertifikat dipilih'"></span>
                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus Terpilih</button>
            </form>

            <!-- Mobile Stacked Cards (< md) -->
            <div class="md:hidden space-y-3">
                @if ($certificates->isNotEmpty())
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-[#0B2538] cursor-pointer px-1">
                        <input type="checkbox" @click="toggleAllCerts()"
                            :checked="pageCertIds.length > 0 && selectedCertIds.length === pageCertIds.length"
                            class="rounded border-[#DDD4C0] cursor-pointer">
                        <span>Pilih semua di halaman ini</span>
                    </label>
                @endif
                @forelse ($certificates as $cert)
                    <div class="dash-card p-3.5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <input type="checkbox" :value="{{ $cert->id }}" x-model.number="selectedCertIds"
                                    class="mt-1 rounded border-[#DDD4C0] cursor-pointer shrink-0">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-[#102332] leading-snug">{{ $cert->recipient_name }}</div>
                                    <div class="text-xs text-[#5F6368] mt-0.5 break-words">
                                        @if ($cert->recipient_role)
                                            <span class="font-semibold text-[#8C2518]">{{ $cert->recipient_role }}</span>
                                        @endif
                                        @if ($cert->recipient_role && ($cert->nim || $cert->institution))
                                            <span> — </span>
                                        @endif
                                        @if ($cert->nim)
                                            <span class="font-mono">{{ $cert->nim }}</span>
                                        @endif
                                        @if ($cert->nim && $cert->institution)
                                            <span> | </span>
                                        @endif
                                        @if ($cert->institution)
                                            <span>{{ $cert->institution }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if ($cert->usesTemplate())
                                <span class="dash-badge dash-badge-success shrink-0">Dinamis</span>
                            @else
                                <span class="dash-badge dash-badge-neutral shrink-0">Upload</span>
                            @endif
                        </div>

                        <div class="rounded-xl bg-[#FAF5EB] px-3 py-2 border border-[#DDD4C0]/60 text-xs">
                            <div class="font-semibold text-[#102332]">{{ $cert->title }}</div>
                            <div class="text-[11px] text-[#5F6368] mt-0.5">
                                {{ $cert->proker?->name ?? 'Umum' }}
                                @if ($cert->certificate_number)
                                    — <span class="font-mono">{{ $cert->certificate_number }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-1.5 pt-2 border-t border-[#F2ECE0]">
                            <button type="button" @click="openCertPreview(@js($cert->renderPayload()))"
                                class="dash-btn-sm dash-btn-secondary">Preview</button>
                            <button type="button" @click="copyLink({{ $cert->id }}, @js($cert->downloadPageUrl()))"
                                class="dash-btn-sm dash-btn-soft"
                                x-text="copiedCertId === {{ $cert->id }} ? 'Tersalin!' : 'Salin Link'"></button>
                            <button type="button"
                                @click="editCertModal = @js([
                                    'action' => route('dashboard.admin.certificates.update', $cert),
                                    'recipient_name' => $cert->recipient_name,
                                    'recipient_role' => $cert->recipient_role ?? '',
                                    'nim' => $cert->nim ?? '',
                                    'institution' => $cert->institution ?? '',
                                    'certificate_number' => $cert->certificate_number ?? '',
                                ])"
                                class="dash-btn-sm dash-btn-outline">Edit</button>
                            <form action="{{ route('dashboard.admin.certificates.destroy', $cert) }}" method="POST" class="inline"
                                data-confirm="Hapus sertifikat ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="dash-card p-6 text-center text-sm text-[#5F6368]">Belum ada data E-Sertifikat.</div>
                @endforelse
            </div>

            <div class="hidden md:block dash-table-wrap">
                <div class="overflow-x-auto">
                    <table class="dash-table">
                        <thead class="dash-thead">
                            <tr>
                                <th class="dash-th w-10">
                                    <input type="checkbox" @click="toggleAllCerts()"
                                        :checked="pageCertIds.length > 0 && selectedCertIds.length === pageCertIds.length"
                                        class="rounded border-[#DDD4C0] cursor-pointer" title="Pilih semua di halaman ini">
                                </th>
                                <th class="dash-th">Penerima</th>
                                <th class="dash-th">Kegiatan / Sertifikat</th>
                                <th class="dash-th">Mode</th>
                                <th class="dash-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F2ECE0]">
                            @forelse ($certificates as $cert)
                                <tr class="dash-tr">
                                    <td class="dash-td">
                                        <input type="checkbox" :value="{{ $cert->id }}" x-model.number="selectedCertIds"
                                            class="rounded border-[#DDD4C0] cursor-pointer">
                                    </td>
                                    <td class="dash-td">
                                        <div class="font-bold text-[#102332]">{{ $cert->recipient_name }}</div>
                                        <div class="text-xs text-[#5F6368]">
                                            @if ($cert->recipient_role)
                                                <span class="font-semibold text-[#8C2518]">{{ $cert->recipient_role }}</span>
                                            @endif
                                            @if ($cert->recipient_role && ($cert->nim || $cert->institution))
                                                <span> — </span>
                                            @endif
                                            @if ($cert->nim)
                                                <span class="font-mono">{{ $cert->nim }}</span>
                                            @endif
                                            @if ($cert->nim && $cert->institution)
                                                <span> | </span>
                                            @endif
                                            @if ($cert->institution)
                                                <span>{{ $cert->institution }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="dash-td">
                                        <div class="font-semibold text-[#102332]">{{ $cert->title }}</div>
                                        <div class="text-xs text-[#5F6368]">
                                            {{ $cert->proker?->name ?? 'Umum' }}
                                            @if ($cert->certificate_number)
                                                — <span class="font-mono">{{ $cert->certificate_number }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="dash-td">
                                        @if ($cert->usesTemplate())
                                            <span class="dash-badge dash-badge-success">Template Dinamis</span>
                                        @else
                                            <span class="dash-badge dash-badge-neutral">File Upload</span>
                                        @endif
                                    </td>
                                    <td class="dash-td text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <button type="button" @click="openCertPreview(@js($cert->renderPayload()))"
                                                class="dash-btn-sm dash-btn-secondary">Preview</button>
                                            <button type="button" @click="copyLink({{ $cert->id }}, @js($cert->downloadPageUrl()))"
                                                class="dash-btn-sm dash-btn-soft"
                                                x-text="copiedCertId === {{ $cert->id }} ? 'Tersalin!' : 'Salin Link'"></button>
                                            <button type="button"
                                                @click="editCertModal = @js([
                                                    'action' => route('dashboard.admin.certificates.update', $cert),
                                                    'recipient_name' => $cert->recipient_name,
                                                    'recipient_role' => $cert->recipient_role ?? '',
                                                    'nim' => $cert->nim ?? '',
                                                    'institution' => $cert->institution ?? '',
                                                    'certificate_number' => $cert->certificate_number ?? '',
                                                ])"
                                                class="dash-btn-sm dash-btn-outline">Edit</button>
                                            <form action="{{ route('dashboard.admin.certificates.destroy', $cert) }}" method="POST" class="inline"
                                                data-confirm="Hapus sertifikat ini?">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-[#5F6368]">Belum ada data E-Sertifikat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <x-dashboard.pagination :paginator="$certificates" />
        </div>

        <!-- Preview Modal (Supports Template Canvas & Legacy File) -->
        <div x-show="previewPayload !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/70 p-4"
            @keydown.escape.window="previewPayload = null">
            <div @click.away="previewPayload = null" class="bg-white rounded-[28px] shadow-2xl max-w-4xl w-full overflow-hidden border border-[#DDD4C0]">
                <div class="px-6 py-4 border-b border-[#F2ECE0] flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base font-bold text-[#0B2538]" x-text="previewPayload?.title"></h3>
                        <p class="text-xs text-[#5F6368]" x-text="previewPayload?.recipient_name"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <template x-if="previewPayload?.uses_template">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="downloadPng(previewPayload)" class="dash-btn-sm dash-btn-outline">Unduh PNG</button>
                                <button type="button" @click="downloadPdf(previewPayload)" class="dash-btn-sm dash-btn-primary">Unduh PDF</button>
                            </div>
                        </template>
                        <button type="button" @click="previewPayload = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                    </div>
                </div>
                <div class="p-4 bg-[#FAF5EB] flex items-center justify-center max-h-[75vh] overflow-auto">
                    <template x-if="previewPayload?.uses_template">
                        <canvas x-ref="adminPreviewCanvas" class="max-h-[65vh] max-w-full rounded-xl shadow bg-white"></canvas>
                    </template>
                    <template x-if="previewPayload && !previewPayload.uses_template && previewPayload.is_pdf">
                        <iframe :src="previewPayload.file_url" class="w-full h-[65vh] rounded-xl border border-[#DDD4C0] bg-white"></iframe>
                    </template>
                    <template x-if="previewPayload && !previewPayload.uses_template && !previewPayload.is_pdf">
                        <img :src="previewPayload.file_url" :alt="previewPayload.title" class="max-h-[65vh] max-w-full rounded-xl shadow">
                    </template>
                </div>
            </div>
        </div>

        <!-- Quick Edit Modal (Typo Fix) -->
        <div x-show="editCertModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 p-4"
            @keydown.escape.window="editCertModal = null">
            <div @click.away="editCertModal = null" class="bg-white rounded-[28px] border border-[#DDD4C0] shadow-2xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-lg font-bold text-[#0B2538]">Edit Data Sertifikat</h3>
                    <button type="button" @click="editCertModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <template x-if="editCertModal">
                    <form :action="editCertModal.action" method="POST" class="space-y-3.5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="dash-label">Nama Penerima *</label>
                            <input type="text" name="recipient_name" x-model="editCertModal.recipient_name" required class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label">Peran / Divisi</label>
                            <input type="text" name="recipient_role" x-model="editCertModal.recipient_role" class="dash-input">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="dash-label">NIM</label>
                                <input type="text" name="nim" x-model="editCertModal.nim" class="dash-input font-mono">
                            </div>
                            <div>
                                <label class="dash-label">No. Sertifikat</label>
                                <input type="text" name="certificate_number" x-model="editCertModal.certificate_number" class="dash-input font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="dash-label">Instansi</label>
                            <input type="text" name="institution" x-model="editCertModal.institution" class="dash-input">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editCertModal = null" class="dash-btn dash-btn-soft">Batal</button>
                            <button type="submit" class="dash-btn dash-btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-dashboard.layout>
