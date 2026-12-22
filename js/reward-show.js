/* Global Reward Presentation System. No claims, rolls or wallet writes here. */
(()=>{
'use strict';
if(window.RewardShow)return;
const script=document.currentScript, root=new URL('../',script.src);
const {player,token}=script.dataset, preview=!player;
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
const light=()=>navigator.connection?.saveData||navigator.deviceMemory<=2||navigator.hardwareConcurrency<=2;
const profiles={
 common:{time:2500,color:'#d1e3f4',ink:'#324f6c',particles:7,notes:[523,659,784]},
 uncommon:{time:3500,color:'#70f3aa',ink:'#086249',particles:11,notes:[392,523,659,880]},
 rare:{time:4000,color:'#67d7ff',ink:'#07469e',particles:15,notes:[440,554,659,880,1109]},
 epic:{time:5000,color:'#dc97ff',ink:'#542092',particles:21,notes:[330,494,659,740,988,1318]},
 legendary:{time:6000,color:'#ffdb60',ink:'#974200',particles:28,notes:[392,523,659,784,1046,988,1175,1568]}
};
const promotionKind=j=>j.kind==='rank'||j.kind==='rankGift';
const compact=new Set(['aid','key','heart','xp','points','wisdom','resource']);
const level=j=>j.level||(j.cast?.length||j.kind==='character'||(j.kind==='trophy'&&j.rarity==='legendary')?1:
 compact.has(j.kind)?3:2);
const names={character:'¡Nuevo personaje!',rank:'¡Ascenso de rango!',rankGift:'¡Premio de rango!',level:'¡Nuevo nivel!',medal:'¡Nuevo medallón!',trophy:'¡Trofeo obtenido!',badge:'¡Insignia obtenida!',title:'¡Nuevo título!',frame:'¡Nuevo marco!',backdrop:'¡Nuevo paisaje!',effect:'¡Nuevo efecto!',stars:'¡Estrella de victoria!',achievement:'¡Logro reclamado!',event:'¡Premio del evento!',collection:'¡Nueva pieza!',key:'¡Llave obtenida!',aid:'¡Ayudas recibidas!',heart:'¡Vida recuperada!',summary:'¡Recompensas recibidas!'};
const fallback='imgs/mobile/icons/gift-v1.webp';
function path(src){
 const url=new URL(src||fallback,root);
 return url.origin===root.origin&&url.pathname.startsWith(root.pathname+'imgs/')?url.href:new URL(fallback,root).href;
}
function node(parent,tag,cls,text){
 const el=document.createElement(tag);el.className=cls;
 if(text!=null)el.textContent=text;
 parent.append(el);return el;
}
function image(parent,src,cls,backup=fallback){
 const img=node(parent,'img',cls);img.alt='';img.decoding='async';
 img.onerror=()=>{img.onerror=null;img.src=path(backup)};img.src=path(src);return img;
}
function button(parent,text,fn,cls=''){
 const b=node(parent,'button',cls,text);b.type='button';b.onclick=fn;return b;
}
function play(el,frames,duration,delay=0){
 if(!el?.animate||reduced.matches||el.closest('.rs-still'))return;
 return el.animate(frames,{duration,delay,fill:'both',easing:'cubic-bezier(.21,.75,.28,1)'});
}
function feedback(target,name='wallet'){
 if(target&&!reduced.matches)play(target,[{scale:'1'},{scale:'1.12',filter:'brightness(1.35)'},{scale:'1',filter:'none'}],360)?.finished.then(a=>a.cancel()).catch(()=>{});
 if(name)window.audio?.playSound(name,{group:'reward-feedback'});
}
function audioScene(s,job,tier){
 const audio=window.audio;
 if(!audio||job.volume===0||job.silent||job.sound==='off'||job.kind==='down')return;
 const notes=(profiles[job.sound]||tier).notes;
 const amount=job.volume??.68;
 if(level(job)<3){
  audio.duck('reward-show',level(job)===1?.31:.55);
  s.cleanup.push(()=>audio.duck('reward-show'));
 }
 const tones=[];
 // Each envelope uses the global rewards bus, including the player's mute and gain.
 function phrase(seq,spacing,length){
  const ctx=audio.context?.();
  if(!ctx||ctx.state!=='running'||!audio.gainFor('rewards'))return;
  seq.forEach((hz,i)=>{
   const start=ctx.currentTime+i*spacing;
   const osc=ctx.createOscillator(),g=ctx.createGain();
   osc.type=i===0?'triangle':'sine';osc.frequency.value=hz;
   g.gain.setValueAtTime(.0001,start);g.gain.exponentialRampToValueAtTime(.105*amount+.0001,start+.018);
   g.gain.exponentialRampToValueAtTime(.0001,start+length);
   osc.connect(g).connect(audio.output('rewards'));
   osc.onended=()=>{osc.disconnect();g.disconnect()};osc.start(start);osc.stop(start+length+.02);
   tones.push(osc);
  });
 }
 s.cleanup.push(()=>{for(const o of tones)try{o.stop()}catch{}audio.stopSound?.('reward-show',.09)});
 s.hit=()=>{
  audio.playSound('reward',{volume:amount,group:'reward-show',rate:1.02});
  phrase(notes,.084,.52);
 };
 if(promotionKind(job)&&!s.still){
  s.collect=()=>audio.playSound('wallet',{volume:amount,group:'reward-wallet'});
  s.cleanup.push(()=>audio.stopSound?.('reward-wallet',.09));
  return;
 }
 if(level(job)===1&&!s.still){
  phrase(notes.slice(0,3).map(n=>n/2),.12,.42);
  s.after(.26,()=>phrase(notes.slice(0,4),.062,.28));
 }else if(level(job)===3)audio.playSound('star',{volume:amount,group:'reward-show'});
 else s.hit();
}
function sparks(s,host,qty){
 if(s.still)return;
 const count=Math.min(light()?5:32,qty);
 const layer=node(host,'div','rs-sparks');layer.ariaHidden='true';
 for(let i=0;i<count;i++){
  const dot=node(layer,'i',''),angle=2*Math.PI*i/count;
  const distance=70+(i*31)%105;
  play(dot,[{transform:'scale(.15)',opacity:0},{opacity:1,offset:.18},
   {transform:'translate('+Math.cos(angle)*distance+'px,'+Math.sin(angle)*distance+'px) rotate(150deg) scale(.6)',opacity:0}],740+i%4*93,25*(i%4));
 }
 s.afterMs(1250,()=>layer.remove());
}
const cacheKey='car-reward-show-v1-'+player;
const jobs=[],callbacks=new Map();
let current=null,timer;
function load(){
 if(!preview)try{
  const state=JSON.parse(localStorage.getItem(cacheKey));
  if(Array.isArray(state))for(const j of state)if(j?.id&&Date.now()-j.at<86400000)jobs.push(j);
 }catch{}
}
function save(){
 if(!preview)try{
  if(jobs.length)localStorage.setItem(cacheKey,JSON.stringify(jobs));else localStorage.removeItem(cacheKey);
 }catch{}
}
function enqueue(input,options={}){
 if(!input)return Promise.resolve();
 const job={...input,at:Date.now(),id:input.id||String(Date.now())+'-'+Math.random()};
 if(level(job)===4){feedback(options.target,job.cue);return Promise.resolve()}
 if(callbacks.has(job.id))return callbacks.get(job.id).promise;
 let resolve;
 const promise=new Promise(done=>resolve=done);
 callbacks.set(job.id,{...options,promise,resolve});
 if(!jobs.some(j=>j.id===job.id)){jobs.push(job);save()}
 schedule(30);
 return promise;
}
function schedule(delay=100){
 clearTimeout(timer);
 if(jobs.length&&!current)timer=setTimeout(drain,delay);
}
function blocked(job){
 if(document.hidden)return true;
 if(preview)return false;
 if(/\/(jugar|combate|game\.php|combate\.php)$/.test(location.pathname))return true;
 const owner=callbacks.get(job.id)?.owner;
 return [...document.querySelectorAll('dialog[open]')].some(el=>el!==owner)||
  Boolean(document.querySelector('.victory-results,.wt-scene,.guide-overlay:not([hidden]),.game-hud-overlay[aria-hidden="false"]'));
}
async function drain(){
 if(current||!jobs.length||document.hidden)return;
 const job=jobs.slice().sort((a,b)=>level(a)-level(b)).find(j=>!blocked(j));
 if(!job){
  if(!/\/(jugar|combate|game\.php|combate\.php)$/.test(location.pathname))schedule(850);
  return;
 }
 current=job;
 const opts=callbacks.get(job.id)||{};
 try{
  let cast=[];
  if(job.cast?.length){
   const list=opts.characters||await fetchCharacters();
   cast=list.filter(c=>job.cast.includes(c.id)&&(c.owned||preview));
   const count=list.filter(c=>c.owned).length;
   for(const [i,c] of cast.entries()){
    await scene({...job,kind:'character',level:1,name:c.name,rarity:c.rarity,
      progress:preview||list.length===1?null:[count-cast.length+i,count-cast.length+i+1,list.length],
      items:cast.length===1&&!job.podium?job.items:[]},c);
   }
   if(cast.length>1||job.podium?.length>1)await scene({kind:'summary',level:2,name:'Tu colección crece',rarity:job.rarity,motion:job.motion,items:job.podium||[...cast.map(c=>({name:c.name,asset:c.assets.portrait})),...job.items||[]]});
  }
  if(!cast.length)await scene(job);
 }catch(err){
  console.warn('Presentación de premio',err);
  window.GameDialog?.toast(job.name||'Consulta tu colección');
 }finally{
  jobs.splice(jobs.indexOf(job),1);save();callbacks.delete(job.id);current=null;opts.resolve?.();schedule(150);
 }
}
async function fetchCharacters(){
 const r=await fetch(new URL('php/api/characters.php',root),{cache:'no-store',signal:AbortSignal.timeout(6500)});
 if(!r.ok)throw Error('Colección no disponible');
 return (await r.json()).characters;
}
async function equip(job,c){
 if(preview)return;
 let endpoint='save_avatar',body={avatar:c?.id,action:'equip-owned'};
 if(job.look&&!c){
  endpoint='vault';body={action:'equip',code:job.look,revision:job.revision,op:Array.from(crypto.getRandomValues(new Uint8Array(16)),v=>v.toString(16).padStart(2,'0')).join('')};
 }else if(job.title&&!c){
  endpoint='achievements';body={action:'equip-title',title:job.title};
 }
 const r=await fetch(new URL('php/api/'+endpoint+'.php',root),{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify(body),signal:AbortSignal.timeout(12000)});
 const res=await r.json();
 if(!r.ok||res.error||res.success===false)throw Error(res.message||res.error||'No se pudo equipar');
 if(c){
  document.querySelectorAll('.game-hud-player img,#hudAvatar').forEach(el=>el.src=path(c.assets.portrait));
  window.dispatchEvent(new CustomEvent('character:selected',{detail:{id:c.id}}));
 }else if(job.look)window.RealmLook?.refresh(res);
 else if(job.title&&job.appearance)window.RealmLook?.title(job.appearance);
 window.dispatchEvent(new CustomEvent('reward:equipped',{detail:{title:job.title,look:job.look,id:c?.id}}));
}
function scene(job,c){
 const t=profiles[job.visual]||profiles[job.rarity]||profiles.common;
 const duration=Math.min(8000,Math.max(900,Number(job.duration)||(promotionKind(job)?3200:t.time)));
 const still=reduced.matches||job.motion==='none'||!Element.prototype.animate;
 const qty=Number(job.particles??t.particles);
 const rank=promotionKind(job),film=rank||level(job)===1, small=!rank&&level(job)===3;
 const timers=new Set(),cleanup=[];
 const afterMs=(ms,fn)=>{const id=setTimeout(()=>{timers.delete(id);fn()},ms);timers.add(id)};
 const s={still,cleanup,afterMs,after:(f,fn)=>afterMs(f*duration,fn)};
 const dlg=node(document.body,'dialog','rs-dialog '+(film?'rs-film':small?'rs-compact':'rs-special'));
 const wrap=node(dlg,'section','rs-wrap');
 dlg.setAttribute('aria-label',job.name||'Premio');
 dlg.dataset.kind=job.kind;dlg.dataset.tier=job.visual||job.rarity||'common';
 dlg.style.setProperty('--rs',t.color);dlg.style.setProperty('--ink',t.ink);
 if(still)dlg.classList.add('rs-still');
 const clear=()=>{timers.forEach(clearTimeout);timers.clear()};
 let pending=false,complete=false,disposed=false,finish;
 const promise=new Promise(resolve=>finish=resolve);
 function close(){
  if(disposed)return;
  disposed=true;clear();
  for(const fn of cleanup)try{fn()}catch{}
  dlg.remove();finish();
 }
 dlg.onclose=close;
 dlg.oncancel=e=>{if(pending||!complete){e.preventDefault();if(!pending)result()}};
 const heading=job.heading||names[job.kind]||'¡Premio recibido!';
 const art=job.asset||fallback;
 const actionLabel=c?'Equipar personaje':job.podium?.length?'Equipar «'+job.name+'»':job.kind==='title'?'Equipar título':'Equipar';
 function list(parent){
  if(!job.items?.length)return;
  const group=node(parent,'div','rs-list');
  for(const item of job.items){
   const row=node(group,'div','rs-row');
   if(item.asset)image(row,item.asset,'');
   const copy=node(row,'div','');node(copy,'b','',item.name);
   if(item.text)node(copy,'small','',item.text);
  }
 }
 function actions(parent){
  const buttons=node(parent,'div','rs-buttons');
  if(!preview&&(c&&c.state!=='equipped'||!c&&(job.title||job.look))){
   const use=button(buttons,actionLabel,async()=>{
    if(pending)return;pending=true;use.disabled=true;next.disabled=true;use.textContent='Equipando…';
    try{await equip(job,c);use.textContent='✓ Equipado';next.focus()}
    catch(err){use.disabled=false;use.textContent=actionLabel;status.textContent='No se pudo equipar. Puedes hacerlo luego desde tu perfil.'}
    finally{pending=false;next.disabled=false;next.focus()}
   },'rs-gold');
  }
  if(!preview&&job.link==='bag'&&window.Stories)button(buttons,'Ver mis ayudas',()=>{close();window.Stories.openBag()},'rs-gold');
  if(!preview&&job.link==='treasures')button(buttons,'Ir a Tesoros',()=>{close();location.assign(new URL('premios#treasures',root))},'rs-gold');
  if(!preview&&job.link==='rewards')button(buttons,'Ver premios',()=>{close();location.assign(new URL('premios#rewards',root))},'rs-gold');
  const next=button(buttons,small?'Listo':'Continuar',()=>dlg.close(),buttons.childElementCount?'':'rs-gold');
  const status=node(parent,'small','rs-message');status.role='status';
  if(parent.classList.contains('rs-award-copy')){
   parent.tabIndex=-1;parent.classList.add('rs-initial');parent.focus({preventScroll:true});
  }else next.focus({preventScroll:true});
 }
 function stageArt(stage,entry){
   const art=entry.asset||fallback;
   if(entry.kind==='effect')window.RealmEffect?.(stage,entry.appearance,still); // Solo durante su turno.
   if(entry.kind==='frame')image(stage,entry.avatar||job.avatar||document.querySelector('.game-hud-player img')?.src,'rs-avatar');
   let item;
   if(entry.kind==='title'&&entry.appearance&&window.RealmRibbon){
    item=node(stage,'div','rs-item rs-look-title');
    window.RealmRibbon(item,entry.appearance);
   }else if(entry.kind==='backdrop'){
    item=node(stage,'div','rs-item rs-land');
    item.style.backgroundImage='url("'+path(art)+'")';
    image(item,entry.avatar||job.avatar||document.querySelector('.game-hud-player img')?.src,'');
    node(item,'b','',entry.player||job.player||entry.name);
   }else item=image(stage,art,'rs-item');
   if(entry.toGrade)item.dataset.grade=entry.toGrade;
   return item;
 }
 function podium(stage,body,entries){
  const rail=node(body,'div','rs-turns');
  const prev=button(rail,'‹',()=>select(index-1,true));
  prev.ariaLabel='Premio anterior';
  const center=node(rail,'div','rs-caption');
  const ordinal=node(center,'small','');
  const name=node(center,'h2','');
  center.setAttribute('aria-live',still?'polite':'off');
  const next=button(rail,'›',()=>select(index+1,true));
  next.ariaLabel='Premio siguiente';
  const note=node(body,'p','rs-note');
  const strip=node(body,'div','rs-strip');
  const controls=entries.map((e,i)=>{
   const b=button(strip,'',()=>select(i,true));
   b.ariaLabel=e.name;image(b,e.asset,'');return b;
  });
  let index=0,timer,paused=still;
  const pause=button(body,'',()=>{
   paused=!paused;
   update();
  },'rs-pause');
  pause.hidden=still;
  function update(){
   clearTimeout(timer);
   center.setAttribute('aria-live',paused?'polite':'off');
   pause.textContent=paused?'▶ Reanudar':'Ⅱ Pausar';
   if(!paused&&!document.hidden&&!disposed)timer=setTimeout(()=>select(index+1),3000);
  }
  function select(i,manual=false){
   index=(i+entries.length)%entries.length;
   if(manual)paused=true;
   const e=entries[index];
   stage.querySelectorAll('.rs-item,.rs-avatar,.look-fx').forEach(layer=>layer.remove());
   const artwork=stageArt(stage,e);
   play(artwork,[{opacity:0,transform:'translateY(10px) scale(.68) rotate(-9deg)'},{opacity:1,transform:'translateY(-4px) scale(1.06)',offset:.68},{transform:'none'}],430);
   ordinal.textContent='PREMIO '+(index+1)+' DE '+entries.length;
   name.textContent=e.name;
   note.textContent=e.text||'';note.hidden=!e.text;note.scrollTop=0;
   controls.forEach((b,j)=>b.setAttribute('aria-pressed',String(index===j)));
   const current=controls[index];
   strip.scrollTo({left:current.offsetLeft+(current.offsetWidth-strip.clientWidth)/2,behavior:still?'instant':'smooth'});
   update();
  }
  document.addEventListener('visibilitychange',update);
  cleanup.push(()=>{clearTimeout(timer);document.removeEventListener('visibilitychange',update)});
  select(0);
 }
 function result(){
  if(complete||disposed)return;complete=true;clear();wrap.replaceChildren();
  const area=node(wrap,'div',c?'rs-companion':'rs-sheet');
  const head=node(area,'header','rs-heading');
  if(c){
   node(head,'small','','¡Nuevo compañero de aventura!');
   node(head,'h2','',c.name);
   const badge=node(head,'div','rs-rarity');image(badge,c.tier.icon,'');node(badge,'span','',c.tier.name);
   const garden=node(area,'div','rs-garden');
   const hero=node(garden,'div','rs-body');
   image(hero,c.assets.still,'',c.assets.portrait);
   node(hero,'canvas','').hidden=true;
   if(!still&&!light()&&c.assets.idle&&c.times?.length===8){
    import(new URL('js/characters/idle.js?v=3',root).href).then(({IdleStage})=>{
     if(disposed)return;
     const idle=new IdleStage(hero,{poster:path(c.assets.still),atlas:path(c.assets.idle),motion:c,name:c.name});
     cleanup.push(()=>idle.destroy());
     idle.select(c.id).then(()=>{if(!disposed)idle.setActive(true)}).catch(()=>idle.destroy());
    }).catch(()=>{});
   }
   play(hero,[{transform:'translateY(22px) scale(.84)',opacity:.25},{transform:'scale(1.04)',offset:.74},{transform:'none',opacity:1}],510);
   sparks(s,garden,qty);
   const foot=node(area,'div','rs-foot');
   if(job.progress){
    const [from,to,max]=job.progress;
    const tally=node(foot,'b','rs-total','Colección · '+(still?to:from)+' / '+max);tally.role='status';
    if(!still)afterMs(360,()=>{tally.textContent='Colección · '+to+' / '+max;feedback(tally,null)});
   }
   list(foot);actions(foot);
  }else{
   const stage=node(head,'div','rs-dais');
   const entries=job.podium||(job.kind==='summary'?job.items:
    !job.look&&!job.title&&!job.previous&&job.items?.length&&job.items.every(e=>e.asset)?
    [{name:job.name,asset:art,text:job.description,toGrade:job.toGrade},...job.items]:null);
   const rotate=entries?.length>1;
   if(rotate)area.classList.add('rs-carousel');
   const banner=node(head,'strong','rs-award-banner',rotate?'¡Premios recibidos!':heading);
   if(!rotate&&heading.length>21)banner.classList.add('rs-long');
   node(stage,'div','rs-plinth');
   play(banner,[{scale:'.68',opacity:0},{scale:'1.05',opacity:1,offset:.76},{scale:'1'}],390,130);
   if(rotate){
    const body=node(area,'div','rs-award-copy');
    podium(stage,body,entries);actions(body);
   }else{
   const item=stageArt(stage,job);
   if(job.from!=null&&job.to!=null){
    const number=node(stage,'b','rs-number',still?job.to:job.from);
    if(!still)afterMs(440,()=>{number.textContent=job.to;feedback(number,null)});
   }
   if(job.previous){
    const old=image(stage,job.previous,'rs-before');
    if(job.fromGrade)old.dataset.grade=job.fromGrade;
    if(still)old.remove();
    else play(old,[{opacity:1},{opacity:0,transform:'scale(.68) rotate(-18deg)'}],420,230);
   }
   const delay=job.previous?530:90;
   play(item,[{opacity:0,transform:'perspective(440px) rotateY('+(job.kind==='medal'?265:job.kind==='key'?120:-48)+'deg) scale(.42)'},{opacity:1,transform:'scale(1.1)',offset:.77},{opacity:1,transform:'none'}],small?365:690,delay);
   if(!still)afterMs(delay+220,()=>sparks(s,stage,qty));
   const body=node(area,'div','rs-award-copy');
   if(job.grade){
    const grade=node(body,'strong','rs-grade');
    if(job.kind!=='medal'&&Object.hasOwn(profiles,job.rarity))image(grade,'imgs/mobile/characters/kit/'+job.rarity+'-v1.webp','');
    node(grade,'span','',job.grade);
    play(grade,[{scale:'.35',opacity:0},{scale:'1.1',opacity:1,offset:.72},{scale:'1'}],350,delay+330);
   }
   if(!item.classList.contains('rs-look-title'))node(body,'h2',job.kind==='title'?'rs-titleplate':'',job.name);
   if(job.kind==='title'&&job.player)node(body,'small','',job.player);
   if(job.description)node(body,'p','',job.description);
   list(body);actions(body);
   if(small&&!job.look&&!job.title&&!job.description)afterMs(2700,()=>{if(!dlg.matches(':hover')&&!document.hidden)dlg.close()});
   }
  }
  play(area,[{transform:c?'scale(.95)':'translateY(82%)',opacity:0},{transform:'none',opacity:1}],360);
 }
 function promotion(){
  const received=job.kind==='rankGift';
  const rewards=job.rankPrizes||[];
  const wisdom=rewards.reduce((sum,row)=>sum+(Number(row.gift.sabiduria)||0),0);
  const fmt=n=>Number(n).toLocaleString('es-CO');
  const hall=node(wrap,'section','rs-hall');
  const title=node(hall,'h2','',heading);
  const stage=node(hall,'div','rs-escutcheon');
  const shine=node(stage,'div','rs-halo');
  const old=job.previous&&!still?image(stage,job.previous,'rs-origin'):null;
  const shield=image(stage,art,'rs-destination');
  const ribbon=node(hall,'div','rs-rank-name');
  const name=node(ribbon,'b','');
  function label(text){
   name.textContent=text;
   name.style.fontSize=text.length>16?'4.3cqw':text.length>10?'6.3cqw':'8.5cqw';
  }
  const prize=node(hall,'div','rs-bounty');
  const foot=node(hall,'footer','');
  const skip=button(wrap,'Omitir ›',settle,'rs-skip');
  const extra={points:'puntos',heart:'Vida',hint:'Pista',half:'50/50',shield:'Escudo',badge:'Insignia',title:'Título',trophy:'Trofeo'};
  let counter,settled=false;
  if(wisdom){
   const line=node(prize,'div','rs-wisdom');
   image(line,'imgs/sabiduria-ui.webp','');
   counter=node(line,'strong','','+0');
   node(line,'b','','Sabiduría');
  }
  for(const row of rewards){
   const parts=Object.entries(row.gift).filter(([k])=>k!=='sabiduria'||rewards.length>1)
    .map(([k,v])=>k==='sabiduria'?'+'+fmt(v):typeof v==='number'?fmt(v)+' '+extra[k]:extra[k]+' · '+v);
   if(parts.length)node(prize,'div','rs-breakdown',(rewards.length>1?row.label+' · ':'')+parts.join(' + '));
  }
  const message=preview?'Vista previa · Sin entrega':received?
   (wisdom&&job.balance!=null?'¡Recibida! Ahora tienes '+fmt(job.balance)+' de Sabiduría':'¡Premio recibido!'):
   job.link?'Disponible para reclamar en Premios':job.grade||job.description;
  node(prize,'small','',message);
  function settle(){
   if(settled||disposed)return;
   settled=true;complete=true;clear();
   old?.remove();skip.remove();label(job.name);
   for(const el of [title,shield,ribbon,shine,prize]){el.hidden=false;el.getAnimations?.().forEach(a=>a.cancel())}
   if(counter)counter.textContent='+'+fmt(wisdom);
   prize.role='status';
   actions(foot);
  }
  if(still){settle();return}
  skip.focus({preventScroll:true});
  dlg.oncancel=e=>{if(!complete){e.preventDefault();settle()}};
  prize.hidden=true;shield.hidden=true;shine.hidden=true;
  label(old&&job.previousName||job.name);
  function begin(){
   if(settled||disposed)return;
   const beat=Math.min(2,duration/(old?3000:1930));
   const swap=(old?1190:120)*beat;
   const reveal=1050*beat;
   const turn=old?.animate([
    {opacity:1,transform:'scale(.8)'},
    {opacity:1,transform:'scale(1)',offset:.2},
    {opacity:1,transform:'scale(1.045)',offset:.79,easing:'ease-in'},
    {opacity:0,transform:'perspective(600px) rotateY(86deg) scale(.65)'}
   ],{duration:swap,fill:'both'});
   function unveil(){
    if(settled||disposed)return;
    old?.remove();label(job.name);shield.hidden=false;shine.hidden=false;
    play(shine,[{scale:'.25',opacity:0},{scale:'1.3',opacity:1,offset:.45},{scale:'1',opacity:1}],820*beat);
    play(shield,[{transform:'perspective(600px) rotateY(-84deg) scale(.68)',opacity:0},
     {transform:'scale(1.15)',opacity:1,offset:.63},{transform:'scale(.96)',offset:.84},{transform:'none'}],670*beat);
    play(ribbon,[{translate:'0 12px',opacity:.25},{translate:'0 0',opacity:1}],410*beat);
    s.hit?.();sparks(s,stage,qty);
    afterMs(reveal,showPrize);
    afterMs(reveal+760*beat,settle);
   }
   function showPrize(){
    prize.hidden=false;
    play(prize,[{translate:'0 -28px',scale:'.6',opacity:0},{translate:'0 3px',scale:'1.07',opacity:1,offset:.74},{translate:'0 0',scale:'1'}],455*beat);
    if(!counter)return;
    s.collect?.();
    const steps=Math.min(22,wisdom);
    for(let i=1;i<=steps;i++)afterMs(i*580*beat/steps,()=>counter.textContent='+'+fmt(Math.round(i*wisdom/steps)));
   }
   if(turn)turn.finished.then(unveil,()=>{if(!disposed)settle()});
   else afterMs(swap,unveil);
  }
  let started=false;
  const ready=()=>{if(!started){started=true;begin()}};
  afterMs(650,ready);
  Promise.allSettled([old,shield].filter(Boolean).map(el=>el.decode?.())).then(ready);

 }
 function card(){
  const floor=node(wrap,'div','rs-halo');
  const scene=node(wrap,'div','rs-turn');
  const deck=node(scene,'div','rs-card');
  const back=image(deck,'imgs/mobile/reveal/back-v1.webp','rs-back');
  const face=node(deck,'div','rs-face');
  const banner=node(scene,'strong','rs-announce',c?'¡Nuevo personaje!':heading);
  const windowArt=node(face,'div','rs-window');
  image(windowArt,c?.assets.still||art,c?'rs-portrait':'rs-object',c?.assets.portrait);
  const label=node(face,'b','rs-ribbon',c?.name||job.name);
  if(label.textContent.length>11)label.style.fontSize=label.textContent.length>18?'5.3cqw':'6.8cqw';
  const footer=node(face,'div','rs-crest');
  if(c)image(footer,c.tier.icon,'rs-emblem');
  node(footer,'small','',c?.tier.name||job.grade||'');
  node(footer,'div','rs-seal','Desbloqueado');
  play(banner,[{opacity:0,transform:'translateY(18px) scale(.7)'},{opacity:1,transform:'scale(1.09)',offset:.77},{opacity:1,transform:'none'}],340,duration*.44);
  play(windowArt.firstChild,[{translate:'0 5%',scale:'.89'},{translate:'0 -1%',scale:'1.02',offset:.8},{translate:'0 0',scale:'1'}],duration*.24,duration*.42);
  play(footer,[{opacity:0,scale:'.6'},{opacity:1,scale:'1.12',offset:.68},{opacity:1,scale:'1'}],duration*.16,duration*.53);
  const skip=button(wrap,'Omitir ›',result,'rs-skip');skip.focus();
  const turn=job.motion==='left'?-1:1;
  // Never expose a mirrored texture. Each face stays in its own visible hemisphere.
  const frame=(offset,angle,z=0,y='0%',scale=1,tilt=0)=>({
   offset,transform:'perspective(970px) translateY('+y+') translateZ('+z+'px) rotateY('+angle*turn+'deg) rotateZ('+tilt+'deg) scale('+scale+')'
  });
  const options={duration,fill:'both',easing:'linear'};
  const edge=.42;
  back.animate([
   {...frame(0,32,-100,'42vh',.48,8),opacity:.1},
   {...frame(.15,-9,10,'-2%',1.03),opacity:1},
   frame(.24,-4),frame(.3,6),frame(.37,41,38,'0%',1,-3),
   frame(edge,90,63,'0%',1,-4),frame(1,90)
  ],options);
  face.animate([
   frame(0,-90),frame(edge,-90,63,'0%',1,-4),frame(.49,-31,48,'0%',1.03,-2),
   frame(.56,6,20,'-1%',1.03),frame(.64,0),frame(.9,0,0,'-1.5%'),
   {...frame(1,0,115),opacity:0}
  ].map(f=>({opacity:1,...f})),options);
  // Step at exactly the same animation time, even when the browser skips frames.
  for(const [el,a,b] of [[back,'visible','hidden'],[face,'hidden','visible']]){
   el.animate([{visibility:a,offset:0,easing:'steps(1,end)'},{visibility:b,offset:edge},{visibility:b,offset:1}],options);
  }
  face.style.setProperty('--shine',duration*.52+'ms');
  s.after(.64,()=>{
   if(light())return;
   for(const [x,y] of [[10,10],[89,52],[50,4],[14,91],[80,86]]){
    const star=node(face,'i','rs-glint');star.style.left=x+'%';star.style.top=y+'%';
    play(star,[{scale:'0',rotate:'-30deg'},{scale:'1',rotate:'16deg',offset:.42},{scale:'0',rotate:'60deg'}],560,x*5);
   }
  });
  s.after(.46,()=>{
   s.hit?.();sparks(s,floor,qty);
   play(floor,[{transform:'scale(.7)'},{transform:'scale(1.25)'},{transform:'scale(1)'}],680);
   for(let i=0;i<(light()?1:2);i++){
    const ring=node(floor,'div','rs-ring');
    play(ring,[{transform:'scale(.35)',opacity:.9},{transform:'scale(1.55)',opacity:0}],900,140*i);
   }
  });
  s.after(1,result);
 }
 try{
  dlg.showModal();audioScene(s,job,t);
  if(rank)promotion();
  else if(film&&!still&&wrap.animate){
   const assets=['imgs/mobile/reveal/back-v1.webp','imgs/mobile/reveal/front-v2.webp',c?.assets.still||art,c?.tier.icon].filter(Boolean);
   const pre=assets.map(src=>{const i=new Image();i.src=path(src);return i.decode()});
   let started=false;
   const start=()=>{if(!started&&!complete&&!disposed){started=true;try{card()}catch{result()}}};
   afterMs(450,start);Promise.allSettled(pre).then(start);
  }else result();
 }catch(err){close();throw err}
 return promise;
}
window.RewardShow={present:enqueue,feedback,profiles,level,get active(){return !!current},get pending(){return !!current||jobs.length>0}};
load();
window.addEventListener('pageshow',()=>schedule(400));
document.addEventListener('visibilitychange',()=>{if(!document.hidden)schedule()});
document.addEventListener('close',()=>schedule(),true);
schedule(550);
})();
