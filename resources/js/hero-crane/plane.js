import * as THREE from 'three';
import { Batch, Glows, block, canvasTexture, drawContained, drum, loft, rounded } from './kit.js';

/**
 * A heavy freighter, about 60 m long with a 60 m span: a high wing with four engines, a T-tail and a ramp under the upswept
 * tail, in the EGS livery (a white fuselage with a blue belly, EGS GROUP along its top, the engines and the fin in brand blue
 * with the white "G"). Boxes go in at the back, as on real freighters of this kind: a truck backs up under the tail, the ramp
 * comes down until its lip rests on the trailer, and the box slides off the trailer, up the ramp and into the lit hold.
 *
 * Measures in metres. The origin is on the ground under the main gear, the plane's pivot when it rotates for take-off;
 * the nose points to +x and the right wing to +z.
 */
export const plane = {
    /** The height of the cargo floor above the ground. */
    floor: 1.6,
    /** Where the ramp is hinged to the floor, and its length to the end of the slab. */
    hinge: -10,
    ramp: 12,
    /** The steel plate at the end of the ramp that comes to rest on a trailer. */
    lip: 0.8,
};

/** How steep the shut ramp lies, forming the underside of the tail. */
const SHUT = THREE.MathUtils.degToRad(16);
const THICKNESS = 0.5;

/** The height of the end of the ramp when it is shut. */
export const rampShut = plane.floor + plane.ramp * Math.sin(SHUT);

/** The angle of the ramp (negative when its end is below the floor) with its end at a height. */
const rampAngle = (height) => Math.asin(THREE.MathUtils.clamp((height - plane.floor) / plane.ramp, -1, 1));

/**
 * Where along the plane (its own x) the end of the lip lies when the end of the ramp is at a height.
 */
export function lipEnd(height) {
    return plane.hinge - (plane.ramp + plane.lip) * Math.cos(rampAngle(height));
}

/**
 * The height of the surface a box slides on at a station along the plane (its own x) when the end of the ramp is at a
 * height: the cargo floor, the ramp, its lip, and behind it a trailer at the height of the lip.
 */
export function rampSurface(x, height) {
    if (x >= plane.hinge) {
        return plane.floor;
    }

    const angle = rampAngle(height);
    const along = Math.min((plane.hinge - x) / Math.cos(angle), plane.ramp + plane.lip);

    return plane.floor + along * Math.sin(angle);
}

const NOSE = 30;
const TAIL = -30;
const CROWN = 7.7;
const BELLY = plane.floor - THICKNESS / Math.cos(SHUT);
const HALF = 3.3;
const FLAT = 1.9;
/** The tail end of the opening in the belly: the underside of the end of the shut ramp. */
const OPEN = plane.hinge - plane.ramp * Math.cos(SHUT) + THICKNESS * Math.sin(SHUT);
const LOWER = 5;
const UPPER = 14;
const BOTTOM = 4;

/**
 * The cross-section of the fuselage at a station: the crown, the flat belly and its half-width, and the widest half-width
 * at the shoulders. The fuselage is round above and boxy below, with a flat belly as wide as the ramp; the nose rounds off
 * under the cockpit, and towards the tail the belly sweeps up along the shut ramp while the crown stays almost level.
 */
function shapeAt(x) {
    if (x > 22) {
        const s = Math.min(1, (x - 22) / (NOSE - 22));

        return {
            crown: CROWN - 3.3 * s ** 1.7,
            bottom: BELLY + 3.0 * s ** 2.4,
            half: Math.max(0.04, HALF * Math.sqrt(Math.max(0, 1 - s ** 2.2))),
            flat: Math.max(0.02, FLAT * (1 - s) ** 1.2),
        };
    }

    if (x >= plane.hinge) {
        return { crown: CROWN, bottom: BELLY, half: HALF, flat: FLAT };
    }

    const t = (plane.hinge - x) / (plane.hinge - TAIL);
    const crown = CROWN - 0.55 * t * t;
    const half = HALF - 2.3 * t ** 1.3;
    const slope = Math.tan(SHUT);
    let bottom = BELLY + (plane.hinge - x) * slope;

    // Behind the ramp the underside of the tail cone carries on up to the tail light.
    if (x < OPEN) {
        const u = OPEN - x;
        const start = BELLY + (plane.hinge - OPEN) * slope;
        const end = 6.55;
        const length = OPEN - TAIL;
        bottom = start + slope * u + ((end - start - slope * length) / length ** 2) * u * u;
    }

    return { crown, bottom, half, flat: x >= OPEN ? FLAT : Math.max(0.3, Math.min(FLAT, half - 0.3)) };
}

