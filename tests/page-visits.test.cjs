const assert=require('node:assert/strict');
const vm=require('node:vm');
const fs=require('node:fs');
const source=fs.readFileSync(require('node:path').join(__dirname,'../dist/assets/page-visits.js'),'utf8');
function start({visibility='visible',path='/journal/post/free-girly-coloring-pages/',beacon=true,prerender=false}={}){
  const listeners={},windowListeners={},reports=[],fallback=[];
  const document={visibilityState:visibility,prerendering:prerender,addEventListener:(n,f)=>{listeners[n]=f;}};
  const window={addEventListener:(n,f)=>{windowListeners[n]=f;}};
  const context={document,window,location:{pathname:path,search:'?token=secret',hash:'#private'},URLSearchParams,
    navigator:{sendBeacon:(url,body)=>{if(beacon)reports.push([url,body]);return beacon;}},
    fetch:(url,opts)=>{fallback.push([url,opts]);return Promise.resolve();}};
  vm.runInNewContext(source,context);
  return {document,listeners,windowListeners,reports,fallback,context};
}
let x=start();
assert.equal(x.reports.length,1);
assert.equal(x.reports[0][0],'/analytics/visit.php');
assert.equal(x.reports[0][1].toString(),'path=%2Fjournal%2Fpost%2Ffree-girly-coloring-pages%2F');
x.listeners.visibilitychange();
assert.equal(x.reports.length,1);
vm.runInNewContext(source,x.context);
assert.equal(x.reports.length,1);
x.windowListeners.pageshow({persisted:true});
assert.equal(x.reports.length,2);
x=start({visibility:'hidden'});
assert.equal(x.reports.length,0);
x.document.visibilityState='visible';x.listeners.visibilitychange();
assert.equal(x.reports.length,1);
x=start({prerender:true});
assert.equal(x.reports.length,0);
x.document.prerendering=false;x.listeners.prerenderingchange();
assert.equal(x.reports.length,1);
assert.equal(start({path:'/admin/'}).reports.length,0);
x=start({beacon:false});
assert.equal(x.fallback.length,1);
assert.equal(x.fallback[0][1].keepalive,true);
console.log('Page visit tracking checks passed.');
