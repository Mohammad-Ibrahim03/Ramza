// npm install --prefix tmp/asset-tools esbuild@0.25.12
const esbuild=require('../tmp/asset-tools/node_modules/esbuild');
const fs=require('node:fs'), crypto=require('node:crypto'), z=require('node:zlib');
const hash=data=>crypto.createHash('sha256').update(data).digest('hex');
const root='storage/framework/cache/';
fs.mkdirSync(root,{recursive:true});
const manifest={};
for(const folder of ['js','css','studio','studio/chunks']){
 for(const name of fs.readdirSync('public/'+folder)){
  if(!name.endsWith(folder==='css'?'.css':'.js')||name.startsWith('studio-')||name.startsWith('proof-')) continue;
  const key=folder+'/'+name;
  const raw=fs.readFileSync('public/'+key);
  const min=folder.startsWith('studio')||name.includes('.min.')?raw:Buffer.from(esbuild.transformSync(raw.toString(),{loader:folder,minifyWhitespace:true,legalComments:'inline',charset:'utf8'}).code);
  const bytes=min.length<raw.length?min:raw;
  const id=hash(bytes);
  const target=root+'web-'+id;
  if(!fs.existsSync(target+'.br')){
   fs.writeFileSync(target,bytes);
   fs.writeFileSync(target+'.br',z.brotliCompressSync(bytes,{params:{[z.constants.BROTLI_PARAM_QUALITY]:6}}));
  }
  manifest[key]=[hash(raw),id,Math.floor(fs.statSync('public/'+key).mtimeMs/1000),raw.length];
 }
}
fs.writeFileSync(root+'web-manifest.json.tmp',JSON.stringify(manifest));
fs.renameSync(root+'web-manifest.json.tmp',root+'web-manifest.json');
console.log(Object.keys(manifest).length,'assets');
