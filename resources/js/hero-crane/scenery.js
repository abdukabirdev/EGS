import * as THREE from 'three';
import { canvasTexture, random } from './kit.js';
import { WATER, quay } from './port.js';

/**
 * The world round the port and the airfield at the end of a day: the sky with the low sun in the west, the stars that come
 * out, the bay that mirrors the sky, the shore, two ranges of mountains inland and the city with its lit windows.
 *
 * The time of day lives in the uniforms of `sky`, shared by the sky, the water and the light probe of the stage
 * (see setTime in ./stage.js); colours are linear.
 */
export const sky = {
    sunDirection: { value: new THREE.Vector3(-0.95, 0.12, -0.3).normalize() },
    skyZenith: { value: new THREE.Color() },
    skyHorizon: { value: new THREE.Color() },
    skyGlow: { value: new THREE.Color() },
    skySun: { value: new THREE.Color() },
};

/** The colour of the sky in a direction: a gradient from the haze to the zenith, the warm band under the sun and the sun itself. */
const SKY = /* glsl */ `
    uniform vec3 sunDirection;
    uniform vec3 skyZenith;
    uniform vec3 skyHorizon;
    uniform vec3 skyGlow;
    uniform vec3 skySun;

    vec3 skyColor(vec3 direction) {
        float height = max(direction.y, 0.0);
        vec3 colour = mix(skyHorizon, skyZenith, pow(height, 0.42));
        float facing = dot(normalize(direction.xz + vec2(1e-5)), normalize(sunDirection.xz)) * 0.5 + 0.5;
        colour = mix(colour, skyGlow, exp(-height * 5.5) * pow(facing, 2.6));
        float toSun = max(dot(direction, sunDirection), 0.0);
        colour += skySun * (pow(toSun, 14.0) * 0.1 + pow(toSun, 380.0) * 0.6 + smoothstep(0.99955, 0.99972, toSun) * 10.0);

        return colour;
    }
`;

export function createScenery() {
    const group = new THREE.Group();
    const dome = createDome();
    const stars = createStars();
    const water = createWater();
    const mountains = createMountains();
    const city = createCity();

    const inland = createInland();
    group.add(dome, stars, water.mesh, mountains.group, city.group, createLand(), inland);

    return {
        group,
        windows: city.material,
        water: water.mesh,
        inland,
        /** A copy of the sky alone, for the light probe that lights and mirrors the scene. */
        probe() {
            const scene = new THREE.Scene();
            scene.add(createDome());

            return scene;
        },
        /**
         * Keeps the sky and the stars round the camera, moves the ripples on (time in seconds), and lets the stars come out
         * and the mountains darken as night falls (0 daylight, 1 the blue hour).
         */
        update(camera, time, dusk, fog) {
            dome.position.copy(camera.position);
            stars.position.copy(camera.position);
            stars.material.opacity = THREE.MathUtils.smoothstep(dusk, 0.45, 1) * 0.9;
            stars.visible = stars.material.opacity > 0.01;
            water.flow(time);
            mountains.tint(fog, dusk);
        },
    };
}

function createDome() {
    const material = new THREE.ShaderMaterial({
        uniforms: sky,
        vertexShader: /* glsl */ `
            varying vec3 vDirection;

            void main() {
                vDirection = position;
                vec4 clip = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                // On the far plane, behind everything else.
                gl_Position = clip.xyww;
                gl_Position.z *= 0.99999;
            }
        `,
        fragmentShader: /* glsl */ `
            ${SKY}
            varying vec3 vDirection;

            void main() {
                gl_FragColor = vec4(skyColor(normalize(vDirection)), 1.0);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }
        `,
        side: THREE.BackSide,
        depthWrite: false,
    });

    const dome = new THREE.Mesh(new THREE.SphereGeometry(100, 48, 24), material);
    dome.frustumCulled = false;
    dome.renderOrder = -2;

    return dome;
}

