import * as THREE from 'three';
import { Batch, Glows, bar, block, canvasTexture, drawContained, loft, palette, random, rounded } from './kit.js';
import { boxColors, containerSize, createStacks } from './container.js';

/**
 * A feeder container ship, 118 m long and 21 m wide: a navy hull on red antifouling with EGS GROUP along its sides,
 * five bays of boxes on the hatch covers, lashing bridges between them, a raised forecastle with its bulwark, and aft
 * the white accommodation with lit windows, the bridge with its wings and the blue funnel with the "G" of the logo.
 *
 * The origin is on the waterline amidships, on the centreline; the bow points to +x and the starboard side (+z) lies
 * against the quay.
 */
export const ship = { length: 118, beam: 21, deck: 4.2, hatch: 5.8 };

const AFT = -59;
const FORE = 59;
const KEEL = -6;
const TOP = 7.2;
const BAYS = [-31.8, -18.2, -4.6, 9.0, 22.6];
const ROWS = [-8.75, -6.25, -3.75, -1.25, 1.25, 3.75, 6.25, 8.75];
const HOUSE = { aft: -55.5, fore: -43.5, top: 19 };
const BOX = containerSize.height;

/** The box the crane takes off: bay 3, the forward half of the bay, the third row from the quay side, on top of a stack of four. */
export const heroSlot = { bay: 2, half: 1, row: 5, tier: 3 };

/**
 * The middle of the floor of a 20-foot slot on deck, in the ship's own space.
 */
export function slot({ bay, half, row, tier }) {
    return new THREE.Vector3(BAYS[bay] + half * 3.08, ship.hatch + tier * (BOX + 0.02), ROWS[row]);
}

const smooth = (t) => {
    const clamped = Math.min(Math.max(t, 0), 1);

    return clamped * clamped * (3 - 2 * clamped);
};

/**
 * The shape of the hull at a station: the half-breadth at the deck, the share of it kept down at the bilge (the bow and the
 * stern narrow into a V), the keel height and the deck height (the forecastle rises at the bow, with its bulwark on top).
 */
function hullAt(x) {
    let breadth = ship.beam / 2;
    let fullness = 1;
    let keel = KEEL;
    let deck = ship.deck + 3 * smooth((x - 33) / 2.5) + 1.3 * smooth((x - 34) / 1.5) + 0.6 * smooth((-46 - x) / 10);

    if (x > 26) {
        const t = (x - 26) / (FORE - 26);
        breadth = Math.max(0.3, breadth * Math.sqrt(Math.max(0, 1 - t ** 2.4)));
        fullness = 1 - 0.88 * t ** 0.75;
        keel = KEEL + 1.4 * t ** 3;
    }

    if (x < -42) {
        const t = (-42 - x) / (-42 - AFT);
        breadth -= 1.6 * t * t;
        fullness = 1 - 0.55 * t;
        keel = KEEL + 4.6 * t ** 1.5;
    }

    return { breadth, fullness, keel, deck };
}

/**
 * A cross-section of the hull from the port deck edge round the bilge and the keel to the starboard deck edge; at the bow the
 * stem rakes forward as it rises.
 */
function section(x) {
    const { breadth, fullness, keel, deck } = hullAt(x);
    const bilge = Math.max(0.12, breadth * fullness);
    const radius = Math.min(2.2, bilge * 0.6, (deck - keel) * 0.25);
    const half = [
        [breadth, deck],
        [breadth * 0.997, deck * 0.5],
        [breadth + (bilge - breadth) * 0.55, keel + (deck - keel) * 0.24],
        [bilge, keel + radius],
        [bilge - radius * 0.29, keel + radius * 0.29],
        [Math.max(0, bilge - radius), keel],
    ];
    const rake = 0.13 * smooth((x - 44) / 15);
    const point = ([z, y], side) => new THREE.Vector3(x + y * rake, y, z * side);

    return [
        ...half.map((point2) => point(point2, -1)),
        new THREE.Vector3(x + keel * rake, keel, 0),
        ...half.slice().reverse().map((point2) => point(point2, 1)),
    ];
}

/**
 * @param {Record<string, THREE.Material>} materials
 * @param {{ wordmark: HTMLImageElement, letter: HTMLImageElement, mono: string }} art
 */
