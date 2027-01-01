<x-dashboard.layout :title="'Kandidat Pemilu '.$election->year" :header="'Kandidat Pemilu HIMATIF '.$election->year">
    <div x-data="{ addModalOpen: {{ $errors->any() ? 'true' : 'false' }}, editCandidate: null }" class="space-y-7">
        <x-dashboard.election-tabs :election="$election" active="candidates">
            <x-slot:actions>
                <x-dashboard.help-button feature="election-candidates" />
                <button type="button" @click="addModalOpen = true"
                    class="inline-flex items-center gap-2 h-10 px-5 rounded-full bg-[#8C2518] hover:bg-[#821528] text-white text-xs font-bold transition cursor-pointer">
                    + Tambah Kandidat
                </button>
            </x-slot:actions>
        </x-dashboard.election-tabs>

        <div class="space-y-4">
            @if ($candidates->isEmpty())
                <div class="bg-white rounded-[32px] border-[1.5px] border-dashed border-[#DDD4C0] p-12 text-center space-y-3">
                    <p class="text-sm font-semibold text-[#5F6368]">Belum ada kandidat terdaftar.</p>
                    <button type="button" @click="addModalOpen = true"
                        class="inline-flex items-center h-10 px-5 rounded-full bg-[#8C2518] text-white text-xs font-bold cursor-pointer">
                        + Tambah Kandidat Pertama
                    </button>
                </div>
            @else
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                    @foreach ($candidates as $candidate)
                        <div class="bg-white rounded-[28px] p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-4">
                            <div class="space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <img src="{{ $candidate->photo ? asset('storage/'.$candidate->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                            alt="{{ $candidate->nama }}"
                                            class="w-16 h-16 rounded-2xl object-cover object-top shrink-0 border border-[#DDD4C0]/70">
                                        <div class="min-w-0">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#8C2518]/10 text-[#8C2518] text-[11px] font-extrabold uppercase tracking-wider">
                                                No. Urut {{ $candidate->nomor_urut }}
                                            </span>
                                            <h4 class="text-base font-extrabold text-[#0B2538] mt-1 truncate">{{ $candidate->nama }}</h4>
                                            @if ($candidate->nim)
                                                <p class="text-xs text-[#5F6368] font-mono">NIM: {{ $candidate->nim }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button"
                                            @click="editCandidate = {{ \Illuminate\Support\Js::from([
                                                'action' => route('dashboard.admin.elections.candidates.update', [$election, $candidate]),
                                                'nomor_urut' => $candidate->nomor_urut,
                                                'nama' => $candidate->nama,
                                                'nim' => $candidate->nim ?? '',
                                                'visi' => $candidate->visi ?? '',
                                                'misi_text' => implode("\n", $candidate->misi ?? []),
                                            ]) }}"
                                            class="px-3 py-1.5 rounded-lg border border-slate-300 text-[#102332] text-xs font-bold hover:bg-[#F2ECE0]/60 cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('dashboard.admin.elections.candidates.destroy', [$election, $candidate]) }}"
                                            data-confirm="Hapus kandidat {{ $candidate->nama }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-bold hover:bg-red-50 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <div class="space-y-3 pt-3 border-t border-[#F2ECE0] text-xs leading-relaxed text-[#5F6368]">
                                    @if ($candidate->visi)
                                        <div>
                                            <div class="font-extrabold text-[#0B2538] uppercase tracking-wider text-[11px] mb-1">Visi</div>
                                            <p>{{ $candidate->visi }}</p>
                                        </div>
                                    @endif
                                    @if (! empty($candidate->misi))
                                        <div>
                                            <div class="font-extrabold text-[#0B2538] uppercase tracking-wider text-[11px] mb-1">Misi</div>
                                            <ol class="list-decimal list-outside pl-4 space-y-1">
                                                @foreach ($candidate->misi as $m)
                                                    <li>{{ $m }}</li>
                                                @endforeach
                                            </ol>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Modal Tambah Kandidat -->
        <div x-show="addModalOpen" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
            <div @click.away="addModalOpen = false" class="bg-white rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-7 sm:p-8 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Manajemen Kandidat</div>
                        <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-0.5">Tambah Kandidat Baru</h3>
                    </div>
                    <button type="button" @click="addModalOpen = false"
                        class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer transition shrink-0">✕</button>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-2xl border border-[#8C2518]/25 bg-[#F9ECEA] px-4 py-3 text-xs text-[#8C2518] space-y-1 font-medium">
                        @foreach ($errors->all() as $error)
                            <div>- {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('dashboard.admin.elections.candidates.store', $election) }}"
                    enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="dash-label">Nomor Urut *</label>
                            <input type="number" name="nomor_urut" min="1" value="{{ old('nomor_urut', $nextNomorUrut) }}" required
                                class="dash-input font-mono">
                        </div>
                        <div>
                            <label class="dash-label">NIM Kandidat *</label>
                            <input type="text" name="nim" value="{{ old('nim') }}" required placeholder="Contoh: 242410102056"
                                class="dash-input font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="dash-label">Nama Kandidat *</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Nama lengkap calon ketua umum"
                            class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label">Foto Kandidat</label>
                        <x-dashboard.file-input name="photo" accept="image/*" buttonLabel="Pilih Foto"
                            placeholder="Klik untuk unggah foto kandidat" hint="Format PNG, JPG, atau WEBP (maks. 2MB)" />
                    </div>
                    <div>
                        <label class="dash-label">Visi *</label>
                        <textarea name="visi" rows="2" required class="dash-input">{{ old('visi') }}</textarea>
                    </div>
                    <div>
                        <label class="dash-label">Misi (1 baris = 1 poin)</label>
                        <textarea name="misi_text" rows="4" class="dash-input">{{ old('misi_text') }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2.5 pt-4 border-t border-[#F2ECE0]">
                        <button type="button" @click="addModalOpen = false" class="dash-btn dash-btn-soft dash-btn-sm px-5 py-2.5">Batal</button>
                        <button type="submit" class="dash-btn dash-btn-primary dash-btn-sm px-6 py-2.5">+ Tambah Kandidat</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kandidat -->
        <div x-show="editCandidate !== null" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
            <div @click.away="editCandidate = null" class="bg-white rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-lg w-full p-7 sm:p-8 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">Manajemen Kandidat</div>
                        <h3 class="font-display text-2xl font-bold text-[#102332] tracking-tight mt-0.5">Edit Kandidat</h3>
                    </div>
                    <button type="button" @click="editCandidate = null"
                        class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer transition shrink-0">✕</button>
                </div>
                <template x-if="editCandidate">
                    <form :action="editCandidate.action" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="dash-label">Nomor Urut *</label>
                                <input type="number" name="nomor_urut" min="1" x-model="editCandidate.nomor_urut" required
                                    class="dash-input font-mono">
                            </div>
                            <div>
                                <label class="dash-label">NIM Kandidat *</label>
                                <input type="text" name="nim" x-model="editCandidate.nim" required
                                    class="dash-input font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="dash-label">Nama Kandidat *</label>
                            <input type="text" name="nama" x-model="editCandidate.nama" required
                                class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label">Ganti Foto (Opsional)</label>
                            <x-dashboard.file-input name="photo" accept="image/*" buttonLabel="Pilih Foto"
                                placeholder="Klik untuk ganti foto kandidat" hint="Format PNG, JPG, atau WEBP (maks. 2MB)" />
                        </div>
                        <div>
                            <label class="dash-label">Visi *</label>
                            <textarea name="visi" rows="2" x-model="editCandidate.visi" required
                                class="dash-input"></textarea>
                        </div>
                        <div>
                            <label class="dash-label">Misi (1 baris = 1 poin)</label>
                            <textarea name="misi_text" rows="4" x-model="editCandidate.misi_text"
                                class="dash-input"></textarea>
                        </div>
                        <div class="flex justify-end gap-2.5 pt-4 border-t border-[#F2ECE0]">
                            <button type="button" @click="editCandidate = null" class="dash-btn dash-btn-soft dash-btn-sm px-5 py-2.5">Batal</button>
                            <button type="submit" class="dash-btn dash-btn-primary dash-btn-sm px-6 py-2.5">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-dashboard.layout>
