"""
The four-engined freighter with the nose that swings up (after the 747-400F: 70.7 m long, 64.4 m across).

The origin is on the ground under the middle of the fuselage; the nose looks to +X. Lengths along the fuselage are given
from the tip of the nose, as on the drawings of the aircraft.
"""

import math

import bmesh
from mathutils import Matrix, Vector

from kit import TAU, Piece, box, cyl, lathe, loft, material, palette, prism, smoothstep, table, tube

LENGTH = 70.7
NOSE = LENGTH / 2
FLOOR = 4.95
HINGE = (NOSE - 3.95, 0, 8.02)

BOTTOM = [(0, 4.86), (0.12, 4.5), (0.5, 4.1), (1.2, 3.62), (2.5, 3.0), (4.5, 2.5), (7, 2.24), (11, 2.1), (45, 2.1), (49, 2.24), (54, 2.95), (60, 4.4), (65.5, 5.9), (69.5, 6.95), (70.7, 7.3)]
TOP = [(0, 4.94), (0.12, 5.3), (0.5, 5.78), (1.2, 6.36), (2.4, 7.08), (3.6, 7.72), (4.5, 8.24), (5.4, 8.92), (6.4, 9.52), (7.6, 9.92), (9.5, 10.12), (12.5, 10.16), (14.5, 10.0), (17, 9.42), (19.5, 8.84), (22, 8.62), (26, 8.6), (52, 8.6), (62, 8.54), (68, 8.32), (70.7, 7.62)]
WIDTH = [(0, 0.06), (0.12, 0.44), (0.5, 0.95), (1.2, 1.5), (2.5, 2.16), (4.5, 2.76), (7, 3.1), (10, 3.23), (13, 3.25), (47, 3.25), (52, 3.0), (58, 2.32), (64, 1.42), (69, 0.6), (70.7, 0.18)]
MIDDLE = [(0, 4.9), (2.5, 5.05), (6, 5.28), (10, 5.35), (46, 5.35), (54, 5.72), (62, 6.6), (70.7, 7.46)]


def section(d, count=56, grow=0.0):
    """The outline of the fuselage: the main lobe and the smaller one of the upper deck, melted together."""
    low, high, w, mid = table(BOTTOM, d) - grow, table(TOP, d) + grow, table(WIDTH, d) + grow, table(MIDDLE, d)
    points = []
    rise = high - mid
    upper = min(2.08 + grow, rise)

    for index in range(count):
        a = -math.pi / 2 + TAU * index / count
        s, c = math.sin(a), math.cos(a)

        if s <= 0:
            z, y = mid + (mid - low) * s, w * abs(c)
        else:
            z = mid + rise * s
            main = w * math.sqrt(max(0.0, 1 - ((z - mid) / max(w, 1e-4)) ** 2)) if rise > w else w * abs(c)
            lobe = upper * math.sqrt(max(0.0, 1 - ((z - (high - upper)) / upper) ** 2)) if z > high - upper else upper
            lobe = min(lobe, main if z < high - upper else lobe)
            blend = 0.5 * smoothstep(0.0, 1.2, rise - w)
            y = max(main, lobe)

            if blend:
                y = 0.5 * (main + lobe + math.sqrt((main - lobe) ** 2 + blend**2 * abs(c)))
                y = min(y, w * abs(c) ** 0.36)

        points.append((NOSE - d, y if c >= 0 else -y, z))

    return points


STATIONS = [0, 0.05, 0.12, 0.25, 0.45, 0.7, 1.0, 1.4, 1.9, 2.4, 3.0, 3.6, 4.2, 4.7, 5.1, 5.5, 6.0, 6.5, 7.1, 7.8, 8.6, 9.6, 10.8, 12, 13.2, 14.3, 15.4, 16.6, 17.8, 19, 20.4, 22, 25, 30, 36, 42, 46, 48.5, 51, 53.5, 56, 58.5, 61, 63.5, 66, 68, 69.4, 70.3, 70.7]


def arc_spot(d, along):
    """A point of the skin `along` metres down from the crest (negative: the near side), and its normal."""
    ring = section(d, 160)
    top = max(range(len(ring)), key=lambda i: ring[i][2])
    step = 1 if along >= 0 else -1
    # The ring runs bottom, +Y side, crest, -Y side.
    rest, index = abs(along), top
    move = -1 if step > 0 else 1

    while True:
        a, b = Vector(ring[index]), Vector(ring[(index + move) % len(ring)])
        size = (b - a).length

        if rest <= size:
            return a.lerp(b, rest / size)

        rest -= size
        index = (index + move) % len(ring)


