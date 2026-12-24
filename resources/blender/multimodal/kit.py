"""
Shared helpers of the 3D models of the multimodal promo page.

Every model is built from code (Blender's `bpy`), in metres and at real size: X runs along the vehicle (its front looks
to +X), Y across it (the camera of the page looks from -Y) and Z up. A `Piece` is one rigid object; the builders below
add parts to it, each with its own material.
"""

import math

import bmesh
import bpy
from mathutils import Matrix, Vector

TAU = math.tau


def reset():
    """Empty the file."""
    bpy.ops.wm.read_factory_settings(use_empty=True)


def srgb(value):
    """Convert `#rrggbb` to the linear colour Blender works with."""
    value = value.lstrip('#')
    channels = [int(value[index:index + 2], 16) / 255 for index in (0, 2, 4)]
    return [c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4 for c in channels]


def material(name, colour, rough=0.5, metal=0.0, glow=0.0, coat=0.0):
    """Get or create a plain material; the page finds the material by its name."""
    if name in bpy.data.materials:
        return bpy.data.materials[name]

    made = bpy.data.materials.new(name)
    made.use_nodes = True
    shader = made.node_tree.nodes['Principled BSDF']
    shader.inputs['Base Color'].default_value = (*srgb(colour), 1)
    shader.inputs['Roughness'].default_value = rough
    shader.inputs['Metallic'].default_value = metal
    shader.inputs['Coat Weight'].default_value = coat
    shader.inputs['Coat Roughness'].default_value = 0.08

    if glow:
        shader.inputs['Emission Color'].default_value = (*srgb(colour), 1)
        shader.inputs['Emission Strength'].default_value = glow

    return made


def palette():
    """The materials the vehicles share."""
    return {
        'white': material('white', '#eef0f1', 0.32, coat=0.6),
        'blue': material('blue', '#1b45a8', 0.46),
        'yellow': material('yellow', '#f2b110', 0.42),
        'black': material('black', '#15171a', 0.5),
        'rubber': material('rubber', '#1a1b1d', 0.86),
        'steel': material('steel', '#8d9196', 0.38, 0.85),
        'chrome': material('chrome', '#d9dcdf', 0.16, 1.0),
        'iron': material('iron', '#4a4542', 0.62, 0.35),
        'frame': material('frame', '#2b2e33', 0.55, 0.2),
        'glass': material('glass', '#0c1218', 0.06, 0.0, coat=1.0),
        'lamp': material('lamp', '#fff6df', 0.2, glow=1.2),
        'amber': material('amber', '#ff8a1c', 0.3, glow=0.5),
        'red': material('red', '#c8261b', 0.3, glow=0.4),
        'wood': material('wood', '#a87b4c', 0.75),
        'hole': material('hole', '#07080a', 0.9),
    }


def place(at=(0, 0, 0), rot=None, scale=None):
    """A matrix that turns (degrees, XYZ), scales and moves a part."""
    matrix = Matrix.Translation(Vector(at))

    if rot:
        for axis, angle in zip('ZYX', reversed(rot)):
            matrix = matrix @ Matrix.Rotation(math.radians(angle), 4, axis)

    if scale:
        matrix = matrix @ Matrix.Diagonal((*scale, 1))

    return matrix


class Piece:
    """One rigid object of a model, gathered part by part."""

    def __init__(self, name, origin=(0, 0, 0)):
        self.name = name
        self.origin = Vector(origin)
        self.bm = bmesh.new()
        self.uv = self.bm.loops.layers.uv.new('UVMap')
        self.materials = []

    def add(self, bm, mat, matrix=None, smooth=True):
        if mat not in self.materials:
            self.materials.append(mat)

        slot = self.materials.index(mat)

        for face in bm.faces:
            face.material_index = slot
            face.smooth = smooth

        if matrix is not None:
            bm.transform(matrix)

            if matrix.determinant() < 0:
                bmesh.ops.reverse_faces(bm, faces=bm.faces[:])

        mesh = bpy.data.meshes.new('part')
        bm.to_mesh(mesh)
        bm.free()
        self.bm.from_mesh(mesh)
        bpy.data.meshes.remove(mesh)

        return self

    def finish(self, angle=32, collection=None):
        """Turn the gathered parts into an object whose origin is the pivot of the piece."""
        self.bm.transform(Matrix.Translation(-self.origin))
        mesh = bpy.data.meshes.new(self.name)
        self.bm.to_mesh(mesh)
        self.bm.free()

        for mat in self.materials:
            mesh.materials.append(mat)

        mesh.set_sharp_from_angle(angle=math.radians(angle))
        made = bpy.data.objects.new(self.name, mesh)
        made.location = self.origin
        (collection or bpy.context.scene.collection).objects.link(made)

        return made


def box(piece, mat, size, at=(0, 0, 0), bevel=0.0, seg=1, rot=None, smooth=True):
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1)
    bmesh.ops.scale(bm, vec=size, verts=bm.verts)

    if bevel:
        bmesh.ops.bevel(bm, geom=bm.edges[:], offset=min(bevel, min(size) * 0.49), segments=seg, profile=0.5, affect='EDGES')

    piece.add(bm, mat, place(at, rot), smooth)


AXES = {'x': Matrix.Rotation(math.pi / 2, 4, 'Y'), 'y': Matrix.Rotation(-math.pi / 2, 4, 'X'), 'z': Matrix.Identity(4)}


