import * as THREE from 'three';

/**
 * The cuts between the sections. Each one is a machine of the road the cargo has just travelled:
 *
 * - `ribs`: the corrugated wall of the box fills the window, and its ribs turn open like a shutter;
 * - `prisms`: a roadside billboard of three-sided slats turns to its next picture;
 * - `board`: a split-flap departure board turns over, cell by cell.
 *
 * What a cut leaves is a live frame of the world (drawn into `from`), what it brings is a picture or, for `ribs`, whatever
 * is on the canvas under it. All of it is drawn by three shaders on instanced quads, over the world.
 */

const RIBS = 12;
const PRISMS = 18;
const BOARD = { columns: 14, rows: 8 };

/** Reads a picture as `object-fit: cover` does, zoomed in on a focus. */
const COVER = `
    uniform sampler2D from;
    uniform sampler2D to;
    uniform vec4 frame; // the size of the window, the size of the picture
    uniform vec3 zoom;  // the focus, the scale
    uniform float dim;
    uniform float shade; // how dark the foot of the picture is, for the text on it

    vec3 readFrom(vec2 uv) {
        return sRGBTransferEOTF(texture2D(from, uv)).rgb;
    }

    vec3 readTo(vec2 uv) {
        float window = frame.x / frame.y;
        float picture = frame.z / frame.w;
        vec2 fit = window > picture ? vec2(1.0, picture / window) : vec2(window / picture, 1.0);
        vec2 at = (uv - 0.5) * fit + 0.5;
        at = (at - zoom.xy) / zoom.z + zoom.xy;
        return texture2D(to, at).rgb * dim * (1.0 - shade * 0.82 * smoothstep(0.62, 0.0, uv.y) * smoothstep(1.05, 0.1, uv.x));
    }
`;

const FINISH = `
    #include <colorspace_fragment>
`;

export class Cuts {
    constructor(renderer, pictures) {
        this.renderer = renderer;
        this.pictures = pictures;
        this.scene = new THREE.Scene();
        this.camera = new THREE.PerspectiveCamera(30, 1, 10, 10000);
        // The frame a cut leaves is drawn just as it would be on the screen: tone mapped, in sRGB, blended with the colour
        // of the room there. Otherwise the colours would jump as the cut begins. Three.js does that for the targets of XR.
        this.target = new THREE.WebGLRenderTarget(4, 4, { samples: 4 });
        this.target.isXRRenderTarget = true;
        this.target.texture.colorSpace = THREE.SRGBColorSpace;
        this.target.texture.internalFormat = 'RGBA8';
        this.uniforms = {
            from: { value: this.target.texture },
            to: { value: null },
            frame: { value: new THREE.Vector4(1, 1, 1, 1) },
            zoom: { value: new THREE.Vector3(0.5, 0.5, 1) },
            dim: { value: 1 },
            shade: { value: 0 },
            progress: { value: 0 },
            size: { value: new THREE.Vector2(1, 1) },
            paint: { value: new THREE.Color('#1b45a8') },
        };
        this.meshes = { ribs: this.ribs(), prisms: this.prisms(), board: this.board(), still: this.still() };
        Object.values(this.meshes).forEach((mesh) => this.scene.add(mesh));
    }

    resize(width, height, ratio) {
        this.target.setSize(Math.round(width * ratio), Math.round(height * ratio));
        this.uniforms.size.value.set(width, height);
        this.uniforms.frame.value.set(width, height, this.uniforms.frame.value.z, this.uniforms.frame.value.w);
        this.camera.aspect = width / height;
        this.camera.position.z = height / 2 / Math.tan((15 * Math.PI) / 180);
        this.camera.updateProjectionMatrix();
    }

