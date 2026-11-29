<x-dashboard.layout :title="$user->exists ? 'Edit Anggota' : 'Tambah Anggota'" :header="$user->exists ? 'Edit Anggota' : 'Tambah Anggota'">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 max-w-3xl">
        <form action="{{ $user->exists ? route('dashboard.admin.users.update', $user) : route('dashboard.admin.users.store') }}"
            method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">NIM</label>
                    <input type="text" name="nim" value="{{ old('nim', $user->nim) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">
                        Password {{ $user->exists ? '(Kosongkan jika tidak diubah)' : '' }}
                    </label>
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }}
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Role</label>
                    <select name="role" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">No. HP</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Foto Profil</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-sm text-slate-600">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Instagram URL</label>
                    <input type="text" name="instagram" value="{{ old('instagram', $user->instagram) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">LinkedIn URL</label>
                    <input type="text" name="linkedin" value="{{ old('linkedin', $user->linkedin) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="text-sm font-extrabold text-[#002F49] mb-3">Penugasan Periode Kepengurusan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Periode</label>
                        <select name="period_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- Tidak Diubah --</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Divisi</label>
                        <select name="division_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}">{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Jabatan</label>
                        <select name="position" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($positions as $position)
                                <option value="{{ $position->value }}">{{ $position->value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))
                    class="rounded border-slate-300 text-[#910E19]">
                <span>Akun Aktif</span>
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#910E19] text-white text-sm font-bold cursor-pointer">Simpan</button>
                <a href="{{ route('dashboard.admin.users.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-bold">Batal</a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
