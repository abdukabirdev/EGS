import * as THREE from 'three';
import { Batch, block, canvasTexture, corrugated, drawContained, rod } from './kit.js';

/**
 * A 20-foot ISO container in real measures (metres): 6.058 long (x), 2.438 wide (z), 2.591 high (y).
 * The origin is the middle of its floor; the doors are at the -x end. Its sides carry the EGS wordmark and the doors the big "G"
 * of the logo, painted on the corrugated steel through the UVs, so the paint follows the ribs. This is the box the crane moves,
 * built in full; the boxes of the stacks around it are simple instanced blocks with the same paint (see yard.js).
 */
export const containerSize = { length: 6.058, width: 2.438, height: 2.591 };

const POST = 0.12;
const BOTTOM_RAIL = 0.16;
const TOP_RAIL = 0.1;

/**
 * @param {Record<string, THREE.Material>} materials
 * @param {{ wordmark: HTMLImageElement, letter: HTMLImageElement, mono: string }} art
 */
export function createContainer(materials, art) {
    const { length, width, height } = containerSize;
    const group = new THREE.Group();
    const frame = new Batch();
    const paint = materials.brand;

    const sideTexture = sideArt(art);
    const doorTexture = doorArt(art);
    const sideMaterial = new THREE.MeshStandardMaterial({ map: sideTexture, roughness: 0.48, metalness: 0.3 });

    // The long walls: the near one (+z) faces the camera beside the road, the far one is the same sheet turned around.
    const wallLength = length - 2 * POST;
    const wallHeight = height - BOTTOM_RAIL - TOP_RAIL;
    const nearWall = corrugated(wallLength, wallHeight).translate(-wallLength / 2, BOTTOM_RAIL, width / 2 - 0.012);
    const farWall = nearWall.clone().rotateY(Math.PI);
    const walls = new THREE.Mesh(mergePair(nearWall, farWall), sideMaterial);
    walls.castShadow = true;
    walls.receiveShadow = true;
    group.add(walls);

    // The closed front end (+x) and the roof.
    frame.add(paint,
        corrugated(width - 2 * POST, wallHeight).translate(-(width - 2 * POST) / 2, BOTTOM_RAIL, 0).rotateY(Math.PI / 2).translate(length / 2 - 0.012, 0, 0),
        block(length - 0.04, 0.03, width - 0.04, 0, height - 0.02, 0),
    );

    // Corner posts, rails and the door header and sill.
    for (const x of [-1, 1]) {
        for (const z of [-1, 1]) {
            frame.add(paint, block(POST, height, POST, x * (length / 2 - POST / 2), height / 2, z * (width / 2 - POST / 2)));
        }

        frame.add(paint,
            block(POST, BOTTOM_RAIL, width - 2 * POST, x * (length / 2 - POST / 2), BOTTOM_RAIL / 2, 0),
            block(POST, x < 0 ? 0.2 : TOP_RAIL, width - 2 * POST, x * (length / 2 - POST / 2), height - (x < 0 ? 0.1 : TOP_RAIL / 2), 0),
        );
    }

    for (const z of [-1, 1]) {
        frame.add(paint,
            block(length - 2 * POST, BOTTOM_RAIL, 0.06, 0, BOTTOM_RAIL / 2, z * (width / 2 - 0.03)),
            block(length - 2 * POST, TOP_RAIL, 0.07, 0, height - TOP_RAIL / 2, z * (width / 2 - 0.035)),
        );
    }

    // Corner castings with their oval holes: the points the crane and the trailer hold the box by.
    const castings = [];

    for (const x of [-1, 1]) {
        for (const y of [0, 1]) {
            for (const z of [-1, 1]) {
                const cx = x * (length / 2 - 0.089);
                const cy = y ? height - 0.059 : 0.059;
                const cz = z * (width / 2 - 0.081);
                frame.add(materials.graphite, block(0.178, 0.118, 0.162, cx, cy, cz));
                frame.add(materials.trim,
                    block(0.07, 0.05, 0.01, cx, cy, cz + z * 0.082),
                    block(0.01, 0.05, 0.08, cx + x * 0.09, cy, cz),
                );

                if (y) {
                    castings.push(new THREE.Vector3(cx, height, cz));
                }
            }
        }
    }

    group.add(frame.build());

    const doors = createDoors(materials, doorTexture);
    doors.position.x = -length / 2;
    group.add(doors);

    return {
        group,
        /** The tops of the four upper corner castings, in the container's own space, where the spreader's twist locks go in. */
        liftPoints: castings,
    };
}

