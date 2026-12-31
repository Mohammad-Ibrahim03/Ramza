import { spawn, spawnSync } from 'node:child_process';
import { existsSync, readFileSync, writeFileSync, rmSync } from 'node:fs';
import { setTimeout as wait } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

process.chdir(fileURLToPath(new URL('../', import.meta.url)));
const base = 'http://127.0.0.1:8136';
const lock = 'storage/framework/ramza-local.pid';
const children = [];
let stopping = false;

function stop(code) {
    if (stopping) return;
    stopping = true;
    for (const child of children) if (child.exitCode === null) child.kill();
    process.exitCode = code;
}

function run(...args) {
    const child = spawn('php', ['artisan', ...args], {
        windowsHide: true, stdio: ['ignore', 'inherit', 'inherit'],
        env: { ...process.env, APP_URL: base },
    });
    children.push(child);
    child.once('error', error => { console.error(error.message); stop(1); });
    child.once('exit', () => {
        if (stopping) return;
        console.error('Stopped unexpectedly:', args[0]);
        stop(1);
    });
}

async function ready() {
    try {
        const response = await fetch(base + '/', {redirect: 'error', signal: AbortSignal.timeout(6000)});
        return response.ok && (await response.text()).includes('logo-story');
    } catch { return false; }
}

async function start() {
    if (!existsSync('vendor/autoload.php') || !existsSync('.env') || existsSync('bootstrap/cache/config.php')) {
        throw Error('Check dependencies, .env and local config cache. See README.md.');
    }
    const check = spawnSync('php', ['-r', `
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
        if (!$app->environment('local')) exit(1);
        DB::select('SELECT 1');
        if (config('queue.default') === 'database' && !Schema::hasTable('jobs')) exit(2);
        echo config('queue.default');
    `], {encoding: 'utf8', windowsHide: true});
    if (check.status !== 0) throw Error('Check PHP, APP_ENV=local and XAMPP MySQL. No services started.');
    const queue = check.stdout.trim();
    console.log('Local database ready. Queue:', queue);
    const running = await ready();
    if (process.argv.includes('--check')) {
        console.log(running ? 'RAMZA already running.' : 'RAMZA will start on port 8136.');
        return;
    }
    if (existsSync(lock)) {
        const pid = Number(readFileSync(lock, 'utf8'));
        try { process.kill(pid, 0); }
        catch (error) {
            if (error.code === 'ESRCH') rmSync(lock);
        }
    }
    writeFileSync(lock, String(process.pid), { flag: 'wx' });
    process.on('exit', () => rmSync(lock, { force: true }));
    for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => stop(0));
    if (!running) {
        run('serve');
        let started = false;
        for (let i = 0; i < 25 && !stopping; i++) {
            await wait(500);
            if (await ready()) { started = true; break; }
        }
        if (!started || stopping) throw Error('Could not start RAMZA on port 8136.');
    } else console.log('Reusing the existing RAMZA web server.');
    if (process.env.RAMZA_LEGACY_POOL === '1' || !existsSync('storage/app/private/octane-local/rr.exe')) {
        run('schedule:work');
        if (queue === 'database') run('queue:work', '--sleep=1', '--tries=1', '--timeout=60');
    }
    console.log('RAMZA', base, '| Keep this window open. Press Ctrl+C to stop.');
}

start().catch(error => {
    console.error(error.code === 'EEXIST' ? 'RAMZA launcher is already running.' : error.message);
    stop(1);
});
