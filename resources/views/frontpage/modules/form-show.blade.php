@php
    $accent = $form->accent_color ?: '#910E19';
@endphp
<x-frontpage.layout :title="$form->title" page-class="blog">
    <section class="min-h-screen bg-[#002F49] py-12 px-4 sm:px-6">
        <div class="max-w-2xl mx-auto space-y-5">
            <!-- Header Card -->
            <div class="bg-[#FEF9F1] rounded-2xl shadow-xl overflow-hidden border border-white/20">
                <div class="h-3" style="background: {{ $accent }}"></div>
                @if ($form->banner_image)
                    <img loading="lazy" decoding="async" src="{{ asset('storage/' . $form->banner_image) }}" alt="{{ $form->title }}"
                        class="w-full h-48 sm:h-56 object-cover">
                @endif
                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider text-white"
                            style="background: {{ $accent }}">
                            HIMATIF Forms
                        </span>
                        @if ($form->proker && $form->isProkerLinkApproved())
                            <a href="{{ route('frontpage.proker.show', $form->proker) }}"
                                class="inline-flex items-center px-3 py-1 rounded-full bg-[#002F49]/10 text-[#002F49] text-xs font-bold hover:underline">
                                Proker: {{ $form->proker->name }}
                            </a>
                        @endif
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#002F49] leading-tight">{{ $form->title }}</h1>
                    @if ($form->description)
                        <p class="text-sm sm:text-base text-slate-700 mt-3 whitespace-pre-line leading-relaxed">{{ $form->description }}</p>
                    @endif
                    <p class="text-xs font-semibold mt-4" style="color: {{ $accent }}">* Menunjukkan pertanyaan yang wajib diisi</p>
                </div>
            </div>

            @if (session('submitted'))
                <div class="bg-white rounded-2xl shadow-xl p-8 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl font-bold">
                        ✓
                    </div>
                    <h2 class="text-xl font-extrabold text-[#002F49]">Jawaban Terkirim</h2>
                    <p class="text-sm text-slate-600">{{ session('success_message') }}</p>
                    <div class="pt-2">
                        <a href="{{ route('frontpage.forms.show', $form->slug) }}"
                            class="inline-flex items-center px-5 py-2.5 rounded-xl bg-[#002F49] text-white text-sm font-bold hover:opacity-90 transition">
                            Kirim Jawaban Lain
                        </a>
                    </div>
                </div>
            @elseif (! $form->isAcceptingResponses())
                <div class="bg-white rounded-2xl shadow-xl p-8 text-center space-y-3">
                    <h2 class="text-xl font-extrabold text-[#002F49]">Formulir {{ $form->statusLabel() }}</h2>
                    <p class="text-sm text-slate-600">
                        @if ($form->statusLabel() === 'Kuota Penuh')
                            Maaf, kuota responden untuk formulir ini sudah terpenuhi.
                        @elseif ($form->statusLabel() === 'Belum Dibuka' && $form->opens_at)
                            Formulir ini akan dibuka pada <strong>{{ $form->opens_at->format('d M Y H:i') }}</strong>.
                        @elseif ($form->statusLabel() === 'Sudah Berakhir')
                            Masa pengisian formulir ini telah berakhir.
                        @else
                            Formulir ini saat ini tidak menerima jawaban.
                        @endif
                    </p>
                </div>
            @else
                @if (session('error'))
                    <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-semibold text-red-700">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('frontpage.forms.submit', $form->slug) }}" method="POST"
                    enctype="multipart/form-data" class="space-y-4"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                    <!-- Anti-spam honeypot -->
                    <div class="hidden" aria-hidden="true">
                        <label for="website_hp">Website</label>
                        <input id="website_hp" type="text" name="website_hp" value="" tabindex="-1" autocomplete="off">
                    </div>

                    @foreach ($form->fields as $field)
                        @php $inputName = 'field_' . $field->id; @endphp
                        <div class="bg-white rounded-2xl shadow-md p-6 border {{ $errors->has($inputName) ? 'border-red-400' : 'border-slate-200' }}">
                            <label for="{{ $inputName }}" class="block text-base font-bold text-slate-900">
                                {{ $field->label }}
                                @if ($field->is_required)
                                    <span style="color: {{ $accent }}">*</span>
                                @endif
                            </label>
                            @if ($field->description)
                                <p class="text-xs text-slate-500 mt-1">{{ $field->description }}</p>
                            @endif

                            <div class="mt-3">
                                @switch($field->type)
                                    @case('long_text')
                                        <textarea id="{{ $inputName }}" name="{{ $inputName }}" rows="4"
                                            @required($field->is_required) placeholder="Jawaban Anda"
                                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 focus:border-[#002F49] focus:outline-none">{{ old($inputName) }}</textarea>
                                        @break

                                    @case('email')
                                        <input id="{{ $inputName }}" type="email" name="{{ $inputName }}" value="{{ old($inputName) }}"
                                            @required($field->is_required) placeholder="nama@email.com"
                                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 focus:border-[#002F49] focus:outline-none">
                                        @break

                                    @case('number')
                                        <input id="{{ $inputName }}" type="number" step="any" name="{{ $inputName }}" value="{{ old($inputName) }}"
                                            @required($field->is_required) placeholder="Masukkan angka"
                                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 focus:border-[#002F49] focus:outline-none">
                                        @break

                                    @case('date')
                                        <input id="{{ $inputName }}" type="date" name="{{ $inputName }}" value="{{ old($inputName) }}"
                                            @required($field->is_required)
                                            class="w-full sm:w-64 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 focus:border-[#002F49] focus:outline-none">
                                        @break

                                    @case('radio')
                                        <div class="space-y-2.5">
                                            @foreach ($field->options ?? [] as $opt)
                                                <label class="flex items-center gap-3 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                                    <input type="radio" name="{{ $inputName }}" value="{{ $opt }}"
                                                        @checked(old($inputName) === $opt) @required($field->is_required)>
                                                    <span class="text-sm text-slate-800">{{ $opt }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @break

                                    @case('checkbox')
                                        @php $oldSelected = (array) old($inputName, []); @endphp
                                        <div class="space-y-2.5">
                                            @foreach ($field->options ?? [] as $opt)
                                                <label class="flex items-center gap-3 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                                    <input type="checkbox" name="{{ $inputName }}[]" value="{{ $opt }}"
                                                        @checked(in_array($opt, $oldSelected, true)) class="rounded">
                                                    <span class="text-sm text-slate-800">{{ $opt }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @break

                                    @case('select')
                                        <select id="{{ $inputName }}" name="{{ $inputName }}" @required($field->is_required)
                                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 bg-white focus:border-[#002F49] focus:outline-none">
                                            <option value="">-- Pilih jawaban --</option>
                                            @foreach ($field->options ?? [] as $opt)
                                                <option value="{{ $opt }}" @selected(old($inputName) === $opt)>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                        @break

                                    @case('file')
                                        <input id="{{ $inputName }}" type="file" name="{{ $inputName }}" @required($field->is_required)
                                            class="w-full text-sm text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#002F49] file:text-white hover:file:opacity-90">
                                        <p class="text-[11px] text-slate-400 mt-1.5">Ukuran maksimal 5 MB.</p>
                                        @break

                                    @default
                                        <input id="{{ $inputName }}" type="text" name="{{ $inputName }}" value="{{ old($inputName) }}"
                                            @required($field->is_required) placeholder="Jawaban Anda"
                                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 focus:border-[#002F49] focus:outline-none">
                                @endswitch
                            </div>

                            @error($inputName)
                                <p class="text-xs font-semibold text-red-600 mt-2">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="flex items-center justify-between pt-2">
                        <button type="submit"
                            class="px-7 py-3 rounded-xl text-white text-sm font-extrabold shadow-lg cursor-pointer hover:opacity-95 transition"
                            style="background: {{ $accent }}">
                            Kirim Jawaban
                        </button>
                        <button type="reset"
                            class="text-xs font-bold text-[#FEF9F1]/80 hover:text-[#FEF9F1] cursor-pointer">
                            Kosongkan Formulir
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </section>
</x-frontpage.layout>
