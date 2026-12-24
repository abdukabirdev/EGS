import gsap from 'gsap';
import { BOX, DECK, PITCH } from './measures.js';

/**
 * The way of the box, as a function of the scroll. The unit of time is one screen of scroll.
 *
 * Every move is written with both its ends, so the story can be asked for any moment in any order: a cut between two
 * sections shows the last frame of the old one and the first of the new one at the same time.
 */

/** The heights of the sections in screens; the last one ends with a screen that does not scroll. */
export const LEGS = { start: 1.45, fura: 2.5, konteyner: 2.7, vagon: 4.1, samolet: 3.1, dogovor: 2 };

export const END = Object.values(LEGS).reduce((sum, length) => sum + length, 0) - 1;

/** Where the menu stops in each section: the moment its picture is complete. */
export const STOPS = { start: 0, fura: 1.98, konteyner: 5.32, vagon: 8.86, samolet: 12.86, dogovor: END };

/** The machine cuts: when they run, what they bring and, for a jump of the world, the frame they leave. */
export const CUTS = [
    { mode: 'ribs', from: 3.8, to: 4.36, leaves: 3.7999 },
    { mode: 'prisms', from: 6.36, to: 6.9, picture: 'rail' },
    { mode: 'board', from: 10.78, to: 11.34, picture: 'air' },
];

/** When the train sets off across the first picture. */
export const TRAIN = 7.48;

/** The pictures between the cuts and the next live scene. The first one ends behind the first box of the train. */
export const PICTURES = [
    { picture: 'rail', from: 6.9, to: 7.62 },
    { picture: 'air', from: 11.34, to: 12.16 },
];

/** The colour of the room behind the scene, in the order of the way. */
export const ROOMS = [
    { room: 'blue', from: -1, tone: 'light', shade: '#0a1a52' },
    { room: 'steppe', from: 1.3, tone: 'dark', shade: '#5a3305' },
    { room: 'white', from: 3.8, tone: 'dark', shade: '#26303d' },
    { room: 'rust', from: 6.9, tone: 'light', shade: '#3a0d04' },
    { room: 'dusk', from: 12.16, tone: 'light', shade: '#000000' },
    { room: 'paper', from: 13.82, tone: 'dark', shade: '#26303d' },
];

/** The first screen of the timeline sets the stage before the scroll begins. */
export const LEAD = 1;

/** The hero hangs this high over the road; half-way down the blue wall ends and the steppe begins. */
const SKY = 25;
export const HORIZON = 12.6;

const RAD = Math.PI / 180;

/** The distance at which `width` metres fill the window with a horizontal angle of `fov` degrees. */
const back = (width, fov) => width / 2 / Math.tan((fov * RAD) / 2);

/**
 * @param {ReturnType<import('./world.js').createState>} state
 * @param {{ width: number, height: number }} size the window, in pixels
 */
