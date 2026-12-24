"""The load of the box: the word «ГРУЗ» in solid letters, each on a pallet of its own, drawn by the lettering of the page."""

import json

import bmesh
import bpy
from mathutils import Matrix
from shapely.geometry import Polygon
from shapely.ops import unary_union

from kit import Piece, box, material, palette

TALL = 2.16
DEEP = 1.36
LIFT = 0.148


def area(points):
    return sum(x0 * y1 - x1 * y0 for (x0, y0), (x1, y1) in zip(points, points[1:] + points[:1])) / 2


def solid(contours):
    """The contours that wind clockwise are filled, the others are holes (the non-zero rule)."""
    filled = unary_union([Polygon(c).buffer(0.5) for c in contours if area(c) > 0])
    holes = [Polygon(c).buffer(0) for c in contours if area(c) < 0]

    return filled.difference(unary_union(holes)).buffer(-0.5).simplify(0.4) if holes else filled.buffer(-0.5).simplify(0.4)


def build_cargo(path, collection=None):
    mats = palette()
    carton = material('cargo', '#d39a55', 0.78)
    scale = TALL / 1000
    letters = json.load(open(path, encoding='utf8'))
    total = max(letter['x'] + letter['width'] for letter in letters)
    made = []

    for index, letter in enumerate(letters):
        centre = (letter['x'] + letter['width'] / 2 - total / 2) * scale
        piece = Piece(f'letter-{index + 1}', (centre, 0, 0))
        shape = solid(letter['contours'])
        curve = bpy.data.curves.new('glyph', 'CURVE')
        curve.dimensions = '2D'
        curve.fill_mode = 'BOTH'
        curve.extrude = DEEP / 2 - 0.03
        curve.bevel_depth = 0.03
        curve.bevel_resolution = 2
        curve.offset = -0.03

        for polygon in getattr(shape, 'geoms', [shape]):
            for ring in (polygon.exterior, *polygon.interiors):
                points = list(ring.coords)[:-1]
                spline = curve.splines.new('POLY')
                spline.points.add(len(points) - 1)
                spline.use_cyclic_u = True

                for point, (x, y) in zip(spline.points, points):
                    point.co = ((letter['x'] + x - total / 2) * scale, (1000 - y) * scale, 0, 1)

        holder = bpy.data.objects.new('glyph', curve)
        bpy.context.scene.collection.objects.link(holder)
        mesh = bpy.data.meshes.new_from_object(holder.evaluated_get(bpy.context.evaluated_depsgraph_get()))
        bm = bmesh.new()
        bm.from_mesh(mesh)
        bmesh.ops.remove_doubles(bm, verts=bm.verts[:], dist=0.0005)
        piece.add(bm, carton, Matrix.Translation((0, 0, LIFT)) @ Matrix.Rotation(1.5707963, 4, 'X'))
        bpy.data.objects.remove(holder)

        # The pallet: three runners and the boards across them.
        wide = letter['width'] * scale

        for y in (-0.6, 0, 0.6):
            box(piece, mats['wood'], (wide, 0.1, 0.1), (centre, y, 0.05), 0.004, 1)

        boards = max(3, round(wide / 0.26))

        for board in range(boards):
            box(piece, mats['wood'], (0.13, DEEP + 0.06, 0.026), (centre - wide / 2 + 0.065 + board * (wide - 0.13) / (boards - 1), 0, 0.123), 0.003, 1)

        made.append(piece.finish(40, collection))

    return made
