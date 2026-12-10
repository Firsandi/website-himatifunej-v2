<x-dashboard.layout title="Keanggotaan" header="Manajemen Keanggotaan">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Manajemen Keanggotaan"
        description="Kelola data pengurus, peran akun, penempatan divisi per periode, dan ekspor daftar anggota.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.users.transfer') }}" class="dash-btn dash-btn-secondary">
                Transfer Pengurus
            </a>
            <a href="{{ route('dashboard.admin.users.export', request()->only(['q', 'period_id'])) }}" class="dash-btn dash-btn-outline">
                Export CSV
            </a>
            <a href="{{ route('dashboard.admin.users.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Anggota
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="dash-card p-4 mb-5">
        <form action="{{ route('dashboard.admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIM, atau email..."
                class="flex-1 min-w-[220px] dash-input py-2">
            <select name="period_id" class="dash-select py-2">
                <option value="">Semua Periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected((string) $periodId === (string) $period->id)>
                        {{ $period->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Filter</button>
            @if ($search !== '' || $periodId)
                <a href="{{ route('dashboard.admin.users.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>
    </div>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Anggota</th>
                        <th class="dash-th">NIM</th>
                        <th class="dash-th">Role</th>
                        <th class="dash-th">Periode / Divisi</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($users as $user)
                        @php
                            $latestAssignment = $user->periodAssignments->sortByDesc('id')->first();
                        @endphp
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($user->photo)
                                        <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                            class="w-10 h-10 rounded-full object-cover border border-[#DDD4C0]/70 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-[#0B2538] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0B2538] truncate">{{ $user->name }}</div>
                                        <div class="text-xs text-[#5F6368] truncate">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td text-[#5F6368] font-mono text-xs">{{ $user->nim ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $user->role?->value === 'admin' ? 'dash-badge-warning' : 'dash-badge-info' }}">
                                    {{ ucfirst($user->role?->value ?? 'pengurus') }}
                                </span>
                            </td>
                            <td class="dash-td text-[#5F6368] text-xs">
                                @if ($latestAssignment)
                                    <div class="font-semibold text-[#102332]">{{ $latestAssignment->division?->name ?? '-' }}</div>
                                    <div class="text-[#5F6368]">{{ $latestAssignment->period?->name ?? '-' }}</div>
                                @else
                                    <span class="text-slate-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $user->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="dash-td text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <form action="{{ route('dashboard.admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="dash-btn-sm dash-btn-soft !px-2.5">
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('dashboard.admin.users.edit', $user) }}" class="dash-btn-sm dash-btn-outline !px-2.5">
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$users" />
</x-dashboard.layout>
