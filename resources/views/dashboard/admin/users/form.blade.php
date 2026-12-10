<x-dashboard.layout :title="$user->exists ? 'Edit Anggota' : 'Tambah Anggota'" :header="$user->exists ? 'Edit Anggota' : 'Tambah Anggota'">
    <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 max-w-3xl">
        <form action="{{ $user->exists ? route('dashboard.admin.users.update', $user) : route('dashboard.admin.users.store') }}"
            method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">NIM</label>
                    <input type="text" name="nim" value="{{ old('nim', $user->nim) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">
                        Password {{ $user->exists ? '(Kosongkan jika tidak diubah)' : '' }}
                    </label>
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }}
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Role</label>
                    <select name="role" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">No. HP</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            <!-- Media Profil: Foto & Video Hover Pengurus -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-[#DDD4C0]/70"
                x-data="{
                    photoPreview: '{{ $user->photo ? asset('storage/' . $user->photo) : '' }}',
                    videoPreview: '{{ $user->profile_video ? asset('storage/' . $user->profile_video) : '' }}'
                }">
                <div class="rounded-2xl border border-[#DDD4C0]/70 bg-[#F2ECE0]/60 p-4 space-y-3">
                    <label class="block text-sm font-bold text-[#102332]">Foto Profil</label>
                    <div class="flex items-center gap-4">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" alt="Foto Profil"
                                class="w-20 h-20 rounded-2xl object-cover object-top border border-[#DDD4C0]/70 bg-white shadow-xs shrink-0">
                        </template>
                        <template x-if="!photoPreview">
                            <div class="w-20 h-20 rounded-2xl bg-[#0B2538] text-white font-extrabold text-lg flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($user->name ?: 'HM', 0, 2)) }}
                            </div>
                        </template>
                        <div class="min-w-0 flex-1">
                            <input type="file" name="photo" accept="image/*"
                                @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])"
                                class="w-full text-xs text-[#5F6368] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0B2538] file:text-white hover:file:opacity-90">
                            <p class="text-[11px] text-[#5F6368] mt-1.5">JPG/PNG maks 2 MB. Posisi wajah otomatis fokus di atas.</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-[#DDD4C0]/70 bg-[#F2ECE0]/60 p-4 space-y-3">
                    <label class="block text-sm font-bold text-[#102332]">Video Hover Pengurus (Opsional)</label>
                    <div class="flex items-center gap-4">
                        <template x-if="videoPreview">
                            <video :src="videoPreview" muted loop playsinline autoplay
                                class="w-20 h-20 rounded-2xl object-cover border border-[#DDD4C0]/70 bg-black shrink-0"></video>
                        </template>
                        <template x-if="!videoPreview">
                            <div class="w-20 h-20 rounded-2xl bg-slate-200 text-[#5F6368] text-[11px] font-bold flex items-center justify-center text-center px-2 shrink-0">
                                Belum Ada Video
                            </div>
                        </template>
                        <div class="min-w-0 flex-1">
                            <input type="file" name="profile_video" accept="video/mp4,video/webm,video/quicktime"
                                @change="if ($event.target.files[0]) videoPreview = URL.createObjectURL($event.target.files[0])"
                                class="w-full text-xs text-[#5F6368] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#8C2518] file:text-white hover:file:opacity-90">
                            <p class="text-[11px] text-[#5F6368] mt-1.5">MP4/WebM maks 15 MB. Otomatis bergerak saat kartu di-hover.</p>
                            @if ($user->profile_video)
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-red-600 font-bold mt-1.5 cursor-pointer">
                                    <input type="checkbox" name="remove_profile_video" value="1" class="rounded border-slate-300">
                                    <span>Hapus video saat ini</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Instagram URL</label>
                    <input type="text" name="instagram" value="{{ old('instagram', $user->instagram) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">LinkedIn URL</label>
                    <input type="text" name="linkedin" value="{{ old('linkedin', $user->linkedin) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            @php
                $divisionPositionsMap = $divisions->mapWithKeys(fn ($d) => [
                    (string) $d->id => collect($d->allowedPositions())->map(fn ($p) => $p->value)->values()->all(),
                ]);
                $selectedDivisionId = (string) old('division_id', $currentAssignment?->division_id ?? '');
                $selectedPosition = (string) old('position', $currentAssignment?->position?->value ?? '');
            @endphp

            <div class="border-t border-[#DDD4C0]/70 pt-4"
                x-data="{
                    divMap: @js($divisionPositionsMap),
                    divisionId: @js($selectedDivisionId),
                    position: @js($selectedPosition),
                    get allowedPositions() {
                        if (!this.divisionId || !this.divMap[this.divisionId]) {
                            return ['Anggota'];
                        }
                        return this.divMap[this.divisionId];
                    },
                    syncPosition() {
                        const list = this.allowedPositions;
                        if (!list.includes(this.position)) {
                            this.position = list[list.length - 1] || '';
                        }
                    }
                }"
                x-init="syncPosition()">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h3 class="text-sm font-extrabold text-[#0B2538]">Penugasan Periode Aktif</h3>
                    @if ($activePeriod)
                        <span class="px-3 py-1 rounded-full bg-[#0B2538] text-white text-xs font-bold">
                            {{ $activePeriod->name }}
                        </span>
                        <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">
                    @endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#5F6368] mb-1">Divisi / Subdivisi</label>
                        <select name="division_id" x-model="divisionId" @change="syncPosition()"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- Tidak Ditugaskan --</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}">
                                    {{ $division->isSubdivision() ? '↳ Subdivisi: ' . $division->name : $division->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#5F6368] mb-1">Jabatan (Otomatis sesuai Divisi/Subdivisi)</label>
                        <select name="position" x-model="position" :disabled="!divisionId"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100 disabled:text-slate-400">
                            <template x-for="pos in allowedPositions" :key="pos">
                                <option :value="pos" x-text="pos" :selected="pos === position"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <p class="text-[11px] text-[#5F6368] mt-2">
                    Subdivisi (PEMTEK, Media Informasi, Media Sosial, Hubungan Luar) otomatis hanya menampilkan pilihan <strong>Kepala Subdivisi</strong> &amp; <strong>Anggota</strong>.
                </p>
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))
                    class="rounded border-slate-300 text-[#8C2518]">
                <span>Akun Aktif</span>
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">Simpan</button>
                <a href="{{ route('dashboard.admin.users.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">Batal</a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