    /** Draw one mode over what is on the canvas. */
    draw(mode, { picture = null, progress = 0, zoom = 1, focus = [0.5, 0.5], dim = 1, shade = 0 } = {}) {
        for (const [name, mesh] of Object.entries(this.meshes)) {
            mesh.visible = name === mode;
        }

        if (picture) {
            const { image } = this.pictures[picture];
            this.uniforms.to.value = this.pictures[picture];
            this.uniforms.frame.value.z = image.width;
            this.uniforms.frame.value.w = image.height;
        }

        this.uniforms.progress.value = progress;
        this.uniforms.zoom.value.set(focus[0], 1 - focus[1], zoom);
        this.uniforms.dim.value = dim;
        this.uniforms.shade.value = shade;
        this.renderer.clearDepth();
        this.renderer.render(this.scene, this.camera);
    }

    material(options) {
        return new THREE.ShaderMaterial({ uniforms: this.uniforms, side: THREE.DoubleSide, ...options });
    }

    /** A picture that fills the window. */
    still() {
        const mesh = new THREE.Mesh(
            new THREE.PlaneGeometry(2, 2),
            this.material({
                depthTest: false,
                depthWrite: false,
                vertexShader: 'varying vec2 spot; void main() { spot = uv; gl_Position = vec4(position.xy, 0.0, 1.0); }',
                fragmentShader: `varying vec2 spot; ${COVER} void main() { gl_FragColor = vec4(readTo(spot), 1.0); ${FINISH} }`,
            }),
        );
        mesh.frustumCulled = false;

        return mesh;
    }

    /** Slats as wide as the ribs of the wall. Each turns edge-on and slides aside, from the middle outwards. */
    ribs() {
        const geometry = new THREE.BoxGeometry(1, 1, 1);
        const mesh = new THREE.InstancedMesh(
            geometry,
            this.material({
                transparent: true,
                vertexShader: `
                    uniform vec2 size;
                    uniform float progress;
                    varying vec2 spot;
                    varying vec3 side;
                    varying float turned;
                    varying float lit;

                    void main() {
                        float count = float(${RIBS});
                        float index = float(gl_InstanceID);
                        float wide = size.x / count;
                        float middle = (index + 0.5) / count - 0.5;
                        // The wave starts at the middle of the window.
                        float late = abs(middle) * 0.9;
                        float own = clamp((progress * 1.5 - late), 0.0, 1.0);
                        own = own * own * (3.0 - 2.0 * own);
                        float angle = own * 1.5708 * (middle < 0.0 ? -1.0 : 1.0);
                        vec3 p = position * vec3(wide * 1.002, size.y * 1.02, wide * 0.09);
                        p.z -= wide * 0.045;
                        float c = cos(angle);
                        float s = sin(angle);
                        p = vec3(c * p.x + s * p.z, p.y, -s * p.x + c * p.z);
                        // Edge-on, the slats fold away towards the sides of the window.
                        float away = smoothstep(0.45, 1.0, own);
                        p.x += (middle + sign(middle) * away * 0.62) * size.x;
                        p.z += sin(own * 3.1416) * wide * 0.5;
                        // The slats are a little taller than the window.
                        spot = vec2((index + uv.x) / count, (uv.y - 0.5) * 1.02 + 0.5);
                        side = normal;
                        turned = own;
                        vec3 n = vec3(c * normal.x + s * normal.z, normal.y, -s * normal.x + c * normal.z);
                        lit = 0.42 + 0.58 * max(0.0, dot(n, normalize(vec3(-0.35, 0.3, 0.9))));
                        gl_Position = projectionMatrix * viewMatrix * vec4(p, 1.0);
                    }`,
                fragmentShader: `
                    varying vec2 spot;
                    varying vec3 side;
                    varying float turned;
                    varying float lit;
                    uniform vec3 paint;
                    ${COVER}

                    void main() {
                        vec3 face = readFrom(spot);
                        vec3 colour = side.z > 0.5 ? face * mix(1.0, lit * 1.05, min(1.0, turned * 5.0)) : paint * lit * (abs(side.x) > 0.5 ? 1.25 : 0.55);
                        gl_FragColor = vec4(colour, 1.0);
                        ${FINISH}
                    }`,
            }),
            RIBS,
        );
        mesh.frustumCulled = false;

        return mesh;
    }

