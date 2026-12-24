"""
The truck: a 4x2 cab-over tractor and a gooseneck chassis for one 40-foot box.

The origin is the middle of the box on the road, so the box stands at `DECK`. The tractor looks to +X.
"""

import math

import bmesh

from kit import TAU, Piece, box, cyl, lathe, material, palette, prism, table, tube

DECK = 1.105
FRONT = 9.42
STEER = FRONT - 1.4
DRIVE = 4.5
KINGPIN = 5.15
AXLES = (-2.55, -3.86, -5.17)


class Shell:
    """
    The outer skin of the cab: for every height a rounded outline, and on it patches (glass, grilles, lamps, gaps) that
    follow the skin. A place on the outline is the length along it from the middle of the front; -Y is negative.
    """

    def __init__(self, nose, half, radius, bulge, back):
        self.nose, self.half, self.radius, self.bulge, self.back = nose, half, radius, bulge, back

    def outline(self, z):
        w, r, b = table(self.half, z), table(self.radius, z), self.bulge
        front = FRONT + table(self.nose, z)
        points = []
        flat = w - r

        for index in range(13):
            y = flat * index / 12
            points.append((front - b * (y / w) ** 2, y))

        cx = front - b * (flat / w) ** 2 - r
        lean = math.atan(2 * b * flat / w**2)

        for index in range(1, 11):
            a = lean + (math.pi / 2 - lean) * index / 10
            points.append((cx + r * math.cos(a) + r * (1 - math.cos(lean)), flat + r * math.sin(a) * (1 - math.sin(lean)) + 0))

        # The arc must end exactly on the side.
        points[-1] = (points[-1][0], w)
        side_x = points[-1][0]

        for index in range(1, 9):
            points.append((side_x + (self.back - side_x) * index / 8, w))

        return points

    def spot(self, z, s):
        points = self.outline(z)
        rest = abs(s)
        sign = -1 if s < 0 else 1

        for a, b in zip(points, points[1:]):
            step = math.hypot(b[0] - a[0], b[1] - a[1])

            if rest <= step or b is points[-1]:
                t = rest / step
                x, y = a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t
                nx, ny = (b[1] - a[1]) / step, -(b[0] - a[0]) / step
                return (x, y * sign, z), (nx, ny * sign)

            rest -= step

    def along(self, z, x):
        """The length along the outline at which the side reaches `x`."""
        total = 0
        points = self.outline(z)

        for a, b in zip(points, points[1:]):
            step = math.hypot(b[0] - a[0], b[1] - a[1])

            if b[0] <= x <= a[0] and a[1] > 0.5:
                return total + step * (a[0] - x) / max(a[0] - b[0], 1e-6)

            total += step

        return total

    def skin(self, piece, mat, levels, top=True):
        bm = bmesh.new()
        rings = []

        for z in levels:
            half = self.outline(z)
            ring = [(x, -y, z) for x, y in reversed(half)] + [(x, y, z) for x, y in half[1:]]
            rings.append([bm.verts.new(p) for p in ring])

        count = len(rings[0])

        for a, b in zip(rings, rings[1:]):
            for index in range(count):
                nxt = (index + 1) % count
                bm.faces.new([a[index], a[nxt], b[nxt], b[index]])

        if top:
            bm.faces.new(rings[-1])

        bm.faces.new(list(reversed(rings[0])))
        bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])
        piece.add(bm, mat)

    def patch(self, piece, mat, z0, z1, s0, s1, lift=0.004, depth=0.02, nz=6, ns=16, mirror=False):
        """A raised (or, with a negative lift, sunken-looking) panel; its edges may be functions of the other direction."""
        get = lambda v, t: v(t) if callable(v) else v

        for sign in (1, -1) if mirror else (1,):
            bm = bmesh.new()
            outer, inner = [], []

            for i in range(nz + 1):
                row_out, row_in = [], []

                for j in range(ns + 1):
                    u, v = j / ns, i / nz
                    s = get(s0, v) + (get(s1, v) - get(s0, v)) * u
                    z = get(z0, u) + (get(z1, u) - get(z0, u)) * v
                    (x, y, z), (nx, ny) = self.spot(z, s * sign)
                    row_out.append(bm.verts.new((x + nx * lift, y + ny * lift, z)))
                    row_in.append(bm.verts.new((x + nx * (lift - depth), y + ny * (lift - depth), z)))

                outer.append(row_out)
                inner.append(row_in)

            for i in range(nz):
                for j in range(ns):
                    bm.faces.new([outer[i][j], outer[i][j + 1], outer[i + 1][j + 1], outer[i + 1][j]])

            rim_out = outer[0] + [r[-1] for r in outer[1:]] + list(reversed(outer[-1][:-1])) + [r[0] for r in reversed(outer[1:-1])]
            rim_in = inner[0] + [r[-1] for r in inner[1:]] + list(reversed(inner[-1][:-1])) + [r[0] for r in reversed(inner[1:-1])]

            for k in range(len(rim_out)):
                n = (k + 1) % len(rim_out)
                bm.faces.new([rim_out[k], rim_in[k], rim_in[n], rim_out[n]])

            bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])

            # The recalculation works on an open sheet, so make sure the front looks out.
            face = next(iter(bm.faces))
            (_, _, _), (nx, ny) = self.spot((get(z0, 0) + get(z1, 0)) / 2, get(s0, 0.5) * sign)

            if face.normal.x * nx + face.normal.y * ny < 0:
                bmesh.ops.reverse_faces(bm, faces=bm.faces[:])

            piece.add(bm, mat)


