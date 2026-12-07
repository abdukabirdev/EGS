import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { Batch, Glows, bar, block, canvasTexture, drawContained, drum, rod, rounded } from './kit.js';

/**
 * A four-link level-luffing portal crane, like those on the quays of the owner's reference pictures: a deep blue portal
 * on four legs over the quay lanes, a column with a spiral stair round it, and on the slewing ring the white machinery house
 * with the cab, the A-frame, the boom and the jib. The pull rod from the top of the A-frame holds the jib, so its nose moves
 * almost level while the boom luffs. A container spreader hangs from the hook.
 *
 * Measures in metres. The origin is the middle of the portal at rail level; the rails run along x, `gauge` apart in z.
 */
export const portal = {
    gauge: 10.5,
    base: 10.5,
    deck: 9.8,
    ring: 16.2,
};

/** The linkage, in the plane of the boom above the slewing ring: u out along the boom, y up (see the comment of createPortalCrane). */
const PIVOT = new THREE.Vector2(1.6, 2.6);
const BOOM = 24;
const JIB_FRONT = 11;
const JIB_REAR = 7;
/** The height of the jib's nose above the ring, kept while the boom luffs. */
const NOSE = 22.75;
const APEX = new THREE.Vector2(-5, 12);
/** The boom's angles at the longest and the shortest reach. */
const LUFF = [THREE.MathUtils.degToRad(50), THREE.MathUtils.degToRad(84)];
/** Height of the hook block over the spreader. */
const SLINGS = 2.8;

/**
 * The jib and its nose for a boom angle: the jib turns about the boom tip so that its nose stays at the NOSE height
 * (the pull rod, pinned at the A-frame, then keeps nearly the same length, within 1.5%).
 */
function linkage(theta) {
    const tip = new THREE.Vector2(PIVOT.x + BOOM * Math.cos(theta), PIVOT.y + BOOM * Math.sin(theta));
    const jib = Math.asin(THREE.MathUtils.clamp((NOSE - tip.y) / JIB_FRONT, -1, 1));
    const nose = new THREE.Vector2(tip.x + JIB_FRONT * Math.cos(jib), NOSE);
    const tail = new THREE.Vector2(tip.x - JIB_REAR * Math.cos(jib), tip.y - JIB_REAR * Math.sin(jib));

    return { tip, jib, nose, tail };
}

/**
 * The boom angle that puts the hook at a reach (metres out from the slewing axis); the reach shrinks as the boom rises.
 */
function luffFor(reach) {
    let [low, high] = LUFF;

    for (let step = 0; step < 32; step++) {
        const middle = (low + high) / 2;

        if (linkage(middle).nose.x > reach) {
            low = middle;
        } else {
            high = middle;
        }
    }

    return (low + high) / 2;
}

/** The shortest and the longest reach of the hook. */
export const reach = { min: linkage(LUFF[1]).nose.x, max: linkage(LUFF[0]).nose.x };

/**
 * The crane. The superstructure turns about the column: `setSlew(0)` points the boom at -z (over the water in front of the quay),
 * `setSlew(Math.PI)` at +z (over the land). Inside it, u (local +x) runs out along the boom and w (local z) across it.
 *
 * @param {Record<string, THREE.Material>} materials
 * @param {{ wordmarkBlue: HTMLImageElement }} art
 */
