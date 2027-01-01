'use strict';
const assert=require('node:assert/strict');
const path=require('node:path');
const {Engine,buildRegions,regionAt}=require('../dist/freebies/cozy-bold-coloring-pages/color/color-engine.js');
// Pure region detection can be tested with Node alone.
const w=7,h=5,raw=new Uint8ClampedArray(w*h*4).fill(255);
for(let y=0;y<h;y++){const i=(y*w+3)*4;raw[i]=raw[i+1]=raw[i+2]=0;}
const map=buildRegions({data:raw},w,h);
assert(regionAt(map,0,2)>0);assert(regionAt(map,5,2)>0);
assert.notEqual(regionAt(map,0,2),regionAt(map,5,2));
assert.equal(regionAt(map,3,2),0);
assert.equal(regionAt(map,-1,0),0);
console.log('Region detection passed.');
// Optional native Canvas for the end-to-end raster test; not required by the site.
let canvasLib;
try{canvasLib=require('@napi-rs/canvas');}catch{console.log('Install @napi-rs/canvas to run the optional raster tests.');process.exit(0);}
const {createCanvas,loadImage}=canvasLib;
const pixel=(c,x,y)=>Array.from(c.getContext('2d').getImageData(x,y,1,1).data);
(async()=>{
  const source=createCanvas(100,80),ctx=source.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,100,80);
  ctx.fillStyle='black';ctx.fillRect(47,0,6,80);
  const engine=new Engine(source,createCanvas),view=createCanvas(100,80);
  assert(engine.begin('brush',20,40,'#E9344E',20,true));engine.move(80,40);assert(engine.end());engine.render(view);
  assert.deepEqual(pixel(view,20,40),[233,52,78,255]);
  assert.deepEqual(pixel(view,49,40),[0,0,0,255]);
  assert.deepEqual(pixel(view,80,40),[255,255,255,255]);
  assert(engine.undo());engine.render(view);assert.deepEqual(pixel(view,20,40),[255,255,255,255]);
  assert(engine.redo());engine.render(view);assert.deepEqual(pixel(view,20,40),[233,52,78,255]);
  assert(engine.fill(80,40,'#10A596'));engine.render(view);
  assert.deepEqual(pixel(view,80,40),[16,165,150,255]);
  assert.deepEqual(pixel(view,49,40),[0,0,0,255]);
  assert(engine.begin('eraser',80,40,'#E9344E',16,true));engine.end();engine.render(view);
  assert.deepEqual(pixel(view,80,40),[255,255,255,255]);
  assert(engine.reset());engine.render(view);
  assert.deepEqual(pixel(view,20,40),[255,255,255,255]);assert.deepEqual(pixel(view,49,40),[0,0,0,255]);
  assert(engine.undo());engine.render(view);assert.deepEqual(pixel(view,20,40),[233,52,78,255]);
  assert(engine.begin('brush',20,40,'#3274DF',12,false));engine.move(80,40);engine.end();engine.render(view);
  assert.deepEqual(pixel(view,80,40),[50,116,223,255]);assert.deepEqual(pixel(view,49,40),[0,0,0,255]);

  for(const name of ['cozy-gaming-desk','cozy-kitchen']){
    const image=await loadImage(path.join(__dirname,'../dist/assets/freebies/cozy-bold-coloring-pages/drawings/',name+'.webp'));
    const actual=new Engine(image,createCanvas),result=createCanvas(actual.width,actual.height);
    assert.equal(actual.width,1254);assert.equal(actual.height,1254);
    const regions=actual.regions.bounds;let best=1;
    for(let i=2;i<regions.length;i++)if(regions[i].pixels>regions[best].pixels)best=i;
    const first=actual.regions.labels.indexOf(best),x=first%actual.width,y=Math.floor(first/actual.width);
    assert(actual.fill(x,y,'#F4543E'));
    actual.render(result);
    assert.equal(pixel(result,x,y)[3],255);
    const line=actual.regions.labels.indexOf(-1);assert(line>=0);
    const lx=line%actual.width,ly=Math.floor(line/actual.width);
    assert.deepEqual(pixel(result,lx,ly),pixel(actual.ink,lx,ly),'The black line stays unchanged.');
    assert(actual.undo());actual.render(result);
    assert.deepEqual(pixel(result,x,y),pixel(actual.ink,x,y));
    assert(result.toBuffer('image/png').length>1000);
    console.log(name+': '+(regions.length-1)+' separated regions; original size, paint, undo, ink and PNG verified.');
  }
  console.log('All raster tests passed.');
})().catch(error=>{console.error(error);process.exitCode=1;});
