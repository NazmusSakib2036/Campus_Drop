import * as THREE from 'three';

/**
 * Photorealistic Full 360° Volumetric Three.js Hero Showcase for CampusDrop.
 * Combines real matching studio Front + Back transparent garment photography with a
 * solid beveled multi-slice volumetric core so orbiting continuously 0° -> 90° -> 180° -> 270° -> 360°
 * displays genuine all-side 3D thickness, realistic shading, and crisp front/back details.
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
    const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 100);
    const baseCameraZ = 5.1;
    camera.position.set(0, 0.08, baseCameraZ);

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

    // Subtle studio lighting for volumetric side core slices
    const hemiLight = new THREE.HemisphereLight(0xffffff, 0x1e293b, 1.35);
    scene.add(hemiLight);
    const keyLight = new THREE.DirectionalLight(0xffffff, 1.2);
    keyLight.position.set(3, 4, 5);
    scene.add(keyLight);
    const rimLight = new THREE.DirectionalLight(0x8b5cf6, 0.7);
    rimLight.position.set(-4, 2, -4);
    scene.add(rimLight);

    // ---------------------------------------------------------
    // Ambient WebGL Stage (Pedestal, Orbit Rings & Particles)
    // ---------------------------------------------------------
    const stageGroup = new THREE.Group();
    scene.add(stageGroup);

    const pedestalCanvas = document.createElement('canvas');
    pedestalCanvas.width = 256;
    pedestalCanvas.height = 256;
    const pCtx = pedestalCanvas.getContext('2d');
    const pGrad = pCtx.createRadialGradient(128, 128, 10, 128, 128, 126);
    pGrad.addColorStop(0, 'rgba(15, 23, 42, 0.34)');
    pGrad.addColorStop(0.55, 'rgba(124, 58, 237, 0.14)');
    pGrad.addColorStop(1, 'rgba(124, 58, 237, 0)');
    pCtx.fillStyle = pGrad;
    pCtx.fillRect(0, 0, 256, 256);

    const pedestalTex = new THREE.CanvasTexture(pedestalCanvas);
    const pedestalMesh = new THREE.Mesh(
        new THREE.CircleGeometry(1.52, 72),
        new THREE.MeshBasicMaterial({ map: pedestalTex, transparent: true, depthWrite: false })
    );
    pedestalMesh.rotation.x = -Math.PI / 2;
    pedestalMesh.position.y = -1.28;
    stageGroup.add(pedestalMesh);

    const pedestalHaloMat = new THREE.MeshBasicMaterial({
        color: 0x7c3aed,
        transparent: true,
        opacity: 0.48,
    });
    const pedestalHalo = new THREE.Mesh(new THREE.TorusGeometry(1.36, 0.011, 16, 96), pedestalHaloMat);
    pedestalHalo.rotation.x = Math.PI / 2;
    pedestalHalo.position.y = -1.27;
    stageGroup.add(pedestalHalo);

    const ring1Mat = new THREE.MeshBasicMaterial({ color: 0x7c3aed, transparent: true, opacity: 0.30 });
    const ring1 = new THREE.Mesh(new THREE.TorusGeometry(1.72, 0.008, 12, 128), ring1Mat);
    ring1.rotation.set(Math.PI * 0.43, 0.24, 0.15);
    stageGroup.add(ring1);

    const ring2Mat = new THREE.MeshBasicMaterial({ color: 0x06b6d4, transparent: true, opacity: 0.25 });
    const ring2 = new THREE.Mesh(new THREE.TorusGeometry(1.96, 0.006, 12, 128), ring2Mat);
    ring2.rotation.set(Math.PI * 0.56, -0.30, -0.18);
    stageGroup.add(ring2);

    const node1 = new THREE.Mesh(new THREE.SphereGeometry(0.045, 16, 16), new THREE.MeshBasicMaterial({ color: 0x8b5cf6 }));
    node1.position.set(1.72, 0, 0);
    ring1.add(node1);

    const node2 = new THREE.Mesh(new THREE.SphereGeometry(0.04, 16, 16), new THREE.MeshBasicMaterial({ color: 0x06b6d4 }));
    node2.position.set(-1.96, 0, 0);
    ring2.add(node2);

    // 180 Ambient Floating Depth Particles
    const particleCount = 180;
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);
    const palette = [new THREE.Color(0x7c3aed), new THREE.Color(0x06b6d4), new THREE.Color(0x6366f1)];

    for (let i = 0; i < particleCount; i++) {
        const radius = 1.62 + Math.random() * 1.9;
        const theta = Math.random() * Math.PI * 2;
        positions[i * 3] = Math.cos(theta) * radius;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 3.1;
        positions[i * 3 + 2] = Math.sin(theta) * radius;
        const c = palette[i % palette.length];
        colors[i * 3] = c.r;
        colors[i * 3 + 1] = c.g;
        colors[i * 3 + 2] = c.b;
    }

    const particlesGeo = new THREE.BufferGeometry();
    particlesGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    particlesGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    const particlesMat = new THREE.PointsMaterial({
        size: 0.042,
        vertexColors: true,
        transparent: true,
        opacity: 0.62,
        depthWrite: false,
    });
    const particles = new THREE.Points(particlesGeo, particlesMat);
    scene.add(particles);

    // ---------------------------------------------------------
    // Volumetric 360° Photorealistic Garment Stack
    // ---------------------------------------------------------
    const garmentGroup = new THREE.Group();
    scene.add(garmentGroup);

    const garmentConfigs = {
        hoodie: { front: '/images/hero/hoodie.png', back: '/images/hero/hoodie_back.png', depth: 0.28, size: 2.38, y: 0.08, edgeColor: '#1f232c' },
        jersey: { front: '/images/hero/jersey.png', back: '/images/hero/jersey_back.png', depth: 0.19, size: 2.36, y: 0.08, edgeColor: '#131d35' },
        tshirt: { front: '/images/hero/tshirt.png', back: '/images/hero/tshirt_back.png', depth: 0.20, size: 2.38, y: 0.08, edgeColor: '#252f3a' },
        cap:    { front: '/images/hero/cap.png',    back: '/images/hero/cap_back.png',    depth: 0.38, size: 2.24, y: 0.06, edgeColor: '#1b2640' },
        bag:    { front: '/images/hero/bag.png',    back: '/images/hero/bag_back.png',    depth: 0.28, size: 2.28, y: 0.09, edgeColor: '#161e2e' },
    };

    const rawImages = {}; // { hoodie: { front: Image, back: Image } }

    const SIZE_PX = 768;
    const frontCanvas = document.createElement('canvas');
    frontCanvas.width = SIZE_PX;
    frontCanvas.height = SIZE_PX;
    const frontTex = new THREE.CanvasTexture(frontCanvas);
    frontTex.colorSpace = THREE.SRGBColorSpace;
    frontTex.anisotropy = renderer.capabilities.getMaxAnisotropy();

    const backCanvas = document.createElement('canvas');
    backCanvas.width = SIZE_PX;
    backCanvas.height = SIZE_PX;
    const backTex = new THREE.CanvasTexture(backCanvas);
    backTex.colorSpace = THREE.SRGBColorSpace;
    backTex.anisotropy = renderer.capabilities.getMaxAnisotropy();

    // Solid silhouette canvas for volumetric middle core (front-half and back-half)
    const coreFrontCanvas = document.createElement('canvas');
    coreFrontCanvas.width = 512;
    coreFrontCanvas.height = 512;
    const coreFrontTex = new THREE.CanvasTexture(coreFrontCanvas);
    coreFrontTex.colorSpace = THREE.SRGBColorSpace;

    const coreBackCanvas = document.createElement('canvas');
    coreBackCanvas.width = 512;
    coreBackCanvas.height = 512;
    const coreBackTex = new THREE.CanvasTexture(coreBackCanvas);
    coreBackTex.colorSpace = THREE.SRGBColorSpace;

    const planeGeo = new THREE.PlaneGeometry(1, 1);

    const frontMat = new THREE.MeshBasicMaterial({
        map: frontTex,
        transparent: true,
        alphaTest: 0.08,
        side: THREE.FrontSide,
        depthWrite: true,
    });

    const backMat = new THREE.MeshBasicMaterial({
        map: backTex,
        transparent: true,
        alphaTest: 0.08,
        side: THREE.FrontSide,
        depthWrite: true,
    });

    // Build 18 solid volumetric depth slices with subtle rounded bevel profile
    const SLICE_COUNT = 18;
    const coreMeshes = [];
    const sliceMaterials = [];

    for (let i = 0; i < SLICE_COUNT; i++) {
        const u = i / (SLICE_COUNT - 1); // 0 (back) -> 1 (front)
        const isFrontHalf = u >= 0.5;
        // Center slices slightly brighter than deep seam crease; dark fabric shade gives real cloth thickness
        const distFromEdge = Math.min(u, 1 - u) * 2; // 0 at outer faces, 1 at center seam
        const shade = 0.72 + (1 - distFromEdge) * 0.28;
        const mat = new THREE.MeshStandardMaterial({
            map: isFrontHalf ? coreFrontTex : coreBackTex,
            color: new THREE.Color(shade, shade, shade),
            roughness: 0.88,
            metalness: 0.06,
            alphaTest: 0.42,
            side: THREE.DoubleSide,
            depthWrite: true,
        });
        const mesh = new THREE.Mesh(planeGeo, mat);
        // Flip back-half slices 180 deg around Y so the back silhouette matches the back face seamlessly
        if (!isFrontHalf) {
            mesh.rotation.y = Math.PI;
        }
        garmentGroup.add(mesh);
        coreMeshes.push({ mesh, u, isFrontHalf });
        sliceMaterials.push(mat);
    }

    const frontPlane = new THREE.Mesh(planeGeo, frontMat);
    garmentGroup.add(frontPlane);

    const backPlane = new THREE.Mesh(planeGeo, backMat);
    backPlane.rotation.y = Math.PI;
    garmentGroup.add(backPlane);

    let currentGarment = 'hoodie';
    let currentTone = null;

    function layoutGarmentVolume(key) {
        const cfg = garmentConfigs[key] || garmentConfigs.hoodie;
        const halfD = cfg.depth / 2;

        // Outer crisp photographic faces sit slightly past the beveled core
        frontPlane.scale.set(cfg.size, cfg.size, 1);
        frontPlane.position.set(0, cfg.y, halfD + 0.008);

        backPlane.scale.set(cfg.size, cfg.size, 1);
        backPlane.position.set(0, cfg.y, -halfD - 0.008);

        // Volumetric core slices with subtle pillowy bevel (slight shrink at outer edge -> full at seam)
        coreMeshes.forEach(({ mesh, u }) => {
            const z = (u * 2 - 1) * halfD;
            const norm = Math.abs(u * 2 - 1); // 0 center, 1 outer face
            const bevel = 1.0 - Math.pow(norm, 2.2) * 0.03;
            mesh.scale.set(cfg.size * bevel, cfg.size * bevel, 1);
            mesh.position.set(0, cfg.y, z);
        });
    }

    function tintImageToCanvas(img, canvas, sizePx) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, sizePx, sizePx);
        ctx.drawImage(img, 0, 0, sizePx, sizePx);

        if (currentTone && currentTone.c1 && !currentTone.original) {
            ctx.save();
            ctx.globalCompositeOperation = 'source-atop';

            const grad = ctx.createLinearGradient(0, 0, sizePx, sizePx);
            grad.addColorStop(0, currentTone.c1);
            grad.addColorStop(1, currentTone.c2 || currentTone.c1);

            if (currentTone.light) {
                ctx.globalAlpha = 0.68;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, sizePx, sizePx);
                ctx.globalCompositeOperation = 'screen';
                ctx.globalAlpha = 0.42;
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(0, 0, sizePx, sizePx);
            } else {
                ctx.globalCompositeOperation = 'color';
                ctx.globalAlpha = 0.82;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, sizePx, sizePx);

                ctx.globalCompositeOperation = 'multiply';
                ctx.globalAlpha = 0.28;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, sizePx, sizePx);
            }
            ctx.restore();

            // Re-mask strictly to the original garment alpha silhouette
            ctx.save();
            ctx.globalCompositeOperation = 'destination-in';
            ctx.drawImage(img, 0, 0, sizePx, sizePx);
            ctx.restore();
        }
    }

    function paintCoreSilhouette(img, canvas, baseHex) {
        const ctx = canvas.getContext('2d');
        const S = canvas.width;
        ctx.clearRect(0, 0, S, S);
        ctx.drawImage(img, 0, 0, S, S);

        ctx.save();
        ctx.globalCompositeOperation = 'source-atop';
        if (currentTone && currentTone.c1 && !currentTone.original) {
            const grad = ctx.createLinearGradient(0, 0, S, S);
            grad.addColorStop(0, currentTone.c1);
            grad.addColorStop(1, currentTone.c2 || currentTone.c1);
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, S, S);
            if (!currentTone.light) {
                ctx.globalAlpha = 0.28;
                ctx.fillStyle = '#020617';
                ctx.fillRect(0, 0, S, S);
            }
        } else {
            ctx.fillStyle = baseHex;
            ctx.fillRect(0, 0, S, S);
        }
        ctx.restore();

        // Keep exact alpha shape
        ctx.save();
        ctx.globalCompositeOperation = 'destination-in';
        ctx.drawImage(img, 0, 0, S, S);
        ctx.restore();
    }

    function renderGarmentTextures() {
        const entry = rawImages[currentGarment];
        const cfg = garmentConfigs[currentGarment] || garmentConfigs.hoodie;
        if (!entry) return;

        if (entry.front) {
            tintImageToCanvas(entry.front, frontCanvas, SIZE_PX);
            paintCoreSilhouette(entry.front, coreFrontCanvas, cfg.edgeColor);
            frontTex.needsUpdate = true;
            coreFrontTex.needsUpdate = true;
        }
        if (entry.back) {
            tintImageToCanvas(entry.back, backCanvas, SIZE_PX);
            paintCoreSilhouette(entry.back, coreBackCanvas, cfg.edgeColor);
            backTex.needsUpdate = true;
            coreBackTex.needsUpdate = true;
        } else if (entry.front) {
            // Temporary mirror fallback until back image finishes loading
            tintImageToCanvas(entry.front, backCanvas, SIZE_PX);
            paintCoreSilhouette(entry.front, coreBackCanvas, cfg.edgeColor);
            backTex.needsUpdate = true;
            coreBackTex.needsUpdate = true;
        }
    }

    let targetScale = 1;
    function loadGarment(type) {
        const key = garmentConfigs[type] ? type : 'hoodie';
        currentGarment = key;
        layoutGarmentVolume(key);
        garmentGroup.scale.setScalar(0.84);
        targetScale = 1;

        const cfg = garmentConfigs[key];
        if (!rawImages[key]) rawImages[key] = {};

        const loadOne = (side, url) => {
            if (rawImages[key][side]) return;
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                rawImages[key][side] = img;
                if (currentGarment === key) renderGarmentTextures();
            };
            img.src = url;
        };

        if (rawImages[key].front && rawImages[key].back) {
            renderGarmentTextures();
            return;
        }

        loadOne('front', cfg.front);
        loadOne('back', cfg.back);
    }

    // Load hoodie immediately and lazily preload all other front+back pairs
    loadGarment('hoodie');
    Object.keys(garmentConfigs).forEach((k) => {
        if (k === 'hoodie') return;
        rawImages[k] = rawImages[k] || {};
        ['front', 'back'].forEach((side) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                rawImages[k][side] = img;
                if (currentGarment === k) renderGarmentTextures();
            };
            img.src = garmentConfigs[k][side];
        });
    });

    // ---------------------------------------------------------
    // Light / Dark Theme Adaptation
    // ---------------------------------------------------------
    function applyTheme(isDark) {
        hemiLight.intensity = isDark ? 1.15 : 1.45;
        keyLight.intensity = isDark ? 1.05 : 1.3;
        ring1Mat.opacity = isDark ? 0.42 : 0.28;
        ring2Mat.opacity = isDark ? 0.36 : 0.24;
        pedestalHaloMat.opacity = isDark ? 0.62 : 0.44;
        particlesMat.opacity = isDark ? 0.72 : 0.56;
    }
    applyTheme(document.documentElement.classList.contains('dark'));
    const onThemeChange = (e) => applyTheme(Boolean(e?.detail?.isDark));
    window.addEventListener('theme-changed', onThemeChange);

    // ---------------------------------------------------------
    // FULL UNRESTRICTED 360° Drag Orbit, Scroll Zoom & Auto-Spin
    // ---------------------------------------------------------
    let targetRotY = 0;
    let targetRotX = 0;
    let targetCamZ = baseCameraZ;
    let isDragging = false;
    let autoRotate = true;
    let prevX = 0;
    let prevY = 0;
    let lastBroadcastSide = '';

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));

    function nearestAngle(current, goalMod) {
        const twoPi = Math.PI * 2;
        const currMod = ((current % twoPi) + twoPi) % twoPi;
        let diff = goalMod - currMod;
        if (diff > Math.PI) diff -= twoPi;
        if (diff < -Math.PI) diff += twoPi;
        return current + diff;
    }

    function broadcastAngle(rotY) {
        const deg = Math.round((((rotY * 180) / Math.PI) % 360 + 360) % 360);
        let side = 'front';
        if (deg >= 55 && deg <= 125) side = 'side';
        else if (deg >= 235 && deg <= 305) side = 'side';
        else if (deg > 125 && deg < 235) side = 'back';

        const token = `${side}:${Math.floor(deg / 5) * 5}`;
        if (token !== lastBroadcastSide) {
            lastBroadcastSide = token;
            window.dispatchEvent(new CustomEvent('hero-view-changed', { detail: { side, deg } }));
        }
    }

    const onMouseDown = (e) => {
        isDragging = true;
        prevX = e.clientX;
        prevY = e.clientY;
    };
    const onMouseUp = () => { isDragging = false; };
    const onMouseMove = (e) => {
        if (!isDragging) return;
        targetRotY += (e.clientX - prevX) * 0.011;
        targetRotX = clamp(targetRotX + (e.clientY - prevY) * 0.005, -0.34, 0.34);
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
            targetRotY += (e.touches[0].clientX - prevX) * 0.011;
            targetRotX = clamp(targetRotX + (e.touches[0].clientY - prevY) * 0.005, -0.34, 0.34);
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
            ring1Mat.color.set(acc);
            pedestalHaloMat.color.set(acc);
        }
        renderGarmentTextures();
    };

    window.setHeroGarmentType = (type) => {
        loadGarment(type);
    };

    window.setHeroView = (view, instant = false) => {
        autoRotate = false;
        let goal = 0;
        if (view === 'side' || view === 'right') goal = Math.PI * 0.44;
        else if (view === 'left') goal = Math.PI * 1.56;
        else if (view === 'back') goal = Math.PI;
        else if (view === 'three-quarter') goal = Math.PI * 0.22;
        else goal = 0;

        targetRotY = nearestAngle(targetRotY, goal);
        targetRotX = 0;
        if (instant) {
            garmentGroup.rotation.y = targetRotY;
            garmentGroup.rotation.x = 0;
            broadcastAngle(targetRotY);
        }
    };

    window.resetHero3DView = () => {
        targetRotY = nearestAngle(targetRotY, 0);
        targetRotX = 0;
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
            targetRotY += 0.0052; // smooth continuous full 360° orbit (~20s per turn)
        }

        garmentGroup.position.y = Math.sin(t * 1.35) * 0.06;
        const s = garmentGroup.scale.x + (targetScale - garmentGroup.scale.x) * 0.12;
        garmentGroup.scale.setScalar(s);

        garmentGroup.rotation.y += (targetRotY - garmentGroup.rotation.y) * 0.095;
        garmentGroup.rotation.x += (targetRotX - garmentGroup.rotation.x) * 0.095;

        camera.position.z += (targetCamZ - camera.position.z) * 0.085;

        ring1.rotation.z = t * 0.28;
        ring2.rotation.z = -t * 0.22;
        particles.rotation.y = t * 0.06;
        particles.position.y = Math.sin(t * 0.65) * 0.07;

        broadcastAngle(garmentGroup.rotation.y);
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
