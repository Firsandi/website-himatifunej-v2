import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

function createSoftShadowTexture() {
    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const grad = ctx.createRadialGradient(size / 2, size / 2, size * 0.05, size / 2, size / 2, size * 0.48);
    grad.addColorStop(0, 'rgba(1, 48, 73, 0.24)');
    grad.addColorStop(0.55, 'rgba(1, 48, 73, 0.10)');
    grad.addColorStop(1, 'rgba(1, 48, 73, 0.0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, size, size);
    const tex = new THREE.CanvasTexture(canvas);
    tex.needsUpdate = true;
    return tex;
}

export function mountIthings3DViewer(container, modelUrl, callbacks = {}) {
    if (!container || !modelUrl) return null;

    // Clean any previous canvas
    container.innerHTML = '';

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
    } catch (err) {
        if (callbacks.onError) callbacks.onError('Browser tidak mendukung WebGL untuk pratinjau 3D.');
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.94;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const width = Math.max(container.clientWidth || 360, 200);
    const height = Math.max(container.clientHeight || 360, 200);
    renderer.setSize(width, height, false);
    renderer.domElement.style.width = '100%';
    renderer.domElement.style.height = '100%';
    renderer.domElement.style.display = 'block';
    renderer.domElement.style.touchAction = 'none';
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();

    // Studio environment lighting (balanced for rich fabric contrast, never washed out)
    const pmrem = new THREE.PMREMGenerator(renderer);
    const envTex = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = envTex;
    scene.environmentIntensity = 0.42;

    const hemiLight = new THREE.HemisphereLight(0xfff7ed, 0x1e293b, 0.55);
    scene.add(hemiLight);

    const keyLight = new THREE.DirectionalLight(0xfff5e6, 1.35);
    keyLight.position.set(2.2, 3.0, 2.8);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xdbeafe, 0.45);
    fillLight.position.set(-2.6, 1.2, 1.2);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0xfffbeb, 0.65);
    rimLight.position.set(0.0, 2.0, -3.0);
    scene.add(rimLight);

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.05, 50);
    const defaultDist = 2.05;
    camera.position.set(0.28, 0.14, defaultDist);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.07;
    controls.enablePan = false;
    controls.minDistance = 1.15;
    controls.maxDistance = 3.2;
    controls.minPolarAngle = Math.PI * 0.22;
    controls.maxPolarAngle = Math.PI * 0.76;
    controls.autoRotate = true;
    controls.autoRotateSpeed = 1.6;
    controls.target.set(0, 0, 0);

    // Subtle soft ground shadow
    const shadowGeo = new THREE.PlaneGeometry(1.35, 1.35);
    const shadowMat = new THREE.MeshBasicMaterial({
        map: createSoftShadowTexture(),
        transparent: true,
        depthWrite: false,
    });
    const shadowMesh = new THREE.Mesh(shadowGeo, shadowMat);
    shadowMesh.rotation.x = -Math.PI / 2;
    shadowMesh.position.y = -0.52;
    scene.add(shadowMesh);

    // Camera transition state
    let targetCamPos = null;
    let modelGroup = null;
    let disposed = false;
    let rafId = null;

    const loader = new GLTFLoader();
    loader.load(
        modelUrl,
        (gltf) => {
            if (disposed) return;

            const root = gltf.scene;
            const maxAniso = renderer.capabilities.getMaxAnisotropy();
            root.traverse((obj) => {
                if (obj.isMesh) {
                    obj.castShadow = true;
                    obj.receiveShadow = true;
                    const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
                    mats.forEach((m) => {
                        if (m?.map) m.map.anisotropy = maxAniso;
                        if (m?.normalMap) m.normalMap.anisotropy = maxAniso;
                    });
                }
            });
            // Normalize size & center model nicely
            const box = new THREE.Box3().setFromObject(root);
            const size = new THREE.Vector3();
            const center = new THREE.Vector3();
            box.getSize(size);
            box.getCenter(center);

            const maxDim = Math.max(size.x, size.y, size.z) || 1;
            const scale = 1.08 / maxDim;
            root.scale.setScalar(scale);

            root.position.sub(center.multiplyScalar(scale));
            root.position.y += 0.02;

            // Place shadow neatly beneath lowest point
            const scaledBox = new THREE.Box3().setFromObject(root);
            shadowMesh.position.y = scaledBox.min.y - 0.06;

            modelGroup = new THREE.Group();
            modelGroup.add(root);
            scene.add(modelGroup);

            if (callbacks.onLoaded) callbacks.onLoaded();
        },
        undefined,
        () => {
            if (disposed) return;
            if (callbacks.onError) callbacks.onError('Gagal memuat model 3D. Silakan coba lagi.');
        }
    );

    const stopAutoRotateOnInteract = () => {
        targetCamPos = null;
    };
    controls.addEventListener('start', stopAutoRotateOnInteract);

    const resizeObserver = new ResizeObserver(() => {
        if (disposed) return;
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (w > 0 && h > 0) {
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h, false);
        }
    });
    resizeObserver.observe(container);

    const clock = new THREE.Clock();

    function animate() {
        if (disposed) return;
        rafId = requestAnimationFrame(animate);

        const elapsed = clock.getElapsedTime();
        if (modelGroup) {
            // Very subtle studio float
            modelGroup.position.y = Math.sin(elapsed * 1.4) * 0.008;
        }

        if (targetCamPos) {
            camera.position.lerp(targetCamPos, 0.12);
            if (camera.position.distanceTo(targetCamPos) < 0.015) {
                camera.position.copy(targetCamPos);
                targetCamPos = null;
            }
        }

        controls.update();
        renderer.render(scene, camera);
    }
    animate();

    function setView(preset) {
        const dist = Math.min(Math.max(camera.position.length(), 1.65), 2.35);
        controls.autoRotate = false;
        if (callbacks.onAutoRotateChange) callbacks.onAutoRotateChange(false);

        switch (preset) {
            case 'front':
                targetCamPos = new THREE.Vector3(0, 0.08, dist);
                break;
            case 'back':
                targetCamPos = new THREE.Vector3(0, 0.08, -dist);
                break;
            case 'right':
                targetCamPos = new THREE.Vector3(-dist, 0.08, 0.08);
                break;
            case 'left':
                targetCamPos = new THREE.Vector3(dist, 0.08, 0.08);
                break;
            default:
                targetCamPos = new THREE.Vector3(0.28, 0.14, defaultDist);
                break;
        }
    }

    function setAutoRotate(enabled) {
        controls.autoRotate = Boolean(enabled);
        if (enabled) targetCamPos = null;
    }

    function dispose() {
        disposed = true;
        if (rafId) cancelAnimationFrame(rafId);
        resizeObserver.disconnect();
        controls.removeEventListener('start', stopAutoRotateOnInteract);
        controls.dispose();
        pmrem.dispose();
        envTex.dispose();
        shadowGeo.dispose();
        shadowMat.map?.dispose();
        shadowMat.dispose();
        renderer.dispose();
        container.innerHTML = '';
    }

    return { setView, setAutoRotate, dispose };
}

window.mountIthings3DViewer = mountIthings3DViewer;
