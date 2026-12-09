import * as THREE from 'three';
import { canvasTexture } from './kit.js';
import { detail, detailScale, world, worldScale } from './earth-data.js';

/**
 * The flight of the hero seen from space: a night globe in the colours of the page, the countries in slate blue with fine
 * borders and Uzbekistan in the brand blue. A line draws the route from the port in the east to Tashkent while a small
 * plane flies along it, and the camera follows it and comes down over Uzbekistan, where Tashkent is marked.
 *
 * The globe has a radius of 1. A point at a latitude and a longitude lies at (cos lat cos lon, sin lat, -cos lat sin lon),
 * as the equirectangular pictures of THREE.SphereGeometry expect.
 */
export const places = {
    origin: { lat: 31.23, lon: 121.47 },
    tashkent: { lat: 41.31, lon: 69.28 },
};

const HOME = 'UZB';
/** Where the camera starts (the middle of the route) and where it comes down (over Uzbekistan). */
const START = { lat: 35.5, lon: 99, distance: 4.4 };
const END = { lat: 40.4, lon: 64.8, distance: 1.5 };
/** The part of the globe drawn in detail for the close-up: Uzbekistan and its neighbours. */
const REGION = { west: 48, east: 82, south: 32, north: 50 };

const colors = {
    space: '#050c1d',
    ocean: '#081733',
    land: '#1a3563',
    border: 'rgba(150, 190, 255, 0.34)',
    grid: 'rgba(130, 170, 240, 0.08)',
    home: '#0a6cf0',
    homeEdge: '#a8d4ff',
};

const DIGITS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
const VALUES = Object.fromEntries([...DIGITS].map((digit, index) => [digit, index]));

/** The points of a ring of ./earth-data.js as [longitude, latitude] pairs. */
function decode(text, scale) {
    const points = [];
    let index = 0;
    let lon = 0;
    let lat = 0;
    const next = () => {
        let result = 0;
        let shift = 0;
        let chunk;

        do {
            chunk = VALUES[text[index++]];
            result += (chunk & 31) * 2 ** shift;
            shift += 5;
        } while (chunk & 32);

        return result % 2 ? -(result + 1) / 2 : result / 2;
    };

    while (index < text.length) {
        lon += next();
        lat += next();
        points.push([lon / scale, lat / scale]);
    }

    return points;
}

const countries = (list, scale) => list.map(([code, ...rings]) => ({ code, rings: rings.map((ring) => decode(ring, scale)) }));

export function toVector(lat, lon, radius = 1, target = new THREE.Vector3()) {
    const phi = THREE.MathUtils.degToRad(lat);
    const lambda = THREE.MathUtils.degToRad(lon);

    return target.set(Math.cos(phi) * Math.cos(lambda), Math.sin(phi), -Math.cos(phi) * Math.sin(lambda)).multiplyScalar(radius);
}

const clamp01 = (value) => Math.min(Math.max(value, 0), 1);
const span = (value, from, to) => clamp01((value - from) / (to - from));
const smooth = (t) => t * t * (3 - 2 * t);
const inOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);

/**
 * Paints countries on an equirectangular picture of a box of longitudes and latitudes: the sea, the lines of latitude and
 * longitude, the land, the borders, and Uzbekistan on top.
 */
