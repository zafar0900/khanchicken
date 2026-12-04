import * as THREE from 'three';

const vertexShader = /* glsl */ `
    uniform float uTime;
    uniform float uProgress;
    uniform float uScatter;
    uniform float uSize;
    uniform float uPixelRatio;
    uniform vec2 uMouse;

    attribute vec3 aStart;
    attribute vec3 aColor;
    attribute float aRandom;
    attribute float aAlpha;

    varying vec3 vColor;
    varying float vAlpha;

    void main() {
        // Each particle starts a little later than the last, so the logo builds up in waves
        float progress = clamp((uProgress - aRandom * 0.45) / 0.55, 0.0, 1.0);
        progress = progress * progress * (3.0 - 2.0 * progress);

        vec3 pos = mix(aStart, position, progress);
        pos = mix(pos, aStart * 1.4, uScatter);

        pos.z += sin(uTime * 1.6 + position.x * 1.8 + position.y * 1.2) * 0.05;
        pos.x += sin(uTime * 0.8 + aRandom * 20.0) * 0.012;

        vec2 offset = pos.xy - uMouse;
        float dist = length(offset);
        float push = smoothstep(1.1, 0.0, dist);
        pos.xy += normalize(offset + 0.0001) * push * 0.55;
        pos.z += push * 0.8;

        vec4 mvPosition = modelViewMatrix * vec4(pos, 1.0);
        gl_Position = projectionMatrix * mvPosition;
        gl_PointSize = uSize * uPixelRatio * (0.6 + aRandom * 0.8) / -mvPosition.z;

        float sweep = smoothstep(0.35, 0.0, abs(position.x + position.y * 0.4 - (mod(uTime * 1.4, 9.0) - 4.5)));
        vColor = mix(aColor, vec3(1.0, 0.86, 0.6), sweep * 0.6 * progress);
        vAlpha = aAlpha * mix(0.35, 1.0, progress);
    }
`;

const fragmentShader = /* glsl */ `
    varying vec3 vColor;
    varying float vAlpha;

    void main() {
        float d = length(gl_PointCoord - 0.5);
        if (d > 0.5) discard;
        gl_FragColor = vec4(vColor, smoothstep(0.5, 0.15, d) * vAlpha);
    }
`;

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = reject;
        image.src = src;
    });
}

function sampleLogo(image, worldWidth, step, dark) {
    const canvas = document.createElement('canvas');
    canvas.width = image.naturalWidth;
    canvas.height = image.naturalHeight;

    const ctx = canvas.getContext('2d');
    ctx.drawImage(image, 0, 0);
    const { data, width, height } = ctx.getImageData(0, 0, canvas.width, canvas.height);

    const scale = worldWidth / width;
    const points = [];

    for (let y = 0; y < height; y += step) {
        for (let x = 0; x < width; x += step) {
            const i = (y * width + x) * 4;
            const [r, g, b, a] = [data[i], data[i + 1], data[i + 2], data[i + 3]];

            // Skip transparent pixels and the white background around the mark
            if (a < 128 || (r > 225 && g > 225 && b > 225)) continue;

            // The navy parts would vanish on a navy background, so draw them in cream instead
            const isNavy = b >= r;

            points.push({
                x: (x - width / 2) * scale,
                y: -(y - height / 2) * scale,
                color: dark && isNavy ? [1, 0.96, 0.9] : [r / 255, g / 255, b / 255],
            });
        }
    }

    return points;
}

function randomInSphere(min, max) {
    const direction = new THREE.Vector3().randomDirection();
    return direction.multiplyScalar(min + Math.random() * (max - min));
}

