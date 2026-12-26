import {dressTwill} from './twill.js';
import {partExplorer} from './parts.js';
import {floorExplorer} from './floors.js';
import * as T from 'three';
import {OrbitControls} from 'three/examples/jsm/controls/OrbitControls.js';
import {GLTFLoader} from 'three/examples/jsm/loaders/GLTFLoader.js';

// A slow link can drop a large GLB mid-transfer. Resume at the last complete byte.
async function readModel(button) {
    const url = button.dataset.src;
    const limit = 30 * 1024 * 1024;
    let bytes, offset = 0, retries = 0;
    while (!bytes || offset < bytes.length) {
        try {
            const response = await fetch(url, offset ? {headers:{Range:'bytes=' + offset + '-'}} : {});
            if (!response.ok) throw Error('Preview unavailable');
            if (response.status === 200) {
                offset = 0;
                const size = Number(response.headers.get('Content-Length'));
                if (!size || response.headers.has('Content-Encoding')) return await response.arrayBuffer();
                if (size > limit) throw Error('Preview exceeds size limit');
                bytes = new Uint8Array(size);
            } else if (!bytes || response.headers.get('Content-Range') !==
                'bytes ' + offset + '-' + (bytes.length - 1) + '/' + bytes.length) {
                throw Error('Unexpected range');
            }
            const reader = response.body.getReader();
            let percent = -1;
            while (true) {
                const {done, value} = await reader.read();
                if (done) break;
                bytes.set(value, offset);
                offset += value.length;
                const current = Math.floor(offset * 100 / bytes.length);
                if (current !== percent) {
                    percent = current;
                    button.textContent = 'Loading 3D · ' + percent + '%';
                }
            }
            if (offset !== bytes.length) throw Error('Incomplete preview');
        } catch (error) {
            if (!offset || offset >= bytes.length || retries++ >= 2) throw error;
        }
    }
    return bytes.buffer;
}

export async function open(button) {
    const scene=new T.Scene();
    const camera=new T.PerspectiveCamera(65,1,.01,100);
    let building, fabric;
    const panorama=button.dataset.viewer==='panorama';
    if(panorama){
        const texture=await new T.TextureLoader().loadAsync(button.dataset.src);
        texture.colorSpace=T.SRGBColorSpace;
        scene.add(new T.Mesh(new T.SphereGeometry(10,64,40).scale(-1,1,1),new T.MeshBasicMaterial({map:texture})));
        camera.position.z=.05;
    } else {
        const manager=new T.LoadingManager();
        manager.setURLModifier(()=>{throw Error('External resources disabled')});
        const bytes=await readModel(button);
        const {scene:model}=await new GLTFLoader(manager).parseAsync(bytes,'');
        fabric = dressTwill(model);
        building=model; const bounds=new T.Box3().setFromObject(model);
        model.position.sub(bounds.getCenter(new T.Vector3()));
        const group=new T.Group();
        group.add(model);
        group.scale.setScalar(2/Math.max(.001,bounds.getSize(new T.Vector3()).length()));
        const light=new T.DirectionalLight(0xfff1eb,3);
        light.position.set(3,5,4);
        if (fabric) {
            light.position.set(-3,5,3);
            light.castShadow=true;
            light.shadow.mapSize.set(2048,2048);
            Object.assign(light.shadow.camera,{left:-1,right:1,top:1,bottom:-1,near:4,far:10});
            light.shadow.normalBias=.001;
            light.shadow.bias=-.00015;
        }
        const fill = new T.HemisphereLight(0xffffff,0xb799db,2);
        if (fabric === 'studio' || fabric === 'atelier') {
            light.shadow.mapSize.set(1024,1024);
            light.position.set(-3,3,3.7);
            light.intensity = 4.2;
            fill.intensity = .95;
            const rim = new T.DirectionalLight(0xffe2bd,2.6);
            rim.position.set(3,2,-3);
            if (fabric === 'atelier') {
                // Warm key, cooler sky and a grazing strip light on the sleeve edges.
                light.position.set(-4,3.6,3);
                light.intensity=4.45;
                light.shadow.radius=3;
                fill.color.set(0xe4ecff);
                fill.groundColor.set(0xe0b69a);
                fill.intensity=1.12;
                rim.position.set(3,1,-2);
                rim.intensity=3.4;
                scene.userData.atelier=true;
            }
            scene.add(rim);
        }
        scene.add(group,fill,light);
        camera.position.set(1,.85,2);
    }
    const renderer=new T.WebGLRenderer({alpha:true,antialias:true});
    if (fabric) {
        renderer.shadowMap.enabled=true;
        renderer.shadowMap.type=T.PCFSoftShadowMap;
    }
    const canvas=renderer.domElement;
    canvas.className='viewer';
    const stage=button.closest('.spatial-panel')?.querySelector('.spatial-stage');
    if(stage){
        stage.hidden=false;
        stage.append(canvas);
    }else button.after(canvas);
    const controls=new OrbitControls(camera,canvas);
    controls.enablePan=false;
    controls.enableZoom=!panorama;
    controls.rotateSpeed=panorama?-.5:1;
    controls.maxDistance=8;
    const draw=()=>renderer.render(scene,camera);
    controls.addEventListener('change',draw);
    controls.update();
    controls.saveState();
    const floors=building && (partExplorer(building,canvas,camera,controls,draw) ?? floorExplorer(building,canvas,camera,controls,draw));
    const reset=button.parentElement.querySelector('[data-reset-view]');
    if(reset){
        reset.hidden=false;
        reset.onclick=floors?.reset ?? (()=>controls.reset());
    }
    const resize=new ResizeObserver(()=>{
        if(!canvas.clientWidth || !canvas.clientHeight) return;
        camera.aspect=canvas.clientWidth/canvas.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(canvas.clientWidth,canvas.clientHeight,false);
        floors?.resize();
        draw();
    });
    resize.observe(canvas);
    return ()=>{
        if(stage) stage.hidden=true;
        if(reset){reset.hidden=true;reset.onclick=null;}
        resize.disconnect();
        floors?.dispose();
        controls.dispose();
        scene.traverse(o=>{o.shadow?.dispose();o.geometry?.dispose();o.material?.map?.dispose();o.material?.normalMap?.dispose();o.material?.roughnessMap?.dispose();o.material?.dispose()});
        renderer.dispose();
        canvas.remove();
    };
}

