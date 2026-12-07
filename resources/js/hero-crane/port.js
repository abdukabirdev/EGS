import * as THREE from 'three';
import { Batch, Glows, bar, block, canvasTexture, drawContained, drum, freeze, lightPools, random } from './kit.js';
import { boxColors, containerSize, createStacks } from './container.js';
import { createPortalCrane, portal } from './portal.js';

/**
 * The port: the quay along the bay (the water is at -z), the crane rails and a rail track under the portals, the road
 * from the quay through the gate towards the airfield, the container yard, the warehouses, the high masts with their pools
 * of light, and the portal cranes that stand by. Measures in metres; y = 0 is the top of the quay.
 */
export const WATER = -2.2;

export const quay = {
    from: -330,
    to: 270,
    /** The slewing axis of the cranes, between the rails. */
    craneZ: (2.5 + 13) / 2,
    rails: [2.5, 13],
    track: 7.75,
};

/**
 * The middle of the road from the quay to the runway, as a list of points; vehicles keep to the right of it.
 */
export const roadLine = [
    [-330, 20.7], [96, 20.7], [126, 23.5], [141, 36], [145.5, 58], [145.5, 150], [150, 168], [166, 178.5], [200, 181],
    [276, 181], [306, 182.5], [324, 191], [330.7, 204], [330.7, 213],
];

export const ROAD_WIDTH = 10.8;

/** The road as a smooth curve, and the lane on its right side for each direction of travel. */
export const roadCurve = new THREE.CatmullRomCurve3(roadLine.map(([x, z]) => new THREE.Vector3(x, 0, z)), false, 'catmullrom', 0.2);

/**
 * @param {Record<string, THREE.Material>} materials
 */
export function createPort(materials, art) {
    const group = new THREE.Group();
    const parts = new Batch();
    const glows = new Glows();
    const pools = [];

    group.add(ground(materials));
    buildQuay(parts, materials);
    buildTrack(parts, materials);
    const roadway = road(materials);
    group.add(roadway);
    buildGate(parts, glows, materials, art, pools);
    buildMasts(parts, glows, materials, pools);
    group.add(warehouses(materials, art));

    group.add(parts.build());
    group.add(glows.build());
    group.add(lightPools(pools));
    group.add(yard(materials, art));
    group.add(wagons(materials, art));
    group.add(standingCranes(materials, art));

    // The road stays when the rest of the port is hidden (the story ends at another airfield).
    return { group, road: roadway };
}

/**
 * Concrete slabs with joints and stains, tiled every 8 m.
 */
function concreteTexture(seed, base = '#8a8984') {
    const next = random(seed);
    const texture = canvasTexture(512, 512, (context, size) => {
        context.fillStyle = base;
        context.fillRect(0, 0, size, size);

        for (let index = 0; index < 9000; index++) {
            context.fillStyle = next() < 0.5 ? `rgba(30, 32, 36, ${0.04 + next() * 0.07})` : `rgba(255, 255, 255, ${0.03 + next() * 0.04})`;
            context.fillRect(next() * size, next() * size, 1 + next() * 2, 1 + next() * 2);
        }

        for (let index = 0; index < 10; index++) {
            const x = next() * size;
            const y = next() * size;
            const radius = 20 + next() * 70;
            const stain = context.createRadialGradient(x, y, 0, x, y, radius);
            stain.addColorStop(0, `rgba(30, 30, 32, ${0.1 + next() * 0.12})`);
            stain.addColorStop(1, 'rgba(30, 30, 32, 0)');
            context.fillStyle = stain;
            context.fillRect(x - radius, y - radius, radius * 2, radius * 2);
        }

        context.fillStyle = 'rgba(28, 30, 34, 0.5)';
        context.fillRect(0, 0, size, 3);
        context.fillRect(0, 0, 3, size);
    });
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;

    return texture;
}

