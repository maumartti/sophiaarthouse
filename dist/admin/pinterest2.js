(() => {
  'use strict';
  const $=id=>document.getElementById(id), form=$('pt-create'), article=$('pt-article'), history=$('pt-history');
  const csrf=form.elements.csrf.value, start=$('pt-start'), canGenerate=!start.disabled;
  let job=null,running=false,cropGuide=null;
  const node=(tag,txt,cls)=>{const el=document.createElement(tag);if(txt!==undefined)el.textContent=txt;if(cls)el.className=cls;return el;};
  function status(message,error=false){$('pt-status').textContent=message;$('pt-status').classList.toggle('error',error);}
  function stage(){return job?.stage||'plan';}
  function setBusy(value){
    running=value;start.disabled=value||!canGenerate;$('pt-load').disabled=value;
    for(const b of ['pt-resume','pt-retry','pt-recrop','pt-manual-crop','pt-apply-crops','pt-recompose','pt-recompose-ai','pt-finish','pt-save','pt-publish'])$(b).disabled=value;
    history.disabled=value;document.querySelectorAll('#pt-crop-inputs input').forEach(el=>el.disabled=value);recomposeMode();
  }
  function preview(){
    const c=form.elements.cta.checked,b=form.elements.border.checked;
    const el=document.querySelector('.pt-cta-preview');
    el.classList.toggle('no-cta',!c);el.classList.toggle('has-border',b);
    const layouts=document.querySelector('.pt-layout-examples');
    layouts.classList.toggle('no-cta',!c);layouts.classList.toggle('has-border',b);
    el.firstElementChild.textContent={tutorial:'View full tutorial →',learn:'Learn to draw →',guide:'See the full guide →'}[form.elements.cta_text.value];
    form.elements.cta_text.disabled=!c;
    const requiresAI=form.elements.primary.value==='multi-formas'||form.elements.format.value==='ideas';
    const local=form.querySelector('input[name="cover_mode"][value="local"]');
    const aiOption=form.querySelector('input[name="cover_mode"][value="ai"]');
    if(requiresAI)aiOption.checked=true;
    local.disabled=requiresAI;
    const ai=form.elements.cover_mode.value==='ai';
    form.elements.cover_quality.disabled=!ai;
    const count=Number(form.elements.count.value);
    const note=count>10?' '+count+' illustrations use a larger illustration sheet (512 × 512 px per step); this may cost more than a shorter lesson. Cover size is unchanged.':'';
    $('pt-request-summary').textContent=(ai?'1 text request + 1 illustration sheet request + 3 AI cover requests (4 image requests total).':'1 text request + 1 illustration sheet request. Three covers composed locally.')+note;
  }
  form.addEventListener('input',event=>{
    if(event.target.name==='primary'&&event.target.value==='multi-formas')form.elements.cta.checked=false;
    if(event.target.name==='format'&&event.target.value==='ideas'){
      form.querySelector('input[name="primary"][value="multi-formas"]').checked=true;form.elements.cta.checked=false;
    }
    preview();
  });preview();
  function recomposeMode(){
    const aiOnly=$('pt-recompose-style').value==='multi-formas'||job?.settings.format==='ideas';
    $('pt-recompose').disabled=running||aiOnly;
  }
  $('pt-recompose-style').addEventListener('change',()=>{
    if($('pt-recompose-style').value==='multi-formas')$('pt-recompose-cta').checked=false;
    recomposeMode();
  });
  async function request(action,id,fields={}){
    const body=new FormData();for(const [key,value] of Object.entries({csrf,action,id,...fields}))body.set(key,value);
    const response=await fetch('/admin/pinterest2.php',{method:'POST',body,credentials:'same-origin',cache:'no-store'});
    let data;try{data=await response.json();}catch{throw new Error('No valid server response. Load the saved tutorial before retrying.');}
    if(!response.ok||!data.tutorial)throw new Error(data.error||'The operation could not finish.');
    return data.tutorial;
  }
  function image(path,alt){const el=node('img');el.src=path;el.alt=alt;el.loading='lazy';return el;}
  function historyOption(id,txt){let option=Array.from(history.options).find(o=>o.value===id);if(!option){option=node('option');option.value=id;history.append(option);}option.textContent=txt;history.value=id;}
  function render(){
    if(!job)return;
    historyOption(job.id,(job.post?.title||job.settings.topic)+' · '+(job.post?.status||'In progress'));
    const art=!!job.artwork.sheet, cropPending=stage()==='crop', artReady=art&&!cropPending,covers=job.covers.length===3, post=job.post, batch=job.cover_batch;
    $('pt-crop-editor').hidden=true;$('pt-manual-crop').setAttribute('aria-expanded','false');
    $('pt-plan').hidden=!job.planned;$('pt-progress').hidden=false;
    $('pt-bar').value=(job.planned?1:0)+(artReady?1:0)+(batch?batch.done/3:covers?1:0);
    $('pt-progress-label').textContent=post?(post.status==='published'?'Published':'Article draft ready'):cropPending?'Sheet saved · crop review required':batch?('AI covers saved: '+batch.done+' / 3'):covers?'Three covers ready · review the drawings and choose a primary cover':art?'Artwork ready':job.planned?'Text plan ready':'Planning tutorial';
    $('pt-resume').hidden=!!post||stage()==='ready'||cropPending||!canGenerate;
    $('pt-retry').hidden=!!post||!art||!canGenerate;
    $('pt-art').hidden=!art;$('pt-cover-review').hidden=!artReady;$('pt-review').hidden=!post;
    if(job.planned){$('pt-plan-title').textContent=job.plan.title;$('pt-plan-excerpt').textContent=job.plan.excerpt;}
    if(art){
      const ideas=job.settings.format==='ideas';
      $('pt-art-title').textContent=ideas?'Illustrated drawing ideas':'Illustrated steps';
      $('pt-art-hint').textContent=ideas?'Check that each study shows a distinct idea, with clear construction sketches and a finished example.':'Check that the subject and pose stay consistent and that all the panels contain the intended stages.';
      $('pt-crop-note').textContent=job.artwork.crop_error||'Automatically find the real paper gaps between drawings. Your source sheet, existing covers and article text are preserved.';
      $('pt-sheet').src=job.artwork.sheet;$('pt-sheet-link').href=job.artwork.sheet;
      $('pt-steps').replaceChildren();
      (job.artwork.steps||[]).forEach((step,i)=>{const card=node('div',undefined,'pc-drawing'),a=node('a');a.href=step.path;a.target='_blank';a.rel='noopener';
        a.append(image(step.path,step.alt));card.append(a,node('strong',(job.settings.format==='ideas'?'Idea ':'Step ')+(i+1)+': '+step.title),node('small',step.paragraph));$('pt-steps').append(card);});
    }
    if(artReady){
      const options=batch?.settings||job.settings;
      $('pt-recompose-style').value=options.primary||'auto';
      $('pt-recompose-cta').checked=!!options.cta;
      $('pt-recompose-quality').value=options.cover_quality||'medium';recomposeMode();
      $('pt-recompose-ai').hidden=!!batch;
      $('pt-ai-cover-hint').textContent=batch?'AI covers saved: '+batch.done+' / 3. Continue generation to finish the remaining covers, or switch to local covers.':'AI covers reuse the saved drawing sheet. Three additional image requests; review AI lettering and drawings before publishing.';
      $('pt-covers').replaceChildren();
      if(!covers)$('pt-covers').append(node('p',batch?'New covers will appear when all three finish.':'Your covers will appear here after generation.','pc-muted'));
      job.covers.forEach((pin,i)=>{
        const label=node('label',undefined,'pt-cover-choice'),radio=node('input');radio.type='radio';radio.name='pt-primary-cover';radio.value=pin.template_id;radio.checked=i===0;radio.disabled=!!post||!!batch;
        label.append(image(pin.image,pin.alt),radio,node('small',pin.template_name));$('pt-covers').append(label);
      });
    }
    $('pt-create-draft').hidden=!!post;$('pt-finish-area').hidden=!covers||!!batch;$('pt-art-reviewed').checked=false;
    if(post){
      ['title','excerpt','seo_title','seo_description','content'].forEach(k=>article.elements[k].value=post[k]||'');
      $('pt-pin-fields').replaceChildren();job.covers.forEach((pin,i)=>{
        const box=node('div',undefined,'pt-pin-field');box.append(node('strong',pin.template_name));
        const label=node('label','Pin title','sa-field'),inp=node('input');inp.name='pinTitle'+i;inp.value=pin.title;inp.maxLength=100;inp.required=true;label.append(inp);
        const dl=node('label','Pin description','sa-field'),ta=node('textarea');ta.name='pinDescription'+i;ta.value=pin.description;ta.rows=3;ta.maxLength=350;ta.required=true;dl.append(ta);box.append(label,dl);$('pt-pin-fields').append(box);
      });
      const draft=post.status==='draft';$('pt-draft-actions').hidden=!draft;$('pt-published').hidden=post.status!=='published';
      $('pt-public-link').href=post.url;$('pt-edit-link').href='/admin/?tab=edit&id='+encodeURIComponent(post.id);
      article.elements.reviewed.checked=false;
      for(const el of article.querySelectorAll('input,textarea'))el.readOnly=!draft;
    }
  }
  async function advance(){
    while(stage()!=='ready'&&stage()!=='crop'&&!job.post){
      const s=stage(), ai=!!job.cover_batch||job.settings.cover_mode==='ai', index=job.cover_batch?.done||0;
      status({plan:'Writing the English tutorial...',art:'Generating a coherent pencil drawing sheet. This can take a few minutes.',covers:ai?'Generating AI cover '+(index+1)+' of 3. Each completed cover is saved.':'Composing the three covers locally...'}[s]);
      job=await request('next',job.id,{stage:s,cover_index:index});render();
    }
    if(stage()==='crop'){
      status(job.artwork.crop_error||'The sheet is saved. Fix or adjust its crop lines before continuing.',true);return;
    }
    status('Review the complete sheet and each step. Choose the main cover and create the draft.');
  }
  async function run(task){
    if(running)return;setBusy(true);
    try{await task();}catch(error){status(error.message,true);}
    finally{setBusy(false);}
  }
  form.addEventListener('submit',event=>{
    event.preventDefault();if(!form.reportValidity())return;
    const fields=Object.fromEntries(new FormData(form));fields.cta_text=form.elements.cta_text.value;fields.cover_quality=form.elements.cover_quality.value;
    run(async()=>{const id=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
      historyOption(id,fields.topic+' · In progress');status('Creating tutorial…');job=await request('create',id,fields);render();await advance();});
  });
  $('pt-load').addEventListener('click',()=>{if(!history.value)return;run(async()=>{job=await request('state',history.value);render();status(stage()==='crop'?(job.artwork.crop_error||'The saved sheet needs crop adjustment.'):'Saved tutorial loaded.',stage()==='crop');});});
  $('pt-resume').addEventListener('click',()=>{if(job)run(advance);});
  $('pt-retry').addEventListener('click',()=>{if(!job||!confirm('Generate a new drawing sheet? This makes another billable image API request.'))return;
    run(async()=>{status('Regenerating the drawing sheet…');job=await request('regenerate',job.id,{revision:job.artwork.revision});render();await advance();});});
  function paintCropLines(){
    const layer=$('pt-crop-lines');layer.replaceChildren();
    const ys=[0,...cropGuide.rows,100];
    function line(cls,styles){const el=node('span',undefined,cls);Object.assign(el.style,styles);layer.append(el);}
    cropGuide.rows.forEach(y=>line('pt-crop-hline',{top:y+'%'}));
    cropGuide.columns.forEach((row,i)=>row.forEach(x=>{
      if(ys[i+1]>ys[i])line('pt-crop-vline',{left:x+'%',top:ys[i]+'%',height:(ys[i+1]-ys[i])+'%'});
    }));
  }
  function initCropEditor(){
    cropGuide=JSON.parse(JSON.stringify(job.crop_grid.guide));
    $('pt-crop-img').src=job.artwork.sheet;
    const fields=$('pt-crop-inputs');fields.replaceChildren();
    function inputGroup(title,values){
      const group=node('fieldset',undefined,'pt-crop-group');group.append(node('legend',title));
      const list=node('div',undefined,'pt-crop-numbers');
      values.forEach((v,i)=>{
        const label=node('label','Cut '+(i+1)+' (%)','sa-field'),input=node('input');
        input.type='number';input.min='.1';input.max='99.9';input.step='.1';values[i]=Math.round(v*10)/10;input.value=String(values[i]);
        label.append(input);list.append(label);
        input.addEventListener('input',()=>{if(input.value!==''&&input.validity.valid){values[i]=Number(input.value);paintCropLines();}});
      });group.append(list);fields.append(group);
    }
    inputGroup('Horizontal row divisions',cropGuide.rows);
    cropGuide.columns.forEach((values,i)=>inputGroup('Vertical divisions · Row '+(i+1),values));
    paintCropLines();
  }
  $('pt-manual-crop').addEventListener('click',()=>{
    if(!job?.artwork.sheet)return;
    const panel=$('pt-crop-editor');const open=panel.hidden;
    if(open)initCropEditor();
    panel.hidden=!open;$('pt-manual-crop').setAttribute('aria-expanded',String(open));
  });
  function fixCrops(guide){
    if(!job?.artwork.sheet)return;
    if(job.post&&!confirm('Replace the individual drawings in this article using its original sheet? The text, covers, URL and publication status will stay unchanged.'))return;
    const fields={revision:job.artwork.revision,crop_revision:job.artwork.crop_revision||''};
    if(guide)fields.guide=JSON.stringify(guide);
    run(async()=>{
      status('Separating saved drawings — no AI request…');
      job=await request('recrop',job.id,fields);render();
      status(job.post?'Corrected image crops saved in the article. Review the drawings below.':'Corrected crops saved. Review them before continuing or recomposing the covers.');
    });
  }
  $('pt-recrop').addEventListener('click',()=>fixCrops(null));
  $('pt-apply-crops').addEventListener('click',()=>{
    const inputs=[...document.querySelectorAll('#pt-crop-inputs input')];
    if(inputs.some(el=>!el.value||!el.reportValidity()))return;
    fixCrops(cropGuide);
  });
  $('pt-recompose').addEventListener('click',()=>{
    if(!job||job.post||!job.artwork.sheet)return;
    const primary=$('pt-recompose-style').value;
    if(primary==='multi-formas'||job.settings.format==='ideas'){status('Choose Generate 3 covers with AI for this design.',true);return;}
    run(async()=>{status('Recomposing covers locally — no AI request…');job=await request('recompose',job.id,{primary,cta:$('pt-recompose-cta').checked?'1':'0'});render();status('Three new covers ready. Review them and choose the main cover.');});
  });
  $('pt-recompose-ai').addEventListener('click',()=>{
    if(!job||job.post||!job.artwork.sheet||job.cover_batch)return;
    if(!confirm('Generate three new AI-designed covers? This makes three additional billable image requests. Your current drawings will be reused.'))return;
    const fields={primary:$('pt-recompose-style').value,cta:$('pt-recompose-cta').checked?'1':'0',cover_quality:$('pt-recompose-quality').value};
    run(async()=>{status('Starting an AI cover batch…');job=await request('recompose_ai',job.id,fields);render();await advance();});
  });
  $('pt-finish').addEventListener('click',()=>{const primary=document.querySelector('input[name=pt-primary-cover]:checked')?.value;
    if(!$('pt-art-reviewed').checked){status('Review the illustrated steps and confirm the checkbox first.',true);return;}
    run(async()=>{status('Creating the draft…');job=await request('finish',job.id,{primary,reviewed:'1'});render();status('Draft created. Review and edit the article before publishing.');});});
  function save(publish){
    if(!article.reportValidity())return;
    if(publish&&!article.elements.reviewed.checked){status('Confirm the article has been reviewed.',true);return;}
    const data=Object.fromEntries(new FormData(article));data.reviewed=article.elements.reviewed.checked?'1':'0';
    data.pins=job.covers.map((_,i)=>({title:article.elements['pinTitle'+i].value,description:article.elements['pinDescription'+i].value}));
    run(async()=>{job=await request(publish?'publish':'save',job.id,{article:JSON.stringify(data)});render();status(publish?'Published. All three pin covers are available in Covers.':'Draft saved.');});
  }
  article.addEventListener('submit',event=>{event.preventDefault();save(false);});
  $('pt-publish').addEventListener('click',()=>save(true));
})();