def skin_spot(d, along, lift):
    here = arc_spot(d, along)
    ahead = arc_spot(max(0.02, d - 0.05), along) - arc_spot(d + 0.05, along)
    across = arc_spot(d, along + 0.05) - arc_spot(d, along - 0.05)
    normal = ahead.cross(across).normalized()
    centre = Vector((here.x, 0, table(MIDDLE, d)))

    if normal.dot(here - centre) < 0:
        normal = -normal

    return here + normal * lift


def decal(piece, mat, corners, lift=0.012, n=6, mirror=True):
    """A panel on the skin; its four corners are (length from the nose, metres down from the crest)."""
    for sign in (-1, 1) if mirror else (-1,):
        bm = bmesh.new()
        rows = []

        for i in range(n + 1):
            row = []

            for j in range(n + 1):
                u, v = j / n, i / n
                top = [corners[0][k] + (corners[1][k] - corners[0][k]) * u for k in (0, 1)]
                low = [corners[3][k] + (corners[2][k] - corners[3][k]) * u for k in (0, 1)]
                d, along = (top[k] + (low[k] - top[k]) * v for k in (0, 1))
                row.append(bm.verts.new(skin_spot(d, along * sign, lift)))

            rows.append(row)

        for i in range(n):
            for j in range(n):
                bm.faces.new([rows[i][j], rows[i][j + 1], rows[i + 1][j + 1], rows[i + 1][j]])

        face = bm.faces[:][0]
        face.normal_update()
        spot = face.calc_center_median()

        if face.normal.dot(spot - Vector((spot.x, 0, 5.4))) < 0:
            bmesh.ops.reverse_faces(bm, faces=bm.faces[:])

        piece.add(bm, mat)


def seam(piece, mat, d, wide=0.022, lift=0.006, start=0.0, end=1.0):
    """A joint of the skin that runs round the fuselage."""
    a, b = section(d - wide / 2, 96, lift), section(d + wide / 2, 96, lift)
    loft(piece, mat, [a, b], False, False)


FOIL = [1.0, 0.94, 0.86, 0.76, 0.64, 0.52, 0.4, 0.29, 0.19, 0.11, 0.055, 0.022, 0.005, 0.0]


def foil(chord, thick, camber=0.018):
    """An aerofoil as (length from the leading edge, height) points: over the top, back along the bottom."""
    def half(x):
        return 5 * thick * (0.2969 * math.sqrt(x) - 0.126 * x - 0.3516 * x**2 + 0.2843 * x**3 - 0.1036 * x**4)

    line = lambda x: camber * 4 * x * (1 - x)
    top = [(x * chord, (line(x) + half(x)) * chord) for x in FOIL]
    low = [(x * chord, (line(x) - half(x)) * chord) for x in reversed(FOIL[1:-1])]

    return top + low


def surface(piece, mat, stations, mirror=True):
    """A wing or a tail plane from (y, leading edge, trailing edge, z, thickness, twist) stations."""
    for sign in (-1, 1) if mirror else (1,):
        rings = []

        for y, lead, trail, z, thick, twist in stations:
            t = math.radians(twist)
            rings.append([
                (NOSE - lead - (x * math.cos(t) + h * math.sin(t)), sign * y, z + h * math.cos(t) - x * math.sin(t))
                for x, h in foil(trail - lead, thick)
            ])

        loft(piece, mat, rings, True, True)


def wing_edge(y):
    lead = 20.5 + 0.885 * (y - 3.25)
    trail = 35.7 + (y - 3.25) * 0.19 if y < 12.6 else 37.48 + (y - 12.6) * (49.4 - 37.48) / (31.2 - 12.6)
    return lead, trail


def wing_height(y):
    # The dihedral and the bend of a loaded wing.
    return 3.35 + (y - 3.25) * math.tan(math.radians(6.2)) + 0.0016 * max(0, y - 12) ** 2


