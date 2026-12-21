/**
 * Client-side HTML5 Canvas E-Certificate Renderer (PNG & pure-JS PDF).
 * Zero server CPU load, zero external PDF library dependencies.
 */

const loadedFontFamilies = new Set();

function ensureGoogleFont(family) {
    if (!family || loadedFontFamilies.has(family)) {
        return;
    }
    loadedFontFamilies.add(family);
    const id = 'cert-gfont-' + family.toLowerCase().replace(/[^a-z0-9]+/g, '-');
    if (document.getElementById(id)) {
        return;
    }
    const link = document.createElement('link');
    link.id = id;
    link.rel = 'stylesheet';
    const encoded = encodeURIComponent(family).replace(/%20/g, '+');
    link.href = `https://fonts.googleapis.com/css2?family=${encoded}:wght@400;500;600;700&display=swap`;
    document.head.appendChild(link);
}

async function waitForFonts(layout) {
    if (!layout || !document.fonts) {
        return;
    }
    const loads = [];
    for (const key of ['name', 'role', 'number']) {
        const cfg = layout[key];
        if (cfg && cfg.enabled && cfg.font_family) {
            ensureGoogleFont(cfg.font_family);
            const weight = cfg.font_weight || '600';
            loads.push(
                document.fonts.load(`${weight} 48px "${cfg.font_family}"`).catch(() => {})
            );
        }
    }
    await Promise.race([
        Promise.all(loads),
        new Promise((resolve) => setTimeout(resolve, 1500)),
    ]);
}

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => reject(new Error('Gagal memuat gambar template sertifikat.'));
        img.src = url;
    });
}

function drawFittedText(ctx, text, slotCfg, canvasWidth, canvasHeight) {
    if (!slotCfg || !slotCfg.enabled || !text) {
        return;
    }

    const scale = canvasWidth / 1600;
    const baseSize = Math.max(12, Number(slotCfg.font_size || 64) * scale);
    const minSize = Math.max(10, baseSize * 0.42);
    const maxWidthPx = (Math.max(15, Math.min(95, Number(slotCfg.max_width || 76))) / 100) * canvasWidth;
    const xPx = (Math.max(0, Math.min(100, Number(slotCfg.x ?? 50))) / 100) * canvasWidth;
    const yPx = (Math.max(0, Math.min(100, Number(slotCfg.y ?? 50))) / 100) * canvasHeight;
    const family = slotCfg.font_family || 'Playfair Display';
    const weight = slotCfg.font_weight || '700';

    let fontSize = baseSize;
    ctx.textAlign = slotCfg.align || 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = slotCfg.color || '#0B2538';

    while (fontSize > minSize) {
        ctx.font = `${weight} ${fontSize}px "${family}", Georgia, sans-serif`;
        if (ctx.measureText(text).width <= maxWidthPx) {
            break;
        }
        fontSize -= Math.max(1, 2 * scale);
    }

    ctx.font = `${weight} ${fontSize}px "${family}", Georgia, sans-serif`;
    ctx.fillText(text, xPx, yPx);
}

/**
 * Draw dashed safe-area and text slot guides on top of a certificate canvas.
 */
