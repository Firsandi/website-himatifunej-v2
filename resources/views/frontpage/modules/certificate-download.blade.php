<x-frontpage.layout :title="'Unduh E-Sertifikat — ' . $certificate->recipient_name" page-class="blog">
    @php
        $payload = $certificate->renderPayload();
    @endphp
    <div class="min-h-screen bg-[#013049]"
        x-data="{
            payload: @js($payload),
            ready: false,
            busy: false,
            async init() {
                if (this.payload.uses_template && this.$refs.downloadCanvas && window.HimatifCert) {
                    await window.HimatifCert.renderCertificateToCanvas(this.$refs.downloadCanvas, this.payload);
                    this.ready = true;
                }
            },
            async downloadPng() {
                if (!window.HimatifCert) return;
                this.busy = true;
                try {
                    await window.HimatifCert.downloadCertificatePng(this.payload);
                } finally {
                    this.busy = false;
                }
            },
            async downloadPdf() {
                if (!window.HimatifCert) return;
                this.busy = true;
                try {
                    await window.HimatifCert.downloadCertificatePdf(this.payload);
                } finally {
                    this.busy = false;
                }
            }
        }">
        <!-- Frontpage Signature Cream Top Bar -->
        <div class="bg-[#FEF9F1] pt-6 pb-5 sm:pt-10 sm:pb-8 px-4 sm:px-6 rounded-b-[28px] sm:rounded-b-[64px]">
            <div class="max-w-4xl mx-auto flex items-center gap-2 text-xs sm:text-sm font-bold text-[#013049]/75">
                <a href="{{ route('frontpage.certificates.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-3.5 py-1.5 text-xs font-extrabold transition shrink-0 shadow">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke E-Sertifikat</span>
                </a>
                <span class="text-[#013049]/35">/</span>
                <span class="text-[#013049] font-extrabold truncate">{{ $certificate->category }}</span>
            </div>
        </div>

        <section class="py-6 sm:py-10 px-4 sm:px-6">
            <div class="max-w-4xl mx-auto space-y-4 sm:space-y-6">
                <div class="bg-[#FEF9F1] rounded-3xl shadow-xl p-5 sm:p-8 space-y-5 opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-[#DDD4C0] pb-5">
                    <div class="space-y-1">
                        <span class="inline-block px-3 py-1 rounded-full bg-[#910E19] text-white text-[11px] font-extrabold uppercase tracking-wider">
                            {{ $certificate->category }}
                        </span>
                        <h1 class="text-2xl font-extrabold text-[#002F49] leading-tight">{{ $certificate->title }}</h1>
                        <p class="text-sm text-slate-600">
                            Diberikan kepada <strong class="text-[#002F49]">{{ $certificate->recipient_name }}</strong>
                            @if ($certificate->recipient_role)
                                — {{ $certificate->recipient_role }}
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" @click="downloadPng()" :disabled="busy"
                            class="px-5 py-2.5 rounded-full bg-[#002F49] hover:bg-[#0B2538] text-white text-xs font-extrabold cursor-pointer disabled:opacity-60">
                            Unduh PNG
                        </button>
                        <button type="button" @click="downloadPdf()" :disabled="busy"
                            class="px-5 py-2.5 rounded-full bg-[#910E19] hover:bg-[#760b14] text-white text-xs font-extrabold cursor-pointer disabled:opacity-60">
                            Unduh PDF
                        </button>
                    </div>
                </div>

                <div class="rounded-2xl bg-white border border-[#DDD4C0] p-3 flex items-center justify-center min-h-[320px]">
                    <canvas x-ref="downloadCanvas" class="w-full h-auto max-h-[70vh] object-contain rounded-xl"></canvas>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <span>
                        @if ($certificate->certificate_number)
                            No. Sertifikat: <span class="font-mono font-bold text-[#002F49]">{{ $certificate->certificate_number }}</span>
                        @endif
                    </span>
                    <a href="{{ route('frontpage.certificates.index') }}" class="font-bold text-[#910E19] hover:underline">
                        &larr; Kembali ke Portal E-Sertifikat
                    </a>
                </div>
            </div>
            </div>
        </section>
    </div>
</x-frontpage.layout>