export function createPortalCrane(materials, art) {
    const group = new THREE.Group();

    const base = new Batch();
    const baseGlows = new Glows();
    buildPortal(base, baseGlows, materials);
    group.add(base.build(), baseGlows.build());

    const top = new THREE.Group();
    top.position.y = portal.ring;
    group.add(top);

    const house = new Batch();
    const houseGlows = new Glows();
    buildHouse(house, houseGlows, materials);
    top.add(house.build(), houseGlows.build());

    for (const side of [-1, 1]) {
        top.add(houseSign(materials, art, side));
    }

    const boom = new THREE.Group();
    boom.position.set(PIVOT.x, PIVOT.y, 0);
    const boomParts = new Batch();
    const boomGlows = new Glows();
    buildBoom(boomParts, boomGlows, materials);
    boom.add(boomParts.build(), boomGlows.build());
    top.add(boom);

    const jib = new THREE.Group();
    const jibParts = new Batch();
    const jibGlows = new Glows();
    buildJib(jibParts, jibGlows, materials);
    jib.add(jibParts.build(), jibGlows.build());
    top.add(jib);

    // The pull rod and the hoist ropes are unit-long members stretched and turned every frame.
    const pullRod = new THREE.Mesh(new THREE.BoxGeometry(0.42, 1, 0.42).translate(0, 0.5, 0), materials.crane);
    pullRod.castShadow = true;
    top.add(pullRod);

    const ropeGeometry = new THREE.CylinderGeometry(0.035, 0.035, 1, 6).translate(0, 0.5, 0);
    const ropes = [-0.32, 0.32].map(() => {
        const rope = new THREE.Mesh(ropeGeometry, materials.graphite);
        top.add(rope);

        return rope;
    });

    const hook = createHook(materials);
    top.add(hook.group);

    const state = { slew: 0, theta: LUFF[0], pose: linkage(LUFF[0]), height: 20, swayAlong: 0, swayAcross: 0 };
    const from = new THREE.Vector3();
    const to = new THREE.Vector3();

    const stretch = (member, a, b) => {
        const direction = to.subVectors(b, a);
        member.position.copy(a);
        member.scale.set(1, direction.length(), 1);
        member.quaternion.setFromUnitVectors(THREE.Object3D.DEFAULT_UP, direction.normalize());
    };

    const update = () => {
        const { tip, jib: angle, nose, tail } = state.pose;
        boom.rotation.z = state.theta;
        jib.position.set(tip.x, tip.y, 0);
        jib.rotation.z = angle;

        stretch(pullRod, from.set(APEX.x, APEX.y, 0), new THREE.Vector3(tail.x, tail.y, 0));

        // The spreader hangs under the nose, swinging a little out of plumb.
        const spreaderTop = state.height - portal.ring + hook.thickness;
        hook.group.position.set(nose.x + state.swayAlong, spreaderTop, state.swayAcross);
        const blockTop = new THREE.Vector3(nose.x + state.swayAlong, spreaderTop + SLINGS + 0.75, state.swayAcross);

        ropes.forEach((rope, index) => {
            const offset = index ? 0.32 : -0.32;
            stretch(rope, new THREE.Vector3(blockTop.x, blockTop.y, blockTop.z + offset), new THREE.Vector3(nose.x, nose.y - 0.55, offset));
        });
    };

    update();

    return {
        group,
        setSlew(angle) {
            state.slew = angle;
            top.rotation.y = Math.PI / 2 + angle;
        },
        setReach(distance) {
            state.theta = luffFor(distance);
            state.pose = linkage(state.theta);
            update();
        },
        setHook(height, swayAlong = 0, swayAcross = 0) {
            state.height = height;
            state.swayAlong = swayAlong;
            state.swayAcross = swayAcross;
            update();
        },
        setLock: hook.setLock,
        /** The world position of the middle of the spreader's underside. */
        hook(target) {
            group.updateMatrixWorld(true);
            hook.group.getWorldPosition(target);
            target.y -= hook.thickness;

            return target;
        },
        get slew() {
            return state.slew;
        },
    };
}

/**
 * A box tapering along +x from x0 to x1, its cross-section h × w (y × z) at each end centred on y0 and y1.
 */
function taper(x0, x1, h0, w0, h1, w1, y0 = 0, y1 = 0) {
    const geometry = new THREE.BoxGeometry(1, 1, 1);
    const position = geometry.attributes.position;

    for (let index = 0; index < position.count; index++) {
        const t = position.getX(index) + 0.5;
        position.setXYZ(
            index,
            x0 + (x1 - x0) * t,
            y0 + (y1 - y0) * t + position.getY(index) * (h0 + (h1 - h0) * t),
            position.getZ(index) * (w0 + (w1 - w0) * t),
        );
    }

    geometry.computeVertexNormals();

    return geometry;
}

/**
 * A tapering member from a to b, e.g. a leg of the portal.
 */
function taperedBar(a, b, size0, size1) {
    const direction = new THREE.Vector3().subVectors(b, a);
    const geometry = taper(0, direction.length(), size0, size0, size1, size1);
    const quaternion = new THREE.Quaternion().setFromUnitVectors(new THREE.Vector3(1, 0, 0), direction.normalize());

    return geometry.applyQuaternion(quaternion).translate(a.x, a.y, a.z);
}

