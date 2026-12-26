// One-shot, read-only demo smoke check. Exit 1 lets a local runner flag failures.
import { performance } from 'node:perf_hooks';

const port = Number(process.argv[2] ?? 8136);
if (!Number.isInteger(port) || port < 1 || port > 65535) throw Error('Invalid port');
const base = 'http://127.0.0.1:' + port;
const checks = [
    ['/up', 200, 'text/html'],
    ['/', 200, 'text/html'],
    ['/landing/reels/mielle', 206, 'video/webm'],
];

for (const [path, status, type] of checks) {
    const start = performance.now();
    try {
        const response = await fetch(base + path, {
            headers: status === 206 ? { Range: 'bytes=0-63' } : {},
            redirect: 'error',
            signal: AbortSignal.timeout(10000),
        });
        const body = await response.text();
        if (response.status !== status || !response.headers.get('content-type')?.startsWith(type)) {
            throw Error('Unexpected response ' + response.status);
        }
        if (path === '/' && (!body.includes('logo-story') || !body.includes('/demo-media/mielle.jpg') || body.includes('shaping-clay'))) {
            throw Error('Unexpected reel selection');
        }
        console.log('OK', path, Math.round(performance.now() - start), 'ms');
    } catch (error) {
        console.error('FAIL', path, error.message);
        process.exitCode = 1;
    }
}
