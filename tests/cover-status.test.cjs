const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const script = fs.readFileSync(path.join(__dirname,'../dist/admin/covers.js'),'utf8');

function element(text='') {
  const classes = new Set();
  return {textContent:text, hidden:false, disabled:false,
    classList:{toggle:(name,state)=>state?classes.add(name):classes.delete(name),contains:name=>classes.has(name)}};
}
function fixture(initial,reply) {
  const ids={'cover-feedback':element(),'cover-count-all':element('14'),'cover-count-pending':element('8'),'cover-count-used':element('6'),'cover-result-count':element('14 covers found.')};
  const badge=element(initial==='used'?'Used':'Pending'), date=element();
  const button=element(initial==='used'?'Mark as pending':'Mark as used');
  const action={value:initial==='used'?'pending':'used'};
  let removed=false,reloaded=false;
  const grid={children:[1,2,3],replaceWith:()=>{}};
  const card={...element(),querySelector:s=>s==='[data-cover-badge]'?badge:date, closest:()=>grid,remove:()=>{removed=true;grid.children.pop();}};
  card.classList.toggle('cover-card-used', initial==='used');
  let handler;
  const endpoint='/admin/covers.php?status=all&article=0&q=&page=1';
  // The actual hidden input masks form.action, reproducing the browser regression.
  const form={action,getAttribute:name=>name==='action'?endpoint:null,querySelector:s=>s==='button[type="submit"]'?button:action,closest:()=>card,addEventListener:(event,cb)=>{handler=cb;}};
  class FormData {constructor(){this.values=new Map([['post_id','42'],['cover_key','a'.repeat(64)],['action',action.value]])}set(k,v){this.values.set(k,v)}get(k){return this.values.get(k)}}
  const document={getElementById:id=>ids[id]||null,querySelectorAll:()=>[form],createElement:()=>({appendChild(){}})};
  const fetch=async(url,options)=>{assert.equal(url,endpoint);assert.equal(options.body.get('response'),'json');return reply};
  const window={fetch,FormData,location:{reload(){reloaded=true}}};
  vm.runInNewContext(script,{document,window,fetch,FormData,Number,Error});
  return {ids,badge,date,button,action,card,click:()=>handler({preventDefault(){}}),removed:()=>removed,reloaded:()=>reloaded};
}
(async()=>{
  const base={ok:true,post_id:42,cover_key:'a'.repeat(64),message:'Saved',matched:14,matches_filter:true};
  const first=fixture('pending',{ok:true,json:async()=>({...base,used:true,used_label:'Used Dec 29, 2026',counts:{all:14,pending:7,used:7}})});
  await first.click();
  assert.equal(first.ids['cover-count-all'].textContent,'14');
  assert.equal(first.ids['cover-count-pending'].textContent,'7');
  assert.equal(first.ids['cover-count-used'].textContent,'7');
  assert.equal(first.badge.textContent,'Used');
  assert.equal(first.card.classList.contains('cover-card-used'),true);
  assert.equal(first.button.textContent,'Mark as pending');
  assert.equal(first.action.value,'pending');
  assert.equal(first.date.hidden,false);
  assert.equal(first.removed(),false);
  assert.equal(first.button.disabled,false);
  const reverse=fixture('used',{ok:true,json:async()=>({...base,used:false,used_label:'',counts:{all:14,pending:9,used:5}})});
  await reverse.click();
  assert.equal(reverse.ids['cover-count-pending'].textContent,'9');
  assert.equal(reverse.badge.textContent,'Pending');
  assert.equal(reverse.card.classList.contains('cover-card-used'),false);
  assert.equal(reverse.date.hidden,true);
  assert.equal(reverse.button.textContent,'Mark as used');
  const failed=fixture('pending',{ok:false,json:async()=>({ok:false,error:'Database did not retain status'})});
  await failed.click();
  assert.equal(failed.ids['cover-count-pending'].textContent,'8');
  assert.equal(failed.badge.textContent,'Pending');
  assert.equal(failed.card.classList.contains('cover-card-used'),false);
  assert.equal(failed.ids['cover-feedback'].classList.contains('error'),true);
  assert.equal(failed.button.textContent,'Mark as used');
  console.log('Cover status UI: confirmed used/pending toggles, unchanged total, database rejection preserves the card.');
})().catch(error=>{console.error(error);process.exit(1)});


