"""
The rendered pictures of the page: the two transhipments that open the sections of the wagon and of the plane.

    python pictures.py <art folder> <out folder> [rail|air ...] [--draft]

`rail`: a gantry sets the box on a flat wagon at dusk. `air`: the load of the box, now on air pallets, goes into the nose
of a freighter at night. Rendered with Cycles; the haze and the glow of the lamps are added from a depth pass.
"""

import math
import random
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

import bpy
import cv2
import numpy as np
from bpy_extras.object_utils import world_to_camera_view
from mathutils import Vector

import container
import kit
import plane
import terminal
import truck
import wagon

SIZE = (1920, 1092)


def paint(art):
    """Put the textures of the box on its walls and doors."""
    for name, file in (('art-side', 'container-side.webp'), ('art-door', 'container-door.webp')):
        nodes = bpy.data.materials[name].node_tree
        image = nodes.nodes.new('ShaderNodeTexImage')
        image.image = bpy.data.images.load(str(Path(art) / file))
        nodes.links.new(image.outputs['Color'], nodes.nodes['Principled BSDF'].inputs['Base Color'])


def sky(stops, glow, towards, strength=1.0):
    """A gradient sky that is warmer on the side of the sun."""
    world = bpy.data.worlds.new('sky')
    bpy.context.scene.world = world
    world.use_nodes = True
    tree = world.node_tree
    nodes, links = tree.nodes, tree.links
    where = nodes.new('ShaderNodeTexCoord')
    parts = nodes.new('ShaderNodeSeparateXYZ')
    links.new(where.outputs['Generated'], parts.inputs[0])
    ramp = nodes.new('ShaderNodeValToRGB')
    links.new(parts.outputs['Z'], ramp.inputs[0])

    while len(ramp.color_ramp.elements) < len(stops):
        ramp.color_ramp.elements.new(0.5)

    for element, (at, colour) in zip(ramp.color_ramp.elements, stops):
        element.position = at
        element.color = (*kit.srgb(colour), 1)

    # The glow over the horizon where the sun went down.
    dot = nodes.new('ShaderNodeVectorMath')
    dot.operation = 'DOT_PRODUCT'
    dot.inputs[1].default_value = Vector(towards).normalized()
    links.new(where.outputs['Generated'], dot.inputs[0])
    curve = nodes.new('ShaderNodeMapRange')
    curve.inputs['From Min'].default_value = 0.1
    curve.inputs['From Max'].default_value = 1.0
    links.new(dot.outputs['Value'], curve.inputs[0])
    power = nodes.new('ShaderNodeMath')
    power.operation = 'POWER'
    power.inputs[1].default_value = 7.0
    links.new(curve.outputs[0], power.inputs[0])
    mix = nodes.new('ShaderNodeMix')
    mix.data_type = 'RGBA'
    mix.blend_type = 'ADD'
    links.new(power.outputs[0], mix.inputs['Factor'])
    links.new(ramp.outputs[0], mix.inputs['A'])
    mix.inputs['B'].default_value = (*kit.srgb(glow), 1)
    links.new(mix.outputs['Result'], nodes['Background'].inputs[0])
    nodes['Background'].inputs[1].default_value = strength


def ground(z, colour, wet=0.5, size=600):
    """Concrete with puddles: smooth and dark where water stands."""
    bpy.ops.mesh.primitive_plane_add(size=size, location=(0, 0, z))
    mat = bpy.data.materials.new('ground')
    mat.use_nodes = True
    tree = mat.node_tree
    nodes, links = tree.nodes, tree.links
    shader = nodes['Principled BSDF']
    where = nodes.new('ShaderNodeTexCoord')

    def noise(scale, detail):
        made = nodes.new('ShaderNodeTexNoise')
        made.inputs['Scale'].default_value = scale
        made.inputs['Detail'].default_value = detail
        links.new(where.outputs['Object'], made.inputs['Vector'])
        return made.outputs[0]

    pools = nodes.new('ShaderNodeMapRange')
    pools.inputs['From Min'].default_value = 0.62 - wet * 0.22
    pools.inputs['From Max'].default_value = 0.7 - wet * 0.2
    links.new(noise(0.16, 5), pools.inputs[0])
    rough = nodes.new('ShaderNodeMapRange')
    rough.inputs['To Min'].default_value = 0.55
    rough.inputs['To Max'].default_value = 0.05
    links.new(pools.outputs[0], rough.inputs[0])
    links.new(rough.outputs[0], shader.inputs['Roughness'])
    shade = nodes.new('ShaderNodeMix')
    shade.data_type = 'RGBA'
    base = kit.srgb(colour)
    shade.inputs['A'].default_value = (*[c * 0.7 for c in base], 1)
    shade.inputs['B'].default_value = (*[c * 1.35 for c in base], 1)
    links.new(noise(1.7, 8), shade.inputs['Factor'])
    links.new(shade.outputs['Result'], shader.inputs['Base Color'])
    bump = nodes.new('ShaderNodeBump')
    bump.inputs['Strength'].default_value = 0.12
    links.new(noise(9, 6), bump.inputs['Height'])
    links.new(bump.outputs[0], shader.inputs['Normal'])
    bpy.context.object.data.materials.append(mat)


