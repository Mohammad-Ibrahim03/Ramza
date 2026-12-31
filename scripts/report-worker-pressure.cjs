const fs=require('node:fs'),assert=require('node:assert/strict')
function analyze(tag){
 const doc=JSON.parse(fs.readFileSync('docs/'+tag+'.json'))
 const r=doc.rounds[0]
 const samples=k=>fs.readFileSync('docs/'+tag+'-'+k+'.csv','utf8').trim().split(/\r?\n/).map(l=>l.split(',').map(Number))
 const host=samples('host'),db=samples('db')
 const pct=(x,k)=>x.map(k).sort((a,b)=>a-b)[Math.ceil(.95*x.length)-1]
 assert.equal(r.requests.length,300)
 assert(r.requests.every(t=>t.correct&&t.csrf&&t.status===200))
 assert.equal(r.access,404)
 assert.deepEqual(r.stats,doc.initial.map((v,i)=>i===1?v+3:v))
 assert.equal(r.uploads.length,3)
 assert(r.uploads.every(u=>u.status===202&&u.stages.at(-1)[0]==='done'))
 const waves=[2,3,4].map(w=>{
  const x=r.requests.filter(t=>t.wave===w)
  assert.equal(new Set(x.map(t=>t.ip)).size,100)
  assert.equal(new Set(x.map(t=>t.user)).size,100)
  const start=r.busyAt+Math.min(...x.map(t=>t.at)),end=r.busyAt+Math.max(...x.map(t=>t.at+t.ms))
  const h=host.filter(t=>t[0]>=start&&t[0]<=end+150),d=db.filter(t=>t[0]>=start&&t[0]<=end+50)
  assert(h.length&&d.length)
  return {hostSamples:h.length,dbSamples:d.length,cpuMax:Math.round(Math.max(...h.map(t=>t[1]))),diskMaxIntervalMeanMs:+Math.max(...h.map(t=>t[2]*1000)).toFixed(3),diskQueueMax:Math.max(...h.map(t=>t[3])),activeSqlMax:Math.max(...d.map(t=>t[1])),lockedMax:Math.max(...d.map(t=>t[2])),p95:pct(x,t=>t.ms)}
 })
 return {waves,globalLockMs:db.at(-1)[4]-db[0][4],globalWaits:db.at(-1)[5]-db[0][5],p95:pct(r.requests,t=>t.ms),lane:pct(r.requests,t=>t.lane),sql:pct(r.requests,t=>+t.sql.split(',')[1]),app:pct(r.requests,t=>t.php)}
}
for(const t of process.argv.slice(2))console.log(t,JSON.stringify(analyze(t)))
