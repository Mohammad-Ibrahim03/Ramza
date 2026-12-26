import * as T from 'three';

// Only opt-in GLBs have integer ramzaFloor tags. Ignore nested or malformed levels.
export function floorExplorer(model, canvas, camera, controls, draw) {
    const levels = [], roof = [], ray = new T.Raycaster();
    const text = (s,n) => typeof s === 'string' ? s.trim().slice(0,n) : '';
    function scan(node) {
        const key = node.userData.ramzaFloor;
        if (key === 'roof') roof.push(node);
        else if (Number.isInteger(key) && Math.abs(key) <= 999) levels.push(node);
        else node.children.forEach(scan);
    }
    model.children.forEach(scan);
    const keys = [...new Set(levels.map(o=>o.userData.ramzaFloor))].sort((a,b)=>a-b);
    if (keys.length < 2) return;
    const nodes = [...levels,...roof];
    const origins = nodes.map(o=>o.position.clone());
    const rooms = [], hits = new Map();
    const targets = [];
    function index(node, level, room) {
        const name = text(node.userData.ramzaRoom,60);
        if (name) {
            room = {node, name, use:text(node.userData.ramzaUse,180), level};
            rooms.push(room);
        }
        if (node.isMesh) {
            hits.set(node,{level,room});
            targets.push(node);
        }
        node.children.forEach(child=>index(child,level,room));
    }
    levels.forEach(o=>index(o,o.userData.ramzaFloor));
    if (!targets.length) return;
    const panel = document.createElement('div');
    panel.className = 'floor-tools';
    const bar = document.createElement('div');
    const picker = document.createElement('select');
    picker.setAttribute('aria-label','Explore rooms');
    const info = document.createElement('p');
    info.setAttribute('aria-live','polite');
    panel.append(bar,picker,info);
    canvas.before(panel);
    const buttons = new Map();
    function add(key,label) {
        const b=document.createElement('button');
        b.type='button';
        b.textContent=label;
        b.onclick=()=>show(key);
        buttons.set(key,b);
        bar.append(b);
    }
    add('all','Full building');
    for (const k of keys) {
        const label = levels.find(o=>o.userData.ramzaFloor===k).userData.ramzaLabel;
        add(k,text(label,36) || (k===0?'Ground floor':k===1?'First floor':'Floor '+k));
    }
    add('split','Exploded view');
    const outline = new T.BoxHelper(model,0xffac33);
    model.parent.add(outline);
    outline.visible=false;
    outline.material.depthTest=false;
    outline.renderOrder=10;
    let mode, frame, down, selected;
    model.updateWorldMatrix(true,true);
    const base = new T.Box3().setFromObject(model);
    const size = base.getSize(new T.Vector3());
    const gap = Math.max(size.y*.5,Math.max(size.x,size.z)*.19);
    const split = nodes.map((o,i)=>{
        const delta = new T.Vector3(0,gap*(i>=levels.length ? keys.length : keys.indexOf(o.userData.ramzaFloor)),0);
        return origins[i].clone().add(o.parent.worldToLocal(delta).sub(o.parent.worldToLocal(new T.Vector3())));
    });
    const scene = model.parent.parent;
    function show(next, room=null, instant=false) {
        cancelAnimationFrame(frame);
        mode=next;
        selected=room;
        model.children.forEach(o=>{ if(o.userData.ramzaSite===true) o.visible=typeof next!=="number" || next===keys[0]; });
        const single=typeof next==='number';
        buttons.forEach((b,k)=>b.setAttribute('aria-pressed',String(next===k)));
        picker.replaceChildren(new Option('Choose a room',''));
        rooms.forEach((r,i)=>{
            if(r.level===next) picker.add(new Option(r.name,String(i),false,r===room));
        });
        picker.hidden=picker.length===1;
        info.textContent=room ? [room.name,room.use].filter(Boolean).join(' · ') :
            single ? (picker.hidden?'Drag to rotate the floor.':'Select a room on the plan or from the list.') :
            'Select a floor on the building or use the buttons. Drag to rotate.';
        const starts=nodes.map(o=>o.position.clone());
        const ends=next==='split'?split:origins;
        const bounds=new T.Box3();
        nodes.forEach((o,i)=>{
            o.visible=!single || o.userData.ramzaFloor===next;
            o.position.copy(ends[i]);
        });
        scene.updateMatrixWorld(true);
        if(single) {
            levels.filter(o=>o.visible).forEach(o=>bounds.expandByObject(o));
            model.children.filter(o=>o.visible && o.userData.ramzaSite===true).forEach(o=>bounds.expandByObject(o));
        }
        else bounds.setFromObject(model);
        if(room) bounds.setFromObject(room.node);
        if(bounds.isEmpty()) bounds.copy(base);
        outline.visible=!!room;
        if(room) outline.setFromObject(room.node);
        const target=bounds.getCenter(new T.Vector3());
        const extent=bounds.getSize(new T.Vector3());
        const dir=single?new T.Vector3(0,1,.085):new T.Vector3(.42,next==='split'?.42:.72,1);
        // Fit all eight corners in the perspective frustum, including the nearest edge.
        dir.normalize();
        const right=new T.Vector3().crossVectors(camera.up,dir).normalize();
        const up=new T.Vector3().crossVectors(dir,right);
        const tan=Math.tan(T.MathUtils.degToRad(camera.fov/2));
        let distance=.1;
        for (const x of [-.5,.5]) for (const y of [-.5,.5]) for (const z of [-.5,.5]) {
            const corner=new T.Vector3(x,y,z).multiply(extent);
            const projected=Math.max(Math.abs(corner.dot(right))/camera.aspect,Math.abs(corner.dot(up)));
            distance=Math.max(distance,corner.dot(dir)+1.13*projected/tan);
        }
        const end=dir.normalize().multiplyScalar(distance).add(target);
        controls.maxDistance=Math.max(8,distance*2);
        const eye=camera.position.clone(), focus=controls.target.clone();
        const start=performance.now();
        const duration=instant||matchMedia('(prefers-reduced-motion: reduce)').matches?0:620;
        controls.enabled=false;
        function tick(now) {
            const t=duration?Math.min(1,(now-start)/duration):1;
            const ease=t*t*(3-2*t);
            nodes.forEach((o,i)=>o.position.lerpVectors(starts[i],ends[i],ease));
            camera.position.lerpVectors(eye,end,ease);
            controls.target.lerpVectors(focus,target,ease);
            controls.update();
            draw();
            if(t<1) frame=requestAnimationFrame(tick);
            else controls.enabled=true;
        }
        tick(start);
    }
    picker.onchange=()=>show(mode,picker.value===''?null:rooms[Number(picker.value)]);
    function press(e) { down=e.isPrimary && controls.enabled ? e : null; }
    function pick(e) {
        if(!down || down.pointerId!==e.pointerId || Math.hypot(e.clientX-down.clientX,e.clientY-down.clientY)>6) return;
        down=null;
        const box=canvas.getBoundingClientRect();
        ray.setFromCamera({x:2*(e.clientX-box.left)/box.width-1,y:1-2*(e.clientY-box.top)/box.height},camera);
        const single=typeof mode==='number';
        const hit=ray.intersectObjects(targets.filter(o=>!single || hits.get(o).level===mode),false)[0];
        if(hit) {
            const {level,room}=hits.get(hit.object);
            show(level,single?room:null);
        }
    }
    canvas.addEventListener('pointerdown',press);
    canvas.addEventListener('pointerup',pick);
    show('all',null,true);
    return {
        reset:()=>show('all'),
        resize:()=>show(mode,selected,true),
        dispose(){
            cancelAnimationFrame(frame);
            canvas.removeEventListener('pointerdown',press);
            canvas.removeEventListener('pointerup',pick);
            panel.remove();
            outline.removeFromParent();
            outline.dispose();
        }
    };
}
