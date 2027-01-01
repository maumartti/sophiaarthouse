"use strict";
// All storefront and Journal templates load this bundle, including existing posts.
(function(){
  if(document.querySelector('script[data-sophia-visit-tracker]'))return;
  const script=document.createElement('script');
  script.src='/assets/page-visits.js?v=1';
  script.async=true;
  script.setAttribute('data-sophia-visit-tracker','');
  document.head.append(script);
})();
const catalog=window.SOPHIA_CATALOG || {products:[],categories:[]};
const products=catalog.products;
const lang=document.documentElement.lang||"en";
const prefix=lang==="en"?"":"/"+lang;
const ui=window.SOPHIA_UI||{};
const t=k=>ui[k]||k;
const artPath=p=>p.url||prefix+"/art/"+p.slug+"/";
const bySlug=new Map(products.map(p=>[p.slug,p]));
const $=s=>document.querySelector(s);
const money=n=>new Intl.NumberFormat(lang==="en"?"en-US":lang,{style:"currency",currency:"USD"}).format(n);
const sizes={"8x8":0,"12x12":10,"16x16":20,"20x20":32,"8x12":0,"12x18":10,"16x24":20,"20x30":32};
const labelSize=k=>k.replace("x"," × ")+" "+t("inches");
function getStored(key, fallback){try{const v=JSON.parse(localStorage.getItem(key));return Array.isArray(v)?v:fallback}catch{return fallback}}
function store(key,val){try{localStorage.setItem(key,JSON.stringify(val))}catch{}}
const savedKey="sophia-favorites-v2",cartKey="sophia-cart-v2";
let saved=[...new Set(getStored(savedKey,[]).filter(x=>typeof x==="string"&&x.length<=180))];
let cart=getStored(cartKey,[]).filter(i=>i&&bySlug.has(i.slug)&&bySlug.get(i.slug).format!=="digital-preview"&&Object.hasOwn(sizes,i.size)).map(i=>({slug:i.slug,size:i.size,qty:Math.max(1,Math.min(20,Math.floor(Number(i.qty)||1)))}));
const html=x=>String(x).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const heart='<svg viewBox="0 0 24 24"><path d="M20.8 8.6c0 4-8.8 9.6-8.8 9.6S3.2 12.6 3.2 8.6A4.6 4.6 0 0 1 12 6.7a4.6 4.6 0 0 1 8.8 1.9Z"/></svg>';
function price(i){return bySlug.get(i.slug).price+sizes[i.size]}
function count(){if($("#bagCount"))$("#bagCount").textContent=cart.reduce((a,i)=>a+i.qty,0)}
function refreshHearts(){document.querySelectorAll("[data-favorite]").forEach(el=>{const on=saved.includes(el.dataset.favorite);el.setAttribute("aria-pressed",String(on));const p=bySlug.get(el.dataset.favorite);if(p)el.setAttribute("aria-label",(on?t("removeFavorite"):t("save"))+" "+p.name)})}
function card(p){return `<article class="product-card" data-product-card data-slug="${html(p.slug)}" data-price="${html(p.price)}" data-name="${html(p.name)}"><div class="product-visual"><a class="product-image" href="${html(artPath(p))}" aria-label="${html(t("view"))} ${html(p.name)}"><img class="print-image${p.aspect==="portrait"?" portrait-print":""}" src="${html(p.image||("/assets/prints/"+p.slug+".webp"))}" alt="${html(p.name)} · ${html(t("artwork"))}" width="${p.width||(p.aspect==="portrait"?1024:512)}" height="${p.height||(p.aspect==="portrait"?1536:512)}" loading="lazy"></a><button class="favorite-button" data-favorite="${html(p.slug)}" aria-label="${html(t("save"))} ${html(p.name)}" aria-pressed="false">${heart}</button></div><div class="product-info"><div><h3><a class="product-title" href="${html(artPath(p))}">${html(p.name)}</a></h3><p class="product-meta">${p.format==="digital-preview"?html(t("digitalPreview")):html(p.style)+" · "+html(t("print"))}</p></div><span class="price">${p.format==="digital-preview"?money(p.price)+" USD":html(t("from"))+" "+money(p.price)}</span></div></article>`}
function renderFavorites(){const el=$("#favoritesGrid");if(!el)return;const visible=saved.filter(s=>bySlug.has(s));el.innerHTML=visible.map(s=>card(bySlug.get(s))).join("");$("#favoritesEmpty").hidden=visible.length>0;refreshHearts()}
document.addEventListener("click",e=>{const btn=e.target.closest("[data-favorite]");if(!btn)return;const slug=btn.dataset.favorite;if(!bySlug.has(slug))return;saved=saved.includes(slug)?saved.filter(x=>x!==slug):[...saved,slug];store(savedKey,saved);refreshHearts();renderFavorites()});
const sort=$("#sort"),sortGrid=$("#sortableGrid");
const original=sortGrid?[...sortGrid.children]:[];
if(sort&&sortGrid){sort.addEventListener("change",()=>{let list=[...original];if(sort.value==="price-asc")list.sort((a,b)=>(a.dataset.price===""?Infinity:Number(a.dataset.price))-(b.dataset.price===""?Infinity:Number(b.dataset.price)));if(sort.value==="price-desc")list.sort((a,b)=>(a.dataset.price===""?Infinity:0)-(b.dataset.price===""?Infinity:0)||Number(b.dataset.price)-Number(a.dataset.price));if(sort.value==="name")list.sort((a,b)=>a.dataset.name.localeCompare(b.dataset.name));list.forEach(e=>sortGrid.append(e))})}
function renderSearch(){if(!$("#searchGrid"))return;const query=(new URLSearchParams(location.search).get("q")||"").trim().slice(0,200);$("#pageQuery").value=query;const normalize=v=>v.normalize("NFD").replace(/\p{Diacritic}/gu,"").toLocaleLowerCase(lang);const normalized=normalize(query);const terms=normalized.split(/\s+/).filter(Boolean);const list=products.filter(p=>{const target=[p.name,p.style,p.description,p.palette,p.searchTerms||"",...p.categories.map(c=>c.replaceAll("-"," "))].join(" ");return terms.every(t=>normalize(target).includes(t))});$("#searchGrid").innerHTML=list.map(card).join("");$("#searchCount").textContent=query?`${list.length} ${t(list.length===1?"artwork":"artworks")} ${t("matching")} “${query}”`:`${list.length} ${t("artworks")}`;$("#searchEmpty").hidden=list.length!==0}
renderSearch();
const form=$("#productForm");
if(form){const p=bySlug.get(form.dataset.slug);const sel=$("#printSize"),qty=$("#quantity");const refreshPrice=()=>{$("#detailPrice").innerHTML=money(p.price+sizes[sel.value])+" <small>USD</small>"};sel.addEventListener("change",refreshPrice);form.addEventListener("submit",e=>{e.preventDefault();const n=Number(qty.value);if(!Number.isInteger(n)||n<1||n>20)return;const old=cart.find(x=>x.slug===p.slug&&x.size===sel.value);if(old){old.qty=Math.min(20,old.qty+n)}else cart.push({slug:p.slug,size:sel.value,qty:n});store(cartKey,cart);count();$("#productMessage").innerHTML=html(t("added"))+' <a class="text-link" href="'+prefix+'/cart/">'+html(t("viewBag"))+'</a>' })}
function cartRow(i,index,editable){const p=bySlug.get(i.slug);const controls=editable?`<div class="cart-controls"><label for="cartQty${index}">${html(t("qty"))}</label><input id="cartQty${index}" type="number" min="1" max="20" value="${i.qty}" data-qty="${index}" aria-label="${html(t("quantityFor"))} ${html(p.name)}"><button class="text-link" data-remove="${index}">${html(t("remove"))}</button></div>`:`<p>${html(t("quantity"))}: ${i.qty}</p>`;return `<article class="cart-row"><a href="${artPath(p)}"><img src="/assets/prints/${p.slug}.webp" alt="${html(p.name)}" width="100" height="100" loading="lazy"></a><div><h3><a href="${artPath(p)}">${html(p.name)}</a></h3><p>${labelSize(i.size)} · ${html(t("unframed"))}</p>${controls}</div><strong>${money(price(i)*i.qty)}</strong></article>`}
const total=()=>cart.reduce((sum,i)=>sum+price(i)*i.qty,0);
function renderCart(){
 if($("#cartList")){$("#cartEmpty").hidden=cart.length>0;$("#cartLayout").hidden=cart.length===0;$("#cartList").innerHTML=cart.map((i,index)=>cartRow(i,index,true)).join("");$("#subtotal").textContent=money(total())}
 if($("#checkoutList")){$("#checkoutList").innerHTML=cart.length?cart.map((i,index)=>cartRow(i,index,false)).join(""):('<p>'+html(t("emptyBag"))+' <a class="text-link" href="'+prefix+'/shop/">'+html(t("browseArt"))+'</a></p>');$("#checkoutTotal").textContent=money(total())}
 count()
}
if($("#cartList")){$("#cartList").addEventListener("click",e=>{const b=e.target.closest("[data-remove]");if(b){cart.splice(Number(b.dataset.remove),1);store(cartKey,cart);renderCart()}});$("#cartList").addEventListener("change",e=>{if(e.target.matches("[data-qty]")){let i=cart[Number(e.target.dataset.qty)];if(i){i.qty=Math.max(1,Math.min(20,Math.floor(Number(e.target.value)||1)));store(cartKey,cart);renderCart()}}})}
const sb=$("#searchButton"),sp=$("#searchPanel"),sc=$("#searchClose"),menu=$("#menuButton"),mn=$(".mobile-nav");
function toggleSearch(on){sp.hidden=!on;sb.setAttribute("aria-expanded",String(on));if(on)$("#searchInput").focus()}
sb?.addEventListener("click",()=>toggleSearch(sp.hidden));sc?.addEventListener("click",()=>{toggleSearch(false);sb.focus()});
menu?.addEventListener("click",()=>{mn.hidden=!mn.hidden;menu.setAttribute("aria-expanded",String(!mn.hidden))});
document.addEventListener("keydown",e=>{if(e.key==="Escape"&&!sp.hidden){toggleSearch(false);sb.focus()}});
count();refreshHearts();renderFavorites();renderCart();


