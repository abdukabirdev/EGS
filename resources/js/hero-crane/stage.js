import * as THREE from 'three';
import { Glows, createMaterials, svgImage } from './kit.js';
import { containerSize, createContainer } from './container.js';
import { createPortalCrane } from './portal.js';
import { createShip, heroSlot, slot } from './ship.js';
import { createTruck, deck } from './truck.js';
import { createPlane, lipEnd, rampShut, rampSurface } from './plane.js';
import { ROAD_WIDTH, WATER, createPort, quay, roadCurve } from './port.js';
import { createAirport, runway, stand } from './airport.js';
import { createScenery, sky } from './scenery.js';

/**
 * The scroll story of the home page hero: one EGS box on its way by sea, road and air to Tashkent. It is a pure function of
 * the scroll progress (0 to 1), so it plays the same backwards and can jump anywhere. The evening falls over the port and the
 * airfield; the box is in Tashkent at sunrise. It opens high over the port, where the page's zoom into the photo of the
 * Earth ends, and the camera comes down to the sea.
 *
 * 1. Sea: a feeder ship with EGS GROUP along its hull comes in along the quay and berths under the portal cranes.
 * 2. Port: a crane turns over the ship, takes the blue EGS box off the top of a stack, swings it over the quay and sets it on a truck.
 * 3. Road: the truck drives off through the port gate; most of the road is cut out under a time-lapse, and the truck comes
 *    up to the airfield.
 * 4. Air: the freighter waits with its tail to the road and lowers its ramp; the truck backs up under the tail, the box slides
 *    off the trailer into the hold, the truck drives away, the ramp closes and the plane takes off. The screen goes dark.
 * 5. Tashkent: the plane stands at its stand at sunrise; a truck backs up, the box slides out onto its trailer and the truck
 *    drives off. The camera rises high over the town, where the page zooms out to the photo of the Earth.
 *
 * The flight and the landing are still in the timeline (the plane rolls to its stand on them), but cut out of the story:
 * see CUTS.
 */
/**
 * The parts of the timeline that are cut out of the story: they get no scroll, so the story jumps over them. Most of the
 * drive along the road (a time-lapse with a counter of the kilometres covers the jump), and the flight with the landing
 * in Tashkent (the screen is dark): the plane takes off, the screen goes dark, and it stands in Tashkent at sunrise.
 */
export const CUTS = {
    road: [0.292, 0.368],
    flight: [0.662, 0.885],
};

/** How far the truck drives in the time-lapse, as its counter shows it (kilometres). */
const DISTANCE = 1000;

export const phases = {
    steps: [[0.03, 0.14], [0.146, 0.258], [0.264, 0.385], [0.392, CUTS.flight[0]], [CUTS.flight[1], 0.955]],

    arrive: [0, 0.112],
    turn: [0.1306, 0.1611],
    lower: [0.1611, 0.1806],
    lock: [0.1806, 0.1878],
    lift: [0.1878, 0.2056],
    swing: [0.2028, 0.2389],
    set: [0.2389, 0.2539],
    unlock: [0.2539, 0.2583],
    raise: [0.2583, 0.2778],
    drive: [0.264, 0.425],
    open: [0.385, 0.418],
    back: [0.428, 0.456],
    load: [0.462, 0.5],
    release: [0.5, 0.506],
    leave: [0.506, 0.535],
    close: [0.52, 0.548],
    takeoff: [0.548, 0.662],
    dusk: [0.02, 0.655],
    // The flight (cut out, see CUTS): the time of day turns from the evening to the morning at its start.
    globe: [0.662, 0.772],
    landing: [0.772, 0.825],
    rollout: [0.825, 0.885],
    fetch: [0.862, 0.9],
    reopen: [0.875, 0.895],
    reverse: [0.902, 0.914],
    unload: [0.917, 0.94],
    free: [0.94, 0.944],
    away: [0.944, 0.975],
    shut: [0.952, 0.975],
    dawn: [0.772, 0.99],
};

/** Where the ship lies at the berth (its origin, on the waterline amidships), and how far west it starts. */
const BERTH = new THREE.Vector3(1.55, WATER, -12.2);
const ARRIVAL = 240;
const CRANE = new THREE.Vector3(0, 0, quay.craneZ);
/** The crane's pose while it waits for the ship: the boom raised over the land. */
const REST = { slew: 2.45, reach: 21, hook: 25 };
/** The height of the spreader's underside while the box swings over the quay, clear of the stacks on the ship. */
const SAFE = 19.5;
const BOX = containerSize.height;

/** The freighter at its stand, nose east, and where it stops in Tashkent after landing westwards (main gear). */
const PLANE = new THREE.Vector3(stand.x, 0, runway.z);
/** The trailer's deck: the lip of the ramp rests on it, and lifts a little off it to let the truck go. */
const LIP = deck.y;
const LIP_FREE = LIP + 0.45;
/**
 * Where the truck stands, in the plane's own x, when it has backed up under the tail: the end of the lip on the rear bolster
 * of the trailer, just behind the doors of the box. The truck faces away from the plane.
 */
const DOCK = lipEnd(LIP) - 4.45;
/** The middle of the box, in the plane's own x, on the trailer at the dock and stowed in the hold. */
const ON_TRAILER = DOCK - deck.x;
const STOWED = -2;
const ARRIVED = new THREE.Vector3(330 + DOCK, 0, runway.z);
/** The take-off run to lift-off, and the touchdown point and the length of the final approach in Tashkent (metres). */
const LIFTOFF = 750;
const TOUCHDOWN = 1350;
const FINAL = 1400;
const GLIDE = Math.tan(THREE.MathUtils.degToRad(3));

/**
 * How the scroll is shared out along the story, as paces (progress a second at an even scroll): the quiet parts go at the
 * fastest pace, and where the camera moves more than twice as fast as it usually does, the story gets more scroll, up to
 * the slowest pace, so the camera never swings faster than that for the same turn of the wheel.
 */
const MAX_PACE = 1 / 16;
const MIN_PACE = 1 / 90;
const PEAK = 2;
/**
 * The moments to dwell on whatever the camera does, with how much more scroll they get: the crane taking the box off the
 * ship and setting it on the truck, the time-lapse on either side of the cut in the road, the loading of the plane, the
 * screen going dark and light again around the flight, and the unloading in Tashkent.
 */
const DWELL = [
    [phases.turn[0], phases.raise[1], 1.7],
    [CUTS.road[0] - 0.014, CUTS.road[0], 5],
    [CUTS.road[1], CUTS.road[1] + 0.016, 5],
    [phases.back[0], phases.close[1], 1.3],
    [CUTS.flight[0] - 0.016, CUTS.flight[0], 3.5],
    [CUTS.flight[1], CUTS.flight[1] + 0.012, 3.5],
    [phases.reverse[0], phases.away[1], 1.3],
];
/** Whether a progress lies inside one of the cuts (their ends belong to the story). */
const inCut = (progress) => Object.values(CUTS).some(([from, to]) => progress > from && progress < to);