def build_engine(piece, d, y, z):
    mats = palette()
    lip = material('lip', '#d5d8dc', 0.18, 1.0)
    core = material('core', '#7b7771', 0.42, 0.7)
    at = (NOSE - d, y, z)
    white, black = mats['white'], mats['black']
    # Profiles run aft; the axis of the lathe is turned so that they do.
    turn = (0, 0, 180)
    outer = [(1.18, 0.62), (1.17, 0.3), (1.2, 0.1), (1.27, 0.0), (1.35, 0.08), (1.4, 0.3), (1.45, 1.0), (1.45, 1.7), (1.4, 2.5), (1.27, 3.3), (1.14, 3.85), (1.12, 3.85), (1.16, 3.3), (1.2, 2.6)]
    lathe(piece, lip, outer[1:6], at, 'x', 56, rot=turn)
    lathe(piece, white, outer[5:11], at, 'x', 56, rot=turn)
    lathe(piece, black, outer[10:], at, 'x', 56, rot=turn)
    lathe(piece, black, [(1.17, 0.3), (1.18, 0.62), (1.2, 1.1), (1.2, 2.6)], at, 'x', 56, rot=turn)
    lathe(piece, core, [(0.94, 2.7), (0.96, 3.5), (0.86, 4.3), (0.66, 5.1), (0.6, 5.12), (0.62, 4.7)], at, 'x', 40, rot=turn)
    lathe(piece, core, [(0.44, 4.7), (0.4, 5.2), (0.2, 5.9), (0.0, 6.1)], at, 'x', 32, rot=turn)
    lathe(piece, black, [(0.0, 2.72), (1.2, 2.72)], at, 'x', 40, rot=turn)
    # The gap between the cowl and the reverser.
    lathe(piece, black, [(1.453, 1.98), (1.453, 2.0)], at, 'x', 56, rot=turn)

    return at


def build_fan(collection=None):
    """The fan and its spinner; a piece of its own, so that it can turn."""
    mats = palette()
    blade = material('blade', '#5c6067', 0.35, 0.8)
    piece = Piece('fan')
    count = 30

    for index in range(count):
        a = TAU * index / count
        rows = []

        for r, twist, chord in ((0.34, 24, 0.3), (0.62, 40, 0.36), (0.9, 54, 0.42), (1.165, 63, 0.46)):
            t = math.radians(twist)
            rows.append([(k * chord * math.cos(t), k * chord * math.sin(t), r) for k in (-0.5, 0.0, 0.5)])

        bm = bmesh.new()
        made = [[bm.verts.new(p) for p in row] for row in rows]

        for p, q in zip(made, made[1:]):
            for k in range(2):
                bm.faces.new([p[k], p[k + 1], q[k + 1], q[k]])

        piece.add(bm, blade, Matrix.Rotation(a, 4, 'X'))

    lathe(piece, mats['black'], [(0.36, -0.12), (0.35, 0.08), (0.28, 0.3), (0.14, 0.5), (0.0, 0.58)], (0, 0, 0), 'x', 32)
    # The white comma that shows a turning engine.
    curl = [(0.52 - 0.3 * t, (0.05 + 0.24 * t) * math.cos(2.6 * t), (0.05 + 0.24 * t) * math.sin(2.6 * t)) for t in [k / 14 for k in range(15)]]
    tube(piece, mats['white'], curl, 0.02, 6)

    return piece.finish(30, collection)


ENGINES = [(23.1, 11.75, 2.62), (31.4, 20.85, 3.62)]


