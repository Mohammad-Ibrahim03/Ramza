const {copyFileSync} = require('node:fs');
const path = require('node:path');

const root = path.dirname(require.resolve('pdfjs-dist/package.json'));
for (const [source, name] of [
    ['build/pdf.min.mjs', 'proof-pdf.js'],
    ['build/pdf.worker.min.mjs', 'proof-worker.js'],
    ['LICENSE', 'proof-pdf-LICENSE.txt'],
]) {
    copyFileSync(path.join(root, source), path.join(__dirname, '../../public/js', name));
}
