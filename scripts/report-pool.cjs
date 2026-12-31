// Summarise isolated runs. Requests include only synthetic identifiers and timing data.
const assert = require('node:assert/strict');
const reports = [];
for (const name of ['bootBefore', 'bootRoutes', 'bootAfter', 'bootSix']) {
    const {requests, uploads, access} = require('../docs/' + name + '.json').rounds[0];
    assert.equal(access, 404);
    assert.equal(requests.length, 300);
    assert(requests.every(row => row.correct && row.status === 200));
    for (const wave of [2,3,4]) {
        const burst = requests.filter(row => row.wave === wave);
        assert.equal(new Set(burst.map(row => row.ip)).size, 100);
        assert.equal(new Set(burst.map(row => row.user)).size, 100);
    }
    for (const route of ['search', 'browse']) {
        const rows = requests.filter(row => row.route === route);
        const percentile = (get, q = .5) => {
            const sorted = rows.map(get).sort((a,b) => a-b);
            const i = q * (sorted.length-1);
            const fraction = i % 1;
            return +(sorted[Math.floor(i)]*(1-fraction)+sorted[Math.ceil(i)]*fraction).toFixed(1);
        };
        const [queries,sql,view,boot] = [0,1,2,3].map(i => percentile(row => Number(row.metrics.split(',')[i])));
        reports.push({name,route,queries,sql,view,boot,wait:percentile(row => row.lane+row.wait),
            p50:percentile(row => row.ms),p95:percentile(row => row.ms,.95),
            within333:rows.filter(row => row.ms <= 333).length});
    }
    console.log(name,uploads.map(upload => upload.stages.at(-1)));
}
console.table(reports);
