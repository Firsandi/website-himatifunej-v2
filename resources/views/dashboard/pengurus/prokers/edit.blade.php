<x-dashboard.layout :title="'Kelola Proker: ' . $proker->name" :header="'Kelola Proker: ' . $proker->name">
    <div class="space-y-6 max-w-4xl">
        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
            <form action="{{ route('dashboard.pengurus.prokers.update', $proker) }}" method="POST" class="space-y-5">
                @csrf @method('PUT')

                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Deskripsi</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $proker->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Pendaftaran</label>
                        <input type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Instagram</label>
                        <input type="text" name="link_instagram" value="{{ old('link_instagram', $proker->link_instagram) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Contact Person (08xxx)</label>
                    <input type="text" name="link_contact_person" value="{{ old('link_contact_person', $proker->link_contact_person) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                    <input type="checkbox" name="is_registration_open" value="1" @checked(old('is_registration_open', $proker->is_registration_open))
                        class="rounded border-slate-300 text-[#8C2518]">
                    <span>Buka Pendaftaran</span>
                </label>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">Simpan</button>
                    <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">Kembali</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
            <h2 class="text-lg font-extrabold text-[#0B2538] mb-4">Kepanitiaan Proker</h2>
            <form action="{{ route('dashboard.pengurus.prokers.committee.store', $proker) }}" method="POST"
                class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-6">
                @csrf
                <select name="proker_division_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($prokerDivisions as $sie)
                        <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="name" placeholder="Nama Panitia" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="nim" placeholder="NIM" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0B2538] text-white text-sm font-bold cursor-pointer">+ Tambah</button>
            </form>

            <div class="space-y-2">
                @forelse ($proker->prokerUsers as $member)
                    <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-[#F2ECE0]/60 border border-[#F2ECE0] text-sm">
                        <div>
                            <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                            <span class="text-[#5F6368]">({{ $member->nim }})</span>
                            <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-[#0B2538]">
                                {{ $member->prokerDivision?->name }}
                            </span>
                        </div>
                        <form action="{{ route('dashboard.pengurus.prokers.committee.destroy', [$proker, $member]) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs font-bold text-red-600 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-[#5F6368]">Belum ada anggota panitia.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-dashboard.layout>
