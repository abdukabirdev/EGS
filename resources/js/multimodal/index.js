import gsap from 'gsap';
import { Draggable } from 'gsap/Draggable';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import Lenis from 'lenis';
import { CUTS, END, HORIZON, LEAD, LEGS, PICTURES, ROOMS, STOPS, TRAIN, createStory } from './story.js';
import { Scale, Word, drawFigure } from './words.js';

/**
 * The promo page about multimodal transport (resources/views/multimodal.blade.php).
 *
 * One number drives it: `play.t`, the scroll in screens, scrubbed by ScrollTrigger. From it come the 3D scene (story.js),
 * the cuts between the sections (cuts.js), the colour of the room and the big words. The texts are not scrubbed: each
 * opens by itself when its moment comes, so that it can always be read to the end wherever the scroll stops.
 */

gsap.registerPlugin(ScrollTrigger, SplitText, Draggable);

const { clamp, mapRange } = gsap.utils;
const find = (selector, root = document) => root.querySelector(selector);
const all = (selector, root = document) => [...root.querySelectorAll(selector)];
const share = (from, to, value) => clamp(0, 1, (value - from) / (to - from));
const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const play = { t: 0 };
const starts = {};
Object.entries(LEGS).reduce((sum, [leg, length]) => {
    starts[leg] = sum;

    return sum + length;
}, 0);

class Page {
    constructor() {
        for (const leg of all('[data-leg]')) {
            leg.style.height = `${LEGS[leg.dataset.leg] * 100}vh`;
        }

        this.rooms = Object.fromEntries(all('[data-room]').map((room) => [room.dataset.room, room]));
        this.heroWord = find('[data-hero-word]');
        this.heroLines = all('[data-word]', this.heroWord).map((holder) => new Word(holder));
        this.words = all('[data-word-cue]').map((node) => ({
            cue: node.dataset.wordCue.split(' ').map(Number),
            lines: all('[data-word]', node).map((holder) => new Word(holder)),
        }));
        all('[data-figure]').forEach(drawFigure);
        this.veil = find('[data-veil]');
        this.fills = all('[data-stop]').map((link) => ({ leg: link.dataset.stop, fill: find('[data-fill]', link) }));
        this.papers = all('[data-paper]');
        this.deal = find('[data-deal]');
        this.foot = find('[data-foot]');
        this.dims = all('[data-dim]').map((node) => {
            const [x, y, z, right, down] = node.dataset.dim.split(' ').map(Number);

            return { node, at: [x, y, z], right, down };
        });
        this.grip = find('[data-grip]');
        this.hoist = { box: find('[data-hoist-box]'), cable: find('[data-hoist-cable]') };
        this.entry = { word: 0, drop: 1 };
        this.pull = { yaw: 0, held: false };
        this.sway = { x: 0, v: 0 };
        this.pointer = { x: 0, y: 0 };
        this.cues = [];
        this.drawn = -1;
        this.busy = 0;
        this.fit();
    }

    // ---- Texts ---------------------------------------------------------------------------------------------------

    /** Give every text its opening; needs the fonts, because it cuts the texts into lines. */
    prepareCues() {
        this.cues = all('[data-cue]').map((node) => {
            const [from, to] = node.dataset.cue.split(' ').map(Number);
            const timeline = gsap.timeline({ paused: true });
            const lines = all('[data-lines]', node).map((text) => SplitText.create(text, { type: 'lines', mask: 'lines', linesClass: 'split-line' }).lines);
            timeline.set(node, { visibility: 'visible' }, 0);
            lines.forEach((group, index) => {
                timeline.fromTo(group, { yPercent: 118 }, { yPercent: 0, duration: 0.75, stagger: 0.055, ease: 'expo.out' }, 0.001 + index * 0.1);
            });
            const rises = all('[data-rise]', node);

            if (rises.length) {
                timeline.fromTo(rises, { y: 34, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.6, stagger: 0.07, ease: 'power3.out' }, 0.001 + lines.length * 0.06);
            }

            gsap.set(node, { visibility: 'hidden' });

            return { node, from, to, timeline, on: false };
        });
    }

