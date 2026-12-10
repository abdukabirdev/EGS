/**
 * The photos of the film hero (see ./stage.js) and what is worked out from them once, on load, so a frame only copies
 * pictures: the cut-outs graded to the light of each scene, the EGS wordmark painted on the box, the reflections on wet
 * ground, the water of the sea split into its light and its waves, and the edge colours of the blurred fill on phones.
 */

/** Loads an image and waits until it can be drawn. */
export async function loadImage(url) {
    const image = new Image();
    image.decoding = 'async';
    image.src = url;
    await image.decode();

    return image;
}

/** A canvas of the given size and its 2D context. */
export function createCanvas(width, height, options = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width));
    canvas.height = Math.max(1, Math.round(height));

    return { canvas, context: canvas.getContext('2d', options) };
}

/**
 * The logo of the page as a white picture, at eight times the size of its viewBox (the SVG on the page is the source).
 *
 * @param {SVGSVGElement} svg
 * @returns {Promise<HTMLImageElement>}
 */
export function wordmarkImage(svg) {
    const clone = svg.cloneNode(true);
    clone.querySelectorAll('path').forEach((path) => path.setAttribute('fill', '#ffffff'));

    const [, , width, height] = clone.getAttribute('viewBox').split(/\s+/).map(Number);
    clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    clone.setAttribute('width', String(width * 8));
    clone.setAttribute('height', String(height * 8));
    clone.removeAttribute('class');

    const url = URL.createObjectURL(new Blob([clone.outerHTML], { type: 'image/svg+xml' }));

    return loadImage(url).finally(() => URL.revokeObjectURL(url));
}

/**
 * The box with the white EGS wordmark painted on its side: the paint follows the ridges of the corrugated wall, so it
 * takes their light and shade.
 *
 * @param {HTMLImageElement} box The cut-out of the box.
 * @param {HTMLImageElement} wordmark
 * @param {{ x: number, y: number, width: number, height: number }} side The side wall, in the cut-out's pixels.
 */
export function paintWordmark(box, wordmark, side) {
    const { canvas, context } = createCanvas(box.width, box.height, { willReadFrequently: true });
    context.drawImage(box, 0, 0);
    const pixels = context.getImageData(0, 0, canvas.width, canvas.height);

    const height = side.height * 0.36;
    const width = height * (wordmark.width / wordmark.height);
    const mask = createCanvas(canvas.width, canvas.height, { willReadFrequently: true });
    mask.context.drawImage(wordmark, side.x + (side.width - width) / 2, side.y + (side.height - height) / 2, width, height);
    const coverage = mask.context.getImageData(0, 0, canvas.width, canvas.height).data;

    // The wall's usual brightness: the paint is as bright as white where the wall is, darker in the folds.
    const data = pixels.data;
    let total = 0;
    let count = 0;

    for (let index = 0; index < data.length; index += 16) {
        if (data[index + 3] > 250) {
            total += luma(data[index], data[index + 1], data[index + 2]);
            count++;
        }
    }

    const usual = total / Math.max(count, 1);

    for (let index = 0; index < data.length; index += 4) {
        const amount = coverage[index + 3] / 255;

        if (amount === 0) {
            continue;
        }

        const shade = Math.min(1.08, Math.max(0.55, luma(data[index], data[index + 1], data[index + 2]) / usual));
        const paint = 236 * shade;
        data[index] += (paint - data[index]) * amount;
        data[index + 1] += (paint - data[index + 1]) * amount;
        data[index + 2] += (paint * 1.02 - data[index + 2]) * amount;
    }

    context.putImageData(pixels, 0, 0);

    return canvas;
}

