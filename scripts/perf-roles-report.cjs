// Public measurements only. Never store the HTML or cookies from an authenticated run.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const percentile = (arr,p=.5)=>arr.slice().sort((a,b)=>a-b)[Math.ceil(arr.length*p)-1];
const roles = {buyer:'عميل',martin:'شركة',mohammed:'مستقل',admin:'إدارة',support:'دعم',all:'مجمل العينة'};
const runs = ['before','after'].map(key=>{
    const {all,issues} = require('../docs/pages-'+key+'.json');
    const load = require('../docs/load-'+key+'.json');
    assert.deepEqual(issues, []);
    assert(all.every(r=>r.status===200 && r.flow.length===0 && r.dest==='/'+r.route));
    assert.equal(new Set(load.map(r=>r.worker)).size,4);
    return {all,load};
});
const keys = arr=>arr.map(r=>r.id+' '+(r.route??r.round)).sort();
for (const prop of ['all','load']) assert.deepEqual(keys(runs[0][prop]),keys(runs[1][prop]));
const results = ['# مقارنة الأداء حسب الدور','','الأرقام بالمللي ثانية عدا الحجم بالبايت. كل خانة تعرض القيمة السابقة ثم الحالية.','',
'|الدور|الصفحات|وسيط التحميل|وسيط أول بايت|نقل CSS وJS|وسيط الضغط|المئين 95 للضغط|أعلى CLS|',
'|---|---|---|---|---|---|---|---|'];
for(const [id,role] of Object.entries(roles)){
    const pair=runs.map(({all,load})=>{
        const match=r=>id==='all'||id===r.id;
        const pages=all.filter(match),times=load.filter(match).map(r=>r.ms);
        return [pages.length,percentile(pages.map(r=>r.load)),percentile(pages.map(r=>r.ttfb)),
                pages.reduce((s,r)=>s+r.bytes,0),percentile(times),percentile(times,.95),Math.max(...pages.map(r=>r.cls))];
    });
    results.push('|'+role+'|'+pair[0].map((v,i)=>i?v+' → '+pair[1][i]:v).join('|')+'|');
}
results.push('','## قراءة النتائج','',
'لكل نسخة، فُتحت 69 حالة تجمع الصفحة والدور ضمن خمس جلسات Chrome مستقلة على منفذ 8421. فُحص التمدد الأفقي بعرض 390 و1366 والثيمين بعد التحميل. توقيت التحميل وCLS أُخذا مرة لكل حالة قبل تغيير العرض. CLS هنا مجموع التحركات المرصودة دون تفاعل خلال بداية الزيارة فقط. هذه قراءات محلية تتأثر بترتيب الصفحات وكاش الجلسة، وليست قياسًا لمستخدمين فعليين.',
'','اختبار الضغط منفصل عن قياسات المتصفح. ست دفعات، كل دفعة خمسة طلبات متزامنة بواقع طلب لكل حساب بالتناوب بين صفحة الحساب وصفحة الإشعارات. سبقتها دفعتان للإحماء، وانتظار نصف ثانية قبل كل دفعة. لا توجد عمليات دفع أو تسليم في الاختبار. المئين 95 لكل دور مبني على ست قراءات فقط.',
'','اختُبرت المسارات المتاحة لكل حساب تجريبي. لم يشمل الاختبار جميع تفاصيل السجلات أو الروابط التي تحتاج معرّفًا أو توقيعًا. استُبعدت خدمات الخطوط الخارجية والتحليلات والطقس.','',
'## الصفحات','','|الدور|المسار|التحميل السابق|الحالي|CLS السابق|الحالي|','|---|---|---|---|---|---|');
for(const a of runs[0].all){
    const b=runs[1].all.find(r=>a.id===r.id&&a.route===r.route);
    results.push('|'+[roles[a.id],'/'+a.route,a.load,b.load,a.cls,b.cls].join('|')+'|');
}
fs.writeFileSync('docs/performance-roles.md',results.join('\n')+'\n');
console.log(results.slice(5,12).join('\n'));
