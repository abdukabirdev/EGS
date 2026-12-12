import { createCanvas, edgeColours, grain, loadImage, softCopy } from './photos.js';

/**
 * The film hero of the home page: one EGS box on its way to Tashkent, told like a slideshow film in ten stills of the real
 * work (generated photos, the EGS mark painted on the box), over one day: dawn in the port, morning on the railway, the
 * steppe by day, the road at sunset, the airport at dusk, the night take-off, Tashkent at sunrise. Every still is a stop:
 * it stands sharp while the scroll rests on it (hero-crane.js holds a gesture of the wheel or a key at its arrival), and
 * the cut to the next one goes only as far as the page has scrolled, over by CUT_END of its scroll. The cuts:
 * - descend and plunge: into the EGS mark on one box until it is large in the middle of the screen, drawn sharp over the
 *   soft photo, and out of the mark on the next one;
 * - enter: like a ghost, the camera flies at the window of a cab, the next still fading in behind the glass, goes through
 *   it with a flash and turns its head (down to the crane driver's hands, round to the truck driver's road);
 * - match: the camera leans into the box and carries it toward where the next box stands, and the still changes in an
 *   instant with the mark at the same place;
 * - light: into the lights ahead until the light fills the screen;
 * - rise: the camera tilts up into the sky over the airport, and comes down out of the sky onto the plane in flight;
 * - dark: through the dark of the night flight (the veil over the canvas hides the change).
 * The soft copy of a photo blurs only the fast middle of a cut, so a still always arrives sharp. The stage is a pure
 * function of the progress (0 to 1), drawn on a 2D canvas.
 *
 * 1. Sea: the port at dawn from high above; into the box on the ship and out of it on the crane's ropes; in at the window
 *    of the crane's cab and down to the crane driver's view of the box.
 * 2. Rail: into the mark of the box, and out on a container train leaving the port across the steppe.
 * 3. Road: the box on a truck in the steppe by day; in at its windscreen and round to the driver's view of the road at
 *    sunset, the airport ahead.
 * 4. Air: into its lights, a freighter loaded through its nose at dusk; up with the take-off at night. It goes dark.
 * 5. Tashkent: the truck with the box at customs at sunrise; the box unloaded at a warehouse in the morning.
 */

/** The size of every photo, in the units the stills are framed in. */
const PLATE = { width: 1536, height: 864 };

/**
 * The stills of the story, in order, in the units of their photo (`base`/photo.webp): the point the camera holds on the
 * subject's side of the screen (`focus`); the EGS mark on the side of the box (`mark`: its middle, its height and the
 * angle of its line, painted on the photo in perspective); the point a cut rushes into or comes out of where it is not
 * the mark (`aim`); the glass of a cab the camera flies through into the next still (`window`, its corners going round
 * from the top left); the way the head turns after flying in through it (`turn`, where the view starts, in screens); the
 * step of the rail it belongs to; how long it stands (`length`, in screens of the scroll; STAND if not given); and the cut
 * into it from the still before (`into`, see CUTS).
 */
const STILLS = [
    { photo: 'port', focus: [813, 416], mark: { at: [813, 416], height: 33, angle: 0 }, length: 0.85, step: 0 },
    {
        photo: 'crane',
        focus: [900, 380],
        mark: { at: [754, 419], height: 42, angle: -0.081 },
        window: [[1259, 46], [1414, 39], [1406, 442], [1265, 415]],
        step: 0,
        into: 'descend',
    },
    { photo: 'cab', focus: [900, 330], mark: { at: [879, 311], height: 55, angle: 0.621 }, turn: [0, 0.15], step: 0, into: 'enter' },
    { photo: 'train', focus: [1160, 400], mark: { at: [1122, 421], height: 93, angle: -0.084 }, step: 1, into: 'plunge' },
    {
        photo: 'truck',
        focus: [1040, 400],
        mark: { at: [783, 381], height: 101, angle: -0.156 },
        window: [[1129, 303], [1416, 303], [1419, 393], [1131, 391]],
        step: 2,
        into: 'match',
    },
    { photo: 'drive', focus: [1000, 300], aim: [1220, 272], turn: [0.22, 0], step: 2, into: 'enter' },
    { photo: 'airport', focus: [1000, 380], aim: [1065, 290], step: 3, into: 'light' },
    { photo: 'takeoff', focus: [1100, 300], aim: [1100, 300], step: 3, into: 'rise' },
    { photo: 'customs', focus: [1000, 430], mark: { at: [936, 425], height: 75, angle: -0.086 }, step: 4, into: 'dark' },
    {
        photo: 'warehouse',
        focus: [1000, 430],
        mark: { at: [776, 433], height: 76, angle: -0.033 },
        length: 0.6,
        step: 4,
        into: 'match',
    },
];

/**
 * How long a still stands sharp, in screens of the scroll: about four turns of the wheel. With its cut, about one gesture of
 * the wheel, which then stops at the next still.
 */
