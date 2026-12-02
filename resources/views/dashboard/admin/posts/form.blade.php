<x-dashboard.layout :title="$post->exists ? 'Edit Berita' : 'Tambah Berita'" :header="$post->exists ? 'Edit Berita' : 'Tambah Berita'">
    <form action="{{ $post->exists ? route('dashboard.admin.posts.update', $post) : route('dashboard.admin.posts.store') }}"
        method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-5">
            <div>
                <label for="input-title" class="block text-sm font-bold text-[#102332] mb-1.5">Judul Berita</label>
                <input id="input-title" type="text" name="title" value="{{ old('title', $post->title) }}" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Konten Berita</label>
                @include('dashboard.admin.posts._import-panel')
                <textarea name="body" id="post-body-editor" rows="10"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('body', $post->body) }}</textarea>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 space-y-5 h-fit">
            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Banner Berita</label>
                @if ($post->photo)
                    <img src="{{ asset('storage/' . $post->photo) }}" alt="{{ $post->title }}"
                        class="w-full h-40 object-cover rounded-xl mb-3 border border-[#DDD4C0]/70">
                @endif
                <x-dashboard.file-input name="photo" accept="image/*" button-label="Pilih Banner" hint="JPG/PNG/WebP maks 2 MB" />
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Kategori</label>
                <select name="category_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Status Publikasi</label>
                <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="1" @selected((string) old('status', $post->status?->value ?? 1) === '1')>Publish</option>
                    <option value="0" @selected((string) old('status', $post->status?->value ?? 1) === '0')>Draft</option>
                </select>
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))
                    class="rounded border-slate-300 text-[#8C2518]">
                <span>Jadikan Featured Post</span>
            </label>

            <div class="pt-2 flex flex-col gap-2">
                <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">
                    Simpan Berita
                </button>
                <a href="{{ route('dashboard.admin.posts.index') }}"
                    class="w-full text-center px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">
                    Kembali
                </a>
            </div>
        </div>
    </form>

    @push('scripts')
        @include('dashboard.admin.posts._editor-scripts')
    @endpush
</x-dashboard.layout>
