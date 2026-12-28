<script src="{{ asset('vendors/ckeditor5/build/ckeditor.js') }}"></script>
<script>
    (function () {
        const ALLOWED_INLINE_STYLES = new Set([
            'text-align', 'text-indent', 'color', 'background-color', 'font-size',
            'font-family', 'margin-left', 'margin-right', 'padding-left', 'vertical-align',
        ]);

        function filterSafeStyle(rawStyle) {
            if (!rawStyle) return '';
            return rawStyle.split(';')
                .map(part => part.trim())
                .filter(Boolean)
                .map(part => {
                    const idx = part.indexOf(':');
                    if (idx === -1) return null;
                    const prop = part.slice(0, idx).trim().toLowerCase();
                    const val = part.slice(idx + 1).trim();
                    if (!ALLOWED_INLINE_STYLES.has(prop)) return null;
                    if (!val || /url\s*\(|expression\s*\(|javascript:/i.test(val)) return null;
                    return `${prop}: ${val}`;
                })
                .filter(Boolean)
                .join('; ');
        }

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
                if (el.hasAttribute('style')) {
                    const safeStyle = filterSafeStyle(el.getAttribute('style'));
                    if (safeStyle) el.setAttribute('style', safeStyle);
                    else el.removeAttribute('style');
                }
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

            // Only unwrap bare spans/fonts that carry no useful inline formatting
            doc.body.querySelectorAll('span, font').forEach(el => {
                if (el.tagName.toLowerCase() === 'span' && el.hasAttribute('style')) return;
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

        const PARA_STYLE_MAP = [
            { attr: 'paraTextIndent', css: 'text-indent' },
            { attr: 'paraMarginLeft', css: 'margin-left' },
            { attr: 'paraMarginRight', css: 'margin-right' },
        ];

        function parsePxValue(raw) {
            if (!raw) return 0;
            const s = String(raw).trim();
            if (s.endsWith('em') || s.endsWith('rem')) {
                const n = parseFloat(s);
                return Number.isFinite(n) ? Math.round(n * 16) : 0;
            }
            const n = parseFloat(s);
            return Number.isFinite(n) ? Math.max(0, Math.round(n)) : 0;
        }

        function ParagraphLayoutPlugin(editor) {
            try {
                editor.model.schema.extend('$block', {
                    allowAttributes: PARA_STYLE_MAP.map((m) => m.attr),
                });

                editor.conversion.for('upcast').add((dispatcher) => {
                    dispatcher.on('element:p', (evt, data, conversionApi) => {
                        if (!data.modelRange) return;
                        for (const item of data.modelRange.getItems({ shallow: true })) {
                            if (!item.is('element')) continue;
                            PARA_STYLE_MAP.forEach(({ attr, css }) => {
                                const val = data.viewItem.getStyle(css);
                                if (val) {
                                    conversionApi.writer.setAttribute(attr, val, item);
                                }
                            });
                        }
                    }, { priority: 'low' });
                });

                PARA_STYLE_MAP.forEach(({ attr, css }) => {
                    editor.conversion.for('downcast').add((dispatcher) => {
                        dispatcher.on(`attribute:${attr}`, (evt, data, conversionApi) => {
                            if (!data.item || !data.item.is('element')) return;
                            if (!conversionApi.consumable.consume(data.item, evt.name)) return;
                            const viewElement = conversionApi.mapper.toViewElement(data.item);
                            if (!viewElement) return;
                            if (data.attributeNewValue) {
                                conversionApi.writer.setStyle(css, data.attributeNewValue, viewElement);
                            } else {
                                conversionApi.writer.removeStyle(css, viewElement);
                            }
                        });
                    });
                });
            } catch (e) {
                console.warn('ParagraphLayoutPlugin warning:', e);
            }
        }

        function getActiveParagraphBlocks(editor) {
            if (!editor) return [];
            const selected = Array.from(editor.model.document.selection.getSelectedBlocks());
            if (selected.length > 0) {
                return selected.filter((b) => editor.model.schema.checkAttribute(b, 'paraTextIndent'));
            }
            const first = editor.model.document.getRoot()?.getChild(0);
            return first && first.is('element') ? [first] : [];
        }

        function setParagraphLayoutAttr(editor, attr, pxValue) {
            const blocks = getActiveParagraphBlocks(editor);
            if (!blocks.length) return;
            editor.model.change((writer) => {
                blocks.forEach((block) => {
                    if (pxValue > 0) {
                        writer.setAttribute(attr, `${pxValue}px`, block);
                    } else {
                        writer.removeAttribute(attr, block);
                    }
                });
            });
            syncFirstIndentButton(editor);
            window.syncPostEditorRuler?.();
        }

        function toggleFirstLineIndent(editor, forceState = null) {
            if (!editor) return;
            const blocks = getActiveParagraphBlocks(editor);
            if (!blocks.length) return;

            const isIndented = blocks.every((b) => parsePxValue(b.getAttribute('paraTextIndent')) > 0);
            const shouldIndent = forceState !== null ? forceState : !isIndented;

            setParagraphLayoutAttr(editor, 'paraTextIndent', shouldIndent ? 38 : 0);
        }

        function syncFirstIndentButton(editor) {
            const btn = document.getElementById('btn-toggle-first-indent');
            if (!btn || !editor) return;
            const blocks = getActiveParagraphBlocks(editor);
            const active = blocks.length > 0 && blocks.every((b) => parsePxValue(b.getAttribute('paraTextIndent')) > 0);
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        }

        function InlineImageUploadAdapterPlugin(editor) {
            editor.plugins.get('FileRepository').createUploadAdapter = (loader) => ({
                upload() {
                    return loader.file.then(file => new Promise((resolve, reject) => {
                        if (file.size > 4 * 1024 * 1024) {
                            reject('Ukuran gambar sisipan maksimal 4 MB.');
                            return;
                        }
                        const reader = new FileReader();
                        reader.onload = () => resolve({ default: reader.result });
                        reader.onerror = () => reject('Gagal membaca gambar.');
                        reader.readAsDataURL(file);
                    }));
                },
                abort() {},
            });
        }

        function updateWordStats(html) {
            const statsEl = document.getElementById('post-word-stats');
            if (!statsEl) return;
            const doc = new DOMParser().parseFromString(html || '', 'text/html');
            const text = (doc.body.textContent || '').replace(/\s+/g, ' ').trim();
            const chars = text.length;
            const words = text ? text.split(' ').length : 0;
            statsEl.textContent = `${words.toLocaleString('id-ID')} kata | ${chars.toLocaleString('id-ID')} karakter`;
        }

        function showFeedback(type, message, targetId = 'import-feedback') {
            const box = document.getElementById(targetId);
            if (!box) return;
            const styles = {
                success: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
                danger: 'bg-red-50 text-red-800 border border-red-200',
                warning: 'bg-amber-50 text-amber-800 border border-amber-200',
                info: 'bg-sky-50 text-sky-800 border border-sky-200',
            };
            const marginClass = targetId === 'editor-action-feedback' ? 'mb-2.5' : 'mt-3';
            box.className = `${marginClass} rounded-xl px-3 py-2 text-xs font-semibold ${styles[type] || styles.info}`;
            box.textContent = message;
            if (targetId === 'editor-action-feedback') {
                clearTimeout(box._hideTimer);
                box._hideTimer = setTimeout(() => {
                    box.className = 'hidden mb-2.5';
                }, 5000);
            }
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

        // Curated dictionary of common foreign (English/Latin) phrases & terms in Indonesian campus/tech articles (EYD V)
        const FOREIGN_ITALIC_TERMS = [
            // Multi-word phrases first (longest-match priority)
            'artificial intelligence', 'machine learning', 'deep learning', 'data science', 'cloud computing',
            'cyber security', 'cybersecurity', 'internet of things', 'user interface', 'user experience',
            'software engineering', 'web development', 'mobile development', 'game development',
            'open recruitment', 'sharing session', 'grand opening', 'closing ceremony', 'opening ceremony',
            'welcoming party', 'awarding night', 'keynote speaker', 'guest star', 'master of ceremony',
            'best speaker', 'best team', 'best paper', 'best practice', 'best practices',
            'case study', 'use case', 'grand final', 'semi final', 'open house', 'study tour', 'talk show',
            'runner-up', 'first winner', 'second winner', 'third winner',
            'public speaking', 'problem solving', 'critical thinking', 'time management', 'soft skill', 'soft skills',
            'hard skill', 'hard skills', 'media partner', 'media partners', 'live streaming', 'ice breaking',
            'open gate', 'dress code', 'free entry', 'save the date', 'coming soon', 'stay tuned',
            'call for paper', 'call for papers', 'study club', 'focus group discussion', 'company visit',
            'campus hiring', 'career fair', 'job fair', 'fresh graduate', 'fresh graduates',
            'content creator', 'digital marketing', 'social media', 'personal branding', 'event organizer',
            'project manager', 'product manager', 'quality assurance', 'tech stack', 'source code',
            'open source', 'open-source', 'version control', 'landing page', 'pre-order', 'pre order',
            'ready stock', 'sold out', 'real-time', 'user-friendly', 'cross-platform', 'multi-platform',
            'hands-on', 'step-by-step', 'face-to-face', 'one-on-one', 'up-to-date',
            'follow-up', 'follow up', 'kick-off', 'kick off', 'on-site', 'off-site', 'standby', 'stand by',
            'check-in', 'check in', 'check-out', 'check out', 'front end', 'back end', 'full stack',
            'dies natalis', 'civitas academica', 'cum laude', 'alma mater', 'status quo', 'vice versa', 'ad hoc', 'de facto', 'de jure',
            // Single foreign words commonly missed in Indonesian articles (excluding absorbed KBBI words)
            'workshop', 'workshops', 'webinar', 'webinars', 'bootcamp', 'bootcamps', 'hackathon', 'hackathons',
            'talkshow', 'roadshow', 'showcase', 'podcast', 'mentoring', 'coaching', 'mentorship', 'fellowship',
            'networking', 'benchmarking', 'brainstorming', 'brainstorm', 'pitching', 'onboarding', 'upgrading', 'gathering',
            'bonding', 'outing', 'farewell', 'inauguration', 'launching', 'launch', 'release', 'closing', 'awarding',
            'event', 'events', 'team', 'teams', 'member', 'members', 'speaker', 'speakers', 'session', 'sessions',
            'participant', 'participants', 'project', 'projects', 'support', 'mentor', 'mentors', 'moderator', 'co-host',
            'online', 'offline', 'hybrid', 'virtual', 'remote', 'streaming', 'livestream', 'realtime',
            'website', 'websites', 'dashboard', 'dashboards', 'platform', 'platforms', 'software', 'hardware', 'firmware',
            'framework', 'frameworks', 'library', 'libraries', 'frontend', 'front-end', 'backend', 'back-end',
            'fullstack', 'full-stack', 'devops', 'database', 'databases', 'e-learning',
            'coding', 'programming', 'developer', 'developers', 'programmer', 'programmers', 'designer', 'designers', 'engineer', 'engineers',
            'startup', 'startups', 'deployment', 'debugging', 'testing', 'hosting', 'domain', 'server', 'cloud',
            'design', 'research', 'analysis', 'review', 'summary', 'content', 'video', 'file', 'files', 'folder',
            'install', 'setup', 'error', 'bug', 'bugs', 'feature', 'features', 'version', 'draft', 'publish',
            'schedule', 'reminder', 'notification', 'account', 'profile', 'email', 'client', 'browser',
            'mobile', 'desktop', 'laptop', 'device', 'devices', 'screen', 'display', 'layout', 'style', 'theme',
            'tech', 'technology', 'digital', 'innovation', 'creative', 'community', 'experience', 'knowledge',
            'discussion', 'presentation', 'evaluation', 'report', 'solution', 'solutions', 'application', 'system', 'network', 'security',
            'feedback', 'deadline', 'deadlines', 'rundown', 'rundowns', 'briefing', 'meeting', 'timeline', 'milestone', 'roadmap',
            'guideline', 'guidelines', 'template', 'templates', 'slide', 'slides', 'submission', 'submissions', 'registration',
            'link', 'links', 'upload', 'uploads', 'download', 'downloads', 'update', 'updates', 'upgrade', 'upgrades',
            'login', 'logout', 'sign-up', 'signup', 'doorprize', 'doorprizes', 'merchandise', 'sponsorship', 'sponsor', 'sponsors',
            'voucher', 'vouchers', 'cashless', 'e-wallet', 'e-certificate',
            'leadership', 'teamwork', 'mindset', 'skill', 'skills', 'insight', 'insights', 'impact',
            'branding', 'copywriting', 'storytelling', 'engagement', 'trending', 'viral', 'highlight', 'highlights',
            'recap', 'aftermovie', 'teaser', 'trailer', 'banner', 'poster', 'pamphlet', 'flyer', 'feed', 'feeds', 'reels', 'story',
            'challenge', 'challenges', 'competition', 'competitions', 'finalist', 'finalists', 'winner', 'winners',
            'committee', 'volunteer', 'volunteers', 'internship', 'internships', 'career', 'takeaway', 'takeaways',
            'portfolio', 'portfolios', 'resume', 'interview', 'interviews', 'curriculum vitae', 'output', 'outcome', 'input',
            'workflow', 'workflows', 'pipeline', 'pipelines', 'partnership', 'collaboration', 'conference', 'symposium',
            'ui/ux', 'q&a', 'rsvp', 'mou', 'moa', 'kpi',
        ].sort((a, b) => b.length - a.length);

        const ID_PREFIX_BOUNDARY = '(?:di|ke|se|ter|meng|men|mem|me|peng|pen|pem|pe|ber|per)-';
        const ID_SUFFIX_BOUNDARY = '-(?:nya|ku|mu|lah|kah|pun)(?![\\p{L}\\p{N}_])';
        let FOREIGN_ITALIC_REGEX = null;
        try {
            FOREIGN_ITALIC_REGEX = new RegExp(
                `(?:(?<![\\p{L}\\p{N}_-])|(?<=${ID_PREFIX_BOUNDARY}))(` +
                FOREIGN_ITALIC_TERMS.map((t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\s+/g, '\\s+')).join('|') +
                `)(?:(?![\\p{L}\\p{N}_-])|(?=${ID_SUFFIX_BOUNDARY}))`,
                'giu'
            );
        } catch (e) {
            FOREIGN_ITALIC_REGEX = new RegExp(
                '\\b(' +
                FOREIGN_ITALIC_TERMS.map((t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\s+/g, '\\s+')).join('|') +
                ')\\b',
                'gi'
            );
        }

        const URL_OR_EMAIL_TOKEN_REGEX = /(?:https?:\/\/|www\.)\S+|\S+@\S+/gi;

        function isInsideUrlOrEmail(text, startIndex, endIndex) {
            URL_OR_EMAIL_TOKEN_REGEX.lastIndex = 0;
            let m;
            while ((m = URL_OR_EMAIL_TOKEN_REGEX.exec(text)) !== null) {
                if (startIndex >= m.index && endIndex <= m.index + m[0].length) {
                    return true;
                }
            }
            return false;
        }

        function autoItalicizeForeignTerms(rawHtml) {
            if (!rawHtml) return { html: '', count: 0 };
            const parser = new DOMParser();
            const doc = parser.parseFromString(rawHtml, 'text/html');
            let count = 0;

            const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT);
            const textNodes = [];
            let current;
            while ((current = walker.nextNode())) {
                const parent = current.parentElement;
                if (!parent) continue;
                // Never modify text already italicized, inside links, code/pre, or inline italic style
                if (parent.closest('em, i, a, code, pre, script, style, [style*="italic"]')) continue;
                if (!current.nodeValue || !current.nodeValue.trim()) continue;
                textNodes.push(current);
            }

            textNodes.forEach((node) => {
                const text = node.nodeValue;
                FOREIGN_ITALIC_REGEX.lastIndex = 0;
                if (!FOREIGN_ITALIC_REGEX.test(text)) return;

                FOREIGN_ITALIC_REGEX.lastIndex = 0;
                const frag = doc.createDocumentFragment();
                let lastIndex = 0;
                let replaced = false;
                let match;

                while ((match = FOREIGN_ITALIC_REGEX.exec(text)) !== null) {
                    const matchStart = match.index;
                    const matchEnd = matchStart + match[0].length;
                    if (isInsideUrlOrEmail(text, matchStart, matchEnd)) {
                        continue;
                    }
                    if (matchStart > lastIndex) {
                        frag.appendChild(doc.createTextNode(text.slice(lastIndex, matchStart)));
                    }
                    const em = doc.createElement('em');
                    em.textContent = match[0];
                    frag.appendChild(em);
                    count++;
                    replaced = true;
                    lastIndex = matchEnd;
                }

                if (!replaced) return;

                if (lastIndex < text.length) {
                    frag.appendChild(doc.createTextNode(text.slice(lastIndex)));
                }

                node.parentNode?.replaceChild(frag, node);
            });

            return { html: doc.body.innerHTML, count };
        }

        function applyImportedHtml(rawHtml, filename) {
            let processed = cleanRichHtml(rawHtml);
            let italicCount = 0;

            const autoItalicChk = document.getElementById('chk-auto-italic-import');
            if (!autoItalicChk || autoItalicChk.checked) {
                const res = autoItalicizeForeignTerms(processed);
                processed = res.html;
                italicCount = res.count;
            }

            if (window.postEditor) {
                window.postEditor.setData(processed);
                window.syncPostEditorRuler?.();
            } else {
                const textarea = document.getElementById('post-body-editor');
                if (textarea) textarea.value = processed;
            }
            updateWordStats(processed);
            maybeFillTitle(processed, filename);

            const suffix = italicCount > 0 ? ` (${italicCount} istilah asing otomatis dimiringkan)` : '';
            showFeedback('success', `Dokumen berhasil diimpor lengkap dengan formatnya${suffix}.`);
        }

        async function uploadDocxFile(file) {
            showFeedback('info', 'Mengonversi dokumen Word dengan format lengkap...');
            const formData = new FormData();
            formData.append('file', file);

            try {
                const res = await fetch('{{ route('dashboard.admin.posts.import-docx') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok || !data.success || !data.html) {
                    showFeedback('danger', data.message || 'Gagal membaca file .docx.');
                    return;
                }
                applyImportedHtml(data.html, data.filename || file.name);
            } catch {
                showFeedback('danger', 'Terjadi kesalahan saat mengunggah file .docx.');
            }
        }

        function attachEditorRuler(editor) {
            const editorEl = editor.ui?.view?.element;
            const mainEl = editorEl?.querySelector('.ck-editor__main');
            const editableEl = editor.ui?.view?.editable?.element;
            if (!editorEl || !mainEl || !editableEl) return;

            const ruler = document.createElement('div');
            ruler.className = 'post-editor-ruler';
            ruler.title = 'Batang merah atas: baris pertama menjorok | Segitiga biru bawah: margin kiri/kanan paragraf aktif (klik ganda untuk reset)';

            const leftShade = document.createElement('div');
            leftShade.className = 'post-editor-ruler-shade';
            leftShade.style.left = '0px';

            const rightShade = document.createElement('div');
            rightShade.className = 'post-editor-ruler-shade';
            rightShade.style.right = '0px';

            const ticksSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            ticksSvg.setAttribute('class', 'post-editor-ruler-ticks');

            const firstHandle = document.createElement('div');
            firstHandle.className = 'post-editor-ruler-handle handle-first';
            firstHandle.setAttribute('aria-label', 'Awal Paragraf Menjorok');
            firstHandle.title = 'Geser untuk menjorokkan baris pertama paragraf aktif';

            const leftHandle = document.createElement('div');
            leftHandle.className = 'post-editor-ruler-handle handle-left';
            leftHandle.setAttribute('aria-label', 'Indent Kiri Paragraf');
            leftHandle.title = 'Geser untuk mengatur indent kiri paragraf aktif';

            const rightHandle = document.createElement('div');
            rightHandle.className = 'post-editor-ruler-handle handle-right';
            rightHandle.setAttribute('aria-label', 'Indent Kanan Paragraf');
            rightHandle.title = 'Geser untuk mengatur indent kanan paragraf aktif';

            const tooltip = document.createElement('div');
            tooltip.className = 'post-editor-ruler-tooltip';

            ruler.append(leftShade, rightShade, ticksSvg, firstHandle, leftHandle, rightHandle, tooltip);
            editorEl.insertBefore(ruler, mainEl);

            const getBasePadding = () => {
                const cs = window.getComputedStyle(editableEl);
                return {
                    left: parseFloat(cs.paddingLeft) || (window.innerWidth < 640 ? 14 : 20),
                    right: parseFloat(cs.paddingRight) || (window.innerWidth < 640 ? 14 : 20),
                };
            };

            const readActiveParagraphIndents = () => {
                const blocks = getActiveParagraphBlocks(editor);
                const first = blocks[0];
                return {
                    firstIndent: first ? parsePxValue(first.getAttribute('paraTextIndent')) : 0,
                    marginLeft: first ? parsePxValue(first.getAttribute('paraMarginLeft')) : 0,
                    marginRight: first ? parsePxValue(first.getAttribute('paraMarginRight')) : 0,
                };
            };

            const drawTicks = (totalW, padLeft) => {
                ticksSvg.setAttribute('viewBox', `0 0 ${totalW} 28`);
                ticksSvg.setAttribute('width', String(totalW));
                ticksSvg.setAttribute('height', '28');

                const pxPerUnit = 38; // ~1 cm visual unit
                let markup = '';
                let unit = 0;
                for (let x = padLeft; x <= totalW; x += pxPerUnit / 4) {
                    const isMajor = unit % 4 === 0;
                    const isMid = unit % 2 === 0;
                    const h = isMajor ? 11 : isMid ? 7 : 4;
                    const y1 = 28 - h;
                    const stroke = isMajor ? '#0B2538' : '#8C8577';
                    const opacity = isMajor ? '0.65' : '0.45';
                    markup += `<line x1="${x.toFixed(1)}" y1="${y1}" x2="${x.toFixed(1)}" y2="28" stroke="${stroke}" stroke-opacity="${opacity}" stroke-width="1" />`;
                    if (isMajor && x < totalW - 14) {
                        const label = unit / 4;
                        markup += `<text x="${(x + 3).toFixed(1)}" y="11" fill="#5F6368" font-size="9" font-weight="700" font-family="inherit">${label}</text>`;
                    }
                    unit++;
                }
                ticksSvg.innerHTML = markup;
            };

            const syncRuler = () => {
                const totalW = Math.max(220, ruler.clientWidth || editableEl.clientWidth || 600);
                const base = getBasePadding();
                const { firstIndent, marginLeft, marginRight } = readActiveParagraphIndents();

                const leftPos = Math.min(totalW - base.right - 80, base.left + marginLeft);
                const firstPos = Math.min(totalW - base.right - 40, leftPos + firstIndent);
                const rightPos = Math.max(leftPos + 80, totalW - base.right - marginRight);

                leftShade.style.width = `${leftPos}px`;
                rightShade.style.width = `${Math.max(0, totalW - rightPos)}px`;
                leftHandle.style.left = `${leftPos}px`;
                firstHandle.style.left = `${firstPos}px`;
                rightHandle.style.left = `${rightPos}px`;
                drawTicks(totalW, base.left);
            };

            window.syncPostEditorRuler = syncRuler;

            const startDrag = (mode, ev) => {
                ev.preventDefault();
                const handle = mode === 'first' ? firstHandle : mode === 'left' ? leftHandle : rightHandle;
                handle.classList.add('is-dragging');
                tooltip.classList.add('is-visible');

                const onMove = (moveEv) => {
                    const rect = ruler.getBoundingClientRect();
                    const clientX = moveEv.clientX ?? moveEv.touches?.[0]?.clientX ?? 0;
                    const relX = clientX - rect.left;
                    const base = getBasePadding();
                    const current = readActiveParagraphIndents();
                    const maxSpan = Math.max(60, Math.floor((rect.width - base.left - base.right) * 0.48));

                    if (mode === 'first') {
                        const leftOrigin = base.left + current.marginLeft;
                        const px = Math.min(maxSpan, Math.max(0, Math.round(relX - leftOrigin)));
                        setParagraphLayoutAttr(editor, 'paraTextIndent', px);
                        tooltip.textContent = `Awal Paragraf: ${px}px`;
                        tooltip.style.left = `${leftOrigin + px}px`;
                    } else if (mode === 'left') {
                        const px = Math.min(maxSpan, Math.max(0, Math.round(relX - base.left)));
                        setParagraphLayoutAttr(editor, 'paraMarginLeft', px);
                        tooltip.textContent = `Margin Kiri: ${px}px`;
                        tooltip.style.left = `${base.left + px}px`;
                    } else {
                        const rightEdge = rect.width - base.right;
                        const px = Math.min(maxSpan, Math.max(0, Math.round(rightEdge - relX)));
                        setParagraphLayoutAttr(editor, 'paraMarginRight', px);
                        tooltip.textContent = `Margin Kanan: ${px}px`;
                        tooltip.style.left = `${rightEdge - px}px`;
                    }
                };

                const onUp = () => {
                    handle.classList.remove('is-dragging');
                    tooltip.classList.remove('is-visible');
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    editor.editing.view.focus();
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp, { once: true });
            };

            firstHandle.addEventListener('pointerdown', (e) => startDrag('first', e));
            leftHandle.addEventListener('pointerdown', (e) => startDrag('left', e));
            rightHandle.addEventListener('pointerdown', (e) => startDrag('right', e));

            ruler.addEventListener('dblclick', () => {
                const blocks = getActiveParagraphBlocks(editor);
                if (!blocks.length) return;
                editor.model.change((writer) => {
                    blocks.forEach((block) => {
                        PARA_STYLE_MAP.forEach(({ attr }) => writer.removeAttribute(attr, block));
                    });
                });
                syncFirstIndentButton(editor);
                syncRuler();
                editor.editing.view.focus();
            });

            if (typeof ResizeObserver !== 'undefined') {
                const ro = new ResizeObserver(() => syncRuler());
                ro.observe(ruler);
            } else {
                window.addEventListener('resize', syncRuler, { passive: true });
            }

            requestAnimationFrame(syncRuler);
        }

        if (typeof ClassicEditor !== 'undefined') {
            ClassicEditor.create(document.querySelector('#post-body-editor'), {
                extraPlugins: [InlineImageUploadAdapterPlugin, ParagraphLayoutPlugin],
                toolbar: {
                    items: [
                        'undo', 'redo', '|',
                        'heading', 'style', 'fontFamily', 'fontSize', '|',
                        'bold', 'italic', 'underline', 'strikethrough', 'subscript', 'superscript', 'code', '|',
                        'fontBackgroundColor', 'removeFormat', '|',
                        'alignment', 'bulletedList', 'numberedList', 'outdent', 'indent', '|',
                        'link', 'imageInsert', 'imageUpload', 'insertTable', 'mediaEmbed', 'blockQuote', 'codeBlock', '|',
                        'horizontalLine', 'pageBreak', 'specialCharacters', 'findAndReplace', 'showBlocks', 'sourceEditing',
                    ],
                    shouldNotGroupWhenFull: true,
                },
                placeholder: 'Tulis isi berita di sini... Anda bisa memakai heading, perataan paragraf, tabel, simbol khusus, hingga sisip gambar.',
            })
                .then(editor => {
                    window.postEditor = editor;
                    attachEditorRuler(editor);
                    updateWordStats(editor.getData());

                    editor.model.document.on('change:data', () => {
                        updateWordStats(editor.getData());
                    });

                    editor.model.document.selection.on('change:range', () => {
                        syncFirstIndentButton(editor);
                        window.syncPostEditorRuler?.();
                    });

                    // Tab / Shift+Tab inside a normal paragraph toggles first-line indent (like Word/Docs)
                    editor.editing.view.document.on('keydown', (evt, data) => {
                        if (data.keyCode !== 9) return; // Tab
                        const blocks = Array.from(editor.model.document.selection.getSelectedBlocks());
                        const inParagraphOnly = blocks.length > 0 && blocks.every(b => b.is('element', 'paragraph'));
                        if (!inParagraphOnly) return;
                        data.preventDefault();
                        evt.stop();
                        toggleFirstLineIndent(editor, !data.shiftKey);
                    }, { priority: 'high' });

                    const firstIndentBtn = document.getElementById('btn-toggle-first-indent');
                    firstIndentBtn?.addEventListener('mousedown', (e) => e.preventDefault());
                    firstIndentBtn?.addEventListener('click', () => {
                        toggleFirstLineIndent(editor);
                        editor.editing.view.focus();
                    });

                    const autoItalicBtn = document.getElementById('btn-auto-italic');
                    autoItalicBtn?.addEventListener('click', () => {
                        const res = autoItalicizeForeignTerms(editor.getData());
                        if (res.count > 0) {
                            editor.setData(res.html);
                            updateWordStats(res.html);
                            syncFirstIndentButton(editor);
                            window.syncPostEditorRuler?.();
                            showFeedback('success', `${res.count} istilah asing berhasil dimiringkan otomatis (sesuai EYD).`, 'editor-action-feedback');
                        } else {
                            showFeedback('info', 'Tidak ditemukan istilah asing baru dari kamus EYD (untuk kata lain, blok kata lalu klik I / Ctrl+I).', 'editor-action-feedback');
                        }
                        editor.editing.view.focus();
                    });

                    editor.editing.view.document.on('clipboardInput', (evt, data) => {
                        const html = data.dataTransfer.getData('text/html');
                        if (html && /docs-internal-guid|urn:schemas-microsoft-com|MsoNormal/i.test(html)) {
                            data.content = editor.data.processor.toView(cleanRichHtml(html));
                        }
                    }, { priority: 'high' });

                    const form = document.getElementById('post-editor-form');
                    form?.addEventListener('submit', () => {
                        const textarea = document.getElementById('post-body-editor');
                        if (textarea) textarea.value = editor.getData();
                    });
                })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', () => {
            const shell = document.getElementById('post-editor-shell');
            const topbar = document.getElementById('fullscreen-topbar');
            const toggleFsBtn = document.getElementById('btn-toggle-fullscreen');
            const exitFsBtn = document.getElementById('btn-exit-fullscreen');

            const setFullscreen = (active) => {
                if (!shell) return;
                shell.classList.toggle('is-fullscreen', active);
                if (topbar) {
                    topbar.classList.toggle('hidden', !active);
                    topbar.classList.toggle('flex', active);
                }
                document.body.style.overflow = active ? 'hidden' : '';
            };

            toggleFsBtn?.addEventListener('click', () => setFullscreen(!shell?.classList.contains('is-fullscreen')));
            exitFsBtn?.addEventListener('click', () => setFullscreen(false));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && shell?.classList.contains('is-fullscreen')) {
                    setFullscreen(false);
                }
            });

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
                        uploadDocxFile(file);
                    } else {
                        showFeedback('warning', 'Harap pilih file dengan format .docx.');
                    }
                });
                fileInput.addEventListener('change', () => {
                    const file = fileInput.files[0];
                    if (!file) return;
                    uploadDocxFile(file);
                    fileInput.value = '';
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
                    showFeedback('info', 'Mengambil dokumen dari Google Docs dengan format lengkap...');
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
                        if (!res.ok || !data.success || !data.html) {
                            showFeedback('danger', data.message || 'Gagal mengimpor dari Google Docs.');
                            return;
                        }
                        applyImportedHtml(data.html, '');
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