function paint(context, width, height, box, layers, { line, background = true }) {
    const x = (lon) => ((lon - box.west) / (box.east - box.west)) * width;
    const y = (lat) => ((box.north - lat) / (box.north - box.south)) * height;
    const trace = (ring) => {
        context.beginPath();
        ring.forEach(([lon, lat], index) => (index ? context.lineTo(x(lon), y(lat)) : context.moveTo(x(lon), y(lat))));
        context.closePath();
    };

    if (background) {
        context.fillStyle = colors.ocean;
        context.fillRect(0, 0, width, height);
        context.strokeStyle = colors.grid;
        context.lineWidth = line;

        for (let lon = -180; lon <= 180; lon += 15) {
            context.beginPath();
            context.moveTo(x(lon), 0);
            context.lineTo(x(lon), height);
            context.stroke();
        }

        for (let lat = -75; lat <= 75; lat += 15) {
            context.beginPath();
            context.moveTo(0, y(lat));
            context.lineTo(width, y(lat));
            context.stroke();
        }
    }

    context.lineJoin = 'round';

    for (const { list, fill = true, stroke = true } of layers) {
        for (const { code, rings } of fill ? list : []) {
            context.fillStyle = code === HOME ? colors.home : colors.land;
            rings.forEach((ring) => {
                trace(ring);
                context.fill();
            });
        }

        if (! stroke) {
            continue;
        }

        context.strokeStyle = colors.border;
        context.lineWidth = line;

        for (const { rings } of list) {
            rings.forEach((ring) => {
                trace(ring);
                context.stroke();
            });
        }
    }

    const home = layers.filter(({ stroke = true }) => stroke).flatMap(({ list }) => list).filter(({ code }) => code === HOME).pop();

    if (home) {
        context.strokeStyle = colors.homeEdge;
        context.lineWidth = line * 2;
        home.rings.forEach((ring) => {
            trace(ring);
            context.stroke();
        });
    }
}

/** A soft round glow for sprites: a bright core fading out. */
function glowTexture(stops) {
    return canvasTexture(128, 128, (context, size) => {
        const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        stops.forEach(([at, color]) => gradient.addColorStop(at, color));
        context.fillStyle = gradient;
        context.fillRect(0, 0, size, size);
    });
}

/**
 * A disc lying on the globe at a place, facing out.
 */
function marker(geometry, material, place, lift) {
    const mesh = new THREE.Mesh(geometry, material);
    toVector(place.lat, place.lon, 1 + lift, mesh.position);
    mesh.lookAt(mesh.position.clone().multiplyScalar(2));

    return mesh;
}

/**
 * @param {{ labels: { tashkent: string }, mono: string, detailed: boolean }} options
 */
