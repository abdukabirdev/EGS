/**
 * The animated hero of the home page (x-site.hero-crane): a story played by the scroll, one EGS box by sea, road and air to
 * Tashkent. It is told either by the three.js scene of ./hero-crane/stage.js, or with photos by ./hero-film/stage.js (the
 * section's `data-story="film"`); both have the same timeline API. The section is several screens tall and its stage stays
 * pinned while the scroll through it drives the opening and the story, and the HTML round the canvas: a panel about the
 * service of each step, the rail of the steps, the time-lapse with its counter of the kilometres over the cut in the road,
 * the dark veil while the plane flies and the closing words. The last screen of the section is where the rest of the page
 * slides up over the pinned stage.
 *
 * It opens as the classic first screen: the photo and the video of the Earth, the texts and the big wordmark. The first turn
 * of the wheel takes the texts away and dives into the coast of the photo, which melts into the scene seen from high over
 * the port, and the story goes on from there. The stage shares the scroll out along the story (more of it where the camera
 * swings), and the story follows the scroll closely, so it moves while the page moves and stops when it stops. It ends the
 * way it began, the other way round: from high over Tashkent the view zooms out to the whole Earth with the closing words,
 * the page rests there for a second and then glides on to the rest of the page.
 *
 * The scene is loaded on demand. Without WebGL or with reduced motion the section is the classic first screen. Otherwise
 * it takes the full height of the story at once, so the rest of the page never moves under the reader when the scene is
 * ready; until then the opening goes as far as the photo of the Earth, and the scroll waits there, with how far the
 * loading has come. A short test of the graphics card at the start picks the resolution, and leaves out the shadows on a
 * slow one; while the hero is in view and the scroll rests, the water and the lights keep moving at a calm frame rate.
 */

/**
 * The shares of the scroll: where the photo of the Earth is gone, and where the story starts under it as it fades; at the
 * end, where the zoom out to the photo starts, and where the story ends under it as it comes back.
 */
const OPENING_END = 0.12;
const STORY_START = 0.09;
const CLOSING_START = 0.88;
const STORY_END = 0.914;
/** How long the page rests on the whole Earth at the end of the story before it glides on, in milliseconds. */
const REST = 1000;
/** The point of the photo the opening dives into (shares of its width and height): the coast where the routes meet. */
const FOCUS = { x: 0.388, y: 0.606 };
/** How far the photo is enlarged by the end of the opening. */
const ZOOM = 18;
/** How quickly the story catches up with the scroll: the time for about two thirds of the way, in seconds. */
const FOLLOW = 0.1;
/** Where the scroll waits until the scene is ready: deep in the photo of the Earth, before it starts to melt away. */
const HOLD = OPENING_END * 0.62;

const clamp01 = (value) => Math.min(Math.max(value, 0), 1);
const span = (value, from, to) => clamp01((value - from) / (to - from));
const smooth = (t) => t * t * (3 - 2 * t);
const inOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);

