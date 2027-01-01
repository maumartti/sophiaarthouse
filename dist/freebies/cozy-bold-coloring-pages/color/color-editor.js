(function(){
  'use strict';
  const $=id=>document.getElementById(id);
  const list=JSON.parse($('cozy-drawings').textContent);
  const requested=new URLSearchParams(location.search).get('drawing');
  const drawing=list.find(d=>d.id===requested)||(!requested?list[0]:null);
  const canvas=$('color-canvas'),status=$('color-status');
  const controls=[...document.querySelectorAll('[data-editor-control]')];
  const tools=[...document.querySelectorAll('[data-color-tool]')];
  const palette=[
    ['Cherry','#E9344E'],['Tomato','#F4543E'],['Coral','#FF775F'],['Papaya','#FF9B40'],['Tangerine','#F57C23'],['Golden','#FFBE30'],
    ['Lemon','#F9DF3D'],['Sunshine','#FFD560'],['Honey','#D49A31'],['Chartreuse','#A6CF3A'],['Leaf','#75B747'],['Forest','#358253'],
    ['Kelly green','#36AF63'],['Mint','#61D6A6'],['Jade','#10A596'],['Teal','#008C98'],['Aqua','#22C6D8'],['Sky','#68BFFF'],
    ['Turquoise','#28B5E9'],['Cobalt','#3274DF'],['Royal blue','#405ACF'],['Indigo','#5151A7'],['Periwinkle','#8492F0'],['Lavender','#B790E5'],
    ['Violet','#8653C8'],['Orchid','#BD5CD3'],['Magenta','#DA4499'],['Hot pink','#F04C9E'],['Rose','#F784A7'],['Peach pink','#FFADA0'],
    ['Blush','#FFD1CA'],['Salmon','#EB8A7E'],['Brick','#BB4A41'],['Rust','#B96539'],['Cinnamon','#C98B58'],['Caramel','#E4AE74'],
    ['Chocolate','#7B4F38'],['Mocha','#9C7466'],['Sand','#D9BC94'],['Cream','#FBEBC9'],['Butter','#FFF3AC'],['Sage','#A6BD92'],
    ['Pale mint','#C9F0CF'],['Ice blue','#C7E6FA'],['Dusty blue','#7292A9'],['Lilac','#DDC6F4'],['Charcoal','#45434B'],['White','#FFFFFF']
  ];
  let engine=null,tool='brush',color=palette[0][1],pointer=null,frame=0,revision=0,savedRevision=0;
  const makeCanvas=(w,h)=>{const c=document.createElement('canvas');c.width=w;c.height=h;return c;};
  function say(message){status.textContent=message;}
  function setEnabled(ready){
    controls.forEach(el=>el.disabled=!ready);
    if(ready)refreshButtons();
  }
  function refreshButtons(){
    $('color-undo').disabled=!engine||!engine.undoStack.length||pointer!==null;
    $('color-redo').disabled=!engine||!engine.redoStack.length||pointer!==null;
    $('color-reset').disabled=!engine||pointer!==null;
    $('color-download').disabled=!engine||pointer!==null;
  }
  function renderNow(){if(engine)engine.render(canvas);}
  function render(){
    if(!frame)frame=requestAnimationFrame(()=>{frame=0;renderNow();});
  }
  function changed(message){revision++;render();refreshButtons();if(message)say(message);}
  function chooseTool(name){
    tool=name;
    tools.forEach(btn=>btn.setAttribute('aria-pressed',String(btn.dataset.colorTool===name)));
    canvas.dataset.tool=name;
    $('color-size').disabled=!engine||name==='fill';
    $('color-inside').disabled=!engine||name==='fill';
    $('color-size-group').classList.toggle('color-muted',name==='fill');
    $('color-inside-row').classList.toggle('color-muted',name==='fill');
    if(engine)say(name==='fill'?'Tap a white area to fill it with color.':name==='eraser'?'Erase color without changing the outlines.':'Paint with your mouse, stylus or finger.');
  }
  function selectColor(value,label){
    if(!/^#[a-f0-9]{6}$/i.test(value))return;
    color=value.toUpperCase();
    $('color-custom').value=color;
    $('color-name').textContent=label||color;
    $('color-current').style.setProperty('--selected-color',color);
    for(const el of $('color-palette').querySelectorAll('button'))el.setAttribute('aria-pressed',String(el.dataset.hex===color));
    if(tool==='eraser')chooseTool('brush');
  }
  for(const [name,hex] of palette){
    const btn=document.createElement('button');btn.type='button';btn.className='color-swatch';btn.dataset.hex=hex;
    btn.setAttribute('aria-label',name+' '+hex);btn.title=name;btn.style.setProperty('--swatch',hex);btn.disabled=true;btn.setAttribute('data-editor-control','');
    controls.push(btn);btn.addEventListener('click',()=>selectColor(hex,name));$('color-palette').append(btn);
  }
  selectColor(palette[0][1],palette[0][0]);
  for(const button of tools)button.addEventListener('click',()=>chooseTool(button.dataset.colorTool));
  $('color-custom').addEventListener('input',e=>selectColor(e.target.value));
  const size=$('color-size');
  function sizeLabel(){
    $('color-size-value').textContent=size.value+' px';
    $('color-size-dot').style.setProperty('--dot-size',Math.max(4,Math.round(Number(size.value)*.32))+'px');
  }
  size.addEventListener('input',sizeLabel);sizeLabel();
  function point(event){const r=canvas.getBoundingClientRect();return {x:(event.clientX-r.left)*canvas.width/r.width,y:(event.clientY-r.top)*canvas.height/r.height};}
  canvas.addEventListener('pointerdown',event=>{
    if(!engine||pointer!==null||event.button!==0||!event.isPrimary)return;
    event.preventDefault();
    const p=point(event);
    if(tool==='fill'){
      if(engine.fill(p.x,p.y,color))changed('Area colored.');else say('Tap inside an open area, not on the black outline.');
      return;
    }
    if(!engine.begin(tool,p.x,p.y,color,size.value,$('color-inside').checked)){say('Start the brush inside a white area.');return;}
    pointer=event.pointerId;canvas.setPointerCapture(pointer);render();refreshButtons();
  });
  canvas.addEventListener('pointermove',event=>{
    if(pointer!==event.pointerId||!engine)return;
    event.preventDefault();
    const events=event.getCoalescedEvents?.();const batch=events&&events.length?events:[event];
    for(const e of batch){const p=point(e);engine.move(p.x,p.y);}
    render();
  });
  function finish(event){
    if(pointer!==event.pointerId||!engine)return;
    const id=pointer;pointer=null;
    if(canvas.hasPointerCapture(id))canvas.releasePointerCapture(id);
    if(engine.end())changed();
  }
  canvas.addEventListener('pointerup',finish);canvas.addEventListener('pointercancel',finish);canvas.addEventListener('lostpointercapture',finish);
  $('color-undo').addEventListener('click',()=>{if(engine?.undo())changed('Undid last change.');});
  $('color-redo').addEventListener('click',()=>{if(engine?.redo())changed('Restored last change.');});
  $('color-reset').addEventListener('click',()=>{if(engine&&!engine.stroke&&confirm('Clear all your colors? You can undo this.')){engine.reset();changed('Colors cleared.');}});
  $('color-download').addEventListener('click',()=>{
    if(!engine||engine.stroke)return;
    renderNow();
    const current=revision;
    canvas.toBlob(blob=>{
      if(!blob){say('Could not export the image. Please try again.');return;}
      const url=URL.createObjectURL(blob),a=document.createElement('a');
      a.href=url;a.download=drawing.id+'-colored.png';document.body.append(a);a.click();a.remove();
      setTimeout(()=>URL.revokeObjectURL(url),60000);savedRevision=current;say('Your colored drawing is ready to download.');
    },'image/png');
  });
  document.addEventListener('keydown',e=>{
    if(!engine||pointer!==null||/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)||!(e.ctrlKey||e.metaKey)||e.altKey)return;
    const key=e.key.toLowerCase();
    if(key==='z'){e.preventDefault();if(e.shiftKey?engine.redo():engine.undo())changed();}
    else if(key==='y'){e.preventDefault();if(engine.redo())changed();}
  });
  // Protect unsaved artwork if a visitor accidentally leaves the editor.
  window.addEventListener('beforeunload',e=>{if(revision!==savedRevision){e.preventDefault();e.returnValue='';}});
  setEnabled(false);
  if(!drawing){say('This coloring page is not available. Return to the gallery to choose a drawing.');$('color-loading').textContent='Drawing not found.';return;}
  $('color-title').textContent=drawing.title.replace(/ Coloring Page$/,'');
  document.title='Color '+drawing.title+' Online | Sophia Art House';
  canvas.setAttribute('aria-label',drawing.alt+' — interactive coloring canvas');
  const image=new Image();
  image.onload=()=>{
    try{
      engine=new window.CozyColorEngine.Engine(image,makeCanvas);
      canvas.width=engine.width;canvas.height=engine.height;
      renderNow();canvas.hidden=false;$('color-loading').hidden=true;
      setEnabled(true);chooseTool(tool);
    }catch(error){console.error(error);say('The coloring page could not be prepared. Please reload and try again.');$('color-loading').textContent='Could not load the editor.';}
  };
  image.onerror=()=>{say('The image could not load. Reload the page or select a different drawing.');$('color-loading').textContent='Could not load the drawing.';};
  image.src=drawing.path;
})();