// Dynamic account and newsletter navigation, and recent published Journal posts.
;(() => {
 const labels={en:["My account","Subscribe to our newsletter"],es:["Mi cuenta","Suscribirme al boletín"],it:["Il mio account","Iscriviti alla newsletter"],fr:["Mon compte","S’abonner à la newsletter"],de:["Mein Konto","Newsletter abonnieren"],pt:["Minha conta","Assinar a newsletter"]};
 const locale=document.documentElement.lang||"en";
 const [account,newsletter]=labels[locale]||labels.en;
 const nav=document.querySelector(".utilities");
 if(nav&&!nav.querySelector(".sa-account-icon")){
  const a=document.createElement("a");a.className="icon-button sa-account-icon";a.href="/account/?lang="+encodeURIComponent(locale);a.title=account;a.setAttribute("aria-label",account);
  a.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>';
  nav.insertBefore(a,nav.querySelector(".bag-button"));
 }
 const mobile=document.querySelector(".mobile-nav");
 if(mobile){const a=document.createElement("a");a.href="/account/?lang="+encodeURIComponent(locale);a.textContent=account;mobile.append(a)}
 const footer=document.querySelector(".footer-grid");
 if(footer){const a=document.createElement("a");a.href="/newsletter/?lang="+encodeURIComponent(locale);a.textContent=newsletter;const brand=footer.querySelector(".footer-brand");if(brand)brand.append(a)}
 const isHome=location.pathname==="/"||location.pathname==="/"+locale+"/";
 if(!isHome)return;
 const grid=document.querySelector(".journal-grid");
 if(!grid)return;
 fetch("/blog-api/?lang="+encodeURIComponent(locale),{credentials:"same-origin"}).then(r=>r.ok?r.json():[]).then(posts=>{
  if(!Array.isArray(posts)||!posts.length)return;
  const frag=document.createDocumentFragment();
  for(const p of posts.slice(0,3)){
   if(typeof p.url!=="string"||!p.url.startsWith("/")||p.url.startsWith("//"))continue;
   const a=document.createElement("a");a.className="journal-card";a.href=p.url;
   const img=document.createElement("img");img.src=p.image;img.alt=p.title;img.width=512;img.height=512;img.loading="lazy";a.append(img);
   const h=document.createElement("h3");h.textContent=p.title;a.append(h);const text=document.createElement("p");text.textContent=p.excerpt;a.append(text);frag.append(a);
  }
  grid.prepend(frag);
  while(grid.children.length>3)grid.lastElementChild.remove();
 }).catch(()=>{});
})();