function buildPortal(batch, glows, materials) {
    const { gauge, base: length, deck } = portal;
    const v = (x, y, z) => new THREE.Vector3(x, y, z);

    for (const sx of [-1, 1]) {
        for (const sz of [-1, 1]) {
            const x = sx * length / 2;
            const z = sz * gauge / 2;

            // The bogies: an equalising beam on two bogie frames of two wheels each, with striped buffers at the outer end.
            batch.add(materials.crane, block(4.6, 0.7, 1.0, x, 1.35, z));
            batch.add(materials.hazard, block(2.0, 0.55, 0.9, x - 1.15, 0.78, z), block(2.0, 0.55, 0.9, x + 1.15, 0.78, z));
            batch.add(materials.hazard, block(0.5, 0.55, 0.7, x + sx * 2.55, 1.2, z));

            for (const offset of [-1.65, -0.65, 0.65, 1.65]) {
                batch.add(materials.graphite, drum(0.36, 0.34, x + offset, 0.36, z, 16));
            }

            // The leg leans in towards the top of the portal.
            batch.add(materials.crane, taperedBar(v(x, 1.6, z), v(sx * (length / 2 - 1.0), deck - 0.4, sz * (gauge / 2 - 0.55)), 1.35, 1.05));
        }

        // Bracing between the two legs on each rail, clear of the lanes that run under the portal.
        for (const sz of [-1, 1]) {
            const z = sz * (gauge / 2 - 0.45);
            batch.add(materials.crane,
                bar(v(sx * (length / 2 - 0.55), 4.2, z), v(0, deck - 1.25, z), 0.42),
            );
        }
    }

    // The ring of girders on top of the legs and the deck plate the column stands on.
    for (const sz of [-1, 1]) {
        batch.add(materials.crane, block(length - 0.8, 1.3, 1.1, 0, deck - 0.65, sz * (gauge / 2 - 0.55)));
    }

    for (const sx of [-1, 1]) {
        batch.add(materials.crane, block(1.1, 1.3, gauge - 0.4, sx * (length / 2 - 1.0), deck - 0.65, 0));
    }

    batch.add(materials.crane, block(length - 0.4, 0.3, gauge - 0.2, 0, deck + 0.15, 0));

    // Handrails round the deck.
    for (const sz of [-1, 1]) {
        batch.add(materials.safety, block(length - 0.4, 0.06, 0.06, 0, deck + 1.35, sz * (gauge / 2 - 0.15)));
    }

    for (const sx of [-1, 1]) {
        batch.add(materials.safety, block(0.06, 0.06, gauge - 0.2, sx * (length / 2 - 0.2), deck + 1.35, 0));
    }

    for (let x = -length / 2 + 0.2; x <= length / 2 - 0.1; x += 1.7) {
        for (const sz of [-1, 1]) {
            batch.add(materials.safety, block(0.05, 1.2, 0.05, x, deck + 0.75, sz * (gauge / 2 - 0.15)));
        }
    }

    // The cable reel on the landside leg, as on the reference cranes.
    const reel = { x: length / 2 + 0.75, y: 2.4, z: gauge / 2 + 0.75 };
    batch.add(materials.safety, drum(1.55, 0.12, reel.x, reel.y, reel.z - 0.25, 32), drum(1.55, 0.12, reel.x, reel.y, reel.z + 0.25, 32));
    batch.add(materials.graphite, drum(1.0, 0.42, reel.x, reel.y, reel.z, 24));

    for (let spoke = 0; spoke < 6; spoke++) {
        const angle = (spoke / 6) * Math.PI;
        const dx = Math.cos(angle) * 1.5;
        const dy = Math.sin(angle) * 1.5;
        batch.add(materials.safety, bar(v(reel.x - dx, reel.y - dy, reel.z + 0.3), v(reel.x + dx, reel.y + dy, reel.z + 0.3), 0.08));
    }

    batch.add(materials.crane, block(0.6, 2.6, 0.5, reel.x - 0.45, 1.6, reel.z - 0.4));

    // The column, its landing and the spiral stair round it.
    batch.add(materials.crane, new THREE.CylinderGeometry(1.5, 1.7, portal.ring - deck - 0.5, 32).translate(0, (portal.ring + deck) / 2 + 0.05, 0));
    batch.add(materials.graphite, new THREE.CylinderGeometry(2.8, 2.8, 0.12, 32).translate(0, 13.1, 0));
    batch.add(materials.safety, new THREE.TorusGeometry(2.75, 0.04, 6, 40).rotateX(Math.PI / 2).translate(0, 14.2, 0));

    const steps = 38;
    let previous = null;

    for (let step = 0; step < steps; step++) {
        const angle = (step / steps) * Math.PI * 2 * 0.9 + 0.6;
        const y = deck + 0.5 + (step / steps) * (13.1 - deck - 0.5);
        const inner = 1.6;
        const outer = 2.45;
        const middle = (inner + outer) / 2;
        batch.add(materials.graphite, block(outer - inner, 0.06, 0.32, middle, y, 0).rotateY(-angle));

        const post = v(Math.cos(angle) * outer, y + 1.0, Math.sin(angle) * outer);

        if (step % 3 === 0) {
            batch.add(materials.safety, bar(v(post.x, y, post.z), post, 0.04));
        }

        if (previous) {
            batch.add(materials.safety, bar(previous, post, 0.045));
        }

        previous = post;
    }

    // The slewing ring.
    batch.add(materials.graphite, new THREE.CylinderGeometry(2.4, 2.4, 0.45, 40).translate(0, portal.ring - 0.25, 0));

    // A lamp on each landing.
    for (const sx of [-1, 1]) {
        batch.add(materials.lamp, block(0.3, 0.2, 0.3, sx * (length / 2 - 0.3), deck + 1.5, gauge / 2 - 0.15));
        glows.add(sx * (length / 2 - 0.3), deck + 1.5, gauge / 2 - 0.15, 0xffe2b0, 2.2, 0.8);
    }
}

