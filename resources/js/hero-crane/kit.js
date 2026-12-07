import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

/**
 * Colours of the scene (sRGB). A port and an airfield at dusk: warm concrete and dark asphalt, deep blue portal cranes
 * with white machinery houses, the brand blue on the EGS boxes, the truck and the plane, and the safety yellow of hooks,
 * spreaders and handrails.
 */
export const palette = {
    concrete: 0x9a9893,
    asphalt: 0x34373c,
    marking: 0xe6e9ec,
    lane: 0xe0a91c,
    brand: 0x007aff,
    crane: 0x1b4fb4,
    house: 0xeef0f2,
    safety: 0xf2b705,
    graphite: 0x2c3138,
    steel: 0x8e959e,
    white: 0xf3f4f6,
    trim: 0x25292f,
    rubber: 0x1c1e21,
    rim: 0xc6cbd1,
    glass: 0x0e141c,
    warm: 0xffc27a,
    hull: 0x14233f,
    antifouling: 0x8f2b25,
    deck: 0x4f5b55,
};

/**
 * The shared materials of the scene, created once per stage.
 *
 * @returns {Record<string, THREE.Material>}
 */
export function createMaterials() {
    const glow = (color, intensity) => new THREE.MeshStandardMaterial({ color, emissive: color, emissiveIntensity: intensity, roughness: 0.3 });

    return {
        graphite: new THREE.MeshStandardMaterial({ color: palette.graphite, roughness: 0.55, metalness: 0.45 }),
        steel: new THREE.MeshStandardMaterial({ color: palette.steel, roughness: 0.38, metalness: 0.85 }),
        concrete: new THREE.MeshStandardMaterial({ color: palette.concrete, roughness: 0.92 }),
        crane: new THREE.MeshStandardMaterial({ color: palette.crane, roughness: 0.42, metalness: 0.3 }),
        house: new THREE.MeshStandardMaterial({ color: palette.house, roughness: 0.5, metalness: 0.1 }),
        safety: new THREE.MeshStandardMaterial({ color: palette.safety, roughness: 0.45, metalness: 0.2 }),
        paint: new THREE.MeshPhysicalMaterial({ color: palette.white, roughness: 0.3, metalness: 0, clearcoat: 1, clearcoatRoughness: 0.14 }),
        trim: new THREE.MeshStandardMaterial({ color: palette.trim, roughness: 0.62, metalness: 0.15 }),
        rubber: new THREE.MeshStandardMaterial({ color: palette.rubber, roughness: 0.94 }),
        rim: new THREE.MeshStandardMaterial({ color: palette.rim, roughness: 0.28, metalness: 0.9 }),
        chrome: new THREE.MeshStandardMaterial({ color: 0xe9ecef, roughness: 0.1, metalness: 1 }),
        glass: new THREE.MeshPhysicalMaterial({ color: palette.glass, roughness: 0.05, metalness: 0.3, clearcoat: 1, clearcoatRoughness: 0.03 }),
        brand: new THREE.MeshStandardMaterial({ color: palette.brand, roughness: 0.48, metalness: 0.3 }),
        brandGloss: new THREE.MeshPhysicalMaterial({ color: palette.brand, roughness: 0.3, metalness: 0.1, clearcoat: 1, clearcoatRoughness: 0.12 }),
        marking: new THREE.MeshStandardMaterial({ color: palette.marking, roughness: 0.7 }),
        hazard: new THREE.MeshStandardMaterial({ map: hazardTexture(), roughness: 0.5, metalness: 0.2 }),
        // Lamps: they glow by themselves; the halos around them are points (see Glows).
        lamp: glow(0xfff4e2, 2.4),
        floodlight: glow(palette.warm, 3),
        tail: glow(0xe0141d, 1.6),
        amber: glow(0xff9a1a, 1.8),
        cabin: glow(0xffd9a0, 0.9),
        aviation: glow(0xff2a1f, 2.2),
        green: glow(0x2bff7a, 2),
    };
}

/**
 * Yellow and black stripes, as on the buffers and the bogies of cranes and on the edges of docks.
 */
function hazardTexture() {
    const texture = canvasTexture(128, 128, (context, size) => {
        context.fillStyle = '#f2b705';
        context.fillRect(0, 0, size, size);
        context.fillStyle = '#16181b';

        for (let offset = -size; offset < size * 2; offset += size / 2) {
            context.beginPath();
            context.moveTo(offset, 0);
            context.lineTo(offset + size / 4, 0);
            context.lineTo(offset + size / 4 - size, size);
            context.lineTo(offset - size, size);
            context.closePath();
            context.fill();
        }
    });
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;

    return texture;
}

