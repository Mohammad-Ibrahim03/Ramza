const clock = seconds => Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0');

document.addEventListener('play', event => {
    if (!event.target.matches('.case-story audio,.case-story video')) return;
    document.querySelectorAll('.case-story audio,.case-story video').forEach(media => {
        if (media !== event.target && !media.paused) media.pause();
    });
}, true);

for (const stage of document.querySelectorAll('.film-stage')) {
    const video = stage.querySelector('video');
    const button = stage.querySelector('button');
    button.hidden = false;
    button.onclick = () => video.play().catch(() => { button.hidden = true; });
    video.onplay = () => { button.hidden = true; };
    video.onended = () => { button.hidden = false; };
}

async function waveform(audio, count) {
    if (audio.duration > 300 || navigator.connection?.saveData) return;
    const response = await fetch(audio.currentSrc);
    if (!response.ok || Number(response.headers.get('content-length')) > 16000000) return;
    const buffer = await new OfflineAudioContext(1,1,8000).decodeAudioData(await response.arrayBuffer());
    const samples = buffer.getChannelData(0);
    const step = samples.length / count;
    const peaks = Array.from({length:count}, (_,i) => {
        let peak = 0;
        for(let j=Math.floor(i*step);j<Math.floor((i+1)*step);j++) peak=Math.max(peak,Math.abs(samples[j]));
        return peak;
    });
    const max = Math.max(.001,...peaks);
    return peaks.map(peak => peak/max);
}

for (const card of document.querySelectorAll('.track-card')) {
    const audio = card.querySelector('audio');
    const player = card.querySelector('.track-player');
    const button = player.querySelector('button');
    const seek = player.querySelector('input');
    const canvas = player.querySelector('canvas');
    const ctx = canvas.getContext('2d');
    const time = card.querySelector('[data-clock]');
    const count = card.closest('.single-track') ? 72 : 56;
    let peaks;
    function paint() {
        const ratio = audio.currentTime/audio.duration || 0;
        seek.value = ratio*1000;
        time.textContent = clock(audio.currentTime);
        seek.setAttribute('aria-valuetext', time.textContent+' of '+clock(audio.duration));
        const step = canvas.width/count;
        ctx.clearRect(0,0,canvas.width,120);
        ctx.lineWidth = step*.58;
        ctx.lineCap = 'round';
        const light = card.closest('[data-bs-theme]')?.dataset.bsTheme === 'light';
        const active = light ? '#54208e' : '#efd9ff';
        const remaining = light ? '#d8c9eb' : '#65537e';
        for(let i=0;i<count;i++){
            const h = peaks ? 3+48*peaks[i] : 4;
            ctx.strokeStyle = i/count < ratio ? active : remaining;
            ctx.beginPath();
            ctx.moveTo((i+.5)*step,60-h);
            ctx.lineTo((i+.5)*step,60+h);
            ctx.stroke();
        }
    }
    function sync(){
        button.textContent = audio.paused ? '\u25b6' : '\u275a\u275a';
        button.setAttribute('aria-label',(audio.paused?'Play ':'Pause ')+button.dataset.name);
    }
    function fallback(){
        player.hidden = true;
        audio.hidden = false;
    }
    function loadPeaks(){
        waveform(audio,count).then(data=>{peaks=data;paint()}).catch(()=>{}); // Seeking still works without peaks.
    }
    function init(){
        if (!Number.isFinite(audio.duration) || !audio.duration || !ctx || !player.hidden) return;
        card.querySelectorAll('[data-duration]').forEach(el => el.textContent=clock(audio.duration));
        audio.hidden=true;
        player.hidden=false;
        sync();
        paint();
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(entries => {
                if (!entries.some(entry => entry.isIntersecting)) return;
                observer.disconnect();
                loadPeaks();
            }, {rootMargin:'300px'});
            observer.observe(card);
        } else loadPeaks();
    }
    audio.onloadedmetadata=init;
    audio.onerror=fallback;
    audio.onplay=audio.onpause=sync;
    const theme = card.closest('[data-bs-theme]') ?? document.documentElement;
    new MutationObserver(() => { if (!player.hidden) paint(); })
        .observe(theme, {attributes:true, attributeFilter:['data-bs-theme']});
    audio.ontimeupdate=paint;
    button.onclick=()=>audio.paused ? audio.play().catch(fallback) : audio.pause();
    seek.oninput=()=>{audio.currentTime=audio.duration*seek.value/1000;paint()};
    if(audio.readyState>=1) init();
}
