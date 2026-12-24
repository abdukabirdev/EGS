import gsap from 'gsap';
import { HEIGHT, layout } from './lettering.js';

/** The width of the text column in the layout of 1512 px. */
const COLUMN = 1448;
const SVG = 'http://www.w3.org/2000/svg';
const rise = gsap.parseEase('expo.out');
const sink = gsap.parseEase('power3.in');
const stretch = gsap.parseEase('power3.out');

/** A line of lettering in an SVG that fills its holder. */
export class Word {
    constructor(holder, { text = holder.dataset.word, height = Number(holder.dataset.height), width = Number(holder.dataset.width ?? COLUMN) } = {}) {
        this.text = text;
        this.width = (width / height) * HEIGHT;
        this.svg = document.createElementNS(SVG, 'svg');
        this.svg.setAttribute('viewBox', `0 0 ${this.width} ${HEIGHT}`);
        this.svg.setAttribute('aria-hidden', 'true');
        // The letters come up from under the baseline, so they are cut there; the marks over Ё and Й stay whole.
        const id = `word-${Math.random().toString(36).slice(2)}`;
        this.svg.innerHTML = `<clipPath id="${id}"><rect x="-40" y="-250" width="${this.width + 80}" height="${HEIGHT + 250 + 200}"/></clipPath><g clip-path="url(#${id})"></g>`;
        this.group = this.svg.lastChild;
        holder.append(this.svg);
        this.draw(1);
        this.last = '';
    }

    /** Set the word in a share of its full width. The strokes keep their weight, only the letters get narrower. */
    draw(share) {
        const { letters } = layout(this.text, this.width * share);

        while (this.group.childElementCount < letters.length) {
            this.group.append(document.createElementNS(SVG, 'path'));
        }

        letters.forEach(({ x, d }, index) => {
            const path = this.group.children[index];
            path.setAttribute('d', d);
            path.dataset.x = x;
        });
        this.share = share;
    }

    /** `enter` and `leave` run from 0 to 1. While it enters, the word also stretches to the full width of the page. */
    show(enter, leave = 0) {
        const key = `${enter.toFixed(4)}/${leave.toFixed(4)}`;

        if (key === this.last) {
            return;
        }

        this.last = key;
        const hidden = enter <= 0 || leave >= 1;
        this.svg.style.visibility = hidden ? 'hidden' : 'inherit';

        if (hidden) {
            return;
        }

        const share = 0.56 + 0.44 * stretch(enter);

        if (Math.abs(share - this.share) > 0.0004) {
            this.draw(share);
        }

        const paths = [...this.group.children];
        const lag = 0.42 / Math.max(1, paths.length - 1);
        paths.forEach((path, index) => {
            const up = rise(gsap.utils.clamp(0, 1, (enter - index * lag) / 0.58));
            const gone = sink(gsap.utils.clamp(0, 1, (leave - index * lag) / 0.58));
            path.setAttribute('transform', `translate(${path.dataset.x} ${(1 - up) * 1240 - gone * 1560})`);
        });
    }
}

/** A number of the facts in the same lettering, as wide as its digits need. */
export function drawFigure(holder) {
    const text = holder.dataset.figure;
    const units = [...text].reduce((sum, char) => sum + (char === ',' ? 216 : char === '1' ? 420 : 620), 0);
    const { letters } = layout(text, units);
    holder.innerHTML =
        `<svg viewBox="0 0 ${units} ${HEIGHT}" role="img" aria-label="${text}">` +
        letters.map(({ x, d }) => `<path transform="translate(${x.toFixed(1)} 0)" d="${d}"/>`).join('') +
        '</svg>';
}

/** The figure of the scale, five digits over the full width. */
export class Scale {
    constructor(holder) {
        this.height = 400;
        this.width = (COLUMN / this.height) * HEIGHT;
        holder.innerHTML = `<svg viewBox="0 0 ${this.width} ${HEIGHT}" preserveAspectRatio="none"></svg>`;
        this.svg = holder.firstChild;
    }

    set(kilograms) {
        const { letters } = layout(String(Math.round(kilograms)).padStart(5, '0'), this.width);
        this.svg.innerHTML = letters.map(({ x, d }) => `<path transform="translate(${x.toFixed(1)} 0)" d="${d}"/>`).join('');
    }
}
