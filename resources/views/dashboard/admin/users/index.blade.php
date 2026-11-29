<x-dashboard.layout title="Keanggotaan" header="Manajemen Keanggotaan">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <form action="{{ route('dashboard.admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIM, atau email..."
                class="w-full sm:w-64 dash-input py-2">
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

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('dashboard.admin.users.export', request()->only(['q', 'period_id'])) }}" class="dash-btn dash-btn-outline">
                Export CSV
            </a>
            <a href="{{ route('dashboard.admin.users.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Anggota
            </a>
        </div>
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
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $latestAssignment = $user->periodAssignments->sortByDesc('id')->first();
                        @endphp
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($user->photo)
                                        <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                            class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-[#002F49] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#002F49] truncate">{{ $user->name }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td text-slate-600 font-mono text-xs">{{ $user->nim ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $user->role?->value === 'admin' ? 'dash-badge-warning' : 'dash-badge-info' }}">
                                    {{ ucfirst($user->role?->value ?? 'pengurus') }}
                                </span>
                            </td>
                            <td class="dash-td text-slate-600 text-xs">
                                @if ($latestAssignment)
                                    <div class="font-semibold text-slate-800">{{ $latestAssignment->division?->name ?? '-' }}</div>
                                    <div class="text-slate-500">{{ $latestAssignment->period?->name ?? '-' }}</div>
                                @else
                                    <span class="text-slate-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $user->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                <form action="{{ route('dashboard.admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="dash-btn-sm dash-btn-soft">
                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <a href="{{ route('dashboard.admin.users.edit', $user) }}" class="dash-btn-sm dash-btn-outline">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$users" />
</x-dashboard.layout>
