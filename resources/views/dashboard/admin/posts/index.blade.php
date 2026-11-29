<x-dashboard.layout title="Berita / Blog" header="Manajemen Berita">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-dashboard.stat-card label="Total Berita" :value="$counts['all']" accent="navy" />
        <x-dashboard.stat-card label="Terbit (Publish)" :value="$counts['published']" accent="green" />
        <x-dashboard.stat-card label="Draft" :value="$counts['draft']" accent="amber" />
    </div>

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <form method="GET" action="{{ route('dashboard.admin.posts.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul berita..."
                class="w-full sm:w-64 dash-input py-2">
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

        <a href="{{ route('dashboard.admin.posts.create') }}" class="dash-btn dash-btn-primary">
            + Tambah Berita
        </a>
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
                <tbody class="divide-y divide-slate-100">
                    @forelse ($posts as $post)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="font-bold text-[#002F49]">{{ $post->title }}</div>
                                <div class="text-xs text-slate-500">{{ $post->created_at?->format('d M Y') }}</div>
                            </td>
                            <td class="dash-td text-slate-600">{{ $post->category?->name ?? '-' }}</td>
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
                            <td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada berita.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$posts" />
</x-dashboard.layout>