function buildHouse(batch, glows, materials) {
    const v = (x, y, z) => new THREE.Vector3(x, y, z);

    // The turntable and the house on it, with a blue band under the roof, windows, louvres and a door.
    batch.add(materials.crane, block(9.6, 0.8, 5.9, -1.8, 0.4, 0));
    batch.add(materials.house, rounded(7.2, 4.6, 5.4, 0.12, -2.8, 3.1, 0));
    batch.add(materials.crane, block(7.3, 0.55, 5.5, -2.8, 4.95, 0), block(7.6, 0.18, 5.8, -2.8, 5.48, 0));

    for (const side of [-1, 1]) {
        for (const x of [-5.4, -0.6]) {
            batch.add(materials.glass, block(1.1, 0.75, 0.04, x, 3.75, side * 2.71));
        }

        batch.add(materials.trim, block(0.9, 2.0, 0.04, -1.6, 1.85, side * 2.71));
    }

    for (let y = 1.6; y < 4.4; y += 0.32) {
        batch.add(materials.trim, block(0.05, 0.14, 3.6, -6.42, y, 0));
    }

    // The counterweight at the back and the air conditioner on the roof.
    batch.add(materials.crane, rounded(1.9, 3.0, 4.8, 0.08, -7.4, 2.4, 0));
    batch.add(materials.house, block(2.0, 0.3, 5.0, -7.4, 4.05, 0));
    batch.add(materials.house, block(1.4, 0.7, 1.8, -4.6, 5.95, 1.2));
    batch.add(materials.trim, drum(0.42, 0.05, -4.6, 6.0, 2.12, 18));

    // The A-frame: two legs from the front of the house and two from its back to the head that holds the pull rod.
    for (const side of [-1, 1]) {
        batch.add(materials.crane,
            taperedBar(v(0.5, 5.4, side * 2.1), v(APEX.x + 0.35, APEX.y - 0.3, side * 0.75), 0.7, 0.5),
            taperedBar(v(-6.0, 5.4, side * 2.1), v(APEX.x - 0.35, APEX.y - 0.3, side * 0.75), 0.7, 0.5),
        );
        // A ladder up the back leg.
        batch.add(materials.safety, bar(v(-6.35, 5.6, side * 0.32), v(APEX.x - 0.75, APEX.y - 0.7, side * 0.32), 0.05));
    }

    batch.add(materials.crane, block(1.5, 1.0, 2.1, APEX.x, APEX.y, 0));
    batch.add(materials.graphite, drum(0.35, 2.3, APEX.x, APEX.y, 0, 16));
    batch.add(materials.aviation, block(0.2, 0.2, 0.2, APEX.x, APEX.y + 0.65, 0));
    glows.add(APEX.x, APEX.y + 0.7, 0, 0xff3322, 2.6, 1);

    // The lugs of the boom foot.
    for (const side of [-1, 1]) {
        batch.add(materials.crane, block(1.4, 2.4, 0.35, PIVOT.x - 0.3, 1.8, side * 1.05));
    }

    // The cab beside the boom foot, glazed on three sides, lit from within.
    batch.add(materials.house, rounded(2.2, 2.6, 2.0, 0.1, 1.9, 2.3, 2.45));
    batch.add(materials.glass,
        block(0.04, 1.6, 1.7, 3.01, 2.6, 2.45),
        block(1.7, 1.5, 0.04, 2.0, 2.65, 3.46),
    );
    batch.add(materials.cabin, block(1.6, 1.0, 1.2, 1.9, 2.4, 2.45));
    batch.add(materials.crane, block(2.4, 0.16, 2.2, 1.9, 3.68, 2.45));

    // Floodlights on the front of the house, aimed down the boom.
    for (const side of [-1, 1]) {
        batch.add(materials.floodlight, block(0.2, 0.32, 0.5, 0.92, 4.4, side * 1.6));
        glows.add(1.05, 4.4, side * 1.6, 0xffd29a, 3.2, 1);
    }
}