function mergePair(a, b) {
    const geometry = new THREE.BufferGeometry();

    for (const name of ['position', 'normal', 'uv']) {
        const first = a.getAttribute(name);
        const second = b.getAttribute(name);
        const array = new Float32Array(first.array.length + second.array.length);
        array.set(first.array, 0);
        array.set(second.array, first.array.length);
        geometry.setAttribute(name, new THREE.BufferAttribute(array, first.itemSize));
    }

    return geometry;
}

/**
 * The two shut door leaves at the -x end with their locking bars, handles and hinges.
 * The door art (the "G" and the container code) is split between the leaves.
 */
function createDoors(materials, texture) {
    const { width, height } = containerSize;
    const group = new THREE.Group();
    const opening = width - 2 * POST;
    const leafWidth = opening / 2 - 0.004;
    const leafHeight = height - BOTTOM_RAIL - 0.2;

    for (const side of [-1, 1]) {
        // Seen from behind the container the left leaf is the one at -z; each leaf hangs from the hinges at its outer edge.
        const hinge = new THREE.Group();
        hinge.position.set(0, BOTTOM_RAIL, side * (opening / 2));
        group.add(hinge);

        const leaf = new Batch();
        const direction = -side;
        const middle = direction * leafWidth / 2;

        const map = texture.clone();
        map.needsUpdate = true;
        map.repeat.set(leafWidth / width, leafHeight / height);
        map.offset.set(side < 0 ? POST / width : 0.5 + 0.004 / width, BOTTOM_RAIL / height);

        const panel = corrugated(leafWidth, leafHeight, { horizontal: true, pitch: 0.46, depth: 0.022 });
        // The sheet is built facing +z; turn it to face -x (out of the door end) with its left edge at the leaf's left.
        panel.rotateY(-Math.PI / 2).translate(-0.03, 0, side < 0 ? 0 : -leafWidth);

        const panelMesh = new THREE.Mesh(panel, new THREE.MeshStandardMaterial({ map, roughness: 0.48, metalness: 0.3 }));
        panelMesh.castShadow = true;
        panelMesh.receiveShadow = true;
        hinge.add(panelMesh);

        // The frame of the leaf.
        leaf.add(materials.brand,
            block(0.05, leafHeight, 0.06, -0.04, leafHeight / 2, direction * 0.03),
            block(0.05, leafHeight, 0.06, -0.04, leafHeight / 2, direction * (leafWidth - 0.03)),
            block(0.05, 0.07, leafWidth, -0.04, 0.035, middle),
            block(0.05, 0.07, leafWidth, -0.04, leafHeight - 0.035, middle),
        );

        // Two locking bars per leaf with their cam keepers, handles and hinges.
        for (const offset of [0.26, 0.8]) {
            const z = direction * offset;
            leaf.add(materials.steel, rod(new THREE.Vector3(-0.085, -0.06, z), new THREE.Vector3(-0.085, leafHeight + 0.12, z), 0.017));
            leaf.add(materials.graphite,
                block(0.07, 0.09, 0.07, -0.075, 0.02, z),
                block(0.07, 0.09, 0.07, -0.075, leafHeight - 0.02, z),
                block(0.04, 0.05, 0.05, -0.08, 1.05, z),
            );
            leaf.add(materials.steel, block(0.03, 0.04, 0.34, -0.11, 1.05, z - direction * 0.17));
        }

        for (const y of [0.28, 0.82, 1.38, 1.92]) {
            leaf.add(materials.graphite, block(0.06, 0.12, 0.05, -0.05, y, -direction * 0.005));
        }

        hinge.add(leaf.build());
    }

    return group;
}

/**
 * The paint of a long side: brand blue, the white wordmark in the middle and the container code at the top, by the doors.
 */
