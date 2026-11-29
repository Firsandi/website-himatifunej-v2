<x-dashboard.layout title="Keanggotaan" header="Manajemen Keanggotaan">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <form action="{{ route('dashboard.admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIM, atau email..."
                class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
            <select name="period_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected((string) $periodId === (string) $period->id)>
                        {{ $period->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit"
                class="px-4 py-2 rounded-xl bg-[#013049] hover:bg-[#012438] text-white text-sm font-bold cursor-pointer transition">
                Filter
            </button>
            @if ($search !== '' || $periodId)
                <a href="{{ route('dashboard.admin.users.index') }}"
                    class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">
                    Reset
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dashboard.admin.users.export', request()->only(['q', 'period_id'])) }}"
                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition">
                Export CSV
            </a>
            <a href="{{ route('dashboard.admin.users.create') }}"
                class="px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#760b14] text-white text-sm font-bold transition">
                + Tambah Anggota
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Anggota</th>
                        <th class="px-6 py-3.5">NIM</th>
                        <th class="px-6 py-3.5">Role</th>
                        <th class="px-6 py-3.5">Periode / Divisi</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $latestAssignment = $user->periodAssignments->sortByDesc('id')->first();
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($user->photo)
                                        <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                            class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-[#013049] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate">{{ $user->name }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-slate-600 font-mono text-xs">{{ $user->nim ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $user->role?->value === 'admin' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800' }}">
                                    {{ ucfirst($user->role?->value ?? 'pengurus') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-600 text-xs">
                                @if ($latestAssignment)
                                    <div class="font-semibold text-slate-800">{{ $latestAssignment->division?->name ?? '-' }}</div>
                                    <div class="text-slate-500">{{ $latestAssignment->period?->name ?? '-' }}</div>
                                @else
                                    <span class="text-slate-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $user->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <form action="{{ route('dashboard.admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <a href="{{ route('dashboard.admin.users.edit', $user) }}"
                                    class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-500">Belum ada data anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$users" />
</x-dashboard.layout>