    updateCues(t, instant = false) {
        for (const cue of this.cues) {
            // The texts of the first screen wait for the big word.
            const on = t >= cue.from && t < cue.to && (cue.from >= 0 || this.entry.word > 0.62);

            if (on !== cue.on || instant) {
                cue.on = on;

                if (instant || calm) {
                    cue.timeline.progress(on ? 1 : 0).pause();
                } else if (on) {
                    cue.timeline.timeScale(1).play();
                } else {
                    cue.timeline.timeScale(2.6).reverse();
                }
            }
        }
    }

    // ---- The size of the window ------------------------------------------------------------------------------------

    fit() {
        this.width = window.innerWidth;
        this.height = window.innerHeight;
        this.unit = this.width / 1512;
        // On a low window the contract shrinks, so that it stays clear of the footer.
        const room = this.height - (346 + 62) * this.unit;
        gsap.set(this.deal, { scale: Math.min(1, room / (452 * this.unit)), transformOrigin: '0 0' });

        if (this.world) {
            this.ratio = Math.min(this.ratio ?? 9, window.devicePixelRatio, 1.75);
            this.world.resize(this.width, this.height, this.ratio);
            this.cuts.resize(this.width, this.height, this.ratio);
            this.tale?.kill();
            this.tale = createStory(this.world.state, { width: this.width, height: this.height });
        }

        this.drawn = -1;
    }

    // ---- One moment ------------------------------------------------------------------------------------------------

    roomAt(t) {
        return ROOMS.findLast((room) => t >= room.from);
    }

    /** Put the scene in the state of a moment. */
    pose(t) {
        // The stage is reset between two moments, never seen in the middle of it: the time goes in steps of half a pixel,
        // and each step ends after the resets, which take a tenth of it (`set` in story.js).
        this.tale.time(Math.floor(t * 2000 + 1e-6) / 2000 + 0.0003 + LEAD, true);
        const { state, drag, sway, pointer } = this.world;
        const open = t > 4.5 && t < 5.75;
        drag.yaw = open ? this.pull.shown ?? 0 : 0;
        sway.x = this.sway.x;
        pointer.x = this.pointer.x * (t < 5.9 || t > 12.1 ? 1 : 0.35);
        // Under the plane the horizon must stay above the texts, so the pointer hardly moves it.
        pointer.y = this.pointer.y * (t < 5.9 ? 1 : t > 12.1 ? 0.3 : 0);
        const y = state.box.y;

        if (this.entry.drop < 1) {
            state.box.y = y + (1 - this.entry.drop) * 13;
        }

        state.truck.lamps = this.horn ? 1 : 0;
        this.world.setShade(this.roomAt(t).shade);
        this.world.apply();
        state.box.y = y;
    }

    /** The colour of a room as the canvas needs it under a cut. */
    clear(room) {
        const { renderer } = this.world;

        if (room) {
            renderer.setClearColor(getComputedStyle(this.rooms[room]).backgroundColor, 1);
        } else {
            renderer.setClearColor(0x000000, 0);
        }

        renderer.clear();
    }

    pictureView(picture, t) {
        if (picture === 'rail') {
            return { picture, zoom: 1.16 - 0.16 * share(6.36, 7.62, t), shade: share(6.6, 6.86, t) };
        }

        // Into the lit hold, until it is dark.
        const dive = share(11.7, 12.16, t);

        return { picture, zoom: 1.02 + 0.05 * share(10.78, 11.7, t) + 4.4 * dive ** 2.6, focus: [0.538, 0.502], dim: 1 - share(0.62, 1, dive) };
    }

    draw(t) {
        const { renderer, scene, camera } = this.world;
        const cut = CUTS.find((one) => t >= one.from && t < one.to);
        const still = PICTURES.find((one) => t >= one.from && t < one.to);
        renderer.setRenderTarget(null);

        if (t >= 13.84) {
            this.clear();

            return;
        }

        if (cut) {
            const leaves = cut.leaves ?? t;
            const progress = share(cut.from, cut.to, t);
            this.pose(leaves);
            renderer.setRenderTarget(this.cuts.target);
            this.clear(this.roomAt(Math.min(leaves, cut.from - 0.0001)).room);
            renderer.render(scene, camera);
            renderer.setRenderTarget(null);

            if (cut.mode === 'ribs') {
                this.clear();
                this.pose(t);
                renderer.render(scene, camera);
                this.cuts.draw('ribs', { progress });
            } else {
                renderer.setClearColor(0x07080a, 1);
                renderer.clear();
                this.cuts.draw(cut.mode, { progress, ...this.pictureView(cut.picture, t) });
            }

            return;
        }

        this.clear();

        if (still) {
            this.cuts.draw('still', this.pictureView(still.picture, t));

            // Over the first picture comes the train.
            if (still.picture !== 'rail' || t < TRAIN) {
                return;
            }

            renderer.clearDepth();
        }

        this.pose(t);
        renderer.render(scene, camera);
    }

