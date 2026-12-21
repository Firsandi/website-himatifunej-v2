<x-dashboard.layout title="Proker Saya" header="Proker Saya">
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-[#0B2538]">Program Kerja yang Anda Ikuti</h1>
            <p class="text-sm text-[#5F6368]">Pilih program kerja untuk melihat daftar jobdesk dan mengumpulkan hasil tugas divisi Anda.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse ($assignments as $assignment)
                @php
                    $proker = $assignment->proker;
                    $stats = $progressByAssignment[$assignment->id] ?? ['total' => 0, 'done' => 0, 'percent' => 0];
                @endphp
                <div class="rounded-[24px] bg-white border border-[#DDD4C0] p-6 space-y-5 shadow-[0_1px_2px_rgba(16,35,50,0.04)] flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <p class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#8C2518]">
                                    {{ $assignment->prokerDivision?->name }}
                                </p>
                                <h2 class="font-display text-xl font-bold text-[#0B2538]">{{ $proker?->name }}</h2>
                            </div>
                            <span class="dash-badge dash-badge-success shrink-0">Proker Aktif</span>
                        </div>

                        <p class="text-xs text-[#5F6368]">
                            {{ $proker?->period?->name ?? 'Periode Aktif' }} — Progres divisi: {{ $stats['done'] }} dari {{ $stats['total'] }} jobdesk ({{ $stats['percent'] }}%)
                        </p>

                        <div class="w-full h-2.5 rounded-full bg-[#E6DEC8] overflow-hidden">
                            <div class="h-full rounded-full bg-[#8C2518]" style="width: {{ $stats['percent'] }}%"></div>
                        </div>
                    </div>

                    <div class="pt-1">
                        <a href="{{ route('dashboard.external.prokers.show', $proker) }}" class="dash-btn dash-btn-primary w-full sm:w-auto">
                            <span>Buka Ruang Kerja &amp; Jobdesk</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 rounded-[24px] bg-white border border-dashed border-[#DDD4C0] p-10 text-center text-sm text-[#5F6368]">
                    Saat ini belum ada program kerja aktif yang ditugaskan kepada Anda.
                </div>
            @endforelse
        </div>
    </div>
</x-dashboard.layout>
