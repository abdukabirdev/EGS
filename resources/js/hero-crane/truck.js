import * as THREE from 'three';
import { Batch, Glows, block, canvasTexture, contactShadow, drawContained, drum, rounded } from './kit.js';

/**
 * A European cab-over tractor with a 20-foot skeletal trailer, in real measures (metres): the rig is 10.5 m long and 2.5 m wide,
 * the cab roof is 3.95 m high. +x is forward, y = 0 is the road. The cab is white with the EGS livery. The evening has come:
 * the headlights, the marker lights and the tail lights are on, with halos. Only the wheels move (they turn with the distance driven).
 */
export const WHEEL_RADIUS = 0.52;

/** Where the container stands on the trailer: the middle of its floor. */
export const deck = { x: -1.4, y: 1.36 };

/**
 * @param {Record<string, THREE.Material>} materials
 * @param {{ wordmark: HTMLImageElement }} art
 */
export function createTruck(materials, art) {
    const group = new THREE.Group();
    const body = new Batch();
    const wheels = [];

    buildCab(body, materials);
    buildChassis(body, materials);
    buildTrailer(body, materials);
    group.add(body.build());

    for (const side of [-1, 1]) {
        group.add(livery(materials, art, side));
    }

    // Front axle with single tyres, the drive axle and the two trailer axles with twin tyres.
    for (const [x, twin] of [[4.45, false], [0.75, true], [-3.0, true], [-4.3, true]]) {
        for (const side of [-1, 1]) {
            const wheel = createWheel(materials, twin, side);
            wheel.position.set(x, WHEEL_RADIUS, side * (twin ? 0.93 : 1.03));
            group.add(wheel);
            wheels.push(wheel);
        }
    }

    // Soft dark blots under the wheels and the whole rig ground it on the road.
    for (const x of [4.45, 0.75, -3.65]) {
        const blot = contactShadow(x < 0 ? 2.6 : 1.5, 3.1, 0.5);
        blot.position.set(x, 0.012, 0);
        group.add(blot);
    }

    const under = contactShadow(11.5, 3.6, 0.32);
    under.position.set(0.6, 0.01, 0);
    group.add(under);

    group.add(createLights());

    return {
        group,
        /** Turns the wheels for the distance the rig has driven (metres). */
        roll(distance) {
            for (const wheel of wheels) {
                wheel.rotation.z = -distance / WHEEL_RADIUS;
            }
        },
    };
}

/**
 * Leans the upper part of the cab back, as real cabs are raked above the grille.
 */
function rake(geometry, from = 1.9, amount = 0.075) {
    const position = geometry.attributes.position;

    for (let index = 0; index < position.count; index++) {
        const y = position.getY(index);

        if (y > from) {
            position.setX(index, position.getX(index) - (y - from) * amount);
        }
    }

    position.needsUpdate = true;
    geometry.computeVertexNormals();

    return geometry;
}

