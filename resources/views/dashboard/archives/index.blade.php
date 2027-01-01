<x-dashboard.layout title="Arsip Proker" header="Arsip Proker">
    <div class="space-y-6">
        <x-dashboard.page-header
            eyebrow="Arsip Lintas Periode"
            title="Arsip Proker"
            help="archives"
            description="Jelajahi arsip Proposal, RAB, LPJ, Notulensi, Skrip, Susunan Panitia, dan Jobdesk dari periode sebelumnya sebagai referensi kerja." />

        <!-- Filter Periode & Pencarian -->
        <form method="GET" action="{{ route('dashboard.archives.bank.index') }}"
            class="dash-card rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center gap-3">
            <select name="period_id" onchange="this.form.submit()"
                class="rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-4 py-2 text-xs font-semibold text-[#102332]">
                <option value="">Semua Periode</option>
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}" @selected((int) $periodId === $p->id)>
                        {{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 flex-1 min-w-0">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama proker (mis. DIESGREET, ITDEV, COD)..."
                    class="flex-1 min-w-0 rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-4 py-2 text-xs text-[#102332]">
                <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer shrink-0">Cari</button>
                @if ($periodId || $search !== '')
                    <a href="{{ route('dashboard.archives.bank.index') }}" class="dash-btn-sm dash-btn-soft shrink-0">Reset</a>
                @endif
            </div>
        </form>

        <!-- Grid Kartu Referensi Proker -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($prokers as $pk)
                <a href="{{ route('dashboard.archives.bank.show', $pk) }}"
                    class="dash-card rounded-3xl p-5 hover:border-[#8C2518]/50 transition flex flex-col justify-between gap-4 group">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#0B2538] text-white text-[10.5px] font-bold">
                                {{ $pk->period?->name ?? 'Periode' }}
                            </span>
                            @if ($pk->division)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#102332] text-[10.5px] font-semibold">
                                    {{ $pk->division->name }}
                                </span>
                            @endif
                        </div>
                        <h3 class="font-display text-lg font-bold text-[#0B2538] group-hover:text-[#8C2518] transition leading-snug">
                            {{ $pk->name }}
                        </h3>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-[#F2ECE0] text-xs text-[#5F6368]">
                        <div class="flex items-center gap-3">
                            <span><strong class="text-[#0B2538]">{{ $pk->archives_count }}</strong> Arsip</span>
                            <span><strong class="text-[#0B2538]">{{ $pk->jobdesks_count }}</strong> Jobdesk</span>
                            <span><strong class="text-[#0B2538]">{{ $pk->official_members_count }}</strong> Panitia</span>
                        </div>
                        <span class="font-bold text-[#8C2518]">Buka &rarr;</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full dash-card rounded-3xl p-10 text-center text-sm text-[#5F6368]">
                    Belum ada data proker yang cocok dengan filter ini.
                </div>
            @endforelse
        </div>

        <x-dashboard.pagination :paginator="$prokers" />
    </div>
</x-dashboard.layout>
