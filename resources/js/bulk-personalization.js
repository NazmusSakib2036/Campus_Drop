import * as XLSX from 'xlsx';
import JSZip from 'jszip';

export const VALID_SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];

export const PATTERN_PRESETS = [
    { id: 'none', name: 'None (Solid)', type: 'none' },
    { id: 'diagonal_stripes', name: 'Athletic Stripes', type: 'stripes' },
    { id: 'chevron', name: 'Varsity Chevron', type: 'chevron' },
    { id: 'dots', name: 'Halftone Dots', type: 'dots' },
    { id: 'grid', name: 'Cyber Grid', type: 'grid' },
    { id: 'gradient_nub', name: 'NUB Royal Fade', type: 'gradient', c1: '#1E3A8A', c2: '#06B6D4' },
    { id: 'gradient_cyber', name: 'Cyber Violet', type: 'gradient', c1: '#7C3AED', c2: '#06B6D4' },
    { id: 'gradient_sunset', name: 'Sunset Flame', type: 'gradient', c1: '#F43F5E', c2: '#F59E0B' },
    { id: 'gradient_ocean', name: 'Deep Ocean', type: 'gradient', c1: '#0F766E', c2: '#38BDF8' },
    { id: 'gradient_fire', name: 'Crimson Gold', type: 'gradient', c1: '#991B1B', c2: '#FBBF24' },
];

