const assert = require('node:assert/strict');
const { generationState, beginGeneratedBatch, HEADERS, DAILY, MAX, slot, schedulePlan, scheduleContext, planSlot, localDay, prepare, makeCsv, ownUrl, generateSubjects, subjectLines, mockupRooms, pinsPerArtwork } = require('../dist/admin/pinterest.js');
const base='https://sophiaarthouse.com/';
const start='2026-12-28';
const first={image:base+'assets/prints/rose.webp',media:base+'uploads/blog/rose.jpg',title:'Rose "study"',board:'Vintage Botanical Prints',description:'Flower, vintage art',link:base+'art/rose/',keywords:'vintage, botanical'};
assert.equal(DAILY,7);
assert.equal(MAX,196);
assert.deepEqual(slot(start,0), {local:'2026-12-28 08:00',utc:'2026-12-28T13:00:00'});
assert.deepEqual(slot(start,6), {local:'2026-12-28 21:00',utc:'2026-12-29T02:00:00'});
assert.deepEqual(slot(start,7), {local:'2026-12-29 08:00',utc:'2026-12-29T13:00:00'});
assert.equal(slot(start,195).local,'2027-01-24 21:00');
assert.equal(HEADERS[2],'Pinterest board');
const csv=makeCsv([first],start,base,start);
assert.ok(csv.includes('"Rose ""study"""'));
assert.ok(csv.includes('"Flower, vintage art"'));
assert.ok(csv.includes('"2026-12-28T13:00:00"'));
assert.throws(()=>prepare([first,first],start,base,start),/Duplicate image/);
assert.throws(()=>prepare([first],'2026-12-27',base,start),/today/);
assert.throws(()=>prepare([{...first,title:'=IMPORTXML('}],start,base,start),/unsafe/);
assert.throws(()=>makeCsv([{...first,media:''}],start,base,start),/Convert WebP/);
assert.throws(()=>ownUrl('https://evil.test/a.jpg',base,true),/public HTTPS/);
assert.throws(()=>ownUrl('/admin/',base),/public page/);
const batch=Array.from({length:196},(_,i)=>({...first,image:base+'assets/pin'+i+'.webp',media:base+'uploads/pin'+i+'.jpg'}));
const schedule=prepare(batch,start,base,start,true);
assert.equal(schedule.length,196);
assert.equal(makeCsv(batch,start,base,start).split('\r\n').length,198);
assert.equal(new Set(schedule.map(r=>r[6])).size,196);
assert.throws(()=>makeCsv([...batch,first],start,base,start),/196/);
assert.throws(()=>slot('2026-02-30',0),/valid start date/);
console.log('Pinterest planner tests passed: seven daily, 196 per 28 days, UTC timestamps, CSV and URL safety.');

const pairs=batch.map((r,i)=>({...r,pair_id:String(Math.floor(i/2)),variant:i%2?'mockup':'artwork'}));
const pairSchedule=schedulePlan(pairs);
assert.equal(pairSchedule.days,28);
assert.equal(new Set(pairSchedule.slots).size,196);
for(let i=0;i<196;i+=2)assert.notEqual(Math.floor(pairSchedule.slots[i]/7),Math.floor(pairSchedule.slots[i+1]/7));
assert.equal(schedulePlan(pairs.slice(0,2)).days,2);
for(let n=1;n<=196;n++){
  const p=schedulePlan(pairs.slice(0,n));
  assert.equal(new Set(p.slots).size,n);
  assert.ok(p.slots.every(i=>i<196));
}
console.log('Paired artwork and mockup schedule tests passed.');

const themes=['botanical','botanical-drawing','botanical-monochrome','floral','landscape','storybook','still-life','abstract','minimalist','nature','illustration'];
for (const theme of themes) {
    const generated=[];
    for(let i=0;i<25;i++) {
        const subjects=generateSubjects(theme,generated,[],()=>0.5);
        assert.equal(subjects.length,7);
        assert.equal(new Set(subjects).size,7);
        for (const subject of subjects) {
            assert.ok(subject.length<=110);
            assert.ok(!generated.includes(subject));
        }
        generated.push(...subjects);
    }
}
const previous=generateSubjects('botanical',[],[],()=>0.5);
assert.ok(generateSubjects('botanical',[],previous,()=>0.5).every(s=>!previous.includes(s)));
assert.deepEqual(subjectLines('One\n\nTwo\r\n Three '),['One','Two','Three']);
const auto=generateSubjects('auto',[],[],()=>0.5);
assert.equal(auto.length,7);
assert.equal(new Set(auto.map(x=>x.split(':')[0])).size,7);
assert.equal(generateSubjects('auto',auto,[],()=>0.5).filter(x=>auto.includes(x)).length,0);
console.log('Subject generator tests passed for all themes and automatic selection, without duplicate ideas.');

