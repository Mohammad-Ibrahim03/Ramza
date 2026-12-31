// Read only synthetic QA reports. No tokens or login credentials are required.
const assert = require('node:assert/strict');
const results = [];
for (const name of ['poolControl', 'poolOct', 'poolReuse', 'poolPatched', 'poolClean']) {
    const data = require('../docs/' + name + '.json');
    const {requests, uploads, access, stats} = data.rounds[0];
    assert.equal(access, 404);
    assert.deepEqual(stats, data.initial.map((v,i) => i === 1 ? v + 3 : v));
    assert.equal(requests.length, 300);
    assert(requests.every(row => row.correct && row.status === 200 && row.csrf));
    assert.equal(uploads.length, 3);
    assert(uploads.every(row => row.status === 202 && row.stages.at(-1)[0] === 'done'));
    for (const wave of [2,3,4]) {
        const burst = requests.filter(row => row.wave === wave);
        assert.equal(new Set(burst.map(row => row.ip)).size, 100);
        assert.equal(new Set(burst.map(row => row.user)).size, 100);
    }
    const percentile = (rows, key = 'ms', q = .5) => {
        const sorted = rows.map(row => row[key]).sort((a,b) => a-b);
        const i = q * (sorted.length-1);
        return +(sorted[Math.floor(i)]*(1-i%1)+sorted[Math.ceil(i)]*(i%1)).toFixed(1);
    };
    const search = requests.filter(x => x.route === 'search');
    results.push({name,search:percentile(search), account:percentile(requests.filter(x => x.route === 'browse')),
        median:percentile(requests), p95:percentile(requests,'ms',.95), queue:percentile(requests,'lane'),
        within333:requests.filter(x => x.ms<=333).length, searchWithin333:search.filter(x=>x.ms<=333).length,
        lastDeliveryMs:Math.max(...uploads.map(x => x.stages.at(-1)[1]))});
}
console.table(results);
for (const name of ['octane-first-memory', 'octane-memory']) {
    const rows = require('../docs/' + name + '.json');
    assert(rows.every(r=>r.errors===0));
    console.log(name, {reads:rows.length*100, elapsedMs:rows.at(-1).elapsed,
        workers:new Set(rows.flatMap(r => Object.keys(r.workers))).size,
        peakSampleMiB:Math.max(...rows.flatMap(r => Object.values(r.workers)))/1048576});
}