function ground(materials) {
    const group = new THREE.Group();
    const size = { x: quay.to - quay.from, z: 140 };
    const texture = concreteTexture(5);
    texture.repeat.set(size.x / 8, size.z / 8);

    const yard = new THREE.Mesh(
        new THREE.PlaneGeometry(size.x, size.z).rotateX(-Math.PI / 2).translate((quay.from + quay.to) / 2, 0, size.z / 2),
        new THREE.MeshStandardMaterial({ map: texture, roughness: 0.9 }),
    );
    yard.receiveShadow = true;
    group.add(yard);

    // The land round the port and the airfield: dark scrub that the dusk swallows.
    const land = new THREE.Mesh(
        new THREE.PlaneGeometry(6000, 3000).rotateX(-Math.PI / 2).translate(0, -0.05, 1500),
        new THREE.MeshStandardMaterial({ color: 0x1d2119, roughness: 1 }),
    );
    land.receiveShadow = true;
    group.add(land);

    // A yellow line along the edge of the quay.
    group.add(new THREE.Mesh(new THREE.PlaneGeometry(size.x, 0.3).rotateX(-Math.PI / 2).translate((quay.from + quay.to) / 2, 0.02, 1.4), materials.safety));

    return group;
}

function buildQuay(batch, materials) {
    const wet = new THREE.MeshStandardMaterial({ color: 0x4a4c4f, roughness: 0.85 });
    const length = quay.to - quay.from;
    const middle = (quay.from + quay.to) / 2;

    // The face of the quay down into the water, its capping beam, fenders and bollards.
    batch.add(wet, block(length, 6, 1.2, middle, -3, 0.6));
    batch.add(materials.concrete, block(length, 0.5, 1.5, middle, -0.25, 0.65));

    for (let x = quay.from + 8; x < quay.to; x += 14) {
        batch.add(materials.rubber, block(2.2, 2.6, 0.7, x, -1.7, -0.35));
    }

    for (let x = quay.from + 15; x < quay.to; x += 22) {
        batch.add(materials.trim, new THREE.CylinderGeometry(0.32, 0.36, 0.6, 12).translate(x, 0.3, 1.8));
        batch.add(materials.trim, new THREE.CylinderGeometry(0.44, 0.44, 0.1, 12).translate(x, 0.62, 1.8));
    }

    // The crane rails, set in the concrete.
    for (const z of quay.rails) {
        batch.add(materials.steel, block(length, 0.14, 0.14, middle, 0.05, z));
        batch.add(materials.trim, block(length, 0.02, 0.6, middle, 0.012, z));
    }
}

/**
 * A rail track under the portals, along the whole quay.
 */
function buildTrack(batch, materials) {
    const length = quay.to - quay.from;
    const middle = (quay.from + quay.to) / 2;
    const ballast = new THREE.MeshStandardMaterial({ color: 0x4b4741, roughness: 1 });

    batch.add(ballast, block(length, 0.08, 3.2, middle, 0.03, quay.track));

    for (let x = quay.from + 0.5; x < quay.to; x += 1.25) {
        batch.add(materials.graphite, block(0.26, 0.08, 2.6, x, 0.1, quay.track));
    }

    for (const side of [-1, 1]) {
        batch.add(materials.steel, block(length, 0.16, 0.08, middle, 0.22, quay.track + side * 0.76));
    }
}

/**
 * The road as a ribbon of asphalt along roadCurve, with white edge lines and a dashed centre line painted on.
 */