def build_wheel(name, radius, width, kind, collection=None):
    """A wheel whose outer side looks to -Y."""
    mats = palette()
    rim = material('rim', '#c9ccd0', 0.34, 0.55)
    piece = Piece(name)
    lathes = {
        # The steered wheel bulges out, the driven one is a deep dish, the one of the trailer is nearly flat.
        'steer': ([(0.0, -0.165), (0.07, -0.165), (0.085, -0.15), (0.105, -0.1), (0.168, -0.092), (0.215, -0.06), (0.245, -0.04)], 0.095, 0.142),
        'drive': ([(0.0, -0.13), (0.09, -0.13), (0.11, -0.115), (0.12, -0.03), (0.17, -0.02), (0.215, 0.0), (0.245, 0.02)], 0.022, 0.146),
        'trailer': ([(0.0, -0.17), (0.095, -0.17), (0.11, -0.155), (0.12, -0.085), (0.17, -0.075), (0.215, -0.05), (0.245, -0.03)], 0.077, 0.146),
    }[kind]
    dish, face, ring = lathes
    offset = -(width / 2 - 0.155)
    places = [offset] if kind != 'drive' else [-0.17, 0.17]

    for y in ([0.0] if kind != 'drive' else [-0.17, 0.17]):
        half = width / 2
        base = [
            (radius * 0.575, -half * 0.74), (radius * 0.62, -half * 0.9), (radius * 0.76, -half), (radius * 0.9, -half * 0.97),
            (radius * 0.975, -half * 0.86), (radius * 0.998, -half * 0.72),
        ]
        profile = list(base)

        for at in (-0.46, 0.0, 0.46):
            profile += [(radius, half * (at - 0.07)), (radius * 0.976, half * (at - 0.05)), (radius * 0.976, half * (at + 0.05)), (radius, half * (at + 0.07))]

        profile += [(r, -v) for r, v in reversed(base)]
        lathe(piece, mats['rubber'], profile, (0, y, 0), seg=44, closed=True)
        barrel = [(radius * 0.6, -half * 0.78), (radius * 0.6, -half * 0.84), (radius * 0.565, -half * 0.84), (radius * 0.53, -half * 0.6), (radius * 0.5, 0), (radius * 0.53, half * 0.6), (radius * 0.6, half * 0.8)]
        lathe(piece, rim, barrel, (0, y, 0), seg=44)

    y = places[0] if kind != 'drive' else -0.17
    # The lathe turns round Y with its profile offset along -Y growing outwards.
    lathe(piece, rim, [(r * radius / 0.5, v) for r, v in dish], (0, y, 0), seg=36)

    for index in range(10):
        a = TAU * index / 10
        r = ring * radius / 0.5
        cyl(piece, mats['steel'], 0.0135, 0.034, (r * math.cos(a), y + (-face - 0.008), r * math.sin(a)), 'y', 6)
        a += TAU / 20
        r = 0.197 * radius / 0.5
        cyl(piece, mats['hole'], 0.019, 0.012, (r * math.cos(a), y - face + 0.021, r * math.sin(a)), 'y', 12)

    return piece.finish(collection=collection)


