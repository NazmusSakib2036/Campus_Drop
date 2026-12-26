/**
 * CampusDrop Full-Page 3D Atmospheric Animation Engine (11 Themes + Off Mode).
 * Works both as a fixed full-viewport homepage overlay AND inside live Admin Preview mini-cards.
 * Themes: snow, rain, sakura, aurora_orbs, shooting_stars, fireflies, confetti,
 *         autumn_leaves, bubbles, matrix_sparks, golden_dust
 */
export function initHomeSnow3D(canvasIdOrEl = 'cd-home-snow-canvas', options = {}) {
    const canvas = typeof canvasIdOrEl === 'string'
        ? document.getElementById(canvasIdOrEl)
        : canvasIdOrEl;
    if (!canvas) return null;

    if (canvas.__cdSnowCleanup) {
        canvas.__cdSnowCleanup();
    }

    const isPreview = Boolean(options.preview);
    const type = String(options.type ?? canvas.dataset.animationType ?? 'snow').trim();
    const intensity = String(options.intensity ?? canvas.dataset.animationIntensity ?? 'medium').trim();
    const speedMode = String(options.speed ?? canvas.dataset.animationSpeed ?? 'normal').trim();

    if (!isPreview && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return null;
    }

    if (!type || type === 'none') {
        const c = canvas.getContext('2d');
        if (c) c.clearRect(0, 0, canvas.width, canvas.height);
        return null;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) return null;

    const densityMult = intensity === 'low' ? 0.55 : (intensity === 'high' ? 1.55 : 1.0);
    const speedMult = speedMode === 'slow' ? 0.55 : (speedMode === 'fast' ? 1.6 : 1.0);

    let width = 300;
    let height = 200;
    let dpr = Math.min(window.devicePixelRatio || 1, 2);

    function resize() {
        if (isPreview) {
            width = Math.max(canvas.clientWidth || canvas.parentElement?.clientWidth || 260, 80);
            height = Math.max(canvas.clientHeight || canvas.parentElement?.clientHeight || 140, 60);
        } else {
            width = window.innerWidth;
            height = window.innerHeight;
        }
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = `${width}px`;
        canvas.style.height = `${height}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    resize();

    let isDark = options.forceDark ?? document.documentElement.classList.contains('dark');
    const onThemeChange = (e) => {
        if (typeof options.forceDark === 'boolean') return;
        isDark = Boolean(e?.detail?.isDark ?? document.documentElement.classList.contains('dark'));
    };
    window.addEventListener('theme-changed', onThemeChange);

    // Base particle counts tuned per animation type & viewport size
    const baseFullCount = (() => {
        const area = width * height;
        switch (type) {
            case 'rain': return Math.min(180, Math.max(70, Math.floor(area / 9500)));
            case 'aurora_orbs': return Math.min(24, Math.max(12, Math.floor(area / 65000)));
            case 'bubbles': return Math.min(55, Math.max(24, Math.floor(area / 28000)));
            case 'fireflies': return Math.min(75, Math.max(30, Math.floor(area / 22000)));
            case 'shooting_stars': return Math.min(95, Math.max(40, Math.floor(area / 18000)));
            case 'matrix_sparks': return Math.min(120, Math.max(50, Math.floor(area / 14000)));
            case 'confetti': return Math.min(115, Math.max(48, Math.floor(area / 15000)));
            case 'sakura':
            case 'autumn_leaves': return Math.min(75, Math.max(32, Math.floor(area / 20000)));
            default: return Math.min(130, Math.max(60, Math.floor(area / 14000)));
        }
    })();

    const count = isPreview
        ? Math.max(8, Math.min(34, Math.round((type === 'aurora_orbs' ? 9 : (type === 'rain' ? 32 : 20)) * densityMult)))
        : Math.max(10, Math.round(baseFullCount * densityMult));

    const confettiColors = ['#8b5cf6', '#06b6d4', '#f43f5e', '#f59e0b', '#10b981', '#6366f1', '#ec4899'];
    const autumnColors = ['#ea580c', '#f59e0b', '#dc2626', '#d97706', '#b45309'];
    const sakuraColors = ['#f9a8d4', '#f472b6', '#fbcfe8', '#fb7185'];
    const orbsColorsDark = ['rgba(139,92,246,', 'rgba(6,182,212,', 'rgba(99,102,241,', 'rgba(236,72,153,'];
    const orbsColorsLight = ['rgba(124,58,237,', 'rgba(14,165,233,', 'rgba(99,102,241,', 'rgba(217,70,239,'];

    const items = [];
    const meteors = [];

    function spawnItem(randomY = false) {
        const z = 0.18 + Math.pow(Math.random(), 1.25) * 0.82;
        const sizeScale = isPreview ? 0.82 : 1.0;

        if (type === 'aurora_orbs') {
            return {
                x: Math.random() * width,
                y: Math.random() * height,
                z,
                size: (26 + z * 58) * (isPreview ? 0.42 : 1.0),
                vx: (Math.random() - 0.5) * 0.35 * speedMult,
                vy: (Math.random() - 0.5) * 0.25 * speedMult,
                phase: Math.random() * Math.PI * 2,
                colorIdx: Math.floor(Math.random() * 4),
            };
        }

        if (type === 'fireflies') {
            return {
                x: Math.random() * width,
                y: Math.random() * height,
                z,
                size: (2.2 + z * 4.2) * sizeScale,
                vx: (Math.random() - 0.5) * 0.75 * speedMult,
                vy: (Math.random() - 0.5) * 0.55 * speedMult,
                phase: Math.random() * Math.PI * 2,
                warm: Math.random() < 0.72,
            };
        }

        if (type === 'bubbles') {
            return {
                x: Math.random() * width,
                y: randomY ? Math.random() * height : height + 18 + Math.random() * 40,
                z,
                size: (5 + z * 16) * sizeScale,
                vy: (0.45 + z * 1.1) * speedMult,
                vx: (Math.random() - 0.5) * 0.28,
                phase: Math.random() * Math.PI * 2,
                sway: 0.4 + Math.random() * 0.7,
            };
        }

        if (type === 'rain') {
            return {
                x: Math.random() * (width + 120) - 40,
                y: randomY ? Math.random() * height : -30 - Math.random() * 80,
                z,
                size: (9 + z * 18) * sizeScale,
                vy: (6.0 + z * 8.5) * speedMult,
                vx: (-1.4 - z * 1.4) * speedMult,
            };
        }

        if (type === 'shooting_stars') {
            return {
                x: Math.random() * width,
                y: Math.random() * height,
                z,
                size: (0.9 + z * 2.2) * sizeScale,
                phase: Math.random() * Math.PI * 2,
                vy: 0.08 * z * speedMult,
            };
        }

        if (type === 'matrix_sparks') {
            return {
                x: Math.random() * width,
                y: randomY ? Math.random() * height : -24 - Math.random() * 60,
                z,
                size: (6 + z * 14) * sizeScale,
                vy: (2.2 + z * 4.2) * speedMult,
                phase: Math.random() * Math.PI * 2,
                alt: Math.random() < 0.35,
            };
        }

        if (type === 'confetti') {
            return {
                x: Math.random() * width,
                y: randomY ? Math.random() * height : -20 - Math.random() * 60,
                z,
                size: (4 + z * 6.5) * sizeScale,
                vy: (1.2 + z * 2.1) * speedMult,
                vx: (Math.random() - 0.5) * 0.85,
                spin: Math.random() * Math.PI * 2,
                spinSpeed: (Math.random() - 0.5) * 0.12 * speedMult,
                phase: Math.random() * Math.PI * 2,
                color: confettiColors[Math.floor(Math.random() * confettiColors.length)],
                circle: Math.random() < 0.28,
            };
        }

        if (type === 'sakura') {
            return {
                x: Math.random() * (width + 60) - 30,
                y: randomY ? Math.random() * height : -20 - Math.random() * 50,
                z,
                size: (3.6 + z * 6.2) * sizeScale,
                vy: (0.65 + z * 1.15) * speedMult,
                vx: (0.35 + Math.random() * 0.45) * speedMult,
                spin: Math.random() * Math.PI * 2,
                spinSpeed: (Math.random() - 0.5) * 0.045 * speedMult,
                phase: Math.random() * Math.PI * 2,
                color: sakuraColors[Math.floor(Math.random() * sakuraColors.length)],
            };
        }

        if (type === 'autumn_leaves') {
            return {
                x: Math.random() * (width + 60) - 30,
                y: randomY ? Math.random() * height : -24 - Math.random() * 60,
                z,
                size: (4.8 + z * 7.8) * sizeScale,
                vy: (0.75 + z * 1.35) * speedMult,
                vx: (0.25 + (Math.random() - 0.3) * 0.6) * speedMult,
                spin: Math.random() * Math.PI * 2,
                spinSpeed: (Math.random() - 0.5) * 0.055 * speedMult,
                phase: Math.random() * Math.PI * 2,
                color: autumnColors[Math.floor(Math.random() * autumnColors.length)],
            };
        }

        if (type === 'golden_dust') {
            return {
                x: Math.random() * width,
                y: randomY ? Math.random() * height : -16 - Math.random() * 50,
                z,
                size: (1.3 + z * 3.8) * sizeScale,
                vy: (0.30 + z * 0.95) * speedMult,
                vx: (Math.random() - 0.5) * 0.25,
                phase: Math.random() * Math.PI * 2,
                isStar: z > 0.65 && Math.random() < 0.38,
            };
        }

        // Default: snow
        return {
            x: Math.random() * (width + 80) - 40,
            y: randomY ? Math.random() * height : -20 - Math.random() * 80,
            z,
            size: (1.1 + z * 4.2) * sizeScale,
            vy: (0.35 + z * 1.45) * speedMult,
            vx: (Math.random() - 0.5) * 0.32,
            phase: Math.random() * Math.PI * 2,
            spin: Math.random() * Math.PI * 2,
            spinSpeed: (Math.random() - 0.5) * 0.015,
            alphaBase: 0.30 + z * 0.50,
            tint: Math.random(),
            isStar: z > 0.62 && Math.random() < 0.28,
        };
    }

    for (let i = 0; i < count; i++) items.push(spawnItem(true));

    function spawnMeteor() {
        const len = (isPreview ? 40 : 120) + Math.random() * (isPreview ? 35 : 95);
        meteors.push({
            x: Math.random() * width * 1.15,
            y: Math.random() * height * 0.45 - 20,
            len,
            speed: ((isPreview ? 3.5 : 8.5) + Math.random() * 4.5) * speedMult,
            life: 1.0,
            cyan: Math.random() < 0.5,
        });
    }
    if (type === 'shooting_stars') spawnMeteor();

    let targetMouseX = 0, targetMouseY = 0, mouseX = 0, mouseY = 0;
    const onMouseMove = (e) => {
        if (isPreview) return;
        targetMouseX = (e.clientX / Math.max(width, 1) - 0.5) * 2;
        targetMouseY = (e.clientY / Math.max(height, 1) - 0.5) * 2;
    };
    window.addEventListener('mousemove', onMouseMove, { passive: true });
    window.addEventListener('resize', resize, { passive: true });

    function drawSnowCrystal(x, y, r, angle, colorStr) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(angle);
        ctx.strokeStyle = colorStr;
        ctx.lineWidth = Math.max(0.8, r * 0.2);
        ctx.lineCap = 'round';
        for (let i = 0; i < 6; i++) {
            ctx.beginPath();
            ctx.moveTo(0, 0); ctx.lineTo(0, -r);
            ctx.moveTo(0, -r * 0.55); ctx.lineTo(-r * 0.26, -r * 0.78);
            ctx.moveTo(0, -r * 0.55); ctx.lineTo(r * 0.26, -r * 0.78);
            ctx.stroke();
            ctx.rotate(Math.PI / 3);
        }
        ctx.restore();
    }

    function drawSparkStar(x, y, r, colorStr) {
        ctx.save();
        ctx.translate(x, y);
        ctx.fillStyle = colorStr;
        ctx.beginPath();
        ctx.moveTo(0, -r);
        ctx.quadraticCurveTo(0, 0, r, 0);
        ctx.quadraticCurveTo(0, 0, 0, r);
        ctx.quadraticCurveTo(0, 0, -r, 0);
        ctx.quadraticCurveTo(0, 0, 0, -r);
        ctx.fill();
        ctx.restore();
    }

    let rafId = null;
    let startTime = performance.now();
    let meteorTimer = 0;

    function tick(now) {
        rafId = requestAnimationFrame(tick);
        const t = (now - startTime) * 0.001;
        mouseX += (targetMouseX - mouseX) * 0.04;
        mouseY += (targetMouseY - mouseY) * 0.04;

        ctx.clearRect(0, 0, width, height);

        if (type === 'shooting_stars') {
            meteorTimer += 1;
            const interval = isPreview ? 52 : Math.max(36, Math.round(90 / speedMult));
            if (meteorTimer >= interval) {
                meteorTimer = 0;
                spawnMeteor();
            }
            for (let i = meteors.length - 1; i >= 0; i--) {
                const m = meteors[i];
                m.x -= m.speed;
                m.y += m.speed * 0.62;
                m.life -= 0.016 * speedMult;
                if (m.life <= 0 || m.x < -m.len || m.y > height + m.len) {
                    meteors.splice(i, 1);
                    continue;
                }
                const tx = m.x + m.len;
                const ty = m.y - m.len * 0.62;
                const grad = ctx.createLinearGradient(m.x, m.y, tx, ty);
                const head = isDark
                    ? (m.cyan ? `rgba(103,232,249,${m.life})` : `rgba(255,255,255,${m.life})`)
                    : (m.cyan ? `rgba(6,182,212,${m.life * 0.72})` : `rgba(99,102,241,${m.life * 0.72})`);
                grad.addColorStop(0, head);
                grad.addColorStop(1, 'rgba(255,255,255,0)');
                ctx.strokeStyle = grad;
                ctx.lineWidth = isPreview ? 1.8 : 2.3;
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(m.x, m.y);
                ctx.lineTo(tx, ty);
                ctx.stroke();
            }
        }

        for (let i = 0; i < items.length; i++) {
            const f = items[i];
            const ox = isPreview ? 0 : mouseX * f.z * -16;
            const oy = isPreview ? 0 : mouseY * f.z * -9;

            if (type === 'snow') {
                f.y += f.vy;
                f.x += f.vx + Math.sin(t * 0.8 + f.phase) * 0.35;
                f.spin += f.spinSpeed;
                if (f.y > height + 24) Object.assign(f, spawnItem(false));
                if (f.x < -50) f.x = width + 30;
                if (f.x > width + 50) f.x = -30;
                const a = f.alphaBase * (0.78 + 0.22 * Math.sin(t * 2.2 + f.phase));
                const col = isDark
                    ? (f.tint < 0.58 ? `rgba(241,245,249,${a})` : (f.tint < 0.84 ? `rgba(103,232,249,${a})` : `rgba(196,181,253,${a})`))
                    : (f.tint < 0.52 ? `rgba(99,102,241,${a * 0.52})` : (f.tint < 0.82 ? `rgba(6,182,212,${a * 0.55})` : `rgba(124,58,237,${a * 0.42})`));
                if (f.isStar) {
                    drawSnowCrystal(f.x + ox, f.y + oy, f.size * 1.45, f.spin, col);
                } else {
                    const g = ctx.createRadialGradient(f.x + ox, f.y + oy, 0, f.x + ox, f.y + oy, f.size * 1.8);
                    g.addColorStop(0, col);
                    g.addColorStop(1, 'rgba(255,255,255,0)');
                    ctx.fillStyle = g;
                    ctx.beginPath(); ctx.arc(f.x + ox, f.y + oy, f.size * 1.8, 0, Math.PI * 2); ctx.fill();
                }
            } else if (type === 'rain') {
                f.y += f.vy;
                f.x += f.vx;
                if (f.y > height + 24 || f.x < -30) Object.assign(f, spawnItem(false));
                const a = (0.22 + f.z * 0.48) * (isDark ? 1 : 0.72);
                ctx.strokeStyle = isDark ? `rgba(125,211,252,${a})` : `rgba(14,165,233,${a})`;
                ctx.lineWidth = 0.9 + f.z * 1.0;
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(f.x + ox, f.y + oy);
                ctx.lineTo(f.x + ox - f.vx * 1.6, f.y + oy - f.size);
                ctx.stroke();
            } else if (type === 'sakura' || type === 'autumn_leaves') {
                f.y += f.vy;
                f.x += f.vx + Math.sin(t * 1.2 + f.phase) * 0.55;
                f.spin += f.spinSpeed;
                if (f.y > height + 24 || f.x > width + 50) Object.assign(f, spawnItem(false));
                ctx.save();
                ctx.translate(f.x + ox, f.y + oy);
                ctx.rotate(f.spin);
                ctx.globalAlpha = (isDark ? 0.75 : 0.65) * (0.45 + f.z * 0.55);
                ctx.fillStyle = f.color;
                ctx.beginPath();
                if (type === 'sakura') {
                    ctx.ellipse(0, 0, f.size, f.size * 0.55, 0, 0, Math.PI * 2);
                } else {
                    ctx.moveTo(0, -f.size);
                    ctx.quadraticCurveTo(f.size * 0.9, -f.size * 0.2, 0, f.size);
                    ctx.quadraticCurveTo(-f.size * 0.9, -f.size * 0.2, 0, -f.size);
                }
                ctx.fill();
                ctx.restore();
            } else if (type === 'aurora_orbs') {
                f.x += f.vx + Math.sin(t * 0.35 + f.phase) * 0.22;
                f.y += f.vy + Math.cos(t * 0.3 + f.phase) * 0.18;
                if (f.x < -f.size) f.x = width + f.size;
                if (f.x > width + f.size) f.x = -f.size;
                if (f.y < -f.size) f.y = height + f.size;
                if (f.y > height + f.size) f.y = -f.size;
                const a = (isDark ? 0.16 : 0.10) * (0.75 + 0.25 * Math.sin(t * 0.9 + f.phase));
                const base = (isDark ? orbsColorsDark : orbsColorsLight)[f.colorIdx];
                const g = ctx.createRadialGradient(f.x + ox, f.y + oy, 0, f.x + ox, f.y + oy, f.size);
                g.addColorStop(0, `${base}${a})`);
                g.addColorStop(0.55, `${base}${a * 0.35})`);
                g.addColorStop(1, `${base}0)`);
                ctx.fillStyle = g;
                ctx.beginPath(); ctx.arc(f.x + ox, f.y + oy, f.size, 0, Math.PI * 2); ctx.fill();
            } else if (type === 'shooting_stars') {
                f.y += f.vy;
                if (f.y > height + 8) f.y = -8;
                const twinkle = 0.25 + 0.75 * Math.pow(0.5 + 0.5 * Math.sin(t * 2.4 + f.phase), 2);
                const col = isDark ? `rgba(226,232,240,${twinkle})` : `rgba(99,102,241,${twinkle * 0.55})`;
                drawSparkStar(f.x + ox, f.y + oy, f.size * 1.9, col);
            } else if (type === 'fireflies') {
                f.x += f.vx + Math.sin(t * 1.1 + f.phase) * 0.45;
                f.y += f.vy + Math.cos(t * 0.9 + f.phase) * 0.35;
                if (f.x < -10) f.x = width + 10;
                if (f.x > width + 10) f.x = -10;
                if (f.y < -10) f.y = height + 10;
                if (f.y > height + 10) f.y = -10;
                const pulse = 0.18 + 0.82 * Math.pow(0.5 + 0.5 * Math.sin(t * 2.2 + f.phase), 2);
                const base = f.warm ? (isDark ? '250,204,21' : '217,119,6') : (isDark ? '52,211,153' : '16,185,129');
                const g = ctx.createRadialGradient(f.x + ox, f.y + oy, 0, f.x + ox, f.y + oy, f.size * 3.0);
                g.addColorStop(0, `rgba(${base},${pulse * 0.9})`);
                g.addColorStop(0.4, `rgba(${base},${pulse * 0.38})`);
                g.addColorStop(1, `rgba(${base},0)`);
                ctx.fillStyle = g;
                ctx.beginPath(); ctx.arc(f.x + ox, f.y + oy, f.size * 3.0, 0, Math.PI * 2); ctx.fill();
            } else if (type === 'confetti') {
                f.y += f.vy;
                f.x += f.vx + Math.sin(t * 1.6 + f.phase) * 0.5;
                f.spin += f.spinSpeed;
                if (f.y > height + 20) Object.assign(f, spawnItem(false));
                ctx.save();
                ctx.translate(f.x + ox, f.y + oy);
                ctx.rotate(f.spin);
                ctx.scale(Math.cos(f.spin * 1.4), 1);
                ctx.globalAlpha = (isDark ? 0.85 : 0.72) * (0.55 + f.z * 0.45);
                ctx.fillStyle = f.color;
                if (f.circle) {
                    ctx.beginPath(); ctx.arc(0, 0, f.size * 0.55, 0, Math.PI * 2); ctx.fill();
                } else {
                    ctx.fillRect(-f.size * 0.5, -f.size * 0.32, f.size, f.size * 0.64);
                }
                ctx.restore();
            } else if (type === 'bubbles') {
                f.y -= f.vy;
                f.x += f.vx + Math.sin(t * f.sway + f.phase) * 0.45;
                if (f.y < -f.size * 2) Object.assign(f, spawnItem(false));
                ctx.save();
                const a = (isDark ? 0.36 : 0.34) * (0.5 + f.z * 0.5);
                ctx.strokeStyle = isDark ? `rgba(103,232,249,${a})` : `rgba(6,182,212,${a})`;
                ctx.fillStyle = isDark ? `rgba(167,139,250,${a * 0.16})` : `rgba(14,165,233,${a * 0.12})`;
                ctx.lineWidth = 1.25;
                ctx.beginPath(); ctx.arc(f.x + ox, f.y + oy, f.size, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
                ctx.fillStyle = `rgba(255,255,255,${a * 1.2})`;
                ctx.beginPath(); ctx.arc(f.x + ox - f.size * 0.32, f.y + oy - f.size * 0.32, Math.max(1.2, f.size * 0.2), 0, Math.PI * 2); ctx.fill();
                ctx.restore();
            } else if (type === 'matrix_sparks') {
                f.y += f.vy;
                if (f.y > height + 24) Object.assign(f, spawnItem(false));
                const a = (0.28 + f.z * 0.55) * (isDark ? 0.92 : 0.62);
                const col = f.alt ? (isDark ? `rgba(6,182,212,${a})` : `rgba(8,145,178,${a})`) : (isDark ? `rgba(52,211,153,${a})` : `rgba(16,185,129,${a})`);
                const g = ctx.createLinearGradient(f.x + ox, f.y + oy - f.size, f.x + ox, f.y + oy);
                g.addColorStop(0, 'rgba(16,185,129,0)');
                g.addColorStop(1, col);
                ctx.strokeStyle = g;
                ctx.lineWidth = 1.2 + f.z * 0.9;
                ctx.beginPath(); ctx.moveTo(f.x + ox, f.y + oy - f.size); ctx.lineTo(f.x + ox, f.y + oy); ctx.stroke();
                ctx.fillStyle = col;
                ctx.beginPath(); ctx.arc(f.x + ox, f.y + oy, 1.3 + f.z * 0.7, 0, Math.PI * 2); ctx.fill();
            } else if (type === 'golden_dust') {
                f.y += f.vy;
                f.x += f.vx + Math.sin(t * 0.9 + f.phase) * 0.32;
                if (f.y > height + 20) Object.assign(f, spawnItem(false));
                const twinkle = 0.45 + 0.55 * Math.sin(t * 2.8 + f.phase);
                const a = (0.35 + f.z * 0.55) * twinkle;
                const col = isDark ? `rgba(251,191,36,${a})` : `rgba(217,119,6,${a * 0.68})`;
                if (f.isStar) {
                    drawSparkStar(f.x + ox, f.y + oy, f.size * 2.0, col);
                } else {
                    const g = ctx.createRadialGradient(f.x + ox, f.y + oy, 0, f.x + ox, f.y + oy, f.size * 1.9);
                    g.addColorStop(0, col);
                    g.addColorStop(1, 'rgba(251,191,36,0)');
                    ctx.fillStyle = g;
                    ctx.beginPath(); ctx.arc(f.x + ox, f.y + oy, f.size * 1.9, 0, Math.PI * 2); ctx.fill();
                }
            }
        }
    }

    rafId = requestAnimationFrame(tick);

    const cleanup = () => {
        if (rafId) cancelAnimationFrame(rafId);
        window.removeEventListener('mousemove', onMouseMove);
        window.removeEventListener('resize', resize);
        window.removeEventListener('theme-changed', onThemeChange);
    };
    canvas.__cdSnowCleanup = cleanup;
    return cleanup;
}
