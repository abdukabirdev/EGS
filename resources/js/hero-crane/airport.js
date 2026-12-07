import * as THREE from 'three';
import { Batch, Glows, block, canvasTexture, lightPools } from './kit.js';

/**
 * The airfield south-east of the port: a 1.5 km runway along x with its markings and lights, the cargo terminal and the
 * control tower by the road, and the masts that light the stand where the freighter is loaded.
 */
export const runway = { z: 230, from: 205, to: 1705, width: 45 };

/** Where the freighter waits, lined up near the west end of the runway with its tail to the road (the x of its main gear). */
export const stand = { x: 370 };

/**
 * @param {Record<string, THREE.Material>} materials
 */
export function createAirport(materials) {
    const group = new THREE.Group();
    const parts = new Batch();
    const glows = new Glows();
    const pools = [];

    group.add(runwaySurface());
    buildLights(glows);
    buildBuildings(parts, glows, materials, pools);
    group.add(parts.build(), glows.build(), lightPools(pools));

    return { group };
}

function runwaySurface() {
    const group = new THREE.Group();
    const length = runway.to - runway.from;
    const middle = (runway.from + runway.to) / 2;

    // Asphalt with the edge lines and the dashes of the centre line, every 50 m.
    const surface = canvasTexture(64, 256, (context, width, height) => {
        context.fillStyle = '#2b2d31';
        context.fillRect(0, 0, width, height);
        context.fillStyle = '#e8eaec';
        context.fillRect(width * 0.02, 0, width * 0.02, height);
        context.fillRect(width * 0.96, 0, width * 0.02, height);
        context.fillRect(width * 0.493, 0, width * 0.014, height * 0.6);
    });
    surface.wrapT = THREE.RepeatWrapping;
    surface.repeat.set(1, length / 50);
    surface.anisotropy = 16;

    const geometry = new THREE.PlaneGeometry(runway.width, length).rotateX(-Math.PI / 2).rotateY(Math.PI / 2).translate(middle, 0.04, runway.z);
    const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ map: surface, roughness: 0.85 }));
    mesh.receiveShadow = true;
    group.add(mesh);

    // The threshold: piano keys, the designator and the aiming point markings, painted on a decal at the west end.
    const decal = canvasTexture(256, 1024, (context, width, height) => {
        const metre = height / 420;
        context.fillStyle = '#e8eaec';

        for (let index = 0; index < 16; index++) {
            const x = width * 0.08 + index * width * 0.054 + (index >= 8 ? width * 0.06 : 0);
            context.fillRect(x, height - 36 * metre, width * 0.032, 30 * metre);
        }

        context.font = `700 ${Math.round(18 * metre)}px sans-serif`;
        context.textAlign = 'center';
        context.save();
        context.translate(width / 2, height - 62 * metre);
        context.fillText('09', 0, 0);
        context.restore();

        for (const side of [-1, 1]) {
            context.fillRect(width / 2 + side * width * 0.22 - width * 0.07, height - 340 * metre, width * 0.14, 45 * metre);
        }
    });
    // The bottom of the picture lies at the threshold, so the designator reads the right way for a plane landing eastwards.
    const threshold = new THREE.Mesh(
        new THREE.PlaneGeometry(runway.width, 420).rotateX(-Math.PI / 2).rotateY(-Math.PI / 2).translate(runway.from + 210, 0.05, runway.z),
        new THREE.MeshStandardMaterial({ map: decal, transparent: true, roughness: 0.8, polygonOffset: true, polygonOffsetFactor: -2 }),
    );
    group.add(threshold);

    // The concrete shoulders and the apron strip between the runway and the road.
    const apron = new THREE.Mesh(
        new THREE.PlaneGeometry(runway.width + 30, length + 80).rotateX(-Math.PI / 2).rotateY(Math.PI / 2).translate(middle - 20, 0.02, runway.z),
        new THREE.MeshStandardMaterial({ color: 0x5c5d5c, roughness: 0.95 }),
    );
    apron.receiveShadow = true;
    group.add(apron);

    return group;
}