export function createEarth({ labels, mono, detailed }) {
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(colors.space);
    const camera = new THREE.PerspectiveCamera(32, 1, 0.02, 200);
    scene.add(camera);

    scene.add(new THREE.AmbientLight(0xa9bce6, 1.5));
    const light = new THREE.DirectionalLight(0xffffff, 1.6);
    light.position.set(-1.2, 1.4, 0.4);
    camera.add(light);

    const coarse = countries(world, worldScale);
    const fine = countries(detail, detailScale);
    const disposables = [];

    // The globe, and over it the close-up of Central Asia, faded out at its edges so it melts into the globe.
    const size = detailed ? 4096 : 2048;
    const map = canvasTexture(size, size / 2, (context, width, height) => {
        paint(context, width, height, { west: -180, east: 180, south: -90, north: 90 }, [{ list: coarse }], { line: size / 3000 });
    });
    const globe = new THREE.Mesh(new THREE.SphereGeometry(1, 128, 64), new THREE.MeshStandardMaterial({ map, roughness: 0.9, metalness: 0 }));
    scene.add(globe);

    const regionWidth = 2048;
    const regionHeight = Math.round(regionWidth * (REGION.north - REGION.south) / (REGION.east - REGION.west));
    const regionMap = canvasTexture(regionWidth, regionHeight, (context, width, height) => {
        // All the land first, so the coarse and the fine outlines leave no gaps between them; then the neighbours in detail.
        const near = new Set(fine.map(({ code }) => code));
        paint(context, width, height, REGION, [
            { list: coarse, stroke: false },
            { list: fine },
            { list: coarse.filter(({ code }) => ! near.has(code)), fill: false },
        ], { line: 2.2 });

        // The edges fade out.
        const feather = 0.12;
        context.globalCompositeOperation = 'destination-in';
        const across = context.createLinearGradient(0, 0, width, 0);
        across.addColorStop(0, 'rgba(0, 0, 0, 0)');
        across.addColorStop(feather, 'rgba(0, 0, 0, 1)');
        across.addColorStop(1 - feather, 'rgba(0, 0, 0, 1)');
        across.addColorStop(1, 'rgba(0, 0, 0, 0)');
        context.fillStyle = across;
        context.fillRect(0, 0, width, height);
        const down = context.createLinearGradient(0, 0, 0, height);
        down.addColorStop(0, 'rgba(0, 0, 0, 0)');
        down.addColorStop(feather * 1.5, 'rgba(0, 0, 0, 1)');
        down.addColorStop(1 - feather * 1.5, 'rgba(0, 0, 0, 1)');
        down.addColorStop(1, 'rgba(0, 0, 0, 0)');
        context.fillStyle = down;
        context.fillRect(0, 0, width, height);
    });
    const deg = THREE.MathUtils.degToRad;
    const region = new THREE.Mesh(
        new THREE.SphereGeometry(1.0006, 96, 64, deg(REGION.west + 180), deg(REGION.east - REGION.west), deg(90 - REGION.north), deg(REGION.north - REGION.south)),
        new THREE.MeshStandardMaterial({ map: regionMap, roughness: 0.9, metalness: 0, transparent: true, depthWrite: false }),
    );
    scene.add(region);

    // The thin air round the globe: a halo behind it, sized to its outline as the camera comes closer.
    const halo = new THREE.Sprite(new THREE.SpriteMaterial({
        map: glowTexture([[0, 'rgba(70, 140, 255, 0)'], [0.74, 'rgba(70, 140, 255, 0)'], [0.8, 'rgba(110, 170, 255, 0.85)'], [0.86, 'rgba(70, 140, 255, 0.28)'], [1, 'rgba(70, 140, 255, 0)']]),
        blending: THREE.AdditiveBlending,
        depthWrite: false,
        toneMapped: false,
    }));
    scene.add(halo);

    // Stars.
    const starCount = 1600;
    const starPositions = new Float32Array(starCount * 3);
    const starColors = new Float32Array(starCount * 3);
    const direction = new THREE.Vector3();

    for (let index = 0; index < starCount; index++) {
        direction.set(Math.random() * 2 - 1, Math.random() * 2 - 1, Math.random() * 2 - 1).normalize().multiplyScalar(80);
        starPositions.set([direction.x, direction.y, direction.z], index * 3);
        const brightness = 0.25 + Math.random() ** 3 * 0.75;
        starColors.set([brightness, brightness, brightness * 1.08], index * 3);
    }

    const starGeometry = new THREE.BufferGeometry();
    starGeometry.setAttribute('position', new THREE.BufferAttribute(starPositions, 3));
    starGeometry.setAttribute('color', new THREE.BufferAttribute(starColors, 3));
    const stars = new THREE.Points(starGeometry, new THREE.PointsMaterial({ size: 1.6, sizeAttenuation: false, vertexColors: true, depthWrite: false, toneMapped: false }));
    scene.add(stars);

    // The route: a great circle from the port to Tashkent, lifted off the globe in the middle.
    const from = toVector(places.origin.lat, places.origin.lon);
    const to = toVector(places.tashkent.lat, places.tashkent.lon);
    const angle = from.angleTo(to);
    const routeAt = (t, target = new THREE.Vector3()) => target
        .copy(from).multiplyScalar(Math.sin((1 - t) * angle) / Math.sin(angle))
        .addScaledVector(to, Math.sin(t * angle) / Math.sin(angle))
        .multiplyScalar(1.003 + 0.07 * Math.sin(Math.PI * t));
    const segments = 240;
    const radial = 6;
    const curve = new THREE.CatmullRomCurve3(Array.from({ length: 121 }, (_, index) => routeAt(index / 120)));
    const routeGeometry = new THREE.TubeGeometry(curve, segments, 0.0032, radial, false);
    const trail = new THREE.Mesh(routeGeometry, new THREE.MeshBasicMaterial({ color: 0x5cb0ff, toneMapped: false }));
    const ghost = new THREE.Mesh(routeGeometry.clone(), new THREE.MeshBasicMaterial({ color: 0x5cb0ff, transparent: true, opacity: 0.2, depthWrite: false, toneMapped: false }));
    scene.add(trail, ghost);

    // The plane: a white silhouette flying along the route, with a glow round it.
    const outline = [[0.5, 0], [0.42, 0.045], [0.1, 0.055], [-0.04, 0.5], [-0.14, 0.5], [-0.06, 0.06], [-0.33, 0.06], [-0.42, 0.21], [-0.49, 0.21], [-0.45, 0.05]];
    const shape = new THREE.Shape([...outline, ...outline.slice(1).reverse().map(([x, y]) => [x, -y])].map(([x, y]) => new THREE.Vector2(x, y)));
    const icon = new THREE.Mesh(
        new THREE.ShapeGeometry(shape).rotateX(-Math.PI / 2).scale(0.05, 0.05, 0.05),
        new THREE.MeshBasicMaterial({ color: 0xffffff, side: THREE.DoubleSide, transparent: true, toneMapped: false }),
    );
    icon.matrixAutoUpdate = false;
    const iconGlow = new THREE.Sprite(new THREE.SpriteMaterial({
        map: glowTexture([[0, 'rgba(140, 200, 255, 0.9)'], [0.3, 'rgba(90, 160, 255, 0.35)'], [1, 'rgba(90, 160, 255, 0)']]),
        blending: THREE.AdditiveBlending,
        depthWrite: false,
        toneMapped: false,
    }));
    iconGlow.scale.setScalar(0.12);
    scene.add(icon, iconGlow);

    // The places: a dot at the port, and Tashkent with a dot, a ring that pulses and its name.
    const dot = new THREE.CircleGeometry(0.0055, 24);
    const ringGeometry = new THREE.RingGeometry(0.009, 0.0115, 40);
    const white = new THREE.MeshBasicMaterial({ color: 0xffffff, toneMapped: false, depthWrite: false, transparent: true });
    const pulseMaterial = new THREE.MeshBasicMaterial({ color: 0x9fd0ff, toneMapped: false, depthWrite: false, transparent: true });
    const originDot = marker(dot, white, places.origin, 0.002);
    const homeDot = marker(dot, white, places.tashkent, 0.002);
    const pulse = marker(ringGeometry, pulseMaterial, places.tashkent, 0.0025);
    const homeGlow = new THREE.Sprite(iconGlow.material.clone());
    toVector(places.tashkent.lat, places.tashkent.lon, 1.003, homeGlow.position);
    homeGlow.scale.setScalar(0.07);
    scene.add(originDot, homeDot, pulse, homeGlow);

    const name = labels.tashkent.toUpperCase();
    const labelTexture = canvasTexture(1024, 160, (context, width, height) => {
        context.font = `600 84px ${mono}`;
        context.textBaseline = 'middle';
        context.fillStyle = '#ffffff';
        context.shadowColor = 'rgba(0, 10, 30, 0.8)';
        context.shadowBlur = 18;
        context.fillText(name, 24, height / 2);
    });
    const label = new THREE.Sprite(new THREE.SpriteMaterial({ map: labelTexture, sizeAttenuation: false, transparent: true, depthTest: false, toneMapped: false }));
    label.center.set(-0.03, 0.5);
    toVector(places.tashkent.lat, places.tashkent.lon, 1.004, label.position);
    scene.add(label);

    disposables.push(map, regionMap, labelTexture, halo.material.map, iconGlow.material.map);

    const look = new THREE.Vector3();
    const point = new THREE.Vector3();
    const ahead = new THREE.Vector3();
    const up = new THREE.Vector3();
    const side = new THREE.Vector3();
    const basis = new THREE.Matrix4();
    let lens = 32;

    /**
     * Places the camera for the flight's progress (0 to 1): from far out over the route down over Uzbekistan, looking a
     * little north at the end, so the curve of the globe shows; the picture is shifted like the stage's.
     */
    const aim = (progress, shift) => {
        const centre = smooth(span(progress, 0.06, 0.86));
        const zoom = inOut(span(progress, 0.04, 1));
        const lat = START.lat + (END.lat - START.lat) * centre;
        const lon = START.lon + (END.lon - START.lon) * centre;
        // A narrow screen stops farther out, so the whole of Uzbekistan still fits across it.
        const end = 1 + (END.distance - 1) * Math.max(1, 1.1 / camera.aspect);
        const distance = START.distance * (end / START.distance) ** zoom;
        const tilt = 14 * smooth(span(progress, 0.55, 1));

        toVector(lat, lon, 1, look);
        toVector(lat - tilt, lon, distance, camera.position);
        camera.up.set(0, 1, 0);
        camera.lookAt(look);
        camera.fov = lens;
        camera.near = Math.max(0.01, (distance - 1) * 0.1);
        camera.updateProjectionMatrix();
        camera.projectionMatrix.elements[8] = -shift.x;
        camera.projectionMatrix.elements[9] = -shift.y;
        camera.projectionMatrixInverse.copy(camera.projectionMatrix).invert();

        return { position: camera.position, target: look };
    };

    return {
        scene,
        camera,
        aim,

        resize(aspect, fov) {
            camera.aspect = aspect;
            lens = fov;
        },

        /** Draws the flight at its progress (0 to 1); time in seconds keeps the ring of Tashkent pulsing. */
        render(renderer, progress, time, shift) {
            aim(progress, shift);

            const route = inOut(span(progress, 0.06, 0.7));
            trail.geometry.setDrawRange(0, Math.round(route * segments) * radial * 6);
            ghost.visible = route < 1;

            routeAt(route, point);
            routeAt(Math.min(route + 0.01, 1), ahead);

            if (route >= 1) {
                routeAt(0.99, ahead);
                ahead.subVectors(point, ahead).add(point);
            }

            up.copy(point).normalize();
            ahead.sub(point);
            ahead.addScaledVector(up, -ahead.dot(up)).normalize();
            side.crossVectors(ahead, up);
            basis.makeBasis(ahead, up, side).setPosition(point);
            icon.matrix.copy(basis);
            const arrived = smooth(span(progress, 0.68, 0.73));
            icon.material.opacity = 1 - arrived;
            icon.visible = arrived < 1;
            iconGlow.position.copy(point);
            iconGlow.material.opacity = 1 - arrived;

            const beat = (time % 1.6) / 1.6;
            pulse.scale.setScalar(1 + beat * (1.6 + arrived * 1.8));
            pulseMaterial.opacity = (1 - beat) * (0.5 + arrived * 0.5);

            // The name of Tashkent comes up as the plane fades into its dot; it keeps its size on the screen.
            label.material.opacity = smooth(span(progress, 0.7, 0.82));
            label.visible = label.material.opacity > 0;
            label.scale.set(6.4, 1, 1).multiplyScalar(0.06 * 2 * Math.tan(THREE.MathUtils.degToRad(lens / 2)));

            // The halo follows the outline of the globe as seen from the camera.
            const distance = camera.position.length();
            const outlineRadius = distance / Math.sqrt(distance * distance - 1);
            halo.scale.setScalar(2.5 * outlineRadius);

            renderer.toneMappingExposure = 1;
            renderer.render(scene, camera);
        },

        dispose() {
            scene.traverse((object) => {
                object.geometry?.dispose();
                object.material?.dispose();
            });
            disposables.forEach((texture) => texture.dispose());
        },
    };
}
