/** Prints the outlines of a word of the page's lettering as JSON, for `cargo.py`: node outline.mjs ГРУЗ 5180 > cargo.json */

import { layout } from '../../js/multimodal/lettering.js';

const [word, width] = process.argv.slice(2);

/** Turn the path of a glyph into closed polylines. */
function flatten(d) {
    const contours = [];
    let points = [];
    let [x, y] = [0, 0];

    for (const [, command, rest] of d.matchAll(/([MLHVCZ])([^MLHVCZ]*)/g)) {
        const n = (rest.match(/-?\d+(\.\d+)?/g) ?? []).map(Number);

        if (command === 'M') {
            points = [[([x, y] = n), [x, y]][1]];
        } else if (command === 'L') {
            for (let index = 0; index < n.length; index += 2) {
                [x, y] = [n[index], n[index + 1]];
                points.push([x, y]);
            }
        } else if (command === 'H' || command === 'V') {
            [x, y] = command === 'H' ? [n[0], y] : [x, n[0]];
            points.push([x, y]);
        } else if (command === 'C') {
            const [x0, y0] = [x, y];
            const [x1, y1, x2, y2, x3, y3] = n;

            for (let step = 1; step <= 10; step++) {
                const t = step / 10;
                const u = 1 - t;
                points.push([
                    u ** 3 * x0 + 3 * u * u * t * x1 + 3 * u * t * t * x2 + t ** 3 * x3,
                    u ** 3 * y0 + 3 * u * u * t * y1 + 3 * u * t * t * y2 + t ** 3 * y3,
                ]);
            }

            [x, y] = [x3, y3];
        } else {
            contours.push(points);
        }
    }

    return contours;
}

const { letters } = layout(word, Number(width), { gap: 130 });
console.log(JSON.stringify(letters.map(({ char, x, width: w, d }) => ({ char, x, width: w, contours: flatten(d) }))));
