const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const script = require('node:fs').readFileSync('public/js/form-drafts.js', 'utf8');

function restore(saved) {
    const scope = {name:'scope', tagName:'SELECT', value:'new', options:[{value:'new'}]};
    const body = {name:'body', value:''};
    const elements = [scope, body];
    for (const el of elements) el.matches = selector => selector === 'input,select,textarea';
    const form = {method:'post', action:'https://example.org/send', elements,
        querySelector:()=>null, matches:()=>false, closest:()=>null, addEventListener(){}};
    let removed = false;
    const sessionStorage = {getItem:()=>JSON.stringify(saved), removeItem:()=>{removed=true;}};
    const document = {currentScript:{dataset:{session:'test'}}, addEventListener(){},
        body:{nodeType:1,matches:()=>false,querySelectorAll:()=>[form]}};
    vm.runInNewContext(script,{document, sessionStorage, URL, location:new URL(form.action),
        crypto:require('node:crypto').webcrypto, MutationObserver:class {observe(){}}});
    return {removed, text:body.value};
}

test('restore only complete drafts for a current topic', () => {
    assert.deepEqual(restore({id:'a',values:['new','hello']}),{removed:false,text:'hello'});
    assert.deepEqual(restore({id:'a',values:['closed','old']}),{removed:true,text:''});
    assert.deepEqual(restore({id:'a'}),{removed:true,text:''});
    assert.deepEqual(restore({id:'a',values:['new']}),{removed:true,text:''});
});
