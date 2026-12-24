import * as THREE from 'three';
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { BOX, DECK, PITCH } from './measures.js';

/**
 * The 3D set of the page: one blue box and the machines that take turns under it. The models come from Blender
 * (resources/blender/multimodal), in metres and at real size; +x is forward, y = 0 is the ground.
 *
 * The world knows nothing about the scroll. It holds a plain `state`, which the story tweens (see ./story.js), and `apply`
 * puts everything in its place. The canvas is transparent: the colour of the room and the big words lie under it.
 */

const SLEEPERS = 1.0866;
const NEIGHBOURS = [-2, -1, 1, 2, 3];
const PAINT = ['#8f3b2c', '#c9ccc9', '#2f6e6a', '#a6482f', '#5d6a75'];
const RAD = Math.PI / 180;

/** Everything that moves. Angles are in degrees, lengths in metres, shares run from 0 to 1. */
export function createState() {
    return {
        cam: { az: 0, el: 5, dist: 36, x: 0, y: 0, z: 0, fov: 30, sx: 0, sy: 0, roll: 0 },
        box: { x: 0, y: 0, z: 0, yaw: 0, sway: 1 },
        open: { roof: 0, near: 0, doors: 0, letters: 0 },
        crane: { on: 1, lift: 0 },
        truck: { on: 1, run: 0, lamps: 0, dip: 0 },
        train: { on: 0, x: 0, run: 0, second: 0 },
        plane: { on: 0, x: 0, y: 0, z: 0, pitch: 0, bank: 0 },
        light: { az: -36, el: 46, power: 2.7, warm: 0, sky: 1, env: 1, dusk: 0, shade: 0.34 },
        dims: 0,
    };
}

/** Load the models and their textures; `onProgress` gets the loaded share. */
export async function loadAssets(base, onProgress = () => {}) {
    // The files and their sizes in kilobytes, for the scale of the loading screen.
    const files = {
        container: 311, truck: 507, wagon: 289, plane: 584, cargo: 112,
        'container-ao': 138, 'truck-ao': 253, 'wagon-ao': 229, 'plane-ao': 143, 'rig-ao': 82, 'cargo-ao': 48,
        'container-side': 75, 'container-door': 36, 'container-ground': 3, 'truck-ground': 5, 'plane-ground': 7,
        rail: 199, air: 190,
    };
    const total = Object.values(files).reduce((sum, size) => sum + size, 0);
    const models = new GLTFLoader().setMeshoptDecoder(MeshoptDecoder);
    const images = new THREE.TextureLoader();
    const assets = {};
    let done = 0;

    await Promise.all(
        Object.entries(files).map(async ([name, size]) => {
            const model = ['container', 'truck', 'wagon', 'plane', 'cargo'].includes(name);
            assets[name] = model ? (await models.loadAsync(`${base}/${name}.glb`)).scene : await images.loadAsync(`${base}/${name}.webp`);
            done += size;
            onProgress(done / total);
        }),
    );

    for (const name of ['container-side', 'container-door', 'rail', 'air']) {
        assets[name].colorSpace = THREE.SRGBColorSpace;
    }

    return assets;
}

/** Baked occlusion also dims the direct light a little: it keeps the joints and the undersides deep in a bright room. */
function deepen(material) {
    material.onBeforeCompile = (shader) => {
        shader.fragmentShader = shader.fragmentShader.replace(
            '#include <aomap_fragment>',
            `#include <aomap_fragment>
            #ifdef USE_AOMAP
                reflectedLight.directDiffuse *= mix(1.0, ambientOcclusion, 0.62);
            #endif`,
        );
    };

    return material;
}

