<x-frontpage.layout title="E-Sertifikat HIMATIF" page-class="blog">
    <section class="min-h-screen bg-[#002F49] py-14 px-4 sm:px-6"
        x-data="{
            previewCert: null,
            emailCert: null,
            targetEmail: '',
            busyId: null,
            async openPreview(payload) {
                this.previewCert = payload;
                if (payload.uses_template) {
                    this.$nextTick(async () => {
                        if (this.$refs.publicPreviewCanvas && window.HimatifCert) {
                            await window.HimatifCert.renderCertificateToCanvas(this.$refs.publicPreviewCanvas, payload);
                        }
                    });
                }
            },
            async downloadPng(payload) {
                if (!window.HimatifCert) return;
                this.busyId = payload.id + '-png';
                try {
                    await window.HimatifCert.downloadCertificatePng(payload);
                } finally {
                    this.busyId = null;
                }
            },
            async downloadPdf(payload) {
                if (!window.HimatifCert) return;
                this.busyId = payload.id + '-pdf';
                try {
                    await window.HimatifCert.downloadCertificatePdf(payload);
                } finally {
                    this.busyId = null;
                }
            }
        }">
        <div class="max-w-4xl mx-auto space-y-6">
            <!-- Hero Search Card -->
            <div class="bg-[#FEF9F1] rounded-3xl shadow-xl p-6 sm:p-10 text-center space-y-4">
                <span class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider">
                    Portal E-Sertifikat HIMATIF
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#002F49]">Cari &amp; Unduh Sertifikat Anda</h1>
                <p class="text-sm sm:text-base text-slate-600 max-w-xl mx-auto">
                    Terbuka untuk <strong>peserta internal maupun eksternal</strong> (lomba nasional seperti TIC, seminar, pelatihan, dan kepanitiaan HIMATIF). Masukkan <strong>Nama Lengkap</strong>, <strong>NIM/ID</strong>, <strong>Asal Instansi</strong>, atau <strong>No. Sertifikat</strong> untuk langsung mengunduh PNG/PDF atau kirim ke email Anda.
                </p>

                <form action="{{ route('frontpage.certificates.index') }}" method="GET"
                    class="flex flex-col sm:flex-row gap-2.5 max-w-xl mx-auto pt-2">
                    <input type="search" name="q" value="{{ $query }}" required minlength="3"
                        placeholder="Cari Nama, NIM, Instansi, atau No. Sertifikat (min. 3 karakter)..."
                        class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-[#002F49] focus:outline-none">
                    <button type="submit"
                        class="px-6 py-3 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-extrabold cursor-pointer transition shrink-0">
                        Cari Sertifikat
                    </button>
                </form>
            </div>

            @if (session('success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm font-bold text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-4 text-sm font-bold text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if ($query !== '')
                <div class="space-y-4">
                    <div class="flex items-center justify-between text-white/90 text-sm">
                        <span>Hasil pencarian untuk <strong>"{{ $query }}"</strong></span>
                        <span class="font-mono text-xs">{{ $certificates->count() }} sertifikat ditemukan</span>
                    </div>

                    @forelse ($certificates as $cert)
                        @php
                            $payload = $cert->renderPayload();
                            $maskedEmail = $cert->maskedRecipientEmail();
                        @endphp
                        <div class="bg-white rounded-2xl shadow-md p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#910E19]/10 text-[#910E19]">
                                        {{ $cert->category }}
                                    </span>
                                    @if ($cert->proker)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                            {{ $cert->proker->name }}
                                        </span>
                                    @endif
                                    @if ($cert->recipient_role)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FAF5EB] text-[#002F49] border border-[#DDD4C0]">
                                            {{ $cert->recipient_role }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-base font-extrabold text-[#002F49]">{{ $cert->title }}</h3>
                                <p class="text-xs text-slate-600 flex flex-wrap items-center gap-2">
                                    <strong>{{ $cert->recipient_name }}</strong>
                                    @if ($cert->nim) <span class="px-2 py-0.5 rounded-md bg-slate-100 font-mono text-slate-700">NIM {{ $cert->nim }}</span> @endif
                                    @if ($cert->institution) <span class="text-slate-500">{{ $cert->institution }}</span> @endif
                                    @if ($cert->issued_at) <span class="text-slate-500">{{ $cert->issued_at->format('d M Y') }}</span> @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                    @click="openPreview(@js($payload))"
                                    class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold cursor-pointer">
                                    Preview
                                </button>

                                @if ($cert->usesTemplate())
                                    <button type="button"
                                        @click="downloadPng(@js($payload))"
                                        :disabled="busyId === '{{ $cert->id }}-png'"
                                        class="px-3.5 py-2 rounded-xl bg-[#002F49] hover:bg-[#0B2538] text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        <span x-text="busyId === '{{ $cert->id }}-png' ? 'Menyiapkan...' : 'Unduh PNG'"></span>
                                    </button>
                                    <button type="button"
                                        @click="downloadPdf(@js($payload))"
                                        :disabled="busyId === '{{ $cert->id }}-pdf'"
                                        class="px-3.5 py-2 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        <span x-text="busyId === '{{ $cert->id }}-pdf' ? 'Menyiapkan...' : 'Unduh PDF'"></span>
                                    </button>
                                @elseif ($cert->fileUrl())
                                    <a href="{{ $cert->fileUrl() }}" download
                                        class="px-3.5 py-2 rounded-xl bg-[#002F49] hover:bg-[#0B2538] text-white text-xs font-bold">
                                        Unduh
                                    </a>
                                @endif

                                <button type="button"
                                    @click="emailCert = @js([
                                        'title' => $cert->title,
                                        'action' => route('frontpage.certificates.send-email', $cert),
                                        'maskedEmail' => $maskedEmail,
                                        'usesTemplate' => $cert->usesTemplate(),
                                    ]); targetEmail = ''"
                                    class="px-3.5 py-2 rounded-xl border border-[#910E19]/30 bg-[#FEF9F1] hover:bg-[#910E19] hover:text-white text-[#910E19] text-xs font-bold cursor-pointer transition">
                                    Kirim ke Email
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-2xl p-8 text-center text-sm text-slate-600">
                            Tidak ditemukan sertifikat untuk <strong>"{{ $query }}"</strong>. Pastikan ejaan Nama atau NIM sudah benar.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>

        <!-- Preview Modal -->
        <div x-show="previewCert !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4"
            @keydown.escape.window="previewCert = null">
            <div @click.away="previewCert = null" class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#002F49]" x-text="previewCert?.title"></h3>
                        <p class="text-xs text-slate-500" x-text="previewCert?.recipient_name"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <template x-if="previewCert?.uses_template">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="downloadPng(previewCert)" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800 cursor-pointer">Unduh PNG</button>
                                <button type="button" @click="downloadPdf(previewCert)" class="px-3 py-1.5 rounded-lg bg-[#910E19] text-xs font-bold text-white cursor-pointer">Unduh PDF</button>
                            </div>
                        </template>
                        <button type="button" @click="previewCert = null" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer px-1">✕</button>
                    </div>
                </div>
                <div class="p-4 bg-slate-100 flex items-center justify-center" style="min-height: 420px; max-height: 75vh; overflow: auto;">
                    <template x-if="previewCert?.uses_template">
                        <canvas x-ref="publicPreviewCanvas" class="max-h-[65vh] max-w-full rounded-lg shadow bg-white"></canvas>
                    </template>
                    <template x-if="previewCert && !previewCert.uses_template && previewCert.is_pdf">
                        <iframe :src="previewCert.file_url" class="w-full h-[65vh] rounded-lg border border-slate-200 bg-white"></iframe>
                    </template>
                    <template x-if="previewCert && !previewCert.uses_template && !previewCert.is_pdf">
                        <img loading="lazy" decoding="async" :src="previewCert.file_url" :alt="previewCert.title" class="max-h-[65vh] max-w-full rounded-lg shadow">
                    </template>
                </div>
            </div>
        </div>

        <!-- Send Email Modal -->
        <div x-show="emailCert !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4"
            @keydown.escape.window="emailCert = null">
            <div @click.away="emailCert = null" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-[#002F49]">Kirim Sertifikat ke Email</h3>
                    <button type="button" @click="emailCert = null" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
                <p class="text-xs text-slate-600" x-show="emailCert?.usesTemplate">
                    Tautan unduh langsung E-Sertifikat <strong x-text="emailCert?.title"></strong> (PNG &amp; PDF) akan dikirim ke email tujuan Anda.
                </p>
                <p class="text-xs text-slate-600" x-show="emailCert && !emailCert.usesTemplate">
                    File sertifikat <strong x-text="emailCert?.title"></strong> akan dikirim sebagai lampiran ke email tujuan Anda.
                </p>
                <template x-if="emailCert">
                    <form :action="emailCert.action" method="POST" class="space-y-4">
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email Tujuan *</label>
                            <input type="email" name="email" x-model="targetEmail" required
                                placeholder="nama@email.com"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <p class="mt-1.5 text-[11px] text-slate-500" x-show="emailCert?.maskedEmail">
                                Email terdaftar: <span class="font-mono font-bold text-slate-700" x-text="emailCert?.maskedEmail"></span> (ketik lengkap untuk konfirmasi).
                            </p>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="emailCert = null"
                                class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-[#910E19] text-white text-xs font-bold cursor-pointer">Kirim Sekarang</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </section>
</x-frontpage.layout>
