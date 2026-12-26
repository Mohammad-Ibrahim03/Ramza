const panel=document.querySelector('#project-proof');
const shot=panel.querySelector('[data-shot-mode]');
if(shot){
    shot.addEventListener('click',()=>{
        const active=panel.classList.toggle('shot-mode');
        shot.setAttribute('aria-pressed',String(active));
        shot.title=active?'Exit screenshot mode':'Screenshot mode';
        panel.querySelector('[data-shot-help]').hidden=!active;
        if(active)panel.querySelectorAll('video,audio').forEach(media=>media.pause());
        panel.dispatchEvent(new Event('shotchange'));
    });
    document.addEventListener('keydown',event=>{
        if(event.key==='Escape' && panel.classList.contains('shot-mode'))shot.click();
    });
}
const gallery=panel.querySelector('.proof-gallery');
const cards=Array.from(gallery.children);
const filters=panel.querySelectorAll('[data-filter]');
const more=panel.querySelector('[data-more]');
const sort=panel.querySelector('[data-sort]');
let expanded=false,active=filters[0];
function renderGallery(){
    const ordered=sort.value==='asc'?[...cards].reverse():cards;
    const matches=ordered.filter(card=>active.dataset.filter.split(',').includes(card.dataset.kind));
    const visible=expanded?matches:matches.slice(0,6);
    ordered.forEach(card=>{
        card.hidden=!visible.includes(card);
        gallery.append(card);
    });
    filters.forEach(btn=>btn.setAttribute('aria-pressed',String(btn===active)));
    more.hidden=matches.length<=6;
    more.textContent=expanded?'Show fewer':'View all '+matches.length+' previews →';
    panel.querySelector('[data-count]').textContent='Showing '+visible.length+' of '+matches.length+' · '+sort.selectedOptions[0].text.toLowerCase();
}
filters.forEach(btn=>btn.onclick=()=>{active=btn;expanded=false;renderGallery()});
sort.onchange=renderGallery;
more.onclick=()=>{
    expanded=!expanded;
    renderGallery();
    if(!expanded)panel.scrollIntoView({block:'start'});
};
renderGallery();
for(const dialog of panel.querySelectorAll('dialog')){
    dialog.addEventListener('cancel',event=>event.preventDefault());
    dialog.querySelector('[data-close]').onclick=()=>dialog.close();
    dialog.addEventListener('close',()=>dialog.querySelectorAll('video,audio').forEach(media=>media.pause()));
}
const editor=panel.querySelector('[data-editor]');
for(const item of cards){
    const viewer=item.querySelector('dialog');
    item.querySelector('.proof-thumb').onclick=()=>{
        viewer.showModal();
        const pano=viewer.querySelector('[data-panorama]');
        if(pano && !viewer.querySelector('canvas'))pano.click();
    };
    const status=item.querySelector('[data-proof-status]');
    const canvas=viewer.querySelector('canvas');
    if(canvas){
        const image=new Image();
        const ctx=canvas.getContext('2d');
        const hint=item.querySelector('[data-rotate-hint]');
        const reduced=matchMedia('(prefers-reduced-motion: reduce)');
        let cols,count,position=0,last=-1,drag=null,speed=0,auto=!reduced.matches;
        let visible=false,animation=0,previous=0;

        function paint(){
            const frame=((Math.round(position)%count)+count)%count;
            if(last===frame)return;
            last=frame;
            ctx.drawImage(image,frame%cols*384,Math.floor(frame/cols)*384,384,384,0,0,384,384);
        }
        function tick(now){
            animation=0;
            const dt=Math.min(50,now-previous);
            previous=now;
            position+=dt*(auto?count/12000:speed);
            if(!auto)speed*=Math.exp(-dt/190);
            paint();
            schedule();
        }
        function schedule(){
            if(!visible || document.hidden || panel.classList.contains('shot-mode') || drag || (!auto && Math.abs(speed)<.0005)){
                cancelAnimationFrame(animation);
                animation=0;
            }else if(!animation){
                previous=performance.now();
                animation=requestAnimationFrame(tick);
            }
        }
        function interrupt(){
            hint.hidden=true;
            auto=false;
            speed=0;
            schedule();
        }
        function start(e){
            if(!e.isPrimary || e.button!==0 || drag)return;
            const spinning=auto;
            interrupt();
            drag={id:e.pointerId,x:e.clientX,start:e.clientX,time:e.timeStamp,spinning};
            canvas.setPointerCapture(e.pointerId);
            canvas.style.cursor='grabbing';
        }
        function move(e){
            if(drag?.id!==e.pointerId)return;
            const delta=(e.clientX-drag.x)*count/canvas.clientWidth;
            const dt=Math.max(8,e.timeStamp-drag.time);
            speed=reduced.matches?0:Math.max(-.04,Math.min(.04,delta/dt));
            position+=delta;
            drag.x=e.clientX;
            drag.time=e.timeStamp;
            paint();
        }
        function finish(e){
            if(drag?.id!==e.pointerId)return;
            if(e.type!=='pointerup' || e.timeStamp-drag.time>90)speed=0;
            if(e.type==='pointerup' && Math.abs(e.clientX-drag.start)<4){
                auto=!drag.spinning;
                speed=0;
            }
            canvas.style.cursor='grab';
            drag=null;
            schedule();
        }
        function fail(){status.textContent='Preview unavailable. Refresh the page to try again.'}
        image.onload=()=>{
            cols=image.naturalWidth/384;
            count=cols*image.naturalHeight/384;
            if(!((cols===6&&count===36)||(cols===4&&count===12)))return fail();
            item.querySelector('.proof-thumb canvas').getContext('2d').drawImage(image,0,0,384,384,0,0,384,384);
            paint();
            new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;schedule()}).observe(canvas);
            document.addEventListener('visibilitychange',schedule);
            panel.addEventListener('shotchange',schedule);
            reduced.addEventListener('change',()=>{if(reduced.matches)interrupt()});
            canvas.addEventListener('pointerdown',start);
            canvas.addEventListener('pointermove',move);
            for(const event of ['pointerup','pointercancel','lostpointercapture'])canvas.addEventListener(event,finish);
            canvas.addEventListener('keydown',e=>{
                if(!['ArrowLeft','ArrowRight',' '].includes(e.key))return;
                e.preventDefault();
                const spinning=auto;
                interrupt();
                if(e.key===' ')auto=!spinning;
                else position+=e.key==='ArrowRight'?1:-1;
                paint();
                schedule();
            });
        };
        image.onerror=fail;
        image.src=canvas.dataset.frames;
    }

    const excerpt=item.querySelector('[data-excerpt]');
    if(excerpt){
        fetch(excerpt.dataset.excerpt,{cache:'no-store'}).then(r=>{
            if(!r.ok)throw Error();
            return r.text();
        }).then(text=>excerpt.textContent=text).catch(()=>excerpt.textContent='Refresh to reload this preview.');
    }
    const panorama=item.querySelector('[data-panorama]');
    let close;
    panorama?.addEventListener('click',async()=>{
        panorama.disabled=true;
        try{
            if(close){close();close=null}
            else close=await (await import('./studio-viewer.js?v=atelier1')).open(panorama);
            panorama.textContent=close?'Close panorama':'Look around 360°';
        }catch{status.textContent='Unable to load panorama. Refresh and try again.'}
        finally{panorama.disabled=false}
    });
    const confirmation=item.querySelector('form');
    item.querySelector('[data-delete-proof]')?.addEventListener('click',()=>confirmation.hidden=false);
    item.querySelector('[data-keep-proof]')?.addEventListener('click',()=>confirmation.hidden=true);
    item.querySelector('[data-edit-proof]')?.addEventListener('click',()=>edit(item));
}

