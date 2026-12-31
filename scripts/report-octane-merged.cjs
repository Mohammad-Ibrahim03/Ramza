// Aggregate only finished trials. Keep identity or access failures visible.
const fs = require('node:fs');
const assert = require('node:assert/strict');
const path = require('node:path');
const docs = path.resolve(__dirname, '../docs');
const names = ['Baseline', 'Retry', '16', 'Redis', 'Lock', 'Eight', 'LockRepeat', 'Balanced'];
const summary = {};
function distribution(rows, key = 'ms') {
    const values = rows.map(row => row[key]).sort((a, b) => a - b);
    assert(values.length && values.every(Number.isFinite));
    const middle = values.length / 2;
    return { median: (values[Math.floor(middle)] + values[Math.ceil(middle) - 1]) / 2,
        p95: values[Math.ceil(values.length * 0.95) - 1] };
}
for (const name of names) {
    const input = JSON.parse(fs.readFileSync(path.join(docs, 'matched' + name + '.json'), 'utf8'));
    const { requests, uploads, stats, access } = input.rounds[0];
    assert.deepEqual(input.bytes, Array(3).fill(20196792));
    assert.equal(access, 404);
    assert.deepEqual(stats, input.initial.map((v, i) => i === 1 ? v + 3 : v));
    assert.equal(uploads.length, 3);
    assert(uploads.every(r => r.status === 202 && r.stages.at(-1)[0] === 'done'));
    assert.equal(requests.length, 300);
    assert(requests.every(r => r.correct && r.csrf && r.status === 200));
    const waves = [2,3,4].map(w => {
        const batch = requests.filter(row => row.wave === w);
        assert.equal(new Set(batch.map(row => row.ip)).size, 100);
        assert.equal(new Set(batch.map(row => row.user)).size, 100);
        const times = batch.map(row => row.at);
        return { ...distribution(batch), spreadMs: Math.max(...times) - Math.min(...times) };
    });
    summary[name] = { ...distribution(requests), within333: requests.filter(r => r.ms <= 333).length,
        search: distribution(requests.filter(r => r.route === 'search')),
        account: distribution(requests.filter(r => r.route === 'browse')),
        proxyWait: distribution(requests, 'lane'), waves,
        lastDoneObservedMs: Math.max(...uploads.map(r => r.stages.at(-1)[1])) };
}
fs.writeFileSync(path.join(docs,'octane-merged-summary.json'),JSON.stringify(summary,null,2)+'\n');
