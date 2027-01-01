<x-dashboard.layout title="Kode Promo iThings" header="Kode Promo & Voucher iThings">
    <x-dashboard.page-header
        eyebrow="Khusus Admin, PEMTEK, & BPH Umum"
        title="Kode Promo iThings"
        help="ithings-promos"
        description="Kelola voucher potongan harga dengan batas kuota, batas per pembeli, pembatasan khusus TI UNEJ, dan masa berlaku ketat." />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="dash-card p-6 h-fit">
            <h2 class="text-base font-extrabold text-[#0B2538] mb-4">Buat Kode Promo Baru</h2>
            <form method="POST" action="{{ route('dashboard.admin.ithings-promos.store') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Kode Promo</label>
                    <input type="text" name="code" value="{{ old('code') }}" required placeholder="EARLYBIRD2026"
                        class="dash-input w-full uppercase font-mono">
                    <p class="text-[11px] text-[#5F6368] mt-1">3-40 karakter (huruf kapital, angka, - atau _).</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Nama Promo</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Promo Early Bird PO"
                        class="dash-input w-full">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Tipe Diskon</label>
                        <select name="discount_type" class="dash-input w-full">
                            <option value="percent" {{ old('discount_type') === 'percent' ? 'selected' : '' }}>Persentase (%)</option>
                            <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Nilai Diskon</label>
                        <input type="number" name="discount_value" min="1" step="1" value="{{ old('discount_value', 10) }}" required
                            class="dash-input w-full">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Maks. Diskon (Rp)</label>
                        <input type="number" name="max_discount" min="0" value="{{ old('max_discount') }}" placeholder="Opsional"
                            class="dash-input w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Min. Belanja (Rp)</label>
                        <input type="number" name="min_subtotal" min="0" value="{{ old('min_subtotal', 0) }}"
                            class="dash-input w-full">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Kuota Global</label>
                        <input type="number" name="max_uses" min="1" value="{{ old('max_uses') }}" placeholder="Tanpa batas"
                            class="dash-input w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Maks. per Pembeli</label>
                        <input type="number" name="max_uses_per_buyer" min="1" max="50" value="{{ old('max_uses_per_buyer', 1) }}" required
                            class="dash-input w-full">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Berlaku Untuk</label>
                    <select name="buyer_type_restriction" class="dash-input w-full">
                        <option value="all" {{ old('buyer_type_restriction') === 'all' ? 'selected' : '' }}>Semua Pembeli</option>
                        <option value="ti" {{ old('buyer_type_restriction') === 'ti' ? 'selected' : '' }}>Khusus Mahasiswa TI UNEJ (wajib NIM valid)</option>
                        <option value="umum" {{ old('buyer_type_restriction') === 'umum' ? 'selected' : '' }}>Khusus Umum / Luar TI</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Mulai</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="dash-input w-full text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Berakhir</label>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="dash-input w-full text-xs">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-[#0B2538] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-[#8C2518]">
                    <span>Langsung aktifkan kode promo</span>
                </label>
                <button type="submit" class="dash-btn dash-btn-primary w-full justify-center">Buat Kode Promo</button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-3">
            @forelse ($promos as $promo)
                <div class="dash-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-extrabold text-base text-[#0B2538] bg-[#FAF5EB] border border-[#DDD4C0] px-2.5 py-0.5 rounded-lg">
                                    {{ $promo->code }}
                                </span>
                                <span class="dash-badge {{ $promo->is_active && $promo->isWithinSchedule() ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $promo->is_active ? ($promo->isWithinSchedule() ? 'Aktif' : 'Di Luar Jadwal') : 'Nonaktif' }}
                                </span>
                                @if ($promo->buyer_type_restriction === 'ti')
                                    <span class="dash-badge dash-badge-info">Khusus TI</span>
                                @elseif ($promo->buyer_type_restriction === 'umum')
                                    <span class="dash-badge dash-badge-warning">Khusus Umum</span>
                                @endif
                            </div>
                            <div class="text-sm font-bold text-[#0B2538] mt-1.5">{{ $promo->name }}</div>
                            <div class="text-xs text-[#5F6368] mt-1">
                                Diskon: <strong class="text-[#8C2518]">{{ $promo->discount_label }}</strong>
                                @if ((float) $promo->min_subtotal > 0)
                                    | Min. belanja: Rp {{ number_format((float) $promo->min_subtotal, 0, ',', '.') }}
                                @endif
                                | Terpakai: <strong>{{ $promo->used_count }}{{ $promo->max_uses ? ' / ' . $promo->max_uses : '' }}</strong>
                                | Maks/orang: {{ $promo->max_uses_per_buyer }}x
                            </div>
                            @if ($promo->starts_at || $promo->ends_at)
                                <div class="text-[11px] text-[#5F6368] mt-1">
                                    Periode: {{ $promo->starts_at?->format('d M Y H:i') ?? 'Sekarang' }} - {{ $promo->ends_at?->format('d M Y H:i') ?? 'Seterusnya' }}
                                </div>
                            @endif
                            @if ($promo->creator)
                                <div class="text-[11px] text-[#5F6368] mt-0.5">Dibuat oleh: {{ $promo->creator->name }}</div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('dashboard.admin.ithings-promos.toggle', $promo) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="dash-btn-sm dash-btn-outline">
                                    {{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('dashboard.admin.ithings-promos.destroy', $promo) }}"
                                data-confirm="Hapus kode promo {{ $promo->code }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="dash-card p-10 text-center text-[#5F6368]">
                    Belum ada kode promo iThings. Gunakan form di sebelah kiri untuk membuat promo early-bird atau khusus mahasiswa TI.
                </div>
            @endforelse
        </div>
    </div>
</x-dashboard.layout>