const STAND = 0.4;
/** The share of the scroll of each cut, in screens of it. */
const CUTS = {
    descend: 0.55,
    enter: 0.65,
    plunge: 0.55,
    match: 0.45,
    light: 0.5,
    rise: 0.5,
    dark: 0.3,
};
/**
 * Every cut is over at this share of its scroll, and the new still already stands for the rest: the glide of the page
 * after a gesture slows down to its end, and the last stretch of it must not drag a blurred picture into place.
 */
const CUT_END = 0.86;
/**
 * An enter reaches the glass at `glass` of its time and the view behind it fades in from `seen`; after the glass the head
 * turns (from the still's `turn`) until `turned`, rolled by `roll` radians and enlarged by `punch` at its start.
 */
const ENTER = { glass: 0.45, seen: [0.04, 0.3], turned: 0.9, roll: 0.03, punch: 0.25 };
/**
 * How tall the EGS mark is on the screen where a dive into one box comes out of the next, in screens; there the photo is
 * soft and the mark is drawn sharp over it (public/images/hero/egs-mark.svg).
 */
const DIVE = 0.3;
/** How far a match cut leans into the box before it changes. */
const LEAN = 1.32;

const clamp01 = (value) => Math.min(Math.max(value, 0), 1);
const span = (value, from, to) => clamp01((value - from) / (to - from));
const smooth = (t) => t * t * (3 - 2 * t);
const lerp = (from, to, t) => from + (to - from) * t;
/** A rise and fall over a phase. */
const bump = (t) => Math.sin(Math.PI * clamp01(t));
/** Slow first, then faster and faster: the camera speeding up into a rush. */
const rushIn = (t, power = 2.4) => clamp01(t) ** power;
/** Fast first, then slowing down: the camera settling out of a rush. */
const settle = (t, power = 3) => 1 - (1 - clamp01(t)) ** power;

/**
 * The stills along the scroll (0 to 1): the cut into each (`enter`; the first is there from the start) and the stretch
 * it stands over (`stands`).
 */
const timeline = (() => {
    let at = 0;
    const laid = STILLS.map((still, index) => {
        const cut = index === 0 ? 0 : CUTS[still.into];
        const length = still.length ?? STAND;
        const placed = { ...still, enter: [at, at + cut], stands: [at + cut, at + cut + length] };
        at += cut + length;

        return placed;
    });

    return laid.map((still) => ({ ...still, enter: still.enter.map((value) => value / at), stands: still.stands.map((value) => value / at) }));
})();

/** The stretch of the scroll a still's cut moves over (CUT_END). */
const moving = ({ enter: [from, to] }) => [from, from + (to - from) * CUT_END];

/** How many stills the story has. */
export const STILL_COUNT = timeline.length;

/**
 * The steps of the story, as the panels beside it and the rail tell them. A step's panel comes in over the landing of the
 * cut into its first still (the last 40% of it) and goes out over the start of the cut into the next step's, so the text
 * never changes in the middle of a cut.
 */
const STEPS = (() => {
    const firsts = [0, 1, 2, 3, 4].map((step) => timeline.find((still) => still.step === step));
    const at = ([from, to], share) => from + (to - from) * share;

    return firsts.map((first, index) => {
        const next = firsts[index + 1];
        const into = index === 0 ? [0.006, 0.02] : [at(first.enter, 0.6), first.enter[1]];
        const out = next ? [next.enter[0], at(next.enter, 0.4)] : [0.975, 0.995];

        return { range: [into[0], out[1]], into, out, first };
    });
})();

/**
 * What the HTML around the canvas shows at a progress: the panel of each step (with the active step of the rail and how
 * far the story has come), and the dark veil the night flight goes through.
 */
export function overlays(progress) {
    const dark = timeline.find((still) => still.into === 'dark');

    return {
        steps: STEPS.map(({ into, out }) => smooth(span(progress, ...into)) * (1 - smooth(span(progress, ...out)))),
        step: STEPS.findLastIndex(({ range: [from] }) => progress >= from - 0.01),
        fills: STEPS.map(({ range }) => span(progress, ...range)),
        journey: span(progress, STEPS[0].range[0], STEPS[STEPS.length - 1].range[1]),
        blackout: dark ? smooth(bump(span(progress, ...moving(dark)))) : 0,
        warp: 0,
        distance: 0,
    };
}

/** A hair into a still's stand, where a stop lands: the still is there, sharp, and its cut is over. */
const INSET = 0.0015;

/**
 * Where the scroll stops in the story (progress): going down, as each still has arrived; going up, at the end of each
 * still's stand, where it is whole again. The first still's stop going down is the end of the opening (hero-crane.js).
 * @returns {Array<{ down: number, up: number }>}
 */
export function stops() {
    return timeline.map(({ stands: [from, to] }) => ({ down: from + INSET, up: to - INSET }));
}

/** The progress at which a step of the story is best seen (where the rail jumps to): its first still, just arrived. */
export function stepProgress(index) {
    const { first, into } = STEPS[index];

    return Math.max(into[1], first.stands[0] + INSET);
}

/** The progress at a share of the cut into a still (its place in the story), to look at a cut frame by frame. */
export function cutAt(index, share) {
    const [from, to] = moving(timeline[index]);

    return from + (to - from) * share;
}