export function createShip(materials, art) {
    const group = new THREE.Group();
    const parts = new Batch();
    const glows = new Glows();

    const stations = [];

    for (let x = AFT; x < FORE - 0.01; x += x < -40 || x > 24 ? 1.5 : 6) {
        stations.push(x);
    }

    stations.push(FORE);

    const hull = new THREE.Mesh(hullGeometry(stations), hullMaterial());
    hull.castShadow = true;
    hull.receiveShadow = true;
    group.add(hull);

    // The deck, a strip between the deck edges.
    group.add(deckMesh(stations, materials));

    for (const side of [-1, 1]) {
        group.add(hullLettering(art, side));
    }

    buildCargoDeck(parts, glows, materials);
    buildAccommodation(parts, glows, materials, art);
    buildForecastle(parts, glows, materials);
    group.add(parts.build());

    group.add(funnel(art, materials));
    const accommodation = accommodationBlock();
    group.add(accommodation);
    group.add(glows.build());

    // The boxes on deck: two 20-foot boxes or one 40-foot box per slot, stacks stepped lower towards the bow, about a fifth of them EGS boxes.
    const next = random(21);
    const boxes = [];

    BAYS.forEach((bayX, bay) => {
        ROWS.forEach((rowZ, row) => {
            const edge = Math.abs(row - 3.5) > 3;
            // The EGS box tops its bay, so the crane's pick is seen against the sky.
            const tiers = bay === heroSlot.bay
                ? (row === heroSlot.row ? heroSlot.tier : heroSlot.tier + 1 - (edge ? 1 : 0) - (next() < 0.3 ? 1 : 0))
                : Math.max(2, (bay < 3 ? 5 : 4) - (edge ? 1 : 0) - (next() < 0.3 ? 1 : 0));
            const long = bay !== heroSlot.bay && next() < 0.4;

            for (let tier = 0; tier < tiers; tier++) {
                const y = ship.hatch + tier * (BOX + 0.02);
                const egs = next() < 0.18;
                const color = boxColors[Math.floor(next() * boxColors.length)];

                if (long) {
                    boxes.push({ x: bayX, y, z: rowZ, long: true, color, egs: false, yaw: next() < 0.5 ? 0 : Math.PI });
                } else {
                    for (const half of [-1, 1]) {
                        boxes.push({ x: bayX + half * 3.08, y, z: rowZ, color: boxColors[Math.floor(next() * boxColors.length)], egs: egs && half > 0, yaw: half > 0 ? 0 : Math.PI });
                    }
                }
            }

            // The aft box beside the EGS box stays on its stack when the crane takes the EGS box off.
            if (bay === heroSlot.bay && row === heroSlot.row) {
                boxes.push({ x: bayX - 3.08, y: ship.hatch + heroSlot.tier * (BOX + 0.02), z: rowZ, color: 0xa8322b, yaw: Math.PI });
            }
        });
    });

    group.add(createStacks(materials, art, boxes));

    // The windows light up as the evening comes.
    return { group, windows: accommodation.material };
}

function hullGeometry(stations) {
    const geometry = loft(stations.map(section));
    const position = geometry.attributes.position;
    const uv = geometry.attributes.uv;

    // The paint goes by height: antifouling, the black boot-top at the waterline, then the navy topsides.
    for (let index = 0; index < position.count; index++) {
        uv.setXY(index, (position.getX(index) - AFT) / (FORE - AFT), (position.getY(index) - KEEL) / (TOP + 1.3 - KEEL));
    }

    // The flat transom closes the stern.
    const stern = section(AFT);
    const transom = new THREE.BufferGeometry().setFromPoints(stern);
    const fan = [];

    for (let index = 1; index < stern.length - 1; index++) {
        fan.push(0, index + 1, index);
    }

    transom.setIndex(fan);
    transom.computeVertexNormals();
    transom.setAttribute('uv', new THREE.Float32BufferAttribute(stern.flatMap((point) => [0, (point.y - KEEL) / (TOP + 1.3 - KEEL)]), 2));

    return mergeIndexed(geometry, transom);
}

