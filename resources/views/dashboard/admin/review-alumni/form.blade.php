@php
    $isEdit = $review->exists;
    $action = $isEdit
        ? route('dashboard.admin.review-alumni.update', $review)
        : route('dashboard.admin.review-alumni.store');
@endphp

<x-dashboard.layout :title="$isEdit ? 'Edit Review Alumni' : 'Tambah Review Alumni'" :header="$isEdit ? 'Edit Review Alumni' : 'Tambah Review Alumni'">
    <div class="max-w-2xl bg-white rounded-2xl border border-[#DDD4C0]/70 p-6">
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Nama Alumni</label>
                    <input type="text" name="name" value="{{ old('name', $review->name) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Angkatan</label>
                    <input type="text" name="angkatan" value="{{ old('angkatan', $review->angkatan) }}" placeholder="2020"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Tempat Kerja / Posisi</label>
                    <input type="text" name="tempat_kerja" value="{{ old('tempat_kerja', $review->tempat_kerja) }}"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Instagram</label>
                    <input type="text" name="instagram" value="{{ old('instagram', $review->instagram) }}" placeholder="@username"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Pengalaman / Testimoni</label>
                <textarea name="experience" rows="4" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('experience', $review->experience) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Motivasi (Opsional)</label>
                <textarea name="motivation" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('motivation', $review->motivation) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Foto</label>
                <x-dashboard.file-input name="photo" accept="image/*" button-label="Pilih Foto" hint="JPG/PNG maks 2 MB" />
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $review->is_active) ? 'checked' : '' }}
                    class="rounded border-slate-300 text-[#8C2518]">
                <span class="text-sm font-medium text-[#102332]">Tampilkan di Beranda</span>
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#740a13] text-white text-sm font-semibold">
                    Simpan Review
                </button>
                <a href="{{ route('dashboard.admin.review-alumni.index') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 text-[#102332] text-sm font-semibold">Batal</a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
