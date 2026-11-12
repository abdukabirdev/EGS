/**
 * The label of a "tactical" button (x-site.button, after the Tactical Button of the Framer marketplace) is decoded from random signs,
 * left to right, when the pointer enters the button (or the [data-tactical-trigger] card it sits in) or the keyboard focuses it.
 * Every text of the label starts 60ms after the previous one and takes 600ms; leaving the button puts the label back at once.
 * The label is set in a monospaced font, so the signs keep the width of the button. Unlike the original the signs have no "-" and "/":
 * a line may break after them, which would make a wrapping label (on a phone) jump.
 *
 * Nothing happens with reduced motion or on touch screens. A text that Livewire replaces meanwhile is left as it is.
 */

const signs = '01#@%*+=_';
const duration = 600;
const stagger = 60;

const randomSign = () => signs[Math.floor(Math.random() * signs.length)];

export default () => {
    let texts = [];
    let frame = null;
    let startedAt = 0;
    let listeners = [];

    const step = (now) => {
        let running = false;

        for (const text of texts) {
            if (text.node.nodeValue !== text.written) {
                continue;
            }

            const progress = Math.min(Math.max((now - startedAt - text.delay) / duration, 0), 1);
            const decoded = Math.floor(text.characters.length * progress);

            text.written = progress === 0
                ? text.original
                : text.characters.map((character, index) => (index < decoded || /\s/.test(character) ? character : randomSign())).join('');
            text.node.nodeValue = text.written;
            running ||= progress < 1;
        }

        frame = running ? requestAnimationFrame(step) : null;
    };

    const reset = () => {
        cancelAnimationFrame(frame);
        frame = null;

        for (const text of texts) {
            if (text.node.nodeValue === text.written) {
                text.node.nodeValue = text.original;
            }
        }

        texts = [];
    };

    const decode = (root) => {
        reset();

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
            acceptNode: (node) => (node.nodeValue.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT),
        });

        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            texts.push({
                node,
                original: node.nodeValue,
                characters: [...node.nodeValue],
                written: node.nodeValue,
                delay: texts.length * stagger,
            });
        }

        startedAt = performance.now();
        frame = requestAnimationFrame(step);
    };

    return {
        init() {
            const trigger = this.$el.closest('[data-tactical-trigger]') ?? this.$el;

            const listen = (target, type, handler) => {
                target.addEventListener(type, handler);
                listeners.push(() => target.removeEventListener(type, handler));
            };

            listen(trigger, 'pointerenter', (event) => event.pointerType !== 'touch' && decode(this.$el));
            listen(trigger, 'pointerleave', reset);
            listen(this.$el, 'focus', () => this.$el.matches(':focus-visible') && decode(this.$el));
            listen(this.$el, 'blur', reset);
        },

        destroy() {
            listeners.forEach((remove) => remove());
            listeners = [];
            reset();
        },
    };
};
