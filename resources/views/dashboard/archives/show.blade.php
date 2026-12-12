<x-dashboard.layout :title="'Referensi: ' . $proker->name" header="Detail Referensi Proker">
    <div class="space-y-6 max-w-5xl">
        <x-dashboard.page-header
            :eyebrow="'Referensi Baca-Saja — ' . ($proker->period?->name ?? 'Periode')"
            :title="$proker->name"
            description="Lihat arsip dokumen, susunan kepanitiaan, dan daftar jobdesk proker ini sebagai referensi periode berikutnya.">
            <x-slot:actions>
                <a href="{{ route('dashboard.archives.bank.index') }}" class="dash-btn dash-btn-secondary">
                    &larr; Kembali ke Bank Referensi
                </a>
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- 6 Arsip Utama -->
        <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
            <h2 class="font-display text-lg font-bold text-[#0B2538]">Arsip Utama ({{ $coreArchives->count() }}/6)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach (\App\Models\ProkerArchive::CORE_SLOTS as $slotKey => $meta)
                    @php
                        $item = $coreArchives->get($slotKey);
                        $platform = $item?->platform();
                    @endphp
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="text-xs font-bold text-[#0B2538]">{{ $meta['label'] }}</div>
                            <div class="text-[11px] text-[#5F6368] mt-0.5">{{ $item ? 'Tersedia' : 'Belum diarsipkan' }}</div>
                        </div>
                        @if ($platform)
                            <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center justify-center px-3 py-1.5 rounded-xl border text-xs font-bold {{ $platform['badge_class'] }}">
                                Buka {{ $platform['label'] }} &nearr;
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Arsip Kebutuhan Proker Lainnya -->
        @if ($customArchives->isNotEmpty())
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-3">
                <h2 class="font-display text-lg font-bold text-[#0B2538]">Arsip Kebutuhan Proker Lainnya ({{ $customArchives->count() }})</h2>
                <div class="space-y-2">
                    @foreach ($customArchives as $arc)
                        @php $p = $arc->platform(); @endphp
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full bg-[#0B2538]/10 text-[#0B2538] text-[10.5px] font-bold">{{ $arc->category }}</span>
                                    <span class="font-bold text-sm text-[#0B2538]">{{ $arc->title }}</span>
                                </div>
                                @if ($arc->note)
                                    <p class="text-xs text-[#5F6368] mt-0.5">{{ $arc->note }}</p>
                                @endif
                            </div>
                            @if ($p)
                                <a href="{{ $p['url'] }}" target="_blank" rel="noopener noreferrer"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold shrink-0 {{ $p['badge_class'] }}">
                                    {{ $p['label'] }} &nearr;
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Daftar Jobdesk per Divisi -->
        <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
            <h2 class="font-display text-lg font-bold text-[#0B2538]">Referensi Jobdesk per Divisi ({{ $proker->jobdesks->count() }})</h2>
            @forelse ($jobdesksByDivision as $divName => $jobs)
                <div class="rounded-2xl border border-[#F2ECE0] overflow-hidden">
                    <div class="px-4 py-2.5 bg-[#FAF8F4] border-b border-[#F2ECE0] flex items-center justify-between">
                        <span class="font-bold text-xs uppercase tracking-wider text-[#0B2538]">{{ $divName }}</span>
                        <span class="text-[11px] font-semibold text-[#5F6368]">{{ $jobs->count() }} tugas</span>
                    </div>
                    <div class="divide-y divide-[#F2ECE0]">
                        @foreach ($jobs as $job)
                            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    @if ($job->section)
                                        <span class="inline-block px-2 py-0.5 rounded bg-[#FAF5EB] border border-[#DDD4C0] text-[10px] font-bold text-[#8C2518] mr-1.5">{{ $job->section }}</span>
                                    @endif
                                    <span class="font-semibold text-[#102332]">{{ $job->title }}</span>
                                </div>
                                @if ($job->submission_url)
                                    <a href="{{ $job->submission_url }}" target="_blank" rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-bold shrink-0">
                                        Lihat Hasil &nearr;
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#5F6368] italic">Belum ada data jobdesk tercatat pada proker ini.</p>
            @endforelse
        </div>

        <!-- Susunan Kepanitiaan -->
        <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-3">
            <h2 class="font-display text-lg font-bold text-[#0B2538]">Susunan Kepanitiaan ({{ $proker->officialMembers->count() }})</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @forelse ($proker->officialMembers as $member)
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3">
                        <div class="font-bold text-xs text-[#0B2538]">{{ $member->name }}</div>
                        <div class="text-[11px] text-[#5F6368] mt-0.5">
                            {{ $member->prokerDivision?->shortName() ?? 'Panitia' }} ({{ $member->level?->label() ?? 'Anggota' }})
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#5F6368] italic col-span-full">Belum ada data panitia tercatat.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-dashboard.layout>
