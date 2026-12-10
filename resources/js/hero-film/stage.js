import { createCanvas, edgeColours, grade, grain, loadImage, paintWordmark, reflection, splitWater, wordmarkImage } from './grade.js';

/**
 * The film hero of the home page: the story of the 3D hero (one EGS box by sea, port, road and air to Tashkent) told with
 * photos. Each scene is a generated photo, and the ship, the crane, the truck, the box, the loader and the plane are
 * cut-outs laid over it, graded to its light, with their shadows and reflections on wet ground. The camera pans, pushes
 * and cuts over the photos, a big word names each step behind the cut-outs, and the scenes change with whip pans, a
 * dissolve, a time-lapse on the road and a dark cut while the plane flies. It is a pure function of the scroll progress
 * (0 to 1), drawn on a 2D canvas.
 *
 * 1. Sea: at sunset a loaded container ship sails on; the view comes down from the sky to it and slowly closes in on the
 *    stack with the blue EGS box on its top. The camera sails alongside, so the ship stays in the picture and only the
 *    waves go by.
 * 2. Port: the ship at the quay under a gantry crane. The crane's trolley runs out over the ship, its spreader takes the
 *    box off the top of the stack, carries it over the quay and lowers it towards a truck; a dissolve to the truck close
 *    up, where the box comes down onto it; the spreader lets go, the truck drives off.
 * 3. Road: the truck on the highway at dusk, seen wide, at its wheels, along the box and pulling ahead; the road is cut
 *    short by a time-lapse (light trails and a counter of the kilometres) that ends at night at the airport.
 * 4. Air: the truck backs up to a cargo loader at the freighter's nose; the nose swings up, the whole box slides off the
 *    truck onto the loader's platform, the platform lifts it to the sill and it goes in along the plane; the nose closes,
 *    the plane takes off into the night and the screen goes dark.
 * 5. Tashkent: sunrise over the mountains, the plane at its stand. The nose opens, the box comes out onto the loader, the
 *    platform comes down, an EGS truck backs up to it, the box goes over onto the truck, and the truck drives off.
 */

/** The size of every photo, in the units the scenes are laid out in. */
const PLATE = { width: 1536, height: 864 };

/** The beats of the story with their share of the scroll (in screens of it, shared out in proportion). */
const BEATS = [
    ['sea', 1.5],
    ['toBerth', 0.3],
    ['reach', 0.4],
    ['hoist', 0.4],
    ['travel', 0.45],
    ['drop', 0.35],
    ['lower', 0.4],
    ['settle', 0.25],
    ['pull', 0.35],
    ['toRoad', 0.25],
    ['drive', 1.2],
    ['warp', 0.6],
    ['arrive', 0.5],
    ['open', 0.2],
    ['slide', 0.4],
    ['lift', 0.4],
    ['load', 0.35],
    ['leave', 0.35],
    ['takeoff', 0.8],
    ['dark', 0.3],
    ['tashkent', 0.45],
    ['lowerAir', 0.4],
    ['deliver', 0.4],
    ['away', 0.45],
];

const clamp01 = (value) => Math.min(Math.max(value, 0), 1);
const span = (value, [from, to]) => clamp01((value - from) / (to - from));
const smooth = (t) => t * t * (3 - 2 * t);
const inOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
const outCubic = (t) => 1 - (1 - t) ** 3;
const inQuad = (t) => t * t;
const mix = (a, b, t) => a + (b - a) * t;
const middle = ([from, to]) => (from + to) / 2;
/** A rise and fall over a phase. */
const bump = (t) => Math.sin(Math.PI * clamp01(t));

/**
 * A value that moves from stop to stop (`[progress, value]`, in order), easing in and out of each, and holds before the
 * first and after the last.
 */
function glide(progress, stops) {
    if (progress <= stops[0][0]) {
        return stops[0][1];
    }

    for (let index = 1; index < stops.length; index++) {
        const [to, value] = stops[index];

        if (progress <= to) {
            const [from, start] = stops[index - 1];

            return mix(start, value, inOut((progress - from) / Math.max(to - from, 1e-9)));
        }
    }

    return stops[stops.length - 1][1];
}

export const phases = (() => {
    const total = BEATS.reduce((sum, [, length]) => sum + length, 0);
    const list = {};
    let at = 0;

    for (const [name, length] of BEATS) {
        list[name] = [at / total, (at + length) / total];
        at += length;
    }

    // The steps of the story, as the panels beside it and the rail tell them: they change in the middle of the cuts.
    list.steps = [
        [0.012, middle(list.toBerth)],
        [middle(list.toBerth), middle(list.toRoad)],
        [middle(list.toRoad), middle(list.warp)],
        [middle(list.warp), middle(list.dark)],
        [middle(list.dark), 0.985],
    ];

    // The dissolve from the crane's wide shot to the truck close up, in the second half of the drop.
    list.dissolve = [mix(list.drop[0], list.drop[1], 0.5), list.drop[1]];

    return list;
})();

/** How far the truck drives in the time-lapse, as the counter shows it (kilometres). */
const DISTANCE = 1000;

/**
 * What the HTML around the canvas shows at a progress: the panel of each step (with the active step of the rail and how
 * far the story has come), the dark veil while the plane flies, and the time-lapse on the road with its counter.
 */
export function overlays(progress) {
    const fade = ([from, to]) => smooth(span(progress, [from, from + 0.02])) * (1 - smooth(span(progress, [to - 0.02, to])));
    const [first] = phases.steps[0];
    const [, last] = phases.steps[phases.steps.length - 1];
    const warp = span(progress, phases.warp);

    return {
        steps: phases.steps.map(fade),
        step: phases.steps.findLastIndex(([from]) => progress >= from - 0.01),
        fills: phases.steps.map((range) => span(progress, range)),
        journey: span(progress, [first, last]),
        blackout: bump(span(progress, phases.dark)) ** 0.6,
        warp: bump(warp) ** 0.8,
        distance: DISTANCE * smooth(span(warp, [0.12, 0.88])),
    };
}

/** The progress at which a step of the story is best seen (where the rail jumps to). */
export function stepProgress(index) {
    const [from, to] = phases.steps[index];

    return from + (to - from) * 0.55;
}

// --- The cut-outs, measured in their own pixels.

/** The truck: where it stands on the ground, the top of its bed and where the box sits on it, its wheels and lamps. */
const TRUCK = {
    width: 1695,
    height: 477,
    ground: 466,
    deck: 304,
    bed: [22, 1242],
    wheels: [[144, 399], [293, 398], [443, 398], [1112, 401], [1517, 409]],
    tyre: 62,
    rim: 40,
    head: [1667, 362],
    tail: [17, 357],
};
/** The box: its side wall. */
const BOX = { side: { x: 4, y: 4, width: 1838, height: 462 } };
/** The spreader: the height of its underside on the box, and the span of the box under it. */
const SPREADER = { contact: 556, span: [30, 1638] };
/** The freighter standing on its gear (see GEAR): the bottoms of its main and nose gear, its lamps. */
const PLANE = {
    width: 1747,
    main: [925, 449],
    nose: [1555, 421],
    /**
     * The nose door, as on a 747-8F: cut just ahead of the cockpit windows and hinged along the top of the cut (its top
     * left corner), it swings up to stand in front of the cockpit, leaning forward. The main deck's sill in the opening,
     * and the belly at the cut.
     */
    visor: { x: 1648, y: 219, width: 99, height: 121, sill: 328, belly: 336 },
    landing: [[1555, 380], [985, 312]],
    beacon: [905, 208],
    strobes: [[10, 214], [440, 188]],
};
/**
 * The plane's photo was taken in the air: its gear hangs out, the bogies of the main gear tilted and their wheels at all
 * heights, the nose strut at full stretch. On the ground the bogies stand level and the struts are pushed in. Where the
 * main gear hangs under the belly (cleared, from the belly down), a clean wheel of it that stands in for them all (its
 * middle and radius), the two bogies on the near side (the body gear behind the wing gear: the middles of their front
 * and back wheels), and the nose wheel with the bottom of its strut, pushed up into the strut.
 */
const GEAR = {
    hanging: { x: 812, y: 389, width: 172, height: 71 },
    belly: 384,
    wheel: [914, 406, 13.6],
    bogies: [[843, 877], [911, 945]],
    nose: { x: 1530, y: 384, width: 60, height: 46, up: 6 },
};
/** The ship: its waterline, and the top of its stack where the EGS box rides (the box's left end and bottom). */
const SHIP = { width: 1839, waterline: 367, stack: { x: 539, bottom: 112 } };
/** The gantry crane: where its legs stand and the underside of its boom, from the tip of the boom at its left. */
const CRANE = { width: 1469, ground: 938, boom: 365 };
/** The ropes at the top of the spreader's picture, where they run up to the trolley. */
const ROPES = [75, 133, 1536, 1594];
/**
 * The cargo loader (cab on the left): the top of its platform's deck, and its parts: the platform with its rails, the
 * scissor under it (stretched or squashed as the platform rises and falls) and the chassis. The right end of its platform
 * (the truck backs up to it; the left end goes against the plane's nose). Its amber beacons.
 */
const LOADER = {
    width: 1414,
    ground: 734,
    deck: 154,
    platform: { x: 250, y: 0, width: 1164, height: 249 },
    scissor: { x: 490, y: 237, width: 720, height: 356 },
    end: 1408,
    beacons: [[290, 27], [1375, 17], [97, 347]],
};
/** How far the loader's platform comes down from its height in the picture, in its pixels (onto the chassis). */
const LOADER_LOW = -330;

/** Room above the truck in its picture with the box on it (the box stands a little higher than the cab). */
const RIG_TOP = 12;
/** The scale of the box on the truck, against the truck's picture. */
const BOX_ON_TRUCK = (TRUCK.bed[1] - TRUCK.bed[0]) / BOX.side.width;
/** The scale of the spreader against the box's picture. */
const SPREADER_ON_BOX = BOX.side.width / (SPREADER.span[1] - SPREADER.span[0]);
/** The tilt that puts both of the plane's gear on the ground (its picture is a little nose-up). */
const GROUND_PITCH = Math.atan2(PLANE.main[1] - PLANE.nose[1], PLANE.nose[0] - PLANE.main[0]);

/** How long each subject is in its scene, in photo units. */
const LENGTHS = {
    ship: 1150,
    portTruck: 760,
    roadTruck: 820,
    airportTruck: 230,
    airportPlane: 960,
    tashkentTruck: 182,
    tashkentPlane: 760,
};

/**
 * The quay (its photo is mirrored: the quay on the left, the water on the right): the crane on it, facing the water (its
 * left end, its legs' ground and its scale), the ship moored beside it, bow out (its stern, waterline and scale), the
 * truck waiting under the crane, the EGS box on the top of the ship's stack (its left end and bottom), the height it is
 * carried at (its bottom), and where the trolley waits.
 */
