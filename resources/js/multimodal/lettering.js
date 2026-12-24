/**
 * The lettering of the page: Cyrillic capitals drawn from parameters, so that any word fills the same frame.
 *
 * A container has one size whatever is inside; so do the headings: every word is set to one height and one width, and the
 * letters take the difference (wide in «Фура», narrow in «Контейнер») while their strokes keep their weight. The width can
 * be animated, which no installed font with Cyrillic allows in such a range.
 *
 * A glyph is a list of closed contours in a box `w` x 1000 (y runs down from the top of the capitals). Contours that wind
 * the other way cut holes (the non-zero rule).
 */

export const HEIGHT = 1000;

const K = 0.5523;

/** A rectangle whose four corners (top left, top right, bottom right, bottom left) have radii of their own. */
function rect(x0, y0, x1, y1, [a = 0, b = a, c = b, d = c] = [], hole = false) {
    const limit = Math.min(Math.abs(x1 - x0), Math.abs(y1 - y0)) / 2;
    const [tl, tr, br, bl] = [a, b, c, d].map((r) => Math.max(0, Math.min(r, limit)));
    const n = (value) => Math.round(value * 10) / 10;
    const m = 1 - K;

    if (hole) {
        return (
            `M${n(x0 + tl)} ${n(y0)}C${n(x0 + tl * m)} ${n(y0)} ${n(x0)} ${n(y0 + tl * m)} ${n(x0)} ${n(y0 + tl)}V${n(y1 - bl)}` +
            `C${n(x0)} ${n(y1 - bl * m)} ${n(x0 + bl * m)} ${n(y1)} ${n(x0 + bl)} ${n(y1)}H${n(x1 - br)}` +
            `C${n(x1 - br * m)} ${n(y1)} ${n(x1)} ${n(y1 - br * m)} ${n(x1)} ${n(y1 - br)}V${n(y0 + tr)}` +
            `C${n(x1)} ${n(y0 + tr * m)} ${n(x1 - tr * m)} ${n(y0)} ${n(x1 - tr)} ${n(y0)}Z`
        );
    }

    return (
        `M${n(x0 + tl)} ${n(y0)}H${n(x1 - tr)}C${n(x1 - tr * m)} ${n(y0)} ${n(x1)} ${n(y0 + tr * m)} ${n(x1)} ${n(y0 + tr)}` +
        `V${n(y1 - br)}C${n(x1)} ${n(y1 - br * m)} ${n(x1 - br * m)} ${n(y1)} ${n(x1 - br)} ${n(y1)}H${n(x0 + bl)}` +
        `C${n(x0 + bl * m)} ${n(y1)} ${n(x0)} ${n(y1 - bl * m)} ${n(x0)} ${n(y1 - bl)}V${n(y0 + tl)}` +
        `C${n(x0)} ${n(y0 + tl * m)} ${n(x0 + tl * m)} ${n(y0)} ${n(x0 + tl)} ${n(y0)}Z`
    );
}

/** The same contour turned upside down in its box: a nine is a six on its head. */
function turned(contour, w) {
    return contour.replace(/([MLHVC])([^MLHVCZ]*)/g, (_, command, rest) => {
        const numbers = rest.match(/-?\d+(\.\d+)?/g).map(Number);
        const flip = (value, index) => {
            const across = command === 'H' || (command !== 'V' && index % 2 === 0);

            return Math.round(((across ? w : HEIGHT) - value) * 10) / 10;
        };

        return command + numbers.map(flip).join(' ');
    });
}

/** A polygon, wound clockwise whichever way its points are given. */
function poly(points) {
    const area = points.reduce((sum, [x, y], index) => {
        const [nx, ny] = points[(index + 1) % points.length];

        return sum + x * ny - nx * y;
    }, 0);
    const list = area < 0 ? [...points].reverse() : points;

    return `M${list.map(([x, y]) => `${Math.round(x * 10) / 10} ${Math.round(y * 10) / 10}`).join('L')}Z`;
}

/** A slanted stroke between two heights: `d` is its width along the horizontal. */
const slant = (xa, ya, xb, yb, d) => poly([[xa, ya], [xa + d, ya], [xb + d, yb], [xb, yb]]);

/** The horizontal width of a slanted stroke that looks `t` thick. */
const spread = (t, dx, dy) => t * Math.hypot(1, dx / dy);

/** The measures of a letter `w` wide: stems, bars and the radii of the round corners. */
function measures(w) {
    const v = Math.min(300, 92 + w * 0.205);
    const t = Math.min(228, v * 0.8 + 6);
    const r = Math.min(400, w * 0.44);

    return { v, t, r, ri: Math.max(18, r - v * 0.82) };
}

const H = HEIGHT;