function road(materials) {
    const next = random(3);
    const texture = canvasTexture(128, 256, (context, width, height) => {
        context.fillStyle = '#34373c';
        context.fillRect(0, 0, width, height);

        for (let index = 0; index < 1400; index++) {
            context.fillStyle = `rgba(255, 255, 255, ${next() * 0.05})`;
            context.fillRect(next() * width, next() * height, 1, 1);
        }

        context.fillStyle = '#d9dcdf';
        context.fillRect(width * 0.035, 0, width * 0.02, height);
        context.fillRect(width * 0.945, 0, width * 0.02, height);
        context.fillRect(width * 0.49, 0, width * 0.02, height * 0.5);
    });
    texture.wrapT = THREE.RepeatWrapping;
    texture.anisotropy = 16;

    const samples = Math.round(roadCurve.getLength() / 2);
    const positions = [];
    const uvs = [];
    const indices = [];
    const point = new THREE.Vector3();
    const tangent = new THREE.Vector3();
    let travelled = 0;
    let previous = null;

    for (let index = 0; index <= samples; index++) {
        const t = index / samples;
        roadCurve.getPointAt(t, point);
        roadCurve.getTangentAt(t, tangent);

        if (previous) {
            travelled += point.distanceTo(previous);
        }

        previous = point.clone();
        const across = new THREE.Vector3(-tangent.z, 0, tangent.x).multiplyScalar(ROAD_WIDTH / 2);
        positions.push(point.x - across.x, 0.035, point.z - across.z, point.x + across.x, 0.035, point.z + across.z);
        uvs.push(0, travelled / 12, 1, travelled / 12);

        if (index < samples) {
            const a = index * 2;
            indices.push(a, a + 1, a + 2, a + 1, a + 3, a + 2);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();

    const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ map: texture, roughness: 0.82, polygonOffset: true, polygonOffsetFactor: -1 }));
    mesh.receiveShadow = true;

    return mesh;
}

/**
 * The port gate over the road: a canopy with the EGS sign, lamps under it, a booth and the barriers.
 */
function buildGate(batch, glows, materials, art, pools) {
    const x = 145.5;
    const z = 128;
    const span = 16;

    for (const side of [-1, 1]) {
        batch.add(materials.house, block(0.6, 6.4, 0.6, x + side * (span / 2), 3.2, z - 3), block(0.6, 6.4, 0.6, x + side * (span / 2), 3.2, z + 3));
    }

    batch.add(materials.house, block(span + 2, 0.7, 8, x, 6.75, z));
    batch.add(materials.brand, block(span + 2.05, 0.9, 0.1, x, 6.4, z - 4.02));

    for (const dx of [-5, 0, 5]) {
        batch.add(materials.lamp, block(1.2, 0.08, 0.5, x + dx, 6.37, z));
        glows.add(x + dx, 6.3, z, 0xfff1dc, 3.2, 0.9);
    }

    pools.push([x, z, 22, 1]);

    // The booth on the island between the lanes, and the barrier arms.
    batch.add(materials.house, block(2.2, 2.8, 3.2, x, 1.4, z + 0.5));
    batch.add(materials.glass, block(2.25, 1.0, 3.25, x, 1.9, z + 0.5));
    batch.add(materials.trim, block(2.4, 0.2, 3.4, x, 2.9, z + 0.5));

    for (const side of [-1, 1]) {
        batch.add(materials.hazard, block(4.4, 0.12, 0.12, x + side * 3.6, 1.05, z - 2.2));
    }

    // The sign over the road: the white wordmark on the blue band, facing the port.
    const texture = canvasTexture(1024, 128, (context, width, height) => {
        context.fillStyle = '#007aff';
        context.fillRect(0, 0, width, height);
        drawContained(context, art.wordmark, width * 0.3, height * 0.15, width * 0.4, height * 0.7, 0.5);
    });
    const sign = new THREE.MeshStandardMaterial({ map: texture, roughness: 0.5, emissive: 0xffffff, emissiveMap: texture, emissiveIntensity: 0.35 });

    // On both faces of the canopy: towards the quay and towards the town.
    for (const side of [-1, 1]) {
        batch.add(sign, new THREE.PlaneGeometry(span + 2, 0.9).rotateY(side < 0 ? Math.PI : 0).translate(x, 6.4, z + side * 4.08));
    }
}

/**
 * High masts with a crown of floodlights over the yard and along the quay road, and street lamps along the road out.
 */
