<x-dashboard.layout :title="'Responden: ' . $customForm->title" :header="'Responden: ' . $customForm->title">
    <div x-data="{ viewMode: '{{ count($summary) > 0 ? 'summary' : 'table' }}', exportOpen: false, copiedTsv: false }" class="space-y-5">
        <textarea x-ref="tsvData" class="hidden">{{ $tsvPayload }}</textarea>
        <!-- Header Bar -->
        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard.admin.forms.index') }}"
                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#102332] text-xs font-bold">
                    &larr; Daftar
                </a>
                <div class="flex items-center bg-slate-100 p-1 rounded-xl text-xs font-bold">
                    <button type="button" @click="viewMode = 'summary'"
                        :class="viewMode === 'summary' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'"
                        class="px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        Ringkasan Grafik
                    </button>
                    <button type="button" @click="viewMode = 'table'"
                        :class="viewMode === 'table' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]'"
                        class="px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        Tabel Individual ({{ $totalResponses }})
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.admin.forms.edit', $customForm) }}"
                    class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-[#F2ECE0]/60 text-[#102332] text-xs font-bold">
                    Edit Pertanyaan
                </a>

                <!-- Export & Google Sheets Dropdown -->
                <div class="relative" @click.away="exportOpen = false">
                    <button type="button" @click="exportOpen = !exportOpen"
                        class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                        <span x-text="copiedTsv ? 'Tersalin ke Clipboard!' : 'Export / Google Sheets'"></span>
                        <span>▾</span>
                    </button>
                    <div x-show="exportOpen" x-cloak
                        class="absolute right-0 mt-2 w-64 rounded-xl bg-white border border-[#DDD4C0]/70 shadow-xl py-1.5 z-30 text-xs">
                        <button type="button"
                            @click="navigator.clipboard.writeText($refs.tsvData.value); copiedTsv = true; exportOpen = false; setTimeout(() => copiedTsv = false, 2500)"
                            class="w-full text-left px-4 py-2.5 hover:bg-emerald-50 text-[#102332] font-semibold cursor-pointer">
                            Salin untuk Google Sheets (Paste Ctrl+V)
                        </button>
                        <a href="https://sheets.new" target="_blank" rel="noopener noreferrer"
                            class="block px-4 py-2.5 hover:bg-emerald-50 text-emerald-700 font-semibold border-b border-[#F2ECE0]">
                            Buka Google Sheets Baru (sheets.new) &nearr;
                        </a>
                        <a href="{{ route('dashboard.admin.forms.export', ['customForm' => $customForm, 'format' => 'csv']) }}"
                            class="block px-4 py-2.5 hover:bg-[#F2ECE0]/60 text-[#102332] font-semibold">
                            Download CSV (.csv)
                        </a>
                        <a href="{{ route('dashboard.admin.forms.export', ['customForm' => $customForm, 'format' => 'excel']) }}"
                            class="block px-4 py-2.5 hover:bg-[#F2ECE0]/60 text-[#102332] font-semibold">
                            Download Excel (.xlsx)
                        </a>
                        <a href="{{ route('dashboard.admin.forms.export', ['customForm' => $customForm, 'format' => 'json']) }}"
                            class="block px-4 py-2.5 hover:bg-[#F2ECE0]/60 text-[#102332] font-semibold">
                            Download JSON (.json)
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sub-Tab 1: Ringkasan Grafik -->
        <div x-show="viewMode === 'summary'" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Total Responden</p>
                    <p class="text-2xl font-extrabold text-[#0B2538] mt-1">
                        {{ $totalResponses }}@if($customForm->max_responses)<span class="text-sm font-semibold text-slate-400"> / {{ $customForm->max_responses }}</span>@endif
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Status Formulir</p>
                    <p class="text-lg font-extrabold text-[#102332] mt-1">{{ $customForm->statusLabel() }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Proker Terkait</p>
                    <p class="text-sm font-bold text-[#102332] mt-2 truncate">{{ $customForm->proker?->name ?? 'Formulir Mandiri' }}</p>
                </div>
            </div>

            @if (count($summary) > 0)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach ($summary as $chart)
                        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-5 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-extrabold text-[#102332]">{{ $chart['label'] }}</h4>
                                    <p class="text-xs text-[#5F6368]">{{ $chart['type'] }} | {{ $chart['answered'] }} jawaban</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 pt-1">
                                @foreach ($chart['counts'] as $optLabel => $count)
                                    @php
                                        $pct = $chart['answered'] > 0 ? round(($count / $chart['answered']) * 100) : 0;
                                    @endphp
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-semibold text-[#102332] truncate pr-2">{{ $optLabel }}</span>
                                            <span class="font-mono text-[#5F6368] shrink-0">{{ $count }} ({{ $pct }}%)</span>
                                        </div>
                                        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full transition-all"
                                                style="width: {{ $pct }}%; background: {{ $customForm->accent_color ?? '#8C2518' }};"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-8 text-center text-sm text-[#5F6368]">
                    Grafik ringkasan otomatis tampil untuk pertanyaan bertipe <strong>Pilihan Ganda</strong>, <strong>Kotak Centang</strong>, atau <strong>Dropdown</strong>.
                    Buka tab <strong>Tabel Individual</strong> untuk melihat seluruh jawaban teks &amp; file.
                </div>
            @endif
        </div>

        <!-- Sub-Tab 2: Tabel Individual -->
        <div x-show="viewMode === 'table'" x-cloak>
            <!-- Mobile Stacked Cards (< md) -->
            <div class="md:hidden space-y-3 mb-4">
                @forelse ($submissions as $submission)
                    @php $answersByField = $submission->answers->keyBy('field_id'); @endphp
                    <div class="dash-card p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-[#F2ECE0]">
                            <span class="text-[11px] font-mono font-bold text-[#5F6368]">{{ $submission->submitted_at?->format('d M Y, H:i') ?? '-' }} WIB</span>
                            <form action="{{ route('dashboard.admin.forms.submissions.destroy', [$customForm, $submission]) }}"
                                method="POST" class="inline" data-confirm="Hapus respon ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger cursor-pointer">Hapus</button>
                            </form>
                        </div>
                        <dl class="space-y-2 text-xs">
                            @foreach ($customForm->fields as $field)
                                @php $answer = $answersByField->get($field->id); @endphp
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-wide text-[#5F6368]">{{ $field->label }}</dt>
                                    <dd class="font-semibold text-[#102332] mt-0.5 break-words">
                                        @if ($answer && $answer->file_path)
                                            <a href="{{ route('dashboard.admin.forms.answers.file', [$customForm, $answer]) }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#0B2538] text-white text-[11px] font-bold">
                                                Lihat File ↗
                                            </a>
                                        @else
                                            {{ $answer ? $answer->formattedValue($customForm->id) : '-' }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @empty
                    <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada responden yang mengisi formulir ini.</div>
                @endforelse
            </div>

            <div class="hidden md:block bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F2ECE0]/60 text-[#5F6368] uppercase text-xs font-bold border-b border-[#DDD4C0]/70">
                            <tr>
                                <th class="px-5 py-3.5 whitespace-nowrap">Waktu Submit</th>
                                @foreach ($customForm->fields as $field)
                                    <th class="px-5 py-3.5 whitespace-nowrap">{{ $field->label }}</th>
                                @endforeach
                                <th class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F2ECE0]">
                            @forelse ($submissions as $submission)
                                @php $answersByField = $submission->answers->keyBy('field_id'); @endphp
                                <tr class="hover:bg-[#F2ECE0]/60/60 align-top">
                                    <td class="px-5 py-4 text-xs text-[#5F6368] whitespace-nowrap font-mono">
                                        {{ $submission->submitted_at?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                    @foreach ($customForm->fields as $field)
                                        @php $answer = $answersByField->get($field->id); @endphp
                                        <td class="px-5 py-4 text-[#102332] max-w-xs">
                                            @if ($answer && $answer->file_path)
                                                <a href="{{ route('dashboard.admin.forms.answers.file', [$customForm, $answer]) }}" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#0B2538] text-white text-xs font-bold hover:opacity-90">
                                                    Lihat File &nearr;
                                                </a>
                                            @else
                                                <span class="whitespace-pre-line break-words">{{ $answer ? $answer->formattedValue($customForm->id) : '-' }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <form action="{{ route('dashboard.admin.forms.submissions.destroy', [$customForm, $submission]) }}"
                                            method="POST" class="inline" data-confirm="Hapus respon ini?">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $customForm->fields->count() + 2 }}" class="px-6 py-10 text-center text-[#5F6368]">
                                        Belum ada responden yang mengisi formulir ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <x-dashboard.pagination :paginator="$submissions" />
        </div>
    </div>
</x-dashboard.layout>