function createStars() {
    const next = random(101);
    const count = 1400;
    const positions = new Float32Array(count * 3);
    const colors = new Float32Array(count * 3);

    for (let index = 0; index < count; index++) {
        const y = 0.07 + 0.93 * next();
        const angle = next() * Math.PI * 2;
        const across = Math.sqrt(1 - y * y);
        const shade = 0.2 + 0.8 * next() ** 3;
        positions.set([Math.cos(angle) * across * 9000, y * 9000, Math.sin(angle) * across * 9000], index * 3);
        colors.set([shade * 0.92, shade * 0.95, shade], index * 3);
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));

    const stars = new THREE.Points(geometry, new THREE.PointsMaterial({
        size: 1.6,
        sizeAttenuation: false,
        vertexColors: true,
        transparent: true,
        opacity: 0,
        depthWrite: false,
        fog: false,
        blending: THREE.AdditiveBlending,
    }));
    stars.frustumCulled = false;
    stars.renderOrder = -1;

    return stars;
}

/**
 * A tiling normal map of small waves: a sum of waves whose wave numbers fit the tile, so its edges meet.
 */
function waveNormals(size = 256) {
    const next = random(41);
    const waves = Array.from({ length: 16 }, () => {
        const angle = next() * Math.PI * 2;
        const number = 2 + Math.floor(next() * 10);

        return {
            kx: Math.round(Math.cos(angle) * number),
            ky: Math.round(Math.sin(angle) * number),
            amplitude: (0.4 + next()) / number,
            phase: next() * Math.PI * 2,
        };
    });
    const heights = new Float32Array(size * size);

    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            let height = 0;

            for (const wave of waves) {
                height += wave.amplitude * Math.sin(((wave.kx * x + wave.ky * y) / size) * Math.PI * 2 + wave.phase);
            }

            heights[y * size + x] = height;
        }
    }

    const texture = canvasTexture(size, size, (context) => {
        const image = context.createImageData(size, size);
        const at = (x, y) => heights[((y + size) % size) * size + ((x + size) % size)];

        for (let y = 0; y < size; y++) {
            for (let x = 0; x < size; x++) {
                const dx = (at(x + 1, y) - at(x - 1, y)) * 6;
                const dy = (at(x, y + 1) - at(x, y - 1)) * 6;
                const length = Math.hypot(dx, dy, 1);
                const index = (y * size + x) * 4;
                image.data[index] = (-dx / length * 0.5 + 0.5) * 255;
                image.data[index + 1] = (-dy / length * 0.5 + 0.5) * 255;
                image.data[index + 2] = (1 / length * 0.5 + 0.5) * 255;
                image.data[index + 3] = 255;
            }
        }

        context.putImageData(image, 0, 0);
    });
    texture.colorSpace = THREE.NoColorSpace;
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;

    return texture;
}

/**
 * The bay: deep water that mirrors the sky, the more the flatter one looks across it, with three layers of ripples drifting
 * over each other and a path of glitter under the sun. The reflection is the sky's own colour, worked out per pixel,
 * so the water follows the evening without a mirror pass.
 */
function createWater() {
    const uniforms = {
        ...THREE.UniformsUtils.clone(THREE.UniformsLib.fog),
        ...sky,
        normalMap: { value: waveNormals() },
        time: { value: 0 },
        deep: { value: new THREE.Color(0x0a2a44) },
    };

    const material = new THREE.ShaderMaterial({
        uniforms,
        vertexShader: /* glsl */ `
            #include <fog_pars_vertex>
            varying vec3 vWorld;

            void main() {
                vec4 world = modelMatrix * vec4(position, 1.0);
                vWorld = world.xyz;
                vec4 mvPosition = viewMatrix * world;
                gl_Position = projectionMatrix * mvPosition;
                #include <fog_vertex>
            }
        `,
        fragmentShader: /* glsl */ `
            #include <fog_pars_fragment>
            ${SKY}
            uniform sampler2D normalMap;
            uniform float time;
            uniform vec3 deep;
            varying vec3 vWorld;

            vec2 ripple(vec2 uv) {
                return texture2D(normalMap, uv).xy * 2.0 - 1.0;
            }

            void main() {
                vec2 place = vWorld.xz;
                vec2 slope = ripple(place / 44.0 + vec2(time * 0.009, time * 0.005))
                    + ripple(place / 19.0 + vec2(-time * 0.008, time * 0.01)) * 0.45
                    + ripple(place / 260.0 + vec2(time * 0.0015, -time * 0.002)) * 0.9;
                vec3 toEye = cameraPosition - vWorld;
                float distance = length(toEye);
                vec3 view = toEye / distance;
                // Far off the ripples blur into a smooth sheen.
                float calm = clamp(distance / 2200.0, 0.0, 0.88);
                vec3 normal = normalize(vec3(slope.x * 0.065 * (1.0 - calm), 1.0, slope.y * 0.065 * (1.0 - calm)));
                vec3 mirrored = reflect(-view, normal);
                mirrored.y = abs(mirrored.y);
                float fresnel = 0.03 + 0.97 * pow(1.0 - max(dot(normal, view), 0.0), 5.0);
                vec3 colour = mix(deep * (0.35 + skyZenith * 1.6), skyColor(mirrored), fresnel);
                colour += skySun * pow(max(dot(mirrored, sunDirection), 0.0), 260.0) * 2.5;
                gl_FragColor = vec4(colour, 1.0);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
                #include <fog_fragment>
            }
        `,
        fog: true,
    });

    const mesh = new THREE.Mesh(new THREE.PlaneGeometry(16000, 9200).rotateX(-Math.PI / 2).translate(0, WATER, -4600 + 200), material);

    return {
        mesh,
        flow(time) {
            uniforms.time.value = time;
        },
    };
}

