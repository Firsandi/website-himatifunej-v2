        <!-- Tab 2: Kepanitiaan & BPH Proker -->
        @php
            $bphMembers = $proker->prokerUsers->where('level', \App\Enums\ProkerMemberLevel::BphProker);
            $sieMembers = $proker->prokerUsers->where('level', '!=', \App\Enums\ProkerMemberLevel::BphProker);
        @endphp
        <div x-show="activeTab === 'committee'" x-cloak class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-[#0B2538] mb-1">Kepanitiaan Proker</h2>
                <p class="text-xs text-[#5F6368]">
                    BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) ditetapkan oleh BPH Umum dan memiliki akses penuh untuk mengatur kepanitiaan SIE (Acara, Perlengkapan, Humas, PDD, CO &amp; Anggota).
                    @if (! empty($latestCohorts))
                        Panitia otomatis disaring dari pengurus aktif non-BPH Umum Angkatan {{ implode(' & ', $latestCohorts) }}.
                    @endif
                </p>
            </div>

            <!-- BPH Proker (Ditetapkan BPH Umum) -->
            <div class="rounded-xl bg-[#FAF5EB] border border-[#DDD4C0]/70 p-4 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B2538]">BPH Proker (Ditetapkan BPH Umum)</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @forelse ($bphMembers as $bph)
                        <div class="rounded-xl bg-white border border-[#F2ECE0] px-3 py-2 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-[#8C2518]">{{ $bph->prokerDivision?->name }}</span>
                            <span class="font-bold text-[#102332]">{{ $bph->name }}</span>
                            <span class="block text-[#5F6368]">{{ $bph->nim }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-[#5F6368] italic sm:col-span-3">BPH Proker belum ditetapkan oleh BPH Umum.</p>
                    @endforelse
                </div>
            </div>

            @if (($canAssignCommittee ?? false) && $proker->quotas->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach ($proker->quotas->filter(fn ($q) => $q->quota > 0 || ($proker->allows_external_committee && $q->external_quota > 0)) as $q)
                        @php
                            $intUsed = $sieMembers->where('proker_division_id', $q->proker_division_id)->filter(fn ($m) => $m->assigned_by !== 'external')->count();
                            $extUsed = $sieMembers->where('proker_division_id', $q->proker_division_id)->where('assigned_by', 'external')->count();
                        @endphp
                        <div class="rounded-xl border border-[#F2ECE0] bg-[#FAF8F4] px-3 py-2 text-xs">
                            <span class="block font-bold text-[#0B2538] truncate">{{ $q->prokerDivision?->name }}</span>
                            <span class="block text-[#5F6368] mt-0.5">Internal: <strong>{{ $intUsed }}/{{ $q->quota }}</strong></span>
                            @if ($proker->allows_external_committee && $q->external_quota > 0)
                                <span class="block text-[#8C2518]">Eksternal: <strong>{{ $extUsed }}/{{ $q->external_quota }}</strong></span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Form Tambah Panitia SIE oleh BPH Proker (Hanya untuk mode Penunjukan Langsung) -->
            @if ($canAssignCommittee ?? false)
                @if (! $proker->is_self_plotting_open)
                    <form action="{{ route('dashboard.pengurus.prokers.committee.store', $proker) }}" method="POST"
                        class="grid grid-cols-1 sm:grid-cols-12 gap-3 bg-[#FAF5EB] p-4 rounded-xl">
                        @csrf
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Pilih Pengurus (Penunjukan Langsung)</label>
                            <select name="user_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Pilih Pengurus...</option>
                                @foreach ($eligibleUsers ?? [] as $u)
                                    <option value="{{ $u->id }}">
                                        {{ $u->name }}{{ $u->resolvedYearEntry() ? ' (' . $u->resolvedYearEntry() . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi SIE</label>
                            <select name="proker_division_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach ($memberDivisions ?? [] as $sie)
                                    <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Jabatan</label>
                            <select name="level" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="co">CO Divisi</option>
                                <option value="anggota" selected>Anggota</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 flex items-end">
                            <button type="submit" class="w-full px-4 py-2 rounded-xl bg-[#0B2538] text-white text-sm font-bold cursor-pointer">+ Tetapkan</button>
                        </div>
                    </form>
                @else
                    <div class="rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/70 px-4 py-3 text-xs text-[#5F6368]">
                        Proker ini menggunakan mode <strong class="text-[#0B2538]">Plotting Terbuka</strong>. Pengurus mendaftar mandiri lewat menu <strong>Plotting Proker</strong>; BPH Proker cukup meng-ACC, menentukan CO Divisi, atau memindahkan SIE pada daftar pendaftar di bawah.
                    </div>
                @endif

                @if (session('external_credentials'))
                    @php
                        $extCred = session('external_credentials');
                    @endphp
                    <div x-data="{
                        copied: false,
                        copyInvite() {
                            const lines = [
                                'Halo ' + @js($extCred['name']) + ', selamat bergabung sebagai Panitia Eksternal ' + @js($extCred['proker_name']) + ' (' + @js($extCred['division_name']) + ').',
                                '',
                                'Silakan akses Portal Panitia HIMATIF melalui:',
                                @js($extCred['login_url']),
                                '',
                                @js($extCred['is_unej_email'])
                                    ? 'Login langsung dengan tombol Masuk dengan Google menggunakan Email Kampus UNEJ: ' + @js($extCred['email'])
                                    : 'Login menggunakan email: ' + @js($extCred['email']) + (@js($extCred['plain_password']) ? ' | Password sementara: ' + @js($extCred['plain_password']) : ''),
                            ];
                            navigator.clipboard.writeText(lines.join('\n')).then(() => {
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2500);
                            });
                        }
                    }" class="rounded-2xl border border-[#6EE7B7] bg-white p-5 space-y-4 shadow-[0_1px_2px_rgba(16,35,50,0.04)]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="dash-badge dash-badge-success">Panitia Eksternal Terdaftar</span>
                            <span class="text-xs text-[#5F6368]">{{ $extCred['proker_name'] }} — {{ $extCred['division_name'] }}</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="font-display text-lg font-bold text-[#0B2538]">{{ $extCred['name'] }}</h4>
                            <p class="text-xs text-[#5F6368]">NIM: <span class="font-mono font-semibold text-[#102332]">{{ $extCred['nim'] }}</span></p>
                        </div>
                        <div class="rounded-xl border border-[#DDD4C0] bg-[#FAF5EB] p-3.5 space-y-1.5">
                            <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#5F6368]">
                                {{ $extCred['is_unej_email'] ? 'Akun Google OAuth Kampus (Otomatis)' : 'Akun Login Eksternal (Email & Password)' }}
                            </p>
                            <p class="font-mono text-sm font-bold text-[#0B2538]">{{ $extCred['email'] }}</p>
                            @if ($extCred['is_unej_email'])
                                <p class="text-xs text-[#5F6368]">
                                    Panitia tidak perlu password. Minta yang bersangkutan langsung klik tombol Masuk dengan Google menggunakan Email Kampus UNEJ di atas.
                                </p>
                            @elseif ($extCred['plain_password'])
                                <p class="text-xs text-[#5F6368]">
                                    Password sementara (tampil sekali): <span class="font-mono font-bold text-[#8C2518]">{{ $extCred['plain_password'] }}</span>
                                </p>
                            @else
                                <p class="text-xs text-[#5F6368]">
                                    Akun eksternal lama telah diaktifkan kembali dengan password sebelumnya.
                                </p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="copyInvite()" class="dash-btn-sm dash-btn-primary">
                                <span x-text="copied ? 'Tersalin ke Clipboard' : 'Salin Undangan ke WhatsApp'"></span>
                            </button>
                        </div>
                    </div>
                @endif

                @if (session('bulk_external_summary'))
                    @php
                        $bulkExt = session('bulk_external_summary');
                    @endphp
                    <div class="rounded-2xl border border-[#6EE7B7] bg-white p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="dash-badge dash-badge-success">Impor Massal Selesai</span>
                            <span class="text-xs text-[#5F6368]">{{ $bulkExt['proker_name'] }} — {{ $bulkExt['division_name'] }}</span>
                        </div>
                        <p class="text-xs text-[#102332]">
                            Berhasil menambahkan <strong>{{ $bulkExt['added'] }}</strong> panitia eksternal (dilewati: {{ $bulkExt['skipped'] }}).
                            Semua akun UNEJ langsung dapat login menggunakan tombol <strong>Masuk dengan Google</strong>.
                        </p>
                        @if (! empty($bulkExt['emails']))
                            <p class="font-mono text-[11px] text-[#5F6368] break-all">{{ implode(', ', $bulkExt['emails']) }}</p>
                        @endif
                    </div>
                @endif

                <!-- Form Tambah Panitia Eksternal / Non-Pengurus (Hanya jika diaktifkan BPH Umum di Plotting) -->
                @if ($proker->allows_external_committee)
                    <div x-data="{ openExternal: false, openBulkExternal: false, bulkSource: 'text' }" class="rounded-xl border border-dashed border-[#DDD4C0] bg-[#FAF8F4] p-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-[#5F6368]">Tambahkan panitia eksternal / volunteer non-pengurus (terhubung otomatis ke Google OAuth UNEJ)</span>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="openBulkExternal = !openBulkExternal; if (openBulkExternal) openExternal = false"
                                    class="px-3 py-1.5 rounded-lg bg-[#0B2538] hover:bg-[#13344D] text-white text-xs font-bold cursor-pointer transition">
                                    <span x-text="openBulkExternal ? 'Tutup Impor Massal' : 'Impor Massal (CSV / Form)'"></span>
                                </button>
                                <button type="button" @click="openExternal = !openExternal; if (openExternal) openBulkExternal = false"
                                    class="px-3 py-1.5 rounded-lg bg-white border border-[#DDD4C0] hover:border-[#8C2518] text-[#102332] text-xs font-bold cursor-pointer transition">
                                    <span x-text="openExternal ? 'Tutup Form' : '+ Tambah Satu'"></span>
                                </button>
                            </div>
                        </div>
                        <form x-show="openExternal" x-cloak action="{{ route('dashboard.pengurus.prokers.committee.store', $proker) }}" method="POST"
                            class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-3 border-t border-[#F2ECE0]">
                            @csrf
                            <input type="hidden" name="is_external" value="1">
                            <div class="sm:col-span-3">
                                <select name="proker_division_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    @foreach ($memberDivisions ?? [] as $sie)
                                        <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" name="name" placeholder="Nama lengkap..." required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="text" name="nim" placeholder="NIM..." required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="email" name="email" placeholder="Email (opsional)"
                                    title="Kosongkan jika memakai email kampus NIM@mail.unej.ac.id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="w-full px-3 py-2 rounded-xl bg-[#8C2518] text-white text-xs font-bold cursor-pointer">Simpan</button>
                            </div>
                        </form>

                        <form x-show="openBulkExternal" x-cloak action="{{ route('dashboard.pengurus.prokers.committee.bulk-external', $proker) }}" method="POST" enctype="multipart/form-data"
                            class="space-y-3 pt-3 border-t border-[#F2ECE0]">
                            @csrf
                            <input type="hidden" name="source" :value="bulkSource">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="bulkSource = 'text'"
                                    :class="bulkSource === 'text' ? 'bg-[#0B2538] text-white' : 'bg-white text-[#102332] border border-[#DDD4C0]'"
                                    class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer">Tempel Teks</button>
                                <button type="button" @click="bulkSource = 'csv'"
                                    :class="bulkSource === 'csv' ? 'bg-[#0B2538] text-white' : 'bg-white text-[#102332] border border-[#DDD4C0]'"
                                    class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer">Upload CSV</button>
                                @if ($proker->forms->isNotEmpty())
                                    <button type="button" @click="bulkSource = 'form'"
                                        :class="bulkSource === 'form' ? 'bg-[#0B2538] text-white' : 'bg-white text-[#102332] border border-[#DDD4C0]'"
                                        class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer">Tarik dari Form Oprek ({{ $proker->forms->count() }})</button>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Divisi SIE Tujuan</label>
                                    <select name="proker_division_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                        @foreach ($memberDivisions ?? [] as $sie)
                                            <option value="{{ $sie->id }}">{{ $sie->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-8" x-show="bulkSource === 'text'">
                                    <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Daftar Panitia (1 baris = Nama, NIM, Email opsional)</label>
                                    <textarea name="bulk_rows" rows="4" placeholder="Nadia Putri, 242410102099&#10;Raka Pratama, 242410102088, raka@gmail.com"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-mono"></textarea>
                                </div>
                                <div class="sm:col-span-8" x-show="bulkSource === 'csv'" x-cloak>
                                    <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">File CSV (Kolom: Nama, NIM, Email opsional)</label>
                                    <input type="file" name="csv_file" accept=".csv,.txt"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                </div>
                                @if ($proker->forms->isNotEmpty())
                                    <div class="sm:col-span-8" x-show="bulkSource === 'form'" x-cloak>
                                        <label class="block text-[11px] font-bold uppercase text-[#5F6368] mb-1">Pilih Form Oprek Terkait</label>
                                        <select name="custom_form_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                            @foreach ($proker->forms as $pf)
                                                <option value="{{ $pf->id }}">{{ $pf->title }} ({{ $pf->submissions_count }} pendaftar)</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <div class="text-right">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#8C2518] text-white text-xs font-bold cursor-pointer">
                                    Impor Panitia Eksternal
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/70 px-4 py-2.5 text-xs text-[#5F6368]">
                        Proker ini diset <strong class="text-[#0B2538]">Khusus Internal</strong>. Jika suatu saat membutuhkan panitia eksternal, minta BPH Umum mengaktifkan opsi Buka Panitia Eksternal di Panel Plotting.
                    </div>
                @endif
            @endif

            <!-- Daftar Panitia SIE & Pendaftar -->
            <div class="space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Panitia SIE &amp; Pendaftar</p>
                @forelse ($sieMembers as $member)
                    @if ($canAssignCommittee ?? false)
                        <div class="rounded-xl bg-[#F2ECE0]/60 border border-[#F2ECE0] p-3 text-sm space-y-2">
                            <form action="{{ route('dashboard.pengurus.prokers.committee.update', [$proker, $member]) }}" method="POST"
                                class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                                @csrf
                                @method('PATCH')
                                <div class="md:col-span-4">
                                    <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-[#5F6368] mt-0.5">
                                        <span class="font-mono">{{ $member->nim }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-[#DDD4C0] text-[10px] font-semibold">{{ $member->assigned_by === 'external' ? 'Panitia Eksternal' : ($member->assigned_by === 'self' ? 'Pilih Sendiri' : 'Ditunjuk BPH Proker') }}</span>
                                    </div>
                                </div>
                                <div class="md:col-span-3">
                                    <select name="proker_division_id" class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                        @foreach ($memberDivisions ?? [] as $sie)
                                            <option value="{{ $sie->id }}" @selected($member->proker_division_id === $sie->id)>{{ $sie->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="level" class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                        <option value="co" @selected($member->level === \App\Enums\ProkerMemberLevel::Co)>CO Divisi</option>
                                        <option value="anggota" @selected($member->level !== \App\Enums\ProkerMemberLevel::Co)>Anggota</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <select name="status" class="w-full rounded-lg border border-[#DDD4C0] bg-white px-2 py-1.5 text-xs">
                                        @foreach (\App\Enums\ProkerAssignmentStatus::cases() as $st)
                                            <option value="{{ $st->value }}" @selected($member->status === $st)>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-1 flex items-center justify-end gap-2">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#0B2538] text-white text-xs font-bold cursor-pointer">Simpan</button>
                                </div>
                            </form>
                            <div class="text-right">
                                <form action="{{ route('dashboard.pengurus.prokers.committee.destroy', [$proker, $member]) }}" method="POST" class="inline"
                                    data-confirm="Hapus anggota panitia ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-red-600 hover:underline cursor-pointer">Hapus dari Panitia</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-[#F2ECE0]/60 border border-[#F2ECE0] text-sm">
                            <div>
                                <span class="font-bold text-[#102332]">{{ $member->name }}</span>
                                <span class="text-[#5F6368]">({{ $member->nim }})</span>
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-[#0B2538]">
                                    {{ $member->prokerDivision?->name }}
                                </span>
                                @if ($member->level)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-[#E6DEC8] text-[#102332]">
                                        {{ $member->level->label() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-[#5F6368] italic">Belum ada anggota panitia SIE.</p>
                @endforelse
            </div>
        </div>

