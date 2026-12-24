"""
Turns the baked maps into the files the page loads (after export.py):

    python maps.py <folder of export.py> <public/multimodal>

The occlusion is blurred a little against the noise of the bake. The shadow on the floor is inverted into an opacity and
fades out towards the edges, so that its plane is never seen.
"""

import sys
from pathlib import Path

import numpy as np
from PIL import Image, ImageFilter, ImageOps

OCCLUSION = {'container': 0.7, 'truck': 0.7, 'wagon': 0.7, 'plane': 0.7, 'rig': 0.6, 'cargo': 0.6}
GROUND = ('container', 'truck', 'plane')


def fade(width, height):
    y, x = np.mgrid[0:height, 0:width]
    edge = np.minimum(np.minimum(x, width - 1 - x) / (width * 0.09), np.minimum(y, height - 1 - y) / (height * 0.12)).clip(0, 1)

    return edge * edge * (3 - 2 * edge)


def main(source, target):
    for name, blur in OCCLUSION.items():
        image = Image.open(source / f'{name}-ao.png').convert('L').filter(ImageFilter.GaussianBlur(blur))
        image.save(target / f'{name}-ao.webp', quality=78, method=6)

    for name in GROUND:
        image = ImageOps.invert(Image.open(source / f'{name}-ground.png').convert('L')).filter(ImageFilter.GaussianBlur(1.2))
        shadow = np.asarray(image, dtype=float) * fade(*image.size)
        Image.fromarray(shadow.astype('uint8')).save(target / f'{name}-ground.webp', quality=82, method=6)


if __name__ == '__main__':
    main(*map(Path, sys.argv[1:3]))