/**
 * The land round the port and the airfield, from the shore to the mountains, and the rocks of the shore outside the quay.
 */
function createLand() {
    const group = new THREE.Group();
    const land = new THREE.Mesh(
        new THREE.PlaneGeometry(16000, 7000).rotateX(-Math.PI / 2).translate(0, -0.06, 3500),
        new THREE.MeshStandardMaterial({ color: 0x2a2e23, roughness: 1 }),
    );
    land.receiveShadow = true;
    group.add(land);

    const rocks = new THREE.MeshStandardMaterial({ color: 0x4a4641, roughness: 1 });

    for (const [from, to] of [[-8000, quay.from], [quay.to, 8000]]) {
        const slope = new THREE.Mesh(new THREE.PlaneGeometry(to - from, 9).rotateX(-Math.PI / 2 + 0.34).translate((from + to) / 2, WATER / 2 - 0.4, -3.6), rocks);
        slope.receiveShadow = true;
        group.add(slope);
    }

    return group;
}

/**
 * The land where the bay is, for Tashkent, which is far from any sea: hidden until the stage hides the water.
 */
function createInland() {
    const inland = new THREE.Mesh(
        new THREE.PlaneGeometry(16000, 9000).rotateX(-Math.PI / 2).translate(0, -0.06, -4500),
        new THREE.MeshStandardMaterial({ color: 0x2a2e23, roughness: 1 }),
    );
    inland.receiveShadow = true;
    inland.visible = false;

    return inland;
}

/**
 * Two ranges of mountains inland, far behind the port: silhouettes that take the colour of the haze, the nearer one darker,
 * with the snow on the highest peaks catching the last light.
 */
function createMountains() {
    const group = new THREE.Group();
    const ranges = [
        { radius: 3400, base: 30, height: 190, seed: 5, span: 1.8, shade: 0.55, snowLine: 2 },
        { radius: 5600, base: 90, height: 470, seed: 9, span: 2.1, shade: 0.75, snowLine: 0.66 },
    ].map(({ radius, base, height, seed, span, shade, snowLine }) => {
        const next = random(seed);
        // Folded sine waves make sharp crests and soft valleys; each octave is finer and lower.
        const octaves = Array.from({ length: 6 }, (_, index) => ({ frequency: (3 + next() * 2) * 2.1 ** index, phase: next() * 6.3, amplitude: 0.55 ** index }));
        const total = octaves.reduce((sum, octave) => sum + octave.amplitude, 0);
        const segments = 720;
        const positions = [];
        const colors = [];
        const indices = [];

        for (let index = 0; index <= segments; index++) {
            const angle = -span + (index / segments) * span * 2;
            let rise = 0;

            for (const octave of octaves) {
                rise += octave.amplitude * (1 - Math.abs(Math.sin(angle * octave.frequency + octave.phase))) ** 1.6;
            }

            rise /= total;
            // The ranges sink into the plain at both ends.
            const ends = Math.min(1, (span - Math.abs(angle)) / 0.4);
            const share = Math.max(0, rise * 1.6 - 0.25) * ends;
            const top = (base + height * share) * ends;
            const x = Math.sin(angle) * radius;
            const z = Math.cos(angle) * radius;
            const snow = share > snowLine ? 1.45 : 1;
            positions.push(x, -60, z, x, top, z);
            colors.push(shade * 0.8, shade * 0.8, shade * 0.84, shade * snow, shade * snow, shade * snow * 1.03);

            if (index < segments) {
                const a = index * 2;
                indices.push(a, a + 1, a + 2, a + 1, a + 3, a + 2);
            }
        }

        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
        geometry.setAttribute('color', new THREE.Float32BufferAttribute(colors, 3));
        geometry.setIndex(indices);

        const mesh = new THREE.Mesh(geometry, new THREE.MeshBasicMaterial({ vertexColors: true, fog: false, side: THREE.DoubleSide }));
        mesh.renderOrder = -1;
        group.add(mesh);

        return mesh;
    });

    return {
        group,
        /** The haze colour, darkened towards the zenith as the evening comes. */
        tint(fog, dusk) {
            ranges.forEach((mesh, index) => {
                mesh.material.color.copy(fog).lerp(sky.skyZenith.value, (index ? 0.4 : 0.62) + dusk * 0.15);
            });
        },
    };
}

