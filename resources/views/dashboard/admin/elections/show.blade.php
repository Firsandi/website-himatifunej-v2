<x-dashboard.layout :title="'Pemilu '.$election->year" :header="'Pemilu HIMATIF '.$election->year">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <p class="text-sm text-slate-500">
                Tema: <strong class="text-slate-700">{{ $election->theme ?? '-' }}</strong>
                &bull; Voting: {{ $election->voting_start_at?->format('d M Y H:i') }} s/d {{ $election->voting_end_at?->format('d M Y H:i') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.admin.elections.voters.index', $election) }}"
                class="px-4 py-2 rounded-xl bg-[#002F49] hover:bg-[#001d2e] text-white text-sm font-semibold transition">
                Kelola Pemilih ({{ $voterStats['total'] }})
            </a>
            <a href="{{ route('dashboard.admin.elections.edit', $election) }}"
                class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                Edit Jadwal
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <x-dashboard.stat-card label="Total DPT" :value="$voterStats['total']" />
        <x-dashboard.stat-card label="Sudah Memilih" :value="$voterStats['voted']" />
        <x-dashboard.stat-card label="Total Suara Masuk" :value="$totalBallots" />
        <x-dashboard.stat-card label="Email Terkirim" :value="$voterStats['sent_email'].' / '.$voterStats['total']" />
    </div>

    <!-- Perolehan Suara -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 mb-6">
        <h3 class="text-base font-bold text-[#002F49] mb-4">Rekapitulasi Perolehan Suara</h3>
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
                                <p class="text-xs text-slate-500 mb-2">NIM: {{ $candidate->nim }}</p>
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
                    <form method="POST" action="{{ route('dashboard.admin.elections.candidates.destroy', [$election, $candidate]) }}"
                        onsubmit="return confirm('Hapus kandidat ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50">
                            Hapus
                        </button>
                    </form>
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
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Urut</label>
                    <input type="number" name="nomor_urut" min="1" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pasangan / Kandidat</label>
                    <input type="text" name="nama" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIM (Opsional)</label>
                    <input type="text" name="nim"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Kandidat</label>
                    <input type="file" name="photo" accept="image/*"
                        class="w-full text-xs text-slate-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Visi</label>
                    <textarea name="visi" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Misi (1 baris = 1 poin)</label>
                    <textarea name="misi_text" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold transition">
                    + Tambah Kandidat
                </button>
            </form>
        </div>
    </div>
</x-dashboard.layout>
