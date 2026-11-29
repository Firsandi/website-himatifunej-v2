@php
    $phaseMeta = match ($phase) {
        'notstarted' => ['label' => 'Belum Dimulai', 'class' => 'bg-slate-100 text-slate-700'],
        'campaign' => ['label' => 'Masa Kampanye', 'class' => 'bg-amber-100 text-amber-800'],
        'voting' => ['label' => 'Voting Berlangsung', 'class' => 'bg-emerald-100 text-emerald-700'],
        default => ['label' => 'Voting Selesai', 'class' => 'bg-sky-100 text-sky-800'],
    };
    $announcementStart = $election->effectiveAnnouncementStart();
    $announcementEnd = $election->effectiveAnnouncementEnd();
@endphp

<x-dashboard.layout :title="'Pemilu '.$election->year" :header="'Pemilu HIMATIF '.$election->year">
    <div x-data="{ editCandidate: null }">
        <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $phaseMeta['class'] }}">
                        {{ $phaseMeta['label'] }}
                    </span>
                    @if ($election->is_active)
                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Periode Aktif
                        </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500">
                    Tema: <strong class="text-slate-700">{{ $election->theme ?? '-' }}</strong>
                </p>
                <p class="text-xs text-slate-500">
                    Kampanye: <strong>{{ $election->campaign_start_at?->format('d M Y H:i') }}</strong>
                    &bull; Voting: <strong>{{ $election->voting_start_at?->format('d M Y H:i') }}</strong> s/d <strong>{{ $election->voting_end_at?->format('d M Y H:i') }}</strong>
                    &bull; Pengumuman: <strong>{{ $announcementStart?->format('d M Y H:i') }}</strong> s/d <strong>{{ $announcementEnd?->format('d M Y H:i') }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}"
                    class="px-4 py-2 rounded-xl bg-[#002F49] hover:bg-[#001d2e] text-white text-sm font-semibold transition">
                    Kelola DPT &amp; Token ({{ $voterStats['total'] }})
                </a>
                <form method="POST" action="{{ route('dashboard.admin.elections.toggle-results', $election) }}">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2 rounded-xl border text-sm font-semibold transition cursor-pointer {{ $election->show_results_publicly ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                        {{ $election->show_results_publicly ? 'Rincian Suara: Tampil' : 'Rincian Suara: Rahasia' }}
                    </button>
                </form>
                <a href="{{ route('dashboard.admin.elections.edit', $election) }}"
                    class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                    Edit Jadwal
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
            <x-dashboard.stat-card label="Total DPT (TI Aktif)" :value="$voterStats['total']" />
            <x-dashboard.stat-card label="Partisipasi" :value="$voterStats['voted'].' ('.$participationPct.'%)'" />
            <x-dashboard.stat-card label="Total Suara Masuk" :value="$totalBallots" />
            <x-dashboard.stat-card label="Email Terkirim" :value="$voterStats['sent_email'].' / '.$voterStats['total']" />
        </div>

        <!-- Perolehan Suara -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h3 class="text-base font-bold text-[#002F49]">Rekapitulasi Perolehan Suara (Internal Admin)</h3>
                <span class="text-xs text-slate-500">
                    Pengumuman publik: {{ $election->show_results_publicly ? 'Pemenang + Rincian Suara' : 'Hanya Foto & Nama Pemenang' }}
                </span>
            </div>
            @if ($candidates->isEmpty())
                <p class="text-sm text-slate-500">Belum ada kandidat.</p>
            @else
                <div class="space-y-4">
                    @foreach ($candidates as $candidate)
                        @php
                            $pct = $totalBallots > 0 ? round(($candidate->ballots_count / $totalBallots) * 100, 1) : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-sm mb-1">
                                <span class="font-semibold text-[#002F49]">
                                    #{{ $candidate->nomor_urut }} — {{ $candidate->nama }}
                                </span>
                                <span class="font-bold text-[#910E19]">
                                    {{ $candidate->ballots_count }} suara ({{ $pct }}%)
                                </span>
                            </div>
                            <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#910E19] rounded-full transition-all" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Kandidat & Form Tambah Kandidat -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-4">
                <h3 class="text-base font-bold text-[#002F49]">Daftar Kandidat</h3>
                @forelse ($candidates as $candidate)
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row gap-4 justify-between">
                        <div class="flex gap-4">
                            @if ($candidate->photo)
                                <img src="{{ asset('storage/'.$candidate->photo) }}" alt="{{ $candidate->nama }}"
                                    class="w-20 h-20 rounded-xl object-cover shrink-0 border border-slate-200">
                            @endif
                            <div>
                                <div class="text-xs font-bold text-[#910E19] uppercase">No. Urut {{ $candidate->nomor_urut }}</div>
                                <h4 class="text-base font-bold text-[#002F49]">{{ $candidate->nama }}</h4>
                                @if ($candidate->nim)
                                    <p class="text-xs text-slate-500 mb-2 font-mono">NIM: {{ $candidate->nim }}</p>
                                @endif
                                @if ($candidate->visi)
                                    <p class="text-xs text-slate-600 mb-1"><strong>Visi:</strong> {{ $candidate->visi }}</p>
                                @endif
                                @if (! empty($candidate->misi))
                                    <ul class="list-disc list-inside text-xs text-slate-600 space-y-0.5">
                                        @foreach ($candidate->misi as $m)
                                            <li>{{ $m }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                        <div class="flex sm:flex-col items-start gap-2 shrink-0">
                            <button type="button"
                                @click="editCandidate = {{ \Illuminate\Support\Js::from([
                                    'action' => route('dashboard.admin.elections.candidates.update', [$election, $candidate]),
                                    'nomor_urut' => $candidate->nomor_urut,
                                    'nama' => $candidate->nama,
                                    'nim' => $candidate->nim ?? '',
                                    'visi' => $candidate->visi ?? '',
                                    'misi_text' => implode("\n", $candidate->misi ?? []),
                                ]) }}"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('dashboard.admin.elections.candidates.destroy', [$election, $candidate]) }}"
                                onsubmit="return confirm('Hapus kandidat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 text-sm text-slate-500">
                        Belum ada kandidat terdaftar.
                    </div>
                @endforelse
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit">
                <h3 class="text-base font-bold text-[#002F49] mb-4">Tambah Kandidat</h3>
                <form method="POST" action="{{ route('dashboard.admin.elections.candidates.store', $election) }}"
                    enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Urut *</label>
                        <input type="number" name="nomor_urut" min="1" value="{{ old('nomor_urut', $candidates->count() + 1) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pasangan / Kandidat *</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIM Kandidat *</label>
                        <input type="text" name="nim" value="{{ old('nim') }}" required placeholder="Contoh: 242410102056"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Kandidat</label>
                        <input type="file" name="photo" accept="image/*"
                            class="w-full text-xs text-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Visi *</label>
                        <textarea name="visi" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('visi') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Misi (1 baris = 1 poin)</label>
                        <textarea name="misi_text" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('misi_text') }}</textarea>
                    </div>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold transition cursor-pointer">
                        + Tambah Kandidat
                    </button>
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
                    <form :action="editCandidate.action" method="POST" enctype="multipart/form-data" class="space-y-3">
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
                                class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-dashboard.layout>
