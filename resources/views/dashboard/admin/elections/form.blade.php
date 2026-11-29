@php
    $isEdit = $election->exists;
    $action = $isEdit
        ? route('dashboard.admin.elections.update', $election)
        : route('dashboard.admin.elections.store');
@endphp

<x-dashboard.layout :title="$isEdit ? 'Edit Pemilu' : 'Buat Pemilu'" :header="$isEdit ? 'Edit Periode Pemilu' : 'Buat Periode Pemilu'">
    <div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6">
        <form method="POST" action="{{ $action }}" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun Pemilu *</label>
                    <input type="number" name="year" value="{{ old('year', $election->year ?? date('Y')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#002F49] focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tema Pemilu *</label>
                    <input type="text" name="theme" value="{{ old('theme', $election->theme) }}" required
                        placeholder="Demokrasi Digital HIMATIF"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#002F49] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Mulai Kampanye *</label>
                    <input type="datetime-local" name="campaign_start_at"
                        value="{{ old('campaign_start_at', $election->campaign_start_at?->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#002F49] focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Mulai Voting *</label>
                    <input type="datetime-local" name="voting_start_at"
                        value="{{ old('voting_start_at', $election->voting_start_at?->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#002F49] focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Akhir Voting *</label>
                    <input type="datetime-local" name="voting_end_at"
                        value="{{ old('voting_end_at', $election->voting_end_at?->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#002F49] focus:outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                <div>
                    <h4 class="text-sm font-bold text-[#002F49]">Jadwal Pengumuman Pemenang (Opsional)</h4>
                    <p class="text-xs text-slate-500">
                        Jika dikosongkan, pengumuman pemenang otomatis tampil <strong>1 jam setelah voting berakhir</strong> dan bertahan selama <strong>7 hari</strong>.
                    </p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mulai Pengumuman Pemenang</label>
                        <input type="datetime-local" name="announcement_at"
                            value="{{ old('announcement_at', $election->announcement_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#002F49] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Akhir Pengumuman Pemenang</label>
                        <input type="datetime-local" name="announcement_end_at"
                            value="{{ old('announcement_end_at', $election->announcement_end_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#002F49] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="space-y-2.5">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                        {{ old('is_active', $election->is_active) ? 'checked' : '' }}
                        class="rounded border-slate-300 text-[#910E19] focus:ring-[#910E19]">
                    <span class="text-sm font-medium text-slate-700">Jadikan periode Pemilu aktif</span>
                </label>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="show_results_publicly" value="1"
                        {{ old('show_results_publicly', $election->show_results_publicly) ? 'checked' : '' }}
                        class="mt-0.5 rounded border-slate-300 text-[#910E19] focus:ring-[#910E19]">
                    <span class="text-sm text-slate-700">
                        <strong class="font-medium">Tampilkan rincian angka/persentase suara saat pengumuman pemenang</strong>
                        <span class="block text-xs text-slate-500">Jika tidak dicentang (rekomendasi), halaman publik hanya menampilkan foto &amp; nama pemenang tanpa merinci angka suara paslon lain.</span>
                    </span>
                </label>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold transition cursor-pointer">
                    Simpan Pemilu
                </button>
                <a href="{{ route('dashboard.admin.elections.index') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
