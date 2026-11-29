<x-dashboard.layout title="Formulir (GForm)" header="Formulir HIMATIF (GForm)">
    <div x-data="{ copiedSlug: null }" class="space-y-6">
        <!-- Template Gallery (Google Forms Home Style) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-extrabold text-[#002F49]">Mulai Formulir Baru</h3>
                    <p class="text-xs text-slate-500">Pilih dari template siap pakai atau mulai dari formulir kosong.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'blank']) }}"
                    class="group rounded-xl border-2 border-dashed border-slate-300 hover:border-[#910E19] bg-slate-50/70 hover:bg-white p-4 transition">
                    <div class="w-9 h-9 rounded-lg bg-[#910E19]/10 text-[#910E19] font-extrabold text-lg flex items-center justify-center mb-2">+</div>
                    <div class="text-sm font-bold text-slate-900 group-hover:text-[#910E19]">Form Kosong</div>
                    <div class="text-xs text-slate-500 mt-0.5">Susun pertanyaan bebas dari awal.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'event']) }}"
                    class="group rounded-xl border border-slate-200 hover:border-[#910E19] bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-[#910E19] mb-3"></div>
                    <div class="text-sm font-bold text-slate-900 group-hover:text-[#910E19]">Pendaftaran Event</div>
                    <div class="text-xs text-slate-500 mt-0.5">Nama, NIM, Email, Angkatan, Upload KTM.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'oprek']) }}"
                    class="group rounded-xl border border-slate-200 hover:border-[#002F49] bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-[#002F49] mb-3"></div>
                    <div class="text-sm font-bold text-slate-900 group-hover:text-[#002F49]">Open Recruitment</div>
                    <div class="text-xs text-slate-500 mt-0.5">Divisi, keahlian, motivasi, upload CV.</div>
                </a>
                <a href="{{ route('dashboard.admin.forms.create', ['template' => 'survei']) }}"
                    class="group rounded-xl border border-slate-200 hover:border-teal-700 bg-white p-4 transition shadow-xs">
                    <div class="h-1.5 w-12 rounded-full bg-teal-700 mb-3"></div>
                    <div class="text-sm font-bold text-slate-900 group-hover:text-teal-700">Survei &amp; Aspirasi</div>
                    <div class="text-xs text-slate-500 mt-0.5">Skala kepuasan, minat topik, masukan.</div>
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form action="{{ route('dashboard.admin.forms.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul atau slug formulir..."
                    class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <select name="proker_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Proker / Mandiri</option>
                    @foreach ($prokers as $proker)
                        <option value="{{ $proker->id }}" @selected((string) $prokerId === (string) $proker->id)>
                            {{ $proker->name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-bold cursor-pointer">
                    Filter
                </button>
                @if ($search !== '' || $prokerId)
                    <a href="{{ route('dashboard.admin.forms.index') }}"
                        class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Reset</a>
                @endif
            </form>
        </div>

        <!-- Forms Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">Formulir</th>
                            <th class="px-6 py-3.5">Link Publik</th>
                            <th class="px-6 py-3.5">Responden</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($forms as $form)
                            @php
                                $status = $form->statusLabel();
                                $publicUrl = $form->publicUrl();
                                $badgeClass = match ($status) {
                                    'Dibuka' => 'bg-emerald-100 text-emerald-700',
                                    'Belum Dibuka' => 'bg-amber-100 text-amber-800',
                                    'Kuota Penuh' => 'bg-red-100 text-red-700',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0" style="background: {{ $form->accent_color ?? '#910E19' }}"></span>
                                        <div>
                                            <div class="font-bold text-slate-900">{{ $form->title }}</div>
                                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                                <span class="text-[11px] text-slate-500">{{ $form->fields_count }} pertanyaan</span>
                                                @if ($form->proker)
                                                    <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                                                        Proker: {{ $form->proker->name }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                                            class="font-mono text-xs font-bold text-[#910E19] hover:underline">
                                            /f/{{ $form->slug }}
                                        </a>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText('{{ $publicUrl }}'); copiedSlug = '{{ $form->slug }}'; setTimeout(() => { if (copiedSlug === '{{ $form->slug }}') copiedSlug = null; }, 2000)"
                                            class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                                            <span x-show="copiedSlug !== '{{ $form->slug }}'">Salin</span>
                                            <span x-show="copiedSlug === '{{ $form->slug }}'" x-cloak class="text-emerald-700">Tersalin!</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('dashboard.admin.forms.responses', $form) }}"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 text-xs font-bold">
                                        {{ $form->submissions_count }}@if($form->max_responses) / {{ $form->max_responses }}@endif Respon
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">{{ $status }}</span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                                    <a href="{{ route('dashboard.admin.forms.responses', $form) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 text-xs font-bold">Respon</a>
                                    <a href="{{ route('dashboard.admin.forms.edit', $form) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold">Edit</a>
                                    <form action="{{ route('dashboard.admin.forms.destroy', $form) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Hapus formulir ini beserta seluruh jawabannya?')">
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
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                    Belum ada formulir. Pilih salah satu template di atas untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$forms" />
    </div>
</x-dashboard.layout>