function buildCab(batch, materials) {
    const front = 5.85;

    // The body: the cab, then the high roof set slightly back, both raked.
    batch.add(materials.paint,
        rake(rounded(2.25, 1.95, 2.45, 0.11, front - 1.125, 2.025, 0, 4)),
        rake(rounded(2.12, 0.98, 2.38, 0.16, front - 1.16, 3.46, 0, 4)),
    );

    // Windscreen and side windows.
    batch.add(materials.glass,
        rake(rounded(0.04, 0.86, 2.18, 0.015, front + 0.004, 2.55, 0)),
    );

    for (const side of [-1, 1]) {
        batch.add(materials.glass, rake(block(0.72, 0.7, 0.02, front - 0.52, 2.52, side * 1.226)));
        // Door seams and the handle.
        batch.add(materials.trim,
            rake(block(0.012, 1.72, 0.006, front - 1.62, 2.05, side * 1.227)),
            rake(block(0.012, 1.4, 0.006, front - 0.12, 1.9, side * 1.227)),
            block(0.16, 0.035, 0.03, front - 1.42, 2.0, side * 1.235),
        );
        // Steps under the door.
        batch.add(materials.trim,
            block(0.62, 0.06, 0.3, front - 0.7, 0.64, side * 1.08),
            block(0.62, 0.06, 0.24, front - 0.7, 0.93, side * 1.12),
        );
        // Mirror arm and housing.
        batch.add(materials.trim, rake(block(0.05, 0.05, 0.26, front - 0.06, 2.82, side * 1.34)));
        batch.add(materials.paint, rounded(0.1, 0.5, 0.2, 0.035, front + 0.02, 2.55, side * 1.5));
        batch.add(materials.trim, block(0.04, 0.04, 0.1, front + 0.02, 2.88, side * 1.44));
        // Side wind deflector behind the cab.
        batch.add(materials.paint, rounded(0.36, 1.85, 0.05, 0.02, front - 2.38, 2.95, side * 1.2));
        // Front wheel arch.
        batch.add(materials.trim,
            new THREE.CylinderGeometry(0.62, 0.62, 0.36, 28, 1, true, Math.PI / 2, Math.PI)
                .rotateX(Math.PI / 2)
                .translate(4.45, WHEEL_RADIUS, side * 1.04),
        );
    }

    // Grille with its chrome bars, headlights, bumper and sun visor.
    batch.add(materials.trim, rounded(0.05, 0.72, 1.82, 0.02, front + 0.01, 1.66, 0));

    for (const y of [1.42, 1.62, 1.82]) {
        batch.add(materials.chrome, block(0.02, 0.025, 1.7, front + 0.04, y, 0));
    }

    for (const side of [-1, 1]) {
        batch.add(materials.lamp,
            rounded(0.06, 0.17, 0.4, 0.03, front + 0.03, 1.2, side * 0.92),
            // The daytime running light over the headlight and the fog light in the bumper.
            block(0.03, 0.025, 0.38, front + 0.06, 1.31, side * 0.92),
            rounded(0.04, 0.1, 0.22, 0.02, front + 0.15, 0.68, side * 0.8),
        );
        batch.add(materials.amber, block(0.04, 0.05, 0.12, front + 0.05, 1.2, side * 1.16));
    }

    // The badge in the grille.
    batch.add(materials.brandGloss, rounded(0.03, 0.14, 0.46, 0.02, front + 0.06, 1.97, 0));

    batch.add(materials.trim,
        rounded(0.22, 0.5, 2.46, 0.07, front + 0.03, 0.8, 0),
        block(0.06, 0.06, 2.0, front + 0.12, 0.6, 0),
    );
    batch.add(materials.trim, rake(rounded(0.26, 0.06, 2.3, 0.025, front - 0.04, 3.02, 0)));

    // Roof marker lights along the top of the windscreen.
    for (const z of [-0.6, -0.3, 0, 0.3, 0.6]) {
        batch.add(materials.amber, rake(block(0.05, 0.05, 0.12, front - 0.1, 3.97, z)));
    }
}

function buildChassis(batch, materials) {
    for (const side of [-1, 1]) {
        batch.add(materials.trim, block(6.0, 0.3, 0.1, 2.6, 0.9, side * 0.42));
        // The fuel tank and the battery box between the axles.
        batch.add(materials.rim, new THREE.CylinderGeometry(0.3, 0.3, 1.45, 28).rotateZ(Math.PI / 2).translate(2.45, 0.8, side * 0.95));
        batch.add(materials.trim,
            block(0.05, 0.62, 0.62, 1.7, 0.8, side * 0.95),
            block(0.05, 0.62, 0.62, 3.2, 0.8, side * 0.95),
            rounded(0.62, 0.5, 0.5, 0.04, 3.75, 0.86, side * 0.98),
        );
        // Mudguard over the drive axle.
        batch.add(materials.trim,
            new THREE.CylinderGeometry(0.6, 0.6, 0.72, 24, 1, true, Math.PI / 2, Math.PI)
                .rotateX(Math.PI / 2)
                .translate(0.75, WHEEL_RADIUS, side * 0.93),
        );
    }

    // Fifth wheel and the air tanks behind the cab.
    batch.add(materials.graphite, block(0.95, 0.1, 1.0, 1.05, 1.2, 0));
    batch.add(materials.trim, block(0.5, 0.45, 0.9, 3.05, 1.28, 0));
}