def line(at, size, colour='#e8c547', z=0.004):
    bpy.ops.mesh.primitive_plane_add(size=1, location=(at[0], at[1], at[2] + z))
    bpy.context.object.scale = (*size, 1)
    bpy.context.object.data.materials.append(kit.material(f'line-{colour}', colour, 0.6))


def lamp(kind, at, to, power, colour, size=2.0, spread=60):
    light = bpy.data.lights.new('lamp', kind)
    light.energy = power
    light.color = kit.srgb(colour)

    if kind == 'AREA':
        light.size = size
    elif kind == 'SPOT':
        light.spot_size = math.radians(spread)
        light.spot_blend = 0.6
        light.shadow_soft_size = size
    elif kind == 'SUN':
        light.angle = size

    one = bpy.data.objects.new('lamp', light)
    one.location = at
    one.rotation_euler = (Vector(to) - Vector(at)).to_track_quat('-Z', 'Y').to_euler()
    # The sun and the broad fills light the scene, but they must not show as white blots in the puddles.
    one.visible_glossy = kind == 'SPOT'
    bpy.context.scene.collection.objects.link(one)


def camera(at, to, lens, focus=None, stop=4.0):
    made = bpy.data.cameras.new('camera')
    made.lens = lens
    one = bpy.data.objects.new('camera', made)
    one.location = at
    one.rotation_euler = (Vector(to) - Vector(at)).to_track_quat('-Z', 'Y').to_euler()

    if focus:
        made.dof.use_dof = True
        made.dof.focus_distance = (Vector(focus) - Vector(at)).length
        made.dof.aperture_fstop = stop

    bpy.context.scene.collection.objects.link(one)
    bpy.context.scene.camera = one
    return one


def render(path, draft, haze, reach, glow=0.55):
    scene = bpy.context.scene
    scale = 0.36 if draft else 1
    scene.render.engine = 'CYCLES'
    scene.cycles.device = 'CPU'
    scene.cycles.samples = 28 if draft else 104
    scene.cycles.use_denoising = True
    scene.cycles.max_bounces = 6
    scene.cycles.glossy_bounces = 3
    scene.cycles.transmission_bounces = 2
    scene.cycles.sample_clamp_indirect = 6
    scene.cycles.caustics_reflective = False
    scene.cycles.caustics_refractive = False
    scene.render.resolution_x, scene.render.resolution_y = (round(v * scale) for v in SIZE)
    scene.view_settings.view_transform = 'AgX'
    scene.view_settings.look = 'AgX - Medium High Contrast'
    scene.render.filepath = str(path)
    bpy.ops.render.render(write_still=True)

    # Depth, drawn as light: every surface shines with its distance.
    far = bpy.data.materials.new('depth')
    far.use_nodes = True
    tree = far.node_tree
    tree.nodes.clear()
    view = tree.nodes.new('ShaderNodeCameraData')
    fit = tree.nodes.new('ShaderNodeMapRange')
    fit.inputs['From Min'].default_value = reach[0]
    fit.inputs['From Max'].default_value = reach[1]
    light = tree.nodes.new('ShaderNodeEmission')
    end = tree.nodes.new('ShaderNodeOutputMaterial')
    tree.links.new(view.outputs['View Distance'], fit.inputs[0])
    tree.links.new(fit.outputs[0], light.inputs['Color'])
    tree.links.new(light.outputs[0], end.inputs[0])
    bpy.context.view_layer.material_override = far

    for one in list(scene.objects):
        if one.type == 'LIGHT':
            bpy.data.objects.remove(one)

    scene.world.node_tree.nodes['Background'].inputs[1].default_value = 0
    scene.cycles.samples = 12
    scene.cycles.use_denoising = False
    scene.view_settings.view_transform = 'Raw'
    scene.view_settings.look = 'None'
    depth_path = Path(path).with_suffix('.depth.png')
    scene.render.filepath = str(depth_path)
    bpy.ops.render.render(write_still=True)

    picture = cv2.imread(str(path)).astype(np.float32) / 255
    depth = cv2.imread(str(depth_path))[..., :1].astype(np.float32) / 255
    # The sky has no depth: it stays as it is.
    mist = np.array(kit_bgr(haze), np.float32)
    amount = depth**1.3 * 0.62
    picture = picture * (1 - amount) + mist * amount
    small = cv2.resize(picture, None, fx=0.25, fy=0.25, interpolation=cv2.INTER_AREA)
    bright = np.clip(small - 0.8, 0, 1) * 4
    bloom = sum(cv2.GaussianBlur(bright, (0, 0), s) * w for s, w in ((3, 0.5), (11, 0.35), (34, 0.3)))
    bloom = cv2.resize(bloom, (picture.shape[1], picture.shape[0]), interpolation=cv2.INTER_CUBIC)
    picture = 1 - (1 - np.clip(picture, 0, 1)) * (1 - np.clip(bloom * glow, 0, 1))
    rng = np.random.default_rng(2)
    picture += rng.normal(0, 0.008, picture.shape[:2])[..., None]
    done = np.clip(picture * 255, 0, 255).astype(np.uint8)
    cv2.imwrite(str(Path(path).with_suffix('.webp')), done, [cv2.IMWRITE_WEBP_QUALITY, 88])