def build_plane(collection=None):
    import bpy

    mats = palette()
    white, black, glass = mats['white'], mats['black'], mats['glass']
    grey = material('belly', '#c3c8ce', 0.38, 0.1, coat=0.3)
    line = material('seam', '#aab0b7', 0.6)
    edge = material('edge', '#c9cdd2', 0.2, 0.95)
    made = {}

    body = Piece('plane-body')
    loft(body, white, [section(d) for d in STATIONS], True, True)
    # Cut the nose off along the slanted joint of the door.
    cut_at = Vector((NOSE - 4.72, 0, 5.2))
    cut_normal = Vector((1, 0, -0.27)).normalized()
    nose = Piece('plane-nose', HINGE)
    whole = body.bm.copy()
    bmesh.ops.bisect_plane(body.bm, geom=body.bm.verts[:] + body.bm.edges[:] + body.bm.faces[:], plane_co=cut_at, plane_no=cut_normal, clear_outer=True)
    bmesh.ops.bisect_plane(whole, geom=whole.verts[:] + whole.edges[:] + whole.faces[:], plane_co=cut_at, plane_no=cut_normal, clear_inner=True)
    nose.add(whole, white)

    def joint(piece, mat, lift, wide):
        """A ring along the joint of the nose door."""
        rings = []

        for shift in (-wide / 2, wide / 2):
            ring = []
            count = 96

            for index in range(count):
                # Walk to the station at which this point of the outline meets the slanted plane.
                d = 4.72

                for _ in range(8):
                    p = section(d, count, lift)[index]
                    d = 4.72 - (p[2] - 5.2) * 0.27 + shift

                ring.append(section(d, count, lift)[index])

            rings.append(ring)

        loft(piece, mat, rings, False, False)

    joint(body, black, 0.004, 0.03)
    joint(body, edge, -0.05, 0.34)
    joint(nose, edge, -0.05, 0.3)

    # The inside of the nose: the lining that shows once it is up.
    dark = material('lining', '#54606b', 0.7)
    inside = Piece('tmp')
    loft(inside, dark, [section(d, 56, -0.12) for d in (0.6, 1.0, 1.5, 2.1, 2.8, 3.5, 4.2, 4.9, 5.6)], True, False)
    bmesh.ops.bisect_plane(inside.bm, geom=inside.bm.verts[:] + inside.bm.edges[:] + inside.bm.faces[:], plane_co=cut_at, plane_no=cut_normal, clear_inner=True)
    bmesh.ops.reverse_faces(inside.bm, faces=inside.bm.faces[:])
    nose.add(inside.bm, dark)

    # Cockpit glass: the two front panes and two a side; then the windows of the upper deck.
    decal(body, black, [(4.5, 0.02), (4.86, 1.02), (5.62, 0.94), (5.42, 0.02)], 0.01)
    decal(body, glass, [(4.56, 0.05), (4.9, 0.97), (5.56, 0.89), (5.38, 0.05)], 0.02)
    decal(body, glass, [(4.96, 1.04), (5.52, 1.62), (6.02, 1.36), (5.63, 0.97)], 0.02)
    decal(body, glass, [(5.6, 1.68), (6.32, 2.02), (6.64, 1.62), (6.1, 1.4)], 0.02)

    for d in (10.4, 11.0, 11.6):
        decal(body, black, [(d, 2.32), (d + 0.24, 2.32), (d + 0.24, 2.68), (d, 2.68)], 0.012, 2)

    for d in (8.6, 14.6, 19.8, 25.6, 37.8, 43.6, 50.4, 57.6):
        seam(body, line, d)

    # Outlines of the doors: the crew door and the big side cargo door.
    for d0, d1, a0, a1, both in ((7.6, 8.7, 3.6, 5.5, True), (45.2, 48.6, 2.7, 5.8, False), (12.4, 15.0, 6.6, 8.4, False)):
        w = 0.03

        for corners in (
            [(d0, a0), (d1, a0), (d1, a0 + w), (d0, a0 + w)], [(d0, a1), (d1, a1), (d1, a1 + w), (d0, a1 + w)],
            [(d0, a0), (d0 + w, a0), (d0 + w, a1), (d0, a1)], [(d1, a0), (d1 + w, a0), (d1 + w, a1), (d1, a1)],
        ):
            decal(body, line, corners, 0.008, 6, both)

    # Wings: the root fairing, the panels, the winglets.
    belly = []

    for d, w, low in ((18.6, 1.2, 2.18), (20, 2.5, 1.98), (22.5, 3.3, 1.84), (26, 3.62, 1.78), (31, 3.66, 1.76), (35, 3.5, 1.8), (38, 2.7, 1.94), (40.2, 1.2, 2.14)):
        belly.append([(NOSE - d, w * math.cos(a), 3.3 + (3.3 - low) * (math.sin(a) if math.sin(a) < 0 else math.sin(a) * 0.5)) for a in [TAU * k / 32 for k in range(32)]])

    loft(body, grey, belly, True, True)
    stations = []

    for y, thick, twist in ((2.4, 0.135, 2.0), (5.2, 0.128, 1.6), (8.8, 0.112, 1.0), (12.6, 0.1, 0.4), (17, 0.094, 0), (22, 0.09, -0.5), (27, 0.086, -1.0), (31.1, 0.08, -1.6)):
        lead, trail = wing_edge(y)
        stations.append((y, lead, trail, wing_height(y), thick, twist))

    surface(body, grey, stations)

    # The bright leading edges.
    for sign in (-1, 1):
        for start, end in ((4.1, 10.6), (13.0, 19.6), (22.2, 30.6)):
            line_points = []

            for k in range(9):
                y = start + (end - start) * k / 8
                lead, trail = wing_edge(y)
                line_points.append((NOSE - lead + 0.01, sign * y, wing_height(y) - 0.004))

            tube(body, edge, line_points, 0.085, 10)

        lead, trail = wing_edge(31.1)
        z = wing_height(31.1)
        winglet = []

        for up, out, l, t in ((0, 0, 0, 0), (0.25, 0.22, 0.45, 0.08), (1.0, 0.62, 1.35, 0.3), (1.85, 1.02, 2.5, 0.9)):
            chord_lead, chord_trail = lead + l, trail + t
            winglet.append([
                (NOSE - chord_lead - x, sign * (31.1 + out - h * 0.86), z + up + h * 0.45)
                for x, h in foil(chord_trail - chord_lead, 0.07, 0)
            ])

        loft(body, white, winglet, True, True)

        # Flap track fairings.
        for y, size in ((6.4, 1.0), (9.6, 0.95), (15.2, 0.85), (18.6, 0.78), (23.4, 0.66), (27.0, 0.58)):
            lead, trail = wing_edge(y)
            rings = []

            for t in (0.0, 0.05, 0.16, 0.34, 0.55, 0.75, 0.9, 1.0):
                r = 0.33 * size * math.sin(math.pi * t**0.8) ** 0.75 + 0.012
                x = NOSE - (trail - 3.3 * size + 4.5 * size * t)
                rings.append([(x, sign * y + r * 0.72 * math.cos(a), wing_height(y) - 0.24 * size - 0.13 * t * size + r * math.sin(a)) for a in [TAU * k / 14 for k in range(14)]])

            loft(body, grey, rings, True, True)

    # Engines on their pylons.
    fan = build_fan(collection)
    made['fans'] = []

    for d, y, z in ENGINES:
        for sign in (-1, 1):
            at = build_engine(body, d, sign * y, z)
            one = bpy.data.objects.new('fan', fan.data)
            one.location = (at[0] - 0.85, at[1], at[2])
            (collection or bpy.context.scene.collection).objects.link(one)
            made['fans'].append(one)
            lead, trail = wing_edge(y)
            top = wing_height(y)
            rings = []

            for x0, x1, h, half in ((d + 0.9, d + 5.6, z + 1.32, 0.12), (d + 1.7, d + 6.6, z + 1.62, 0.2), (lead - 0.3, d + 8.2, top + 0.02, 0.2)):
                span = x1 - x0
                rings.append([
                    (NOSE - x0, sign * y, h), (NOSE - x0 - span * 0.12, sign * y + half, h), (NOSE - x0 - span * 0.6, sign * y + half, h),
                    (NOSE - x1, sign * y, h), (NOSE - x0 - span * 0.6, sign * y - half, h), (NOSE - x0 - span * 0.12, sign * y - half, h),
                ])

            loft(body, white, rings, True, True)

    bpy.data.objects.remove(fan)

    # The tail: the fin with its fillet, the tail planes, the rudder joints.
    fin = []

    for z, lead, trail, thick in ((8.0, 51.6, 67.3, 0.05), (8.75, 54.9, 67.45, 0.085), (9.6, 56.6, 67.65, 0.1), (13.5, 60.5, 68.7, 0.1), (19.3, 66.2, 70.35, 0.09)):
        fin.append([(NOSE - lead - x, h, z) for x, h in foil(trail - lead, thick, 0)])

    loft(body, white, fin, True, True)
    surface(body, grey, [(0.7, 58.6, 67.3, 7.5, 0.09, 0), (1.9, 59.8, 67.5, 7.66, 0.09, 0), (11.05, 67.2, 70.4, 8.75, 0.08, 0)])

    for sign in (-1, 1):
        tube(body, line, [(NOSE - 64.9, sign * 0.355, 9.3), (NOSE - 68.6, sign * 0.13, 19.1)], 0.02, 5)

    # The hold behind the nose: lining with its ribs, floor with rollers, lamps.
    hold = material('hold', '#b9965c', 0.65)
    rib = material('rib', '#e3c68e', 0.5)
    lamp = material('hold-lamp', '#ffe2a6', 0.4, glow=14.0)

    def lining(d, inset):
        return [(x, y, min(max(z, FLOOR - 0.05), 8.4 - inset * 0.5)) for x, y, z in section(d, 56, -inset)]

    loft(body, hold, [lining(d, 0.2) for d in (4.9, 6, 7.5, 9.5, 12, 16, 20, 24)], False, True, flip=True)

    for index in range(15):
        d = 5.6 + index * 1.25
        loft(body, rib, [lining(d, 0.2), lining(d, 0.32), lining(d + 0.12, 0.32), lining(d + 0.12, 0.2)], False, False, flip=True)

    box(body, mats['steel'], (19.6, 5.6, 0.06), (NOSE - 14.6, 0, FLOOR), 0)

    # The bulkhead under the floor.
    under = [(y, z) for _, y, z in section(5.0, 56, -0.12) if z < FLOOR - 0.02]
    left = sorted((p for p in under if p[0] < 0), key=lambda p: -p[1])
    right = sorted((p for p in under if p[0] >= 0), key=lambda p: p[1])
    prism(body, dark, left + right, 0.04, (NOSE - 5.02, 0, 0), 'yz')

    for y in (-1.9, -0.65, 0.65, 1.9):
        box(body, black, (19.4, 0.16, 0.05), (NOSE - 14.6, y, FLOOR + 0.045), 0)

    for index in range(9):
        d = 6.2 + index * 2.5
        box(body, lamp, (0.14, 1.5, 0.05), (NOSE - d, 0, 8.08), 0)

        for sign in (-1, 1):
            box(body, lamp, (0.6, 0.05, 0.1), (NOSE - d, sign * 2.42, 6.95), 0)

    made['body'] = body.finish(28, collection)
    made['nose'] = nose.finish(28, collection)
    made['gear'] = build_gear(collection)

    return made


