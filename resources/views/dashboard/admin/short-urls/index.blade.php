<x-dashboard.layout title="Short URL" header="Short URL HIMATIF">
    <x-dashboard.page-header
        eyebrow="Layanan Internal"
        title="Short URL"
        description="Buat tautan pendek resmi HIMATIF dan pantau statistik jumlah klik secara real-time." />

    <div x-data="shortUrlManager()" @keydown.escape.window="editing = null; closeQr()">
        <!-- Summary Cards -->
        <div class="grid grid-cols-3 gap-2.5 sm:gap-4 mb-5 sm:mb-6">
            <x-dashboard.stat-card label="Total Short URL" :value="number_format($stats['total'])" accent="navy" />
            <x-dashboard.stat-card label="Link Aktif" :value="number_format($stats['active'])" accent="emerald" />
            <x-dashboard.stat-card label="Total Klik" :value="number_format($stats['clicks'])" accent="maroon" />
        </div>

        <!-- Create Form -->
        <div class="dash-card rounded-[32px] p-6 mb-6">
            <h3 class="text-base font-extrabold text-[#0B2538] mb-4">Buat Short URL Baru</h3>
            <form action="{{ route('dashboard.admin.short-urls.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div>
                        <label for="original_url" class="block text-xs font-bold text-[#102332] mb-1.5">URL Tujuan *</label>
                        <input id="original_url" type="url" name="original_url" value="{{ old('original_url') }}" required
                            placeholder="https://forms.gle/... atau https://docs.google.com/..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                        @error('original_url')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="code" class="block text-xs font-bold text-[#102332] mb-1.5">Alias Custom (Opsional)</label>
                        <div class="flex rounded-xl border border-slate-300 overflow-hidden bg-white">
                            <span class="px-3 py-2.5 bg-slate-100 text-[#5F6368] text-xs font-mono flex items-center border-r border-slate-300 shrink-0">
                                {{ rtrim(url('/'), '/') }}/
                            </span>
                            <input id="code" type="text" name="code" value="{{ old('code') }}"
                                placeholder="oprec/namalink (kosong = acak)"
                                class="w-full px-3 py-2.5 text-sm font-mono focus:outline-none">
                        </div>
                        @error('code')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="title" class="block text-xs font-bold text-[#102332] mb-1.5">Judul / Catatan (Opsional)</label>
                        <input id="title" type="text" name="title" value="{{ old('title') }}"
                            placeholder="Contoh: Form Oprek Pengurus 2026"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="expires_at" class="block text-xs font-bold text-[#102332] mb-1.5">Kadaluarsa (Opsional)</label>
                        <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked
                                class="rounded border-slate-300 text-[#8C2518]">
                            <span>Aktif</span>
                        </label>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-sm font-bold cursor-pointer transition">
                            + Buat Link
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Search -->
        <x-dashboard.filter-bar
            :action="route('dashboard.admin.short-urls.index')"
            :search-value="$search"
            search-placeholder="Cari alamat singkat, judul, atau URL tujuan..."
            :reset-url="route('dashboard.admin.short-urls.index')"
            :has-filters="false" />

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3 mb-4">
            @forelse ($shortUrls as $item)
                @php
                    $fullShortUrl = $item->shortLink();
                    $isExpired = $item->expires_at !== null && $item->expires_at->isPast();
                @endphp
                <div class="dash-card p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ $fullShortUrl }}" target="_blank" rel="noopener noreferrer"
                                class="font-mono text-sm font-bold text-[#8C2518] hover:underline break-all">
                                /{{ $item->code }}
                            </a>
                            @if ($item->title)
                                <div class="text-xs font-semibold text-[#0B2538] mt-0.5">{{ $item->title }}</div>
                            @endif
                        </div>
                        <span class="dash-badge shrink-0 {{ ($item->is_active && ! $isExpired) ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                            {{ $isExpired ? 'Kadaluarsa' : ($item->is_active ? 'Aktif' : 'Nonaktif') }}
                        </span>
                    </div>
                    <a href="{{ $item->original_url }}" target="_blank" rel="noopener noreferrer"
                        class="text-[11px] text-[#5F6368] hover:underline block truncate">
                        {{ $item->original_url }}
                    </a>
                    <div class="pt-2 border-t border-[#F2ECE0] flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[#0B2538]">{{ number_format($item->clicks) }} klik</span>
                        <div class="flex items-center flex-wrap justify-end gap-1.5">
                            <button type="button"
                                @click="copyUrl('{{ $fullShortUrl }}', '{{ $item->code }}')"
                                class="dash-btn-sm dash-btn-soft cursor-pointer">
                                <span x-show="copiedCode !== '{{ $item->code }}'">Salin</span>
                                <span x-show="copiedCode === '{{ $item->code }}'" x-cloak class="text-emerald-700">Tersalin</span>
                            </button>
                            <button type="button"
                                @click="openQr({{ \Illuminate\Support\Js::from([
                                    'code' => $item->code,
                                    'title' => $item->title ?? '',
                                    'url' => $fullShortUrl,
                                ]) }})"
                                class="dash-btn-sm bg-[#0B2538]/10 hover:bg-[#0B2538]/15 text-[#0B2538] font-bold cursor-pointer inline-flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1" />
                                    <rect x="14" y="3" width="7" height="7" rx="1" />
                                    <rect x="3" y="14" width="7" height="7" rx="1" />
                                    <path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM18 18h3v3h-3z" />
                                </svg>
                                <span>QR</span>
                            </button>
                            <button type="button"
                                @click="editing = {{ \Illuminate\Support\Js::from([
                                    'id' => $item->id,
                                    'action' => route('dashboard.admin.short-urls.update', $item),
                                    'code' => $item->code,
                                    'title' => $item->title ?? '',
                                    'original_url' => $item->original_url,
                                    'is_active' => (bool) $item->is_active,
                                    'expires_at' => $item->expires_at?->format('Y-m-d\TH:i') ?? '',
                                ]) }}"
                                class="dash-btn-sm dash-btn-warning cursor-pointer">Edit</button>
                            <form action="{{ route('dashboard.admin.short-urls.destroy', $item) }}" method="POST" class="inline"
                                data-confirm="Hapus short URL /{{ $item->code }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada Short URL.</div>
            @endforelse
        </div>

        <!-- Table -->
        <div class="hidden md:block bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F2ECE0]/60 text-[#5F6368] uppercase text-xs font-bold border-b border-[#DDD4C0]/70">
                        <tr>
                            <th class="px-6 py-3.5">Short Link</th>
                            <th class="px-6 py-3.5">Tujuan</th>
                            <th class="px-6 py-3.5">Klik</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($shortUrls as $item)
                            @php
                                $fullShortUrl = $item->shortLink();
                                $isExpired = $item->expires_at !== null && $item->expires_at->isPast();
                            @endphp
                            <tr class="hover:bg-[#F2ECE0]/60/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $fullShortUrl }}" target="_blank" rel="noopener noreferrer"
                                            class="font-mono font-bold text-[#8C2518] hover:underline">
                                            /{{ $item->code }}
                                        </a>
                                        <button type="button"
                                            @click="copyUrl('{{ $fullShortUrl }}', '{{ $item->code }}')"
                                            class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-[#102332] text-[11px] font-bold cursor-pointer">
                                            <span x-show="copiedCode !== '{{ $item->code }}'">Salin</span>
                                            <span x-show="copiedCode === '{{ $item->code }}'" x-cloak class="text-emerald-700">Tersalin!</span>
                                        </button>
                                        <button type="button"
                                            @click="openQr({{ \Illuminate\Support\Js::from([
                                                'code' => $item->code,
                                                'title' => $item->title ?? '',
                                                'url' => $fullShortUrl,
                                            ]) }})"
                                            title="Buat & unduh QR Code"
                                            class="px-2 py-1 rounded-md bg-[#0B2538]/10 hover:bg-[#0B2538]/15 text-[#0B2538] text-[11px] font-bold cursor-pointer inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="3" width="7" height="7" rx="1" />
                                                <rect x="14" y="3" width="7" height="7" rx="1" />
                                                <rect x="3" y="14" width="7" height="7" rx="1" />
                                                <path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM18 18h3v3h-3z" />
                                            </svg>
                                            <span>QR</span>
                                        </button>
                                    </div>
                                    @if ($item->title)
                                        <div class="text-xs text-[#5F6368] mt-1">{{ $item->title }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 max-w-xs">
                                    <a href="{{ $item->original_url }}" target="_blank" rel="noopener noreferrer"
                                        class="text-xs text-[#5F6368] hover:text-[#102332] hover:underline block truncate"
                                        title="{{ $item->original_url }}">
                                        {{ $item->original_url }}
                                    </a>
                                    @if ($item->expires_at)
                                        <div class="text-[11px] {{ $isExpired ? 'text-red-600 font-semibold' : 'text-slate-400' }} mt-0.5">
                                            Exp: {{ $item->expires_at->format('d M Y H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-[#102332]">{{ number_format($item->clicks) }}</td>
                                <td class="px-6 py-4">
                                    @if ($isExpired)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Kadaluarsa</span>
                                    @elseif ($item->is_active)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-[#5F6368]">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                                    <form action="{{ route('dashboard.admin.short-urls.toggle-status', $item) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#102332] text-xs font-bold cursor-pointer">
                                            {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button type="button"
                                        @click="editing = {{ \Illuminate\Support\Js::from([
                                            'id' => $item->id,
                                            'action' => route('dashboard.admin.short-urls.update', $item),
                                            'code' => $item->code,
                                            'title' => $item->title ?? '',
                                            'original_url' => $item->original_url,
                                            'is_active' => (bool) $item->is_active,
                                            'expires_at' => $item->expires_at?->format('Y-m-d\TH:i') ?? '',
                                        ]) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold cursor-pointer">
                                        Edit
                                    </button>
                                    <form action="{{ route('dashboard.admin.short-urls.destroy', $item) }}" method="POST" class="inline"
                                        data-confirm="Hapus short URL /{{ $item->code }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-[#5F6368]">Belum ada Short URL.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$shortUrls" />

        <!-- Edit Modal -->
        <div x-show="editing !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
            <div @click.away="editing = null" class="bg-white rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-7 sm:p-8 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Layanan Internal</div>
                        <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-0.5">Edit Short URL</h3>
                    </div>
                    <button type="button" @click="editing = null"
                        class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer transition shrink-0">✕</button>
                </div>
                <template x-if="editing">
                    <form :action="editing.action" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="dash-label">Alias</label>
                            <input type="text" name="code" x-model="editing.code" required class="dash-input font-mono">
                        </div>
                        <div>
                            <label class="dash-label">URL Tujuan</label>
                            <input type="url" name="original_url" x-model="editing.original_url" required class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label">Judul / Catatan</label>
                            <input type="text" name="title" x-model="editing.title" class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label">Kadaluarsa (Opsional)</label>
                            <input type="datetime-local" name="expires_at" x-model="editing.expires_at" class="dash-input">
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" :checked="editing.is_active"
                                class="rounded border-[#DDD4C0] text-[#8C2518] focus:ring-[#8C2518]">
                            <span>Aktif</span>
                        </label>
                        <div class="flex justify-end gap-2.5 pt-4 border-t border-[#F2ECE0]">
                            <button type="button" @click="editing = null" class="dash-btn dash-btn-soft dash-btn-sm px-5 py-2.5">
                                Batal
                            </button>
                            <button type="submit" class="dash-btn dash-btn-primary dash-btn-sm px-6 py-2.5">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
        <!-- QR Code Modal -->
        <div x-show="qrItem !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
            <div @click.away="closeQr()" class="bg-white rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-md w-full p-6 sm:p-7 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div class="min-w-0">
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">QR Code Short URL</div>
                        <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-0.5 truncate"
                            x-text="qrItem?.title || ('/' + (qrItem?.code || ''))"></h3>
                    </div>
                    <button type="button" @click="closeQr()"
                        class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer transition shrink-0">✕</button>
                </div>

                <!-- QR Preview -->
                <div class="flex flex-col items-center justify-center rounded-2xl border border-[#DDD4C0]/80 p-5 mb-4"
                    :class="qrTransparent ? 'bg-[repeating-conic-gradient(#e2e8f0_0%_25%,#ffffff_0%_50%)] [background-size:16px_16px]' : 'bg-[#FAF6EE]'">
                    <div class="rounded-2xl p-3 shadow-sm border border-[#DDD4C0]/70"
                        :class="qrTransparent ? 'bg-transparent border-dashed' : 'bg-white'">
                        <canvas x-ref="qrCanvas" class="block max-w-full h-auto"></canvas>
                    </div>
                    <p x-show="qrError" x-cloak class="text-xs text-red-600 font-semibold mt-3" x-text="qrError"></p>
                </div>

                <!-- Link Display + Copy -->
                <div class="flex items-center gap-2 rounded-xl bg-[#F2ECE0]/70 border border-[#DDD4C0]/70 px-3 py-2 mb-4">
                    <span class="font-mono text-xs font-semibold text-[#102332] truncate flex-1" x-text="qrItem?.url"></span>
                    <button type="button"
                        @click="qrItem && copyUrl(qrItem.url, 'modal-' + qrItem.code)"
                        class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-[#DDD4C0] text-[#102332] text-[11px] font-bold cursor-pointer shrink-0">
                        <span x-show="copiedCode !== ('modal-' + qrItem?.code)">Salin Link</span>
                        <span x-show="copiedCode === ('modal-' + qrItem?.code)" x-cloak class="text-emerald-700">Tersalin!</span>
                    </button>
                </div>

                <!-- Customization Controls -->
                <div class="space-y-3.5 mb-5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold text-[#102332]">Warna QR</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="setQrColor('#0B2538')" title="Navy HIMATIF"
                                class="w-6 h-6 rounded-full bg-[#0B2538] cursor-pointer transition ring-offset-2"
                                :class="qrColor.toLowerCase() === '#0b2538' ? 'ring-2 ring-[#8C2518]' : 'ring-1 ring-slate-300'"></button>
                            <button type="button" @click="setQrColor('#8C2518')" title="Maroon HIMATIF"
                                class="w-6 h-6 rounded-full bg-[#8C2518] cursor-pointer transition ring-offset-2"
                                :class="qrColor.toLowerCase() === '#8c2518' ? 'ring-2 ring-[#0B2538]' : 'ring-1 ring-slate-300'"></button>
                            <button type="button" @click="setQrColor('#000000')" title="Hitam"
                                class="w-6 h-6 rounded-full bg-black cursor-pointer transition ring-offset-2"
                                :class="qrColor.toLowerCase() === '#000000' ? 'ring-2 ring-[#8C2518]' : 'ring-1 ring-slate-300'"></button>
                            <label class="inline-flex items-center gap-1 pl-1.5 cursor-pointer" title="Pilih warna custom">
                                <input type="color" x-model="qrColor" @input="renderQr()"
                                    class="w-6 h-6 rounded border border-slate-300 cursor-pointer p-0 bg-transparent">
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <label for="qr-size" class="text-xs font-bold text-[#102332]">Ukuran Unduh PNG</label>
                        <select id="qr-size" x-model.number="qrSize"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#102332]">
                            <option value="512">512 x 512 px (Web)</option>
                            <option value="1024">1024 x 1024 px (Standar)</option>
                            <option value="2048">2048 x 2048 px (Cetak / Poster)</option>
                        </select>
                    </div>

                    <label class="flex items-center justify-between gap-3 cursor-pointer">
                        <span class="text-xs font-bold text-[#102332]">Background Transparan</span>
                        <input type="checkbox" x-model="qrTransparent" @change="renderQr()"
                            class="rounded border-[#DDD4C0] text-[#8C2518] focus:ring-[#8C2518]">
                    </label>
                </div>

                <!-- Download Actions -->
                <div class="grid grid-cols-2 gap-2.5 pt-4 border-t border-[#F2ECE0]">
                    <button type="button" @click="downloadPng()"
                        class="px-4 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-xs font-bold cursor-pointer transition inline-flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        <span>Unduh PNG</span>
                    </button>
                    <button type="button" @click="downloadSvg()"
                        class="px-4 py-2.5 rounded-xl bg-[#0B2538] hover:bg-[#081C2B] text-white text-xs font-bold cursor-pointer transition inline-flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        <span>Unduh SVG</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function shortUrlManager() {
                return {
                    editing: null,
                    copiedCode: null,
                    qrItem: null,
                    qrColor: '#0B2538',
                    qrSize: 1024,
                    qrTransparent: false,
                    qrError: '',

                    copyUrl(url, key) {
                        if (!url || !navigator.clipboard) return;
                        navigator.clipboard.writeText(url);
                        this.copiedCode = key;
                        setTimeout(() => {
                            if (this.copiedCode === key) this.copiedCode = null;
                        }, 2000);
                    },

                    openQr(item) {
                        this.qrItem = item;
                        this.qrError = '';
                        this.$nextTick(() => this.renderQr());
                    },

                    closeQr() {
                        this.qrItem = null;
                        this.qrError = '';
                    },

                    setQrColor(hex) {
                        this.qrColor = hex;
                        this.renderQr();
                    },

                    qrOptions(width) {
                        return {
                            width,
                            margin: 2,
                            errorCorrectionLevel: 'M',
                            color: {
                                dark: this.qrColor || '#0B2538',
                                light: this.qrTransparent ? '#00000000' : '#FFFFFF',
                            },
                        };
                    },

                    safeFilename(ext) {
                        const slug = (this.qrItem?.code || 'shortlink')
                            .replace(/[^A-Za-z0-9_-]+/g, '-')
                            .replace(/^-+|-+$/g, '') || 'shortlink';
                        return `qr-${slug}.${ext}`;
                    },

                    renderQr() {
                        if (!this.qrItem) return;
                        const canvas = this.$refs.qrCanvas;
                        if (!window.QRCode || !canvas) {
                            this.qrError = 'Generator QR Code belum siap. Muat ulang halaman.';
                            return;
                        }
                        this.qrError = '';
                        window.QRCode.toCanvas(canvas, this.qrItem.url, this.qrOptions(220), (err) => {
                            if (err) {
                                this.qrError = 'Gagal membuat QR Code.';
                            }
                        });
                    },

                    async downloadPng() {
                        if (!this.qrItem || !window.QRCode) return;
                        try {
                            const dataUrl = await window.QRCode.toDataURL(
                                this.qrItem.url,
                                this.qrOptions(Number(this.qrSize) || 1024)
                            );
                            const link = document.createElement('a');
                            link.href = dataUrl;
                            link.download = this.safeFilename('png');
                            document.body.appendChild(link);
                            link.click();
                            link.remove();
                        } catch (_) {
                            this.qrError = 'Gagal mengunduh QR Code PNG.';
                        }
                    },

                    async downloadSvg() {
                        if (!this.qrItem || !window.QRCode) return;
                        try {
                            const svg = await window.QRCode.toString(this.qrItem.url, {
                                type: 'svg',
                                margin: 2,
                                errorCorrectionLevel: 'M',
                                color: {
                                    dark: this.qrColor || '#0B2538',
                                    light: this.qrTransparent ? '#00000000' : '#FFFFFF',
                                },
                            });
                            const blob = new Blob([svg], { type: 'image/svg+xml;charset=utf-8' });
                            const blobUrl = URL.createObjectURL(blob);
                            const link = document.createElement('a');
                            link.href = blobUrl;
                            link.download = this.safeFilename('svg');
                            document.body.appendChild(link);
                            link.click();
                            link.remove();
                            setTimeout(() => URL.revokeObjectURL(blobUrl), 1000);
                        } catch (_) {
                            this.qrError = 'Gagal mengunduh QR Code SVG.';
                        }
                    },
                };
            }
        </script>
    @endpush
</x-dashboard.layout>