;document.querySelectorAll('footer a[href="/privacy/"]').forEach(a=>{a.href="/account/privacy.php"});

// Public previews published from the Pinterest panel. The static catalog is
// retained as a fallback; dynamic products are always non-purchasable previews.
;(() => {
 const path=location.pathname.replace(/^\/(es|it|fr|de|pt)(?=\/)/,"").replace(/\/$/,"")||"/";
 const onCatalog=sortGrid||$("#searchGrid")||$("#favoritesGrid")||path==="/";
 if(!onCatalog)return;
 const category=path.startsWith("/collections/")?path.slice("/collections/".length):null;
 fetch("/catalog-api/",{credentials:"same-origin"}).then(r=>r.ok?r.json():[]).then(list=>{
  if(!Array.isArray(list))return;
  const added=[];
  for(const p of list){
   if(!p||typeof p.slug!=="string"||!/^[a-z0-9-]{1,180}$/.test(p.slug)||bySlug.has(p.slug))continue;
   if(typeof p.name!=="string"||typeof p.description!=="string"||!Array.isArray(p.categories)||p.categories.some(c=>typeof c!=="string"))continue;
   if(typeof p.image!=="string"||!/^\/uploads\/blog\/[a-f0-9]{32}\.jpg$/.test(p.image))continue;
   if(p.url!=="/art/preview.php?slug="+encodeURIComponent(p.slug)||p.currency!=="USD"||!Number.isFinite(p.price)||p.price<0)continue;
   const product={...p,format:"digital-preview",aspect:"portrait",style:"Art print"};
   products.push(product);bySlug.set(product.slug,product);added.push(product);
  }
  if(sortGrid&&added.length){
   const related=path==="/shop"||path==="/new-arrivals"?added:category?added.filter(p=>p.categories.includes(category)):[];
   if(related.length){
    const template=document.createElement("template");template.innerHTML=related.map(card).join("");
    const cards=[...template.content.children];
    sortGrid.prepend(template.content);original.unshift(...cards);
    const count=$("#resultCount");if(count)count.textContent=sortGrid.children.length+" "+t("artworks");
    sort?.dispatchEvent(new Event("change"));
   }
  }
  if(path==="/"&&added.length){
   const section=document.createElement("section");section.className="art-section";
   const labels={en:"Latest artworks",es:"Nuevas obras",it:"Nuove opere",fr:"Nouvelles œuvres",de:"Neue Kunstwerke",pt:"Novas obras"};
   section.innerHTML='<div class="main-width section"><div class="section-heading"><h2>'+html(labels[lang]||labels.en)+'</h2><a class="text-link" href="'+prefix+'/new-arrivals/">'+html(({en:"View all",es:"Ver todas",it:"Vedi tutte",fr:"Tout voir",de:"Alle ansehen",pt:"Ver todas"})[lang]||"View all")+'</a></div><div class="product-grid">'+added.slice(0,8).map(card).join("")+'</div></div>';
   const main=document.querySelector("main");if(main)main.append(section);
  }
  renderSearch();renderFavorites();refreshHearts();
 }).catch(()=>{});
})();