function luma(red, green, blue) {
    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

/**
 * A copy of a picture in the light of a scene. In order: the colour is washed out or deepened (`saturation`), multiplied
 * by the colour of the light (`tint`) and its strength (`exposure`), spread around the middle grey (`contrast`), and the
 * shadows take the colour of the sky (`lift`, added in proportion to how dark a pixel is).
 *
 * @param {CanvasImageSource & { width: number, height: number }} image
 * @param {{ exposure?: number, contrast?: number, saturation?: number, tint?: Array<number>, lift?: Array<number> }} look
 */
export function grade(image, { exposure = 1, contrast = 1, saturation = 1, tint = [1, 1, 1], lift = [0, 0, 0] } = {}) {
    const { canvas, context } = createCanvas(image.width, image.height, { willReadFrequently: true });
    context.drawImage(image, 0, 0);
    const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
    const data = pixels.data;
    const gain = tint.map((value) => value * exposure);

    for (let index = 0; index < data.length; index += 4) {
        if (data[index + 3] === 0) {
            continue;
        }

        const red = data[index] / 255;
        const green = data[index + 1] / 255;
        const blue = data[index + 2] / 255;
        const grey = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
        const dark = 1 - grey;

        data[index] = 255 * ((grey + (red - grey) * saturation) * gain[0] - 0.5) * contrast + 127.5 + 255 * lift[0] * dark;
        data[index + 1] = 255 * ((grey + (green - grey) * saturation) * gain[1] - 0.5) * contrast + 127.5 + 255 * lift[1] * dark;
        data[index + 2] = 255 * ((grey + (blue - grey) * saturation) * gain[2] - 0.5) * contrast + 127.5 + 255 * lift[2] * dark;
    }

    context.putImageData(pixels, 0, 0);

    return canvas;
}

/**
 * The reflection of a picture on wet ground: upside down, fading out over `depth` of its height, and blurred a little.
 *
 * @param {HTMLCanvasElement} image
 * @param {number} depth
 */
export function reflection(image, depth = 0.45) {
    const { canvas, context } = createCanvas(image.width, image.height * depth);
    context.filter = 'blur(3px)';
    context.setTransform(1, 0, 0, -1, 0, image.height);
    context.drawImage(image, 0, 0);
    context.filter = 'none';
    context.setTransform(1, 0, 0, 1, 0, 0);

    const fade = context.createLinearGradient(0, 0, 0, canvas.height);
    fade.addColorStop(0, 'rgba(0, 0, 0, 0.55)');
    fade.addColorStop(1, 'rgba(0, 0, 0, 0)');
    context.globalCompositeOperation = 'destination-in';
    context.fillStyle = fade;
    context.fillRect(0, 0, canvas.width, canvas.height);

    return canvas;
}

/** The average colours of the top and the bottom rows of a picture, as CSS colours (the edges of the fill on phones). */
export function edgeColours(image) {
    const { canvas, context } = createCanvas(image.width, image.height, { willReadFrequently: true });
    context.drawImage(image, 0, 0);
    const row = (y) => {
        const data = context.getImageData(0, y, canvas.width, 1).data;
        const sum = [0, 0, 0];

        for (let index = 0; index < data.length; index += 4) {
            sum[0] += data[index];
            sum[1] += data[index + 1];
            sum[2] += data[index + 2];
        }

        return sum.map((value) => Math.round(value / canvas.width));
    };

    return { top: row(0), bottom: row(canvas.height - 1) };
}

/**
 * The average colour of a part of a picture, as `[red, green, blue]`.
 *
 * @param {CanvasImageSource} image
 * @param {{ x: number, y: number, width: number, height: number }} part
 */
export function averageColour(image, { x, y, width, height }) {
    const { context } = createCanvas(16, 4, { willReadFrequently: true });
    context.drawImage(image, x, y, width, height, 0, 0, 16, 4);
    const data = context.getImageData(0, 0, 16, 4).data;
    const sum = [0, 0, 0];

    for (let index = 0; index < data.length; index += 4) {
        sum[0] += data[index];
        sum[1] += data[index + 1];
        sum[2] += data[index + 2];
    }

    return sum.map((value) => Math.round(value / 64));
}

/**
 * The water of a photo (from row `top` down) in two layers that give it back when the second is laid over the first with
 * an overlay blend: its light (the water blurred: the glitter of the sun, the colours of the sky on it), and its waves
 * (the fine detail, grey around the middle). The waves can then go by while the light stays where the sun is.
 *
 * @param {CanvasImageSource & { width: number, height: number }} photo
 * @param {number} top In the photo's pixels.
 * @param {number} blur How far the light is blurred, in the photo's pixels.
 */
export function splitWater(photo, top, blur = 14) {
    const width = photo.width;
    const height = photo.height - top;
    const pad = blur * 3;

    // The water with its edges drawn out, so that the blur doesn't darken them.
    const { canvas: padded, context: draw } = createCanvas(width + pad * 2, height + pad * 2, { willReadFrequently: true });
    draw.drawImage(photo, 0, top, width, height, pad, pad, width, height);
    draw.drawImage(padded, pad, pad, 1, height, 0, pad, pad, height);
    draw.drawImage(padded, pad + width - 1, pad, 1, height, pad + width, pad, pad, height);
    draw.drawImage(padded, 0, pad, padded.width, 1, 0, 0, padded.width, pad);
    draw.drawImage(padded, 0, pad + height - 1, padded.width, 1, 0, pad + height, padded.width, pad);

    const { canvas: light, context: blurred } = createCanvas(width, height, { willReadFrequently: true });
    blurred.filter = `blur(${blur}px)`;
    blurred.drawImage(padded, -pad, -pad);
    blurred.filter = 'none';

    // The grey that the overlay turns the light into the photo with: it doubles a dark light, and screens a bright one.
    const sharp = draw.getImageData(pad, pad, width, height).data;
    const soft = blurred.getImageData(0, 0, width, height).data;
    const { canvas: detail, context: grey } = createCanvas(width, height);
    const pixels = grey.createImageData(width, height);

    for (let index = 0; index < sharp.length; index += 4) {
        const value = luma(sharp[index], sharp[index + 1], sharp[index + 2]) / 255;
        const base = luma(soft[index], soft[index + 1], soft[index + 2]) / 255;
        let level = 0.5;

        if (base >= 0.5) {
            level = 1 - (1 - value) / (2 * (1 - base));
        } else if (base > 0.004) {
            level = value / (2 * base);
        }

        const byte = Math.round(Math.min(Math.max(level, 0), 1) * 255);
        pixels.data[index] = byte;
        pixels.data[index + 1] = byte;
        pixels.data[index + 2] = byte;
        pixels.data[index + 3] = 255;
    }

    grey.putImageData(pixels, 0, 0);

    return { light, detail };
}

/** A tile of film grain: grey noise around the middle, for an overlay blend. */
export function grain(size = 192) {
    const { canvas, context } = createCanvas(size, size);
    const pixels = context.createImageData(size, size);

    for (let index = 0; index < pixels.data.length; index += 4) {
        const value = 128 + (Math.random() + Math.random() + Math.random() - 1.5) * 90;
        pixels.data[index] = value;
        pixels.data[index + 1] = value;
        pixels.data[index + 2] = value;
        pixels.data[index + 3] = 255;
    }

    context.putImageData(pixels, 0, 0);

    return canvas;
}