def build_cab(piece):
    mats = palette()
    white, black, glass, chrome, lamp = (mats[k] for k in ('white', 'black', 'glass', 'chrome', 'lamp'))
    gap = material('gap', '#0d0f12', 0.9)
    back = FRONT - 2.25
    cab = Shell(
        nose=[(0.3, -0.05), (0.7, 0.0), (1.05, 0.0), (1.5, -0.008), (1.92, -0.035), (2.1, -0.085), (2.78, -0.31), (2.98, -0.37), (3.2, -0.45), (3.46, -0.6), (3.62, -0.78), (3.72, -1.02)],
        half=[(0.3, 1.225), (0.6, 1.245), (2.2, 1.245), (2.8, 1.232), (3.2, 1.2), (3.46, 1.14), (3.62, 1.05), (3.72, 0.9)],
        radius=[(0.3, 0.26), (1.05, 0.27), (2.0, 0.29), (2.8, 0.3), (3.3, 0.36), (3.72, 0.4)],
        bulge=0.1,
        back=back,
    )
    levels = [1.1, 1.3, 1.5, 1.7, 1.92, 2.05, 2.2, 2.4, 2.6, 2.78, 2.9, 3.0, 3.1, 3.2, 3.3, 3.4, 3.48, 3.55, 3.61, 3.66, 3.7, 3.72]
    cab.skin(piece, white, levels)

    # The bumper: the same outline, but it ends before the front wheel.
    bumper = Shell(cab.nose, cab.half, cab.radius, 0.1, FRONT - 0.84)
    bumper.skin(piece, white, [0.3, 0.34, 0.42, 0.55, 0.7, 0.85, 1.0, 1.085])
    cab.patch(piece, gap, 1.082, 1.106, -1.62, 1.62, -0.004, 0.03, 1, 60)

    # Windscreen, sun visor and wipers.
    cab.patch(piece, black, 1.98, 2.86, lambda v: -1.47 + 0.05 * v, lambda v: 1.47 - 0.05 * v, 0.004, 0.03, 10, 60)
    cab.patch(piece, glass, lambda u: 2.045 + 0.02 * (2 * u - 1) ** 2, 2.79, lambda v: -1.39 + 0.05 * v, lambda v: 1.39 - 0.05 * v, 0.009, 0.02, 12, 60)

    for i in range(3):
        cab.patch(piece, black, 2.8 + i * 0.05, 2.86 + i * 0.05, -1.34, 1.34, 0.17 - i * 0.045, 0.2 - i * 0.045, 2, 48)

    for sign in (-1, 1):
        tube(piece, black, [(FRONT - 0.02, sign * 0.15, 1.99), (FRONT - 0.03, sign * 0.18, 2.06), (FRONT - 0.115, sign * 0.78, 2.14)], 0.012, 6)
        tube(piece, black, [(FRONT - 0.045, sign * 0.3, 2.075), (FRONT - 0.15, sign * 1.02, 2.17)], 0.016, 6)

    # The header with its two lamps.
    cab.patch(piece, lamp, 3.12, 3.17, 0.62, 0.8, 0.008, 0.03, 2, 6, True)

    # The upper grille: two black mouths; the lower one: a wide black mouth with bright slats.
    cab.patch(piece, black, 1.66, 1.86, lambda v: -0.86 - 0.02 * v, lambda v: 0.86 + 0.02 * v, 0.003, 0.03, 3, 36)
    cab.patch(piece, black, 1.4, 1.6, lambda v: -0.8 - 0.04 * v, lambda v: 0.8 + 0.04 * v, 0.003, 0.03, 3, 36)

    for z in (1.7, 1.76, 1.82, 1.44, 1.5, 1.56):
        cab.patch(piece, mats['frame'], z, z + 0.022, -0.78, 0.78, 0.016, 0.02, 1, 30)

    bumper.patch(piece, black, 0.5, 1.08, lambda v: -0.56 - 0.2 * v, lambda v: 0.56 + 0.2 * v, 0.004, 0.03, 6, 36)
    cab.patch(piece, black, 1.106, 1.32, lambda v: -0.77 - 0.02 * v, lambda v: 0.77 + 0.02 * v, 0.004, 0.03, 3, 36)

    for z, reach in ((1.25, 0.72), (1.13, 0.7)):
        cab.patch(piece, chrome, z, z + 0.03, -reach, reach, 0.022, 0.02, 1, 30)

    for z, reach in ((0.99, 0.66), (0.86, 0.62), (0.73, 0.58)):
        bumper.patch(piece, chrome, z, z + 0.03, -reach, reach, 0.022, 0.02, 1, 30)

    # Headlamps and fog lamps.
    bumper.patch(piece, black, lambda u: 0.8 + 0.03 * u, 1.05, 0.83, lambda v: 1.36 + 0.06 * v, 0.004, 0.03, 4, 16, True)
    bumper.patch(piece, chrome, lambda u: 0.825 + 0.03 * u, 1.03, 0.855, lambda v: 1.32 + 0.06 * v, 0.008, 0.02, 4, 16, True)

    for s in (0.95, 1.12):
        for sign in (-1, 1):
            (x, y, z), (nx, ny) = bumper.spot(0.935, s * sign)
            turn = math.degrees(math.atan2(ny, nx))
            cyl(piece, lamp, 0.066, 0.02, (x + nx * 0.006, y + ny * 0.006, z), 'x', 20, rot=(0, 0, turn))

    bumper.patch(piece, glass, lambda u: 0.955 + 0.02 * u, 1.03, 1.2, 1.34, 0.012, 0.02, 2, 8, True)
    bumper.patch(piece, mats['amber'], 0.85, 0.93, 1.24, 1.35, 0.012, 0.02, 2, 6, True)
    bumper.patch(piece, black, 0.52, 0.66, 0.84, 1.26, 0.004, 0.03, 2, 12, True)
    bumper.patch(piece, lamp, 0.545, 0.635, 0.88, 1.03, 0.01, 0.02, 2, 6, True)
    bumper.patch(piece, chrome, 0.545, 0.635, 1.06, 1.22, 0.01, 0.02, 2, 6, True)
    bumper.patch(piece, gap, 0.44, 0.452, -1.5, 1.5, 0.002, 0.02, 1, 50)
    box(piece, white, (0.02, 0.52, 0.115), (FRONT + 0.012, 0, 0.6), 0.006, 1)

    # The steps in the side of the bumper.
    for z in (0.42, 0.72):
        for sign in (-1, 1):
            box(piece, black, (0.4, 0.05, 0.19), (FRONT - 0.6, sign * 1.226, z + 0.07), 0.02, 2)
            box(piece, mats['steel'], (0.36, 0.12, 0.02), (FRONT - 0.6, sign * 1.2, z), 0.004, 1)

    # The doors: gaps, glass, handles.
    ahead = lambda v: cab.along(1.2 + 1.7 * v, FRONT - 0.5 - 0.06 * v)
    behind = lambda v: cab.along(1.2 + 1.7 * v, FRONT - 1.62)
    cab.patch(piece, gap, 1.2, 2.9, lambda v: ahead(v), lambda v: ahead(v) + 0.012, 0.0015, 0.02, 14, 1, True)
    cab.patch(piece, gap, 1.2, 2.9, lambda v: behind(v), lambda v: behind(v) + 0.012, 0.0015, 0.02, 14, 1, True)
    cab.patch(piece, gap, 1.195, 1.207, ahead(0), behind(0), 0.0015, 0.02, 1, 10, True)
    cab.patch(piece, gap, 2.893, 2.905, ahead(1), behind(1), 0.0015, 0.02, 1, 10, True)
    start = lambda v: cab.along(2.02 + 0.78 * v, FRONT - 0.6 - 0.14 * v)
    end = lambda v: cab.along(2.02 + 0.78 * v, FRONT - 1.53)
    cab.patch(piece, glass, lambda u: 2.02 + 0.1 * u**2, 2.8, start, end, 0.004, 0.02, 8, 10, True)
    cab.patch(piece, black, 1.72, 1.8, cab.along(1.75, FRONT - 1.34), cab.along(1.75, FRONT - 1.54), 0.02, 0.03, 1, 4, True)
    cab.patch(piece, gap, 1.45, 3.35, lambda v: cab.along(1.45 + 1.9 * v, FRONT - 1.9), lambda v: cab.along(1.45 + 1.9 * v, FRONT - 1.9) + 0.01, 0.0015, 0.02, 10, 1, True)
    cab.patch(piece, mats['amber'], 1.32, 1.37, cab.along(1.34, FRONT - 1.72), cab.along(1.34, FRONT - 1.84), 0.01, 0.02, 1, 3, True)

    # The panel behind the front wheel and the arch above it.
    for sign in (-1, 1):
        box(piece, white, (0.34, 0.05, 0.66), (back + 0.19, sign * 1.22, 0.79), 0.02, 2)
        arch = [((0.6 * math.cos(a)), 0.6 * math.sin(a)) for a in [math.radians(d) for d in range(4, 177, 9)]]
        inner = [(x * 0.95, z * 0.95) for x, z in reversed(arch)]
        prism(piece, black, arch + inner, 0.4, (STEER, sign * 1.05, 0.5), 'xz')

    # Mirrors: two arms and two housings a side.
    for sign in (-1, 1):
        y = sign * 1.47
        tube(piece, black, [(FRONT - 0.42, sign * 1.2, 2.86), (FRONT - 0.3, sign * 1.36, 2.88), (FRONT - 0.27, y, 2.8)], 0.02, 8)
        tube(piece, black, [(FRONT - 0.36, sign * 1.22, 1.94), (FRONT - 0.29, sign * 1.36, 1.92), (FRONT - 0.27, y, 2.0)], 0.02, 8)
        box(piece, black, (0.13, 0.25, 0.46), (FRONT - 0.29, y, 2.56), 0.05, 3)
        box(piece, black, (0.13, 0.25, 0.24), (FRONT - 0.29, y, 2.14), 0.045, 3)
        box(piece, chrome, (0.01, 0.2, 0.4), (FRONT - 0.357, y, 2.56), 0.004, 1)
        box(piece, chrome, (0.01, 0.2, 0.18), (FRONT - 0.357, y, 2.14), 0.004, 1)

    # The roof: the spoiler on its foot, two aerials and the side collars behind the cab.
    wedge = [(0, -0.12), (0.03, 0.0), (0.2, 0.1), (0.7, 0.185), (1.15, 0.215), (1.24, 0.2), (1.24, -0.12)]
    prism(piece, white, wedge, 1.66, (FRONT - 0.96, 0, 3.72), 'xz', 0.03, 3, rot=(0, 0, 180))
    collar = Shell(cab.nose, cab.half, cab.radius, 0.1, back - 0.52)
    collar.patch(
        piece, white, 1.14, lambda u: 3.5 - 0.06 * u,
        lambda v: collar.along(1.14 + 2.36 * v, back - 0.02), lambda v: collar.along(1.14 + 2.36 * v, back - 0.47),
        0.0, 0.035, 16, 4, True,
    )
    collar.patch(
        piece, black, 1.18, 3.44,
        lambda v: collar.along(1.18 + 2.26 * v, back - 0.47), lambda v: collar.along(1.18 + 2.26 * v, back - 0.518),
        -0.006, 0.02, 16, 1, True,
    )

    for sign in (-1, 1):
        tube(piece, black, [(FRONT - 1.0, sign * 0.62, 3.7), (FRONT - 1.16, sign * 0.63, 4.28)], 0.008, 6)


