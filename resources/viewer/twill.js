import * as T from 'three';

// Opt-in material convention. UVs in metres. No textures supplied by the uploader.
export function dressTwill(root) {
    const fabrics = new Set();
    root.traverse(mesh => {
        if (mesh.isMesh && mesh.geometry.attributes.uv && mesh.material.name?.startsWith('CottonTwill_')) {
            fabrics.add(mesh.material);
        }
    });
    if (!fabrics.size) return;
    root.traverse(mesh => { if (mesh.isMesh) mesh.castShadow = mesh.receiveShadow = true; });
    const atelier = [...fabrics].some(m => m.name.startsWith('CottonTwill_Atelier'));
    const studio = atelier || [...fabrics].some(m => m.name.startsWith("CottonTwill_Studio"));
    const side = 256, pixels = side * side;
    const colour = new Uint8Array(pixels * 4), normal = new Uint8Array(pixels * 4);
    const rough = atelier ? new Uint8Array(pixels * 4) : null;
    const phase = Math.PI / 4;
    let seed = 17;
    for (let i = 0; i < pixels; i++) {
        const x = i % side, y = Math.floor(i / side);
        seed = (Math.imul(seed,1664525) + 1013904223) >>> 0;
        const fibre = seed / 4294967296 - .5;
        if (studio) {
            // Three-over-one twill. Stagger neighbouring yarns and vary the surface normals.
            const a = x * phase, b = y * phase;
            if (atelier) {
                // Yarn-scale variation in base colour, normals and microfacet roughness.
                const slub = Math.sin(a/8+b/16) * Math.cos(b/4) + .5*Math.cos(a/2);
                const bias = a+b+.24*slub;
                const cross = Math.sin(2*a)*Math.cos(2*b);
                const yarn = 190+33*Math.cos(bias)+10*slub+12*cross+40*fibre;
                const slope = 37*Math.sin(bias)+14*cross;
                const grain = 31*fibre;
                colour.set([yarn,yarn,yarn,255],i*4);
                normal.set([128+slope+grain,128+slope-grain,242,255],i*4);
                rough.set([255,210+21*cross+25*fibre,0,255],i*4);
                continue;
            }
            const warp = Math.sin(a + b + .17 * Math.sin(a / 4)) * .33;
            const grain = Math.cos(2*a) * Math.cos(2*b) * .12 + fibre * .16;
            const yarn = 180 + 43 * Math.cos(a+b) + 100 * grain + 9 * Math.sin(a/8+b/4);
            colour.set([yarn,yarn,yarn,255],i*4);
            normal.set([128 + 127*(warp+grain),128 + 127*(warp-grain),236,255],i*4);
            continue;
        }
        const ridge = phase * (x + y) + .23 * Math.cos(y * phase * 2);
        const thread = Math.sin(ridge) * .21 + fibre * .17;
        const value = 198 + 35 * Math.cos(ridge) + fibre * 32;
        colour.set([value,value,value,255],i*4);
        normal.set([128+thread*127,128+thread*127+9*Math.sin(x*phase*2),248,255],i*4);
    }
    function tile(bytes) {
        const map = new T.DataTexture(bytes,side,side);
        map.wrapS = map.wrapT = T.RepeatWrapping;
        map.repeat.setScalar(studio ? 13 : 16);
        map.generateMipmaps = true;
        map.minFilter = T.LinearMipmapLinearFilter;
        map.magFilter = T.LinearFilter;
        map.needsUpdate = true;
        return map;
    }
    const diffuse = tile(colour), relief = tile(normal);
    const roughness = atelier ? tile(rough) : null;
    for (const fabric of fabrics) {
        if (studio) fabric.roughness = .96;
        if (atelier && fabric.name.startsWith('CottonTwill_Atelier')) {
            fabric.roughnessMap = roughness;
            fabric.metalness = 0;
        }
        fabric.map = diffuse;
        fabric.normalMap = relief;
        fabric.side = T.DoubleSide;
    }
    return atelier ? 'atelier' : studio ? 'studio' : 'classic';
}