/**
 * A repeatable pseudo-random sequence, so the generated textures and the yard come out the same on every visit.
 */
export function random(seed = 1) {
    let state = seed % 2147483647 || 1;

    return () => {
        state = (state * 16807) % 2147483647;

        return (state - 1) / 2147483646;
    };
}

let glowMaterial = null;

/**
 * Halos of lamps, many of them in one draw call: each is a camera-facing point with a bright core and a soft fringe,
 * added on top of the picture, so lamps in the dusk bloom without a post-processing pass. Sizes are in metres; the points
 * keep their size in the world as the camera moves (see Glows.update). Build them in the space of the group they move with.
 */
export class Glows {
    constructor() {
        this.items = [];
    }

    add(x, y, z, color, size, intensity = 1) {
        this.items.push([x, y, z, color, size, intensity]);

        return this;
    }

    build() {
        const count = this.items.length;
        const positions = new Float32Array(count * 3);
        const tints = new Float32Array(count * 3);
        const sizes = new Float32Array(count);

        this.items.forEach(([x, y, z, color, size, intensity], index) => {
            positions.set([x, y, z], index * 3);
            // The colours are written straight to the screen, so they stay in sRGB; a frozen halo brings its tint along.
            const tint = Array.isArray(color) ? color : [((color >> 16) & 255) / 255, ((color >> 8) & 255) / 255, (color & 255) / 255];
            tints.set(tint.map((channel) => channel * intensity), index * 3);
            sizes[index] = size;
        });

        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        geometry.setAttribute('tint', new THREE.BufferAttribute(tints, 3));
        geometry.setAttribute('size', new THREE.BufferAttribute(sizes, 1));
        geometry.computeBoundingSphere();
        geometry.boundingSphere.radius += Math.max(0, ...this.items.map((item) => item[4]));

        const points = new THREE.Points(geometry, Glows.material());
        points.renderOrder = 3;

        return points;
    }

    /**
     * The material shared by all halos.
     */
    static material() {
        glowMaterial ??= new THREE.ShaderMaterial({
            uniforms: {
                pixels: { value: 500 },
                brightness: { value: 1 },
                haze: { value: 0.002 },
            },
            vertexShader: `
                uniform float pixels;
                uniform float haze;
                attribute float size;
                attribute vec3 tint;
                varying vec3 vTint;

                void main() {
                    vec4 view = modelViewMatrix * vec4(position, 1.0);
                    float distance = length(view.xyz);
                    // Pulled a little towards the camera, so the lamp's own housing does not cut its halo.
                    view.xyz -= normalize(view.xyz) * min(0.6, distance * 0.2);
                    gl_Position = projectionMatrix * view;
                    float px = size * pixels / max(distance, 0.001);
                    // Far lamps stay visible as small dots; the haze dims them with distance.
                    gl_PointSize = clamp(px, 2.0, 220.0);
                    vTint = tint * exp(-distance * haze) * min(1.0, px / 2.0);
                }
            `,
            fragmentShader: `
                uniform float brightness;
                varying vec3 vTint;

                void main() {
                    vec2 point = gl_PointCoord * 2.0 - 1.0;
                    float radius = dot(point, point);

                    if (radius > 1.0) {
                        discard;
                    }

                    float light = exp(-radius * 22.0) * 1.4 + exp(-radius * 5.0) * 0.32;
                    gl_FragColor = vec4(vTint * light * (1.0 - radius) * brightness, 1.0);
                }
            `,
            transparent: true,
            blending: THREE.AdditiveBlending,
            depthWrite: false,
        });

        return glowMaterial;
    }

    /**
     * Keeps the halos the right size for the camera and the canvas; `brightness` dims them by day.
     */
    static update(camera, heightPixels, brightness, haze) {
        const material = Glows.material();
        material.uniforms.pixels.value = heightPixels / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)));
        material.uniforms.brightness.value = brightness;
        material.uniforms.haze.value = haze;
    }
}

/**
 * Bakes posed objects, their meshes and their halos, into world space and merges them: one mesh per material and one set
 * of halos for all of them, so static copies of a model (the cranes that only stand by) cost a few draw calls in all.
 *
 * @param {Array<THREE.Object3D>} objects
 */