const GLYPHS = {
    О: (w, { v, t, r, ri }) => [rect(0, 0, w, H, [r]), rect(v, t, w - v, H - t, [ri], true)],
    С: (w, { v, t, r, ri }) => [rect(0, 0, w, H, [r]), rect(v, t, w - v, H - t, [ri], true), rect(w - v, 362, w, 638, [], true)],
    Г: (w, { v, t }) => [rect(0, 0, v, H), rect(0, 0, w, t)],
    Е: (w, { v, t }) => [rect(0, 0, v, H), rect(0, 0, w, t), rect(0, 500 - t * 0.46, w * 0.93, 500 + t * 0.46), rect(0, H - t, w, H)],
    Ё: (w, m) => [...GLYPHS.Е(w, m), rect(w * 0.5 - m.v * 1.02 - 26, -238, w * 0.5 - 26, -70), rect(w * 0.5 + 26, -238, w * 0.5 + 26 + m.v * 1.02, -70)],
    Т: (w, { v, t }) => [rect(0, 0, w, t), rect(w / 2 - v / 2, 0, w / 2 + v / 2, H)],
    Н: (w, { v, t }) => [rect(0, 0, v, H), rect(w - v, 0, w, H), rect(0, 500 - t / 2, w, 500 + t / 2)],
    П: (w, { v, t }) => [rect(0, 0, v, H), rect(w - v, 0, w, H), rect(0, 0, w, t)],
    И: (w, { v }) => {
        const d = Math.min(w * 0.62, spread(v * 0.84, w - v, H));
        const edge = Math.max(v, d);

        return [rect(0, 0, v, H), rect(w - v, 0, w, H), slant(w - edge, 0, edge - d, H, d)];
    },
    Й: (w, m) => {
        const half = Math.min(w * 0.36, 210);
        const s = m.t * 0.62;
        const c = w / 2;

        return [
            ...GLYPHS.И(w, m),
            rect(c - half, -238, c - half + s * 1.1, -66, [0, 0, 0, 84]),
            rect(c + half - s * 1.1, -238, c + half, -66, [0, 0, 84, 0]),
            rect(c - half, -66 - s * 0.8, c + half, -66, [0, 0, 84, 84]),
        ];
    },
    А: (w, { v, t }) => {
        const d = Math.min(w * 0.42, spread(v * 0.96, w * 0.32, H));
        const top = d * 0.62;
        const bar = [630, 630 + t * 0.82];
        const edge = (y) => (w / 2 - top) * (1 - y / H);

        return [
            slant(w / 2 - top, 0, 0, H, d),
            slant(w / 2 + top - d, 0, w - d, H, d),
            poly([[edge(bar[0]) + d * 0.5, bar[0]], [w - edge(bar[0]) - d * 0.5, bar[0]], [w - edge(bar[1]) - d * 0.5, bar[1]], [edge(bar[1]) + d * 0.5, bar[1]]]),
        ];
    },
    Л: (w, { v, t }) => {
        // The left leg leans and curls into a foot; the right one is a stem.
        const d = v * 0.98;
        const [a, b] = [w * 0.17, w * 0.11];
        const leg =
            `M${a} 0H${a + d}L${b + d} ${H - t * 1.6}C${b + d} ${H - t * 0.46} ${b + d * 0.6} ${H} ${b + d * 0.06} ${H}H0V${H - t}` +
            `H${b * 0.2}C${b * 0.76} ${H - t} ${b} ${H - t * 1.12} ${b + (a - b) * 0.22} ${H - t * 1.75}Z`;

        return [rect(w - v, 0, w, H), rect(a, 0, w, t), leg];
    },
    Д: (w, { v, t }) => {
        const inset = w * 0.11;
        const d = v * 0.98;

        return [
            rect(0, H - t, w, H),
            rect(0, H - t, v * 0.78, H + 178),
            rect(w - v * 0.78, H - t, w, H + 178),
            rect(w - inset - v, 0, w - inset, H),
            rect(inset * 1.9, 0, w - inset, t),
            slant(inset * 1.9, 0, inset * 0.95, H - t + 2, d),
        ];
    },
    К: (w, { v }) => {
        const d = Math.min(w * 0.5, spread(v * 0.94, w - v * 1.5, 560));
        const root = v * 0.72;
        const at = (y) => root + (w - d - root) * (1 - y / 610);

        const leg = poly([[at(400), 400], [at(400) + d * 0.95, 400], [w, H], [w - d * 1.02, H]]);

        return [rect(0, 0, v, H), slant(w - d, 0, root, 610, d), leg];
    },
    М: (w, { v }) => {
        const d = Math.min(w * 0.36, spread(v * 0.86, w / 2 - v * 0.6, 860));

        const edge = Math.max(v, d);

        return [rect(0, 0, v, H), rect(w - v, 0, w, H), slant(edge - d, 0, w / 2 - d / 2, 830, d), slant(w - edge, 0, w / 2 - d / 2, 830, d)];
    },
    Р: (w, { v, t, r, ri }) => [rect(0, 0, v, H), rect(0, 0, w, 652, [0, Math.min(r, 326), Math.min(r, 326), 0]), rect(v, t, w - v, 652 - t, [0, Math.min(ri, 150), Math.min(ri, 150), 0], true)],
    В: (w, { v, t, r, ri }) => {
        const q = Math.min(r * 0.86, 262);
        const qi = Math.min(ri, 100);
        const h = t * 0.92;

        return [
            rect(0, 0, w * 0.955, 508 + h * 0.18, [0, q, q * 0.8, 0]),
            rect(0, 508 - h * 0.5, w, H, [0, q * 0.8, q, 0]),
            rect(v, h, w * 0.955 - v, 508 - h * 0.5, [0, qi, qi, 0], true),
            rect(v, 508 + h * 0.46, w - v, H - h, [0, qi, qi, 0], true),
        ];
    },
    Я: (w, { v, t, r, ri }) => {
        const d = Math.min(w * 0.5, spread(v * 0.96, w * 0.22, 380));

        return [
            rect(w - v, 0, w, H),
            rect(0, 0, w, 640, [Math.min(r, 320), 0, 0, Math.min(r, 320)]),
            rect(v, t, w - v, 640 - t, [Math.min(ri, 150), 0, 0, Math.min(ri, 150)], true),
            slant(w * 0.24, 610, 0, H, d),
        ];
    },
    У: (w, { v, t }) => {
        const d = Math.min(w * 0.44, spread(v * 0.96, w * 0.42, H));
        const foot = w * 0.3;
        const long = (y) => w - d + (foot - (w - d)) * (y / H);

        return [
            slant(w - d, 0, foot, H, d),
            slant(0, 0, long(640) + d * 0.02, 640, d),
            poly([[w * 0.1, H - t], [long(H - t) + d * 0.6, H - t], [long(H - 40) + d * 0.6, H], [w * 0.1, H]]),
        ];
    },
    Ф: (w, { v, t, r, ri }) => {
        const [top, low] = [112, 832];
        const h = t * 0.9;

        return [
            rect(0, top, w, low, [Math.min(r, 360)]),
            rect(v * 0.94, top + h, w - v * 0.94, low - h, [Math.min(ri, 190)], true),
            rect(w / 2 - v / 2, 0, w / 2 + v / 2, H),
        ];
    },
    З: (w, { v, t, r, ri }) => {
        const q = Math.min(r * 0.86, 262);
        const qi = Math.min(ri, 100);
        const h = t * 0.94;
        const top = w * 0.955;

        return [
            rect(0, 0, top, 508, [q, q, q * 0.7, 0]),
            rect(0, 508, w, H, [0, q * 0.7, q, q]),
            rect(w * 0.34, 508 - h / 2, top - v * 0.4, 508 + h / 2),
            rect(v, h, top - v, 508 - h / 2, [qi, qi, qi, 0], true),
            rect(v, 508 + h / 2, w - v, H - h, [0, qi, qi, qi], true),
            rect(0, 312, v, 690, [], true),
            rect(v, 508 - h / 2, w * 0.34, 508 + h / 2, [], true),
        ];
    },
    0: (w, m) => GLYPHS.О(w, m),
    1: (w, { v, t }) => [rect(w - v, 0, w, H), poly([[0, 236], [w - v, 0], [w - v * 0.9, 0], [w - v * 0.9, t * 1.12], [0, 236 + t * 1.06]])],
    2: (w, { v, t, r, ri }) => {
        const q = Math.min(r, 300);
        const d = Math.max(v, Math.min(w * 0.7, spread(v * 0.86, w - v, 420)));
        // The stem runs into the slanted stroke without a step, however wide the stroke is.
        const step = ((d - v) * (H - t + 1 - 469)) / (w - d);

        return [
            rect(0, 0, w, 470, [q, q, 0, 0]),
            rect(v, t, w - v, 470, [Math.min(ri, 130), Math.min(ri, 130), 0, 0], true),
            rect(0, 336, v, 470, [], true),
            poly([[w - v, 469 - step], [w - v, 469], [w, 469], [d, H - t + 1], [0, H - t + 1]]),
            rect(0, H - t, w, H),
        ];
    },
    3: (w, m) => GLYPHS.З(w, m),
    4: (w, { v, t }) => {
        const right = w * 0.88;
        const d = Math.min(w * 0.5, spread(v * 0.9, right - v, 700));

        return [rect(right - v, 0, right, H), slant(right - Math.max(d, v), 0, 0, 640, d), rect(0, 640, w, 640 + t)];
    },
    5: (w, { v, t, r, ri }) => {
        const q = Math.min(r, 300);

        return [
            rect(0, 0, w * 0.95, t),
            rect(0, 0, v * 0.96, 520),
            rect(0, 372, w, H, [0, q, q, q]),
            rect(v, 372 + t * 0.96, w - v, H - t, [0, Math.min(ri, 130), Math.min(ri, 130), Math.min(ri, 130, H - t - 700)], true),
            rect(0, 372 + t * 0.96, v, 700, [], true),
        ];
    },
    6: (w, { v, t, r, ri }) => {
        const q = Math.min(r, 330);
        const qi = Math.min(ri, 130);
        // The arm ends here; its two curves end above.
        const arm = 292;

        return [
            rect(0, 0, w, H, [q, Math.min(q, arm), q, q]),
            rect(v, t, w - v, 404, [qi, Math.min(qi, arm - t), 0, 0], true),
            // The gap between the arm and the bowl, whose shoulder is round again.
            rect(w - v, arm, w, 620, [], true),
            rect(w - v, 404, w, 620, [0, 216, 0, 0]),
            rect(v, 404 + t * 0.94, w - v, H - t, [qi], true),
        ];
    },
    9: (w, m) => GLYPHS[6](w, m).map((contour) => turned(contour, w)),
    7: (w, { v, t }) => {
        const d = Math.min(w * 0.7, spread(v * 0.96, w * 0.44, H - t));

        return [rect(0, 0, w, t), slant(w - Math.max(d, v), t - 1, w * 0.16, H, d)];
    },
    8: (w, { v, t, r, ri }) => {
        const q = Math.min(r * 0.86, 262);
        const qi = Math.min(ri, 100);
        const h = t * 0.94;
        const edge = w * 0.03;

        return [
            rect(edge, 0, w - edge, 508, [q, q, q * 0.7, q * 0.7]),
            rect(0, 508, w, H, [q * 0.7, q * 0.7, q, q]),
            rect(v * 0.5, 508 - h / 2, w - v * 0.5, 508 + h / 2),
            rect(v + edge, h, w - v - edge, 508 - h / 2, [qi], true),
            rect(v, 508 + h / 2, w - v, H - h, [qi], true),
        ];
    },
    ',': (w, { t }) => [poly([[0, H - t * 1.02], [w, H - t * 1.02], [w, H], [w * 0.62, H + 190], [w * 0.05, H + 190], [w * 0.36, H], [0, H]])],
};

