"""What stands around the vehicles in the rendered pictures: the gantry crane, air pallets, their loader, masts, stacks."""

import math
import random

import bmesh
import bpy
from mathutils import Matrix, Vector

from container import build_container
from kit import TAU, Piece, box, cyl, lathe, loft, material, palette, prism, tube


def build_uld(seed=1, collection=None):
    """A loaded air pallet, 3.18 x 2.44 m, wrapped in film under a net."""
    rng = random.Random(seed)
    mats = palette()
    film = material('film', '#2a55b8', 0.28, coat=0.6)
    net = material('net', '#d9dee6', 0.7)
    alu = material('alu', '#c6cacf', 0.35, 0.85)
    piece = Piece('uld')
    box(piece, alu, (3.18, 2.44, 0.035), (0, 0, 0.018), 0.008, 1)
    long, wide, tall = 3.02, 2.26, 2.3

    # The load under the film: one block, dented here and there.
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1)
    bmesh.ops.scale(bm, vec=(long, wide, tall), verts=bm.verts)
    bmesh.ops.subdivide_edges(bm, edges=bm.edges[:], cuts=11, use_grid_fill=True)

    for vert in bm.verts:
        x, y, z = vert.co
        dent = 0.022 * math.sin(x * 9 + seed) * math.sin(z * 7 + 2 * seed) + 0.018 * math.sin(y * 11 + z * 5) + rng.uniform(-0.01, 0.01)
        vert.co += Vector((x / long, y / wide, max(0, z) / tall)).normalized() * dent

    bm.transform(Matrix.Translation((0, 0, tall / 2 + 0.05)))
    piece.add(bm, film)

    # The net: diamonds on the four sides and the top.
    def lines(across, up, to_point, pitch=0.42):
        for sign in (-1, 1):
            start = -up if sign > 0 else 0
            steps = int((across + up) / pitch) + 1

            for index in range(steps + 1):
                offset = index * pitch - (up if sign > 0 else 0)
                a, b = [], []

                for t in (0, 1):
                    u = offset + (up * t if sign > 0 else up * (1 - t))
                    a.append((u, up * t))

                # Clip the diagonal to the face.
                (u0, v0), (u1, v1) = a
                t0, t1 = 0.0, 1.0
                du = u1 - u0

                if du:
                    ta, tb = sorted(((0 - u0) / du, (across - u0) / du))
                    t0, t1 = max(t0, ta), min(t1, tb)

                if t1 - t0 > 0.02:
                    p = (u0 + du * t0, v0 + (v1 - v0) * t0)
                    q = (u0 + du * t1, v0 + (v1 - v0) * t1)
                    tube(piece, net, [to_point(*p), to_point(*q)], 0.0095, 4)

    base = 0.05
    out = 0.03
    lines(long, tall, lambda u, v: (u - long / 2, -wide / 2 - out, v + base))
    lines(long, tall, lambda u, v: (u - long / 2, wide / 2 + out, v + base))
    lines(wide, tall, lambda u, v: (long / 2 + out, u - wide / 2, v + base))
    lines(wide, tall, lambda u, v: (-long / 2 - out, u - wide / 2, v + base))
    lines(long, wide, lambda u, v: (u - long / 2, v - wide / 2, tall + base + out))

    return piece.finish(34, collection)