/* Freebies is an English resource hub; link it from every locale without
   duplicating links already in the generated navigation. */
;(() => {
 const labels={en:"Freebies",es:"Recursos gratis",it:"Risorse gratuite",fr:"Ressources gratuites",de:"Gratis-Downloads",pt:"Recursos grátis"};
 for(const nav of document.querySelectorAll(".desktop-nav,.mobile-nav,.footer-grid > div:nth-child(2)")){
  if(nav.querySelector('a[href="/freebies/"]'))continue;
  const a=document.createElement("a");a.href="/freebies/";a.textContent=labels[lang]||labels.en;
  const journal=Array.from(nav.querySelectorAll("a")).find(el=>el.getAttribute("href")?.endsWith("/journal/"));
  if(journal)journal.after(a);else nav.append(a);
 }
})();

// Link the English cozy coloring gallery from existing storefront pages
// without duplicating navigation already emitted by the template.
;(() => {
 if(lang!=="en")return;
 const url="/freebies/cozy-bold-coloring-pages/";
 for(const nav of document.querySelectorAll(".desktop-nav,.mobile-nav,.footer-grid > div:nth-child(2)")){
  if(nav.querySelector('a[href="'+url+'"]'))continue;
  const freebies=nav.querySelector('a[href="/freebies/"]');
  if(!freebies)continue;
  const a=document.createElement("a");a.href=url;a.textContent="Cozy Coloring";
  if(location.pathname===url)a.setAttribute("aria-current","page");
  freebies.after(a);
 }
})();
