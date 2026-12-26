import * as THREE from 'three';

/**
 * Photorealistic Studio Turntable Hero Showcase for CampusDrop.
 * Uses crisp real Front / Side / Back studio garment photography with smooth 3D perspective
 * crossfading (zero ugly flat cardboard side slabs!), a clean glowing turntable pedestal below
 * the garment (no rings slicing across the chest!), drifting 3D snow sparkles, real-time fabric
 * tone tinting, and the real Campus Drop logo crest composited on the front center of all products.
 */
export function initHero3D(containerId = 'hero-3d-canvas') {
    const container = document.getElementById(containerId);
    if (!container) return;

    if (container.__cdHeroCleanup) {
        container.__cdHeroCleanup();
    }

    const width = Math.max(container.clientWidth, 260);
    const height = Math.max(container.clientHeight, 260);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(35, width / height, 0.1, 100);
    const baseCameraZ = 5.05;
    camera.position.set(0, 0.04, baseCameraZ);

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
    } catch (e) {
        console.warn('WebGL unavailable for Hero 3D:', e);
        return;
    }

    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.toneMapping = THREE.NoToneMapping;
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    // ---------------------------------------------------------
    // Clean Studio Turntable Pedestal (BELOW garment — unobstructed chest!)
    // ---------------------------------------------------------
    const pedestalCanvas = document.createElement('canvas');
    pedestalCanvas.width = 256;
    pedestalCanvas.height = 256;
    const pCtx = pedestalCanvas.getContext('2d');
    const pGrad = pCtx.createRadialGradient(128, 128, 8, 128, 128, 124);
    pGrad.addColorStop(0, 'rgba(15, 23, 42, 0.34)');
    pGrad.addColorStop(0.55, 'rgba(124, 58, 237, 0.16)');
    pGrad.addColorStop(1, 'rgba(124, 58, 237, 0)');
    pCtx.fillStyle = pGrad;
    pCtx.fillRect(0, 0, 256, 256);

    const pedestalMesh = new THREE.Mesh(
        new THREE.CircleGeometry(1.52, 72),
        new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(pedestalCanvas), transparent: true, depthWrite: false })
    );
    pedestalMesh.rotation.x = -Math.PI / 2;
    pedestalMesh.position.y = -1.24;
    scene.add(pedestalMesh);

    const haloMat1 = new THREE.MeshBasicMaterial({ color: 0x7c3aed, transparent: true, opacity: 0.50 });
    const halo1 = new THREE.Mesh(new THREE.TorusGeometry(1.24, 0.011, 16, 108), haloMat1);
    halo1.rotation.x = Math.PI / 2;
    halo1.position.y = -1.23;
    scene.add(halo1);

    const haloMat2 = new THREE.MeshBasicMaterial({ color: 0x06b6d4, transparent: true, opacity: 0.30 });
    const halo2 = new THREE.Mesh(new THREE.TorusGeometry(1.50, 0.006, 12, 108), haloMat2);
    halo2.rotation.x = Math.PI / 2;
    halo2.position.y = -1.24;
    scene.add(halo2);

    // Subtle rising/falling 3D snow sparkle field inside showcase
    const moteCount = 95;
    const mPos = new Float32Array(moteCount * 3);
    const mVel = new Float32Array(moteCount);
    const mCol = new Float32Array(moteCount * 3);
    const palette = [new THREE.Color(0xffffff), new THREE.Color(0x38bdf8), new THREE.Color(0xa78bfa)];
    for (let i = 0; i < moteCount; i++) {
        mPos[i * 3] = (Math.random() - 0.5) * 4.4;
        mPos[i * 3 + 1] = (Math.random() - 0.5) * 3.4;
        mPos[i * 3 + 2] = (Math.random() - 0.5) * 2.8;
        mVel[i] = 0.003 + Math.random() * 0.0055;
        const c = palette[i % palette.length];
        mCol[i * 3] = c.r; mCol[i * 3 + 1] = c.g; mCol[i * 3 + 2] = c.b;
    }
    const motesGeo = new THREE.BufferGeometry();
    motesGeo.setAttribute('position', new THREE.BufferAttribute(mPos, 3));
    motesGeo.setAttribute('color', new THREE.BufferAttribute(mCol, 3));
    const motesMat = new THREE.PointsMaterial({
        size: 0.038,
        vertexColors: true,
        transparent: true,
        opacity: 0.55,
        depthWrite: false,
    });
    const motes = new THREE.Points(motesGeo, motesMat);
    scene.add(motes);

    // ---------------------------------------------------------
    // Photorealistic Multi-Angle Garment Config + Brand Logo Map
    // ---------------------------------------------------------
    const garmentConfigs = {
        hoodie: {
            front: '/images/hero/hoodie.png',
            back: '/images/hero/hoodie_back.png',
            side: null,
            size: 2.38,
            y: 0.08,
            logo: { x: 384, y: 298, r: 46, textY: 364, font: 22 },
        },
        jersey: {
            front: '/images/hero/jersey.png',
            back: '/images/hero/jersey_back.png',
            side: '/images/hero/jersey_side.png',
            size: 2.38,
            y: 0.08,
            logo: { x: 384, y: 298, r: 44, textY: 362, font: 21 },
        },
        tshirt: {
            front: '/images/hero/tshirt.png',
            back: '/images/hero/tshirt_back.png',
            side: null,
            size: 2.38,
            y: 0.08,
            logo: { x: 384, y: 300, r: 48, textY: 368, font: 22 },
        },
        cap: {
            front: '/images/hero/cap.png',
            back: '/images/hero/cap_back.png',
            side: null,
            size: 2.24,
            y: 0.08,
            logo: { x: 362, y: 318, r: 40, textY: 374, font: 18 },
        },
        bag: {
            front: '/images/hero/bag.png',
            back: '/images/hero/bag_back.png',
            side: null,
            size: 2.32,
            y: 0.10,
            logo: { x: 372, y: 462, r: 52, textY: 534, font: 22 },
        },
    };

    const SIZE_PX = 768;
    const rawImages = {};
    let brandLogoImg = null;

    function createLayerCanvas() {
        const c = document.createElement('canvas');
        c.width = SIZE_PX;
        c.height = SIZE_PX;
        const tex = new THREE.CanvasTexture(c);
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.anisotropy = renderer.capabilities.getMaxAnisotropy();
        return { canvas: c, tex };
    }

    const frontLayer = createLayerCanvas();
    const backLayer = createLayerCanvas();
    const sideRightLayer = createLayerCanvas();
    const sideLeftLayer = createLayerCanvas();

    const planeGeo = new THREE.PlaneGeometry(1, 1);
    const makeMat = (tex) => new THREE.MeshBasicMaterial({
        map: tex,
        transparent: true,
        opacity: 0,
        depthWrite: false,
        side: THREE.DoubleSide,
    });

    const garmentGroup = new THREE.Group();
    scene.add(garmentGroup);

    const meshFront = new THREE.Mesh(planeGeo, makeMat(frontLayer.tex));
    const meshBack = new THREE.Mesh(planeGeo, makeMat(backLayer.tex));
    const meshSideR = new THREE.Mesh(planeGeo, makeMat(sideRightLayer.tex));
    const meshSideL = new THREE.Mesh(planeGeo, makeMat(sideLeftLayer.tex));

    garmentGroup.add(meshFront, meshBack, meshSideR, meshSideL);

    let currentGarment = 'hoodie';
    let currentTone = null;

    function drawCampusDropLogo(ctx, cfgLogo) {
        if (!cfgLogo) return;
        const { x, y, r, textY, font } = cfgLogo;

        ctx.save();
        // Subtle fabric contact drop shadow
        ctx.shadowColor = 'rgba(0, 0, 0, 0.55)';
        ctx.shadowBlur = 12;
        ctx.shadowOffsetY = 3;

        // Circular badge backing
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.fillStyle = '#07090e';
        ctx.fill();

        if (brandLogoImg) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(x, y, r - 2, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(brandLogoImg, x - r, y - r, r * 2, r * 2);
            ctx.restore();
        }

        // Crisp subtle metallic gold border ring
        ctx.shadowColor = 'transparent';
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.lineWidth = 2.6;
        ctx.strokeStyle = 'rgba(245, 158, 11, 0.92)';
        ctx.stroke();

        // Crisp "CAMPUS DROP" wordmark directly under crest
        ctx.font = `900 ${font}px "Space Grotesk", "Plus Jakarta Sans", sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.shadowColor = 'rgba(0, 0, 0, 0.65)';
        ctx.shadowBlur = 8;
        ctx.shadowOffsetY = 2;
        const isLight = currentTone && currentTone.light;
        ctx.fillStyle = isLight ? '#0f172a' : '#f8fafc';
        ctx.fillText('CAMPUS DROP', x, textY);
        ctx.restore();
    }

    function paintView(img, layer, mirror = false, withLogoCfg = null) {
        if (!img) return;
        const ctx = layer.canvas.getContext('2d');
        ctx.clearRect(0, 0, SIZE_PX, SIZE_PX);

        ctx.save();
        if (mirror) {
            ctx.translate(SIZE_PX, 0);
            ctx.scale(-1, 1);
        }
        ctx.drawImage(img, 0, 0, SIZE_PX, SIZE_PX);

        if (currentTone && currentTone.c1 && !currentTone.original) {
            ctx.globalCompositeOperation = 'source-atop';
            const grad = ctx.createLinearGradient(0, 0, SIZE_PX, SIZE_PX);
            grad.addColorStop(0, currentTone.c1);
            grad.addColorStop(1, currentTone.c2 || currentTone.c1);

            if (currentTone.light) {
                ctx.globalAlpha = 0.68;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, SIZE_PX, SIZE_PX);
                ctx.globalCompositeOperation = 'screen';
                ctx.globalAlpha = 0.42;
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(0, 0, SIZE_PX, SIZE_PX);
            } else {
                ctx.globalCompositeOperation = 'color';
                ctx.globalAlpha = 0.82;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, SIZE_PX, SIZE_PX);
                ctx.globalCompositeOperation = 'multiply';
                ctx.globalAlpha = 0.28;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, SIZE_PX, SIZE_PX);
            }

            ctx.globalCompositeOperation = 'destination-in';
            ctx.drawImage(img, 0, 0, SIZE_PX, SIZE_PX);
        }
        ctx.restore();

        // Draw crisp untinted Campus Drop brand logo on the front view center!
        if (withLogoCfg) {
            drawCampusDropLogo(ctx, withLogoCfg);
        }

        layer.tex.needsUpdate = true;
    }

    function refreshAllLayers() {
        const cfg = garmentConfigs[currentGarment] || garmentConfigs.hoodie;
        const entry = rawImages[currentGarment] || {};

        [meshFront, meshBack, meshSideR, meshSideL].forEach((m) => {
            m.scale.set(cfg.size, cfg.size, 1);
            m.position.set(0, cfg.y, 0);
        });

        if (entry.front) paintView(entry.front, frontLayer, false, cfg.logo);
        if (entry.back) paintView(entry.back, backLayer, false, null);
        if (entry.side) {
            paintView(entry.side, sideRightLayer, false, null);
            paintView(entry.side, sideLeftLayer, true, null);
        }
    }

    // Load brand logo once and repaint active front face
    const logoImg = new Image();
    logoImg.crossOrigin = 'anonymous';
    logoImg.onload = () => {
        brandLogoImg = logoImg;
        refreshAllLayers();
    };
    logoImg.src = '/images/logo-icon.jpg';

    let targetScale = 1;
    function loadGarment(type) {
        const key = garmentConfigs[type] ? type : 'hoodie';
        currentGarment = key;
        garmentGroup.scale.setScalar(0.86);
        targetScale = 1;

        const cfg = garmentConfigs[key];
        rawImages[key] = rawImages[key] || {};

        const loadSide = (sideName, url) => {
            if (!url || rawImages[key][sideName]) return;
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                rawImages[key][sideName] = img;
                if (currentGarment === key) refreshAllLayers();
            };
            img.src = url;
        };

        loadSide('front', cfg.front);
        loadSide('back', cfg.back);
        if (cfg.side) loadSide('side', cfg.side);
        refreshAllLayers();
    }

    loadGarment('hoodie');
    Object.keys(garmentConfigs).forEach((k) => {
        if (k === 'hoodie') return;
        rawImages[k] = rawImages[k] || {};
        ['front', 'back', 'side'].forEach((s) => {
            const url = garmentConfigs[k][s];
            if (!url) return;
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                rawImages[k][s] = img;
                if (currentGarment === k) refreshAllLayers();
            };
            img.src = url;
        });
    });

    // Theme adaptation
    function applyTheme(isDark) {
        haloMat1.opacity = isDark ? 0.56 : 0.40;
        haloMat2.opacity = isDark ? 0.34 : 0.22;
        motesMat.opacity = isDark ? 0.65 : 0.38;
    }
    applyTheme(document.documentElement.classList.contains('dark'));
    const onThemeChange = (e) => applyTheme(Boolean(e?.detail?.isDark));
    window.addEventListener('theme-changed', onThemeChange);

    // ---------------------------------------------------------
    // Smooth 360° Studio Turntable Orbit & Crossfade Blending
    // ---------------------------------------------------------
    let targetAngle = 0; // degrees-equivalent in radians
    let currentAngle = 0;
    let targetTiltX = 0;
    let targetCamZ = baseCameraZ;
    let isDragging = false;
    let autoRotate = true;
    let prevX = 0;
    let prevY = 0;
    let lastBroadcast = '';

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));
    const smoothstep = (edge0, edge1, x) => {
        const t = clamp((x - edge0) / (edge1 - edge0), 0, 1);
        return t * t * (3 - 2 * t);
    };

    function nearestAngle(current, goalMod) {
        const twoPi = Math.PI * 2;
        const currMod = ((current % twoPi) + twoPi) % twoPi;
        let diff = goalMod - currMod;
        if (diff > Math.PI) diff -= twoPi;
        if (diff < -Math.PI) diff += twoPi;
        return current + diff;
    }

    function updateTurntableMeshes(angleRad) {
        const twoPi = Math.PI * 2;
        const mod = ((angleRad % twoPi) + twoPi) % twoPi; // [0, 2π)
        const deg = Math.round((mod * 180) / Math.PI) % 360;
        const hasSide = Boolean(garmentConfigs[currentGarment]?.side && rawImages[currentGarment]?.side);

        // Broadcast UI badge update
        let sideLabel = 'front';
        if (deg >= 55 && deg <= 125) sideLabel = 'side';
        else if (deg >= 235 && deg <= 305) sideLabel = 'side';
        else if (deg > 125 && deg < 235) sideLabel = 'back';

        const token = `${sideLabel}:${Math.floor(deg / 5) * 5}`;
        if (token !== lastBroadcast) {
            lastBroadcast = token;
            window.dispatchEvent(new CustomEvent('hero-view-changed', { detail: { side: sideLabel, deg } }));
        }

        if (hasSide) {
            // TRUE 4-angle real photo turntable crossfade (Jersey: Front -> Right Side -> Back -> Left Side!)
            const wFront = Math.max(0, Math.cos(mod));
            const wSideR = Math.max(0, Math.sin(mod));
            const wBack = Math.max(0, -Math.cos(mod));
            const wSideL = Math.max(0, -Math.sin(mod));

            const ease = (w) => Math.pow(w, 0.72);
            meshFront.material.opacity = ease(wFront);
            meshSideR.material.opacity = ease(wSideR);
            meshBack.material.opacity = ease(wBack);
            meshSideL.material.opacity = ease(wSideL);

            meshFront.visible = meshFront.material.opacity > 0.01;
            meshSideR.visible = meshSideR.material.opacity > 0.01;
            meshBack.visible = meshBack.material.opacity > 0.01;
            meshSideL.visible = meshSideL.material.opacity > 0.01;

            // Gentle 3D parallax yaw wobble giving crisp real-world depth while keeping photos clean!
            garmentGroup.rotation.y = Math.sin(mod * 2) * 0.16;
        } else {
            // Clean Luxury Front ↔ Back Studio Crossfade (NO ugly extruded dark cardboard slabs!)
            const cosA = Math.cos(mod); // +1 front, 0 transition, -1 back
            const frontOp = smoothstep(-0.22, 0.28, cosA);
            const backOp = 1 - frontOp;

            meshFront.material.opacity = frontOp;
            meshBack.material.opacity = backOp;
            meshSideR.material.opacity = 0;
            meshSideL.material.opacity = 0;

            meshFront.visible = frontOp > 0.01;
            meshBack.visible = backOp > 0.01;
            meshSideR.visible = false;
            meshSideL.visible = false;

            // Subtle natural 3D perspective turn & gentle horizontal foreshortening during crossfade
            const turnAmount = Math.sin(mod);
            garmentGroup.rotation.y = turnAmount * (currentGarment === 'cap' ? 0.28 : 0.34);
            const sqX = 0.86 + 0.14 * Math.abs(cosA);
            garmentGroup.scale.x = targetScale * sqX * (garmentGroup.scale.y / targetScale);
        }

        // Dynamic pedestal pulse syncing with turntable angle
        halo1.rotation.z = mod;
        halo2.rotation.z = -mod * 0.5;
    }

    const onMouseDown = (e) => { isDragging = true; prevX = e.clientX; prevY = e.clientY; };
    const onMouseUp = () => { isDragging = false; };
    const onMouseMove = (e) => {
        if (!isDragging) return;
        autoRotate = false;
        targetAngle += (e.clientX - prevX) * 0.011;
        targetTiltX = clamp(targetTiltX + (e.clientY - prevY) * 0.004, -0.22, 0.22);
        prevX = e.clientX;
        prevY = e.clientY;
    };
    const onWheel = (e) => {
        e.preventDefault();
        targetCamZ = clamp(targetCamZ + e.deltaY * 0.0022, 3.6, 6.2);
    };
    const onTouchStart = (e) => {
        if (e.touches.length === 1) {
            isDragging = true;
            prevX = e.touches[0].clientX;
            prevY = e.touches[0].clientY;
        }
    };
    const onTouchMove = (e) => {
        if (isDragging && e.touches.length === 1) {
            autoRotate = false;
            targetAngle += (e.touches[0].clientX - prevX) * 0.011;
            targetTiltX = clamp(targetTiltX + (e.touches[0].clientY - prevY) * 0.004, -0.22, 0.22);
            prevX = e.touches[0].clientX;
            prevY = e.touches[0].clientY;
        }
    };
    const onTouchEnd = () => { isDragging = false; };

    container.addEventListener('mousedown', onMouseDown);
    window.addEventListener('mouseup', onMouseUp);
    window.addEventListener('mousemove', onMouseMove);
    container.addEventListener('wheel', onWheel, { passive: false });
    container.addEventListener('touchstart', onTouchStart, { passive: true });
    window.addEventListener('touchmove', onTouchMove, { passive: true });
    window.addEventListener('touchend', onTouchEnd);

    // ---------------------------------------------------------
    // Global Controls Wired to Hero UI
    // ---------------------------------------------------------
    window.setHeroGarmentColor = (c1, c2 = null, acc = null) => {
        const lower = String(c1 || '').toLowerCase();
        const isOriginal = lower === '#0f172a' || lower === '#1e293b';
        const isLight = lower === '#f1f5f9' || lower === '#f8fafc' || lower === '#ffffff';
        currentTone = isOriginal ? { original: true } : { c1, c2: c2 || c1, acc, light: isLight, original: false };
        if (acc) {
            haloMat1.color.set(acc);
        }
        refreshAllLayers();
    };

    window.setHeroGarmentType = (type) => {
        loadGarment(type);
        updateTurntableMeshes(currentAngle);
    };

    window.setHeroView = (view, instant = false) => {
        autoRotate = false;
        let goal = 0;
        if (view === 'side' || view === 'right') goal = Math.PI * 0.5;
        else if (view === 'left') goal = Math.PI * 1.5;
        else if (view === 'back') goal = Math.PI;
        else goal = 0;

        targetAngle = nearestAngle(targetAngle, goal);
        targetTiltX = 0;
        if (instant) {
            currentAngle = targetAngle;
            garmentGroup.rotation.x = 0;
            updateTurntableMeshes(currentAngle);
        }
    };

    window.resetHero3DView = () => {
        targetAngle = nearestAngle(targetAngle, 0);
        targetTiltX = 0;
        targetCamZ = baseCameraZ;
        autoRotate = true;
    };

    window.toggleHeroAutoRotate = () => {
        autoRotate = !autoRotate;
        return autoRotate;
    };

    // ---------------------------------------------------------
    // Render Loop & ResizeObserver
    // ---------------------------------------------------------
    let rafId = null;
    const clock = new THREE.Clock();

    function animate() {
        rafId = requestAnimationFrame(animate);
        const t = clock.getElapsedTime();

        if (autoRotate && !isDragging) {
            targetAngle += 0.0056; // silky smooth 360° turntable tour
        }

        currentAngle += (targetAngle - currentAngle) * 0.095;
        const sY = garmentGroup.scale.y + (targetScale - garmentGroup.scale.y) * 0.12;
        garmentGroup.scale.set(sY, sY, 1);
        garmentGroup.position.y = Math.sin(t * 1.4) * 0.055;
        garmentGroup.rotation.x += (targetTiltX - garmentGroup.rotation.x) * 0.09;

        updateTurntableMeshes(currentAngle);
        camera.position.z += (targetCamZ - camera.position.z) * 0.085;

        // Soft falling snow sparkles inside showcase box
        const posAttr = motesGeo.attributes.position;
        for (let i = 0; i < moteCount; i++) {
            posAttr.array[i * 3 + 1] -= mVel[i];
            posAttr.array[i * 3] += Math.sin(t * 0.8 + i) * 0.0008;
            if (posAttr.array[i * 3 + 1] < -1.7) {
                posAttr.array[i * 3 + 1] = 1.75;
                posAttr.array[i * 3] = (Math.random() - 0.5) * 4.4;
            }
        }
        posAttr.needsUpdate = true;

        renderer.render(scene, camera);
    }
    animate();

    const resizeObserver = new ResizeObserver(() => {
        const w = Math.max(container.clientWidth, 1);
        const h = Math.max(container.clientHeight, 1);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    });
    resizeObserver.observe(container);

    container.__cdHeroCleanup = () => {
        if (rafId) cancelAnimationFrame(rafId);
        resizeObserver.disconnect();
        container.removeEventListener('mousedown', onMouseDown);
        container.removeEventListener('wheel', onWheel);
        container.removeEventListener('touchstart', onTouchStart);
        window.removeEventListener('mouseup', onMouseUp);
        window.removeEventListener('mousemove', onMouseMove);
        window.removeEventListener('touchmove', onTouchMove);
        window.removeEventListener('touchend', onTouchEnd);
        window.removeEventListener('theme-changed', onThemeChange);
        renderer.dispose();
    };
}
