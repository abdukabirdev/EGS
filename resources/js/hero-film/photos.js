/**
 * The photos of the film hero (see ./stage.js): loading them, the canvases the stage draws on, the colours of a photo's
 * top and bottom rows (a tall screen fades into them round the photo), and the film grain laid over every frame.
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

/** The average colours of the top and bottom rows of a (small) picture. */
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
 * A soft copy of a photo, drawn tiny and enlarged again: the blur of the fast middle of a cut, made once instead of on
 * every frame.
 */
export function softCopy(image, width = 512) {
    const height = Math.round((width * image.height) / image.width);
    const { canvas: tiny, context: shrink } = createCanvas(width / 4, height / 4);
    shrink.imageSmoothingQuality = 'high';
    shrink.drawImage(image, 0, 0, tiny.width, tiny.height);
    const { canvas, context } = createCanvas(width, height);
    context.imageSmoothingQuality = 'high';
    context.drawImage(tiny, 0, 0, width, height);

    return canvas;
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