// Generate previews locally. Only the JPEG returned here can be submitted.
export async function renderProof(file) {
    if (!file || file.size > 10*1024*1024 || !/\.glb$/i.test(file.name)) throw Error();
    const bytes=await file.arrayBuffer();
    const header=new DataView(bytes);
    const length=header.getUint32(12,true);
    if (header.getUint32(0,true)!==0x46546c67 || length>1048576 || header.getUint32(8,true)!==bytes.byteLength) throw Error();
    const doc=JSON.parse(new TextDecoder().decode(new Uint8Array(bytes,20,length)));
    if (doc.asset?.version!=='2.0' || doc.images?.length || doc.extensionsUsed?.length ||
        doc.animations?.length || doc.buffers?.length!==1 || doc.buffers[0].uri ||
        doc.nodes?.length>500 || doc.accessors?.reduce((n,a)=>n+a.count,0)>2000000) throw Error();
    const manager=new T.LoadingManager();
    manager.setURLModifier(()=>{throw Error('External resources disabled')});
    const {scene:model}=await new GLTFLoader(manager).parseAsync(bytes,'');
    dressTwill(model);
    const renderer=new T.WebGLRenderer({antialias:true});
    try {
        const sheet=document.createElement('canvas');
        sheet.width=2304;
        sheet.height=2304;
        const ctx=sheet.getContext('2d');
        const scene=new T.Scene();
        scene.background=new T.Color(0x352945);
        const light=new T.DirectionalLight(0xfff2dc,3);
        light.position.set(3,4,4);
        scene.add(model,light,new T.HemisphereLight(0xffffff,0xb6a5cd,1.85));
        const box=new T.Box3().setFromObject(model);
        const radius=box.getSize(new T.Vector3()).length()*.52;
        if (!Number.isFinite(radius) || radius<=0) throw Error();
        model.position.sub(box.getCenter(new T.Vector3()));
        const camera=new T.OrthographicCamera(-radius,radius,radius,-radius,.01*radius,8*radius);
        renderer.setSize(384,384,false);
        for(let i=0;i<36;i++){
            const angle=i*Math.PI/18;
            camera.position.set(Math.sin(angle),.16,Math.cos(angle)).multiplyScalar(3*radius);
            camera.lookAt(0,0,0);
            renderer.render(scene,camera);
            ctx.drawImage(renderer.domElement,(i%6)*384,Math.floor(i/6)*384);
        }
        for (const quality of [.84,.70,.55]) {
            const blob=await new Promise(resolve=>sheet.toBlob(resolve,'image/jpeg',quality));
            if (blob && blob.size<=2*1024*1024) return blob;
        }
        throw Error('Preview too large');
    } finally {
        model.traverse(o=>{o.geometry?.dispose();o.material?.map?.dispose();o.material?.normalMap?.dispose();o.material?.roughnessMap?.dispose();o.material?.dispose()});
        renderer.dispose();
    }
}
