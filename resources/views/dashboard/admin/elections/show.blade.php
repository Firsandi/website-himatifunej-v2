@php
    $phaseMeta = match ($phase) {
        'notstarted' => ['label' => 'Belum Dimulai', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'campaign' => ['label' => 'Masa Kampanye', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'voting' => ['label' => 'Voting Berlangsung', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        default => ['label' => 'Voting Selesai', 'class' => 'bg-sky-50 text-sky-800 border-sky-200'],
    };
    $announcementStart = $election->effectiveAnnouncementStart();
    $announcementEnd = $election->effectiveAnnouncementEnd();
@endphp

<x-dashboard.layout :title="'Pemilu '.$election->year" :header="'Pemilu HIMATIF '.$election->year">
    <div x-data="{ addModalOpen: {{ $errors->any() ? 'true' : 'false' }}, editCandidate: null }" class="space-y-6">

        <!-- Header Summary Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="space-y-2 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $phaseMeta['class'] }}">
                            {{ $phaseMeta['label'] }}
                        </span>
                        @if ($election->is_active)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#002F49] text-white">
                                Periode Aktif
                            </span>
                        @endif
                    </div>
                    <h2 class="text-xl font-extrabold text-[#002F49] leading-snug">
                        {{ $election->theme ?? 'Pemilu HIMATIF '.$election->year }}
                    </h2>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}"
                        class="px-4 py-2.5 rounded-xl bg-[#002F49] hover:bg-[#001d2e] text-white text-xs font-bold transition">
                        Kelola DPT &amp; Token ({{ $voterStats['total'] }})
                    </a>
                    <form method="POST" action="{{ route('dashboard.admin.elections.toggle-results', $election) }}">
                        @csrf
                        <button type="submit"
                            class="px-4 py-2.5 rounded-xl border text-xs font-bold transition cursor-pointer {{ $election->show_results_publicly ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                            {{ $election->show_results_publicly ? 'Rincian Suara: Tampil' : 'Rincian Suara: Rahasia' }}
                        </button>
                    </form>
                    <a href="{{ route('dashboard.admin.elections.edit', $election) }}"
                        class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition">
                        Edit Jadwal
                    </a>
                </div>
            </div>

            <!-- 3 Timeline Pills -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100">
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Mulai Kampanye</div>
                    <div class="text-sm font-bold text-[#002F49] mt-0.5">
                        {{ $election->campaign_start_at?->format('d M Y, H:i') ?? '-' }} WIB
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Jadwal Voting</div>
                    <div class="text-sm font-bold text-[#002F49] mt-0.5">
                        {{ $election->voting_start_at?->format('d M Y H:i') ?? '-' }}
                        <span class="text-slate-400 font-normal">s/d</span>
                        {{ $election->voting_end_at?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengumuman Pemenang</div>
                    <div class="text-sm font-bold text-[#002F49] mt-0.5">
                        {{ $announcementStart?->format('d M Y H:i') ?? '-' }}
                        <span class="text-slate-400 font-normal">s/d</span>
                        {{ $announcementEnd?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <x-dashboard.stat-card label="Total DPT (TI Aktif)" :value="$voterStats['total']" accent="navy" />
            <x-dashboard.stat-card label="Partisipasi" :value="$voterStats['voted'].' ('.$participationPct.'%)'" accent="green" />
            <x-dashboard.stat-card label="Total Suara Masuk" :value="$totalBallots" accent="red" />
            <x-dashboard.stat-card label="Email Terkirim" :value="$voterStats['sent_email'].' / '.$voterStats['total']" accent="sky" />
        </div>

        <!-- Rekapitulasi Perolehan Suara -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-5 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-[#002F49]">Rekapitulasi Perolehan Suara</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Data internal panitia. Mode publik saat pengumuman: <strong>{{ $election->show_results_publicly ? 'Pemenang + Rincian Suara' : 'Hanya Foto & Nama Pemenang' }}</strong></p>
                </div>
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">
                    {{ $totalBallots }} Total Suara
                </span>
            </div>

            @if ($candidates->isEmpty())
                <p class="text-sm text-slate-500">Belum ada kandidat terdaftar.</p>
            @else
                <div class="space-y-4">
                    @foreach ($candidates as $candidate)
                        @php
                            $pct = $totalBallots > 0 ? round(($candidate->ballots_count / $totalBallots) * 100, 1) : 0;
                        @endphp
                        <div class="flex items-center gap-4">
                            <img src="{{ $candidate->photo ? asset('storage/'.$candidate->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                alt="{{ $candidate->nama }}"
                                class="w-11 h-11 rounded-full object-cover object-top border border-slate-200 shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2 text-sm mb-1.5">
                                    <span class="font-bold text-[#002F49] truncate">
                                        <span class="text-[#910E19]">#{{ $candidate->nomor_urut }}</span> — {{ $candidate->nama }}
                                    </span>
                                    <span class="font-extrabold text-[#910E19] shrink-0">
                                        {{ $candidate->ballots_count }} suara <span class="text-slate-400 font-semibold">({{ $pct }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-[#910E19] rounded-full transition-all" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Daftar Kandidat (Full Width 2-Column Grid) -->
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#002F49]">Daftar Kandidat ({{ $candidates->count() }})</h3>
                    <p class="text-xs text-slate-500">Kelola profil, foto, visi, dan misi pasangan calon.</p>
                </div>
                <button type="button" @click="addModalOpen = true"
                    class="px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-xs font-bold transition cursor-pointer">
                    + Tambah Kandidat
                </button>
            </div>

            @if ($candidates->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                    <p class="text-sm font-semibold text-slate-600">Belum ada kandidat terdaftar.</p>
                    <button type="button" @click="addModalOpen = true"
                        class="mt-3 px-4 py-2 rounded-xl bg-[#910E19] text-white text-xs font-bold cursor-pointer">
                        + Tambah Kandidat Pertama
                    </button>
                </div>
            @else
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                    @foreach ($candidates as $candidate)
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between gap-4">
                            <div class="space-y-4">
                                <!-- Top Identity Row -->
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <img src="{{ $candidate->photo ? asset('storage/'.$candidate->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                            alt="{{ $candidate->nama }}"
                                            class="w-16 h-16 rounded-2xl object-cover object-top shrink-0 border border-slate-200">
                                        <div class="min-w-0">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#910E19]/10 text-[#910E19] text-[11px] font-extrabold uppercase tracking-wider">
                                                No. Urut {{ $candidate->nomor_urut }}
                                            </span>
                                            <h4 class="text-base font-extrabold text-[#002F49] mt-1 truncate">{{ $candidate->nama }}</h4>
                                            @if ($candidate->nim)
                                                <p class="text-xs text-slate-500 font-mono">NIM: {{ $candidate->nim }}</p>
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
                                            class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('dashboard.admin.elections.candidates.destroy', [$election, $candidate]) }}"
                                            onsubmit="return confirm('Hapus kandidat {{ $candidate->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-bold hover:bg-red-50 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Visi & Misi -->
                                <div class="space-y-3 pt-3 border-t border-slate-100 text-xs leading-relaxed text-slate-600">
                                    @if ($candidate->visi)
                                        <div>
                                            <div class="font-extrabold text-[#002F49] uppercase tracking-wider text-[11px] mb-1">Visi</div>
                                            <p>{{ $candidate->visi }}</p>
                                        </div>
                                    @endif
                                    @if (! empty($candidate->misi))
                                        <div>
                                            <div class="font-extrabold text-[#002F49] uppercase tracking-wider text-[11px] mb-1">Misi</div>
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
        <div x-show="addModalOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div @click.away="addModalOpen = false" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold text-[#002F49]">Tambah Kandidat Baru</h3>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
                <form method="POST" action="{{ route('dashboard.admin.elections.candidates.store', $election) }}"
                    enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Urut *</label>
                            <input type="number" name="nomor_urut" min="1" value="{{ old('nomor_urut', $candidates->count() + 1) }}" required
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIM Kandidat *</label>
                            <input type="text" name="nim" value="{{ old('nim') }}" required placeholder="Contoh: 242410102056"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pasangan / Kandidat *</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Kandidat</label>
                        <input type="file" name="photo" accept="image/*" class="w-full text-xs text-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Visi *</label>
                        <textarea name="visi" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('visi') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Misi (1 baris = 1 poin)</label>
                        <textarea name="misi_text" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('misi_text') }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-xs font-bold cursor-pointer">+ Tambah Kandidat</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kandidat -->
        <div x-show="editCandidate !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div @click.away="editCandidate = null" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold text-[#002F49]">Edit Kandidat</h3>
                    <button type="button" @click="editCandidate = null" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
                </div>
                <template x-if="editCandidate">
                    <form :action="editCandidate.action" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Urut *</label>
                                <input type="number" name="nomor_urut" min="1" x-model="editCandidate.nomor_urut" required
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">NIM Kandidat *</label>
                                <input type="text" name="nim" x-model="editCandidate.nim" required
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pasangan / Kandidat *</label>
                            <input type="text" name="nama" x-model="editCandidate.nama" required
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Foto (Opsional)</label>
                            <input type="file" name="photo" accept="image/*" class="w-full text-xs text-slate-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Visi *</label>
                            <textarea name="visi" rows="2" x-model="editCandidate.visi" required
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Misi (1 baris = 1 poin)</label>
                            <textarea name="misi_text" rows="4" x-model="editCandidate.misi_text"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editCandidate = null"
                                class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-dashboard.layout>