export function createLogoParticles(canvas, { logo, dust = 350, dark = false } = {}) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
    camera.position.z = 9;

    const group = new THREE.Group();
    scene.add(group);

    const uniforms = {
        uTime: { value: 0 },
        uProgress: { value: reduceMotion ? 1 : 0 },
        uScatter: { value: 0 },
        uSize: { value: 40 },
        uPixelRatio: { value: renderer.getPixelRatio() },
        uMouse: { value: new THREE.Vector2(99, 99) },
    };

    const ready = loadImage(logo).then((image) => {
        const step = window.innerWidth < 768 ? 4 : 3;
        const points = sampleLogo(image, 4.8, step, dark);
        const dustColors = [[0.97, 0.58, 0.11], dark ? [1, 0.96, 0.9] : [0.07, 0.23, 0.39], [0.88, 0.23, 0.24]];
        const total = points.length + dust;

        const position = new Float32Array(total * 3);
        const start = new Float32Array(total * 3);
        const color = new Float32Array(total * 3);
        const random = new Float32Array(total);
        const alpha = new Float32Array(total);

        for (let i = 0; i < total; i++) {
            const isDust = i >= points.length;
            const target = isDust
                ? randomInSphere(2.8, 5.5).setZ(-1 - Math.random() * 3)
                : new THREE.Vector3(points[i].x, points[i].y, (Math.random() - 0.5) * 0.08);
            const from = randomInSphere(5, 10);

            position.set([target.x, target.y, target.z], i * 3);
            start.set([from.x, from.y, from.z], i * 3);
            color.set(isDust ? dustColors[i % 3] : points[i].color, i * 3);
            random[i] = Math.random();
            alpha[i] = isDust ? 0.35 : 1;
        }

        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.BufferAttribute(position, 3));
        geometry.setAttribute('aStart', new THREE.BufferAttribute(start, 3));
        geometry.setAttribute('aColor', new THREE.BufferAttribute(color, 3));
        geometry.setAttribute('aRandom', new THREE.BufferAttribute(random, 1));
        geometry.setAttribute('aAlpha', new THREE.BufferAttribute(alpha, 1));

        const material = new THREE.ShaderMaterial({
            vertexShader,
            fragmentShader,
            uniforms,
            transparent: true,
            depthWrite: false,
        });

        group.add(new THREE.Points(geometry, material));
    });

    const mouseTarget = new THREE.Vector2(99, 99);
    const tilt = { x: 0, y: 0 };
    const ray = new THREE.Vector3();

    const onPointerMove = (event) => {
        const box = canvas.getBoundingClientRect();
        const x = ((event.clientX - box.left) / box.width) * 2 - 1;
        const y = -((event.clientY - box.top) / box.height) * 2 + 1;

        tilt.x = x;
        tilt.y = y;

        // Project the pointer onto the z = 0 plane the logo sits on
        ray.set(x, y, 0.5).unproject(camera).sub(camera.position).normalize();
        const distance = -camera.position.z / ray.z;
        mouseTarget.set(
            (camera.position.x + ray.x * distance - group.position.x) / group.scale.x,
            (camera.position.y + ray.y * distance - group.position.y) / group.scale.y,
        );
    };
    const onPointerLeave = () => mouseTarget.set(99, 99);

    window.addEventListener('pointermove', onPointerMove);
    document.documentElement.addEventListener('pointerleave', onPointerLeave);

    const resize = () => {
        const { clientWidth, clientHeight } = canvas.parentElement;
        renderer.setSize(clientWidth, clientHeight, false);
        camera.aspect = clientWidth / clientHeight;
        camera.position.z = camera.aspect < 0.85 ? 9 / camera.aspect * 0.85 : 9;
        camera.updateProjectionMatrix();
    };
    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(canvas.parentElement);
    resize();

    let visible = true;
    const visibilityObserver = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
    });
    visibilityObserver.observe(canvas);

    const clock = new THREE.Clock();

    renderer.setAnimationLoop(() => {
        if (!visible) return;

        uniforms.uTime.value = reduceMotion ? 0 : clock.getElapsedTime();

        // Snap when the pointer enters or leaves, otherwise the push would sweep across the logo
        if (mouseTarget.x === 99 || uniforms.uMouse.value.x === 99) {
            uniforms.uMouse.value.copy(mouseTarget);
        } else {
            uniforms.uMouse.value.lerp(mouseTarget, 0.12);
        }

        group.rotation.y += (tilt.x * 0.18 - group.rotation.y) * 0.04;
        group.rotation.x += (-tilt.y * 0.12 - group.rotation.x) * 0.04;

        renderer.render(scene, camera);
    });

    return {
        group,
        uniforms,
        ready,
        destroy() {
            renderer.setAnimationLoop(null);
            window.removeEventListener('pointermove', onPointerMove);
            document.documentElement.removeEventListener('pointerleave', onPointerLeave);
            resizeObserver.disconnect();
            visibilityObserver.disconnect();
            renderer.dispose();
        },
    };
}
