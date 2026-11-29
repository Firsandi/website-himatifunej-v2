<x-dashboard.layout title="Berita / Blog" header="Manajemen Berita">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-dashboard.stat-card label="Total Berita" :value="$counts['all']" accent="navy" />
        <x-dashboard.stat-card label="Terbit (Publish)" :value="$counts['published']" accent="green" />
        <x-dashboard.stat-card label="Draft" :value="$counts['draft']" accent="amber" />
    </div>

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <form method="GET" action="{{ route('dashboard.admin.posts.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul berita..."
                class="rounded-xl border border-slate-300 px-4 py-2 text-sm bg-white">
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Status</option>
                <option value="1" @selected($statusFilter === '1')>Published</option>
                <option value="0" @selected($statusFilter === '0')>Draft</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-bold cursor-pointer">Filter</button>
        </form>

        <a href="{{ route('dashboard.admin.posts.create') }}"
            class="px-4 py-2.5 rounded-xl bg-[#910E19] text-white text-sm font-bold">+ Tambah Berita</a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Judul</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($posts as $post)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">{{ $post->title }}</div>
                                <div class="text-xs text-slate-500">{{ $post->created_at?->format('d M Y') }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $post->category?->name ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $post->status === \App\Enums\PostStatus::Published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $post->status?->label() }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.posts.edit', $post) }}"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">Edit</a>
                                <form action="{{ route('dashboard.admin.posts.destroy', $post) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Hapus berita ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada berita.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$posts" />
</x-dashboard.layout>