function mergeIndexed(a, b) {
    const geometry = new THREE.BufferGeometry();
    const count = a.attributes.position.count;

    for (const name of ['position', 'normal', 'uv']) {
        const first = a.getAttribute(name);
        const second = b.getAttribute(name);
        const array = new Float32Array(first.array.length + second.array.length);
        array.set(first.array, 0);
        array.set(second.array, first.array.length);
        geometry.setAttribute(name, new THREE.BufferAttribute(array, first.itemSize));
    }

    geometry.setIndex([...a.index.array, ...[...b.index.array].map((index) => index + count)]);

    return geometry;
}

function hullMaterial() {
    const paint = canvasTexture(16, 512, (context, width, height) => {
        const at = (y) => height * (1 - (y - KEEL) / (TOP + 1.3 - KEEL));
        context.fillStyle = '#' + palette.hull.toString(16).padStart(6, '0');
        context.fillRect(0, 0, width, height);
        context.fillStyle = '#' + palette.antifouling.toString(16).padStart(6, '0');
        context.fillRect(0, at(-0.6), width, height);
        context.fillStyle = '#121417';
        context.fillRect(0, at(0.35), width, at(-0.6) - at(0.35));
        // A white line under the deck edge, and faint rust streaks down the topsides.
        context.fillStyle = 'rgba(255, 255, 255, 0.85)';
        context.fillRect(0, at(ship.deck - 0.4), width, 2);
    });

    return new THREE.MeshStandardMaterial({ map: paint, roughness: 0.55, metalness: 0.2, side: THREE.DoubleSide });
}

function deckMesh(stations, materials) {
    const positions = [];

    for (let index = 0; index < stations.length - 1; index++) {
        const a = hullAt(stations[index]);
        const b = hullAt(stations[index + 1]);
        // The deck runs under the bulwark of the forecastle, 1.3 m below the top of the hull side there.
        const deckA = a.deck - 1.3 * smooth((stations[index] - 34) / 1.5);
        const deckB = b.deck - 1.3 * smooth((stations[index + 1] - 34) / 1.5);
        const xa = stations[index];
        const xb = stations[index + 1];
        const quad = [[xa, deckA, -a.breadth], [xa, deckA, a.breadth], [xb, deckB, b.breadth], [xb, deckB, -b.breadth]];
        positions.push(...quad[0], ...quad[1], ...quad[2], ...quad[0], ...quad[2], ...quad[3]);
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.computeVertexNormals();

    const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ color: palette.deck, roughness: 0.8, side: THREE.DoubleSide }));
    mesh.receiveShadow = true;

    return mesh;
}

/**
 * EGS GROUP in white along the flat of each side.
 */
function hullLettering(art, side) {
    const texture = canvasTexture(2048, 320, (context, width, height) => {
        drawContained(context, art.wordmark, 0, height * 0.06, width, height * 0.88, 0.5);
    });
    const material = new THREE.MeshStandardMaterial({ map: texture, transparent: true, roughness: 0.5, polygonOffset: true, polygonOffsetFactor: -2 });
    const lettering = new THREE.Mesh(new THREE.PlaneGeometry(21, 3.3), material);
    lettering.position.set(-4, 2.25, side * (ship.beam / 2 + 0.02));
    lettering.rotation.y = side < 0 ? Math.PI : 0;

    return lettering;
}