def build_loader(height, collection=None):
    """The main deck loader: a scissor lift whose platform stands at `height`. It drives along X, the bridge looks to -X."""
    mats = palette()
    body = material('loader', '#d8dbdc', 0.45, 0.1)
    yellow, black, steel = mats['yellow'], mats['black'], mats['steel']
    piece = Piece('loader')
    long, wide = 7.6, 3.3
    box(piece, body, (long + 1.2, wide - 0.3, 0.42), (0.2, 0, 0.72), 0.04, 2)
    box(piece, body, (1.5, wide - 0.2, 0.9), (long / 2 + 0.35, 0, 0.85), 0.05, 2)

    for x in (-2.9, -1.9, 2.4, 3.6):
        for sign in (-1, 1):
            tyre = [(0.2, -0.16), (0.36, -0.18), (0.44, -0.12), (0.44, 0.12), (0.36, 0.18), (0.2, 0.16)]
            lathe(piece, mats['rubber'], tyre, (x, sign * 1.42, 0.44), seg=28, closed=True)
            lathe(piece, steel, [(0, -0.1), (0.1, -0.12), (0.2, -0.05)], (x, sign * 1.42, 0.44), seg=20, rot=(0, 0, 0 if sign < 0 else 180))

    # Two storeys of scissors.
    low, high = 0.98, height - 0.32
    middle = (low + high) / 2

    for sign in (-1, 1):
        y = sign * 1.12

        for z0, z1 in ((low, middle), (middle, high)):
            for a, b, shift in (((-2.7, z0), (2.7, z1), 0.0), ((2.7, z0), (-2.7, z1), 0.2)):
                dx, dz = b[0] - a[0], b[1] - a[1]
                angle = -math.degrees(math.atan2(dz, dx))
                box(piece, body, (math.hypot(dx, dz) + 0.2, 0.13, 0.3), (0, y - sign * shift, (z0 + z1) / 2), 0.03, 2, rot=(0, angle, 0))

            cyl(piece, steel, 0.1, 0.46, (0, y - sign * 0.1, (z0 + z1) / 2), 'y', 18)

        for x in (-2.7, 2.7):
            for z in (low, middle, high):
                cyl(piece, steel, 0.09, 0.42, (x, y - sign * 0.1, z), 'y', 16)

    for z in (low, middle, high):
        for x in (-2.7, 2.7):
            cyl(piece, steel, 0.055, 2.2, (x, 0, z), 'y', 12)

    for sign in (-1, 1):
        tube(piece, steel, [(-1.6, sign * 0.5, 1.0), (1.0, sign * 0.5, middle + 0.5)], 0.09, 12)
        tube(piece, mats['chrome'], [(1.0, sign * 0.5, middle + 0.5), (1.9, sign * 0.5, middle + 1.04)], 0.055, 12)

    # The platform with its rollers, the bridge to the aircraft, rails and lamps.
    box(piece, body, (long, wide, 0.26), (0, 0, height - 0.16), 0.03, 2)
    box(piece, black, (long + 0.02, wide + 0.02, 0.08), (0, 0, height - 0.3), 0.01, 1)

    for index in range(26):
        cyl(piece, steel, 0.045, wide - 0.7, (-long / 2 + 0.18 + index * 0.29, 0, height - 0.035), 'y', 10)

    box(piece, body, (1.3, wide - 0.5, 0.1), (-long / 2 - 0.62, 0, height - 0.08), 0.02, 1, rot=(0, 2, 0))

    for sign in (-1, 1):
        y = sign * (wide / 2 + 0.05)

        for z in (height + 0.5, height + 1.05):
            tube(piece, yellow, [(-long / 2 + 0.2, y, z), (long / 2 - 0.1, y, z)], 0.025, 8)

        for index in range(6):
            x = -long / 2 + 0.2 + index * (long - 0.3) / 5
            tube(piece, yellow, [(x, y, height - 0.1), (x, y, height + 1.05)], 0.025, 8)

    for sign in (-1, 1):
        cyl(piece, mats['lamp'], 0.07, 0.04, (long / 2 + 1.12, sign * 1.1, 0.95), 'x', 16)

    box(piece, black, (0.5, 0.5, 0.9), (-2.4, -wide / 2 - 0.36, height + 0.35), 0.03, 2)

    return piece.finish(30, collection)


def build_dolly(collection=None):
    """The low trailer that brings an air pallet across the apron."""
    mats = palette()
    piece = Piece('dolly')
    box(piece, mats['frame'], (3.4, 2.5, 0.12), (0, 0, 0.46), 0.015, 1)

    for index in range(11):
        cyl(piece, mats['steel'], 0.04, 2.3, (-1.5 + index * 0.3, 0, 0.54), 'y', 10)

    for x in (-1.2, 1.2):
        for sign in (-1, 1):
            cyl(piece, mats['rubber'], 0.2, 0.14, (x, sign * 1.0, 0.2), 'y', 20, bevel=0.03)

    tube(piece, mats['frame'], [(1.7, 0, 0.42), (2.6, 0, 0.36)], 0.035, 8)

    return piece.finish(30, collection)


