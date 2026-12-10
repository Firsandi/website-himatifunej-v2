@props([
    'requireCurrent' => false,
    'required' => true,
    'newLabel' => 'Password Baru',
    'confirmLabel' => 'Ulangi Password Baru',
    'grid' => false,
])

<div x-data="{
        pw: '',
        confirm: '',
        showCurrent: false,
        showNew: false,
        showConfirm: false,
        get hasMin() { return this.pw.length >= 8; },
        get hasUpper() { return /[A-Z]/.test(this.pw); },
        get hasLower() { return /[a-z]/.test(this.pw); },
        get hasNumber() { return /[0-9]/.test(this.pw); },
        get isMatch() { return this.confirm.length > 0 && this.pw === this.confirm; },
    }" class="space-y-3.5">

    @if ($requireCurrent)
        <div>
            <label class="block text-xs font-bold text-[#0B2538] mb-1">Password Saat Ini *</label>
            <div class="relative">
                <input :type="showCurrent ? 'text' : 'password'" name="current_password" required autocomplete="current-password"
                    placeholder="Masukkan password saat ini"
                    class="w-full rounded-xl border border-[#DDD4C0] bg-[#FAF8F4] focus:bg-white pl-3.5 pr-11 py-2.5 text-sm outline-none focus:border-[#0B2538] transition">
                <button type="button" @click="showCurrent = !showCurrent"
                    :aria-label="showCurrent ? 'Sembunyikan password' : 'Lihat password'"
                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-[#5F6368] hover:text-[#0B2538] cursor-pointer">
                    <svg x-show="!showCurrent" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    <div class="{{ $grid ? 'grid grid-cols-1 sm:grid-cols-2 gap-3.5' : 'space-y-3.5' }}">
        <div>
            <label class="block text-xs font-bold text-[#0B2538] mb-1">{{ $newLabel }} {{ $required ? '*' : '' }}</label>
            <div class="relative">
                <input :type="showNew ? 'text' : 'password'" name="password" x-model="pw"
                    @if ($required) required @endif minlength="8" autocomplete="new-password"
                    placeholder="Minimal 8 karakter kombinasi"
                    class="w-full rounded-xl border border-[#DDD4C0] bg-[#FAF8F4] focus:bg-white pl-3.5 pr-11 py-2.5 text-sm outline-none focus:border-[#0B2538] transition">
                <button type="button" @click="showNew = !showNew"
                    :aria-label="showNew ? 'Sembunyikan password' : 'Lihat password'"
                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-[#5F6368] hover:text-[#0B2538] cursor-pointer">
                    <svg x-show="!showNew" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-[#0B2538] mb-1">{{ $confirmLabel }} {{ $required ? '*' : '' }}</label>
            <div class="relative">
                <input :type="showConfirm ? 'text' : 'password'" name="password_confirmation" x-model="confirm"
                    @if ($required) required @endif minlength="8" autocomplete="new-password"
                    placeholder="Ketik ulang password baru"
                    class="w-full rounded-xl border border-[#DDD4C0] bg-[#FAF8F4] focus:bg-white pl-3.5 pr-11 py-2.5 text-sm outline-none focus:border-[#0B2538] transition">
                <button type="button" @click="showConfirm = !showConfirm"
                    :aria-label="showConfirm ? 'Sembunyikan password' : 'Lihat password'"
                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-[#5F6368] hover:text-[#0B2538] cursor-pointer">
                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Live Interactive Checklist Keamanan Password -->
    <div class="rounded-2xl bg-[#FAF8F4] border border-[#F2ECE0] p-3 grid grid-cols-2 sm:grid-cols-3 gap-2 text-[11.5px]">
        <div class="inline-flex items-center gap-1.5 font-semibold transition" :class="hasMin ? 'text-emerald-700' : 'text-[#5F6368]'">
            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 transition"
                :class="hasMin ? 'bg-emerald-600 text-white' : 'bg-[#DDD4C0] text-[#5F6368]'"
                x-text="hasMin ? '✓' : '•'"></span>
            <span>Min. 8 karakter</span>
        </div>
        <div class="inline-flex items-center gap-1.5 font-semibold transition" :class="hasUpper ? 'text-emerald-700' : 'text-[#5F6368]'">
            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 transition"
                :class="hasUpper ? 'bg-emerald-600 text-white' : 'bg-[#DDD4C0] text-[#5F6368]'"
                x-text="hasUpper ? '✓' : '•'"></span>
            <span>Huruf besar (A–Z)</span>
        </div>
        <div class="inline-flex items-center gap-1.5 font-semibold transition" :class="hasLower ? 'text-emerald-700' : 'text-[#5F6368]'">
            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 transition"
                :class="hasLower ? 'bg-emerald-600 text-white' : 'bg-[#DDD4C0] text-[#5F6368]'"
                x-text="hasLower ? '✓' : '•'"></span>
            <span>Huruf kecil (a–z)</span>
        </div>
        <div class="inline-flex items-center gap-1.5 font-semibold transition" :class="hasNumber ? 'text-emerald-700' : 'text-[#5F6368]'">
            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 transition"
                :class="hasNumber ? 'bg-emerald-600 text-white' : 'bg-[#DDD4C0] text-[#5F6368]'"
                x-text="hasNumber ? '✓' : '•'"></span>
            <span>Angka (0–9)</span>
        </div>
        <div class="inline-flex items-center gap-1.5 font-semibold transition sm:col-span-2" :class="isMatch ? 'text-emerald-700' : 'text-[#5F6368]'">
            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 transition"
                :class="isMatch ? 'bg-emerald-600 text-white' : 'bg-[#DDD4C0] text-[#5F6368]'"
                x-text="isMatch ? '✓' : '•'"></span>
            <span>Konfirmasi cocok</span>
        </div>
    </div>
</div>
