<x-dashboard.layout title="Notifikasi" header="Pusat Notifikasi">
    <div class="space-y-5 max-w-4xl" x-data="{
        supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
        notifPerm: typeof Notification !== 'undefined' ? Notification.permission : 'unsupported',
        subscribed: false,
        deviceCount: {{ (int) ($pushDeviceCount ?? 0) }},
        vapidKey: @js($vapidPublicKey ?? ''),
        busy: false,
        statusMsg: '',
        statusError: false,
        urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        },
        async init() {
            if (!this.supported) return;
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                this.subscribed = !!sub;
            } catch (e) {}
        },
        async enablePush() {
            if (!this.supported || !this.vapidKey) {
                this.statusMsg = 'Perangkat atau browser ini belum mendukung Web Push.';
                this.statusError = true;
                return;
            }
            this.busy = true;
            this.statusMsg = '';
            this.statusError = false;
            try {
                const perm = await Notification.requestPermission();
                this.notifPerm = perm;
                if (perm !== 'granted') {
                    this.statusMsg = 'Izin notifikasi ditolak. Aktifkan izin notifikasi di pengaturan browser/HP.';
                    this.statusError = true;
                    return;
                }
                const reg = await navigator.serviceWorker.register('/sw.js');
                await navigator.serviceWorker.ready;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.urlBase64ToUint8Array(this.vapidKey),
                    });
                }
                const json = sub.toJSON();
                const res = await fetch('{{ route('dashboard.notifications.push.subscribe') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        endpoint: json.endpoint,
                        keys: json.keys,
                        content_encoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
                    }),
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.subscribed = true;
                    this.deviceCount = data.device_count;
                    this.statusMsg = data.message || 'Notifikasi Push berhasil diaktifkan di perangkat ini!';
                    this.statusError = false;
                } else {
                    this.statusMsg = data.message || 'Gagal menyimpan langganan notifikasi.';
                    this.statusError = true;
                }
            } catch (e) {
                this.statusMsg = 'Gagal mengaktifkan notifikasi push. Jika memakai browser Brave, buka brave://settings/privacy lalu aktifkan "Use Google services for push messaging". Pastikan juga bukan mode Incognito dan situs diakses lewat HTTPS.' + (e && e.message ? ' (' + e.message + ')' : '');
                this.statusError = true;
            } finally {
                this.busy = false;
            }
        },
        async disablePush() {
            this.busy = true;
            this.statusMsg = '';
            this.statusError = false;
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                if (sub) {
                    await fetch('{{ route('dashboard.notifications.push.unsubscribe') }}', {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ endpoint: sub.endpoint }),
                    });
                    await sub.unsubscribe();
                }
                this.subscribed = false;
                this.deviceCount = Math.max(0, this.deviceCount - 1);
                this.statusMsg = 'Notifikasi Push dinonaktifkan untuk perangkat ini.';
                this.statusError = false;
            } catch (e) {
                this.statusMsg = 'Gagal menonaktifkan notifikasi push.';
                this.statusError = true;
            } finally {
                this.busy = false;
            }
        },
        async sendTestPush() {
            this.busy = true;
            this.statusMsg = '';
            this.statusError = false;
            try {
                const res = await fetch('{{ route('dashboard.notifications.push.test') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                });
                const data = await res.json();
                this.statusMsg = data.message || (res.ok ? 'Notifikasi tes terkirim.' : 'Gagal mengirim tes.');
                this.statusError = !res.ok;
            } catch (e) {
                this.statusMsg = 'Gagal mengirim notifikasi tes.';
                this.statusError = true;
            } finally {
                this.busy = false;
            }
        }
    }">
        <x-dashboard.page-header
            eyebrow="Pengingat & Giliran Aksi"
            title="Notifikasi"
            description="Pengingat pesanan iThings, bukti bayar, ACC publikasi, revisi, dan deadline jobdesk langsung ke dashboard dan perangkat Anda.">
            <x-slot:actions>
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

        <!-- Panel Web Push PWA -->
        <div class="dash-card p-5 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1 max-w-xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-[#0B2538]">Notifikasi Push di Perangkat Anda</h2>
                        <span x-show="subscribed" x-cloak class="dash-badge dash-badge-success">Aktif di Perangkat Ini</span>
                        <span x-show="!subscribed" x-cloak class="dash-badge dash-badge-neutral">Belum Aktif</span>
                        <span class="dash-badge dash-badge-info" x-text="deviceCount + ' perangkat terdaftar'"></span>
                    </div>
                    <p class="text-xs text-[#5F6368] leading-relaxed">
                        Terima notifikasi instan di perangkat Anda meski aplikasi sedang ditutup (pesanan iThings baru, bukti bayar diunggah, revisi CO, dan approval publikasi).
                        <br>
                        <span class="text-[#0B2538] font-semibold">Pengguna iPhone/iPad (iOS 16.4+):</span> tambahkan situs ke Home Screen lewat Safari terlebih dahulu agar izin notifikasi muncul.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-show="supported && !subscribed" x-cloak :disabled="busy" @click="enablePush()"
                        class="dash-btn dash-btn-primary cursor-pointer disabled:opacity-50">
                        <span x-text="busy ? 'Memproses...' : 'Aktifkan Notifikasi'"></span>
                    </button>
                    <button type="button" x-show="supported && subscribed" x-cloak :disabled="busy" @click="sendTestPush()"
                        class="dash-btn dash-btn-secondary cursor-pointer disabled:opacity-50">
                        Kirim Tes Notifikasi
                    </button>
                    <button type="button" x-show="supported && subscribed" x-cloak :disabled="busy" @click="disablePush()"
                        class="dash-btn dash-btn-outline cursor-pointer disabled:opacity-50">
                        Nonaktifkan
                    </button>
                </div>
            </div>

            <div x-show="!supported" x-cloak class="text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                Browser ini belum mendukung Web Push API. Gunakan Chrome/Edge di Android atau Safari (Add to Home Screen) di iOS 16.4+.
            </div>

            <div x-show="statusMsg" x-cloak
                :class="statusError ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700'"
                class="text-xs font-semibold border rounded-xl px-3.5 py-2.5" x-text="statusMsg"></div>
        </div>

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
                        'ithings_order_created', 'ithings_payment_proof_uploaded' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        'publication_reminder', 'publication_revision' => 'bg-amber-50 text-amber-800 border-amber-200',
                        default => 'bg-[#FAF5EB] text-[#0B2538] border-[#DDD4C0]',
                    };
                    $typeLabel = match ($notif->type) {
                        'ithings_order_created' => 'Pesanan iThings',
                        'ithings_payment_proof_uploaded' => 'Bukti Bayar iThings',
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
                    <p class="text-xs text-[#5F6368]">Notifikasi pesanan iThings, giliran ACC, revisi, dan reminder akan muncul otomatis di sini.</p>
                </div>
            @endforelse
        </div>

        <x-dashboard.pagination :paginator="$notifications" />
    </div>
</x-dashboard.layout>
