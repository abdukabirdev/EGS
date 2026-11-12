/**
 * "Fluid glass" CTA buttons: a WebGL layer (`x-ref="fluidGlass"`, see x-site.fluid-glass) paints the button as a slab of liquid glass
 * in its own flat background colour (the brand blue or the white of the site) — a glowing rim in the `--fluid-glow` colour that flows
 * along the edge, a soft sheen drifting inside and sparks rising through it.
 * Hovering speeds the liquid up and lights it around the pointer; a press sends a ripple across the glass.
 *
 * The plain CSS background stays underneath, so the button looks right before the first frame, without WebGL and with reduced motion
 * (then a single still frame is drawn). The animation only runs while the button is on screen.
 */

const vertexShader = `
attribute vec2 position;

void main() {
    gl_Position = vec4(position, 0.0, 1.0);
}
`;

const fragmentShader = `
precision highp float;

uniform vec2 uSize;
uniform float uPixelRatio;
uniform float uTime;
uniform float uRadius;
uniform float uHover;
uniform vec2 uPointer;
uniform vec3 uRipple;
uniform vec3 uBase;
uniform vec3 uGlow;

float roundedBox(vec2 point, vec2 halfSize, float radius) {
    vec2 q = abs(point) - halfSize + radius;

    return min(max(q.x, q.y), 0.0) + length(max(q, 0.0)) - radius;
}

float hash(vec2 point) {
    return fract(sin(dot(point, vec2(127.1, 311.7))) * 43758.5453);
}

float noise(vec2 point) {
    vec2 cell = floor(point);
    vec2 local = fract(point);
    vec2 smoothed = local * local * (3.0 - 2.0 * local);

    return mix(
        mix(hash(cell), hash(cell + vec2(1.0, 0.0)), smoothed.x),
        mix(hash(cell + vec2(0.0, 1.0)), hash(cell + vec2(1.0, 1.0)), smoothed.x),
        smoothed.y
    );
}

float fbm(vec2 point) {
    float value = 0.0;
    float amplitude = 0.5;

    for (int octave = 0; octave < 4; octave++) {
        value += amplitude * noise(point);
        point *= 2.03;
        amplitude *= 0.5;
    }

    return value;
}

void main() {
    // Position in CSS pixels from the top-left corner of the button.
    vec2 pixel = vec2(gl_FragCoord.x, uSize.y * uPixelRatio - gl_FragCoord.y) / uPixelRatio;
    vec2 centered = pixel - uSize * 0.5;
    vec2 uv = centered / uSize.y;
    float time = uTime;

    float distanceToEdge = roundedBox(centered, uSize * 0.5, uRadius);
    float shape = clamp(0.5 - distanceToEdge * uPixelRatio, 0.0, 1.0);
    float depth = max(-distanceToEdge, 0.0);

    // The liquid: two layers of noise drifting against each other.
    float flow = fbm(uv * 1.7 + vec2(time * 0.16, time * 0.07));
    float swirl = fbm(uv * 3.2 + vec2(-time * 0.12, time * 0.19) + flow * 1.5);

    // Light around the pointer while hovered.
    vec2 toPointer = (pixel - uPointer) / uSize.y;
    float spot = uHover * exp(-dot(toPointer, toPointer) * 2.2);

    // A ring running out from the point of the last press.
    float ring = 0.0;

    if (uRipple.z < 1.4) {
        float ringDistance = length(pixel - uRipple.xy) - uRipple.z * max(uSize.x, uSize.y) * 1.15;
        ring = exp(-ringDistance * ringDistance / 90.0) * (1.0 - uRipple.z / 1.4);
    }

    // A coloured rim reads much stronger on a light (white) button than a white rim on a blue one, so it is kept thinner and softer there.
    float lightBase = smoothstep(0.6, 0.95, dot(uBase, vec3(0.299, 0.587, 0.114)));

    // The glowing rim: its width flows along the edge.
    float rimWidth = (1.5 + 7.5 * swirl * swirl * 1.6) * mix(1.0, 0.55, lightBase) + 5.0 * spot + 8.0 * ring;
    float rim = exp(-depth / rimWidth) * mix(1.0, 0.7, lightBase);
    float edge = exp(-depth / 1.1);

    // The glass body keeps the flat colour of the button: only a faint highlight at the top and a soft sheen of the glow colour drifting through.
    float vertical = pixel.y / uSize.y;
    vec3 body = mix(uBase, vec3(1.0), smoothstep(0.5, 0.0, vertical) * 0.07);
    body = mix(body, uGlow, smoothstep(0.55, 0.9, swirl) * mix(0.1, 0.03, lightBase));

    // Sparks drifting up through the glass and twinkling.
    vec2 grid = (pixel + vec2(0.0, time * 9.0)) / 15.0;
    vec2 cell = floor(grid);
    vec2 local = fract(grid) - 0.5;
    float seed = hash(cell);
    float spark = 0.0;

    if (seed > 0.8) {
        vec2 offset = vec2(hash(cell + 3.1), hash(cell + 7.7)) - 0.5;
        float twinkle = 0.5 + 0.5 * sin(time * 2.6 + seed * 40.0);
        spark = smoothstep(0.13, 0.0, length(local - offset * 0.6)) * twinkle * smoothstep(0.0, 6.0, depth);
    }

    // Everything is blended towards the glow colour (not added), so a blue rim shows on a white button as well as a white rim on a blue one.
    vec3 color = body;
    color = mix(color, uGlow, clamp(rim * (0.3 + 0.5 * swirl), 0.0, 1.0));
    color = mix(color, uGlow, edge * 0.5);
    color = mix(color, uGlow, spot * 0.14);
    color = mix(color, uGlow, ring * 0.45);
    color = mix(color, uGlow, spark * 0.8);

    gl_FragColor = vec4(color * shape, shape);
}
`;

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Reads a CSS colour such as "rgb(0, 122, 255)" or "#007aff" as 0–1 channels.
 */