function buildTrailer(batch, materials) {
    const steel = materials.graphite;

    // Two main beams, the bolsters at both ends with their twist locks, and cross members.
    for (const side of [-1, 1]) {
        batch.add(steel, block(6.3, 0.32, 0.12, deck.x, 1.18, side * 0.5));
    }

    for (const x of [1.6, -4.4]) {
        batch.add(steel, block(0.24, 0.2, 2.42, x, 1.25, 0));

        for (const side of [-1, 1]) {
            batch.add(materials.steel, block(0.1, 0.05, 0.12, x < 0 ? -4.34 : 1.54, 1.37, side * 1.1));
        }
    }

    for (const x of [0.5, -0.6, -1.7, -2.6]) {
        batch.add(steel, block(0.12, 0.14, 1.12, x, 1.2, 0));
    }

    // Landing legs, raised for the road.
    for (const side of [-1, 1]) {
        batch.add(steel, block(0.12, 0.82, 0.12, -0.7, 0.66, side * 0.55));
        batch.add(steel, block(0.26, 0.05, 0.26, -0.7, 0.23, side * 0.55));
    }

    batch.add(steel, block(0.04, 0.04, 0.34, -0.7, 0.95, 0.72));

    // Axles, the long mudguards with flaps, the light bar with tail lights and plate, and the side guards.
    for (const x of [-3.0, -4.3]) {
        batch.add(steel, drum(0.08, 1.9, x, WHEEL_RADIUS, 0, 12));
    }

    for (const side of [-1, 1]) {
        batch.add(materials.trim,
            block(2.0, 0.03, 0.72, -3.65, 1.13, side * 0.93),
            block(0.02, 0.5, 0.66, -4.78, 0.62, side * 0.93),
        );
        batch.add(materials.steel,
            block(2.4, 0.07, 0.04, -1.6, 0.62, side * 1.16),
            block(2.4, 0.07, 0.04, -1.6, 0.9, side * 1.16),
        );

        for (const x of [-0.5, -1.6, -2.7]) {
            batch.add(steel, block(0.05, 0.38, 0.22, x, 0.86, side * 1.05));
        }

        batch.add(materials.tail, rounded(0.04, 0.12, 0.26, 0.02, -4.68, 0.86, side * 0.95));

        for (const x of [-0.6, -2.2]) {
            batch.add(materials.amber, block(0.1, 0.05, 0.03, x, 0.62, side * 1.18));
        }
    }

    batch.add(steel, block(0.12, 0.18, 2.4, -4.6, 0.86, 0));
    batch.add(materials.marking, block(0.02, 0.12, 0.5, -4.67, 0.86, 0));
}

/**
 * Halos around the lamps of the rig: headlights and fog lights, the amber markers on the cab corners and its roof,
 * the tail lights of the trailer and the amber side markers along it.
 */
function createLights() {
    const lights = new Glows();
    const add = (color, size, intensity, x, y, z) => lights.add(x, y, z, color, size, intensity);

    for (const side of [-1, 1]) {
        add(0xfff3e0, 2.8, 1, 5.96, 1.2, side * 0.92);
        add(0xfff3e0, 1.3, 0.8, 6.02, 0.68, side * 0.8);
        add(0xffa030, 0.8, 0.9, 5.94, 1.2, side * 1.18);
        add(0xff2418, 1.4, 0.95, -4.74, 0.86, side * 0.95);

        for (const x of [-0.6, -2.2]) {
            add(0xffa030, 0.45, 0.8, x, 0.62, side * 1.2);
        }
    }

    for (const z of [-0.6, -0.3, 0, 0.3, 0.6]) {
        add(0xffa030, 0.55, 0.75, 5.6, 3.98, z);
    }

    return lights.build();
}

