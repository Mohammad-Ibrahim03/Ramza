(() => {
    const lab = document.querySelector('.cv-lab');
    if (!lab) return;
    const get = key => lab.querySelector('[data-' + key + ']');
    const form = lab.querySelector('.cv-editor');
    const inputs = [...form.querySelectorAll('[data-field]')];
    const paper = lab.querySelector('.cv-paper');
    const status = get('status');
    const readStatus = get('read-status');
    const suggestions = get('suggestions');
    const field = name => form.elements.namedItem(name);
    const value = name => field(name).value.trim();
    const csrf = field('_token').value;

    const panels = [...form.querySelectorAll(':scope > section')];
    const pageFor = el => panels.indexOf(el.closest('section')) < 2 ? 0 : 1;
    const pageKey = 'ramza:forms:' + document.querySelector('script[data-session]').dataset.session + ':cv-step';
    function step(page, scroll = true) {
        panels.forEach(panel => panel.hidden = pageFor(panel) !== page);
        get('steps').hidden = false;
        get('step').textContent = page ? '2 / 2 · Work and skills' : '1 / 2 · Basics';
        get('back').hidden = !page;
        get('next').hidden = !!page;
        get('export').hidden = !page;
        try { sessionStorage.setItem(pageKey, String(page)); } catch {}
        if (scroll) form.scrollIntoView({block: 'start'});
    }
    get('back').onclick = () => step(0);
    get('next').onclick = () => {
        if (inputs.filter(el => !pageFor(el)).every(el => el.reportValidity())) step(1);
    };
    form.addEventListener('invalid', e => step(pageFor(e.target), false), true);
    let page = 0;
    try { if (performance.getEntriesByType('navigation')[0]?.type === 'reload' && sessionStorage.getItem(pageKey) === '1') page = 1; } catch {}
    step(page, false);

    function projectParts(text) {
        if (text.includes('\n')) return text.split('\n').map(line => line.trim());
        const split = text.indexOf(' - ');
        return split < 0 ? [text] : [text.slice(0, split), text.slice(split + 3)];
    }
    function preview() {
        form.dispatchEvent(new Event('draft-change', { bubbles: true }));
        const missing = inputs.filter(el => !el.value.trim());
        get('count').textContent = (inputs.length - missing.length) + ' / ' + inputs.length + ' fields filled';
        get('ring').style.strokeDasharray = (100*(inputs.length-missing.length)/inputs.length)+' 100';
        get('missing').textContent = missing.length ? 'Still blank. Only name and email are required.' : 'All fields filled. Check dates, contact details and spelling.';
        get('gaps').replaceChildren(...missing.map(el=>button(el.dataset.field,()=>{
            step(pageFor(el), false);
            if(el.name==='skills') return get('new-skill').focus();
            if(el.closest('details')) el.closest('details').open=true;
            if(el.hidden) el.parentElement.querySelector('button').click();
            el.focus();
        })));
        for(const el of lab.querySelectorAll('.cv-extra textarea')){
            if(el.value.trim()) expand(el);
        }
        for (const key of ['skills','projects']) renderList(key);
        paper.replaceChildren();
        function add(text, style = '', tag = 'div') {
            if (!text) return;
            const node = document.createElement(tag);
            node.textContent = text;
            node.dir = 'auto';
            node.className = style;
            paper.append(node);
        }
        add(value('name'), 'cv-name');
        add(value('headline'), 'cv-role');
        add(['email','phone','city'].map(value).filter(Boolean).join(' | '));
        add(value('website'));
        for (const el of inputs.slice(6)) {
            if (!el.value.trim()) continue;
            add(el.dataset.field, '', 'h3');
            if (el.name === 'projects') {
                for (const project of items('projects')) {
                    const [title, ...details] = projectParts(project);
                    add(title, 'cv-entry');
                    for (const detail of details) {
                        const text = detail.trim().replace(/^[-*•]\s+/u, '');
                        if (text) add('• ' + text, 'cv-detail');
                    }
                }
            } else if (el.name === 'skills') {
                for (const group of value('skills').split(/[;\n]+|[,،][ \t]*(?=[^:,،;\n]{1,45}:)/u)) {
                    const match = group.trim().match(/^([^:,،]{1,45}:)\s*(.+)$/u);
                    if (match) add(match[1], 'cv-entry');
                    add(match ? match[2] : group.trim());
                }
            } else add(el.value.trim());
        }
    }
    form.onsubmit = event => event.preventDefault();
    function button(text,action){
        const btn=document.createElement('button');
        btn.type='button';
        btn.textContent=text;
        btn.onclick=action;
        return btn;
    }
    function expand(el){
        el.hidden=false;
        el.parentElement.querySelector('p').hidden=true;
        el.parentElement.querySelector('button').hidden=true;
    }
    for(const btn of lab.querySelectorAll('.cv-extra button')){
        const el=btn.nextElementSibling;
        btn.onclick=()=>{expand(el);el.focus()};
    }
    function items(key){
        return value(key).split(key==='skills'?/[,;\u060c\n]+/:/\n\s*\n/).map(x=>x.trim()).filter(Boolean);
    }
    function renderList(key){
        const list=items(key);
        get(key).replaceChildren(...list.map((text,i)=>{
            const skill=key==='skills';
            const remove=button(skill?text+' \u00d7':'\u00d7',()=>{
                list.splice(i,1);
                field(key).value=list.join(skill?', ':'\n\n');
                preview();
            });
            remove.setAttribute('aria-label','Remove '+text.split(' - ')[0]);
            if(skill) return remove;
            const card=document.createElement('div');
            const title=document.createElement('strong');
            const [name,...rest]=projectParts(text);
            title.textContent=name;
            card.append(remove,title,rest.join(' '));
            return card;
        }));
    }
    const skillInput=get('new-skill');
    function addSkill(){
        const list=items('skills');
        for(const text of skillInput.value.split(/[,;\u060c]+/).map(s=>s.trim()).filter(Boolean)){
            if(!list.some(s=>s.toLowerCase()===text.toLowerCase())) list.push(text);
        }
        const next=list.join(', ');
        if(next.length>field('skills').maxLength){
            skillInput.setCustomValidity('Skills can contain up to 1000 characters.');
            skillInput.reportValidity();
            return;
        }
        skillInput.value='';
        field('skills').value=next;
        preview();
    }
    skillInput.oninput=()=>skillInput.setCustomValidity('');
    skillInput.onblur=()=>{if(skillInput.value.trim()) addSkill()};
    skillInput.onkeydown=e=>{
        if(!e.isComposing && ['Enter',',','\u060c'].includes(e.key)){e.preventDefault();addSkill()}
    };
    form.oninput = e=>{if(e.target!==skillInput) preview()};
    preview();
    get('project')?.addEventListener('change', e => {
        const project = e.target.value;
        const text = value('projects');
        if (project && !items('projects').includes(project)) {
            const next = [text,project].filter(Boolean).join('\n\n');
            if (next.length <= field('projects').maxLength) field('projects').value = next;
            else alert('Shorten the projects section before adding another project.');
        }
        e.target.value = '';
        preview();
    });

    async function post(url,body) {
        const response = await fetch(url,{method:'POST',body,headers:{'X-CSRF-TOKEN':csrf,Accept:'application/json'}});
        if (!response.ok || response.redirected) {
            const error = await response.json().catch(()=>null);
            throw new Error(error?.message || 'Unable to complete this request. Please try again.');
        }
        return response;
    }

    async function read(file) {
        if (file?.size > 10*1024*1024) {readStatus.textContent='Choose a PDF under 10 MB.';return;}
        const body = file ? new FormData() : new URLSearchParams();
        if (file) body.append('cv',file);
        const controls = lab.querySelectorAll('[data-import],[data-read-current]');
        controls.forEach(el=>el.disabled=true);
        suggestions.replaceChildren();
        get('alternatives').hidden = true;

        readStatus.textContent = 'Reading CV…';
        try {
            const response = await post(lab.dataset.reader,body);
            const {fields} = await response.json();
            let filled = 0;
            for(const input of inputs) {
                const text = fields[input.name]?.trim();
                if (!text || text === input.value.trim()) continue;
                if (!input.value.trim() && text.length <= input.maxLength) {
                    input.value = text;
                    filled++;
                    continue;
                }
                const row = document.createElement('div');
                row.className = 'cv-suggestion';
                const copy = document.createElement('div');
                const label=document.createElement('small');
                label.textContent=input.dataset.field;
                copy.append(label,text);
                row.append(copy);
                if(text.length <= input.maxLength){
                    const use = document.createElement('button');
                    use.type = 'button';
                    use.className = 'btn btn-outline-primary';
                    use.textContent = 'Use ' + input.dataset.field.toLowerCase();
                    use.onclick = () => {input.value=text;row.remove();
                        if (!suggestions.childElementCount) {
                            get('alternatives').hidden = true;
                            readStatus.textContent = 'All suggestions applied. Review your CV before exporting.';
                            suggestions.textContent = 'All suggestions applied.';
                        }
                        get('alternatives').textContent = 'Suggestions (' + suggestions.childElementCount + ')';preview()};
                    row.append(use);
                } else copy.prepend('Too long. Copy the parts you need.\n');
                suggestions.append(row);
            }
            preview();
            get('alternatives').hidden = suggestions.hidden = !suggestions.childElementCount;
            get('alternatives').textContent = 'Suggestions (' + suggestions.childElementCount + ')';
            readStatus.textContent = filled + ' blank fields filled. Check the extracted text before exporting.' + (suggestions.hidden?'':' Open Suggestions to compare.');
        } catch(error) {readStatus.textContent = error.message;}
        finally {controls.forEach(el=>el.disabled=false);}
    }
    get('import').onchange = e => {
        if(e.target.files[0]) read(e.target.files[0]);
        e.target.value='';
    };
    if(get('read-current')){
        get('read-current').onclick=()=>read();
        read();
    }

    async function exportCv(button) {
        if (!form.reportValidity()) return;
        const apply = button === get('approve');
        const sync = get('sync').checked && value('skills');
        if(apply && !confirm('Replace your profile CV with this PDF?' + (sync?' Your profile skills will also be replaced.':'') + ' Previous applications will not change.')) return;
        const body = new URLSearchParams(new FormData(form));
        if(apply){
            body.append('confirmation','1');
            if(sync) body.append('sync_skills','1');
        }
        const controls=lab.querySelectorAll('.cv-tools button');
        controls.forEach(el=>el.disabled=true);
        status.textContent=apply?'Updating profile…':'Preparing download…';
        try {
            const response=await post(apply?lab.dataset.adopt:button.dataset.download,body);
            if(apply){
                status.textContent=(await response.json()).message;
                get('sync').checked=false;
                return;
            }
            const blob=await response.blob();
            const url=URL.createObjectURL(blob);
            const a=document.createElement('a');
            a.href=url;
            a.download='RAMZA-CV.'+button.dataset.format;
            a.click();
            setTimeout(()=>URL.revokeObjectURL(url),30000);
            status.textContent='Download prepared. Your profile CV has not changed.';
        } catch(error) {status.textContent=error.message;}
        finally {controls.forEach(el=>el.disabled=false);}
    }
    for(const button of lab.querySelectorAll('.cv-tools button')) button.onclick=()=>exportCv(button);
})();
