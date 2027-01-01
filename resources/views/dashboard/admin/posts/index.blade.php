<x-dashboard.layout title="Berita" header="Berita">
    <x-dashboard.page-header
        eyebrow="Berita & Web"
        title="Berita"
        help="posts"
        description="Tulis artikel, press release kegiatan, serta kelola publikasi berita HIMATIF.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.posts.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Berita
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-3 gap-2.5 sm:gap-4 mb-5 sm:mb-6">
        <x-dashboard.stat-card label="Total Berita" :value="$counts['all']" accent="navy" />
        <x-dashboard.stat-card label="Terbit" :value="$counts['published']" accent="emerald" />
        <x-dashboard.stat-card label="Draf" :value="$counts['draft']" accent="amber" />
    </div>

    <x-dashboard.filter-bar
        :action="route('dashboard.admin.posts.index')"
        :search-value="$search"
        search-placeholder="Cari judul berita..."
        :reset-url="route('dashboard.admin.posts.index')"
        :active-count="$statusFilter !== '' ? 1 : 0">
        <div>
            <label class="dash-label">Status Publikasi</label>
            <select name="status" class="dash-select w-full">
                <option value="">Semua Status</option>
                <option value="1" @selected($statusFilter === '1')>Terbit</option>
                <option value="0" @selected($statusFilter === '0')>Draf</option>
            </select>
        </div>
    </x-dashboard.filter-bar>

    <!-- Mobile Stacked Cards (< md) -->
    <div class="md:hidden space-y-3 mb-4">
        @forelse ($posts as $post)
            <div class="dash-card p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-[#0B2538] leading-snug">{{ $post->title }}</div>
                        <div class="text-[11px] text-[#5F6368] mt-0.5">
                            {{ $post->category?->name ?? 'Tanpa Kategori' }} | {{ $post->created_at?->format('d M Y') }}
                        </div>
                    </div>
                    <span class="dash-badge shrink-0 {{ $post->status === \App\Enums\PostStatus::Published ? 'dash-badge-success' : 'dash-badge-warning' }}">
                        {{ $post->status?->label() }}
                    </span>
                </div>
                <div class="pt-2 border-t border-[#F2ECE0] flex items-center justify-end gap-1.5">
                    <a href="{{ route('dashboard.admin.posts.edit', $post) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                    <form action="{{ route('dashboard.admin.posts.destroy', $post) }}" method="POST" class="inline"
                        data-confirm="Hapus berita ini?">
                        @csrf @method('DELETE')
                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada berita.</div>
        @endforelse
    </div>

    <div class="hidden md:block dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Judul</th>
                        <th class="dash-th">Kategori</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($posts as $post)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="font-bold text-[#0B2538]">{{ $post->title }}</div>
                                <div class="text-xs text-[#5F6368]">{{ $post->created_at?->format('d M Y') }}</div>
                            </td>
                            <td class="dash-td text-[#5F6368]">{{ $post->category?->name ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $post->status === \App\Enums\PostStatus::Published ? 'dash-badge-success' : 'dash-badge-warning' }}">
                                    {{ $post->status?->label() }}
                                </span>
                            </td>
                            <td class="dash-td text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.posts.edit', $post) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form action="{{ route('dashboard.admin.posts.destroy', $post) }}" method="POST" class="inline"
                                    data-confirm="Hapus berita ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-[#5F6368]">Belum ada berita.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$posts" />
</x-dashboard.layout>