// --- Moves of the camera: affine maps of the screen, [a, b, c, d, e, f] as the canvas takes them.

const IDENTITY = [1, 0, 0, 1, 0, 0];
/** The map that does `first` and then `second`. */
const then = (first, second) => [
    second[0] * first[0] + second[2] * first[1],
    second[1] * first[0] + second[3] * first[1],
    second[0] * first[2] + second[2] * first[3],
    second[1] * first[2] + second[3] * first[3],
    second[0] * first[4] + second[2] * first[5] + second[4],
    second[1] * first[4] + second[3] * first[5] + second[5],
];
const zoomAbout = (scale, [x, y]) => [scale, 0, 0, scale, x - scale * x, y - scale * y];
const shifted = ([x, y]) => [1, 0, 0, 1, x, y];
const turned = (angle, [x, y]) => {
    const [cos, sin] = [Math.cos(angle), Math.sin(angle)];

    return [cos, sin, -sin, cos, x - cos * x + sin * y, y - sin * x - cos * y];
};
const inverse = ([a, b, c, d, e, f]) => {
    const det = a * d - b * c;

    return [d / det, -b / det, -c / det, a / det, (c * f - d * e) / det, (b * e - a * f) / det];
};
const applied = ([a, b, c, d, e, f], [x, y]) => [a * x + c * y + e, b * x + d * y + f];
/** Enlarges by `scale` round `from` and carries that point to `to`. */
const carried = (scale, from, to) => [scale, 0, 0, scale, to[0] - scale * from[0], to[1] - scale * from[1]];

/**
 * @param {{ canvas: HTMLCanvasElement, base: string, onProgress?: (share: number) => void }} options
 */
