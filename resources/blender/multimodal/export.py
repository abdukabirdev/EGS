"""
Builds the models of the page, bakes their ambient occlusion and writes them as .glb files.

    python export.py <out folder> [cargo|container|truck|wagon|plane ...]

Needs the `bpy` module (`pip install bpy`) or runs inside Blender: `blender -b -P export.py -- <out folder>`. Next to every
`<name>.glb` lie `<name>-ao.png` (the occlusion of the model, in the last UV layer) and `<name>-ground.png` (its soft
shadow on the floor). `cargo` reads the outlines of its letters from `<out folder>/cargo.json` (see outline.mjs).

The way to the page: art.py paints the box, export.py makes the models, maps.py and pack.mjs turn them into the files of
public/multimodal, pictures.py renders the two transhipments.
"""

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

import bpy

import cargo
import container
import kit
import plane
import truck
import wagon

ART = {'art-side', 'art-door'}


def meshes():
    return [o for o in bpy.context.scene.objects if o.type == 'MESH']


def sole(objects):
    """One object per mesh: the wheels share theirs."""
    seen, made = set(), []

    for one in objects:
        if one.data.name not in seen:
            seen.add(one.data.name)
            made.append(one)

    return made


def select(objects):
    bpy.ops.object.select_all(action='DESELECT')

    for one in objects:
        one.select_set(True)

    bpy.context.view_layer.objects.active = objects[0]


def unwrap(objects):
    for one in objects:
        layers = one.data.uv_layers

        if not ART & {slot.material.name for slot in one.material_slots if slot.material}:
            layers.remove(layers['UVMap'])

        layers.active = layers.new(name='AO')

    select(objects)
    bpy.ops.object.mode_set(mode='EDIT')
    bpy.ops.mesh.select_all(action='SELECT')
    bpy.ops.uv.smart_project(angle_limit=1.15, island_margin=0.0, area_weight=0.0, correct_aspect=True, scale_to_bounds=False)
    bpy.ops.uv.average_islands_scale()
    bpy.ops.uv.pack_islands(margin=0.0016, rotate=True, scale=True, shape_method='AABB')
    bpy.ops.object.mode_set(mode='OBJECT')


def cycles(samples):
    scene = bpy.context.scene
    scene.render.engine = 'CYCLES'
    scene.cycles.device = 'CPU'
    scene.cycles.samples = samples
    scene.render.bake.margin = 6

    if not scene.world:
        scene.world = bpy.data.worlds.new('world')

    return scene


def bake(objects, size, path, distance, samples=48):
    scene = cycles(samples)
    scene.world.light_settings.distance = distance
    image = bpy.data.images.new('ao', size, size, alpha=False)
    image.colorspace_settings.name = 'Non-Color'

    for mat in {slot.material for one in objects for slot in one.material_slots if slot.material}:
        nodes = mat.node_tree.nodes
        node = nodes.new('ShaderNodeTexImage')
        node.image = image
        nodes.active = node

    select(objects)
    bpy.ops.object.bake(type='AO')
    image.filepath_raw = str(path)
    image.file_format = 'PNG'
    image.save()


def ground(size, span, path, distance, samples=96, z=0.0):
    """The soft shadow under a model on a floor of `span` metres, seen from above."""
    scene = cycles(samples)
    scene.world.light_settings.distance = distance
    bpy.ops.mesh.primitive_plane_add(size=1, location=(0, 0, z))
    floor = bpy.context.object
    floor.scale = (*span, 1)
    mat = bpy.data.materials.new('floor')
    mat.use_nodes = True
    floor.data.materials.append(mat)
    image = bpy.data.images.new('ground', *size, alpha=False)
    image.colorspace_settings.name = 'Non-Color'
    node = mat.node_tree.nodes.new('ShaderNodeTexImage')
    node.image = image
    mat.node_tree.nodes.active = node
    select([floor])
    bpy.ops.object.bake(type='AO')
    image.filepath_raw = str(path)
    image.file_format = 'PNG'
    image.save()
    bpy.data.objects.remove(floor)


def write(objects, path):
    select(objects)
    bpy.ops.export_scene.gltf(
        filepath=str(path), export_format='GLB', use_selection=True, export_apply=False, export_yup=True,
        export_image_format='NONE', export_animations=False, export_skins=False, export_morph=False, export_extras=False,
    )


def make_container(out):
    parts = container.build_container()
    objects = list(parts.values())
    unwrap(objects)
    bake(objects, 2048, out / 'container-ao.png', 1.2)
    ground((1024, 384), (18, 6.75), out / 'container-ground.png', 2.4)
    # The spreader is baked apart: it comes and goes.
    for one in objects:
        one.hide_render = True

    spreader, cables = container.build_spreader()
    spreader.location.z = 5
    cables.hide_render = True
    unwrap([spreader])
    cables.data.uv_layers.remove(cables.data.uv_layers['UVMap'])
    bake([spreader], 1024, out / 'rig-ao.png', 0.8)
    spreader.location.z = 0
    write([*objects, spreader, cables], out / 'container.glb')


def make_truck(out):
    parts = truck.build_truck()
    objects = [parts['cab'], parts['frame'], *parts['wheels']]
    unwrap(sole(objects))
    bake(sole(objects), 2048, out / 'truck-ao.png', 1.0)
    # The box is on the truck when its shadow is seen.
    for part in container.build_container().values():
        part.location.z += truck.DECK

    ground((1024, 384), (24, 9), out / 'truck-ground.png', 2.6)
    write(objects, out / 'truck.glb')


def make_wagon(out):
    parts = wagon.build_wagon()
    track = wagon.build_track()
    track.location.y = 30
    objects = [parts['frame'], *parts['bogies'], *parts['wheelsets'], track]
    unwrap(sole(objects))
    bake(sole(objects), 2048, out / 'wagon-ao.png', 1.0)
    track.location.y = 0
    write(objects, out / 'wagon.glb')


def make_plane(out):
    parts = plane.build_plane()
    objects = [parts['body'], parts['nose'], parts['gear'], *parts['fans']]
    unwrap(sole(objects))
    # The hold is seen with the nose up.
    parts['nose'].location.z += 40
    bake(sole(objects), 2048, out / 'plane-ao.png', 3.2)
    parts['nose'].location.z -= 40
    ground((1024, 1024), (90, 90), out / 'plane-ground.png', 9.0)
    write(objects, out / 'plane.glb')


def make_cargo(out):
    """The letters of the load (from `cargo.json`, see outline.mjs) and a track of the narrow gauge."""
    letters = cargo.build_cargo(out / 'cargo.json')
    unwrap(letters)
    bpy.ops.mesh.primitive_plane_add(size=40, location=(0, 0, 0))
    floor = bpy.context.object
    bake(letters, 1024, out / 'cargo-ao.png', 1.6)
    bpy.data.objects.remove(floor)
    narrow = wagon.build_track(gauge=1.435)
    narrow.name = 'track-narrow'
    narrow.data.uv_layers.remove(narrow.data.uv_layers['UVMap'])
    write([*letters, narrow], out / 'cargo.glb')


MAKERS = {'cargo': make_cargo, 'container': make_container, 'truck': make_truck, 'wagon': make_wagon, 'plane': make_plane}


def main(arguments):
    out = Path(arguments[0])
    out.mkdir(parents=True, exist_ok=True)

    for name in arguments[1:] or MAKERS:
        kit.reset()
        MAKERS[name](out)
        print('done', name, flush=True)


if __name__ == '__main__':
    main(sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else sys.argv[1:])