/** Give the meshes of a model their occlusion map, whichever UV set it lies in. */
function dress(root, occlusion, tune = {}) {
    const maps = [occlusion, occlusion.clone()];
    const made = new Map();
    maps.forEach((map, channel) => {
        map.channel = channel;
        map.flipY = false;
        map.anisotropy = 4;
        map.needsUpdate = true;
    });

    root.traverse((mesh) => {
        if (!mesh.isMesh) {
            return;
        }

        const { uv, uv1 } = mesh.geometry.attributes;
        const key = `${mesh.material.name}/${uv1 ? 1 : 0}`;

        if (!made.has(key)) {
            const material = deepen(mesh.material.clone());

            if (uv) {
                material.aoMap = maps[uv1 ? 1 : 0];
            }

            tune[material.name]?.(material);
            made.set(key, material);
        }

        mesh.material = made.get(key);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
    });

    return made;
}

/** The studio the paint, the glass and the chrome reflect: a soft dome, a light box above and long strips at the sides. */
function studio(renderer) {
    const scene = new THREE.Scene();
    const dome = new THREE.Mesh(
        new THREE.SphereGeometry(60, 32, 24),
        new THREE.ShaderMaterial({
            side: THREE.BackSide,
            vertexShader: 'varying vec3 p; void main() { p = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }',
            fragmentShader: `varying vec3 p;
                void main() {
                    vec3 low = vec3(0.30, 0.29, 0.28);
                    vec3 mid = vec3(0.62, 0.66, 0.72);
                    vec3 high = vec3(0.86, 0.92, 1.0);
                    vec3 c = mix(low, mid, smoothstep(-0.35, 0.08, p.y));
                    c = mix(c, high, smoothstep(0.05, 0.9, p.y));
                    gl_FragColor = vec4(c, 1.0);
                }`,
        }),
    );
    scene.add(dome);

    const panel = (width, height, power, x, y, z) => {
        const mesh = new THREE.Mesh(new THREE.PlaneGeometry(width, height), new THREE.MeshBasicMaterial({ color: new THREE.Color(power, power, power), side: THREE.DoubleSide }));
        mesh.position.set(x, y, z);
        mesh.lookAt(0, 0, 0);
        scene.add(mesh);
    };

    panel(44, 12, 6.5, -6, 40, 14);
    panel(70, 5, 5, 0, 16, 46);
    panel(7, 34, 4.2, -46, 14, 16);
    panel(7, 34, 3, 48, 14, -4);
    panel(60, 6, 2.6, 0, 20, -46);

    const generator = new THREE.PMREMGenerator(renderer);
    const { texture } = generator.fromScene(scene, 0.012, 0.1, 100);
    generator.dispose();

    return texture;
}

/**
 * Repeat a model (a node with one or more meshes) at many places with one draw call per material. `home` is where the
 * model stands inside the thing that is placed.
 */
function repeat(source, count, { retint, home = new THREE.Vector3() } = {}) {
    const group = new THREE.Group();
    const base = new THREE.Matrix4().makeTranslation(home.x, home.y, home.z);
    source.updateWorldMatrix(true, true);
    const parts = [];

    source.traverse((mesh) => {
        if (!mesh.isMesh) {
            return;
        }

        const material = retint ? retint(mesh.material) : mesh.material;
        const many = new THREE.InstancedMesh(mesh.geometry, material, count);
        many.castShadow = mesh.castShadow;
        many.receiveShadow = true;
        many.frustumCulled = false;
        many.userData.local = new THREE.Matrix4().copy(source.matrixWorld).invert().multiply(mesh.matrixWorld).premultiply(base);
        parts.push(many);
        group.add(many);
    });

    const matrix = new THREE.Matrix4();
    group.place = (index, at) => {
        for (const part of parts) {
            part.setMatrixAt(index, matrix.multiplyMatrices(at, part.userData.local));
            part.instanceMatrix.needsUpdate = true;
        }
    };
    group.tint = (index, colour) => {
        for (const part of parts) {
            if (part.material.userData.tinted) {
                part.setColorAt(index, colour);
            }
        }
    };

    return group;
}

/** Put a node at the origin and return a holder that takes its place, so that the holder can be moved freely. */
function hold(node) {
    const holder = new THREE.Group();
    holder.add(node);

    return holder;
}