const form=panel.querySelector('[data-proof-form]');
const types={
    image:['.jpg,.jpeg,.png,.webp',8,'Watermarked image up to 640 × 480. For a vector logo, choose a PNG export.'],
    panorama:['.jpg,.jpeg,.png,.webp',10,'Use a 2:1 panorama. Only a reduced, watermarked view is shared.'],
    video:['.mp4,.webm',30,'First 12 seconds at most, with a visual watermark and an audio tone if sound is present.'],
    audio:['.mp3,.m4a,.wav,.ogg',15,'Up to 12 seconds of compressed mono audio with a recurring tone.'],
    model:['.glb',10,'Static GLB without textures. Only 36 rendered views are uploaded.'],
    pdf:['.pdf',10,'Only images of the first three pages are uploaded. They will be reduced and watermarked.'],
    zip:['.zip',20,'Only names and sizes from the first 40 entries will be visible. Check filenames for private information.'],
    text:['',0,'Share half the text, up to 320 characters. Excerpts can be copied.']
};
async function pages(file){
    const pdf=await import('./proof-pdf.js');
    pdf.GlobalWorkerOptions.workerSrc=new URL('./proof-worker.js',import.meta.url).href;
    const task=pdf.getDocument({data:await file.arrayBuffer(),isEvalSupported:false,enableXfa:false,maxImageSize:16000000});
    task.onPassword=()=>task.destroy();
    try{
        const doc=await task.promise,files=[];
        for(let i=1;i<=Math.min(3,doc.numPages);i++){
            const page=await doc.getPage(i);
            const size=page.getViewport({scale:1});
            const viewport=page.getViewport({scale:1100/Math.max(size.width,size.height)});
            const c=document.createElement('canvas');
            c.width=Math.round(viewport.width);c.height=Math.round(viewport.height);
            await page.render({canvasContext:c.getContext('2d'),viewport}).promise;
            const blob=await new Promise(resolve=>c.toBlob(resolve,'image/jpeg',.8));
            if(!blob)throw Error();
            files.push(blob);
            page.cleanup();
        }
        return files;
    }finally{await task.destroy()}
}
let prepared=[],version=0;
function edit(item){
    form.reset();
    editor.querySelector('h2').textContent=item?'Edit preview':'Add preview';
    editor.showModal();
    const fields=form.elements;
    fields.proof.disabled=fields.revision.disabled=!item;
    fields.proof.value=item?.dataset.proofItem||'';
    fields.revision.value=item?.dataset.revision||'';
    fields.title.value=item?.querySelector('h3').textContent||'';
    fields.kind.value=item?.dataset.kind||'image';
    configure();
    editor.scrollTop=0;
    fields.title.focus({preventScroll:true});
}
function configure(){
    version++;
    prepared=[];
    const kind=form.elements.kind.value;
    const [accept,mb,help]=types[kind];
    const input=form.querySelector('[data-source]');
    const optional=!form.elements.proof.disabled &&
        panel.querySelector('[data-proof-item="'+form.elements.proof.value+'"]').dataset.kind===kind;
    input.value='';
    input.accept=accept;
    input.removeAttribute('name');
    if(!['model','pdf','text'].includes(kind))input.name='media';
    input.disabled=kind==='text';
    input.required=!optional && !input.disabled;
    form.querySelector('[data-upload]').hidden=input.disabled;
    form.querySelector('[data-writing]').hidden=!input.disabled;
    const sample=form.elements.sample;
    sample.value='';
    sample.disabled=!input.disabled;
    sample.required=!sample.disabled&&!optional;
    form.querySelector('[data-help]').textContent=help+(mb?' Up to '+mb+' MB.':'')+(optional?' Leave the source empty to keep the current preview.':'');
    form.querySelector('[data-form-status]').textContent='';
    const submit=form.querySelector('[type=submit]');
    submit.disabled=false;
    submit.textContent=form.elements.proof.disabled?'Share preview':'Save changes';
}
if(form){
    editor.addEventListener('close',()=>{version++;prepared=[];form.reset()});
    panel.querySelector('[data-add-proof]').onclick=()=>edit(null);
    form.querySelector('[data-cancel-proof]').onclick=()=>{editor.close()};
    form.elements.kind.onchange=configure;
    const input=form.querySelector('[data-source]');
    const submit=form.querySelector('[type=submit]');
    const status=form.querySelector('[data-form-status]');
    input.onchange=async()=>{
        const file=input.files[0],token=++version,kind=form.elements.kind.value;
        prepared=[];
        submit.disabled=false;
        status.textContent='';
        if(!file)return;
        submit.disabled=true;
        try{
            if(file.size>types[kind][1]*1024*1024)throw Error();
            if(kind==='model'){
                status.textContent='Rendering 36 views on this device…';
                const {renderProof}=await import('./studio-viewer.js?v=atelier1');
                const result=await renderProof(file);
                if(version!==token)return;
                prepared=[result];
            }else if(kind==='pdf'){
                status.textContent='Preparing page images on this device…';
                const result=await pages(file);
                if(version!==token)return;
                prepared=result;
            }
            submit.disabled=false;
            status.textContent='Ready to share a protected preview.';
        }catch{
            if(version===token)status.textContent='Could not prepare this file. Check its format and size or choose a screenshot.';
        }
    };
    form.addEventListener('submit',event=>{
        if(submit.disabled || !form.elements.title.value.trim())event.preventDefault();
    });
    form.addEventListener('formdata',event=>{
        const data=event.formData;
        if(!input.files.length && !form.elements.sample.value.trim() && !form.elements.proof.disabled)data.set('rename','1');
        if(form.elements.kind.value==='model' && prepared.length)data.set('frames',prepared[0],'frames.jpg');
        if(form.elements.kind.value==='pdf')prepared.forEach((blob,i)=>data.append('pages[]',blob,'page'+i+'.jpg'));
    });
}
