<x-dashboard.layout :title="'Operator TPS - Pemilu '.$election->year" :header="'Operator TPS & Bilik Suara - Pemilu '.$election->year">
    <div x-data="tpsOperator({
        electionId: {{ $election->id }},
        statusUrl: '{{ route('dashboard.admin.elections.tps.status', $election) }}',
        lookupUrl: '{{ route('dashboard.admin.elections.tps.lookup', $election) }}',
        unlockUrl: '{{ route('dashboard.admin.elections.tps.unlock', $election) }}',
        lockBaseUrl: '{{ url('/dashboard/admin/elections/'.$election->id.'/tps/kiosks') }}',
        kioskBaseUrl: '{{ route('dashboard.admin.elections.kiosk.index', ['election_id' => $election->id]) }}',
        csrfToken: '{{ csrf_token() }}',
        initialPhase: '{{ $phase }}',
        initialStats: {{ \Illuminate\Support\Js::from($stats) }},
        initialKiosks: {{ \Illuminate\Support\Js::from($kiosks->map(fn ($k) => [
            'id' => $k->id,
            'name' => $k->name,
            'code' => $k->code,
            'pairing_pin' => $k->pairing_pin,
            'standalone_url' => $k->standaloneUrl(),
            'is_online' => $k->isOnline(),
            'is_enabled' => (bool) $k->is_enabled,
            'has_active_session' => $k->hasActiveSession(),
            'active_nim' => $k->hasActiveSession() ? $k->activeVoter?->nim : null,
            'remaining_seconds' => ($k->hasActiveSession() && $k->expires_at) ? max(0, (int) now()->diffInSeconds($k->expires_at, false)) : 0,
            'has_tamper_alert' => $k->hasActiveTamperAlert(),
            'tamper_reason' => $k->tamper_reason,
            'tamper_count' => (int) $k->tamper_count,
            'tamper_alert_label' => $k->tamper_alert_at?->format('H:i:s'),
            'last_seen_label' => $k->last_seen_at?->diffForHumans() ?? 'Belum pernah terhubung',
            'last_voted_label' => $k->last_voted_at?->format('H:i:s') ?? '-',
        ])->values()) }}
    })" x-init="init()" class="space-y-7">
        <x-dashboard.election-tabs :election="$election" active="tps">
            <x-slot:actions>
                <x-dashboard.help-button feature="election-tps" />
                <span class="inline-flex items-center gap-2 h-10 px-4 rounded-full text-xs font-semibold"
                    :class="phase === 'voting' ? 'bg-emerald-50 text-emerald-700' : (phase === 'ended' ? 'bg-red-50 text-red-700' : 'bg-[#FFF1CC] text-[#6B4200]')">
                    <span class="w-2 h-2 rounded-full" :class="phase === 'voting' ? 'bg-emerald-500' : (phase === 'ended' ? 'bg-red-500' : 'bg-[#D99100]')"></span>
                    <span x-text="phase === 'voting' ? 'Voting Sedang Berlangsung' : (phase === 'ended' ? 'Masa Voting Telah Berakhir' : 'Jadwal Voting Belum Aktif')"></span>
                </span>
                <template x-if="phase === 'voting'">
                    <a href="{{ route('dashboard.admin.elections.kiosk.index', ['election_id' => $election->id]) }}"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 h-10 px-5 rounded-full bg-[#0B2538] hover:bg-[#132f4f] text-white text-xs font-semibold transition">
                        <span>Buka Halaman Desktop Kiosk</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10v10M7 17 17 7" />
                        </svg>
                    </a>
                </template>
            </x-slot:actions>
        </x-dashboard.election-tabs>

        <!-- Live Turnout Stats (4 Cards) -->
        <section aria-label="Ringkasan TPS" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-5 min-h-[172px]">
                <span aria-hidden="true" class="w-11 h-11 rounded-full bg-[#F2ECE0] text-[#0B2538] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </span>
                <div class="space-y-1">
                    <div class="text-4xl font-extrabold tracking-tight text-[#0B2538] leading-none" x-text="stats.total"></div>
                    <div class="text-sm font-semibold text-[#0B2538]">Total DPT</div>
                    <div class="text-xs text-[#5F6368]">Daftar pemilih tetap</div>
                </div>
            </div>

            <div class="rounded-[28px] bg-[#0B2538] text-white p-6 shadow-[0_18px_40px_-22px_rgba(11,32,56,0.55)] flex flex-col justify-between gap-5 min-h-[172px]">
                <span aria-hidden="true" class="w-11 h-11 rounded-full bg-white/12 text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 7c0-1.1.9-2 2-2h10a2 2 0 0 1 2 2v12H5V7ZM22 19H2" />
                    </svg>
                </span>
                <div class="space-y-1">
                    <div class="text-4xl font-extrabold tracking-tight leading-none" x-text="stats.voted"></div>
                    <div class="text-sm font-semibold">Suara Masuk</div>
                    <div class="text-xs text-[#AEBBCB] flex flex-wrap items-center gap-x-3 gap-y-0.5">
                        <span>Online: <strong x-text="stats.voted_online"></strong></span>
                        <span>TPS Kiosk: <strong x-text="stats.voted_kiosk"></strong></span>
                    </div>
                </div>
            </div>

            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-5 min-h-[172px]">
                <span aria-hidden="true" class="w-11 h-11 rounded-full bg-[#F2ECE0] text-[#0B2538] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16 11 2 2 4-4" />
                    </svg>
                </span>
                <div class="space-y-1">
                    <div class="flex items-baseline gap-1.5 leading-none">
                        <span class="text-4xl font-extrabold tracking-tight text-[#0B2538]" x-text="stats.offline_remaining"></span>
                        <span class="text-2xl font-medium text-[#8A95A5]" x-text="'/ ' + stats.offline_total"></span>
                    </div>
                    <div class="text-sm font-semibold text-[#0B2538]">Pemilih Mode TPS</div>
                    <div class="text-xs text-[#5F6368]">Belum memilih / total TPS</div>
                </div>
            </div>

            <div class="rounded-[28px] bg-white p-6 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col justify-between gap-5 min-h-[172px]">
                <div class="flex items-center justify-between gap-2">
                    <span aria-hidden="true" class="w-11 h-11 rounded-full bg-[#F2ECE0] text-[#0B2538] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h.01M2 8.82a15 15 0 0 1 20 0M5 12.86a10 10 0 0 1 14 0M8.5 16.43a5 5 0 0 1 7 0" />
                        </svg>
                    </span>
                    <div class="flex items-center gap-1">
                        <template x-for="k in kiosks" :key="'bar-' + k.id">
                            <span class="w-6 h-2 rounded-full transition"
                                :class="k.is_online ? 'bg-emerald-500' : 'bg-[#DDD4C0]'"></span>
                        </template>
                    </div>
                </div>
                <div class="space-y-1">
                    <div class="flex items-baseline gap-1.5 leading-none">
                        <span class="text-4xl font-extrabold tracking-tight text-[#0B2538]" x-text="kiosks.filter(k => k.is_online).length"></span>
                        <span class="text-2xl font-medium text-[#8A95A5]" x-text="'/ ' + kiosks.length"></span>
                    </div>
                    <div class="text-sm font-semibold text-[#0B2538]">Status Bilik Online</div>
                    <div class="text-xs text-[#5F6368]">Refresh otomatis tiap 2,5 detik</div>
                </div>
            </div>
        </section>

        <!-- Real-time Tamper Alert Banner -->
        <div x-show="kiosks.some(k => k.has_tamper_alert)" x-cloak
            class="rounded-2xl bg-[#8C2518] text-white px-5 py-4 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0 animate-pulse mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#F9ECEA]">Peringatan Keamanan Bilik Suara</div>
                    <div class="text-sm font-bold mt-0.5"
                        x-text="kiosks.filter(k => k.has_tamper_alert).map(k => k.name + ': ' + (k.tamper_reason || 'Keluar layar penuh') + ' (' + (k.tamper_alert_label || '') + ')').join(' | ')"></div>
                </div>
            </div>
            <span class="text-[11px] font-semibold text-[#F9ECEA] shrink-0">Segera cek bilik &amp; masukkan PIN panitia</span>
        </div>

        <!-- Flash Notification -->
        <div x-show="actionAlert" x-cloak
            class="rounded-2xl border px-5 py-3.5 text-sm font-bold flex items-center justify-between gap-3"
            :class="actionAlert?.type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800'">
            <span x-text="actionAlert?.message"></span>
            <button type="button" @click="actionAlert = null" class="text-xs font-extrabold cursor-pointer">✕</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Left: Check-in NIM Pemilih -->
            <div class="lg:col-span-7 flex">
                <div class="w-full bg-white rounded-[32px] p-7 sm:p-8 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col gap-6">
                    <div class="flex items-start gap-4">
                        <span aria-hidden="true" class="w-9 h-9 rounded-full bg-[#0B2538] text-white flex items-center justify-center font-mono font-semibold text-sm shrink-0">1</span>
                        <div>
                            <h3 class="text-xl font-extrabold text-[#0B2538] tracking-tight">Cek NIM Pemilih di Pintu</h3>
                            <p class="text-sm text-[#5F6368] mt-0.5">Ketik NIM mahasiswa TI (atau scan barcode KTM), lalu tekan Enter.</p>
                        </div>
                    </div>

                    <div x-show="phase !== 'voting'" x-cloak
                        class="rounded-2xl border p-4 text-sm font-semibold"
                        :class="phase === 'ended' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-amber-50 border-amber-200 text-amber-900'">
                        <span x-text="phase === 'ended'
                            ? 'Masa pemungutan suara telah berakhir. Cek NIM, pembukaan bilik TPS, dan QR Fast-Lane otomatis dinonaktifkan.'
                            : 'Pemungutan suara belum dimulai. Fitur TPS & bilik suara baru dapat digunakan saat jadwal voting berlangsung.'"></span>
                    </div>

                    <div class="space-y-3" :class="phase !== 'voting' ? 'opacity-50 pointer-events-none select-none' : ''">
                        <form @submit.prevent="lookupVoter()"
                            class="flex items-center gap-2 p-2 pl-5 rounded-[22px] bg-[#F2ECE0] border-[1.5px] border-[#DDD4C0] focus-within:border-[#0B2538] focus-within:ring-4 focus-within:ring-[#0B2538]/10 transition">
                            <svg class="w-5 h-5 text-[#5F6368] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <circle cx="11" cy="11" r="8" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3" />
                            </svg>
                            <input type="text" x-model="searchNim" x-ref="nimInput" :disabled="phase !== 'voting'" autofocus
                                placeholder="Masukkan 12 digit NIM"
                                class="flex-1 min-w-0 h-12 bg-transparent border-0 text-lg sm:text-xl font-mono tracking-wider text-[#0B2538] focus:outline-none">
                            <button type="submit" :disabled="lookingUp || phase !== 'voting'"
                                class="h-12 px-6 rounded-[16px] bg-[#8C2518] hover:bg-[#821528] disabled:opacity-60 text-white text-sm font-bold cursor-pointer transition shrink-0">
                                <span x-show="!lookingUp">Cek NIM</span>
                                <span x-show="lookingUp" x-cloak>Mencari...</span>
                            </button>
                        </form>

                        <!-- 12-tick digit progress bar -->
                        <div class="flex items-center gap-3.5">
                            <div aria-hidden="true" class="flex-1 flex gap-1">
                                <template x-for="idx in 12" :key="'tick-' + idx">
                                    <span class="flex-1 h-1 rounded-full transition-colors"
                                        :class="(searchNim || '').replace(/\D/g, '').length >= idx ? 'bg-[#0B2538]' : 'bg-[#DDD4C0]'"></span>
                                </template>
                            </div>
                            <span class="font-mono text-xs text-[#5F6368] shrink-0">
                                <span x-text="(searchNim || '').replace(/\D/g, '').length"></span> / 12 digit
                            </span>
                        </div>
                        <div class="text-xs text-[#5F6368]">
                            Contoh: <span class="font-mono text-[#0B2538]">242410102056</span>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div x-show="!lookupResult && !lookupError"
                        class="flex-1 min-h-[190px] p-6 rounded-[24px] border-[1.5px] border-dashed border-[#DDD4C0] flex flex-col items-center justify-center gap-2.5 text-center">
                        <span aria-hidden="true" class="w-12 h-12 rounded-full bg-[#F2ECE0] text-[#0B2538] flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                <circle cx="9" cy="11" r="2" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 16c.5-1.5 1.8-2 3.5-2s3 .5 3.5 2M15 10h3M15 14h3" />
                            </svg>
                        </span>
                        <div class="text-base font-bold text-[#0B2538]">Belum ada NIM yang dicek</div>
                        <div class="max-w-xs text-xs text-[#5F6368] leading-relaxed">
                            Hasil pengecekan akan muncul di sini setelah NIM dimasukkan dan Enter ditekan.
                        </div>
                    </div>

                    <!-- Lookup Error -->
                    <div x-show="lookupError" x-cloak
                        class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm font-semibold text-red-800"
                        x-text="lookupError">
                    </div>

                    <!-- Lookup Result Card -->
                    <template x-if="lookupResult">
                        <div class="rounded-[24px] border p-5 space-y-4"
                            :class="lookupResult.voter?.has_voted ? 'bg-red-50/70 border-red-300' : 'bg-[#F6F7F9] border-[#E6E9EE]'">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368]">Identitas Mahasiswa</div>
                                    <div class="text-lg font-extrabold text-[#0B2538] mt-0.5" x-text="lookupResult.student?.name"></div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs font-mono font-bold text-[#5F6368] mt-1">
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#E6E9EE] text-[#0B2538]" x-text="'NIM ' + (lookupResult.student?.nim || '-')"></span>
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#E6E9EE]" x-text="'Angkatan ' + (lookupResult.student?.angkatan || '-')"></span>
                                    </div>
                                </div>

                                <div class="flex flex-col items-end gap-1.5">
                                    <template x-if="lookupResult.voter">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold"
                                            :class="lookupResult.voter.voting_mode === 'offline' ? 'bg-amber-100 text-amber-900' : 'bg-sky-100 text-sky-900'"
                                            x-text="'Terdaftar: ' + lookupResult.voter.voting_mode_label"></span>
                                    </template>
                                    <template x-if="!lookupResult.registered">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                                            TI Aktif (Siap Didaftarkan Otomatis)
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <!-- Case 1: Already Voted -->
                            <template x-if="lookupResult.voter?.has_voted">
                                <div class="rounded-2xl bg-red-600 text-white p-4 text-center space-y-1">
                                    <div class="text-sm font-extrabold tracking-wide">DITOLAK - SUDAH MEMILIH</div>
                                    <div class="text-xs opacity-95">
                                        NIM ini sudah menggunakan hak pilihnya pada
                                        <strong x-text="lookupResult.voter.voted_at"></strong>
                                        (<span x-text="lookupResult.voter.vote_channel === 'kiosk' ? 'Bilik TPS' : 'Online'"></span>).
                                    </div>
                                </div>
                            </template>

                            <!-- Case 2: Eligible & Has Not Voted -->
                            <template x-if="!lookupResult.voter?.has_voted">
                                <div class="space-y-4 pt-3 border-t border-[#E3E7ED]">
                                    <div x-show="lookupResult.eligibility_warning" x-cloak
                                        class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs font-semibold text-amber-900"
                                        x-text="lookupResult.eligibility_warning"></div>

                                    <div>
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368] mb-2">
                                            2A. Masuk Bilik Laptop (Zero Kertas)
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <template x-for="kiosk in kiosks" :key="'btn-' + kiosk.id">
                                                <button type="button"
                                                    @click="unlockKiosk(kiosk)"
                                                    :disabled="unlocking || kiosk.has_active_session || phase !== 'voting'"
                                                    class="px-4 py-3 rounded-2xl text-left border transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                                    :class="kiosk.is_online && !kiosk.has_active_session
                                                        ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-700 shadow-xs'
                                                        : 'bg-white text-[#0B2538] border-[#DDD4C0]'">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="font-bold text-sm" x-text="'Buka ' + kiosk.name"></span>
                                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full"
                                                            :class="kiosk.is_online ? 'bg-black/15' : 'bg-red-100 text-red-700'"
                                                            x-text="kiosk.has_active_session ? 'Dipakai (' + kiosk.remaining_seconds + 'd)' : (kiosk.is_online ? 'Online' : 'Offline')"></span>
                                                    </div>
                                                    <div class="text-[11px] opacity-85 mt-0.5"
                                                        x-text="kiosk.has_active_session ? 'Sedang dipakai NIM ' + kiosk.active_nim : 'Aktifkan bilik 90 detik tanpa token'"></div>
                                                </button>
                                            </template>
                                        </div>
                                        <p x-show="phase !== 'voting'" x-cloak class="text-[11px] text-amber-700 font-semibold mt-1.5">
                                            * Bilik hanya dapat dibuka ketika jadwal pemungutan suara sedang berlangsung.
                                        </p>
                                    </div>

                                    <!-- Fast-Lane QR Fallback when registered -->
                                    <template x-if="lookupResult.voter?.fast_lane_url && phase === 'voting'">
                                        <div class="pt-3 border-t border-[#E3E7ED] flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <div class="text-xs font-bold text-[#0B2538]">2B. Jalur Cepat HP (Saat Antrian Penuh)</div>
                                                <div class="text-[11px] text-[#5F6368]">Scan QR agar pemilih langsung coblos di HP tanpa antri bilik.</div>
                                            </div>
                                            <button type="button" @click="openQrModal()"
                                                class="px-4 py-2 rounded-full bg-[#0B2538] hover:bg-[#132f4f] text-white text-xs font-bold cursor-pointer">
                                                QR Fast-Lane
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Right: Live Kiosk Monitor & Add Booth -->
            <div class="lg:col-span-5 flex">
                <div class="w-full bg-white rounded-[32px] p-7 sm:p-8 shadow-[0_1px_2px_rgba(11,32,56,0.04),0_18px_40px_-26px_rgba(11,32,56,0.22)] flex flex-col gap-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-xl font-extrabold text-[#0B2538] tracking-tight">Monitor Bilik Suara Live</h3>
                            <p class="text-sm text-[#5F6368] mt-0.5">Status koneksi laptop bilik diperbarui otomatis.</p>
                        </div>
                        <span class="shrink-0 inline-flex items-center h-7 px-3 rounded-full bg-[#F2ECE0] text-xs font-semibold text-[#5F6368]"
                            x-text="kiosks.length + ' bilik'"></span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="kiosk in kiosks" :key="'card-' + kiosk.id">
                            <article class="flex flex-wrap gap-4 p-4 rounded-[24px] border transition"
                                :class="kiosk.has_tamper_alert ? 'bg-[#F9ECEA] border-[#8C2518]' : 'bg-[#F6F7F9] border-[#E6E9EE]'">
                                <div class="w-24 shrink-0 py-3 rounded-[16px] bg-white border-[1.5px] border-dashed border-[#DDD4C0] flex flex-col items-center justify-center gap-1">
                                    <span class="text-[10px] font-bold tracking-[0.14em] text-[#5F6368]">PIN PAIR</span>
                                    <span class="font-mono text-2xl font-bold tracking-wider text-[#0B2538]" x-text="kiosk.pairing_pin"></span>
                                </div>

                                <div class="flex-1 min-w-[180px] flex flex-col justify-between gap-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-lg font-extrabold text-[#0B2538]" x-text="kiosk.name"></h4>
                                        <span class="inline-flex items-center gap-1.5 h-7 px-3 rounded-full text-xs font-bold"
                                            :class="kiosk.has_tamper_alert ? 'bg-[#8C2518] text-white animate-pulse' : (kiosk.has_active_session ? 'bg-amber-100 text-amber-800' : (kiosk.is_online ? 'bg-emerald-100 text-emerald-700' : 'bg-[#8C2518]/10 text-[#8C2518]'))">
                                            <span class="w-2 h-2 rounded-full"
                                                :class="kiosk.has_tamper_alert ? 'bg-white' : (kiosk.has_active_session ? 'bg-amber-500 animate-pulse' : (kiosk.is_online ? 'bg-emerald-500' : 'bg-[#8C2518]'))"></span>
                                            <span x-text="kiosk.has_tamper_alert ? 'Peringatan!' : (kiosk.has_active_session ? 'Dipakai (' + kiosk.remaining_seconds + 'd)' : (kiosk.is_online ? 'Terhubung' : 'Terputus'))"></span>
                                        </span>
                                    </div>

                                    <div x-show="kiosk.has_tamper_alert" x-cloak
                                        class="rounded-xl bg-white/90 border border-[#8C2518]/30 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-bold text-[#8C2518]" x-text="(kiosk.tamper_reason || 'Keluar layar') + ' (' + (kiosk.tamper_alert_label || '') + ')'"></span>
                                        <button type="button" @click="clearTamper(kiosk)"
                                            class="px-2.5 py-1 rounded-full bg-[#0B2538] text-white text-[11px] font-bold cursor-pointer">
                                            Tandai Aman
                                        </button>
                                    </div>

                                    <div class="text-xs text-[#5F6368]">
                                        <span x-text="kiosk.has_active_session ? ('Dipakai NIM ' + kiosk.active_nim) : kiosk.last_seen_label"></span>
                                    </div>

                                    <!-- Link Bilik Terisolasi (Tanpa Login Dashboard) -->
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button" @click="copyStandaloneUrl(kiosk)"
                                            class="inline-flex items-center gap-1 h-7 px-2.5 rounded-full bg-white border border-[#DDD4C0] hover:border-[#0B2538] text-[11px] font-bold text-[#0B2538] cursor-pointer transition">
                                            <span x-text="copiedKey === 'url-' + kiosk.id ? 'Link Tersalin ✓' : 'Salin Link Tanpa Login'"></span>
                                        </button>
                                        <button type="button" @click="copyKioskCommand(kiosk)"
                                            class="inline-flex items-center gap-1 h-7 px-2.5 rounded-full bg-white border border-[#DDD4C0] hover:border-[#0B2538] text-[11px] font-bold text-[#0B2538] cursor-pointer transition">
                                            <span x-text="copiedKey === 'cmd-' + kiosk.id ? 'Cmd Tersalin ✓' : 'Cmd Chrome --kiosk'"></span>
                                        </button>
                                        <button type="button" @click="rotateToken(kiosk)"
                                            class="inline-flex items-center gap-1 h-7 px-2.5 rounded-full bg-transparent hover:bg-[#DDD4C0]/40 text-[11px] font-semibold text-[#5F6368] hover:text-[#0B2538] cursor-pointer transition">
                                            Ganti Link
                                        </button>
                                    </div>

                                    <div class="h-px bg-[#E3E7ED]"></div>

                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs text-[#5F6368]">
                                            Suara terakhir: <strong class="text-[#0B2538]" x-text="kiosk.last_voted_label"></strong>
                                        </span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" x-show="kiosk.has_active_session" x-cloak
                                                @click="forceLock(kiosk)"
                                                class="h-8 px-3 rounded-full bg-[#8C2518] hover:bg-[#821528] text-white text-xs font-bold cursor-pointer">
                                                Kunci Paksa
                                            </button>
                                            <template x-if="phase === 'voting'">
                                                <a :href="kioskBaseUrl + '&kiosk=' + kiosk.id" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 h-8 px-3.5 rounded-full bg-white border-[1.5px] border-[#DDD4C0] hover:border-[#0B2538] text-xs font-semibold text-[#0B2538]">
                                                    <span>Buka Layar</span>
                                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10v10M7 17 17 7" />
                                                    </svg>
                                                </a>
                                            </template>
                                            <form x-show="kiosks.length > 1 && !kiosk.has_active_session" x-cloak
                                                :action="lockBaseUrl + '/' + kiosk.id" method="POST"
                                                data-confirm="Hapus bilik ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-1 h-8 px-2.5 rounded-full text-xs font-semibold text-[#8C2518] hover:bg-[#8C2518]/10 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    <!-- Tambah Bilik Cadangan -->
                    <div class="mt-auto pt-2 space-y-2">
                        <form method="POST" action="{{ route('dashboard.admin.elections.tps.kiosks.store', $election) }}"
                            class="flex flex-wrap gap-2.5">
                            @csrf
                            <input type="text" name="name" value="{{ old('name', 'Bilik '.($kiosks->count() + 1)) }}" required
                                placeholder="Bilik {{ $kiosks->count() + 1 }}"
                                class="flex-1 min-w-[160px] h-11 px-4 rounded-[16px] border-[1.5px] border-[#DDD4C0] bg-white text-sm text-[#0B2538] focus:border-[#0B2538] focus:outline-none">
                            <button type="submit"
                                class="h-11 px-5 rounded-[16px] bg-[#0B2538] hover:bg-[#132f4f] text-white text-xs font-bold cursor-pointer shrink-0 transition">
                                + Bilik Cadangan
                            </button>
                        </form>
                        @error('name')
                            <p class="text-xs font-semibold text-[#8C2518]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal QR Fast-Lane -->
        <div x-show="qrModalOpen" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B2538]/65 backdrop-blur-[3px] p-4">
            <div @click.away="qrModalOpen = false" class="bg-white rounded-[32px] border border-[#DDD4C0]/70 shadow-2xl max-w-sm w-full p-7 text-center space-y-5">
                <div class="flex items-center justify-between">
                    <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[11px]">QR Fast-Lane</span>
                    <button type="button" @click="qrModalOpen = false"
                        class="w-9 h-9 rounded-full bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] flex items-center justify-center font-bold cursor-pointer transition">✕</button>
                </div>
                <div>
                    <h4 class="font-display text-xl font-bold text-[#102332]" x-text="lookupResult?.student?.name"></h4>
                    <p class="text-xs font-mono font-semibold text-[#5F6368] mt-0.5" x-text="'NIM: ' + (lookupResult?.voter?.nim || '')"></p>
                </div>
                <div class="flex flex-col items-center justify-center p-4 bg-[#FAF5EB] rounded-2xl border border-[#DDD4C0]/70 min-h-[240px]">
                    <canvas x-ref="qrCanvas" x-show="!qrFallbackText" class="rounded-lg max-w-full"></canvas>
                    <div x-show="qrFallbackText" x-cloak class="text-xs text-[#5F6368] space-y-2 text-center px-2">
                        <p class="font-bold">QR tidak dapat dirender, gunakan token langsung:</p>
                        <div class="text-2xl font-mono font-black tracking-widest text-[#8C2518]" x-text="lookupResult?.voter?.token"></div>
                    </div>
                </div>
                <p class="text-xs text-[#5F6368] leading-relaxed">
                    Minta pemilih scan QR ini dari kamera HP-nya untuk langsung memilih tanpa antri bilik laptop.
                </p>
                <div class="flex items-center justify-center gap-2.5 pt-2 border-t border-[#F2ECE0]">
                    <button type="button" @click="copyFastLaneUrl()" class="dash-btn dash-btn-soft dash-btn-sm px-4 py-2">
                        <span x-text="copiedFastLane ? 'Link Tersalin ✓' : 'Salin Link Vote'"></span>
                    </button>
                    <button type="button" @click="qrModalOpen = false" class="dash-btn dash-btn-secondary dash-btn-sm px-5 py-2">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function tpsOperator(config) {
                return {
                    lockBaseUrl: config.lockBaseUrl,
                    kioskBaseUrl: config.kioskBaseUrl,
                    phase: config.initialPhase,
                    stats: config.initialStats,
                    kiosks: config.initialKiosks,
                    searchNim: '',
                    lookingUp: false,
                    unlocking: false,
                    lookupResult: null,
                    lookupError: '',
                    actionAlert: null,
                    qrModalOpen: false,
                    qrFallbackText: false,
                    copiedFastLane: false,
                    copiedKey: null,
                    lastTamperSignature: '',
                    pollTimer: null,

                    init() {
                        this.lastTamperSignature = this.buildTamperSignature(this.kiosks);
                        this.pollTimer = setInterval(() => this.refreshStatus(), 2500);
                    },

                    buildTamperSignature(list) {
                        return (list || [])
                            .filter(k => k.has_tamper_alert)
                            .map(k => k.id + ':' + (k.tamper_count || 0))
                            .join('|');
                    },

                    playAlertChime() {
                        try {
                            const ctx = new (window.AudioContext || window.webkitAudioContext)();
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'triangle';
                            osc.frequency.setValueAtTime(780, ctx.currentTime);
                            gain.gain.setValueAtTime(0.16, ctx.currentTime);
                            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.25);
                            osc.connect(gain);
                            gain.connect(ctx.destination);
                            osc.start();
                            osc.stop(ctx.currentTime + 0.25);
                        } catch (_) {}
                    },

                    async refreshStatus() {
                        try {
                            const res = await fetch(config.statusUrl, {
                                headers: { 'Accept': 'application/json' },
                            });
                            if (!res.ok) return;
                            const data = await res.json();
                            const nextSig = this.buildTamperSignature(data.kiosks);
                            if (nextSig !== '' && nextSig !== this.lastTamperSignature) {
                                this.playAlertChime();
                            }
                            this.lastTamperSignature = nextSig;
                            this.phase = data.phase;
                            this.stats = data.stats;
                            this.kiosks = data.kiosks;
                        } catch (_) {}
                    },

                    async clearTamper(kiosk) {
                        try {
                            const res = await fetch(config.lockBaseUrl + '/' + kiosk.id + '/clear-tamper', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': config.csrfToken,
                                },
                            });
                            const data = await res.json();
                            this.actionAlert = { type: res.ok ? 'success' : 'error', message: data.message || '' };
                            await this.refreshStatus();
                        } catch (_) {}
                    },

                    async rotateToken(kiosk) {
                        try {
                            const res = await fetch(config.lockBaseUrl + '/' + kiosk.id + '/rotate-token', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': config.csrfToken,
                                },
                            });
                            const data = await res.json();
                            this.actionAlert = { type: res.ok ? 'success' : 'error', message: data.message || '' };
                            await this.refreshStatus();
                        } catch (_) {}
                    },

                    async copyStandaloneUrl(kiosk) {
                        if (!kiosk.standalone_url) return;
                        await navigator.clipboard.writeText(kiosk.standalone_url);
                        this.copiedKey = 'url-' + kiosk.id;
                        setTimeout(() => { if (this.copiedKey === 'url-' + kiosk.id) this.copiedKey = null; }, 2000);
                    },

                    async copyKioskCommand(kiosk) {
                        if (!kiosk.standalone_url) return;
                        const cmd = 'chrome --kiosk --incognito --disable-pinch --overscroll-history-navigation=0 "' + kiosk.standalone_url + '"';
                        await navigator.clipboard.writeText(cmd);
                        this.copiedKey = 'cmd-' + kiosk.id;
                        setTimeout(() => { if (this.copiedKey === 'cmd-' + kiosk.id) this.copiedKey = null; }, 2000);
                    },

                    async lookupVoter() {
                        const nim = this.searchNim.trim();
                        if (!nim) return;

                        this.lookingUp = true;
                        this.lookupError = '';
                        this.lookupResult = null;

                        try {
                            const res = await fetch(config.lookupUrl + '?nim=' + encodeURIComponent(nim), {
                                headers: { 'Accept': 'application/json' },
                            });
                            const data = await res.json();
                            if (!res.ok || !data.ok) {
                                this.lookupError = data.message || 'NIM tidak ditemukan atau tidak memenuhi syarat.';
                            } else {
                                this.lookupResult = data;
                            }
                        } catch (_) {
                            this.lookupError = 'Gagal menghubungi server. Periksa koneksi internet.';
                        } finally {
                            this.lookingUp = false;
                        }
                    },

                    async unlockKiosk(kiosk) {
                        const nim = this.lookupResult?.student?.nim;
                        if (!nim) return;

                        this.unlocking = true;
                        this.actionAlert = null;

                        try {
                            const res = await fetch(config.unlockUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': config.csrfToken,
                                },
                                body: JSON.stringify({
                                    kiosk_id: kiosk.id,
                                    nim: nim,
                                }),
                            });
                            const data = await res.json();
                            this.actionAlert = {
                                type: res.ok && data.ok ? 'success' : 'error',
                                message: data.message || 'Gagal membuka bilik.',
                            };
                            if (res.ok && data.ok) {
                                this.lookupResult = null;
                                this.searchNim = '';
                                this.$nextTick(() => this.$refs.nimInput?.focus());
                            }
                            await this.refreshStatus();
                        } catch (_) {
                            this.actionAlert = { type: 'error', message: 'Gagal menghubungi server.' };
                        } finally {
                            this.unlocking = false;
                        }
                    },

                    async forceLock(kiosk) {
                        try {
                            const res = await fetch(config.lockBaseUrl + '/' + kiosk.id + '/lock', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': config.csrfToken,
                                },
                            });
                            const data = await res.json();
                            this.actionAlert = { type: res.ok ? 'success' : 'error', message: data.message || '' };
                            await this.refreshStatus();
                        } catch (_) {}
                    },

                    openQrModal() {
                        const url = this.lookupResult?.voter?.fast_lane_url;
                        if (!url) return;

                        this.qrModalOpen = true;
                        this.copiedFastLane = false;
                        this.qrFallbackText = false;

                        this.$nextTick(() => {
                            const canvas = this.$refs.qrCanvas;
                            if (window.QRCode && canvas) {
                                window.QRCode.toCanvas(canvas, url, { width: 220, margin: 2 }, (err) => {
                                    if (err) this.qrFallbackText = true;
                                });
                            } else {
                                this.qrFallbackText = true;
                            }
                        });
                    },

                    async copyFastLaneUrl() {
                        const url = this.lookupResult?.voter?.fast_lane_url;
                        if (!url) return;
                        await navigator.clipboard.writeText(url);
                        this.copiedFastLane = true;
                        setTimeout(() => { this.copiedFastLane = false; }, 2000);
                    },
                };
            }
        </script>
    @endpush
</x-dashboard.layout>