/** How wide a letter is beside the others, and the air it needs on each side. */
const SHARE = { М: 1.24, Ф: 1.26, Д: 1.12, К: 1.03, Г: 0.84, Е: 0.88, Ё: 0.88, Т: 0.94, Р: 0.94, З: 0.92, В: 0.98, У: 1.02, А: 1.08, Л: 1.04, Я: 0.98, 1: 0.6, 4: 1.04, 7: 0.9, ',': 0 };
const TIGHT = { ГА: -0.12, ТА: -0.1, АТ: -0.1, УЗ: -0.05, РУ: -0.03, УР: -0.03, РА: -0.07, ГО: -0.02 };

/**
 * Lay a word out in `width` (in units of the glyphs, 1000 is the height of a capital).
 *
 * @returns {{ letters: { char: string, x: number, width: number, d: string }[], width: number }}
 */
export function layout(text, width, { gap = 46, space = 0.34 } = {}) {
    const chars = [...text.toUpperCase()];
    const comma = 170;
    let units = 0;
    let fixed = 0;

    chars.forEach((char, index) => {
        const pair = TIGHT[char + (chars[index + 1] ?? '')] ?? 0;

        if (char === ' ') {
            units += space;
        } else if (char === ',') {
            fixed += comma + gap;
        } else {
            units += (SHARE[char] ?? 1) + pair;
            fixed += index < chars.length - 1 && chars[index + 1] !== ' ' ? gap : 0;
        }
    });

    const unit = (width - fixed + (chars.at(-1) === ',' ? gap : 0)) / units;
    const letters = [];
    let x = 0;

    chars.forEach((char, index) => {
        if (char === ' ') {
            x += space * unit;

            return;
        }

        const w = char === ',' ? comma : (SHARE[char] ?? 1) * unit;
        const m = measures(char === ',' ? 600 : w / (SHARE[char] ?? 1));
        letters.push({ char, x, width: w, d: GLYPHS[char](w, m).join('') });
        x += w + (TIGHT[char + (chars[index + 1] ?? '')] ?? 0) * unit + (chars[index + 1] === ' ' ? 0 : gap);
    });

    return { letters, width };
}
