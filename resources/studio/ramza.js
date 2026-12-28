
import Lenis from 'lenis'
const root=document.documentElement
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches
const story=document.querySelector('.ramza-story')
const host=story.querySelector('.ramza-object')
const destination=story.querySelector('.logo-destination')
const {mount}=await (destination?import('./logo.js'):import('./sculpture.js'))
const button=document.querySelector('[data-pause-story]')
let model, observer, smooth, logoFrame, paused=false
const palette=()=>root.dataset.bsTheme==='light'?'#8956bc':'#b68ae9'
function update(){
    if(destination){
        const slot=destination.getBoundingClientRect()
        const bounds=host.getBoundingClientRect()
        const travelled=Math.max(0,-story.getBoundingClientRect().top)
        // Use the same stable viewport as the sticky canvas, even when browser chrome slides.
        const t=Math.min(1,travelled/Math.max(1,travelled+slot.top+slot.height/2-bounds.height*.59))
        model?.set(t,slot.left-bounds.left+slot.width/2,slot.top-bounds.top+slot.height/2,slot.width)
        return
    }
    const range=story.offsetHeight-host.clientHeight
    const t=Math.min(1,Math.max(0,-story.getBoundingClientRect().top/Math.max(1,range)))
    model?.set(reduced||paused?0:t*.71)
    host.style.visibility=(reduced||paused)&&t>.45?'hidden':''
}
function start(){
    if(!reduced&&!paused){
        smooth=new Lenis({autoRaf:!destination,lerp:.13,prevent:el=>el.matches('dialog,[popover],.nav-links,textarea,[data-lenis-prevent]')})
    }
    if(!navigator.connection?.saveData && !(destination&&(reduced||paused))){
        try{
            model=mount(host,reduced||paused,palette)
            story.classList.add('has-object')
        }catch{host.replaceChildren();story.classList.remove('has-object')}
    }
    update()
    if(destination && smooth){
        // Advance the scroll, measure the slot and draw before the same paint.
        smooth.on('scroll',update)
        function tick(now){
            smooth.raf(now)
            model?.tick(now)
            logoFrame=requestAnimationFrame(tick)
        }
        logoFrame=requestAnimationFrame(tick)
    }
}
if(button)button.onclick=()=>{
    paused=!paused
    button.setAttribute('aria-pressed',String(paused))
    button.setAttribute('aria-label',paused?'Resume animation':'Pause animation')
    button.textContent=paused?'▶':'Ⅱ'
    story.classList.toggle('paused',paused)
    button.closest('.craft-ticker').classList.toggle('paused',paused)
    cancelAnimationFrame(logoFrame)
    smooth?.destroy()
    smooth=null
    model?.dispose()
    model=null
    story.classList.remove("has-object")
    start()
}
start()
observer=new MutationObserver(()=>model?.refresh())
observer.observe(root,{attributes:true,attributeFilter:['data-bs-theme']})
if(!destination)window.addEventListener('scroll',update,{passive:true})
window.addEventListener('resize',update)