/**
 * The points round a cross-section: from the right corner of the belly up the right side, over the crown, down the left
 * side to the left corner and back across the belly. An open section leaves the belly out (where the ramp is).
 */
function section(x, open = false) {
    const { crown, bottom, half, flat } = shapeAt(x);
    const shoulder = bottom + (crown - bottom) * 0.53;
    const side = (a, sign) => new THREE.Vector3(
        x,
        shoulder - (shoulder - bottom) * Math.cos(a) ** (2 / 2.6),
        sign * (flat + (half - flat) * Math.sin(a) ** (2 / 2.6)),
    );
    const points = [];

    for (let index = 0; index < LOWER; index++) {
        points.push(side((index / LOWER) * (Math.PI / 2), 1));
    }

    for (let index = 0; index <= UPPER; index++) {
        const angle = Math.PI / 2 - (index / UPPER) * Math.PI;
        points.push(new THREE.Vector3(x, shoulder + (crown - shoulder) * Math.cos(angle), half * Math.sin(angle)));
    }

    for (let index = LOWER - 1; index >= 0; index--) {
        points.push(side((index / LOWER) * (Math.PI / 2), -1));
    }

    if (! open) {
        for (let index = 1; index < BOTTOM; index++) {
            points.push(new THREE.Vector3(x, bottom, -flat + (2 * flat * index) / BOTTOM));
        }
    }

    return points;
}

/** A point on the upper half of the fuselage, `angle` from the crown towards the right (+) or the left (-), lifted off the skin. */
function upperPoint(x, angle, lift = 0) {
    const { crown, bottom, half } = shapeAt(x);
    const shoulder = bottom + (crown - bottom) * 0.53;

    return new THREE.Vector3(x, shoulder + (crown - shoulder + lift) * Math.cos(angle), (half + lift) * Math.sin(angle));
}

const stationsBetween = (from, to, step) => {
    const list = [];

    for (let x = from; x < to - 0.01; x += step) {
        list.push(x);
    }

    list.push(to);

    return list;
};

/**
 * A lofted part of the fuselage, painted round: u follows the angle round the cross-section, so the blue belly lines up
 * on every part.
 */
function fuselagePart(stations, open, material) {
    const geometry = loft(stations.map((x) => section(x, open)), { closeSections: ! open });
    const position = geometry.attributes.position;
    const uv = geometry.attributes.uv;
    const columns = section(stations[0], open).length + (open ? 0 : 1);
    let previous = 0;

    for (let index = 0; index < position.count; index++) {
        const x = position.getX(index);
        const { crown, bottom } = shapeAt(x);
        let angle = Math.atan2(position.getZ(index), position.getY(index) - (crown + bottom) / 2);

        // Unwrapped along each section, so no face runs back across the whole picture.
        if (index % columns) {
            angle += Math.round((previous - angle) / (Math.PI * 2)) * Math.PI * 2;
        }

        previous = angle;
        uv.setX(index, -angle / (Math.PI * 2));
    }

    const mesh = new THREE.Mesh(geometry, material);
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    return mesh;
}

