"""
Paint of the container: the texture of its long sides (the EGS mark, the number) and of its doors (ISO 6346 markings).

Run it before the models: `python art.py <mark.svg> <font folder> <out folder>`. The font folder holds the
`roboto-flex-*-wdth-normal.woff2` files of `@fontsource-variable/roboto-flex`.
"""

import io
import sys
from pathlib import Path

import cairosvg
import numpy as np
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer
from PIL import Image, ImageDraw, ImageFont

BLUE = (27, 69, 168)
WHITE = (240, 243, 247)
# The owner code, the serial number of the home page's box and its check digit by ISO 6346.
OWNER, SERIAL = 'EGSU', '201310'


def check_digit(code):
    """The last digit of a container number (ISO 6346)."""
    letters = {}
    value = 10

    for letter in 'ABCDEFGHIJKLMNOPQRSTUVWXYZ':
        value += value % 11 == 0
        letters[letter] = value
        value += 1

    total = sum((letters[c] if c.isalpha() else int(c)) * 2**i for i, c in enumerate(code))
    return total % 11 % 10


def font(folder, weight, width, size, cache={}):
    key = (weight, width)

    if key not in cache:
        variable = TTFont(next(Path(folder).glob('roboto-flex-latin-wdth-normal.woff2')))
        variable.flavor = None
        static = instancer.instantiateVariableFont(variable, {'wght': weight, 'wdth': width})
        buffer = io.BytesIO()
        static.save(buffer)
        cache[key] = buffer.getvalue()

    return ImageFont.truetype(io.BytesIO(cache[key]), size)


def paint(size, seed, grime=1.0):
    """The blue paint with the slight wear of a working box."""
    w, h = size
    rng = np.random.default_rng(seed)
    base = np.ones((h, w, 3), np.float32) * np.array(BLUE, np.float32)
    small = Image.fromarray((rng.random((h // 64 + 2, w // 64 + 2)) * 255).astype(np.uint8)).resize((w, h), Image.BICUBIC)
    base *= (0.98 + 0.04 * np.asarray(small, np.float32) / 255)[..., None]
    # Rain streaks: thin vertical lines that fade downwards.
    streaks = np.zeros((h, w), np.float32)

    for _ in range(int(w / 26 * grime)):
        x, top, length = rng.integers(0, w), rng.integers(0, int(h * 0.7)), rng.integers(h // 12, h // 2)
        end = min(h, top + length)
        streaks[top:end, x:x + rng.integers(1, 5)] += np.linspace(rng.uniform(0.03, 0.12), 0, end - top)[:, None]

    base *= (1 - np.clip(streaks, 0, 0.2))[..., None]
    # Road dust gathers along the bottom rail.
    dust = np.clip((np.linspace(0, 1, h) - 0.82) / 0.18, 0, 1) ** 1.6 * 0.3 * grime
    base = base * (1 - dust[:, None, None]) + np.array([120, 112, 104], np.float32) * dust[:, None, None]

    return Image.fromarray(np.clip(base, 0, 255).astype(np.uint8))


def mark(svg, width):
    png = cairosvg.svg2png(url=str(svg), output_width=width)
    return Image.open(io.BytesIO(png)).convert('RGBA')


def worn(layer, seed):
    """Paint of the letters, a little chipped."""
    rng = np.random.default_rng(seed)
    alpha = np.asarray(layer.getchannel('A'), np.float32)
    chips = np.zeros((layer.height, layer.width), np.float32)

    # Two sizes of chips, so that the wear does not read as an even grain.
    for cell, share in ((5, 0.5), (17, 0.5)):
        noise = Image.fromarray((rng.random((layer.height // cell + 2, layer.width // cell + 2)) * 255).astype(np.uint8))
        chips += np.asarray(noise.resize(layer.size, Image.BICUBIC), np.float32) * share

    fade = np.clip((chips - 196) / 14, 0, 1) * 0.55
    layer.putalpha(Image.fromarray((alpha * (1 - fade)).astype(np.uint8)))
    return layer


def main(svg, fonts, out):
    out = Path(out)
    out.mkdir(parents=True, exist_ok=True)
    number = f'{SERIAL} {check_digit(OWNER + SERIAL)}'

    # A long side: 12.192 x 2.896 m.
    side = paint((4096, 1024), 7)
    # The texture is stretched a little to a power of two, so the drawing is squeezed back by the same share.
    squeeze = (4096 / 12.192) / (1024 / 2.896)
    logo = mark(svg, 1560)
    logo = worn(logo.resize((logo.width, int(logo.height / squeeze)), Image.LANCZOS), 3)
    side.paste(logo, ((4096 - logo.width) // 2, (1024 - logo.height) // 2 + 10), logo)
    layer = Image.new('RGBA', side.size, (0, 0, 0, 0))
    draw = ImageDraw.Draw(layer)
    draw.text((3560, 92), f'{OWNER} {number}', font=font(fonts, 700, 60, 74), fill=WHITE)
    draw.text((3560, 172), '45G1', font=font(fonts, 700, 60, 74), fill=WHITE)
    layer = worn(layer, 5)
    side.paste(layer, (0, 0), layer)
    side.save(out / 'container-side.webp', quality=86, method=6)

    # The pair of doors, seen from behind: 2.438 x 2.896 m.
    door = paint((1024, 1216), 11, 0.6)
    layer = Image.new('RGBA', door.size, (0, 0, 0, 0))
    draw = ImageDraw.Draw(layer)
    draw.text((566, 118), f'{OWNER} {number}', font=font(fonts, 700, 72, 56), fill=WHITE)
    draw.text((566, 184), '45G1', font=font(fonts, 700, 72, 56), fill=WHITE)
    rows = [
        ('MAX GROSS', '32 500 KG', '71 650 LB'),
        ('TARE', '3 900 KG', '8 600 LB'),
        ('NET', '28 600 KG', '63 050 LB'),
        ('CU. CAP.', '76.4 CU.M', '2 698 CU.FT'),
    ]

    for index, (label, metric, imperial) in enumerate(rows):
        y = 420 + index * 104
        draw.text((566, y), label, font=font(fonts, 600, 62, 34), fill=WHITE)
        draw.text((760, y), metric, font=font(fonts, 600, 62, 34), fill=WHITE)
        draw.text((760, y + 38), imperial, font=font(fonts, 600, 62, 34), fill=WHITE)

    layer = worn(layer, 9)
    door.paste(layer, (0, 0), layer)
    small = worn(mark(svg, 330), 4)
    door.paste(small, (92, 118), small)
    door.save(out / 'container-door.webp', quality=86, method=6)
    print('number', OWNER, number)


if __name__ == '__main__':
    main(*sys.argv[1:4])
