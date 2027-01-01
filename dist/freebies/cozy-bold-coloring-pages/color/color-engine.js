/* A local coloring surface: the original ink is immutable, on top of the paint. */
(function(root,factory){
  const api=factory();
  if(typeof module==='object'&&module.exports)module.exports=api;else root.CozyColorEngine=api;
})(typeof globalThis!=='undefined'?globalThis:this,function(){
  'use strict';
  // Four-connected white-paper regions. Dark outlines are barriers even when
  // the imported image is JPEG/WebP and has anti-aliased edges.
  function buildRegions(imageData,width,height,threshold=155){
    const size=width*height, data=imageData.data, labels=new Int32Array(size), queue=new Int32Array(size), bounds=[null];
    for(let i=0;i<size;i++){
      const p=i*4,luma=(54*data[p]+183*data[p+1]+19*data[p+2])>>8;
      if(luma<threshold&&data[p+3]>100)labels[i]=-1;
    }
    let id=0;
    for(let start=0;start<size;start++){
      if(labels[start]!==0)continue;
      id++;let head=0,tail=1;queue[0]=start;labels[start]=id;
      let left=width,right=-1,top=height,bottom=-1;
      while(head<tail){
        const n=queue[head++],x=n%width,y=(n/width)|0;
        if(x<left)left=x;if(x>right)right=x;if(y<top)top=y;if(y>bottom)bottom=y;
        if(x>0&&labels[n-1]===0){labels[n-1]=id;queue[tail++]=n-1;}
        if(x+1<width&&labels[n+1]===0){labels[n+1]=id;queue[tail++]=n+1;}
        if(y>0&&labels[n-width]===0){labels[n-width]=id;queue[tail++]=n-width;}
        if(y+1<height&&labels[n+width]===0){labels[n+width]=id;queue[tail++]=n+width;}
      }
      bounds.push({left,right,top,bottom,pixels:tail});
    }
    return {width,height,labels,bounds};
  }
  function regionAt(regions,x,y){
    const ix=Math.floor(x),iy=Math.floor(y);
    if(ix<0||iy<0||ix>=regions.width||iy>=regions.height)return 0;
    return Math.max(0,regions.labels[iy*regions.width+ix]);
  }
  // A path made of non-overlapping one-pixel row spans. Only this region can
  // receive paint while clipped; the brush can never cross the ink boundary.
  function clipRegion(ctx,regions,id){
    const b=regions.bounds[id];if(!b)return false;
    const {width,labels}=regions;
    ctx.beginPath();
    for(let y=b.top;y<=b.bottom;y++){
      let x=b.left;
      while(x<=b.right){
        while(x<=b.right&&labels[y*width+x]!==id)x++;
        const start=x;
        while(x<=b.right&&labels[y*width+x]===id)x++;
        if(x>start)ctx.rect(start,y,x-start,1);
      }
    }
    ctx.clip();return true;
  }
  class Engine{
    constructor(image,makeCanvas){
      const nw=image.naturalWidth||image.width,nh=image.naturalHeight||image.height;
      if(!nw||!nh)throw Error('Invalid image dimensions.');
      const scale=Math.min(1,1800/Math.max(nw,nh));
      this.width=Math.max(1,Math.round(nw*scale));this.height=Math.max(1,Math.round(nh*scale));
      const w=this.width,h=this.height;
      this.ink=makeCanvas(w,h);const ic=this.ink.getContext('2d',{willReadFrequently:true});
      ic.fillStyle='#fff';ic.fillRect(0,0,w,h);ic.drawImage(image,0,0,w,h);
      this.regions=buildRegions(ic.getImageData(0,0,w,h),w,h);
      this.paint=makeCanvas(w,h);this.ctx=this.paint.getContext('2d',{willReadFrequently:true});
      this.undoStack=[];this.redoStack=[];this.stroke=null;
      // Bound snapshot memory, including on a phone. A 1254px drawing keeps
      // eleven full undo steps within the approximately 72 MiB budget.
      this.limit=Math.max(2,Math.min(20,Math.floor(72*1024*1024/(w*h*4))));
    }
    snapshot(){return this.ctx.getImageData(0,0,this.width,this.height);}
    commit(before){
      this.undoStack.push(before);
      if(this.undoStack.length>this.limit)this.undoStack.shift();
      this.redoStack.length=0;
    }
    begin(tool,x,y,color,size,inside){
      if(this.stroke||!['brush','eraser'].includes(tool)||!Number.isFinite(x)||!Number.isFinite(y)||x<0||y<0||x>=this.width||y>=this.height)return false;
      const id=inside?regionAt(this.regions,x,y):0;
      if(inside&&!id)return false;
      const ctx=this.ctx,before=this.snapshot();
      ctx.save();if(inside)clipRegion(ctx,this.regions,id);
      ctx.globalCompositeOperation=tool==='eraser'?'destination-out':'source-over';
      ctx.lineWidth=Math.max(1,Math.min(180,Number(size)||24));
      ctx.lineCap='round';ctx.lineJoin='round';ctx.strokeStyle=color;ctx.fillStyle=color;
      this.stroke={before,x,y};
      ctx.beginPath();ctx.arc(x,y,ctx.lineWidth/2,0,Math.PI*2);ctx.fill();
      return true;
    }
    move(x,y){
      const s=this.stroke;if(!s||!Number.isFinite(x)||!Number.isFinite(y))return false;
      const ctx=this.ctx;ctx.beginPath();ctx.moveTo(s.x,s.y);ctx.lineTo(x,y);ctx.stroke();s.x=x;s.y=y;return true;
    }
    end(){
      if(!this.stroke)return false;
      const s=this.stroke;this.ctx.restore();this.stroke=null;this.commit(s.before);return true;
    }
    fill(x,y,color){
      if(this.stroke)return false;
      const id=regionAt(this.regions,x,y);if(!id)return false;
      const before=this.snapshot(),ctx=this.ctx;
      ctx.save();clipRegion(ctx,this.regions,id);ctx.fillStyle=color;ctx.fillRect(0,0,this.width,this.height);ctx.restore();
      this.commit(before);return true;
    }
    undo(){
      if(this.stroke||!this.undoStack.length)return false;
      this.redoStack.push(this.snapshot());this.ctx.putImageData(this.undoStack.pop(),0,0);return true;
    }
    redo(){
      if(this.stroke||!this.redoStack.length)return false;
      this.undoStack.push(this.snapshot());this.ctx.putImageData(this.redoStack.pop(),0,0);return true;
    }
    reset(){
      if(this.stroke)return false;
      this.commit(this.snapshot());this.ctx.clearRect(0,0,this.width,this.height);return true;
    }
    render(target){
      const ctx=target.getContext('2d');
      ctx.save();ctx.globalCompositeOperation='source-over';ctx.fillStyle='#fff';ctx.fillRect(0,0,this.width,this.height);
      ctx.drawImage(this.paint,0,0);ctx.globalCompositeOperation='multiply';ctx.drawImage(this.ink,0,0);ctx.restore();
    }
  }
  return {Engine,buildRegions,regionAt,clipRegion};
});
