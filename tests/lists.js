const fs=require('fs'),vm=require('vm'),assert=require('assert');
const roots=[],requests=[],win={matchMedia:()=>({matches:true}),on(){}};
function root(attrs){
 const controls={};
 return {attr:k=>attrs[k],data:k=>attrs['data-'+k],handlers:{},on(event,selector,fn){this.handlers[selector]=fn},find(k){
 return controls[k]??={length:1,events:{},on(e,f){this.events[e]=f},trigger(){},hasClass(){return false},toggleClass(){},attr(){},addClass(){},removeClass(){},show(){},hide(){},data(){return 0},val(){return ''},text(t){this.result=t;return this},html(t){this.result=t}}}}
}
for(const m of fs.readFileSync('../.pwm-test/both','utf8').matchAll(/<div class="personal-wishlist-container" ([^>]+)>/g))roots.push(root(Object.fromEntries([...m[1].matchAll(/(data-\w+)="([^"]+)"/g)].map(a=>[a[1],a[2]]))));
function jq(v){if(typeof v==='function')return v(); if(v==='.personal-wishlist-container')return {each:fn=>roots.forEach(r=>fn.call(r))};return v}
jq.fn={};jq.ajax=req=>{requests.push(req);return {abort(){req.aborted=true;req.error(null,'abort')}}};
vm.runInNewContext(fs.readFileSync('public/js/frontend-scripts.js','utf8'),{jQuery:jq,window:win,clearTimeout,pwmFrontend:{}});
for(const i of [0,1,0])roots[i].find('[data-control="pwm-category-filter"]').events.change();
assert(requests[0].aborted&&!requests[1].aborted);
assert.notEqual(requests[1].data.scope,requests[2].data.scope);
requests[1].success({success:true,data:{count:2,html:'B'}});
assert.equal(roots[1].find('.personal-wishlist-grid').result,'B');
assert(!roots[0].find('.personal-wishlist-grid').result);
console.log('PASS independent controls, AJAX targets and cancellation');
const ctx={jQuery:jq,window:win,clearTimeout,pwmFrontend:{},NodeFilter:{SHOW_TEXT:4}};
let parts=[];
ctx.document={createTreeWalker(node){return {currentNode:node,nextNode(){if(this.done)return false;this.done=true;return true}}},createElement:tag=>({tag}),createTextNode:textContent=>({textContent}),createDocumentFragment:()=>({appendChild:x=>parts.push(x)})};
vm.runInNewContext(fs.readFileSync('public/js/frontend-scripts.js','utf8'),ctx);
const field={nodeValue:'Pen <sample> PEN',parentNode:{replaceChild(){}}};
roots[0].find('.personal-wishlist-grid').find=()=>({each:fn=>fn.call(field)});
roots[0].find('[data-control="pwm-category-filter"]').events.change();
requests.at(-1).success({success:true,data:{count:1,html:'test',search_term:'pen'}});
assert.equal(parts.map(x=>x.textContent).join(''),field.nodeValue);
assert.equal(parts.filter(x=>x.tag==='mark').length,2);
console.log('PASS highlight preserves literal text');

roots[0].handlers['[data-pwm-page]'].call({attr:()=> '2'});
assert.equal(requests.at(-1).data.page_number,2);
requests.at(-1).success({success:true,data:{count:1,html:'next',navigation:'pager'}});
assert.equal(roots[0].find('.pwm-pagination').result,'pager');
roots[0].find('[data-control="pwm-category-filter"]').events.change({type:'change'});
assert.equal(requests.at(-1).data.page_number,1);
console.log('PASS page change and filter reset');
