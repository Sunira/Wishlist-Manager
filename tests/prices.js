const vm=require('node:vm'),script=require('fs').readFileSync(0,'utf8');
for(const [input,value] of [['$1299.99','1299.99'],['$1,299.99','1299.99'],['USD 1234567','1234567'],['$ 15.95','15.95'],['none','']]){
 let result;
 vm.runInNewContext(script,{document:{querySelector:()=>null,body:{innerText:input}},location:{href:'https://example.test'},window:{open:url=>result=JSON.parse(new URL(url).searchParams.get('data')).price}});
 require('node:assert').strictEqual(result,value);
}
console.log('PASS bookmarklet price tests');
