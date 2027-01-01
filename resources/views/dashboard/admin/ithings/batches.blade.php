<x-dashboard.layout title="Batch PO iThings" header="Batch PO & Jadwal Pengambilan">
    <x-dashboard.page-header
        eyebrow="Marketplace & Merchandise"
        title="Batch PO iThings"
        help="ithings-batches"
        description="Atur kloter Pre-Order dan jadwal pengambilan serentak di Sekretariat HIMATIF agar informasi pembeli selalu jelas." />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="dash-card p-6 h-fit">
            <h2 class="text-base font-extrabold text-[#0B2538] mb-4">Tambah Batch PO Baru</h2>
            <form method="POST" action="{{ route('dashboard.admin.ithings-batches.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Nama Batch</label>
                    <input type="text" name="name" required placeholder="Contoh: PO Batch 1 - Mei 2026" class="dash-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Tanggal Tutup PO (Opsional)</label>
                    <input type="date" name="close_date" class="dash-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Jadwal Pengambilan Serentak</label>
                    <input type="text" name="pickup_schedule" placeholder="Contoh: 25-27 Mei 2026, 09.00-15.00 WIB" class="dash-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Lokasi Pengambilan</label>
                    <input type="text" name="pickup_location" value="Sekretariat HIMATIF UNEJ" class="dash-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Catatan (Opsional)</label>
                    <textarea name="notes" rows="2" class="dash-input w-full" placeholder="Estimasi produksi atau ketentuan tambahan"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-[#0B2538] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-[#8C2518]">
                    <span>Jadikan Batch Aktif sekarang</span>
                </label>
                <button type="submit" class="dash-btn dash-btn-primary w-full justify-center">Simpan Batch</button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-4">
            @forelse ($batches as $batch)
                <div class="dash-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-[#F2ECE0]">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-extrabold text-[#0B2538]">{{ $batch->name }}</h3>
                                @if ($batch->is_active)
                                    <span class="dash-badge dash-badge-success">Aktif</span>
                                @else
                                    <span class="dash-badge dash-badge-neutral">Arsip</span>
                                @endif
                            </div>
                            <p class="text-xs text-[#5F6368] mt-1">
                                {{ $batch->orders_count }} pesanan terkait
                                @if ($batch->close_date) | Tutup PO: {{ $batch->close_date->format('d M Y') }} @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @unless ($batch->is_active)
                                <form method="POST" action="{{ route('dashboard.admin.ithings-batches.activate', $batch) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="dash-btn-sm dash-btn-primary">Aktifkan</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('dashboard.admin.ithings-batches.destroy', $batch) }}"
                                data-confirm="Hapus batch {{ $batch->name }}? Pesanan di dalamnya tidak akan terhapus.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('dashboard.admin.ithings-batches.update', $batch) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-[11px] font-bold text-[#5F6368] uppercase mb-1">Nama Batch</label>
                            <input type="text" name="name" value="{{ $batch->name }}" required class="dash-input w-full py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-[#5F6368] uppercase mb-1">Tutup PO</label>
                            <input type="date" name="close_date" value="{{ $batch->close_date?->format('Y-m-d') }}" class="dash-input w-full py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-[#5F6368] uppercase mb-1">Jadwal Ambil Serentak</label>
                            <input type="text" name="pickup_schedule" value="{{ $batch->pickup_schedule }}" class="dash-input w-full py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-[#5F6368] uppercase mb-1">Lokasi Ambil</label>
                            <input type="text" name="pickup_location" value="{{ $batch->pickup_location }}" class="dash-input w-full py-1.5 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-[#5F6368] uppercase mb-1">Catatan</label>
                            <input type="text" name="notes" value="{{ $batch->notes }}" class="dash-input w-full py-1.5 text-sm">
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="dash-btn-sm dash-btn-outline">Perbarui Batch</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="dash-card p-10 text-center text-[#5F6368]">
                    Belum ada batch PO. Tambahkan batch pertama agar jadwal pengambilan serentak tampil di katalog publik.
                </div>
            @endforelse
        </div>
    </div>
</x-dashboard.layout>
