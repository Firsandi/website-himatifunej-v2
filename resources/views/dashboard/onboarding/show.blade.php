<x-dashboard.layout title="Selamat Datang di Portal HIMATIF" header="Aktivasi Akun Pengurus">
    <div class="max-w-2xl mx-auto space-y-6">
        <!-- Banner Sambutan -->
        <div class="rounded-[28px] bg-[#0B2538] text-white p-6 sm:p-8 space-y-3 shadow-[0_18px_36px_-22px_rgba(11,37,56,0.55)]">
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#8C2518] text-[10.5px] font-bold uppercase tracking-wider">
                Langkah Awal Pengurus Baru
            </span>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold leading-tight">
                Selamat Datang, {{ $user->name }}!
            </h1>
            <p class="text-sm text-[#C7D4DF] leading-relaxed">
                Selesaikan aktivasi singkat ini (±1 menit) untuk memastikan data resmi Anda benar, mengatur password login NIM, dan melengkapi kontak internal.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('dashboard.onboarding.complete') }}" method="POST" class="space-y-5">
            @csrf

            <!-- Langkah 1: Konfirmasi Data Resmi -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">1</span>
                    <div>
                        <h2 class="font-display text-base font-bold text-[#0B2538]">Konfirmasi Data Resmi Anda</h2>
                        <p class="text-xs text-[#5F6368]">Data ini dikelola oleh Admin / PEMTEK. Hubungi PEMTEK jika ada kekeliruan.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5">
                        <div class="text-[#5F6368]">Nama Lengkap</div>
                        <div class="font-bold text-[#0B2538] mt-0.5 text-sm">{{ $user->name }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5">
                        <div class="text-[#5F6368]">NIM (Username Login)</div>
                        <div class="font-bold font-mono text-[#0B2538] mt-0.5 text-sm">{{ $user->nim ?: '-' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5">
                        <div class="text-[#5F6368]">Email Kampus (UNEJ)</div>
                        <div class="font-bold text-[#0B2538] mt-0.5 text-sm break-all">{{ $user->campusEmail() ?? $user->email }}</div>
                    </div>
                    @if ($user->personalEmail())
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5">
                            <div class="text-[#5F6368]">Email Pribadi / Kontak</div>
                            <div class="font-bold text-[#0B2538] mt-0.5 text-sm break-all">{{ $user->personalEmail() }}</div>
                        </div>
                    @endif
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3.5 {{ $user->personalEmail() ? 'sm:col-span-2' : '' }}">
                        <div class="text-[#5F6368]">Divisi &amp; Jabatan Aktif</div>
                        <div class="font-bold text-[#0B2538] mt-0.5 text-sm">
                            @if ($activeAssignment)
                                {{ $activeAssignment->position?->label() }} — {{ $activeAssignment->division?->name }}
                            @else
                                Pengurus HIMATIF
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Langkah 2: Set Password Pribadi untuk Login NIM -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-[#8C2518] text-white text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="font-display text-base font-bold text-[#0B2538]">Atur Password Pribadi</h2>
                        <p class="text-xs text-[#5F6368]">Agar selain login Google, Anda juga bisa masuk kapan saja pakai <strong>NIM + Password</strong> ini.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Password Baru *</label>
                        <input type="password" name="password" required minlength="6" autocomplete="new-password"
                            placeholder="Minimal 6 karakter"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Ulangi Password Baru *</label>
                        <input type="password" name="password_confirmation" required minlength="6" autocomplete="new-password"
                            placeholder="Ketik ulang password"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                    </div>
                </div>
            </div>

            <!-- Langkah 3: Kontak Internal (Opsional) -->
            <div class="dash-card rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                    <div>
                        <h2 class="font-display text-base font-bold text-[#0B2538]">Lengkapi Kontak Internal</h2>
                        <p class="text-xs text-[#5F6368]">Memudahkan koordinasi antar-divisi dan panitia proker.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Nomor WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                            placeholder="081234567890"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] mb-1">Instagram (Username / URL)</label>
                        <input type="text" name="instagram" value="{{ old('instagram', $user->instagram) }}"
                            placeholder="https://instagram.com/username"
                            class="w-full rounded-xl border border-[#DDD4C0] px-3.5 py-2.5 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <p class="text-xs text-[#5F6368]">
                    Setelah selesai, ringkasan info akun akan dikirimkan ke email kampus Anda.
                </p>
                <button type="submit" class="dash-btn dash-btn-primary cursor-pointer shrink-0">
                    Aktifkan Akun &amp; Masuk Dashboard &rarr;
                </button>
            </div>
        </form>
    </div>
</x-dashboard.layout>
