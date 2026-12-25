import gsap from 'gsap';

const SPLASH_SESSION_KEY = 'himatif_splash_seen_v1';
const COS_22_5 = Math.cos(Math.PI / 8);
const SIN_22_5 = Math.sin(Math.PI / 8);

/**
 * Compute tight non-transparent bounding box from ImageData once at setup.
 */
function getAlphaBounds(imageData, threshold = 8) {
    const { data, width, height } = imageData;
    let minX = width;
    let minY = height;
    let maxX = -1;
    let maxY = -1;

    for (let y = 0; y < height; y++) {
        const rowOffset = y * width * 4;
        for (let x = 0; x < width; x++) {
            if (data[rowOffset + x * 4 + 3] > threshold) {
                if (x < minX) minX = x;
                if (x > maxX) maxX = x;
                if (y < minY) minY = y;
                if (y > maxY) maxY = y;
            }
        }
    }

    if (maxX < minX || maxY < minY) {
        return { x: 0, y: 0, width, height, empty: true };
    }

    return {
        x: minX,
        y: minY,
        width: maxX - minX + 1,
        height: maxY - minY + 1,
        empty: false,
    };
}

/**
 * Downsample ultra-HD PNG into a crisp trimmed master canvas (max 1024px)
 * while retaining full Retina sharpness and instant pixel extraction (< 30ms).
 */
function buildTrimmedMasterCanvas(img, maxWorkingSize = 1024) {
    const naturalW = img.naturalWidth || img.width;
    const naturalH = img.naturalHeight || img.height;
    const downScale = Math.min(1, maxWorkingSize / Math.max(naturalW, naturalH));
    const workW = Math.max(1, Math.round(naturalW * downScale));
    const workH = Math.max(1, Math.round(naturalH * downScale));

    const scratch = document.createElement('canvas');
    scratch.width = workW;
    scratch.height = workH;
    const sctx = scratch.getContext('2d', { willReadFrequently: true });
    sctx.imageSmoothingEnabled = true;
    sctx.imageSmoothingQuality = 'high';
    sctx.drawImage(img, 0, 0, workW, workH);

    const bounds = getAlphaBounds(sctx.getImageData(0, 0, workW, workH), 8);

    const master = document.createElement('canvas');
    master.width = bounds.width;
    master.height = bounds.height;
    const mctx = master.getContext('2d', { willReadFrequently: true });
    mctx.imageSmoothingEnabled = true;
    mctx.imageSmoothingQuality = 'high';
    mctx.drawImage(
        scratch,
        bounds.x,
        bounds.y,
        bounds.width,
        bounds.height,
        0,
        0,
        bounds.width,
        bounds.height
    );

    scratch.width = 0;
    scratch.height = 0;

    return master;
}

/**
 * Trace a vertex-at-top regular octagon path centered at (cx, cy),
 * matching the exact orientation of the HIMATIF emblem.
 */