export function freeze(objects, { castShadow = true, receiveShadow = true } = {}) {
    const meshes = new Map();
    const glows = new Glows();
    const point = new THREE.Vector3();

    for (const object of objects) {
        object.updateMatrixWorld(true);
        object.traverse((child) => {
            if (! child.visible) {
                return;
            }

            if (child.isMesh && ! child.isInstancedMesh) {
                if (! meshes.has(child.material)) {
                    meshes.set(child.material, []);
                }

                meshes.get(child.material).push(child.geometry.clone().applyMatrix4(child.matrixWorld));
            } else if (child.isPoints) {
                const { position, tint, size } = child.geometry.attributes;

                for (let index = 0; index < position.count; index++) {
                    point.fromBufferAttribute(position, index).applyMatrix4(child.matrixWorld);
                    glows.items.push([point.x, point.y, point.z, [tint.getX(index), tint.getY(index), tint.getZ(index)], size.getX(index), 1]);
                }
            }
        });
    }

    const group = new THREE.Group();

    for (const [material, geometries] of meshes) {
        const mesh = new THREE.Mesh(merge(geometries), material);
        mesh.castShadow = castShadow;
        mesh.receiveShadow = receiveShadow;
        group.add(mesh);
    }

    if (glows.items.length) {
        group.add(glows.build());
    }

    return group;
}

let poolTexture = null;

/**
 * Pools of warm light thrown on the ground by lamps: soft round decals added on top of the ground, merged into one mesh.
 *
 * @param {Array<[number, number, number, number]>} pools  x, z, diameter, strength (0–1) of each pool
 */
export function lightPools(pools, y = 0.03, color = 0xffb46a) {
    poolTexture ??= canvasTexture(128, 128, (context, size) => {
        const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        gradient.addColorStop(0, 'rgba(255, 255, 255, 1)');
        gradient.addColorStop(0.35, 'rgba(255, 255, 255, 0.45)');
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
        context.fillStyle = gradient;
        context.fillRect(0, 0, size, size);
    });

    const geometries = pools.map(([x, z, diameter, strength]) => {
        const geometry = new THREE.PlaneGeometry(diameter, diameter).rotateX(-Math.PI / 2).translate(x, y, z);
        const shade = new Float32Array(geometry.attributes.position.count * 3).fill(strength);
        geometry.setAttribute('color', new THREE.BufferAttribute(shade, 3));

        return geometry;
    });

    const mesh = new THREE.Mesh(
        mergeGeometries(geometries, false),
        new THREE.MeshBasicMaterial({ map: poolTexture, color, vertexColors: true, transparent: true, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false, opacity: 0.5 }),
    );
    mesh.renderOrder = 1;
    // The stage dims the pools by day (see setTime in ./stage.js).
    mesh.material.userData.lightPool = true;

    return mesh;
}

/**
 * A surface stretched through cross-sections that all have the same number of points, e.g. the hull of a ship or a fuselage.
 * U runs along each section, V from the first section to the last.
 *
 * @param {Array<Array<THREE.Vector3>>} sections
 */
