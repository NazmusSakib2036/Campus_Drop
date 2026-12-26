/**
 * Silky-Smooth 3D Parallax Snowfall & Atmospheric Particle Field for CampusDrop Homepage.
 * Renders multi-depth drifting crystalline snowflakes with perspective sizing, soft bokeh glow,
 * gentle horizontal wind drift, cursor parallax sway, and instant Light/Dark theme adaptation.
 */
export function initHomeSnow3D(canvasId = 'cd-home-snow-canvas') {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    if (canvas.__cdSnowCleanup) {
        canvas.__cdSnowCleanup();
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = window.innerWidth;
    let height = window.innerHeight;
    let dpr = Math.min(window.devicePixelRatio || 1, 2);

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = `${width}px`;
        canvas.style.height = `${height}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    resize();

    let isDark = document.documentElement.classList.contains('dark');
    const onThemeChange = (e) => {
        isDark = Boolean(e?.detail?.isDark ?? document.documentElement.classList.contains('dark'));
    };
    window.addEventListener('theme-changed', onThemeChange);

    // Build 3-layer 3D parallax snowflake population
    const COUNT = Math.min(130, Math.max(65, Math.floor((width * height) / 14000)));
    const flakes = [];

    function spawnFlake(randomY = false) {
        // z in [0.15, 1.0]: 0.15 = distant micro speck, 1.0 = close luminous bokeh flake
        const z = 0.15 + Math.pow(Math.random(), 1.35) * 0.85;
        const size = 1.1 + z * 4.4;
        const isStar = z > 0.62 && Math.random() < 0.28; // crisp 6-point crystal sparkle for some foreground flakes
        return {
            x: Math.random() * (width + 80) - 40,
            y: randomY ? Math.random() * height : -20 - Math.random() * 80,
            z,
            size,
            speedY: 0.35 + z * 1.45,
            speedX: (Math.random() - 0.5) * 0.32,
            swayAmp: 12 + z * 24,
            swayFreq: 0.4 + Math.random() * 0.7,
            phase: Math.random() * Math.PI * 2,
            spin: Math.random() * Math.PI * 2,
            spinSpeed: (Math.random() - 0.5) * 0.015,
            alphaBase: 0.28 + z * 0.52,
            tint: Math.random(), // 0..0.55 white/ice, 0.55..0.82 cyan, 0.82..1.0 violet
            isStar,
        };
    }

    for (let i = 0; i < COUNT; i++) {
        flakes.push(spawnFlake(true));
    }

    // Subtle pointer parallax offset
    let targetMouseX = 0;
    let targetMouseY = 0;
    let mouseX = 0;
    let mouseY = 0;
    const onMouseMove = (e) => {
        targetMouseX = (e.clientX / Math.max(width, 1) - 0.5) * 2;
        targetMouseY = (e.clientY / Math.max(height, 1) - 0.5) * 2;
    };
    window.addEventListener('mousemove', onMouseMove, { passive: true });
    window.addEventListener('resize', resize, { passive: true });

    let rafId = null;
    let startTime = performance.now();

    function drawCrystal(x, y, r, angle, colorStr) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(angle);
        ctx.strokeStyle = colorStr;
        ctx.lineWidth = Math.max(0.8, r * 0.2);
        ctx.lineCap = 'round';
        for (let i = 0; i < 6; i++) {
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.lineTo(0, -r);
            ctx.moveTo(0, -r * 0.55);
            ctx.lineTo(-r * 0.26, -r * 0.78);
            ctx.moveTo(0, -r * 0.55);
            ctx.lineTo(r * 0.26, -r * 0.78);
            ctx.stroke();
            ctx.rotate(Math.PI / 3);
        }
        ctx.restore();
    }

    function flakeColor(f, alpha) {
        if (isDark) {
            if (f.tint < 0.58) return `rgba(241, 245, 249, ${alpha})`; // crisp icy white
            if (f.tint < 0.84) return `rgba(103, 232, 249, ${alpha})`; // luminous frost cyan
            return `rgba(196, 181, 253, ${alpha})`; // soft aurora violet
        }
        // Light mode: delicate frosty slate-violet / sky-cyan sparkles readable on white!
        if (f.tint < 0.52) return `rgba(99, 102, 241, ${alpha * 0.55})`;
        if (f.tint < 0.82) return `rgba(6, 182, 212, ${alpha * 0.58})`;
        return `rgba(124, 58, 237, ${alpha * 0.45})`;
    }

    function tick(now) {
        rafId = requestAnimationFrame(tick);
        const t = (now - startTime) * 0.001;

        mouseX += (targetMouseX - mouseX) * 0.04;
        mouseY += (targetMouseY - mouseY) * 0.04;

        ctx.clearRect(0, 0, width, height);

        for (let i = 0; i < flakes.length; i++) {
            const f = flakes[i];

            f.y += f.speedY;
            f.x += f.speedX + Math.sin(t * f.swayFreq + f.phase) * 0.35;
            f.spin += f.spinSpeed;

            if (f.y > height + 24) {
                Object.assign(f, spawnFlake(false));
            }
            if (f.x < -50) f.x = width + 30;
            if (f.x > width + 50) f.x = -30;

            const px = f.x + mouseX * f.z * -18;
            const py = f.y + mouseY * f.z * -10;
            const twinkle = 0.78 + 0.22 * Math.sin(t * 2.2 + f.phase);
            const alpha = f.alphaBase * twinkle;

            if (f.isStar) {
                drawCrystal(px, py, f.size * 1.45, f.spin, flakeColor(f, alpha * 0.92));
            } else {
                const grad = ctx.createRadialGradient(px, py, 0, px, py, f.size * 1.8);
                grad.addColorStop(0, flakeColor(f, alpha));
                grad.addColorStop(0.45, flakeColor(f, alpha * 0.55));
                grad.addColorStop(1, flakeColor(f, 0));
                ctx.fillStyle = grad;
                ctx.beginPath();
                ctx.arc(px, py, f.size * 1.8, 0, Math.PI * 2);
                ctx.fill();
            }
        }
    }

    rafId = requestAnimationFrame(tick);

    canvas.__cdSnowCleanup = () => {
        if (rafId) cancelAnimationFrame(rafId);
        window.removeEventListener('mousemove', onMouseMove);
        window.removeEventListener('resize', resize);
        window.removeEventListener('theme-changed', onThemeChange);
    };
}