CRANE_HEIGHT = 17.5
CRANE_SPAN = 25.0


def build_gantry(collection=None):
    """The rail-mounted gantry of the terminal: its girders run along Y, over the lanes and the tracks. Two pieces: portal, trolley."""
    mats = palette()
    blue = material('crane', '#1f63b5', 0.4, coat=0.3)
    yellow, black, steel = mats['yellow'], mats['black'], mats['steel']
    piece = Piece('gantry')
    half, top = CRANE_SPAN / 2, CRANE_HEIGHT

    for sx in (-1, 1):
        x = sx * 2.9
        # The girder with its cantilevers, its stiffeners and the rail on top.
        box(piece, blue, (1.05, CRANE_SPAN + 13, 1.75), (x, 0, top), 0.03, 1)
        box(piece, steel, (0.09, CRANE_SPAN + 12.4, 0.12), (x, 0, top + 0.94), 0)

        for index in range(19):
            box(piece, blue, (1.12, 0.05, 1.8), (x, -(CRANE_SPAN + 12) / 2 + index * (CRANE_SPAN + 12) / 18, top), 0)

        for z in (top + 1.5, top + 2.0):
            tube(piece, yellow, [(x + sx * 0.9, -(CRANE_SPAN + 12) / 2, z), (x + sx * 0.9, (CRANE_SPAN + 12) / 2, z)], 0.025, 6)

        box(piece, blue, (0.75, CRANE_SPAN + 12, 0.05), (x + sx * 0.72, 0, top + 0.9), 0)

        for index in range(20):
            y = -(CRANE_SPAN + 12) / 2 + index * (CRANE_SPAN + 12) / 19
            tube(piece, yellow, [(x + sx * 0.9, y, top + 0.9), (x + sx * 0.9, y, top + 2.0)], 0.022, 6)

    for sy in (-1, 1):
        y = sy * half

        for sx in (-1, 1):
            # A leg that spreads from the girder to the sill beam.
            path = [((sx * 2.9, y, top - 0.8), 1.0), ((sx * 8.4, y, 2.1), 0.75)]
            (a, wa), (b, wb) = path
            rings = []

            for (px, py, pz), w in ((a, wa), (b, wb)):
                rings.append([(px - w / 2, py - 0.45, pz), (px + w / 2, py - 0.45, pz), (px + w / 2, py + 0.45, pz), (px - w / 2, py + 0.45, pz)])

            loft(piece, blue, rings, True, True, smooth=False)

            # Travel gear on the ground.
            for dx in (-0.8, 0.8):
                box(piece, blue, (1.2, 0.6, 0.6), (sx * 8.9 + dx, y, 0.78), 0.05, 2)

                for w in (-0.32, 0.32):
                    cyl(piece, steel, 0.31, 0.16, (sx * 8.9 + dx + w, y, 0.33), 'y', 24)

        box(piece, blue, (20.2, 0.85, 1.05), (0, y, 1.65), 0.04, 2)
        box(piece, blue, (6.8, 0.6, 0.8), (0, y, top - 2.6), 0.03, 1)
        box(piece, yellow, (0.5, 0.9, 0.5), (10.2, y, 1.0), 0.05, 2)
        box(piece, yellow, (0.5, 0.9, 0.5), (-10.2, y, 1.0), 0.05, 2)

    # The stairs up one leg: two strings with the treads between them.
    low, high = Vector((9.5, 0, 2.2)), Vector((4.1, 0, 16.4))
    slope = -math.degrees(math.atan2(high.z - low.z, high.x - low.x))

    for shift in (0.5, 1.3):
        middle = (low + high) / 2
        box(piece, yellow, ((high - low).length, 0.05, 0.22), (middle.x, -half - shift, middle.z), 0, rot=(0, slope, 0))
        tube(piece, yellow, [(low.x, -half - shift, low.z + 1.1), (high.x, -half - shift, high.z + 1.1)], 0.028, 6)

        for index in range(9):
            at = low.lerp(high, index / 8)
            tube(piece, yellow, [(at.x, -half - shift, at.z), (at.x, -half - shift, at.z + 1.1)], 0.02, 6)

    for index in range(54):
        at = low.lerp(high, index / 53)
        box(piece, yellow, (0.24, 0.8, 0.03), (at.x, -half - 0.9, at.z), 0)

    # Lamps under the girders.
    for sx in (-1, 1):
        for index in range(6):
            y = -half + 2 + index * (CRANE_SPAN - 4) / 5
            box(piece, black, (0.42, 0.6, 0.16), (sx * 3.7, y, top - 1.05), 0.02, 1)
            box(piece, material('flood', '#fff1d6', 0.3, glow=30.0), (0.34, 0.5, 0.03), (sx * 3.7, y, top - 1.145), 0)

    portal = piece.finish(30, collection)

    trolley = Piece('trolley')
    box(trolley, yellow, (7.2, 4.4, 0.4), (0, 0, top + 1.35), 0.03, 1)
    box(trolley, material('cabin', '#e8eaec', 0.4), (4.6, 3.0, 2.0), (0, 0.2, top + 2.6), 0.05, 2)

    for x in (-1.2, 1.2):
        cyl(trolley, black, 0.52, 1.6, (x, -1.2, top + 1.9), 'x', 28)

    # The cab of the crane driver hangs beside the load.
    box(trolley, material('cabin', '#e8eaec', 0.4), (1.9, 1.9, 2.0), (4.6, 2.0, top - 2.6), 0.08, 2)
    box(trolley, mats['glass'], (1.94, 1.7, 1.1), (4.6, 1.95, top - 2.5), 0.04, 2)
    box(trolley, mats['glass'], (1.7, 1.94, 1.1), (4.6, 2.0, top - 2.5), 0.04, 2)

    for y in (1.3, 2.7):
        tube(trolley, blue, [(4.6, y, top - 1.6), (4.6, y, top + 1.2)], 0.08, 8)

    return portal, trolley.finish(30, collection)