    /** Everything of the page that follows the scroll but the canvas and the texts. */
    lay(t) {
        // The first room goes up like a wall past the window of a lift; the steppe comes from below.
        const current = this.roomAt(t).room;
        let edge = this.world ? 0 : this.height;

        if (this.world && t < 1.4) {
            const { state } = this.world;
            const pixels = this.width / (2 * state.cam.dist * Math.tan((state.cam.fov * Math.PI) / 360));
            edge = clamp(0, this.height, this.height / 2 - (HORIZON - state.cam.y) * pixels * 0.94);
            const lift = (this.heroFrom ??= state.cam.y) - state.cam.y;
            gsap.set(this.heroWord, { y: -lift * pixels * 0.94, visibility: lift * pixels > this.height * 1.2 ? 'hidden' : 'visible' });
        } else if (t >= 1.4) {
            this.heroWord.style.visibility = 'hidden';
        }

        for (const [name, node] of Object.entries(this.rooms)) {
            const rising = name === 'steppe' && t < 1.4 && edge < this.height;
            const under = name === 'blue' && t < 1.4;
            node.style.visibility = name === current || rising || under ? 'visible' : 'hidden';

            if (name === 'steppe') {
                node.style.transform = rising && edge > 0 ? `translateY(${edge}px)` : '';
            }
        }

        const picture = t >= 6.62 && t < 7.62;
        // The wall of the box and the pictures are dark, whatever the room.
        const wall = t >= 3.44 && t < 4.06;
        const tone = t < 1.4 ? (edge < 40 * this.unit ? 'dark' : 'light') : picture || wall ? 'light' : this.roomAt(t).tone;

        if (document.body.dataset.tone !== tone) {
            document.body.dataset.tone = tone;
        }

        this.heroLines.forEach((line, index) => line.show(clamp(0, 1, this.entry.word * 1.25 - index * 0.25)));

        for (const { cue: [in0, in1, out0 = 1e3, out1 = 1e3 + 1], lines } of this.words) {
            lines.forEach((line) => line.show(share(in0, in1, t), share(out0, out1, t)));
        }

        // The dark of the hold and the white of the belly.
        const dark = 1 - share(12.16, 12.5, t);
        const white = share(13.6, 13.82, t);
        const veiled = t >= 12.16 && t < 12.5 ? dark : t >= 13.6 && t < 13.84 ? white : 0;
        this.veil.style.opacity = veiled;
        this.veil.style.backgroundColor = t > 13 ? '#f2f3ee' : '#000';

        for (const { leg, fill } of this.fills) {
            fill.style.transform = `scaleX(${share(starts[leg], leg === 'dogovor' ? END : starts[leg] + LEGS[leg], t)})`;
        }

        const way = find('.hoist').clientHeight - this.hoist.box.offsetHeight;
        const at = (t / END) * way;
        gsap.set(this.hoist.box, { y: at });
        this.hoist.cable.style.transform = `scaleY(${at / (way + this.hoist.box.offsetHeight)})`;

        // The cables of the crane end under the bar on top instead of running through its texts.
        const crane = t < 1.95 || (t > 5.85 && t < 6.35) || (t > 9.94 && t < 10.77);
        document.body.toggleAttribute('data-crane', crane);

        this.layDims(t);
        this.layDeal(t);
        this.grip.style.visibility = t > 4.9 && t < 5.7 ? 'visible' : 'hidden';
    }