function buildMasts(batch, glows, materials, pools) {
    const masts = [];

    for (let x = -300; x <= 120; x += 70) {
        masts.push([x, 33]);
        masts.push([x + 35, 78]);
    }

    for (const [x, z] of masts) {
        batch.add(materials.graphite, new THREE.CylinderGeometry(0.22, 0.42, 30, 10).translate(x, 15, z));
        batch.add(materials.graphite, block(3.2, 0.25, 3.2, x, 30, z));

        for (let index = 0; index < 6; index++) {
            const angle = (index / 6) * Math.PI * 2;
            const lx = x + Math.cos(angle) * 1.3;
            const lz = z + Math.sin(angle) * 1.3;
            batch.add(materials.floodlight, block(0.55, 0.3, 0.55, lx, 29.7, lz));
            glows.add(lx, 29.55, lz, 0xffcf8f, 3.4, 0.9);
        }

        pools.push([x, z, 70, 1]);
    }

    // Street lamps along the road out of the port.
    const point = new THREE.Vector3();
    const tangent = new THREE.Vector3();
    const length = roadCurve.getLength();

    for (let distance = 0; distance < length; distance += 34) {
        const t = distance / length;
        roadCurve.getPointAt(t, point);
        roadCurve.getTangentAt(t, tangent);

        // Only along the stretch outside the port, where the masts don't reach.
        if (point.x < 140) {
            continue;
        }

        const side = new THREE.Vector3(-tangent.z, 0, tangent.x).multiplyScalar(ROAD_WIDTH / 2 + 1.4);
        const foot = point.clone().sub(side);
        const head = point.clone().sub(side.clone().multiplyScalar(0.62)).setY(10.2);
        batch.add(materials.graphite, new THREE.CylinderGeometry(0.12, 0.16, 10.4, 8).translate(foot.x, 5.2, foot.z));
        batch.add(materials.graphite, bar(new THREE.Vector3(foot.x, 10.2, foot.z), head, 0.12));
        batch.add(materials.lamp, block(0.7, 0.14, 0.32, head.x, 10.1, head.z));
        glows.add(head.x, 10, head.z, 0xffd9a8, 2.6, 0.9);
        pools.push([head.x, head.z, 20, 0.85]);
    }
}

/**
 * The container yard behind the road: blocks of stacks one to four high, about one box in seven an EGS box.
 */
function yard(materials, art) {
    const next = random(17);
    const boxes = [];
    const bay = containerSize.length + 0.35;
    const row = containerSize.width + 0.32;

    for (const [blockZ, rows] of [[40, 6], [58, 6]]) {
        for (let blockX = -290; blockX < 110; blockX += 8 * bay + 10) {
            for (let b = 0; b < 8; b++) {
                for (let r = 0; r < rows; r++) {
                    const tiers = Math.floor(next() * 4.4);

                    for (let tier = 0; tier < tiers; tier++) {
                        boxes.push({
                            x: blockX + b * bay,
                            y: tier * (containerSize.height + 0.01),
                            z: blockZ + r * row,
                            color: boxColors[Math.floor(next() * boxColors.length)],
                            egs: next() < 0.14,
                            yaw: next() < 0.5 ? 0 : Math.PI,
                        });
                    }
                }
            }
        }
    }

    return createStacks(materials, art, boxes);
}

/**
 * Flat wagons with boxes on the track under the cranes, west of the berth.
 */
function wagons(materials, art) {
    const group = new THREE.Group();
    const parts = new Batch();
    const boxes = [];
    const next = random(9);

    for (let index = 0; index < 5; index++) {
        const x = -150 + index * 14.6;
        parts.add(materials.graphite, block(13.6, 0.35, 2.7, x, 1.15, quay.track));
        parts.add(materials.crane, block(13.4, 0.5, 0.2, x, 0.85, quay.track - 1.25), block(13.4, 0.5, 0.2, x, 0.85, quay.track + 1.25));

        for (const end of [-1, 1]) {
            parts.add(materials.graphite, block(2.4, 0.5, 2.0, x + end * 5, 0.6, quay.track));

            for (const axle of [-0.8, 0.8]) {
                for (const side of [-1, 1]) {
                    parts.add(materials.steel, drum(0.42, 0.12, x + end * 5 + axle, 0.45, quay.track + side * 0.76, 14));
                }
            }
        }

        for (const half of [-1, 1]) {
            if (next() < 0.85) {
                boxes.push({ x: x + half * 3.2, y: 1.33, z: quay.track, color: boxColors[Math.floor(next() * boxColors.length)], egs: next() < 0.3 });
            }
        }
    }

    group.add(parts.build());
    group.add(createStacks(materials, art, boxes));

    return group;
}

