import * as THREE from 'three';

/**
 * High-Craft Interactive Three.js Hero Showcase for CampusDrop.
 * Features sculpted 5-garment switcher (Hoodie, Jersey, T-Shirt, Cap, Tote Bag),
 * procedural fabric weave bump + gradient textures, twin holographic orbit rings,
 * ambient floating particle field, frosted studio pedestal, and Light/Dark theme lighting.
 */
export function initHero3D(containerId = 'hero-3d-canvas') {
    const container = document.getElementById(containerId);
    if (!container) return;

    // Dispose any prior instance mounted in the same container
    if (container.__cdHeroCleanup) {
        container.__cdHeroCleanup();
    }

    const width = Math.max(container.clientWidth, 260);
    const height = Math.max(container.clientHeight, 260);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(38, width / height, 0.1, 100);
    const baseCameraZ = 5.1;
    camera.position.set(0, 0.18, baseCameraZ);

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
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    // ---------------------------------------------------------
    // Theme-Aware Studio Lighting Rig
    // ---------------------------------------------------------
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.85);
    scene.add(ambientLight);

    const hemiLight = new THREE.HemisphereLight(0xf1f5f9, 0x1e293b, 0.85);
    scene.add(hemiLight);

    const keyLight = new THREE.DirectionalLight(0xffffff, 1.9);
    keyLight.position.set(4.5, 6.5, 5.5);
    scene.add(keyLight);

    const violetRim = new THREE.PointLight(0x7c3aed, 4.5, 16);
    violetRim.position.set(-4, 1.6, 2.5);
    scene.add(violetRim);

    const cyanRim = new THREE.PointLight(0x06b6d4, 4.2, 16);
    cyanRim.position.set(4, -0.4, 2.2);
    scene.add(cyanRim);

    const backRim = new THREE.PointLight(0xa855f7, 3.0, 14);
    backRim.position.set(0, 2.8, -4.2);
    scene.add(backRim);

    // ---------------------------------------------------------
    // Procedural Fabric Bump + Dynamic Gradient Body Textures
    // ---------------------------------------------------------
    const bumpCanvas = document.createElement('canvas');
    bumpCanvas.width = 256;
    bumpCanvas.height = 256;
    const bctx = bumpCanvas.getContext('2d');
    bctx.fillStyle = '#808080';
    bctx.fillRect(0, 0, 256, 256);
    for (let y = 0; y < 256; y += 3) {
        for (let x = 0; x < 256; x += 3) {
            const v = ((x + y) % 6 === 0) ? 148 : 108;
            bctx.fillStyle = `rgb(${v},${v},${v})`;
            bctx.fillRect(x, y, 2, 2);
        }
    }
    const fabricBumpTex = new THREE.CanvasTexture(bumpCanvas);
    fabricBumpTex.wrapS = THREE.RepeatWrapping;
    fabricBumpTex.wrapT = THREE.RepeatWrapping;
    fabricBumpTex.repeat.set(5, 5);

    const bodyTexCanvas = document.createElement('canvas');
    bodyTexCanvas.width = 512;
    bodyTexCanvas.height = 512;
    const bodyTex = new THREE.CanvasTexture(bodyTexCanvas);
    bodyTex.colorSpace = THREE.SRGBColorSpace;

    let currentPrimary = '#0F172A';
    let currentSecondary = '#312E81';
    let currentAccent = '#06B6D4';
    let currentGarment = 'hoodie';

    function paintBodyTexture(c1, c2, accent) {
        const ctx = bodyTexCanvas.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 512, 512);
        grad.addColorStop(0, c1);
        grad.addColorStop(1, c2 || c1);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 512, 512);

        // Subtle geometric diagonal athletic sheen
        ctx.save();
        ctx.globalAlpha = 0.09;
        ctx.strokeStyle = accent || '#06B6D4';
        ctx.lineWidth = 4;
        for (let i = -256; i < 768; i += 44) {
            ctx.beginPath();
            ctx.moveTo(i, 0);
            ctx.lineTo(i + 260, 512);
            ctx.stroke();
        }
        ctx.restore();
        bodyTex.needsUpdate = true;
    }

    paintBodyTexture(currentPrimary, currentSecondary, currentAccent);

    const garmentMaterial = new THREE.MeshPhysicalMaterial({
        map: bodyTex,
        bumpMap: fabricBumpTex,
        bumpScale: 0.015,
        roughness: 0.72,
        metalness: 0.08,
        sheen: 0.55,
        sheenRoughness: 0.65,
        sheenColor: new THREE.Color(0xc4b5fd),
    });

    const trimMaterial = new THREE.MeshStandardMaterial({
        color: 0x06b6d4,
        roughness: 0.45,
        metalness: 0.25,
    });

    const darkTrimMaterial = new THREE.MeshStandardMaterial({
        color: 0x0b132b,
        roughness: 0.65,
        metalness: 0.15,
    });

    const cordMaterial = new THREE.MeshStandardMaterial({
        color: 0xf8fafc,
        roughness: 0.6,
        metalness: 0.05,
    });

    // Crisp CampusDrop Emblem Decal
    const decalCanvas = document.createElement('canvas');
    decalCanvas.width = 512;
    decalCanvas.height = 512;
    drawHeroDecal(decalCanvas.getContext('2d'));
    const decalTex = new THREE.CanvasTexture(decalCanvas);
    decalTex.colorSpace = THREE.SRGBColorSpace;
    const decalMat = new THREE.MeshBasicMaterial({
        map: decalTex,
        transparent: true,
        opacity: 0.96,
        depthWrite: false,
    });

    // ---------------------------------------------------------
    // Ambient Stage: Pedestal + Orbit Rings + Particle Nebula
    // ---------------------------------------------------------
    const stageGroup = new THREE.Group();
    scene.add(stageGroup);

    // Floating Frosted Pedestal Disc
    const pedestalGeo = new THREE.CylinderGeometry(1.55, 1.72, 0.09, 64);
    const pedestalMat = new THREE.MeshPhysicalMaterial({
        color: 0x7c3aed,
        transparent: true,
        opacity: 0.14,
        roughness: 0.2,
        metalness: 0.5,
    });
    const pedestalMesh = new THREE.Mesh(pedestalGeo, pedestalMat);
    pedestalMesh.position.y = -1.48;
    stageGroup.add(pedestalMesh);

    const pedestalEdgeGeo = new THREE.TorusGeometry(1.55, 0.014, 16, 96);
    const pedestalEdgeMat = new THREE.MeshBasicMaterial({
        color: 0x7c3aed,
        transparent: true,
        opacity: 0.55,
    });
    const pedestalEdge = new THREE.Mesh(pedestalEdgeGeo, pedestalEdgeMat);
    pedestalEdge.rotation.x = Math.PI / 2;
    pedestalEdge.position.y = -1.43;
    stageGroup.add(pedestalEdge);

    // Twin Tilted Holographic Orbit Rings
    const ring1Geo = new THREE.TorusGeometry(1.88, 0.012, 16, 120);
    const ring1Mat = new THREE.MeshBasicMaterial({
        color: 0x7c3aed,
        transparent: true,
        opacity: 0.42,
    });
    const ring1 = new THREE.Mesh(ring1Geo, ring1Mat);
    ring1.rotation.set(Math.PI * 0.44, 0.2, 0.22);
    stageGroup.add(ring1);

    const ring2Geo = new THREE.TorusGeometry(2.12, 0.008, 12, 120);
    const ring2Mat = new THREE.MeshBasicMaterial({
        color: 0x06b6d4,
        transparent: true,
        opacity: 0.35,
    });
    const ring2 = new THREE.Mesh(ring2Geo, ring2Mat);
    ring2.rotation.set(Math.PI * 0.56, -0.35, -0.18);
    stageGroup.add(ring2);

    // Orbiting Glowing Node Satellites
    const nodeGeo = new THREE.SphereGeometry(0.055, 16, 16);
    const node1 = new THREE.Mesh(nodeGeo, new THREE.MeshBasicMaterial({ color: 0xa855f7 }));
    const node2 = new THREE.Mesh(nodeGeo, new THREE.MeshBasicMaterial({ color: 0x22d3ee }));
    ring1.add(node1);
    ring2.add(node2);
    node1.position.set(1.88, 0, 0);
    node2.position.set(-2.12, 0, 0);

    // Ambient Particle Field
    const particleCount = 160;
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);
    const pViolet = new THREE.Color(0x7c3aed);
    const pCyan = new THREE.Color(0x06b6d4);
    const pIndigo = new THREE.Color(0x6366f1);
    const palette = [pViolet, pCyan, pIndigo];

    for (let i = 0; i < particleCount; i++) {
        const radius = 1.9 + Math.random() * 1.9;
        const theta = Math.random() * Math.PI * 2;
        const y = (Math.random() - 0.5) * 3.6;
        positions[i * 3] = Math.cos(theta) * radius;
        positions[i * 3 + 1] = y;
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
        size: 0.045,
        vertexColors: true,
        transparent: true,
        opacity: 0.65,
        depthWrite: false,
    });
    const particles = new THREE.Points(particlesGeo, particlesMat);
    scene.add(particles);

    // ---------------------------------------------------------
    // Sculpted 5-Garment Builders
    // ---------------------------------------------------------
    const garmentGroup = new THREE.Group();
    scene.add(garmentGroup);

    function clearGroup(group) {
        while (group.children.length > 0) {
            const child = group.children[0];
            group.remove(child);
            if (child.geometry) child.geometry.dispose();
        }
    }

    function createRoundedTorso(topW, botW, height, depthScale) {
        const shape = new THREE.Shape();
        const hwTop = topW / 2;
        const hwBot = botW / 2;
        const hh = height / 2;

        shape.moveTo(-hwBot + 0.08, -hh);
        shape.quadraticCurveTo(0, -hh - 0.04, hwBot - 0.08, -hh);
        shape.quadraticCurveTo(hwBot + 0.03, 0, hwTop, hh - 0.14);
        shape.quadraticCurveTo(hwTop - 0.08, hh + 0.04, hwTop * 0.44, hh);
        shape.quadraticCurveTo(0, hh - 0.16, -hwTop * 0.44, hh);
        shape.quadraticCurveTo(-hwTop + 0.08, hh + 0.04, -hwTop, hh - 0.14);
        shape.quadraticCurveTo(-hwBot - 0.03, 0, -hwBot + 0.08, -hh);

        const geo = new THREE.ExtrudeGeometry(shape, {
            depth: 0.48 * depthScale,
            bevelEnabled: true,
            bevelSegments: 8,
            steps: 2,
            bevelSize: 0.14 * depthScale,
            bevelThickness: 0.14 * depthScale,
        });
        geo.center();
        return geo;
    }

    function buildHoodie() {
        const g = new THREE.Group();
        const torso = new THREE.Mesh(createRoundedTorso(1.52, 1.36, 1.72, 1.05), garmentMaterial);
        torso.position.y = -0.14;
        g.add(torso);

        // Ribbed Waistband
        const hemGeo = new THREE.CylinderGeometry(0.68, 0.66, 0.18, 40);
        hemGeo.scale(1.06, 1, 0.56);
        const hem = new THREE.Mesh(hemGeo, darkTrimMaterial);
        hem.position.y = -0.96;
        g.add(hem);

        // Sculpted Double-Layer Hood
        const hoodGeo = new THREE.SphereGeometry(0.50, 32, 24, 0, Math.PI * 2, 0, Math.PI * 0.68);
        hoodGeo.scale(1.05, 0.92, 0.95);
        const hood = new THREE.Mesh(hoodGeo, garmentMaterial);
        hood.position.set(0, 0.86, -0.18);
        hood.rotation.x = 0.28;
        g.add(hood);

        // Collar Ring
        const collarGeo = new THREE.TorusGeometry(0.32, 0.065, 16, 40);
        const collar = new THREE.Mesh(collarGeo, darkTrimMaterial);
        collar.rotation.x = Math.PI * 0.46;
        collar.position.set(0, 0.72, 0.06);
        g.add(collar);

        // Drawstrings
        [-0.08, 0.08].forEach((ox) => {
            const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.014, 0.014, 0.42, 8), cordMaterial);
            cord.position.set(ox, 0.48, 0.39);
            cord.rotation.x = 0.08;
            g.add(cord);
            const tip = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.018, 0.05, 8), trimMaterial);
            tip.position.set(ox, 0.27, 0.41);
            g.add(tip);
        });

        // Contoured Long Sleeves + Ribbed Cuffs
        [-1, 1].forEach((dir) => {
            const sGeo = new THREE.CylinderGeometry(0.22, 0.16, 1.38, 24);
            const sleeve = new THREE.Mesh(sGeo, garmentMaterial);
            sleeve.position.set(dir * 0.98, 0.04, -0.02);
            sleeve.rotation.z = dir * -0.34;
            sleeve.rotation.x = 0.08;
            g.add(sleeve);

            const cuff = new THREE.Mesh(new THREE.CylinderGeometry(0.162, 0.145, 0.16, 20), trimMaterial);
            cuff.position.set(dir * 1.21, -0.60, 0.04);
            cuff.rotation.z = dir * -0.34;
            g.add(cuff);
        });

        // Kangaroo Pouch
        const pouchShape = new THREE.Shape();
        pouchShape.moveTo(-0.40, -0.22);
        pouchShape.lineTo(0.40, -0.22);
        pouchShape.lineTo(0.48, 0.02);
        pouchShape.lineTo(0.32, 0.22);
        pouchShape.lineTo(-0.32, 0.22);
        pouchShape.lineTo(-0.48, 0.02);
        pouchShape.closePath();
        const pouchGeo = new THREE.ExtrudeGeometry(pouchShape, {
            depth: 0.08,
            bevelEnabled: true,
            bevelSize: 0.03,
            bevelThickness: 0.03,
            bevelSegments: 4,
        });
        pouchGeo.center();
        const pouch = new THREE.Mesh(pouchGeo, garmentMaterial);
        pouch.position.set(0, -0.50, 0.42);
        g.add(pouch);

        // Chest Emblem Decal
        const decal = new THREE.Mesh(new THREE.PlaneGeometry(0.72, 0.72), decalMat);
        decal.position.set(0, 0.14, 0.41);
        g.add(decal);

        return g;
    }

    function buildJersey() {
        const g = new THREE.Group();
        const torso = new THREE.Mesh(createRoundedTorso(1.48, 1.32, 1.72, 0.85), garmentMaterial);
        torso.position.y = -0.10;
        g.add(torso);

        // V-Neck Athletic Collar Trim
        const vNeck = new THREE.Mesh(new THREE.TorusGeometry(0.28, 0.045, 14, 32), trimMaterial);
        vNeck.rotation.x = Math.PI * 0.45;
        vNeck.position.set(0, 0.73, 0.05);
        g.add(vNeck);

        // Short Raglan Sleeves + Contrast Cuffs
        [-1, 1].forEach((dir) => {
            const sleeve = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.19, 0.72, 24), garmentMaterial);
            sleeve.position.set(dir * 0.88, 0.36, 0);
            sleeve.rotation.z = dir * -0.58;
            g.add(sleeve);

            const cuff = new THREE.Mesh(new THREE.CylinderGeometry(0.194, 0.192, 0.09, 24), trimMaterial);
            cuff.position.set(dir * 1.08, 0.07, 0);
            cuff.rotation.z = dir * -0.58;
            g.add(cuff);
        });

        // Side Racing Accent Panels
        [-1, 1].forEach((dir) => {
            const stripe = new THREE.Mesh(new THREE.BoxGeometry(0.06, 1.48, 0.50), trimMaterial);
            stripe.position.set(dir * 0.72, -0.12, 0);
            g.add(stripe);
        });

        const decal = new THREE.Mesh(new THREE.PlaneGeometry(0.76, 0.76), decalMat);
        decal.position.set(0, 0.08, 0.36);
        g.add(decal);

        return g;
    }

    function buildTshirt() {
        const g = new THREE.Group();
        const torso = new THREE.Mesh(createRoundedTorso(1.56, 1.46, 1.72, 0.88), garmentMaterial);
        torso.position.y = -0.10;
        g.add(torso);

        // Crew Neck Ring
        const neck = new THREE.Mesh(new THREE.TorusGeometry(0.27, 0.048, 16, 40), darkTrimMaterial);
        neck.rotation.x = Math.PI * 0.48;
        neck.position.set(0, 0.74, 0.02);
        g.add(neck);

        // Boxy Short Sleeves
        [-1, 1].forEach((dir) => {
            const sleeve = new THREE.Mesh(new THREE.CylinderGeometry(0.23, 0.21, 0.78, 24), garmentMaterial);
            sleeve.position.set(dir * 0.94, 0.34, 0);
            sleeve.rotation.z = dir * -0.52;
            g.add(sleeve);
        });

        const decal = new THREE.Mesh(new THREE.PlaneGeometry(0.80, 0.80), decalMat);
        decal.position.set(0, 0.10, 0.36);
        g.add(decal);

        return g;
    }

    function buildCap() {
        const g = new THREE.Group();
        // 6-Panel Crown Dome
        const crownGeo = new THREE.SphereGeometry(0.86, 40, 28, 0, Math.PI * 2, 0, Math.PI * 0.56);
        crownGeo.scale(1.02, 0.92, 1.08);
        const crown = new THREE.Mesh(crownGeo, garmentMaterial);
        crown.position.y = -0.18;
        g.add(crown);

        // Top Crown Button
        const button = new THREE.Mesh(new THREE.SphereGeometry(0.085, 20, 16), trimMaterial);
        button.scale.set(1, 0.55, 1);
        button.position.set(0, 0.61, 0);
        g.add(button);

        // Curved Brim / Visor
        const brimShape = new THREE.Shape();
        brimShape.moveTo(-0.78, 0);
        brimShape.quadraticCurveTo(0, 0.16, 0.78, 0);
        brimShape.quadraticCurveTo(0.82, 0.86, 0, 1.02);
        brimShape.quadraticCurveTo(-0.82, 0.86, -0.78, 0);
        const brimGeo = new THREE.ExtrudeGeometry(brimShape, {
            depth: 0.055,
            bevelEnabled: true,
            bevelSize: 0.02,
            bevelThickness: 0.02,
            bevelSegments: 3,
        });
        brimGeo.rotateX(Math.PI / 2);
        const brim = new THREE.Mesh(brimGeo, darkTrimMaterial);
        brim.position.set(0, -0.18, 0.42);
        g.add(brim);

        // Sweatband Accent Ring
        const band = new THREE.Mesh(new THREE.TorusGeometry(0.85, 0.032, 12, 48), trimMaterial);
        band.rotation.x = Math.PI / 2;
        band.scale.set(1.02, 1.08, 1);
        band.position.y = -0.18;
        g.add(band);

        const decal = new THREE.Mesh(new THREE.PlaneGeometry(0.62, 0.62), decalMat);
        decal.position.set(0, 0.18, 0.88);
        decal.rotation.x = -0.26;
        g.add(decal);

        g.scale.setScalar(1.08);
        return g;
    }

    function buildBag() {
        const g = new THREE.Group();
        const bodyGeo = new THREE.BoxGeometry(1.52, 1.72, 0.36, 4, 4, 2);
        const body = new THREE.Mesh(bodyGeo, garmentMaterial);
        body.position.y = -0.32;
        g.add(body);

        // Reinforced Top Hem Band
        const hem = new THREE.Mesh(new THREE.BoxGeometry(1.56, 0.16, 0.40), darkTrimMaterial);
        hem.position.set(0, 0.50, 0);
        g.add(hem);

        // Dual Webbing Handles (Front & Back)
        [-0.14, 0.14].forEach((zOff) => {
            const handleGeo = new THREE.TorusGeometry(0.42, 0.048, 12, 40, Math.PI);
            const handle = new THREE.Mesh(handleGeo, trimMaterial);
            handle.position.set(0, 0.54, zOff);
            handle.scale.set(1.05, 1.48, 0.72);
            g.add(handle);
        });

        const decal = new THREE.Mesh(new THREE.PlaneGeometry(0.95, 0.95), decalMat);
        decal.position.set(0, -0.30, 0.21);
        g.add(decal);

        return g;
    }

    const builders = {
        hoodie: buildHoodie,
        jersey: buildJersey,
        tshirt: buildTshirt,
        cap: buildCap,
        bag: buildBag,
    };

    let targetScale = 1;
    function setGarmentType(type) {
        const key = builders[type] ? type : 'hoodie';
        currentGarment = key;
        clearGroup(garmentGroup);
        garmentGroup.add(builders[key]());
        // Spring pop-in scale
        garmentGroup.scale.setScalar(0.76);
        targetScale = 1;
    }

    setGarmentType('hoodie');

    // ---------------------------------------------------------
    // Theme Adaptation (Light vs Dark)
    // ---------------------------------------------------------
    function applyThemeLighting(isDark) {
        if (isDark) {
            ambientLight.intensity = 0.78;
            hemiLight.intensity = 0.65;
            keyLight.intensity = 1.95;
            violetRim.intensity = 5.0;
            cyanRim.intensity = 4.6;
            pedestalMat.opacity = 0.18;
            pedestalEdgeMat.opacity = 0.65;
            ring1Mat.opacity = 0.48;
            ring2Mat.opacity = 0.38;
            particlesMat.opacity = 0.72;
        } else {
            ambientLight.intensity = 1.15;
            hemiLight.intensity = 1.05;
            keyLight.intensity = 1.85;
            violetRim.intensity = 3.2;
            cyanRim.intensity = 3.0;
            pedestalMat.opacity = 0.11;
            pedestalEdgeMat.opacity = 0.45;
            ring1Mat.opacity = 0.36;
            ring2Mat.opacity = 0.32;
            particlesMat.opacity = 0.58;
        }
    }

    applyThemeLighting(document.documentElement.classList.contains('dark'));
    const onThemeChange = (e) => applyThemeLighting(Boolean(e?.detail?.isDark));
    window.addEventListener('theme-changed', onThemeChange);

    // ---------------------------------------------------------
    // Smooth Damped Orbit, Zoom, Auto-Rotate & Parallax
    // ---------------------------------------------------------
    let targetRotY = -0.25;
    let targetRotX = 0.08;
    let targetCamZ = baseCameraZ;
    let isDragging = false;
    let autoRotate = true;
    let prevX = 0;
    let prevY = 0;

    const onMouseDown = (e) => {
        isDragging = true;
        prevX = e.clientX;
        prevY = e.clientY;
    };
    const onMouseUp = () => { isDragging = false; };
    const onMouseMove = (e) => {
        if (isDragging) {
            targetRotY += (e.clientX - prevX) * 0.009;
            targetRotX = Math.max(-0.55, Math.min(0.65, targetRotX + (e.clientY - prevY) * 0.006));
            prevX = e.clientX;
            prevY = e.clientY;
        } else {
            const rect = container.getBoundingClientRect();
            if (e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom) {
                const relX = (e.clientX - rect.left) / rect.width - 0.5;
                const relY = (e.clientY - rect.top) / rect.height - 0.5;
                targetRotX = Math.max(-0.4, Math.min(0.45, relY * 0.35 + 0.05));
                if (!autoRotate) targetRotY = relX * 0.9;
            }
        }
    };
    const onWheel = (e) => {
        e.preventDefault();
        targetCamZ = Math.max(3.6, Math.min(7.2, targetCamZ + e.deltaY * 0.0022));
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
            targetRotY += (e.touches[0].clientX - prevX) * 0.009;
            targetRotX = Math.max(-0.55, Math.min(0.65, targetRotX + (e.touches[0].clientY - prevY) * 0.006));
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
    window.setHeroGarmentColor = (hex, secondaryHex = null, accentHex = null) => {
        currentPrimary = hex || currentPrimary;
        currentSecondary = secondaryHex || shadeHex(currentPrimary, 36);
        currentAccent = accentHex || currentAccent;
        paintBodyTexture(currentPrimary, currentSecondary, currentAccent);
        trimMaterial.color.set(currentAccent);
        darkTrimMaterial.color.set(shadeHex(currentPrimary, -28));
    };

    window.setHeroGarmentType = (type) => {
        setGarmentType(type);
    };

    window.resetHero3DView = () => {
        targetRotY = -0.25;
        targetRotX = 0.08;
        targetCamZ = baseCameraZ;
        autoRotate = true;
    };

    window.toggleHeroAutoRotate = () => {
        autoRotate = !autoRotate;
        return autoRotate;
    };

    // ---------------------------------------------------------
    // Render Loop & Responsive Resize
    // ---------------------------------------------------------
    let rafId = null;
    const clock = new THREE.Clock();

    function animate() {
        rafId = requestAnimationFrame(animate);
        const t = clock.getElapsedTime();

        // Elastic garment hover & spring scale-in
        garmentGroup.position.y = Math.sin(t * 1.45) * 0.085 + 0.04;
        const s = garmentGroup.scale.x + (targetScale - garmentGroup.scale.x) * 0.12;
        garmentGroup.scale.setScalar(s);

        // Smooth camera zoom & rotation damping
        camera.position.z += (targetCamZ - camera.position.z) * 0.08;
        if (autoRotate && !isDragging) {
            targetRotY += 0.0045;
        }
        garmentGroup.rotation.y += (targetRotY - garmentGroup.rotation.y) * 0.07;
        garmentGroup.rotation.x += (targetRotX - garmentGroup.rotation.x) * 0.07;

        // Kinetic orbit rings & satellite drift
        ring1.rotation.z = t * 0.22;
        ring2.rotation.z = -t * 0.18;
        particles.rotation.y = t * 0.055;
        particles.position.y = Math.sin(t * 0.6) * 0.08;

        // Subtle animated rim light breathing
        violetRim.position.y = 1.5 + Math.sin(t * 1.1) * 0.35;
        cyanRim.position.y = -0.4 + Math.cos(t * 1.0) * 0.35;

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

function shadeHex(hex, delta) {
    if (!hex || typeof hex !== 'string') return '#1E293B';
    const clean = hex.replace('#', '');
    if (clean.length !== 6) return hex;
    const clamp = (n) => Math.max(0, Math.min(255, n));
    const r = clamp(parseInt(clean.slice(0, 2), 16) + delta);
    const g = clamp(parseInt(clean.slice(2, 4), 16) + delta);
    const b = clamp(parseInt(clean.slice(4, 6), 16) + delta);
    return '#' + [r, g, b].map((v) => v.toString(16).padStart(2, '0')).join('');
}

function drawHeroDecal(ctx) {
    ctx.clearRect(0, 0, 512, 512);
    const grad = ctx.createLinearGradient(64, 64, 448, 448);
    grad.addColorStop(0, '#A855F7');
    grad.addColorStop(0.5, '#6366F1');
    grad.addColorStop(1, '#22D3EE');

    // Outer hexagonal crest
    ctx.strokeStyle = grad;
    ctx.lineWidth = 14;
    ctx.beginPath();
    ctx.moveTo(256, 48);
    ctx.lineTo(432, 148);
    ctx.lineTo(432, 364);
    ctx.lineTo(256, 464);
    ctx.lineTo(80, 364);
    ctx.lineTo(80, 148);
    ctx.closePath();
    ctx.stroke();

    // Inner dashed ring
    ctx.save();
    ctx.setLineDash([12, 10]);
    ctx.strokeStyle = 'rgba(255,255,255,0.65)';
    ctx.lineWidth = 4;
    ctx.beginPath();
    ctx.arc(256, 256, 134, 0, Math.PI * 2);
    ctx.stroke();
    ctx.restore();

    ctx.fillStyle = '#FFFFFF';
    ctx.font = '900 44px "Space Grotesk", sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('CAMPUS', 256, 240);
    ctx.fillStyle = '#38BDF8';
    ctx.font = '900 50px "Space Grotesk", sans-serif';
    ctx.fillText('DROP', 256, 292);

    ctx.fillStyle = '#E2E8F0';
    ctx.font = '700 20px monospace';
    ctx.fillText('EST. 2026 // PRO 3D', 256, 338);
}