function buildCargoDeck(batch, glows, materials) {
    const hatch = new THREE.MeshStandardMaterial({ color: 0x4f6a5a, roughness: 0.7, metalness: 0.3 });
    const grey = new THREE.MeshStandardMaterial({ color: 0xa9aeb4, roughness: 0.6, metalness: 0.4 });
    const v = (x, y, z) => new THREE.Vector3(x, y, z);

    for (const bayX of BAYS) {
        batch.add(hatch, block(12.9, ship.hatch - ship.deck - 0.05, 19.4, bayX, (ship.hatch + ship.deck) / 2, 0));
    }

    // Lashing bridges between the bays: two decks of grating on posts, with rails.
    for (let index = 0; index <= BAYS.length; index++) {
        const x = index === 0 ? BAYS[0] - 6.8 : BAYS[index - 1] + 6.8;

        for (const level of [2.7, 5.3]) {
            batch.add(grey, block(0.7, 0.08, 20, x, ship.hatch + level, 0));
            batch.add(grey, block(0.05, 0.05, 20, x + 0.33, ship.hatch + level + 1.0, 0));
        }

        for (let z = -10; z <= 10; z += 2.5) {
            batch.add(grey, block(0.12, 6.3, 0.12, x, ship.hatch + 3.15, z));
        }

        if (index > 0 && index < BAYS.length) {
            batch.add(materials.lamp, block(0.25, 0.2, 0.25, x, ship.hatch + 6.4, 9.5));
            glows.add(x, ship.hatch + 6.4, 9.5, 0xffe1b0, 2.4, 0.8);
        }
    }

    // Rails along the deck edges between the accommodation and the forecastle.
    for (const side of [-1, 1]) {
        batch.add(materials.house, bar(v(-42, ship.deck + 1.05, side * 10.35), v(33, ship.deck + 1.05, side * 10.35), 0.05));

        for (let x = -42; x <= 33; x += 3) {
            batch.add(materials.house, block(0.05, 1.05, 0.05, x, ship.deck + 0.52, side * 10.35));
        }
    }
}

function buildAccommodation(batch, glows, materials, art) {
    const { aft, fore, top } = HOUSE;
    const middle = (aft + fore) / 2;
    const deck = ship.deck + 0.6;

    // The bridge deck with its wings across the full beam, the wheelhouse windows, the mast with radars and lights.
    batch.add(materials.house, block(7, 2.9, 17.4, fore - 3.4, top + 1.45, 0));
    batch.add(materials.house, block(3.2, 0.35, 21, fore - 1.9, top + 2.7, 0));
    batch.add(materials.house, block(3.0, 0.2, 21, fore - 1.9, top - 0.1, 0));
    batch.add(materials.glass, block(0.05, 1.1, 17.0, fore + 0.13, top + 1.75, 0));

    for (const side of [-1, 1]) {
        batch.add(materials.glass, block(2.6, 1.0, 0.05, fore - 1.9, top + 1.7, side * 10.48));
        batch.add(materials.house, block(0.05, 1.1, 3.0, fore - 0.42, top + 0.55, side * 9.05));
    }

    batch.add(materials.house, block(3.6, 0.35, 8, fore - 4, top + 3.05, 0));
    batch.add(materials.house, block(0.25, 5, 0.25, fore - 3.2, top + 5.4, 0));
    batch.add(materials.trim, block(0.2, 0.12, 4.6, fore - 3.2, top + 6.4, 0), block(0.2, 0.1, 3.4, fore - 3.2, top + 7.4, 0));

    // Lifeboats, orange, on davits on both sides.
    const orange = new THREE.MeshStandardMaterial({ color: 0xf26a1b, roughness: 0.45 });

    for (const side of [-1, 1]) {
        batch.add(orange, rounded(7.2, 2.6, 2.5, 1.0, middle - 0.6, deck + 6.2, side * 9.6));
        batch.add(materials.house, block(0.3, 3.6, 0.3, middle - 3.4, deck + 6.6, side * 8.8), block(0.3, 3.6, 0.3, middle + 2.2, deck + 6.6, side * 8.8));
    }

    // Lights: masthead white, the side lights on the bridge wings (red to port, green to starboard), floodlights over the deck.
    glows.add(fore - 3.2, top + 8.1, 0, 0xffffff, 2.4, 1);
    glows.add(fore - 1.9, top + 2.2, -10.4, 0xff2a1f, 2.2, 1);
    glows.add(fore - 1.9, top + 2.2, 10.4, 0x2bff7a, 2.2, 1);
    batch.add(materials.lamp, block(0.2, 0.2, 0.2, fore - 3.2, top + 7.95, 0));

    for (const z of [-6, -2, 2, 6]) {
        batch.add(materials.floodlight, block(0.3, 0.3, 0.4, fore + 0.15, top - 0.6, z));
        glows.add(fore + 0.3, top - 0.6, z, 0xffd7a0, 3.4, 0.9);
    }

    // The stern with its mooring deck rail and the flag pole.
    batch.add(materials.house, block(0.08, 1.1, 17, AFT + 0.6, deck + 0.75, 0));
    batch.add(materials.house, block(0.12, 6, 0.12, AFT + 0.4, deck + 3, 0));
    glows.add(AFT + 0.4, deck + 6.1, 0, 0xffffff, 1.6, 0.7);
}