export function sideArt({ wordmark, mono }) {
    const { length, height } = containerSize;
    const wallLength = length - 2 * POST;
    const wallHeight = height - BOTTOM_RAIL - TOP_RAIL;
    const width = 2048;
    const texHeight = Math.round(width * (wallHeight / wallLength));

    return canvasTexture(width, texHeight, (context, w, h) => {
        context.fillStyle = '#007aff';
        context.fillRect(0, 0, w, h);
        weather(context, w, h);

        drawContained(context, wordmark, w * 0.2, h * 0.31, w * 0.6, h * 0.42, 0.5);

        context.fillStyle = 'rgba(255, 255, 255, 0.94)';
        context.font = `600 ${Math.round(h * 0.055)}px ${mono}`;
        context.textBaseline = 'top';
        context.fillText('EGSU 201310 3', w * 0.035, h * 0.07);
        context.font = `500 ${Math.round(h * 0.045)}px ${mono}`;
        context.fillText('22G1', w * 0.035, h * 0.135);
    });
}

/**
 * The paint of the doors: the big "G" of the logo across both leaves (only on the box the crane moves), the code at the top
 * of the right leaf and the weights at the bottom of the left one, as on a real box.
 */
export function doorArt({ letter, mono }, withLetter = true) {
    const { width, height } = containerSize;
    const texWidth = 1024;
    const texHeight = Math.round(texWidth * (height / width));

    return canvasTexture(texWidth, texHeight, (context, w, h) => {
        context.fillStyle = '#007aff';
        context.fillRect(0, 0, w, h);
        weather(context, w, h);

        if (withLetter) {
            drawContained(context, letter, w * 0.16, h * 0.15, w * 0.68, h * 0.7, 0.5);
        }

        // The seam between the leaves.
        context.fillStyle = 'rgba(0, 20, 60, 0.35)';
        context.fillRect(w * 0.497, 0, w * 0.006, h);

        context.fillStyle = 'rgba(255, 255, 255, 0.94)';
        context.textBaseline = 'top';
        context.font = `600 ${Math.round(h * 0.04)}px ${mono}`;
        context.fillText('EGSU 201310 3', w * 0.56, h * 0.09);
        context.font = `500 ${Math.round(h * 0.032)}px ${mono}`;
        context.fillText('22G1', w * 0.56, h * 0.135);

        context.font = `500 ${Math.round(h * 0.021)}px ${mono}`;
        ['MAX GROSS  30 480 KG', 'TARE        2 200 KG', 'NET        28 280 KG', 'CU.CAP.     33.2 CU.M'].forEach((line, index) => {
            context.fillText(line, w * 0.09, h * (0.83 + index * 0.028));
        });
    });
}

/**
 * Faint streaks and blotches, so the paint reads as steel that has travelled rather than plastic.
 */
function weather(context, width, height) {
    let seed = 7;
    const random = () => {
        seed = (seed * 16807) % 2147483647;

        return seed / 2147483647;
    };

    for (let index = 0; index < 90; index++) {
        const x = random() * width;
        const y = random() * height;
        const streak = context.createLinearGradient(x, y, x, y + height * (0.15 + random() * 0.35));
        streak.addColorStop(0, `rgba(10, 30, 70, ${0.04 + random() * 0.05})`);
        streak.addColorStop(1, 'rgba(10, 30, 70, 0)');
        context.fillStyle = streak;
        context.fillRect(x, y, 2 + random() * 5, height * 0.5);
    }

    const shade = context.createLinearGradient(0, 0, 0, height);
    shade.addColorStop(0, 'rgba(255, 255, 255, 0.05)');
    shade.addColorStop(1, 'rgba(0, 20, 60, 0.08)');
    context.fillStyle = shade;
    context.fillRect(0, 0, width, height);
}

let genericTextures = null;

/**
 * The paint of the plain boxes in stacks, in grey, so each box takes its own colour from the instance: ribbed sides
 * with rails and corner posts, door ends with their bars and a seam, and roofs.
 */
