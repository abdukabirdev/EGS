"""
The four-axle flat wagon for boxes (after the model 13-470: 19.62 m over the couplers, bogies 14.72 m apart), its bogies
and the track. The origin is the middle of the wagon on the top of the rails; a box stands at `DECK`.
"""

import math

from kit import TAU, Piece, box, cyl, lathe, material, palette, prism, tube

DECK = 1.275
FRAME = 18.4
COUPLERS = 19.62
PIVOTS = 7.36
AXLE = 0.925
WHEEL = 0.4785
GAUGE = 1.52


def rust():
    return material('rust', '#5a3d2e', 0.8, 0.15)


def build_frame(collection=None):
    mats = palette()
    iron, black, steel = mats['iron'], mats['black'], mats['steel']
    piece = Piece('wagon-frame')
    half = FRAME / 2

    # The side sills: deep between the bogies, shallow over them.
    for sign in (-1, 1):
        y = sign * 1.2
        web = [
            (-half, 1.2), (half, 1.2), (half, 0.96), (6.2, 0.96), (4.6, 0.74), (-4.6, 0.74), (-6.2, 0.96), (-half, 0.96),
        ]
        prism(piece, iron, web, 0.018, (0, y, 0), 'xz')
        box(piece, iron, (FRAME, 0.16, 0.026), (0, y, 1.2), 0.004, 1)
        box(piece, iron, (9.2, 0.16, 0.026), (0, y, 0.74), 0.004, 1)

        for sx in (-1, 1):
            box(piece, iron, (half - 6.2, 0.16, 0.026), (sx * (half + 6.2) / 2, y, 0.96), 0.004, 1)
            angle = math.degrees(math.atan2(0.22, 1.6)) * sx
            box(piece, iron, (1.62, 0.16, 0.026), (sx * 5.4, y, 0.85), 0.004, 1, rot=(0, -angle, 0))

        for index in range(17):
            x = -8.8 + index * 1.1
            low = 0.76 if abs(x) < 4.6 else 0.76 + 0.2 * min(1, (abs(x) - 4.6) / 1.6)
            box(piece, iron, (0.016, 0.075, 1.19 - low), (x, y + sign * 0.045, (1.19 + low) / 2), 0)

        # The pockets for stakes and the lettering plate.
        for index in range(8):
            box(piece, iron, (0.14, 0.06, 0.17), (-7.7 + index * 2.2, y + sign * 0.1, 1.07), 0.01, 1)

        box(piece, mats['white'], (0.52, 0.004, 0.2), (1.65, y + sign * 0.014, 0.98), 0)

    # The centre sill, the cross-bearers and the deck plates.
    for y in (-0.19, 0.19):
        box(piece, iron, (FRAME, 0.03, 0.42), (0, y, 0.97), 0)

    box(piece, iron, (FRAME, 0.5, 0.02), (0, 0, 1.19), 0)

    for index in range(15):
        box(piece, iron, (0.12, 2.36, 0.16), (-half + 0.6 + index * (FRAME - 1.2) / 14, 0, 1.1), 0)

    for sx in (-1, 1):
        box(piece, iron, (0.9, 2.4, 0.026), (sx * PIVOTS, 0, 1.19), 0)
        box(piece, iron, (0.05, 2.46, 0.34), (sx * half, 0, 1.05), 0.008, 1)
        box(piece, iron, (0.5, 1.6, 0.2), (sx * PIVOTS, 0, 0.94), 0.02, 1)

        # The automatic coupler: the shank, the head with its two claws.
        x = sx * half
        box(piece, black, (0.42, 0.16, 0.2), (x + sx * 0.18, 0, 1.0), 0.02, 1)
        head = [(0, -0.16), (0.12, -0.2), (0.3, -0.2), (0.34, -0.1), (0.2, -0.03), (0.2, 0.08), (0.36, 0.12), (0.34, 0.22), (0.12, 0.22), (0, 0.16)]
        prism(piece, black, [(sx * a, b * sx) for a, b in head], 0.3, (x + sx * 0.36, 0, 1.0), 'xy', 0.02, 2)
        box(piece, black, (0.05, 0.46, 0.36), (x + sx * 0.03, 0, 1.0), 0.01, 1)
        tube(piece, black, [(x + sx * 0.04, 0.42, 1.0), (x + sx * 0.2, 0.44, 0.86), (x + sx * 0.36, 0.42, 0.66), (x + sx * 0.5, 0.36, 0.56)], 0.026, 8)

        # The step and the handrail at the corners.
        for sy in (-1, 1):
            y = sy * 1.26
            tube(piece, steel, [(x - sx * 0.1, y, 1.18), (x - sx * 0.1, y, 0.5), (x - sx * 0.48, y, 0.5), (x - sx * 0.48, y, 0.98)], 0.012, 6)
            tube(piece, steel, [(x - sx * 0.1, y, 0.76), (x - sx * 0.48, y, 0.76)], 0.012, 6)

    # The fittings under the corners of a 40-foot box and the spare ones, folded down.
    for x in (-5.98, 5.98):
        for sy in (-1, 1):
            box(piece, iron, (0.26, 0.24, 0.05), (x, sy * 1.12, 1.235), 0.01, 1)
            box(piece, steel, (0.1, 0.07, 0.1), (x, sy * 1.127, 1.29), 0.02, 2)

    for x in (-8.9, 0.15, -0.15, 8.9):
        for sy in (-1, 1):
            box(piece, iron, (0.2, 0.2, 0.03), (x, sy * 1.12, 1.225), 0.008, 1)

    # The brake: the air tank, the cylinder, the rods.
    cyl(piece, black, 0.17, 1.1, (-2.2, -0.62, 0.86), 'x', 20, bevel=0.04)
    cyl(piece, black, 0.19, 0.52, (1.2, 0.6, 0.88), 'x', 20, bevel=0.03)
    box(piece, black, (0.36, 0.26, 0.3), (0.2, -0.6, 0.88), 0.03, 2)
    tube(piece, steel, [(-6.4, 0.32, 0.74), (6.4, 0.32, 0.74)], 0.018, 6)
    tube(piece, steel, [(-7.0, -0.4, 0.82), (7.0, -0.4, 0.82)], 0.014, 6)

    return piece.finish(30, collection)