def build_tractor_frame(piece):
    mats = palette()
    frame, black, steel = mats['frame'], mats['black'], mats['steel']
    tank = material('tank', '#b9bdc2', 0.3, 0.8)

    for y in (-0.41, 0.41):
        box(piece, frame, (5.3, 0.07, 0.27), (FRONT - 1.05 - 2.65 - 0.25, y, 0.86), 0.01, 1)

    for x in (FRONT - 1.4, FRONT - 2.7, FRONT - 3.6, DRIVE + 0.62, DRIVE - 0.62, DRIVE - 0.95):
        box(piece, frame, (0.09, 0.76, 0.2), (x, 0, 0.86), 0.01, 1)

    # Engine and gearbox under the cab, axles.
    box(piece, frame, (1.5, 0.7, 0.62), (FRONT - 1.35, 0, 0.86), 0.08, 2)
    cyl(piece, frame, 0.075, 2.0, (STEER, 0, 0.5), 'y', 14)
    cyl(piece, frame, 0.1, 1.9, (DRIVE, 0, 0.5), 'y', 14)
    cyl(piece, frame, 0.24, 0.34, (DRIVE, 0, 0.5), 'y', 20, bevel=0.05)
    cyl(piece, frame, 0.055, 2.4, (DRIVE + 1.45, 0, 0.62), 'x', 12, rot=(0, 6, 0))

    # The tank on the near side, the tank and the battery box on the far one.
    for y, length in ((-0.93, 1.28), (0.93, 0.8)):
        x = FRONT - 2.42 - length / 2
        box(piece, tank, (length, 0.62, 0.62), (x, y, 0.72), 0.1, 4)

        for dx in (-0.32, 0.32):
            box(piece, black, (0.05, 0.64, 0.64), (x + dx * length, y, 0.72), 0.1, 4)

        cyl(piece, black, 0.05, 0.05, (x + length * 0.36, y, 1.04), 'z', 14)

    box(piece, black, (0.5, 0.58, 0.56), (FRONT - 3.55, 0.92, 0.72), 0.03, 2)
    box(piece, steel, (1.3, 0.3, 0.03), (FRONT - 3.1, 0, 1.03), 0.004, 1)

    # The fifth wheel.
    plate = [(0.45 * math.cos(a), 0.45 * math.sin(a)) for a in [math.radians(d) for d in range(0, 360, 12)]]
    plate = [(max(x, -0.4), y) for x, y in plate]
    prism(piece, black, plate, 0.045, (KINGPIN, 0, 1.055), 'xy', 0.008, 1)

    for y in (-0.36, 0.36):
        box(piece, frame, (0.36, 0.1, 0.12), (KINGPIN, y, 1.0), 0.015, 1)

    # Mudguards over the driven wheels, tail lamps.
    for sign in (-1, 1):
        arch = [(0.62 * math.cos(a), 0.62 * math.sin(a)) for a in [math.radians(d) for d in range(12, 169, 8)]]
        inner = [(x * 0.965, z * 0.965) for x, z in reversed(arch)]
        prism(piece, black, arch + inner, 0.66, (DRIVE, sign * 0.88, 0.5), 'xz')
        box(piece, mats['red'], (0.04, 0.3, 0.1), (DRIVE - 0.99, sign * 0.8, 0.8), 0.01, 1)


