(() => {
  'use strict';
  const $=id=>document.getElementById(id);
  const form=$('pc-create'), article=$('pc-article'), history=$('pc-history');
  const csrf=form.elements.csrf.value;
  const generate=$('pc-generate'), resume=$('pc-resume'), pause=$('pc-pause');
  const canGenerate=!generate.disabled;
  let job=null,running=false,paused=false;
  function status(message,error=false){const box=$('pc-status');box.textContent=message;box.classList.toggle('error',error);}
  function estimate(){
    const n=Number(form.elements.count.value)||0,g=Number(form.elements.grid.value)||4;
    const requests=Math.ceil(n/g);
    $('pc-estimate').textContent=n>=4&&n<=60?requests+' image '+(requests===1?'request':'requests')+' + 1 text request. 5 varied covers composed locally.':'Choose 4–60 drawings.';
  }
  function syncCategory(){
    const custom=form.elements.category.value==='__custom__';
    $('pc-custom-category-field').hidden=!custom;
    form.elements.custom_category.required=custom;
    form.elements.custom_category.disabled=!custom||running;
  }
  form.elements.category.addEventListener('change',syncCategory);syncCategory();
  function syncPalette(){
    const pink=form.elements.cover_palette_group.value==='pink-violet';
    const mono=form.querySelector('input[name=cover_primary][value=aesthetic-ink]');
    if(pink&&mono.checked)form.querySelector('input[name=cover_primary][value=auto]').checked=true;
    mono.disabled=running||pink;
  }
  form.elements.cover_palette_group.addEventListener('change',syncPalette);syncPalette();
  const extras=['cta','colored','sticker'];
  function syncExtras(){
    const enabled=Object.fromEntries(extras.map(key=>[key,form.elements['cover_'+key].checked]));
    for(const key of ['cta','sticker']){
      $('pc-'+key+'-field').hidden=!enabled[key];
      form.elements['cover_'+key+'_text'].disabled=running||!enabled[key];
    }
    document.querySelector('.pc-red-sample').classList.toggle('is-off',!enabled.cta);
    document.querySelector('.pc-color-sample').classList.toggle('is-off',!enabled.colored);
    document.querySelector('.pc-sticker-sample').classList.toggle('is-off',!enabled.sticker);
    const n=Number(form.elements.count.value)||20;
    const ctaText={auto:'Free download',download:'Free download',all_pages:'Get all '+n+' free pages',print:'Download & print'};
    const stickerText={auto:'PRINT AT HOME',print:'PRINT AT HOME',free:'100% FREE',pages:n+' PRINTABLE PAGES'};
    form.elements.cover_cta_text.querySelector('option[value=all_pages]').textContent=ctaText.all_pages;
    form.elements.cover_sticker_text.querySelector('option[value=pages]').textContent=n+' printable pages';
    $('pc-cta-sample').replaceChildren(document.createTextNode(ctaText[form.elements.cover_cta_text.value]+' '),element('span','↓'));
    $('pc-sticker-sample').textContent=stickerText[form.elements.cover_sticker_text.value];
    const names=[enabled.cta?'red button + border':null,enabled.colored?'partially colored preview':null,enabled.sticker?'sticker':null].filter(Boolean);
    if(!names.length)$('pc-extra-summary').textContent='Five classic covers (no optional enhancements).';
    else if(form.elements.cover_mix.value==='all')$('pc-extra-summary').textContent='All color covers will include: '+names.join(', ')+'. Aesthetic Ink stays black and white.';
    else{
      const counts=[enabled.cta?'2 red button + border':null,enabled.colored?'1 partially colored':null,enabled.sticker?'1 sticker':null].filter(Boolean);
      const classics=5-(enabled.cta?2:0)-(enabled.colored?1:0)-(enabled.sticker?1:0);
      $('pc-extra-summary').textContent='Random mix: '+[...counts,classics+' classic'].join(' · ')+'.';
    }
  }
  form.addEventListener('input',()=>{estimate();syncExtras();});estimate();syncExtras();
  async function request(action,id,fields={}){
    const body=new FormData();
    for(const [key,value] of Object.entries({csrf,action,id,...fields}))body.set(key,value);
    const response=await fetch('/admin/pinterest-collections.php',{method:'POST',body,credentials:'same-origin',cache:'no-store'});
    let data;try{data=await response.json();}catch{throw new Error('No valid server response. Reload the collection to recover its saved progress.');}
    if(!response.ok||!data.collection)throw new Error(data.error||'The operation could not finish.');
    return data.collection;
  }
  function element(tag,text,cls){const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el;}
  function image(path,alt,version){const img=element('img');img.src=version?path+'?online-footer='+encodeURIComponent(version):path;img.alt=alt;img.loading='lazy';return img;}
  function appendHistory(){
    if(!job)return;
    let opt=Array.from(history.options).find(o=>o.value===job.id);
    if(!opt){opt=element('option');opt.value=job.id;history.append(opt);}
    opt.textContent=(job.post?job.post.title:job.settings.topic)+' · '+(job.post?job.post.status:'In progress');history.value=job.id;
  }
  function showDrawings(){
    const list=$('pc-drawings');list.replaceChildren();
    $('pc-drawings-card').hidden=!job.drawings.length;
    job.drawings.forEach(d=>{
      const item=element('div',undefined,'pc-drawing'),a=element('a');a.href=d.path;a.target='_blank';a.rel='noopener';a.append(image(d.path,d.alt,d.online_footer));
      item.append(a,element('strong',d.title),element('small',d.category+' / '+d.subcategory));list.append(item);
    });
  }
  function render(){
    appendHistory();showDrawings();
    const done=job.drawings.length,total=job.settings.count;
    $('pc-progress').hidden=false;$('pc-bar').max=total+2;$('pc-bar').value=done+(job.planned?1:0)+(job.post?1:0);
    $('pc-progress-label').textContent=done+' / '+total+' drawings · '+(job.post?'Article and 5 covers ready':job.planned?'Article plan ready':'Planning article');
    resume.hidden=running||!!job.post||!canGenerate;pause.hidden=!running;
    $('pc-review').hidden=!job.post;
    if(job.post){
      for(const key of ['title','excerpt','seo_title','seo_description','content'])article.elements[key].value=job.post[key]||'';
      article.elements.reviewed.checked=false;
      const list=$('pc-covers');list.replaceChildren();
      job.covers.forEach((p,i)=>{
        const card=element('div',undefined,'pc-cover'),label=element('label','Pin title','sa-field'),input=element('input');
        input.name='pinTitle'+i;input.value=p.title;input.required=true;input.maxLength=100;label.append(input);
        const desc=element('label','Description','sa-field'),area=element('textarea');area.name='pinDescription'+i;area.value=p.description;area.required=true;area.maxLength=350;area.rows=4;desc.append(area);
        card.append(image(p.image,p.alt,p.cover_palette_group==='pink-violet'?'pink-violet-'+p.online_footer:p.online_footer));
        if(p.template_name)card.append(element('small',(i===0?'Main cover · ':'')+p.template_name+(p.palette_id==='monochrome'?'':' · '+(p.palette_id||'')),'pc-cover-design'));
        if(p.cover_extras){
          const x=p.cover_extras,labels=[];
          if(x.cta)labels.push(x.cta_text+(p.cover_palette_group==='pink-violet'?' + matching border':' + red border'));
          if(x.colored)labels.push('Partially colored example');
          else if(x.colored_requested)labels.push('Coloring preview skipped — no suitable closed areas');
          if(x.sticker)labels.push(x.sticker_text);
          card.append(element('small',labels.join(' · ')||'Classic design','pc-cover-enhancements'));
        }
        card.append(label,desc);
        list.append(card);
      });
      const draft=job.post.status==='draft';
      $('pc-draft-actions').hidden=!draft;
      $('pc-published').hidden=job.post.status!=='published';
      $('pc-public-link').href=job.post.url;
      for(const field of article.querySelectorAll('input,textarea'))field.readOnly=!draft;
    }
  }
  function busy(active){
    running=active;generate.disabled=active||!canGenerate;history.disabled=active;
    resume.hidden=active||!job||!!job.post||!canGenerate;pause.hidden=!active;
    for(const field of form.querySelectorAll('input:not([type=hidden]),select,textarea'))field.disabled=active;
    $('pc-brand').disabled=active;
    syncCategory();syncPalette();syncExtras();
  }
  async function run(){
    if(running||!job||job.post)return;
    busy(true);paused=false;
    try{
      while(!job.post&&!paused){
        const sheet=Math.floor(job.drawings.length/job.settings.grid);
        status(!job.planned?'Writing the article plan and drawing descriptions…':job.drawings.length<job.settings.count?'Generating image sheet '+(sheet+1)+' of '+job.sheets+'…':'Creating five covers, ZIP and article draft…');
        job=await request('next',job.id,{sheet:String(sheet)});
        render();
      }
      status(job.post?'Draft ready. Review the drawings and publish when you are satisfied.':'Paused. Your completed steps are saved.');
    }catch(error){status(error.message+' Use Continue generation after checking the current progress.',true);}
    finally{busy(false);}
  }
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(running||!canGenerate)return;
    const fields=Object.fromEntries(new FormData(form).entries());delete fields.csrf;
    const id=crypto.randomUUID().replaceAll('-','');busy(true);status('Creating collection…');$('pc-review').hidden=true;
    try{job=await request('create',id,fields);render();busy(false);await run();}
    catch(error){status(error.message,true);busy(false);}
  });
  pause.addEventListener('click',()=>{paused=true;status('Pausing after the current request finishes…');});
  resume.addEventListener('click',async()=>{
    if(running||!job)return;busy(true);
    try{job=await request('state',job.id);render();busy(false);await run();}
    catch(error){status(error.message,true);busy(false);}
  });
  history.addEventListener('change',async()=>{
    if(!history.value||running)return;busy(true);
    try{job=await request('state',history.value);render();status(job.post?'Collection loaded.':'Saved collection loaded. Continue generation when ready.');}
    catch(error){status(error.message,true);}
    finally{busy(false);}
  });
  async function save(publish){
    if(running||!job||!job.post||!article.reportValidity())return;
    if(publish&&!article.elements.reviewed.checked){status('Please review the artwork, article and publication rights first.',true);return;}
    if(publish&&!window.confirm('Publish this article and make all downloads public?'))return;
    const data={};for(const key of ['title','excerpt','seo_title','seo_description','content'])data[key]=article.elements[key].value;
    data.reviewed=article.elements.reviewed.checked?'1':'0';data.pins=job.covers.map((_,i)=>({title:article.elements['pinTitle'+i].value,description:article.elements['pinDescription'+i].value}));
    busy(true);$('pc-save').disabled=true;$('pc-publish').disabled=true;
    try{job=await request(publish?'publish':'save',job.id,{article:JSON.stringify(data)});render();status(publish?'Article published. Your five covers are ready in Covers.':'Draft saved.');}
    catch(error){status(error.message,true);}
    finally{busy(false);$('pc-save').disabled=false;$('pc-publish').disabled=false;}
  }
  $('pc-brand').addEventListener('click',async()=>{
    if(running||!job||!job.post)return;
    busy(true);status('Adding the online-coloring footer and refreshing the covers…');
    try{job=await request('brand',job.id);render();status('Online-coloring footers and covers updated.');}
    catch(error){status(error.message,true);}
    finally{busy(false);}
  });
  article.addEventListener('submit',event=>{event.preventDefault();save(false);});
  $('pc-publish').addEventListener('click',()=>save(true));
})();
