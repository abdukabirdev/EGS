"""
The 40-foot High Cube box (ISO 668: 12.192 x 2.438 x 2.896 m), its spreader and its load of pallets.

The origin is the middle of the bottom; the doors look to -X. The walls, the roof and the doors are pieces of their own, so
the page can take the box apart.
"""

import bmesh

from kit import Piece, box, cyl, lathe, material, palette, place, prism, tube

LENGTH, WIDTH, HEIGHT = 12.192, 2.438, 2.896
POST = 0.16


def corrugation(span, pitch, depth, flat=0.26, slope=0.245):
    """The trapezium profile of a steel wall along `span`: points of (position, how far it is pushed in)."""
    count = round(span / pitch)
    step = span / count
    points = []

    for index in range(count):
        start = -span / 2 + index * step
        points += [
            (start, 0.0),
            (start + step * flat, 0.0),
            (start + step * (flat + slope), depth),
            (start + step * (1 - slope), depth),
        ]

    return [*points, (span / 2, 0.0)]


def wall(piece, mat, span, low, high, pitch, depth, face, art=None, flip=False):
    """
    A corrugated sheet. `face` maps (position, push, height) to a point, `art` maps the position and the height to the
    texture of the wall. The sheet looks to where its points run left to right; `flip` turns it over.
    """
    bm = bmesh.new()
    uv = bm.loops.layers.uv.new('UVMap')
    profile = corrugation(span, pitch, depth)
    levels = [low, high]
    rows = [[bm.verts.new(face(at, push, z)) for at, push in profile] for z in levels]

    for a, b, za, zb in zip(rows, rows[1:], levels, levels[1:]):
        for index in range(len(profile) - 1):
            made = bm.faces.new([a[index], a[index + 1], b[index + 1], b[index]])

            if art:
                spots = [(profile[index][0], za), (profile[index + 1][0], za), (profile[index + 1][0], zb), (profile[index][0], zb)]

                for loop, spot in zip(made.loops, spots):
                    loop[uv].uv = art(*spot)

    if flip:
        bmesh.ops.reverse_faces(bm, faces=bm.faces[:])

    piece.add(bm, mat, None, smooth=False)


def casting(piece, mats, x, y, z):
    """A corner casting: the block with holes every spreader and twist lock fits."""
    sx, sy, sz = (1 if v > 0 else -1 for v in (x, y, z))
    box(piece, mats['blue'], (0.178, 0.162, 0.118), (x - sx * 0.089, y - sy * 0.081, z), 0.008, 2)
    # The holes: rounded slots on the three outer faces.
    slot = [(0.062, -0.02), (0.062, 0.02), (0.044, 0.032), (-0.044, 0.032), (-0.062, 0.02), (-0.062, -0.02), (-0.044, -0.032), (0.044, -0.032)]
    top = 0.059 if z > HEIGHT / 2 else -0.059
    prism(piece, mats['hole'], slot, 0.004, (x - sx * 0.089, y - sy * 0.081, z + top), 'xy')
    prism(piece, mats['hole'], [(a * 0.8, b * 1.05) for a, b in slot], 0.004, (x - sx * 0.089, y, z), 'xz')
    prism(piece, mats['hole'], [(a * 0.75, b * 1.05) for a, b in slot], 0.004, (x, y - sy * 0.081, z), 'yz')


