const mode = document.querySelector('#mode');
function setTheme(light) {
    document.documentElement.classList.toggle('light',light);
    mode.textContent = light ? '☾' : '☼';
}
try { setTheme(localStorage.getItem('ramza.theme') === 'light'); } catch {}
mode.onclick = () => setTheme(!document.documentElement.classList.contains('light'));
const video = document.querySelector('video');
const play = document.querySelector('#play');
video.controls = false;
play.onclick = () => {
    video.controls = true;
    video.classList.add('started');
    play.hidden = true;
    video.play().catch(() => { play.hidden = false; video.classList.remove('started'); });
};