/**
 * The city inland: blocks of houses and towers with about a third of their windows lit, one material for all of them.
 */
function createCity() {
    const next = random(57);
    const draw = (lit) => canvasTexture(128, 128, (context, size) => {
        context.fillStyle = lit ? '#000000' : '#5a606a';
        context.fillRect(0, 0, size, size);

        for (let row = 0; row < 8; row++) {
            for (let column = 0; column < 8; column++) {
                const on = next() < 0.36;
                context.fillStyle = lit ? (on ? (next() < 0.75 ? '#ffc98a' : '#d8e6ff') : '#000000') : '#2a3038';
                context.fillRect(column * 16 + 4, row * 16 + 5, 8, 7);
            }
        }
    });
    const walls = draw(false);
    const lights = draw(true);

    for (const texture of [walls, lights]) {
        texture.wrapS = THREE.RepeatWrapping;
        texture.wrapT = THREE.RepeatWrapping;
    }

    const material = new THREE.MeshStandardMaterial({ map: walls, emissiveMap: lights, emissive: 0xffffff, emissiveIntensity: 0.2, roughness: 0.85 });

    // Five kinds of building, all with their windows 3.2 m apart, so the instances need no stretching.
    const kinds = [[24, 54, 24], [26, 83, 26], [30, 38, 28], [36, 24, 22], [44, 12, 30]].map(([width, height, depth]) => {
        const geometry = new THREE.BoxGeometry(width, height, depth).translate(0, height / 2, 0);
        const uv = geometry.attributes.uv;
        const normal = geometry.attributes.normal;

        for (let index = 0; index < uv.count; index++) {
            const across = Math.abs(normal.getX(index)) > 0.5 ? depth : width;
            const flat = Math.abs(normal.getY(index)) > 0.5;
            uv.setXY(index, flat ? 0.01 : uv.getX(index) * across / 25.6, flat ? 0.01 : uv.getY(index) * height / 25.6);
        }

        return { geometry, spots: [] };
    });

    // Not on the port, its road, the airfield and the clear zone round the runway, where the camera flies with the plane.
    const free = (x, z) => z > 480 || (x > 380 && z > 400);

    for (let index = 0; index < 2400 && kinds.reduce((sum, kind) => sum + kind.spots.length, 0) < 520; index++) {
        const x = -2200 + next() * 4600;
        const z = 330 + next() * 1400;

        if (! free(x, z)) {
            continue;
        }

        const downtown = Math.hypot(x - 700, z - 900) < 420;
        const kind = kinds[downtown ? Math.floor(next() * 3) : 2 + Math.floor(next() * 3)];
        kind.spots.push([x, z, next() < 0.5 ? 0 : Math.PI / 2]);
    }

    const group = new THREE.Group();
    const matrix = new THREE.Matrix4();
    const rotation = new THREE.Quaternion();
    const up = new THREE.Vector3(0, 1, 0);

    for (const kind of kinds) {
        const mesh = new THREE.InstancedMesh(kind.geometry, material, kind.spots.length);

        kind.spots.forEach(([x, z, angle], index) => {
            rotation.setFromAxisAngle(up, angle);
            matrix.compose(new THREE.Vector3(x, 0, z), rotation, new THREE.Vector3(1, 1, 1));
            mesh.setMatrixAt(index, matrix);
        });

        mesh.computeBoundingSphere();
        group.add(mesh);
    }

    return { group, material };
}