def build_container(collection=None, prefix='box'):
    mats = palette()
    side_art = material('art-side', '#1b45a8', 0.46)
    door_art = material('art-door', '#1b45a8', 0.46)
    inner = material('inner', '#7f8a99', 0.6)
    half_l, half_w = LENGTH / 2, WIDTH / 2
    made = {}

    frame = Piece(f'{prefix}-frame')

    for x in (-half_l, half_l):
        sx = 1 if x > 0 else -1

        for y in (-half_w, half_w):
            sy = 1 if y > 0 else -1

            for z in (0.059, HEIGHT - 0.059):
                casting(frame, mats, x, y, z)

            box(frame, mats['blue'], (POST, 0.09, HEIGHT - 0.236), (x - sx * POST / 2, y - sy * 0.047, HEIGHT / 2), 0.01, 2)

        # The end beams: the sill and the header.
        box(frame, mats['blue'], (0.11, WIDTH - 0.324, 0.12), (x - sx * 0.06, 0, 0.065), 0.01, 2)
        box(frame, mats['blue'], (0.09, WIDTH - 0.324, 0.1), (x - sx * 0.05, 0, HEIGHT - 0.055), 0.01, 2)

    for y in (-half_w, half_w):
        sy = 1 if y > 0 else -1
        box(frame, mats['blue'], (LENGTH - 0.356, 0.06, 0.158), (0, y - sy * 0.033, 0.082), 0.006, 1)
        box(frame, mats['blue'], (LENGTH - 0.356, 0.06, 0.06), (0, y - sy * 0.034, HEIGHT - 0.032), 0.012, 2)

    made['frame'] = frame.finish(collection=collection)

    # The long walls. The art runs left to right as each wall is read from outside.
    for name, y in (('near', -half_w), ('far', half_w)):
        sy = 1 if y > 0 else -1
        piece = Piece(f'{prefix}-{name}', (0, y, 0))
        span = LENGTH - 2 * POST
        wall(
            piece, side_art, span, 0.155, HEIGHT - 0.055, 0.278, 0.036,
            lambda at, push, z, y=y, sy=sy: (at, y - sy * (0.012 + push), z),
            lambda at, z, sy=sy: (0.5 - sy * at / LENGTH, z / HEIGHT),
            flip=sy > 0,
        )
        made[name] = piece.finish(collection=collection)

    roof = Piece(f'{prefix}-roof', (0, 0, HEIGHT))
    wall(
        roof, mats['blue'], LENGTH - 0.2, -half_w + 0.03, half_w - 0.03, 0.209, 0.02,
        lambda at, push, y: (at, y, HEIGHT - 0.008 - push),
    )
    made['roof'] = roof.finish(collection=collection)

    front = Piece(f'{prefix}-front', (half_l, 0, 0))
    wall(
        front, mats['blue'], WIDTH - 0.2, 0.12, HEIGHT - 0.1, 0.25, 0.046,
        lambda at, push, z: (half_l - 0.02 - push, at, z),
    )
    made['front'] = front.finish(collection=collection)

    floor = Piece(f'{prefix}-floor')
    box(floor, mats['wood'], (LENGTH - 0.2, WIDTH - 0.12, 0.028), (0, 0, 0.17), 0)

    for index in range(int((LENGTH - 0.5) / 0.3)):
        box(floor, mats['blue'], (0.045, WIDTH - 0.14, 0.12), (-half_l + 0.35 + index * 0.3, 0, 0.09), 0)

    # The plank joints of the floor.
    for index in range(1, 10):
        box(floor, mats['black'], (0.006, WIDTH - 0.13, 0.03), (-half_l + index * 1.2192, 0, 0.1702), 0)

    made['floor'] = floor.finish(collection=collection)

    # The doors, each turning on its corner post.
    for name, sy in (('door-near', -1), ('door-far', 1)):
        hinge = (-half_l + 0.02, sy * (half_w - 0.05), 0)
        piece = Piece(f'{prefix}-{name}', hinge)
        leaf = half_w - 0.075
        centre = sy * (leaf / 2 + 0.006)
        low, high = 0.13, HEIGHT - 0.115
        x = -half_l + 0.045
        bm = bmesh.new()
        uv = bm.loops.layers.uv.new('UVMap')
        # Five recessed panels, one above another.
        edges = [low, low + 0.09]
        rows = 5
        step = (high - low - 0.18) / rows

        profile = [(low, 0.0)]

        for index in range(rows):
            start = low + 0.09 + index * step
            profile += [(start, 0.0), (start + 0.05, 0.03), (start + step - 0.09, 0.03), (start + step - 0.04, 0.0)]

        profile.append((high, 0.0))
        inner_edge, outer_edge = sy * 0.012, sy * (leaf + 0.006)
        lines = [[bm.verts.new((x + push, y, z)) for z, push in profile] for y in (inner_edge, outer_edge)]

        for index in range(len(profile) - 1):
            made_face = bm.faces.new([lines[0][index], lines[1][index], lines[1][index + 1], lines[0][index + 1]])
            spots = [(inner_edge, profile[index][0]), (outer_edge, profile[index][0]), (outer_edge, profile[index + 1][0]), (inner_edge, profile[index + 1][0])]

            for loop, (y, z) in zip(made_face.loops, spots):
                # The doors are read from behind, where -Y is on the right.
                loop[uv].uv = (0.5 - y / WIDTH, z / HEIGHT)

        if sy > 0:
            bmesh.ops.reverse_faces(bm, faces=bm.faces[:])

        piece.add(bm, door_art, None, smooth=False)
        box(piece, mats['black'], (0.02, leaf + 0.02, high - low + 0.03), (x + 0.05, centre, (low + high) / 2), 0)
        box(piece, inner, (0.012, leaf, high - low), (x + 0.067, centre, (low + high) / 2), 0)

        # Two lock rods with their guides, cams and handles.
        for share in (0.26, 0.74):
            y = sy * (leaf * share + 0.006)
            cyl(piece, mats['steel'], 0.0175, HEIGHT - 0.16, (x - 0.045, y, HEIGHT / 2), 'z', 12)

            for z in (0.075, HEIGHT - 0.075):
                box(piece, mats['steel'], (0.07, 0.075, 0.05), (x - 0.045, y, z), 0.008, 1)

            for z in (0.5, 1.0, 1.72, 2.4):
                box(piece, mats['blue'], (0.05, 0.1, 0.06), (x - 0.03, y, z), 0.008, 1)

            handle = y - sy * 0.02 if share < 0.5 else y
            tube(piece, mats['steel'], [(x - 0.06, handle, 1.32), (x - 0.085, handle + sy * 0.08, 1.31), (x - 0.085, handle + sy * 0.46, 1.27)], 0.013, 8)
            box(piece, mats['steel'], (0.05, 0.09, 0.09), (x - 0.055, handle + sy * 0.42, 1.27), 0.012, 1)

        for z in (0.32, 0.9, 1.45, 2.0, 2.58):
            box(piece, mats['blue'], (0.05, 0.16, 0.075), (x - 0.015, sy * (leaf - 0.05), z), 0.01, 1)
            cyl(piece, mats['steel'], 0.02, 0.1, (x - 0.02, sy * (leaf + 0.03), z), 'z', 10)

        made[name] = piece.finish(collection=collection)

    return made


