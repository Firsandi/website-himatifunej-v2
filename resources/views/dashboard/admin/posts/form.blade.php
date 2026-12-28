<x-dashboard.layout :title="$post->exists ? 'Edit Berita' : 'Tambah Berita'" :header="$post->exists ? 'Edit Berita' : 'Tambah Berita'">
    <style>
        .post-editor-shell .ck.ck-editor {
            width: 100%;
            max-width: 100%;
        }
        .post-editor-shell .ck.ck-toolbar {
            border-color: #DDD4C0 !important;
            background: #FAF5EB !important;
            border-radius: 14px 14px 0 0 !important;
            padding: 6px 8px !important;
        }
        .post-editor-shell .ck.ck-toolbar > .ck-toolbar__items {
            flex-wrap: wrap !important;
            gap: 2px;
        }
        .post-editor-shell .ck.ck-editor__main > .ck-editor__editable {
            min-height: 420px;
            max-height: none;
            border-color: #DDD4C0 !important;
            border-radius: 0 0 14px 14px !important;
            padding: 16px 20px !important;
            font-size: 0.95rem;
            line-height: 1.75;
            color: #102332;
            background: #FFFFFF;
        }
        .post-editor-shell .ck.ck-editor__main > .ck-editor__editable:focus {
            border-color: #0B2538 !important;
            box-shadow: 0 0 0 3px rgba(11, 37, 56, 0.08) !important;
        }
        .post-editor-shell .ck.ck-editor__main > .ck-editor__editable p {
            margin-top: 0 !important;
            margin-bottom: 0.2em !important;
            line-height: 1.7;
        }
        /* Interactive Per-Paragraph Horizontal Ruler (Google Docs / Word style) */
        .post-editor-ruler {
            position: relative;
            height: 28px;
            background: #F5EFE2;
            border-left: 1px solid #DDD4C0;
            border-right: 1px solid #DDD4C0;
            border-bottom: 1px solid #DDD4C0;
            overflow: visible;
            user-select: none;
            touch-action: none;
        }
        .post-editor-ruler-ticks {
            position: absolute;
            inset: 0;
            pointer-events: none;
        }
        .post-editor-ruler-shade {
            position: absolute;
            top: 0;
            bottom: 0;
            background: rgba(11, 37, 56, 0.08);
            pointer-events: none;
        }
        .post-editor-ruler-handle {
            position: absolute;
            width: 16px;
            transform: translateX(-50%);
            cursor: ew-resize;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 4;
        }
        /* Top bar: First-Line Indent (Awal Paragraf Menjorok) */
        .post-editor-ruler-handle.handle-first {
            top: 1px;
            height: 11px;
            z-index: 5;
        }
        .post-editor-ruler-handle.handle-first::before {
            content: '';
            width: 11px;
            height: 6px;
            background: #8C2518;
            border: 1.5px solid #FFFFFF;
            border-radius: 2px;
            box-shadow: 0 1px 2px rgba(11, 37, 56, 0.35);
            transition: transform 0.12s ease;
        }
        /* Bottom triangle: Left / Right Paragraph Margin */
        .post-editor-ruler-handle.handle-left,
        .post-editor-ruler-handle.handle-right {
            bottom: 1px;
            height: 13px;
        }
        .post-editor-ruler-handle.handle-left::before,
        .post-editor-ruler-handle.handle-right::before {
            content: '';
            width: 0;
            height: 0;
            border-left: 6px solid transparent;
            border-right: 6px solid transparent;
            border-bottom: 9px solid #0B2538;
            filter: drop-shadow(0 1px 1px rgba(11, 37, 56, 0.25));
            transition: transform 0.12s ease, border-bottom-color 0.12s ease;
        }
        .post-editor-ruler-handle:hover::before,
        .post-editor-ruler-handle.is-dragging::before {
            transform: scale(1.18);
        }
        .post-editor-ruler-handle.handle-left.is-dragging::before,
        .post-editor-ruler-handle.handle-right.is-dragging::before {
            border-bottom-color: #8C2518;
        }
        .post-editor-ruler-tooltip {
            position: absolute;
            top: -26px;
            transform: translateX(-50%);
            background: #0B2538;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            white-space: nowrap;
            pointer-events: none;
            z-index: 10;
            display: none;
        }
        .post-editor-ruler-tooltip.is-visible {
            display: block;
        }
        .post-editor-shell.is-fullscreen .post-editor-ruler {
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
        }
        .post-editor-shell.is-fullscreen {
            position: fixed;
            inset: 0;
            z-index: 90;
            background: #FAF5EB;
            padding: 16px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        .post-editor-shell.is-fullscreen .ck.ck-editor__main > .ck-editor__editable {
            min-height: calc(100vh - 200px);
            max-width: 900px;
            margin: 0 auto;
        }
        #btn-toggle-first-indent.is-active {
            background-color: #0B2538 !important;
            border-color: #0B2538 !important;
            color: #FFFFFF !important;
        }
        #btn-toggle-first-indent.is-active:hover {
            background-color: #133A56 !important;
            border-color: #133A56 !important;
            color: #FFFFFF !important;
        }
        @media (max-width: 639px) {
            .post-editor-shell .ck.ck-editor__main > .ck-editor__editable {
                min-height: 300px;
                padding: 12px 14px !important;
                font-size: 0.9rem;
            }
            .post-editor-shell.is-fullscreen {
                padding: 10px;
            }
        }
    </style>

    <form id="post-editor-form"
        action="{{ $post->exists ? route('dashboard.admin.posts.update', $post) : route('dashboard.admin.posts.store') }}"
        method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <div class="lg:col-span-2 min-w-0 bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-4 sm:p-6 space-y-5">
            <div>
                <label for="input-title" class="block text-sm font-bold text-[#102332] mb-1.5">Judul Berita</label>
                <input id="input-title" type="text" name="title" value="{{ old('title', $post->title) }}" required
                    placeholder="Tulis judul berita yang jelas dan informatif..."
                    class="w-full rounded-xl border border-[#DDD4C0] px-4 py-2.5 text-sm text-[#102332] focus:border-[#0B2538] focus:ring-2 focus:ring-[#0B2538]/10 outline-none">
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label class="block text-sm font-bold text-[#102332]">Konten Berita</label>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" id="btn-auto-italic"
                            title="Otomatis miringkan (italic) istilah asing sesuai EYD yang belum dimiringkan"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-[#DDD4C0] bg-white hover:bg-[#FAF5EB] text-[#0B2538] text-xs font-bold cursor-pointer transition">
                            <span class="italic font-serif text-sm leading-none">I</span>
                            <span>Auto-Italic Asing</span>
                        </button>
                        <button type="button" id="btn-toggle-first-indent"
                            aria-pressed="false"
                            title="Buat baris pertama paragraf menjorok ke dalam (Pintasan: Tab / Shift+Tab)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-[#DDD4C0] bg-white hover:bg-[#FAF5EB] text-[#0B2538] text-xs font-bold cursor-pointer transition">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M9 12h12M3 18h18M3 10l3 2-3 2" />
                            </svg>
                            <span>Paragraf Menjorok</span>
                        </button>
                        <button type="button" id="btn-toggle-fullscreen"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-[#DDD4C0] bg-[#FAF5EB] hover:bg-[#EFE8D8] text-[#0B2538] text-xs font-bold cursor-pointer transition">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4" />
                            </svg>
                            <span id="btn-fullscreen-label">Mode Fokus</span>
                        </button>
                    </div>
                </div>

                @include('dashboard.admin.posts._import-panel')

                <div id="post-editor-shell" class="post-editor-shell">
                    <div id="fullscreen-topbar" class="hidden items-center justify-between gap-2 mb-3 pb-2 border-b border-[#DDD4C0]">
                        <span class="text-sm font-extrabold text-[#0B2538]">Mode Fokus Menulis Berita</span>
                        <button type="button" id="btn-exit-fullscreen"
                            class="px-3.5 py-1.5 rounded-full bg-[#0B2538] text-white text-xs font-bold cursor-pointer">
                            Keluar Mode Fokus (Esc)
                        </button>
                    </div>
                    <div id="editor-action-feedback" class="hidden mb-2.5"></div>
                    <textarea name="body" id="post-body-editor" rows="14"
                        class="w-full rounded-xl border border-[#DDD4C0] px-4 py-2.5 text-sm">{{ old('body', $post->body) }}</textarea>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#5F6368] px-1">
                        <span>Mendukung simbol khusus, tabel, warna teks, perataan paragraf, dan sisip gambar tanpa batas panjang.</span>
                        <span id="post-word-stats" class="font-bold text-[#0B2538]">0 kata | 0 karakter</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-4 sm:p-6 space-y-5 h-fit">
            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Banner Berita</label>
                @if ($post->photo)
                    <img src="{{ asset('storage/' . $post->photo) }}" alt="{{ $post->title }}"
                        class="w-full aspect-video object-cover rounded-xl mb-3 border border-[#DDD4C0]/70">
                @endif
                <x-dashboard.file-input
                    name="photo"
                    accept="image/*"
                    button-label="Pilih Banner"
                    placeholder="Belum ada banner baru dipilih"
                    hint="Format JPG, PNG, atau WebP (maksimal 2 MB)." />
                <p class="mt-1.5 text-[11px] leading-relaxed text-[#5F6368]">
                    Rasio ideal <strong class="text-[#102332]">16:9</strong> (mis. 1600x900 px atau 1280x720 px) - tampil penuh tanpa terpotong di desktop maupun mobile.
                </p>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Kategori</label>
                <select name="category_id" required class="dash-select w-full">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Status Publikasi</label>
                <select name="status" class="dash-select w-full">
                    <option value="1" @selected((string) old('status', $post->status?->value ?? 1) === '1')>Terbitkan</option>
                    <option value="0" @selected((string) old('status', $post->status?->value ?? 1) === '0')>Draft</option>
                </select>
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))
                    class="rounded border-slate-300 text-[#8C2518]">
                <span>Tampilkan sebagai Berita Utama</span>
            </label>

            <div class="pt-2 flex flex-col gap-2">
                <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#701D13] text-white text-sm font-bold cursor-pointer transition">
                    Simpan Berita
                </button>
                <a href="{{ route('dashboard.admin.posts.index') }}"
                    class="w-full text-center px-5 py-2.5 rounded-xl bg-[#F2ECE0] hover:bg-[#E6DEC8] text-[#102332] text-sm font-bold transition">
                    Kembali
                </a>
            </div>
        </div>
    </form>

    @push('scripts')
        @include('dashboard.admin.posts._editor-scripts')
    @endpush
</x-dashboard.layout>