export function createWorld(canvas, assets) {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.04;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.setClearColor(0x000000, 0);
    renderer.autoClear = false;

    const scene = new THREE.Scene();
    scene.environment = studio(renderer);
    const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 4000);
    const state = createState();

    // Light: the sun with its shadow and the sky.
    const sun = new THREE.DirectionalLight('#ffffff', 3);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    sun.shadow.bias = -0.0005;
    sun.shadow.normalBias = 0.035;
    sun.shadow.radius = 5;
    const sky = new THREE.HemisphereLight('#ffffff', '#8d8a86', 0.7);
    scene.add(sun, sun.target, sky);

    // ---- The box -------------------------------------------------------------------------------------------------

    const tuneBox = {
        'art-side': (m) => { m.map = assets['container-side']; m.color.set('#ffffff'); m.side = THREE.DoubleSide; },
        'art-door': (m) => { m.map = assets['container-door']; m.color.set('#ffffff'); m.side = THREE.DoubleSide; },
        blue: (m) => { m.side = THREE.DoubleSide; },
    };

    for (const name of ['container-side', 'container-door']) {
        assets[name].flipY = false;
        assets[name].anisotropy = renderer.capabilities.getMaxAnisotropy();
        assets[name].needsUpdate = true;
    }

    const crate = assets.container;
    const part = (root, name) => root.getObjectByName(name);
    const rigParts = ['spreader', 'cables'].map((name) => part(crate, name));
    const crane = new THREE.Group();
    crane.add(...rigParts);
    dress(crate, assets['container-ao'], tuneBox);
    dress(crane, assets['rig-ao']);

    const box = new THREE.Group();
    const swing = new THREE.Group();
    const parts = {};

    for (const name of ['frame', 'near', 'far', 'roof', 'front', 'floor', 'door-near', 'door-far']) {
        parts[name] = hold(part(crate, `box-${name}`));
        swing.add(parts[name]);
    }

    // The near wall falls open round its lower edge, so its holder stands there.
    parts.near.position.set(0, 0.155, BOX.width / 2);
    parts.near.children[0].position.sub(parts.near.position);
    // The sheets are painted outside only: seen from inside they are plain.
    plainInside(parts.near);
    plainInside(parts.far);

    for (const [name, side] of [['door-near', 1], ['door-far', -1]]) {
        const door = parts[name].children[0];
        parts[name].position.set(-BOX.length / 2 + 0.02, 0, side * (BOX.width / 2 - 0.05));
        door.position.sub(parts[name].position);
    }

    dress(assets.cargo, assets['cargo-ao']);
    const letters = [1, 2, 3, 4].map((index) => {
        const holder = hold(part(assets.cargo, `letter-${index}`));
        const node = holder.children[0];
        holder.position.set(node.position.x, 0.186, 0);
        node.position.set(0, 0, 0);
        swing.add(holder);

        return holder;
    });

    swing.add(crane);
    box.add(swing);
    scene.add(box);

    // ---- The truck -----------------------------------------------------------------------------------------------

    dress(assets.truck, assets['truck-ao'], { glass: (m) => { m.envMapIntensity = 1.5; } });
    const truck = new THREE.Group();
    const sprung = new THREE.Group();
    const wheels = [];
    const lamps = [];
    truck.add(sprung);

    for (const node of assets.truck.children.slice()) {
        if (node.name.startsWith('wheel')) {
            const holder = new THREE.Group();
            holder.position.copy(node.position);
            node.position.set(0, 0, 0);
            holder.add(node);
            truck.add(holder);
            wheels.push([holder, node.name.includes('trailer') ? 0.525 : 0.5]);
        } else {
            sprung.add(node);
        }
    }

    truck.traverse((mesh) => mesh.isMesh && mesh.material.name === 'lamp' && lamps.push(mesh.material));

    const paintLine = new THREE.MeshBasicMaterial({ color: '#fffaf0', toneMapped: false });
    const road = new THREE.Group();
    const dashes = new THREE.InstancedMesh(new THREE.PlaneGeometry(3, 0.16).rotateX(-Math.PI / 2), paintLine, 40);
    dashes.frustumCulled = false;
    const edges = [-3.2].map((z) => {
        const edge = new THREE.Mesh(new THREE.PlaneGeometry(400, 0.13).rotateX(-Math.PI / 2), paintLine);
        edge.position.set(0, 0.004, z);

        return edge;
    });
    road.add(dashes, ...edges);
    truck.add(road);
    scene.add(truck);

    // ---- The train -----------------------------------------------------------------------------------------------

    dress(assets.wagon, assets['wagon-ao']);
    const cars = [0, ...NEIGHBOURS];
    const train = new THREE.Group();
    const frames = repeat(part(assets.wagon, 'wagon-frame'), cars.length + 1);
    const bogies = repeat(assets.wagon.children.find((node) => node.name.startsWith('bogie')), (cars.length + 1) * 2);
    const axles = repeat(assets.wagon.children.find((node) => node.name.startsWith('wheelset')), (cars.length + 1) * 4);
    const tinted = new Map();
    const repaint = (material) => {
        if (!['blue', 'art-side', 'art-side-inside'].includes(material.name)) {
            return material;
        }

        const key = material.name + (material.aoMap?.channel ?? '');

        if (!tinted.has(key)) {
            const plain = deepen(material.clone());
            plain.map = null;
            plain.color.set('#ffffff');
            plain.roughness = 0.58;
            plain.userData.tinted = true;
            tinted.set(key, plain);
        }

        return tinted.get(key);
    };
    const others = ['frame', 'near', 'far', 'roof', 'front'].map((name) => {
        const node = parts[name].children[0];

        return repeat(node, NEIGHBOURS.length, { retint: repaint, home: new THREE.Vector3().addVectors(parts[name].position, node.position) });
    });
    train.add(frames, bogies, axles, ...others);
    const place = new THREE.Matrix4();

    cars.forEach((car, index) => {
        frames.place(index, place.makeTranslation(car * PITCH, 0, 0));
        [-7.36, 7.36].forEach((x, side) => bogies.place(index * 2 + side, place.makeTranslation(car * PITCH + x, 0, 0)));
    });
    NEIGHBOURS.forEach((car, index) => {
        const colour = new THREE.Color(PAINT[index]);

        for (const other of others) {
            other.place(index, place.makeTranslation(car * PITCH, DECK.wagon, 0));
            other.tint(index, colour);
        }
    });
    scene.add(train);

    // The track runs under the train; a second one, wider, lies beside it for the view from above.
    const span = 74;
    const rails = repeat(part(assets.wagon, 'track'), span);
    const narrow = repeat(part(assets.cargo, 'track-narrow'), span);
    scene.add(rails, narrow);

    // ---- The plane -----------------------------------------------------------------------------------------------

    dress(assets.plane, assets['plane-ao'], {
        white: (m) => { m.color.set('#f4f6f8'); },
        belly: (m) => { m.color.set('#dfe3e8'); },
        glass: (m) => { m.envMapIntensity = 1.6; },
    });
    const plane = new THREE.Group();
    const fans = [];

    for (const node of assets.plane.children.slice()) {
        plane.add(node);

        if (node.name.startsWith('fan')) {
            fans.push(node);
        }
    }

    const gear = part(plane, 'plane-gear');
    scene.add(plane);
    const airfield = createAirfield();
    scene.add(airfield);

    // ---- The floor -----------------------------------------------------------------------------------------------

    const floor = new THREE.Mesh(new THREE.PlaneGeometry(240, 240).rotateX(-Math.PI / 2), new THREE.ShadowMaterial({ color: '#000000', opacity: 0.3 }));
    floor.receiveShadow = true;
    floor.renderOrder = -2;
    scene.add(floor);

    const contact = (map, width, depth) => {
        const mesh = new THREE.Mesh(
            new THREE.PlaneGeometry(width, depth).rotateX(-Math.PI / 2),
            new THREE.MeshBasicMaterial({ color: '#000000', alphaMap: map, transparent: true, depthWrite: false, toneMapped: false }),
        );
        mesh.position.y = 0.006;
        mesh.renderOrder = -1;
        scene.add(mesh);

        return mesh;
    };
    const underTruck = contact(assets['truck-ground'], 24, 9);
    const underBox = contact(assets['container-ground'], 18, 6.75);

    // Lines with ticks that measure the open box.
    const dims = createDims();
    box.add(dims);

    // ---- Placing -------------------------------------------------------------------------------------------------

    let [width, height] = [1, 1];
    const target = new THREE.Vector3();
    const shadowColour = new THREE.Color();
    const pointer = { x: 0, y: 0 };
    const sway = { x: 0, z: 0 };
    /** The turn the visitor gives the open box by dragging it. */
    const drag = { yaw: 0 };
    /** The measures are drawn for one view of the box: they go when the visitor turns it away. */
    const facing = () => 1 - THREE.MathUtils.smoothstep(Math.abs(drag.yaw), 0.16, 0.42);

    function apply() {
        const { cam, light, open } = state;
        const at = (node, on) => { node.visible = on > 0; };

        // The box and the crane above it.
        // On the truck it sinks with the springs.
        box.position.set(state.box.x, state.box.y - state.truck.dip * 0.055, state.box.z);
        box.rotation.y = state.box.yaw * RAD + drag.yaw;
        swing.position.y = BOX.height + 9;
        const live = state.box.sway;
        swing.rotation.set(sway.z * live, 0, sway.x * live);

        const down = -(BOX.height + 9);
        parts.frame.position.y = parts.far.position.y = parts.front.position.y = parts.floor.position.y = down;
        parts.near.position.y = down + 0.155;
        parts['door-near'].position.y = parts['door-far'].position.y = down;
        parts.roof.position.y = down + open.roof * 3.1;
        parts.near.rotation.x = open.near * 93 * RAD;
        parts['door-near'].rotation.y = open.doors * 128 * RAD;
        parts['door-far'].rotation.y = -open.doors * 128 * RAD;
        crane.position.y = down + BOX.height + state.crane.lift;
        at(crane, state.crane.on);

        letters.forEach((letter, index) => {
            const share = Math.max(0, Math.min(1, open.letters * 1.9 - index * 0.3));
            const hop = Math.sin(share * Math.PI) * 0.7;
            letter.position.y = down + 0.186 + hop;
            letter.rotation.y = (1 - share) * 0.12 * (index % 2 ? 1 : -1);
            letter.visible = open.near > 0.001 || open.roof > 0.001 || open.doors > 0.001;
        });
        dims.visible = state.dims * facing() > 0.001;
        dims.update(state.dims * facing());

        // The truck: the wheels turn with the way it goes, the body rides on its springs.
        at(truck, state.truck.on);
        at(underTruck, state.truck.on && state.box.y < 3 ? 1 : 0);
        const { run } = state.truck;
        const ride = Math.sin(run * 1.9) * 0.006 + Math.sin(run * 0.73 + 1) * 0.008;
        sprung.position.y = (run > 0.5 ? ride : 0) - state.truck.dip * 0.055;

        for (const [wheel, radius] of wheels) {
            wheel.rotation.z = -run / radius;
        }

        for (let index = 0; index < dashes.count; index++) {
            const step = 8;
            const x = ((index * step - run) % (dashes.count * step) + dashes.count * step) % (dashes.count * step) - (dashes.count * step) / 2;
            dashes.setMatrixAt(index, place.makeTranslation(x, 0.004, 3.4));
        }

        dashes.instanceMatrix.needsUpdate = true;
        lamps.forEach((lamp) => { lamp.emissiveIntensity = 0.7 + state.truck.lamps * 5; });

        // The train and the sleepers that run away under it.
        const railway = state.train.on;
        at(train, railway);
        at(rails, railway);
        at(narrow, railway && state.train.second);
        train.position.set(state.train.x, 0, 0);

        if (railway) {
            const turn = -(state.train.run + state.train.x) / 0.4785;
            const spin = new THREE.Matrix4().makeRotationZ(turn);
            const spot = new THREE.Matrix4();
            cars.forEach((car, index) => {
                [-7.36 - 0.925, -7.36 + 0.925, 7.36 - 0.925, 7.36 + 0.925].forEach((x, axle) => {
                    axles.place(index * 4 + axle, spot.makeTranslation(car * PITCH + x, 0.4785, 0).multiply(spin));
                });
            });
            // The last places are kept for the empty wagon of the wide gauge.
            const aside = state.train.second ? 6 : 9000;
            frames.place(cars.length, spot.makeTranslation(0, 0, aside));
            [-7.36, 7.36].forEach((x, side) => bogies.place(cars.length * 2 + side, spot.makeTranslation(x, 0, aside)));
            [-7.36 - 0.925, -7.36 + 0.925, 7.36 - 0.925, 7.36 + 0.925].forEach((x, axle) => axles.place(cars.length * 4 + axle, spot.makeTranslation(x, 0.4785, aside)));
            const slip = state.train.run % SLEEPERS;

            for (let index = 0; index < span; index++) {
                const x = (index - span / 2) * SLEEPERS;
                rails.place(index, spot.makeTranslation(state.train.second ? x : x - slip, 0, state.train.second ? 6 : 0));

                if (state.train.second) {
                    narrow.place(index, spot.makeTranslation(x, 0, 0));
                }
            }
        }

        // The plane.
        at(plane, state.plane.on);
        at(airfield, state.plane.on);
        plane.position.set(state.plane.x, state.plane.y, state.plane.z);
        plane.rotation.set(state.plane.bank * RAD, 0, state.plane.pitch * RAD, 'YZX');
        gear.visible = false;

        at(underBox, state.box.y < 0.4 && !state.plane.on && !railway && !state.truck.on ? 1 : 0);
        underBox.rotation.y = box.rotation.y;
        underBox.position.set(state.box.x, 0.006, state.box.z);
        at(box, state.plane.on ? 0 : 1);
        at(floor, state.plane.on ? 0 : 1);
        floor.position.y = railway ? -0.4 : 0;

        // The camera goes round its target; `sx` and `sy` move the picture without turning it.
        const [az, el] = [(cam.az + pointer.x * 1.6) * RAD, Math.min(89.9, cam.el + pointer.y * 0.9) * RAD];
        target.set(cam.x, cam.y, cam.z);
        camera.position.set(
            target.x + cam.dist * Math.sin(az) * Math.cos(el),
            target.y + cam.dist * Math.sin(el),
            target.z + cam.dist * Math.cos(az) * Math.cos(el),
        );
        camera.up.set(0, 1, 0);
        camera.lookAt(target);
        camera.rotateZ(cam.roll * RAD);
        // `fov` is the horizontal angle: the composition keeps its width on every window.
        camera.fov = (2 * Math.atan(Math.tan((cam.fov * RAD) / 2) / (width / height))) / RAD;
        camera.near = Math.max(0.1, cam.dist * 0.02);
        camera.far = state.plane.on ? 4000 : 400;
        camera.updateProjectionMatrix();
        camera.projectionMatrix.elements[8] = -cam.sx;
        camera.projectionMatrix.elements[9] = -cam.sy;
        camera.projectionMatrixInverse.copy(camera.projectionMatrix).invert();
        camera.updateMatrixWorld();

        // The lamps of the studio follow the camera, so that the side it looks at is lit.
        const sunAz = (cam.az + light.az) * RAD;
        const reach = state.plane.on ? 160 : 46;
        const middle = state.plane.on ? plane.position : box.position;
        const area = state.plane.on ? 46 : 15.5;
        sun.target.position.set(state.truck.on ? 1.6 : middle.x, state.plane.on ? middle.y : Math.max(1.4, middle.y), state.train.second ? 3 : middle.z);
        sun.position.copy(sun.target.position).add(
            new THREE.Vector3(Math.sin(sunAz) * Math.cos(light.el * RAD), Math.sin(light.el * RAD), Math.cos(sunAz) * Math.cos(light.el * RAD)).multiplyScalar(reach),
        );
        Object.assign(sun.shadow.camera, { left: -area, right: area, top: area, bottom: -area, near: 1, far: reach * 2 });
        sun.shadow.camera.updateProjectionMatrix();
        sun.intensity = light.power;
        sun.color.set('#fff6ea').lerp(shadowColour.set('#ff9d55'), light.warm);
        sky.intensity = light.sky;
        sky.color.set('#ffffff').lerp(shadowColour.set('#5d83d8'), light.dusk);
        sky.groundColor.set('#a39b90').lerp(shadowColour.set('#4a3440'), light.dusk);
        scene.environmentIntensity = light.env;
        floor.material.opacity = light.shade;
        underTruck.material.opacity = underBox.material.opacity = Math.min(1, light.shade * 2.1);
    }

    return {
        renderer, scene, camera, state, pointer, sway, drag, facing, apply, fans, parts,
        assets,
        setShade(colour) {
            floor.material.color.set(colour);
            underTruck.material.color.set(colour);
            underBox.material.color.set(colour);
        },
        resize(w, h, ratio) {
            [width, height] = [w, h];
            renderer.setPixelRatio(ratio);
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            airfield.userData.glow.material.uniforms.scale.value = ratio * (w / 1512);
        },
        /** Where a point of the scene is on the screen, in pixels. */
        project(point, out = new THREE.Vector3()) {
            out.copy(point).project(camera);

            return { x: ((out.x + 1) / 2) * width, y: ((1 - out.y) / 2) * height, behind: out.z > 1 };
        },
        /** A point given in the measures of the box. */
        onBox(x, y, z, out = new THREE.Vector3()) {
            return out.set(x, y, z).applyMatrix4(box.matrixWorld);
        },
    };
}

