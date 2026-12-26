import * as T from 'three';

// A product assembly opts in through custom properties on separate glTF groups.
export function partExplorer(model,canvas,camera,controls,draw) {
    const parts=[];
    function scan(node) {
        const {ramzaPart:id,ramzaLabel:label,ramzaSize:size}=node.userData;
        if(Number.isInteger(id) && typeof label==='string' && typeof size==='string'){
            parts.push({id,node,label:label.slice(0,55),size:size.slice(0,95),origin:node.position.clone()});
        } else node.children.forEach(scan);
    }
    model.children.forEach(scan);
    if(parts.length<2 || parts.length>60) return;
    parts.sort((a,b)=>a.id-b.id);
    model.updateWorldMatrix(true,true);
    const hits=new Map();
    // A small generated studio panorama supplies highlights for polished surfaces.
    const scene=model.parent.parent;
    const studio=document.createElement('canvas');
    studio.width=512;studio.height=256;
    const ctx=studio.getContext('2d');
    ctx.fillStyle='#211c19';ctx.fillRect(0,0,512,256);
    ctx.fillStyle='#fff5df';
    for(const x of [30,120,316,450]) ctx.fillRect(x,52,x===120?48:13,134);
    ctx.fillRect(0,0,512,32);
    if (scene.userData.atelier) {
        const sky=ctx.createLinearGradient(0,0,0,256);
        sky.addColorStop(0,'#ffe6c0');
        sky.addColorStop(.55,'#54443b');
        sky.addColorStop(1,'#241718');
        ctx.fillStyle=sky;
        ctx.fillRect(0,0,512,256);
        for (const [x,y,w,h] of [[45,33,110,118],[315,48,46,140],[470,60,16,146]]) {
            const strip=ctx.createLinearGradient(x,0,x+w,0);
            strip.addColorStop(0,'#ffefd400');
            strip.addColorStop(.4,'#fff6eb');
            strip.addColorStop(1,'#ffefd400');
            ctx.fillStyle=strip;
            ctx.fillRect(x,y,w,h);
        }
    }
    const env=new T.CanvasTexture(studio);
    env.colorSpace=T.SRGBColorSpace;
    env.mapping=T.EquirectangularReflectionMapping;
    scene.environment=env;
    scene.environmentIntensity=.85;
    const base=new T.Box3().setFromObject(model);
    const dims=base.getSize(new T.Vector3());
    // Align each item's centre to a separate slot in a two-row inspection tray.
    const cols=Math.ceil(parts.length/2);
    const pitch=Math.max(dims.x,dims.z,dims.y*.5)*1.22;
    parts.forEach((p,i)=>{
        p.node.traverse(o=>{if(o.isMesh)hits.set(o,i)});
        const parent=p.node.parent;
        const centre=new T.Box3().setFromObject(p.node).getCenter(new T.Vector3());
        const dest=new T.Vector3((i%cols-(cols-1)/2)*pitch,(.5-Math.floor(i/cols))*dims.y*1.12,0);
        p.end=p.origin.clone().add(parent.worldToLocal(dest).sub(parent.worldToLocal(centre)));
    });
    const panel=document.createElement('div'),bar=document.createElement('div'),select=document.createElement('select'),hint=document.createElement('p');
    panel.className='floor-tools';
    canvas.before(panel);
    panel.append(bar,select,hint);
    hint.setAttribute('aria-live','polite');
    select.setAttribute('aria-label','Inspect component');
    select.add(new Option('Inspect a component',''));
    parts.forEach((p,i)=>select.add(new Option(p.label,i)));
    const buttons=['Assembled','Exploded view'].map((name,i)=>{
        const btn=document.createElement('button');
        btn.type='button';btn.textContent=name;btn.onclick=()=>show(i-2);
        bar.append(btn);return btn;
    });
    let frame,mode=-2,down;
    function show(next,instant=false){
        mode=next;
        cancelAnimationFrame(frame);
        select.value=next<0?'':String(next);
        buttons.forEach((b,i)=>b.setAttribute('aria-pressed',String(i===next+2)));
        const active=parts[next];
        hint.textContent=active ? active.label+'  ·  '+active.size : next===-1?'Select any part to inspect its dimensions.':'Drag to rotate. Select a part or separate the assembly.';
        const start=parts.map(p=>p.node.position.clone());
        const bounds=new T.Box3();
        parts.forEach((p,i)=>{
            p.node.visible=next<0||next===i;
            p.node.position.copy(next===-1?p.end:p.origin);
            if(p.node.visible) bounds.expandByObject(p.node);
        });
        const centre=bounds.getCenter(new T.Vector3()), extent=bounds.getSize(new T.Vector3());
        const from=camera.position.clone(),look=controls.target.clone();
        const dist=extent.z/2+.58*Math.max(extent.y,extent.x/camera.aspect)/Math.tan(camera.fov*Math.PI/360);
        controls.maxDistance=Math.max(8,dist*2);
        const to=new T.Vector3(0,next===-1?0:.11,1).normalize().multiplyScalar(Math.max(.12,dist)).add(centre);
        const t0=performance.now();
        const duration=instant||matchMedia('(prefers-reduced-motion: reduce)').matches?0:640;
        controls.enabled=false;
        function tick(now){
            const t=duration?Math.min(1,(now-t0)/duration):1,k=t*t*(3-2*t);
            parts.forEach((p,i)=>p.node.position.lerpVectors(start[i],next===-1?p.end:p.origin,k));
            camera.position.lerpVectors(from,to,k);controls.target.lerpVectors(look,centre,k);
            controls.update();draw();
            if(t<1)frame=requestAnimationFrame(tick);
            else controls.enabled=true;
        }
        tick(t0);
    }
    select.onchange=()=>show(select.value===''?-2:Number(select.value));
    const press=e=>{down=e.isPrimary&&controls.enabled?e:null};
    const pick=e=>{
        if(!down||e.pointerId!==down.pointerId||Math.hypot(e.clientX-down.clientX,e.clientY-down.clientY)>6)return;
        down=null;
        const r=canvas.getBoundingClientRect(),ray=new T.Raycaster();
        ray.setFromCamera({x:2*(e.clientX-r.left)/r.width-1,y:1-2*(e.clientY-r.top)/r.height},camera);
        const hit=ray.intersectObjects([...hits.keys()].filter(o=>mode<0||hits.get(o)===mode),false)[0];
        if(hit)show(mode>=0?-1:hits.get(hit.object));
    };
    canvas.addEventListener('pointerdown',press);canvas.addEventListener('pointerup',pick);
    show(-2,true);
    return {reset:()=>show(-2),resize:()=>show(mode,true),dispose(){
        cancelAnimationFrame(frame);scene.environment=null;env.dispose();panel.remove();canvas.removeEventListener('pointerdown',press);canvas.removeEventListener('pointerup',pick);
    }};
}
