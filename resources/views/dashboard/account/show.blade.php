@php
    $initials = collect(explode(' ', trim($profileUser->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'HI';
    $avatarUrl = $profileUser->avatarUrl();
    $completion = $profileUser->profileCompletionPercent();
    $requireCurrentPassword = filled($profileUser->password);
    $needsPasswordSetup = $profileUser->password_set_at === null;
@endphp

<x-dashboard.layout :title="$isSelf ? 'Akun Saya' : 'Profil Pengurus: ' . $profileUser->name" :header="$isSelf ? 'Akun Saya' : 'Profil Pengurus'">
    <div class="space-y-6 max-w-5xl">
        <x-dashboard.page-header
            :eyebrow="$isSelf ? 'Pengaturan Akun Pribadi' : 'Mode Lihat BPH Umum / PEMTEK'"
            :title="$isSelf ? 'Akun Saya' : $profileUser->name"
            :description="$isSelf
                ? 'Kelola avatar dashboard, kontak WA/sosmed, keamanan password, serta pantau rekam jejak kepengurusan Anda.'
                : 'Ringkasan riwayat kepengurusan, kepanitiaan, dan kontribusi jobdesk pengurus (hanya lihat).'">
            <x-slot:actions>
                @if ($isSelf)
                    <a href="{{ route('dashboard.guide.index') }}" class="dash-btn dash-btn-secondary">
                        Buka Panduan
                    </a>
                    <form action="{{ route('dashboard.account.reset-tour') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="dash-btn dash-btn-soft cursor-pointer">
                            Ulangi Tur
                        </button>
                    </form>
                @else
                    <a href="{{ url()->previous() }}" class="dash-btn dash-btn-secondary">
                        &larr; Kembali
                    </a>
                @endif
            </x-slot:actions>
        </x-dashboard.page-header>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Hero Kartu Identitas Resmi (Read-Only dari Admin) -->
        <div class="rounded-[28px] bg-[#0B2538] text-white p-6 sm:p-7 shadow-[0_18px_36px_-22px_rgba(11,37,56,0.55)]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="flex items-center gap-4">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Avatar {{ $profileUser->name }}"
                            class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-white/20 shrink-0 bg-white">
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#8C2518] text-white font-display font-extrabold text-xl sm:text-2xl flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                    @endif
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display text-xl sm:text-2xl font-extrabold leading-tight">{{ $profileUser->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $profileUser->is_active ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30' : 'bg-white/10 text-white/70' }}">
                                {{ $profileUser->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#C7D4DF]">
                            @if ($profileUser->nim)
                                <span class="inline-flex items-center gap-1.5 font-mono">
                                    <svg class="w-3.5 h-3.5 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                                    </svg>
                                    <span>{{ $profileUser->nim }}</span>
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>{{ $profileUser->campusEmail() ?? $profileUser->email }}</span>
                            </span>
                        </div>
                        @if ($activeAssignment)
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span class="px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-[#FAF5EB]">
                                    {{ $activeAssignment->position?->label() ?? 'Pengurus' }}
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[#8C2518] text-xs font-semibold text-white">
                                    {{ $activeAssignment->division?->name ?? 'HIMATIF' }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Progress Kelengkapan Akun -->
                <div class="rounded-2xl bg-white/10 border border-white/10 p-4 min-w-[200px] space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[#C7D4DF] font-semibold">Kelengkapan Akun</span>
                        <span class="font-display font-extrabold text-white">{{ $completion }}%</span>
                    </div>
                    <div class="h-2 rounded-full bg-white/15 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-400 transition-all" style="width: {{ $completion }}%"></div>
                    </div>
                    <div class="text-[11px] text-[#AEBBCB]">
                        @if ($profileUser->last_login_at)
                            Login terakhir {{ $profileUser->last_login_at->diffForHumans() }}
                        @else
                            Belum pernah login
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Ringkasan Kinerja Pribadi -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-2xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Jobdesk Selesai</div>
                <div class="font-display text-3xl font-extrabold text-emerald-700 mt-1">{{ $jobdeskDone }}</div>
                <div class="text-xs text-[#5F6368] mt-1">dari {{ $jobdeskTotal }} total tugas</div>
            </div>
            <div class="rounded-2xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Jobdesk Berjalan</div>
                <div class="font-display text-3xl font-extrabold text-[#0B2538] mt-1">{{ $jobdeskInProgress }}</div>
                <div class="text-xs {{ $jobdeskOverdue > 0 ? 'text-[#8C2518] font-semibold' : 'text-[#5F6368]' }} mt-1">
                    {{ $jobdeskOverdue }} melewati tenggat
                </div>
            </div>
            <div class="rounded-2xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Kepanitiaan</div>
                <div class="font-display text-3xl font-extrabold text-[#0B2538] mt-1">{{ $prokerAssignments->count() }}</div>
                <div class="text-xs text-[#5F6368] mt-1">proker ditetapkan</div>
            </div>
            <div class="rounded-2xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Konten Publikasi</div>
                <div class="font-display text-3xl font-extrabold text-[#8C2518] mt-1">{{ $ticketsActedCount }}</div>
                <div class="text-xs text-[#5F6368] mt-1">{{ $ticketsCreatedCount }} tiket dibuat</div>
            </div>
        </div>

        @if ($isSelf)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Form Profil Pribadi -->
                <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
                    <div>
                        <h3 class="font-display text-lg font-bold text-[#0B2538]">Profil Dashboard &amp; Kontak</h3>
                        <p class="text-xs text-[#5F6368] mt-1">
                            Avatar di sini <strong>khusus tampilan dashboard internal</strong> dan tidak mengubah foto/video resmi Anda di halaman publik website.
                        </p>
                    </div>

                    <form action="{{ route('dashboard.account.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 space-y-3">
                            <label class="block text-xs font-bold text-[#0B2538]">Avatar Dashboard (Opsional)</label>
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-[#5F6368] file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#0B2538] file:text-white hover:file:bg-[#17364F] cursor-pointer">
                            @if ($avatarUrl)
                                <label class="inline-flex items-center gap-2 text-xs text-[#8C2518] font-semibold cursor-pointer">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-[#DDD4C0] text-[#8C2518]">
                                    <span>Hapus avatar saat ini (gunakan inisial)</span>
                                </label>
                            @endif
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Nomor WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone', $profileUser->phone) }}"
                                placeholder="081234567890"
                                class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">Instagram (Username atau URL)</label>
                            <input type="text" name="instagram" value="{{ old('instagram', $profileUser->instagram) }}"
                                placeholder="https://instagram.com/username"
                                class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0B2538] mb-1">LinkedIn (Opsional)</label>
                            <input type="text" name="linkedin" value="{{ old('linkedin', $profileUser->linkedin) }}"
                                placeholder="https://linkedin.com/in/username"
                                class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                                Simpan Profil Pribadi
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Keamanan & Metode Login -->
                <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-5">
                    <div>
                        <h3 class="font-display text-lg font-bold text-[#0B2538]">Keamanan &amp; Akses Login</h3>
                        <p class="text-xs text-[#5F6368] mt-1">
                            Anda dapat masuk menggunakan <strong>Google (email kampus)</strong> atau <strong>NIM + Password</strong>.
                        </p>
                    </div>

                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-4 flex items-center justify-between gap-3">
                        <div class="space-y-0.5 min-w-0">
                            <div class="text-xs font-bold text-[#0B2538]">Login Google Kampus (UNEJ)</div>
                            <div class="text-xs text-[#5F6368] truncate">{{ $profileUser->campusEmail() ?? $profileUser->email }}</div>
                        </div>
                        <span class="dash-badge {{ $googleOauthConfigured ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                            {{ $googleOauthConfigured ? 'Siap Dipakai' : 'Menunggu Konfigurasi' }}
                        </span>
                    </div>

                    @if ($needsPasswordSetup)
                        <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-3 text-xs text-amber-900 space-y-2.5">
                            <p>Hanya pernah login dengan Google atau belum pernah mengatur password pribadi? Demi keamanan, kirim tautan pembuatan password ke email akun Anda.</p>
                            <form action="{{ route('dashboard.account.password-setup-link') }}" method="POST">
                                @csrf
                                <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer">
                                    Kirim Tautan Atur Password ke Email
                                </button>
                            </form>
                        </div>
                    @endif

                    <form action="{{ route('dashboard.account.password.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <x-dashboard.password-fields :require-current="$requireCurrentPassword" />

                        <div class="pt-1">
                            <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                                {{ $requireCurrentPassword ? 'Perbarui Password' : 'Simpan Password Pribadi' }}
                            </button>
                        </div>
                    </form>

                    <!-- Manajemen Sesi / Keluar dari Semua Perangkat Lain -->
                    <div class="pt-4 border-t border-[#F2ECE0] space-y-3">
                        <div>
                            <h4 class="font-display text-sm font-bold text-[#0B2538]">Manajemen Sesi Perangkat</h4>
                            <p class="text-xs text-[#5F6368] mt-0.5 leading-relaxed">
                                Jika Anda lupa keluar di perangkat lain atau mencurigai ada akses asing, keluarkan semua sesi perangkat lain dari sini.
                            </p>
                        </div>

                        <form action="{{ route('dashboard.account.logout-other-devices') }}" method="POST"
                            class="space-y-3"
                            data-confirm="Semua sesi login Anda di perangkat dan browser lain akan langsung dihentikan. Lanjutkan?"
                            data-confirm-title="Keluar dari Perangkat Lain"
                            data-confirm-ok="Ya, Keluarkan Semua"
                            data-confirm-variant="danger">
                            @csrf
                            @if ($requireCurrentPassword)
                                <div>
                                    <label for="session_password" class="block text-xs font-bold text-[#0B2538] mb-1">Konfirmasi Password Saat Ini</label>
                                    <input id="session_password" type="password" name="session_password" required
                                        placeholder="Masukkan password Anda saat ini"
                                        class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                                    @error('session_password')
                                        <p class="text-xs font-semibold text-[#8C2518] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                            <button type="submit" class="dash-btn dash-btn-danger cursor-pointer">
                                Keluar dari Semua Perangkat Lain
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <!-- Riwayat Organisasi & Kepanitiaan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <div class="dash-card rounded-2xl sm:rounded-3xl p-4 sm:p-6 space-y-2.5 sm:space-y-4">
                <h3 class="font-display text-base sm:text-lg font-bold text-[#0B2538]">Riwayat Kepengurusan</h3>
                @forelse ($periodAssignments as $item)
                    <div class="rounded-xl sm:rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3">
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-bold text-[#0B2538] leading-snug">{{ $item->division?->name ?? 'HIMATIF' }}</div>
                            <div class="text-[11px] sm:text-xs text-[#5F6368] mt-0.5">{{ $item->position?->label() ?? 'Pengurus' }}</div>
                        </div>
                        <span class="self-start sm:self-auto px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full text-[10px] sm:text-[11px] font-bold {{ $item->period?->is_active ? 'bg-[#0B2538] text-white' : 'bg-[#E6DEC8] text-[#102332]' }} shrink-0">
                            {{ $item->period?->name ?? '-' }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-[#5F6368] italic">Belum ada riwayat periode kepengurusan tercatat.</p>
                @endforelse
            </div>

            <div class="dash-card rounded-2xl sm:rounded-3xl p-4 sm:p-6 space-y-2.5 sm:space-y-4">
                <h3 class="font-display text-base sm:text-lg font-bold text-[#0B2538]">Riwayat Kepanitiaan Proker</h3>
                @forelse ($prokerAssignments as $pa)
                    <div class="rounded-xl sm:rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3">
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-bold text-[#0B2538] leading-snug">{{ $pa->proker?->name ?? 'Proker' }}</div>
                            <div class="text-[11px] sm:text-xs text-[#5F6368] mt-0.5">
                                {{ $pa->prokerDivision?->shortName() ?? $pa->prokerDivision?->name ?? 'Panitia' }}
                            </div>
                        </div>
                        <span class="self-start sm:self-auto dash-badge {{ $pa->level === \App\Enums\ProkerMemberLevel::BphProker ? 'dash-badge-danger' : ($pa->level === \App\Enums\ProkerMemberLevel::Co ? 'dash-badge-warning' : 'dash-badge-info') }} shrink-0">
                            {{ $pa->level?->label() ?? 'Anggota' }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-[#5F6368] italic">Belum terdaftar sebagai panitia proker.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-dashboard.layout>
