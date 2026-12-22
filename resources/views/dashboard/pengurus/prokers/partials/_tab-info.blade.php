        <div x-show="activeTab === 'info'" x-cloak class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
            <form action="{{ route('dashboard.pengurus.prokers.update', $proker) }}" method="POST" class="space-y-5"
                x-data="{ regOpen: @js((bool) old('is_registration_open', $proker->is_registration_open)) }">
                @csrf @method('PUT')

                <div>
                    <label class="block text-sm font-bold text-[#102332] mb-1.5">Deskripsi</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $proker->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Link Instagram</label>
                        <input type="text" name="link_instagram" value="{{ old('link_instagram', $proker->link_instagram) }}"
                            placeholder="https://instagram.com/..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#102332] mb-1.5">Contact Person (08xxx)</label>
                        <input type="text" name="link_contact_person" value="{{ old('link_contact_person', $proker->link_contact_person) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    </div>
                </div>

                <!-- Integrasi Pendaftaran (HIMATIF Forms atau Cadangan Eksternal) -->
                <div class="rounded-2xl border border-[#DDD4C0]/80 bg-[#FAF8F4] p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0B2538]">Pendaftaran Peserta &amp; Layanan Proker</h3>
                            <p class="text-xs text-[#5F6368]">Tombol daftar di halaman publik otomatis terintegrasi dengan HIMATIF Forms jika sudah ditautkan.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($activeRegistrationForm ?? null)
                                <span class="dash-badge dash-badge-success">Terintegrasi HIMATIF Forms</span>
                            @endif
                            @if (auth()->user()?->canManageFormsAndCertificates())
                                @if (! ($activeRegistrationForm ?? null))
                                    <a href="{{ route('dashboard.admin.forms.create', ['proker_id' => $proker->id]) }}"
                                        class="dash-btn-sm dash-btn-primary">
                                        + Buat Formulir
                                    </a>
                                @endif
                                <a href="{{ route('dashboard.admin.forms.index', ['proker_id' => $proker->id]) }}"
                                    class="dash-btn-sm dash-btn-secondary">
                                    Kelola Formulir
                                </a>
                                <a href="{{ route('dashboard.admin.certificates.index', ['proker_id' => $proker->id]) }}"
                                    class="dash-btn-sm dash-btn-secondary">
                                    E-Sertifikat
                                </a>
                            @endif
                        </div>
                    </div>

                    @if ($activeRegistrationForm ?? null)
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-bold">{{ $activeRegistrationForm->title }}</span>
                                <div class="flex flex-wrap items-center gap-2 font-mono text-emerald-700 mt-1">
                                    <span>/f/{{ $activeRegistrationForm->slug }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-sans font-bold text-[10.5px]">{{ $activeRegistrationForm->submissions_count }} pendaftar</span>
                                </div>
                            </div>
                            <a href="{{ route('frontpage.forms.show', $activeRegistrationForm->slug) }}" target="_blank"
                                class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-bold hover:bg-emerald-100 transition">
                                Lihat Form &rarr;
                            </a>
                        </div>
                        <input type="hidden" name="is_registration_open" value="{{ $proker->is_registration_open ? 1 : 0 }}">
                        <input type="hidden" name="link_registration" value="{{ $proker->link_registration }}">
                    @else
                        <input type="hidden" name="is_registration_open" :value="regOpen ? 1 : 0">
                        <button type="button" @click="regOpen = !regOpen"
                            class="w-full flex items-center justify-between gap-3 text-left rounded-xl border p-3 cursor-pointer transition"
                            :class="regOpen ? 'border-[#8C2518]/50 bg-[#F9ECEA]/50' : 'border-[#DDD4C0] bg-white'">
                            <div>
                                <span class="block text-xs font-bold text-[#102332]">Buka Pendaftaran (Link Eksternal)</span>
                                <span class="block text-[11px] text-[#5F6368]">Aktifkan hanya jika pendaftaran belum memakai HIMATIF Forms</span>
                            </div>
                            <span class="relative inline-flex h-5 w-9 items-center rounded-full shrink-0 transition-colors"
                                :class="regOpen ? 'bg-[#8C2518]' : 'bg-slate-300'">
                                <span class="inline-block h-3.5 w-3.5 rounded-full bg-white shadow transition-transform"
                                    :class="regOpen ? 'translate-x-4.5' : 'translate-x-1'"></span>
                            </span>
                        </button>

                        <div x-show="regOpen" x-cloak>
                            <label class="block text-xs font-bold text-[#102332] mb-1">Link Pendaftaran Eksternal</label>
                            <input type="text" name="link_registration" value="{{ old('link_registration', $proker->link_registration) }}"
                                placeholder="https://forms.gle/..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                        </div>
                    @endif
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">Simpan</button>
                    <a href="{{ route('dashboard.pengurus.prokers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">Kembali</a>
                </div>
            </form>
        </div>

        @php
            $bphMembers = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::BphProker);
            $sieMembers = $proker->prokerUsers->where('level', '!=', \App\Enums\ProkerMemberLevel::BphProker);
        @endphp

