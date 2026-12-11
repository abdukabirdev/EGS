import Lenis from 'lenis';
import 'lenis/dist/lenis.css';
import brandMarquee from './brand-marquee';
import fluidGlass from './fluid-glass';
import heroCrane from './hero-crane';
import tacticalButton from './tactical-button';

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Smooth, eased page scrolling. Lenis honours reduced motion by itself, follows in-page anchor links (with their scroll-margin)
 * and pauses while a dialog locks the page scroll; scrollable dialogs opt out of it with `data-lenis-prevent`.
 */
window.lenis = new Lenis({
    autoRaf: true,
    anchors: true,
    autoToggle: true,
    // A long, clearly felt glide: the page keeps floating for about a second after the wheel stops. The default lerp of 0.1
    // (and the 1.2s expo easing of the Lenis demo, which moves almost the same) covers 90% of a step in 0.4s and is barely noticeable.
    // Touch scrolling stays native, so phones keep their own momentum.
    lerp: 0.06,
});

let turnstileScript = null;

/**
 * Loads the Cloudflare Turnstile script once, when the first form with a captcha appears.
 */
const loadTurnstile = () => turnstileScript ??= new Promise((resolve, reject) => {
    const script = document.createElement('script');

    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    script.async = true;
    script.onload = () => resolve(window.turnstile);
    script.onerror = () => {
        turnstileScript = null;
        reject(new Error('Turnstile could not be loaded.'));
    };

    document.head.append(script);
});