export default function heroCrane() {
    return {
        live: false,
        ready: false,
        step: -1,
        position: 0,
        target: 0,
        progress: 0,
        lastTick: 0,
        stage: null,
        story: null,
        visible: true,
        frame: 0,
        dirty: true,
        observers: [],
        introShown: true,
        lastDraw: 0,
        moving: false,
        samples: [],
        pixelRatio: 1,
        lowQuality: false,
        focus: { x: 0, y: 0 },
        muted: true,
        videoWanted: false,
        videoPlaying: false,
        rested: false,
        restTimer: 0,
        film: false,
        shownDistance: -1,
        streaks: [],
        /** Whether the scroll may wait at the photo of the Earth for the scene (not for a reader who came in further down). */
        mayHold: false,
        holding: false,
        /** How far the loading of the scene has come (0 to 1), while the scroll waits for it. */
        loaded: 0,

        async init() {
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.film = this.$el.dataset.story === 'film';
            this.startVideo(reducedMotion);

            // The photos are drawn on a 2D canvas; the 3D scene needs WebGL 2.
            if (reducedMotion || (! this.film && ! this.supportsWebGL())) {
                return;
            }

            // The section takes the full height of the story at once, and the opening plays as far as the photo of the
            // Earth while the scene loads.
            // Phones get a little more resolution: their screens are small and sharp.
            this.pixelRatio = Math.min(window.devicePixelRatio || 1, window.innerWidth < 768 ? 1.75 : 1.5);
            this.live = true;
            await this.$nextTick();

            const resize = new ResizeObserver(() => this.resize());
            resize.observe(this.$refs.stage);

            const near = new IntersectionObserver(([entry]) => {
                // Back in view after a while away: the story is where the scroll is, without playing what was missed.
                if (entry.isIntersecting && ! this.visible) {
                    this.position = this.target;
                }

                this.visible = entry.isIntersecting;
                this.updateVideo();

                if (this.visible) {
                    this.loop();
                }
            }, { rootMargin: '200px 0px' });
            near.observe(this.$el);

            this.observers = [resize, near];
            this.resize();
            this.measure();
            this.mayHold = this.target <= HOLD;
            this.position = this.target;
            this.loop();

            try {
                const wordmark = this.$refs.wordmark.querySelector('svg');

                if (this.film) {
                    this.story = await import('./hero-film/stage.js');
                    this.stage = await this.story.createStage({
                        canvas: this.$refs.canvas,
                        wordmark,
                        base: this.$el.dataset.photos,
                        onProgress: (share) => (this.loaded = share),
                    });
                } else {
                    this.story = await import('./hero-crane/stage.js');
                    this.stage = await this.story.createStage({
                        canvas: this.$refs.canvas,
                        wordmark,
                        mono: getComputedStyle(document.documentElement).getPropertyValue('--font-mono').trim() || 'monospace',
                    });
                }
            } catch (error) {
                console.error(error);
                this.fallBack();

                return;
            }

            this.resize();

            try {
                await this.stage.prepare(this.storyProgress(this.target));
                await this.pickQuality();
            } catch (error) {
                console.error(error);
            }

            this.measure();
            this.position = this.target;
            this.ready = true;
            this.loaded = 1;
            this.release();
            this.draw(performance.now());
            this.$refs.scene.classList.remove('opacity-0');
            this.loop();
        },

        destroy() {
            cancelAnimationFrame(this.frame);

            if (this.restTimer) {
                clearTimeout(this.restTimer);
                window.lenis?.start();
            }

            this.release();
            this.observers.forEach((observer) => observer.disconnect());
            this.stage?.dispose();
            this.stage = null;
        },

        /** The scene could not be made: the section is the classic first screen again. */
        fallBack() {
            this.stage?.dispose();
            this.stage = null;
            this.release();
            cancelAnimationFrame(this.frame);
            this.frame = 0;
            this.live = false;
            this.$refs.intro.removeAttribute('style');
            this.$refs.earth.removeAttribute('style');
            this.$refs.earth.style.transformOrigin = '';

            this.showLogo(true);
        },

        /** The scroll waits at the photo of the Earth until the scene is ready. */
        hold() {
            const lenis = window.lenis;
            const top = Math.floor(window.scrollY + this.$el.getBoundingClientRect().top + this.distance() * HOLD);
            this.holding = true;

            if (lenis) {
                lenis.scrollTo(top, { immediate: true, force: true });
                lenis.stop();
            } else {
                window.scrollTo(0, top);
            }
        },

        /** The scroll goes on from where it waited. */
        release() {
            if (this.holding) {
                this.holding = false;
                window.lenis?.start();
            }
        },

        supportsWebGL() {
            try {
                return !! document.createElement('canvas').getContext('webgl2');
            } catch {
                return false;
            }
        },

        /**
         * A short test of the graphics card: on a slow one the canvas draws fewer pixels, and on a very slow one it also
         * leaves out the shadows (of the photos: the smears and the grain).
         */
        async pickQuality() {
            const frame = await this.stage.benchmark();

            if (frame > 34) {
                this.lowQuality = true;
                await this.stage.setLowQuality(true);
                this.pixelRatio = Math.min(this.pixelRatio, Math.max(0.6, this.lowestRatio()));
            } else if (frame > 20) {
                this.pixelRatio = Math.min(this.pixelRatio, 0.8);
            }

            this.resize();
        },

        /** The fewest pixels the canvas may draw: photos go soft sooner than the 3D scene. */
        lowestRatio() {
            return this.film ? 0.75 : 0.5;
        },

        /**
         * The distance the page scrolls through the section: its height less the screen the stage takes and the screen of
         * the page sliding over it at the end.
         */
        distance() {
            return this.$el.getBoundingClientRect().height - window.innerHeight * 2;
        },

        /**
         * The progress of the story at a share of the section's scroll: it starts as the photo of the Earth fades, and ends
         * as it comes back.
         */
        storyProgress(position) {
            return this.stage ? this.stage.progressAt((position - STORY_START) / (STORY_END - STORY_START)) : 0;
        },

        /** The share of the section's scroll at which the story reaches a progress. */
        positionOf(progress) {
            return STORY_START + (STORY_END - STORY_START) * this.stage.scrollAt(progress);
        },

        /**
         * How far the page has scrolled through the section (0 to 1): 0 while the top of the section is at the top of the
         * window, 1 one screen before its end, where the page starts sliding up over the stage.
         */
        measure() {
            if (! this.live) {
                this.coverVideo();

                return;
            }

            const distance = this.distance();
            let position = distance > 0 ? clamp01(-this.$el.getBoundingClientRect().top / distance) : 0;

            // Until the scene is ready, the scroll waits at the photo of the Earth.
            if (! this.ready && this.mayHold && position > HOLD) {
                position = HOLD;

                if (! this.holding || ! window.lenis) {
                    this.hold();
                }
            }

            // Scrolled down onto the whole Earth from the zoom out to it (not jumped there from far up the story).
            if (position >= 1 && this.target >= CLOSING_START && this.target < 1 && this.ready && ! this.rested) {
                this.rest();
            } else if (position < CLOSING_START) {
                this.rested = false;
            }

            if (Math.abs(position - this.target) > 0.000001) {
                this.target = position;
                this.loop();
            }
        },

        /**
         * The page rests for a second on the whole Earth at the end of the story, then glides on until the rest of the page
         * covers the stage. The wheel does nothing during the rest and can take over the glide. The page rests again only
         * after the scroll has gone back into the story.
         */
        rest() {
            const lenis = window.lenis;

            if (! lenis || lenis.isStopped) {
                return;
            }

            this.rested = true;
            const top = window.scrollY + this.$el.getBoundingClientRect().top;
            lenis.stop();
            lenis.scrollTo(top + this.distance(), { immediate: true, force: true });

            this.restTimer = setTimeout(() => {
                this.restTimer = 0;
                lenis.start();

                // Lenis starts again a frame later; a glide asked for before that would be cut short.
                const glide = () => (lenis.isStopped
                    ? requestAnimationFrame(glide)
                    : lenis.scrollTo(top + this.$el.offsetHeight - window.innerHeight, { duration: 1.6, easing: inOut }));
                requestAnimationFrame(glide);
            }, REST);
        },

        /** Scrolls to a step of the story (a button of the rail). */
        goTo(index) {
            const share = this.positionOf(this.story.stepProgress(index));
            const top = window.scrollY + this.$el.getBoundingClientRect().top + this.distance() * share;

            if (window.lenis) {
                window.lenis.scrollTo(top, { force: true, duration: 2.4 });
            } else {
                window.scrollTo({ top, behavior: 'smooth' });
            }
        },

        resize() {
            if (! this.live) {
                return;
            }

            const { width, height } = this.$refs.stage.getBoundingClientRect();
            this.placeFocus(width, height);

            if (this.stage) {
                this.stage.resize(width, height, this.pixelRatio);
                this.sizeStreaks(width, height);
            }

            this.dirty = true;
            this.loop();
        },

        /**
         * Where the point the opening dives into lies on the screen: the photo covers the stage, a little left of its middle
         * like the classic first screen (object-position 35%).
         */
        placeFocus(width, height) {
            const photo = this.$refs.photo;
            const ratio = photo?.naturalWidth ? photo.naturalWidth / photo.naturalHeight : 16 / 9;
            const scale = Math.max(width / ratio, height);
            const shown = { width: scale * ratio, height: scale };
            this.focus = {
                x: (width - shown.width) * 0.35 + FOCUS.x * shown.width,
                y: (height - shown.height) * 0.5 + FOCUS.y * shown.height,
            };
            this.$refs.earth.style.transformOrigin = `${this.focus.x}px ${this.focus.y}px`;
        },

        loop() {
            if (this.frame || ! this.live) {
                return;
            }

            this.frame = requestAnimationFrame((now) => {
                this.frame = 0;

                if (! this.visible) {
                    this.lastTick = 0;

                    return;
                }

                const step = this.lastTick ? Math.min((now - this.lastTick) / 1000, 0.1) : 1 / 60;
                this.lastTick = now;
                const moving = this.follow(step);

                // The water and the lights keep moving while the scroll rests: at about 30 frames a second, or 10 on a slow card.
                if (moving || this.dirty || now - this.lastDraw > (this.lowQuality ? 100 : 32)) {
                    if (this.ready) {
                        this.watchSpeed(now, moving);
                    }

                    this.dirty = false;
                    this.draw(now);
                }

                // Until the scene is ready, only the opening moves, and only while the scroll does.
                if (this.ready || moving) {
                    this.loop();
                }
            });
        },

        /** Brings the story closer to the scroll for a frame of `step` seconds; returns whether it moved. */
        follow(step) {
            const gap = this.target - this.position;

            if (gap === 0) {
                return false;
            }

            this.position = Math.abs(gap) < 0.00001 ? this.target : this.position + gap * (1 - Math.exp(-step / FOLLOW));

            return true;
        },

        /**
         * Lowers the resolution of the canvas when the frames of the scroll come too slowly for a smooth story, and at the
         * lowest resolution leaves out the shadows.
         */
        watchSpeed(now, moving) {
            if (moving && this.moving && this.lastDraw) {
                this.samples.push(now - this.lastDraw);
            }

            this.moving = moving;

            if (this.samples.length < 40) {
                return;
            }

            const average = this.samples.reduce((sum, value) => sum + value, 0) / this.samples.length;
            this.samples = [];

            if (average <= 25) {
                return;
            }

            if (this.pixelRatio > this.lowestRatio()) {
                this.pixelRatio = Math.max(this.lowestRatio(), this.pixelRatio - 0.15);
                this.resize();
            } else if (! this.lowQuality) {
                this.lowQuality = true;
                this.stage.setLowQuality(true).then(() => (this.dirty = true));
            }
        },

        draw(now) {
            this.lastDraw = now;
            // Until the scene is ready, the opening goes only as far as the photo of the Earth.
            const position = this.ready ? this.position : Math.min(this.position, HOLD);
            const opening = clamp01(position / OPENING_END);
            const closing = clamp01((1 - position) / (1 - CLOSING_START));
            // How deep into the photo of the Earth the view is: 0 with the whole Earth in sight, 1 in the scene.
            const dive = Math.min(opening, closing);
            const earth = 1 - smooth(span(dive, 0.72, 1));

            // The scene is hidden under the photo until the photo starts to fade, and again once it is back.
            if (this.ready) {
                this.progress = this.storyProgress(position);

                if (earth < 1) {
                    this.stage.render(this.progress, now / 1000);
                }
            }

            // The opening: the texts go, and the photo dives into the coast, blurs and melts into the scene. The closing
            // plays it backwards, with the closing words in place of the texts.
            const texts = 1 - smooth(span(opening, 0, 0.3));
            this.fade(this.$refs.intro, texts, (1 - texts) * -24);
            const element = this.$refs.earth;
            element.style.opacity = String(earth);
            element.style.visibility = earth > 0 ? 'visible' : 'hidden';
            element.style.transform = `scale(${ZOOM ** (dive ** 1.7)})`;
            element.style.filter = dive > 0.5 ? `blur(${(8 * smooth(span(dive, 0.5, 1))).toFixed(2)}px)` : '';
            this.updateVideo();
            this.showLogo(texts > 0);

            if (! this.ready) {
                return;
            }

            const finale = 1 - smooth(span(closing, 0.15, 0.55));
            const { steps, step, fills, blackout, warp, distance } = this.story.overlays(this.progress);
            this.$refs.blackout.style.opacity = String(blackout);
            this.showWarp(warp, distance);
            steps.forEach((amount, index) => this.fade(this.$refs[`step${index}`], amount, (1 - amount) * 18));
            this.fade(this.$refs.finale, finale, (1 - finale) * 18);

            // The rail shows while the photo is gone.
            const rail = smooth(span(dive, 0.8, 1));
            this.$refs.rail.style.opacity = String(rail);
            this.$refs.rail.style.visibility = rail > 0 ? 'visible' : 'hidden';
            fills.forEach((fill, index) => this.$refs.rail.children[index]?.style.setProperty('--fill', String(fill)));

            if (step !== this.step) {
                this.step = step;
            }
        },

        /** The header shows its own logo once the big wordmark of the opening is gone. */
        showLogo(shown) {
            if (shown !== this.introShown) {
                this.introShown = shown;
                window.dispatchEvent(new CustomEvent('hero-logo-change'));
            }
        },

        /**
         * The time-lapse over the cut in the road: light trails stream past faster and faster and the counter of the
         * kilometres runs; the story jumps over the drive at its height.
         */
        showWarp(amount, distance) {
            const element = this.$refs.warp;
            element.style.opacity = String(amount);
            element.style.visibility = amount > 0.001 ? 'visible' : 'hidden';

            const kilometres = Math.round(distance / 10) * 10;

            if (kilometres !== this.shownDistance) {
                this.shownDistance = kilometres;
                this.$refs.odometer.textContent = kilometres.toLocaleString(document.documentElement.lang || undefined);
            }

            if (amount > 0.001) {
                this.drawStreaks(amount);
            }
        },

        /** The light trails of the time-lapse: a low-resolution canvas, its trails placed at random once. */
        sizeStreaks(width, height) {
            const canvas = this.$refs.streaks;
            canvas.width = Math.round(width / 2);
            canvas.height = Math.round(height / 2);

            if (! this.streaks.length) {
                const colours = ['255, 244, 222', '255, 196, 120', '255, 70, 50', '170, 205, 255'];
                this.streaks = Array.from({ length: 70 }, (_, index) => ({
                    y: Math.random(),
                    x: Math.random(),
                    length: 0.15 + Math.random() * 0.6,
                    speed: 0.6 + Math.random() * 1.4,
                    width: 0.5 + Math.random() * 2,
                    colour: colours[index % colours.length],
                }));
            }
        },

        drawStreaks(amount) {
            const canvas = this.$refs.streaks;
            const context = canvas.getContext('2d');
            const { width, height } = canvas;
            context.clearRect(0, 0, width, height);
            context.globalCompositeOperation = 'lighter';
            // The trails run with the scroll (the story's progress), and stretch as the time-lapse speeds up.
            const travel = this.progress * 60;

            for (const streak of this.streaks) {
                const length = streak.length * width * (0.4 + amount);
                const x = ((((streak.x - travel * streak.speed) % 1.6) + 1.6) % 1.6 - 0.3) * width;
                const y = (0.12 + streak.y * 0.82) * height;
                const gradient = context.createLinearGradient(x, 0, x + length, 0);
                gradient.addColorStop(0, `rgba(${streak.colour}, 0)`);
                gradient.addColorStop(0.85, `rgba(${streak.colour}, ${0.85 * amount})`);
                gradient.addColorStop(1, `rgba(${streak.colour}, 0)`);
                context.fillStyle = gradient;
                context.fillRect(x, y - streak.width / 2, length, streak.width);
            }
        },

        fade(element, amount, shift) {
            element.style.opacity = String(amount);
            element.style.transform = `translateY(${shift}px)`;
            element.style.visibility = amount > 0 ? 'visible' : 'hidden';
        },

        /**
         * The video of the Earth starts once the page has loaded, so its download doesn't hold back the photo and the texts;
         * not at all with reduced motion or the data saver on.
         */
        startVideo(reducedMotion) {
            if (! this.$refs.video || reducedMotion || navigator.connection?.saveData === true) {
                return;
            }

            const start = () => {
                this.videoWanted = true;
                this.updateVideo();
            };
            document.readyState === 'complete' ? start() : window.addEventListener('load', start, { once: true });
        },

        /** Plays the video while the photo of the Earth is seen, and pauses it once the scene or the page has covered it. */
        updateVideo() {
            const video = this.$refs.video;

            if (! video || ! this.videoWanted) {
                return;
            }

            const seen = this.visible && this.$refs.earth.style.visibility !== 'hidden';

            if (seen && ! this.videoPlaying) {
                this.videoPlaying = true;
                video.play().catch(() => (this.videoPlaying = false));
            } else if (! seen && this.videoPlaying) {
                this.videoPlaying = false;
                video.pause();
            }
        },

        /** Without the scene the section is the classic first screen: the video pauses once the page has covered it. */
        coverVideo() {
            const visible = window.scrollY < this.$el.offsetHeight;

            if (visible !== this.visible) {
                this.visible = visible;
                this.updateVideo();
            }
        },

        /** The sound of the video, off until asked for (browsers block it until a tap). */
        toggleSound() {
            const video = this.$refs.video;

            if (! video) {
                return;
            }

            video.muted = ! video.muted;
            this.muted = video.muted;

            if (! this.videoPlaying) {
                this.videoWanted = true;
                this.updateVideo();
            }
        },
    };
}
