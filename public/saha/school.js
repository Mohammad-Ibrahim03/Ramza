const range=document.querySelector('input')
range.oninput=()=>range.parentNode.style.setProperty('--at',range.value+'%')
const routes=[document.querySelector('#route').textContent,'١٥ دقيقة في المكتبة، ثم ١٠ دقائق لرسم شجرة الساحة، و٥ دقائق لقراءة القصة.','١٠ دقائق للمشي تحت الرواق، ثم ١٥ دقيقة لبناء مجسّم، و٥ دقائق لعرضه.']
const choice=document.querySelector('select')
choice.onchange=()=>document.querySelector('#route').textContent=routes[choice.selectedIndex]
for(const btn of document.querySelectorAll('[data-viewer]')){
 const label=btn.textContent
 let close
 btn.onclick=async()=>{
  if(close){close();close=null;btn.textContent=label;return}
  btn.disabled=true;btn.textContent='لحظة…'
  try{
    const viewer=await import('../js/studio-viewer.js')
    close=await viewer.open(btn)
    btn.textContent='إغلاق العرض'
  }catch(e){console.error(e);btn.textContent='أعد المحاولة'}
  finally{btn.disabled=false}
 }
}