    /** Three-sided slats: one side carries the old picture, the next one the new. */
    prisms() {
        // The three faces of a slat of width 1; its axis is at the origin.
        const inner = 0.28867;
        const positions = [];
        const uvs = [];
        const faces = [];

        for (let face = 0; face < 3; face++) {
            const angle = (face * Math.PI * 2) / 3;
            const spin = (x, z) => [x * Math.cos(angle) + z * Math.sin(angle), -x * Math.sin(angle) + z * Math.cos(angle)];
            const [ax, az] = spin(-0.5, inner);
            const [bx, bz] = spin(0.5, inner);
            positions.push(ax, -0.5, az, bx, -0.5, bz, bx, 0.5, bz, ax, -0.5, az, bx, 0.5, bz, ax, 0.5, az);
            uvs.push(0, 0, 1, 0, 1, 1, 0, 0, 1, 1, 0, 1);
            faces.push(...Array(6).fill(face));
        }

        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
        geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
        geometry.setAttribute('face', new THREE.Float32BufferAttribute(faces, 1));
        const mesh = new THREE.InstancedMesh(
            geometry,
            this.material({
                vertexShader: `
                    attribute float face;
                    uniform vec2 size;
                    uniform float progress;
                    varying vec2 spot;
                    varying float side;
                    varying float lit;

                    void main() {
                        float count = float(${PRISMS});
                        float index = float(gl_InstanceID);
                        float wide = size.x / count;
                        float late = index / count * 0.55;
                        float own = clamp((progress * 1.55 - late), 0.0, 1.0);
                        // The slat swings a little past its place and comes back.
                        own = own * own * (3.0 - 2.0 * own) + sin(own * 3.1416) * own * 0.05;
                        float angle = -own * 2.0943951;
                        float c = cos(angle);
                        float s = sin(angle);
                        vec3 p = position * vec3(wide, size.y * 1.03, wide);
                        p = vec3(c * p.x + s * p.z, p.y, -s * p.x + c * p.z);
                        float around = angle + face * 2.0943951;
                        lit = mix(0.34, 1.0, pow(max(0.0, cos(around)), 1.5)) + max(0.0, sin(around + 0.5)) * 0.12 * sin(own * 3.1416);
                        p.x += ((index + 0.5) / count - 0.5) * size.x;
                        p.z -= wide * ${inner};
                        spot = vec2((index + uv.x) / count, (uv.y - 0.5) * 1.03 + 0.5);
                        side = face;
                        gl_Position = projectionMatrix * viewMatrix * vec4(p, 1.0);
                    }`,
                fragmentShader: `
                    varying vec2 spot;
                    varying float side;
                    varying float lit;
                    ${COVER}

                    void main() {
                        vec3 colour = side < 0.5 ? readFrom(spot) : side < 1.5 ? readTo(spot) : vec3(0.03);
                        gl_FragColor = vec4(colour * lit, 1.0);
                        ${FINISH}
                    }`,
            }),
            PRISMS,
        );
        mesh.frustumCulled = false;

        return mesh;
    }