const deck=document.querySelector('.people-deck')
if(deck){
    const panels=[...deck.querySelectorAll('.people-panel')]
    const wide=matchMedia('(min-width: 992px)')
    function expand(panel){
        if(panel.hasAttribute('data-active'))return
        const before=panel.getBoundingClientRect().top
        for(const item of panels){
            const active=item===panel
            item.toggleAttribute('data-active',active)
            item.querySelector('[data-medium]').setAttribute('aria-expanded',String(active))
            item.querySelector('.people-body').inert=!active
        }
        if(!wide.matches && before>innerHeight*.45){
            const top=deck.closest('section').getBoundingClientRect().top+scrollY-76
            if(smooth)smooth.scrollTo(top)
            else window.scrollTo(0,top)
        }
    }
    for(const panel of panels){
        const trigger=panel.querySelector('[data-medium]')
        trigger.onclick=()=>expand(panel)
        let timer
        panel.onpointerenter=e=>{
            if(wide.matches&&e.pointerType==='mouse'&&!deck.querySelector(':focus-visible')){
                timer=setTimeout(()=>expand(panel),130)
            }
        }
        panel.onpointerleave=()=>clearTimeout(timer)
        const more=panel.querySelector('.people-more')
        const original=more.href
        panel.querySelector('.skill-tags').onclick=e=>{
            const button=e.target.closest('[data-skill]')
            if(!button)return
            const id=button.dataset.skill
            for(const tag of panel.querySelectorAll('[data-skill]'))tag.setAttribute('aria-pressed',String(tag===button))
            for(const card of panel.querySelectorAll('[data-skills]')){
                card.hidden=!!id&&!card.dataset.skills.split(' ').includes(id)
            }
            panel.querySelector('.portrait-row').scrollLeft=0
            const url=new URL(original)
            if(id)url.searchParams.set('description',button.textContent.trim())
            more.href=url.href
        }
    }
}
const demo=document.querySelector('#collaboration')
if(demo){
    const form=demo.querySelector('form')
    const field=form.elements.description
    const days=form.elements.deadline_days
    const search=form.querySelector('button')
    const pointer=demo.querySelector('.demo-pointer')
    const box=demo.querySelector('.directory-filters')
    form.reset()
    let visible=false, frame, last=0, elapsed=0
    function position(){
        const bounds=box.getBoundingClientRect()
        const rect=search.getBoundingClientRect()
        pointer.style.left=rect.left-bounds.left+rect.width*.68+'px'
        pointer.style.top=rect.top-bounds.top+rect.height*.56+'px'
    }
    new ResizeObserver(position).observe(box)
    function render(t){
        const value=demo.dataset.brief.slice(0,Math.ceil(t/2200*demo.dataset.brief.length))
        if(field.value!==value)field.value=value
        days.value=t<2400?'':t<2650?'1':demo.dataset.days
        demo.dataset.step=t<2300?'brief':t<3000?'days':t<3650?'point':t<3890?'press':'results'
    }
    function draw(now){
        if(last)elapsed=(elapsed+Math.min(100,now-last))%10000
        last=now
        render(elapsed*.6)
        frame=requestAnimationFrame(draw)
    }
    function sync(){
        cancelAnimationFrame(frame)
        last=0
        if(visible&&!reduced&&!document.hidden)frame=requestAnimationFrame(draw)
    }
    render(reduced?5000:0)
    document.addEventListener('visibilitychange',sync)
    new IntersectionObserver(([entry])=>{
        visible=entry.isIntersecting
        if(!visible&&!reduced){elapsed=0;render(0)}
        sync()
    },{threshold:.72,rootMargin:'-75px 0px 0px'}).observe(box.parentElement)
    const belt=document.querySelector('.review-belt')
    if(belt){
        const windowEl=belt.parentElement
        if(!reduced){
            const copy=belt.cloneNode(true)
            copy.setAttribute('aria-hidden','true')
            for(const link of copy.querySelectorAll('a'))link.tabIndex=-1
            belt.after(copy)
            let frameId,previous,position=0,inView=false,touching=false
            function move(now){
                const width=belt.offsetWidth
                position=(position+Math.min(80,now-previous)*.035)%width
                windowEl.scrollLeft=position
                previous=now
                frameId=requestAnimationFrame(move)
            }
            function syncReviews(){
                cancelAnimationFrame(frameId)
                if(!inView||touching||document.hidden||windowEl.matches(':hover,:focus-within'))return
                previous=performance.now()
                position=windowEl.scrollLeft
                frameId=requestAnimationFrame(move)
            }
            new IntersectionObserver(([entry])=>{
                inView=entry.isIntersecting
                syncReviews()
            }).observe(windowEl)
            windowEl.addEventListener('pointerdown',()=>{touching=true;syncReviews()})
            for(const event of ['pointerup','pointercancel','pointerleave']){
                windowEl.addEventListener(event,()=>{touching=false;syncReviews()})
            }
            for(const event of ['mouseenter','mouseleave','focusin','focusout']){
                windowEl.addEventListener(event,()=>requestAnimationFrame(syncReviews))
            }
            document.addEventListener('visibilitychange',syncReviews)
        }
    }
    const journey=document.querySelector('.order-story')
    const parcel=journey.querySelector('.parcel')
    const steps=[...journey.querySelectorAll('.order-step')]
    const paper=parcel.querySelector('.plane')
    const folds=[...paper.querySelectorAll('polygon')]
    // Four connected facets share the nose as the flat sheet folds into a plane.
    const sheet=[[117,22],[3,22],[3,60],[3,98],[117,98]]
    const face=paper.querySelector(".letter-face")
    const dart=[[5,19],[35,54],[34,84],[53,71],[7,103]]
    const ease=t=>t*t*(3-2*t)
    const unit=t=>Math.min(1,Math.max(0,t))
    let previous=scrollY, direction=1, angle=-22
    function foldPaper(fold,heading,bank){
        const points=sheet.map(([x,y],i)=>
            [x+(dart[i][0]-x)*fold,y+(dart[i][1]-y)*fold].join(','))
        const nose=[117,60].join(',')
        folds.forEach((piece,i)=>{
            piece.setAttribute('points',[points[i],nose,points[i+1]].join(' '))
        })
        angle+=((heading-angle)%360+540)%360-180
        paper.style.transform='perspective(600px) rotate('+angle+'deg) rotateX('+bank+'deg)'
        face.style.opacity=1-unit(fold*3)
        paper.style.filter='drop-shadow(0 9px 10px #51288a32)'
    }
    function fly(){
        const focus=(innerHeight+80)/2
        const centers=steps.map(step=>{
            const rect=step.getBoundingClientRect()
            return rect.top+rect.height/2
        })
        const next=centers.findIndex(y=>y>focus)
        const progress=next<0?steps.length-1:next===0?0:
            next-1+(focus-centers[next-1])/(centers[next]-centers[next-1])
        const part=Math.round(progress)
        const travel=Math.abs(progress-part)*2
        if(Math.abs(scrollY-previous)>2){
            direction=Math.sign(scrollY-previous)
            previous=scrollY
        }
        const moving=!reduced&&travel>.32
        const stage=moving?'plane':['plane','contract','cash','delivery'][part]
        if(parcel.dataset.stage!==stage) parcel.dataset.stage=stage
        parcel.dataset.part=String(part)
        const mobile=innerWidth<=760
        const leg=Math.min(2,Math.floor(progress))
        const sign=leg%2===0?1:-1
        const t=reduced?Number(part>leg):ease(unit((progress-leg-.23)/.54))
        const span=mobile?0:steps[0].offsetWidth*.26
        const arc=mobile?19:Math.min(68,innerHeight*.08)
        const shift=sign*(span*(1-2*t)+(mobile?42*Math.sin(Math.PI*t):0))
        const rise=-arc*Math.sin(2*Math.PI*t)
        const dx=sign*(mobile?42*Math.PI*Math.cos(Math.PI*t):-2*span)
        const dy=(mobile?105:50)-2*Math.PI*arc*Math.cos(2*Math.PI*t)
        const heading=Math.atan2(dy*direction,dx*direction)*180/Math.PI
        const fold=reduced?0:ease(unit((travel-(part===0?.12:.32))/.32))
        const amount=reduced?0:ease(unit((travel-.12)/.27))
        const scale=part===0?.82-.42*amount:1-.60*amount
        parcel.style.transform='translate('+shift+'px,'+rise+'px) scale('+scale+')'
        if(stage==='plane'){
            foldPaper(fold,moving?heading:-6,sign*28*Math.sin(Math.PI*t))
        }
        parcel.style.setProperty('--crease',amount)
        steps.forEach((step,i)=>step.classList.toggle('arrived',part===i&&!moving))
    }
    fly()
    window.addEventListener('scroll',fly,{passive:true})
    window.addEventListener('resize',fly)
}