def kit_bgr(value):
    value = value.lstrip('#')
    return [int(value[i:i + 2], 16) / 255 for i in (4, 2, 0)]


def show(name, at):
    bpy.context.view_layer.update()
    spot = world_to_camera_view(bpy.context.scene, bpy.context.scene.camera, Vector(at))
    print(f'{name}: x {spot.x:.3f}, y {1 - spot.y:.3f}', flush=True)


def shift(parts, by):
    for one in parts:
        one.location += Vector(by)


def rail(art, path, draft):
    floor = -0.17
    parts = wagon.build_wagon()
    rolling = [parts['frame'], *parts['bogies'], *parts['wheelsets']]
    # The train goes on both ways; the neighbours carry boxes of other owners.
    for step in (-2, -1, 1, 2):
        for one in rolling:
            copy = bpy.data.objects.new(one.name, one.data)
            copy.location = one.location + Vector((step * wagon.COUPLERS, 0, 0))
            bpy.context.scene.collection.objects.link(copy)

    track = wagon.build_track()

    for index in range(-70, 71):
        copy = bpy.data.objects.new('track', track.data)
        copy.location = (index * 1.0866, 0, 0)
        bpy.context.scene.collection.objects.link(copy)

    bpy.data.objects.remove(track)
    height = wagon.DECK + 1.35
    box = container.build_container()
    shift(box.values(), (0, 0, height))
    spreader, cables = container.build_spreader()
    shift((spreader, cables), (0, 0, height + container.HEIGHT))
    cables.scale.z = 0.34
    portal, trolley = terminal.build_gantry()
    # The train stands under the cantilever, so the legs of the crane are behind it.
    shift((portal, trolley), (0, 16.2, floor))
    trolley.location.y = 0
    rig = truck.build_truck()
    shift([rig['cab'], rig['frame'], *rig['wheels']], (-13.4, -6.9, floor))

    for step in (-2, -1, 1, 2):
        terminal.build_stacks([(step * wagon.COUPLERS, 0, 1, step > 0)], seed=11 + step)

    for one in bpy.context.scene.objects:
        if one.name.startswith('stack') and one.type == 'EMPTY':
            one.location.z = wagon.DECK

    rows = []
    rng = random.Random(9)

    for ix in range(-6, 7):
        for iy, y in enumerate((12.5, 15.1, 17.7, 20.3)):
            rows.append((ix * 12.7 + 2, y, rng.choice((2, 3, 3, 4) if iy > 1 else (1, 1, 2, 2)), rng.random() > 0.5))

    terminal.build_stacks(rows, seed=21)

    for x in (-46, 6, 58):
        shift([terminal.build_mast(24)], (x, 33, floor))

    paint(art)
    ground(floor, '#51555c', 0.62)

    for y in (-4.4, -8.8, -13.2):
        line((0, y, floor), (260, 0.14))

    sky([(0.0, '#f4c89b'), (0.05, '#e6b79c'), (0.13, '#b3a9b6'), (0.3, '#7f95bd'), (0.58, '#47669e'), (1.0, '#253f78')], '#a8521c', (-0.75, 0.95, 0.03), 0.9)
    lamp('SUN', (-60, 70, 14), (0, 0, 0), 2.1, '#ffb37a', 0.06)
    lamp('AREA', (30, -34, 26), (0, 0, 3), 9000, '#bcd0ff', 26)

    for x in (-46, 6, 58):
        lamp('SPOT', (x, 31.6, 23.6), (x * 0.4, 0, 0), 42000, '#ffe3b8', 0.6, 100)

    for x in (-3.7, 3.7):
        for y in (-2, 3, 9):
            lamp('SPOT', (x, y, 16), (x * 0.6, y - 1, 0), 3600, '#fff0d8', 0.3, 80)

    camera((9.6, -22.0, 1.15), (-1.3, 0, 4.7), 27, (2, -1.2, 4), 11)
    show('box', (0, 0, height + 1.4))
    render(path, draft, '#d9a08a', (24, 170))