/**
 * The accommodation decks: a white block with five rows of windows, about half of them lit.
 */
function accommodationBlock() {
    const { aft, fore, top } = HOUSE;
    const height = top - ship.deck - 0.6;
    const next = random(31);
    const columns = 10;
    const rows = 5;
    const draw = (lit) => canvasTexture(256, 256, (context, size) => {
        context.fillStyle = lit ? '#000000' : '#e8ebee';
        context.fillRect(0, 0, size, size);

        for (let row = 0; row < rows; row++) {
            for (let column = 0; column < columns; column++) {
                const on = next() < 0.55;
                const x = (column + 0.22) * (size / columns);
                const y = (row + 0.3) * (size / rows);

                if (lit) {
                    context.fillStyle = on ? (next() < 0.8 ? '#ffcf8a' : '#cfe3ff') : '#000000';
                } else {
                    context.fillStyle = '#1b2533';
                }

                context.fillRect(x, y, size / columns * 0.56, size / rows * 0.42);
            }

            // Deck lines between the rows of windows.
            if (! lit) {
                context.fillStyle = 'rgba(0, 0, 0, 0.12)';
                context.fillRect(0, (row + 1) * (size / rows) - 2, size, 2);
            }
        }
    });

    // The windows sit on the same grid in both pictures: dark glass in the walls, and the light of about half of them.
    const walls = draw(false);
    const lights = draw(true);

    const material = new THREE.MeshStandardMaterial({ map: walls, emissiveMap: lights, emissive: 0xffffff, emissiveIntensity: 1.2, roughness: 0.5 });
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(fore - aft, height, 17).translate((aft + fore) / 2, ship.deck + 0.6 + height / 2, 0), material);
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    return mesh;
}

/**
 * The funnel behind the wheelhouse: brand blue with the white "G" on both sides and a dark top.
 */
function funnel(art, materials) {
    const { aft, top } = HOUSE;
    const texture = canvasTexture(256, 256, (context, size) => {
        context.fillStyle = '#007aff';
        context.fillRect(0, 0, size, size);
        context.fillStyle = '#16181b';
        context.fillRect(0, 0, size, size * 0.12);
        context.fillStyle = '#ffffff';
        context.fillRect(0, size * 0.14, size, size * 0.04);
        drawContained(context, art.letter, size * 0.22, size * 0.3, size * 0.56, size * 0.56, 0.5);
    });
    const material = new THREE.MeshStandardMaterial({ map: texture, roughness: 0.4, metalness: 0.2 });
    const geometry = new THREE.BoxGeometry(5.2, 8, 6.2);
    // Only the sides carry the logo; the front, back and top are plain.
    const plain = materials.brand;
    const mesh = new THREE.Mesh(geometry.translate(aft + 3.4, top + 3.4, 0), [plain, plain, materials.trim, plain, material, material]);
    mesh.castShadow = true;

    return mesh;
}

function buildForecastle(batch, glows, materials) {
    const v = (x, y, z) => new THREE.Vector3(x, y, z);
    const deck = ship.deck + 3;

    // The breakwater across the deck in front of the first bay, the windlasses, bollards and the foremast with its light.
    batch.add(materials.house, block(0.3, 2.4, 17, 31.4, ship.deck + 2.6, 0));

    for (const side of [-1, 1]) {
        batch.add(materials.graphite, block(2.0, 1.2, 1.6, 47, deck + 0.6, side * 2.6));
        batch.add(materials.trim, block(0.5, 0.7, 0.5, 52, deck + 0.35, side * 3.2), block(0.5, 0.7, 0.5, 42, deck + 0.35, side * 6.5));
    }

    batch.add(materials.house, bar(v(50, deck, 0), v(50.4, deck + 11, 0), 0.4));
    batch.add(materials.lamp, block(0.25, 0.25, 0.25, 50.4, deck + 11.2, 0));
    glows.add(50.4, deck + 11.3, 0, 0xffffff, 2.4, 1);
}
