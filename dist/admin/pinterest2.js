(() => {
  'use strict';
  const $=id=>document.getElementById(id), form=$('pt-create'), article=$('pt-article'), history=$('pt-history');
  const csrf=form.elements.csrf.value, start=$('pt-start'), canGenerate=!start.disabled;
  let job=null,running=false;
  const node=(tag,txt,cls)=>{const el=document.createElement(tag);if(txt!==undefined)el.textContent=txt;if(cls)el.className=cls;return el;};
  function status(message,error=false){$('pt-status').textContent=message;$('pt-status').classList.toggle('error',error);}
  function stage(){return !job?.planned?'plan':!job.artwork.sheet?'art':!job.covers.length?'covers':'ready';}
  function setBusy(value){
    running=value;start.disabled=value||!canGenerate;$('pt-load').disabled=value;
    for(const b of ['pt-resume','pt-retry','pt-recompose','pt-finish','pt-save','pt-publish'])$(b).disabled=value;
    history.disabled=value;
  }
  function preview(){
    const c=form.elements.cta.checked,b=form.elements.border.checked;
    const el=document.querySelector('.pt-cta-preview');
    el.classList.toggle('no-cta',!c);el.classList.toggle('has-border',b);
    const layouts=document.querySelector('.pt-layout-examples');
    layouts.classList.toggle('no-cta',!c);layouts.classList.toggle('has-border',b);
    el.firstElementChild.textContent={tutorial:'View full tutorial →',learn:'Learn to draw →',guide:'See the full guide →'}[form.elements.cta_text.value];
    form.elements.cta_text.disabled=!c;
  }
  form.addEventListener('input',preview);preview();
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
    const art=!!job.artwork.sheet, covers=job.covers.length>0, post=job.post;
    $('pt-plan').hidden=!job.planned;$('pt-progress').hidden=false;
    $('pt-bar').value=(job.planned?1:0)+(art?1:0)+(covers?1:0);
    $('pt-progress-label').textContent=post?(post.status==='published'?'Published':'Article draft ready'):covers?'Three covers ready · review the drawings and choose a primary cover':art?'Artwork ready':job.planned?'Text plan ready':'Planning tutorial';
    $('pt-resume').hidden=!!post||stage()==='ready'||!canGenerate;
    $('pt-retry').hidden=!!post||!art||!canGenerate;
    $('pt-art').hidden=!art;$('pt-cover-review').hidden=!covers;$('pt-review').hidden=!post;
    if(job.planned){$('pt-plan-title').textContent=job.plan.title;$('pt-plan-excerpt').textContent=job.plan.excerpt;}
    if(art){
      $('pt-sheet').src=job.artwork.sheet;$('pt-sheet-link').href=job.artwork.sheet;
      $('pt-steps').replaceChildren();
      job.artwork.steps.forEach((step,i)=>{const card=node('div',undefined,'pc-drawing'),a=node('a');a.href=step.path;a.target='_blank';a.rel='noopener';
        a.append(image(step.path,step.alt));card.append(a,node('strong','Step '+(i+1)+': '+step.title),node('small',step.paragraph));$('pt-steps').append(card);});
    }
    if(covers){
      $('pt-recompose-style').value=job.settings.primary||'auto';
      $('pt-recompose-cta').checked=!!job.settings.cta;
      $('pt-covers').replaceChildren();job.covers.forEach((pin,i)=>{
        const label=node('label',undefined,'pt-cover-choice'),radio=node('input');radio.type='radio';radio.name='pt-primary-cover';radio.value=pin.template_id;radio.checked=i===0;radio.disabled=!!post;
        label.append(image(pin.image,pin.alt),radio,node('small',pin.template_name));$('pt-covers').append(label);
      });
    }
    $('pt-create-draft').hidden=!!post;$('pt-art-reviewed').checked=false;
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
    while(stage()!=='ready'&&!job.post){
      const s=stage();status({plan:'Writing the English tutorial...',art:'Generating a coherent pencil drawing sheet. This can take a few minutes.',covers:'Composing the three covers locally...'}[s]);
      job=await request('next',job.id,{stage:s});render();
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
    const fields=Object.fromEntries(new FormData(form));fields.cta_text=form.elements.cta_text.value;
    run(async()=>{const id=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
      historyOption(id,fields.topic+' · In progress');status('Creating tutorial…');job=await request('create',id,fields);render();await advance();});
  });
  $('pt-load').addEventListener('click',()=>{if(!history.value)return;run(async()=>{job=await request('state',history.value);render();status('Saved tutorial loaded.');});});
  $('pt-resume').addEventListener('click',()=>{if(job)run(advance);});
  $('pt-retry').addEventListener('click',()=>{if(!job||!confirm('Generate a new drawing sheet? This makes another billable image API request.'))return;
    run(async()=>{status('Regenerating the drawing sheet…');job=await request('regenerate',job.id,{revision:job.artwork.revision});render();await advance();});});
  $('pt-recompose').addEventListener('click',()=>{
    if(!job||job.post||!job.artwork.sheet)return;
    const primary=$('pt-recompose-style').value;
    run(async()=>{status('Recomposing covers locally — no AI request…');job=await request('recompose',job.id,{primary,cta:$('pt-recompose-cta').checked?'1':'0'});render();status('Three new covers ready. Review them and choose the main cover.');});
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
