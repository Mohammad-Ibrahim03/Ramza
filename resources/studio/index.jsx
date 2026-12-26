import React, {useEffect, useRef, useState} from 'react'
import {createRoot} from 'react-dom/client'
import gsap from 'gsap'
import {ScrollTrigger} from 'gsap/ScrollTrigger'
import Lenis from 'lenis'

gsap.registerPlugin(ScrollTrigger)
const root = document.querySelector('#studio')
const {entry,label,contact} = root.dataset
const work = [
  ['architecture','3D visualization','Walk through a space before it’s built.'],
  ['ibrahim-editing','Film editing','Find the cut that changes the story.'],
  ['coffee','Brand design','Give a new identity its first shelf.'],
  ['editorial','Art direction','Turn a campaign into a visual language.']
]
const steps = [
  ['Find your match','Describe the work. Compare portfolios and reviews for free.'],
  ['Agree on a proposal','Set the price, file formats, revisions and deadline together.'],
  ['Start with 50%','Follow the work and review a preview before paying the balance.'],
  ['Take delivery','Download your files and flag any issues within 24 hours.']
]
const match = name => '/talent?description='+encodeURIComponent(name)
const media = image => '/demo-media/'+image+'.webp'

function Header(){
  const dialog = useRef()
  return <header className="absolute inset-x-0 top-0 z-20 flex items-center justify-between">
    <a href="/" className="wordmark">RAMZA</a>
    <nav className="hidden md:flex gap-8"><a href="#process">How it works</a><a href="#disciplines">Disciplines</a><a href="/join">Join as a creative</a></nav>
    <div className="flex items-center gap-4"><a className="pill" href="/talent">Find talent ↗</a>
    <button aria-label="Open navigation" className="hamburger" onClick={()=>dialog.current.showModal()}><i/><i/></button></div>
    <dialog ref={dialog} data-lenis-prevent onCancel={e=>e.preventDefault()}>
      <button aria-label="Close navigation" onClick={()=>dialog.current.close()}>×</button>
      {[[entry,label],['#process','How it works'],['#disciplines','Disciplines'],['#brief','Project brief'],['/join','Join as a creative'],['/about','About RAMZA']].map(([href,text])=><a key={href} href={href} onClick={()=>dialog.current.close()}>{text}</a>)}
    </dialog>
  </header>
}
function Strip(){
  const [paused,setPaused] = useState(false)
  return <div className="strip" aria-label="Creative disciplines">
    <div className="track" style={{animationPlayState:paused?'paused':undefined}}>
      {[0,1].map(copy=><div key={copy} aria-hidden={!!copy}>{work.map(([image,title])=><span key={title}><img alt="" src={media(image)}/>{title} <b>✳</b></span>)}</div>)}
    </div>
    <button aria-label={paused?'Play ticker':'Pause ticker'} onClick={()=>setPaused(!paused)}>{paused?'▶':'Ⅱ'}</button>
  </div>
}
function Enquiry(){
  function compose(event){
    event.preventDefault()
    const fields=new FormData(event.currentTarget)
    const body=fields.get('message')+'\n\n'+fields.get('sender')+'\n'+fields.get('reply')
    if(contact){
      location.href='mailto:'+contact+'?subject=RAMZA%20enquiry&body='+encodeURIComponent(body)
      return
    }
    const link=document.createElement('a')
    link.href=URL.createObjectURL(new Blob([body],{type:'text/plain;charset=utf-8'}))
    link.download='RAMZA-enquiry.txt'
    link.click()
    setTimeout(()=>URL.revokeObjectURL(link.href),2000)
  }
  return <form onSubmit={compose}>
    <label>Your name<input required name="sender" autoComplete="name" maxLength={100}/></label>
    <label>Email<input type="email" required name="reply" autoComplete="email" maxLength={200}/></label>
    <label>Message<textarea required name="message" maxLength={800} rows="3"/></label>
    <label className="consent"><input type="checkbox" required/>Include my contact details in this draft.</label>
    <button className="pill">{contact?'Open email draft ↗':'Download draft ↓'}</button>
    <p>{contact?'Review the draft in your email app before sending.':'Preview only. Your draft stays on this device. Nothing is sent.'}</p>
  </form>
}
function Brief(){
  const [enquiry,setEnquiry]=useState(false)
  const [draft,setDraft] = useState('')
  return <section id="brief" className="wrap grid gap-12 md:grid-cols-2">
    <div><small>Project enquiry</small><h2>Tell us<br/>your idea.</h2><em>Start with a sentence.</em></div>
    <div>
    <div className="switcher flex gap-6 mb-8">
      <button aria-pressed={!enquiry} onClick={()=>setEnquiry(false)}>Find talent</button>
      <button aria-pressed={enquiry} onClick={()=>setEnquiry(true)}>Contact RAMZA</button>
    </div>
    <div hidden={!enquiry}><Enquiry/></div>
    <div hidden={enquiry}><form action="/talent">
      <label>What would you like to make?<textarea required rows="2" name="description" value={draft} onChange={e=>setDraft(e.target.value)} maxLength={3000} placeholder="A 30-second film for a new collection…"/></label>
      <label>Timeline in days <span>(optional)</span><input name="deadline_days" type="number" min="1" max="365" placeholder="14"/></label>
      <label className="consent"><input type="checkbox" required/>Use this brief to find talent. Leave out private details.</label>
      <button className="pill">See my matches ↗</button>
      <p>Review your matches first. No message is sent.</p>
    </form></div></div>
  </section>
}
function App(){
  useEffect(()=>{
    const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches
    const scene=document.querySelector('.scene')
    const motion={progress:0}
    let lenis, model, disposed=false
    const tick=t=>lenis.raf(t*1000)
    if(!reduced){
      lenis=new Lenis({anchors:true,lerp:.105,smoothWheel:true})
      lenis.on('scroll',ScrollTrigger.update)
      gsap.ticker.add(tick)
    }
    const context=gsap.context(()=>{
      if(reduced)return
      function syncScene(trigger) {
        motion.progress=trigger.progress
        model?.set(motion.progress)
      }
      ScrollTrigger.create({trigger:'.story',start:'top top',end:'bottom bottom',
        onRefresh:syncScene,onUpdate:syncScene})
      for(const section of document.querySelectorAll('[data-reveal]')){
        gsap.from(section.classList.contains('philosophy')?section.querySelectorAll('small, h2 span, em'):section.children,{y:32,opacity:0,stagger:.11,duration:.85,ease:'power3.out',
          scrollTrigger:{trigger:section,start:'top 92%',once:true}})
      }
      gsap.utils.toArray('.crop').forEach(el=>gsap.from(el,{clipPath:'inset(0 0 25% 0)',scale:.96,
        scrollTrigger:{trigger:el,start:'top 98%',end:'top 58%',scrub:.45}}))
      gsap.fromTo('.statement img',{yPercent:-7},{yPercent:7,ease:'none',scrollTrigger:{trigger:'.statement',scrub:true}})
      gsap.to('.sky',{yPercent:10,ease:'none',scrollTrigger:{trigger:'.hero',start:'top top',end:'bottom top',scrub:true}})
    })
    if(!navigator.connection?.saveData){
      import('./sculpture.js').then(({mount})=>{
        if(!disposed){model=mount(scene,reduced);model.set(motion.progress)}
      }).catch(()=>scene.remove())
    }
    return ()=>{disposed=true;model?.dispose();context.revert();gsap.ticker.remove(tick);lenis?.destroy()}
  },[])
  return <>
    <Header/>
    <main>
      <div className="story">
        <div className="scene" aria-hidden="true"/>
        <section className="hero">
          <div className="sky"/>
          <div className="headline" data-reveal>
            <small>Independent talent &nbsp; / &nbsp; Amman, Jordan</small>
            <h1>Hire Jordan’s<br/>creatives</h1>
            <em>Find the right hands for your next idea.</em>
            <a className="arrow" href="#brief">Tell us your idea <span>↘</span></a>
          </div>
          <div className="edge"><a href="#process">↓ &nbsp; Discover the process</a><span>01 &nbsp; / &nbsp; The brief</span></div>
        </section>
        <Strip/>
        <section id="process" className="wrap">
          <div className="philosophy" data-reveal>
            <small>02 &nbsp; / &nbsp; The collaboration</small>
            <h2><span>One brief.</span><span>Many ways</span><span>to make it.</span></h2>
            <em>A filmmaker sees a sequence. A designer sees a shape. You choose whose eye fits your idea.</em>
          </div>
          <ol className="grid sm:grid-cols-2 lg:grid-cols-4" data-reveal>{steps.map(([title,body],i)=><li key={title}><small>0{i+1}</small><h3>{title}</h3><p>{body}</p></li>)}</ol>
        </section>
      </div>
      <section className="wrap" id="disciplines">
        <small>03 &nbsp; / &nbsp; Disciplines</small><h2>Find your craft.</h2>
        <div className="grid gap-x-5 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
          {work.map(([image,title,copy],i)=><a className="card" key={title} href={match(title)}>
            <div className="crop"><img loading="lazy" src={media(image)} alt=""/></div>
            <small>0{i+1} &nbsp; / &nbsp; {title} ↗</small><p>{copy}</p></a>)}
        </div>
      </section>
      <section className="statement"><img loading="lazy" src={media('interior')} alt=""/><h2>Made in Jordan.<br/><em>Seen everywhere.</em></h2></section>
      <Brief/>
    </main>
    <footer className="flex flex-wrap items-center gap-6"><a className="wordmark mr-auto" href="/">RAMZA</a>
      <a href="/about">About</a><a href="/terms">Terms</a><a href={contact?'mailto:'+contact:entry}>{contact?'Contact us':label}</a><a href="#studio">Back to top ↑</a>
    </footer>
  </>
}
createRoot(root).render(<App/>)