/**
 * Long warehouses behind the yard: white walls with a blue band and loading doors, light grey pitched roofs as on the
 * owner's reference picture, and the EGS wordmark on the gable facing the quay.
 */
function warehouses(materials, art) {
    const parts = new Batch();
    const roof = new THREE.MeshStandardMaterial({ color: 0xc3c7cb, roughness: 0.6, metalness: 0.35 });
    const signs = [];

    for (const [x, z, length, width] of [[-250, 100, 84, 30], [-150, 100, 84, 30], [-50, 100, 84, 30], [50, 100, 70, 30]]) {
        const height = 11;
        parts.add(materials.house, block(length, height, width, x, height / 2, z));
        parts.add(materials.brand, block(length + 0.1, 1.1, width + 0.1, x, height - 1.2, z));

        // A pitched roof: two slopes meeting at the ridge, and the gable triangles at the ends.
        const pitch = 3.2;
        const shape = new THREE.Shape([new THREE.Vector2(-width / 2 - 0.4, 0), new THREE.Vector2(width / 2 + 0.4, 0), new THREE.Vector2(0, pitch)]);
        const prism = new THREE.ExtrudeGeometry(shape, { depth: length + 0.8, bevelEnabled: false }).rotateY(Math.PI / 2).translate(x - length / 2 - 0.4, height, z);
        parts.add(roof, prism);

        for (let door = x - length / 2 + 6; door < x + length / 2 - 4; door += 9) {
            parts.add(materials.trim, block(4.4, 5, 0.1, door, 2.5, z - width / 2 - 0.02));
        }

        signs.push([x + length / 2 + 0.06, height - 4.2, z]);
    }

    const group = new THREE.Group();
    group.add(parts.build());

    const texture = canvasTexture(1024, 256, (context, width, height) => {
        drawContained(context, art.wordmarkBlue, width * 0.05, height * 0.1, width * 0.9, height * 0.8, 0.5);
    });
    const material = new THREE.MeshStandardMaterial({ map: texture, transparent: true, roughness: 0.5, polygonOffset: true, polygonOffsetFactor: -2 });

    for (const [x, y, z] of signs) {
        const sign = new THREE.Mesh(new THREE.PlaneGeometry(16, 4), material);
        sign.position.set(x, y, z);
        sign.rotation.y = Math.PI / 2;
        group.add(sign);
    }

    return group;
}

/**
 * The cranes that stand by along the quay, each in its own pose, baked into a few meshes.
 */
function standingCranes(materials, art) {
    // Booms turned along the quay or over the land and raised, so a ship can come alongside under them.
    const cranes = [
        { x: -44, slew: Math.PI / 2 + 0.35, reach: 18, hook: 30 },
        { x: -88, slew: Math.PI * 0.86, reach: 24, hook: 29 },
        { x: -132, slew: -Math.PI / 2 - 0.3, reach: 16, hook: 31 },
        { x: -176, slew: Math.PI * 0.92, reach: 20, hook: 26 },
        { x: 46, slew: -Math.PI / 2 - 0.45, reach: 19, hook: 28 },
        { x: 92, slew: Math.PI * 1.1, reach: 22, hook: 27 },
    ].map(({ x, slew, reach, hook }) => {
        const crane = createPortalCrane(materials, art);
        crane.group.position.set(x, 0, quay.craneZ);
        crane.setSlew(slew);
        crane.setReach(reach);
        crane.setHook(hook);
        crane.setLock(0);

        return crane.group;
    });

    return freeze(cranes);
}

export { portal };