    /** The measures stand at the lines of the open box, wherever it is turned. */
    layDims(t) {
        const on = this.world ? share(4.98, 5.2, t) * (1 - share(5.68, 5.74, t)) * this.world.facing() : 0;

        for (const { node, at, right, down } of this.dims) {
            node.style.opacity = on;

            if (on) {
                const { x, y } = this.world.project(this.world.onBox(...at));
                node.style.transform = `translate(${x + right * this.unit}px, ${y + down * this.unit}px) translate(-50%, -50%)`;
            }
        }
    }

    /** The waybills of the machines slide in one after another; the contract covers them, their tabs stay in sight. */
    layDeal(t) {
        const on = t >= 13.8;
        this.deal.style.visibility = this.foot.style.visibility = on ? 'visible' : 'hidden';

        if (!on) {
            return;
        }

        const ease = gsap.parseEase('power3.out');
        this.papers.forEach((paper, index) => {
            const own = ease(share(13.88 + index * 0.12, 14.3 + index * 0.13, t));
            const last = index === this.papers.length - 1;
            gsap.set(paper, {
                x: (1 - own) * (index % 2 ? 900 : 760) * this.unit + (last ? 0 : [-10, 8, -5][index] * this.unit),
                y: (1 - own) * 620 * this.unit + (index - 3) * 46 * this.unit + 130 * this.unit,
                rotation: (1 - own) * (index % 2 ? 34 : -28) + (last ? 0 : [-1.3, 1, -0.6][index]),
                autoAlpha: own > 0 ? 1 : 0,
            });
        });
        this.foot.style.opacity = share(14.3, 14.6, t);
    }

    // ---- The clock -------------------------------------------------------------------------------------------------

    tick(delta) {
        const { t } = play;
        const step = Math.min(delta, 50) / 1000;
        const moved = Math.abs(t - this.drawn) > 1e-5;
        const speed = (t - (this.before ?? t)) / Math.max(step, 0.001);
        this.before = t;

        // The box is a pendulum: the scroll and the pointer push it, the air slows it down.
        const push = clamp(-0.5, 0.5, speed * 0.12) + (this.nudge ?? 0);
        this.nudge = (this.nudge ?? 0) * 0.86;
        this.sway.v += (-7.2 * this.sway.x - 1.15 * this.sway.v + push) * step;
        this.sway.x += this.sway.v * step;

        const aim = this.aim ?? { x: 0, y: 0 };
        const follow = 1 - Math.exp(-step * 5);
        this.pointer.x += (aim.x - this.pointer.x) * follow;
        this.pointer.y += (aim.y - this.pointer.y) * follow;

        if (t < 4.5 || t > 5.75) {
            this.pull.yaw = 0;
        }

        this.pull.shown = (this.pull.shown ?? 0) + (this.pull.yaw - (this.pull.shown ?? 0)) * (1 - Math.exp(-step * 9));

        if (this.world) {
            this.world.fans.forEach((fan) => { fan.rotation.x += step * 16; });
        }

        // What moves without the scroll: the hanging box, the plane, the pointer and the drag of the open box.
        const alive =
            !calm &&
            (t < 1.4 || (t > 12.16 && t < 13.84) || Math.abs(aim.x - this.pointer.x) + Math.abs(aim.y - this.pointer.y) > 0.002 || Math.abs(this.pull.yaw - this.pull.shown) > 0.0005 || this.horn);

        this.updateCues(t);

        if (!moved && !alive && this.busy <= 0) {
            return;
        }

        this.busy = moved || alive ? 3 : this.busy - 1;
        this.drawn = t;

        if (this.world) {
            this.draw(t);
        }

        this.lay(t);
        this.watch(delta);
    }

    /** On a slow card the picture gets coarser before it starts to stutter. */
    watch(delta) {
        if (!this.world || document.hidden) {
            return;
        }

        this.frames = (this.frames ?? 0) + 1;
        this.spent = (this.spent ?? 0) + Math.min(delta, 120);

        if (this.frames < 45) {
            return;
        }

        if (this.spent / this.frames > 24 && this.ratio > 1) {
            this.ratio = Math.max(1, this.ratio * 0.8);
            this.world.resize(this.width, this.height, this.ratio);
            this.cuts.resize(this.width, this.height, this.ratio);
        }

        this.frames = this.spent = 0;
    }
}