const morning=Date.parse('2026-12-28T12:15:00Z'); // 07:15 Cancún.
const today=scheduleContext(start,start,morning,5);
assert.equal(planSlot(today,0).local,'2026-12-28 12:15');
assert.equal(planSlot(today,0).utc,'2026-12-28T17:15:00');
assert.ok(today.firstSlots.slice(1).every(s=>s.local>'2026-12-28 13:15'));
const late=scheduleContext(start,start,Date.parse('2026-12-29T02:30:00Z'),5);
assert.equal(planSlot(late,0).local,'2026-12-29 02:30');
assert.equal(localDay(morning),start);
const ten=prepare(batch.slice(0,10),start,base,start,true,morning,5);
assert.equal(ten.length,10);
assert.ok(ten.every(r=>r[6]>='2026-12-28T17:15:00'));
const pairedToday=prepare(pairs.slice(0,14),start,base,start,true,morning);
assert.equal(pairedToday.length,14);
assert.equal(new Set(pairedToday.map(r=>r[6])).size,14);
console.log('Today: first slot five hours ahead, midnight rollover and remaining daily capacity passed.');

assert.deepEqual(mockupRooms('both','auto','above-bed'),['bedroom']);
assert.deepEqual(mockupRooms('both','auto','prints'),['living-room']);
assert.deepEqual(mockupRooms('both','both','prints'),['living-room','bedroom']);
assert.equal(pinsPerArtwork('both','both','prints'),3);
assert.equal(pinsPerArtwork('artwork','both','prints'),1);
assert.equal(pinsPerArtwork('mockup','both','prints'),2);
const triple=batch.slice(0,195).map((r,i)=>({...r,pair_id:'art-'+Math.floor(i/3)}));
const triplePlan=schedulePlan(triple);
assert.equal(triplePlan.days,28);
assert.equal(new Set(triplePlan.slots).size,195);
for(let i=0;i<195;i+=3)assert.equal(new Set(triplePlan.slots.slice(i,i+3).map(j=>Math.floor(j/7))).size,3);
const three=prepare(triple.slice(0,3),start,base,start,true,morning);
assert.equal(three.length,3);
console.log('Room selection, three Pins per artwork and distinct posting days passed.');

assert.deepEqual(generationState(7,14,true,false),{enabled:true,message:''});
assert.equal(generationState(7,MAX+1,true,false).enabled,false);
assert.equal(generationState(8,8,true,false).enabled,false);
assert.equal(generationState(7,7,false,false).enabled,false);
assert.equal(generationState(7,7,true,true).enabled,false);
const previousDraft=Array.from({length:77},(_,i)=>({id:'old-'+i}));
let started=false;
for(let i=0;i<7;i++){
    started=beginGeneratedBatch(previousDraft,started);
    previousDraft.push({id:'freebie-'+i});
}
assert.deepEqual(previousDraft.map(r=>r.id),Array.from({length:7},(_,i)=>'freebie-'+i));
started=beginGeneratedBatch(previousDraft,false);
previousDraft.push({id:'next'});
assert.deepEqual(previousDraft.map(r=>r.id),['next']);
console.log('Generation has no daily quota; per-run and CSV capacity checks remain.');

const todayMinimum=scheduleContext(start,start,morning);
assert.equal(planSlot(todayMinimum,0).local,'2026-12-28 10:15');
assert.equal(planSlot(todayMinimum,0).utc,'2026-12-28T15:15:00');
assert.equal(planSlot(scheduleContext(start,start,morning,8),0).local,'2026-12-28 15:15');
assert.equal(planSlot(scheduleContext(start,start,Date.parse('2026-12-29T03:30:00Z'),3),0).local,'2026-12-29 01:30');
assert.throws(()=>scheduleContext(start,start,morning,2),/3–24 hours/);
assert.throws(()=>scheduleContext(start,start,morning,25),/3–24 hours/);
assert.equal(planSlot(scheduleContext('2026-12-29',start,morning,8),0).local,'2026-12-29 08:00');
assert.equal(prepare(batch.slice(0,1),start,base,start,true,morning,3)[0][6],'2026-12-28T15:15:00');
assert.match(makeCsv(batch.slice(0,1),start,base,start,morning,8),/2026-12-28T20:15:00/);
console.log('Selectable 3–24 hour delay, UTC CSV, future dates and midnight rollover passed.');

for(const theme of ['freebie-coloring-kids','freebie-coloring-adults','freebie-watercolor','freebie-botanical','freebie-seasonal','freebie-bookmarks','freebie-wall-print']){
 const ideas=generateSubjects(theme,[],[],()=>0.5);assert.equal(ideas.length,7);assert.equal(new Set(ideas).size,7);assert.ok(ideas.every(x=>x.length<=110));
 const fresh=generateSubjects(theme,ideas,[],()=>0.5);assert.ok(fresh.every(x=>!ideas.includes(x)));
}
console.log('Seven Freebies content types produce distinct printable subjects.');
