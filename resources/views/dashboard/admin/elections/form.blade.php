@php
    $isEdit = $election->exists;
    $action = $isEdit
        ? route('dashboard.admin.elections.update', $election)
        : route('dashboard.admin.elections.store');
@endphp

<x-dashboard.layout :title="$isEdit ? 'Edit Pemilu' : 'Buat Pemilu'" :header="$isEdit ? 'Edit Periode Pemilu' : 'Buat Periode Pemilu'">
    <div class="max-w-3xl bg-white rounded-2xl border border-[#DDD4C0]/70 p-6">
        <form method="POST" action="{{ $action }}" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Tahun Pemilu *</label>
                    <input type="number" name="year" value="{{ old('year', $election->year ?? date('Y')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0B2538] focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Tema Pemilu *</label>
                    <input type="text" name="theme" value="{{ old('theme', $election->theme) }}" required
                        placeholder="Demokrasi Digital HIMATIF"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0B2538] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Mulai Kampanye *</label>
                    <input type="datetime-local" name="campaign_start_at"
                        value="{{ old('campaign_start_at', $election->campaign_start_at?->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0B2538] focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Mulai Voting *</label>
                    <input type="datetime-local" name="voting_start_at"
                        value="{{ old('voting_start_at', $election->voting_start_at?->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0B2538] focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Akhir Voting *</label>
                    <input type="datetime-local" name="voting_end_at"
                        value="{{ old('voting_end_at', $election->voting_end_at?->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0B2538] focus:outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-[#F2ECE0]/60 border border-[#DDD4C0]/70 p-4 space-y-3">
                <div>
                    <h4 class="text-sm font-bold text-[#0B2538]">Jadwal Pengumuman Pemenang (Opsional)</h4>
                    <p class="text-xs text-[#5F6368]">
                        Jika dikosongkan, pengumuman pemenang otomatis tampil <strong>1 jam setelah voting berakhir</strong> dan bertahan selama <strong>7 hari</strong>.
                    </p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#102332] mb-1.5">Mulai Pengumuman Pemenang</label>
                        <input type="datetime-local" name="announcement_at"
                            value="{{ old('announcement_at', $election->announcement_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0B2538] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#102332] mb-1.5">Akhir Pengumuman Pemenang</label>
                        <input type="datetime-local" name="announcement_end_at"
                            value="{{ old('announcement_end_at', $election->announcement_end_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0B2538] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="space-y-2.5">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                        {{ old('is_active', $election->is_active) ? 'checked' : '' }}
                        class="rounded border-slate-300 text-[#8C2518] focus:ring-[#8C2518]">
                    <span class="text-sm font-medium text-[#102332]">Jadikan periode Pemilu aktif</span>
                </label>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="show_results_publicly" value="1"
                        {{ old('show_results_publicly', $election->show_results_publicly) ? 'checked' : '' }}
                        class="mt-0.5 rounded border-slate-300 text-[#8C2518] focus:ring-[#8C2518]">
                    <span class="text-sm text-[#102332]">
                        <strong class="font-medium">Tampilkan rincian angka/persentase suara saat pengumuman pemenang</strong>
                        <span class="block text-xs text-[#5F6368]">Jika tidak dicentang (rekomendasi), halaman publik hanya menampilkan foto &amp; nama pemenang tanpa merinci angka suara kandidat lain.</span>
                    </span>
                </label>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="auto_send_online_tokens" value="1"
                        {{ old('auto_send_online_tokens', $isEdit ? $election->auto_send_online_tokens : true) ? 'checked' : '' }}
                        class="mt-0.5 rounded border-slate-300 text-[#8C2518] focus:ring-[#8C2518]">
                    <span class="text-sm text-[#102332]">
                        <strong class="font-medium">Kirim otomatis token email ke pemilih Online (1 jam sebelum voting dibuka)</strong>
                        <span class="block text-xs text-[#5F6368]">Pemilih bertipe <strong>Offline (TPS)</strong> otomatis dilewati. Membutuhkan cron scheduler Laravel aktif di server.</span>
                    </span>
                </label>
            </div>

            <div class="rounded-xl bg-[#F2ECE0]/60 border border-[#DDD4C0]/70 p-4">
                <label class="block text-xs font-bold text-[#0B2538] mb-1">PIN Keamanan Keluar Mode Desktop Kiosk (4–12 digit)</label>
                <input type="text" name="kiosk_pin" value="{{ old('kiosk_pin', $election->kiosk_pin ?? '1234') }}"
                    placeholder="Contoh: 1234" pattern="[0-9]{4,12}"
                    class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-mono focus:border-[#0B2538] focus:outline-none">
                <p class="text-[11px] text-[#5F6368] mt-1">Digunakan panitia saat keluar dari tampilan fullscreen bilik suara offline agar pemilih tidak dapat mengakses dashboard.</p>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#740a13] text-white text-sm font-semibold transition cursor-pointer">
                    Simpan Pemilu
                </button>
                <a href="{{ route('dashboard.admin.elections.index') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 text-[#102332] text-sm font-semibold hover:bg-[#F2ECE0]/60">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
