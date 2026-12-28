'use strict';
(() => {
    const DAILY = 7, MAX = 196, HOURS = [8, 10, 12, 15, 17, 19, 21];
    const HEADERS = ['Title', 'Media URL', 'Pinterest board', 'Thumbnail', 'Description', 'Link', 'Publish date', 'Keywords'];
    const cut = (value, limit) => [...String(value || '')].slice(0, limit).join('');
    function parseDay(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) throw new Error('Choose a valid start date.');
        const time = Date.parse(value + 'T00:00:00Z');
        if (!Number.isFinite(time) || new Date(time).toISOString().slice(0,10) !== value) throw new Error('Choose a valid start date.');
        return time;
    }
    function slot(start, index) {
        const day = parseDay(start) + Math.floor(index / DAILY) * 86400000;
        const hour = HOURS[index % DAILY];
        // Cancún uses UTC−5 year-round; Pinterest's bulk timestamps use UTC.
        return {
            local: new Date(day).toISOString().slice(0,10) + ' ' + String(hour).padStart(2,'0') + ':00',
            utc: new Date(day + (hour + 5) * 3600000).toISOString().slice(0,19)
        };
    }
    function ownUrl(input, base, media = false) {
        let url;
        try { url = new URL(input, base); } catch { throw new Error('Enter a valid website URL.'); }
        const origin = new URL(base).origin;
        if (url.origin !== origin || url.protocol !== 'https:' || url.username || url.password) {
            throw new Error('Use a public HTTPS URL from Sophia Art House.');
        }
        if (/^\/(?:admin|account|private-downloads)(?:\/|$)/i.test(url.pathname)) throw new Error('Use a public page or image.');
        if (media && (!/\.(?:jpg|jpeg|png|webp)$/i.test(url.pathname) || url.search || url.hash)) throw new Error('Use a direct JPG, PNG or WebP image URL.');
        return url.href;
    }
    function csvCell(value) {
        const str = String(value ?? '');
        // Prevent a spreadsheet opening the CSV from interpreting text as a formula.
        if (/^[\s]*[=+\-@]/.test(str)) throw new Error('A CSV field starts with an unsafe spreadsheet formula character. Edit the text.');
        return '"' + str.replace(/"/g, '""') + '"';
    }
    function validateRow(row, base, requireJpeg = false) {
        const title = String(row.title || '').trim();
        const board = String(row.board || '').trim();
        const description = String(row.description || '').trim();
        const keywords = String(row.keywords || '').trim();
        if (!title || [...title].length > 100) throw new Error('Title is required (maximum 100 characters).');
        if (!board || [...board].length > 100) throw new Error('Enter a board name of up to 100 characters.');
        if ([...description].length > 500) throw new Error('Description exceeds 500 characters.');
        if (!String(row.link || '').trim()) throw new Error('Enter a destination URL.');
        if (!String(row.image || '').trim()) throw new Error('Select an image.');
        const image = ownUrl(row.media || row.image, base, true);
        if (requireJpeg && !/\.(?:jpe?g|png)$/i.test(new URL(image).pathname)) throw new Error('Convert WebP images before downloading.');
        const link = ownUrl(row.link, base);
        [title, board, description, keywords].forEach(csvCell);
        return { title, board, description, keywords, image, link };
    }
    // If today is selected, start at the chosen delay (at least three hours).
    // Subsequent fixed-hour slots must be at least an hour later.
    function localDay(nowMs) {
        return new Date(nowMs-5*3600000).toISOString().slice(0,10);
    }
    function scheduleContext(start,today,nowMs,delayHours=3) {
        if(parseDay(start)<parseDay(today))throw new Error('Choose today or a later date.');
        if(start!==today||!Number.isFinite(nowMs))return {start,firstSlots:null,capacity:DAILY};
        if(!Number.isInteger(delayHours)||delayHours<3||delayHours>24)throw new Error('Choose a delay of 3–24 hours.');
        const first=Math.ceil((nowMs+delayHours*3600000)/60000)*60000;
        const day=localDay(first);
        const local=new Date(first-5*3600000).toISOString().slice(0,16).replace('T',' ');
        const firstSlots=[{local,utc:new Date(first).toISOString().slice(0,19)}];
        for(let i=0;i<DAILY&&firstSlots.length<DAILY;i++){
            const candidate=slot(day,i);
            if(Date.parse(candidate.utc+'Z')>=first+3600000)firstSlots.push(candidate);
        }
        return {start:day,firstSlots,capacity:firstSlots.length};
    }
    function planSlot(context,index) {
        return index<DAILY&&context.firstSlots?context.firstSlots[index]:slot(context.start,index);
    }
    // Keep variants of the same artwork on separate days. Use the most
    // free day capacity for pairs; fill remaining daily slots with singles.
    function schedulePlan(rows,firstCapacity=DAILY) {
        if(!rows.length)return {slots:[],days:0};
        if(!Number.isInteger(firstCapacity)||firstCapacity<1||firstCapacity>DAILY)throw new Error('Invalid first-day schedule.');
        const groups=new Map(),singles=[];
        rows.forEach((row,i)=>{
            if(!row.pair_id)singles.push(i);
            else{
                if(!groups.has(row.pair_id))groups.set(row.pair_id,[]);
                groups.get(row.pair_id).push(i);
            }
        });
        const paired=[...groups.values()].filter(g=>g.length>1).sort((a,b)=>b.length-a.length);
        for(const g of groups.values())if(g.length===1)singles.push(g[0]);
        const minDays=Math.max(Math.ceil((rows.length+DAILY-firstCapacity)/DAILY),...paired.map(g=>g.length));
        for(let days=minDays;days<=28;days++){
            const bins=Array.from({length:days},()=>[]);
            const caps=bins.map((_,i)=>i===0?firstCapacity:DAILY);
            let fits=true;
            for(const group of paired){
                const choices=bins.map((bin,i)=>({i,n:caps[i]-bin.length})).filter(x=>x.n>0).sort((a,b)=>b.n-a.n||a.i-b.i);
                if(choices.length<group.length){fits=false;break;}
                group.forEach((index,j)=>bins[choices[j].i].push(index));
            }
            if(!fits)continue;
            singles.sort((a,b)=>a-b).forEach(index=>{
                const bin=bins.find((b,i)=>b.length<caps[i]);
                if(!bin){fits=false;return;}
                bin.push(index);
            });
            if(!fits)continue;
            if(!bins[0].length){
                const later=bins.find((bin,i)=>i>0&&bin.length);
                if(later)bins[0].push(later.shift());
            }
            const slots=[];
            bins.forEach((bin,d)=>bin.sort((a,b)=>a-b).forEach((index,j)=>{slots[index]=d*DAILY+j;}));
            return {slots,days:Math.floor(Math.max(...slots)/DAILY)+1};
        }
        throw new Error('This batch cannot fit within 28 days. Remove a few Pins or start tomorrow.');
    }
    function prepare(rows,start,base,today,requireJpeg=false,nowMs,delayHours=3) {
        if(!rows.length||rows.length>MAX)throw new Error('Choose between 1 and 196 distinct Pins.');
        const context=scheduleContext(start,today,nowMs,delayHours);
        const originals=new Set(),exported=new Set();
        const plan=schedulePlan(rows,context.capacity);
        return rows.map((row,index)=>{
            try {
                const value=validateRow(row,base,requireJpeg);
                const original=ownUrl(row.image,base,true);
                if(originals.has(original)||exported.has(value.image))throw new Error('Duplicate image. Each Pin in this batch needs a distinct image.');
                originals.add(original);exported.add(value.image);
                return [value.title,value.image,value.board,'',value.description,value.link,planSlot(context,plan.slots[index]).utc,value.keywords];
            } catch(err){throw new Error('Pin '+(index+1)+': '+err.message);}
        }).sort((a,b)=>a[6].localeCompare(b[6]));
    }
    function makeCsv(rows,start,base,today,nowMs,delayHours=3) {
        return [HEADERS,...prepare(rows,start,base,today,true,nowMs,delayHours)].map(row=>row.map(csvCell).join(',')).join('\r\n')+'\r\n';
    }
    const suggestions = {
        'freebie-coloring-kids':['A smiling teddy bear with a heart','A friendly dinosaur in a garden','A curious kitten and a ball of yarn','A happy dolphin jumping over waves','A little fox with autumn leaves','A unicorn under a rainbow','A sleepy puppy in a basket','A butterfly beside flowers','A rabbit holding a carrot','A simple castle with clouds','An elephant splashing water','A cozy woodland cottage','A bee beside a sunflower','A penguin in a scarf','A cheerful turtle near a pond'],
        'freebie-coloring-adults':['A heart-shaped floral mandala','An intricate woodland mushroom arrangement','A decorative peacock feather','A detailed butterfly and wildflowers','A mandala of roses and leaves','An ornate garden gate with ivy','A pattern of seashells and coral','A gothic botanical arch','A cozy cottage among flowers','A geometric mandala with petals','A night garden with moths','An intricate fern arrangement','A vintage teacup with floral designs','A garden of poppies and daisies','An ornamental celestial moon'],
        'freebie-watercolor':['Simple lavender sprigs','A vase of wildflowers','Two delicate tulips','An olive branch with leaves','A rose and rosebud','A little woodland mushroom cluster','A simple eucalyptus wreath','A stem of daffodils','A bluebell branch','A loose bouquet of daisies','Three autumn leaves','A single magnolia blossom','A simple butterfly','A sprig of rosemary','A delicate peony'],
        'freebie-botanical':['A branch of olive leaves','A bunch of wild roses','Three woodland mushrooms','A fern with curled fronds','A botanical study of lavender','A tulip with leaves','A cluster of poppies','A field of daisies','A bunch of chamomile','A wreath of eucalyptus','A blooming magnolia branch','A maple leaf and acorns','A sunflower and seed head','A delicate orchid','A sprig of ivy'],
        'freebie-seasonal':['Valentine teddy bear and hearts','Valentine flower bouquet','Spring bunny and Easter eggs','Spring tulips and butterflies','Summer seashells and beach toys','A summer picnic basket','Autumn pumpkins and oak leaves','Halloween friendly ghosts and pumpkins','Winter snowflakes and mittens','A Christmas tree and gifts','New Year stars and confetti','A Thanksgiving harvest basket','Spring garden birds','A winter woodland fox','A Halloween friendly black cat'],
        'freebie-bookmarks':['Woodland mushrooms and leaves','Wildflowers and butterflies','Cottagecore garden motifs','Hearts and flowers','Moon and stars','Books and cozy teacups','Fern fronds and acorns','Ocean shells and waves','Cute woodland animals','Rose bouquets and leaves','Botanical herbs','Autumn leaves and pumpkins','Garden birds','Winter snowflakes','Simple geometric motifs'],
        'freebie-wall-print':['Vintage-inspired fern illustration','A quiet misty landscape','A watercolor sprig of lavender','An antique-style mushroom study','A soft abstract botanical arrangement','A cottage garden rose','A peaceful forest landscape','A vintage bird illustration','A delicate wildflower bouquet','A minimalist olive branch','A meadow at dawn','A still life with pears','An old-style seashell study','A peaceful mountain silhouette','A botanical magnolia illustration'],
        botanical:['Wild roses and fern leaves','Lavender stems in bloom','Delicate lily of the valley','A branch of olive leaves','Blue cornflower specimens','Wild chamomile flowers','Eucalyptus and seed pods','Soft pink peony blossoms','A climbing jasmine vine','A maidenhair fern study','White anemones and leaves','An artichoke with intricate foliage','Orange nasturtium blooms','A red poppy against ivory paper','Dried grasses and seed heads','A magnolia branch in spring'],
        'botanical-drawing':['A graphite study of fern fronds','A pencil sketch of wild roses','A botanical drawing of oak leaves','A delicate magnolia pencil drawing','A graphite study of eucalyptus leaves','A botanical sketch of poppy stems','A pencil drawing of climbing ivy','A botanical pencil study of lavender','A delicate graphite lily study','A botanical sketch of rosemary','An orchid pencil illustration','A delicate drawing of olive leaves','A tulip botanical sketch','A wildflower graphite study','A botanical drawing of seed pods','A pencil drawing of a monstera leaf'],
        'botanical-monochrome':['Black and white botanical illustration of ferns','Monochrome wildflower engraving','Black and white study of olive leaves','Monochrome magnolia botanical illustration','Black and white poppy stems','Black and white botanical drawing of orchids','Monochrome rose and thorn illustration','Black and white fern and seed pod art','Monochrome botanical study of ivy','Black and white eucalyptus study','Monochrome lily illustration','Black and white dandelion seed heads','Monochrome botanical print of maple leaves','Black and white botanical study of rosemary','Monochrome tulip engraving','Black and white botanical art of young olive branches'],
        floral:['Pink and cream garden roses','Blue hydrangeas in a simple vase','Wildflowers in a meadow at dawn','White tulips with soft green leaves','Cottage garden sweet peas','Coral dahlias and delicate foliage','A loose bouquet of lavender','Lemon-yellow ranunculus','Delicate white cosmos blossoms','A meadow of tiny daisies','Dusky pink magnolias','Violet irises and soft shadows','A wreath of white flowers','Blush carnations and green stems'],
        landscape:['Rolling hills in gentle morning mist','A quiet coastal village at sunrise','A meadow with a winding path','A peaceful lake beneath mountains','Golden grasses by a river','A quiet forest with soft light','A Tuscan-inspired countryside','A small sailboat on a calm bay','A moonlit field of wildflowers','A rustic hillside orchard','A misty valley at first light','A flowering tree beside a stream','A sandy coastal trail','A peaceful winter mountain scene'],
        storybook:['A woodland tea cottage with lanterns','A tiny house surrounded by wildflowers','A sleepy fox under a leafy tree','A woodland bookshop on a rainy day','A fairy-tale garden gate','A cozy window with potted herbs','A rabbit carrying a little basket','A quiet mushroom village at dusk','An autumn forest reading nook','A winding stone path to a cottage','A little bakery beside a meadow','A squirrel gathering acorns','A moonlit bridge over a stream','An enchanting cottage kitchen'],
        'still-life':['Pears in an antique ceramic bowl','Lemons on a linen tablecloth','A vase of herbs and old books','A teacup and rose petals','A rustic pitcher with olive branches','Oranges in a woven basket','A candle and dried flowers','Pomegranates on a wooden table','Apples beside a small ceramic jug','Figs and leaves on ivory linen','A simple vase with tulips','A cluster of plums and branches','An arrangement of shells','Apricots and a pale blue bowl'],
        abstract:['Warm terracotta organic shapes','Layers of soft olive and cream','Muted blue forms and fine lines','Sculptural charcoal shapes','Golden ochre and sand geometry','Ocean-inspired flowing forms','Soft pink and taupe brush marks','Balanced circles in warm neutrals','Organic arches in earthy tones','A gentle study of light and shadow','Muted coral lines and shapes','Sage green geometric rhythm','An airy abstract landscape','Quiet cream and blue layered forms'],
        illustration:['An antique compass on a softly textured background','A graceful vintage bicycle with a basket','A quiet street with colorful rooftops','A delicate collection of seashells','An elegant antique teapot','An old book with flowering branches','A small boat in a quiet harbor','An antique typewriter beside a window','A whimsical collection of postage stamps','A classic lantern with delicate ornament','A collection of vintage musical instruments','A ceramic jug with a decorative motif','A quiet doorway framed by vines','An antique clock with ornamental details'],
        nature:['A small robin on a leafy branch','A delicate butterfly with wildflowers','A pair of swallows in flight','A woodland deer among ferns','An owl resting above a meadow','A hummingbird near a blossom','An elegant crane beside water','A fox in a field of grasses','A squirrel on an oak branch','A songbird in a garden','A rabbit under clover leaves','A dragonfly in a quiet meadow','A graceful heron by reeds','A bluebird on a spring branch','An illustrated collection of woodland birds','A hare beneath a flowering tree'],
        minimalist:['A simple olive branch','A quiet mountain silhouette','Delicate wildflower line drawing','One ceramic vase silhouette','A bird in flight as a fine line','A single stem and leaf','A peaceful hillside outline','Abstract arch and circle','A tiny sailing boat silhouette','A graceful fern frond drawing','Minimal meadow grasses','A simple crescent moon','Thin lines suggesting ocean waves','An elegant magnolia outline']
    };
    const subjectDetails = [
        'an airy composition','a muted earthy palette','subtle antique paper texture',
        'delicate fine-line details','soft tonal transitions','warm cream accents',
        'balanced asymmetry','gentle natural light','quiet neutral tones','rich subtle textures',
        'sage green accents','dusty rose accents','soft blue accents','ochre accents',
        'a refined vintage mood','an elegant central composition','a quiet romantic mood',
        'soft layered tones','an understated decorative style','a graceful flowing composition',
        'a carefully balanced arrangement','warm sepia accents','natural organic details',
        'a sophisticated muted palette'
    ];
    function generateSubjects(theme, used=[], previous=[], random=Math.random) {
        if(theme==='auto'){
            const prefixes={botanical:'Vintage botanical print: ','botanical-drawing':'Botanical pencil drawing: ','botanical-monochrome':'Black and white botanical illustration: ',floral:'Floral watercolor: ',landscape:'Landscape: ',storybook:'Storybook art: ','still-life':'Still life: ',abstract:'Abstract art: ',nature:'Wildlife illustration: ',minimalist:'Minimalist art: '};
            const categories=Object.keys(prefixes);
            for(let i=categories.length-1;i>0;i--){
                const j=Math.floor(random()*(i+1));
                [categories[i],categories[j]]=[categories[j],categories[i]];
            }
            const result=[];
            for(const category of categories){
                const prefix=prefixes[category];
                const strip=value=>String(value).startsWith(prefix)?String(value).slice(prefix.length):String(value);
                const next=generateSubjects(category,used.map(strip),previous.map(strip),random).find(value=>[...prefix+value].length<=110);
                if(next)result.push(prefix+next);
                if(result.length===7)return result;
            }
            return result;
        }
        const ideas=suggestions[theme]||[];
        const normalize=value=>String(value||'').trim().toLowerCase();
        const blocked=new Set([...used,...previous].map(normalize));
        const shuffle=list=>{
            for(let i=list.length-1;i>0;i--){
                const j=Math.floor(random()*(i+1));
                [list[i],list[j]]=[list[j],list[i]];
            }
            return list;
        };
        const result=[], chosenBases=new Set();
        // Prefer completely new subjects. Then offer fresh compositions of
        // previously used motifs, with no duplicate motifs within a batch.
        for(const base of shuffle([...ideas])){
            if(!blocked.has(normalize(base))){
                result.push(base);chosenBases.add(base);
                if(result.length===7)return result;
            }
        }
        for(const base of shuffle([...ideas])){
            if(chosenBases.has(base))continue;
            const details=theme.startsWith('freebie-')?['a spacious composition','a distinct arrangement of motifs','a simpler composition','a more detailed design','a different angle','a centered arrangement','a graceful asymmetrical layout','an airy composition']:subjectDetails;
            const options=shuffle([...details]).map(detail=>base+' — '+detail);
            const fresh=options.find(value=>!blocked.has(normalize(value))&&[...value].length<=110);
            if(fresh){result.push(fresh);chosenBases.add(base);}
            if(result.length===7)break;
        }
        return result;
    }
    function mockupRooms(mode,setting,focus) {
        if(mode==='artwork')return [];
        if(setting==='both')return ['living-room','bedroom'];
        if(setting==='bedroom'||(setting==='auto'&&focus==='above-bed'))return ['bedroom'];
        return ['living-room'];
    }
    function pinsPerArtwork(mode,setting,focus) {
        return Number(mode!=='mockup')+mockupRooms(mode,setting,focus).length;
    }
    function subjectLines(value) {
        return String(value||'').split(/\r?\n/).map(s=>s.trim()).filter(Boolean);
    }
    // Generation is independent of daily publication slots and previous API usage.
    function generationState(count,pins,enabled,busy) {
        const valid=count>=1&&count<=7;
        const full=pins>MAX;
        const message=count>7?'Enter at most seven subjects.':full?'Too many Pins in the new batch.':'';
        return {enabled:enabled&&!busy&&valid&&!full,message};
    }
    // Replace the previous draft only when the first new Pin is ready.
    function beginGeneratedBatch(rows,started) {
        if(!started) rows.splice(0,rows.length);
        return true;
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { generationState, beginGeneratedBatch, HEADERS, DAILY, MAX, parseDay, slot, ownUrl, schedulePlan, scheduleContext, planSlot, localDay, prepare, makeCsv, generateSubjects, subjectLines, mockupRooms, pinsPerArtwork };
        return;
    }

    const cfg = JSON.parse(document.getElementById('pin-config').textContent);
    const $ = id => document.getElementById(id);
    const key = 'sophia-pinterest-draft-v1-' + cfg.owner;
    const start = $('pin-start');
    const delay = $('pin-start-delay');
    const delayHours = () => Number(delay.value);
    let rows = [], busy = false, storageWarning = false;
    const ai = cfg.ai || {enabled:false,themes:{}};
    try {
        const saved = JSON.parse(localStorage.getItem(key) || '{}');
        if (Array.isArray(saved.rows)) rows = saved.rows.filter(row => {
            try { ownUrl(row.image, cfg.baseUrl, true); return true; } catch { return false; }
        }).slice(0, MAX);
        if (saved.start && parseDay(saved.start) >= parseDay(cfg.today||cfg.tomorrow)) start.value = saved.start;
        if (Number.isInteger(saved.delayHours)&&saved.delayHours>=3&&saved.delayHours<=24) delay.value=String(saved.delayHours);
    } catch { /* The draft can still be used without browser storage. */ }

    // Use the server-provided product links without overwriting custom Pin links.
    const publicHome=ownUrl(cfg.baseUrl,cfg.baseUrl);
    const freebiesHome=new URL('/freebies/',cfg.baseUrl).href;
    for(const row of rows){
        const item=cfg.items.find(x=>x.image===row.image);
        if(item?.product_url&&row.link===publicHome){row.link=item.product_url;row.product_url=item.product_url;}
        if(item?.freebie_url){row.freebie_url=item.freebie_url;if(row.link===freebiesHome)row.link=item.freebie_url;}
    }
    function persist() {
        try { localStorage.setItem(key, JSON.stringify({rows, start:start.value, delayHours:delayHours()})); }
        catch { if (!storageWarning) { storageWarning = true; status('Browser storage is unavailable. Save your CSV before leaving.',true); } }
    }
    function status(message, error = false) {
        $('pin-status').textContent = message;
        $('pin-status').classList.toggle('error', error);
    }
    function setBusy(value) {
        busy = value;
        document.querySelectorAll('#pin-export,#pin-clear,#pin-add-all,#pin-upload,#pin-start,#pin-start-delay,#pin-search,#pin-files,#pin-custom-board,#pin-custom-link,#pin-custom-description,#pin-custom-keywords,#pin-ai-theme,#pin-ai-quality,#pin-ai-mode,#pin-ai-room,#pin-ai-focus,#pin-ai-link,#pin-ai-subjects,#pin-ai-suggest,#pin-ai-generate,#pin-freebie-title,#pin-freebie-draft,#pin-catalog button,#pin-queue input,#pin-queue textarea,#pin-queue button').forEach(el => el.disabled = value);
        if (!value) refresh();
    }
    function element(tag, className, content) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (content !== undefined) el.textContent = content;
        return el;
    }
    function btn(label, handler) {
        const el = element('button','sa-button secondary',label);
        el.type = 'button'; el.addEventListener('click',handler); return el;
    }
    function normalized(row) {
        return { ...row, title:cut(row.title,100), board:cut(row.board,100), description:cut(row.description,500), keywords:String(row.keywords || ''), media:row.media || '' };
    }
    function add(row) {
        const original = ownUrl(row.image,cfg.baseUrl,true);
        if (rows.length >= MAX || rows.some(r => r.image === original)) return false;
        rows.push(normalized({...row,image:original}));
        return true;
    }
    function visible() {
        const query = $('pin-search').value.trim().toLowerCase();
        return cfg.items.filter(item => !query || (item.title + ' ' + item.board + ' ' + item.kind).toLowerCase().includes(query));
    }
    function renderCatalog() {
        const root = $('pin-catalog'); root.replaceChildren();
        const selected = new Set(rows.map(row => row.image));
        for (const item of visible()) {
            const tile = element('article','pin-tile');
            const img = element('img'); img.src = item.image; img.alt = item.title; img.loading = 'lazy';
            const button = btn(selected.has(item.image) ? 'Added' : 'Add Pin', () => { if (!busy && add(item)) { persist(); refresh(); } });
            button.disabled = busy || rows.length >= MAX || selected.has(item.image);
            tile.append(img,element('strong','',item.title),element('small','',item.kind),button);
            if(item.variant==='artwork' && item.id && ai.enabled) {
                for(const room of ['living-room','bedroom']){
                    const label=room==='bedroom'?'Bedroom':'Living room';
                    const existing=cfg.items.find(r=>r.variant==='mockup'&&r.pair_id===item.id&&(r.mockup_room||'living-room')===room);
                    const already=existing&&selected.has(existing.image);
                    const mock=btn(already?label+' mockup added':(existing?'Add ':'Create ')+label.toLowerCase()+' mockup',async()=>{
                        if(busy||rows.length>=MAX)return;
                        setBusy(true);
                        try {
                            const result=await createMockup(item,room);
                            const added=add(result);persist();
                            aiStatus(added?label+' mockup saved and added. No image API charge.':'Mockup is already in the batch.');
                        } catch(err){aiStatus(err.message,true);}
                        finally{setBusy(false);}
                    });
                    mock.disabled=busy||rows.length>=MAX||Boolean(already);
                    tile.append(mock);
                }
            }
            if(item.freebie_url){const a=element('a','sa-button secondary','View published free set');a.href=item.freebie_url;a.target='_blank';a.rel='noopener noreferrer';tile.append(a);}
            if(item.product_url){
                const a=element('a','sa-button secondary','View product');a.href=item.product_url;a.target='_blank';a.rel='noopener noreferrer';
                tile.append(a);
                tile.append(element('small','','Shop preview · $6.99'));
            } else if(item.variant==='artwork'&&item.id&&cfg.productsReady){
                const publish=btn('Add to shop · $6.99',async()=>{
                    if(busy||!confirm('Publish this artwork as a $6.99 digital product preview? Purchases and downloads remain disabled.'))return;
                    setBusy(true);
                    try {
                        const body=new FormData();body.append('csrf',cfg.csrf);body.append('action','publish_product_preview');body.append('source',item.id);
                        const response=await fetch('/admin/pinterest.php',{method:'POST',body,credentials:'same-origin'});
                        const data=await response.json();
                        if(!response.ok||!data.url)throw new Error(data.error||'Could not publish product preview.');
                        const url=ownUrl(data.url,cfg.baseUrl);
                        for(const row of [...cfg.items,...rows]){
                            if(row.pair_id!==item.id)continue;
                            row.product_url=url;
                            if(row.link===publicHome)row.link=url;
                        }
                        persist();aiStatus('Product preview published. Existing draft Pins with a home destination now link to the product.');
                    } catch(err){aiStatus(err.message,true);}
                    finally{setBusy(false);}
                });
                publish.disabled=busy;tile.append(publish);
            }
            root.append(tile);
        }
        if (!root.children.length) root.append(element('p','','No matching images.'));
        $('pin-add-all').disabled = busy || rows.length === MAX || !visible().some(item=>!selected.has(item.image));
    }
    function field(row, name, label, multiline, limit, wide) {
        const wrap = element('label','sa-field' + (wide ? ' pin-wide':''));
        wrap.append(document.createTextNode(label));
        const input = element(multiline ? 'textarea' : 'input');
        input.value = row[name] || '';
        if (limit) input.maxLength = limit;
        if (name === 'link') input.type = 'url';
        input.disabled = busy;
        input.addEventListener('input', () => { row[name] = input.value; persist(); });
        wrap.append(input); return wrap;
    }
    function renderQueue() {
        const root = $('pin-queue'); root.replaceChildren();
        if (!rows.length) {
            root.append(element('p','','No Pins yet. Choose art from the catalogue or upload your own images.')); return;
        }
        let plan,ctx;
        try{const now=Date.now();ctx=scheduleContext(start.value,localDay(now),now,delayHours());plan=schedulePlan(rows,ctx.capacity);}catch{}
        rows.forEach((row,i) => {
            const box = element('article','pin-row');
            const info = element('div'), img = element('img');
            img.src = row.media || row.image; img.alt = row.title; img.loading = 'lazy';
            let when = 'Select a date';
            try { when = planSlot(ctx,plan.slots[i]).local; } catch {}
            info.append(img,element('span','pin-when',when));
            const fields = element('div','pin-fields');
            fields.append(field(row,'title','Title',false,100,true),field(row,'board','Board',false,100,false),
                field(row,'link','Destination URL',false,0,false),field(row,'description','Description',true,500,true),
                field(row,'keywords','Keywords',false,0,true));
            const remove = btn('Remove',()=>{ if (!busy) { rows.splice(i,1); persist(); refresh(); } });
            remove.classList.add('pin-remove'); remove.disabled = busy;
            box.append(info, fields, remove); root.append(box);
        });
    }
    function refresh() {
        const today=localDay(Date.now());
        start.min=today;
        $('pin-start-delay-field').hidden=start.value!==today;
        $('pin-count').textContent = rows.length + ' / ' + MAX;
        let range='—',days=0,valid=true;
        try{
            const now=Date.now(),ctx=scheduleContext(start.value,localDay(now),now,delayHours()),plan=schedulePlan(rows,ctx.capacity);
            days=plan.days;
            if(rows.length){const slots=plan.slots.map(i=>planSlot(ctx,i).local).sort();range=slots[0].slice(5,10)+' → '+slots.at(-1).slice(5,10);}
        }catch(err){valid=false;if(rows.length)status(err.message,true);}
        $('pin-days').textContent=String(days);
        $('pin-range').textContent=range;
        $('pin-export').disabled=busy||!rows.length||!valid;
        $('pin-clear').disabled = busy || !rows.length;
        renderCatalog(); renderQueue();
        updateAI();
    }
    // Use real JPEG files instead of relying on Pinterest to accept WebP. The
    // browser converts existing public previews without requiring PHP GD.
    async function jpegBlob(source) {
        let img;
        if (typeof source === 'string') {
            const url = ownUrl(source,cfg.baseUrl,true);
            img = await new Promise((resolve,reject)=>{
                const image = new Image();
                image.onload = ()=>resolve(image); image.onerror=()=>reject(new Error('Could not load image: '+url)); image.src=url;
            });
        } else {
            if (source.size > 20*1024*1024) throw new Error('Image exceeds 20 MB.');
            const url = URL.createObjectURL(source);
            try { img = await new Promise((resolve,reject)=>{
                const image = new Image(); image.onload=()=>resolve(image); image.onerror=()=>reject(new Error('Invalid image file.')); image.src=url;
            }); } finally { URL.revokeObjectURL(url); }
        }
        const w = img.naturalWidth, h = img.naturalHeight;
        if (!w || !h || w > 12000 || h > 12000) throw new Error('Invalid image dimensions.');
        const scale = Math.min(1, 1800 / Math.max(w,h));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1,Math.round(w*scale)); canvas.height = Math.max(1,Math.round(h*scale));
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('This browser cannot convert images.');
        ctx.fillStyle = '#fff'; ctx.fillRect(0,0,canvas.width,canvas.height); ctx.drawImage(img,0,0,canvas.width,canvas.height);
        return new Promise((resolve,reject)=>canvas.toBlob(blob=>blob ? resolve(blob) : reject(new Error('Image conversion failed.')),'image/jpeg',0.90));
    }
    async function upload(source) {
        const blob = await jpegBlob(source);
        const body = new FormData();
        body.append('csrf',cfg.csrf); body.append('action','upload_image'); body.append('image',blob,'pinterest.jpg');
        const response = await fetch('/admin/pinterest.php',{method:'POST',body,credentials:'same-origin'});
        let data;
        try { data = await response.json(); } catch { throw new Error('Upload failed. Sign in again or check the server upload configuration.'); }
        if (!response.ok || !data.url) throw new Error(data.error || 'Upload failed.');
        return ownUrl(data.url,cfg.baseUrl,true);
    }
    function loadImage(url) {
        return new Promise((resolve,reject)=>{
            const image=new Image();
            image.onload=()=>resolve(image);
            image.onerror=()=>reject(new Error('Could not load the artwork or room template.'));
            image.src=url;
        });
    }
    async function createMockup(art,roomName='living-room') {
        if(!['living-room','bedroom'].includes(roomName))throw new Error('Invalid room setting.');
        const existing=cfg.items.find(item=>item.variant==='mockup'&&item.pair_id===art.id&&(item.mockup_room||'living-room')===roomName);
        if(existing)return existing;
        const background=roomName==='bedroom'?window.SOPHIA_BEDROOM_MOCKUP_BACKGROUND:window.SOPHIA_MOCKUP_BACKGROUND;
        if(!background)throw new Error('The room template is missing. Reload this page.');
        const [room,artwork]=await Promise.all([loadImage(background),loadImage(ownUrl(art.image,cfg.baseUrl,true))]);
        const canvas=document.createElement('canvas');
        canvas.width=1024;canvas.height=1536;
        const ctx=canvas.getContext('2d');
        if(!ctx)throw new Error('This browser cannot create the mockup.');
        ctx.drawImage(room,0,0,1024,1536);
        // A subtle wooden frame, cream mat and shadow on the empty wall.
        const bedroom=roomName==='bedroom';
        const x=bedroom?265:235,y=105,w=bedroom?494:554,h=bedroom?740:820;
        ctx.save();
        ctx.shadowColor='rgba(39,29,20,.31)';ctx.shadowBlur=23;
        ctx.shadowOffsetX=9;ctx.shadowOffsetY=16;
        ctx.fillStyle='#70503b';ctx.fillRect(x,y,w,h);ctx.restore();
        const frame=ctx.createLinearGradient(x,y,x+w,y+h);
        frame.addColorStop(0,'#a2805e');frame.addColorStop(.46,'#78583c');frame.addColorStop(1,'#59412c');
        ctx.fillStyle=frame;ctx.fillRect(x,y,w,h);
        ctx.fillStyle='#4c3b2f';ctx.fillRect(x+12,y+12,w-24,h-24);
        ctx.fillStyle='#f7f1e4';ctx.fillRect(x+16,y+16,w-32,h-32);
        const aw=bedroom?426:478,ah=aw*1.5,ax=(1024-aw)/2,ay=y+(h-ah)/2;
        ctx.fillStyle='#b4a999';ctx.fillRect(ax-2,ay-2,aw+4,ah+4);
        ctx.drawImage(artwork,ax,ay,aw,ah);
        const blob=await new Promise((resolve,reject)=>canvas.toBlob(b=>b?resolve(b):reject(new Error('Mockup conversion failed.')),'image/jpeg',.9));
        const body=new FormData();
        body.append('csrf',cfg.csrf);body.append('action','save_mockup');body.append('source',art.id);body.append('room',roomName);body.append('image',blob,'mockup.jpg');
        const response=await fetch('/admin/pinterest.php',{method:'POST',body,credentials:'same-origin'});
        let data;
        try{data=await response.json();}catch{throw new Error('Could not save mockup. Reload the library and try Create / add mockup.');}
        if(!response.ok||!data.row)throw new Error(data.error||'Could not save mockup.');
        ownUrl(data.row.image,cfg.baseUrl,true);
        const artProduct=cfg.items.find(x=>x.id===art.id)?.product_url;
        if(artProduct){data.row.product_url=artProduct;if(data.row.link===publicHome)data.row.link=artProduct;}
        cfg.items.unshift(data.row);
        return data.row;
    }
    function aiStatus(message,error=false) {
        $('pin-ai-status').textContent=message;
        $('pin-ai-status').classList.toggle('error',error);
    }
    function updateAI() {
        const count=subjectLines($('pin-ai-subjects').value).length;
        const freebie=$('pin-ai-theme').value.startsWith('freebie-');
        if(freebie)$('pin-ai-mode').value='artwork';
        const mode=$('pin-ai-mode').value;
        $('pin-ai-mode').disabled=busy||freebie;
        $('pin-ai-focus').disabled=busy||freebie;
        const pins=count*pinsPerArtwork(mode,$('pin-ai-room').value,$('pin-ai-focus').value);
        $('pin-ai-room').disabled=busy||mode==='artwork';
        const generate=$('pin-ai-generate');
        generate.textContent=count>=1&&count<=7?'Generate '+count+(freebie?(count===1?' freebie':' freebies'):(count===1?' artwork':' artworks'))+' · '+pins+(pins===1?' Pin':' Pins'):'Generate and add to batch';
        const state=generationState(count,pins,ai.enabled,busy);
        $('pin-ai-batch-summary').textContent=state.message;
        generate.disabled=!state.enabled;
        const selected=rows.filter(r=>r.variant==='freebie'&&r.id&&!r.freebie_url);
        $('pin-freebie-draft').disabled=busy||selected.length<1||selected.length>7||$('pin-freebie-title').value.trim().length<5;
        $('pin-freebie-title').disabled=busy;
    }
    $('pin-ai-theme').addEventListener('change',()=>{
        const freebie=$('pin-ai-theme').value.startsWith('freebie-');
        const link=$('pin-ai-link');if(freebie&&(link.value===publicHome||!link.value))link.value=freebiesHome;
        if(!freebie&&link.value===freebiesHome)link.value=publicHome;
        updateAI();
    });
    $('pin-freebie-title').addEventListener('input',updateAI);
    $('pin-freebie-draft').addEventListener('click',async()=>{
        if(busy)return;
        const selected=rows.filter(r=>r.variant==='freebie'&&r.id&&!r.freebie_url);
        const title=$('pin-freebie-title').value.trim();
        if(selected.length<1||selected.length>7)return aiStatus('Choose 1–7 unpublished freebies in the batch.',true);
        if(!confirm('Create an unpublished Freebies article draft with '+selected.length+' printable designs? Review and publish it from the blog editor.'))return;
        setBusy(true);
        const result=$('pin-freebie-result');result.replaceChildren();
        try{
            const body=new FormData();body.append('csrf',cfg.csrf);body.append('action','create_freebie_draft');body.append('title',title);body.append('sources',JSON.stringify(selected.map(r=>r.id)));
            const response=await fetch('/admin/pinterest.php',{method:'POST',body,credentials:'same-origin'});const data=await response.json();
            if(!response.ok||!data.edit_url||!/^\/admin\/\?tab=edit&id=[0-9]+$/.test(data.edit_url))throw new Error(data.error||'Could not create the Freebies draft.');
            const a=element('a','sa-button secondary','Open and review collection');a.href=data.edit_url;a.target='_blank';a.rel='noopener noreferrer';
            result.append(element('p','','Collection '+data.status+'. Publish it, then reload this Pinterest planner so the matching Pins link to the published collection.'),a);
        }catch(err){result.textContent=err.message;result.classList.add('error');}
        finally{setBusy(false);}
    });
    $('pin-ai-subjects').addEventListener('input',updateAI);
    $('pin-ai-mode').addEventListener('change',updateAI);
    $('pin-ai-room').addEventListener('change',updateAI);
    $('pin-ai-focus').addEventListener('change',updateAI);
    $('pin-ai-suggest').addEventListener('click',()=>{
        if(busy)return;
        const used=[...cfg.items,...rows].map(r=>String(r.subject||r.title||'').split(' | ')[0]);
        const previous=subjectLines($('pin-ai-subjects').value);
        const fresh=generateSubjects($('pin-ai-theme').value,used,previous);
        if(!fresh.length)return aiStatus('All ideas in this theme have been used. Write new subjects or choose another theme.',true);
        $('pin-ai-subjects').value=fresh.join('\n');
        updateAI();
        aiStatus(fresh.length+' new ideas ready. No API requests used. Edit or generate the artworks when ready.');
    });
    $('pin-ai-generate').addEventListener('click',async()=>{
        if(busy||!ai.enabled)return;
        const subjects=subjectLines($('pin-ai-subjects').value);
        const theme=$('pin-ai-theme').value, quality=$('pin-ai-quality').value, freebie=theme.startsWith('freebie-'), focus=freebie?'prints':$('pin-ai-focus').value, mode=freebie?'artwork':$('pin-ai-mode').value;
        const link=$('pin-ai-link').value.trim();
        if(!subjects.length||subjects.length>7) return aiStatus('Enter 1–7 subjects, one per line.',true);
        if(subjects.some(s=>[...s].length<3||[...s].length>110||/^[=+\-@]/.test(s)) || new Set(subjects.map(s=>s.toLowerCase())).size!==subjects.length) return aiStatus('Use distinct subjects between 3 and 110 characters.',true);
        const roomSetting=$('pin-ai-room').value;
        const rooms=mockupRooms(mode,roomSetting,focus);
        const pinCount=subjects.length*pinsPerArtwork(mode,roomSetting,focus);
        if(pinCount>MAX) return aiStatus('Too many Pins in the new batch.',true);
        try { ownUrl(link,cfg.baseUrl); if(!link) throw new Error('Enter a public destination URL.'); }
        catch(err){return aiStatus(err.message,true);}
        if(!confirm('Generate '+subjects.length+(freebie?' printable freebies':' artworks')+' using '+subjects.length+' paid OpenAI requests and add '+pinCount+' Pins? '+(freebie?'Review the printable designs before creating a collection. ':'Mockups use no additional image API requests. ')+'No automatic retries.'+(rows.length?' The new batch will replace the previous draft of '+rows.length+' Pins. Saved images remain in the library. Download your previous CSV first if needed.':'')))return;
        setBusy(true);
        let count=0, batchStarted=false;
        const addGenerated=(pin)=>{
            batchStarted=beginGeneratedBatch(rows,batchStarted);
            if(!add(pin))throw new Error('Image saved, but not added. Find it in the library.');
            persist();
        };
        try {
            for(const subject of subjects){
                aiStatus('Generating '+(count+1)+' of '+subjects.length+': '+subject+'…');
                const body=new FormData();
                body.append('csrf',cfg.csrf);body.append('action','generate_image');body.append('theme',theme);
                body.append('subject',subject);body.append('quality',quality);body.append('link',link);body.append('focus',focus);
                const response=await fetch('/admin/pinterest.php',{method:'POST',body,credentials:'same-origin'});
                let data;
                try { data=await response.json(); }
                catch { throw new Error('Generation response was interrupted. Reload and check the saved image library before retrying; the API may have billed the attempt.'); }
                if(!response.ok||!data.row)throw new Error(data.error||'The image was not returned.');
                const row=data.row;
                ownUrl(row.image,cfg.baseUrl,true);
                cfg.items.unshift(row);
                count++;
                if(mode!=='mockup') {
                    addGenerated(row);
                }
                for(const room of rooms){
                    aiStatus('Creating '+room+' mockup for '+subject+' (no extra API charge)…');
                    const mock=await createMockup(row,room);
                    addGenerated(mock);
                }
            }
            $('pin-ai-subjects').value='';
            aiStatus(count+(freebie?' printable freebies':' artworks')+' created; '+pinCount+' Pins added to the draft. '+(freebie?'Review the designs and create a Freebies article before exporting.':'Review the images and text before exporting.'));
        } catch(err) {
            $('pin-ai-subjects').value=subjects.slice(count).join('\n');
            aiStatus(count+' images saved before an error: '+err.message+(!freebie&&count>0?' Use the room mockup buttons on a saved artwork to finish it without paying again.':''),true);
        } finally {setBusy(false);}
    });

    $('pin-search').addEventListener('input',renderCatalog);
    $('pin-start').addEventListener('change',()=>{ persist(); refresh(); });
    delay.addEventListener('change',()=>{ persist(); refresh(); });
    $('pin-add-all').addEventListener('click',()=>{
        if (busy) return;
        let count=0;
        visible().forEach(item=>{ if(add(item)) count++; });
        persist(); refresh(); status(count+' images added.');
    });
    $('pin-clear').addEventListener('click',()=>{
        if (busy || !confirm('Clear this draft? Download and import any completed batch first.')) return;
        rows=[]; persist(); refresh(); status('Batch cleared. Uploaded JPEGs remain public.');
    });
    $('pin-upload').addEventListener('click',async()=>{
        if (busy) return;
        const files = [...$('pin-files').files];
        if (!files.length) return status('Select original image files first.',true);
        if (files.length + rows.length > MAX) return status('This batch is limited to 196 Pins.',true);
        const board = $('pin-custom-board').value.trim(), link = $('pin-custom-link').value.trim();
        const description = $('pin-custom-description').value.trim(), keywords = $('pin-custom-keywords').value.trim();
        if (!board || !link) return status('Enter a board and destination URL.',true);
        try { ownUrl(link,cfg.baseUrl); [board,description,keywords].forEach(csvCell); }
        catch(err) { return status(err.message,true); }
        setBusy(true);
        let count = 0;
        try {
            for (const file of files) {
                status('Uploading original image '+(count+1)+' of '+files.length+'…');
                const image = await upload(file);
                const title = cut(file.name.replace(/\.[^.]+$/,'').replace(/[-_]+/g,' ').trim(),100) || 'Original artwork';
                add({image,media:image,title,board,link,description,keywords,kind:'Upload'});
                count++; persist();
            }
            $('pin-files').value = ''; status(count+' images added. Review their English titles and descriptions.');
        } catch(err) { status(count+' added before an error: '+err.message,true); }
        finally { setBusy(false); }
    });
    $('pin-export').addEventListener('click',async()=>{
        if(busy)return;
        if(rows.some(r=>r.variant==='freebie'&&!r.freebie_url&&(r.link===freebiesHome||r.link===publicHome)))return status('Publish the Freebies collection first and reload the planner, or provide a specific public destination for each freebie.',true);
        try { const now=Date.now(); prepare(rows,start.value,cfg.baseUrl,localDay(now),false,now,delayHours()); }
        catch(err) { return status(err.message,true); }
        setBusy(true);
        try {
            for (let i=0;i<rows.length;i++) {
                const row=rows[i];
                if (/\.webp$/i.test(new URL(row.media||row.image).pathname)) {
                    status('Preparing Pinterest JPEG '+(i+1)+' of '+rows.length+'…');
                    row.media=await upload(row.image); persist();
                }
            }
            const now=Date.now();
            const csv=makeCsv(rows,start.value,cfg.baseUrl,localDay(now),now,delayHours());
            const url=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));
            const link=element('a');
            link.href=url; link.download='sophia-pinterest-'+start.value+'.csv';
            document.body.append(link); link.click(); link.remove();
            setTimeout(()=>URL.revokeObjectURL(url),1000);
            status('CSV downloaded: '+rows.length+' Pins across '+schedulePlan(rows,scheduleContext(start.value,localDay(now),now,delayHours()).capacity).days+' days. Import it in Pinterest Business to publish on schedule.');
        } catch(err) { status(err.message,true); }
        finally { setBusy(false); }
    });
    refresh();
})();
