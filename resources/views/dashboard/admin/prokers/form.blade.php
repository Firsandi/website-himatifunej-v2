<x-dashboard.layout :title="$proker->exists ? 'Edit Proker' : 'Tambah Proker'" :header="$proker->exists ? 'Edit Proker: ' . $proker->name : 'Tambah Program Kerja'">
    <div class="space-y-6 max-w-4xl">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <form action="{{ $proker->exists ? route('dashboard.admin.prokers.update', $proker) : route('dashboard.admin.prokers.store') }}"
                method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @if ($proker->exists) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Nama Program Kerja</label>
                        <input type="text" name="name" value="{{ old('name', $proker->name) }}" required
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Logo Proker</label>
                        <input type="file" name="logo" accept="image/*" class="w-full text-sm text-slate-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Periode</label>
                        <select name="period_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Umum / Lintas Periode --</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected(old('period_id', $proker->period_id) == $period->id)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Divisi Penanggung Jawab</label>
                        <select name="division_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}" @selected(old('division_id', $proker->division_id) == $division->id)>{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Deskripsi</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $proker->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Link Pendaftaran</label>
                        <input type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Link Instagram</label>
                        <input type="text" name="link_instagram" value="{{ old('link_instagram', $proker->link_instagram) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Link Sertifikat</label>
                        <input type="text" name="link_storage_certificate" value="{{ old('link_storage_certificate', $proker->link_storage_certificate) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Contact Person (08xxx)</label>
                        <input type="text" name="link_contact_person" value="{{ old('link_contact_person', $proker->link_contact_person) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                </div>

                <div class="flex flex-wrap gap-6 pt-2">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="status" value="1" @checked(old('status', $proker->status)) class="rounded border-slate-300 text-[#910E19]">
                        <span>Proker Aktif</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_registration_open" value="1" @checked(old('is_registration_open', $proker->is_registration_open)) class="rounded border-slate-300 text-[#910E19]">
                        <span>Buka Pendaftaran</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_timeline_open" value="1" @checked(old('is_timeline_open', $proker->is_timeline_open)) class="rounded border-slate-300 text-[#910E19]">
                        <span>Tampilkan Timeline</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_dokumentasi_open" value="1" @checked(old('is_dokumentasi_open', $proker->is_dokumentasi_open)) class="rounded border-slate-300 text-[#910E19]">
                        <span>Tampilkan Galeri</span>
                    </label>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#910E19] text-white text-sm font-bold cursor-pointer">Simpan</button>
                    <a href="{{ route('dashboard.admin.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-bold">Kembali</a>
                </div>
            </form>
        </div>

        @if ($proker->exists)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <h2 class="text-lg font-extrabold text-[#002F49] mb-4">Kepanitiaan Proker</h2>
                <form action="{{ route('dashboard.admin.prokers.committee.store', $proker) }}" method="POST"
                    class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-6">
                    @csrf
                    <select name="proker_division_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($prokerDivisions as $sie)
                            <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" placeholder="Nama Panitia" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input type="text" name="nim" placeholder="NIM" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-bold cursor-pointer">+ Tambah</button>
                </form>

                <div class="space-y-2">
                    @forelse ($proker->prokerUsers as $member)
                        <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-100 text-sm">
                            <div>
                                <span class="font-bold text-slate-900">{{ $member->name }}</span>
                                <span class="text-slate-500">({{ $member->nim }})</span>
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-[#002F49]">
                                    {{ $member->prokerDivision?->name }}
                                </span>
                            </div>
                            <form action="{{ route('dashboard.admin.prokers.committee.destroy', [$proker, $member]) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-red-600 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada anggota panitia tercatat.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</x-dashboard.layout>