function drawLayoutGuides(ctx, layout, canvasWidth, canvasHeight, { includeInstructions = false } = {}) {
    ctx.save();

    const marginX = canvasWidth * 0.06;
    const marginY = canvasHeight * 0.06;
    const scale = canvasWidth / 2000;

    // Outer safe margin
    ctx.strokeStyle = 'rgba(11, 37, 56, 0.35)';
    ctx.lineWidth = Math.max(1.5, 2.5 * scale);
    ctx.setLineDash([12 * scale, 8 * scale]);
    ctx.strokeRect(marginX, marginY, canvasWidth - marginX * 2, canvasHeight - marginY * 2);

    // Center vertical axis (X = 50%)
    ctx.strokeStyle = 'rgba(140, 37, 24, 0.35)';
    ctx.lineWidth = Math.max(1, 2 * scale);
    ctx.setLineDash([10 * scale, 10 * scale]);
    ctx.beginPath();
    ctx.moveTo(canvasWidth * 0.5, marginY);
    ctx.lineTo(canvasWidth * 0.5, canvasHeight - marginY);
    ctx.stroke();

    const slotMeta = [
        { key: 'number', label: 'AREA NO. SERTIFIKAT', color: '#475569', bg: 'rgba(71, 85, 105, 0.10)', heightFactor: 1.9 },
        { key: 'name', label: 'AREA NAMA PENERIMA', color: '#0B2538', bg: 'rgba(11, 37, 56, 0.10)', heightFactor: 1.65 },
        { key: 'role', label: 'AREA JABATAN / DIVISI', color: '#8C2518', bg: 'rgba(140, 37, 24, 0.10)', heightFactor: 1.9 },
    ];

    for (const meta of slotMeta) {
        const cfg = layout?.[meta.key];
        if (!cfg || (!includeInstructions && !cfg.enabled)) {
            continue;
        }

        const fontScale = canvasWidth / 1600;
        const fontSizePx = Math.max(14, Number(cfg.font_size || 48) * fontScale);
        const boxW = (Math.max(15, Math.min(95, Number(cfg.max_width || 70))) / 100) * canvasWidth;
        const boxH = Math.max(fontSizePx * meta.heightFactor, 54 * scale);
        const xCenter = (Math.max(0, Math.min(100, Number(cfg.x ?? 50))) / 100) * canvasWidth;
        const yCenter = (Math.max(0, Math.min(100, Number(cfg.y ?? 50))) / 100) * canvasHeight;

        const align = cfg.align || 'center';
        let boxX = xCenter - boxW / 2;
        if (align === 'left') {
            boxX = xCenter;
        } else if (align === 'right') {
            boxX = xCenter - boxW;
        }
        const boxY = yCenter - boxH / 2;

        ctx.fillStyle = meta.bg;
        ctx.fillRect(boxX, boxY, boxW, boxH);

        ctx.strokeStyle = meta.color;
        ctx.lineWidth = Math.max(1.5, 2.5 * scale);
        ctx.setLineDash([10 * scale, 6 * scale]);
        ctx.strokeRect(boxX, boxY, boxW, boxH);

        // Badge label on top-left of box
        const statusNote = !cfg.enabled ? ' (OPSIONAL)' : '';
        const badgeText = `${meta.label}${statusNote} | X:${cfg.x}% Y:${cfg.y}% | Maks:${cfg.max_width}%`;
        const badgeFont = Math.max(11, 20 * scale);
        ctx.font = `700 ${badgeFont}px "Instrument Sans", sans-serif`;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        const padX = 12 * scale;
        const badgeW = ctx.measureText(badgeText).width + padX * 2;
        const badgeH = Math.max(20, 32 * scale);
        const badgeY = Math.max(marginY + 4 * scale, boxY - badgeH - 6 * scale);

        ctx.setLineDash([]);
        ctx.fillStyle = meta.color;
        ctx.fillRect(boxX, badgeY, badgeW, badgeH);

        ctx.fillStyle = '#FFFFFF';
        ctx.fillText(badgeText, boxX + padX, badgeY + badgeH / 2);

        if (includeInstructions) {
            ctx.fillStyle = meta.color;
            ctx.font = `600 ${Math.max(14, 24 * scale)}px "Instrument Sans", sans-serif`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('KOSONGKAN AREA INI - Diisi otomatis oleh sistem', boxX + boxW / 2, yCenter);
        }
    }

    if (includeInstructions) {
        ctx.setLineDash([]);
        const headerFont = Math.max(16, 26 * scale);
        ctx.fillStyle = '#0B2538';
        ctx.font = `700 ${headerFont}px "Instrument Sans", sans-serif`;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'top';
        ctx.fillText('PATOKAN DESAIN E-SERTIFIKAT HIMATIF (2000 x 1414 px | Rasio A4 Landscape)', marginX + 16 * scale, marginY + 14 * scale);

        ctx.fillStyle = '#8C2518';
        ctx.font = `700 ${Math.max(14, 22 * scale)}px "Instrument Sans", sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';
        ctx.fillText('Taruh layer ini di paling atas Figma / Canva saat mendesain, lalu HIDE / HAPUS layer ini sebelum export PNG/JPG!', canvasWidth / 2, canvasHeight - marginY - 14 * scale);
    }

    ctx.restore();
}

/**
 * Render a certificate payload onto a target HTMLCanvasElement at native template resolution.
 */
export async function renderCertificateToCanvas(canvas, payload, options = {}) {
    if (!canvas || !payload || !payload.template_url) {
        return null;
    }

    await waitForFonts(payload.layout);
    const img = await loadImage(payload.template_url);

    canvas.width = img.naturalWidth || 1600;
    canvas.height = img.naturalHeight || 1131;

    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

    const layout = payload.layout || {};
    drawFittedText(ctx, (payload.recipient_name || '').trim(), layout.name, canvas.width, canvas.height);
    drawFittedText(ctx, (payload.recipient_role || '').trim(), layout.role, canvas.width, canvas.height);
    drawFittedText(ctx, (payload.certificate_number || '').trim(), layout.number, canvas.width, canvas.height);

    if (options && options.showGuides) {
        drawLayoutGuides(ctx, layout, canvas.width, canvas.height, { includeInstructions: false });
    }

    return canvas;
}

/**
 * Generate and download a transparent 2000x1414 PNG safe-area guide overlay for PDD designers.
 */
export async function downloadPddGuideOverlay(layoutConfig = null, filename = 'patokan-desain-sertifikat-himatif-2000x1414.png') {
    const defaultLayout = {
        number: { enabled: false, x: 50, y: 31, max_width: 55, font_size: 22, align: 'center' },
        name: { enabled: true, x: 50, y: 48, max_width: 76, font_size: 72, align: 'center' },
        role: { enabled: true, x: 50, y: 58, max_width: 68, font_size: 30, align: 'center' },
    };

    const layout = layoutConfig || defaultLayout;
    const canvas = document.createElement('canvas');
    canvas.width = 2000;
    canvas.height = 1414;

    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Outer 2px canvas boundary
    ctx.strokeStyle = 'rgba(11, 37, 56, 0.55)';
    ctx.lineWidth = 4;
    ctx.strokeRect(2, 2, canvas.width - 4, canvas.height - 4);

    drawLayoutGuides(ctx, layout, canvas.width, canvas.height, { includeInstructions: true });

    await new Promise((resolve) => {
        canvas.toBlob((blob) => {
            if (blob) {
                triggerBlobDownload(blob, filename);
            }
            resolve();
        }, 'image/png');
    });
}

/**
 * Build a minimal, spec-compliant single-page PDF wrapping a JPEG byte array (pure JS).
 */
function buildSinglePagePdfFromJpeg(jpegBytes, imgWidthPx, imgHeightPx) {
    const encoder = new TextEncoder();
    // Target A4 landscape/portrait in PDF points (1 pt = 1/72 in)
    const isLandscape = imgWidthPx >= imgHeightPx;
    const pageW = isLandscape ? 841.89 : 595.28;
    const pageH = isLandscape ? 595.28 : 841.89;

    const scale = Math.min(pageW / imgWidthPx, pageH / imgHeightPx);
    const drawW = (imgWidthPx * scale).toFixed(2);
    const drawH = (imgHeightPx * scale).toFixed(2);
    const offsetX = ((pageW - imgWidthPx * scale) / 2).toFixed(2);
    const offsetY = ((pageH - imgHeightPx * scale) / 2).toFixed(2);

    const chunks = [];
    let byteLength = 0;
    const offsets = [0];

    const pushBytes = (bytes) => {
        chunks.push(bytes);
        byteLength += bytes.length;
    };
    const pushStr = (str) => pushBytes(encoder.encode(str));

    pushStr('%PDF-1.4\n%\xFF\xFF\xFF\xFF\n');

    const startObj = (num) => {
        offsets[num] = byteLength;
        pushStr(`${num} 0 obj\n`);
    };

    startObj(1);
    pushStr('<< /Type /Catalog /Pages 2 0 R >>\nendobj\n');

    startObj(2);
    pushStr('<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n');

    startObj(3);
    pushStr(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${pageW.toFixed(2)} ${pageH.toFixed(2)}] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>\nendobj\n`);

    startObj(4);
    pushStr(`<< /Type /XObject /Subtype /Image /Width ${imgWidthPx} /Height ${imgHeightPx} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${jpegBytes.length} >>\nstream\n`);
    pushBytes(jpegBytes);
    pushStr('\nendstream\nendobj\n');

    const contentStream = `q\n${drawW} 0 0 ${drawH} ${offsetX} ${offsetY} cm\n/Im0 Do\nQ\n`;
    const contentBytes = encoder.encode(contentStream);
    startObj(5);
    pushStr(`<< /Length ${contentBytes.length} >>\nstream\n`);
    pushBytes(contentBytes);
    pushStr('endstream\nendobj\n');

    const xrefStart = byteLength;
    pushStr('xref\n0 6\n0000000000 65535 f \n');
    for (let i = 1; i <= 5; i++) {
        pushStr(String(offsets[i]).padStart(10, '0') + ' 00000 n \n');
    }

    pushStr(`trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n${xrefStart}\n%%EOF`);

    return new Blob(chunks, { type: 'application/pdf' });
}

function triggerBlobDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export async function downloadCertificatePng(payload) {
    const canvas = document.createElement('canvas');
    await renderCertificateToCanvas(canvas, payload);
    const filename = `${payload.filename_slug || 'e-sertifikat-himatif'}.png`;

    await new Promise((resolve) => {
        canvas.toBlob((blob) => {
            if (blob) {
                triggerBlobDownload(blob, filename);
            }
            resolve();
        }, 'image/png');
    });
}

export async function downloadCertificatePdf(payload) {
    const canvas = document.createElement('canvas');
    await renderCertificateToCanvas(canvas, payload);
    const filename = `${payload.filename_slug || 'e-sertifikat-himatif'}.pdf`;

    const jpegBlob = await new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), 'image/jpeg', 0.94);
    });
    if (!jpegBlob) {
        return;
    }

    const jpegBytes = new Uint8Array(await jpegBlob.arrayBuffer());
    const pdfBlob = buildSinglePagePdfFromJpeg(jpegBytes, canvas.width, canvas.height);
    triggerBlobDownload(pdfBlob, filename);
}

window.HimatifCert = {
    renderCertificateToCanvas,
    downloadCertificatePng,
    downloadCertificatePdf,
    downloadPddGuideOverlay,
};