def build_gear(collection=None):
    mats = palette()
    steel, rubber = mats['steel'], mats['rubber']
    rim = material('rim', '#c9ccd0', 0.34, 0.55)
    piece = Piece('plane-gear')
    r = 0.63

    def wheel(x, y):
        tyre = [(0.33, -0.2), (0.45, -0.235), (0.58, -0.21), (r, -0.12), (r, 0.12), (0.58, 0.21), (0.45, 0.235), (0.33, 0.2)]
        lathe(piece, rubber, tyre, (x, y, r), seg=32, closed=True)
        lathe(piece, rim, [(0.0, -0.13), (0.12, -0.14), (0.16, -0.07), (0.28, -0.09), (0.335, -0.19)], (x, y, r), seg=28)
        lathe(piece, rim, [(0.0, 0.13), (0.12, 0.14), (0.16, 0.07), (0.28, 0.09), (0.335, 0.19)], (x, y, r), seg=28)

    x = NOSE - 7.9
    tube(piece, steel, [(x, 0, r), (x, 0, 2.6)], 0.11, 14)
    tube(piece, steel, [(x, 0, 1.3), (x - 1.0, 0, 2.5)], 0.06, 10)
    cyl(piece, steel, 0.07, 0.9, (x, 0, r), 'y', 12)

    for y in (-0.46, 0.46):
        wheel(x, y)
        prism(piece, mats['white'], [(0.6, 0), (-0.9, 0), (-0.9, 0.9), (0.6, 0.9)], 0.03, (x, y * 1.35, 1.72), 'xz')

    for d, y in ((31.4, 5.5), (34.6, 1.95)):
        for sign in (-1, 1):
            x = NOSE - d
            tube(piece, steel, [(x, sign * y, 0.72), (x, sign * y, 3.2)], 0.17, 16)
            tube(piece, steel, [(x, sign * y, 1.6), (x + 1.1, sign * (y - 0.3), 3.0)], 0.08, 10)
            box(piece, steel, (1.75, 0.22, 0.24), (x, sign * y, 0.68), 0.04, 2)

            for dx in (-0.74, 0.74):
                cyl(piece, steel, 0.08, 1.2, (x + dx, sign * y, r), 'y', 12)

                for dy in (-0.56, 0.56):
                    wheel(x + dx, sign * y + dy)

            prism(piece, mats['white'], [(1.0, 0), (-1.1, 0), (-1.1, 1.3), (1.0, 1.3)], 0.04, (x, sign * (y + (0.95 if y > 3 else -0.95)), 1.95), 'xz')

    return piece.finish(30, collection)
