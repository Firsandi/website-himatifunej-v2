<x-dashboard.layout title="Short URL" header="Short URL HIMATIF">
    <div x-data="{ editing: null, copiedCode: null }">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Short URL</p>
                <p class="text-2xl font-extrabold text-[#002F49] mt-1">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Link Aktif</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($stats['active']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Klik</p>
                <p class="text-2xl font-extrabold text-[#910E19] mt-1">{{ number_format($stats['clicks']) }}</p>
            </div>
        </div>

        <!-- Create Form -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <h3 class="text-base font-extrabold text-[#002F49] mb-4">Buat Short URL Baru</h3>
            <form action="{{ route('dashboard.admin.short-urls.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div>
                        <label for="original_url" class="block text-xs font-bold text-slate-700 mb-1.5">URL Tujuan *</label>
                        <input id="original_url" type="url" name="original_url" value="{{ old('original_url') }}" required
                            placeholder="https://forms.gle/... atau https://docs.google.com/..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                        @error('original_url')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="code" class="block text-xs font-bold text-slate-700 mb-1.5">Alias Custom (Opsional)</label>
                        <div class="flex rounded-xl border border-slate-300 overflow-hidden bg-white">
                            <span class="px-3 py-2.5 bg-slate-100 text-slate-600 text-xs font-mono flex items-center border-r border-slate-300 shrink-0">
                                {{ rtrim(url('/s'), '/') }}/
                            </span>
                            <input id="code" type="text" name="code" value="{{ old('code') }}"
                                placeholder="oprek2026 (kosong = acak)"
                                class="w-full px-3 py-2.5 text-sm font-mono focus:outline-none">
                        </div>
                        @error('code')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="title" class="block text-xs font-bold text-slate-700 mb-1.5">Judul / Catatan (Opsional)</label>
                        <input id="title" type="text" name="title" value="{{ old('title') }}"
                            placeholder="Contoh: Form Oprek Pengurus 2026"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="expires_at" class="block text-xs font-bold text-slate-700 mb-1.5">Kadaluarsa (Opsional)</label>
                        <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked
                                class="rounded border-slate-300 text-[#910E19]">
                            <span>Aktif</span>
                        </label>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-bold cursor-pointer transition">
                            + Buat Link
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Search -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <form action="{{ route('dashboard.admin.short-urls.index') }}" method="GET" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari alias, judul, atau URL tujuan..."
                    class="w-full sm:w-80 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-bold cursor-pointer">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('dashboard.admin.short-urls.index') }}"
                        class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">Short Link</th>
                            <th class="px-6 py-3.5">Tujuan</th>
                            <th class="px-6 py-3.5">Klik</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($shortUrls as $item)
                            @php
                                $fullShortUrl = $item->shortLink();
                                $isExpired = $item->expires_at !== null && $item->expires_at->isPast();
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $fullShortUrl }}" target="_blank" rel="noopener noreferrer"
                                            class="font-mono font-bold text-[#910E19] hover:underline">
                                            /s/{{ $item->code }}
                                        </a>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $fullShortUrl }}'); copiedCode = '{{ $item->code }}'; setTimeout(() => { if (copiedCode === '{{ $item->code }}') copiedCode = null; }, 2000)"
                                            class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                                            <span x-show="copiedCode !== '{{ $item->code }}'">Salin</span>
                                            <span x-show="copiedCode === '{{ $item->code }}'" x-cloak class="text-emerald-700">Tersalin!</span>
                                        </button>
                                    </div>
                                    @if ($item->title)
                                        <div class="text-xs text-slate-600 mt-1">{{ $item->title }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 max-w-xs">
                                    <a href="{{ $item->original_url }}" target="_blank" rel="noopener noreferrer"
                                        class="text-xs text-slate-600 hover:text-slate-900 hover:underline block truncate"
                                        title="{{ $item->original_url }}">
                                        {{ $item->original_url }}
                                    </a>
                                    @if ($item->expires_at)
                                        <div class="text-[11px] {{ $isExpired ? 'text-red-600 font-semibold' : 'text-slate-400' }} mt-0.5">
                                            Exp: {{ $item->expires_at->format('d M Y H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-800">{{ number_format($item->clicks) }}</td>
                                <td class="px-6 py-4">
                                    @if ($isExpired)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Kadaluarsa</span>
                                    @elseif ($item->is_active)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                                    <form action="{{ route('dashboard.admin.short-urls.toggle-status', $item) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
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
                                        onsubmit="return confirm('Hapus short URL /s/{{ $item->code }}?')">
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
                                <td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada Short URL.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$shortUrls" />

        <!-- Edit Modal -->
        <div x-show="editing !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="editing = null" class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold text-[#002F49]">Edit Short URL</h3>
                    <button type="button" @click="editing = null" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
                </div>
                <template x-if="editing">
                    <form :action="editing.action" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alias</label>
                            <input type="text" name="code" x-model="editing.code" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">URL Tujuan</label>
                            <input type="url" name="original_url" x-model="editing.original_url" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Judul / Catatan</label>
                            <input type="text" name="title" x-model="editing.title"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kadaluarsa (Opsional)</label>
                            <input type="datetime-local" name="expires_at" x-model="editing.expires_at"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" :checked="editing.is_active"
                                class="rounded border-slate-300 text-[#910E19]">
                            <span>Aktif</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editing = null"
                                class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-bold cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-[#910E19] text-white text-sm font-bold cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-dashboard.layout>