def build_trailer(piece):
    mats = palette()
    frame, black, steel = mats['frame'], mats['black'], mats['steel']

    # Two I-beams: a thin neck over the tractor and a deep back.
    for y in (-0.48, 0.48):
        neck, deep = 2.75, 2.2
        web = [(6.0, 1.1), (6.0, 0.985), (neck, 0.985), (deep, 0.7), (-6.1, 0.72), (-6.1, 1.1)]
        prism(piece, frame, web, 0.02, (0, y, 0), 'xz')
        box(piece, frame, (12.1, 0.16, 0.018), (-0.05, y, 1.092), 0)
        box(piece, frame, (6.0 - neck, 0.16, 0.018), ((6.0 + neck) / 2, y, 0.985), 0)
        box(piece, frame, (deep + 6.1, 0.16, 0.018), ((deep - 6.1) / 2, y, 0.711), 0)
        prism(piece, frame, [(neck, 0.994), (neck, 0.976), (deep, 0.702), (deep, 0.72)], 0.16, (0, y, 0), 'xz')

        for index in range(8):
            box(piece, frame, (0.014, 0.15, 0.36), (1.8 - index * 1.05, y, 0.9), 0)

    for index in range(9):
        box(piece, frame, (0.08, 0.96, 0.14), (1.5 - index * 0.92, 0, 0.98), 0)

    # The bolsters that carry the corners of the box, with the twist locks.
    for x in (5.95, 0.24, -0.24, -5.98):
        wide = 2.42
        box(piece, frame, (0.2, wide, 0.16), (x, 0, 1.015), 0.012, 1)

        for sign in (-1, 1):
            box(piece, frame, (0.24, 0.26, 0.13), (x, sign * 1.1, 1.032), 0.012, 1)

            if abs(x) > 1:
                cyl(piece, steel, 0.045, 0.05, (x, sign * 1.127, 1.11), 'z', 14)
                tube(piece, mats['yellow'], [(x, sign * 1.2, 0.98), (x - 0.03, sign * 1.26, 0.96), (x - 0.16, sign * 1.27, 0.9)], 0.011, 6)

    # Landing legs, a tool box, the side guards.
    for sign in (-1, 1):
        box(piece, frame, (0.13, 0.13, 0.62), (2.35, sign * 0.78, 0.74), 0.012, 1)
        box(piece, steel, (0.1, 0.1, 0.26), (2.35, sign * 0.78, 0.36), 0.008, 1)
        box(piece, frame, (0.3, 0.28, 0.03), (2.35, sign * 0.78, 0.23), 0.01, 1)
        y = sign * 1.17

        for z in (0.5, 0.82):
            box(piece, steel, (3.2, 0.03, 0.11), (0.25, y, z), 0.01, 1)

        for x in (-1.2, 0.25, 1.7):
            box(piece, frame, (0.06, 0.05, 0.56), (x, sign * 1.13, 0.72), 0.006, 1)
            box(piece, frame, (0.06, 0.62, 0.06), (x, sign * 0.84, 0.94), 0.006, 1)

    tube(piece, frame, [(2.35, -0.78, 0.78), (2.35, 0.78, 0.78)], 0.02, 8)
    box(piece, black, (0.62, 0.5, 0.44), (0.72, -0.86, 0.68), 0.03, 2)
    cyl(piece, black, 0.16, 0.8, (0.6, 0.82, 0.68), 'x', 20, bevel=0.03)

    # Axles with their springs, a mudguard over each wheel.
    for x in AXLES:
        cyl(piece, frame, 0.065, 2.0, (x, 0, 0.525), 'y', 12)

        for sign in (-1, 1):
            box(piece, frame, (0.62, 0.09, 0.06), (x + 0.2, sign * 0.48, 0.58), 0.01, 1)
            cyl(piece, black, 0.12, 0.18, (x - 0.24, sign * 0.48, 0.62), 'z', 16, bevel=0.03)
            arch = [(0.6 * math.cos(a), 0.6 * math.sin(a)) for a in [math.radians(d) for d in range(38, 143, 8)]]
            inner = [(px * 0.97, pz * 0.97) for px, pz in reversed(arch)]
            prism(piece, black, arch + inner, 0.42, (x, sign * 1.01, 0.525), 'xz')

    # The back: the bumper, the lamps and the plate.
    box(piece, frame, (0.09, 2.3, 0.12), (-6.18, 0, 0.5), 0.01, 1)
    box(piece, frame, (0.05, 2.42, 0.2), (-6.16, 0, 0.82), 0.01, 1)

    for sign in (-1, 1):
        box(piece, frame, (0.1, 0.07, 0.42), (-6.14, sign * 0.6, 0.66), 0.006, 1)
        box(piece, mats['red'], (0.03, 0.26, 0.13), (-6.195, sign * 1.04, 0.82), 0.012, 1)
        box(piece, mats['amber'], (0.03, 0.13, 0.13), (-6.195, sign * 0.83, 0.82), 0.012, 1)

    box(piece, mats['white'], (0.012, 0.52, 0.11), (-6.192, 0, 0.82), 0.004, 1)


def build_truck(collection=None):
    body = Piece('truck-cab')
    build_cab(body)
    chassis = Piece('truck-frame')
    build_tractor_frame(chassis)
    build_trailer(chassis)
    made = {'cab': body.finish(30, collection), 'frame': chassis.finish(30, collection), 'wheels': []}
    kinds = {
        'steer': build_wheel('wheel-steer', 0.5, 0.31, 'steer', collection),
        'drive': build_wheel('wheel-drive', 0.5, 0.31, 'drive', collection),
        'trailer': build_wheel('wheel-trailer', 0.525, 0.385, 'trailer', collection),
    }
    import bpy

    spots = [('steer', STEER, 1.05, 0.5), ('drive', DRIVE, 0.88, 0.5), *[('trailer', x, 1.01, 0.525) for x in AXLES]]

    for kind, x, y, z in spots:
        for sign in (-1, 1):
            source = kinds[kind]
            wheel = bpy.data.objects.new(source.name, source.data)
            wheel.location = (x, sign * y, z)
            wheel.rotation_euler.z = 0 if sign < 0 else math.pi
            (collection or bpy.context.scene.collection).objects.link(wheel)
            made['wheels'].append(wheel)

    for source in kinds.values():
        bpy.data.objects.remove(source)

    return made