function buildBoom(batch, glows, materials) {
    const v = (x, y, z) => new THREE.Vector3(x, y, z);
    // Half the depth of the girder along it: it tapers from 1.5 m at the foot to 0.85 m at the head.
    const half = (x) => (2.0 + (1.05 - 2.0) * (x / BOOM)) / 2;

    // A box girder tapering from the foot to the head, with a walkway and yellow handrails along its top.
    batch.add(materials.crane, taper(0, BOOM, 2.0, 2.3, 1.05, 1.2));
    batch.add(materials.crane, block(1.2, 1.0, 1.6, BOOM - 0.3, 0, 0));
    batch.add(materials.graphite, drum(0.3, 2.0, 0, 0, 0, 16), drum(0.3, 1.8, BOOM, 0, 0, 16));
    batch.add(materials.graphite, taper(1.5, BOOM - 1.5, 0.05, 0.8, 0.05, 0.8, half(1.5) + 0.03, half(BOOM - 1.5) + 0.03));

    for (const side of [-1, 1]) {
        batch.add(materials.safety, bar(v(1.5, half(1.5) + 1.0, side * 0.5), v(BOOM - 1.5, half(BOOM - 1.5) + 1.0, side * 0.5), 0.05));

        for (let x = 1.5; x <= BOOM - 1.4; x += 2.25) {
            batch.add(materials.safety, block(0.05, 1.0, 0.05, x, half(x) + 0.5, side * 0.5));
        }
    }

    // Two floodlights under the boom light the hook's way down.
    for (const x of [9, 15]) {
        batch.add(materials.floodlight, block(0.5, 0.18, 0.5, x, -half(x) - 0.09, 0));
        glows.add(x, -half(x) - 0.25, 0, 0xffd7a0, 3, 0.9);
    }
}

function buildJib(batch, glows, materials) {
    // The jib: deep at the boom tip, slender to the nose and to the tail where the pull rod is pinned.
    batch.add(materials.crane,
        taper(0, JIB_FRONT - 0.5, 1.6, 1.35, 0.75, 0.9, 0, 0.1),
        taper(-JIB_REAR, 0, 1.0, 1.1, 1.6, 1.35, 0.1, 0),
    );
    batch.add(materials.graphite, drum(0.28, 1.7, -JIB_REAR + 0.2, 0.1, 0, 14));

    // The nose with its rope sheaves.
    batch.add(materials.safety, block(1.1, 1.3, 1.25, JIB_FRONT - 0.2, -0.1, 0));
    batch.add(materials.graphite, drum(0.55, 1.35, JIB_FRONT - 0.2, -0.55, 0, 20));

    // The top of the jib along it, for the handrails.
    const top = (x) => (x >= 0 ? 0.1 * (x / (JIB_FRONT - 0.5)) + (1.6 - 0.85 * (x / (JIB_FRONT - 0.5))) / 2 : 0.1 * (-x / JIB_REAR) + (1.6 - 0.6 * (-x / JIB_REAR)) / 2);
    const v = (x, y, z) => new THREE.Vector3(x, y, z);

    for (const side of [-1, 1]) {
        batch.add(materials.safety,
            bar(v(-JIB_REAR + 0.8, top(-JIB_REAR + 0.8) + 0.9, side * 0.45), v(0, top(0) + 0.9, side * 0.45), 0.05),
            bar(v(0, top(0) + 0.9, side * 0.45), v(JIB_FRONT - 1.2, top(JIB_FRONT - 1.2) + 0.9, side * 0.45), 0.05),
        );

        for (const x of [-JIB_REAR + 0.8, -3.5, 0, 3.5, 7, JIB_FRONT - 1.2]) {
            batch.add(materials.safety, block(0.05, 0.9, 0.05, x, top(x) + 0.45, side * 0.45));
        }
    }

    batch.add(materials.aviation, block(0.22, 0.22, 0.22, JIB_FRONT - 0.2, 0.7, 0));
    glows.add(JIB_FRONT - 0.2, 0.75, 0, 0xff3322, 2.6, 1);
}