def build_spreader(collection=None):
    """The telescopic spreader of the crane; its origin is the middle of the top of the box it holds."""
    mats = palette()
    piece = Piece('spreader')
    yellow, black, steel = mats['yellow'], mats['black'], mats['steel']
    half_l, half_w = LENGTH / 2, WIDTH / 2

    # The fixed frame in the middle and the two telescopic beams that come out of it.
    for y in (-0.52, 0.52):
        box(piece, yellow, (6.3, 0.3, 0.42), (0, y, 0.5), 0.02, 2)
        box(piece, yellow, (LENGTH - 0.3, 0.2, 0.3), (0, y, 0.5), 0.015, 2)

        for x in (-3.15, -1.6, 0, 1.6, 3.15):
            box(piece, yellow, (0.05, 0.34, 0.47), (x, y, 0.5), 0.006, 1)

    for x in (-2.6, -0.9, 0.9, 2.6):
        box(piece, yellow, (0.22, 1.1, 0.26), (x, 0, 0.5), 0.015, 1)

    # The end beams with the twist locks and the corner guides.
    for sx in (-1, 1):
        x = sx * (half_l - 0.09)
        box(piece, yellow, (0.34, WIDTH - 0.1, 0.34), (x, 0, 0.46), 0.025, 2)
        box(piece, yellow, (0.52, 0.9, 0.5), (sx * (half_l - 0.42), 0, 0.5), 0.02, 2)

        for sy in (-1, 1):
            y = sy * (half_w - 0.081)
            box(piece, yellow, (0.3, 0.26, 0.42), (x, y, 0.3), 0.02, 2)
            cyl(piece, steel, 0.05, 0.12, (x, y, 0.05), 'z', 16)
            box(piece, steel, (0.1, 0.05, 0.05), (x, y, -0.02), 0.012, 1)
            guide = [(0, 0), (0.12, 0), (0.2, -0.36), (0.2, -0.5), (0.15, -0.52), (0.06, -0.3)]
            prism(piece, yellow, [(sx * a, b) for a, b in guide], 0.18, (x + sx * 0.16, y, 0.46), 'xz', 0.01, 1)
            prism(piece, black, [(sx * a, b) for a, b in [(0.09, -0.3), (0.2, -0.36), (0.2, -0.5), (0.15, -0.52)]], 0.2, (x + sx * 0.163, y, 0.46), 'xz')

    # The headblock: two sheave frames, a deck with a rail and a cabinet.
    box(piece, yellow, (4.5, 1.0, 0.16), (0, 0, 0.86), 0.02, 2)

    for sx in (-1, 1):
        x = sx * 1.75
        prism(piece, yellow, [(-0.5, 0), (0.5, 0), (0.42, 0.5), (0.16, 0.86), (-0.16, 0.86), (-0.42, 0.5)], 0.07, (x, -0.42, 0.93), 'xz', 0.01, 1)
        prism(piece, yellow, [(-0.5, 0), (0.5, 0), (0.42, 0.5), (0.16, 0.86), (-0.16, 0.86), (-0.42, 0.5)], 0.07, (x, 0.42, 0.93), 'xz', 0.01, 1)

        for dx in (-0.2, 0.2):
            sheave = [(0.05, -0.05), (0.13, -0.05), (0.15, -0.025), (0.27, -0.025), (0.31, -0.05), (0.31, -0.03), (0.275, 0), (0.31, 0.03), (0.31, 0.05), (0.27, 0.025), (0.15, 0.025), (0.13, 0.05), (0.05, 0.05)]

            for y in (-0.2, 0.0, 0.2):
                lathe(piece, black, sheave, (x + dx, y, 1.42), 'y', 28, closed=True)

        cyl(piece, steel, 0.055, 0.98, (x - 0.2, 0, 1.42), 'y', 16)
        cyl(piece, steel, 0.055, 0.98, (x + 0.2, 0, 1.42), 'y', 16)

    box(piece, black, (0.9, 0.62, 0.5), (0, 0.05, 1.19), 0.02, 2)
    box(piece, yellow, (0.92, 0.64, 0.05), (0, 0.05, 1.45), 0.015, 1)

    for y in (-0.48, 0.48):
        for z in (1.2, 1.5):
            tube(piece, yellow, [(-1.15, y, z), (1.15, y, z)], 0.018, 6)

        for x in (-1.15, -0.4, 0.4, 1.15):
            tube(piece, yellow, [(x, y, 0.93), (x, y, 1.5)], 0.018, 6)

    made = piece.finish(collection=collection)

    # The cables go up out of the picture.
    cables = Piece('cables')

    for sx in (-1, 1):
        for dx in (-0.51, -0.11, 0.11, 0.51):
            for y in (-0.2, 0.2):
                tube(cables, black, [(sx * 1.75 + dx, y, 1.42), (sx * 1.75 + dx, y, 34)], 0.016, 6)

    return made, cables.finish(collection=collection)