const clamp01 = (value) => Math.min(Math.max(value, 0), 1);
const span = (value, [from, to]) => clamp01((value - from) / (to - from));
const smooth = (t) => t * t * (3 - 2 * t);
const inOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
const outCubic = (t) => 1 - (1 - t) ** 3;
const mix = THREE.MathUtils.lerp;
/** A bump that rises and falls back over a phase: the swing of a load that starts or stops moving. */
const bump = (t) => Math.sin(t * Math.PI) * (1 - t);
/** The angle equal to `angle` (modulo a full turn) nearest to `reference`, so turns between shots take the short way. */
const near = (angle, reference) => angle + Math.round((reference - angle) / (Math.PI * 2)) * Math.PI * 2;

/**
 * What the HTML around the canvas shows at a progress: the panel of each step of the story (with the active step of the rail
 * and how far the story has come), the time-lapse over the cut in the road with its counter of the kilometres, and the dark
 * veil over the cut of the flight. The opening texts and the closing words belong to the zooms into the photo of the Earth
 * before the story and out of it after (see ../hero-crane.js).
 */
export function overlays(progress) {
    const fade = ([from, to]) => smooth(span(progress, [from, from + 0.022])) * (1 - smooth(span(progress, [to - 0.022, to])));
    const first = phases.steps[0][0];
    const last = phases.steps[phases.steps.length - 1][1];
    // Each cut rises before its start and falls after its end: the story jumps over it at full strength.
    const across = ([from, to], rise, fall) => (progress < to
        ? smooth(span(progress, [from - rise, from])) / 2
        : 0.5 + smooth(span(progress, [to, to + fall])) / 2);
    const lapse = across(CUTS.road, 0.014, 0.016);
    const dark = across(CUTS.flight, 0.016, 0.012);

    return {
        steps: phases.steps.map(fade),
        step: phases.steps.findLastIndex(([from]) => progress >= from - 0.01),
        /** How far each step of the rail has played. */
        fills: phases.steps.map((range) => span(progress, range)),
        journey: span(progress, [first, last]),
        blackout: Math.sin(Math.PI * dark),
        warp: Math.sin(Math.PI * lapse),
        distance: DISTANCE * smooth(lapse),
    };
}

/** The progress at which a step of the story is best seen (where the rail jumps to). */
export function stepProgress(index) {
    const [from, to] = phases.steps[index];

    return from + (to - from) * 0.55;
}

/**
 * The times of day the story passes through: the evening at the port (golden hour, sunset, blue hour) and the morning in
 * Tashkent (before sunrise, sunrise, morning). Each has the sky (zenith, haze, the warm band under the sun, the sun), the
 * sunlight, the light of the sky and the ground, how bright the lamps are, how dark it is for the stars and the mountains,
 * and whether the sun is in the west or the east.
 */
const TIMES = [
    { zenith: 0x2a5cb0, horizon: 0xf0c49a, glow: 0xffa45e, sun: 0xfff0d6, sunStrength: 7, elevation: 0.1, light: 0xffc893, lightIntensity: 3.6, lightElevation: 0.42, hemiSky: 0x8fb0e0, hemiGround: 0x7a6048, hemiIntensity: 1.1, lamps: 0.12, exposure: 0.9, night: 0, east: false },
    { zenith: 0x24488f, horizon: 0xeea07c, glow: 0xff7a3a, sun: 0xffbf80, sunStrength: 5, elevation: 0.015, light: 0xffa36c, lightIntensity: 2.6, lightElevation: 0.32, hemiSky: 0x7a90c8, hemiGround: 0x5a4234, hemiIntensity: 1, lamps: 0.6, exposure: 0.95, night: 0.5, east: false },
    { zenith: 0x0c1b42, horizon: 0x40508a, glow: 0xc4603a, sun: 0x000000, sunStrength: 0, elevation: -0.11, light: 0xff9f74, lightIntensity: 0.45, lightElevation: 0.62, hemiSky: 0x5c77bc, hemiGround: 0x241f22, hemiIntensity: 1, lamps: 1, exposure: 1.2, night: 1, east: false },
    { zenith: 0x0f1f4c, horizon: 0x4c5c94, glow: 0xb86a62, sun: 0x000000, sunStrength: 0, elevation: -0.07, light: 0xc9b8ff, lightIntensity: 0.5, lightElevation: 0.6, hemiSky: 0x5a74b8, hemiGround: 0x241f24, hemiIntensity: 1, lamps: 1, exposure: 1.15, night: 0.95, east: true },
    { zenith: 0x2a56a6, horizon: 0xf4b48c, glow: 0xff9050, sun: 0xffc890, sunStrength: 6, elevation: 0.025, light: 0xffad74, lightIntensity: 2.8, lightElevation: 0.3, hemiSky: 0x86a0d8, hemiGround: 0x6a5040, hemiIntensity: 1.05, lamps: 0.5, exposure: 0.95, night: 0.35, east: true },
    { zenith: 0x3366bb, horizon: 0xf2cfaa, glow: 0xffb070, sun: 0xfff0d6, sunStrength: 7, elevation: 0.09, light: 0xffc893, lightIntensity: 3.5, lightElevation: 0.4, hemiSky: 0x8fb0e0, hemiGround: 0x7a6048, hemiIntensity: 1.1, lamps: 0.15, exposure: 0.9, night: 0, east: true },
].map((time) => ({
    ...time,
    zenith: new THREE.Color(time.zenith),
    horizon: new THREE.Color(time.horizon),
    glow: new THREE.Color(time.glow),
    sun: new THREE.Color(time.sun).multiplyScalar(time.sunStrength),
    light: new THREE.Color(time.light),
    hemiSky: new THREE.Color(time.hemiSky),
    hemiGround: new THREE.Color(time.hemiGround),
    sunDirection: sunToward(time.elevation, time.east),
    lightDirection: sunToward(time.lightElevation, time.east),
}));

/** The direction to the sun at an elevation: low in the west, a little towards the sea, in the evening; east-south-east in the morning. */
function sunToward(elevation, east) {
    const azimuth = east ? -0.35 : 0.3;
    const sign = east ? 1 : -1;

    return new THREE.Vector3(sign * Math.cos(elevation) * Math.cos(azimuth), Math.sin(elevation), -Math.cos(elevation) * Math.sin(azimuth)).normalize();
}

/**
 * A way for the truck through points about a metre apart, in parts driven forwards or backing up; positions and headings
 * are looked up by the distance driven.
 *
 * @param {Array<{ points: Array<THREE.Vector2>, reverse?: boolean }>} parts
 */
