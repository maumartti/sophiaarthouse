const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync(require('node:path').join(__dirname,'../dist/assets/coloring-clicks.js'),'utf8');
const listeners = {}, recorded = [], fallback = [];
class Element {
  closest() {return {dataset:{coloringAction:'color',coloringPost:'17',coloringImage:'/assets/example.png'}};}
}
let beaconWorks = true;
vm.runInNewContext(source,{
  Element, URLSearchParams,
  document:{addEventListener:(name,fn)=>{listeners[name]=fn;}},
  navigator:{sendBeacon:(url,body)=>{if(beaconWorks)recorded.push([url,body.toString()]);return beaconWorks;}},
  fetch:(url,opts)=>{fallback.push([url,opts]);return Promise.resolve();}
});
const target=new Element();
listeners.click({type:'click',isTrusted:true,target});
assert.equal(recorded.length,1);
assert.equal(recorded[0][0],'/freebies/coloring-click.php');
assert.equal(new URLSearchParams(recorded[0][1]).get('image'),'/assets/example.png');
listeners.click({type:'click',isTrusted:false,target});
listeners.auxclick({type:'auxclick',button:2,isTrusted:true,target});
assert.equal(recorded.length,1);
listeners.auxclick({type:'auxclick',button:1,isTrusted:true,target});
assert.equal(recorded.length,2);
beaconWorks=false;
listeners.click({type:'click',isTrusted:true,target});
assert.equal(fallback.length,1);
assert.equal(fallback[0][1].keepalive,true);
console.log('Coloring click tracking checks passed.');