function genericArt() {
    genericTextures ??= {
        side: canvasTexture(256, 64, (context, width, height) => {
            context.fillStyle = '#d4d4d4';
            context.fillRect(0, 0, width, height);

            for (let x = 4; x < width - 4; x += 5) {
                context.fillStyle = 'rgba(0, 0, 0, 0.16)';
                context.fillRect(x, 0, 2, height);
                context.fillStyle = 'rgba(255, 255, 255, 0.18)';
                context.fillRect(x + 2, 0, 1, height);
            }

            context.fillStyle = 'rgba(0, 0, 0, 0.3)';
            context.fillRect(0, 0, width, 3);
            context.fillRect(0, height - 4, width, 4);
            context.fillRect(0, 0, 4, height);
            context.fillRect(width - 4, 0, 4, height);
        }),
        door: canvasTexture(64, 64, (context, width, height) => {
            context.fillStyle = '#cfcfcf';
            context.fillRect(0, 0, width, height);
            context.fillStyle = 'rgba(0, 0, 0, 0.35)';
            context.fillRect(width / 2 - 1, 0, 2, height);
            context.fillRect(0, 0, width, 4);
            context.fillRect(0, height - 5, width, 5);

            for (const x of [10, 22, 41, 53]) {
                context.fillStyle = 'rgba(0, 0, 0, 0.3)';
                context.fillRect(x, 4, 2, height - 9);
            }
        }),
        roof: canvasTexture(64, 64, (context, width, height) => {
            context.fillStyle = '#c9c9c9';
            context.fillRect(0, 0, width, height);
            context.fillStyle = 'rgba(0, 0, 0, 0.12)';

            for (let y = 6; y < height; y += 8) {
                context.fillRect(0, y, width, 2);
            }
        }),
    };

    return genericTextures;
}

const boxGeometries = new Map();

/**
 * A box of the given length with its origin in the middle of its floor; the faces are px, nx, py, ny, pz, nz (doors at +x).
 */
function boxGeometry(length) {
    if (! boxGeometries.has(length)) {
        boxGeometries.set(length, new THREE.BoxGeometry(length, containerSize.height, containerSize.width).translate(0, containerSize.height / 2, 0));
    }

    return boxGeometries.get(length);
}

const egsMaterials = new WeakMap();

/**
 * Stacks of boxes as instanced meshes: plain 20- and 40-foot boxes in their own colours, and blue EGS boxes with the wordmark.
 * A box is { x, y, z, yaw = 0, long = false, color = 0x8aa6b7, egs = false }, (x, y, z) being the middle of its floor.
 *
 * @param {Record<string, THREE.Material>} materials
 */
export function createStacks(materials, art, boxes) {
    const group = new THREE.Group();
    const generic = genericArt();
    const plain = (map) => new THREE.MeshStandardMaterial({ map, roughness: 0.62, metalness: 0.25 });

    if (! egsMaterials.has(art)) {
        const side = new THREE.MeshStandardMaterial({ map: sideArt(art), roughness: 0.5, metalness: 0.3 });
        const doors = new THREE.MeshStandardMaterial({ map: doorArt(art, false), roughness: 0.5, metalness: 0.3 });
        egsMaterials.set(art, [doors, materials.brand, materials.brand, materials.brand, side, side]);
    }

    const plainMaterials = [plain(generic.door), plain(generic.door), plain(generic.roof), plain(generic.roof), plain(generic.side), plain(generic.side)];
    const kinds = [
        { boxes: boxes.filter((box) => box.egs), geometry: boxGeometry(containerSize.length), materials: egsMaterials.get(art), colored: false },
        { boxes: boxes.filter((box) => ! box.egs && ! box.long), geometry: boxGeometry(containerSize.length), materials: plainMaterials, colored: true },
        { boxes: boxes.filter((box) => ! box.egs && box.long), geometry: boxGeometry(12.192), materials: plainMaterials, colored: true },
    ];

    const matrix = new THREE.Matrix4();
    const rotation = new THREE.Quaternion();
    const position = new THREE.Vector3();
    const scale = new THREE.Vector3(1, 1, 1);
    const color = new THREE.Color();
    const up = new THREE.Vector3(0, 1, 0);

    for (const kind of kinds) {
        if (! kind.boxes.length) {
            continue;
        }

        const mesh = new THREE.InstancedMesh(kind.geometry, kind.materials, kind.boxes.length);
        mesh.castShadow = true;
        mesh.receiveShadow = true;

        kind.boxes.forEach((box, index) => {
            rotation.setFromAxisAngle(up, box.yaw ?? 0);
            matrix.compose(position.set(box.x, box.y, box.z), rotation, scale);
            mesh.setMatrixAt(index, matrix);

            if (kind.colored) {
                mesh.setColorAt(index, color.set(box.color ?? 0x8aa6b7));
            }
        });

        mesh.computeBoundingSphere();
        group.add(mesh);
    }

    return group;
}

/** Colours of the plain boxes of the world's shipping lines, faded a little by the sea. */
export const boxColors = [0x8aa6b7, 0xa8322b, 0x2f6b4a, 0xc8662a, 0x7f8589, 0xd4d6d8, 0x28426b, 0x6b4a32, 0xb8902e, 0x9a3a5a, 0x3c7f8c];
