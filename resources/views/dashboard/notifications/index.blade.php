<x-dashboard.layout title="Notifikasi" header="Pusat Notifikasi">
    <div class="space-y-5 max-w-4xl" x-data="{
        notifPerm: typeof Notification !== 'undefined' ? Notification.permission : 'unsupported',
        async enableBrowserNotif() {
            if (typeof Notification === 'undefined') return;
            const res = await Notification.requestPermission();
            this.notifPerm = res;
            if (res === 'granted') {
                new Notification('Notifikasi HIMATIF Aktif', {
                    body: 'Anda akan menerima pengingat saat ada giliran ACC atau revisi publikasi.',
                    icon: '/img/pwa-192.png'
                });
            }
        }
    }">
        <x-dashboard.page-header
            eyebrow="Pengingat & Giliran Aksi"
            title="Notifikasi"
            description="Pengingat ACC publikasi, revisi, dan eskalasi. Reminder berhenti otomatis begitu tiket di-ACC atau direvisi.">
            <x-slot:actions>
                <button type="button" x-show="notifPerm === 'default'" x-cloak @click="enableBrowserNotif()"
                    class="dash-btn dash-btn-secondary cursor-pointer">
                    Aktifkan Notif HP/Browser
                </button>
                <span x-show="notifPerm === 'granted'" x-cloak
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                    &check; Notif Browser Aktif
                </span>
                @if ($unreadCount > 0)
                    <form action="{{ route('dashboard.notifications.read-all') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="dash-btn dash-btn-primary cursor-pointer">
                            Tandai Semua Dibaca
                        </button>
                    </form>
                @endif
            </x-slot:actions>
        </x-dashboard.page-header>

        <!-- Filter -->
        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#E6DEC8]">
            <a href="{{ route('dashboard.notifications.index', ['filter' => 'all']) }}"
                class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $filter !== 'unread' ? 'bg-white text-[#102332] shadow-xs' : 'text-[#5F6368]' }}">
                Semua
            </a>
            <a href="{{ route('dashboard.notifications.index', ['filter' => 'unread']) }}"
                class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $filter === 'unread' ? 'bg-white text-[#8C2518] shadow-xs' : 'text-[#5F6368]' }}">
                Belum Dibaca ({{ $unreadCount }})
            </a>
        </div>

        <!-- Daftar Notifikasi -->
        <div class="dash-card rounded-3xl divide-y divide-[#F2ECE0] overflow-hidden">
            @forelse ($notifications as $notif)
                @php
                    $isUnread = $notif->isUnread();
                    $badgeColor = match ($notif->type) {
                        'publication_escalation' => 'bg-[#F9ECEA] text-[#8C2518] border-[#8C2518]/30',
                        'publication_reminder', 'publication_revision' => 'bg-amber-50 text-amber-800 border-amber-200',
                        default => 'bg-[#FAF5EB] text-[#0B2538] border-[#DDD4C0]',
                    };
                    $typeLabel = match ($notif->type) {
                        'publication_escalation' => 'Eskalasi 48 Jam',
                        'publication_reminder' => 'Reminder',
                        'publication_revision' => 'Revisi',
                        'publication_action' => 'Giliran Anda',
                        default => 'Info',
                    };
                @endphp
                <a href="{{ route('dashboard.notifications.open', $notif) }}"
                    class="flex items-start justify-between gap-4 p-4 sm:p-5 transition {{ $isUnread ? 'bg-[#FAF5EB]/70 hover:bg-[#FAF5EB]' : 'bg-white hover:bg-[#FAF8F4]' }}">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $isUnread ? 'bg-[#8C2518]' : 'bg-[#DDD4C0]' }}"></span>
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $badgeColor }}">
                                    {{ $typeLabel }}
                                </span>
                                <span class="text-[11px] text-[#5F6368]">{{ $notif->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-sm {{ $isUnread ? 'font-bold text-[#0B2538]' : 'font-semibold text-[#102332]' }}">
                                {{ $notif->title }}
                            </div>
                            @if ($notif->body)
                                <p class="text-xs text-[#5F6368] leading-relaxed">{{ $notif->body }}</p>
                            @endif
                        </div>
                    </div>
                    <span class="text-xs font-bold text-[#8C2518] shrink-0 self-center">Buka &rarr;</span>
                </a>
            @empty
                <div class="p-10 text-center space-y-1.5">
                    <div class="font-display text-base font-bold text-[#0B2538]">Belum ada notifikasi</div>
                    <p class="text-xs text-[#5F6368]">Notifikasi giliran ACC, revisi, dan reminder publikasi akan muncul otomatis di sini.</p>
                </div>
            @endforelse
        </div>

        <x-dashboard.pagination :paginator="$notifications" />
    </div>
</x-dashboard.layout>