/** A flat cap over a cross-section, facing forward (+x) or back. */
function cap(x, forward) {
    const points = section(x);
    const { crown, bottom } = shapeAt(x);
    const positions = [x, (crown + bottom) / 2, 0];

    for (const point of points) {
        positions.push(point.x, point.y, point.z);
    }

    const indices = [];

    for (let index = 0; index < points.length; index++) {
        const a = 1 + index;
        const b = 1 + ((index + 1) % points.length);
        indices.push(...(forward ? [0, b, a] : [0, a, b]));
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(new Float32Array((points.length + 1) * 2).fill(0.5), 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();

    return geometry;
}

/**
 * @param {Record<string, THREE.Material>} materials
 * @param {{ wordmark: HTMLImageElement, wordmarkBlue: HTMLImageElement, letter: HTMLImageElement }} art
 */
export function createPlane(materials, art) {
    const group = new THREE.Group();
    const parts = new Batch();
    const glows = new Glows();
    const livery = fuselagePaint();

    // The fuselage: the tail cone, the shell over the ramp with the belly open, and the main body with the nose.
    group.add(
        fuselagePart(stationsBetween(TAIL, OPEN, 1), false, livery),
        fuselagePart(stationsBetween(OPEN, plane.hinge, 0.75), true, livery),
        fuselagePart([...stationsBetween(plane.hinge, 22, 4), ...stationsBetween(22.5, NOSE, 0.5)], false, livery),
    );
    parts.add(livery, cap(TAIL, false), cap(NOSE, true));

    const hold = createHold(materials);
    group.add(hold);

    const ramp = createRamp(materials);
    group.add(ramp);

    buildCockpit(parts, materials);
    buildWings(parts, glows, materials);
    buildGearFairings(parts, materials);
    buildTail(group, materials, art);
    group.add(parts.build());

    for (const side of [-1, 1]) {
        group.add(fuselageLettering(art, side));
    }

    const gear = new THREE.Group();
    const gearParts = new Batch();
    buildGear(gearParts, materials);
    gear.add(gearParts.build());
    group.add(gear);

    // Navigation lights: red on the left wing tip, green on the right, white on the tail; beacons flash red above and below.
    const tipY = 7.35 - (30 - 2.9) * Math.tan(THREE.MathUtils.degToRad(3));
    glows.add(-8.6, tipY, -30.4, 0xff2a1f, 2.6, 1);
    glows.add(-8.6, tipY, 30.4, 0x2bff7a, 2.6, 1);
    glows.add(TAIL - 0.3, 6.85, 0, 0xffffff, 2, 0.8);
    group.add(glows.build());

    const beacons = new Glows()
        .add(-9, CROWN + 0.15, 0, 0xff2a1f, 3.4, 1.3)
        .add(-2, BELLY - 0.15, 0, 0xff2a1f, 3.4, 1.3)
        .build();
    const strobes = new Glows()
        .add(-9, tipY, -30.6, 0xffffff, 4.5, 1.6)
        .add(-9, tipY, 30.6, 0xffffff, 4.5, 1.6)
        .build();
    const landing = new Glows()
        .add(6.2, 6.7, -3.5, 0xfff6e8, 7, 1.6)
        .add(6.2, 6.7, 3.5, 0xfff6e8, 7, 1.6)
        .add(23.4, 1.7, 0, 0xfff6e8, 5, 1.2)
        .build();
    group.add(beacons, strobes, landing);

    return {
        group,
        /** Lowers the ramp until its end is at a height above the ground (rampShut is shut); the hold lights up once it opens. */
        setRamp(height) {
            ramp.rotation.z = -rampAngle(height);
            hold.visible = height < rampShut - 0.01;
        },
        setGear(down) {
            gear.visible = down;
        },
        /** The flashing beacons and strobes (time in seconds), and the landing lights. */
        setLights(time, landingLights) {
            beacons.visible = time % 1.2 < 0.12;
            strobes.visible = (time + 0.5) % 1.6 < 0.07 || (time + 0.5) % 1.6 > 0.2 && (time + 0.5) % 1.6 < 0.27;
            landing.visible = landingLights;
        },
    };
}

/**
 * The cargo hold: grey lining, a floor with roller tracks, two rows of lamps under the crown and the bulkhead at its front.
 * It is seen only through the open belly when the ramp is down.
 */
function createHold(materials) {
    const lining = new THREE.MeshStandardMaterial({ color: 0x4b525b, roughness: 0.85, side: THREE.BackSide });
    const inset = (geometry) => {
        const position = geometry.attributes.position;

        // Pulled in a little towards the axis, so the lining never shows through the skin.
        for (let index = 0; index < position.count; index++) {
            const { crown, bottom } = shapeAt(position.getX(index));
            const middle = (crown + bottom) / 2;
            position.setY(index, middle + (position.getY(index) - middle) * 0.97);
            position.setZ(index, position.getZ(index) * 0.97);
        }

        geometry.computeVertexNormals();

        return geometry;
    };
    const parts = new Batch();
    const front = 18;

    parts.add(lining,
        inset(loft(stationsBetween(OPEN, plane.hinge, 0.75).map((x) => section(x, true)))),
        inset(loft(stationsBetween(plane.hinge, front, 2).map((x) => section(x)), { closeSections: true })),
        inset(cap(front, false)),
    );

    const length = front - plane.hinge;
    const middle = (front + plane.hinge) / 2;
    parts.add(materials.graphite, block(length, 0.1, 5.4, middle, plane.floor - 0.05, 0));

    for (const z of [-1.6, -0.6, 0.6, 1.6]) {
        parts.add(materials.steel, block(length, 0.03, 0.1, middle, plane.floor + 0.02, z));
    }

    for (const z of [-1.1, 1.1]) {
        parts.add(materials.lamp, block(length + 9, 0.05, 0.16, middle - 4.5, CROWN - 0.55, z));
    }

    // Ribs of the frame every two metres.
    for (let x = front - 1.5; x > OPEN + 1; x -= 2) {
        const closed = x >= plane.hinge;
        const { crown, bottom } = shapeAt(x);
        const middle = (crown + bottom) / 2;
        const ring = section(x, ! closed).map((point) => new THREE.Vector3(x, middle + (point.y - middle) * 0.95, point.z * 0.95));
        parts.add(materials.trim, new THREE.TubeGeometry(new THREE.CatmullRomCurve3(ring, closed), 40, 0.06, 4, closed));
    }

    const hold = parts.build({ castShadow: false });
    hold.visible = false;

    return hold;
}

/**
 * The ramp: a slab hinged at the end of the cargo floor, its top a steel deck with grip bars and yellow edges, its underside
 * the blue belly of the tail; a lip plate at its end. Built level with its hinge at the origin, running back (-x).
 */
function createRamp(materials) {
    const ramp = new THREE.Group();
    const parts = new Batch();
    const { ramp: length, lip } = plane;
    const width = FLAT * 2;

    parts.add(materials.steel, block(length, 0.06, width - 0.3, -length / 2, -0.03, 0));
    parts.add(materials.brandGloss, block(length, THICKNESS - 0.06, width, -length / 2, -0.06 - (THICKNESS - 0.06) / 2, 0));

    for (let x = -0.6; x > -length + 0.2; x -= 0.7) {
        parts.add(materials.graphite, block(0.07, 0.04, width - 0.7, x, 0.02, 0));
    }

    for (const side of [-1, 1]) {
        parts.add(materials.safety, block(length, 0.12, 0.15, -length / 2, 0.02, side * (width / 2 - 0.075)));
    }

    // The lip at the end, tapering to a thin edge.
    parts.add(materials.steel, block(lip, 0.06, width - 0.5, -length - lip / 2, -0.03, 0));
    parts.add(materials.safety, block(0.06, 0.07, width - 0.5, -length - lip + 0.03, -0.025, 0));

    ramp.add(parts.build());
    ramp.position.set(plane.hinge, plane.floor, 0);
    ramp.rotation.z = -SHUT;

    return ramp;
}

/**
 * The paint round the fuselage (u runs round from the crown over the left side, the belly and the right side): white,
 * a brand blue belly and a thin blue line along each side.
 */
function fuselagePaint() {
    const texture = canvasTexture(512, 16, (context, width, height) => {
        context.fillStyle = '#f4f6f8';
        context.fillRect(0, 0, width, height);
        context.fillStyle = '#007aff';
        context.fillRect(width * 0.37, 0, width * 0.26, height);
        context.fillRect(width * 0.335, 0, width * 0.012, height);
        context.fillRect(width * 0.653, 0, width * 0.012, height);
    });
    texture.wrapS = THREE.RepeatWrapping;

    return new THREE.MeshPhysicalMaterial({ map: texture, roughness: 0.32, metalness: 0.05, clearcoat: 0.8, clearcoatRoughness: 0.2 });
}

/**
 * EGS GROUP along the upper fuselage, on a strip curved like the skin.
 */
function fuselageLettering(art, side) {
    const from = 0.42;
    const to = 1.05;
    const start = -8;
    const end = 13;
    const positions = [];
    const uvs = [];
    const indices = [];
    const around = 6;

    for (let step = 0; step <= around; step++) {
        const angle = side * (from + (to - from) * (step / around));

        for (const [index, x] of [start, end].entries()) {
            const point = upperPoint(x, angle, 0.03);
            positions.push(point.x, point.y, point.z);
            // From either side the words read from the tail towards the nose on the right wing side, and the other way on the left.
            uvs.push(side > 0 ? index : 1 - index, 1 - step / around);
        }
    }

    for (let step = 0; step < around; step++) {
        const a = step * 2;
        indices.push(...(side > 0 ? [a, a + 2, a + 1, a + 1, a + 2, a + 3] : [a, a + 1, a + 2, a + 1, a + 3, a + 2]));
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();

    const height = 3.2 * (to - from);
    const texture = canvasTexture(2048, Math.round(2048 * height / (end - start)), (context, width, canvasHeight) => {
        drawContained(context, art.wordmarkBlue, 0, canvasHeight * 0.05, width, canvasHeight * 0.9, 0.5);
    });

    return new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ map: texture, transparent: true, roughness: 0.35, polygonOffset: true, polygonOffsetFactor: -2 }));
}

