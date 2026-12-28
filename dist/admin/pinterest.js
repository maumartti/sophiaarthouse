'use strict';
(() => {
    const DAILY = 5, MAX = 150, HOURS = [9, 12, 15, 18, 21];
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
    function prepare(rows, start, base, today, requireJpeg = false) {
        if (!rows.length || rows.length > MAX) throw new Error('Choose between 1 and 150 distinct Pins.');
        if (parseDay(start) < parseDay(today)) throw new Error('Choose tomorrow or a later date.');
        const originals = new Set(), exported = new Set();
        return rows.map((row, index) => {
            try {
                const value = validateRow(row, base, requireJpeg);
                const original = ownUrl(row.image, base, true);
                if (originals.has(original) || exported.has(value.image)) throw new Error('Duplicate image. Each Pin in this batch needs a distinct image.');
                originals.add(original); exported.add(value.image);
                return [value.title, value.image, value.board, '', value.description, value.link, slot(start, index).utc, value.keywords];
            } catch (err) { throw new Error('Pin ' + (index + 1) + ': ' + err.message); }
        });
    }
    function makeCsv(rows, start, base, today) {
        return [HEADERS, ...prepare(rows,start,base,today,true)].map(row => row.map(csvCell).join(',')).join('\r\n') + '\r\n';
    }
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { HEADERS, DAILY, MAX, parseDay, slot, ownUrl, prepare, makeCsv };
        return;
    }

    const cfg = JSON.parse(document.getElementById('pin-config').textContent);
    const $ = id => document.getElementById(id);
    const key = 'sophia-pinterest-draft-v1-' + cfg.owner;
    const start = $('pin-start');
    let rows = [], busy = false, storageWarning = false;
    try {
        const saved = JSON.parse(localStorage.getItem(key) || '{}');
        if (Array.isArray(saved.rows)) rows = saved.rows.filter(row => {
            try { ownUrl(row.image, cfg.baseUrl, true); return true; } catch { return false; }
        }).slice(0, MAX);
        if (saved.start && parseDay(saved.start) >= parseDay(cfg.tomorrow)) start.value = saved.start;
    } catch { /* The draft can still be used without browser storage. */ }

    function persist() {
        try { localStorage.setItem(key, JSON.stringify({rows, start:start.value})); }
        catch { if (!storageWarning) { storageWarning = true; status('Browser storage is unavailable. Save your CSV before leaving.',true); } }
    }
    function status(message, error = false) {
        $('pin-status').textContent = message;
        $('pin-status').classList.toggle('error', error);
    }
    function setBusy(value) {
        busy = value;
        document.querySelectorAll('#pin-export,#pin-clear,#pin-add-all,#pin-upload,#pin-start,#pin-search,#pin-files,#pin-custom-board,#pin-custom-link,#pin-custom-description,#pin-custom-keywords,#pin-catalog button,#pin-queue input,#pin-queue textarea,#pin-queue button').forEach(el => el.disabled = value);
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
        rows.forEach((row,i) => {
            const box = element('article','pin-row');
            const info = element('div'), img = element('img');
            img.src = row.media || row.image; img.alt = row.title; img.loading = 'lazy';
            let when = 'Select a date';
            try { when = slot(start.value,i).local; } catch {}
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
        $('pin-count').textContent = rows.length + ' / ' + MAX;
        $('pin-days').textContent = String(Math.ceil(rows.length/DAILY));
        let range = '—';
        try { if(rows.length) range = start.value.slice(5) + ' → ' + slot(start.value,rows.length-1).local.slice(5,10); } catch {}
        $('pin-range').textContent = range;
        $('pin-export').disabled = busy || !rows.length;
        $('pin-clear').disabled = busy || !rows.length;
        renderCatalog(); renderQueue();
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
    $('pin-search').addEventListener('input',renderCatalog);
    $('pin-start').addEventListener('change',()=>{ persist(); refresh(); });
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
        if (files.length + rows.length > MAX) return status('This batch is limited to 150 Pins.',true);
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
        try { prepare(rows,start.value,cfg.baseUrl,cfg.tomorrow); }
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
            const csv = makeCsv(rows,start.value,cfg.baseUrl,cfg.tomorrow);
            const url=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));
            const link=element('a');
            link.href=url; link.download='sophia-pinterest-'+start.value+'.csv';
            document.body.append(link); link.click(); link.remove();
            setTimeout(()=>URL.revokeObjectURL(url),1000);
            status('CSV downloaded: '+rows.length+' Pins across '+Math.ceil(rows.length/DAILY)+' days. Import it in Pinterest Business to publish on schedule.');
        } catch(err) { status(err.message,true); }
        finally { setBusy(false); }
    });
    refresh();
})();
