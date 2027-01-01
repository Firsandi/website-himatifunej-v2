<x-dashboard.layout title="Kategori Berita" header="Kategori Berita">
    <x-dashboard.page-header
        eyebrow="Publikasi"
        title="Kategori Berita"
        help="categories"
        description="Kelola taksonomi kategori artikel untuk memudahkan pembaca di halaman blog HIMATIF." />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="dash-card rounded-[32px] p-7 h-fit">
            <h3 class="font-display text-xl font-bold text-[#102332] mb-4">Tambah Kategori Baru</h3>
            <form action="{{ route('dashboard.admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="dash-label">Nama Kategori *</label>
                    <input type="text" name="name" required placeholder="Contoh: Kegiatan, Prestasi" class="dash-input">
                </div>
                <button type="submit" class="w-full dash-btn dash-btn-primary">Simpan Kategori</button>
            </form>
        </div>

        <div class="lg:col-span-2 dash-card rounded-[32px] p-7">
            <h3 class="font-display text-xl font-bold text-[#102332] mb-4">Daftar Kategori Aktif</h3>
            <div class="space-y-3">
                @forelse ($categories as $category)
                    <div class="rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0]/60 px-5 py-3.5 flex items-center justify-between gap-4">
                        <span class="font-semibold text-[#102332]">{{ $category->name }}</span>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <span class="dash-badge dash-badge-info">{{ $category->posts_count }} berita</span>
                            <form action="{{ route('dashboard.admin.categories.destroy', $category) }}" method="POST"
                                data-confirm="Hapus kategori ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-[#5F6368] text-sm">Belum ada kategori berita.</div>
                @endforelse
            </div>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$categories" />
</x-dashboard.layout>