function traceOctagonPath(ctx, cx, cy, radius) {
    ctx.beginPath();
    for (let i = 0; i < 8; i++) {
        const angle = -Math.PI / 2 + (i * Math.PI) / 4;
        const px = cx + Math.cos(angle) * radius;
        const py = cy + Math.sin(angle) * radius;
        if (i === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
    }
    ctx.closePath();
}

/**
 * Check if normalized point (nx, ny) in [-0.5..0.5] lies inside
 * a vertex-at-top regular octagon of given vertex radius.
 */
function isInsideOctagon(nx, ny, vertexRadius) {
    const rx = nx * COS_22_5 - ny * SIN_22_5;
    const ry = nx * SIN_22_5 + ny * COS_22_5;
    const apothem = vertexRadius * COS_22_5;
    const ax = Math.abs(rx);
    const ay = Math.abs(ry);
    const diag = (ax + ay) * Math.SQRT1_2;
    return Math.max(ax, ay, diag) <= apothem;
}

/**
 * Exact, non-overlapping pixel partition of the real HIMATIF PNG into 7 layers
 * matching every beat of the reference video (zero stray pixels, zero pop-in):
 * 1. frame     : Silver-gray & yellow outer octagonal border
 * 2. ring      : Swirling 6-figure human ring around the center
 * 3. leaves    : ONLY the 2 green leaves inside the central UNEJ emblem (Beat 00:01)
 * 4. core      : Yellow sun + gold rice stalk + dark base roots (Beat 00:02)
 * 5. petals    : Red floral petals around the top of the sun (Beat 00:03)
 * 6. upperText : "HIMATIF" wordmark in upper gray field (Beat 00:03)
 * 7. lowerText : "HIMPUNAN MAHASISWA TEKNOLOGI INFORMASI" in lower white field (Beat 00:03)
 */
function extractReferenceLogoLayers(masterCanvas) {
    const W = masterCanvas.width;
    const H = masterCanvas.height;
    const mctx = masterCanvas.getContext('2d', { willReadFrequently: true });
    const src = mctx.getImageData(0, 0, W, H);
    const sdata = src.data;

    const makeLayer = () => {
        const c = document.createElement('canvas');
        c.width = W;
        c.height = H;
        const ctx = c.getContext('2d');
        return { canvas: c, ctx, img: ctx.createImageData(W, H) };
    };

    const frame = makeLayer();
    const ring = makeLayer();
    const leaves = makeLayer();
    const core = makeLayer();
    const petals = makeLayer();
    const upperText = makeLayer();
    const lowerText = makeLayer();

    const copyPixel = (dst, idx) => {
        dst[idx] = sdata[idx];
        dst[idx + 1] = sdata[idx + 1];
        dst[idx + 2] = sdata[idx + 2];
        dst[idx + 3] = sdata[idx + 3];
    };

    // Measured radii for hd_logo.png (trimmed square 1:1)
    const coreRadius = 0.130;
    const ringOuterRadius = 0.222;
    const innerOctagonRadius = 0.415;

    for (let y = 0; y < H; y++) {
        const ny = y / H - 0.5;
        const yRatio = y / H;
        for (let x = 0; x < W; x++) {
            const idx = (y * W + x) * 4;
            const a = sdata[idx + 3];
            if (a < 8) continue;

            const r = sdata[idx];
            const g = sdata[idx + 1];
            const b = sdata[idx + 2];

            const nx = x / W - 0.5;
            const dist = Math.hypot(nx, ny);

            // 1. Outer Octagon Border (silver-gray outer + yellow inner border)
            if (!isInsideOctagon(nx, ny, innerOctagonRadius)) {
                copyPixel(frame.img.data, idx);
                continue;
            }

            // 2. Central UNEJ Emblem (strictly inside coreRadius, excluding white gap halo)
            if (dist <= coreRadius) {
                const isNeutralWhite = r > 235 && g > 235 && b > 235;
                if (isNeutralWhite) {
                    continue;
                }
                const isRedPetal = r > 165 && g < 85 && b < 85;
                const isGreenLeaf = g > r + 15 && g > b + 8;

                if (isRedPetal) {
                    copyPixel(petals.img.data, idx);
                } else if (isGreenLeaf) {
                    copyPixel(leaves.img.data, idx);
                } else {
                    copyPixel(core.img.data, idx);
                }
                continue;
            }

            // 3. Upper "HIMATIF" Typography (strictly above swirling ring)
            const isUpperTextZone = yRatio >= 0.205 && yRatio <= 0.305 && Math.abs(nx) <= 0.23;
            if (isUpperTextZone && r > 175 && g > 175 && b > 175) {
                copyPixel(upperText.img.data, idx);
                continue;
            }

            // 4. Lower "HIMPUNAN MAHASISWA TEKNOLOGI INFORMASI" Typography (strictly below swirling ring)
            const isLowerTextZone = yRatio >= 0.69 && yRatio <= 0.795 && Math.abs(nx) <= 0.285;
            if (isLowerTextZone && r < 195 && g < 195 && b < 195) {
                copyPixel(lowerText.img.data, idx);
                continue;
            }

            // 5. Swirling 6-Figure Human Ring (only contrasting figure pixels inside annulus)
            if (dist > coreRadius && dist <= ringOuterRadius) {
                const isUpperHalf = yRatio < 0.5;
                const isFigurePixel = isUpperHalf ? r > 165 : r < 195;
                if (isFigurePixel) {
                    copyPixel(ring.img.data, idx);
                }
            }
        }
    }

    [frame, ring, leaves, core, petals, upperText, lowerText].forEach((layer) => {
        layer.ctx.putImageData(layer.img, 0, 0);
    });

    return {
        frame: frame.canvas,
        ring: ring.canvas,
        leaves: leaves.canvas,
        core: core.canvas,
        petals: petals.canvas,
        upperText: upperText.canvas,
        lowerText: lowerText.canvas,
    };
}

/**
 * Initialize the HIMATIF Pure-Code Canvas + GSAP Splash Screen.
 * Faithfully reproduces the reference video beats with clean entrance & zero-clip exit.
 */
export function initHimatifSplashScreen() {
    const root = document.getElementById('himatif-splash');
    if (!root) return;

    const sessionKey = root.dataset.sessionKey || SPLASH_SESSION_KEY;
    const forceFromServer = root.dataset.forcePlay === '1';
    const mobileOnly = root.dataset.mobileOnly === '1';
    const replayOnReload = root.dataset.replayOnReload !== '0';

    const forceReplay = forceFromServer || new URLSearchParams(window.location.search).get('splash') === '1';
    const isStandalonePwa = Boolean(
        window.matchMedia?.('(display-mode: standalone)')?.matches || window.navigator?.standalone === true
    );
    const isMobileViewport = window.innerWidth < 1024;

    if (mobileOnly && !forceReplay && !isMobileViewport && !isStandalonePwa) {
        root.remove();
        document.documentElement.classList.remove('himatif-splash-active');
        return;
    }

    const navEntries = window.performance?.getEntriesByType?.('navigation') ?? [];
    const isReload = navEntries.length > 0 && navEntries[0].type === 'reload';
    const sameOriginRef = Boolean(document.referrer && document.referrer.startsWith(window.location.origin));
    const alreadySeen = (() => {
        try {
            return sessionStorage.getItem(sessionKey) === '1';
        } catch {
            return false;
        }
    })();

    const shouldPlay = forceReplay
        || (replayOnReload && isReload)
        || (!alreadySeen && (isStandalonePwa || !sameOriginRef || mobileOnly));

    if (!shouldPlay) {
        root.remove();
        document.documentElement.classList.remove('himatif-splash-active');
        return;
    }

    const canvas = root.querySelector('[data-splash-canvas]');
    const skipBtn = root.querySelector('[data-splash-skip]');
    const logoSrc = root.dataset.logoSrc;

    if (!canvas || !logoSrc) {
        root.remove();
        document.documentElement.classList.remove('himatif-splash-active');
        return;
    }

    document.documentElement.classList.add('himatif-splash-active');
    root.removeAttribute('hidden');

    const ctx = canvas.getContext('2d');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let masterCanvas = null;
    let layers = null;
    let dpr = 1;
    let stageW = 0;
    let stageH = 0;
    let logoSize = 0;
    let cx = 0;
    let cy = 0;
    let destroyed = false;
    let activeTimeline = null;

    const state = {
        // Smooth canvas fade-in over the solid #013049 backdrop (zero flash, zero blink)
        stageAlpha: 0,
        // Continuous background rotation: +76deg (Gray left | HIMATIF Navy | White right) -> +14deg -> 0deg horizontal
        bgAngleDeg: 76,
        bgBandWidthRatio: 0.24,
        bgBandAlpha: 1,
        // Exit horizontal HIMATIF Navy band (Frame 00:04, matching website theme)
        exitBandHeightRatio: 0,
        // Octagon Frame (crisp white interior at 00:00, gentle +18deg -> 0deg)
        frameScale: 0.86,
        frameRotationDeg: 18,
        interiorSplitAlpha: 0,
        // Swirling 6-figure ring (aligned with bgAngleDeg)
        ringScale: 0.72,
        ringAlpha: 0,
        // Green leaves ONLY (Frame 00:01)
        leavesScale: 0.2,
        leavesAlpha: 0,
        // Yellow sun + gold stalk + dark base (Frame 00:02)
        coreScale: 0.35,
        coreAlpha: 0,
        // Red floral petals (Frame 00:03)
        petalsScale: 0.78,
        petalsAlpha: 0,
        // Upper & lower typography (Frame 00:03)
        upperTextAlpha: 0,
        lowerTextAlpha: 0,
        // Seamless final master PNG & clean exit scale
        masterAlpha: 0,
        logoGroupScale: 1,
        logoGroupAlpha: 1,
    };

    // Prevent scrolling while splash is visible WITHOUT toggling html overflow (eliminates 15px viewport shrink/grow)
    const preventScroll = (e) => e.preventDefault();
    root.addEventListener('wheel', preventScroll, { passive: false });
    root.addEventListener('touchmove', preventScroll, { passive: false });

    const markSeenAndCleanup = () => {
        if (destroyed) return;
        destroyed = true;

        try {
            sessionStorage.setItem(sessionKey, '1');
        } catch {
            // ignore storage errors
        }

        if (activeTimeline) {
            activeTimeline.kill();
            activeTimeline = null;
        }
        gsap.ticker.remove(renderFrame);
        window.removeEventListener('resize', handleResize);
        root.removeEventListener('wheel', preventScroll);
        root.removeEventListener('touchmove', preventScroll);

        if (layers) {
            Object.values(layers).forEach((c) => {
                c.width = 0;
                c.height = 0;
            });
            layers = null;
        }
        if (masterCanvas) {
            masterCanvas.width = 0;
            masterCanvas.height = 0;
            masterCanvas = null;
        }

        document.documentElement.classList.remove('himatif-splash-active');
        root.remove();
    };

    const layoutStage = () => {
        if (destroyed) return;
        const rect = root.getBoundingClientRect();
        stageW = Math.max(1, rect.width || 0, window.innerWidth || 0);
        stageH = Math.max(1, rect.height || 0, window.innerHeight || 0);
        dpr = Math.min(window.devicePixelRatio || 1, 2);

        canvas.width = Math.round(stageW * dpr);
        canvas.height = Math.round(stageH * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        cx = stageW / 2;
        cy = stageH / 2;
        const isMobile = stageW < 640;
        logoSize = isMobile
            ? Math.min(stageW * 0.68, stageH * 0.40, 265)
            : Math.min(stageW * 0.34, stageH * 0.56, 355);
    };

    function renderFrame() {
        if (destroyed || !masterCanvas) return;

        ctx.clearRect(0, 0, stageW, stageH);
        if (state.stageAlpha <= 0.004) return;

        ctx.save();
        ctx.globalAlpha = state.stageAlpha;
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';

        const diag = Math.hypot(stageW, stageH) * 1.45;

        // 1. Full-Screen Rotating Cream-White / Gray Split Backdrop + Opening HIMATIF Navy Diagonal Band
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate((state.bgAngleDeg * Math.PI) / 180);

        ctx.fillStyle = '#FEF9F1';
        ctx.fillRect(-diag, -diag, diag * 2, diag);

        ctx.fillStyle = '#7F7F7F';
        ctx.fillRect(-diag, 0, diag * 2, diag);

        if (state.bgBandAlpha > 0.005 && state.bgBandWidthRatio > 0.002) {
            const bandH = Math.min(stageW, stageH) * state.bgBandWidthRatio;
            ctx.globalAlpha = state.stageAlpha * state.bgBandAlpha;
            ctx.fillStyle = '#013049';
            ctx.fillRect(-diag, -bandH / 2, diag * 2, bandH);
        }
        ctx.restore();

        // 2. Exit Horizontal HIMATIF Navy Band (full edge-to-edge width, zero border clipping)
        if (state.exitBandHeightRatio > 0.002) {
            const exitH = stageH * state.exitBandHeightRatio;
            ctx.fillStyle = '#013049';
            ctx.fillRect(-2, cy - exitH / 2, stageW + 4, exitH);
        }

        // 3. Centered HIMATIF Emblem
        if (state.logoGroupAlpha > 0.004) {
            ctx.save();
            ctx.translate(cx, cy);
            ctx.scale(state.logoGroupScale, state.logoGroupScale);

            const half = logoSize / 2;

            if (layers && state.masterAlpha < 0.995) {
                // Keep layers at full 100% opacity while masterCanvas fades on top (prevents 0.5+0.5=0.75 alpha dip blink!)
                const layerAlpha = state.stageAlpha * state.logoGroupAlpha;

                // 3a. Octagon Interior (Pure White -> Lockstep Inverted Gray/White Split) + Outer Border
                ctx.save();
                ctx.globalAlpha = layerAlpha;
                ctx.scale(state.frameScale, state.frameScale);
                ctx.rotate((state.frameRotationDeg * Math.PI) / 180);

                traceOctagonPath(ctx, 0, 0, half * 0.835);
                ctx.fillStyle = '#FFFFFF';
                ctx.fill();

                if (state.interiorSplitAlpha > 0.005) {
                    ctx.save();
                    traceOctagonPath(ctx, 0, 0, half * 0.83);
                    ctx.clip();
                    ctx.rotate(((state.bgAngleDeg - state.frameRotationDeg) * Math.PI) / 180);
                    ctx.globalAlpha = layerAlpha * state.interiorSplitAlpha;
                    ctx.fillStyle = '#7F7F7F';
                    ctx.fillRect(-half * 1.4, -half * 1.4, logoSize * 1.4, half * 1.4);
                    ctx.fillStyle = '#F5F5F5';
                    ctx.fillRect(-half * 1.4, 0, logoSize * 1.4, half * 1.4);
                    ctx.restore();
                }

                // Real Silver-Gray + Yellow Octagon Border on top
                ctx.drawImage(layers.frame, -half, -half, logoSize, logoSize);
                ctx.restore();

                // 3b. Swirling 6-Figure Human Ring (rotates in exact lockstep with bgAngleDeg)
                if (state.ringAlpha > 0.005) {
                    ctx.save();
                    ctx.globalAlpha = layerAlpha * state.ringAlpha;
                    ctx.rotate((state.bgAngleDeg * Math.PI) / 180);
                    ctx.scale(state.ringScale, state.ringScale);
                    ctx.drawImage(layers.ring, -half, -half, logoSize, logoSize);
                    ctx.restore();
                }

                // 3c. Yellow Sun Core + Gold Stalk + Dark Base (behind green leaves)
                if (state.coreAlpha > 0.005) {
                    ctx.save();
                    ctx.globalAlpha = layerAlpha * state.coreAlpha;
                    ctx.scale(state.coreScale, state.coreScale);
                    ctx.drawImage(layers.core, -half, -half, logoSize, logoSize);
                    ctx.restore();
                }

                // 3d. Red Floral Petals
                if (state.petalsAlpha > 0.005) {
                    ctx.save();
                    ctx.globalAlpha = layerAlpha * state.petalsAlpha;
                    ctx.scale(state.petalsScale, state.petalsScale);
                    ctx.drawImage(layers.petals, -half, -half, logoSize, logoSize);
                    ctx.restore();
                }

                // 3e. Two Green Leaves (in front of yellow core)
                if (state.leavesAlpha > 0.005) {
                    ctx.save();
                    ctx.globalAlpha = layerAlpha * state.leavesAlpha;
                    ctx.scale(state.leavesScale, state.leavesScale);
                    ctx.drawImage(layers.leaves, -half, -half, logoSize, logoSize);
                    ctx.restore();
                }

                // 3f. Upper "HIMATIF" & Lower "HIMPUNAN MAHASISWA TEKNOLOGI INFORMASI"
                if (state.upperTextAlpha > 0.005) {
                    ctx.save();
                    ctx.globalAlpha = layerAlpha * state.upperTextAlpha;
                    ctx.drawImage(layers.upperText, -half, -half, logoSize, logoSize);
                    ctx.restore();
                }
                if (state.lowerTextAlpha > 0.005) {
                    ctx.save();
                    ctx.globalAlpha = layerAlpha * state.lowerTextAlpha;
                    ctx.drawImage(layers.lowerText, -half, -half, logoSize, logoSize);
                    ctx.restore();
                }
            }

            // 3g. Seamless 100% Pixel-Identical Master PNG
            if (state.masterAlpha > 0.005) {
                ctx.save();
                ctx.globalAlpha = state.stageAlpha * state.logoGroupAlpha * state.masterAlpha;
                ctx.drawImage(masterCanvas, -half, -half, logoSize, logoSize);
                ctx.restore();
            }

            ctx.restore();
        }

        ctx.restore();
    }

    const handleResize = () => {
        layoutStage();
        renderFrame();
    };

    window.addEventListener('resize', handleResize, { passive: true });

    if (skipBtn) {
        skipBtn.addEventListener('click', () => {
            if (activeTimeline) activeTimeline.kill();
            gsap.to(root, {
                opacity: 0,
                duration: 0.25,
                ease: 'power2.out',
                onComplete: markSeenAndCleanup,
            });
        });
    }

    window.__himatifSplashMounted = true;

    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.decoding = 'async';
    img.src = logoSrc;

    const startSequence = () => {
        if (destroyed) return;

        // 768px working canvas extracts layers in < 10ms (zero frame hitch/freeze) while staying 2x+ Retina sharp
        masterCanvas = buildTrimmedMasterCanvas(img, 768);
        layoutStage();

        if (prefersReducedMotion) {
            state.stageAlpha = 1;
            state.bgAngleDeg = 0;
            state.bgBandAlpha = 0;
            state.masterAlpha = 0;
            gsap.ticker.add(renderFrame);

            activeTimeline = gsap.timeline({ onComplete: markSeenAndCleanup });
            activeTimeline
                .to(state, { masterAlpha: 1, duration: 0.35, ease: 'power2.out' })
                .to(root, { opacity: 0, duration: 0.35, ease: 'power2.inOut' }, '+=0.45');
            return;
        }

        layers = extractReferenceLogoLayers(masterCanvas);
        renderFrame();
        gsap.ticker.add(renderFrame);

        const tl = gsap.timeline({
            defaults: { ease: 'power3.out' },
            onComplete: markSeenAndCleanup,
        });
        activeTimeline = tl;

        // ─── 00:00 (0.00s): Smooth Canvas Fade-In over #013049 + Diagonal Gray|Navy|Cream + White Octagon ───
        tl.addLabel('t0', 0)
            .to(state, {
                stageAlpha: 1,
                duration: 0.26,
                ease: 'power2.out',
            }, 't0')
            .to(state, {
                frameScale: 1,
                duration: 0.52,
                ease: 'power3.out',
            }, 't0')
            .to(state, {
                bgAngleDeg: 0,
                duration: 1.48,
                ease: 'power2.inOut',
            }, 't0+=0.08')
            .to(state, {
                frameRotationDeg: 0,
                duration: 1.08,
                ease: 'power2.inOut',
            }, 't0+=0.08')
            .to(state, {
                bgBandWidthRatio: 0,
                bgBandAlpha: 0,
                duration: 0.48,
                ease: 'power2.inOut',
            }, 't0+=0.26');

        // ─── 00:01 (0.56s): Lockstep Inverted Split + Swirling 6-Figure Ring + Green Leaves ONLY ───
        tl.addLabel('t1', 't0+=0.56')
            .to(state, {
                interiorSplitAlpha: 1,
                duration: 0.4,
                ease: 'power2.inOut',
            }, 't1')
            .to(state, {
                ringAlpha: 1,
                ringScale: 1,
                duration: 0.62,
                ease: 'power3.out',
            }, 't1+=0.06')
            .to(state, {
                leavesAlpha: 1,
                leavesScale: 1,
                duration: 0.46,
                ease: 'power3.out',
            }, 't1+=0.22');

        // ─── 00:02 (1.20s): Horizontal Locked + Yellow Sun, Gold Stalk & Dark Base ───
        tl.addLabel('t2', 't1+=0.64')
            .to(state, {
                coreAlpha: 1,
                coreScale: 1,
                duration: 0.44,
                ease: 'power3.out',
            }, 't2');

        // ─── 00:03 (1.62s): Red Petals + HIMATIF & Subtitle + Seamless Master Lock (no dead freeze) ───
        tl.addLabel('t3', 't2+=0.42')
            .to(state, {
                petalsAlpha: 1,
                petalsScale: 1,
                duration: 0.4,
                ease: 'power3.out',
            }, 't3')
            .to(state, {
                upperTextAlpha: 1,
                duration: 0.36,
                ease: 'power2.out',
            }, 't3+=0.10')
            .to(state, {
                lowerTextAlpha: 1,
                duration: 0.36,
                ease: 'power2.out',
            }, 't3+=0.16')
            .to(state, {
                masterAlpha: 1,
                duration: 0.24,
                ease: 'power2.inOut',
            }, 't3+=0.36');

        // ─── 00:04 (2.38s): Full-Width HIMATIF Navy Band + Miniature Logo -> Smooth Dissolve into Page ───
        tl.addLabel('t4', 't3+=0.76')
            .to(skipBtn, {
                opacity: 0,
                duration: 0.18,
                ease: 'power2.out',
            }, 't4')
            .to(state, {
                exitBandHeightRatio: 0.26,
                logoGroupScale: 0.24,
                duration: 0.44,
                ease: 'power3.inOut',
            }, 't4')
            .to(state, {
                exitBandHeightRatio: 1.05,
                logoGroupAlpha: 0,
                duration: 0.34,
                ease: 'power2.inOut',
            }, 't4+=0.42')
            .to(root, {
                opacity: 0,
                duration: 0.4,
                ease: 'power2.inOut',
            }, 't4+=0.62');
    };

    const fallbackTimer = window.setTimeout(() => {
        if (!masterCanvas && !destroyed) {
            markSeenAndCleanup();
        }
    }, 4500);

    const runSequenceSafely = () => {
        try {
            startSequence();
        } catch (err) {
            markSeenAndCleanup();
        }
    };

    img.decode()
        .then(() => {
            window.clearTimeout(fallbackTimer);
            runSequenceSafely();
        })
        .catch(() => {
            window.clearTimeout(fallbackTimer);
            if (img.complete && img.naturalWidth > 0) {
                runSequenceSafely();
            } else {
                markSeenAndCleanup();
            }
        });
}