/** Paint a sheet on one side only: seen from the other side it is the grey primer. */
function plainInside(node) {
    node.traverse((mesh) => {
        if (!mesh.isMesh || mesh.material.name !== 'art-side') {
            return;
        }

        const material = mesh.material.clone();
        material.name = 'art-side-inside';
        material.onBeforeCompile = (shader) => {
            shader.fragmentShader = shader.fragmentShader
                .replace(
                    '#include <map_fragment>',
                    `#include <map_fragment>
                    if (!gl_FrontFacing) {
                        diffuseColor.rgb = vec3(0.30, 0.36, 0.45);
                    }`,
                )
                .replace(
                    '#include <aomap_fragment>',
                    `#include <aomap_fragment>
                    #ifdef USE_AOMAP
                        reflectedLight.directDiffuse *= mix(1.0, ambientOcclusion, 0.62);
                    #endif`,
                );
        };
        mesh.material = material;
    });
}

/** Thin lines with end marks along the length, the width and the height of the open box. */
function createDims() {
    const group = new THREE.Group();
    const material = new THREE.MeshBasicMaterial({ color: '#14161a', toneMapped: false });
    const { length: l, width: w, height: h } = BOX;
    const thin = 0.022;
    const bars = [];

    const bar = (from, to, tick) => {
        const holder = new THREE.Group();
        const size = new THREE.Vector3().subVectors(to, from);
        const line = new THREE.Mesh(new THREE.BoxGeometry(Math.abs(size.x) || thin, Math.abs(size.y) || thin, Math.abs(size.z) || thin), material);
        line.position.copy(size).multiplyScalar(0.5);
        const [a, b] = [0, 1].map((share) => {
            const mark = new THREE.Mesh(new THREE.BoxGeometry(...tick), material);
            mark.position.copy(size).multiplyScalar(share);

            return mark;
        });
        holder.position.copy(from);
        holder.add(line, a, b);
        group.add(holder);
        bars.push({ line, b, size });
    };

    bar(new THREE.Vector3(-l / 2, 0.02, w / 2 + 3.7), new THREE.Vector3(l / 2, 0.02, w / 2 + 3.7), [thin, thin, 0.5]);
    bar(new THREE.Vector3(l / 2 + 1, 0.02, w / 2), new THREE.Vector3(l / 2 + 1, 0.02, -w / 2), [0.5, thin, thin]);
    bar(new THREE.Vector3(l / 2 + 2.5, 0, -w / 2), new THREE.Vector3(l / 2 + 2.5, h, -w / 2), [0.5, thin, thin]);

    group.update = (share) => {
        bars.forEach(({ line, b, size }, index) => {
            const own = Math.max(0.001, Math.min(1, share * 1.6 - index * 0.3));
            line.scale.set(size.x ? own : 1, size.y ? own : 1, size.z ? own : 1);
            line.position.copy(size).multiplyScalar(own / 2);
            b.position.copy(size).multiplyScalar(own);
        });
    };

    return group;
}

