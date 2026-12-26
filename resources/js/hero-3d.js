import * as THREE from 'three';

/**
 * Photorealistic Hybrid Three.js Hero Showcase for CampusDrop.
 * Displays real high-resolution transparent studio garment photography floating inside
 * a live WebGL 3D stage with glowing orbital rings, 180 depth particles, frosted pedestal,
 * dynamic cursor parallax, drag-to-tilt, scroll zoom, and real-time fabric tone tinting.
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
    const baseCameraZ = 4.6;
    camera.position.set(0, 0.05, baseCameraZ);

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
    // Ambient WebGL Stage (Pedestal, Orbit Rings & Particles)
    // ---------------------------------------------------------
    const stageGroup = new THREE.Group();
    scene.add(stageGroup);

    // Soft Glowing Pedestal Ring beneath garment
    const pedestalGeo = new THREE.CircleGeometry(1.48, 72);
    const pedestalCanvas = document.createElement('canvas');
    pedestalCanvas.width = 256;
    pedestalCanvas.height = 256;
    const pCtx = pedestalCanvas.getContext('2d');
    const pGrad = pCtx.createRadialGradient(128, 128, 10, 128, 128, 126);
    pGrad.addColorStop(0, 'rgba(15, 23, 42, 0.36)');
    pGrad.addColorStop(0.55, 'rgba(124, 58, 237, 0.14)');
    pGrad.addColorStop(1, 'rgba(124, 58, 237, 0)');
    pCtx.fillStyle = pGrad;
    pCtx.fillRect(0, 0, 256, 256);

    const pedestalTex = new THREE.CanvasTexture(pedestalCanvas);
    const pedestalMesh = new THREE.Mesh(
        pedestalGeo,
        new THREE.MeshBasicMaterial({ map: pedestalTex, transparent: true, depthWrite: false })
    );
    pedestalMesh.rotation.x = -Math.PI / 2;
    pedestalMesh.position.y = -1.28;
    stageGroup.add(pedestalMesh);

    const pedestalHaloGeo = new THREE.TorusGeometry(1.36, 0.011, 16, 96);
    const pedestalHaloMat = new THREE.MeshBasicMaterial({
        color: 0x7c3aed,
        transparent: true,
        opacity: 0.48,
    });
    const pedestalHalo = new THREE.Mesh(pedestalHaloGeo, pedestalHaloMat);
    pedestalHalo.rotation.x = Math.PI / 2;
    pedestalHalo.position.y = -1.27;
    stageGroup.add(pedestalHalo);

    // Subtle Tilted Orbit Rings weaving around the floating garment
    const ring1Mat = new THREE.MeshBasicMaterial({
        color: 0x7c3aed,
        transparent: true,
        opacity: 0.30,
    });
    const ring1 = new THREE.Mesh(new THREE.TorusGeometry(1.68, 0.008, 12, 128), ring1Mat);
    ring1.rotation.set(Math.PI * 0.43, 0.24, 0.15);
    stageGroup.add(ring1);

    const ring2Mat = new THREE.MeshBasicMaterial({
        color: 0x06b6d4,
        transparent: true,
        opacity: 0.26,
    });
    const ring2 = new THREE.Mesh(new THREE.TorusGeometry(1.92, 0.006, 12, 128), ring2Mat);
    ring2.rotation.set(Math.PI * 0.56, -0.30, -0.18);
    stageGroup.add(ring2);

    const node1 = new THREE.Mesh(new THREE.SphereGeometry(0.045, 16, 16), new THREE.MeshBasicMaterial({ color: 0x8b5cf6 }));
    node1.position.set(1.68, 0, 0);
    ring1.add(node1);

    const node2 = new THREE.Mesh(new THREE.SphereGeometry(0.04, 16, 16), new THREE.MeshBasicMaterial({ color: 0x06b6d4 }));
    node2.position.set(-1.92, 0, 0);
    ring2.add(node2);

    // 180 Ambient Floating Depth Particles
    const particleCount = 180;
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);
    const palette = [new THREE.Color(0x7c3aed), new THREE.Color(0x06b6d4), new THREE.Color(0x6366f1)];

    for (let i = 0; i < particleCount; i++) {
        const radius = 1.55 + Math.random() * 1.9;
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
    // Photorealistic Garment 3D Plane + Real-Time Fabric Tinting
    // ---------------------------------------------------------
    const garmentGroup = new THREE.Group();
    scene.add(garmentGroup);

    const imagePaths = {
        hoodie: '/images/hero/hoodie.png',
        jersey: '/images/hero/jersey.png',
        tshirt: '/images/hero/tshirt.png',
        cap: '/images/hero/cap.png',
        bag: '/images/hero/bag.png',
    };

    const rawImages = {};
    const tintedCanvas = document.createElement('canvas');
    tintedCanvas.width = 768;
    tintedCanvas.height = 768;
    const productTex = new THREE.CanvasTexture(tintedCanvas);
    productTex.colorSpace = THREE.SRGBColorSpace;
    productTex.anisotropy = renderer.capabilities.getMaxAnisotropy();

    const productMat = new THREE.MeshBasicMaterial({
        map: productTex,
        transparent: true,
        side: THREE.FrontSide,
        depthWrite: false,
    });

    // Subtle soft shadow duplicate slightly behind for authentic 3D parallax thickness
    const shadowMat = new THREE.MeshBasicMaterial({
        map: productTex,
        color: 0x0f172a,
        transparent: true,
        opacity: 0.14,
        depthWrite: false,
    });

    const planeGeo = new THREE.PlaneGeometry(2.55, 2.55);
    const shadowPlane = new THREE.Mesh(planeGeo, shadowMat);
    shadowPlane.position.set(0.06, -0.05, -0.14);
    garmentGroup.add(shadowPlane);

    const productPlane = new THREE.Mesh(planeGeo, productMat);
    productPlane.position.set(0, 0.02, 0.04);
    garmentGroup.add(productPlane);

    let currentGarment = 'hoodie';
    let currentTone = null; // null = original studio render

    function renderTintedProduct() {
        const img = rawImages[currentGarment];
        if (!img) return;

        const ctx = tintedCanvas.getContext('2d');
        ctx.clearRect(0, 0, 768, 768);
        ctx.drawImage(img, 0, 0, 768, 768);

        if (currentTone && currentTone.c1 && !currentTone.original) {
            // Preserve exact photorealistic fabric folds/stitching while tinting color smoothly
            ctx.save();
            ctx.globalCompositeOperation = 'source-atop';

            const grad = ctx.createLinearGradient(0, 0, 768, 768);
            grad.addColorStop(0, currentTone.c1);
            grad.addColorStop(1, currentTone.c2 || currentTone.c1);

            if (currentTone.light) {
                // Bright pearl tone lift
                ctx.globalAlpha = 0.68;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, 768, 768);
                ctx.globalCompositeOperation = 'screen';
                ctx.globalAlpha = 0.42;
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(0, 0, 768, 768);
            } else {
                ctx.globalCompositeOperation = 'color';
                ctx.globalAlpha = 0.82;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, 768, 768);

                ctx.globalCompositeOperation = 'multiply';
                ctx.globalAlpha = 0.28;
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, 768, 768);
            }
            ctx.restore();

            // Re-mask strictly to the original garment alpha silhouette
            ctx.save();
            ctx.globalCompositeOperation = 'destination-in';
            ctx.drawImage(img, 0, 0, 768, 768);
            ctx.restore();
        }

        productTex.needsUpdate = true;
    }

    let targetScale = 1;
    function loadGarment(type) {
        const key = imagePaths[type] ? type : 'hoodie';
        currentGarment = key;
        garmentGroup.scale.setScalar(0.84);
        targetScale = 1;

        if (rawImages[key]) {
            renderTintedProduct();
            return;
        }
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            rawImages[key] = img;
            if (currentGarment === key) renderTintedProduct();
        };
        img.src = imagePaths[key];
    }

    // Preload hoodie immediately and lazily warm other renders
    loadGarment('hoodie');
    Object.keys(imagePaths).forEach((k) => {
        if (k === 'hoodie') return;
        const pre = new Image();
        pre.crossOrigin = 'anonymous';
        pre.onload = () => { rawImages[k] = pre; };
        pre.src = imagePaths[k];
    });

    // ---------------------------------------------------------
    // Light / Dark Theme Adaptation
    // ---------------------------------------------------------
    function applyTheme(isDark) {
        shadowMat.opacity = isDark ? 0.34 : 0.14;
        ring1Mat.opacity = isDark ? 0.42 : 0.28;
        ring2Mat.opacity = isDark ? 0.36 : 0.24;
        pedestalHaloMat.opacity = isDark ? 0.62 : 0.44;
        particlesMat.opacity = isDark ? 0.72 : 0.56;
    }
    applyTheme(document.documentElement.classList.contains('dark'));
    const onThemeChange = (e) => applyTheme(Boolean(e?.detail?.isDark));
    window.addEventListener('theme-changed', onThemeChange);

    // ---------------------------------------------------------
    // Smooth Damped 3D Tilt / Orbit, Wheel Zoom & Idle Float
    // ---------------------------------------------------------
    let targetRotY = 0;
    let targetRotX = 0;
    let targetCamZ = baseCameraZ;
    let isDragging = false;
    let autoFloat = true;
    let prevX = 0;
    let prevY = 0;

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));

    const onMouseDown = (e) => {
        isDragging = true;
        prevX = e.clientX;
        prevY = e.clientY;
    };
    const onMouseUp = () => { isDragging = false; };
    const onMouseMove = (e) => {
        if (isDragging) {
            targetRotY = clamp(targetRotY + (e.clientX - prevX) * 0.008, -0.52, 0.52);
            targetRotX = clamp(targetRotX + (e.clientY - prevY) * 0.005, -0.26, 0.26);
            prevX = e.clientX;
            prevY = e.clientY;
        } else {
            const rect = container.getBoundingClientRect();
            if (e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom) {
                const relX = (e.clientX - rect.left) / rect.width - 0.5;
                const relY = (e.clientY - rect.top) / rect.height - 0.5;
                targetRotY = clamp(relX * 0.46, -0.45, 0.45);
                targetRotX = clamp(relY * 0.28, -0.24, 0.24);
            }
        }
    };
    const onWheel = (e) => {
        e.preventDefault();
        targetCamZ = clamp(targetCamZ + e.deltaY * 0.002, 3.6, 5.9);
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
            targetRotY = clamp(targetRotY + (e.touches[0].clientX - prevX) * 0.008, -0.52, 0.52);
            targetRotX = clamp(targetRotX + (e.touches[0].clientY - prevY) * 0.005, -0.26, 0.26);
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
        renderTintedProduct();
    };

    window.setHeroGarmentType = (type) => {
        loadGarment(type);
    };

    window.resetHero3DView = () => {
        targetRotY = 0;
        targetRotX = 0;
        targetCamZ = baseCameraZ;
        autoFloat = true;
    };

    window.toggleHeroAutoRotate = () => {
        autoFloat = !autoFloat;
        return autoFloat;
    };

    // ---------------------------------------------------------
    // Render Loop & ResizeObserver
    // ---------------------------------------------------------
    let rafId = null;
    const clock = new THREE.Clock();

    function animate() {
        rafId = requestAnimationFrame(animate);
        const t = clock.getElapsedTime();

        const swayY = autoFloat && !isDragging ? Math.sin(t * 0.9) * 0.14 : 0;
        garmentGroup.position.y = Math.sin(t * 1.4) * 0.065;
        const s = garmentGroup.scale.x + (targetScale - garmentGroup.scale.x) * 0.12;
        garmentGroup.scale.setScalar(s);

        garmentGroup.rotation.y += ((targetRotY + swayY) - garmentGroup.rotation.y) * 0.08;
        garmentGroup.rotation.x += (targetRotX - garmentGroup.rotation.x) * 0.08;

        camera.position.z += (targetCamZ - camera.position.z) * 0.08;

        // Ambient 3D orbit rings & constellation drift
        ring1.rotation.z = t * 0.28;
        ring2.rotation.z = -t * 0.22;
        particles.rotation.y = t * 0.06;
        particles.position.y = Math.sin(t * 0.65) * 0.07;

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