def cyl(piece, mat, radius, depth, at=(0, 0, 0), axis='y', seg=24, tip=None, bevel=0.0, rot=None):
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=seg, radius1=radius, radius2=radius if tip is None else tip, depth=depth)

    if bevel:
        rims = [edge for edge in bm.edges if len(edge.link_faces) == 2 and any(len(f.verts) > 4 for f in edge.link_faces)]
        bmesh.ops.bevel(bm, geom=rims, offset=bevel, segments=2, profile=0.5, affect='EDGES')

    piece.add(bm, mat, place(at, rot) @ AXES[axis])


def lathe(piece, mat, profile, at=(0, 0, 0), axis='y', seg=40, closed=False, rot=None, arc=TAU):
    """Revolve a profile of (radius, offset along the axis) points."""
    bm = bmesh.new()
    turns = seg if arc >= TAU else seg + 1
    rings = []

    for step in range(turns):
        angle = arc * step / seg
        rings.append([bm.verts.new((r * math.cos(angle), r * math.sin(angle), z)) for r, z in profile])

    count = len(profile)

    for step in range(seg):
        a, b = rings[step], rings[(step + 1) % turns]

        for index in range(count if closed else count - 1):
            nxt = (index + 1) % count
            corners = [a[index], b[index], b[nxt], a[nxt]]
            bm.faces.new(corners)

    bmesh.ops.remove_doubles(bm, verts=bm.verts[:], dist=1e-5)
    bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])
    piece.add(bm, mat, place(at, rot) @ AXES[axis])


def prism(piece, mat, outline, width, at=(0, 0, 0), plane='xz', bevel=0.0, seg=1, rot=None, smooth=True):
    """Extrude a polygon drawn in the XZ (side view), XY (top view) or YZ (front view) plane by `width`, centred."""
    bm = bmesh.new()
    lift = {
        'xz': lambda p, w: (p[0], w, p[1]),
        'xy': lambda p, w: (p[0], p[1], w),
        'yz': lambda p, w: (w, p[0], p[1]),
    }[plane]
    near = [bm.verts.new(lift(p, -width / 2)) for p in outline]
    far = [bm.verts.new(lift(p, width / 2)) for p in outline]
    count = len(outline)
    bm.faces.new(near)
    bm.faces.new(list(reversed(far)))

    for index in range(count):
        nxt = (index + 1) % count
        bm.faces.new([near[nxt], near[index], far[index], far[nxt]])

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])

    if bevel:
        bmesh.ops.bevel(bm, geom=bm.edges[:], offset=bevel, segments=seg, profile=0.5, affect='EDGES')

    piece.add(bm, mat, place(at, rot), smooth)


def tube(piece, mat, path, radius, seg=8, closed=False):
    """Sweep a circle along a polyline."""
    points = [Vector(point) for point in path]
    bm = bmesh.new()
    rings = []
    count = len(points)
    side = None

    for index, point in enumerate(points):
        before = points[(index - 1) % count] if closed or index else point
        after = points[(index + 1) % count] if closed or index < count - 1 else point
        along = (after - before).normalized()

        if side is None:
            side = along.orthogonal().normalized()
        else:
            side = (side - along * side.dot(along)).normalized()

        up = along.cross(side)
        rings.append([
            bm.verts.new(point + side * (radius * math.cos(TAU * k / seg)) + up * (radius * math.sin(TAU * k / seg)))
            for k in range(seg)
        ])

    for index in range(count if closed else count - 1):
        a, b = rings[index], rings[(index + 1) % count]

        for k in range(seg):
            bm.faces.new([a[k], a[(k + 1) % seg], b[(k + 1) % seg], b[k]])

    if not closed:
        bm.faces.new(list(reversed(rings[0])))
        bm.faces.new(rings[-1])

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])
    piece.add(bm, mat)


def loft(piece, mat, rings, cap_start=True, cap_end=True, closed=True, smooth=True, flip=None):
    """Skin a list of rings with the same number of points."""
    bm = bmesh.new()
    made = [[bm.verts.new(point) for point in ring] for ring in rings]
    count = len(rings[0])

    for a, b in zip(made, made[1:]):
        for index in range(count if closed else count - 1):
            nxt = (index + 1) % count
            bm.faces.new([a[index], a[nxt], b[nxt], b[index]])

    if cap_start:
        bm.faces.new(list(reversed(made[0])))

    if cap_end:
        bm.faces.new(made[-1])

    if flip is None:
        bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])
    elif flip:
        bmesh.ops.reverse_faces(bm, faces=bm.faces[:])

    piece.add(bm, mat, None, smooth)


def smoothstep(a, b, x):
    t = max(0.0, min(1.0, (x - a) / (b - a)))
    return t * t * (3 - 2 * t)


def lerp(a, b, t):
    return a + (b - a) * t


def table(points, x):
    """Read a smooth curve given as (x, value) knots (monotone cubic, so it never overshoots)."""
    if x <= points[0][0]:
        return points[0][1]

    if x >= points[-1][0]:
        return points[-1][1]

    xs = [p[0] for p in points]
    ys = [p[1] for p in points]
    slopes = [(ys[i + 1] - ys[i]) / (xs[i + 1] - xs[i]) for i in range(len(xs) - 1)]
    tangents = [slopes[0]]

    for i in range(1, len(slopes)):
        a, b = slopes[i - 1], slopes[i]
        tangents.append(0 if a * b <= 0 else 2 * a * b / (a + b))

    tangents.append(slopes[-1])
    i = next(k for k in range(len(xs) - 1) if x <= xs[k + 1])
    h = xs[i + 1] - xs[i]
    t = (x - xs[i]) / h

    return (
        (2 * t**3 - 3 * t**2 + 1) * ys[i]
        + (t**3 - 2 * t**2 + t) * h * tangents[i]
        + (-2 * t**3 + 3 * t**2) * ys[i + 1]
        + (t**3 - t**2) * h * tangents[i + 1]
    )