const parseColor = (value, fallback) => {
    const hex = value.trim().match(/^#([\da-f]{3}|[\da-f]{6})(?:[\da-f]{2})?$/i)?.[1];

    if (hex) {
        const pairs = hex.length === 3 ? [...hex].map((digit) => digit + digit) : hex.match(/../g);

        return pairs.map((pair) => parseInt(pair, 16) / 255);
    }

    const channels = value.match(/[\d.]+/g)?.slice(0, 3).map(Number);

    return channels?.length === 3 ? channels.map((channel) => channel / 255) : fallback;
};

const compile = (gl, type, source) => {
    const shader = gl.createShader(type);

    gl.shaderSource(shader, source);
    gl.compileShader(shader);

    return gl.getShaderParameter(shader, gl.COMPILE_STATUS) ? shader : null;
};

export default () => ({
    gl: null,
    uniforms: {},
    frame: null,
    visible: false,
    hover: 0,
    hoverTarget: 0,
    pointer: [0, 0],
    ripple: { x: 0, y: 0, startedAt: -1e4 },
    // Every button starts at another moment of the flow, so two buttons on a page never move in step.
    liquidTime: Math.random() * 30,
    observers: [],
    listeners: [],

    init() {
        const canvas = this.$refs.fluidGlass;
        const gl = canvas?.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: false });

        if (! gl || ! this.setUp(gl)) {
            return;
        }

        this.gl = gl;

        canvas.addEventListener('webglcontextlost', () => {
            cancelAnimationFrame(this.frame);
            this.gl = null;
            delete canvas.dataset.ready;
        });

        const style = getComputedStyle(this.$el);

        gl.uniform3fv(this.uniforms.uBase, parseColor(style.backgroundColor, [0, 0.478, 1]));
        gl.uniform3fv(this.uniforms.uGlow, parseColor(style.getPropertyValue('--fluid-glow') || style.color, [1, 1, 1]));

        const resize = new ResizeObserver(() => this.resize());
        const visibility = new IntersectionObserver(([entry]) => {
            this.visible = entry.isIntersecting;
            this.schedule();
        });

        resize.observe(this.$el);
        visibility.observe(this.$el);
        this.observers.push(resize, visibility);

        this.listen('pointerenter', (event) => { this.hoverTarget = 1; this.track(event); });
        this.listen('pointermove', (event) => this.track(event));
        this.listen('pointerleave', () => { this.hoverTarget = 0; });
        this.listen('pointerdown', (event) => {
            this.track(event);
            this.ripple = { x: this.pointer[0], y: this.pointer[1], startedAt: performance.now() };
        });
        this.listen('focus', () => { this.hoverTarget = 1; });
        this.listen('blur', () => { this.hoverTarget = 0; });

        this.resize();
        canvas.dataset.ready = '';
    },

    setUp(gl) {
        const program = gl.createProgram();
        const vertex = compile(gl, gl.VERTEX_SHADER, vertexShader);
        const fragment = compile(gl, gl.FRAGMENT_SHADER, fragmentShader);

        if (! vertex || ! fragment) {
            return false;
        }

        gl.attachShader(program, vertex);
        gl.attachShader(program, fragment);
        gl.linkProgram(program);

        if (! gl.getProgramParameter(program, gl.LINK_STATUS)) {
            return false;
        }

        gl.useProgram(program);

        // One triangle that covers the whole canvas.
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);

        const position = gl.getAttribLocation(program, 'position');

        gl.enableVertexAttribArray(position);
        gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);

        ['uSize', 'uPixelRatio', 'uTime', 'uRadius', 'uHover', 'uPointer', 'uRipple', 'uBase', 'uGlow'].forEach((name) => {
            this.uniforms[name] = gl.getUniformLocation(program, name);
        });

        return true;
    },

    listen(event, handler) {
        this.$el.addEventListener(event, handler, { passive: true });
        this.listeners.push([event, handler]);
    },

    track(event) {
        const bounds = this.$el.getBoundingClientRect();

        this.pointer = [event.clientX - bounds.left, event.clientY - bounds.top];
    },

    resize() {
        const { gl } = this;
        const canvas = this.$refs.fluidGlass;
        const width = this.$el.offsetWidth;
        const height = this.$el.offsetHeight;

        if (! gl || ! width || ! height) {
            return;
        }

        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

        canvas.width = Math.round(width * pixelRatio);
        canvas.height = Math.round(height * pixelRatio);
        gl.viewport(0, 0, canvas.width, canvas.height);
        gl.uniform2f(this.uniforms.uSize, width, height);
        gl.uniform1f(this.uniforms.uPixelRatio, canvas.width / width);
        gl.uniform1f(this.uniforms.uRadius, Math.min(parseFloat(getComputedStyle(this.$el).borderTopLeftRadius) || 0, height / 2));

        this.draw();
    },

    draw() {
        const { gl, uniforms } = this;

        if (! gl) {
            return;
        }

        gl.uniform1f(uniforms.uTime, this.liquidTime);
        gl.uniform1f(uniforms.uHover, this.hover);
        gl.uniform2f(uniforms.uPointer, this.pointer[0], this.pointer[1]);
        gl.uniform3f(uniforms.uRipple, this.ripple.x, this.ripple.y, (performance.now() - this.ripple.startedAt) / 1000);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
    },

    schedule() {
        if (! this.visible || ! this.gl || prefersReducedMotion()) {
            cancelAnimationFrame(this.frame);
            this.frame = null;

            return;
        }

        if (this.frame !== null) {
            return;
        }

        let previous = performance.now();

        const tick = (now) => {
            // The liquid flows faster while the button is hovered; long pauses (a background tab) do not make it jump.
            this.hover += (this.hoverTarget - this.hover) * 0.08;
            this.liquidTime += Math.min((now - previous) / 1000, 0.1) * (1 + this.hover * 1.6);
            previous = now;

            this.draw();
            this.frame = requestAnimationFrame(tick);
        };

        this.frame = requestAnimationFrame(tick);
    },

    destroy() {
        cancelAnimationFrame(this.frame);
        this.observers.forEach((observer) => observer.disconnect());
        this.listeners.forEach(([event, handler]) => this.$el.removeEventListener(event, handler));
        this.gl?.getExtension('WEBGL_lose_context')?.loseContext();
    },
});
