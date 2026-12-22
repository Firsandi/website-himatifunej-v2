<x-dashboard.layout title="Pantauan Adopsi Pengurus" header="Pantauan Adopsi Portal">
    @php
        $adoptionRate = $totalMembers > 0 ? (int) round(($loggedInCount / $totalMembers) * 100) : 0;
    @endphp

    <div class="space-y-6">
        <x-dashboard.page-header
            eyebrow="Kesiapan Periode {{ $activePeriod?->name ?? 'Aktif' }}"
            title="Pantauan Adopsi Pengurus"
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
        <form method="GET" action="{{ route('dashboard.adoption.index') }}"
            class="dash-card rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="overflow-x-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
                    @foreach ([
                        'all' => 'Semua (' . $totalMembers . ')',
                        'never_logged_in' => 'Belum Login',
                        'not_onboarded' => 'Belum Aktivasi',
                        'incomplete_profile' => 'Kontak Belum Lengkap',
                        'no_push' => 'Belum Aktifkan Notif',
                        'ready' => 'Sudah Siap',
                    ] as $key => $label)
                        <a href="{{ route('dashboard.adoption.index', ['filter' => $key, 'q' => $search]) }}"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition {{ $filter === $key ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / NIM..."
                    class="rounded-full border border-[#DDD4C0] bg-[#FAF8F4] px-3.5 py-1.5 text-xs text-[#102332] w-full md:w-52">
                <button type="submit" class="dash-btn-sm dash-btn-secondary cursor-pointer">Cari</button>
            </div>
        </form>

        <!-- Tabel Status Adopsi -->
        <div class="dash-table-wrap">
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
