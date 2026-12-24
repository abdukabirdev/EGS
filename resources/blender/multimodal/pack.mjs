/**
 * Packs the models for the page (after export.py): node pack.mjs <folder of export.py> <public/multimodal>
 *
 * Needs `npm install --no-save @gltf-transform/core @gltf-transform/extensions @gltf-transform/functions meshoptimizer`.
 * Only the meshes are shared out: equal materials stay apart, because the page finds them by name. The positions stay
 * floats, so that the pivots of the wheels and of the doors do not move; they are rounded, which halves the files.
 */

import path from 'node:path';
import { NodeIO, PropertyType } from '@gltf-transform/core';
import { ALL_EXTENSIONS, EXTMeshoptCompression } from '@gltf-transform/extensions';
import { dedup, prune, quantize, reorder, weld } from '@gltf-transform/functions';
import { MeshoptDecoder, MeshoptEncoder } from 'meshoptimizer';

/** The steps in a metre the positions are rounded to: the plane is large and is seen from afar. */
const STEPS = { cargo: 2048, container: 2048, truck: 2048, wagon: 2048, plane: 512 };

const [source, target] = process.argv.slice(2);
await Promise.all([MeshoptEncoder.ready, MeshoptDecoder.ready]);
const io = new NodeIO().registerExtensions(ALL_EXTENSIONS).registerDependencies({ 'meshopt.encoder': MeshoptEncoder, 'meshopt.decoder': MeshoptDecoder });

const round = (steps) => (model) => {
    const positions = model.getRoot().listMeshes().flatMap((mesh) => mesh.listPrimitives().map((primitive) => primitive.getAttribute('POSITION')));

    for (const position of new Set(positions)) {
        position.setArray(position.getArray().map((value) => Math.round(value * steps) / steps));
    }
};

for (const [name, steps] of Object.entries(STEPS)) {
    const model = await io.read(path.join(source, `${name}.glb`));
    await model.transform(
        dedup({ propertyTypes: [PropertyType.ACCESSOR, PropertyType.MESH] }),
        round(steps),
        weld(),
        reorder({ encoder: MeshoptEncoder }),
        quantize({ pattern: /^(NORMAL|TEXCOORD_\d)$/, quantizeNormal: 10, quantizeTexcoord: 14 }),
        prune({ keepAttributes: true }),
    );
    model.createExtension(EXTMeshoptCompression).setRequired(true).setEncoderOptions({ method: EXTMeshoptCompression.EncoderMethod.QUANTIZE });
    await io.write(path.join(target, `${name}.glb`), model);
}
