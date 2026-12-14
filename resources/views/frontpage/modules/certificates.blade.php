<x-frontpage.layout title="E-Sertifikat HIMATIF" page-class="blog">
    <section class="min-h-screen bg-[#002F49] py-14 px-4 sm:px-6"
        x-data="{ previewCert: null, emailCert: null, targetEmail: '' }">
        <div class="max-w-4xl mx-auto space-y-6">
            <!-- Hero Search Card -->
            <div class="bg-[#FEF9F1] rounded-3xl shadow-xl p-6 sm:p-10 text-center space-y-4">
                <span class="inline-block px-4 py-1 rounded-full bg-[#910E19] text-white text-xs font-extrabold uppercase tracking-wider">
                    Portal E-Sertifikat HIMATIF
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#002F49]">Cari &amp; Klaim Sertifikat Anda</h1>
                <p class="text-sm sm:text-base text-slate-600 max-w-xl mx-auto">
                    Terbuka untuk <strong>peserta internal maupun eksternal</strong> (lomba nasional seperti TIC, seminar, pelatihan, dan kepanitiaan HIMATIF). Masukkan <strong>Nama Lengkap</strong>, <strong>NIM/ID</strong>, <strong>Asal Instansi</strong>, atau <strong>No. Sertifikat</strong> untuk pratinjau dan kirim ke email Anda.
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
                                </div>
                                <h3 class="text-base font-extrabold text-[#002F49]">{{ $cert->title }}</h3>
                                <p class="text-xs text-slate-600">
                                    <strong>{{ $cert->recipient_name }}</strong>
                                    @if ($cert->nim) <span class="px-2 py-0.5 rounded-md bg-slate-100 font-mono text-slate-700">NIM {{ $cert->nim }}</span> @endif
                                    @if ($cert->institution) <span class="text-slate-500">{{ $cert->institution }}</span> @endif
                                    @if ($cert->issued_at) <span class="text-slate-500">{{ $cert->issued_at->format('d M Y') }}</span> @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                    @click="previewCert = {{ \Illuminate\Support\Js::from([
                                        'title' => $cert->title,
                                        'recipient' => $cert->recipient_name,
                                        'url' => $cert->fileUrl(),
                                        'isPdf' => $cert->isPdf(),
                                    ]) }}"
                                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold cursor-pointer">
                                    Preview
                                </button>
                                @php
                                    $defaultEmail = $cert->recipient_email
                                        ?: ($cert->nim && preg_match('/^\d{2}241010\d{4}$/', $cert->nim) ? $cert->nim . '@mail.unej.ac.id' : '');
                                @endphp
                                <button type="button"
                                    @click="emailCert = {{ \Illuminate\Support\Js::from([
                                        'title' => $cert->title,
                                        'action' => route('frontpage.certificates.send-email', $cert),
                                        'defaultEmail' => $defaultEmail,
                                    ]) }}; targetEmail = emailCert.defaultEmail"
                                    class="px-4 py-2 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-xs font-bold cursor-pointer">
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
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
            <div @click.away="previewCert = null" class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#002F49]" x-text="previewCert?.title"></h3>
                        <p class="text-xs text-slate-500" x-text="previewCert?.recipient"></p>
                    </div>
                    <button type="button" @click="previewCert = null" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
                <div class="p-4 bg-slate-100 flex items-center justify-center" style="min-height: 420px; max-height: 75vh; overflow: auto;">
                    <template x-if="previewCert && previewCert.isPdf">
                        <iframe :src="previewCert.url" class="w-full h-[65vh] rounded-lg border border-slate-200 bg-white"></iframe>
                    </template>
                    <template x-if="previewCert && !previewCert.isPdf">
                        <img loading="lazy" decoding="async" :src="previewCert.url" :alt="previewCert.title" class="max-h-[65vh] max-w-full rounded-lg shadow">
                    </template>
                </div>
            </div>
        </div>

        <!-- Send Email Modal -->
        <div x-show="emailCert !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
            <div @click.away="emailCert = null" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-[#002F49]">Kirim Sertifikat ke Email</h3>
                    <button type="button" @click="emailCert = null" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
                <p class="text-xs text-slate-600">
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
