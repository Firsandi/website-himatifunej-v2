<x-dashboard.layout title="Log Aktivitas Kritis" header="Log Aktivitas Kritis">
    <x-dashboard.page-header
        eyebrow="Sistem & Keamanan"
        title="Log Aktivitas Kritis"
        help="audit-logs"
        description="Jejak audit read-only untuk aksi sensitif sistem (periode, pemilu, status akun, penghapusan pesanan, dan pengaturan situs)." />

    <x-dashboard.filter-bar
        :action="route('dashboard.admin.audit-logs.index')"
        :search-value="$search"
        search-placeholder="Cari ringkasan, pelaku, NIM, atau IP..."
        :reset-url="route('dashboard.admin.audit-logs.index')"
        :active-count="$actionFilter !== '' ? 1 : 0">
        <div>
            <label class="dash-label">Jenis Aksi</label>
            <select name="action" class="dash-select w-full">
                <option value="">Semua Aksi</option>
                @foreach ($availableActions as $act)
                    <option value="{{ $act }}" @selected($actionFilter === $act)>{{ $act }}</option>
                @endforeach
            </select>
        </div>
    </x-dashboard.filter-bar>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Waktu (WIB)</th>
                        <th class="dash-th">Pelaku</th>
                        <th class="dash-th">Aksi</th>
                        <th class="dash-th">Ringkasan</th>
                        <th class="dash-th">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="dash-td whitespace-nowrap text-xs text-[#5F6368]">
                                {{ $log->created_at?->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') }}
                            </td>
                            <td class="dash-td">
                                @if ($log->user)
                                    <div class="font-bold text-[#0B2538] text-sm">{{ $log->user->name }}</div>
                                    @if ($log->user->nim)
                                        <div class="text-xs text-[#5F6368] font-mono">{{ $log->user->nim }}</div>
                                    @endif
                                @else
                                    <span class="text-xs text-[#5F6368]">Sistem</span>
                                @endif
                            </td>
                            <td class="dash-td whitespace-nowrap">
                                <span class="dash-badge {{ $log->actionBadgeClass() }} font-mono text-[11px]">{{ $log->action }}</span>
                            </td>
                            <td class="dash-td text-sm text-[#102332]">
                                {{ $log->summary }}
                            </td>
                            <td class="dash-td whitespace-nowrap font-mono text-xs text-[#5F6368]">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="dash-td text-center py-10 text-sm text-[#5F6368]">
                                Belum ada catatan aktivitas kritis.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$logs" />
    </div>
</x-dashboard.layout>