const BERTH = {
    crane: { x: 90, ground: 650, scale: 0.9 },
    ship: { stern: 730, waterline: 640, scale: 0.9 },
    truck: { x: 400, ground: 662, length: 139 },
    stack: { x: 1215, bottom: 410.5 },
    carried: 300,
    park: 760,
};

/**
 * The apron at night and at sunrise: the plane (its main gear), the cargo loader at its nose (its length), and the truck
 * that backs up to the loader (its wheels' ground and its length; it faces right, the rear end of its box to the loader).
 */
const AIRPORT = {
    plane: { x: 560, ground: 692, length: LENGTHS.airportPlane },
    loader: { length: 200 },
    truck: { ground: 682, length: LENGTHS.airportTruck },
};
const TASHKENT = {
    plane: { x: 640, ground: 669, length: LENGTHS.tashkentPlane },
    loader: { length: 158 },
    truck: { ground: 662, length: LENGTHS.tashkentTruck },
};
const AIRPORT_AT = rigged(AIRPORT);
const TASHKENT_AT = rigged(TASHKENT);

/** The light of each scene, for grading the cut-outs into its photo. */
const LOOKS = {
    sea: { exposure: 0.8, contrast: 1.12, saturation: 0.95, tint: [1.12, 0.96, 0.84], lift: [0, 0.025, 0.06] },
    port: { exposure: 0.55, contrast: 1.14, saturation: 0.8, tint: [1.04, 0.96, 0.96], lift: [0.005, 0.025, 0.07] },
    berth: { exposure: 0.62, contrast: 1.14, saturation: 0.82, tint: [1.08, 0.95, 0.9], lift: [0.005, 0.02, 0.06] },
    road: { exposure: 0.5, contrast: 1.12, saturation: 0.78, tint: [0.92, 0.95, 1.1], lift: [0, 0.02, 0.06] },
    airport: { exposure: 0.55, contrast: 1.16, saturation: 0.82, tint: [1.06, 0.98, 0.92], lift: [0, 0.02, 0.06] },
    /** The white plane under the floodlights at night: darker and colder than the truck in front of it. */
    airportPlane: { exposure: 0.44, contrast: 1.22, saturation: 0.75, tint: [0.97, 0.98, 1.08], lift: [0, 0.015, 0.06] },
    tashkent: { exposure: 0.95, contrast: 1.06, saturation: 1, tint: [1.12, 0.98, 0.86], lift: [0.03, 0.02, 0.04] },
};

/** The photos of the scenes, the cut-outs and the strips of the road, by name (files in `base`). */
const FILES = {
    sea: 'sea.webp',
    berth: 'berth.webp',
    port: 'port.webp',
    road: 'road.webp',
    airport: 'airport.webp',
    tashkent: 'tashkent.webp',
    seaFill: 'sea-fill.webp',
    berthFill: 'berth-fill.webp',
    portFill: 'port-fill.webp',
    roadFill: 'road-fill.webp',
    airportFill: 'airport-fill.webp',
    tashkentFill: 'tashkent-fill.webp',
    truck: 'truck.webp',
    box: 'container.webp',
    plane: 'plane.webp',
    ship: 'ship.webp',
    spreader: 'spreader.webp',
    ropes: 'spreader-ropes.webp',
    crane: 'crane.webp',
    loader: 'loader.webp',
    strip: 'road-strip.webp',
    stripBlur: 'road-strip-blur.webp',
};

/**
 * The sea on its photo: the horizon, the ship's waterline and where its stern is. The camera sails alongside the ship, so
 * the ship stays, and so do the sky, the sun and the sun's glitter on the water (the light of the water, its photo
 * blurred), while the waves (the photo's fine detail) go by: at the ship's waterline as fast as the ship sails, and in
 * proportion to the distance under the horizon above and below it. The water in bands from the horizon down, each going
 * by at the speed of its middle, and how far the ship sails through the scene (photo units at its waterline).
 */
const SEA = {
    horizon: 436,
    waterline: 612,
    stern: 200,
    bands: [436, 446, 458, 473, 492, 516, 546, 584, 632, 692, 767, PLATE.height],
    travel: 1400,
};

/** Where the road's strip starts on the photo of the road, and its length (two photos wide, the second mirrored). */
const STRIP = { top: 430, length: PLATE.width * 2 };
/**
 * The far side of the road on its photo, in layers that slide by slower than the road (shares of its speed): the sky with
 * the mountains, the steppe, and the top of the guardrail where the road's strip takes over. The power line across the
 * steppe (a pylon every so far, its foot and height), and the posts on the near edge of the road, faster than the road.
 */
const ROAD = {
    far: [0, 405],
    steppe: [380, 490],
    rail: 478,
    speeds: { far: 0.04, steppe: 0.35, pylons: 0.45, posts: 1.3 },
    pylons: { every: 640, ground: 472, height: 175 },
    posts: { every: 820, ground: 800, height: 100, width: 10 },
};

/**
 * A value at a progress on a smooth curve through keys (`{ at, ... }`, read with `pick`) that never overshoots them (a
 * monotone cubic), so the camera flows through a key and stops only where it turns back.
 */
function flow(keys, at, pick) {
    const last = keys.length - 1;

    if (at <= keys[0].at) {
        return pick(keys[0]);
    }

    if (at >= keys[last].at) {
        return pick(keys[last]);
    }

    let index = 0;

    while (keys[index + 1].at < at) {
        index++;
    }

    const slope = (i) => (pick(keys[i + 1]) - pick(keys[i])) / (keys[i + 1].at - keys[i].at);
    const tangent = (i) => {
        if (i === 0 || i === last) {
            return 0;
        }

        const before = slope(i - 1);
        const after = slope(i);

        if (before * after <= 0) {
            return 0;
        }

        const h0 = keys[i].at - keys[i - 1].at;
        const h1 = keys[i + 1].at - keys[i].at;
        const w0 = 2 * h1 + h0;
        const w1 = h1 + 2 * h0;

        return (w0 + w1) / (w0 / before + w1 / after);
    };

    const a = keys[index];
    const b = keys[index + 1];
    const h = b.at - a.at;
    const t = (at - a.at) / h;
    const t2 = t * t;
    const t3 = t2 * t;

    return (2 * t3 - 3 * t2 + 1) * pick(a) + (t3 - 2 * t2 + t) * h * tangent(index)
        + (-2 * t3 + 3 * t2) * pick(b) + (t3 - t2) * h * tangent(index + 1);
}

/** Camera keys at shares of phases: `[phase, share, x, y, zoom]` → `{ at, x, y, zoom }`. */
const keys = (list) => list.map(([phase, share, x, y, zoom]) => ({ at: mix(phases[phase][0], phases[phase][1], share), x, y, zoom }));

/**
 * The camera of each scene: the point of the photo seen at the middle of the subject's side of the screen, and how far it
 * is enlarged beyond covering the screen.
 */
const CAMERAS = {
    // From the sky down to the ship, then slowly closer to its stack and the EGS box, without a cut.
    sea: keys([['sea', 0, 900, 300, 1.55], ['sea', 0.3, 800, 520, 1.15], ['sea', 1, 600, 470, 1.7], ['toBerth', 1, 610, 465, 1.75]]),
    berth: keys([
        ['toBerth', 0, 900, 400, 1], ['reach', 0.5, 1150, 320, 1.6], ['reach', 1, 1230, 290, 2.2], ['hoist', 1, 1230, 250, 2.2],
        ['travel', 0.5, 850, 240, 1.7], ['travel', 1, 480, 280, 2], ['drop', 0.6, 470, 520, 2.4], ['drop', 1, 470, 580, 2.6],
    ]),
    port: keys([['drop', 0.5, 930, 360, 1.28], ['lower', 0.9, 940, 560, 1.14], ['settle', 1, 930, 580, 1.12], ['pull', 1, 1100, 590, 1.16], ['toRoad', 1, 1150, 590, 1.16]]),
    // Wide, cut to the wheels and the cab, cut along the box, cut wide as the truck pulls ahead.
    road: keys([
        ['toRoad', 0, 800, 560, 1.12], ['drive', 0.22, 830, 575, 1.2],
        ['drive', 0.222, 1060, 645, 2.5], ['drive', 0.44, 1020, 640, 2.6],
        ['drive', 0.442, 730, 590, 2.1], ['drive', 0.66, 790, 585, 2],
        ['drive', 0.662, 700, 540, 1.15], ['drive', 1, 860, 580, 1.22], ['warp', 0.5, 860, 600, 1.26],
    ]),
    // Close to the loader the camera crashes in, and the photo behind goes soft.
    airport: keys([
        ['warp', 0.5, 1180, 600, 1.2], ['arrive', 0.5, 1150, 615, 1.5], ['arrive', 1, 1090, 655, 2.2], ['open', 1, 1040, 640, 2.4],
        ['slide', 0.5, 1080, 655, 2.6], ['slide', 1, 1060, 650, 2.6], ['lift', 1, 1030, 630, 2.4], ['load', 0.5, 1005, 625, 2.8],
        ['load', 1, 995, 625, 2.6], ['leave', 1, 820, 580, 1.2], ['takeoff', 0.5, 880, 480, 1.04], ['takeoff', 1, 1180, 440, 1],
    ]),
    tashkent: keys([
        ['dark', 0.5, 880, 540, 1.3], ['tashkent', 0.3, 925, 600, 2.2], ['tashkent', 1, 965, 615, 2.4], ['lowerAir', 0.6, 1005, 625, 2.2],
        ['lowerAir', 1, 1025, 630, 2.2], ['deliver', 0.5, 1035, 635, 2.6], ['deliver', 1, 1055, 635, 2.4], ['away', 0.5, 1075, 610, 1.5],
        ['away', 1, 900, 520, 1.06],
    ]),
};

/** About how many steps working out the pictures takes after they have loaded (for the share `onProgress` reports). */
const WORK = 26;

/**
 * @param {{ canvas: HTMLCanvasElement, wordmark: SVGSVGElement, base: string, onProgress?: (share: number) => void }} options
 */