export function createStory(state, { width, height }) {
    const unit = width / 1512;
    // The layout is drawn for a window 860 px high. In a lower one the scenes step back, clear of the words.
    const tall = height / unit;
    const low = gsap.utils.clamp(1, 1.3, 860 / tall);
    const timeline = gsap.timeline({ paused: true, defaults: { immediateRender: false } });
    const known = new Map();

    /** Move the values of a part of the state from where they were to `to`. */
    const move = (part, at, length, to, ease = 'power2.inOut') => {
        const object = part ? state[part] : state;
        const last = known.get(object) ?? known.set(object, { ...object }).get(object);
        const from = {};

        for (const key of Object.keys(to)) {
            from[key] = last[key];
            last[key] = to[key];
        }

        timeline.fromTo(object, from, { ...to, duration: length, ease }, at + LEAD);
    };
    const set = (part, at, to) => move(part, at, 0.0001, to, 'none');

    /** The height of the camera's target at which the ground is `rise` layout pixels over the bottom of the window. */
    const ground = (rise, view) => (height / 2 - rise * unit) / (width / view);

    // ---- The start: the crane lets the box down on the truck -------------------------------------------------------

    const hero = { view: 20.6 * low, fov: 28 };
    set('cam', -LEAD, { az: 0, el: 5, fov: hero.fov, dist: back(hero.view, hero.fov), x: 0.15, y: SKY + 2.1, z: 0, sx: 0, sy: 0 });
    set('box', -LEAD, { y: SKY, yaw: 28, sway: 1 });
    set('light', -LEAD, { az: -34, el: 48, power: 2.7, shade: 0.34 });
    move('cam', 0, 0.4, { el: 3.5 }, 'sine.inOut');

    const road = { view: 19.4 * low, fov: 28 };
    move('box', 0.22, 1.06, { y: DECK.truck + 0.35, yaw: 0 }, 'sine.inOut');
    move('box', 1.28, 0.1, { y: DECK.truck, sway: 0 }, 'power2.in');
    move('truck', 1.36, 0.05, { dip: 1 }, 'power1.out');
    move('truck', 1.41, 0.24, { dip: 0 }, 'elastic.out(1, 0.45)');
    move('cam', 0.22, 1.1, { x: 1.6, y: ground(172, road.view), dist: back(road.view, road.fov), el: 3 }, 'sine.inOut');

    // ---- The truck ------------------------------------------------------------------------------------------------

    move('crane', 1.42, 0.42, { lift: 13 }, 'power2.in');
    set('crane', 1.85, { on: 0 });
    move('truck', 1.66, 1.9, { run: 150 }, 'power1.inOut');
    move('cam', 2.22, 0.66, { az: 121, el: 3.4, x: 7.4, y: 2.0, z: 0, dist: 12.6, fov: 42, sx: 0.3 }, 'power2.inOut');
    move('light', 2.22, 0.66, { az: -58, el: 40 }, 'power2.inOut');
    move('cam', 2.88, 0.42, { az: 126, dist: 12.1 }, 'none');
    // To the far wall of the box, until its ribs fill the window: twelve of them, as many as the slats of the cut.
    move('cam', 3.3, 0.5, { az: 180, el: 0, x: -4.05, y: DECK.truck + 1.22, z: -BOX.width / 2, dist: back(3.39, 30), fov: 30, sx: 0 }, 'power2.inOut');
    move('light', 3.3, 0.5, { az: -38, el: 34 }, 'power2.inOut');
    move('truck', 3.56, 0.24, { run: 168 }, 'power1.out');

    // ---- The box --------------------------------------------------------------------------------------------------

    const room = 3.8;
    set('truck', room, { on: 0 });
    set('box', room, { y: 0, yaw: 58 });
    set('cam', room, { az: 0, el: 15, x: 0, y: 1.6, z: 0, fov: 28, dist: back(17, 28), sy: 0 });
    set('light', room, { az: -40, el: 52, power: 2.5, shade: 0.26 });
    move('box', room, 0.95, { yaw: 27 }, 'power2.out');
    move('cam', room + 0.1, 0.95, { el: 23, dist: back(24 * low, 28), y: 1.7, sx: 0.06, sy: -0.16 }, 'power2.inOut');
    move('open', 4.42, 0.4, { doors: 1 }, 'power2.inOut');
    move('open', 4.46, 0.5, { roof: 1 }, 'power3.out');
    move('open', 4.52, 0.44, { near: 1 }, 'bounce.out');
    move('open', 4.66, 0.62, { letters: 1 }, 'none');
    move(null, 4.92, 0.4, { dims: 1 }, 'power2.inOut');

    move(null, 5.72, 0.12, { dims: 0 }, 'none');
    move('open', 5.76, 0.26, { near: 0 }, 'power2.in');
    move('open', 5.8, 0.26, { roof: 0 }, 'power2.in');
    move('open', 5.84, 0.26, { doors: 0 }, 'power3.in');
    set('open', 6.1, { letters: 0 });
    move('cam', 5.72, 0.42, { el: 9, dist: back(20.6, 28), y: 2.7, sx: 0, sy: 0 }, 'power2.inOut');
    set('crane', 5.9, { on: 1, lift: 14 });
    move('crane', 5.92, 0.26, { lift: 0 }, 'power2.out');
    move('box', 6.2, 0.7, { y: 7.4, yaw: 16 }, 'power2.in');
    move('box', 6.2, 0.1, { sway: 0.6 }, 'none');

    // ---- The wagon ------------------------------------------------------------------------------------------------

    const rails = 6.9;
    const close = { view: 4.3, fov: 30 };
    // The box ends under the texts on top: 256 px from the edge, with the rails 278 px over the bottom.
    const far = { view: gsap.utils.clamp(24, 34, (4.2 * 1512) / Math.max(1, tall - 278 - 256)), fov: 26 };
    set('crane', rails, { on: 0, lift: 14 });
    // One box goes past, then the blue one comes. More of them would flash in front of the picture.
    const away = -1.55 * PITCH;
    set('train', rails, { on: 1, x: away });
    set('box', rails, { y: DECK.wagon, yaw: 0, sway: 0, z: 0, x: away });
    set('cam', rails, { az: 0, el: 0, x: 0, y: DECK.wagon + 1.42, z: BOX.width / 2, dist: back(close.view, close.fov), fov: close.fov, sy: 0 });
    set('light', rails, { az: -34, el: 42, power: 2.6, shade: 0.36 });
    move('train', TRAIN, 1.04, { x: 0 }, 'power2.out');
    move('box', TRAIN, 1.04, { x: 0 }, 'power2.out');
    move('cam', 7.74, 0.78, { y: ground(278, far.view), dist: back(far.view, far.fov), fov: far.fov, el: 1.6, z: 0 }, 'power2.inOut');
    move('train', 7.9, 1.9, { run: 118 }, 'power1.inOut');
    move('cam', 9.06, 0.5, { az: 31, el: 6, x: 7.25, y: 0.92, z: 1, dist: 7.6, fov: 40, sx: 0.16 }, 'power2.inOut');
    move('cam', 9.56, 0.2, { az: 25, dist: 7.1 }, 'none');

    // From above: the box goes over from the narrow gauge to the wide one.
    const plan = { view: 21.6 * Math.sqrt(low), fov: 26 };
    move('cam', 9.76, 0.46, { az: 0, el: 89.7, x: 0, y: 0, z: 2.95, dist: back(plan.view, plan.fov) + 3, fov: plan.fov, sx: 0 }, 'power2.inOut');
    move('light', 9.76, 0.46, { az: -24, el: 58, shade: 0.42 }, 'power2.inOut');
    move('train', 9.84, 0.4, { second: 1 }, 'power2.out');
    set('crane', 9.98, { on: 1, lift: 16 });
    move('crane', 9.98, 0.24, { lift: 0 }, 'power2.out');
    move('box', 10.24, 0.16, { y: DECK.wagon + 3 }, 'power2.inOut');
    move('box', 10.34, 0.3, { z: 6 }, 'sine.inOut');
    move('box', 10.6, 0.12, { y: DECK.wagon }, 'power2.in');
    move('crane', 10.73, 0.2, { lift: 6 }, 'power2.in');

    // ---- The plane ------------------------------------------------------------------------------------------------

    const sky = 12.16;
    // In a low window the horizon goes up, so that the texts stay on the dark ground.
    const lift = Math.max(0, 860 - tall) / tall;
    set('train', sky, { on: 0, second: 0 });
    set('plane', sky, { on: 1, x: -34, y: 24, z: -6, pitch: 9, bank: 3 });
    set('cam', sky, { az: 66, el: -5, x: 6, y: 35, z: 0, dist: 96 * low, fov: 38, sx: 0.02, sy: lift - 0.06, roll: 0 });
    set('light', sky, { az: -104, el: 7, power: 4.6, warm: 1, sky: 1.5, env: 0.5, dusk: 0.8 });
    move('plane', sky, 1.12, { x: 0, y: 32, z: 0, pitch: 12, bank: -2 }, 'power1.out');
    move('cam', sky, 1.12, { az: 52, el: -6, dist: 88 * low }, 'sine.inOut');
    // It climbs over the camera until its white belly is all there is.
    move('plane', 13.26, 0.56, { x: 66, y: 52, z: 30, pitch: 15, bank: -9 }, 'power1.in');
    move('cam', 13.26, 0.56, { el: -34, dist: 60, y: 42, x: 40, z: 22, fov: 46, sy: 0 }, 'power1.in');

    timeline.set({}, {}, END + LEAD);

    return timeline;
}