document.addEventListener('alpine:init', () => {
    // The two animated looks of x-site.button, chosen in the admin panel.
    window.Alpine.data('tacticalButton', tacticalButton);
    window.Alpine.data('fluidGlass', fluidGlass);

    // The 3D crane scene of the home page hero; three.js itself loads only when the hero is on the page.
    window.Alpine.data('heroCrane', heroCrane);

    // The "Trusted brands" marquee, which can also be wound by hand.
    window.Alpine.data('brandMarquee', brandMarquee);

    /**
     * Switches the steps of a section, e.g. the logistics solutions.
     * When the section's panel (`x-ref="panel"`) is sticky (desktop, and phones or tablets tall enough), the panel stays pinned while
     * the page scrolls, each step stays active for an equal share of the section's extra scroll height, and only then the page moves on.
     * Otherwise (short screens) the steps are switched by clicking them.
     */
    window.Alpine.data('scrollSteps', (count) => ({
        active: 0,
        count,
        markerOffset: 0,

        init() {
            this.update();
            this.$watch('active', () => this.moveMarker());
        },

        isPinned() {
            return getComputedStyle(this.$refs.panel).position === 'sticky';
        },

        stickyTop() {
            return parseFloat(getComputedStyle(this.$refs.panel).top) || 0;
        },

        scrollRange() {
            return this.$el.offsetHeight - this.$refs.panel.offsetHeight;
        },

        update() {
            this.moveMarker();

            if (! this.isPinned()) {
                return;
            }

            const range = this.scrollRange();

            if (range <= 0) {
                return;
            }

            const progress = Math.min(Math.max((this.stickyTop() - this.$el.getBoundingClientRect().top) / range, 0), 0.9999);

            this.active = Math.floor(progress * this.count);
        },

        /**
         * Moves the white marker on the vertical line next to the active step.
         */
        moveMarker() {
            const first = this.$refs.step0;
            const current = this.$refs[`step${this.active}`];

            this.markerOffset = first && current ? current.offsetTop - first.offsetTop : 0;
        },

        go(index) {
            if (! this.isPinned()) {
                this.active = index;

                return;
            }

            const sectionTop = window.scrollY + this.$el.getBoundingClientRect().top;
            const stepHeight = this.scrollRange() / this.count;

            window.lenis.scrollTo(sectionTop - this.stickyTop() + (index + 0.5) * stepHeight, { force: true });
        },
    }));

    /**
     * Counts a figure such as "640+" up from zero when it scrolls into view (`x-intersect.once="start()"`).
     * The text around the number and its thousands separator are kept; a value without a number is shown as is.
     */
    window.Alpine.data('countUp', (value, duration = 2000) => ({
        display: value,

        init() {
            if (this.parts() && ! prefersReducedMotion()) {
                this.display = this.format(0);
            }
        },

        /**
         * Splits the value into the text around the number and the number itself. A "." or "," followed by one or two
         * digits at the end is a decimal mark ("98.5%", "1,5M"); any other separator groups thousands ("1 250", "12,000").
         */
        parts() {
            const [, prefix, digits, suffix] = value.match(/^(\D*)(\d[\d\s.,]*\d|\d)(.*)$/) ?? [];

            if (digits === undefined) {
                return null;
            }

            const [, integer, decimalMark = '', fraction = ''] = digits.match(/^(.*?)(?:([.,])(\d{1,2}))?$/);

            return {
                prefix,
                suffix,
                decimalMark,
                decimals: fraction.length,
                target: Number(`${integer.replace(/\D/g, '')}.${fraction || '0'}`),
                separator: integer.match(/\D/)?.[0] ?? '',
            };
        },

        format(number) {
            const { prefix, suffix, separator, decimalMark, decimals } = this.parts();
            const [integer, fraction] = number.toFixed(decimals).split('.');
            const digits = separator ? integer.replace(/\B(?=(\d{3})+(?!\d))/g, separator) : integer;

            return `${prefix}${digits}${fraction ? decimalMark + fraction : ''}${suffix}`;
        },

        start() {
            if (! this.parts() || prefersReducedMotion()) {
                return;
            }

            const { target } = this.parts();
            const startedAt = performance.now();

            const tick = (now) => {
                const progress = Math.min((now - startedAt) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 4);

                this.display = this.format(target * eased);

                if (progress < 1) {
                    requestAnimationFrame(tick);
                }
            };

            requestAnimationFrame(tick);
        },
    }));

    /**
     * Moves the satellites of an SVG illustration around an elliptical orbit while it is on screen.
     * Each satellite is a `[data-orbit-angle]` group with a `circle` (the node) and a `line` (the spoke from the node to the centre).
     */
    window.Alpine.data('orbit', ({ cx, cy, rx, ry, degreesPerSecond = 12 }) => ({
        frame: null,
        observer: null,

        init() {
            if (prefersReducedMotion()) {
                return;
            }

            const satellites = [...this.$el.querySelectorAll('[data-orbit-angle]')].map((satellite) => ({
                angle: Number(satellite.dataset.orbitAngle),
                node: satellite.querySelector('circle'),
                spoke: satellite.querySelector('line'),
            }));
            let previousTime = null;

            const tick = (time) => {
                const turn = previousTime === null ? 0 : ((time - previousTime) / 1000) * degreesPerSecond;

                previousTime = time;

                satellites.forEach((satellite) => {
                    satellite.angle = (satellite.angle + turn) % 360;

                    const radians = (satellite.angle * Math.PI) / 180;
                    const x = cx + rx * Math.cos(radians);
                    const y = cy + ry * Math.sin(radians);

                    satellite.node?.setAttribute('cx', x);
                    satellite.node?.setAttribute('cy', y);
                    satellite.spoke?.setAttribute('x1', x);
                    satellite.spoke?.setAttribute('y1', y);
                });

                this.frame = requestAnimationFrame(tick);
            };

            this.observer = new IntersectionObserver(([entry]) => {
                cancelAnimationFrame(this.frame);

                if (entry.isIntersecting) {
                    previousTime = null;
                    this.frame = requestAnimationFrame(tick);
                }
            });
            this.observer.observe(this.$el);
        },

        destroy() {
            this.observer?.disconnect();
            cancelAnimationFrame(this.frame);
        },
    }));

    /**
     * The Cloudflare Turnstile captcha of a form. The token it gives goes into the component's `captchaToken`
     * (sent with the next submit); the server dispatches `captcha-reset` once it has used the token.
     */
    window.Alpine.data('captcha', (siteKey, language) => ({
        widgetId: null,

        init() {
            this.$wire.$on('captcha-reset', () => this.reset());

            loadTurnstile().then((turnstile) => {
                if (! this.$el.isConnected) {
                    return;
                }

                this.widgetId = turnstile.render(this.$el, {
                    sitekey: siteKey,
                    language,
                    // The flexible widget is at least 300px wide; a small phone (320px) gets the compact one so the form does not stick out.
                    size: this.$el.offsetWidth < 300 ? 'compact' : 'flexible',
                    theme: 'light',
                    callback: (token) => { this.$wire.captchaToken = token; },
                    'expired-callback': () => { this.$wire.captchaToken = ''; },
                    'error-callback': () => { this.$wire.captchaToken = ''; },
                });
            }).catch(() => {});
        },

        reset() {
            this.$wire.captchaToken = '';

            if (this.widgetId !== null) {
                window.turnstile.reset(this.widgetId);
            }
        },

        destroy() {
            if (this.widgetId !== null) {
                window.turnstile.remove(this.widgetId);
            }
        },
    }));

    /**
     * `x-reveal` marks the element with [data-revealed] once a fifth of it is on screen, which starts its `reveal-*` transitions.
     */
    window.Alpine.directive('reveal', (el, directive, { cleanup }) => {
        const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) {
                el.setAttribute('data-revealed', '');
                observer.disconnect();
            }
        }, { threshold: 0.2 });

        observer.observe(el);
        cleanup(() => observer.disconnect());
    });
});

const contentComparison = document.getElementById('content-comparison');

if (contentComparison) {
    import('./content-comparison').then(({ default: compareContent }) => compareContent(contentComparison));
}
