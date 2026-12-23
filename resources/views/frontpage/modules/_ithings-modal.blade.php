@php
    $ithingsLogoRel = \App\Models\Proker::query()->where('slug', 'ithings')->value('logo');
    $ithingsModalLogo = ($ithingsLogoRel && \Illuminate\Support\Facades\Storage::disk('public')->exists($ithingsLogoRel))
        ? asset('storage/' . $ithingsLogoRel)
        : asset('img/logo.png');
@endphp

<div x-data="{
        open: false,
        title: 'Konfirmasi Tindakan',
        message: '',
        confirmText: 'Ya, Lanjutkan',
        cancelText: 'Batal',
        tone: 'danger',
        onConfirm: null,
        show(opts = {}) {
            this.title = opts.title || 'Konfirmasi Tindakan';
            this.message = opts.message || 'Apakah Anda yakin ingin melanjutkan?';
            this.confirmText = opts.confirmText || 'Ya, Lanjutkan';
            this.cancelText = opts.cancelText || 'Batal';
            this.tone = opts.tone || 'danger';
            this.onConfirm = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
            this.open = true;
        },
        proceed() {
            const cb = this.onConfirm;
            this.open = false;
            if (cb) cb();
        }
    }"
    @ithings-confirm.window="show($event.detail || {})"
    @keydown.escape.window="open = false"
    class="relative z-[10050]"
    role="dialog" aria-modal="true">

    <div x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-[#0B2538]/60 backdrop-blur-xs"></div>

    <div x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="w-full max-w-md rounded-3xl bg-white border border-[#DDD4C0] shadow-2xl overflow-hidden pointer-events-auto">
            <div class="p-6 space-y-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-[#FEF9F1] border border-[#DDD4C0] flex items-center justify-center shrink-0 p-1.5 overflow-hidden">
                        <img src="{{ $ithingsModalLogo }}" alt="iThings HIMATIF" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-bold text-[#0B2538]" x-text="title"></h3>
                        <p class="mt-1 text-sm text-[#5F6368] leading-relaxed" x-text="message"></p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-[#FAF8F4] border-t border-[#F2ECE0] flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false"
                    class="px-4 py-2 rounded-xl bg-white border border-[#DDD4C0] hover:bg-[#F2ECE0] text-[#102332] text-xs font-bold transition cursor-pointer"
                    x-text="cancelText"></button>
                <button type="button" @click="proceed()"
                    class="px-4 py-2 rounded-xl text-white text-xs font-bold transition cursor-pointer"
                    :class="tone === 'danger' ? 'bg-[#8C2518] hover:bg-[#721D13]' : 'bg-[#013049] hover:bg-[#02314A]'"
                    x-text="confirmText"></button>
            </div>
        </div>
    </div>
</div>

<script>
    window.ithingsConfirmSubmit = function (formEl, opts = {}) {
        window.dispatchEvent(new CustomEvent('ithings-confirm', {
            detail: {
                ...opts,
                onConfirm: () => formEl.submit(),
            },
        }));
    };

    window.ithingsConfirmAction = function (opts = {}, callback = null) {
        window.dispatchEvent(new CustomEvent('ithings-confirm', {
            detail: {
                ...opts,
                onConfirm: typeof callback === 'function' ? callback : null,
            },
        }));
    };
</script>
