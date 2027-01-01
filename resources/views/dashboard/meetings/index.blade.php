<x-dashboard.layout title="Jadwal Rapat" header="Jadwal Rapat HIMATIF">
    <div class="space-y-6 max-w-5xl" x-data="{
        createOpen: {{ $errors->any() && old('title') ? 'true' : 'false' }},
        scope: @js(old('scope', $canCreateOrgMeeting ? 'all_pengurus' : 'proker')),
        locationType: @js(old('location_type', 'offline')),
        notulensiModal: null,
    }">
        <x-dashboard.page-header
            eyebrow="Agenda & Reminder Otomatis"
            title="Jadwal Rapat"
            help="meetings"
            description="Agenda rapat organisasi, divisi, dan kepanitiaan. Peserta otomatis mendapat notifikasi instan + pengingat H-1 dan 1 jam sebelum rapat.">
            @if ($canCreateAnyMeeting)
                <x-slot:actions>
                    <button type="button" @click="createOpen = true" class="dash-btn dash-btn-primary cursor-pointer">
                        + Jadwalkan Rapat
                    </button>
                </x-slot:actions>
            @endif
        </x-dashboard.page-header>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Tab Mendatang / Riwayat -->
        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
            <a href="{{ route('dashboard.meetings.index', ['tab' => 'upcoming']) }}"
                class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $tab !== 'past' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]' }}">
                Rapat Mendatang
            </a>
            <a href="{{ route('dashboard.meetings.index', ['tab' => 'past']) }}"
                class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $tab === 'past' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]' }}">
                Riwayat &amp; Notulensi
            </a>
        </div>

        <!-- Daftar Rapat -->
        <div class="space-y-4">
            @forelse ($allMeetings as $meeting)
                @php
                    $canManage = $meeting->canBeManagedBy(auth()->user());
                    $isSoon = $meeting->scheduled_at->isFuture() && $meeting->scheduled_at->diffInHours(now(), true) <= 24;
                @endphp
                <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-3.5">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0B2538] text-white text-[10.5px] font-bold">
                                    {{ $meeting->scopeLabel() }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#102332] text-[10.5px] font-semibold">
                                    {{ \App\Models\Meeting::LOCATION_TYPES[$meeting->location_type] ?? $meeting->location_type }}
                                </span>
                                @if ($isSoon)
                                    <span class="dash-badge dash-badge-danger">Segera</span>
                                @endif
                            </div>
                            <h3 class="font-display text-lg font-bold text-[#0B2538]">{{ $meeting->title }}</h3>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#5F6368]">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-[#102332]">
                                    <svg class="w-3.5 h-3.5 text-[#8C2518]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ $meeting->scheduled_at->translatedFormat('l, d M Y — H:i') }} WIB</span>
                                    @if ($meeting->ends_at)
                                        <span>s/d {{ $meeting->ends_at->format('H:i') }}</span>
                                    @endif
                                </span>
                                @if ($meeting->location)
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>{{ $meeting->location }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($meeting->meeting_url)
                                <a href="{{ $meeting->meeting_url }}" target="_blank" rel="noopener noreferrer"
                                    class="dash-btn-sm dash-btn-primary">
                                    Gabung Meeting &nearr;
                                </a>
                            @endif
                            @if ($meeting->notulensi_url)
                                <a href="{{ $meeting->notulensi_url }}" target="_blank" rel="noopener noreferrer"
                                    class="dash-btn-sm dash-btn-secondary">
                                    Notulensi &nearr;
                                </a>
                            @endif
                            @if ($canManage)
                                <button type="button"
                                    @click="notulensiModal = {{ \Illuminate\Support\Js::from([
                                        'action' => route('dashboard.meetings.notulensi', $meeting),
                                        'title' => $meeting->title,
                                        'url' => $meeting->notulensi_url ?? '',
                                    ]) }}"
                                    class="dash-btn-sm dash-btn-soft cursor-pointer">
                                    {{ $meeting->notulensi_url ? 'Edit Notulensi' : '+ Notulensi' }}
                                </button>
                                <form action="{{ route('dashboard.meetings.destroy', $meeting) }}" method="POST"
                                    data-confirm="Hapus jadwal rapat ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-white border border-[#DDD4C0] hover:border-[#8C2518] text-xs font-bold text-[#8C2518] cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if ($meeting->agenda)
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 text-xs text-[#102332] whitespace-pre-line leading-relaxed">
                            <span class="font-bold uppercase tracking-wider text-[10px] text-[#5F6368] block mb-1">Agenda</span>
                            {{ $meeting->agenda }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="dash-card rounded-3xl p-10 text-center space-y-1.5">
                    <div class="font-display text-base font-bold text-[#0B2538]">
                        {{ $tab === 'past' ? 'Belum ada riwayat rapat' : 'Belum ada jadwal rapat mendatang' }}
                    </div>
                    <p class="text-xs text-[#5F6368]">Rapat yang dijadwalkan untuk organisasi, divisi, atau proker Anda akan muncul di sini dan di beranda.</p>
                </div>
            @endforelse
        </div>

        <!-- Modal Jadwalkan Rapat -->
        @if ($canCreateAnyMeeting)
            <div x-show="createOpen" x-cloak x-transition.opacity
                class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
                <div @click.away="createOpen = false"
                    class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-xl w-full p-5 sm:p-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] max-h-[90vh] overflow-y-auto space-y-4">
                    <div class="flex justify-center sm:hidden -mt-1"><span class="w-11 h-1 rounded-full bg-[#DDD4C0]"></span></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Agenda Baru</div>
                            <h3 class="font-display text-lg font-bold text-[#102332]">Jadwalkan Rapat</h3>
                        </div>
                        <button type="button" @click="createOpen = false" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                    </div>

                    <form action="{{ route('dashboard.meetings.store') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Judul Rapat *</label>
                            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Mis. Rapat Evaluasi Proker Triwulan I"
                                class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2 text-sm">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Peserta / Cakupan *</label>
                                <select name="scope" x-model="scope" required class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                                    @if ($canCreateOrgMeeting)
                                        @foreach (\App\Models\Meeting::SCOPES as $k => $lbl)
                                            <option value="{{ $k }}">{{ $lbl }}</option>
                                        @endforeach
                                    @else
                                        <option value="proker">Rapat Kepanitiaan Proker</option>
                                    @endif
                                </select>
                            </div>
                            <div x-show="scope === 'division'" x-cloak>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Pilih Divisi *</label>
                                <select name="division_id" class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                                    <option value="">-- Pilih Divisi --</option>
                                    @foreach ($divisions as $div)
                                        <option value="{{ $div->id }}">{{ $div->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div x-show="scope === 'proker'" x-cloak>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Pilih Proker *</label>
                                <select name="proker_id" class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                                    <option value="">-- Pilih Proker --</option>
                                    @foreach ($prokers as $pk)
                                        <option value="{{ $pk->id }}">{{ $pk->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Mulai *</label>
                                <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required
                                    class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Selesai (Opsional)</label>
                                <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"
                                    class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Mode Pelaksanaan *</label>
                                <select name="location_type" x-model="locationType" required class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                                    @foreach (\App\Models\Meeting::LOCATION_TYPES as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div x-show="locationType !== 'online'">
                                <label class="block text-xs font-bold text-[#0B2538] mb-1">Lokasi / Ruangan</label>
                                <input type="text" name="location" value="{{ old('location') }}" placeholder="Mis. Ruang 201 Fasilkom / Sekretariat"
                                    class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div x-show="locationType !== 'offline'" x-cloak>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautan Google Meet / Zoom</label>
                            <input type="url" name="meeting_url" value="{{ old('meeting_url') }}" placeholder="https://meet.google.com/..."
                                class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Agenda Singkat (Opsional)</label>
                            <textarea name="agenda" rows="3" placeholder="1. Evaluasi progress divisi&#10;2. Finalisasi rundown"
                                class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">{{ old('agenda') }}</textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                            <button type="button" @click="createOpen = false" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                            <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Simpan &amp; Beri Notifikasi</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- Modal Update Link Notulensi -->
        <div x-show="notulensiModal !== null" x-cloak x-transition.opacity
            class="fixed inset-0 !m-0 z-50 flex items-end sm:items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-0 sm:p-4">
            <div @click.away="notulensiModal = null" class="bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#DDD4C0]/70 shadow-2xl max-w-md w-full p-5 sm:p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8C2518]">Notulensi Rapat</div>
                        <h3 class="font-display text-base font-bold text-[#102332]" x-text="notulensiModal?.title"></h3>
                    </div>
                    <button type="button" @click="notulensiModal = null" class="w-8 h-8 rounded-full bg-[#F2ECE0] font-bold cursor-pointer">✕</button>
                </div>
                <form :action="notulensiModal?.action" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Tautan Google Docs / Drive Notulensi</label>
                        <input type="url" name="notulensi_url" :value="notulensiModal?.url || ''" placeholder="https://docs.google.com/document/d/..."
                            class="w-full rounded-xl border border-[#DDD4C0] px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#F2ECE0]">
                        <button type="button" @click="notulensiModal = null" class="dash-btn-sm dash-btn-secondary cursor-pointer">Batal</button>
                        <button type="submit" class="dash-btn-sm dash-btn-primary cursor-pointer">Simpan Notulensi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-dashboard.layout>
