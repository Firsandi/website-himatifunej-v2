<x-dashboard.layout title="Short URL" header="Short URL HIMATIF">
    <x-dashboard.page-header
        eyebrow="Layanan Internal"
        title="Short URL"
        description="Buat tautan pendek resmi HIMATIF dan pantau statistik jumlah klik secara real-time." />

    <div x-data="{ editing: null, copiedCode: null }">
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
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                @click="navigator.clipboard.writeText('{{ $fullShortUrl }}'); copiedCode = '{{ $item->code }}'; setTimeout(() => { if (copiedCode === '{{ $item->code }}') copiedCode = null; }, 2000)"
                                class="dash-btn-sm dash-btn-soft cursor-pointer">
                                <span x-show="copiedCode !== '{{ $item->code }}'">Salin</span>
                                <span x-show="copiedCode === '{{ $item->code }}'" x-cloak class="text-emerald-700">Tersalin</span>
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
                                            @click="navigator.clipboard.writeText('{{ $fullShortUrl }}'); copiedCode = '{{ $item->code }}'; setTimeout(() => { if (copiedCode === '{{ $item->code }}') copiedCode = null; }, 2000)"
                                            class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-[#102332] text-[11px] font-bold cursor-pointer">
                                            <span x-show="copiedCode !== '{{ $item->code }}'">Salin</span>
                                            <span x-show="copiedCode === '{{ $item->code }}'" x-cloak class="text-emerald-700">Tersalin!</span>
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
    </div>
</x-dashboard.layout>