function buildLights(glows) {
    const { z, from, to, width } = runway;

    for (let x = from; x <= to; x += 60) {
        glows.add(x, 0.4, z - width / 2 - 1, 0xfff4e0, 1.8, 0.9);
        glows.add(x, 0.4, z + width / 2 + 1, 0xfff4e0, 1.8, 0.9);
    }

    for (let x = from + 15; x < to; x += 30) {
        glows.add(x, 0.12, z, x > to - 300 ? 0xff3322 : 0xf4f8ff, 1.1, 0.8);
    }

    for (let offset = -width / 2; offset <= width / 2; offset += 3) {
        glows.add(from - 1, 0.35, z + offset, 0x2bff7a, 1.6, 1);
        glows.add(to + 1, 0.35, z + offset, 0xff2a1f, 1.6, 1);
    }

    // The approach lights west of the threshold: a line of white bars with crossbars every 150 m.
    for (let x = from - 30; x > from - 600; x -= 30) {
        for (const offset of [-1.5, 0, 1.5]) {
            glows.add(x, 0.8, z + offset, 0xfff8ee, 1.6, 0.9);
        }

        if ((from - x) % 150 === 0) {
            for (let offset = -9; offset <= 9; offset += 3) {
                glows.add(x, 0.8, z + offset, 0xfff8ee, 1.5, 0.8);
            }
        }
    }
}

function buildBuildings(batch, glows, materials, pools) {
    // The cargo terminal: a long white shed with a blue band and big doors facing the airside, lamps over the doors.
    const terminal = { x: 220, z: 152, length: 92, width: 34, height: 14 };
    batch.add(materials.house, block(terminal.length, terminal.height, terminal.width, terminal.x, terminal.height / 2, terminal.z));
    batch.add(materials.brand, block(terminal.length + 0.1, 1.4, terminal.width + 0.1, terminal.x, terminal.height - 1.6, terminal.z));
    batch.add(new THREE.MeshStandardMaterial({ color: 0xb9bdc2, roughness: 0.6, metalness: 0.3 }), block(terminal.length + 1, 0.6, terminal.width + 1, terminal.x, terminal.height + 0.3, terminal.z));

    for (let x = terminal.x - terminal.length / 2 + 8; x < terminal.x + terminal.length / 2 - 4; x += 12) {
        batch.add(materials.trim, block(8, 7, 0.1, x, 3.5, terminal.z + terminal.width / 2 + 0.02));
        batch.add(materials.lamp, block(1.0, 0.2, 0.4, x, 7.8, terminal.z + terminal.width / 2 + 0.3));
        glows.add(x, 7.7, terminal.z + terminal.width / 2 + 0.5, 0xfff0d6, 2.4, 0.8);
    }

    pools.push([terminal.x, terminal.z + 26, 60, 0.7]);

    // The control tower: a slim shaft, the glazed cab lit from within and a beacon on the roof.
    const tower = { x: 330, z: 150 };
    batch.add(materials.house, new THREE.CylinderGeometry(2.6, 3.4, 34, 16).translate(tower.x, 17, tower.z));
    batch.add(materials.house, new THREE.CylinderGeometry(5.2, 3.6, 1.6, 8).translate(tower.x, 34.8, tower.z));
    batch.add(materials.cabin, new THREE.CylinderGeometry(5.0, 5.0, 3.4, 8).translate(tower.x, 37.3, tower.z));
    batch.add(materials.graphite, new THREE.CylinderGeometry(5.6, 5.2, 0.8, 8).translate(tower.x, 39.4, tower.z));
    batch.add(materials.graphite, block(0.2, 3, 0.2, tower.x, 41.3, tower.z));
    glows.add(tower.x, 43, tower.z, 0xff2a1f, 3, 1);

    // Masts over the stand, where trucks back up under the tail of the freighter.
    for (const [x, z] of [[318, 197], [352, 196], [390, 199]]) {
        batch.add(materials.graphite, new THREE.CylinderGeometry(0.2, 0.36, 24, 10).translate(x, 12, z));

        for (const dx of [-1, 1]) {
            batch.add(materials.floodlight, block(0.6, 0.3, 0.6, x + dx * 0.9, 23.8, z));
            glows.add(x + dx * 0.9, 23.6, z + 0.3, 0xfff1dc, 3.2, 0.9);
        }

        pools.push([x, z + 22, 56, 0.8]);
    }
}
