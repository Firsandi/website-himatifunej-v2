<x-dashboard.layout title="Transfer Pengurus" header="Transfer Pengurus Antar Periode">
    <x-dashboard.page-header
        eyebrow="Keanggotaan"
        title="Transfer Pengurus Antar Periode"
        description="Pindahkan pengurus yang melanjutkan kepengurusan ke periode baru secara massal. Pengurus yang tidak dicentang (tidak lanjut) atau melewati batas 3 periode akan otomatis dinonaktifkan.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.users.index') }}" class="dash-btn dash-btn-soft">
                &larr; Kembali ke Keanggotaan
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-[#F9ECEA] border border-[#8C2518]/25 px-4 py-3 text-sm text-[#8C2518] font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Pilih Periode Asal & Tujuan -->
    <div class="dash-card p-5 mb-6">
        <form action="{{ route('dashboard.admin.users.transfer') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <label class="block text-xs font-bold uppercase tracking-wider text-[#5F6368] mb-1.5">Periode Asal</label>
                <select name="source_period_id" class="w-full dash-select">
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected($sourcePeriod?->id === $period->id)>
                            {{ $period->name }} {{ $period->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-5">
                <label class="block text-xs font-bold uppercase tracking-wider text-[#5F6368] mb-1.5">Periode Tujuan</label>
                <select name="target_period_id" class="w-full dash-select">
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected($targetPeriod?->id === $period->id)>
                            {{ $period->name }} {{ $period->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full dash-btn dash-btn-secondary justify-center">Tampilkan</button>
            </div>
        </form>
    </div>

    @if (! $sourcePeriod || ! $targetPeriod || $sourcePeriod->id === $targetPeriod->id)
        <div class="dash-card p-8 text-center text-sm text-[#5F6368]">
            Pilih <strong>Periode Asal</strong> dan <strong>Periode Tujuan</strong> yang berbeda untuk memulai transfer pengurus.
        </div>
    @else
        @php
            $eligibleIds = $sourceAssignments->where('eligible', true)->pluck('user.id')->values()->all();
        @endphp

        <form action="{{ route('dashboard.admin.users.transfer.store') }}" method="POST"
            data-confirm="Transfer pengurus yang dicentang ke {{ $targetPeriod->name }}? Pengurus dari {{ $sourcePeriod->name }} yang tidak dicentang (dan belum terdaftar di {{ $targetPeriod->slug }}) akan otomatis dinonaktifkan."
            data-confirm-title="Konfirmasi Transfer Pengurus"
            data-confirm-ok="Ya, Proses Transfer"
            data-confirm-variant="primary"
            x-data="{
                search: '',
                eligibleIds: @js($eligibleIds),
                selectedIds: @js($eligibleIds),
                selectAll() {
                    this.selectedIds = [...this.eligibleIds];
                },
                clearAll() {
                    this.selectedIds = [];
                },
                isSelected(id) {
                    return this.selectedIds.includes(Number(id));
                },
                toggle(id) {
                    const num = Number(id);
                    if (this.selectedIds.includes(num)) {
                        this.selectedIds = this.selectedIds.filter(i => i !== num);
                    } else {
                        this.selectedIds.push(num);
                    }
                }
            }"
            class="space-y-4">
            @csrf
            <input type="hidden" name="source_period_id" value="{{ $sourcePeriod->id }}">
            <input type="hidden" name="target_period_id" value="{{ $targetPeriod->id }}">

            <div class="dash-card p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" x-model="search" placeholder="Cari nama atau NIM..."
                        class="dash-input py-1.5 text-xs w-56">
                    <button type="button" @click="selectAll()" class="dash-btn-sm dash-btn-soft cursor-pointer">
                        Pilih Semua Layak ({{ count($eligibleIds) }})
                    </button>
                    <button type="button" @click="clearAll()" class="dash-btn-sm dash-btn-soft cursor-pointer">
                        Batal Pilih Semua
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-xs font-semibold text-[#5F6368]">
                        Lanjut: <strong class="text-emerald-700" x-text="selectedIds.length"></strong>
                        &middot;
                        Tidak Lanjut (Nonaktif): <strong class="text-[#8C2518]" x-text="eligibleIds.length - selectedIds.length"></strong>
                    </span>
                    <button type="submit"
                        class="dash-btn dash-btn-primary cursor-pointer">
                        Proses Transfer ke {{ $targetPeriod->slug }} &rarr;
                    </button>
                </div>
            </div>

            <div class="dash-table-wrap">
                <div class="overflow-x-auto">
                    <table class="dash-table">
                        <thead class="dash-thead">
                            <tr>
                                <th class="dash-th w-10">Pilih</th>
                                <th class="dash-th">Pengurus</th>
                                <th class="dash-th">Angkatan</th>
                                <th class="dash-th">Divisi di {{ $targetPeriod->slug }}</th>
                                <th class="dash-th">Jabatan di {{ $targetPeriod->slug }}</th>
                                <th class="dash-th">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F2ECE0]">
                            @forelse ($sourceAssignments as $row)
                                @php
                                    $u = $row['user'];
                                    $a = $row['assignment'];
                                    $searchable = strtolower($u->name . ' ' . ($u->nim ?? ''));
                                @endphp
                                <tr class="dash-tr {{ ! $row['eligible'] ? 'opacity-60 bg-slate-50/70' : '' }}"
                                    x-show="!search || '{{ addslashes($searchable) }}'.includes(search.toLowerCase())">
                                    <td class="dash-td">
                                        @if ($row['eligible'])
                                            <input type="checkbox" name="user_ids[]" value="{{ $u->id }}"
                                                :checked="isSelected({{ $u->id }})"
                                                @change="toggle({{ $u->id }})"
                                                class="rounded border-slate-300 text-[#8C2518] cursor-pointer">
                                        @else
                                            <input type="checkbox" disabled class="rounded border-slate-200 bg-slate-100 cursor-not-allowed">
                                        @endif
                                    </td>
                                    <td class="dash-td">
                                        <div class="font-bold text-[#0B2538]">{{ $u->name }}</div>
                                        <div class="text-xs font-mono text-[#5F6368]">{{ $u->nim ?? '-' }}</div>
                                    </td>
                                    <td class="dash-td text-xs font-semibold text-[#102332]">
                                        {{ $u->resolvedYearEntry() ?? '-' }}
                                    </td>
                                    <td class="dash-td">
                                        <select name="divisions[{{ $u->id }}]" @disabled(! $row['eligible'])
                                            class="rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                            <option value="">-- Tanpa Divisi --</option>
                                            @foreach ($divisions as $div)
                                                <option value="{{ $div->id }}" @selected($a->division_id === $div->id)>{{ $div->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="dash-td">
                                        <select name="positions[{{ $u->id }}]" @disabled(! $row['eligible'])
                                            class="rounded-lg border border-[#DDD4C0] bg-white px-2.5 py-1.5 text-xs">
                                            @foreach ($positions as $pos)
                                                <option value="{{ $pos->value }}" @selected($a->position === $pos)>{{ $pos->value }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="dash-td">
                                        @if ($row['is_expired'])
                                            <span class="dash-badge dash-badge-danger">Melewati 3 Periode</span>
                                        @elseif ($row['already_transferred'])
                                            <span class="dash-badge dash-badge-success">Sudah Terdaftar</span>
                                        @elseif ($row['is_demisioner'])
                                            <span class="dash-badge dash-badge-neutral">Demisioner</span>
                                        @else
                                            <span class="dash-badge dash-badge-info">Siap Ditransfer</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-[#5F6368]">
                                        Tidak ada pengurus terdaftar pada periode {{ $sourcePeriod->name }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    @endif
</x-dashboard.layout>
