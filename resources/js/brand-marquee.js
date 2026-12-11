/**
 * The "Trusted brands" marquee (x-site.brands-strip). The logos run to the left in a seamless loop of two copies of the list
 * (`x-ref="track"`), one list every `secondsPerLoop` seconds, and come to a soft stop while the mouse is over them.
 *
 * They can also be wound by hand, both ways: dragged with the mouse, swiped on a touch screen (a vertical swipe still scrolls the page)
 * or scrolled sideways on a trackpad or with Shift and the mouse wheel. A drag or a swipe keeps gliding after it is let go and slows down,
 * then the loop eases back into its own pace.
 *
 * With reduced motion the logos only move by hand, without the glide. Nothing runs while the strip is off screen.
 */

// How quickly (per second) the speed settles to the loop's pace, or to a stop under the mouse, after a change.
const settling = 3;

// The last moments of a drag that give the speed it is let go with.
const releaseWindow = 100;

export default (secondsPerLoop) => {
    let offset = 0;
    let velocity = 0;
    let loopWidth = 0;
    let isHovered = false;
    let drag = null;
    let frame = null;
    let previousTime = null;
    let listeners = null;
    let resizeObserver = null;
    let visibilityObserver = null;

    const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    return {
        init() {
            const track = this.$refs.track;
            const firstList = track.firstElementChild;

            const render = () => {
                const shift = loopWidth > 0 ? ((offset % loopWidth) + loopWidth) % loopWidth : 0;

                track.style.transform = `translate3d(${-shift}px, 0, 0)`;
            };

            const tick = (time) => {
                const seconds = previousTime === null ? 0 : Math.min((time - previousTime) / 1000, 0.1);

                previousTime = time;

                if (!drag) {
                    const pace = isHovered || reducedMotion() ? 0 : loopWidth / secondsPerLoop;

                    velocity += (pace - velocity) * (1 - Math.exp(-seconds * settling));
                    offset += velocity * seconds;
                    render();
                }

                frame = requestAnimationFrame(tick);
            };

            const release = (event, keepsGliding) => {
                if (!drag || event.pointerId !== drag.pointerId) {
                    return;
                }

                const samples = drag.samples.filter((sample) => event.timeStamp - sample.time <= releaseWindow);
                const first = samples[0];
                const last = samples.at(-1);
                const duration = last && first ? (last.time - first.time) / 1000 : 0;

                velocity = keepsGliding && !reducedMotion() && duration > 0 ? (first.x - last.x) / duration : 0;
                drag = null;
            };

            listeners = new AbortController();

            const { signal } = listeners;

            this.$el.addEventListener('pointerenter', (event) => {
                isHovered = event.pointerType === 'mouse';
            }, { signal });

            this.$el.addEventListener('pointerleave', () => {
                isHovered = false;
            }, { signal });

            this.$el.addEventListener('pointerdown', (event) => {
                if (event.button !== 0) {
                    return;
                }

                this.$el.setPointerCapture(event.pointerId);
                drag = {
                    pointerId: event.pointerId,
                    x: event.clientX,
                    offset,
                    samples: [{ x: event.clientX, time: event.timeStamp }],
                };
                velocity = 0;
            }, { signal });

            this.$el.addEventListener('pointermove', (event) => {
                if (!drag || event.pointerId !== drag.pointerId) {
                    return;
                }

                offset = drag.offset - (event.clientX - drag.x);
                drag.samples.push({ x: event.clientX, time: event.timeStamp });
                drag.samples = drag.samples.filter((sample) => event.timeStamp - sample.time <= releaseWindow);
                render();
            }, { signal });

            this.$el.addEventListener('pointerup', (event) => release(event, true), { signal });

            // The browser took the touch over for a vertical page scroll (or the pointer was lost): no glide.
            this.$el.addEventListener('pointercancel', (event) => release(event, false), { signal });

            // A sideways trackpad swipe or Shift + wheel; vertical wheeling keeps scrolling the page.
            this.$el.addEventListener('wheel', (event) => {
                if (Math.abs(event.deltaX) <= Math.abs(event.deltaY)) {
                    return;
                }

                event.preventDefault();
                offset += event.deltaX * (event.deltaMode === WheelEvent.DOM_DELTA_LINE ? 16 : 1);
                render();
            }, { passive: false, signal });

            this.$el.addEventListener('dragstart', (event) => event.preventDefault(), { signal });

            // The lazy logos widen the list as they load.
            resizeObserver = new ResizeObserver(() => {
                loopWidth = firstList.offsetWidth;
                render();
            });
            resizeObserver.observe(firstList);

            visibilityObserver = new IntersectionObserver(([entry]) => {
                cancelAnimationFrame(frame);
                frame = null;

                if (entry.isIntersecting) {
                    previousTime = null;
                    frame = requestAnimationFrame(tick);
                }
            });
            visibilityObserver.observe(this.$el);
        },

        destroy() {
            listeners?.abort();
            resizeObserver?.disconnect();
            visibilityObserver?.disconnect();
            cancelAnimationFrame(frame);
        },
    };
};
