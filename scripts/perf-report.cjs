const assert = require('node:assert/strict');
const before = require('../docs/perf-baseline.json');
const after = require('../docs/perf-final.json');
for (const width of [390,1366]) for (const state of ['cold','warm']) {
    const summarize = rows => {
        const batch = rows.filter(r => r.width===width && r.state===state);
        assert.equal(batch.length,5);
        assert(batch.every(r => !r.overflow && r.fcp > 0));
        return Object.fromEntries(['ttfb','fcp','load','bytes','network'].map(key =>
            [key,batch.map(r=>r[key]).sort((a,b)=>a-b)[2]]));
    };
    const a = summarize(before);
    const b = summarize(after);
    console.log(width,state,a,b);
    assert(b.bytes <= a.bytes && b.network <= a.network, 'CSS/JS transfer regression');
    if (b.load > a.load || b.fcp > a.fcp) console.warn('Review timings',width,state);
}