    /** The board: a sheet that shows the still halves of the cells and the leaves that fall over them. */
    board() {
        const { columns, rows } = BOARD;
        const shared = `
            float chance(vec2 cell) {
                return fract(sin(dot(cell, vec2(12.9898, 78.233))) * 43758.5453);
            }

            /* The share of a cell: the wave runs from the left, each cell a little early or late. */
            float turn(vec2 cell, float progress) {
                float late = cell.x / ${columns}.0 * 0.5 + chance(cell) * 0.26;
                return clamp((progress * 1.76 - late), 0.0, 1.0);
            }
        `;
        const group = new THREE.Group();
        const sheet = new THREE.Mesh(
            new THREE.PlaneGeometry(1, 1),
            this.material({
                vertexShader: 'uniform vec2 size; varying vec2 spot; void main() { spot = uv; gl_Position = projectionMatrix * viewMatrix * vec4(position * vec3(size, 1.0), 1.0); }',
                fragmentShader: `
                    varying vec2 spot;
                    uniform float progress;
                    uniform vec2 size;
                    ${COVER}
                    ${shared}

                    void main() {
                        vec2 grid = vec2(${columns}.0, ${rows}.0);
                        vec2 cell = floor(spot * grid);
                        vec2 inside = fract(spot * grid);
                        float own = turn(cell, progress);
                        bool upper = inside.y > 0.5;
                        vec3 colour = (upper ? own > 0.0 : own >= 1.0) ? readTo(spot) : readFrom(spot);
                        // The falling leaf throws its shadow on the half it is about to cover.
                        float busy = own > 0.0 && own < 1.0 ? 1.0 : 0.0;
                        float shadow = upper ? (1.0 - smoothstep(0.0, 0.5, own)) : smoothstep(0.35, 1.0, own);
                        colour *= 1.0 - busy * shadow * 0.55;
                        // While the board is at work, the joints of its cells show.
                        float work = smoothstep(0.0, 0.08, progress) * (1.0 - smoothstep(0.86, 1.0, progress));
                        vec2 cellSize = size / grid;
                        vec2 near = min(inside, 1.0 - inside) * cellSize;
                        float joint = 1.0 - smoothstep(0.6, 1.8, min(near.x, near.y));
                        joint = max(joint, 1.0 - smoothstep(0.4, 1.4, abs(inside.y - 0.5) * cellSize.y));
                        colour *= 1.0 - joint * work * 0.75;
                        gl_FragColor = vec4(colour, 1.0);
                        ${FINISH}
                    }`,
            }),
        );
        sheet.frustumCulled = false;
        const leaves = new THREE.InstancedMesh(
            new THREE.PlaneGeometry(1, 1).translate(0, 0.5, 0),
            this.material({
                vertexShader: `
                    uniform vec2 size;
                    uniform float progress;
                    varying vec2 spot;
                    varying float back;
                    varying float lit;
                    ${shared}

                    void main() {
                        vec2 grid = vec2(${columns}.0, ${rows}.0);
                        float id = float(gl_InstanceID);
                        vec2 cell = vec2(mod(id, grid.x), floor(id / grid.x));
                        float own = turn(cell, progress);
                        // It falls faster and faster, as a real leaf does.
                        float angle = pow(own, 1.7) * 3.14159;
                        vec2 cellSize = size / grid;
                        vec3 p = vec3(position.x * cellSize.x, position.y * cellSize.y * 0.5, 0.0);
                        p = vec3(p.x, p.y * cos(angle), p.y * sin(angle) + 0.6);
                        p.xy += (cell + 0.5 - grid * 0.5) * cellSize;
                        back = step(0.5, pow(own, 1.7));
                        float high = back > 0.5 ? 0.5 - uv.y * 0.5 : 0.5 + uv.y * 0.5;
                        spot = (cell + vec2(uv.x, high)) / grid;
                        lit = back > 0.5 ? 0.5 + 0.5 * -cos(angle) : 0.45 + 0.55 * cos(angle);
                        // A leaf at rest is not drawn: the sheet shows its half.
                        if (own <= 0.0 || own >= 1.0) {
                            p = vec3(1e6);
                        }

                        gl_Position = projectionMatrix * viewMatrix * vec4(p, 1.0);
                    }`,
                fragmentShader: `
                    varying vec2 spot;
                    varying float back;
                    varying float lit;
                    ${COVER}

                    void main() {
                        gl_FragColor = vec4((back > 0.5 ? readTo(spot) : readFrom(spot)) * lit, 1.0);
                        ${FINISH}
                    }`,
            }),
            columns * rows,
        );
        leaves.frustumCulled = false;
        group.add(sheet, leaves);

        return group;
    }
}
