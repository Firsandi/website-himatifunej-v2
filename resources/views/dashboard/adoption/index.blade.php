<x-dashboard.layout title="Status Akun Pengurus" header="Status Akun Pengurus">
    @php
        $adoptionRate = $totalMembers > 0 ? (int) round(($loggedInCount / $totalMembers) * 100) : 0;
    @endphp

    <div class="space-y-6">
        <x-dashboard.page-header
            eyebrow="Kesiapan Periode {{ $activePeriod?->name ?? 'Aktif' }}"
            title="Status Akun Pengurus"
            help="adoption"
            description="Pantau pengurus aktif yang sudah login, menyelesaikan aktivasi password NIM, dan melengkapi profil kontak internal.">
            @if (auth()->user()?->canManageSystem())
                <x-slot:actions>
                    <a href="{{ route('dashboard.admin.users.index') }}" class="dash-btn dash-btn-primary">
                        Kelola &amp; Import Anggota
                    </a>
                </x-slot:actions>
            @endif
        </x-dashboard.page-header>

        <!-- Ringkasan Statistik Adopsi -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="rounded-2xl sm:rounded-3xl bg-[#0B2538] text-white p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#AEBBCB]">Sudah Login</div>
                <div class="font-display text-3xl font-extrabold mt-1">{{ $loggedInCount }}<span class="text-base font-semibold text-[#AEBBCB]">/{{ $totalMembers }}</span></div>
                <div class="text-xs text-emerald-300 font-semibold mt-1">{{ $adoptionRate }}% aktif masuk</div>
            </div>
            <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Selesai Onboarding</div>
                <div class="font-display text-3xl font-extrabold text-[#0B2538] mt-1">{{ $onboardedCount }}</div>
                <div class="text-xs text-[#5F6368] mt-1">{{ max(0, $totalMembers - $onboardedCount) }} belum aktivasi</div>
            </div>
            <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Set Password NIM</div>
                <div class="font-display text-3xl font-extrabold text-[#0B2538] mt-1">{{ $passwordSetCount }}</div>
                <div class="text-xs text-[#5F6368] mt-1">siap login via NIM</div>
            </div>
            <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Kontak WA/IG Lengkap</div>
                <div class="font-display text-3xl font-extrabold text-emerald-700 mt-1">{{ $profileDoneCount }}</div>
                <div class="text-xs text-[#5F6368] mt-1">dari {{ $totalMembers }} pengurus</div>
            </div>
            <div class="rounded-2xl sm:rounded-3xl bg-white border border-[#DDD4C0] p-4 sm:p-5 col-span-2 sm:col-span-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Notif Push HP</div>
                <div class="font-display text-3xl font-extrabold text-[#8C2518] mt-1">{{ $pushActiveCount }}</div>
                <div class="text-xs text-[#5F6368] mt-1">{{ max(0, $totalMembers - $pushActiveCount) }} belum aktif</div>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <x-dashboard.filter-bar
            :action="route('dashboard.adoption.index')"
            :search-value="$search"
            search-placeholder="Cari nama atau NIM pengurus..."
            :reset-url="route('dashboard.adoption.index')"
            :active-count="$filter !== 'all' ? 1 : 0">
            <div>
                <label class="dash-label">Status Kesiapan Akun</label>
                <select name="filter" class="dash-select w-full">
                    @foreach ([
                        'all' => 'Semua (' . $totalMembers . ')',
                        'never_logged_in' => 'Belum Login',
                        'not_onboarded' => 'Belum Aktivasi',
                        'incomplete_profile' => 'Kontak Belum Lengkap',
                        'no_push' => 'Belum Aktifkan Notif',
                        'ready' => 'Sudah Siap',
                    ] as $key => $label)
                        <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </x-dashboard.filter-bar>

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3">
            @forelse ($members as $member)
                @php
                    $assignment = $member->periodAssignments->first();
                @endphp
                <div class="dash-card p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#0B2538] leading-snug">{{ $member->name }}</div>
                            <div class="text-[11px] text-[#5F6368] font-mono">{{ $member->nim ?: $member->email }}</div>
                            <div class="text-[11px] text-[#5F6368] mt-0.5">
                                <span class="font-semibold text-[#102332]">{{ $assignment?->division?->name ?? '-' }}</span>
                                — {{ $assignment?->position?->label() ?? 'Pengurus' }}
                            </div>
                        </div>
                        <a href="{{ route('dashboard.account.member', $member) }}" class="dash-btn-sm dash-btn-outline shrink-0">
                            Profil
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 pt-2 border-t border-[#F2ECE0] text-[11px]">
                        <div class="flex items-center justify-between rounded-lg bg-[#FAF5EB] px-2.5 py-1.5">
                            <span class="text-[#5F6368] font-semibold">Login</span>
                            @if ($member->last_login_at)
                                <span class="font-bold text-emerald-700">&check; {{ $member->last_login_at->diffForHumans(short: true) }}</span>
                            @else
                                <span class="font-bold text-[#8C2518]">Belum</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-[#FAF5EB] px-2.5 py-1.5">
                            <span class="text-[#5F6368] font-semibold">Password</span>
                            @if ($member->password_set_at)
                                <span class="font-bold text-emerald-700">&check; Siap</span>
                            @else
                                <span class="font-bold text-[#5F6368]">Belum</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-[#FAF5EB] px-2.5 py-1.5">
                            <span class="text-[#5F6368] font-semibold">Kontak</span>
                            @if ($member->hasCompletedPersonalProfile())
                                <span class="font-bold text-emerald-700">&check; Lengkap</span>
                            @else
                                <span class="font-bold text-amber-700">Belum</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-[#FAF5EB] px-2.5 py-1.5">
                            <span class="text-[#5F6368] font-semibold">Notif HP</span>
                            @if (($member->push_subscriptions_count ?? 0) > 0)
                                <span class="font-bold text-emerald-700">&check; Aktif</span>
                            @else
                                <span class="font-bold text-[#5F6368]">Belum</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="dash-card p-6 text-center text-sm text-[#5F6368]">
                    Tidak ada pengurus yang cocok dengan filter ini.
                </div>
            @endforelse
        </div>

        <!-- Tabel Status Adopsi (Desktop >= md) -->
        <div class="hidden md:block dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th">Pengurus</th>
                            <th class="dash-th">Divisi</th>
                            <th class="dash-th text-center">Login</th>
                            <th class="dash-th text-center">Password NIM</th>
                            <th class="dash-th text-center">Kontak WA/IG</th>
                            <th class="dash-th text-center">Notif Push</th>
                            <th class="dash-th text-right">Profil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($members as $member)
                            @php
                                $assignment = $member->periodAssignments->first();
                            @endphp
                            <tr class="dash-tr">
                                <td class="dash-td">
                                    <div class="font-bold text-[#0B2538] text-sm">{{ $member->name }}</div>
                                    <div class="text-xs text-[#5F6368] font-mono">{{ $member->nim ?: $member->email }}</div>
                                </td>
                                <td class="dash-td text-xs">
                                    <div class="font-semibold text-[#102332]">{{ $assignment?->division?->name ?? '-' }}</div>
                                    <div class="text-[#5F6368]">{{ $assignment?->position?->label() ?? 'Pengurus' }}</div>
                                </td>
                                <td class="dash-td text-center">
                                    @if ($member->last_login_at)
                                        <span class="dash-badge dash-badge-success" title="{{ $member->last_login_at->format('d M Y H:i') }}">
                                            &check; {{ $member->last_login_at->diffForHumans(short: true) }}
                                        </span>
                                    @else
                                        <span class="dash-badge dash-badge-danger">Belum</span>
                                    @endif
                                </td>
                                <td class="dash-td text-center">
                                    @if ($member->password_set_at)
                                        <span class="dash-badge dash-badge-success">&check; Siap</span>
                                    @else
                                        <span class="dash-badge dash-badge-neutral">Belum</span>
                                    @endif
                                </td>
                                <td class="dash-td text-center">
                                    @if ($member->hasCompletedPersonalProfile())
                                        <span class="dash-badge dash-badge-success">&check; Lengkap</span>
                                    @else
                                        <span class="dash-badge dash-badge-warning">Belum</span>
                                    @endif
                                </td>
                                <td class="dash-td text-center">
                                    @if (($member->push_subscriptions_count ?? 0) > 0)
                                        <span class="dash-badge dash-badge-success">&check; Aktif</span>
                                    @else
                                        <span class="dash-badge dash-badge-neutral">Belum</span>
                                    @endif
                                </td>
                                <td class="dash-td text-right whitespace-nowrap">
                                    <a href="{{ route('dashboard.account.member', $member) }}" class="dash-btn-sm dash-btn-outline">
                                        Lihat Profil
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-[#5F6368]">
                                    Tidak ada pengurus yang cocok dengan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-dashboard.layout>
