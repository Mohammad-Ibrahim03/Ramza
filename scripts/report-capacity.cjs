const fs=require('node:fs'),assert=require('node:assert/strict')
const files=new Set(),rows=[]
for(const n of [25,50,75,100]) for(const isolated of [0,1]){
 const path='docs/cap'+isolated+n+'.json'
 if(!fs.existsSync(path)&&!process.argv.includes('--save'))continue
 const data=JSON.parse(fs.readFileSync(path))
 const r=data.rounds[0],requests=r.requests
 if(!r.stats&&!process.argv.includes('--save'))continue
 assert.equal(r.n,n)
 assert.equal(r.access,404)
 assert.deepEqual(r.stats,data.initial.map((v,i)=>i===1?v+3:v))
 assert.deepEqual(data.bytes,[20287602,20287602,20287602])
 assert.equal(data.hashes.length,3)
 data.hashes.forEach(hash=>{assert(!files.has(hash));files.add(hash)})
 assert.equal(r.uploads.length,3)
 assert(r.uploads.every(u=>u.status===202&&u.stages.at(-1)[0]==='done'))
 assert.equal(requests.length,n*3)
 assert(requests.every(t=>t.correct&&t.csrf&&t.status===200))
 function p(x,k='ms'){return x.map(t=>t[k]).sort((a,b)=>a-b)[Math.ceil(x.length*.95)-1]}
 const waves=[2,3,4].map(w=>{
  const x=requests.filter(t=>t.wave===w)
  for(const k of ['ip','user'])assert.equal(new Set(x.map(t=>t[k])).size,n)
  return p(x)
 })
 const m=requests.map(t=>t.ms).sort((a,b)=>a-b)
 rows.push({n,isolated,median:(m[Math.floor(m.length/2)]+m[Math.ceil(m.length/2)-1])/2,p95:p(requests),waves,wait95:p(requests,'lane'),app95:p(requests,'php'),done:Math.max(...r.uploads.map(u=>u.stages.at(-1)[1]))})
}
console.table(rows)
if(process.argv.includes('--save'))fs.writeFileSync('docs/capacity-results.json',JSON.stringify(rows,null,2)+'\n')