/**
 * A wheel turning about its axle (z): a rounded tyre made on a lathe and a silver rim with its hub and nuts;
 * twin wheels put two tyres side by side.
 */
function createWheel(materials, twin, side) {
    const wheel = new THREE.Group();
    const parts = new Batch();
    const width = twin ? 0.3 : 0.32;
    const offsets = twin ? [-0.165, 0.165] : [0];

    for (const offset of offsets) {
        parts.add(materials.rubber, tyre(width).translate(0, 0, offset));
        parts.add(materials.rim, drum(0.3, width - 0.04, 0, 0, offset, 28));
    }

    // The visible face: a dished rim, the hub and ten nuts.
    const face = side * ((twin ? 0.165 : 0) + width / 2 - 0.01);
    parts.add(materials.rim, drum(0.27, 0.02, 0, 0, face, 28));
    parts.add(materials.trim, drum(0.21, 0.025, 0, 0, face + side * 0.004, 28));
    parts.add(materials.rim, drum(0.13, 0.08, 0, 0, face + side * 0.03, 20));

    for (let index = 0; index < 10; index++) {
        const angle = (index / 10) * Math.PI * 2;
        parts.add(materials.chrome, drum(0.018, 0.05, Math.cos(angle) * 0.165, Math.sin(angle) * 0.165, face + side * 0.022, 8));
    }

    wheel.add(parts.build());

    return wheel;
}

function tyre(width) {
    const half = width / 2;
    const profile = [
        [0.3, -half], [0.42, -half - 0.004], [0.485, -half + 0.004], [0.508, -half + 0.022], [0.52, -half + 0.06],
        [0.52, half - 0.06], [0.508, half - 0.022], [0.485, half - 0.004], [0.42, half + 0.004], [0.3, half],
    ].map(([radius, y]) => new THREE.Vector2(radius, y));

    return new THREE.LatheGeometry(profile, 40).rotateX(Math.PI / 2);
}

/**
 * The livery of a cab side: a blue sweep along the foot of the cab and the EGS wordmark under the roof line.
 */
function livery(materials, art, side) {
    const width = 2.1;
    const height = 2.75;
    const texture = canvasTexture(1024, Math.round(1024 * (height / width)), (context, w, h) => {
        context.fillStyle = '#007aff';
        context.beginPath();
        context.moveTo(0, h * 0.74);
        context.bezierCurveTo(w * 0.35, h * 0.72, w * 0.7, h * 0.8, w, h * 0.9);
        context.lineTo(w, h);
        context.lineTo(0, h);
        context.closePath();
        context.fill();

        context.strokeStyle = 'rgba(0, 122, 255, 0.55)';
        context.lineWidth = h * 0.008;
        context.beginPath();
        context.moveTo(0, h * 0.7);
        context.bezierCurveTo(w * 0.35, h * 0.68, w * 0.7, h * 0.76, w, h * 0.86);
        context.stroke();

        drawContained(context, art.wordmarkBlue, w * 0.1, h * 0.05, w * 0.8, h * 0.2, 0.5);
    });

    const material = materials.paint.clone();
    material.map = texture;
    material.transparent = true;
    material.polygonOffset = true;
    material.polygonOffsetFactor = -2;

    const decal = new THREE.Mesh(new THREE.PlaneGeometry(width, height), material);
    decal.position.set(4.62, 2.45, side * 1.2262);
    decal.rotation.y = side < 0 ? Math.PI : 0;

    return decal;
}
