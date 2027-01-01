<x-dashboard.layout title="Short URL" header="Short URL HIMATIF">
    <x-dashboard.page-header
        eyebrow="Layanan Internal"
        title="Short URL"
        help="short-urls"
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

                <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="title" class="block text-xs font-bold text-[#102332] mb-1.5">Judul / Catatan (Opsional)</label>
                        <input id="title" type="text" name="title" value="{{ old('title') }}"
                            placeholder="Contoh: Form Oprek Pengurus 2026"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="proker_id" class="block text-xs font-bold text-[#102332] mb-1.5">Tautkan ke Proker (Opsional)</label>
                        <select id="proker_id" name="proker_id"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#102332]">
                            <option value="">Tidak ditautkan ke proker</option>
                            @foreach ($prokers as $proker)
                                <option value="{{ $proker->id }}" @selected((string) old('proker_id') === (string) $proker->id)>
                                    {{ $proker->name }}{{ $proker->period ? ' - '.$proker->period->name : '' }}{{ $proker->logo ? '' : ' (tanpa logo)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('proker_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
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
                    $prokerLogoUrl = $item->prokerLogoUrl();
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
                            @if ($item->proker)
                                <div class="inline-flex items-center gap-1.5 mt-1 px-2 py-0.5 rounded-full bg-[#F2ECE0] text-[#0B2538] text-[10.5px] font-bold">
                                    @if ($prokerLogoUrl)
                                        <img src="{{ $prokerLogoUrl }}" alt="{{ $item->proker->name }}" class="w-3.5 h-3.5 rounded-sm object-contain bg-white">
                                    @endif
                                    <span>{{ $item->proker->name }}</span>
                                </div>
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
                                    'proker_name' => $item->proker?->name ?? '',
                                    'proker_logo' => $prokerLogoUrl,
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
                                    'proker_id' => $item->proker_id ? (string) $item->proker_id : '',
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
                <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada Short URL. Tempel URL tujuan di atas untuk membuat yang pertama.</div>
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
                                $prokerLogoUrl = $item->prokerLogoUrl();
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
                                                'proker_name' => $item->proker?->name ?? '',
                                                'proker_logo' => $prokerLogoUrl,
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
                                    @if ($item->proker)
                                        <div class="inline-flex items-center gap-1.5 mt-1.5 px-2 py-0.5 rounded-full bg-[#F2ECE0] text-[#0B2538] text-[10.5px] font-bold">
                                            @if ($prokerLogoUrl)
                                                <img src="{{ $prokerLogoUrl }}" alt="{{ $item->proker->name }}" class="w-3.5 h-3.5 rounded-sm object-contain bg-white">
                                            @endif
                                            <span>{{ $item->proker->name }}</span>
                                        </div>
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
                                            'proker_id' => $item->proker_id ? (string) $item->proker_id : '',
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
                                <td colspan="5" class="px-6 py-8 text-center text-[#5F6368]">Belum ada Short URL. Tempel URL tujuan di atas untuk membuat yang pertama.</td>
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
                            <label class="dash-label">Tautkan ke Proker (Opsional)</label>
                            <select name="proker_id" x-model="editing.proker_id" class="dash-input bg-white">
                                <option value="">Tidak ditautkan ke proker</option>
                                @foreach ($prokers as $proker)
                                    <option value="{{ $proker->id }}">
                                        {{ $proker->name }}{{ $proker->period ? ' - '.$proker->period->name : '' }}{{ $proker->logo ? '' : ' (tanpa logo)' }}
                                    </option>
                                @endforeach
                            </select>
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
                    <div>
                        <span class="block text-xs font-bold text-[#102332] mb-2">Logo Tengah QR</span>
                        <div class="grid gap-1.5" :class="qrItem?.proker_logo ? 'grid-cols-3' : 'grid-cols-2'">
                            <template x-if="qrItem?.proker_logo">
                                <button type="button" @click="setQrLogoMode('proker')"
                                    class="px-2.5 py-2 rounded-xl border text-[11px] font-bold cursor-pointer transition inline-flex items-center justify-center gap-1.5"
                                    :class="qrLogoMode === 'proker' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#102332] border-slate-300 hover:bg-slate-50'">
                                    <img :src="qrItem.proker_logo" alt="Logo Proker" class="w-4 h-4 rounded-sm object-contain bg-white p-0.5 shrink-0">
                                    <span class="truncate">Logo Proker</span>
                                </button>
                            </template>
                            <button type="button" @click="setQrLogoMode('himatif')"
                                class="px-2.5 py-2 rounded-xl border text-[11px] font-bold cursor-pointer transition inline-flex items-center justify-center gap-1.5"
                                :class="qrLogoMode === 'himatif' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#102332] border-slate-300 hover:bg-slate-50'">
                                <img src="{{ asset('img/logo.png') }}" alt="Logo HIMATIF" class="w-4 h-4 rounded-sm object-contain bg-white p-0.5 shrink-0">
                                <span class="truncate">HIMATIF</span>
                            </button>
                            <button type="button" @click="setQrLogoMode('none')"
                                class="px-2.5 py-2 rounded-xl border text-[11px] font-bold cursor-pointer transition inline-flex items-center justify-center"
                                :class="qrLogoMode === 'none' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#102332] border-slate-300 hover:bg-slate-50'">
                                Tanpa Logo
                            </button>
                        </div>
                        <p x-show="qrItem?.proker_name && !qrItem?.proker_logo" x-cloak class="text-[11px] text-[#5F6368] mt-1.5">
                            Proker <span class="font-semibold" x-text="qrItem?.proker_name"></span> belum memiliki logo. Unggah logo di menu Proker agar muncul di sini.
                        </p>
                    </div>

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
                    qrLogoMode: 'none',
                    qrError: '',
                    himatifLogoUrl: {{ \Illuminate\Support\Js::from(asset('img/logo.png')) }},
                    logoCache: {},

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
                        this.qrLogoMode = item?.proker_logo ? 'proker' : 'none';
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

                    setQrLogoMode(mode) {
                        this.qrLogoMode = mode;
                        this.renderQr();
                    },

                    activeLogoUrl() {
                        if (this.qrLogoMode === 'proker') {
                            return this.qrItem?.proker_logo || null;
                        }
                        if (this.qrLogoMode === 'himatif') {
                            return this.himatifLogoUrl;
                        }
                        return null;
                    },

                    qrOptions(width) {
                        return {
                            width,
                            margin: 2,
                            errorCorrectionLevel: this.activeLogoUrl() ? 'H' : 'M',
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

                    loadLogoImage(url) {
                        if (!url) return Promise.resolve(null);
                        if (this.logoCache[url]) return Promise.resolve(this.logoCache[url]);

                        return new Promise((resolve) => {
                            const img = new Image();
                            img.crossOrigin = 'anonymous';
                            img.onload = () => {
                                this.logoCache[url] = img;
                                resolve(img);
                            };
                            img.onerror = () => resolve(null);
                            img.src = url;
                        });
                    },

                    drawRoundedRect(ctx, x, y, width, height, radius) {
                        const r = Math.min(radius, width / 2, height / 2);
                        ctx.beginPath();
                        ctx.moveTo(x + r, y);
                        ctx.arcTo(x + width, y, x + width, y + height, r);
                        ctx.arcTo(x + width, y + height, x, y + height, r);
                        ctx.arcTo(x, y + height, x, y, r);
                        ctx.arcTo(x, y, x + width, y, r);
                        ctx.closePath();
                    },

                    drawLogoOnCanvas(canvas, img) {
                        if (!canvas || !img || !img.naturalWidth || !img.naturalHeight) return;
                        const ctx = canvas.getContext('2d');
                        if (!ctx) return;

                        const size = Math.min(canvas.width, canvas.height);
                        const badgeSize = Math.round(size * 0.24);
                        const badgeX = Math.round((canvas.width - badgeSize) / 2);
                        const badgeY = Math.round((canvas.height - badgeSize) / 2);
                        const radius = Math.round(badgeSize * 0.2);

                        ctx.save();
                        this.drawRoundedRect(ctx, badgeX, badgeY, badgeSize, badgeSize, radius);
                        ctx.fillStyle = '#FFFFFF';
                        ctx.fill();
                        ctx.lineWidth = Math.max(1, Math.round(size * 0.004));
                        ctx.strokeStyle = '#E2E8F0';
                        ctx.stroke();

                        const pad = Math.round(badgeSize * 0.14);
                        const maxLogo = badgeSize - pad * 2;
                        const scale = Math.min(maxLogo / img.naturalWidth, maxLogo / img.naturalHeight);
                        const drawW = Math.round(img.naturalWidth * scale);
                        const drawH = Math.round(img.naturalHeight * scale);
                        const drawX = Math.round((canvas.width - drawW) / 2);
                        const drawY = Math.round((canvas.height - drawH) / 2);

                        ctx.drawImage(img, drawX, drawY, drawW, drawH);
                        ctx.restore();
                    },

                    logoToDataUri(img) {
                        if (!img || !img.naturalWidth || !img.naturalHeight) return null;
                        try {
                            const size = 256;
                            const temp = document.createElement('canvas');
                            temp.width = size;
                            temp.height = size;
                            const ctx = temp.getContext('2d');
                            if (!ctx) return null;
                            const scale = Math.min(size / img.naturalWidth, size / img.naturalHeight);
                            const drawW = Math.round(img.naturalWidth * scale);
                            const drawH = Math.round(img.naturalHeight * scale);
                            const drawX = Math.round((size - drawW) / 2);
                            const drawY = Math.round((size - drawH) / 2);
                            ctx.drawImage(img, drawX, drawY, drawW, drawH);
                            return temp.toDataURL('image/png');
                        } catch (_) {
                            return null;
                        }
                    },

                    async renderQrToCanvas(canvas, width) {
                        if (!this.qrItem || !window.QRCode || !canvas) return;
                        await new Promise((resolve, reject) => {
                            window.QRCode.toCanvas(canvas, this.qrItem.url, this.qrOptions(width), (err) => {
                                if (err) reject(err);
                                else resolve();
                            });
                        });

                        const logoUrl = this.activeLogoUrl();
                        if (logoUrl) {
                            const img = await this.loadLogoImage(logoUrl);
                            if (img) {
                                this.drawLogoOnCanvas(canvas, img);
                            }
                        }
                    },

                    async renderQr() {
                        if (!this.qrItem) return;
                        const canvas = this.$refs.qrCanvas;
                        if (!window.QRCode || !canvas) {
                            this.qrError = 'Generator QR Code belum siap. Muat ulang halaman.';
                            return;
                        }
                        this.qrError = '';
                        try {
                            await this.renderQrToCanvas(canvas, 220);
                        } catch (_) {
                            this.qrError = 'Gagal membuat QR Code.';
                        }
                    },

                    async downloadPng() {
                        if (!this.qrItem || !window.QRCode) return;
                        try {
                            const offscreen = document.createElement('canvas');
                            await this.renderQrToCanvas(offscreen, Number(this.qrSize) || 1024);
                            const dataUrl = offscreen.toDataURL('image/png');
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
                            const logoUrl = this.activeLogoUrl();
                            let svg = await window.QRCode.toString(this.qrItem.url, {
                                type: 'svg',
                                margin: 2,
                                errorCorrectionLevel: logoUrl ? 'H' : 'M',
                                color: {
                                    dark: this.qrColor || '#0B2538',
                                    light: this.qrTransparent ? '#00000000' : '#FFFFFF',
                                },
                            });

                            if (logoUrl) {
                                const img = await this.loadLogoImage(logoUrl);
                                const dataUri = this.logoToDataUri(img);
                                const vbMatch = svg.match(/viewBox="0 0 ([\d.]+) ([\d.]+)"/);
                                if (dataUri && vbMatch) {
                                    const vbSize = parseFloat(vbMatch[1]) || 41;
                                    const badgeSize = +(vbSize * 0.24).toFixed(3);
                                    const badgePos = +((vbSize - badgeSize) / 2).toFixed(3);
                                    const radius = +(badgeSize * 0.2).toFixed(3);
                                    const logoSize = +(badgeSize * 0.76).toFixed(3);
                                    const logoPos = +((vbSize - logoSize) / 2).toFixed(3);
                                    const strokeW = +(vbSize * 0.005).toFixed(3);
                                    const overlay =
                                        `<rect x="${badgePos}" y="${badgePos}" width="${badgeSize}" height="${badgeSize}" rx="${radius}" ry="${radius}" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="${strokeW}" />` +
                                        `<image x="${logoPos}" y="${logoPos}" width="${logoSize}" height="${logoSize}" href="${dataUri}" preserveAspectRatio="xMidYMid meet" />`;
                                    svg = svg.replace('</svg>', `${overlay}</svg>`);
                                }
                            }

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