/**
 * The hook block and the container spreader on four slings, with lights at the twist locks: amber while open, green when locked.
 */
function createHook(materials) {
    const group = new THREE.Group();
    const parts = new Batch();
    const thickness = 0.4;

    // The spreader, its long side across the boom (along w), so a box hangs crosswise as on a real portal crane.
    const length = 6.06;
    const width = 2.44;
    const v = (x, y, z) => new THREE.Vector3(x, y, z);

    for (const side of [-1, 1]) {
        parts.add(materials.safety, block(0.3, thickness, length - 0.1, side * (width / 2 - 0.2), -thickness / 2, 0));
    }

    for (const end of [-1, 1]) {
        parts.add(materials.safety, block(width, thickness, 0.3, 0, -thickness / 2, end * (length / 2 - 0.15)));
    }

    parts.add(materials.safety, block(2.1, 0.6, 1.4, 0, 0.1, 0));
    parts.add(materials.graphite, block(1.9, 0.12, 1.2, 0, 0.45, 0));

    for (const x of [-1, 1]) {
        for (const z of [-1, 1]) {
            parts.add(materials.graphite, block(0.24, 0.24, 0.24, x * (width / 2 - 0.12), -thickness - 0.05, z * (length / 2 - 0.12)));
            parts.add(materials.graphite, rod(v(x * (width / 2 - 0.2), 0, z * (length / 2 - 0.25)), v(x * 0.25, SLINGS, z * 0.25), 0.03));
        }
    }

    // The hook block.
    parts.add(materials.safety, rounded(0.9, 1.3, 0.8, 0.1, 0, SLINGS + 0.25, 0));
    parts.add(materials.graphite, drum(0.42, 0.9, 0, SLINGS + 0.55, 0, 18).rotateY(Math.PI / 2));
    parts.add(materials.graphite, block(0.18, 0.5, 0.18, 0, SLINGS - 0.45, 0));

    const mesh = parts.build();
    group.add(mesh);

    const lockLights = new THREE.MeshStandardMaterial({ color: 0xff9a1a, emissive: 0xff9a1a, emissiveIntensity: 2 });
    const locked = new THREE.Color(0x2bff7a);
    const open = new THREE.Color(0xff9a1a);
    const lights = [];

    for (const x of [-1, 1]) {
        for (const z of [-1, 1]) {
            lights.push(block(0.14, 0.14, 0.14, x * (width / 2 - 0.12), 0.05, z * (length / 2 - 0.12)));
        }
    }

    group.add(new THREE.Mesh(mergeGeometries(lights), lockLights));

    return {
        group,
        thickness,
        setLock(amount) {
            lockLights.color.copy(open).lerp(locked, amount);
            lockLights.emissive.copy(lockLights.color);
        },
    };
}

const signs = new WeakMap();

/**
 * The EGS wordmark on the sides of the machinery house; the paint is made once and shared by all the cranes.
 */
function houseSign(materials, art, side) {
    if (! signs.has(art)) {
        const texture = canvasTexture(1024, 256, (context, width, height) => {
            drawContained(context, art.wordmarkBlue, width * 0.04, height * 0.1, width * 0.92, height * 0.8, 0.5);
        });
        signs.set(art, new THREE.MeshStandardMaterial({ map: texture, transparent: true, roughness: 0.5, polygonOffset: true, polygonOffsetFactor: -2 }));
    }

    const sign = new THREE.Mesh(new THREE.PlaneGeometry(4.2, 1.05), signs.get(art));
    sign.position.set(-3.6, 2.35, side * 2.705);
    sign.rotation.y = side < 0 ? Math.PI : 0;

    return sign;
}