export async function createStage({ canvas, base, onProgress = () => {} }) {
    const main = canvas.getContext('2d', { alpha: false });
    const size = { width: 1, height: 1, ratio: 1 };
    let lowQuality = false;

    const names = [...new Set(STILLS.map(({ photo }) => photo))];
    let loaded = 0;
    const photos = Object.fromEntries(await Promise.all(names.map(async (name) => {
        const image = await loadImage(`${base}/${name}.webp`);
        onProgress(Math.min(++loaded / (names.length + 1), 0.99));

        return [name, image];
    })));

    // The soft copy of each photo for the fast middle of a cut; for a tall screen, where a photo is a band across it, a
    // tiny copy of it, blown up and darkened round the band, and the colours of its top and bottom rows the band fades into.
    const softs = Object.fromEntries(names.map((name) => [name, softCopy(photos[name])]));
    const fills = Object.fromEntries(names.map((name) => {
        const { canvas: fill, context: draw } = createCanvas(96, 54);
        draw.imageSmoothingQuality = 'high';
        draw.drawImage(photos[name], 0, 0, fill.width, fill.height);

        return [name, { image: fill, edges: edgeColours(fill) }];
    }));
    const noise = grain();
    const emblem = await loadImage(`${base}/egs-mark.svg`);

    // --- The view: the photo covers the screen (on a tall screen it is a wide band across it, over a blurred copy).

    /** Whether the screen is tall, and the photo a band across it. */
    const band = () => size.width / size.height < 1;

    const middle = () => [size.width / 2, size.height / 2];

    /**
     * The point of the screen a still's focus is seen at: right of the middle on wide screens (the panel of texts is on
     * the left), in the upper part on phones (the panel is at the bottom).
     */
    const anchor = () => {
        const aspect = size.width / size.height;

        if (aspect >= 1.15) {
            return [size.width * 0.6, size.height * 0.5];
        }

        return aspect >= 1 ? [size.width * 0.5, size.height * 0.45] : [size.width * 0.5, size.height * 0.36];
    };

    /** How many screen pixels a unit of the photo takes. */
    const coverScale = () => (band()
        ? size.width / Math.max(PLATE.height * (size.width / size.height), 940)
        : Math.max(size.width / PLATE.width, size.height / PLATE.height));

    /**
     * The view of a still as it stands: the scale and the offset that put photo units on the screen. The focus is as near
     * the subject's side of the screen as the framing lets it be, never showing past the edges of the photo (on phones,
     * past the edges of the band). The port from above always covers the screen.
     */
    const view = (still) => {
        const [pointX, pointY] = anchor();
        const whole = still.photo === 'port' || ! band();
        const scale = whole ? Math.max(size.width / PLATE.width, size.height / PLATE.height) : coverScale();
        const frameTop = whole ? 0 : pointY - (PLATE.height / 2) * scale;
        const frameBottom = whole ? size.height : pointY + (PLATE.height / 2) * scale;
        const [focusX, focusY] = still.focus;
        const x = clampBetween(focusX, pointX / scale, PLATE.width - (size.width - pointX) / scale);
        const y = clampBetween(focusY, (pointY - frameTop) / scale, PLATE.height - (frameBottom - pointY) / scale);

        return { scale, x: pointX - x * scale, y: pointY - y * scale, whole };
    };

    /** A point of a still's photo on the screen, as the still stands. */
    const onScreen = (still, [x, y]) => {
        const sight = view(still);

        return [sight.x + x * sight.scale, sight.y + y * sight.scale];
    };

    /**
     * A part of a still (the glass of its window) on the screen as it stands: its corners, its middle and the
     * upright rectangle inside it (the corners go round from the top left).
     */
    const shapeOf = (still, corners) => {
        const points = corners.map((corner) => onScreen(still, corner));
        const [topLeft, topRight, bottomRight, bottomLeft] = points;
        const inner = {
            left: Math.max(topLeft[0], bottomLeft[0]),
            right: Math.min(topRight[0], bottomRight[0]),
            top: Math.max(topLeft[1], topRight[1]),
            bottom: Math.min(bottomLeft[1], bottomRight[1]),
        };
        const height = (bottomLeft[1] - topLeft[1] + bottomRight[1] - topRight[1]) / 2;

        return { points, inner, height, centre: [(inner.left + inner.right) / 2, (inner.top + inner.bottom) / 2] };
    };

    /** How far the camera enlarges a shape, carried to the middle of the screen, for it to cover the screen. */
    const coverOf = ({ inner }) => 1.06 * Math.max(size.width / (inner.right - inner.left), size.height / (inner.bottom - inner.top));

    /** The camera flying at a shape: enlarged by `scale` round its middle, which goes to the middle of the screen by `share`. */
    const flyAt = (shape, scale, share) => carried(scale, shape.centre, [lerp(shape.centre[0], middle()[0], share), lerp(shape.centre[1], middle()[1], share)]);

    /** A still's EGS mark on the screen as the still stands: its middle, its height and the angle of its line. */
    const markOf = (still) => ({ at: onScreen(still, still.mark.at), height: still.mark.height * view(still).scale, angle: still.mark.angle });

    /** The point of a still on the screen that a cut rushes into or comes out of. */
    const aimOf = (still) => onScreen(still, still.aim ?? still.mark?.at ?? still.focus);

    /** The camera that turns the screen by `angle` and enlarges it by `scale` round `from`, and carries that point to `to`. */
    const swung = (scale, angle, from, to) => then(then(turned(angle, from), zoomAbout(scale, from)), shifted([to[0] - from[0], to[1] - from[1]]));

    /**
     * An upright camera of a still (no turn, enlarging by at least 1) moved no further than its photo still covers the
     * screen. On a tall screen the photo is a band over its blurred copy and moves freely.
     */
    const covering = (still, camera) => {
        const sight = view(still);

        if (! sight.whole) {
            return camera;
        }

        const [scale, , , , x, y] = camera;
        const [width, height] = [PLATE.width * sight.scale, PLATE.height * sight.scale];

        return [
            scale,
            0,
            0,
            scale,
            clampBetween(x, size.width - scale * (sight.x + width), -scale * sight.x),
            clampBetween(y, size.height - scale * (sight.y + height), -scale * sight.y),
        ];
    };

    /** The context the layers are drawn on: the canvas, or for a feathered layer the canvas it is drawn on first. */
    let ink = main;
    let feathering = null;

    /** The blurred, darkened copy of a still's photo over the whole screen (in the units the context is set to). */
    const drawFill = (still) => {
        const fill = fills[still.photo].image;
        const cover = Math.max(size.width / fill.width, size.height / fill.height);
        ink.drawImage(fill, (size.width - fill.width * cover) / 2, (size.height - fill.height * cover) / 2, fill.width * cover, fill.height * cover);
        ink.fillStyle = 'rgba(4, 10, 22, 0.35)';
        ink.fillRect(0, 0, size.width, size.height);
    };

    /**
     * A still's photo as the camera sees it: `camera` moves the screen it stands on; `soft` lays its soft copy over it (0
     * to 1). On a tall screen it is a band over the blurred copy, fading into it.
     */
    const drawPhoto = (still, camera, soft) => {
        const sight = view(still);
        const ratio = [size.ratio, 0, 0, size.ratio, 0, 0];
        const alpha = ink.globalAlpha;

        ink.setTransform(...then(camera, ratio));

        if (! sight.whole) {
            drawFill(still);
        }

        ink.setTransform(...then(then([sight.scale, 0, 0, sight.scale, sight.x, sight.y], camera), ratio));
        ink.drawImage(photos[still.photo], 0, 0, PLATE.width, PLATE.height);

        if (soft > 0.01) {
            ink.globalAlpha = alpha * Math.min(soft, 1);
            ink.drawImage(softs[still.photo], 0, 0, PLATE.width, PLATE.height);
            ink.globalAlpha = alpha;
        }

        if (! sight.whole) {
            const { top, bottom } = fills[still.photo].edges;
            const fade = (y, colour, toward) => {
                const gradient = ink.createLinearGradient(0, y, 0, y + toward);
                gradient.addColorStop(0, `rgba(${colour.join(',')}, 1)`);
                gradient.addColorStop(1, `rgba(${colour.join(',')}, 0)`);
                ink.fillStyle = gradient;
                ink.fillRect(0, Math.min(y, y + toward), PLATE.width, Math.abs(toward));
            };
            fade(0, top, 90);
            fade(PLATE.height, bottom, -90);
        }
    };

    /**
     * A layer of a frame: a still moved by `camera`, at `alpha`, softened by `soft`, only inside `clip` (screen points)
     * if given, over the blurred copy of it if it may not cover the screen (`surround`). A rush (`streak`, 0 to 1 at its
     * fastest) draws two more copies, enlarged round `centre`, so the picture streaks away from it; a fast move (`smear`,
     * screen pixels back along it) draws two more copies behind it. `feather` fades the layer out down the screen between
     * two heights.
     */
    const drawLayer = ({ still, camera = IDENTITY, alpha = 1, soft = 0, clip = null, surround = false, streak = 0, centre = null, smear = null, feather = null }) => {
        if (alpha <= 0.004) {
            return;
        }

        if (feather) {
            feathering ??= createCanvas(canvas.width, canvas.height);

            if (feathering.canvas.width !== canvas.width || feathering.canvas.height !== canvas.height) {
                feathering.canvas.width = canvas.width;
                feathering.canvas.height = canvas.height;
            }

            feathering.context.setTransform(1, 0, 0, 1, 0, 0);
            feathering.context.clearRect(0, 0, canvas.width, canvas.height);
            feathering.context.imageSmoothingQuality = 'high';
            ink = feathering.context;
        }

        const strength = feather ? 1 : alpha;
        ink.save();
        ink.globalAlpha = strength;

        if (clip) {
            ink.setTransform(size.ratio, 0, 0, size.ratio, 0, 0);
            ink.beginPath();
            clip.forEach(([x, y], index) => (index ? ink.lineTo(x, y) : ink.moveTo(x, y)));
            ink.closePath();
            ink.clip();
        }

        if (surround) {
            ink.setTransform(size.ratio, 0, 0, size.ratio, 0, 0);
            drawFill(still);
        }

        drawPhoto(still, camera, soft);

        if (streak > 0.03 && centre && ! lowQuality) {
            for (const [grow, share] of [[1 + 0.04 * streak, 0.45], [1 + 0.085 * streak, 0.3]]) {
                ink.globalAlpha = strength * share;
                drawPhoto(still, then(camera, zoomAbout(grow, applied(camera, centre))), Math.max(soft, 0.5));
            }
        }

        if (smear && Math.hypot(...smear) > 2 && ! lowQuality) {
            for (const [back, share] of [[0.5, 0.4], [1, 0.25]]) {
                ink.globalAlpha = strength * share;
                drawPhoto(still, then(camera, shifted([smear[0] * back, smear[1] * back])), Math.max(soft, 0.5));
            }
        }

        ink.restore();

        if (feather) {
            ink = main;
            const fading = feathering.context;
            fading.save();
            fading.setTransform(size.ratio, 0, 0, size.ratio, 0, 0);
            fading.globalCompositeOperation = 'destination-in';
            const gradient = fading.createLinearGradient(0, feather[0], 0, feather[1]);
            gradient.addColorStop(0, 'rgba(0, 0, 0, 1)');
            gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');
            fading.fillStyle = gradient;
            fading.fillRect(0, 0, size.width, size.height);
            fading.restore();

            main.save();
            main.setTransform(1, 0, 0, 1, 0, 0);
            main.globalAlpha = alpha;
            main.drawImage(feathering.canvas, 0, 0);
            main.restore();
        }
    };

    // --- The cuts: each gives the layers of a frame at a moment of it (0 to 1) and the light over them.

    /**
     * Into the EGS mark of one box and out of the mark of the next: the camera rushes into the mark, turning until its line
     * lies as the next one's does, until it is DIVE screens tall on the subject's side of the screen (clear of the panel
     * of texts); there the next still takes over with its mark the same size in the same place, and the camera comes back
     * out of it.
     */
    const dive = (before, after, moment) => {
        const into = markOf(before);
        const outOf = markOf(after);
        const tall = DIVE * size.height;
        const [meetX, meetY] = anchor();
        const layers = [];

        if (moment < 0.53) {
            const rush = rushIn(moment / 0.5, 2.2);
            layers.push({
                still: before,
                camera: swung((tall / into.height) ** rush, (outOf.angle - into.angle) * rush, into.at, [lerp(into.at[0], meetX, rush), lerp(into.at[1], meetY, rush)]),
                soft: smooth(span(moment, 0.2, 0.47)),
                streak: span(moment, 0.15, 0.47),
                centre: into.at,
                surround: true,
            });
        }

        if (moment > 0.47) {
            const back = rushIn(1 - span(moment, 0.5, 1), 2.2);
            layers.push({
                still: after,
                camera: covering(after, carried((tall / outOf.height) ** back, outOf.at, [lerp(outOf.at[0], meetX, back), lerp(outOf.at[1], meetY, back)])),
                alpha: smooth(span(moment, 0.47, 0.53)),
                soft: 1 - smooth(span(moment, 0.53, 0.8)),
                streak: 1 - span(moment, 0.5, 0.72),
                centre: outOf.at,
                surround: true,
            });
        }

        // The sharp mark over the soft photo, where the dive is deepest: on the first box, then on the next.
        const [still, mark, camera] = moment < 0.5 ? [before, into, layers[0].camera] : [after, outOf, layers[layers.length - 1].camera];
        const scale = Math.hypot(camera[0], camera[1]);
        const emblemAt = {
            at: applied(camera, mark.at),
            height: mark.height * scale,
            angle: Math.atan2(camera[1], camera[0]) + mark.angle,
            alpha: 0.88 * smooth(span(moment, 0.22, 0.4)) * (1 - smooth(span(moment, 0.6, 0.78))),
        };

        return { layers, emblem: still ? emblemAt : null, tunnel: 0.35 * bump(span(moment, 0.1, 0.9)), centre: moment < 0.5 ? into.at : middle() };
    };

    const CUT_FRAMES = {
        /** From above the port into the blue box on the ship, and out of the box on the crane's ropes. */
        descend: dive,

        /**
         * At the window of a cab: the camera flies at it, enlarging it until it covers the screen at the glass; behind
         * the glass the next still fades in under the glare, held where the head will turn from, and once through the
         * glass the head turns into place.
         */
        enter(before, after, moment) {
            const pane = shapeOf(before, before.window);
            const full = coverOf(pane);
            const xs = pane.points.map(([x]) => x);
            const ys = pane.points.map(([, y]) => y);
            // How much larger than the upright rectangle inside the glass the view behind it is, to fill all of the glass.
            const spill = Math.max(
                (Math.max(...xs) - Math.min(...xs)) / (pane.inner.right - pane.inner.left),
                (Math.max(...ys) - Math.min(...ys)) / (pane.inner.bottom - pane.inner.top),
            );
            const flight = rushIn(Math.min(moment / ENTER.glass, 1), 2.2);
            const camera = flyAt(pane, full ** flight, flight);
            const through = flyAt(pane, full, 1);
            const look = turnOf(after, moment);
            const glass = pane.points.map((point) => applied(camera, point));
            const layers = [];

            if (moment < ENTER.glass) {
                layers.push({ still: before, camera, soft: 0.7 * smooth(span(moment, 0.3, ENTER.glass)), streak: span(moment, 0.22, ENTER.glass), centre: pane.centre });
                layers.push({
                    still: after,
                    camera: then(then(then(look, zoomAbout(spill ** (1 - flight), middle())), inverse(through)), camera),
                    clip: glass,
                    alpha: smooth(span(moment, ...ENTER.seen)),
                    soft: 0.3 * smooth(span(moment, 0.3, ENTER.glass)),
                    surround: true,
                });
            } else {
                const [x, y] = after.turn ?? [0, 0];
                const speed = 0.09 * (1 - span(moment, ENTER.glass, ENTER.turned)) ** 2;
                layers.push({
                    still: after,
                    camera: look,
                    soft: 0.6 * (1 - smooth(span(moment, ENTER.glass, ENTER.turned - 0.1))),
                    smear: [x * size.width * speed, y * size.height * speed],
                    surround: true,
                });
            }

            return {
                layers,
                glass: moment < ENTER.glass ? { points: glass, amount: 0.1 + 0.26 * bump(span(moment, 0, 0.4)) } : null,
                flash: 0.3 * bump(span(moment, ENTER.glass - 0.08, ENTER.glass + 0.1)),
                tunnel: 0.6 * smooth(span(moment, 0.12, ENTER.glass)) * (1 - smooth(span(moment, ENTER.glass, 0.85))),
                centre: moment < ENTER.glass ? applied(camera, pane.centre) : middle(),
            };
        },

        /** Into the EGS mark of the box on the crane, and out of the mark of the box on the train. */
        plunge: dive,

        /**
         * The box of one still and the box of the next meet: the camera leans into the first and carries it toward where
         * the next one stands, the still changes in an instant with the mark at the same place and size, and the move goes
         * on the same way as the new still settles into its own framing.
         */
        match(before, after, moment) {
            const was = markOf(before);
            const is = markOf(after);
            const meet = [(was.at[0] + is.at[0]) / 2, (was.at[1] + is.at[1]) / 2];
            const way = [meet[0] - was.at[0], meet[1] - was.at[1]];
            const layers = [];

            if (moment < 0.5) {
                const lean = rushIn(moment / 0.5, 2);
                const trail = 0.14 * lean;
                layers.push({
                    still: before,
                    camera: covering(before, carried(1 + (LEAN - 1) * lean, was.at, [was.at[0] + way[0] * lean, was.at[1] + way[1] * lean])),
                    soft: 0.7 * smooth(span(moment, 0.3, 0.5)),
                    smear: [-way[0] * trail, -way[1] * trail],
                });
            } else {
                const landing = settle(span(moment, 0.5, 1), 3);
                const trail = 0.14 * (1 - landing);
                const scale = Math.max(1, (was.height * LEAN) / is.height);
                layers.push({
                    still: after,
                    camera: covering(after, carried(lerp(scale, 1, landing), is.at, [meet[0] + way[0] * landing, meet[1] + way[1] * landing])),
                    soft: 0.7 * (1 - smooth(span(moment, 0.5, 0.72))),
                    smear: [-way[0] * trail, -way[1] * trail],
                });
            }

            return { layers, flash: 0.12 * bump(span(moment, 0.42, 0.58)), centre: was.at };
        },

        /** Into the lights ahead (the plane on the horizon) until their light fills the screen, and out of the light at the plane. */
        light(before, after, moment) {
            const from = aimOf(before);
            const to = aimOf(after);
            const layers = [];

            if (moment < 0.56) {
                const rush = rushIn(moment / 0.55, 2.2);
                layers.push({ still: before, camera: zoomAbout(3 ** rush, from), soft: smooth(span(moment, 0.2, 0.5)), streak: span(moment, 0.15, 0.5), centre: from });
            }

            if (moment > 0.44) {
                const landing = settle(span(moment, 0.5, 1), 3);
                layers.push({
                    still: after,
                    camera: zoomAbout(1 + 1.2 * (1 - landing), to),
                    alpha: smooth(span(moment, 0.44, 0.56)),
                    soft: 1 - smooth(span(moment, 0.52, 0.8)),
                });
            }

            return { layers, bloom: 0.75 * smooth(span(moment, 0.36, 0.5)) * (1 - smooth(span(moment, 0.5, 0.62))), centre: moment < 0.5 ? from : to };
        },

        /**
         * The camera tilts up after the plane, into the empty sky over the airport; in the sky the still changes to the
         * sky the plane climbs through, and the camera comes down out of it onto the plane.
         */
        rise(before, after, moment) {
            const [width, height] = [size.width, size.height];
            const up = rushIn(moment / 0.5, 2);
            const down = 1 - settle(span(moment, 0.5, 1), 3);
            const from = [width * 0.25, height * 0.15];
            const trail = height * 0.08 * bump(span(moment, 0.2, 0.8));
            const layers = [];

            if (moment < 0.56) {
                layers.push({
                    still: before,
                    camera: covering(before, carried(1 + 1.1 * up, from, [from[0], from[1] + height * 0.45 * up])),
                    soft: smooth(span(moment, 0.2, 0.48)),
                    smear: [0, -trail],
                });
            }

            if (moment > 0.44) {
                layers.push({
                    still: after,
                    camera: covering(after, carried(1 + 1.1 * down, from, [from[0], from[1] + height * 0.45 * down])),
                    alpha: smooth(span(moment, 0.44, 0.56)),
                    soft: 1 - smooth(span(moment, 0.52, 0.8)),
                    smear: [0, -trail],
                });
            }

            return { layers, tunnel: 0.2 * bump(moment), centre: middle() };
        },

        /** Into the night after the plane as the dark veil over the canvas rises, and out of it at the box in Tashkent. */
        dark(before, after, moment) {
            const layer = moment < 0.5
                ? { still: before, camera: zoomAbout(1 + 0.5 * smooth(span(moment, 0, 0.5)), aimOf(before)) }
                : { still: after, camera: zoomAbout(1 + 0.25 * (1 - settle(span(moment, 0.5, 1), 2)), aimOf(after)) };

            return { layers: [layer], centre: middle() };
        },
    };

    /**
     * The head turning after an enter: the view starts moved by the still's `turn` (in screens), rolled and enlarged a
     * little, and settles into place once the camera is through the glass.
     */
    const turnOf = (still, moment) => {
        const [x, y] = still.turn ?? [0, 0];
        const rest = 1 - settle(span(moment, ENTER.glass, ENTER.turned), 3);
        const [moveX, moveY] = [size.width * x * rest, size.height * y * rest];
        const sight = view(still);
        const [middleX, middleY] = middle();
        let zoom = 1 + ENTER.punch * rest;

        // Enlarged enough that the photo, moved and rolled, still covers the screen (a little more for the roll).
        if (sight.whole && rest > 0) {
            const [left, top] = [sight.x, sight.y];
            const [right, bottom] = [sight.x + PLATE.width * sight.scale, sight.y + PLATE.height * sight.scale];
            zoom = Math.max(
                zoom,
                (1 + 0.06 * rest) * Math.max(
                    middleX / Math.max(middleX - left - moveX, 1),
                    (size.width - middleX) / Math.max(right + moveX - middleX, 1),
                    middleY / Math.max(middleY - top - moveY, 1),
                    (size.height - middleY) / Math.max(bottom + moveY - middleY, 1),
                ),
            );
        }

        return then(
            then(shifted([moveX, moveY]), turned(ENTER.roll * Math.sign(x) * rest, middle())),
            zoomAbout(zoom, middle()),
        );
    };

    /** The light over a frame of a cut: the glare of a window's glass, a tunnel of dark edges, a flash and a bloom of light. */
    const drawLight = ({ glass = null, tunnel = 0, flash = 0, bloom = 0, emblem: mark = null, centre: [x, y] }) => {
        main.save();
        main.setTransform(size.ratio, 0, 0, size.ratio, 0, 0);

        if (mark && mark.alpha > 0.004) {
            const width = (mark.height * emblem.width) / emblem.height;
            main.save();
            main.translate(...mark.at);
            main.rotate(mark.angle);
            main.globalAlpha = mark.alpha;
            main.drawImage(emblem, -width / 2, -mark.height / 2, width, mark.height);
            main.restore();
        }

        if (glass && glass.amount > 0.004) {
            const [first, second, third] = glass.points;
            main.beginPath();
            glass.points.forEach(([px, py], index) => (index ? main.lineTo(px, py) : main.moveTo(px, py)));
            main.closePath();
            const gradient = main.createLinearGradient(first[0], first[1], (second[0] + third[0]) / 2, (second[1] + third[1]) / 2);
            gradient.addColorStop(0, `rgba(235, 242, 255, ${glass.amount})`);
            gradient.addColorStop(0.45, 'rgba(235, 242, 255, 0)');
            gradient.addColorStop(0.62, `rgba(235, 242, 255, ${glass.amount * 0.6})`);
            gradient.addColorStop(1, 'rgba(235, 242, 255, 0)');
            main.fillStyle = gradient;
            main.fill();
        }

        if (tunnel > 0.004) {
            const radius = Math.hypot(Math.max(x, size.width - x), Math.max(y, size.height - y));
            const gradient = main.createRadialGradient(x, y, radius * 0.2, x, y, radius);
            gradient.addColorStop(0, 'rgba(2, 6, 14, 0)');
            gradient.addColorStop(0.55, `rgba(2, 6, 14, ${tunnel * 0.5})`);
            gradient.addColorStop(1, `rgba(2, 6, 14, ${tunnel})`);
            main.fillStyle = gradient;
            main.fillRect(0, 0, size.width, size.height);
        }

        main.globalCompositeOperation = 'screen';

        if (bloom > 0.004) {
            const radius = Math.hypot(size.width, size.height);
            const gradient = main.createRadialGradient(x, y, 0, x, y, radius * (0.2 + 0.5 * bloom));
            gradient.addColorStop(0, `rgba(255, 238, 205, ${bloom})`);
            gradient.addColorStop(0.3, `rgba(255, 222, 180, ${0.55 * bloom})`);
            gradient.addColorStop(1, `rgba(255, 210, 160, ${0.06 * bloom})`);
            main.fillStyle = gradient;
            main.fillRect(0, 0, size.width, size.height);
        }

        if (flash > 0.004) {
            main.fillStyle = `rgba(255, 246, 232, ${flash})`;
            main.fillRect(0, 0, size.width, size.height);
        }

        main.restore();
    };

    /** The frame at `progress`. */
    const render = (progress) => {
        main.setTransform(1, 0, 0, 1, 0, 0);
        main.fillStyle = '#050c1d';
        main.fillRect(0, 0, canvas.width, canvas.height);

        const index = Math.max(0, timeline.findLastIndex((still) => progress >= still.enter[0]));
        const still = timeline[index];
        const share = index > 0 ? span(progress, ...moving(still)) : 1;

        if (share >= 1) {
            drawLayer({ still });
        } else {
            const frame = CUT_FRAMES[still.into](timeline[index - 1], still, share);
            frame.layers.forEach(drawLayer);
            drawLight(frame);
        }

        // The grain of film (the darker edges are the page's).
        if (! lowQuality) {
            main.save();
            main.setTransform(1, 0, 0, 1, 0, 0);
            main.globalCompositeOperation = 'overlay';
            main.globalAlpha = 0.12;
            main.fillStyle = main.createPattern(noise, 'repeat');
            main.translate(-Math.random() * noise.width, -Math.random() * noise.height);
            main.fillRect(0, 0, canvas.width + noise.width, canvas.height + noise.height);
            main.restore();
        }
    };

    return {
        resize(width, height, pixelRatio) {
            size.width = Math.max(width, 1);
            size.height = Math.max(height, 1);
            size.ratio = pixelRatio;
            canvas.width = Math.round(size.width * pixelRatio);
            canvas.height = Math.round(size.height * pixelRatio);
            main.imageSmoothingQuality = 'high';
        },

        async prepare() {
            await document.fonts?.ready;
        },

        /**
         * How long a frame takes on this device, in milliseconds: the height of the flight into the crane's cab (the most
         * layers of a frame), drawn on a few animation frames and timed between them. The canvas is never read back,
         * which would take it off the GPU.
         */
        async benchmark() {
            const frame = () => new Promise((resolve) => requestAnimationFrame(resolve));
            await frame();
            const started = await frame();

            for (let index = 0; index < 4; index++) {
                render(cutAt(2, 0.5));
                await frame();
            }

            return (performance.now() - started) / 4;
        },

        /** For a slow device: no grain and no streaks. */
        async setLowQuality(low) {
            lowQuality = low;
        },

        /** The story shares the scroll out evenly: its stills and cuts already have their shares. */
        progressAt(scroll) {
            return clamp01(scroll);
        },

        scrollAt(progress) {
            return clamp01(progress);
        },

        /** Draws the story at `progress`. */
        render(progress) {
            render(clamp01(progress));
        },

        dispose() {
            canvas.width = 1;
            canvas.height = 1;
        },
    };
}

function clampBetween(value, low, high) {
    return low > high ? (low + high) / 2 : Math.min(Math.max(value, low), high);
}