def build_bogie(collection=None):
    """The three-piece freight bogie: two cast side frames, the bolster on springs; its wheels are pieces of their own."""
    mats = palette()
    iron, black = mats['iron'], mats['black']
    piece = Piece('bogie')

    for sign in (-1, 1):
        y = sign * 1.018
        # The outline of the cast frame with its three windows.
        outer = [
            (-1.13, 0.62), (-1.1, 0.72), (-0.78, 0.77), (-0.42, 0.86), (0.42, 0.86), (0.78, 0.77), (1.1, 0.72), (1.13, 0.62),
            (1.1, 0.46), (1.04, 0.44), (1.03, 0.6), (0.81, 0.6), (0.8, 0.44), (0.66, 0.42), (0.42, 0.2), (0.34, 0.16),
            (-0.34, 0.16), (-0.42, 0.2), (-0.66, 0.42), (-0.8, 0.44), (-0.81, 0.6), (-1.03, 0.6), (-1.04, 0.44), (-1.1, 0.46),
        ]
        prism(piece, iron, outer, 0.13, (0, y, 0), 'xz', 0.018, 1)

        # The windows: the big one with the springs and the two triangles.
        prism(piece, mats['hole'], [(-0.29, 0.25), (0.29, 0.25), (0.29, 0.74), (-0.29, 0.74)], 0.134, (0, y, 0), 'xz')

        for sx in (-1, 1):
            prism(piece, mats['hole'], [(sx * 0.4, 0.74), (sx * 0.7, 0.66), (sx * 0.62, 0.52), (sx * 0.4, 0.33)], 0.134, (0, y, 0), 'xz')

        # The nest of springs, the end of the bolster and the wedges.
        for x in (-0.19, 0.0, 0.19):
            coil = []
            turns = 4.5

            for index in range(int(turns * 14) + 1):
                a = TAU * index / 14
                coil.append((x + 0.078 * math.cos(a), y + sign * 0.03 + 0.078 * math.sin(a), 0.27 + 0.27 * index / (turns * 14)))

            tube(piece, black, coil, 0.0165, 6)

        box(piece, iron, (0.44, 0.24, 0.17), (0, y + sign * 0.03, 0.63), 0.03, 2)

        # Axle boxes: the round covers with their bolts.
        for sx in (-1, 1):
            x = sx * AXLE
            box(piece, iron, (0.26, 0.2, 0.25), (x, y, WHEEL), 0.05, 2)
            cyl(piece, iron, 0.135, 0.06, (x, y + sign * 0.12, WHEEL), 'y', 24, bevel=0.012)
            cyl(piece, black, 0.1, 0.02, (x, y + sign * 0.158, WHEEL), 'y', 24)

            for index in range(6):
                a = TAU * index / 6
                cyl(piece, mats['steel'], 0.012, 0.03, (x + 0.112 * math.cos(a), y + sign * 0.155, WHEEL + 0.112 * math.sin(a)), 'y', 6)

    # The bolster, the brake beams and shoes.
    box(piece, iron, (0.42, 2.0, 0.24), (0, 0, 0.7), 0.04, 2)
    cyl(piece, iron, 0.2, 0.08, (0, 0, 0.84), 'z', 24)

    for sx in (-1, 1):
        box(piece, black, (0.07, 1.7, 0.09), (sx * 0.4, 0, 0.36), 0.015, 1)

        for sign in (-1, 1):
            shoe = [(0.02, 0.18), (0.075, 0.17), (0.055, 0.0), (0.075, -0.17), (0.02, -0.18), (-0.02, 0.0)]
            prism(piece, black, [(-sx * a, b) for a, b in shoe], 0.08, (sx * (AXLE - WHEEL - 0.03), sign * 0.76, 0.42), 'xz')

    return piece.finish(30, collection)