def build_pallet(collection=None):
    """One loaded pallet, 1.2 x 1.0 m; the page repeats it."""
    mats = palette()
    carton = material('carton', '#c39a6b', 0.82)
    tape = material('tape', '#e9d9b8', 0.4)
    piece = Piece('pallet')

    for y in (-0.44, 0, 0.44):
        for x in (-0.52, 0, 0.52):
            box(piece, mats['wood'], (0.14, 0.1, 0.08), (x, y, 0.06), 0)

        box(piece, mats['wood'], (1.2, 0.1, 0.02), (0, y, 0.01), 0)

    for index in range(7):
        box(piece, mats['wood'], (0.12, 1.0, 0.022), (-0.54 + index * 0.18, 0, 0.111), 0)

    # Cartons in brick courses, a hair apart so that the joints read.
    for level in range(5):
        z = 0.125 + 0.2 + level * 0.402
        turned = level % 2

        for ix in range(2 if turned else 3):
            for iy in range(3 if turned else 2):
                size = (0.594, 0.327, 0.396) if turned else (0.394, 0.494, 0.396)
                x = (ix - 0.5) * 0.6 if turned else (ix - 1) * 0.4
                y = (iy - 1) * 0.333 if turned else (iy - 0.5) * 0.5
                box(piece, carton, size, (x, y, z), 0.008, 1)
                box(piece, tape, (size[0] + 0.002, 0.05, size[2] + 0.002), (x, y, z), 0)

    return piece.finish(collection=collection)


def turn_doors(made, near=0.0, far=0.0):
    """Open the doors by the given angles in degrees (0 is shut, 270 lies flat along the wall)."""
    import math

    made['door-near'].rotation_euler.z = -math.radians(near)
    made['door-far'].rotation_euler.z = math.radians(far)