def build_mast(height=22, collection=None):
    mats = palette()
    piece = Piece('mast')
    cyl(piece, mats['steel'], 0.28, height, (0, 0, height / 2), 'z', 16, tip=0.12)
    cyl(piece, mats['steel'], 0.9, 0.1, (0, 0, height), 'z', 20)

    for index in range(8):
        a = TAU * index / 8
        x, y = 1.05 * math.cos(a), 1.05 * math.sin(a)
        box(piece, mats['black'], (0.5, 0.42, 0.18), (x, y, height + 0.05), 0.02, 1, rot=(0, 28, math.degrees(a)))
        box(piece, material('mast-lamp', '#fff0d0', 0.3, glow=60.0), (0.42, 0.34, 0.02), (x * 1.04, y * 1.04, height - 0.06), 0, rot=(0, 28, math.degrees(a)))

    return piece.finish(30, collection)


COLOURS = ['#8f3b2c', '#a6482f', '#2c4f8f', '#5d6a75', '#b7b9b6', '#2f6e6a', '#7d2f35', '#c07a2b']


def build_stacks(rows, seed=4, collection=None):
    """Boxes of other owners: `rows` is a list of (x, y, how many tiers, turned)."""
    rng = random.Random(seed)
    target = collection or bpy.context.scene.collection
    parts = build_container(prefix='other')
    meshes = []

    for name in ('frame', 'near', 'far', 'roof', 'front', 'door-near', 'door-far'):
        meshes.append((parts[name].data, parts[name].location.copy()))

    for part in parts.values():
        bpy.data.objects.remove(part)

    made = []

    for x, y, tiers, turned in rows:
        for tier in range(tiers):
            paint = COLOURS[rng.randrange(len(COLOURS))]
            mat = material(f'paint-{paint}', paint, 0.55)
            holder = bpy.data.objects.new('stack', None)
            holder.location = (x + rng.uniform(-0.04, 0.04), y, tier * 2.9)
            holder.rotation_euler.z = math.pi if turned else 0
            target.objects.link(holder)

            for mesh, spot in meshes:
                one = bpy.data.objects.new('stack-part', mesh)
                one.location = spot
                one.parent = holder
                target.objects.link(one)

                for slot in one.material_slots:
                    if slot.material and slot.material.name in ('blue', 'art-side', 'art-door'):
                        slot.link = 'OBJECT'
                        slot.material = mat

                made.append(one)

    return made
