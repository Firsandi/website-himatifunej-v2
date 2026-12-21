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
 * Render a certificate payload onto a target HTMLCanvasElement at native template resolution.
 */
export async function renderCertificateToCanvas(canvas, payload) {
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

    return canvas;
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
};