/**
 * The windscreen and the side windows of the cockpit, a band of glass laid on the nose.
 */
function buildCockpit(batch, materials) {
    const band = (from, to, angles) => loft(stationsBetween(from, to, 0.2).map((x) => angles.map((angle) => upperPoint(x, angle, 0.025))));

    // The angles run from the right side to the left, as round the fuselage, so the faces point out.
    batch.add(materials.glass, band(25.4, 26.6, [0.62, 0.31, 0, -0.31, -0.62]));

    for (const side of [-1, 1]) {
        batch.add(materials.glass, band(23.2, 25.1, side > 0 ? [0.98, 0.72] : [-0.72, -0.98]));
    }
}

/**
 * The high wing: swept 25°, tapering from a 9.5 m root on the crown to a 3 m tip, with a little anhedral; two engines on
 * pylons under each side.
 */
function buildWings(batch, glows, materials) {
    const airfoil = (leading, chord, thickness, y, z) => {
        const upper = [[1, 0.03], [0.85, 0.35], [0.6, 0.75], [0.35, 1], [0.15, 0.9], [0.03, 0.5], [0, 0]];
        const lower = [[0.03, -0.35], [0.15, -0.5], [0.35, -0.55], [0.6, -0.4], [0.85, -0.18]];

        return [...upper, ...lower].map(([u, h]) => new THREE.Vector3(leading - u * chord, y + h * thickness / 2, z));
    };
    const root = { z: 2.9, leading: 5.5, chord: 9.5, thickness: 1.2, y: 7.35 };
    const tip = { z: 30, chord: 3, thickness: 0.34 };
    const sweep = Math.tan(THREE.MathUtils.degToRad(25));
    const anhedral = Math.tan(THREE.MathUtils.degToRad(3));
    const at = (z) => ({
        leading: root.leading - (z - root.z) * sweep,
        y: root.y - (z - root.z) * anhedral,
        chord: root.chord + (tip.chord - root.chord) * ((z - root.z) / (tip.z - root.z)),
        thickness: root.thickness + (tip.thickness - root.thickness) * ((z - root.z) / (tip.z - root.z)),
    });

    for (const side of [-1, 1]) {
        const sections = [root.z, 13, tip.z].map((z) => {
            const station = at(z);

            return airfoil(station.leading, station.chord, station.thickness, station.y, side * z);
        });
        batch.add(materials.paint, loft(side > 0 ? sections : sections.slice().reverse(), { closeSections: true }));

        // The engines under the wing: a nacelle in brand blue with a white lip, the fan behind it, the exhaust cone and a pylon.
        for (const z of [9.5, 17.5]) {
            const station = at(z);
            const nacelle = { x: station.leading - 3.6, y: station.y - 2.05, z: side * z };
            const profile = [[0.95, 0], [1.2, 0.7], [1.5, 2.2], [1.66, 4.2], [1.68, 5.6], [1.6, 6.8], [1.42, 7.35], [1.28, 7.4], [1.24, 7.1]]
                .map(([radius, along]) => new THREE.Vector2(radius * 0.8, along * 0.8));
            batch.add(materials.brandGloss, new THREE.LatheGeometry(profile, 28).rotateZ(-Math.PI / 2).translate(nacelle.x, nacelle.y, nacelle.z));
            batch.add(materials.paint, new THREE.TorusGeometry(1.09, 0.08, 8, 28).rotateY(Math.PI / 2).translate(nacelle.x + 5.86, nacelle.y, nacelle.z));
            batch.add(materials.trim, new THREE.CircleGeometry(1.04, 28).rotateY(Math.PI / 2).translate(nacelle.x + 5.5, nacelle.y, nacelle.z));
            batch.add(materials.rim, new THREE.ConeGeometry(0.34, 0.72, 16).rotateZ(-Math.PI / 2).translate(nacelle.x + 5.76, nacelle.y, nacelle.z));
            batch.add(materials.graphite, new THREE.ConeGeometry(0.6, 1.3, 20).rotateZ(Math.PI / 2).translate(nacelle.x - 0.6, nacelle.y, nacelle.z));
            batch.add(materials.paint, block(3.6, 1.3, 0.36, 0, 0, 0).applyMatrix4(new THREE.Matrix4().makeShear(0, 0, -0.3, 0, 0, 0)).translate(nacelle.x + 2.6, nacelle.y + 1.5, nacelle.z));
        }
    }

    // The fairing where the wing sits on the crown.
    batch.add(materials.paint, new THREE.SphereGeometry(1, 24, 12).scale(8.5, 0.85, 3.3).translate(1, CROWN - 0.15, 0));
}