def build_wheelset(collection=None):
    """The axle with its two wheels, turning round its middle."""
    mats = palette()
    tread = material('tread', '#a5a7aa', 0.28, 0.9)
    piece = Piece('wheelset')
    half = GAUGE / 2
    cyl(piece, mats['iron'], 0.08, 2.1, (0, 0, 0), 'y', 18)

    for sign in (-1, 1):
        # From the hub to the tread and the flange inside the rail.
        disc = [(0.08, -0.095), (0.13, -0.095), (0.14, -0.05), (0.3, -0.02), (0.39, -0.035), (0.405, -0.055)]
        rim = [(0.405, -0.055), (WHEEL - 0.004, -0.06), (WHEEL, 0.03), (WHEEL + 0.028, 0.045), (WHEEL + 0.02, 0.07), (0.4, 0.07)]
        back = [(0.4, 0.07), (0.3, 0.03), (0.14, 0.06), (0.13, 0.095), (0.08, 0.095)]
        turn = (0, 0, 0) if sign < 0 else (0, 0, 180)
        at = (0, sign * (half + 0.008), 0)
        lathe(piece, mats['iron'], disc, at, seg=48, rot=turn)
        lathe(piece, tread, rim, at, seg=48, rot=turn)
        lathe(piece, mats['iron'], back, at, seg=48, rot=turn)

        for index in range(4):
            a = TAU * index / 4 + 0.4
            cyl(piece, mats['hole'], 0.024, 0.04, (0.22 * math.cos(a), sign * (half + 0.03), 0.22 * math.sin(a)), 'y', 12)

    return piece.finish(30, collection)


def rail_outline():
    """The R65 rail, its head at z = 0."""
    side = [(0.0375, -0.012), (0.036, -0.034), (0.011, -0.05), (0.009, -0.12), (0.03, -0.152), (0.075, -0.168), (0.075, -0.18)]
    top = [(0.03, 0.0)]
    right = top + side
    return right + [(-y, z) for y, z in reversed(right)]


def build_track(length=1.0866, collection=None, gauge=GAUGE):
    """Two sleepers' worth of track; the page repeats it along the way."""
    mats = palette()
    concrete = material('concrete', '#a9a59d', 0.9)
    piece = Piece('track')
    head = material('railhead', '#c4c7ca', 0.22, 0.95)

    for sign in (-1, 1):
        y = sign * (gauge / 2 + 0.0375)
        prism(piece, rust(), rail_outline(), length, (0, y, 0), 'yz')
        box(piece, head, (length, 0.062, 0.004), (0, y, 0.0005), 0)

    for index in range(2):
        x = (index - 0.5) * length / 2
        body = [(-1.35, -0.4), (-1.35, -0.2), (-1.28, -0.182), (-0.5, -0.19), (-0.38, -0.23), (0.38, -0.23), (0.5, -0.19), (1.28, -0.182), (1.35, -0.2), (1.35, -0.4)]
        prism(piece, concrete, body, 0.27, (x, 0, 0), 'yz', 0.012, 1)

        for sign in (-1, 1):
            y = sign * (gauge / 2 + 0.0375)

            for side in (-1, 1):
                box(piece, mats['black'], (0.1, 0.07, 0.03), (x, y + side * 0.095, -0.158), 0.008, 1)
                cyl(piece, mats['iron'], 0.016, 0.07, (x, y + side * 0.105, -0.13), 'z', 8)

    return piece.finish(30, collection)


def build_wagon(collection=None):
    import bpy

    target = collection or bpy.context.scene.collection
    made = {'frame': build_frame(collection), 'bogies': [], 'wheelsets': []}
    bogie = build_bogie(collection)
    wheelset = build_wheelset(collection)

    for sx in (-1, 1):
        one = bpy.data.objects.new('bogie', bogie.data)
        one.location = (sx * PIVOTS, 0, 0)
        target.objects.link(one)
        made['bogies'].append(one)

        for side in (-1, 1):
            axle = bpy.data.objects.new('wheelset', wheelset.data)
            axle.location = (sx * PIVOTS + side * AXLE, 0, WHEEL)
            target.objects.link(axle)
            made['wheelsets'].append(axle)

    bpy.data.objects.remove(bogie)
    bpy.data.objects.remove(wheelset)

    return made