// ---- Controls ----------------------------------------------------------------------------------------------------------

/** The horn of the truck: three reeds, a little out of tune, through the box of the cab. */
function createHorn() {
    let context = null;
    let voices = null;

    return {
        on() {
            context ??= new AudioContext();
            context.resume();
            const gain = context.createGain();
            const box = context.createBiquadFilter();
            box.type = 'lowpass';
            box.frequency.value = 1500;
            gain.gain.setValueAtTime(0.0001, context.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.09, context.currentTime + 0.05);
            const reeds = [196, 247.5, 294.6].map((frequency) => {
                const reed = context.createOscillator();
                reed.type = 'sawtooth';
                reed.frequency.setValueAtTime(frequency * 0.94, context.currentTime);
                reed.frequency.exponentialRampToValueAtTime(frequency, context.currentTime + 0.09);
                reed.connect(box);
                reed.start();

                return reed;
            });
            box.connect(gain).connect(context.destination);
            voices = { gain, reeds };
        },
        off() {
            if (!voices) {
                return;
            }

            const { gain, reeds } = voices;
            const now = context.currentTime;
            gain.gain.cancelScheduledValues(now);
            gain.gain.setTargetAtTime(0.0001, now, 0.05);
            reeds.forEach((reed) => reed.stop(now + 0.4));
            voices = null;
        },
    };
}

function bindControls(page, scroller) {
    const go = (t, options = {}) => {
        const far = Math.abs(t - play.t);
        scroller.scrollTo(t * window.innerHeight, { duration: clamp(1.1, 3.6, 0.7 + far * 0.34), easing: gsap.parseEase('power2.inOut'), ...options });
    };

    all('[data-stop]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            history.replaceState(null, '', link.hash);
            go(STOPS[link.dataset.stop]);
        });
    });

    window.addEventListener('pointermove', (event) => {
        const x = (event.clientX / window.innerWidth) * 2 - 1;
        const y = (event.clientY / window.innerHeight) * 2 - 1;

        if (page.aim) {
            page.nudge = clamp(-0.8, 0.8, (page.nudge ?? 0) + (x - page.aim.x) * 0.9);
        }

        page.aim = { x, y };
    }, { passive: true });

    // Pull the open box round.
    let from = null;
    page.grip.addEventListener('pointerdown', (event) => {
        from = { x: event.clientX, yaw: page.pull.yaw };
        page.grip.setPointerCapture(event.pointerId);
    });
    page.grip.addEventListener('pointermove', (event) => {
        if (from) {
            page.pull.yaw = from.yaw + ((event.clientX - from.x) / window.innerWidth) * 5.2;
        }
    });
    ['pointerup', 'pointercancel'].forEach((name) => page.grip.addEventListener(name, () => { from = null; }));

    const horn = find('[data-horn]');
    const sound = createHorn();
    const press = (on) => {
        if (on === Boolean(page.horn)) {
            return;
        }

        page.horn = on;
        page.busy = 3;
        horn.toggleAttribute('data-on', on);
        sound[on ? 'on' : 'off']();
    };
    horn.addEventListener('pointerdown', () => press(true));
    ['pointerup', 'pointerleave', 'pointercancel', 'blur', 'keyup'].forEach((name) => horn.addEventListener(name, () => press(false)));
    horn.addEventListener('keydown', (event) => [' ', 'Enter'].includes(event.key) && !event.repeat && press(true));

    // The box of the hoist is the thumb of the scrollbar.
    const hoist = find('.hoist');
    Draggable.create(page.hoist.box, {
        type: 'y',
        bounds: hoist,
        cursor: 'grab',
        activeCursor: 'grabbing',
        onDrag() {
            const way = hoist.clientHeight - page.hoist.box.offsetHeight;
            scroller.scrollTo(clamp(0, 1, this.y / way) * END * window.innerHeight, { immediate: true });
        },
    });

    // The contract is stamped before it goes to the quote form.
    const contract = find('[data-contract]');
    contract.addEventListener('submit', (event) => {
        if (calm || contract.dataset.stamped) {
            return;
        }

        event.preventDefault();
        contract.dataset.stamped = 'true';
        gsap.fromTo('[data-stamp]', { scale: 2.6, opacity: 0 }, { scale: 1, opacity: 0.92, duration: 0.28, ease: 'power4.in' });
        gsap.fromTo(contract, { y: '+=0' }, { y: '+=7', duration: 0.07, delay: 0.27, yoyo: true, repeat: 1 });
        gsap.delayedCall(0.9, () => contract.submit());
    });
    window.addEventListener('pageshow', () => {
        delete contract.dataset.stamped;
        gsap.set('[data-stamp]', { opacity: 0 });
    });

    return go;
}

