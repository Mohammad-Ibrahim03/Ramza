// Offline analysis only. No service credentials, network requests or writes to the app.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const dir = path.resolve(__dirname, '../docs');
const read = file => fs.readFileSync(path.join(dir, file), 'utf8').trim();
const json = file => JSON.parse(read(file + '.json'));
function distribution(values) {
    assert(values.length && values.every(Number.isFinite));
    const v = [...values].sort((a,b) => a-b);
    const mid = v.length / 2;
    return { median: (v[Math.ceil(mid)-1] + v[Math.floor(mid)]) / 2,
        p95: v[Math.ceil(v.length * 0.95)-1], max: v.at(-1) };
}
function latency(rows) {
    return {count: rows.length, ...distribution(rows.map(r => r.ms)),
        within333: rows.filter(r => r.ms <= 333).length};
}
const trials = {}, groups = {A: [], B: []};
for (const name of ['A','B','B2','A2','A3','B3']) {
    const data = json('unifiedFlight' + name);
    const {requests, uploads, stats, access} = data.rounds[0];
    assert.deepEqual(data.bytes, Array(3).fill(20196792));
    assert.equal(access, 404);
    assert.deepEqual(stats, data.initial.map((n,i) => i === 1 ? n+3 : n));
    assert.equal(uploads.length, 3);
    assert(uploads.every(r => r.status === 202 && r.stages.at(-1)[0] === 'done'));
    assert.equal(requests.length, 300);
    assert(requests.every(r => r.status === 200 && r.correct && r.csrf));
    const waves = [2,3,4].map(w => {
        const batch = requests.filter(r => r.wave === w);
        assert.equal(batch.length, 100);
        assert.equal(new Set(batch.map(r => r.ip)).size, 100);
        assert.equal(new Set(batch.map(r => r.user)).size, 100);
        assert.equal(batch.filter(r => r.route === 'search').length, 50);
        const start = batch.map(r => r.at);
        return {...latency(batch), startSpreadMs: Math.max(...start)-Math.min(...start)};
    });
    trials[name] = {...latency(requests), waves,
        lastDoneObservedMs: Math.max(...uploads.map(r => r.stages.at(-1)[1]))};
    groups[name[0]].push(...requests);
}
const pooled = {};
for (const [group, rows] of Object.entries(groups)) {
    pooled[group] = {...latency(rows),
        search: latency(rows.filter(r => r.route === 'search')),
        account: latency(rows.filter(r => r.route === 'browse')),
        proxyQueueMs: distribution(rows.map(r => r.lane)),
        appMs: distribution(rows.map(r => r.php)),
        upstreamOverheadMs: distribution(rows.map(r => r.wait))};
}
const samples = read('octane-final-soak.jsonl').split(/\r?\n/).map(line => JSON.parse(line));
const end = samples.at(-1);
let active = 0;
for (const [idx, row] of samples.entries()) {
    assert.equal(row.j, idx);
    assert.equal(row.parallel, idx % 10 === 9 ? 100 : 10);
    if (row.gap <= 30000) active += row.gap;
    assert.equal(row.active, active);
}
const soak = {firstSample: samples[0].at, lastSample: end.at, activeMs: active,
    interruptions: end.interruptions, elapsedMs: end.elapsed, rounds: samples.length,
    reads: samples.length*100, errors: samples.reduce((a,r) => a+r.errors,0),
    identityOrContentFailures: samples.reduce((a,r) => a+r.wrong,0),
    workerPidsObserved: new Set(samples.flatMap(r => Object.keys(r.workers))).size,
    highestReportedPhpHeapBytes: Math.max(...samples.map(r => Math.max(0,...Object.values(r.workers))))};
soak.passedTwoHours = active >= 7200000 && !soak.interruptions && !soak.errors && !soak.identityOrContentFailures;
for (const n of [10,100]) {
    const waves = samples.filter(row => row.parallel === n);
    const complete = waves.filter(row => Number.isFinite(row.p50) && Number.isFinite(row.p95));
    soak['parallel'+n] = {rounds: waves.length, measuredRounds: complete.length,
        perRoundP50Ms: complete.length ? distribution(complete.map(r => r.p50)) : null,
        perRoundP95Ms: complete.length ? distribution(complete.map(r => r.p95)) : null};
}
console.log(JSON.stringify({pooled,soak}, null, 2));
if (process.argv.includes('--save')) {
    assert(active >= 7200000, 'Refusing to publish a partial two-hour run');
    fs.writeFileSync(path.join(dir,'octane-validation.json'),
        JSON.stringify({trials,pooled,soak},null,2)+'\n');
}
