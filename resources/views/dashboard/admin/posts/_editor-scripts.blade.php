<script src="{{ asset('vendors/ckeditor5/build/ckeditor.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/mammoth@1.8.0/mammoth.browser.min.js"></script>
<script>
    (function () {
        function cleanRichHtml(rawHtml) {
            if (!rawHtml) return '';
            const parser = new DOMParser();
            const doc = parser.parseFromString(rawHtml, 'text/html');

            doc.querySelectorAll('style, meta, link, script, xml, title').forEach(el => el.remove());

            doc.querySelectorAll('b').forEach(b => {
                const fw = (b.style && b.style.fontWeight) ? b.style.fontWeight.toLowerCase() : '';
                const hasGuid = b.id && b.id.startsWith('docs-internal-guid');
                if (hasGuid || fw === 'normal' || fw === '400') {
                    const parent = b.parentNode;
                    while (b.firstChild) parent.insertBefore(b.firstChild, b);
                    parent.removeChild(b);
                }
            });

            doc.body.querySelectorAll('*').forEach(el => {
                el.removeAttribute('style');
                el.removeAttribute('dir');
                el.removeAttribute('bgcolor');
                el.removeAttribute('color');
                el.removeAttribute('face');
                if (el.id && el.id.startsWith('docs-internal-guid')) el.removeAttribute('id');

                if (el.hasAttribute('class')) {
                    const kept = el.getAttribute('class').split(/\s+/).filter(c => c && !/^(Mso|c\d+$)/.test(c));
                    if (kept.length) el.setAttribute('class', kept.join(' '));
                    else el.removeAttribute('class');
                }
            });

            doc.body.querySelectorAll('span, font').forEach(el => {
                const parent = el.parentNode;
                if (!parent) return;
                while (el.firstChild) parent.insertBefore(el.firstChild, el);
                parent.removeChild(el);
            });

            doc.body.querySelectorAll('li > p').forEach(p => {
                const parent = p.parentNode;
                while (p.firstChild) parent.insertBefore(p.firstChild, p);
                parent.removeChild(p);
            });

            return doc.body.innerHTML;
        }

        function showFeedback(type, message) {
            const box = document.getElementById('import-feedback');
            if (!box) return;
            const styles = {
                success: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
                danger: 'bg-red-50 text-red-800 border border-red-200',
                warning: 'bg-amber-50 text-amber-800 border border-amber-200',
                info: 'bg-sky-50 text-sky-800 border border-sky-200',
            };
            box.className = `mt-3 rounded-xl px-3 py-2 text-xs font-semibold ${styles[type] || styles.info}`;
            box.textContent = message;
        }

        function maybeFillTitle(html, fallbackName) {
            const titleInput = document.getElementById('input-title');
            if (!titleInput || titleInput.value.trim() !== '') return;
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const firstHeading = doc.querySelector('h1, h2');
            if (firstHeading && firstHeading.textContent.trim()) {
                titleInput.value = firstHeading.textContent.trim();
            } else if (fallbackName) {
                titleInput.value = fallbackName.replace(/\.docx$/i, '').replace(/[-_]+/g, ' ').trim();
            }
        }

        function convertDocxBuffer(arrayBuffer, filename) {
            if (typeof mammoth === 'undefined') {
                showFeedback('danger', 'Library konversi .docx belum termuat.');
                return;
            }
            showFeedback('info', 'Mengonversi dokumen...');
            mammoth.convertToHtml({ arrayBuffer })
                .then(result => {
                    const cleaned = cleanRichHtml(result.value);
                    if (window.postEditor) window.postEditor.setData(cleaned);
                    maybeFillTitle(cleaned, filename);
                    showFeedback('success', 'Dokumen berhasil diimpor ke editor.');
                })
                .catch(() => showFeedback('danger', 'Gagal membaca file .docx.'));
        }

        function base64ToArrayBuffer(base64) {
            const binary = window.atob(base64);
            const bytes = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
            return bytes.buffer;
        }

        if (typeof ClassicEditor !== 'undefined') {
            ClassicEditor.create(document.querySelector('#post-body-editor'))
                .then(editor => {
                    window.postEditor = editor;
                    editor.editing.view.document.on('clipboardInput', (evt, data) => {
                        const html = data.dataTransfer.getData('text/html');
                        if (html && /docs-internal-guid|urn:schemas-microsoft-com|MsoNormal|style=/i.test(html)) {
                            data.content = editor.data.processor.toView(cleanRichHtml(html));
                        }
                    }, { priority: 'high' });
                })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', () => {
            const dropzone = document.getElementById('docx-dropzone');
            const fileInput = document.getElementById('input-docx-file');
            const gdocsBtn = document.getElementById('btn-import-gdocs');
            const gdocsInput = document.getElementById('input-gdocs-url');
            const cleanBtn = document.getElementById('btn-clean-format');

            if (dropzone && fileInput) {
                dropzone.addEventListener('click', () => fileInput.click());
                dropzone.addEventListener('dragover', e => e.preventDefault());
                dropzone.addEventListener('drop', e => {
                    e.preventDefault();
                    const file = e.dataTransfer.files[0];
                    if (file && file.name.toLowerCase().endsWith('.docx')) {
                        file.arrayBuffer().then(buf => convertDocxBuffer(buf, file.name));
                    } else {
                        showFeedback('warning', 'Harap pilih file dengan format .docx.');
                    }
                });
                fileInput.addEventListener('change', () => {
                    const file = fileInput.files[0];
                    if (!file) return;
                    file.arrayBuffer().then(buf => convertDocxBuffer(buf, file.name));
                });
            }

            if (gdocsBtn && gdocsInput) {
                gdocsBtn.addEventListener('click', async () => {
                    const url = gdocsInput.value.trim();
                    if (!url) {
                        showFeedback('warning', 'Masukkan link Google Docs terlebih dahulu.');
                        return;
                    }
                    gdocsBtn.disabled = true;
                    showFeedback('info', 'Mengambil dokumen dari Google Docs...');
                    try {
                        const res = await fetch('{{ route('dashboard.admin.posts.import-gdocs') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ url }),
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            showFeedback('danger', data.message || 'Gagal mengimpor dari Google Docs.');
                            return;
                        }
                        convertDocxBuffer(base64ToArrayBuffer(data.docx_base64), '');
                    } catch {
                        showFeedback('danger', 'Terjadi kesalahan jaringan.');
                    } finally {
                        gdocsBtn.disabled = false;
                    }
                });
            }

            cleanBtn?.addEventListener('click', () => {
                if (!window.postEditor) return;
                window.postEditor.setData(cleanRichHtml(window.postEditor.getData()));
                showFeedback('success', 'Format teks di editor telah dibersihkan.');
            });
        });
    })();
</script>
