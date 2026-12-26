import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

/**
 * True Solid 360° Sculpted Three.js Garment Showcase for CampusDrop.
 * Every product (Hoodie, Jersey, T-Shirt, Snapback Cap, Tote Bag) is a continuous, high-poly,
 * organically lofted 3D mesh with PBR fabric weave sheen, studio RoomEnvironment lighting,
 * seamlessly attached curved sleeves/straps/brim, real-time color/gradient tinting, and the
 * real Campus Drop crest wrapped natively around the 3D chest/crown/front face.
 *
 * Orbit freely 360° in all directions with zero ghosting, zero flat slabs, and zero seams.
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
    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 100);
    const baseCameraZ = 5.35;
    camera.position.set(0, 0.25, baseCameraZ);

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
    renderer.toneMappingExposure = 1.08;
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    // Studio IBL Environment (subtle soft highlights — never washes out dark fabrics!)
    const pmrem = new THREE.PMREMGenerator(renderer);
    const envTex = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = envTex;
    if ('environmentIntensity' in scene) {
        scene.environmentIntensity = 0.32;
    }

    // 3-Point Photographic Softbox Lighting Rig (rich contrast & deep velvety fabrics)
    const hemiLight = new THREE.HemisphereLight(0xe2e8f0, 0x090d16, 0.55);
    scene.add(hemiLight);

    const keyLight = new THREE.DirectionalLight(0xffffff, 1.55);
    keyLight.position.set(3.4, 4.8, 5.8);
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xc4b5fd, 0.55);
    fillLight.position.set(-4.6, 2.2, 2.8);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0x38bdf8, 1.15);
    rimLight.position.set(-2.5, 4.0, -5.2);
    scene.add(rimLight);

    const backFill = new THREE.DirectionalLight(0xf1f5f9, 0.65);
    backFill.position.set(2.8, 1.5, -4.6);
    scene.add(backFill);

    // ---------------------------------------------------------
    // Sleek Turntable Pedestal (Strictly BELOW garment)
    // ---------------------------------------------------------
    const pedestalCanvas = document.createElement('canvas');
    pedestalCanvas.width = 256;
    pedestalCanvas.height = 256;
    const pCtx = pedestalCanvas.getContext('2d');
    const pGrad = pCtx.createRadialGradient(128, 128, 12, 128, 128, 122);
    pGrad.addColorStop(0, 'rgba(15, 23, 42, 0.36)');
    pGrad.addColorStop(0.55, 'rgba(124, 58, 237, 0.14)');
    pGrad.addColorStop(1, 'rgba(124, 58, 237, 0)');
    pCtx.fillStyle = pGrad;
    pCtx.fillRect(0, 0, 256, 256);

    const floorShadow = new THREE.Mesh(
        new THREE.CircleGeometry(1.55, 72),
        new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(pedestalCanvas), transparent: true, depthWrite: false })
    );
    floorShadow.rotation.x = -Math.PI / 2;
    floorShadow.position.y = -1.32;
    scene.add(floorShadow);

    const haloMat1 = new THREE.MeshBasicMaterial({ color: 0x7c3aed, transparent: true, opacity: 0.45 });
    const halo1 = new THREE.Mesh(new THREE.TorusGeometry(1.22, 0.011, 16, 108), haloMat1);
    halo1.rotation.x = Math.PI / 2;
    halo1.position.y = -1.31;
    scene.add(halo1);

    const haloMat2 = new THREE.MeshBasicMaterial({ color: 0x06b6d4, transparent: true, opacity: 0.25 });
    const halo2 = new THREE.Mesh(new THREE.TorusGeometry(1.52, 0.006, 12, 108), haloMat2);
    halo2.rotation.x = Math.PI / 2;
    halo2.position.y = -1.32;
    scene.add(halo2);

    // Subtle 3D floating snow sparkles inside showcase
    const moteCount = 70;
    const mPos = new Float32Array(moteCount * 3);
    const mVel = new Float32Array(moteCount);
    const mCol = new Float32Array(moteCount * 3);
    const motePalette = [new THREE.Color(0xffffff), new THREE.Color(0x67e8f9), new THREE.Color(0xc4b5fd)];
    for (let i = 0; i < moteCount; i++) {
        const r = 1.45 + Math.random() * 1.4;
        const a = Math.random() * Math.PI * 2;
        mPos[i * 3] = Math.cos(a) * r;
        mPos[i * 3 + 1] = (Math.random() - 0.5) * 3.1;
        mPos[i * 3 + 2] = Math.sin(a) * r;
        mVel[i] = 0.0022 + Math.random() * 0.004;
        const c = motePalette[i % motePalette.length];
        mCol[i * 3] = c.r; mCol[i * 3 + 1] = c.g; mCol[i * 3 + 2] = c.b;
    }
    const motesGeo = new THREE.BufferGeometry();
    motesGeo.setAttribute('position', new THREE.BufferAttribute(mPos, 3));
    motesGeo.setAttribute('color', new THREE.BufferAttribute(mCol, 3));
    const motesMat = new THREE.PointsMaterial({ size: 0.036, vertexColors: true, transparent: true, opacity: 0.52, depthWrite: false });
    const motes = new THREE.Points(motesGeo, motesMat);
    scene.add(motes);

    // ---------------------------------------------------------
    // Real Brand Logo Loader
    // ---------------------------------------------------------
    let brandLogoImg = null;
    const logoLoader = new Image();
    logoLoader.crossOrigin = 'anonymous';
    logoLoader.onload = () => {
        brandLogoImg = logoLoader;
        refreshActiveTexture();
    };
    logoLoader.src = '/images/logo-icon.jpg';

    // ---------------------------------------------------------
    // Procedural PBR Fabric Micro-Weave Bump Texture
    // ---------------------------------------------------------
    function createFabricBumpMap(kind = 'cotton') {
        const s = 256;
        const c = document.createElement('canvas');
        c.width = s;
        c.height = s;
        const ctx = c.getContext('2d');
        ctx.fillStyle = '#808080';
        ctx.fillRect(0, 0, s, s);

        if (kind === 'mesh') {
            ctx.fillStyle = '#505050';
            for (let y = 0; y < s; y += 8) {
                for (let x = 0; x < s; x += 8) {
                    const ox = ((y / 8) % 2) * 4;
                    ctx.beginPath();
                    ctx.arc((x + ox) % s, y, 2.1, 0, Math.PI * 2);
                    ctx.fill();
                }
            }
        } else if (kind === 'twill') {
            ctx.strokeStyle = '#9c9c9c';
            ctx.lineWidth = 1.6;
            for (let i = -s; i < s * 2; i += 6) {
                ctx.beginPath();
                ctx.moveTo(i, 0);
                ctx.lineTo(i + s, s);
                ctx.stroke();
            }
        } else if (kind === 'canvas') {
            for (let y = 0; y < s; y += 4) {
                ctx.fillStyle = y % 8 === 0 ? '#969696' : '#6c6c6c';
                ctx.fillRect(0, y, s, 2);
            }
            for (let x = 0; x < s; x += 4) {
                ctx.fillStyle = x % 8 === 0 ? 'rgba(255,255,255,0.16)' : 'rgba(0,0,0,0.14)';
                ctx.fillRect(x, 0, 2, s);
            }
        } else {
            // Soft brushed fleece / cotton jersey grain
            for (let i = 0; i < 4200; i++) {
                const v = 105 + Math.floor(Math.random() * 46);
                ctx.fillStyle = `rgb(${v},${v},${v})`;
                ctx.fillRect(Math.random() * s, Math.random() * s, 2, 2);
            }
            ctx.strokeStyle = 'rgba(255,255,255,0.06)';
            ctx.lineWidth = 1;
            for (let y = 0; y < s; y += 3) {
                ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(s, y); ctx.stroke();
            }
        }

        const tex = new THREE.CanvasTexture(c);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.RepeatWrapping;
        tex.repeat.set(kind === 'mesh' ? 8 : 6, kind === 'mesh' ? 6 : 5);
        return tex;
    }

    const bumpMaps = {
        fleece: createFabricBumpMap('fleece'),
        mesh: createFabricBumpMap('mesh'),
        cotton: createFabricBumpMap('cotton'),
        twill: createFabricBumpMap('twill'),
        canvas: createFabricBumpMap('canvas'),
    };

    // ---------------------------------------------------------
    // High-Res 1024×512 Wrap Texture Baker (Front u=0.25, Back u=0.75)
    // ---------------------------------------------------------
    const texCanvas = document.createElement('canvas');
    texCanvas.width = 1024;
    texCanvas.height = 512;
    const wrapTex = new THREE.CanvasTexture(texCanvas);
    wrapTex.colorSpace = THREE.SRGBColorSpace;
    wrapTex.anisotropy = renderer.capabilities.getMaxAnisotropy();

    const solidCanvas = document.createElement('canvas');
    solidCanvas.width = 256;
    solidCanvas.height = 256;
    const solidTex = new THREE.CanvasTexture(solidCanvas);
    solidTex.colorSpace = THREE.SRGBColorSpace;

    const accentMat = new THREE.MeshPhysicalMaterial({
        color: 0x06b6d4,
        roughness: 0.72,
        metalness: 0.08,
        sheen: 0.45,
        sheenRoughness: 0.6,
    });

    const darkInnerMat = new THREE.MeshStandardMaterial({
        color: 0x090d16,
        roughness: 0.96,
        metalness: 0.0,
        side: THREE.DoubleSide,
    });

    // ---------------------------------------------------------
    // Crisp 1:1 Conformal Front Crest Decal (ZERO UV Stretching!)
    // ---------------------------------------------------------
    const crestCanvas = document.createElement('canvas');
    crestCanvas.width = 512;
    crestCanvas.height = 512;
    const crestTex = new THREE.CanvasTexture(crestCanvas);
    crestTex.colorSpace = THREE.SRGBColorSpace;
    crestTex.anisotropy = renderer.capabilities.getMaxAnisotropy();
    const crestMat = new THREE.MeshBasicMaterial({
        map: crestTex,
        transparent: true,
        depthWrite: false,
        polygonOffset: true,
        polygonOffsetFactor: -2,
    });

    function paintCrestDecal(lightBg) {
        const ctx = crestCanvas.getContext('2d');
        ctx.clearRect(0, 0, 512, 512);

        const cx = 256, cy = 200, r = 128;
        ctx.save();
        ctx.shadowColor = lightBg ? 'rgba(15, 23, 42, 0.28)' : 'rgba(0, 0, 0, 0.65)';
        ctx.shadowBlur = 18;
        ctx.shadowOffsetY = 5;

        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.fillStyle = '#07090e';
        ctx.fill();

        if (brandLogoImg) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(cx, cy, r - 6, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(brandLogoImg, cx - r, cy - r, r * 2, r * 2);
            ctx.restore();
        }

        ctx.shadowColor = 'transparent';
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.lineWidth = 8;
        ctx.strokeStyle = 'rgba(245, 158, 11, 0.96)';
        ctx.stroke();

        ctx.font = '900 54px "Space Grotesk", "Plus Jakarta Sans", sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = lightBg ? '#0f172a' : '#f8fafc';
        ctx.shadowColor = lightBg ? 'rgba(255,255,255,0.4)' : 'rgba(0,0,0,0.72)';
        ctx.shadowBlur = 12;
        ctx.fillText('CAMPUS DROP', cx, 392);
        ctx.restore();

        crestTex.needsUpdate = true;
    }

    function buildCurvedCrestMesh(w, h, yCenter, zSurface, curveDrop = 0.06, tiltX = 0) {
        const geo = new THREE.PlaneGeometry(w, h, 14, 6);
        const pos = geo.attributes.position;
        for (let i = 0; i < pos.count; i++) {
            const x = pos.getX(i);
            const norm = x / (w * 0.5);
            pos.setZ(i, zSurface - norm * norm * curveDrop);
        }
        geo.computeVertexNormals();
        const mesh = new THREE.Mesh(geo, crestMat);
        mesh.position.set(0, yCenter, 0);
        mesh.rotation.x = tiltX;
        return mesh;
    }

    const bodyMat = new THREE.MeshPhysicalMaterial({
        map: wrapTex,
        bumpMap: bumpMaps.fleece,
        bumpScale: 0.02,
        roughness: 0.88,
        metalness: 0.02,
        sheen: 0.16,
        sheenRoughness: 0.72,
        sheenColor: new THREE.Color(0x64748b),
        side: THREE.DoubleSide,
    });

    const trimMat = new THREE.MeshPhysicalMaterial({
        map: solidTex,
        bumpMap: bumpMaps.fleece,
        bumpScale: 0.02,
        roughness: 0.88,
        metalness: 0.02,
        sheen: 0.16,
        sheenRoughness: 0.72,
        sheenColor: new THREE.Color(0x64748b),
        side: THREE.DoubleSide,
    });

    const pocketMat = new THREE.MeshPhysicalMaterial({
        map: solidTex,
        color: 0xe2e8f0,
        bumpMap: bumpMaps.fleece,
        bumpScale: 0.022,
        roughness: 0.90,
        metalness: 0.01,
        sheen: 0.16,
        sheenRoughness: 0.72,
        sheenColor: new THREE.Color(0x64748b),
        side: THREE.DoubleSide,
    });

    function isLightColor(hex) {
        const c = new THREE.Color(hex || '#1f2937');
        return 0.299 * c.r + 0.587 * c.g + 0.114 * c.b > 0.62;
    }

    function drawLogoBadgeOnCanvas(ctx, cx, cy, r, wordY, fontSize, lightBg) {
        ctx.save();
        ctx.shadowColor = lightBg ? 'rgba(15, 23, 42, 0.25)' : 'rgba(0, 0, 0, 0.55)';
        ctx.shadowBlur = 10;
        ctx.shadowOffsetY = 3;

        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.fillStyle = '#07090e';
        ctx.fill();

        if (brandLogoImg) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(cx, cy, r - 2, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(brandLogoImg, cx - r, cy - r, r * 2, r * 2);
            ctx.restore();
        }

        ctx.shadowColor = 'transparent';
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.lineWidth = 2.6;
        ctx.strokeStyle = 'rgba(245, 158, 11, 0.94)';
        ctx.stroke();

        ctx.font = `900 ${fontSize}px "Space Grotesk", "Plus Jakarta Sans", sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = lightBg ? '#0f172a' : '#f8fafc';
        ctx.shadowColor = lightBg ? 'transparent' : 'rgba(0, 0, 0, 0.55)';
        ctx.shadowBlur = 6;
        ctx.fillText('CAMPUS DROP', cx, wordY);
        ctx.restore();
    }

    let currentGarment = 'hoodie';
    let currentC1 = '#161b26';
    let currentC2 = '#0d111a';
    let currentAcc = '#06b6d4';

    function paintGarmentTextures(type, c1, c2, acc) {
        const lightBg = isLightColor(c1);
        paintCrestDecal(lightBg);
        const ctx = texCanvas.getContext('2d');
        const W = texCanvas.width;
        const H = texCanvas.height;

        const grad = ctx.createLinearGradient(0, 0, 0, H);
        grad.addColorStop(0, c1);
        grad.addColorStop(1, c2 || c1);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        const hemAo = ctx.createLinearGradient(0, H * 0.82, 0, H);
        hemAo.addColorStop(0, 'rgba(0,0,0,0)');
        hemAo.addColorStop(1, 'rgba(0,0,0,0.22)');
        ctx.fillStyle = hemAo;
        ctx.fillRect(0, H * 0.82, W, H * 0.18);

        const sCtx = solidCanvas.getContext('2d');
        const sGrad = sCtx.createLinearGradient(0, 0, 0, 256);
        sGrad.addColorStop(0, c1);
        sGrad.addColorStop(1, c2 || c1);
        sCtx.fillStyle = sGrad;
        sCtx.fillRect(0, 0, 256, 256);
        solidTex.needsUpdate = true;

        const baseColor = new THREE.Color(c1);
        bodyMat.sheenColor.copy(baseColor).lerp(new THREE.Color(0xffffff), 0.22);
        trimMat.sheenColor.copy(baseColor).lerp(new THREE.Color(0xffffff), 0.22);

        if (type === 'jersey') {
            const drawSidePanels = (cx) => {
                ctx.save();
                ctx.fillStyle = acc;
                ctx.globalAlpha = 0.92;
                ctx.beginPath();
                ctx.moveTo(cx - 56, H * 0.18);
                ctx.lineTo(cx - 18, H * 0.56);
                ctx.lineTo(cx - 28, H);
                ctx.lineTo(cx - 64, H);
                ctx.lineTo(cx - 46, H * 0.52);
                ctx.closePath();
                ctx.fill();

                ctx.fillStyle = '#7c3aed';
                ctx.globalAlpha = 0.88;
                ctx.beginPath();
                ctx.moveTo(cx + 56, H * 0.18);
                ctx.lineTo(cx + 18, H * 0.56);
                ctx.lineTo(cx + 28, H);
                ctx.lineTo(cx + 64, H);
                ctx.lineTo(cx + 46, H * 0.52);
                ctx.closePath();
                ctx.fill();

                ctx.fillStyle = acc;
                ctx.globalAlpha = 0.42;
                ctx.fillRect(cx - 10, H * 0.22, 20, H * 0.78);
                ctx.restore();
            };
            drawSidePanels(0);
            drawSidePanels(W);
            drawSidePanels(W * 0.5);

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = lightBg ? '#0f172a' : '#f8fafc';
            ctx.font = '900 22px "Space Grotesk", sans-serif';
            ctx.fillText('CAMPUS DROP', 768, 128);
            ctx.fillStyle = acc;
            ctx.font = '900 132px "Space Grotesk", sans-serif';
            ctx.shadowColor = 'rgba(0,0,0,0.4)';
            ctx.shadowBlur = 10;
            ctx.fillText('26', 768, 240);
            ctx.restore();
        } else if (type === 'hoodie') {
            ctx.strokeStyle = 'rgba(255,255,255,0.08)';
            ctx.lineWidth = 2;
            ctx.setLineDash([6, 5]);
            ctx.beginPath();
            ctx.moveTo(0, 0); ctx.lineTo(0, H);
            ctx.moveTo(512, 0); ctx.lineTo(512, H);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = lightBg ? 'rgba(15,23,42,0.75)' : 'rgba(248,250,252,0.82)';
            ctx.font = '800 20px "Space Grotesk", sans-serif';
            ctx.fillText('CAMPUS DROP', 768, 270);
            ctx.fillStyle = acc;
            ctx.font = '700 11px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('EST. 2026  •  HEAVYWEIGHT 320 GSM', 768, 296);
            ctx.restore();
        } else if (type === 'tshirt') {
            ctx.strokeStyle = 'rgba(255,255,255,0.12)';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(0, H - 18); ctx.lineTo(W, H - 18);
            ctx.moveTo(0, H - 12); ctx.lineTo(W, H - 12);
            ctx.stroke();

            ctx.save();
            ctx.textAlign = 'center';
            ctx.fillStyle = lightBg ? 'rgba(15,23,42,0.72)' : 'rgba(248,250,252,0.82)';
            ctx.font = '900 22px "Space Grotesk", sans-serif';
            ctx.fillText('CAMPUS DROP', 768, 212);
            ctx.fillStyle = acc;
            ctx.font = '700 10px "Space Grotesk", sans-serif';
            ctx.fillText('STREETWEAR EDITION // 2026', 768, 238);
            ctx.restore();
        } else if (type === 'cap') {
            ctx.strokeStyle = 'rgba(255,255,255,0.16)';
            ctx.lineWidth = 2.5;
            ctx.setLineDash([7, 5]);
            for (let i = 0; i < 6; i++) {
                const px = (i / 6) * W;
                ctx.beginPath(); ctx.moveTo(px, 0); ctx.lineTo(px, H); ctx.stroke();
            }
            ctx.setLineDash([]);

            for (let i = 0; i < 6; i++) {
                const ex = ((i + 0.5) / 6) * W;
                const ey = H * 0.44;
                ctx.beginPath(); ctx.arc(ex, ey, 8.5, 0, Math.PI * 2);
                ctx.fillStyle = acc; ctx.fill();
                ctx.beginPath(); ctx.arc(ex, ey, 4, 0, Math.PI * 2);
                ctx.fillStyle = '#07090e'; ctx.fill();
            }
        } else if (type === 'bag') {
            ctx.strokeStyle = 'rgba(255,255,255,0.16)';
            ctx.lineWidth = 2.2;
            ctx.setLineDash([8, 6]);
            ctx.beginPath();
            ctx.moveTo(0, 42); ctx.lineTo(W, 42);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.fillStyle = 'rgba(0,0,0,0.16)';
            ctx.fillRect(496, 0, 32, H);
            ctx.fillRect(0, 0, 16, H);
            ctx.fillRect(W - 16, 0, 16, H);

            ctx.save();
            ctx.textAlign = 'center';
            ctx.fillStyle = lightBg ? 'rgba(15,23,42,0.72)' : 'rgba(248,250,252,0.78)';
            ctx.font = '800 20px "Space Grotesk", sans-serif';
            ctx.fillText('CAMPUS DROP', 768, 256);
            ctx.fillStyle = acc;
            ctx.font = '700 11px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('HEAVYWEIGHT CANVAS TOTE', 768, 282);
            ctx.restore();
        }

        // Apply fabric-specific PBR bump/roughness tuning
        const bm = type === 'jersey' ? bumpMaps.mesh
            : (type === 'cap' ? bumpMaps.twill
                : (type === 'bag' ? bumpMaps.canvas
                    : (type === 'hoodie' ? bumpMaps.fleece : bumpMaps.cotton)));
        bodyMat.bumpMap = bm;
        bodyMat.bumpScale = type === 'jersey' ? 0.025 : (type === 'canvas' ? 0.032 : 0.018);
        trimMat.bumpMap = bm;
        bodyMat.needsUpdate = true;
        trimMat.needsUpdate = true;
        accentMat.color.set(acc);
        wrapTex.needsUpdate = true;
    }

    function refreshActiveTexture() {
        paintGarmentTextures(currentGarment, currentC1, currentC2, currentAcc);
    }

    // ---------------------------------------------------------
    // Organic Lofted Torso Geometry (Front φ=0 => u=0.25, Back φ=π => u=0.75)
    // ---------------------------------------------------------
    function buildTorsoGeo({ yBot, yTop, rings = 26, segs = 56, profileFn, boxiness = 0.76 }) {
        const positions = [];
        const uvs = [];
        const indices = [];

        for (let r = 0; r <= rings; r++) {
            const t = r / rings; // 0 bottom, 1 top
            const y = THREE.MathUtils.lerp(yBot, yTop, t);
            const { rx, rz, zOffset = 0 } = profileFn(t);

            for (let s = 0; s <= segs; s++) {
                // Start seam at φ = -π/2 (hidden under left arm!) so front (0) -> u=0.25 & back (π) -> u=0.75
                const u = s / segs;
                const phi = -Math.PI / 2 + u * Math.PI * 2;
                const sinP = Math.sin(phi);
                const cosP = Math.cos(phi);

                const sx = Math.sign(sinP) * Math.pow(Math.abs(sinP), boxiness);
                const sz = Math.sign(cosP) * Math.pow(Math.abs(cosP), boxiness);

                // Gentle organic fabric drape wave near waist & chest
                const wave = 1.0 + Math.sin(phi * 6) * 0.010 * (1 - t * 0.7);
                const x = sx * rx * wave;
                const z = sz * rz * wave + zOffset;

                positions.push(x, y, z);
                uvs.push(u, t);
            }
        }

        const stride = segs + 1;
        for (let r = 0; r < rings; r++) {
            for (let s = 0; s < segs; s++) {
                const a = r * stride + s;
                const b = a + stride;
                const c = b + 1;
                const d = a + 1;
                indices.push(a, d, b);
                indices.push(b, d, c);
            }
        }

        const geo = new THREE.BufferGeometry();
        geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
        geo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
        geo.setIndex(indices);
        geo.computeVertexNormals();
        return geo;
    }

    // ---------------------------------------------------------
    // Seamlessly Attached Curved Sleeve Loft along CatmullRomCurve3
    // ---------------------------------------------------------
    function buildCurvedSleeve(points, radii, segs = 28, steps = 18, mat = trimMat, cuffMat = trimMat, cuffRadiusBoost = 1.04) {
        const group = new THREE.Group();
        const curve = new THREE.CatmullRomCurve3(points);
        const frames = curve.computeFrenetFrames(steps, false);

        const positions = [];
        const uvs = [];
        const indices = [];

        for (let i = 0; i <= steps; i++) {
            const t = i / steps;
            const pt = curve.getPointAt(t);
            const N = frames.normals[i];
            const B = frames.binormals[i];
            const [rx, rz] = radii(t);

            for (let s = 0; s <= segs; s++) {
                const a = (s / segs) * Math.PI * 2;
                const cosA = Math.cos(a);
                const sinA = Math.sin(a);
                const v = pt.clone()
                    .addScaledVector(N, cosA * rx)
                    .addScaledVector(B, sinA * rz);
                positions.push(v.x, v.y, v.z);
                uvs.push(s / segs, t);
            }
        }

        const stride = segs + 1;
        for (let i = 0; i < steps; i++) {
            for (let s = 0; s < segs; s++) {
                const a = i * stride + s;
                const b = a + stride;
                const c = b + 1;
                const d = a + 1;
                indices.push(a, d, b);
                indices.push(b, d, c);
            }
        }

        const geo = new THREE.BufferGeometry();
        geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
        geo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
        geo.setIndex(indices);
        geo.computeVertexNormals();
        group.add(new THREE.Mesh(geo, mat));

        // Cuff ring & dark inner opening disk right at wrist/bicep end
        const endPt = curve.getPointAt(1);
        const endTan = curve.getTangentAt(1);
        const [erx, erz] = radii(1);
        const cuffR = (erx + erz) * 0.5 * cuffRadiusBoost;
        const cuff = new THREE.Mesh(new THREE.TorusGeometry(cuffR, 0.036, 12, segs), cuffMat);
        cuff.position.copy(endPt);
        cuff.quaternion.setFromUnitVectors(new THREE.Vector3(0, 0, 1), endTan);
        group.add(cuff);

        const cap = new THREE.Mesh(new THREE.CircleGeometry(cuffR * 0.94, segs), darkInnerMat);
        cap.position.copy(endPt).addScaledVector(endTan, -0.02);
        cap.quaternion.setFromUnitVectors(new THREE.Vector3(0, 0, 1), endTan);
        group.add(cap);

        return group;
    }

    // ---------------------------------------------------------
    // Build All 5 True Solid 360° Garment Models
    // ---------------------------------------------------------
    function buildHoodie() {
        const g = new THREE.Group();

        // Sculpted heavyweight hoodie torso
        const torso = new THREE.Mesh(
            buildTorsoGeo({
                yBot: -0.92,
                yTop: 0.92,
                boxiness: 0.72,
                profileFn: (t) => {
                    if (t < 0.12) return { rx: 0.62 + t * 0.55, rz: 0.30 + t * 0.35 };
                    if (t < 0.68) return { rx: 0.69 + Math.sin(t * 2.2) * 0.06, rz: 0.35 + Math.sin(t * 2.6) * 0.045 };
                    if (t < 0.88) return { rx: 0.73 - (t - 0.68) * 0.48, rz: 0.36 - (t - 0.68) * 0.35 };
                    return { rx: 0.63 - (t - 0.88) * 2.4, rz: 0.29 - (t - 0.88) * 0.7 };
                },
            }),
            bodyMat
        );
        g.add(torso);

        // Thick ribbed waistband hem
        const hemRib = new THREE.Mesh(new THREE.TorusGeometry(0.60, 0.042, 12, 48), trimMat);
        hemRib.rotation.x = Math.PI / 2;
        hemRib.scale.set(1.04, 0.52, 1);
        hemRib.position.y = -0.91;
        g.add(hemRib);

        // Inner dark torso cavity floor & neck hole
        const bottomCap = new THREE.Mesh(new THREE.CircleGeometry(0.58, 36), darkInnerMat);
        bottomCap.rotation.x = Math.PI / 2;
        bottomCap.scale.set(1.02, 0.48, 1);
        bottomCap.position.y = -0.90;
        g.add(bottomCap);

        const neckHole = new THREE.Mesh(new THREE.CircleGeometry(0.28, 32), darkInnerMat);
        neckHole.rotation.x = -Math.PI / 2;
        neckHole.scale.set(1.12, 0.78, 1);
        neckHole.position.set(0, 0.90, 0.02);
        g.add(neckHole);

        // Seamless attached curved long sleeves (start DEEP inside shoulder!)
        [-1, 1].forEach((side) => {
            const sleeve = buildCurvedSleeve(
                [
                    new THREE.Vector3(side * 0.42, 0.66, 0.0),
                    new THREE.Vector3(side * 0.76, 0.54, 0.02),
                    new THREE.Vector3(side * 0.96, 0.05, 0.05),
                    new THREE.Vector3(side * 1.04, -0.58, 0.08),
                ],
                (t) => [
                    THREE.MathUtils.lerp(0.26, 0.145, t),
                    THREE.MathUtils.lerp(0.25, 0.14, t),
                ],
                26,
                20,
                trimMat,
                trimMat,
                1.0
            );
            g.add(sleeve);
        });

        // Sculpted relaxed draped hood (flattened & tucked naturally behind upper shoulders!)
        const hoodGeo = new THREE.SphereGeometry(0.38, 36, 24, 0, Math.PI * 2, 0, Math.PI * 0.62);
        const hood = new THREE.Mesh(hoodGeo, trimMat);
        hood.position.set(0, 0.77, -0.22);
        hood.scale.set(1.02, 0.72, 0.86);
        hood.rotation.x = -0.95;
        g.add(hood);

        // Soft collar rim arch wrapping around neck
        const collar = new THREE.Mesh(new THREE.TorusGeometry(0.30, 0.048, 14, 42, Math.PI * 1.35), trimMat);
        collar.position.set(0, 0.86, 0.04);
        collar.rotation.set(Math.PI * 0.46, 0, Math.PI * 0.82);
        collar.scale.set(1.04, 0.84, 1.12);
        g.add(collar);

        // Curved drawstrings hugging the front chest naturally
        const stringMat = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.78 });
        [-0.085, 0.085].forEach((sx) => {
            const cordCurve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(sx, 0.78, 0.28),
                new THREE.Vector3(sx * 1.06, 0.60, 0.375),
                new THREE.Vector3(sx * 1.02, 0.43, 0.388),
            ]);
            const cord = new THREE.Mesh(new THREE.TubeGeometry(cordCurve, 14, 0.013, 8, false), stringMat);
            g.add(cord);
            const aglet = new THREE.Mesh(new THREE.CylinderGeometry(0.015, 0.015, 0.042, 10), accentMat);
            aglet.position.set(sx * 1.02, 0.42, 0.388);
            g.add(aglet);
        });

        // Curved kangaroo pocket matched cleanly to body fabric tone
        const pktPositions = [];
        const pktIndices = [];
        const pr = 8, ps = 18;
        for (let r = 0; r <= pr; r++) {
            const vt = r / pr;
            const py = THREE.MathUtils.lerp(-0.76, -0.32, vt);
            const halfW = THREE.MathUtils.lerp(0.42, 0.29, vt);
            for (let s = 0; s <= ps; s++) {
                const u = s / ps;
                const px = THREE.MathUtils.lerp(-halfW, halfW, u);
                const pz = 0.378 - Math.pow(Math.abs(px) / 0.62, 1.8) * 0.11;
                pktPositions.push(px, py, pz);
            }
        }
        for (let r = 0; r < pr; r++) {
            for (let s = 0; s < ps; s++) {
                const a = r * (ps + 1) + s;
                const b = a + (ps + 1);
                pktIndices.push(a, a + 1, b, b, a + 1, b + 1);
            }
        }
        const pktGeo = new THREE.BufferGeometry();
        pktGeo.setAttribute('position', new THREE.Float32BufferAttribute(pktPositions, 3));
        pktGeo.setIndex(pktIndices);
        pktGeo.computeVertexNormals();
        g.add(new THREE.Mesh(pktGeo, pocketMat));

        const seamPts = [
            new THREE.Vector3(-0.29, -0.32, 0.354),
            new THREE.Vector3(0.29, -0.32, 0.354),
            new THREE.Vector3(0.42, -0.76, 0.328),
            new THREE.Vector3(-0.42, -0.76, 0.328),
            new THREE.Vector3(-0.29, -0.32, 0.354),
        ];
        g.add(new THREE.Line(
            new THREE.BufferGeometry().setFromPoints(seamPts),
            new THREE.LineBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.22 })
        ));

        // Razor-sharp 1:1 conformal Campus Drop chest crest (clears curved chest cleanly)
        g.add(buildCurvedCrestMesh(0.56, 0.56, 0.18, 0.440, 0.085));

        g.position.y = -0.02;
        return g;
    }

    function buildJersey() {
        const g = new THREE.Group();

        // Athletic tapered esports jersey torso
        const torso = new THREE.Mesh(
            buildTorsoGeo({
                yBot: -0.92,
                yTop: 0.90,
                boxiness: 0.78,
                profileFn: (t) => {
                    if (t < 0.35) return { rx: 0.56 + t * 0.12, rz: 0.29 + t * 0.08 };
                    if (t < 0.78) return { rx: 0.60 + (t - 0.35) * 0.24, rz: 0.32 + (t - 0.35) * 0.08 };
                    if (t < 0.90) return { rx: 0.70 - (t - 0.78) * 0.65, rz: 0.35 - (t - 0.78) * 0.5 };
                    return { rx: 0.62 - (t - 0.90) * 2.9, rz: 0.29 - (t - 0.90) * 0.8 };
                },
            }),
            bodyMat
        );
        g.add(torso);

        const bottomCap = new THREE.Mesh(new THREE.CircleGeometry(0.55, 36), darkInnerMat);
        bottomCap.rotation.x = Math.PI / 2;
        bottomCap.scale.set(1.0, 0.50, 1);
        bottomCap.position.y = -0.91;
        g.add(bottomCap);

        const neckHole = new THREE.Mesh(new THREE.CircleGeometry(0.27, 32), darkInnerMat);
        neckHole.rotation.x = -Math.PI / 2;
        neckHole.scale.set(1.08, 0.76, 1);
        neckHole.position.set(0, 0.88, 0.02);
        g.add(neckHole);

        // Athletic accent V-neck collar ring
        const collar = new THREE.Mesh(new THREE.TorusGeometry(0.28, 0.032, 12, 40), accentMat);
        collar.rotation.x = Math.PI / 2 + 0.12;
        collar.scale.set(1.08, 0.82, 1);
        collar.position.set(0, 0.87, 0.02);
        g.add(collar);

        // Short raglan athletic sleeves with vibrant cyan cuff bands
        [-1, 1].forEach((side) => {
            const sleeve = buildCurvedSleeve(
                [
                    new THREE.Vector3(side * 0.42, 0.67, 0.0),
                    new THREE.Vector3(side * 0.74, 0.54, 0.01),
                    new THREE.Vector3(side * 0.98, 0.24, 0.02),
                ],
                (t) => [
                    THREE.MathUtils.lerp(0.25, 0.20, t),
                    THREE.MathUtils.lerp(0.23, 0.19, t),
                ],
                26,
                14,
                trimMat,
                accentMat,
                1.02
            );
            g.add(sleeve);
        });

        // Razor-sharp 1:1 conformal Campus Drop chest crest on Jersey
        g.add(buildCurvedCrestMesh(0.56, 0.56, 0.22, 0.405, 0.08));

        g.position.y = -0.01;
        return g;
    }

    function buildTshirt() {
        const g = new THREE.Group();

        // Boxy oversized streetwear tee torso
        const torso = new THREE.Mesh(
            buildTorsoGeo({
                yBot: -0.92,
                yTop: 0.90,
                boxiness: 0.74,
                profileFn: (t) => {
                    if (t < 0.72) return { rx: 0.67 + Math.sin(t * 2.0) * 0.03, rz: 0.31 + Math.sin(t * 2.4) * 0.025 };
                    if (t < 0.88) return { rx: 0.69 - (t - 0.72) * 0.35, rz: 0.32 - (t - 0.72) * 0.25 };
                    return { rx: 0.63 - (t - 0.88) * 2.6, rz: 0.28 - (t - 0.88) * 0.6 };
                },
            }),
            bodyMat
        );
        g.add(torso);

        const bottomCap = new THREE.Mesh(new THREE.CircleGeometry(0.62, 36), darkInnerMat);
        bottomCap.rotation.x = Math.PI / 2;
        bottomCap.scale.set(1.04, 0.48, 1);
        bottomCap.position.y = -0.91;
        g.add(bottomCap);

        const neckHole = new THREE.Mesh(new THREE.CircleGeometry(0.26, 32), darkInnerMat);
        neckHole.rotation.x = -Math.PI / 2;
        neckHole.scale.set(1.12, 0.76, 1);
        neckHole.position.set(0, 0.88, 0.02);
        g.add(neckHole);

        // Thick ribbed crew collar
        const collar = new THREE.Mesh(new THREE.TorusGeometry(0.275, 0.038, 14, 42), trimMat);
        collar.rotation.x = Math.PI / 2 + 0.06;
        collar.scale.set(1.1, 0.82, 1);
        collar.position.set(0, 0.88, 0.02);
        g.add(collar);

        // Relaxed dropped oversized short sleeves
        [-1, 1].forEach((side) => {
            const sleeve = buildCurvedSleeve(
                [
                    new THREE.Vector3(side * 0.46, 0.64, 0.0),
                    new THREE.Vector3(side * 0.78, 0.46, 0.01),
                    new THREE.Vector3(side * 1.04, 0.14, 0.02),
                ],
                (t) => [
                    THREE.MathUtils.lerp(0.27, 0.22, t),
                    THREE.MathUtils.lerp(0.24, 0.20, t),
                ],
                26,
                14,
                trimMat,
                trimMat,
                1.0
            );
            g.add(sleeve);
        });

        // Razor-sharp 1:1 conformal Campus Drop chest crest on T-Shirt
        g.add(buildCurvedCrestMesh(0.58, 0.58, 0.22, 0.388, 0.08));

        g.position.y = -0.02;
        return g;
    }

    function buildCap() {
        const g = new THREE.Group();

        // Sculpted 6-panel spherical dome (orient front logo directly at +Z!)
        const crownGeo = new THREE.SphereGeometry(0.86, 48, 28, 0, Math.PI * 2, 0, Math.PI * 0.52);
        const crown = new THREE.Mesh(crownGeo, bodyMat);
        crown.scale.set(1.0, 0.82, 1.08);
        crown.rotation.y = Math.PI; // align u=0.25 front panel to face +Z
        crown.position.y = -0.14;
        g.add(crown);

        // Dark interior lining inside cap crown
        const innerCap = new THREE.Mesh(crownGeo, darkInnerMat);
        innerCap.scale.set(0.96, 0.78, 1.04);
        innerCap.position.y = -0.15;
        g.add(innerCap);

        // Top embroidered button
        const button = new THREE.Mesh(new THREE.SphereGeometry(0.082, 20, 14), accentMat);
        button.scale.set(1, 0.55, 1);
        button.position.set(0, 0.57, 0);
        g.add(button);

        // Sweeping curved snapback visor/brim tucked cleanly into brow seam (+Z)
        const brimSegsU = 30;
        const brimSegsV = 12;
        const bPos = [];
        const bIdx = [];
        for (let v = 0; v <= brimSegsV; v++) {
            const vt = v / brimSegsV;
            const z = 0.68 + vt * 0.72;
            const halfW = Math.sqrt(Math.max(0, 1 - vt * vt * 0.42)) * 0.72;
            for (let u = 0; u <= brimSegsU; u++) {
                const ut = u / brimSegsU;
                const ang = (ut - 0.5) * Math.PI * 0.92;
                const x = Math.sin(ang) * halfW;
                const curveZ = z + (Math.cos(ang) - 1) * 0.24 * (1 - vt * 0.2);
                const archY = -0.13 - Math.pow(Math.abs(x) / 0.74, 2) * 0.14 - vt * 0.06;
                bPos.push(x, archY, curveZ);
            }
        }
        for (let v = 0; v < brimSegsV; v++) {
            for (let u = 0; u < brimSegsU; u++) {
                const a = v * (brimSegsU + 1) + u;
                const b = a + (brimSegsU + 1);
                bIdx.push(a, a + 1, b, b, a + 1, b + 1);
            }
        }
        const brimGeo = new THREE.BufferGeometry();
        brimGeo.setAttribute('position', new THREE.Float32BufferAttribute(bPos, 3));
        brimGeo.setIndex(bIdx);
        brimGeo.computeVertexNormals();

        const brimTop = new THREE.Mesh(brimGeo, trimMat);
        g.add(brimTop);
        const brimBottom = new THREE.Mesh(brimGeo, accentMat);
        brimBottom.position.y = -0.025;
        g.add(brimBottom);

        // Rear snapback strap band across back (-Z)
        const strapGeo = new THREE.TorusGeometry(0.84, 0.048, 12, 24, Math.PI * 0.34);
        const strap = new THREE.Mesh(strapGeo, accentMat);
        strap.rotation.set(Math.PI / 2, 0, Math.PI * 1.33);
        strap.position.set(0, -0.09, -0.07);
        strap.scale.set(1.0, 1.07, 1.0);
        g.add(strap);

        // Lower sweatband rim
        const rim = new THREE.Mesh(new THREE.TorusGeometry(0.855, 0.028, 10, 48), trimMat);
        rim.rotation.x = Math.PI / 2;
        rim.scale.set(1.0, 1.07, 1.0);
        rim.position.y = -0.14;
        g.add(rim);

        // Flush spherical-projected Campus Drop crest hugging the 6-panel dome from EVERY angle!
        const capCrestGeo = new THREE.PlaneGeometry(0.50, 0.50, 16, 12);
        const cp = capCrestGeo.attributes.position;
        for (let i = 0; i < cp.count; i++) {
            const x = cp.getX(i);
            const ly = cp.getY(i) * 0.92;
            const yWorld = 0.18 + ly * 0.86;
            const ny = (yWorld - (-0.14)) / (0.86 * 0.82);
            const nx = x / 0.86;
            const inside = Math.max(0.02, 1.0 - nx * nx - ny * ny);
            const zDome = Math.sqrt(inside) * (0.86 * 1.08) + 0.016;
            cp.setXYZ(i, x, yWorld, zDome);
        }
        capCrestGeo.computeVertexNormals();
        g.add(new THREE.Mesh(capCrestGeo, crestMat));

        g.scale.setScalar(1.05);
        g.position.set(0, -0.04, -0.14);
        return g;
    }

    function buildBag() {
        const g = new THREE.Group();

        // Rounded box-gusset canvas tote bag body
        const bagBody = new THREE.Mesh(
            buildTorsoGeo({
                yBot: -0.92,
                yTop: 0.42,
                boxiness: 0.42,
                profileFn: (t) => ({
                    rx: THREE.MathUtils.lerp(0.66, 0.76, t),
                    rz: THREE.MathUtils.lerp(0.28, 0.25, t),
                }),
            }),
            bodyMat
        );
        g.add(bagBody);

        // Closed flat bottom gusset base
        const baseCap = new THREE.Mesh(new THREE.PlaneGeometry(1.24, 0.50), trimMat);
        baseCap.rotation.x = Math.PI / 2;
        baseCap.position.y = -0.915;
        g.add(baseCap);

        // Dark open interior cavity inside tote top
        const innerCavity = new THREE.Mesh(new THREE.PlaneGeometry(1.42, 0.44), darkInnerMat);
        innerCavity.rotation.x = -Math.PI / 2;
        innerCavity.position.y = 0.36;
        g.add(innerCavity);

        // Thick folded top hem rim
        const topRim = new THREE.Mesh(
            buildTorsoGeo({
                yBot: 0.37,
                yTop: 0.44,
                rings: 4,
                boxiness: 0.42,
                profileFn: () => ({ rx: 0.775, rz: 0.26 }),
            }),
            trimMat
        );
        g.add(topRim);

        // Twin continuous arched webbing carry straps anchored front (+Z) & back (-Z)
        [-1, 1].forEach((sz) => {
            const strapCurve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(-0.30, 0.28, sz * 0.265),
                new THREE.Vector3(-0.29, 0.80, sz * 0.23),
                new THREE.Vector3(0.0, 1.12, sz * 0.19),
                new THREE.Vector3(0.29, 0.80, sz * 0.23),
                new THREE.Vector3(0.30, 0.28, sz * 0.265),
            ]);
            const strap = new THREE.Mesh(new THREE.TubeGeometry(strapCurve, 32, 0.042, 10, false), accentMat);
            strap.scale.set(1, 1, 0.52);
            g.add(strap);

            // Stitched anchor tabs on front & back bag face
            [-0.30, 0.30].forEach((ax) => {
                const tab = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.14, 0.025), trimMat);
                tab.position.set(ax, 0.26, sz * 0.265);
                g.add(tab);
            });
        });

        // Razor-sharp 1:1 conformal Campus Drop crest centered on Tote Bag front face
        g.add(buildCurvedCrestMesh(0.68, 0.68, -0.22, 0.285, 0.02));

        g.position.y = -0.02;
        return g;
    }

    const builders = {
        hoodie: buildHoodie,
        jersey: buildJersey,
        tshirt: buildTshirt,
        cap: buildCap,
        bag: buildBag,
    };

    const pivotGroup = new THREE.Group();
    scene.add(pivotGroup);

    let activeModel = null;
    let targetScale = 1;

    function loadGarment(type) {
        const key = builders[type] ? type : 'hoodie';
        currentGarment = key;
        if (activeModel) {
            pivotGroup.remove(activeModel);
        }
        activeModel = builders[key]();
        pivotGroup.add(activeModel);
        pivotGroup.scale.setScalar(0.84);
        targetScale = 1;
        refreshActiveTexture();
    }

    loadGarment('hoodie');

    // Theme adaptation
    function applyTheme(isDark) {
        hemiLight.intensity = isDark ? 0.52 : 0.62;
        keyLight.intensity = isDark ? 1.6 : 1.5;
        haloMat1.opacity = isDark ? 0.56 : 0.40;
        haloMat2.opacity = isDark ? 0.34 : 0.22;
        motesMat.opacity = isDark ? 0.65 : 0.38;
    }
    applyTheme(document.documentElement.classList.contains('dark'));
    const onThemeChange = (e) => applyTheme(Boolean(e?.detail?.isDark));
    window.addEventListener('theme-changed', onThemeChange);

    // ---------------------------------------------------------
    // Genuine Smooth 360° Free Orbit Controls
    // ---------------------------------------------------------
    let targetRotY = 0;
    let targetRotX = 0.06;
    let targetCamZ = baseCameraZ;
    let isDragging = false;
    let autoRotate = true;
    let prevX = 0;
    let prevY = 0;
    let lastBroadcast = '';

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
        if (token !== lastBroadcast) {
            lastBroadcast = token;
            window.dispatchEvent(new CustomEvent('hero-view-changed', { detail: { side, deg } }));
        }
    }

    const onMouseDown = (e) => { isDragging = true; prevX = e.clientX; prevY = e.clientY; };
    const onMouseUp = () => { isDragging = false; };
    const onMouseMove = (e) => {
        if (!isDragging) return;
        autoRotate = false;
        targetRotY += (e.clientX - prevX) * 0.012;
        targetRotX = clamp(targetRotX + (e.clientY - prevY) * 0.006, -0.55, 0.55);
        prevX = e.clientX;
        prevY = e.clientY;
    };
    const onWheel = (e) => {
        e.preventDefault();
        targetCamZ = clamp(targetCamZ + e.deltaY * 0.0022, 3.3, 6.8);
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
            targetRotY += (e.touches[0].clientX - prevX) * 0.012;
            targetRotX = clamp(targetRotX + (e.touches[0].clientY - prevY) * 0.006, -0.55, 0.55);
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
        currentC1 = c1 || '#1f2937';
        currentC2 = c2 || c1 || '#0f172a';
        if (acc) {
            currentAcc = acc;
            haloMat1.color.set(acc);
        }
        refreshActiveTexture();
    };

    window.setHeroGarmentType = (type) => {
        loadGarment(type);
    };

    window.setHeroView = (view, instant = false) => {
        autoRotate = false;
        let goal = 0;
        if (view === 'side' || view === 'right') goal = Math.PI * 0.5;
        else if (view === 'left') goal = Math.PI * 1.5;
        else if (view === 'back') goal = Math.PI;
        else goal = 0;

        targetRotY = nearestAngle(targetRotY, goal);
        targetRotX = view === 'side' ? 0.04 : 0.06;
        if (instant) {
            pivotGroup.rotation.y = targetRotY;
            pivotGroup.rotation.x = targetRotX;
            broadcastAngle(targetRotY);
        }
    };

    window.resetHero3DView = () => {
        targetRotY = nearestAngle(targetRotY, 0);
        targetRotX = 0.06;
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
            targetRotY += 0.0082; // crisp visible 360° real-time rotation (~13s/rev)
        }

        const s = pivotGroup.scale.x + (targetScale - pivotGroup.scale.x) * 0.12;
        pivotGroup.scale.setScalar(s);
        pivotGroup.position.y = Math.sin(t * 1.45) * 0.05;
        pivotGroup.rotation.y += (targetRotY - pivotGroup.rotation.y) * 0.10;
        pivotGroup.rotation.x += (targetRotX - pivotGroup.rotation.x) * 0.10;

        camera.position.z += (targetCamZ - camera.position.z) * 0.085;
        halo1.rotation.z = pivotGroup.rotation.y;
        halo2.rotation.z = -pivotGroup.rotation.y * 0.5;

        const pAttr = motesGeo.attributes.position;
        for (let i = 0; i < moteCount; i++) {
            pAttr.array[i * 3 + 1] -= mVel[i];
            if (pAttr.array[i * 3 + 1] < -1.65) {
                pAttr.array[i * 3 + 1] = 1.65;
            }
        }
        pAttr.needsUpdate = true;

        broadcastAngle(pivotGroup.rotation.y);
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
        pmrem.dispose();
        envTex.dispose();
        renderer.dispose();
    };
}