export const BUILTIN_VECTOR_GRAPHICS = [
    { label: 'NUB CSE Crest', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><polygon points="120,14 212,62 198,176 120,226 42,176 28,62" fill="#0F172A" stroke="#06B6D4" stroke-width="8"/><polygon points="120,34 192,72 180,164 120,206 60,164 48,72" fill="none" stroke="#38BDF8" stroke-width="3" stroke-dasharray="10 6"/><text x="120" y="106" font-family="Arial,sans-serif" font-weight="900" font-size="38" fill="#FFFFFF" text-anchor="middle">NUB</text><text x="120" y="148" font-family="Arial,sans-serif" font-weight="900" font-size="32" fill="#06B6D4" text-anchor="middle">CSE</text><text x="120" y="178" font-family="Arial,sans-serif" font-weight="700" font-size="14" fill="#CBD5E1" text-anchor="middle" letter-spacing="2">2026</text></svg>' },
    { label: 'CampusDrop Shield', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><path d="M120 18 L206 52 L192 162 L120 222 L48 162 L34 52 Z" fill="#1E1B4B" stroke="#F59E0B" stroke-width="8"/><text x="120" y="114" font-family="Arial,sans-serif" font-weight="900" font-size="56" fill="#FBBF24" text-anchor="middle">CD</text><text x="120" y="156" font-family="Arial,sans-serif" font-weight="800" font-size="18" fill="#FFFFFF" text-anchor="middle" letter-spacing="3">VARSITY</text></svg>' },
    { label: 'Esports Star', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><circle cx="120" cy="120" r="100" fill="#0F172A" stroke="#7C3AED" stroke-width="10"/><polygon points="120,38 143,96 206,96 154,132 174,192 120,156 66,192 86,132 34,96 97,96" fill="#06B6D4" stroke="#FFFFFF" stroke-width="4"/></svg>' },
    { label: 'Lightning Bolt', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><circle cx="120" cy="120" r="100" fill="#111827" stroke="#F59E0B" stroke-width="8"/><polygon points="136,28 64,132 118,132 100,212 178,108 124,108" fill="#FBBF24" stroke="#FFFFFF" stroke-width="4"/></svg>' },
    { label: 'Champions Crown', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><polygon points="28,176 48,74 92,120 120,56 148,120 192,74 212,176" fill="#F59E0B" stroke="#FFFFFF" stroke-width="6" stroke-linejoin="round"/><rect x="30" y="182" width="180" height="22" rx="10" fill="#0F172A" stroke="#FBBF24" stroke-width="4"/></svg>' },
    { label: 'Robotics Hex', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><polygon points="120,18 208,68 208,172 120,222 32,172 32,68" fill="#0B1120" stroke="#10B981" stroke-width="8"/><circle cx="120" cy="120" r="46" fill="none" stroke="#34D399" stroke-width="6"/><text x="120" y="132" font-family="monospace" font-weight="900" font-size="38" fill="#FFFFFF" text-anchor="middle">AI</text></svg>' },
    { label: 'Wings Emblem', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><path d="M120 140 L30 70 L56 122 L28 134 L76 156 L120 190 L164 156 L212 134 L184 122 L210 70 Z" fill="#4F46E5" stroke="#FFFFFF" stroke-width="5" stroke-linejoin="round"/><circle cx="120" cy="112" r="28" fill="#F59E0B" stroke="#FFFFFF" stroke-width="4"/></svg>' },
    { label: 'Football Badge', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><circle cx="120" cy="120" r="96" fill="#FFFFFF" stroke="#0F172A" stroke-width="10"/><polygon points="120,76 160,104 146,152 94,152 80,104" fill="#0F172A"/><line x1="120" y1="76" x2="120" y2="26" stroke="#0F172A" stroke-width="6"/><line x1="160" y1="104" x2="208" y2="88" stroke="#0F172A" stroke-width="6"/><line x1="80" y1="104" x2="32" y2="88" stroke="#0F172A" stroke-width="6"/><line x1="146" y1="152" x2="178" y2="196" stroke="#0F172A" stroke-width="6"/><line x1="94" y1="152" x2="62" y2="196" stroke="#0F172A" stroke-width="6"/></svg>' },
    { label: 'Coding Terminal', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><rect x="22" y="42" width="196" height="156" rx="22" fill="#0F172A" stroke="#38BDF8" stroke-width="8"/><circle cx="54" cy="72" r="7" fill="#F43F5E"/><circle cx="78" cy="72" r="7" fill="#FBBF24"/><circle cx="102" cy="72" r="7" fill="#10B981"/><path d="M68 112 L96 132 L68 152 M172 112 L144 132 L172 152 M126 102 L114 162" fill="none" stroke="#38BDF8" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/></svg>' },
    { label: 'Est. 2026 Seal', svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><circle cx="120" cy="120" r="98" fill="#0F172A" stroke="#E2E8F0" stroke-width="6"/><circle cx="120" cy="120" r="82" fill="none" stroke="#F59E0B" stroke-width="3" stroke-dasharray="8 6"/><text x="120" y="102" font-family="Arial,sans-serif" font-weight="800" font-size="22" fill="#FBBF24" text-anchor="middle" letter-spacing="4">ESTABLISHED</text><text x="120" y="150" font-family="Arial,sans-serif" font-weight="900" font-size="48" fill="#FFFFFF" text-anchor="middle">2026</text></svg>' },
].map((g) => ({
    ...g,
    dataUrl: 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(g.svg),
}));

export function drawPatternToCtx(ctx, patternId, W, H, opacity = 0.55) {
    if (!patternId || patternId === 'none') return;
    const preset = PATTERN_PRESETS.find((p) => p.id === patternId);
    if (!preset) return;

    ctx.save();
    ctx.globalAlpha = Math.max(0.05, Math.min(1, Number(opacity) || 0.55));
    if (preset.type === 'gradient') {
        const grad = ctx.createLinearGradient(0, 0, W, H);
        grad.addColorStop(0, preset.c1);
        grad.addColorStop(1, preset.c2);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);
    } else if (preset.type === 'stripes') {
        ctx.strokeStyle = 'rgba(255,255,255,0.28)';
        const step = Math.max(18, W * 0.08);
        ctx.lineWidth = step * 0.35;
        for (let x = -H; x < W + H; x += step) {
            ctx.beginPath();
            ctx.moveTo(x, H);
            ctx.lineTo(x + H * 0.65, 0);
            ctx.stroke();
        }
    } else if (preset.type === 'chevron') {
        ctx.strokeStyle = 'rgba(255,255,255,0.28)';
        const step = Math.max(24, H * 0.1);
        ctx.lineWidth = step * 0.25;
        for (let y = -step; y < H + step; y += step) {
            ctx.beginPath();
            ctx.moveTo(0, y + step * 0.5);
            ctx.lineTo(W / 2, y);
            ctx.lineTo(W, y + step * 0.5);
            ctx.stroke();
        }
    } else if (preset.type === 'dots') {
        ctx.fillStyle = 'rgba(255,255,255,0.32)';
        const gap = Math.max(16, W * 0.065);
        const r = gap * 0.16;
        for (let y = gap / 2; y < H; y += gap) {
            for (let x = gap / 2; x < W; x += gap) {
                ctx.beginPath();
                ctx.arc(x, y, r, 0, Math.PI * 2);
                ctx.fill();
            }
        }
    } else if (preset.type === 'grid') {
        ctx.strokeStyle = 'rgba(56,189,248,0.32)';
        ctx.lineWidth = Math.max(1, W * 0.004);
        const gap = Math.max(20, W * 0.08);
        for (let x = 0; x <= W; x += gap) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x, H);
            ctx.stroke();
        }
        for (let y = 0; y <= H; y += gap) {
            ctx.beginPath();
            ctx.moveTo(0, y);
            ctx.lineTo(W, y);
            ctx.stroke();
        }
    }
    ctx.restore();
}

export function drawShapeLayerToCtx(ctx, layer, sx, sy, sc) {
    ctx.save();
    ctx.translate((layer.left || 0) * sx, (layer.top || 0) * sy);
    if (layer.angle) ctx.rotate((layer.angle * Math.PI) / 180);
    if (layer.flipX || layer.flipY) ctx.scale(layer.flipX ? -1 : 1, layer.flipY ? -1 : 1);
    ctx.globalAlpha = layer.opacity ?? 1;

    const w = (layer.width || 100) * (layer.scaleX || 1) * sx;
    const h = (layer.height || 100) * (layer.scaleY || 1) * sy;
    const r = Math.min(w, h) / 2;

    ctx.fillStyle = layer.fill || 'transparent';
    ctx.strokeStyle = layer.stroke || '#FFFFFF';
    ctx.lineWidth = (Number(layer.strokeWidth) || 0) * sc;

    const kind = layer.shapeKind || 'rect';
    ctx.beginPath();
    if (kind === 'circle') {
        ctx.ellipse(0, 0, w / 2, h / 2, 0, 0, Math.PI * 2);
    } else if (kind === 'triangle') {
        ctx.moveTo(0, -h / 2);
        ctx.lineTo(w / 2, h / 2);
        ctx.lineTo(-w / 2, h / 2);
        ctx.closePath();
    } else if (kind === 'diamond') {
        ctx.moveTo(0, -h / 2);
        ctx.lineTo(w / 2, 0);
        ctx.lineTo(0, h / 2);
        ctx.lineTo(-w / 2, 0);
        ctx.closePath();
    } else if (kind === 'hexagon') {
        for (let i = 0; i < 6; i++) {
            const a = (Math.PI / 3) * i - Math.PI / 2;
            const px = Math.cos(a) * r;
            const py = Math.sin(a) * r;
            if (i === 0) ctx.moveTo(px, py);
            else ctx.lineTo(px, py);
        }
        ctx.closePath();
    } else if (kind === 'star') {
        for (let i = 0; i < 10; i++) {
            const rad = i % 2 === 0 ? r : r * 0.45;
            const a = (Math.PI / 5) * i - Math.PI / 2;
            const px = Math.cos(a) * rad;
            const py = Math.sin(a) * rad;
            if (i === 0) ctx.moveTo(px, py);
            else ctx.lineTo(px, py);
        }
        ctx.closePath();
    } else if (kind === 'shield') {
        ctx.moveTo(0, -h / 2);
        ctx.lineTo(w * 0.48, -h * 0.28);
        ctx.lineTo(w * 0.4, h * 0.22);
        ctx.lineTo(0, h / 2);
        ctx.lineTo(-w * 0.4, h * 0.22);
        ctx.lineTo(-w * 0.48, -h * 0.28);
        ctx.closePath();
    } else if (kind === 'heart') {
        ctx.moveTo(0, h * 0.45);
        ctx.bezierCurveTo(-w * 0.6, h * 0.05, -w * 0.6, -h * 0.48, 0, -h * 0.16);
        ctx.bezierCurveTo(w * 0.6, -h * 0.48, w * 0.6, h * 0.05, 0, h * 0.45);
        ctx.closePath();
    } else if (kind === 'line') {
        ctx.moveTo(-w / 2, 0);
        ctx.lineTo(w / 2, 0);
    } else {
        ctx.rect(-w / 2, -h / 2, w, h);
    }

    if (kind !== 'line' && layer.fill && layer.fill !== 'transparent') {
        ctx.fill();
    }
    if ((Number(layer.strokeWidth) || 0) > 0 && layer.stroke) {
        ctx.stroke();
    }
    ctx.restore();
}

export const AVAILABLE_FONTS = [
    { label: 'Noto Sans Bengali (বাংলা + EN)', value: 'Noto Sans Bengali', isBangla: true },
    { label: 'Hind Siliguri (বাংলা + EN)', value: 'Hind Siliguri', isBangla: true },
    { label: 'Oswald (Athletic Varsity)', value: 'Oswald', isBangla: false },
    { label: 'Bebas Neue (Tall Sports)', value: 'Bebas Neue', isBangla: false },
    { label: 'Anton (Bold Block)', value: 'Anton', isBangla: false },
    { label: 'Space Grotesk (Modern Tech)', value: 'Space Grotesk', isBangla: false },
    { label: 'Plus Jakarta Sans (Clean)', value: 'Plus Jakarta Sans', isBangla: false },
];

export const SAMPLE_ROWS_20 = [
    { sl: '1',  name: 'NAZMUS SAKIB',                               number: '07', size: 'L' },
    { sl: '2',  name: 'FATEMA JANNAT',                              number: '10', size: 'M' },
    { sl: '3',  name: 'মোঃ আব্দুল্লাহ আল মামুন',                    number: '09', size: 'XL' },
    { sl: '4',  name: 'ALEXANDER CHRISTOPHER MONTGOMERY-JHONSON',   number: '99', size: 'XXL' },
    { sl: '5',  name: 'প্রান্তিক চক্রবর্তী',                          number: '11', size: 'L' },
    { sl: '6',  name: 'TANVIR AHMED',                               number: '01', size: 'M' },
    { sl: '7',  name: 'তানভীর আহম্মেদ শুভ্র',                        number: '07', size: 'L' }, // Intentional duplicate "07" warning
    { sl: '8',  name: 'RAFIQUL ISLAM',                              number: '14', size: 'XL' },
    { sl: '9',  name: 'নুসরাত জাহান তিশা',                          number: '03', size: 'S' },
    { sl: '10', name: 'FARHAN KABIR',                               number: '18', size: 'L' },
    { sl: '11', name: 'সাব্বির হোসেন',                               number: '22', size: 'M' },
    { sl: '12', name: 'MEHEDI HASAN',                               number: '05', size: 'XL' },
    { sl: '13', name: 'সাদিয়া আফরিন',                                number: '08', size: 'S' },
    { sl: '14', name: 'KAMRUL HASAN SHUVO',                         number: '24', size: 'XXL' },
    { sl: '15', name: 'রাকিবুল ইসলাম',                               number: '16', size: 'L' },
    { sl: '16', name: 'TAHMID CHOWDHURY',                           number: '30', size: 'M' },
    { sl: '17', name: 'আরিফুল হক',                                   number: '12', size: 'L' },
    { sl: '18', name: 'SAMIA SULTANA',                              number: '21', size: 'M' },
    { sl: '19', name: 'মাহমুদুল হাসান রনি',                          number: '15', size: 'XL' },
    { sl: '20', name: 'IMRAN HOSSAIN',                              number: '04', size: 'L' },
];

export const hasBanglaScript = (str) => /[\u0980-\u09FF]/.test(String(str || ''));

/**
 * Pick a Bangla-safe font fallback automatically if text contains Bangla characters.
 */
export function resolveRenderFont(requestedFont, text) {
    if (hasBanglaScript(text)) {
        if (requestedFont === 'Hind Siliguri' || requestedFont === 'Noto Sans Bengali') {
            return `"${requestedFont}", "Noto Sans Bengali", "Hind Siliguri", "Nirmala UI", sans-serif`;
        }
        return `"Noto Sans Bengali", "Hind Siliguri", "Nirmala UI", "${requestedFont}", sans-serif`;
    }
    return `"${requestedFont || 'Oswald'}", "Noto Sans Bengali", "Plus Jakarta Sans", sans-serif`;
}

/**
 * Ensure Google Fonts used in bulk canvas are loaded before rendering 300 DPI PNGs.
 */
export async function ensureBulkFontsLoaded() {
    if (!document.fonts || !document.fonts.load) return;
    const loads = [
        document.fonts.load('700 48px "Noto Sans Bengali"'),
        document.fonts.load('700 48px "Hind Siliguri"'),
        document.fonts.load('700 48px "Oswald"'),
        document.fonts.load('700 48px "Bebas Neue"'),
        document.fonts.load('700 48px "Anton"'),
        document.fonts.load('700 48px "Space Grotesk"'),
    ];
    try {
        await Promise.allSettled(loads);
        await document.fonts.ready;
    } catch (_) {}
}

/**
 * Build an auto-shrunk, HarfBuzz-shaped straight OR arched text rendering onto target ctx.
 * For Bangla arched text, we render the whole shaped word natively onto an offscreen canvas first,
 * then strip-warp it along the circular arc — guaranteeing ZERO broken conjuncts!
 */
export function drawDynamicText(ctx, text, opts) {
    const raw = String(text ?? '');
    if (!raw.trim()) return;

    const {
        x = 0,
        y = 0,
        fontSize = 48,
        fontFamily = 'Oswald',
        fontWeight = '700',
        fill = '#FFFFFF',
        stroke = '#000000',
        strokeWidth = 0,
        maxWidth = 300,
        arch = 0, // -100 to +100 (0 = straight, >0 = arch upward, <0 = smile downward)
    } = opts || {};

    const resolvedFont = resolveRenderFont(fontFamily, raw);
    const setFont = (sz) => {
        ctx.font = `${fontWeight} ${Math.max(8, sz)}px ${resolvedFont}`;
    };

    // 1. Auto-shrink fontSize until measured width <= maxWidth
    let activeSize = Math.max(8, Number(fontSize) || 48);
    setFont(activeSize);
    const measured = ctx.measureText(raw).width;
    if (maxWidth > 20 && measured > maxWidth) {
        activeSize = Math.max(8, activeSize * (maxWidth / measured) * 0.98);
        setFont(activeSize);
    }

    ctx.save();
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.lineJoin = 'round';
    ctx.miterLimit = 2;

    const curve = Number(arch) || 0;

    // 2. Straight rendering (always 100% native HarfBuzz shaping!)
    if (Math.abs(curve) < 2) {
        ctx.translate(x, y);
        if (strokeWidth > 0 && stroke) {
            ctx.strokeStyle = stroke;
            ctx.lineWidth = strokeWidth * 2;
            ctx.strokeText(raw, 0, 0);
        }
        ctx.fillStyle = fill;
        ctx.fillText(raw, 0, 0);
        ctx.restore();
        return;
    }

    // 3. Arched rendering: render full shaped word onto offscreen buffer first, then slice-warp!
    // Preserves ALL Bangla conjuncts, ligatures, ref, ya-phala & vowel signs 100% intact!
    const textWidth = Math.max(10, Math.ceil(ctx.measureText(raw).width));
    const padX = Math.ceil(strokeWidth * 2 + activeSize * 0.35);
    const padY = Math.ceil(strokeWidth * 2 + activeSize * 0.65);
    const offW = textWidth + padX * 2;
    const offH = Math.ceil(activeSize * 1.65) + padY * 2;

    const off = document.createElement('canvas');
    off.width = offW;
    off.height = offH;
    const octx = off.getContext('2d');
    octx.font = `${fontWeight} ${activeSize}px ${resolvedFont}`;
    octx.textAlign = 'center';
    octx.textBaseline = 'middle';
    octx.lineJoin = 'round';
    octx.miterLimit = 2;
    if (strokeWidth > 0 && stroke) {
        octx.strokeStyle = stroke;
        octx.lineWidth = strokeWidth * 2;
        octx.strokeText(raw, offW / 2, offH / 2);
    }
    octx.fillStyle = fill;
    octx.fillText(raw, offW / 2, offH / 2);

    // Map offscreen vertical strips (2px wide) smoothly onto circular arc
    const maxAngle = (Math.abs(curve) / 100) * Math.PI * 0.85; // up to ~153° arc
    const radius = Math.max(offW * 0.55, offW / Math.max(0.15, maxAngle));
    const dir = curve > 0 ? 1 : -1; // +1 arch up (rainbow), -1 arch down (smile)

    ctx.translate(x, y);
    const stripW = 2;
    for (let sx = 0; sx < offW; sx += stripW) {
        const sw = Math.min(stripW, offW - sx);
        const relX = sx + sw / 2 - offW / 2;
        const theta = (relX / radius) * dir;
        const dx = Math.sin(theta) * radius;
        const dy = dir * (radius - Math.cos(theta) * radius);

        ctx.save();
        ctx.translate(dx, dy);
        ctx.rotate(theta);
        ctx.drawImage(off, sx, 0, sw, offH, -sw / 2, -offH / 2, sw, offH);
        ctx.restore();
    }

    ctx.restore();
}

/**
 * Load an image cleanly with safe fallback.
 */
function loadImage(src) {
    return new Promise((resolve) => {
        if (!src) return resolve(null);
        const img = new Image();
        // Only apply crossOrigin for remote http(s) URLs; data:/blob: URLs fail or taint in some browsers otherwise.
        if (/^https?:\/\//i.test(src) && !src.startsWith(window.location.origin)) {
            img.crossOrigin = 'anonymous';
        }
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

/**
 * Draw the complete back print design (artwork + static texts + {NAME} + {NUMBER})
 * into ANY canvas context of size (targetW x targetH), scaled from the editor design size.
 */
export async function renderDesignLayersToCtx(ctx, design, row, targetW, targetH, artworkImgCache = null, opts = {}) {
    const side = opts.side || 'back';
    const includeDynamic = opts.includeDynamic !== false && side === 'back';

    // Native 2D Studio Pro Fabric JSON mode (100% pixel-identical to /editor!)
    const rawFabricJson = side === 'front' ? design.fabricFrontJson : design.fabricBackJson;
    if (rawFabricJson && Array.isArray(rawFabricJson.objects) && window.fabric && window.fabric.StaticCanvas) {
        const srcW = Number(side === 'front' ? (design.fabricFrontWidth || design.canvasWidth) : (design.fabricBackWidth || design.canvasWidth)) || 300;
        const srcH = Number(side === 'front' ? (design.fabricFrontHeight || design.canvasHeight) : (design.fabricBackHeight || design.canvasHeight)) || 400;
        const scale = Math.min(targetW / srcW, targetH / srcH);

        await ensureBulkFontsLoaded();
        const cloned = JSON.parse(JSON.stringify(rawFabricJson));
        if (includeDynamic && row) {
            const nameVal = String(row.name ?? '');
            const numVal = String(row.number ?? '');
            cloned.objects = cloned.objects.map((o) => {
                if ((o.type === 'i-text' || o.type === 'text' || o.type === 'textbox') && typeof o.text === 'string') {
                    const isName = o.text.includes('{NAME}');
                    const isNum = o.text.includes('{00}') || o.text.includes('{NUMBER}');
                    if (isName || isNum) {
                        const updated = o.text
                            .replaceAll('{NAME}', nameVal)
                            .replaceAll('{00}', numVal)
                            .replaceAll('{NUMBER}', numVal);
                        o.text = updated;
                        if (isName && hasBanglaScript(updated)) {
                            o.fontFamily = "'Noto Sans Bengali', 'Hind Siliguri', sans-serif";
                        }
                        // Auto-shrink long names inside safe print area width (92% of canvas)
                        const maxAllowedW = srcW * 0.90;
                        const tmp = document.createElement('canvas').getContext('2d');
                        const origFs = Number(o.fontSize) || 36;
                        const fStyle = `${o.fontWeight || 'bold'} ${origFs}px ${o.fontFamily || 'sans-serif'}`;
                        tmp.font = fStyle;
                        const estW = tmp.measureText(updated).width * (Number(o.scaleX) || 1);
                        if (isName && estW > maxAllowedW && estW > 0) {
                            const shrink = maxAllowedW / estW;
                            o.fontSize = Math.max(10, origFs * shrink * 0.96);
                        }
                        if (isNum) {
                            // Keep leading zeros strictly as text
                            o.text = String(updated);
                        }
                    }
                }
                return o;
            });
        }

        // Disable Fabric object caching on every cloned object (prevents Brave/Chromium SVG slice/ghost bugs!)
        cloned.objects = (cloned.objects || []).map((o) => {
            if (o && typeof o === 'object') {
                o.objectCaching = false;
                o.noScaleCache = true;
            }
            return o;
        });

        const offEl = document.createElement('canvas');
        // Always render at >= 2x inside Fabric (never < 1x zoom!) then downsample crisply
        const renderScale = Math.max(2, Math.min(scale, 8));
        offEl.width = Math.max(1, Math.round(srcW * renderScale));
        offEl.height = Math.max(1, Math.round(srcH * renderScale));
        const sc = new window.fabric.StaticCanvas(offEl, {
            width: offEl.width,
            height: offEl.height,
            backgroundColor: 'transparent',
            enableRetinaScaling: false,
            renderOnAddRemove: false,
        });
        sc.setZoom(renderScale);
        await new Promise((resolve) => {
            sc.loadFromJSON(cloned, () => {
                sc.getObjects().forEach((obj) => {
                    obj.objectCaching = false;
                    obj.noScaleCache = true;
                    obj.dirty = true;
                });
                sc.renderAll();
                resolve();
            });
        });

        const drawW = srcW * scale;
        const drawH = srcH * scale;
        const ox = (targetW - drawW) / 2;
        const oy = (targetH - drawH) / 2;
        ctx.save();
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(offEl, ox, oy, drawW, drawH);
        ctx.restore();
        try { sc.dispose(); } catch (_) {}

        // Auto-overlay personalized {NAME} & {NUMBER} if user hasn't manually placed tokens on Back canvas yet
        if (includeDynamic && row && design.autoOverlay !== false) {
            const hasNameToken = rawFabricJson.objects.some(
                (o) => typeof o?.text === 'string' && o.text.includes('{NAME}')
            );
            const hasNumberToken = rawFabricJson.objects.some(
                (o) => typeof o?.text === 'string' && (o.text.includes('{00}') || o.text.includes('{NUMBER}'))
            );
            const autoColor = design.autoNameColor || '#FFFFFF';
            const autoOutline = design.autoOutlineColor || '#0F172A';
            const nameScale = Number(design.autoNameSize) || 34;
            const numScale = Number(design.autoNumSize) || 112;
            const baseScale = Math.min(targetW / 300, targetH / 420);

            if (!hasNameToken && row.name) {
                const nameText = hasBanglaScript(row.name) ? String(row.name) : String(row.name).toUpperCase();
                drawDynamicText(ctx, nameText, {
                    x: targetW / 2,
                    y: targetH * 0.22,
                    fontSize: nameScale * baseScale,
                    fontFamily: hasBanglaScript(nameText) ? 'Noto Sans Bengali' : 'Oswald',
                    fontWeight: '700',
                    fill: autoColor,
                    stroke: autoOutline,
                    strokeWidth: Math.max(1.2, 2.2 * baseScale),
                    maxWidth: targetW * 0.88,
                    arch: 0,
                });
            }
            if (!hasNumberToken && row.number !== undefined && row.number !== '') {
                drawDynamicText(ctx, String(row.number), {
                    x: targetW / 2,
                    y: targetH * 0.54,
                    fontSize: numScale * baseScale,
                    fontFamily: 'Oswald',
                    fontWeight: '700',
                    fill: autoColor,
                    stroke: autoOutline,
                    strokeWidth: Math.max(2, 3.6 * baseScale),
                    maxWidth: targetW * 0.80,
                    arch: 0,
                });
            }
        }
        return;
    }

    const baseW = Number(design.canvasWidth) || 360;
    const baseH = Number(design.canvasHeight) || 480;
    const sx = targetW / baseW;
    const sy = targetH / baseH;
    const sc = Math.min(sx, sy);

    // 0. Pattern / Gradient layer for active side
    const patternId = side === 'front' ? design.frontPattern : (design.backPattern || design.pattern);
    const patternOp = side === 'front' ? (design.frontPatternOpacity ?? 0.55) : (design.backPatternOpacity ?? 0.55);
    if (!opts.skipPattern && patternId && patternId !== 'none') {
        drawPatternToCtx(ctx, patternId, targetW, targetH, patternOp);
    }

    // 1. Uploaded artwork, shapes & static texts for this side
    const layers = side === 'front'
        ? (Array.isArray(design.frontStaticLayers) ? design.frontStaticLayers : [])
        : (Array.isArray(design.staticLayers) ? design.staticLayers : []);
    for (const layer of layers) {
        if (layer.type === 'image' && layer.src) {
            const img = artworkImgCache?.[layer.src] ?? (await loadImage(layer.src));
            if (img) {
                ctx.save();
                ctx.translate((layer.left || 0) * sx, (layer.top || 0) * sy);
                if (layer.angle) ctx.rotate((layer.angle * Math.PI) / 180);
                if (layer.flipX || layer.flipY) ctx.scale(layer.flipX ? -1 : 1, layer.flipY ? -1 : 1);
                const w = (layer.width || 120) * (layer.scaleX || 1) * sx;
                const h = (layer.height || 120) * (layer.scaleY || 1) * sy;
                ctx.globalAlpha = layer.opacity ?? 1;
                ctx.drawImage(img, -w / 2, -h / 2, w, h);
                ctx.restore();
            }
        } else if (layer.type === 'shape') {
            drawShapeLayerToCtx(ctx, layer, sx, sy, sc);
        } else if (layer.type === 'text' && layer.text) {
            ctx.save();
            ctx.translate((layer.left || 0) * sx, (layer.top || 0) * sy);
            if (layer.angle) ctx.rotate((layer.angle * Math.PI) / 180);
            if (layer.flipX || layer.flipY) ctx.scale(layer.flipX ? -1 : 1, layer.flipY ? -1 : 1);
            drawDynamicText(ctx, layer.text, {
                x: 0,
                y: 0,
                fontSize: (layer.fontSize || 24) * sc,
                fontFamily: layer.fontFamily || 'Oswald',
                fontWeight: layer.fontWeight || '700',
                fill: layer.fill || '#FFFFFF',
                stroke: layer.stroke || '#000000',
                strokeWidth: (layer.strokeWidth || 0) * sc,
                maxWidth: Math.max(40, (layer.maxWidth || 300) * sx),
                arch: 0,
            });
            ctx.restore();
        }
    }

    if (!includeDynamic) return;

    // 2. Dynamic {NAME} placeholder (Back side only)
    if (design.nameCfg && design.nameCfg.enabled !== false) {
        const nc = design.nameCfg;
        const nameText = nc.uppercase && !hasBanglaScript(row?.name)
            ? String(row?.name || '').toUpperCase()
            : String(row?.name || '');

        drawDynamicText(ctx, nameText, {
            x: (nc.x ?? baseW / 2) * sx,
            y: (nc.y ?? baseH * 0.24) * sy,
            fontSize: (nc.fontSize || 38) * sc,
            fontFamily: nc.fontFamily || 'Oswald',
            fontWeight: '700',
            fill: nc.color || '#FFFFFF',
            stroke: nc.outlineColor || '#000000',
            strokeWidth: (Number(nc.outlineWidth) || 0) * sc,
            maxWidth: (nc.maxWidth || baseW * 0.88) * sx,
            arch: Number(nc.arch) || 0,
        });
    }

    // 3. Dynamic {NUMBER} placeholder (kept strictly as text, e.g. "07")
    if (design.numberCfg && design.numberCfg.enabled !== false) {
        const numc = design.numberCfg;
        const numText = String(row?.number ?? '');
        drawDynamicText(ctx, numText, {
            x: (numc.x ?? baseW / 2) * sx,
            y: (numc.y ?? baseH * 0.60) * sy,
            fontSize: (numc.fontSize || 128) * sc,
            fontFamily: numc.fontFamily || 'Oswald',
            fontWeight: '700',
            fill: numc.color || '#FFFFFF',
            stroke: numc.outlineColor || '#000000',
            strokeWidth: (Number(numc.outlineWidth) || 0) * sc,
            maxWidth: (numc.maxWidth || baseW * 0.82) * sx,
            arch: 0,
        });
    }
}

/**
 * CRC32 table for injecting valid PNG pHYs chunk (300 DPI = 11811 px/meter).
 */
const CRC_TABLE = (() => {
    const t = new Uint32Array(256);
    for (let i = 0; i < 256; i++) {
        let c = i;
        for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        t[i] = c >>> 0;
    }
    return t;
})();

function crc32(bytes) {
    let c = 0xffffffff;
    for (let i = 0; i < bytes.length; i++) c = CRC_TABLE[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
    return (c ^ 0xffffffff) >>> 0;
}

export function injectPngDpi300(pngArrayBuffer, dpi = 300) {
    const src = new Uint8Array(pngArrayBuffer);
    // PNG signature = 8 bytes, IHDR chunk = 4 len + 4 type + 13 data + 4 crc = 25 bytes => offset 33
    if (src.length < 33) return src;
    const ppm = Math.round(dpi * 39.37007874); // 300 DPI => 11811 px/m

    const phys = new Uint8Array(21);
    const view = new DataView(phys.buffer);
    view.setUint32(0, 9, false); // chunk data length
    phys[4] = 0x70; phys[5] = 0x48; phys[6] = 0x59; phys[7] = 0x73; // "pHYs"
    view.setUint32(8, ppm, false);  // X px/m
    view.setUint32(12, ppm, false); // Y px/m
    phys[16] = 1; // unit = meter
    const crc = crc32(phys.subarray(4, 17));
    view.setUint32(17, crc, false);

    const out = new Uint8Array(src.length + phys.length);
    out.set(src.subarray(0, 33), 0);
    out.set(phys, 33);
    out.set(src.subarray(33), 33 + phys.length);
    return out;
}

/**
 * Render one person's print area as a TRANSPARENT 300 DPI PNG Blob (default 12"×16" = 3600×4800 px).
 */
export async function renderPrintAreaPngBlob(design, row, widthIn = 12, heightIn = 16, dpi = 300, artworkCache = null, side = 'back') {
    await ensureBulkFontsLoaded();
    const pxW = Math.round(widthIn * dpi);
    const pxH = Math.round(heightIn * dpi);

    const canvas = document.createElement('canvas');
    canvas.width = pxW;
    canvas.height = pxH;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, pxW, pxH); // Strictly transparent background!

    await renderDesignLayersToCtx(ctx, design, row, pxW, pxH, artworkCache, { side, includeDynamic: side === 'back' });

    const rawBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
    const buf = await rawBlob.arrayBuffer();
    const tagged = injectPngDpi300(buf, dpi);
    return new Blob([tagged], { type: 'image/png' });
}

/**
 * Build a composite garment back mockup thumbnail DataURL for grid previews.
 */
export async function preloadArtworkCache(design) {
    const cache = {};
    const layers = [
        ...(Array.isArray(design?.staticLayers) ? design.staticLayers : []),
        ...(Array.isArray(design?.frontStaticLayers) ? design.frontStaticLayers : []),
    ];
    for (const l of layers) {
        if (l.type === 'image' && l.src && !cache[l.src]) {
            cache[l.src] = await loadImage(l.src);
        }
    }
    return cache;
}

export async function renderMockupPreview(canvas, mockupImg, tintHex, design, row, artworkCache, opts = {}) {
    const side = opts.side || 'back';
    const W = canvas.width;
    const H = canvas.height;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, W, H);

    // Light neutral studio card backdrop
    ctx.fillStyle = '#F1F5F9';
    ctx.fillRect(0, 0, W, H);

    // Exact 2D Studio Pro SVG Garment mode (100% pixel-identical gradient, pattern, collar, cuffs & sleeves!)
    const exactSvgStr = side === 'front' ? design?.garmentFrontSvg : design?.garmentBackSvg;
    const exactSvgImg = opts.exactBaseImg || (exactSvgStr ? await loadImage('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(exactSvgStr)) : null);

    if (exactSvgImg) {
        const gScale = Math.min((W * 0.96) / 620, (H * 0.96) / 680);
        const dw = 620 * gScale;
        const dh = 680 * gScale;
        const dx = (W - dw) / 2;
        const dy = (H - dh) / 2;
        ctx.drawImage(exactSvgImg, dx, dy, dw, dh);

        // Optional rotated sleeve artwork overlays if present
        if (Array.isArray(opts.sleeveOverlays)) {
            for (const sv of opts.sleeveOverlays) {
                if (!sv?.img) continue;
                ctx.save();
                ctx.translate(dx + sv.cx * gScale, dy + sv.cy * gScale);
                ctx.rotate((sv.deg * Math.PI) / 180);
                ctx.drawImage(sv.img, (-sv.w / 2) * gScale, (-sv.h / 2) * gScale, sv.w * gScale, sv.h * gScale);
                ctx.restore();
            }
        }

        const box = (side === 'front' ? design?.frontPrintBox : design?.backPrintBox) || { left: 165, top: 155, width: 290, height: 420 };
        const px = dx + box.left * gScale;
        const py = dy + box.top * gScale;
        const pw = box.width * gScale;
        const ph = box.height * gScale;

        ctx.save();
        ctx.beginPath();
        ctx.rect(px, py, pw, ph);
        ctx.clip();
        ctx.translate(px, py);
        await renderDesignLayersToCtx(ctx, design, row, pw, ph, artworkCache, {
            side,
            includeDynamic: opts.includeDynamic !== false && side === 'back',
            skipPattern: true,
        });
        ctx.restore();
        return;
    }

    // Fallback: Draw garment silhouette tinted smoothly to selected color
    if (mockupImg) {
        const ratio = Math.min((W * 0.94) / mockupImg.width, (H * 0.94) / mockupImg.height);
        const dw = mockupImg.width * ratio;
        const dh = mockupImg.height * ratio;
        const dx = (W - dw) / 2;
        const dy = (H - dh) / 2;

        // Offscreen tint using multiply + mask so fabric creases stay realistic
        const off = document.createElement('canvas');
        off.width = W;
        off.height = H;
        const octx = off.getContext('2d');
        octx.drawImage(mockupImg, dx, dy, dw, dh);
        if (tintHex) {
            octx.globalCompositeOperation = 'source-atop';
            if (design?.colorMode === 'gradient' && design?.productColorSecondary) {
                const grad = design.gradientAngle === 'horizontal'
                    ? octx.createLinearGradient(0, H / 2, W, H / 2)
                    : (design.gradientAngle === 'vertical'
                        ? octx.createLinearGradient(0, 0, 0, H)
                        : octx.createLinearGradient(0, 0, W, H));
                grad.addColorStop(0, tintHex);
                grad.addColorStop(1, design.productColorSecondary);
                octx.fillStyle = grad;
            } else {
                octx.fillStyle = tintHex;
            }
            octx.globalAlpha = 0.72;
            octx.fillRect(0, 0, W, H);
            octx.globalCompositeOperation = 'multiply';
            octx.globalAlpha = 0.68;
            octx.drawImage(mockupImg, dx, dy, dw, dh);
        }
        ctx.drawImage(off, 0, 0);
    } else {
        ctx.fillStyle = tintHex || '#111827';
        ctx.fillRect(W * 0.2, H * 0.12, W * 0.6, H * 0.76);
    }

    // Print safe area box mapped onto front/back of shirt/hoodie
    const printX = W * 0.285;
    const printY = design?.productType === 'hoodie'
        ? (side === 'front' ? H * 0.24 : H * 0.30)
        : (side === 'front' ? H * 0.24 : H * 0.22);
    const printW = W * 0.43;
    const printH = printW * ((Number(design?.printHeightIn) || 16) / (Number(design?.printWidthIn) || 12));

    ctx.save();
    ctx.beginPath();
    ctx.rect(printX, printY, printW, printH);
    ctx.clip();
    ctx.translate(printX, printY);
    await renderDesignLayersToCtx(ctx, design, row, printW, printH, artworkCache, {
        side,
        includeDynamic: opts.includeDynamic !== false && side === 'back',
        skipPattern: !!opts.skipPattern,
    });
    ctx.restore();
}

export async function exportLightDualMockupJpg(frontImg, backImg, tintHex, design, row, title = 'CampusDrop Bulk Design') {
    await ensureBulkFontsLoaded();
    const artCache = await preloadArtworkCache(design);
    const W = 1600, H = 980;
    const out = document.createElement('canvas');
    out.width = W;
    out.height = H;
    const ctx = out.getContext('2d');
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, W, H);

    // Header
    ctx.fillStyle = '#0F172A';
    ctx.font = '800 32px "Space Grotesk", "Noto Sans Bengali", sans-serif';
    ctx.fillText(title, 64, 68);
    ctx.fillStyle = '#64748B';
    ctx.font = '600 18px "Plus Jakarta Sans", sans-serif';
    ctx.fillText(`Front & Back Mockup Sheet  •  Color: ${(tintHex || '').toUpperCase()}  •  Sample: ${row?.name || ''} (#${row?.number || ''})`, 64, 102);

    const cF = document.createElement('canvas'); cF.width = 680; cF.height = 800;
    const cB = document.createElement('canvas'); cB.width = 680; cB.height = 800;
    await renderMockupPreview(cF, frontImg, tintHex, design, row, artCache, { side: 'front', includeDynamic: false });
    await renderMockupPreview(cB, backImg, tintHex, design, row, artCache, { side: 'back', includeDynamic: true });

    ctx.drawImage(cF, 64, 134);
    ctx.drawImage(cB, 856, 134);

    ctx.fillStyle = '#4F46E5';
    ctx.font = '800 18px "Space Grotesk", sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('FRONT VIEW', 404, 958);
    ctx.fillText('BACK VIEW (DYNAMIC {NAME} + {NUMBER})', 1196, 958);

    const blob = await new Promise((resolve) => out.toBlob(resolve, 'image/jpeg', 0.94));
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${(title || 'CampusDrop_Bulk').replace(/[^a-zA-Z0-9_-]/g, '_')}_Front_Back_Light.jpg`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 4000);
}

/**
 * Sanitize safe print filename: SL_Name_Number_Size.png
 */
export function makePrintFilename(row, idx) {
    const clean = (v, fb) =>
        String(v ?? fb)
            .trim()
            .replace(/[\\/:*?"<>|]+/g, '')
            .replace(/\s+/g, '_')
            .slice(0, 48) || fb;
    const sl = clean(row?.sl, String(idx + 1));
    const name = clean(row?.name, 'Unnamed');
    const num = clean(row?.number, '00');
    const size = clean(row?.size, 'L').toUpperCase();
    return `${sl}_${name}_${num}_${size}.png`;
}

/**
 * Validate roster rows strictly:
 *  - Empty Name -> ERROR (blocks confirm)
 *  - Invalid Size -> ERROR (blocks confirm)
 *  - Duplicate Number -> WARNING (does NOT block)
 */
export function validateRoster(rows) {
    const errors = [];
    const warnings = [];
    const sizeCounts = {};
    VALID_SIZES.forEach((s) => (sizeCounts[s] = 0));

    const numPositions = {};
    const badRowIdx = new Set();
    const dupRowIdx = new Set();

    rows.forEach((r, idx) => {
        const rowNum = idx + 1;
        const sl = String(r.sl ?? rowNum).trim() || String(rowNum);
        const name = String(r.name ?? '').trim();
        const num = String(r.number ?? '').trim();
        const size = String(r.size ?? '').trim().toUpperCase();

        if (!name) {
            errors.push(`Row ${rowNum} (SL ${sl}): Name is empty.`);
            badRowIdx.add(idx);
        }
        if (!VALID_SIZES.includes(size)) {
            errors.push(`Row ${rowNum} (SL ${sl}): Invalid size "${size || 'blank'}". Allowed: ${VALID_SIZES.join(', ')}.`);
            badRowIdx.add(idx);
        } else {
            sizeCounts[size]++;
        }

        if (num !== '') {
            if (!numPositions[num]) numPositions[num] = [];
            numPositions[num].push(idx);
        }
    });

    Object.entries(numPositions).forEach(([num, idxs]) => {
        if (idxs.length > 1) {
            const labels = idxs.map((i) => i + 1).join(', ');
            warnings.push(`Duplicate number "${num}" on rows: ${labels}.`);
            idxs.forEach((i) => dupRowIdx.add(i));
        }
    });

    return {
        errors,
        warnings,
        sizeCounts,
        totalQty: rows.length,
        badRowIdx,
        dupRowIdx,
    };
}

/**
 * Download Excel template (.xlsx) with Number column formatted strictly as text ('@').
 */
export function downloadExcelTemplate(rowsToInclude = null) {
    const aoa = [['SL', 'Name', 'Number', 'Size']];
    const seed = rowsToInclude && rowsToInclude.length
        ? rowsToInclude
        : [
            { sl: '1', name: '', number: '', size: 'L' },
        ];

    seed.forEach((r, i) => {
        aoa.push([String(r.sl ?? i + 1), String(r.name ?? ''), String(r.number ?? ''), String(r.size ?? 'L').toUpperCase()]);
    });

    const ws = XLSX.utils.aoa_to_sheet(aoa);
    // Force Number column (C) as text '@' so "07" stays "07" in Excel!
    for (let r = 1; r < aoa.length; r++) {
        const addr = XLSX.utils.encode_cell({ r, c: 2 });
        if (ws[addr]) {
            ws[addr].t = 's';
            ws[addr].z = '@';
        }
    }
    ws['!cols'] = [{ wch: 8 }, { wch: 36 }, { wch: 12 }, { wch: 10 }];

    const notes = XLSX.utils.aoa_to_sheet([
        ['CampusDrop Bulk Name & Number Template — Instructions'],
        ['1. Columns must be: SL, Name, Number, Size.'],
        ['2. Keep Number column formatted as TEXT so "07" stays "07" (already pre-formatted).'],
        ['3. Allowed Sizes: XS, S, M, L, XL, XXL, 3XL.'],
        ['4. Both English and Bangla names are supported.'],
        ['5. Duplicate numbers show a warning (not blocked). Empty names or invalid sizes block checkout.'],
    ]);
    notes['!cols'] = [{ wch: 78 }];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Roster');
    XLSX.utils.book_append_sheet(wb, notes, 'Instructions');
    XLSX.writeFile(wb, 'CampusDrop_Bulk_Name_Number_Template.xlsx');
}

/**
 * Parse uploaded .xlsx or .csv while keeping Number strictly as text (e.g. "07").
 */
export async function parseRosterFile(file) {
    const buf = await file.arrayBuffer();
    const wb = XLSX.read(buf, { type: 'array', raw: false, cellText: true, codepage: 65001 });
    const firstSheetName = wb.SheetNames[0];
    const ws = wb.Sheets[firstSheetName];
    if (!ws) return [];

    const rawRows = XLSX.utils.sheet_to_json(ws, { defval: '', raw: false });
    return rawRows
        .map((obj, idx) => {
            const pick = (patterns) => {
                for (const key of Object.keys(obj)) {
                    const norm = key.trim().toLowerCase();
                    if (patterns.some((p) => norm === p || norm.includes(p))) {
                        return obj[key];
                    }
                }
                return '';
            };
            const sl = String(pick(['sl', 'serial', 'sr', '#']) || idx + 1).trim();
            const name = String(pick(['name', 'player', 'student']) ?? '').trim();
            const number = String(pick(['number', 'jersey', 'no', 'num']) ?? '').trim();
            const size = String(pick(['size']) ?? '').trim().toUpperCase();
            return { sl, name, number, size };
        })
        .filter((r) => r.name !== '' || r.number !== '' || r.size !== '');
}

/**
 * Generate and download complete Admin Production ZIP:
 *  - One 300 DPI transparent PNG per person (SL_Name_Number_Size.png, 3600×4800 px for 12"×16")
 *  - Summary_Roster.xlsx (Roster + Size Breakdown sheets)
 */
export async function renderPrintAreaDataUrl(design, row, wPx = 900, hPx = 1200, side = 'back', artworkCache = null) {
    await ensureBulkFontsLoaded();
    const canvas = document.createElement('canvas');
    canvas.width = wPx;
    canvas.height = hPx;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, wPx, hPx);
    await renderDesignLayersToCtx(ctx, design, row, wPx, hPx, artworkCache, { side, includeDynamic: side === 'back' });
    return canvas.toDataURL('image/png');
}

function escapeXml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function hexToCmykStr(hex) {
    if (window.cdHexToCmyk) return window.cdHexToCmyk(hex).formatted;
    return 'CMYK(0, 0, 0, 100)';
}

/**
 * Build a crisp, single-person Adobe Illustrator-compatible .AI vector cut-and-sew production sheet.
 * Embeds the exact garment color, transparent Front artwork, and full Back artwork (pattern + art + shapes + Bangla/EN Name & Number).
 */
export function buildPersonAiSheet({ orderNumber, productName, colorHex, row, widthIn = 12, heightIn = 16, frontDataUrl = null, backDataUrl = null }) {
    const safeColor = colorHex || '#0F172A';
    const cmyk = hexToCmykStr(safeColor);
    const title = escapeXml(`${productName || 'Custom Apparel'} — SL #${row.sl} | ${row.name} | #${row.number} | Size ${row.size}`);
    const isHoodie = /hoodie/i.test(String(productName || ''));
    const bodyPath = isHoodie
        ? 'M 110 110 L 40 165 L 70 250 L 115 225 L 115 470 L 345 470 L 345 225 L 390 250 L 420 165 L 350 110 Q 230 145 110 110 Z'
        : 'M 115 95 L 40 160 L 82 238 L 122 212 L 122 470 L 338 470 L 338 212 L 378 238 L 420 160 L 345 95 Q 230 132 115 95 Z';

    const frontImgTag = frontDataUrl
        ? `<image href="${frontDataUrl}" x="148" y="162" width="164" height="218" preserveAspectRatio="xMidYMid meet"/>`
        : `<text x="230" y="275" font-family="Arial,sans-serif" font-size="14" font-weight="700" fill="#FFFFFF" opacity="0.5" text-anchor="middle">PLAIN FRONT</text>`;

    const backImgTag = backDataUrl
        ? `<image href="${backDataUrl}" x="148" y="152" width="164" height="218" preserveAspectRatio="xMidYMid meet"/>`
        : '';

    return `<?xml version="1.0" encoding="UTF-8"?>
<!-- Adobe Illustrator Compatible Vector Production Sheet (CampusDrop Bulk Roster) -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1200 720" width="1200" height="720">
  <title>${title}</title>
  <rect x="0" y="0" width="1200" height="720" fill="#FFFFFF"/>
  <rect x="0" y="0" width="1200" height="8" fill="#4F46E5"/>
  <text x="44" y="48" font-family="Arial,sans-serif" font-size="22" font-weight="900" fill="#0F172A">${title}</text>
  <text x="44" y="74" font-family="Arial,sans-serif" font-size="13" font-weight="700" fill="#64748B">ORDER: ${escapeXml(orderNumber || 'PREVIEW')}  •  COLOR: ${escapeXml(safeColor.toUpperCase())} (${escapeXml(cmyk)})  •  PRINT AREA: ${widthIn}" × ${heightIn}" @ 300 DPI</text>

  <!-- 01. FRONT PANEL -->
  <g transform="translate(60, 108)">
    <rect x="0" y="0" width="460" height="520" rx="18" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="2"/>
    <text x="24" y="34" font-family="Arial,sans-serif" font-size="14" font-weight="800" fill="#4F46E5">01. FRONT PANEL (${widthIn}" × ${heightIn}" PRINT ZONE)</text>
    <path d="${bodyPath}" fill="${escapeXml(safeColor)}" stroke="#0F172A" stroke-width="2.5" stroke-dasharray="6 4"/>
    <rect x="148" y="162" width="164" height="218" fill="none" stroke="#8B5CF6" stroke-width="1.5" stroke-dasharray="4 4" opacity="0.5"/>
    ${frontImgTag}
  </g>

  <!-- 02. BACK PANEL -->
  <g transform="translate(560, 108)">
    <rect x="0" y="0" width="460" height="520" rx="18" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="2"/>
    <text x="24" y="34" font-family="Arial,sans-serif" font-size="14" font-weight="800" fill="#059669">02. BACK PANEL — SL #${escapeXml(row.sl)} (${escapeXml(row.size)})</text>
    <path d="${bodyPath}" fill="${escapeXml(safeColor)}" stroke="#0F172A" stroke-width="2.5" stroke-dasharray="6 4"/>
    <rect x="148" y="152" width="164" height="218" fill="none" stroke="#10B981" stroke-width="1.5" stroke-dasharray="4 4" opacity="0.5"/>
    ${backImgTag}
  </g>

  <!-- Color Swatch & Spec Sidebar -->
  <g transform="translate(1045, 108)">
    <rect x="0" y="0" width="125" height="520" rx="16" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5"/>
    <text x="16" y="30" font-family="Arial,sans-serif" font-size="11" font-weight="800" fill="#0F172A">SPEC</text>
    <rect x="16" y="46" width="93" height="44" rx="8" fill="${escapeXml(safeColor)}" stroke="#CBD5E1"/>
    <text x="16" y="112" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#475569">HEX</text>
    <text x="16" y="128" font-family="monospace" font-size="11" font-weight="800" fill="#0F172A">${escapeXml(safeColor.toUpperCase())}</text>
    <text x="16" y="158" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#475569">SL</text>
    <text x="16" y="176" font-family="monospace" font-size="16" font-weight="900" fill="#4F46E5">#${escapeXml(row.sl)}</text>
    <text x="16" y="206" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#475569">NUMBER</text>
    <text x="16" y="232" font-family="monospace" font-size="22" font-weight="900" fill="#0F172A">${escapeXml(row.number || '—')}</text>
    <text x="16" y="262" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#475569">SIZE</text>
    <text x="16" y="286" font-family="Arial,sans-serif" font-size="20" font-weight="900" fill="#059669">${escapeXml(row.size)}</text>
  </g>

  <text x="44" y="676" font-family="Arial,sans-serif" font-size="12" fill="#64748B">Cut lines dashed • 12"×16" @ 300 DPI transparent artwork embedded • Open directly in Adobe Illustrator / CorelDRAW / Inkscape</text>
</svg>`;
}

/**
 * Build a REAL PDF-backed Adobe Illustrator (.AI) binary Blob (%PDF-1.3).
 * Adobe Illustrator opens PDF-compatible .AI files NATIVELY with NO "Text Import Options" dialog
 * and NO raw XML text — showing full visual Front & Back panels, Bangla-safe Name & Number, and print specs!
 */
export async function buildPersonAiPdfBlob({ orderNumber, productName, colorHex, design = null, row, widthIn = 12, heightIn = 16, frontDataUrl = null, backDataUrl = null, artworkCache = null }) {
    await ensureBulkFontsLoaded();
    const safeColor = colorHex || '#0F172A';
    const cmyk = hexToCmykStr(safeColor);
    const cache = artworkCache || (design ? await preloadArtworkCache(design) : {});

    // Render crisp high-resolution white studio production sheet (Bangla conjuncts render flawlessly via Canvas!)
    const W = 2400;
    const H = 1440;
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = '#4F46E5';
    ctx.fillRect(0, 0, W, 16);

    // Header
    ctx.fillStyle = '#0F172A';
    ctx.font = '800 42px "Space Grotesk", "Noto Sans Bengali", Arial, sans-serif';
    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    ctx.fillText(`${productName || 'Custom Apparel'} — SL #${row?.sl ?? ''} | ${row?.name ?? ''} | #${row?.number ?? ''} | Size ${row?.size ?? ''}`, 88, 96);

    ctx.fillStyle = '#64748B';
    ctx.font = '700 24px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.fillText(`ORDER: ${orderNumber || 'PREVIEW'}   •   COLOR: ${safeColor.toUpperCase()} (${cmyk})   •   PRINT AREA: ${widthIn}" × ${heightIn}" @ 300 DPI`, 88, 140);

    // Helper for panel frame
    const drawCard = (x, y, w, h, label, accent) => {
        ctx.fillStyle = '#F8FAFC';
        ctx.strokeStyle = '#CBD5E1';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.roundRect(x, y, w, h, 32);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = accent;
        ctx.font = '800 26px "Space Grotesk", Arial, sans-serif';
        ctx.fillText(label, x + 42, y + 60);
    };

    drawCard(96, 198, 940, 1080, `01. FRONT PANEL (${widthIn}" × ${heightIn}" PRINT ZONE)`, '#4F46E5');
    drawCard(1086, 198, 940, 1080, `02. BACK PANEL — SL #${row?.sl ?? ''} (${row?.size ?? ''})`, '#059669');

    // Render exact garment Front & Back mockups into the sheet
    if (design && (design.garmentFrontSvg || design.fabricFrontJson || design.garmentBackSvg || design.fabricBackJson)) {
        const cF = document.createElement('canvas'); cF.width = 860; cF.height = 940;
        const cB = document.createElement('canvas'); cB.width = 860; cB.height = 940;
        await renderMockupPreview(cF, null, safeColor, design, row, cache, { side: 'front', includeDynamic: false });
        await renderMockupPreview(cB, null, safeColor, design, row, cache, { side: 'back', includeDynamic: true });
        ctx.drawImage(cF, 136, 286);
        ctx.drawImage(cB, 1126, 286);
    } else {
        const fImg = frontDataUrl ? await loadImage(frontDataUrl) : null;
        const bImg = backDataUrl ? await loadImage(backDataUrl) : null;
        if (fImg) {
            const s = Math.min(820 / fImg.width, 880 / fImg.height);
            ctx.drawImage(fImg, 566 - (fImg.width * s) / 2, 740 - (fImg.height * s) / 2, fImg.width * s, fImg.height * s);
        }
        if (bImg) {
            const s = Math.min(820 / bImg.width, 880 / bImg.height);
            ctx.drawImage(bImg, 1556 - (bImg.width * s) / 2, 740 - (bImg.height * s) / 2, bImg.width * s, bImg.height * s);
        }
    }

    // Spec Sidebar
    ctx.fillStyle = '#F8FAFC';
    ctx.strokeStyle = '#E2E8F0';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.roundRect(2074, 198, 250, 1080, 28);
    ctx.fill();
    ctx.stroke();

    ctx.fillStyle = '#0F172A';
    ctx.font = '800 22px "Space Grotesk", Arial, sans-serif';
    ctx.fillText('PRINT SPEC', 2106, 256);

    ctx.fillStyle = safeColor;
    ctx.strokeStyle = '#CBD5E1';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(2106, 288, 186, 86, 16);
    ctx.fill();
    ctx.stroke();

    const specItem = (label, value, y, valColor = '#0F172A', size = 32) => {
        ctx.fillStyle = '#64748B';
        ctx.font = '700 18px "Plus Jakarta Sans", Arial, sans-serif';
        ctx.fillText(label, 2106, y);
        ctx.fillStyle = valColor;
        ctx.font = `900 ${size}px "Space Grotesk", "Noto Sans Bengali", Arial, sans-serif`;
        ctx.fillText(String(value ?? '—').slice(0, 16), 2106, y + size + 10);
    };
    specItem('HEX COLOR', safeColor.toUpperCase(), 430, '#0F172A', 26);
    specItem('SERIAL (SL)', `#${row?.sl ?? ''}`, 540, '#4F46E5', 38);
    specItem('JERSEY NUMBER', row?.number !== '' && row?.number !== undefined ? String(row.number) : '—', 666, '#0F172A', 46);
    specItem('SIZE', String(row?.size ?? 'L').toUpperCase(), 806, '#059669', 42);
    specItem('DPI / PRINT', '300 DPI', 940, '#0F172A', 26);
    specItem('AREA', `${widthIn}" × ${heightIn}"`, 1056, '#0F172A', 26);

    ctx.fillStyle = '#64748B';
    ctx.font = '600 22px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.fillText('Adobe Illustrator PDF-compatible production sheet (%PDF)  •  Paired transparent 300 DPI PNGs inside Print_Files_300DPI/', 96, 1368);

    // Export as REAL %PDF-1.3 binary so Adobe Illustrator opens it directly (NO Text Import Options!)
    if (typeof window.jsPDF === 'function') {
        const pdf = new window.jsPDF({ orientation: 'landscape', unit: 'pt', format: [1200, 720], compress: true });
        pdf.setProperties({
            title: `${productName || 'CampusDrop'} — SL #${row?.sl ?? ''} ${row?.name ?? ''} #${row?.number ?? ''}`,
            subject: `CampusDrop Bulk Roster Order ${orderNumber || ''}`,
            creator: 'CampusDrop Studio Pro',
        });
        const imgData = canvas.toDataURL('image/jpeg', 0.94);
        pdf.addImage(imgData, 'JPEG', 0, 0, 1200, 720, undefined, 'FAST');
        // Crisp vector cut-zone border markers
        pdf.setDrawColor(139, 92, 246);
        pdf.setLineDashPattern([4, 3], 0);
        pdf.setLineWidth(0.9);
        pdf.rect(48, 99, 470, 540);
        pdf.setDrawColor(16, 185, 129);
        pdf.rect(543, 99, 470, 540);
        return pdf.output('blob');
    }

    // Fallback PNG blob if jsPDF unavailable
    return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
}

/**
 * Render the FULL garment (Jersey / Hoodie / T-Shirt) with exact SVG gradient, pattern, collar,
 * sleeves, artwork, and Bangla-safe Name & Jersey Number as a crisp 300 DPI PNG Blob (transparent outer background).
 */
export async function renderFullGarmentPngBlob({ design, row, widthPx = 1860, heightPx = 2040, dpi = 300, artworkCache = null, side = 'back', fallbackMockupImg = null, colorHex = null }) {
    await ensureBulkFontsLoaded();
    const canvas = document.createElement('canvas');
    canvas.width = widthPx;
    canvas.height = heightPx;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, widthPx, heightPx); // Transparent outer background around the full garment!

    const safeColor = colorHex || design?.productColor || '#0F172A';
    const cache = artworkCache || (design ? await preloadArtworkCache(design) : {});
    const exactSvgStr = side === 'front' ? design?.garmentFrontSvg : design?.garmentBackSvg;
    const exactSvgImg = exactSvgStr ? await loadImage('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(exactSvgStr)) : null;

    if (exactSvgImg) {
        const gScale = Math.min((widthPx * 0.96) / 620, (heightPx * 0.96) / 680);
        const dw = 620 * gScale;
        const dh = 680 * gScale;
        const dx = (widthPx - dw) / 2;
        const dy = (heightPx - dh) / 2;
        ctx.drawImage(exactSvgImg, dx, dy, dw, dh);

        const box = (side === 'front' ? design?.frontPrintBox : design?.backPrintBox) || { left: 165, top: 155, width: 290, height: 420 };
        const px = dx + box.left * gScale;
        const py = dy + box.top * gScale;
        const pw = box.width * gScale;
        const ph = box.height * gScale;

        ctx.save();
        ctx.beginPath();
        ctx.rect(px, py, pw, ph);
        ctx.clip();
        ctx.translate(px, py);
        await renderDesignLayersToCtx(ctx, design, row, pw, ph, cache, {
            side,
            includeDynamic: side === 'back',
            skipPattern: true,
        });
        ctx.restore();
    } else if (fallbackMockupImg) {
        // Legacy fallback order (pre-SVG): tint garment silhouette on transparent canvas + composite full print layers
        const ratio = Math.min((widthPx * 0.94) / fallbackMockupImg.width, (heightPx * 0.94) / fallbackMockupImg.height);
        const dw = fallbackMockupImg.width * ratio;
        const dh = fallbackMockupImg.height * ratio;
        const dx = (widthPx - dw) / 2;
        const dy = (heightPx - dh) / 2;

        const off = document.createElement('canvas');
        off.width = widthPx;
        off.height = heightPx;
        const octx = off.getContext('2d');
        octx.drawImage(fallbackMockupImg, dx, dy, dw, dh);
        octx.globalCompositeOperation = 'source-atop';
        if (design?.colorMode === 'gradient' && design?.productColorSecondary) {
            const grad = octx.createLinearGradient(0, 0, widthPx, heightPx);
            grad.addColorStop(0, safeColor);
            grad.addColorStop(1, design.productColorSecondary);
            octx.fillStyle = grad;
        } else {
            octx.fillStyle = safeColor;
        }
        octx.globalAlpha = 0.72;
        octx.fillRect(0, 0, widthPx, heightPx);
        octx.globalCompositeOperation = 'multiply';
        octx.globalAlpha = 0.68;
        octx.drawImage(fallbackMockupImg, dx, dy, dw, dh);
        ctx.drawImage(off, 0, 0);

        const printX = widthPx * 0.285;
        const printY = design?.productType === 'hoodie'
            ? (side === 'front' ? heightPx * 0.24 : heightPx * 0.30)
            : (side === 'front' ? heightPx * 0.24 : heightPx * 0.22);
        const printW = widthPx * 0.43;
        const printH = printW * ((Number(design?.printHeightIn) || 16) / (Number(design?.printWidthIn) || 12));

        ctx.save();
        ctx.beginPath();
        ctx.rect(printX, printY, printW, printH);
        ctx.clip();
        ctx.translate(printX, printY);
        await renderDesignLayersToCtx(ctx, design, row, printW, printH, cache, {
            side,
            includeDynamic: side === 'back',
        });
        ctx.restore();
    } else {
        await renderDesignLayersToCtx(ctx, design, row, widthPx, heightPx, cache, { side, includeDynamic: side === 'back' });
    }

    const rawBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
    const buf = await rawBlob.arrayBuffer();
    const tagged = injectPngDpi300(buf, dpi);
    return new Blob([tagged], { type: 'image/png' });
}

export async function exportPrintZip({ orderNumber, productName, colorHex, design, rows, widthIn = 12, heightIn = 16, dpi = 300, includePng = true, includeAi = true, frontMockupImg = null, backMockupImg = null, onProgress }) {
    await ensureBulkFontsLoaded();
    const zip = new JSZip();
    const pngFolder = includePng ? zip.folder('Print_Files_300DPI') : null;
    const aiFolder = includeAi ? zip.folder('AI_Print_Files') : null;
    const artworkCache = await preloadArtworkCache(design);

    const validation = validateRoster(rows);
    const summaryRows = [['SL', 'Name', 'Number', 'Size', 'PNG File (300 DPI)', 'AI File', 'Dimensions']];
    const usedNames = new Map();

    const hasFront = (Array.isArray(design?.fabricFrontJson?.objects) && design.fabricFrontJson.objects.length > 0)
        || (Array.isArray(design?.frontStaticLayers) && design.frontStaticLayers.length > 0)
        || (design?.frontPattern && design.frontPattern !== 'none');

    let frontDataUrl = null;
    if (hasFront) {
        frontDataUrl = await renderPrintAreaDataUrl(design, rows[0] || { sl: '0', name: '', number: '', size: '' }, 900, 1200, 'front', artworkCache);
        if (pngFolder) {
            const frontBlob = await renderFullGarmentPngBlob({
                design, row: rows[0] || { sl: '0', name: '', number: '', size: '' },
                widthPx: 1860, heightPx: 2040, dpi, artworkCache, side: 'front',
                fallbackMockupImg: frontMockupImg, colorHex,
            });
            pngFolder.file('00_FRONT_MASTER_FULL_300DPI.png', frontBlob);
        }
        if (aiFolder) {
            const frontAiBlob = await buildPersonAiPdfBlob({
                orderNumber, productName, colorHex, design,
                row: { sl: '0', name: 'FRONT MASTER', number: 'ALL', size: 'ALL' },
                widthIn, heightIn, frontDataUrl, backDataUrl: null, artworkCache,
            });
            aiFolder.file('00_FRONT_MASTER.ai', frontAiBlob);
        }
        summaryRows.push([
            '0', 'FRONT MASTER (All Pieces)', '—', 'ALL',
            pngFolder ? 'Print_Files_300DPI/00_FRONT_MASTER_300DPI.png' : '—',
            aiFolder ? 'AI_Print_Files/00_FRONT_MASTER.ai' : '—',
            `${widthIn}" × ${heightIn}" (${Math.round(widthIn * dpi)}×${Math.round(heightIn * dpi)} px @ ${dpi} DPI)`,
        ]);
    }

    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        let baseName = makePrintFilename(row, i).replace(/\.png$/i, '');
        if (usedNames.has(baseName)) {
            const count = usedNames.get(baseName) + 1;
            usedNames.set(baseName, count);
            baseName = `${baseName}_copy${count}`;
        } else {
            usedNames.set(baseName, 1);
        }

        const pngName = `${baseName}.png`;
        const aiName = `${baseName}.ai`;

        if (pngFolder) {
            const blob = await renderFullGarmentPngBlob({
                design, row, widthPx: 1860, heightPx: 2040, dpi, artworkCache, side: 'back',
                fallbackMockupImg: backMockupImg, colorHex,
            });
            pngFolder.file(pngName, blob);
        }
        if (aiFolder) {
            const backDataUrl = await renderPrintAreaDataUrl(design, row, 900, 1200, 'back', artworkCache);
            const aiBlob = await buildPersonAiPdfBlob({
                orderNumber, productName, colorHex, design, row, widthIn, heightIn, frontDataUrl, backDataUrl, artworkCache,
            });
            aiFolder.file(aiName, aiBlob);
        }

        summaryRows.push([
            String(row.sl ?? i + 1),
            String(row.name ?? ''),
            String(row.number ?? ''),
            String(row.size ?? '').toUpperCase(),
            pngFolder ? `Print_Files_300DPI/${pngName}` : '—',
            aiFolder ? `AI_Print_Files/${aiName}` : '—',
            `${widthIn}" × ${heightIn}" (${Math.round(widthIn * dpi)}×${Math.round(heightIn * dpi)} px @ ${dpi} DPI)`,
        ]);

        if (typeof onProgress === 'function') {
            onProgress(i + 1, rows.length, includeAi && !includePng ? aiName : pngName);
        }
    }

    // Build Summary Excel Sheet inside the ZIP
    const wsRoster = XLSX.utils.aoa_to_sheet(summaryRows);
    for (let r = 1; r < summaryRows.length; r++) {
        const addr = XLSX.utils.encode_cell({ r, c: 2 });
        if (wsRoster[addr]) {
            wsRoster[addr].t = 's';
            wsRoster[addr].z = '@';
        }
    }
    wsRoster['!cols'] = [{ wch: 8 }, { wch: 36 }, { wch: 12 }, { wch: 10 }, { wch: 48 }, { wch: 32 }];

    const breakdownAoa = [
        ['CampusDrop Bulk Production Summary'],
        ['Order Number', orderNumber || 'PREVIEW'],
        ['Product', productName || 'Custom Apparel'],
        ['Garment Color', colorHex || ''],
        ['Print Area', `${widthIn}" × ${heightIn}" @ ${dpi} DPI (Transparent PNG)`],
        ['Total Quantity', validation.totalQty],
        ['Duplicate Number Warnings', validation.warnings.length],
        [],
        ['Size', 'Quantity'],
    ];
    VALID_SIZES.forEach((sz) => {
        if (validation.sizeCounts[sz] > 0) {
            breakdownAoa.push([sz, validation.sizeCounts[sz]]);
        }
    });
    if (validation.warnings.length) {
        breakdownAoa.push([]);
        breakdownAoa.push(['Warnings']);
        validation.warnings.forEach((w) => breakdownAoa.push([w]));
    }
    const wsSummary = XLSX.utils.aoa_to_sheet(breakdownAoa);
    wsSummary['!cols'] = [{ wch: 28 }, { wch: 44 }];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, wsRoster, 'Roster');
    XLSX.utils.book_append_sheet(wb, wsSummary, 'Size_Summary');
    const xlsxBytes = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
    zip.file('Summary_Roster.xlsx', xlsxBytes);

    const zipBlob = await zip.generateAsync({ type: 'blob' });
    const url = URL.createObjectURL(zipBlob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${(orderNumber || 'CampusDrop_Bulk').replace(/[^a-zA-Z0-9_-]/g, '_')}_300DPI_Print_Pack.zip`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 4000);

    return {
        filesCount: rows.length,
        zipSizeBytes: zipBlob.size,
        warnings: validation.warnings,
    };
}

export const BulkPersonalization = {
    XLSX,
    JSZip,
    VALID_SIZES,
    AVAILABLE_FONTS,
    PATTERN_PRESETS,
    BUILTIN_VECTOR_GRAPHICS,
    SAMPLE_ROWS_20,
    hasBanglaScript,
    resolveRenderFont,
    ensureBulkFontsLoaded,
    drawDynamicText,
    drawPatternToCtx,
    drawShapeLayerToCtx,
    renderDesignLayersToCtx,
    renderPrintAreaPngBlob,
    renderFullGarmentPngBlob,
    renderPrintAreaDataUrl,
    buildPersonAiSheet,
    buildPersonAiPdfBlob,
    renderMockupPreview,
    exportLightDualMockupJpg,
    preloadArtworkCache,
    injectPngDpi300,
    makePrintFilename,
    validateRoster,
    downloadExcelTemplate,
    parseRosterFile,
    exportPrintZip,
};
