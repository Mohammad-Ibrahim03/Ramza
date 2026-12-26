const form = document.querySelector('[data-studio-add]');
if (form) {
    const formats = {
        image:['.jpg,.jpeg,.png,.webp','JPEG, PNG or WebP up to 8 MB, 4096 px per side.'],
        compare:['.jpg,.jpeg,.png,.webp','Choose two images with identical proportions, up to 8 MB each.'],
        video:['.mp4,.webm','MP4 (H.264) or WebM, up to 30 MB.'],
        audio:['.wav,.mp3,.ogg,.m4a','MP3, WAV, OGG or M4A, up to 15 MB.'],
        pdf:['.pdf','PDF up to 10 MB.'],
        model:['.glb','Self-contained static GLB 2.0 with simple materials, no textures or extensions, up to 10 MB. For woven cotton, include UVs in metres and start fabric material names with CottonTwill_Atelier. For interactive floors, export Custom Properties with ramzaFloor (integer) on each floor group and ramzaRoom (text) on room groups. For products use ramzaPart (integer), ramzaLabel and ramzaSize (text) on each part.'],
        panorama:['.jpg,.jpeg,.png,.webp','Equirectangular image, 2:1, up to 6000 px wide and 10 MB.'],
        palette:['','Up to 10 hex colours separated by commas. Example: #412663, #D8A7FF'],
        text:['','Write in English or Arabic. Paragraph breaks are preserved.']
    };
    const image = form.querySelector('.work-sample img');
    let previewFile;
    function preview() {
        const {type, caption, file, content, after} = form.elements;
        const format = type.selectedOptions[0].text;
        const selected = file.disabled ? null : file.files[0];
        for (const input of [file,after]) {
            input.parentElement.querySelector('[data-filename]').textContent = input.files[0]?.name || 'No file chosen';
        }
        form.querySelector('[data-title]').textContent = caption.value.trim() || 'Untitled section';
        form.querySelector('[data-service]').textContent = format;
        form.querySelector('[data-placeholder]').textContent = selected?.name || (!content.disabled && content.value.trim().slice(0,200)) || format;
        if (previewFile === selected) return;
        previewFile = selected;
        if (image.src) URL.revokeObjectURL(image.src);
        image.hidden = true;
        image.removeAttribute('src');
        if (selected && selected.size <= 10*1024*1024 && ['image/jpeg','image/png','image/webp'].includes(selected.type)) {
            image.src = URL.createObjectURL(selected);
        }
    }
    image.onload = () => image.hidden = false;
    form.addEventListener('input',preview);
    function refresh() {
        const type = form.elements.type.value;
        const [accept,note] = formats[type];
        form.querySelector('[data-format-note]').textContent = note;
        form.elements.file.accept = accept;
        for (const tip of form.querySelectorAll('[data-tip]')) tip.hidden = tip.dataset.tip !== type;
        for (const [field,enabled] of Object.entries({file:!!accept,after:type==='compare',content:!accept})) {
            const input = form.elements[field];
            input.closest('label').hidden = input.disabled = !enabled;
            input.required = enabled;
        }
        preview();
    }
    window.addEventListener('pageshow', refresh);
    form.elements.type.addEventListener('change',refresh);
    refresh();
}
const editor = document.querySelector('[data-studio-order]');
if (editor) {
    let drag;
    editor.addEventListener('dragstart', e => {
        drag = e.target.closest('[draggable]');
        if (drag) e.dataTransfer.setData('text/plain','section');
    });
    editor.addEventListener('dragover', e => {
        const target = e.target.closest('[draggable]');
        if (!drag || !target || target===drag) return;
        e.preventDefault();
        const box = target.getBoundingClientRect();
        if (e.clientY < box.top+box.height/2) target.before(drag);
        else target.after(drag);
    });
    editor.addEventListener('dragend',()=>drag=null);
    editor.addEventListener('click', e=>{
        const button = e.target.closest('[data-shift]');
        if (!button) return;
        const row = button.closest('[draggable]');
        if (button.dataset.shift==='1') row.nextElementSibling?.after(row);
        else row.previousElementSibling?.before(row);
        button.focus();
    });
    editor.addEventListener('submit',e=>{
        if(e.submitter?.name==='remove' && !confirm('Delete this section and save the other changes?')) e.preventDefault();
    });
}
document.addEventListener('pointerdown', e => {
    const grip = e.target.closest('.compare-grip');
    if (!grip || !e.isPrimary || e.button !== 0) return;
    e.preventDefault();
    const frame = grip.closest('.studio-compare');
    const slider = frame.querySelector('[data-compare]');
    if (document.activeElement === slider) slider.blur();
    grip.setPointerCapture(e.pointerId);
    const move = event => {
        if (event.pointerId !== e.pointerId) return;
        const {left, width} = frame.getBoundingClientRect();
        slider.value = (event.clientX - left) * 100 / width;
        slider.dispatchEvent(new Event('input', {bubbles:true}));
    };
    grip.addEventListener('pointermove', move);
    grip.addEventListener('lostpointercapture', () => grip.removeEventListener('pointermove', move), {once:true});
});
document.addEventListener('input',e=>{
    if(e.target.matches('[data-compare]')) {
        const slider = e.target;
        slider.closest('.studio-compare').style.setProperty('--split', slider.value+'%');
        slider.setAttribute('aria-valuetext', slider.value+'% before, '+(100-slider.value)+'% after');
    }
});
document.addEventListener('click',async e=>{
    const colour=e.target.closest('[data-colour]');
    if(colour){
        try {
            await navigator.clipboard.writeText(colour.dataset.colour);
            colour.lastChild.textContent='Copied';
            setTimeout(()=>colour.lastChild.textContent=colour.dataset.colour,1200);
        } catch { prompt('Copy colour',colour.dataset.colour); }
    }
    const button=e.target.closest('[data-viewer]');
    if(!button || button.disabled) return;
    button.disabled=true;
    button.textContent='Loading preview…';
    try{
        const viewer=await import('./studio-viewer.js?v=atelier1');
        const dispose=await viewer.open(button);
        button.setAttribute('aria-expanded','true');
        button.textContent='Close preview';
        const kind=button.dataset.viewer;
        button.removeAttribute('data-viewer');
        button.addEventListener('click',()=>{
            button.setAttribute('aria-expanded','false');
            dispose();
            button.textContent='Open preview';
            setTimeout(()=>button.dataset.viewer=kind,0);
        },{once:true});
    }catch{button.textContent='Preview unavailable · Retry';}
    finally{button.disabled=false;}
});
if (document.querySelector('.track-card,.film-stage')) import('./story-player.js?v=2');

if ('IntersectionObserver' in window && !navigator.connection?.saveData && !navigator.connection?.effectiveType?.match(/2g|3g/)) {
    const previews = new IntersectionObserver(entries => {
        for (const {target, isIntersecting} of entries) {
            if (!isIntersecting) continue;
            previews.unobserve(target);
            if (target.hasAttribute('data-viewer') && !target.disabled) target.click();
        }
    }, {rootMargin:'180px'});
    document.querySelectorAll('.spatial-panel [data-viewer=panorama]').forEach(button => {
        button.addEventListener('click', () => previews.unobserve(button), {once:true});
        previews.observe(button);
    });
}