// ---- The start -----------------------------------------------------------------------------------------------------------

async function start() {
    const scale = new Scale(find('[data-scale-figure]'));
    // From the weight of the empty box to its greatest gross weight.
    const load = { kilograms: 3900, share: 0 };
    const weigh = () => scale.set(load.kilograms);
    weigh();

    const page = new Page();
    const scroller = new Lenis({ autoRaf: false, lerp: calm ? 1 : 0.11, wheelMultiplier: 0.95 });
    scroller.on('scroll', ScrollTrigger.update);
    scroller.stop();
    gsap.ticker.lagSmoothing(0);

    gsap.to(play, {
        t: END,
        ease: 'none',
        scrollTrigger: { trigger: '[data-route]', start: 'top top', end: 'bottom bottom', scrub: calm ? true : 0.35, invalidateOnRefresh: true },
    });

    const filling = (to) => gsap.to(load, { kilograms: 3900 + 28600 * to, duration: 0.5, ease: 'power2.out', overwrite: true, onUpdate: weigh });
    const base = document.body.dataset.assets;

    try {
        const [{ createWorld, loadAssets }, { Cuts }] = await Promise.all([import('./world.js'), import('./cuts.js')]);
        const assets = await loadAssets(base, (loaded) => filling(loaded * 0.86));
        page.world = createWorld(find('[data-stage]'), assets);
        page.cuts = new Cuts(page.world.renderer, { rail: assets.rail, air: assets.air });
        page.fit();
        // Draw every scene once under the loading screen, so that its shaders are ready when the scroll comes to it.
        const scenes = [0, 1.98, 4, 5.3, 6.6, 8.9, 10.5, 11, 12.9];

        for (const [index, t] of scenes.entries()) {
            page.draw(t);
            filling(0.86 + (0.14 * (index + 1)) / scenes.length);
            await new Promise((resolve) => { requestAnimationFrame(resolve); });
        }
    } catch (error) {
        console.error(error);
        document.documentElement.classList.add('no-stage');
        page.world = null;
    }

    await document.fonts.ready;
    page.prepareCues();
    ScrollTrigger.refresh();
    const go = bindControls(page, scroller);

    window.addEventListener('resize', () => page.fit());
    gsap.ticker.add((time, delta) => {
        scroller.raf(time * 1000);
        page.tick(delta);
    });

    const fromTop = window.scrollY < window.innerHeight * 0.2;
    const opening = gsap.timeline({ onComplete: () => find('[data-scale]').remove() });
    opening
        .to(load, { kilograms: 32500, duration: 0.45, ease: 'power2.out', onUpdate: weigh, overwrite: true })
        .to('[data-scale-figure] path', { y: -1500, duration: 0.6, stagger: 0.045, ease: 'power3.in' }, '+=0.12')
        .to('.scale-label, .scale-note', { autoAlpha: 0, duration: 0.3 }, '<')
        .set('[data-scale]', { backgroundColor: 'transparent', pointerEvents: 'none' });

    if (fromTop && !calm) {
        page.entry.drop = 0;
        opening
            .to(page.entry, { word: 1, duration: 1.5, ease: 'none' }, '-=0.1')
            .to(page.entry, { drop: 1, duration: 1.7, ease: 'expo.out' }, '<')
            .add(() => { page.nudge = 0.8; }, '<0.5')
            .add(() => scroller.start(), '<');
    } else {
        page.entry.word = 1;
        opening.add(() => scroller.start());
    }

    const hash = location.hash.slice(1);

    if (STOPS[hash]) {
        go(STOPS[hash], { immediate: true, force: true });
    }

    if (import.meta.env.DEV) {
        window.promo = { page, play, gsap, scroller, STOPS, END, mapRange };
    }
}

start();