export async function createStage({ canvas, wordmark, base, onProgress = () => {} }) {
    const main = canvas.getContext('2d', { alpha: false });
    /** Where the scenes draw: the canvas, or the layer of a scene dissolving in. */
    let context = main;
    const size = { width: 1, height: 1, ratio: 1 };
    let lowQuality = false;

    // How far the loading has come: the photos, then the steps of working them out.
    let done = 0;
    const advance = () => onProgress(Math.min(++done / (Object.keys(FILES).length + WORK), 0.99));

    const images = Object.fromEntries(await Promise.all(Object.entries(FILES).map(async ([name, file]) => {
        const image = await loadImage(`${base}/${file}`);
        advance();

        return [name, image];
    })));
    const logo = await wordmarkImage(wordmark);
    const pause = () => {
        advance();

        return new Promise((resolve) => setTimeout(resolve, 0));
    };

    // --- The cut-outs in the light of each scene, worked out once.
    const boxArt = paintWordmark(images.box, logo, BOX.side);
    const graded = {};
    const rigs = {};

    const buildRig = (truck, box) => {
        const { canvas: rig, context: draw } = createCanvas(TRUCK.width, TRUCK.height + RIG_TOP);
        draw.drawImage(truck, 0, RIG_TOP);

        if (box) {
            draw.drawImage(
                box,
                TRUCK.bed[0] - BOX.side.x * BOX_ON_TRUCK,
                RIG_TOP + TRUCK.deck - (BOX.side.y + BOX.side.height) * BOX_ON_TRUCK,
                box.width * BOX_ON_TRUCK,
                box.height * BOX_ON_TRUCK,
            );
        }

        return rig;
    };

    for (const look of ['berth', 'port', 'road', 'airport', 'tashkent']) {
        const truck = grade(images.truck, LOOKS[look]);
        await pause();
        const box = grade(boxArt, LOOKS[look]);
        await pause();
        graded[`truck-${look}`] = truck;
        graded[`box-${look}`] = box;
        rigs[`${look}-empty`] = buildRig(truck, null);
        rigs[`${look}-loaded`] = buildRig(truck, box);
    }

    graded.ship = grade(images.ship, LOOKS.sea);
    await pause();
    graded['box-sea'] = grade(boxArt, LOOKS.sea);
    await pause();
    graded['ship-berth'] = grade(images.ship, LOOKS.berth);
    await pause();
    graded.crane = grade(images.crane, LOOKS.berth);
    await pause();
    graded.spreader = grade(images.spreader, LOOKS.port);
    await pause();
    const plane = standOnGround(images.plane);
    graded['plane-airport'] = grade(plane, LOOKS.airportPlane);
    await pause();
    graded['plane-tashkent'] = grade(plane, LOOKS.tashkent);
    await pause();

    /** A piece of a picture. */
    const cut = (image, { x, y, width, height }) => {
        const { canvas: piece, context: draw } = createCanvas(width, height);
        draw.drawImage(image, x, y, width, height, 0, 0, width, height);

        return piece;
    };

    /** A picture with some rectangles of it cleared (the parts that are drawn moving). */
    const without = (image, rectangles) => {
        const { canvas: rest, context: draw } = createCanvas(image.width, image.height);
        draw.drawImage(image, 0, 0);

        for (const { x, y, width, height } of rectangles) {
            draw.clearRect(x, y, width, height);
        }

        return rest;
    };

    // The plane's nose door, cut out to swing up, and the plane without it.
    for (const look of ['airport', 'tashkent']) {
        graded[`plane-${look}-body`] = without(graded[`plane-${look}`], [PLANE.visor]);
        graded[`plane-${look}-nose`] = cut(graded[`plane-${look}`], PLANE.visor);
    }

    // The cargo loader, in pieces that move.
    for (const look of ['airport', 'tashkent']) {
        const loader = grade(images.loader, LOOKS[look]);
        await pause();
        graded[`loader-base-${look}`] = without(loader, [
            LOADER.platform,
            { x: 420, y: LOADER.platform.height, width: 830, height: LOADER.scissor.y + LOADER.scissor.height - LOADER.platform.height },
        ]);
        graded[`loader-scissor-${look}`] = cut(loader, LOADER.scissor);
        graded[`loader-platform-${look}`] = cut(loader, LOADER.platform);
        await pause();
    }

    const mirrored = {
        ship: reflection(graded.ship, 0.5),
        'ship-berth': reflection(graded['ship-berth'], 0.5),
        plane: reflection(graded['plane-airport'], 0.6),
        'port-empty': reflection(rigs['port-empty']),
        'port-loaded': reflection(rigs['port-loaded']),
        'airport-empty': reflection(rigs['airport-empty']),
    };

    /** A picture faded in over its top rows, from `from` to `to`. */
    const fadeTop = (image, from, to) => {
        const { canvas: faded, context: draw } = createCanvas(image.width, image.height);
        draw.drawImage(image, 0, 0);
        const fade = draw.createLinearGradient(0, from, 0, to);
        fade.addColorStop(0, 'rgba(0, 0, 0, 0)');
        fade.addColorStop(1, 'rgba(0, 0, 0, 1)');
        draw.globalCompositeOperation = 'destination-in';
        draw.fillStyle = fade;
        draw.fillRect(0, 0, faded.width, faded.height);

        return faded;
    };

    // The road's ground, from the guardrail down: it fades in just above the rail, over the steppe behind it.
    const strips = { sharp: fadeTop(images.strip, ROAD.rail - 14 - STRIP.top, ROAD.rail - STRIP.top), blur: fadeTop(images.stripBlur, ROAD.rail - 14 - STRIP.top, ROAD.rail - STRIP.top) };

    /** A band of a picture as wide as a photo, followed by its mirror image, so that it loops as it slides by. */
    const loop = (photo, [top, bottom], fade = 0) => {
        const k = photo.width / PLATE.width;
        const { canvas: band, context: draw } = createCanvas(PLATE.width * 2, bottom - top);
        draw.drawImage(photo, 0, top * k, photo.width, (bottom - top) * k, 0, 0, PLATE.width, bottom - top);
        draw.translate(PLATE.width * 2, 0);
        draw.scale(-1, 1);
        draw.drawImage(photo, 0, top * k, photo.width, (bottom - top) * k, 0, 0, PLATE.width, bottom - top);

        return fade ? fadeTop(band, 0, fade) : band;
    };
    // Behind the road, the further the slower: the sky with the mountains, and the steppe.
    const backdrop = { far: loop(images.road, ROAD.far), steppe: loop(images.road, ROAD.steppe, 20) };

    // The water of the sea: its light, which stays, and its waves in bands from the horizon down, each overlapping the one
    // above it with a soft edge. The waves of a frame are put together on a layer of their own, laid over the light.
    const water = splitWater(images.sea, SEA.horizon * (images.sea.width / PLATE.width));
    const waterHeight = PLATE.height - SEA.horizon;
    const waveBands = SEA.bands.slice(1).map((bottom, index) => {
        const top = SEA.bands[index];
        const feather = index === 0 ? 0 : (bottom - top) * 0.5;

        return {
            image: loop(water.detail, [top - feather - SEA.horizon, bottom - SEA.horizon], feather),
            top: top - feather,
            speed: ((top + bottom) / 2 - SEA.horizon) / (SEA.waterline - SEA.horizon),
        };
    });
    const waves = createCanvas(PLATE.width, waterHeight);
    await pause();

    const edges = Object.fromEntries(['sea', 'berth', 'port', 'road', 'airport', 'tashkent'].map((name) => [name, edgeColours(images[`${name}Fill`])]));

    /** The photos out of focus, for the close views (a long lens: the cut-outs sharp, the photo behind them soft). */
    const soft = {};

    for (const name of ['berth', 'airport', 'tashkent']) {
        const { canvas: copy, context: draw } = createCanvas(PLATE.width, PLATE.height);
        draw.filter = 'blur(5px)';
        draw.drawImage(images[name], 0, 0, PLATE.width, PLATE.height);
        soft[name] = copy;
        await pause();
    }
    const noise = grain();
    let narrow = null;
    let layer = null;

    /**
     * The cut-outs as they are drawn: each with its scene and its scale there (photo units a pixel of its picture). They are
     * made smaller once for the screen (see fitArt), so a frame never has to shrink a big picture.
     */
    const berthBox = BERTH.truck.length / TRUCK.width * BOX_ON_TRUCK;
    /** The scale of the box against the ship's picture (the same box on the same stack at sea and at the quay). */
    const shipBox = berthBox / BERTH.ship.scale;
    const sources = {
        ship: [graded.ship, 'sea', LENGTHS.ship / SHIP.width],
        'box-sea': [graded['box-sea'], 'sea', shipBox * LENGTHS.ship / SHIP.width],
        'ship-mirror': [mirrored.ship, 'sea', LENGTHS.ship / SHIP.width],
        'ship-berth': [graded['ship-berth'], 'berth', BERTH.ship.scale],
        'ship-berth-mirror': [mirrored['ship-berth'], 'berth', BERTH.ship.scale],
        crane: [graded.crane, 'berth', BERTH.crane.scale],
        'box-berth': [graded['box-berth'], 'berth', berthBox],
        'spreader-berth': [graded.spreader, 'berth', berthBox * SPREADER_ON_BOX],
        'box-port': [graded['box-port'], 'port', LENGTHS.portTruck / TRUCK.width * BOX_ON_TRUCK],
        spreader: [graded.spreader, 'port', LENGTHS.portTruck / TRUCK.width * BOX_ON_TRUCK * SPREADER_ON_BOX],
        'plane-airport': [graded['plane-airport'], 'airport', LENGTHS.airportPlane / PLANE.width],
        'plane-airport-mirror': [mirrored.plane, 'airport', LENGTHS.airportPlane / PLANE.width],
        'plane-tashkent': [graded['plane-tashkent'], 'tashkent', LENGTHS.tashkentPlane / PLANE.width],
        'box-airport': [graded['box-airport'], 'airport', LENGTHS.airportTruck / TRUCK.width * BOX_ON_TRUCK],
        'box-tashkent': [graded['box-tashkent'], 'tashkent', LENGTHS.tashkentTruck / TRUCK.width * BOX_ON_TRUCK],
    };

    for (const [look, layout] of [['airport', AIRPORT], ['tashkent', TASHKENT]]) {
        for (const part of ['body', 'nose']) {
            sources[`plane-${look}-${part}`] = [graded[`plane-${look}-${part}`], look, layout.plane.length / PLANE.width];
        }

        for (const part of ['loader-base', 'loader-scissor', 'loader-platform']) {
            // The scissor is stretched up to about twice its height when the platform is high.
            sources[`${part}-${look}`] = [graded[`${part}-${look}`], look, layout.loader.length / LOADER.width * (part === 'loader-scissor' ? 1.4 : 1)];
        }
    }

    for (const [key, scene, length] of [
        ['berth-empty', 'berth', BERTH.truck.length],
        ['port-empty', 'port', LENGTHS.portTruck],
        ['port-loaded', 'port', LENGTHS.portTruck],
        ['road-loaded', 'road', LENGTHS.roadTruck],
        ['airport-empty', 'airport', LENGTHS.airportTruck],
        ['tashkent-empty', 'tashkent', LENGTHS.tashkentTruck],
    ]) {
        sources[key] = [rigs[key], scene, length / TRUCK.width];

        if (mirrored[key]) {
            sources[`${key}-mirror`] = [mirrored[key], scene, length / TRUCK.width];
        }
    }

    const closest = Object.fromEntries(Object.entries(CAMERAS).map(([name, list]) => [name, Math.max(...list.map((key) => key.zoom))]));
    /** @type {Record<string, { image: HTMLCanvasElement, width: number, height: number, k: number }>} */
    const art = {};

    /** Makes each cut-out about as big as it is ever drawn on this screen (at its scene's closest view). */
    const fitArt = () => {
        const perUnit = coverScale() * size.ratio;

        for (const [key, [source, scene, scale]] of Object.entries(sources)) {
            const k = Math.min(1, perUnit * closest[scene] * scale * 1.05);
            const width = Math.max(1, Math.round(source.width * k));

            if (art[key]?.image.width === width) {
                continue;
            }

            const { canvas: image, context: draw } = createCanvas(width, Math.max(1, Math.round(source.height * k)));
            draw.imageSmoothingQuality = 'high';
            draw.drawImage(source, 0, 0, image.width, image.height);
            art[key] = { image, width: source.width, height: source.height, k: image.width / source.width };
        }
    };

    // --- The view: the photo covers the screen (on a tall screen it is a wide band across it, over a blurred copy).

    /** Whether the screen is tall, and the photo a band across it. */
    const band = () => size.width / size.height < 1;

    /**
     * The point of the screen the camera's point is seen at: right of the middle on wide screens (the panel of texts is on
     * the left), in the upper part on phones (the panel is at the bottom).
     */
    const anchor = () => {
        const aspect = size.width / size.height;

        if (aspect >= 1.15) {
            return { x: size.width * 0.6, y: size.height * 0.5 };
        }

        return aspect >= 1 ? { x: size.width * 0.5, y: size.height * 0.45 } : { x: size.width * 0.5, y: size.height * 0.36 };
    };

    /** How many screen pixels a unit of the photo takes before the camera enlarges it. */
    const coverScale = () => (band()
        ? size.width / Math.max(PLATE.height * (size.width / size.height), 940)
        : Math.max(size.width / PLATE.width, size.height / PLATE.height));

    /**
     * The view of a scene's camera at a progress: the scale and the offset that put photo units on the screen. The camera
     * never shows past the edges of the photo (on phones, past the edges of the band).
     */
    const view = (name, progress, shift = 0) => {
        const camera = CAMERAS[name];
        const zoom = flow(camera, progress, (key) => key.zoom);
        const scale = coverScale() * zoom;
        const point = anchor();
        const frameTop = band() ? point.y - (PLATE.height / 2) * coverScale() : 0;
        const frameBottom = band() ? point.y + (PLATE.height / 2) * coverScale() : size.height;
        const x = clampBetween(flow(camera, progress, (key) => key.x), point.x / scale, PLATE.width - (size.width - point.x) / scale);
        const y = clampBetween(flow(camera, progress, (key) => key.y), (point.y - frameTop) / scale, PLATE.height - (frameBottom - point.y) / scale);

        return { scale, x: point.x - x * scale + shift, y: point.y - y * scale, zoom, shift };
    };

    /** Puts photo units on the screen for the drawing that follows. */
    const use = (sight) => {
        const ratio = size.ratio;
        context.setTransform(sight.scale * ratio, 0, 0, sight.scale * ratio, sight.x * ratio, sight.y * ratio);
    };

    const screen = () => context.setTransform(size.ratio, 0, 0, size.ratio, 0, 0);

    // --- Drawing helpers, in photo units.

    /**
     * The photo of a scene, the `layers` drawn over it (photo units), and on a tall screen the blurred copy round its band
     * and the fade between them.
     */
    const drawPlate = (name, sight, layers = null) => {
        if (band()) {
            screen();
            const fill = images[`${name}Fill`];
            const cover = Math.max(size.width / fill.width, size.height / fill.height);
            context.filter = 'none';
            context.drawImage(fill, (size.width - fill.width * cover) / 2 + (sight.x - anchor().x) * 0.15, (size.height - fill.height * cover) / 2, fill.width * cover, fill.height * cover);
            context.fillStyle = 'rgba(4, 10, 22, 0.35)';
            context.fillRect(0, 0, size.width, size.height);
        }

        use(sight);
        context.drawImage(images[name], 0, 0, PLATE.width, PLATE.height);

        if (soft[name] && sight.zoom > 1.6) {
            context.globalAlpha = smooth(span(sight.zoom, [1.6, 2.6]));
            context.drawImage(soft[name], 0, 0, PLATE.width, PLATE.height);
            context.globalAlpha = 1;
        }

        layers?.();

        if (band()) {
            const { top, bottom } = edges[name];
            const fade = (y, colour, toward) => {
                const gradient = context.createLinearGradient(0, y, 0, y + toward);
                gradient.addColorStop(0, `rgba(${colour.join(',')}, 1)`);
                gradient.addColorStop(1, `rgba(${colour.join(',')}, 0)`);
                context.fillStyle = gradient;
                context.fillRect(0, Math.min(y, y + toward), PLATE.width, Math.abs(toward));
            };
            fade(0, top, 90);
            fade(PLATE.height, bottom, -90);
        }
    };

    /** A soft shadow on the ground under a cut-out, from `left` to `right`, offset by the low sun. */
    const drawShadow = (left, right, ground, depth, strength = 0.55, offset = 0) => {
        const width = right - left;
        const centre = (left + right) / 2 + offset;
        context.save();
        context.translate(centre, ground);
        context.scale(width / 2, depth);
        const gradient = context.createRadialGradient(0, 0, 0, 0, 0, 1);
        gradient.addColorStop(0, `rgba(0, 0, 0, ${strength})`);
        gradient.addColorStop(0.7, `rgba(0, 0, 0, ${strength * 0.45})`);
        gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');
        context.fillStyle = gradient;
        context.beginPath();
        context.arc(0, 0, 1, 0, Math.PI * 2);
        context.fill();
        context.restore();
    };

    /** A glow of light, added to what is under it. */
    const drawGlow = (x, y, radius, colour, strength) => {
        if (strength <= 0.003) {
            return;
        }

        context.save();
        context.globalCompositeOperation = 'lighter';
        const gradient = context.createRadialGradient(x, y, 0, x, y, radius);
        gradient.addColorStop(0, `rgba(${colour}, ${strength})`);
        gradient.addColorStop(0.18, `rgba(${colour}, ${strength * 0.45})`);
        gradient.addColorStop(1, `rgba(${colour}, 0)`);
        context.fillStyle = gradient;
        context.fillRect(x - radius, y - radius, radius * 2, radius * 2);
        context.restore();
    };

    /**
     * The truck (and the box on it) with its left end at `x` and its wheels on `ground`, `length` long; its wheels turned
     * by `turn` (radians), its lamps lit by `lamps` and its white reversing lamps by `reverse`, its reflection under it on
     * wet ground.
     */
    const drawRig = (key, x, ground, length, { turn = 0, bob = 0, lamps = 0, reverse = 0, mirror = false, shadow = 0.6, sunOffset = 0 } = {}) => {
        const rig = art[key];
        const scale = length / TRUCK.width;
        const top = ground - (RIG_TOP + TRUCK.ground) * scale + bob;

        // The reflection: its first row is the bottom row of the picture, a few pixels under the wheels.
        if (mirror) {
            const reflected = art[`${key}-mirror`];
            context.save();
            context.globalAlpha = 0.55;
            context.drawImage(reflected.image, x, ground - (rig.height - RIG_TOP - TRUCK.ground) * scale, reflected.width * scale, reflected.height * scale);
            context.restore();
        }

        drawShadow(x - length * 0.02, x + length * 1.02, ground, 10 + length * 0.012, shadow, sunOffset);
        context.drawImage(rig.image, x, top, rig.width * scale, rig.height * scale);

        // The wheels turn: each is drawn again over itself, turned about its hub.
        if (turn) {
            for (const [wheelX, wheelY] of TRUCK.wheels) {
                const centreX = x + wheelX * scale;
                const centreY = top + (wheelY + RIG_TOP) * scale;
                const radius = TRUCK.rim;
                context.save();
                context.beginPath();
                context.arc(centreX, centreY, radius * scale, 0, Math.PI * 2);
                context.clip();
                context.translate(centreX, centreY);
                context.rotate(turn);
                context.drawImage(rig.image, (wheelX - radius) * rig.k, (wheelY + RIG_TOP - radius) * rig.k, radius * 2 * rig.k, radius * 2 * rig.k, -radius * scale, -radius * scale, radius * 2 * scale, radius * 2 * scale);
                context.restore();
            }
        }

        if (lamps > 0) {
            const [headX, headY] = TRUCK.head;
            const [tailX, tailY] = TRUCK.tail;
            const head = { x: x + headX * scale, y: top + (headY + RIG_TOP) * scale };
            drawGlow(head.x, head.y, 70 * scale * 4, '255, 236, 200', 0.9 * lamps);
            drawGlow(x + tailX * scale, top + (tailY + RIG_TOP) * scale, 40 * scale * 4, '255, 40, 30', 0.8 * lamps);

            // The beam of the headlamps along the road ahead.
            context.save();
            context.globalCompositeOperation = 'lighter';
            const reach = length * 0.9;
            const beam = context.createLinearGradient(head.x, 0, head.x + reach, 0);
            beam.addColorStop(0, `rgba(255, 230, 190, ${0.32 * lamps})`);
            beam.addColorStop(1, 'rgba(255, 230, 190, 0)');
            context.fillStyle = beam;
            context.beginPath();
            context.moveTo(head.x, head.y - 4 * scale * 4);
            context.lineTo(head.x + reach, head.y - 10 * scale * 4);
            context.lineTo(head.x + reach, ground + 30 * scale * 4);
            context.lineTo(head.x, head.y + 8 * scale * 4);
            context.closePath();
            context.fill();
            context.restore();
        }

        if (reverse > 0) {
            const [tailX, tailY] = TRUCK.tail;
            drawGlow(x + tailX * scale, top + (tailY + RIG_TOP) * scale, 36 * scale * 4, '255, 250, 235', 0.9 * reverse);
        }
    };

    /**
     * The freighter with its main gear at `x` on `ground`, `length` long, its nose raised by `pitch` and lifted by `lift`,
     * its nose door swung up by `nose` (0 to 1) over the open end of the fuselage: dark, the main deck's floor lit inside.
     */
    const drawPlane = (key, x, ground, length, { pitch = 0, lift = 0, smear = 0, mirror = false, lights = 0, time = 0, nose = 0 } = {}) => {
        const plane = art[key];
        const scale = length / PLANE.width;
        const tilt = GROUND_PITCH - pitch;
        const place = (px, py) => ({
            x: x + Math.cos(tilt) * (px - PLANE.main[0]) * scale - Math.sin(tilt) * (py - PLANE.main[1]) * scale,
            y: ground - lift + Math.sin(tilt) * (px - PLANE.main[0]) * scale + Math.cos(tilt) * (py - PLANE.main[1]) * scale,
        });
        const draw = (offset, alpha) => {
            const open = nose > 0 && offset === 0;
            const picture = open ? art[`${key}-body`] : plane;
            context.save();
            context.globalAlpha = alpha;
            context.translate(x + offset, ground - lift);
            context.rotate(tilt);
            context.drawImage(picture.image, -PLANE.main[0] * scale, -PLANE.main[1] * scale, picture.width * scale, picture.height * scale);

            if (open) {
                const door = PLANE.visor;
                const left = (door.x - PLANE.main[0]) * scale;
                const top = (door.y - PLANE.main[1]) * scale;
                const bottom = (door.belly - PLANE.main[1]) * scale;
                const sill = (door.sill - PLANE.main[1]) * scale;
                const middle = (top + bottom) / 2;
                const half = (bottom - top) / 2;
                const depth = 12 * scale;

                // The open end of the fuselage, seen a little from the front: the dark main deck, its floor lit from
                // inside, and the rim of the skin round it.
                const hold = context.createLinearGradient(0, top, 0, bottom);
                hold.addColorStop(0, `rgba(6, 8, 12, ${nose})`);
                hold.addColorStop((sill - top) / (bottom - top), `rgba(52, 42, 32, ${nose})`);
                hold.addColorStop(1, `rgba(12, 12, 14, ${nose})`);
                context.fillStyle = hold;
                context.beginPath();
                context.ellipse(left, middle, depth, half, 0, 0, Math.PI * 2);
                context.fill();
                drawGlow(left, sill - 10 * scale, 46 * scale, '255, 196, 130', 0.5 * nose);
                context.fillStyle = `rgba(255, 214, 160, ${0.55 * nose})`;
                const floor = depth * Math.sqrt(Math.max(0, 1 - ((sill - middle) / half) ** 2));
                context.fillRect(left - floor, sill - 0.8 * scale, floor * 2, 1.6 * scale);
                context.strokeStyle = `rgba(215, 220, 228, ${0.45 * nose})`;
                context.lineWidth = 1.6 * scale;
                context.beginPath();
                context.ellipse(left, middle, depth, half, 0, -Math.PI / 2, Math.PI / 2);
                context.stroke();

                // The door, swung up about its hinge.
                const piece = art[`${key}-nose`];
                context.save();
                context.translate(left, top);
                context.rotate(-1.2 * nose);
                context.drawImage(piece.image, 0, 0, piece.width * scale, piece.height * scale);
                context.restore();
            }

            context.restore();
        };

        if (mirror && lift < 60) {
            context.save();
            context.globalAlpha = 0.6 * (1 - lift / 60);
            context.translate(x, ground + lift);
            context.rotate(-tilt);
            const reflected = art[`${key}-mirror`];
            context.drawImage(reflected.image, -PLANE.main[0] * scale, (PLANE.main[1] - plane.height) * scale, reflected.width * scale, reflected.height * scale);
            context.restore();
        }

        if (lift < 40) {
            drawShadow(x - length * 0.5, x + length * 0.42, ground, 14, 0.5 * (1 - lift / 40));
        }

        if (smear > 1) {
            for (let copy = 3; copy >= 1; copy--) {
                draw(-smear * copy / 3, 0.22);
            }
        }

        draw(0, 1);

        if (lights > 0) {
            for (const [px, py] of PLANE.landing) {
                const lamp = place(px, py);
                drawGlow(lamp.x, lamp.y, 150, '255, 250, 235', 0.95 * lights);
                drawGlow(lamp.x, lamp.y, 24, '255, 255, 255', 1 * lights);
            }

            const beacon = place(...PLANE.beacon);
            drawGlow(beacon.x, beacon.y, 46, '255, 40, 40', (time % 1.2 < 0.12 ? 1 : 0.15) * lights);

            for (const [index, [px, py]] of PLANE.strobes.entries()) {
                const strobe = place(px, py);
                const on = (time + index * 0.08) % 1.4 < 0.06;
                drawGlow(strobe.x, strobe.y, 80, '255, 255, 255', (on ? 1 : 0) * lights);
            }
        }
    };

    /** The power line across the steppe behind the road: its pylons (slid back by `shift`) and the sagging wires. */
    const drawPylons = (shift) => {
        const { every, ground, height } = ROAD.pylons;
        const first = Math.floor(shift / every) - 1;
        const foot = height * 0.12;
        const tops = [];
        context.save();
        context.strokeStyle = 'rgba(6, 9, 16, 0.92)';
        context.lineWidth = height * 0.014;
        context.beginPath();

        for (let index = first; index <= first + Math.ceil(PLATE.width / every) + 2; index++) {
            const x = index * every - shift;
            const at = (share) => ground - height * share;
            const half = (share) => foot - foot * 0.78 * share / 0.72;
            const arm = (share, reach) => [[x - height * reach, at(share)], [x + height * reach, at(share)]];

            // The legs narrowing up to the top, the lattice between them, and two cross-arms.
            context.moveTo(x - foot, ground);
            context.lineTo(x - foot * 0.22, at(1));
            context.moveTo(x + foot, ground);
            context.lineTo(x + foot * 0.22, at(1));

            for (const [low, high] of [[0, 0.24], [0.24, 0.48], [0.48, 0.72]]) {
                context.moveTo(x - half(low), at(low));
                context.lineTo(x + half(high), at(high));
                context.moveTo(x + half(low), at(low));
                context.lineTo(x - half(high), at(high));
            }

            const arms = [...arm(0.78, 0.2), ...arm(0.92, 0.14)];

            for (let side = 0; side < arms.length; side += 2) {
                context.moveTo(...arms[side]);
                context.lineTo(...arms[side + 1]);
            }

            tops.push(arms);
        }

        context.stroke();
        context.strokeStyle = 'rgba(6, 9, 16, 0.6)';
        context.lineWidth = height * 0.006;
        context.beginPath();

        for (let index = 1; index < tops.length; index++) {
            for (const [wire, [fromX, fromY]] of tops[index - 1].entries()) {
                const [toX, toY] = tops[index][wire];
                context.moveTo(fromX, fromY);
                context.quadraticCurveTo((fromX + toX) / 2, (fromY + toY) / 2 + height * 0.14, toX, toY);
            }
        }

        context.stroke();
        context.restore();
    };

    /**
     * The white posts on the near edge of the road, going by in front of the truck (slid back by `shift`), smeared by the
     * `speed`, darker with the `night`; their amber reflectors catch the lamps.
     */
    const drawPosts = (shift, night, speed) => {
        const { every, ground, height, width } = ROAD.posts;
        const first = Math.floor(shift / every) - 1;
        const tone = Math.round(mix(190, 70, night));
        const smear = 6 + 10 * (speed - 1);

        for (let index = first; index <= first + Math.ceil(PLATE.width / every) + 2; index++) {
            const x = index * every - shift;
            const top = ground - height;
            drawShadow(x - 4, x + width + 10, ground, 4, 0.5);

            for (let copy = 0; copy < 4; copy++) {
                context.globalAlpha = copy === 0 ? 1 : 0.3;
                context.fillStyle = `rgb(${tone}, ${tone + 3}, ${tone + 8})`;
                context.fillRect(x + copy * smear / 3, top, width, height);
                context.fillStyle = 'rgb(16, 18, 22)';
                context.fillRect(x + copy * smear / 3, top + height * 0.12, width, height * 0.14);
                context.fillStyle = 'rgb(255, 150, 50)';
                context.fillRect(x + copy * smear / 3 + width * 0.2, top + height * 0.15, width * 0.6, height * 0.08);
            }

            context.globalAlpha = 1;
            drawGlow(x + width / 2, top + height * 0.19, 14, '255, 160, 60', 0.6 * night);
        }
    };

    /**
     * A box (`key`, `scale` photo units a pixel of its picture) with the left end of its side at `left` and its bottom on
     * `bottom`. Past `edge` (the cut of the plane's open nose, from the hinge down to the belly) it is inside the plane,
     * and near the cut it is in the dark by `shade`.
     */
    const drawCargo = (key, left, bottom, scale, edge = null, shade = 0) => {
        const box = art[key];
        context.save();

        if (edge) {
            const [hinge, belly] = edge;
            context.beginPath();
            context.moveTo(hinge.x, hinge.y - 2000);
            context.lineTo(hinge.x, hinge.y);
            context.lineTo(belly.x, belly.y);
            context.lineTo(belly.x, belly.y + 2000);
            context.lineTo(belly.x + 4000, belly.y + 2000);
            context.lineTo(hinge.x + 4000, hinge.y - 2000);
            context.closePath();
            context.clip();
        }

        context.drawImage(box.image, left - BOX.side.x * scale, bottom - (BOX.side.y + BOX.side.height) * scale, box.width * scale, box.height * scale);

        if (edge && shade > 0) {
            const length = BOX.side.width * scale;
            const from = edge[1].x;
            const dark = context.createLinearGradient(from, 0, from + length * 0.4, 0);
            dark.addColorStop(0, `rgba(4, 6, 10, ${0.85 * shade})`);
            dark.addColorStop(1, 'rgba(4, 6, 10, 0)');
            context.fillStyle = dark;
            context.fillRect(left, bottom - BOX.side.height * scale, length, BOX.side.height * scale);
        }

        context.restore();
    };

    /**
     * The cargo loader of `look`, `length` long on `ground` with its left end at `x`, its platform raised by `raise` (its
     * picture's pixels above where the picture has it; the scissor stretches or folds under it), its beacons blinking by
     * `beacons`. Returns the top of the platform's deck.
     */
    const drawLoader = (look, x, ground, length, { raise = 0, beacons = 0, time = 0 } = {}) => {
        const scale = length / LOADER.width;
        const top = ground - LOADER.ground * scale;
        const base = art[`loader-base-${look}`];
        const scissor = art[`loader-scissor-${look}`];
        const platform = art[`loader-platform-${look}`];

        drawShadow(x, x + length, ground, 2 + length * 0.02, 0.5);
        context.drawImage(base.image, x, top, base.width * scale, base.height * scale);
        context.drawImage(scissor.image, x + LOADER.scissor.x * scale, top + (LOADER.scissor.y - raise) * scale, scissor.width * scale, (LOADER.scissor.height + raise) * scale);
        context.drawImage(platform.image, x + LOADER.platform.x * scale, top + (LOADER.platform.y - raise) * scale, platform.width * scale, platform.height * scale);

        if (beacons > 0) {
            for (const [index, [beaconX, beaconY]] of LOADER.beacons.entries()) {
                const high = index < 2 ? raise : 0;
                const on = (time * 1.3 + index * 0.33) % 1 < 0.45;
                drawGlow(x + beaconX * scale, top + (beaconY - high) * scale, length * 0.12, '255, 150, 30', (on ? 0.85 : 0.12) * beacons);
            }
        }

        return top + (LOADER.deck - raise) * scale;
    };

    /** A looping layer (`loop`) slid back by `shift`, at `top`, drawn on `target`. */
    const slide = (layer, shift, top, target = context) => {
        const offset = ((shift % layer.width) + layer.width) % layer.width;

        for (const start of [-offset, layer.width - offset]) {
            target.drawImage(layer, start, top, layer.width, layer.height);
        }
    };

    /** The water of the sea: its light, and over it the waves of each band slid back by as far as the ship has `sailed`. */
    const drawWater = (sailed) => {
        const { canvas: layer, context: draw } = waves;
        draw.fillStyle = 'rgb(128, 128, 128)';
        draw.fillRect(0, 0, layer.width, layer.height);

        for (const band of waveBands) {
            slide(band.image, sailed * band.speed, band.top - SEA.horizon, draw);
        }

        context.drawImage(water.light, 0, SEA.horizon, PLATE.width, waterHeight);
        context.globalCompositeOperation = 'overlay';
        context.drawImage(layer, 0, SEA.horizon, PLATE.width, waterHeight);
        context.globalCompositeOperation = 'source-over';
    };

    // --- The scenes. Each draws itself into the view of its camera.

    const SCENES = {
        sea(progress, time, sight) {
            const t = span(progress, [phases.sea[0], phases.toBerth[1]]);
            // How far the ship has sailed: the camera keeps up with it, and the water goes by.
            const sailed = SEA.travel * t;
            drawPlate('sea', sight, () => drawWater(sailed));

            // The ship, the EGS box on the top of its stack.
            const length = LENGTHS.ship;
            const scale = length / SHIP.width;
            const x = SEA.stern;
            const waterline = SEA.waterline + Math.sin(time * 0.9) * 0.8;
            const top = waterline - SHIP.waterline * scale;

            context.save();
            context.globalAlpha = 0.5;
            context.drawImage(art['ship-mirror'].image, x, waterline + 1, art['ship-mirror'].width * scale, art['ship-mirror'].height * scale * 0.55);
            context.restore();
            context.drawImage(art.ship.image, x, top, art.ship.width * scale, art.ship.height * scale);
            const box = art['box-sea'];
            const boxScale = shipBox * scale;
            context.drawImage(
                box.image,
                x + SHIP.stack.x * scale - BOX.side.x * boxScale,
                top + SHIP.stack.bottom * scale - (BOX.side.y + BOX.side.height) * boxScale,
                box.width * boxScale,
                box.height * boxScale,
            );

            // The water at the hull, the bow wave and the wake.
            const water = context.createLinearGradient(0, waterline - 6, 0, waterline + 4);
            water.addColorStop(0, 'rgba(12, 24, 40, 0)');
            water.addColorStop(1, 'rgba(12, 24, 40, 0.9)');
            context.fillStyle = water;
            context.fillRect(x, waterline - 6, length, 10);
            context.save();
            context.globalCompositeOperation = 'lighter';
            const bow = x + length * 0.985;
            const foam = context.createRadialGradient(bow, waterline, 0, bow, waterline, 60);
            foam.addColorStop(0, 'rgba(230, 230, 220, 0.6)');
            foam.addColorStop(1, 'rgba(230, 230, 220, 0)');
            context.fillStyle = foam;
            context.fillRect(bow - 60, waterline - 20, 120, 34);
            const wake = context.createLinearGradient(x - 500, 0, x + length, 0);
            wake.addColorStop(0, 'rgba(220, 225, 220, 0)');
            wake.addColorStop(0.35, 'rgba(220, 225, 220, 0.22)');
            wake.addColorStop(1, 'rgba(220, 225, 220, 0.12)');
            context.fillStyle = wake;
            context.fillRect(x - 500, waterline - 1, length + 500, 5);

            // Foam along the hull, left behind as fast as the water goes by, and fading out in the wake.
            for (let fleck = 0; fleck < 8; fleck++) {
                const along = length * 0.97 - ((sailed + fleck * 211) % (length + 360));
                const strength = smooth(span(along, [-360, -60])) * smooth(span(along, [length * 0.97, length * 0.85]));
                context.fillStyle = `rgba(220, 225, 220, ${0.22 * strength})`;
                context.beginPath();
                context.ellipse(x + along, waterline + 1.5, 24 + (fleck % 3) * 8, 1.6, 0, 0, Math.PI * 2);
                context.fill();
            }

            context.restore();
        },

        berth(progress, time, sight) {
            drawPlate('berth', sight);

            // The ship at the quay, rocking a little, and its reflection.
            const { stern, waterline, scale: shipScale } = BERTH.ship;
            const water = waterline + Math.sin(time * 0.8) * 0.6;
            const ship = art['ship-berth'];
            const reflected = art['ship-berth-mirror'];
            context.save();
            context.globalAlpha = 0.45;
            context.drawImage(reflected.image, stern, water + 1, reflected.width * shipScale, reflected.height * shipScale * 0.5);
            context.restore();
            context.drawImage(ship.image, stern, water - SHIP.waterline * shipScale, ship.width * shipScale, ship.height * shipScale);
            const hull = context.createLinearGradient(0, water - 5, 0, water + 3);
            hull.addColorStop(0, 'rgba(12, 18, 30, 0)');
            hull.addColorStop(1, 'rgba(12, 18, 30, 0.85)');
            context.fillStyle = hull;
            context.fillRect(stern, water - 5, SHIP.width * shipScale, 8);

            // The crane on the quay, its boom out over the ship (its picture turned round).
            const tower = art.crane;
            const { x: craneX, ground: craneGround, scale: craneScale } = BERTH.crane;
            const craneWidth = CRANE.width * craneScale;
            context.save();
            context.translate(2 * craneX + craneWidth, 0);
            context.scale(-1, 1);
            context.drawImage(tower.image, craneX, craneGround - CRANE.ground * craneScale, tower.width * craneScale, tower.height * craneScale);
            context.restore();
            const boom = craneGround - (CRANE.ground - CRANE.boom) * craneScale;

            // The truck waiting under the crane.
            const truck = BERTH.truck;
            const truckScale = truck.length / TRUCK.width;
            drawRig('berth-empty', truck.x, truck.ground, truck.length, { lamps: 0.5, shadow: 0.6 });

            // The box: off the top of the stack, up, along the boom to the quay and down towards the truck.
            const boxScale = truckScale * BOX_ON_TRUCK;
            const side = BOX.side.width * boxScale;
            const tall = BOX.side.height * boxScale;
            const onShip = BERTH.stack.x + (BOX.side.x * boxScale) + side / 2;
            const onTruck = truck.x + (TRUCK.bed[0] - BOX.side.x * BOX_ON_TRUCK) * truckScale + (BOX.side.x * boxScale) + side / 2;
            const deck = truck.ground - (TRUCK.ground - TRUCK.deck) * truckScale;
            const reach = span(progress, phases.reach);
            const travel = span(progress, phases.travel);
            const trolley = mix(BERTH.park, onShip, inOut(span(reach, [0, 0.55]))) + (onTruck - onShip) * inOut(travel);
            const bottom = glide(progress, [
                [phases.hoist[0], BERTH.stack.bottom],
                [phases.hoist[1], BERTH.carried],
                [phases.drop[0], BERTH.carried],
                [phases.drop[1], deck - 70],
            ]);
            // The box swings behind the trolley as it runs, and settles.
            const swing = 7 * bump(travel) - 2 * bump(span(progress, [phases.travel[1], phases.travel[1] + 0.012]));
            const centre = trolley + swing;
            const hooked = progress >= phases.hoist[0];
            // Before it takes the box, the spreader comes down from under the trolley onto it.
            const hook = hooked ? bottom - tall : mix(boom + 50, BERTH.stack.bottom - tall, inOut(span(reach, [0.45, 1])));
            const hookX = hooked ? centre : trolley;

            context.drawImage(art['box-berth'].image, (hooked ? centre : onShip) - side / 2 - BOX.side.x * boxScale, (hooked ? bottom : BERTH.stack.bottom) - (BOX.side.y + BOX.side.height) * boxScale, art['box-berth'].width * boxScale, art['box-berth'].height * boxScale);

            const spreaderScale = boxScale * SPREADER_ON_BOX;
            const spreaderLeft = hookX - side / 2 - SPREADER.span[0] * spreaderScale;
            const spreaderTop = hook - SPREADER.contact * spreaderScale;
            context.drawImage(art['spreader-berth'].image, spreaderLeft, spreaderTop, art['spreader-berth'].width * spreaderScale, art['spreader-berth'].height * spreaderScale);

            // The ropes up to the trolley under the boom, the trolley and its driver's cab.
            context.strokeStyle = 'rgba(18, 20, 26, 0.9)';
            context.lineWidth = 0.9;
            context.beginPath();

            for (const [index, ropeX] of ROPES.entries()) {
                context.moveTo(spreaderLeft + ropeX * spreaderScale, spreaderTop);
                context.lineTo(trolley + [-9, -5, 5, 9][index] * craneScale / 0.7, boom + 11 * craneScale / 0.7);
            }

            context.stroke();
            const unit = craneScale / 0.7;
            context.fillStyle = '#262b33';
            context.fillRect(trolley - 26 * unit, boom - unit, 52 * unit, 12 * unit);
            context.fillStyle = 'rgba(255, 196, 120, 0.5)';
            context.fillRect(trolley - 26 * unit, boom - unit, 52 * unit, 1.2 * unit);
            context.fillStyle = '#1c2027';
            context.fillRect(trolley + 8 * unit, boom + 11 * unit, 14 * unit, 11 * unit);
            context.fillStyle = 'rgba(255, 200, 130, 0.9)';
            context.fillRect(trolley + 10 * unit, boom + 13 * unit, 10 * unit, 5 * unit);
            drawGlow(trolley + 15 * unit, boom + 16 * unit, 26 * unit, '255, 190, 110', 0.45);
            drawGlow(trolley - 20 * unit, boom + 11 * unit, 18 * unit, '255, 220, 160', 0.5);
        },

        port(progress, time, sight) {
            drawPlate('port', sight);

            const length = LENGTHS.portTruck;
            const scale = length / TRUCK.width;
            const ground = 772;
            const pull = span(progress, phases.pull);
            const driven = 1150 * inQuad(pull) + 600 * inQuad(span(progress, phases.toRoad));
            const x = 590 + driven;
            const landed = progress >= phases.lower[1];
            // The truck sinks a little on its springs as the box lands.
            const bob = 2.2 * bump(span(progress, [phases.lower[1] - 0.004, phases.lower[1] + 0.03])) * (1 - span(progress, [phases.lower[1], phases.lower[1] + 0.03]));
            const rig = landed ? 'port-loaded' : 'port-empty';
            drawRig(rig, x, ground, length, { turn: driven / (TRUCK.tyre * scale), bob, mirror: true, lamps: 0.6 });

            // The box on the spreader, from high above down onto the trailer; then the spreader lets go and rises.
            const boxScale = scale * BOX_ON_TRUCK;
            const boxLeft = x + (TRUCK.bed[0] - BOX.side.x * BOX_ON_TRUCK) * scale;
            const onTruck = ground - (TRUCK.ground - TRUCK.deck) * scale - (BOX.side.y + BOX.side.height) * boxScale;
            const lower = span(progress, [phases.dissolve[0], phases.lower[1]]);
            const boxTop = mix(40, onTruck, 1 - (1 - lower) ** 2.2);

            if (! landed) {
                const box = art['box-port'];
                context.drawImage(box.image, boxLeft, boxTop, box.width * boxScale, box.height * boxScale);
            }

            const spreaderScale = boxScale * SPREADER_ON_BOX;
            const contact = (landed ? onTruck - 820 * inQuad(span(progress, phases.settle)) : boxTop) + BOX.side.y * boxScale;
            const spreaderLeft = (landed ? 590 + (TRUCK.bed[0] - BOX.side.x * BOX_ON_TRUCK) * scale : boxLeft) + BOX.side.x * boxScale - SPREADER.span[0] * spreaderScale;
            const spreaderTop = contact - SPREADER.contact * spreaderScale;

            if (spreaderTop > -1400) {
                context.drawImage(images.ropes, spreaderLeft, -1600, images.ropes.width * spreaderScale, spreaderTop + 1601);
                context.drawImage(art.spreader.image, spreaderLeft, spreaderTop, art.spreader.width * spreaderScale, art.spreader.height * spreaderScale);
            }
        },

        road(progress, time, sight) {
            const warp = span(progress, phases.warp);
            // The distance driven: a steady speed, five times faster at the height of the time-lapse.
            const steady = 26000;
            const lapse = (phases.warp[1] - phases.warp[0]) * steady * 4 * (warp / 2 - Math.sin(2 * Math.PI * warp) / (4 * Math.PI));
            const distance = steady * (progress - phases.toRoad[0]) + lapse;
            const speed = 1 + 4 * Math.sin(Math.PI * warp) ** 2;
            const night = smooth(span(progress, [phases.drive[0], middle(phases.warp)]));

            drawPlate('road', sight, () => {
                // The further, the slower: the mountains drift, the steppe and its power line go by, the road rushes.
                slide(backdrop.far, distance * ROAD.speeds.far, ROAD.far[0]);
                slide(backdrop.steppe, distance * ROAD.speeds.steppe, ROAD.steppe[0]);
                drawPylons(distance * ROAD.speeds.pylons);
                const blur = clamp01(0.55 + 0.15 * speed);

                for (const strip of [strips.sharp, strips.blur]) {
                    context.globalAlpha = strip === strips.sharp ? 1 : blur;

                    for (const start of [0, STRIP.length]) {
                        context.drawImage(strip, start - (distance % STRIP.length), STRIP.top, STRIP.length, PLATE.height - STRIP.top);
                    }
                }

                context.globalAlpha = 1;
            });
            use(sight);
            context.fillStyle = `rgba(2, 6, 22, ${0.5 * night})`;
            context.fillRect(0, 0, PLATE.width, PLATE.height);

            const length = LENGTHS.roadTruck;
            const scale = length / TRUCK.width;
            const bob = Math.sin(distance * 0.05) * 0.7 + Math.sin(distance * 0.013) * 0.5;
            const ahead = 200 * bump(span(progress, [mix(phases.drive[0], phases.drive[1], 0.662), middle(phases.warp)]));
            drawRig('road-loaded', 400 + ahead, 690, length, { turn: distance / (TRUCK.tyre * scale), bob, lamps: 0.4 + 0.6 * night, shadow: 0.7 });
            drawPosts(distance * ROAD.speeds.posts, night, speed);
        },

        airport(progress, time, sight) {
            drawPlate('airport', sight);

            const { plane, loader, truck } = AIRPORT;
            const at = AIRPORT_AT;
            const when = (phase, share) => mix(phases[phase][0], phases[phase][1], share);
            const leave = span(progress, phases.leave);

            // The take-off: faster and faster along the apron, the nose up, and away into the night.
            const takeoff = span(progress, phases.takeoff);
            const run = 1700 * takeoff ** 2;
            const pitch = 0.15 * smooth(span(run, [380, 640]));
            const rise = run > 560 ? (run - 560) * 0.24 + (run - 560) ** 2 * 0.0004 : 0;
            const speed = 3400 * takeoff * (phases.takeoff[1] - phases.takeoff[0]);
            drawPlane('plane-airport', plane.x + run, plane.ground, plane.length, {
                pitch,
                lift: rise,
                smear: Math.max(0, speed * 2.2 - 6),
                mirror: true,
                lights: smooth(leave),
                time,
                nose: smooth(span(progress, phases.open)) * (1 - smooth(span(progress, [when('load', 0.9), when('leave', 0.4)]))),
            });

            // The loader at the nose: its platform down level with the truck's bed, up to the sill with the box, down
            // again, and off.
            const raise = mix(LOADER_LOW, at.raise, inOut(span(progress, [when('lift', 0.05), when('lift', 0.9)])) * (1 - inOut(span(leave, [0.3, 0.75]))));
            const deck = drawLoader('airport', at.loaderX - 1400 * inQuad(span(leave, [0.6, 1])), at.loaderGround, loader.length, { raise, beacons: 1, time });

            // The truck backs in out of the time-lapse to the loader, stands while the box goes over, and drives off empty.
            const scale = truck.length / TRUCK.width;
            const backing = span(progress, [middle(phases.warp), phases.arrive[1]]);
            const x = at.truckX + 900 * (1 - outCubic(backing)) + 1500 * inQuad(span(progress, [when('lift', 0.3), when('leave', 0.7)]));
            const standing = span(progress, [phases.arrive[1] - 0.004, phases.arrive[1] + 0.012]) * (1 - span(progress, [when('lift', 0.2), when('lift', 0.35)]));

            if (x < PLATE.width + 100) {
                drawRig('airport-empty', x, truck.ground, truck.length, {
                    turn: (x - at.truckX) / (TRUCK.tyre * scale),
                    lamps: 1 - 0.65 * standing,
                    reverse: 1 - span(backing, [0.92, 1]),
                    mirror: true,
                    shadow: 0.7,
                });
            }

            // The whole box: on the truck, along onto the platform, up with it, and into the nose along the plane.
            const boxScale = scale * BOX_ON_TRUCK;
            const inside = inOut(span(progress, [when('load', 0.05), when('load', 0.85)]));

            if (inside < 1) {
                const onTruck = progress < phases.slide[0];
                const along = inOut(span(progress, [when('slide', 0.1), when('slide', 0.9)]));
                const left = onTruck ? x + TRUCK.bed[0] * scale : mix(at.rear, at.sill.x, along) - (BOX.side.width * boxScale + 4) * inside;
                drawCargo('box-airport', left, onTruck ? at.deck : deck, boxScale, inside > 0 ? at.cut : null, span(inside, [0, 0.12]));
            }
        },

        tashkent(progress, time, sight) {
            drawPlate('tashkent', sight);
            use(sight);
            drawGlow(48, 415, 420, '255, 190, 120', 0.35 + 0.05 * Math.sin(time * 0.7));

            const { plane, loader, truck } = TASHKENT;
            const at = TASHKENT_AT;
            const when = (phase, share) => mix(phases[phase][0], phases[phase][1], share);

            drawPlane('plane-tashkent', plane.x, plane.ground, plane.length, {
                time,
                nose: smooth(span(progress, [middle(phases.dark), when('tashkent', 0.35)])) * (1 - smooth(span(progress, [when('deliver', 0.3), when('away', 0.3)]))),
            });

            // The loader at the nose: up at the sill for the box, then down level with the truck's bed.
            const raise = mix(at.raise, LOADER_LOW, inOut(span(progress, [when('lowerAir', 0.05), when('lowerAir', 0.6)])));
            const deck = drawLoader('tashkent', at.loaderX, at.loaderGround, loader.length, { raise, beacons: 0.6, time });

            // The EGS truck backs up to the loader, and drives off with the box.
            const scale = truck.length / TRUCK.width;
            const backing = span(progress, [when('lowerAir', 0.2), phases.lowerAir[1]]);
            const away = span(progress, phases.away);
            const x = at.truckX + 900 * (1 - outCubic(backing)) + 1500 * inQuad(away);

            if (x < PLATE.width + 100) {
                drawRig('tashkent-empty', x, truck.ground, truck.length, {
                    turn: (x - at.truckX) / (TRUCK.tyre * scale),
                    lamps: 0.5 * (1 - span(progress, [phases.lowerAir[1], phases.lowerAir[1] + 0.01])) + 0.5 * span(away, [0, 0.2]),
                    reverse: backing > 0 ? 1 - span(backing, [0.92, 1]) : 0,
                    shadow: 0.55,
                    sunOffset: 40,
                });
            }

            // The whole box: out of the nose onto the platform, down with it, along onto the truck, and away.
            const boxScale = scale * BOX_ON_TRUCK;
            const out = inOut(span(progress, [when('tashkent', 0.35), when('tashkent', 0.95)]));
            const over = inOut(span(progress, [when('deliver', 0.1), when('deliver', 0.85)]));
            const onTruck = progress >= phases.away[0];
            const left = onTruck ? x + TRUCK.bed[0] * scale : mix(at.sill.x - BOX.side.width * boxScale - 4, at.sill.x, out) + (at.rear - at.sill.x) * over;
            drawCargo('box-tashkent', left, onTruck ? at.deck : deck, boxScale, out < 1 ? at.cut : null, 1 - span(out, [0.88, 1]));
        },
    };

    /** The scene (or the two scenes of a cut) at a progress, with how far a whip pan has carried them. */
    const shotsAt = (progress) => {
        const whip = (phase, from, to) => {
            const t = span(progress, phase);
            const moved = inOut(t);

            return [
                { name: from, shift: -moved * size.width },
                { name: to, shift: (1 - moved) * size.width },
            ].filter(({ shift }) => Math.abs(shift) < size.width);
        };
        const swish = (phase) => bump(span(progress, phase)) ** 2 * size.width * 0.22;

        if (progress < phases.toBerth[0]) {
            return { list: [{ name: 'sea', shift: 0 }], smear: 0 };
        }

        if (progress < phases.toBerth[1]) {
            return { list: whip(phases.toBerth, 'sea', 'berth'), smear: swish(phases.toBerth) };
        }

        if (progress < phases.dissolve[0]) {
            return { list: [{ name: 'berth', shift: 0 }], smear: 0 };
        }

        if (progress < phases.dissolve[1]) {
            return { list: [{ name: 'berth', shift: 0 }, { name: 'port', shift: 0, alpha: smooth(span(progress, phases.dissolve)) }], smear: 0 };
        }

        if (progress < phases.toRoad[0]) {
            return { list: [{ name: 'port', shift: 0 }], smear: 0 };
        }

        if (progress < phases.toRoad[1]) {
            return { list: whip(phases.toRoad, 'port', 'road'), smear: swish(phases.toRoad) };
        }

        const warp = bump(span(progress, phases.warp)) ** 1.5 * size.width * 0.12;

        if (progress < middle(phases.warp)) {
            return { list: [{ name: 'road', shift: 0 }], smear: warp };
        }

        if (progress < middle(phases.dark)) {
            return { list: [{ name: 'airport', shift: 0 }], smear: warp };
        }

        return { list: [{ name: 'tashkent', shift: 0 }], smear: 0 };
    };

    const render = (progress, time) => {
        const { list, smear } = shotsAt(progress);
        context.setTransform(1, 0, 0, 1, 0, 0);
        context.globalAlpha = 1;
        context.fillStyle = '#050c1d';
        context.fillRect(0, 0, canvas.width, canvas.height);

        for (const { name, shift, alpha = 1 } of list) {
            const sight = view(name, progress, shift + Math.sin(time * 0.6) * 1.5);

            // A scene dissolving in draws on a layer first, laid over the canvas the more the further it has come.
            if (alpha < 1) {
                context = layer.context;
                context.setTransform(1, 0, 0, 1, 0, 0);
                context.clearRect(0, 0, canvas.width, canvas.height);
            }

            context.save();
            SCENES[name](progress, time, sight);
            context.restore();

            if (alpha < 1) {
                context = main;
                main.save();
                main.setTransform(1, 0, 0, 1, 0, 0);
                main.globalAlpha = alpha;
                main.drawImage(layer.canvas, 0, 0);
                main.restore();
            }
        }

        main.setTransform(1, 0, 0, 1, 0, 0);

        // The smear of a whip pan or of the time-lapse: the frame squeezed sideways and stretched back, which blurs it along
        // the motion only, laid over the sharp frame the more the faster it moves.
        if (smear > 2) {
            const squeezed = Math.max(8, Math.round(canvas.width / Math.max(2, smear * size.ratio / 5)));
            narrow.context.clearRect(0, 0, squeezed, canvas.height);
            narrow.context.drawImage(canvas, 0, 0, squeezed, canvas.height);
            main.globalAlpha = clamp01(smear / 30);
            main.drawImage(narrow.canvas, 0, 0, squeezed, canvas.height, 0, 0, canvas.width, canvas.height);
            main.globalAlpha = 1;
        }

        // The grain of film (the darker edges are the page's).

        if (! lowQuality) {
            main.save();
            main.globalCompositeOperation = 'overlay';
            main.globalAlpha = 0.16;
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
            // The cut-outs are already about the size they are drawn at, so the plain smoothing is enough.
            main.imageSmoothingQuality = 'low';
            narrow = createCanvas(canvas.width, canvas.height);
            layer = createCanvas(canvas.width, canvas.height);
            fitArt();
        },

        async prepare() {
            await document.fonts?.ready;
        },

        /**
         * How long a frame takes on this device, in milliseconds: the time-lapse on the road (the heaviest frame), drawn on
         * a few animation frames and timed between them. The canvas is never read back, which would take it off the GPU.
         */
        async benchmark() {
            const frame = () => new Promise((resolve) => requestAnimationFrame(resolve));
            await frame();
            const started = await frame();

            for (let index = 0; index < 4; index++) {
                render(middle(phases.warp) - 0.01, index / 30);
                await frame();
            }

            return (performance.now() - started) / 4;
        },

        /** For a slow device: no grain. */
        async setLowQuality(low) {
            lowQuality = low;
        },

        /** The story shares the scroll out evenly: its beats already have their shares. */
        progressAt(scroll) {
            return clamp01(scroll);
        },

        scrollAt(progress) {
            return clamp01(progress);
        },

        render(progress, time) {
            render(clamp01(progress), time);
        },

        dispose() {
            canvas.width = 1;
            canvas.height = 1;
        },
    };
}

