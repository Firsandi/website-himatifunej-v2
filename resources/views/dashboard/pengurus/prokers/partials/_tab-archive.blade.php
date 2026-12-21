        <!-- TAB 4: ARSIP & DOKUMEN PROKER (6 Slot Utama + Arsip Kebutuhan Fleksibel) -->
        <div x-show="activeTab === 'archive'" x-cloak class="space-y-6">
            <!-- 6 Slot Arsip Utama -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0B2538]">6 Arsip Utama Proker</h2>
                        <p class="text-xs text-[#5F6368] mt-0.5">Kelengkapan dokumen wajib (Google Docs / Sheets / Drive) agar mudah diakses &amp; jadi referensi periode berikutnya.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $coreDoneCount >= 6 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#FAF5EB] text-[#0B2538] border border-[#DDD4C0]' }} self-start sm:self-auto">
                        {{ $coreDoneCount }}/6 Terarsip
                    </span>
                </div>

                @if ($canManageCoreArchives ?? false)
                    <form action="{{ route('dashboard.pengurus.prokers.archives.core', $proker) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @foreach (\App\Models\ProkerArchive::CORE_SLOTS as $slotKey => $meta)
                                @php
                                    $item = $coreArchives->get($slotKey);
                                    $platform = $item?->platform();
                                @endphp
                                <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="text-xs font-bold text-[#0B2538]">{{ $meta['label'] }}</label>
                                        @if ($platform)
                                            @if ($platform['embed_url'])
                                                <button type="button"
                                                    @click="previewModal = {{ \Illuminate\Support\Js::from(['title' => $meta['label'], 'label' => $platform['label'], 'embed_url' => $platform['embed_url'], 'open_url' => $platform['url'], 'is_image' => false]) }}"
                                                    class="px-2 py-0.5 rounded-lg border text-[10.5px] font-bold cursor-pointer {{ $platform['badge_class'] }}">
                                                    {{ $platform['label'] }} (Pratinjau)
                                                </button>
                                            @else
                                                <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                                    class="px-2 py-0.5 rounded-lg border text-[10.5px] font-bold {{ $platform['badge_class'] }}">
                                                    {{ $platform['label'] }} &nearr;
                                                </a>
                                            @endif
                                        @endif
                                    </div>
                                    <input type="url" name="slots[{{ $slotKey }}]" value="{{ old('slots.' . $slotKey, $item?->url) }}"
                                        placeholder="{{ $meta['hint'] }} (https://...)"
                                        class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                                Simpan 6 Arsip Utama
                            </button>
                        </div>
                    </form>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach (\App\Models\ProkerArchive::CORE_SLOTS as $slotKey => $meta)
                            @php
                                $item = $coreArchives->get($slotKey);
                                $platform = $item?->platform();
                            @endphp
                            <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-[#0B2538]">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-[#5F6368]">{{ $item ? 'Tersedia' : 'Belum diarsipkan' }}</div>
                                </div>
                                @if ($platform)
                                    <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-xl border text-xs font-bold shrink-0 {{ $platform['badge_class'] }}">
                                        Buka &nearr;
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Arsip Kebutuhan Proker Fleksibel (Skrip MC, Rundown, Surat, ToR, MoU, dll.) -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0B2538]">Arsip Kebutuhan Proker Lainnya</h2>
                        <p class="text-xs text-[#5F6368] mt-0.5">Simpan seluruh tautan kebutuhan proker: Skrip MC, Rundown, Surat Peminjaman, ToR, MoU, Desain, dll.</p>
                    </div>
                    @if ($canManageAnyArchive ?? false)
                        <button type="button" @click="showAddArchive = !showAddArchive"
                            class="dash-btn-sm dash-btn-primary cursor-pointer self-start sm:self-auto">
                            <span x-text="showAddArchive ? 'Tutup Form' : '+ Tambah Dokumen'"></span>
                        </button>
                    @endif
                </div>

                @if ($canManageAnyArchive ?? false)
                    <form x-show="showAddArchive" x-cloak action="{{ route('dashboard.pengurus.prokers.archives.store', $proker) }}" method="POST"
                        class="grid grid-cols-1 sm:grid-cols-12 gap-3 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] p-4">
                        @csrf
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Judul Dokumen *</label>
                            <input type="text" name="title" required placeholder="Mis. Skrip MC & Rundown Hari-H"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Kategori / Divisi *</label>
                            <select name="category" required class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\ProkerArchive::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Tautan Dokumen (Docs/Drive/Canva) *</label>
                            <input type="url" name="url" required placeholder="https://docs.google.com/..."
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-9">
                            <input type="text" name="note" placeholder="Catatan singkat (opsional)"
                                class="w-full rounded-xl border border-[#DDD4C0] bg-white px-3 py-2 text-xs">
                        </div>
                        <div class="sm:col-span-3 flex justify-end">
                            <button type="submit" class="w-full dash-btn-sm dash-btn-primary cursor-pointer">Simpan Arsip</button>
                        </div>
                    </form>
                @endif

                <div class="space-y-2.5">
                    @forelse ($customArchives as $arc)
                        @php $arcPlatform = $arc->platform(); @endphp
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full bg-[#0B2538]/10 text-[#0B2538] text-[10.5px] font-bold">{{ $arc->category }}</span>
                                    <span class="font-bold text-sm text-[#0B2538]">{{ $arc->title }}</span>
                                </div>
                                @if ($arc->note)
                                    <p class="text-xs text-[#5F6368]">{{ $arc->note }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($arcPlatform && $arcPlatform['embed_url'])
                                    <button type="button"
                                        @click="previewModal = {{ \Illuminate\Support\Js::from(['title' => $arc->title, 'label' => $arcPlatform['label'], 'embed_url' => $arcPlatform['embed_url'], 'open_url' => $arcPlatform['url'], 'is_image' => false]) }}"
                                        class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer {{ $arcPlatform['badge_class'] }}">
                                        {{ $arcPlatform['label'] }} (Pratinjau)
                                    </button>
                                @elseif ($arcPlatform)
                                    <a href="{{ $arcPlatform['url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="px-3 py-1.5 rounded-xl border text-xs font-bold {{ $arcPlatform['badge_class'] }}">
                                        {{ $arcPlatform['label'] }} &nearr;
                                    </a>
                                @endif
                                @if (($canManageCoreArchives ?? false) || (int) $arc->created_by === (int) auth()->id())
                                    <form action="{{ route('dashboard.pengurus.prokers.archives.destroy', [$proker, $arc]) }}" method="POST"
                                        data-confirm="Hapus dokumen arsip ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-white border border-[#DDD4C0] hover:border-[#8C2518] text-xs font-bold text-[#8C2518] cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#5F6368] italic py-4 text-center">Belum ada arsip kebutuhan proker tambahan.</p>
                    @endforelse
                </div>
            </div>
        </div>

