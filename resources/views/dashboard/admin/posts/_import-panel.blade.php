<div class="rounded-2xl border border-[#DDD4C0]/70 bg-[#F2ECE0]/60 p-4 mb-4 space-y-4" id="post-import-panel">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-sm font-bold text-[#102332]">Import Cepat (Word / Google Docs)</h4>
            <p class="text-xs text-[#5F6368]">Copas langsung otomatis dibersihkan, atau import dari link Google Docs / file <code>.docx</code>.</p>
        </div>
        <button type="button" id="btn-clean-format"
            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[#102332] text-xs font-bold cursor-pointer transition">
            Bersihkan Format
        </button>
    </div>

    <div class="space-y-1.5">
        <label for="input-gdocs-url" class="block text-xs font-bold text-[#102332]">Paste Link Google Docs</label>
        <div class="flex flex-col sm:flex-row gap-2">
            <input type="text" id="input-gdocs-url" autocomplete="off"
                placeholder="https://docs.google.com/document/d/..."
                class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-[#102332]">
            <button type="button" id="btn-import-gdocs"
                class="px-4 py-2 rounded-xl bg-[#0B2538] hover:bg-[#13344D] text-white text-xs font-bold cursor-pointer transition shrink-0">
                Import Google Docs
            </button>
        </div>
        <p class="text-[11px] text-[#5F6368]">Pastikan akses dokumen diatur ke <strong>"Siapa saja yang memiliki link" (Viewer)</strong>.</p>
    </div>

    <div class="space-y-1.5">
        <label class="block text-xs font-bold text-[#102332]">Atau Upload File .docx (Microsoft Word)</label>
        <div id="docx-dropzone"
            class="rounded-xl border-2 border-dashed border-slate-300 hover:border-[#8C2518] bg-white p-4 text-center cursor-pointer transition">
            <input type="file" id="input-docx-file"
                accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="hidden">
            <p class="text-xs font-bold text-[#102332]">Klik atau tarik file <code>.docx</code> ke sini</p>
            <p class="text-[11px] text-[#5F6368] mt-0.5">Perataan paragraf, awal paragraf menjorok, heading, bold/italic/underline, warna, list, link, tabel, dan gambar ikut terimpor rapi.</p>
        </div>
    </div>

    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#102332] cursor-pointer">
        <input type="checkbox" id="chk-auto-italic-import" checked class="rounded border-slate-300 text-[#8C2518]">
        <span>Otomatis miringkan (<em>italic</em>) istilah asing yang belum dimiringkan saat import</span>
    </label>

    <div id="import-feedback" class="hidden"></div>
</div>