/**
 * The fairings along the lower sides that hold the main gear, as on freighters with a high wing.
 */
function buildGearFairings(batch, materials) {
    for (const side of [-1, 1]) {
        batch.add(materials.paint, rounded(13, 1.6, 1.4, 0.6, -0.5, 1.15, side * 2.75, 4));
        batch.add(materials.brandGloss, rounded(13.2, 0.5, 1.42, 0.24, -0.5, 0.55, side * 2.75, 3));
    }
}

/**
 * The fin in brand blue with the white EGS wordmark across it on both sides, and the tailplane on top of it.
 */
function buildTail(group, materials, art) {
    const sweep = Math.tan(THREE.MathUtils.degToRad(35));
    const root = { y: 7.3, leading: -17, chord: 10.5, thickness: 0.95 };
    const tip = { y: 17.6, chord: 6, thickness: 0.5 };
    const section = (y) => {
        const t = (y - root.y) / (tip.y - root.y);
        const leading = root.leading - (y - root.y) * sweep;
        const chord = root.chord + (tip.chord - root.chord) * t;
        const thickness = root.thickness + (tip.thickness - root.thickness) * t;
        // Round from the trailing edge along the left side to the leading edge and back along the right, so the faces point out.
        const shape = [[1, -0.03], [0.7, -0.6], [0.35, -1], [0.1, -0.75], [0, 0], [0.1, 0.75], [0.35, 1], [0.7, 0.6], [1, 0.03]];

        return shape.map(([u, w]) => new THREE.Vector3(leading - u * chord, y, w * thickness / 2));
    };

    const fin = loft([section(root.y), section(tip.y)], { closeSections: true });
    const position = fin.attributes.position;
    const uv = fin.attributes.uv;
    // The paint spans 14.5 m along the fin, centred on the middle of the fin at the height of the wordmark, so the
    // wordmark sits on the same part of the fin on both sides.
    const logoHeight = 12.8;
    const logoStation = (logoHeight - root.y) / (tip.y - root.y);
    const middle = root.leading - (logoHeight - root.y) * sweep - (root.chord + (tip.chord - root.chord) * logoStation) / 2;
    const left = middle - 7.25;
    const right = middle + 7.25;

    // The logo is projected from the side, mirrored on the left so it reads the same way from both sides.
    for (let index = 0; index < position.count; index++) {
        const u = (position.getX(index) - left) / (right - left);
        uv.setXY(index, position.getZ(index) < 0 ? 1 - u : u, (position.getY(index) - root.y) / (tip.y - root.y));
    }

    const paint = canvasTexture(512, 512, (context, size) => {
        context.fillStyle = '#007aff';
        context.fillRect(0, 0, size, size);
        // The wordmark 7 m wide across the middle of the fin; the paint is stretched over a fin longer than it is tall, so
        // the wordmark is drawn taller to keep its shape.
        const width = size * 0.5;
        const height = (width * art.wordmark.height / art.wordmark.width) * ((right - left) / (tip.y - root.y));
        context.drawImage(art.wordmark, (size - width) / 2, size * (1 - logoStation) - height / 2, width, height);
    });
    const finMesh = new THREE.Mesh(fin, new THREE.MeshPhysicalMaterial({ map: paint, roughness: 0.3, clearcoat: 0.8, clearcoatRoughness: 0.2 }));
    finMesh.castShadow = true;
    group.add(finMesh);

    const parts = new Batch();
    const stabiliser = { y: tip.y - 0.1, leading: -23.6, chord: 6, z: 0.3 };
    const stabiliserSweep = Math.tan(THREE.MathUtils.degToRad(30));

    for (const side of [-1, 1]) {
        const sections = [stabiliser.z, 10.5].map((z) => {
            const t = (z - stabiliser.z) / (10.5 - stabiliser.z);
            const leading = stabiliser.leading - (z - stabiliser.z) * stabiliserSweep;
            const chord = stabiliser.chord + (2.6 - stabiliser.chord) * t;
            const thickness = 0.55 - 0.35 * t;
            const y = stabiliser.y - (z - stabiliser.z) * 0.05;
            const shape = [[1, 0.03], [0.6, 0.75], [0.25, 1], [0, 0], [0.25, -0.8], [0.6, -0.6]];

            return shape.map(([u, h]) => new THREE.Vector3(leading - u * chord, y + h * thickness / 2, side * z));
        });
        parts.add(materials.paint, loft(side > 0 ? sections : sections.slice().reverse(), { closeSections: true }));
    }

    // The bullet fairing where the tailplane meets the fin.
    parts.add(materials.brandGloss, new THREE.SphereGeometry(1, 16, 10).scale(4.2, 0.55, 0.45).translate(-27.4, tip.y, 0));
    group.add(parts.build());
}

function buildGear(batch, materials) {
    const wheel = (x, y, z) => {
        batch.add(materials.rubber, drum(0.62, 0.4, x, y, z, 20));
        batch.add(materials.rim, drum(0.36, 0.42, x, y, z, 14));
    };

    // The nose gear.
    batch.add(materials.rim, block(0.24, 1.2, 0.24, 23, 1.2, 0));

    for (const side of [-1, 1]) {
        wheel(23, 0.62, side * 0.33);
    }

    // The main gear: four pairs of wheels under each fairing.
    for (const side of [-1, 1]) {
        for (const x of [-4.5, -1.5, 1.5, 4.5]) {
            batch.add(materials.graphite, block(0.3, 0.7, 0.3, x, 0.95, side * 2.8));

            for (const offset of [-0.34, 0.34]) {
                wheel(x, 0.62, side * 2.8 + offset);
            }
        }
    }
}