/**
 * The plane's photo standing on the ground (see GEAR): the hanging main gear cleared away and drawn again level, its
 * struts pushed in, each bogie with its twin on the far side a little behind and above it, in the shade; the nose wheel
 * pushed up its strut.
 */
function standOnGround(photo) {
    const { canvas, context } = createCanvas(photo.width, photo.height);
    context.drawImage(photo, 0, 0);

    const [wheelX, wheelY, radius] = GEAR.wheel;
    const wheel = (shade) => {
        const size = Math.ceil(radius * 2) + 2;
        const { canvas: piece, context: draw } = createCanvas(size, size);
        draw.drawImage(photo, wheelX - size / 2, wheelY - size / 2, size, size, 0, 0, size, size);
        draw.globalCompositeOperation = 'destination-in';
        draw.beginPath();
        draw.arc(size / 2, size / 2, radius, 0, Math.PI * 2);
        draw.fill();
        draw.globalCompositeOperation = 'source-atop';
        draw.fillStyle = `rgba(6, 6, 8, ${shade})`;
        draw.fillRect(0, 0, size, size);

        return piece;
    };
    const near = wheel(0);
    const far = wheel(0.5);
    const { hanging, nose } = GEAR;

    // The nose wheel and the bottom of its strut, up into the strut.
    const { canvas: noseGear, context: drawNose } = createCanvas(nose.width, nose.height);
    drawNose.drawImage(photo, nose.x, nose.y, nose.width, nose.height, 0, 0, nose.width, nose.height);
    context.clearRect(nose.x, nose.y, nose.width, nose.height);
    context.drawImage(noseGear, nose.x, nose.y - nose.up);

    // The main gear: cleared from the belly down, and drawn again standing.
    context.clearRect(hanging.x, hanging.y, hanging.width, hanging.height);
    const ground = PLANE.main[1];
    const axle = ground - radius;
    const metal = (x, width, top, bottom, light) => {
        const shine = context.createLinearGradient(x - width / 2, 0, x + width / 2, 0);
        shine.addColorStop(0, `rgb(${Math.round(46 * light)}, ${Math.round(42 * light)}, ${Math.round(40 * light)})`);
        shine.addColorStop(0.4, `rgb(${Math.round(150 * light)}, ${Math.round(138 * light)}, ${Math.round(124 * light)})`);
        shine.addColorStop(1, `rgb(${Math.round(34 * light)}, ${Math.round(31 * light)}, ${Math.round(30 * light)})`);
        context.fillStyle = shine;
        context.fillRect(x - width / 2, top, width, bottom - top);
    };
    const bogie = ([back, front]) => {
        const middle = (back + front) / 2;

        // The drag brace, back from the leg up to the belly; the leg, its piston pushed in; the beam under it.
        context.strokeStyle = 'rgb(70, 64, 58)';
        context.lineWidth = 2.6;
        context.beginPath();
        context.moveTo(middle - 1, axle - 24);
        context.lineTo(middle - 20, GEAR.belly + 1);
        context.stroke();
        metal(middle, 8, GEAR.belly - 2, axle - 15, 1);
        metal(middle, 5.4, axle - 16, axle - 2, 1.25);
        context.fillStyle = 'rgb(30, 28, 27)';
        context.fillRect(back - 2, axle - 3, front - back + 4, 6);
    };

    for (const [back, front] of GEAR.bogies) {
        for (const x of [back, front]) {
            context.drawImage(far, x - 3 - far.width / 2, axle - 3 - far.height / 2);
        }
    }

    for (const pair of GEAR.bogies) {
        bogie(pair);

        for (const x of pair) {
            context.drawImage(near, x - near.width / 2, axle - near.height / 2);
        }
    }

    return canvas;
}