/** The lights of a runway at dusk and the dark field round it. */
function createAirfield() {
    const group = new THREE.Group();
    const spots = [];
    const add = (x, y, z, colour, size) => spots.push([x, y, z, new THREE.Color(colour), size]);

    for (let x = -900; x <= 1500; x += 30) {
        add(x, 0.4, -30, '#ffe3b0', 1);
        add(x, 0.4, 30, '#ffe3b0', 1);
        add(x + 15, 0.2, 0, '#ffffff', 0.7);
    }

    // The town on the horizon.
    let seed = 7;
    const random = () => ((seed = (seed * 16807) % 2147483647) - 1) / 2147483646;

    for (let index = 0; index < 900; index++) {
        const angle = random() * Math.PI * 2;
        const far = 1500 + random() * 1300;
        add(Math.cos(angle) * far, 0.5 + random() * 4, Math.sin(angle) * far, random() > 0.24 ? '#ffb765' : random() > 0.5 ? '#ffffff' : '#ff6a4a', 1.4 + random() * 2.6);
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(spots.flatMap(([x, y, z]) => [x, y, z]), 3));
    geometry.setAttribute('color', new THREE.Float32BufferAttribute(spots.flatMap(([, , , colour]) => colour.toArray()), 3));
    geometry.setAttribute('size', new THREE.Float32BufferAttribute(spots.map((spot) => spot[4]), 1));
    const glow = new THREE.Points(
        geometry,
        new THREE.ShaderMaterial({
            transparent: true,
            depthWrite: false,
            // The light is added to whatever lies under the transparent canvas, so the alpha stays as it is.
            blending: THREE.CustomBlending,
            blendSrc: THREE.OneFactor,
            blendDst: THREE.OneFactor,
            blendSrcAlpha: THREE.ZeroFactor,
            blendDstAlpha: THREE.OneFactor,
            vertexColors: true,
            uniforms: { scale: { value: 1 } },
            vertexShader: `attribute float size; varying vec3 tone; uniform float scale;
                void main() {
                    tone = color;
                    vec4 eye = modelViewMatrix * vec4(position, 1.0);
                    gl_Position = projectionMatrix * eye;
                    gl_PointSize = clamp(size * scale * 3200.0 / -eye.z, 2.6 * scale, 30.0 * scale);
                }`,
            fragmentShader: `varying vec3 tone;
                void main() {
                    float far = length(gl_PointCoord - 0.5) * 2.0;
                    float light = pow(max(0.0, 1.0 - far), 2.4) * 0.8 + smoothstep(0.4, 0.1, far);
                    gl_FragColor = vec4(tone * light, 0.0);
                }`,
        }),
    );
    glow.frustumCulled = false;
    const land = new THREE.Mesh(
        new THREE.CircleGeometry(3600, 64).rotateX(-Math.PI / 2),
        new THREE.ShaderMaterial({
            vertexShader: 'varying float far; void main() { vec4 eye = modelViewMatrix * vec4(position, 1.0); far = length(eye.xyz); gl_Position = projectionMatrix * eye; }',
            // Near the horizon the ground takes the glow of the sky, as in the air of an evening.
            fragmentShader: 'varying float far; void main() { float t = smoothstep(200.0, 3200.0, far); gl_FragColor = vec4(mix(vec3(0.030, 0.034, 0.058), vec3(0.23, 0.12, 0.13), t * t), 1.0); }',
        }),
    );
    land.position.y = -0.2;
    group.add(land, glow);
    group.userData.glow = glow;

    return group;
}