function createWay(parts) {
    const points = [];
    const distances = [];
    const ranges = [];

    for (const part of parts) {
        const first = points.length;

        part.points.forEach((point, index) => {
            if (index === 0 && points.length) {
                return;
            }

            distances.push(points.length ? distances[distances.length - 1] + point.distanceTo(points[points.length - 1]) : 0);
            points.push(point);
        });

        ranges.push({ from: distances[Math.max(first - 1, 0)], to: distances[distances.length - 1], reverse: !! part.reverse });
    }

    const length = distances[distances.length - 1];
    const a = new THREE.Vector2();
    const b = new THREE.Vector2();

    const at = (distance, target) => {
        const clamped = Math.min(Math.max(distance, 0), length);
        let low = 0;
        let high = distances.length - 1;

        while (high - low > 1) {
            const middle = (low + high) >> 1;

            if (distances[middle] <= clamped) {
                low = middle;
            } else {
                high = middle;
            }
        }

        const t = (clamped - distances[low]) / Math.max(distances[high] - distances[low], 1e-6);

        return target.lerpVectors(points[low], points[high], t);
    };

    return {
        length,
        /** The length of each part. */
        parts: ranges.map(({ from, to }) => to - from),
        /** The position at a distance, and the heading of the truck there (it faces back along a part it backs up). */
        pose(distance, target) {
            const range = ranges.find(({ to }) => distance <= to) ?? ranges[ranges.length - 1];
            at(Math.max(distance - 1.5, range.from), a);
            at(Math.min(distance + 1.5, range.to), b);
            at(distance, target);

            return Math.atan2(-(b.y - a.y), b.x - a.x) + (range.reverse ? Math.PI : 0);
        },
    };
}

/** The right-hand lane of the port road, a point a metre, from the first point east of `fromX` or the last `last` metres. */
function lane({ fromX = -Infinity, last = Infinity } = {}) {
    const points = [];
    const point = new THREE.Vector3();
    const tangent = new THREE.Vector3();
    const samples = Math.round(roadCurve.getLength());
    const offset = ROAD_WIDTH / 4;

    for (let index = Math.max(0, samples - last); index <= samples; index++) {
        roadCurve.getPointAt(index / samples, point);
        roadCurve.getTangentAt(index / samples, tangent);
        const x = point.x - tangent.z * offset;

        if (x >= fromX) {
            points.push(new THREE.Vector2(x, point.z + tangent.x * offset));
        }
    }

    return points;
}

/** A quarter turn from the end of the road (heading south) onto the runway's centreline, to the west (-1) or the east (1). */
function turnOntoRunway(end, toward) {
    const radius = runway.z - end.y;
    const centre = new THREE.Vector2(end.x + toward * radius, end.y);
    const points = [];

    for (let step = 1; step <= 24; step++) {
        const angle = (toward < 0 ? 0 : Math.PI) - toward * (step / 24) * (Math.PI / 2);
        points.push(new THREE.Vector2(centre.x + radius * Math.cos(angle), centre.y + radius * Math.sin(angle)));
    }

    return points;
}

/** A straight line along the runway's centreline, a point a metre. */
function alongRunway(from, to) {
    const count = Math.max(1, Math.ceil(Math.abs(to - from)));

    return Array.from({ length: count + 1 }, (_, index) => new THREE.Vector2(mix(from, to, index / count), runway.z));
}

/**
 * A distance driven over a phase with a shaped speed: the speed is integrated and scaled to the length of the way.
 */
function createDrive([from, to], length, speed) {
    const steps = 1500;
    const table = new Float32Array(steps + 1);

    for (let index = 1; index <= steps; index++) {
        table[index] = table[index - 1] + speed(from + (to - from) * ((index - 0.5) / steps));
    }

    return (progress) => {
        const position = span(progress, [from, to]) * steps;
        const index = Math.min(Math.floor(position), steps - 1);

        return length * mix(table[index], table[index + 1], position - index) / table[steps];
    };
}

/**
 * @param {{ canvas: HTMLCanvasElement, wordmark: SVGSVGElement, mono: string }} options
 */
