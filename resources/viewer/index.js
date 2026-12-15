import * as T from 'three';
import {OrbitControls} from 'three/examples/jsm/controls/OrbitControls.js';
import {GLTFLoader} from 'three/examples/jsm/loaders/GLTFLoader.js';

export async function open(button) {
    const scene=new T.Scene();
    const camera=new T.PerspectiveCamera(65,1,.01,100);
    const panorama=button.dataset.viewer==='panorama';
    if(panorama){
        const texture=await new T.TextureLoader().loadAsync(button.dataset.src);
        texture.colorSpace=T.SRGBColorSpace;
        scene.add(new T.Mesh(new T.SphereGeometry(10,64,40).scale(-1,1,1),new T.MeshBasicMaterial({map:texture})));
        camera.position.z=.05;
    } else {
        const manager=new T.LoadingManager();
        manager.setURLModifier(()=>{throw Error('External resources disabled')});
        const bytes=await (await fetch(button.dataset.src)).arrayBuffer();
        const {scene:model}=await new GLTFLoader(manager).parseAsync(bytes,'');
        const bounds=new T.Box3().setFromObject(model);
        model.position.sub(bounds.getCenter(new T.Vector3()));
        const group=new T.Group();
        group.add(model);
        group.scale.setScalar(2/Math.max(.001,bounds.getSize(new T.Vector3()).length()));
        const light=new T.DirectionalLight(0xfff1eb,3);
        light.position.set(3,5,4);
        scene.add(group,new T.HemisphereLight(0xffffff,0xb799db,2),light);
        camera.position.set(1,.85,2);
    }
    const renderer=new T.WebGLRenderer({alpha:true,antialias:true});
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
    const reset=button.parentElement.querySelector('[data-reset-view]');
    if(reset){
        reset.hidden=false;
        reset.onclick=()=>controls.reset();
    }
    const resize=new ResizeObserver(()=>{
        if(!canvas.clientWidth || !canvas.clientHeight) return;
        camera.aspect=canvas.clientWidth/canvas.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(canvas.clientWidth,canvas.clientHeight,false);
        draw();
    });
    resize.observe(canvas);
    return ()=>{
        if(stage) stage.hidden=true;
        if(reset){reset.hidden=true;reset.onclick=null;}
        resize.disconnect();
        controls.dispose();
        scene.traverse(o=>{o.geometry?.dispose();o.material?.map?.dispose();o.material?.dispose()});
        renderer.dispose();
        canvas.remove();
    };
}