export function loft(sections, { closeSections = false } = {}) {
    const rows = sections.length;
    const columns = sections[0].length + (closeSections ? 1 : 0);
    const positions = new Float32Array(rows * columns * 3);
    const uvs = new Float32Array(rows * columns * 2);
    const indices = [];

    sections.forEach((section, row) => {
        for (let column = 0; column < columns; column++) {
            const point = section[column % section.length];
            const index = row * columns + column;
            positions.set([point.x, point.y, point.z], index * 3);
            uvs.set([column / (columns - 1), row / (rows - 1)], index * 2);
        }
    });

    for (let row = 0; row < rows - 1; row++) {
        for (let column = 0; column < columns - 1; column++) {
            const a = row * columns + column;
            const b = a + 1;
            const c = a + columns;
            const d = c + 1;
            indices.push(a, c, b, b, c, d);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();

    return geometry;
}

const up = new THREE.Vector3(0, 1, 0);

/**
 * A box centred on (x, y, z).
 */
export function block(width, height, depth, x = 0, y = 0, z = 0) {
    return new THREE.BoxGeometry(width, height, depth).translate(x, y, z);
}

/**
 * A box with rounded edges centred on (x, y, z).
 */
export function rounded(width, height, depth, radius, x = 0, y = 0, z = 0, segments = 3) {
    const safeRadius = Math.min(radius, width / 2 - 0.001, height / 2 - 0.001, depth / 2 - 0.001);

    return new RoundedBoxGeometry(width, height, depth, segments, safeRadius).translate(x, y, z);
}

/**
 * A square bar running from a to b, e.g. a member of a lattice.
 *
 * @param {THREE.Vector3} a
 * @param {THREE.Vector3} b
 */
export function bar(a, b, thickness, depth = thickness) {
    const direction = new THREE.Vector3().subVectors(b, a);
    const geometry = new THREE.BoxGeometry(thickness, direction.length(), depth);

    return orient(geometry, a, b, direction);
}

/**
 * A round rod running from a to b, e.g. a cable or a tie.
 *
 * @param {THREE.Vector3} a
 * @param {THREE.Vector3} b
 */
export function rod(a, b, radius, segments = 8) {
    const direction = new THREE.Vector3().subVectors(b, a);
    const geometry = new THREE.CylinderGeometry(radius, radius, direction.length(), segments);

    return orient(geometry, a, b, direction);
}

function orient(geometry, a, b, direction) {
    const quaternion = new THREE.Quaternion().setFromUnitVectors(up, direction.clone().normalize());
    const middle = new THREE.Vector3().addVectors(a, b).multiplyScalar(0.5);

    return geometry.applyMatrix4(new THREE.Matrix4().compose(middle, quaternion, new THREE.Vector3(1, 1, 1)));
}

/**
 * A cylinder lying along the z axis (a wheel hub, an axle), centred on (x, y, z).
 */
export function drum(radius, length, x = 0, y = 0, z = 0, segments = 24) {
    return new THREE.CylinderGeometry(radius, radius, length, segments).rotateX(Math.PI / 2).translate(x, y, z);
}

/**
 * A corrugated steel sheet: trapezoidal ribs repeating along its width, the outer face in the plane z = 0 and facing +z,
 * the grooves pressed in by `depth`. The UVs run from 0 to 1 across the width (left to right seen from the front) and the height,
 * so a painted logo follows the ribs like real paint. With `horizontal` the ribs run across the sheet instead (container doors).
 */
export function corrugated(width, height, { pitch = 0.278, depth = 0.036, horizontal = false } = {}) {
    const span = horizontal ? height : width;
    const flat = pitch * 0.26;
    const slope = pitch * 0.24;
    const profile = [[0, 0]];

    for (let start = 0; start < span; start += pitch) {
        profile.push([start + flat, 0], [start + flat + slope, -depth], [start + 2 * flat + slope, -depth], [start + pitch, 0]);
    }

    const points = clipProfile(profile, span);
    const positions = [];
    const normals = [];
    const uvs = [];

    for (let index = 0; index < points.length - 1; index++) {
        const [a, za] = points[index];
        const [b, zb] = points[index + 1];
        const length = Math.hypot(b - a, zb - za);
        const normalAlong = -(zb - za) / length;
        const normalOut = (b - a) / length;

        // Corners of the strip between two profile points, as (along, across, z) with the outward normal.
        const quad = [[a, 0, za], [b, 0, zb], [b, 1, zb], [a, 1, za]];
        const corners = quad.map(([along, across, z]) => horizontal
            ? { position: [across * width, along, z], uv: [across, along / span] }
            : { position: [along, across * height, z], uv: [along / span, across] });
        const normal = horizontal ? [0, normalAlong, normalOut] : [normalAlong, 0, normalOut];

        // Seen from the front, the ribs of a horizontal sheet run bottom to top, so its strips wind the other way.
        const order = horizontal ? [0, 2, 1, 0, 3, 2] : [0, 1, 2, 0, 2, 3];

        for (const corner of order) {
            positions.push(...corners[corner].position);
            normals.push(...normal);
            uvs.push(...corners[corner].uv);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('normal', new THREE.Float32BufferAttribute(normals, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));

    return geometry;
}

/**
 * Cuts a rib profile at the given length, interpolating the last point.
 */
function clipProfile(profile, length) {
    const points = [];

    for (let index = 0; index < profile.length; index++) {
        const [x, z] = profile[index];

        if (x <= length) {
            if (! points.length || points[points.length - 1][0] !== x) {
                points.push([x, z]);
            }

            continue;
        }

        const [px, pz] = profile[index - 1];
        points.push([length, pz + (z - pz) * ((length - px) / (x - px))]);
        break;
    }

    return points;
}

/**
 * Collects geometries per material and merges each group into a single mesh, so a lattice of hundreds of members costs one draw call.
 */
export class Batch {
    constructor() {
        this.parts = new Map();
    }

    add(material, ...geometries) {
        if (! this.parts.has(material)) {
            this.parts.set(material, []);
        }

        this.parts.get(material).push(...geometries);

        return this;
    }

    build({ castShadow = true, receiveShadow = true } = {}) {
        const group = new THREE.Group();

        for (const [material, geometries] of this.parts) {
            const mesh = new THREE.Mesh(merge(geometries), material);
            mesh.castShadow = castShadow;
            mesh.receiveShadow = receiveShadow;
            group.add(mesh);
        }

        return group;
    }
}

/**
 * Merges geometries of different kinds (indexed or not, with or without UVs) into one.
 */
export function merge(geometries) {
    const prepared = geometries.map((source) => {
        const geometry = source.index ? source.toNonIndexed() : source;

        for (const name of Object.keys(geometry.attributes)) {
            if (! ['position', 'normal', 'uv'].includes(name)) {
                geometry.deleteAttribute(name);
            }
        }

        if (! geometry.attributes.normal) {
            geometry.computeVertexNormals();
        }

        if (! geometry.attributes.uv) {
            geometry.setAttribute('uv', new THREE.Float32BufferAttribute(new Float32Array(geometry.attributes.position.count * 2), 2));
        }

        return geometry;
    });

    return mergeGeometries(prepared, false);
}

/**
 * A texture drawn on a canvas.
 *
 * @param {(context: CanvasRenderingContext2D, width: number, height: number) => void} draw
 */
export function canvasTexture(width, height, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    draw(canvas.getContext('2d'), width, height);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 8;

    return texture;
}

/**
 * Turns an inline SVG of the page (the logo) into an image that can be drawn on a canvas: every path gets the given fill,
 * and only the paths with the given indexes are kept (all of them by default). The view box shrinks to the kept paths.
 *
 * @param {SVGSVGElement} svg
 * @returns {Promise<HTMLImageElement>}
 */
export function svgImage(svg, fill, keep = null) {
    const clone = svg.cloneNode(true);
    const paths = [...clone.querySelectorAll('path')];
    const sourcePaths = [...svg.querySelectorAll('path')];
    let box = null;

    paths.forEach((path, index) => {
        if (keep && ! keep.includes(index)) {
            path.remove();

            return;
        }

        path.setAttribute('fill', fill);
        box = unionBox(box, sourcePaths[index].getBBox?.());
    });

    if (keep && box) {
        clone.setAttribute('viewBox', `${box.x} ${box.y} ${box.width} ${box.height}`);
    }

    const [, , width, height] = clone.getAttribute('viewBox').split(/\s+/).map(Number);
    clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    clone.setAttribute('width', String(width * 8));
    clone.setAttribute('height', String(height * 8));
    clone.removeAttribute('class');

    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(new Blob([clone.outerHTML], { type: 'image/svg+xml' }));
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(url);
            resolve(image);
        };
        image.onerror = (error) => {
            URL.revokeObjectURL(url);
            reject(error);
        };
        image.src = url;
    });
}

function unionBox(box, next) {
    if (! next || ! next.width) {
        return box;
    }

    if (! box) {
        return { x: next.x, y: next.y, width: next.width, height: next.height };
    }

    const x = Math.min(box.x, next.x);
    const y = Math.min(box.y, next.y);

    return {
        x,
        y,
        width: Math.max(box.x + box.width, next.x + next.width) - x,
        height: Math.max(box.y + box.height, next.y + next.height) - y,
    };
}

/**
 * Draws an image into a box, keeping its proportions; `align` places it horizontally inside the box (0 left, 0.5 centre, 1 right).
 */
export function drawContained(context, image, x, y, width, height, align = 0.5) {
    const scale = Math.min(width / image.width, height / image.height);
    const drawnWidth = image.width * scale;
    const drawnHeight = image.height * scale;

    context.drawImage(image, x + (width - drawnWidth) * align, y + (height - drawnHeight) / 2, drawnWidth, drawnHeight);
}

/**
 * A soft dark blot that grounds an object (a cheap ambient occlusion under the wheels and the trailer).
 */
export function contactShadow(width, depth, opacity = 0.55) {
    const texture = canvasTexture(256, 256, (context, size) => {
        const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        gradient.addColorStop(0, 'rgba(18, 22, 28, 1)');
        gradient.addColorStop(0.55, 'rgba(18, 22, 28, 0.45)');
        gradient.addColorStop(1, 'rgba(18, 22, 28, 0)');
        context.fillStyle = gradient;
        context.fillRect(0, 0, size, size);
    });

    const mesh = new THREE.Mesh(
        new THREE.PlaneGeometry(width, depth).rotateX(-Math.PI / 2),
        new THREE.MeshBasicMaterial({ map: texture, transparent: true, opacity, depthWrite: false, toneMapped: false }),
    );
    mesh.renderOrder = 1;

    return mesh;
}