export async function createStage({ canvas, wordmark, mono }) {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance', stencil: false });
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;

    const scene = new THREE.Scene();
    const fog = new THREE.FogExp2(0xbccbd9, 0.00026);
    scene.fog = fog;

    const camera = new THREE.PerspectiveCamera(32, 1, 0.5, 12000);

    const hemisphere = new THREE.HemisphereLight(0xa3bde3, 0x6d5b48, 1.3);
    const sun = new THREE.DirectionalLight(0xffd5a8, 3);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    sun.shadow.camera.near = 1;
    sun.shadow.camera.far = 1200;
    sun.shadow.bias = -0.0005;
    sun.shadow.normalBias = 0.05;
    scene.add(hemisphere, sun, sun.target);

    // The art painted on the boxes, the ship, the truck, the cranes and the plane comes from the logo of the page.
    await document.fonts?.ready;
    const [wordmarkWhite, letterWhite, wordmarkBlue] = await Promise.all([
        svgImage(wordmark, '#ffffff'),
        svgImage(wordmark, '#ffffff', [1]),
        svgImage(wordmark, '#007aff'),
    ]);
    const art = { wordmark: wordmarkWhite, letter: letterWhite, wordmarkBlue, mono };
    const materials = createMaterials();

    const scenery = createScenery();
    const port = createPort(materials, art);
    const airport = createAirport(materials);
    scene.add(scenery.group, port.group, airport.group);

    const ship = createShip(materials, art);
    scene.add(ship.group);

    const crane = createPortalCrane(materials, art);
    crane.group.position.copy(CRANE);
    scene.add(crane.group);

    const truck = createTruck(materials, art);
    scene.add(truck.group);

    const box = createContainer(materials, art);
    scene.add(box.group);

    const plane = createPlane(materials, art);
    plane.group.position.copy(PLANE);
    scene.add(plane.group);

    // The light of the sky, mirrored by glass and paint; worked out again as the time of day changes it.
    const probe = scenery.probe();
    const generator = new THREE.PMREMGenerator(renderer);
    let environment = null;
    let environmentTime = -1;
    let lowQuality = false;

    const pools = [];
    scene.traverse((object) => {
        if (object.material?.userData?.lightPool) {
            pools.push(object.material);
        }
    });

    // In Tashkent the port and the sea are out of sight; only the road stays.
    const portParts = port.group.children.filter((child) => child !== port.road);
    let inTashkent = null;
    const showTashkent = (value) => {
        if (value === inTashkent) {
            return;
        }

        inTashkent = value;
        portParts.forEach((child) => (child.visible = ! value));
        ship.group.visible = ! value;
        crane.group.visible = ! value;
        scenery.water.visible = ! value;
        scenery.inland.visible = value;
    };

    // --- The fixed points of the story.
    const heroLocal = slot(heroSlot);
    const shipBox = new THREE.Vector3().copy(BERTH).add(heroLocal);

    // The truck's ways: from under the crane along the road, right onto the runway and back up under the plane's tail; in
    // Tashkent down the last of the road, left onto the runway and back up to the plane that stands the other way round.
    const roadOut = lane({ fromX: -deck.x - 0.2 });
    const departTurn = turnOntoRunway(roadOut[roadOut.length - 1], -1);
    const departWay = createWay([
        { points: [...roadOut, ...departTurn] },
        { points: alongRunway(departTurn[departTurn.length - 1].x, PLANE.x + DOCK), reverse: true },
    ]);
    const roadIn = lane({ last: 90 });
    const arriveTurn = turnOntoRunway(roadIn[roadIn.length - 1], 1);
    const arriveWay = createWay([
        { points: [...roadIn, ...arriveTurn] },
        { points: alongRunway(arriveTurn[arriveTurn.length - 1].x, ARRIVED.x - DOCK), reverse: true },
    ]);

    const drivenOut = createDrive(phases.drive, departWay.parts[0], (progress) => smooth(span(progress, [phases.drive[0], phases.drive[0] + 0.026]))
        * (1 - 0.5 * smooth(span(progress, [0.39, 0.405])))
        * (1 - smooth(span(progress, [0.405, phases.drive[1]]))));
    const drivenIn = createDrive(phases.fetch, arriveWay.parts[0], (progress) => (1 - 0.45 * smooth(span(progress, [0.876, 0.886])))
        * (1 - smooth(span(progress, [0.886, phases.fetch[1]]))));

    const along = new THREE.Vector2();

    /** Puts the truck on a way after driving a distance, and turns its wheels. */
    const placeTruck = (way, distance) => {
        const heading = way.pose(distance, along);
        truck.group.position.set(along.x, 0, along.y);
        truck.group.rotation.set(0, heading, 0);
        truck.roll(distance);
    };

    /** Puts the truck on the runway's centreline, driving away from the plane. */
    const driveOff = (x, heading, distance) => {
        truck.group.position.set(x, 0, runway.z);
        truck.group.rotation.set(0, heading, 0);
        truck.roll(distance);
    };

    placeTruck(departWay, 0);
    truck.group.updateMatrixWorld(true);
    const truckBox = truck.group.localToWorld(new THREE.Vector3(deck.x, deck.y, 0));

    /** The slew and the reach that put the hook over a point. */
    const aimAt = (point) => ({
        slew: Math.atan2(-(point.x - CRANE.x), -(point.z - CRANE.z)),
        reach: Math.hypot(point.x - CRANE.x, point.z - CRANE.z),
    });
    const pick = aimAt(shipBox);
    const drop = aimAt(truckBox);
    // The boom swings east, away from the camera, from the ship to the truck.
    drop.slew = near(drop.slew, pick.slew - Math.PI);

    const size = { width: 1, height: 1 };
    const state = { run: 0, altitude: 0, lamps: 0 };
    const spreader = new THREE.Vector3();
    const look = new THREE.Vector3();
    const focus = new THREE.Vector3();
    const lightDirection = new THREE.Vector3();
    let shift = { x: 0, y: 0 };

    const portrait = () => size.width / size.height < 0.8;
    /** Phones see the scene through a wider lens, so a tall, narrow screen still takes it in. */
    const lens = () => (portrait() ? 46 : 32);

    /**
     * The distance at which a subject of the given width and height fills the given shares of the frame.
     */
    const fit = (width, widthShare, height = 0, heightShare = 1) => {
        const aspect = size.width / size.height;
        const tanHalf = Math.tan(THREE.MathUtils.degToRad(lens() / 2));

        return Math.max(width / widthShare / (2 * tanHalf * aspect), height / heightShare / (2 * tanHalf));
    };

    /** A shot from a fixed place: the direction and the distance from the point looked at. */
    const from = (place, target) => {
        const offset = new THREE.Vector3().subVectors(place, target);
        const distance = offset.length();

        return { target, yaw: Math.atan2(offset.x, offset.z), pitch: Math.asin(offset.y / distance), distance };
    };

    const v = (x, y, z) => new THREE.Vector3(x, y, z);

    /**
     * The shots of the story: a point looked at, the direction and distance of the camera from it (yaw from +z towards +x,
     * pitch up from the ground). Between two shots every value is eased, so the camera swings in arcs; the shots follow
     * the ship, the box, the truck and the plane as they move. There are no shots inside the cuts.
     */
    const shots = () => {
        const shipX = ship.group.position.x;
        const boxAt = box.group.getWorldPosition(new THREE.Vector3());
        const truckAt = truck.group.position;
        plane.group.updateWorldMatrix(true, false);
        const planeAt = plane.group.localToWorld(new THREE.Vector3(14, 6, 0));
        const roadside = v(PLANE.x + 650, 4, PLANE.z + 46);
        const tail = ARRIVED.x - DOCK;
        const lift = portrait() ? 0.22 : 0;
        // A phone sees the road from closer, so the truck is not lost in the wide shot.
        const road = portrait() ? 0.6 : 1;

        const list = [
            // 0. High over the port, looking down, where the zoom into the photo of the Earth hands over to the scene.
            { at: 0, target: v(-70, 0, -30), yaw: 3.72, pitch: 1.3, distance: 1100 },
            // 1. The ship comes in along the quay under the cranes, the low sun on its side.
            { at: 0.035, target: v((shipX + 30) / 2, 12, -4), yaw: 3.72, pitch: 0.07, distance: fit(250, 0.66, 60, 0.6) },
            { at: 0.0556, target: v(shipX * 0.6 + 8, 11, -6), yaw: 3.88, pitch: 0.08, distance: fit(175, 0.64, 50, 0.6) },
            { at: 0.1111, target: v(shipX + 6, 10, -8), yaw: 4.18, pitch: 0.09, distance: fit(130, 0.62, 44, 0.55) },
            { at: 0.1361, target: v(2, 11, -7), yaw: 4.5, pitch: 0.12, distance: fit(110, 0.62, 44, 0.55) },
            // 2. The crane turns over the ship, takes the box, swings it over the quay and sets it on the truck. The
            //    camera rises once over the row of cranes, then goes round this one in a steady arc, always the same way
            //    and slowly coming down, so it never stops and turns back.
            { at: 0.1528, target: v(0, 14, -5), yaw: 4.85, pitch: 0.58, distance: fit(84, 0.62, 44, 0.6) },
            { at: 0.18, target: v(0, 14, -4), yaw: 5.12, pitch: 0.48, distance: fit(62, 0.6, 40, 0.62) },
            { at: 0.2, target: v(boxAt.x, boxAt.y + 2, boxAt.z + 1), yaw: 5.3, pitch: 0.42, distance: fit(46, 0.58, 30, 0.58) },
            { at: 0.232, target: v(boxAt.x * 0.6, boxAt.y * 0.6 + 4, boxAt.z * 0.6 + 3), yaw: 5.6, pitch: 0.4, distance: fit(44, 0.6, 30, 0.6) },
            { at: 0.2567, target: v(truckBox.x + 1, 4, truckBox.z - 1), yaw: 5.92, pitch: 0.42, distance: fit(28, 0.58, 14, 0.5) },
            // 3. The road: the camera rises and draws back, and follows the truck from high on the inland side as it drives
            //    out through the gate and along the road; the airfield comes into sight on the right.
            { at: 0.285, target: v(truckAt.x, 3, truckAt.z), yaw: 5.84, pitch: 0.5, distance: fit(60, 0.6, 24, 0.5) },
            { at: 0.375, target: v(mix(truckAt.x, PLANE.x - 30, 0.4), 4, mix(truckAt.z, PLANE.z, 0.4)), yaw: 5.7, pitch: 0.4, distance: fit(150 * road, 0.62, 44, 0.5) },
            // 4. The plane lowers its ramp; the truck turns onto the runway and backs up under the tail; the box slides into
            //    the hold; the truck drives off, the ramp closes, the plane takes off and climbs away into the dusk.
            //    The close shots look from behind the tail on the south side, past the wing, into the open hold.
            { at: 0.395, target: v(PLANE.x - 18, 6, PLANE.z - 8), yaw: -0.6, pitch: 0.16, distance: fit(120, 0.62, 30, 0.5) },
            { at: 0.425, target: v(PLANE.x - 40, 3.5, PLANE.z), yaw: -0.95, pitch: 0.14, distance: fit(60, 0.6, 18, 0.5) },
            { at: 0.456, target: v(PLANE.x - 27, 3, PLANE.z), yaw: -0.85, pitch: 0.16, distance: fit(36, 0.6, 12, 0.5) },
            { at: 0.48, target: v(PLANE.x - 22, 2.6, PLANE.z), yaw: -0.8, pitch: 0.17, distance: fit(30, 0.58, 10, 0.5) },
            { at: 0.505, target: v(PLANE.x - 28, 3.5, PLANE.z), yaw: -0.95, pitch: 0.14, distance: fit(44, 0.6, 16, 0.5) },
            { at: 0.535, target: v(PLANE.x - 8, 7, PLANE.z), yaw: 0.9, pitch: 0.12, distance: fit(95, 0.62, 30, 0.5) },
            { at: 0.548, ...from(v(PLANE.x + 120, 6, PLANE.z + 70), planeAt) },
            { at: 0.585, ...from(roadside, planeAt) },
            { at: 0.62, ...from(roadside.clone().add(v(10, 2, 0)), planeAt) },
            { at: 0.645, ...from(roadside.clone().add(v(-20, 20, 20)), planeAt) },
            { at: 0.662, ...from(roadside.clone().add(v(-30, 30, 30)), planeAt) },
            // 5. Tashkent at sunrise, after the dark cut: the plane at its stand; a truck backs up to it, the box slides out
            //    onto the trailer and the truck drives off. A phone sees the plane from a little higher.
            { at: CUTS.flight[1], target: v(ARRIVED.x + 10, 5, ARRIVED.z), yaw: 0.75, pitch: 0.12 + lift, distance: fit(95, 0.62, 30, 0.5) },
            //    The close shots look from behind the tail on the south side, past the wing, into the open hold.
            { at: 0.9, target: v(tail + 6, 3.5, ARRIVED.z), yaw: 0.95, pitch: 0.14, distance: fit(58, 0.6, 18, 0.5) },
            { at: 0.914, target: v(tail - 3, 3, ARRIVED.z), yaw: 0.85, pitch: 0.16, distance: fit(36, 0.6, 12, 0.5) },
            { at: 0.93, target: v(tail - 8, 2.6, ARRIVED.z), yaw: 0.8, pitch: 0.17, distance: fit(30, 0.58, 10, 0.5) },
            { at: 0.948, target: v(tail + 2, 4, ARRIVED.z), yaw: 1.0, pitch: 0.12, distance: fit(46, 0.6, 16, 0.5) },
            { at: 0.975, target: v(tail, 8, ARRIVED.z + 2), yaw: 2.15, pitch: 0.1, distance: fit(130, 0.62, 40, 0.5) },
            //    Then it rises high over the airfield and the town, where the page's zoom out to the photo of the Earth
            //    takes over.
            { at: 1, target: v(tail + 120, 0, ARRIVED.z + 60), yaw: 2.25, pitch: 1.25, distance: 1000 },
        ];

        for (let index = 1; index < list.length; index++) {
            list[index].yaw = near(list[index].yaw, list[index - 1].yaw);
        }

        return list;
    };

    /**
     * A value between two shots on a smooth curve through all of them (a monotone cubic): the camera flows through a shot
     * without stopping, unless the value turns back there, and never overshoots a shot. It comes to rest at the first and
     * the last shot and on both sides of the cuts.
     */
    const curve = (list, index, progress, value) => {
        const knot = (at) => list[THREE.MathUtils.clamp(at, 0, list.length - 1)];
        const crossesCut = (a, b) => Object.values(CUTS).some(([from, to]) => a.at <= from && b.at >= to);
        const slope = (at) => {
            const a = knot(at);
            const b = knot(at + 1);

            return a === b || crossesCut(a, b) ? null : (value(b) - value(a)) / (b.at - a.at);
        };
        const tangent = (at) => {
            const before = at > 0 ? slope(at - 1) : null;
            const after = at < list.length - 1 ? slope(at) : null;

            if (before === null || after === null || before * after <= 0) {
                return 0;
            }

            const h0 = knot(at).at - knot(at - 1).at;
            const h1 = knot(at + 1).at - knot(at).at;
            const w0 = 2 * h1 + h0;
            const w1 = h1 + 2 * h0;

            return (w0 + w1) / (w0 / before + w1 / after);
        };

        const a = knot(index);
        const b = knot(index + 1);

        if (a === b) {
            return value(a);
        }

        const h = b.at - a.at;
        const t = clamp01((progress - a.at) / h);
        const t2 = t * t;
        const t3 = t2 * t;

        return (2 * t3 - 3 * t2 + 1) * value(a) + (t3 - 2 * t2 + t) * h * tangent(index)
            + (-2 * t3 + 3 * t2) * value(b) + (t3 - t2) * h * tangent(index + 1);
    };

    const aim = (progress) => {
        const list = shots();
        let index = list.findIndex((shot) => shot.at > progress) - 1;

        if (index < 0) {
            index = progress <= 0 ? 0 : list.length - 2;
        }

        const at = (value) => curve(list, index, progress, value);
        const yaw = at((shot) => shot.yaw);
        const pitch = at((shot) => shot.pitch);
        // The distance changes by ratio, so a move from metres to hundreds of metres keeps an even pace.
        const distance = Math.exp(at((shot) => Math.log(shot.distance)));

        look.set(at((shot) => shot.target.x), at((shot) => shot.target.y), at((shot) => shot.target.z));
        camera.position.set(
            look.x + Math.sin(yaw) * Math.cos(pitch) * distance,
            Math.max(look.y + Math.sin(pitch) * distance, inTashkent ? 1.5 : WATER + 1.5),
            look.z + Math.cos(yaw) * Math.cos(pitch) * distance,
        );
        camera.lookAt(look);
        camera.fov = lens();
        camera.near = THREE.MathUtils.clamp(distance * 0.02, 0.3, 20);
        camera.far = 12000;
        camera.updateProjectionMatrix();

        // The subject sits beside the panel of texts: right of the middle on wide screens, above it on phones.
        camera.projectionMatrix.elements[8] = -shift.x;
        camera.projectionMatrix.elements[9] = -shift.y;
        camera.projectionMatrixInverse.copy(camera.projectionMatrix).invert();

        return distance;
    };

    /**
     * The time of day: 0 to 2 the evening at the port (golden hour, sunset, blue hour), 3 to 5 the morning in Tashkent
     * (before sunrise, sunrise, morning). The sky, the sun and its light, the haze, the lamps and the stars follow it.
     */
    const setTime = (time) => {
        const index = THREE.MathUtils.clamp(Math.floor(time), 0, TIMES.length - 2);
        const a = TIMES[index];
        const b = TIMES[index + 1];
        const t = clamp01(time - index);
        const between = (key) => mix(a[key], b[key], t);

        sky.skyZenith.value.lerpColors(a.zenith, b.zenith, t);
        sky.skyHorizon.value.lerpColors(a.horizon, b.horizon, t);
        sky.skyGlow.value.lerpColors(a.glow, b.glow, t);
        sky.skySun.value.lerpColors(a.sun, b.sun, t);
        fog.color.copy(sky.skyHorizon.value);
        sky.sunDirection.value.lerpVectors(a.sunDirection, b.sunDirection, t).normalize();
        lightDirection.lerpVectors(a.lightDirection, b.lightDirection, t).normalize();

        sun.color.lerpColors(a.light, b.light, t);
        sun.intensity = between('lightIntensity');
        hemisphere.color.lerpColors(a.hemiSky, b.hemiSky, t);
        hemisphere.groundColor.lerpColors(a.hemiGround, b.hemiGround, t);
        // Without the light probe on a slow card, the light of the sky makes up for its soft light.
        hemisphere.intensity = between('hemiIntensity') * (lowQuality ? 1.7 : 1);
        renderer.toneMappingExposure = between('exposure');

        const lamps = between('lamps');
        materials.lamp.emissiveIntensity = 0.5 + 2.2 * lamps;
        materials.floodlight.emissiveIntensity = 0.4 + 2.8 * lamps;
        materials.cabin.emissiveIntensity = 0.15 + 1.1 * lamps;
        ship.windows.emissiveIntensity = 0.1 + 1.3 * lamps;
        scenery.windows.emissiveIntensity = 0.05 + 1.5 * lamps;

        for (const material of pools) {
            material.opacity = 0.55 * lamps;
        }

        state.lamps = lamps;
        state.night = between('night');

        // The light probe follows the sky in small steps; working it out takes a few milliseconds.
        if (! lowQuality && Math.abs(time - environmentTime) > 0.08) {
            const next = generator.fromScene(probe, 0, 0.1, 1000, { size: 128 });
            scene.environment = next.texture;
            environment?.dispose();
            environment = next;
            environmentTime = time;
        }

        scene.environmentIntensity = mix(0.85, 0.5, state.night);
    };

    /** The time of day at a progress (see setTime). */
    const timeAt = (progress) => (progress < phases.globe[0]
        ? 2 * smooth(span(progress, phases.dusk))
        : 3 + 2 * smooth(span(progress, phases.dawn)));

    /** Where the box slides between the trailer and the hold, in the plane's own space; it tilts up the ramp. */
    const slide = (x) => {
        const front = rampSurface(x + containerSize.length / 2, LIP);
        const rear = rampSurface(x - containerSize.length / 2, LIP);
        box.group.position.set(x, (front + rear) / 2, 0);
        box.group.rotation.set(0, Math.PI, -Math.atan2(front - rear, containerSize.length));
    };

    const carry = (parent) => {
        if (box.group.parent !== parent) {
            parent.add(box.group);
        }
    };

    const place = (progress, time) => {
        const tashkent = progress >= phases.globe[1];
        showTashkent(tashkent);

        // --- 1. The ship slows down as it comes alongside.
        ship.group.position.copy(BERTH).setX(BERTH.x - ARRIVAL * (1 - outCubic(span(progress, phases.arrive))));

        // --- 2. The crane: over the ship, down onto the box, up, round to the truck, down, and up again.
        const turn = inOut(span(progress, phases.turn));
        const swing = inOut(span(progress, phases.swing));
        crane.setSlew(mix(mix(REST.slew, pick.slew, turn), drop.slew, swing));
        crane.setReach(mix(mix(REST.reach, pick.reach, turn), drop.reach, swing));

        const onShip = shipBox.y + BOX;
        const onTruck = truckBox.y + BOX;
        let hook;

        if (progress < phases.lower[0]) {
            hook = mix(REST.hook, onShip + 4, turn);
        } else if (progress < phases.lift[0]) {
            hook = mix(onShip + 4, onShip, inOut(span(progress, phases.lower)));
        } else if (progress < phases.set[0]) {
            hook = mix(onShip, SAFE, inOut(span(progress, phases.lift)));
        } else if (progress < phases.raise[0]) {
            // Down at a steady pace, then slowly the last few centimetres onto the trailer.
            const set = span(progress, phases.set);
            hook = mix(SAFE, onTruck, set < 0.8 ? inOut(set / 0.8) * 0.96 : 0.96 + 0.04 * outCubic((set - 0.8) / 0.2));
        } else {
            hook = mix(onTruck, 13, inOut(span(progress, phases.raise)));
        }

        // The load lags behind as the crane starts to swing, and swings out a little as it turns.
        const loaded = progress >= phases.lift[0] && progress < phases.unlock[0];
        const lag = loaded ? -0.7 * bump(span(progress, phases.swing)) + 0.3 * bump(span(progress, [phases.swing[1] - 0.012, phases.swing[1] + 0.03])) : 0;
        const out = loaded ? 0.35 * Math.sin(Math.PI * span(progress, phases.swing)) : 0;
        crane.setHook(hook, out, lag);
        crane.setLock(smooth(span(progress, phases.lock)) * (1 - smooth(span(progress, phases.unlock))));

        // --- 3. and 4. The plane at its stand, the ramp, the run, the lift-off and the climb.
        let lip;
        let landingLights;

        if (! tashkent) {
            const takeoff = span(progress, phases.takeoff);
            // Rolling faster and faster to the lift-off, then climbing away at a steady speed.
            const run = takeoff < 0.62 ? LIFTOFF * (takeoff / 0.62) ** 2 : LIFTOFF + (2 * LIFTOFF / 0.62) * (takeoff - 0.62);
            const climb = Math.max(run - LIFTOFF, 0);
            const altitude = 0.14 * (climb - 60 * (1 - Math.exp(-climb / 60)));
            plane.group.position.set(PLANE.x + run, altitude, PLANE.z);
            plane.group.rotation.set(0, 0, 0.14 * smooth(span(run, [LIFTOFF - 120, LIFTOFF + 40])) - 0.04 * smooth(span(run, [LIFTOFF + 200, LIFTOFF + 600])));
            plane.setGear(altitude < 25);
            state.run = run;
            state.altitude = altitude;
            landingLights = progress > phases.close[0];

            if (progress < phases.release[0]) {
                lip = mix(rampShut, LIP, inOut(span(progress, phases.open)));
            } else if (progress < phases.close[0]) {
                lip = mix(LIP, LIP_FREE, inOut(span(progress, phases.release)));
            } else {
                lip = mix(LIP_FREE, rampShut, inOut(span(progress, phases.close)));
            }
        } else {
            // The final approach down the glide slope from the east, the flare, the touchdown and the roll to the stand.
            let x;
            let pitch;

            if (progress < phases.rollout[0]) {
                x = TOUCHDOWN + FINAL * (1 - span(progress, phases.landing));
                pitch = 0.04 + 0.04 * smooth(span(x, [TOUCHDOWN + 160, TOUCHDOWN]));
            } else {
                // Braking from the speed of the approach to a stop: a cubic that starts with the approach's speed.
                const r = span(progress, phases.rollout);
                const length = TOUCHDOWN - ARRIVED.x;
                const start = FINAL / (phases.landing[1] - phases.landing[0]) * (phases.rollout[1] - phases.rollout[0]);
                const a = start - 2 * length;
                const b = 3 * length - 2 * start;
                x = TOUCHDOWN - (a * r ** 3 + b * r ** 2 + start * r);
                pitch = 0.08 * (1 - smooth(span(r, [0, 0.12])));
            }

            const above = x - TOUCHDOWN;
            const altitude = above > 120 ? GLIDE * (above - 60) : above > 0 ? GLIDE * above * above / 240 : 0;
            plane.group.position.set(x, altitude, ARRIVED.z);
            plane.group.rotation.set(0, Math.PI, pitch);
            plane.setGear(true);
            state.altitude = altitude;
            landingLights = progress < phases.fetch[1];

            if (progress < phases.free[0]) {
                lip = mix(rampShut, LIP, inOut(span(progress, phases.reopen)));
            } else if (progress < phases.shut[0]) {
                lip = mix(LIP, LIP_FREE, inOut(span(progress, phases.free)));
            } else {
                lip = mix(LIP_FREE, rampShut, inOut(span(progress, phases.shut)));
            }
        }

        plane.setRamp(lip);
        plane.setLights(time, landingLights);

        // --- The truck: under the crane, along the road, backing up to the plane and driving off; in Tashkent another one.
        if (! tashkent) {
            if (progress < phases.leave[0]) {
                const distance = progress < phases.back[0]
                    ? drivenOut(progress)
                    : departWay.parts[0] + departWay.parts[1] * inOut(span(progress, phases.back));
                placeTruck(departWay, distance);
            } else {
                const gone = 170 * span(progress, phases.leave) ** 2;
                driveOff(PLANE.x + DOCK - gone, Math.PI, departWay.length + gone);
            }

            truck.group.visible = progress < phases.leave[1];
        } else {
            if (progress < phases.away[0]) {
                const distance = progress < phases.reverse[0]
                    ? drivenIn(progress)
                    : arriveWay.parts[0] + arriveWay.parts[1] * inOut(span(progress, phases.reverse));
                placeTruck(arriveWay, distance);
            } else {
                const gone = 170 * span(progress, phases.away) ** 2;
                driveOff(ARRIVED.x - DOCK + gone, 0, arriveWay.length + gone);
            }

            truck.group.visible = progress >= phases.fetch[0];
        }

        // --- The box: on the ship, under the spreader, on the trailer, into the hold, out of it in Tashkent, on a trailer.
        box.group.visible = true;

        if (progress < phases.lift[0]) {
            carry(scene);
            box.group.position.copy(ship.group.position).add(heroLocal);
            box.group.rotation.set(0, pick.slew + Math.PI, 0);
        } else if (progress < phases.unlock[0]) {
            carry(scene);
            crane.hook(spreader);
            box.group.position.set(spreader.x, spreader.y - BOX, spreader.z);
            box.group.rotation.set(0, crane.slew + Math.PI, 0);
        } else if (progress < phases.load[0] || (tashkent && progress >= phases.unload[1])) {
            carry(truck.group);
            box.group.position.set(deck.x, deck.y, 0);
            box.group.rotation.set(0, 0, 0);
        } else {
            carry(plane.group);
            const loading = tashkent ? 1 - inOut(span(progress, phases.unload)) : inOut(span(progress, phases.load));
            slide(mix(ON_TRAILER, STOWED, loading));
            // Out of sight while the ramp is shut.
            box.group.visible = lip < rampShut - 0.01;
        }
    };

    const render = (progress, time) => {
        setTime(timeAt(progress));
        place(progress, time);
        const distance = aim(progress);

        scenery.update(camera, time, state.night, fog.color);
        Glows.update(camera, renderer.domElement.height, 0.25 + 0.75 * state.lamps, 0.0008);

        // The sunlight and its shadows cover what the camera looks at.
        focus.copy(look);
        const reach = THREE.MathUtils.clamp(distance * 0.6, 24, 140);
        const shadow = sun.shadow.camera;
        shadow.left = -reach;
        shadow.right = reach;
        shadow.top = reach;
        shadow.bottom = -reach;
        shadow.updateProjectionMatrix();
        sun.position.copy(focus).addScaledVector(lightDirection, 500);
        sun.target.position.copy(focus);

        renderer.render(scene, camera);
    };

    // --- How much scroll each point of the story gets: more where the camera swings or travels far, so no move is abrupt.
    const SAMPLES = 1000;
    let paces = new Float32Array(SAMPLES + 1).fill(MAX_PACE);
    /** The share of the scroll (0 to 1) at which each sample of the story is reached. */
    let scrollTable = Float32Array.from({ length: SAMPLES + 1 }, (_, index) => index / SAMPLES);

    const measurePaces = () => {
        const speeds = new Float32Array(SAMPLES + 1);
        const position = new THREE.Vector3();
        const direction = new THREE.Vector3();
        const lastPosition = new THREE.Vector3();
        const lastDirection = new THREE.Vector3();
        let lastDistance = 1;

        for (let index = 0; index <= SAMPLES; index++) {
            const progress = index / SAMPLES;
            place(progress, 0);
            aim(progress);
            position.copy(camera.position);
            direction.subVectors(look, camera.position);
            const distance = direction.length();
            direction.normalize();

            // Inside a cut and across it the camera jumps: those samples keep the speed before the cut.
            if (index && ! inCut(progress) && ! inCut((index - 1) / SAMPLES) && ! Object.values(CUTS).some(([from, to]) => (index - 1) / SAMPLES <= from && progress >= to)) {
                const turn = Math.acos(THREE.MathUtils.clamp(direction.dot(lastDirection), -1, 1));
                const travel = position.distanceTo(lastPosition) / Math.max(distance, 1e-3);
                const zoom = Math.abs(Math.log(distance / lastDistance));
                speeds[index] = (turn + 0.3 * travel + 0.5 * zoom) * SAMPLES;
            } else {
                speeds[index] = index ? speeds[index - 1] : 0;
            }

            lastPosition.copy(position);
            lastDirection.copy(direction);
            lastDistance = distance;
        }

        // The camera's usual speed is the median over the story; at the fastest pace it may move at twice that.
        const usual = Array.from(speeds).sort((a, b) => a - b)[SAMPLES >> 1];
        const view = usual * MAX_PACE * PEAK;

        // The slowest pace near each point, then smoothed, so the story eases into the slow parts.
        const raw = Array.from(speeds, (speed) => THREE.MathUtils.clamp(view / Math.max(speed, 1e-6), MIN_PACE, MAX_PACE));
        const slowest = raw.map((_, index) => Math.min(...raw.slice(Math.max(0, index - 8), index + 9)));
        paces = Float32Array.from(slowest, (_, index) => {
            const window = slowest.slice(Math.max(0, index - 10), index + 11);

            return window.reduce((sum, value) => sum + value, 0) / window.length;
        });

        // Each stretch of the story gets scroll in proportion to the time it takes at its pace, more where it dwells, and
        // none inside the cuts.
        const weight = (index) => {
            const progress = index / SAMPLES;
            const dwell = DWELL.find(([from, to]) => progress >= from && progress <= to);

            return inCut(progress) ? 0 : (dwell ? dwell[2] : 1) / paces[index];
        };
        const table = new Float32Array(SAMPLES + 1);

        for (let index = 1; index <= SAMPLES; index++) {
            table[index] = table[index - 1] + (weight(index - 1) + weight(index)) / 2;
        }

        scrollTable = table.map((value) => value / table[SAMPLES]);
    };

    /** Draws a few frames of a progress and waits for each, in milliseconds a frame. */
    const benchmark = (progress) => {
        const gl = renderer.getContext();
        const pixel = new Uint8Array(4);
        const wait = () => gl.readPixels(0, 0, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, pixel);
        render(progress, 0);
        wait();
        const started = performance.now();

        for (let index = 1; index <= 3; index++) {
            render(progress, index / 30);
            wait();
        }

        return (performance.now() - started) / 3;
    };

    return {
        renderer,

        resize(width, height, pixelRatio) {
            size.width = Math.max(width, 1);
            size.height = Math.max(height, 1);
            renderer.setPixelRatio(pixelRatio);
            renderer.setSize(size.width, size.height, false);
            camera.aspect = size.width / size.height;
            const aspect = camera.aspect;
            shift = aspect >= 1.15 ? { x: 0.2, y: 0.02 } : aspect >= 0.8 ? { x: 0.08, y: 0.14 } : { x: 0, y: 0.3 };
        },

        /** Compiles the shaders before the first frame, so the story does not stutter when it starts, and shares out the scroll. */
        async prepare(progress) {
            measurePaces();
            place(progress, 0);
            setTime(timeAt(progress));
            aim(progress);
            await renderer.compileAsync(scene, camera);
        },

        /**
         * How long a frame takes on this device, in milliseconds: the heaviest views of the port and the airfield, drawn at
         * the current resolution and waited for.
         */
        benchmark() {
            return Math.max(benchmark(0.3), benchmark(0.48));
        },

        /**
         * For a slow graphics card: no shadows and no light probe, whose soft light and reflections cost the most to draw.
         * The shaders are built again without them before the next frame.
         */
        async setLowQuality(low) {
            if (low === lowQuality) {
                return;
            }

            lowQuality = low;
            renderer.shadowMap.enabled = ! low;
            environment?.dispose();
            environment = null;
            environmentTime = -1;
            scene.environment = null;
            scene.traverse((object) => {
                for (const material of [object.material].flat().filter(Boolean)) {
                    material.needsUpdate = true;
                }
            });
            await renderer.compileAsync(scene, camera);
        },

        /** The progress of the story at a share of its scroll (0 to 1). */
        progressAt(scroll) {
            const value = clamp01(scroll);
            let low = 0;
            let high = SAMPLES;

            while (high - low > 1) {
                const middle = (low + high) >> 1;

                if (scrollTable[middle] <= value) {
                    low = middle;
                } else {
                    high = middle;
                }
            }

            const stretch = scrollTable[high] - scrollTable[low];

            return (low + (stretch > 0 ? (value - scrollTable[low]) / stretch : 0)) / SAMPLES;
        },

        /** The share of the scroll (0 to 1) at which the story reaches a progress. */
        scrollAt(progress) {
            const position = clamp01(progress) * SAMPLES;
            const index = Math.min(Math.floor(position), SAMPLES - 1);

            return mix(scrollTable[index], scrollTable[index + 1], position - index);
        },

        /** How long the whole story takes at its fastest, in seconds. */
        shortest() {
            return paces.reduce((sum, pace) => sum + 1 / SAMPLES / pace, 0);
        },

        render(progress, time) {
            render(clamp01(progress), time);
        },

        dispose() {
            scene.traverse((object) => {
                object.geometry?.dispose();

                for (const material of [object.material].flat().filter(Boolean)) {
                    for (const value of Object.values(material)) {
                        if (value?.isTexture) {
                            value.dispose();
                        }
                    }

                    material.dispose();
                }
            });
            environment?.dispose();
            generator.dispose();
            renderer.dispose();
        },
    };
}