/** A point of the plane's picture on the ground of a scene, the plane standing on its gear. */
function planePoint({ x, ground, length }, px, py) {
    const scale = length / PLANE.width;

    return {
        x: x + Math.cos(GROUND_PITCH) * (px - PLANE.main[0]) * scale - Math.sin(GROUND_PITCH) * (py - PLANE.main[1]) * scale,
        y: ground + Math.sin(GROUND_PITCH) * (px - PLANE.main[0]) * scale + Math.cos(GROUND_PITCH) * (py - PLANE.main[1]) * scale,
    };
}

/**
 * Where things are on an apron: the plane's open nose (the sill of its main deck, and the cut from the hinge down to the
 * belly), the loader against it (its left end, its ground, and how high its platform rises to reach the sill; it stands
 * a little nearer than the truck, so that its platform, all the way down, is level with the truck's bed), and the truck
 * backed up to it (its left end, the rear end of its box and the floor of the box).
 */
function rigged({ plane, loader, truck }) {
    const { visor } = PLANE;
    const sill = planePoint(plane, visor.x, visor.sill);
    const truckScale = truck.length / TRUCK.width;
    const deck = truck.ground - (TRUCK.ground - TRUCK.deck) * truckScale;
    const loaderScale = loader.length / LOADER.width;
    const loaderGround = deck + (LOADER.ground - LOADER.deck + LOADER_LOW) * loaderScale;
    const loaderX = sill.x + 2 - LOADER.platform.x * loaderScale;
    const rear = loaderX + LOADER.end * loaderScale + 3;

    return {
        sill,
        cut: [planePoint(plane, visor.x, visor.y), planePoint(plane, visor.x, visor.belly)],
        loaderX,
        loaderGround,
        raise: (loaderGround - sill.y) / loaderScale - (LOADER.ground - LOADER.deck),
        rear,
        deck,
        truckX: rear - TRUCK.bed[0] * truckScale,
    };
}

/** A value kept between two bounds, or halfway between them if they cross. */
function clampBetween(value, low, high) {
    return low > high ? (low + high) / 2 : Math.min(Math.max(value, low), high);
}
