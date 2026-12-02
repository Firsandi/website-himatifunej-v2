<x-dashboard.layout title="Berita / Blog" header="Manajemen Berita">
    <x-dashboard.page-header
        eyebrow="Publikasi"
        title="Berita & Blog"
        description="Tulis artikel, press release kegiatan, serta kelola publikasi berita HIMATIF.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.posts.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Berita
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-dashboard.stat-card label="Total Berita" :value="$counts['all']" accent="navy" />
        <x-dashboard.stat-card label="Terbit (Publish)" :value="$counts['published']" accent="emerald" />
        <x-dashboard.stat-card label="Draft" :value="$counts['draft']" accent="amber" />
    </div>

    <div class="dash-card p-4 mb-5">
        <form method="GET" action="{{ route('dashboard.admin.posts.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul berita..."
                class="flex-1 min-w-[220px] dash-input py-2">
            <select name="status" class="dash-select py-2">
                <option value="">Semua Status</option>
                <option value="1" @selected($statusFilter === '1')>Published</option>
                <option value="0" @selected($statusFilter === '0')>Draft</option>
            </select>
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Filter</button>
            @if ($search !== '' || $statusFilter !== '')
                <a href="{{ route('dashboard.admin.posts.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>
    </div>

    <div class="dash-table-wrap">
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
                                    onsubmit="return confirm('Hapus berita ini?')">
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