def air(art, path, draft):
    freighter = plane.build_plane()
    freighter['nose'].rotation_euler.y = -math.radians(97)
    sill = plane.NOSE - 4.72
    loader = terminal.build_loader(plane.FLOOR)
    loader.location = (sill + 1.35 + 3.8, 0, 0)
    load = terminal.build_uld(1)
    load.location = (sill + 3.1, 0, plane.FLOOR + 0.03)
    second = terminal.build_uld(5)
    second.location = (sill + 6.9, 0, plane.FLOOR + 0.03)
    inside = terminal.build_uld(3)
    inside.location = (sill - 9.5, 0, plane.FLOOR + 0.06)

    for index, (x, y, turn) in enumerate(((42.6, -12.0, 14), (38.4, -13.2, 16))):
        cart = terminal.build_dolly()
        cart.location = (x, y, 0)
        cart.rotation_euler.z = math.radians(turn)
        pack = terminal.build_uld(20 + index)
        pack.location = (x, y, 0.58)
        pack.rotation_euler.z = math.radians(turn)

    # The box itself, open and empty but for the last pallets.
    holder = bpy.data.objects.new('box', None)
    holder.location = (27.5, -17.5, 0.02)
    holder.rotation_euler.z = math.radians(232)
    bpy.context.scene.collection.objects.link(holder)
    box = container.build_container()
    container.turn_doors(box, 205, 118)

    for one in box.values():
        one.parent = holder

    for x, y in ((-3.9, -0.58), (-3.9, 0.58), (-2.6, -0.58)):
        pallet = container.build_pallet()
        pallet.location = (x, y, 0.185)
        pallet.parent = holder

    for index in range(5):
        shift([terminal.build_mast(26)], (-70 + index * 44, 74, 0))

    paint(art)
    ground(0, '#4a4e55', 0.66, 900)

    for y in (-13.4, 14.6):
        line((20, y, 0), (240, 0.16), '#e8c547')

    line((44, 0, 0), (60, 0.2), '#e8c547')
    # A dark terminal with lit windows on the horizon.
    rng = random.Random(5)
    wall = kit.Piece('town')

    for index in range(46):
        x = -330 + index * 15 + rng.uniform(-3, 3)
        tall = rng.uniform(4, 15)
        kit.box(wall, kit.material('town', '#10131a', 0.9), (13, 8, tall), (x, 190, tall / 2))

        for _ in range(rng.randrange(2, 9)):
            kit.box(wall, kit.material('window', '#ffca7a', 0.4, glow=2.2), (rng.uniform(0.4, 1.2), 0.2, 0.4), (x + rng.uniform(-6, 6), 185.8, rng.uniform(1, tall)))

    wall.finish()
    sky([(0.0, '#8397c4'), (0.04, '#5f7cb8'), (0.14, '#35569c'), (0.4, '#1b3777'), (1.0, '#0e1f4c')], '#2c2624', (-0.6, 1.0, 0.0), 0.76)

    for index in range(5):
        lamp('SPOT', (-70 + index * 44, 73, 25.6), (0 + index * 14, 4, 0), 52000, '#ffe6c0', 0.8, 96)

    lamp('AREA', (64, -46, 22), (32, 0, 6), 15000, '#ffe9cc', 14)
    lamp('AREA', (sill - 3, 0, 8.1), (sill - 3, 0, 5), 700, '#ffc873', 2.4)
    lamp('AREA', (sill - 9, 0, 8.1), (sill - 9, 0, 5), 700, '#ffc873', 2.4)
    lamp('SPOT', (sill + 9, -5, 9), (sill + 1, 0, 6), 1300, '#ffdca8', 0.2, 60)
    camera((60.5, -17.5, 1.7), (30.4, -2.2, 6.6), 30, (36, -1.6, 5), 11)
    show('hold', (sill - 1, 0, 6.8))
    render(path, draft, '#33477a', (40, 330), 0.7)


def main(arguments):
    draft = '--draft' in arguments
    art, out, *names = [a for a in arguments if a != '--draft']
    Path(out).mkdir(parents=True, exist_ok=True)

    for name in names or ('rail', 'air'):
        kit.reset()
        {'rail': rail, 'air': air}[name](art, Path(out) / f'{name}.png', draft)
        print('done', name, flush=True)


if __name__ == '__main__':
    main(sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else sys.argv[1:])
