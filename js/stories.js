// Historias Vivientes · shared scene, inventory and campaign interactions
(() => {
'use strict';
const el=(tag,cls='',value)=>{const x=document.createElement(tag);x.className=cls;if(value!=null)x.textContent=value;return x;};
const box=(cls,...kids)=>{const x=el('div',cls);x.append(...kids.filter(Boolean));return x;};
function img(src,cls=''){const i=el('img',cls);i.alt='';i.loading='lazy';i.src=src.startsWith('imgs/')&&document.querySelector('.admin-app')?'../'+src:src;return i;}
const icon=(key,cls='')=>img('imgs/mobile/stories/'+key+'-v1.webp',cls);
function button(label,fn,cls='st-btn'){const b=el('button',cls,label);b.type='button';b.onclick=fn;return b;}
const title=t=>el('h2','',t),para=t=>el('p','',t);
const csrf=()=>document.querySelector('meta[name="story-token"]').content;
async function api(d,url='php/api/stories.php'){
 const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(d),cache:'no-store',signal:AbortSignal.timeout(18000)});
 const result=await r.json();if(!r.ok||result.error)throw new Error(result.error||'Vuelve a intentarlo.');return result;
}
const reduced=()=>matchMedia('(prefers-reduced-motion:reduce)').matches||navigator.connection?.saveData;
let sound=true,voice,currentIdle,idleTicket=0;
try{sound=localStorage.getItem('soundEnabled')!=='false'&&localStorage.getItem('camino.voiceMuted')!=='true';}catch{}
function silence(){if(voice){voice.pause();voice=null;}}
function stop(){silence();idleTicket++;currentIdle?.destroy();currentIdle=null;}
function media(audio){
 const play=()=>{silence();if(audio&&sound){voice=new Audio(audio);window.audio?.mixMedia(voice,'voice');voice.play().catch(()=>{});}};
 if(!audio)return null;
 const mute=button(sound?'Silenciar':'Escuchar',()=>{sound=!sound;mute.textContent=sound?'Silenciar':'Escuchar';try{localStorage.setItem('camino.voiceMuted',String(!sound));}catch{}play();},'st-link');
 play();return box('st-media',mute,button('Repetir voz',play,'st-link'));
}
function modal(cls='',onClose){
 stop();
 const dlg=el('dialog','st-window '+cls),body=box('st-body'),exit=button('×',()=>dlg.close(),'st-exit');
 exit.ariaLabel='Cerrar';dlg.setAttribute('aria-label','Historias del Camino');
 dlg.append(exit,body);document.body.append(dlg);
 dlg.onclose=()=>{stop();dlg.remove();onClose?.();};
 dlg.showModal();
 return {dlg,body,close:()=>dlg.close()};
}
async function guide(g){
 if(!g)return;
 if(await window.CaminoGuide?.tip(g,null))return;
 return new Promise(resolve=>{
  let skip=true;
  const win=modal('st-guide',()=>{api({action:'guide',tip:g.tip,generation:g.generation,skip}).catch(()=>{});resolve();});
  win.body.append(box('st-guide-art',img(g.poster)),title(g.name),para(g.text));
  const audio=media(g.audio);if(audio)win.body.append(audio);
  win.body.append(button('Entendido',()=>{skip=false;win.close();},'st-btn gold'),button('Omitir',win.close,'st-link'));
 });
}
function pulse(node,cls){if(!node||reduced())return;node.classList.remove(cls);void node.offsetWidth;node.classList.add(cls);}
function battle(level,opened,update){
 const bar=document.getElementById('st-bar'),lives=document.getElementById('lives-container'),answers=document.getElementById('options-container');
 let state=opened,locked=false,idx=-1;
 const cfg=opened.config;
 document.addEventListener('hearts-sync',({detail:h})=>{
  if(state.ended)return;
  const reason=state.disabled.heart;
  if(!reason||reason==='Ya tienes todas las vidas.'){
   state.disabled.heart=h.count===h.capacity?'Ya tienes todas las vidas.':state.bag.heart?'':'Sin unidades. Descubre historias en el Camino.';
   if(idx>=0&&!locked)render(idx);
  }
 });
 function render(index){
  idx=index;
  bar.replaceChildren();bar.hidden=state.ended||index!==state.index||!cfg.aids;
  lives.classList.toggle('st-shield',state.shield);
  if(bar.hidden)return;
  const special=opened.questions[index]?.is_wisdom_challenge;
  for(const [key,item] of Object.entries(cfg.items)){
   const reason=state.disabled[key],active=(key==='shield'&&state.shield)||state.applied[key];
   const b=button('',async()=>{
    if(locked||answers.inert||idx!==state.index)return;
    await window.CaminoGuide?.aids();
    if(locked||answers.inert||idx!==state.index||!b.isConnected)return;
    const win=modal('st-aid');win.dlg.oncancel=e=>{if(locked)e.preventDefault()};
    win.body.append(img(item.icon),title(item.name),para(item.description),
     para(state.bag[key]+' en tu bolsa · Hasta '+cfg.perLevel+' por nivel y '+cfg.perQuestion+' por pregunta.'));
    if(special&&key==='shield'&&!cfg.protectSpecial)win.body.append(para('En este desafío el escudo no absorbe errores.'));
    if(reason)win.body.append(para(reason),button('Volver',win.close));
    else win.body.append(button('Usar una unidad',async e=>{
     if(locked)return;locked=true;const accept=e.currentTarget;accept.disabled=true;win.dlg.firstChild.disabled=true;win.body.lastChild.disabled=true;
     try{
      state=await api({action:'use',item:key,index,attempt:opened.attempt,mode:'aventura'});
      window.audio?.playSound('aid');
      window.CampaignHearts?.accept(state.hearts);update(state.lives);render(index);win.close();
      if(key==='heart'||key==='shield')pulse(lives,key==='heart'?'st-pulse':'st-guard-on');
      if(key==='hint')requestAnimationFrame(()=>bar.lastChild?.scrollIntoView({block:'nearest'}));
     }catch(error){win.dlg.firstChild.disabled=false;win.body.lastChild.disabled=false;accept.disabled=false;win.body.prepend(para(error.message));}
     finally{locked=false;}
    },'st-btn gold'),button('Cancelar',win.close,'st-link'));
   },'st-tool'+(active?' active':reason?' restricted':''));
   b.ariaLabel=item.name+' · '+state.bag[key]+(reason?' · '+reason:'');b.title=b.ariaLabel;
   b.append(img(item.icon),el('b','',state.bag[key]),el('span','',({heart:'Vida',shield:'Escudo',half:'50/50',hint:'Pista'})[key]));
   if(active)b.append(icon('done','st-pin'));
   else if(reason)b.append(el('small','st-pin',!state.bag[key]?'—':reason.startsWith('Límite')?'Máx.':special?'Reto':'—'));
   bar.append(b);
  }
  if(state.applied.half)for(const btn of answers.children)if(state.applied.half.includes(btn.textContent)){btn.disabled=true;btn.classList.add('st-removed');}
  if(state.applied.hint)bar.append(box('st-hint',icon('hint'),para(state.applied.hint)));
  if(special&&state.shield&&!cfg.protectSpecial)bar.append(para('Escudo en pausa durante el desafío.'));
 }
 async function answer(index,value){
  if(locked)throw Error('Espera a que se confirme la ayuda.');
  locked=true;
  try{
   state=await api({action:'answer',index,answer:value,attempt:opened.attempt,mode:'aventura'});
   window.CampaignHearts?.accept(state.hearts);update(state.lives);render(index);if(state.absorbed)pulse(lives,'st-absorbed');
   return {...state.review[index],absorbed:state.absorbed};
  }finally{locked=false;}
 }
 return {render,answer};
}
function errorNotice(msg,retry){
 const win=modal();const leave=el('a','st-link','Volver al Camino');leave.href='camino';win.body.append(leave);win.dlg.oncancel=e=>e.preventDefault();win.dlg.firstChild.hidden=true;win.body.append(title('Revisa la conexión'),para(msg),button('Reintentar',()=>{win.close();retry();}));
}

function sprite(a){
 const canvas=el('canvas');canvas.hidden=true;
 const stage=box('st-sprite',img(a.poster),canvas);stage.ariaHidden='true';return stage;
}
async function animate(stage,a){
 stop();
 if(!a.idle||!a.atlas||reduced())return;
 const ticket=idleTicket;
 try{
  const {IdleStage}=await import('./characters/idle.js?v=6');
  if(ticket!==idleTicket||!stage.isConnected)return;
  currentIdle=new IdleStage(stage,a);
  currentIdle.setActive(true);await currentIdle.select(a.id);
 }catch{/* The official poster remains visible. */}
}
function marker(item,x,click){
 // On tight bends the free side keeps the book tappable.
 const side=window.SagaView?.guestSide(item.level)||item.side;
 const left=x>60||(x>=40&&(side==='left'||(side==='auto'&&x>=50)));
 const actor=button('',e=>{e.stopPropagation();click();},'st-guest'+(item.done?' visited':''));
 actor.style.left=(left?Math.max(15,x-35):Math.min(85,x+35))+'%';
 actor.ariaLabel=item.done?'Recordar '+item.title:'Conversar junto al nivel '+item.level;
 actor.append(sprite(item.actor),icon(item.done?'done':'talk','st-talk'));return actor;
}
function scene(item,cfg,after,preview=null,origin=null){
 let changed=false,found=null,closing=false,busy=false,correct=true,narrator,fragment,last,initialized=false;
 const rehearsal=!!preview||!!item.trial,prefix=preview?'../':'';
 const win=modal('st-scene',async()=>{pause();layoutObserver.disconnect();document.removeEventListener('visibilitychange',background);if(preview)sound=priorSound;await guide(found);after?.(changed);});
 const {body,dlg}=win,exit=dlg.firstChild,priorSound=sound;
 dlg.ariaLabel='Encuentros del Camino';
 if(preview)dlg.style.maxWidth=preview.width+'px';
 dlg.addEventListener('keydown',e=>{if(e.key==='Escape')e.stopPropagation();});
 const stage=sprite(item.actor),nameplate=el('span','ec-name'),sky=box('ec-sky',stage,nameplate);
 const counter=box('ec-dots'),caption=el('b','','Encuentros del Camino');
 const mute=button('',toggle,'ec-control'),again=button('',()=>play(true),'ec-replay');
 function glyph(btn,label,path){
  btn.title=btn.ariaLabel=label;
  const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');
  svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('aria-hidden','true');
  const line=document.createElementNS(svg.namespaceURI,'path');line.setAttribute('d',path);svg.append(line);btn.replaceChildren(svg);
 }
 glyph(again,'Repetir voz','M4 11a8 8 0 1 1 2 6M4 4v7h7');
 glyph(exit,'Cerrar encuentro','M6 6L18 18M18 6L6 18');exit.className='ec-control';
 const header=box('ec-head',icon('story'),box('ec-identity',caption,counter),mute,exit);
 const face=el('img'),speaker=el('strong'),waves=box('ec-wave',el('i'),el('i'),el('i'),el('i'));
 face.alt='';waves.ariaLabel='Voz en reproducción';
 const tag=el('small','ec-tag'),who=box('ec-who',face,speaker,waves,tag,again);
 const text=box('ec-text',para('Abriendo la historia…')),actions=box('ec-actions');
 text.setAttribute('aria-live','polite');text.tabIndex=0;
 body.replaceChildren(header,sky,box('ec-panel',who,text,actions));
 const auto=button('',toggleAuto,'ec-control ec-auto');
 header.insertBefore(auto,mute);
 const figure=el('img','ec-guide-art'),arrow=el('div','ec-trail-pointer');
 figure.alt='';arrow.ariaHidden='true';
 const isArk=item.id==='arco'&&item.level===6;
 arrow.classList.toggle('rainbow',isArk);
 body.querySelector('.ec-panel').append(figure);dlg.append(arrow);
 if(origin)dlg.classList.add('ec-waiting');
 if(item.trial)caption.textContent='Encuentro de prueba';
 let advance=null,timer,watchdog,held=false,track=null,first=true;
 function point(){
  if(!origin||!dlg.classList.contains('ec-roadside'))return;
  if(!origin.isConnected)origin=document.querySelector('[data-guest="'+item.level+'"]');
  if(!origin)return;
  const rect=origin.getBoundingClientRect(),frame=origin.closest('#mapWrapper').getBoundingClientRect();
  const level=origin.parentNode.querySelector('[data-level="'+item.level+'"]')?.getBoundingClientRect()||rect;
  const prop=origin.parentNode.querySelector('[data-landmark="'+item.level+'"]')?.getBoundingClientRect();
  const x=prop?prop.left+prop.width/2:isArk?frame.left+frame.width*.927:rect.left+rect.width*.47;
  const y=prop?prop.top+prop.height*.12:isArk?level.top+level.height*.5-frame.width*.046-Math.max(0,frame.width-340)*.18:rect.top+rect.height*.05;
  dlg.style.setProperty('--cue-x',x+'px');dlg.style.setProperty('--cue-y',y+'px');
  dlg.style.setProperty('--lane-left',frame.left+'px');dlg.style.setProperty('--lane-width',frame.width+'px');
  dlg.classList.toggle('ec-above',y>innerHeight*.61);
 }
 const layoutObserver=new ResizeObserver(point);
 if(origin)layoutObserver.observe(origin.closest('#mapWrapper'));
 function background(){
  if(document.hidden)pause();
  else if(!held&&dlg.open&&!closing)play();
 }
 document.addEventListener('visibilitychange',background);
 function pause(){
  clearTimeout(timer);clearTimeout(watchdog);
  if(track){track.onplaying=track.onended=track.onerror=track.onpause=null;track=null;}
  silence();waves.hidden=true;
 }
 function proceed(){
  if(!advance||busy||closing||document.hidden||!dlg.open)return;
  const next=advance;advance=null;pause();next();
 }
 function schedule(ms){
  clearTimeout(timer);
  if(advance&&!held&&!document.hidden&&!closing)timer=setTimeout(proceed,ms);
 }
 function autoIcon(){
  glyph(auto,held?'Reanudar diálogo':'Pausar diálogo',held?'M6 4L19 12L6 20Z':'M8 5V19M16 5V19');
  auto.setAttribute('aria-pressed',String(held));
 }
 function toggleAuto(){
  held=!held;autoIcon();
  if(held){
   clearTimeout(timer);clearTimeout(watchdog);
   track?.pause();
  }else if(track?.paused&&!track.ended&&!track.error)startVoice(track);
  else play();
 }
 function readingTime(){
  return Math.max(3800,1100+fragment.text.trim().split(/\s+/).length*355);
 }
 function startVoice(audio){
  const fallback=()=>{
   if(track!==audio)return;
   pause();schedule(readingTime());
  };
  clearTimeout(watchdog);
  watchdog=setTimeout(fallback,6500);
  audio.onplaying=()=>{
   if(track!==audio)return;
   clearTimeout(watchdog);waves.hidden=false;
   if(Number.isFinite(audio.duration))watchdog=setTimeout(fallback,(audio.duration-audio.currentTime)*1000+6000);
  };
  audio.onpause=()=>{if(track===audio)waves.hidden=true;};
  audio.onended=()=>{if(track===audio){pause();schedule(350);}};
  audio.onerror=fallback;
  audio.play().catch(fallback);
 }
 function play(force=false){
  pause();
  if(force){held=false;autoIcon();if(fragment?.audio&&!sound)toggle(false);}
  again.hidden=!fragment?.audio;mute.title=fragment?.audio?mute.ariaLabel:'Sin grabación · '+mute.ariaLabel;
  if(!fragment||document.hidden||closing||held)return;
  if(!fragment.audio||!sound){schedule(readingTime());return;}
  track=voice=new Audio(fragment.audio);
  const level=Math.min(1,Math.max(0,narrator.volume??1));
  if(window.audio)window.audio.mixMedia(track,'voice',level);
  else track.volume=level;
  startVoice(track);
 }
 autoIcon();
 function soundIcon(){
  glyph(mute,sound?'Silenciar voz':'Activar voz','M3 9h4l5-5v16l-5-5H3Z '+(sound?'M16 8q4 4 0 8M19 5q7 7 0 14':'M16 9l6 6M22 9l-6 6'));
  mute.setAttribute('aria-pressed',String(sound));
 }
 function toggle(replay=true){
  sound=!sound;soundIcon();
  if(!rehearsal)try{localStorage.setItem('camino.voiceMuted',String(!sound));}catch{}
  if(replay)play();
 }
 soundIcon();waves.hidden=again.hidden=true;
 function close(){
  if(closing)return;closing=true;pause();dlg.classList.add('ec-closing');
  if(reduced())win.close();else setTimeout(win.close,210);
 }
 dlg.oncancel=e=>{e.preventDefault();close();};exit.onclick=close;
 function narratorUI(guide){
  narrator=guide;face.src=prefix+guide.portrait;
  speaker.textContent=guide.name;
  if(guide.choose&&!preview&&!last.done){
   const choose=button(guide.name+' ▾',async()=>{
    if(busy)return;
    choose.disabled=true;pause();
    try{
     await api({action:'narrator',guide:guide.id==='peregrina'?'peregrino':'peregrina'});
     if(dlg.open&&!closing)await request({action:'open',id:item.id});
    }catch{choose.disabled=false;play();}
   },'ec-guide');
   choose.title='Cambiar guía de la cuenta';speaker.replaceChildren(choose);
  }
 }
 function progress(at,total){
  counter.replaceChildren();counter.ariaLabel='Paso '+at+' de '+total;
  for(let i=0;i<total;i++)counter.append(el('i',i<at?'lit':''));
 }
 function pose(positive){
  if(reduced())return;
  const c=currentIdle?.character;
  if(c?.times)currentIdle.start=performance.now()-c.times.slice(0,positive?4:1).reduce((a,b)=>a+b,0)-100;
  pulse(stage,positive?'st-pulse':'st-kind');
 }
 function render(line,next,at,total,actor){
  fragment=line;pause();
  const reaction=line.kind==='reaction',quiz=!!line.options?.length;
  const roadside=origin&&at===1&&line.kind==='saludo'&&!quiz;
  const entering=first||dlg.classList.contains('ec-roadside');
  first=false;dlg.classList.remove('ec-waiting');
  if(roadside){
   dlg.classList.add('ec-roadside');
   figure.src=narrator.poster||narrator.portrait;
   point();
  }else if(entering){
   dlg.classList.remove('ec-roadside','ec-above');
   pulse(dlg,'ec-focus-in');
   animate(stage,{...last.actor,name:''});
  }
  advance=quiz?null:next;
  auto.hidden=quiz;
  const mode=reaction?(line.right?'yes':'no'):line.kind;
  body.dataset.act=mode;
  tag.textContent=({saludo:'Bienvenida',relato:'Historia',pregunta:'Pregunta',yes:'¡Muy bien!',no:'Una pista más',ensenanza:'Enseñanza',despedida:'Hasta pronto',gift:'Premio',memory:'Recuerdo'})[mode]||'';
  nameplate.hidden=!actor.name;nameplate.textContent=actor.name;
  if(reaction){pose(line.right);if(last.mystery)pulse(nameplate,'ec-discover');}
  if(mode==='despedida'){pose(true);pulse(stage,'ec-bye');}
  progress(at,total);
  text.replaceChildren(para(line.text));
  if(line.kind==='ensenanza')text.append(box('ec-ref',icon('hint'),el('span','',item.refs)));
  if(reaction&&!line.right)text.append(box('ec-ref',icon('story'),el('span','','Respuesta · '+line.answer)));
  if(line.prize){
   const [key,n]=line.prize.split(':');
   const gift=key==='wisdom'?icon('story'):img(cfg.items[key].icon);
   text.prepend(box('ec-prize',gift,el('strong','',key==='wisdom'?'+'+n+' Sabiduría':'+1 '+cfg.items[key].name)));
   pose(true);
  }
  actions.replaceChildren();
  if(quiz){
   line.options.forEach((option,i)=>{
    const b=button('',()=>{if(!busy){held=false;autoIcon();b.classList.add('picked');next(i);}},'ec-option');
    b.append(el('b','',String.fromCharCode(65+i)),el('span','',option));actions.append(b);
   });
  }else{
   const label=line.final?(item.trial?'Volver al Camino':preview?'Terminar ensayo':item.fromJournal?'Volver al diario':'Volver al Camino'):'Adelantar';
   actions.append(button(label,proceed,line.final?'st-btn gold':'ec-forward'));
  }
  text.scrollTop=actions.scrollTop=0;
  pulse(text,'st-appear');if(quiz)pulse(actions,'st-appear');
  play();
 }
 function finish(r){
  changed=!preview;found=r.guide;
  const farewell=()=>r.farewell?render({...r.farewell,final:true},close,r.total,r.total,r.actor):close();
  if(!r.gift)return farewell();
  render({kind:'gift',...r.gift,prize:r.prize,final:!r.farewell},farewell,r.total,r.total,r.actor);
 }
 function display(r){
  last=r;item.refs=r.refs;
  narratorUI(r.narrator);
  if(!initialized){
   sky.style.backgroundImage='url("'+prefix+r.scene+'")';
   sky.dataset.place=r.scene.split('/').pop().split('-')[0];
   initialized=true;
  }
  if(r.replay){
   let mystery=r.mystery;
   const playPage=i=>{
    const page=r.replay[i];if(page.kind==='reaction')mystery=false;
    const end=i===r.replay.length-1;
    render({...page,final:end},()=>end?close():playPage(i+1),i+1,r.replay.length,mystery?{name:''}:r.actor);
   };
   return playPage(0);
  }
  if(r.done)return finish(r);
  const step=()=>render(r.line,choice=>request({action:'advance',id:item.id,step:r.step,choice,finish:r.line.kind==='ensenanza'&&r.step===r.total-2}),r.step+1,r.total,r.actor);
  if(r.reaction)render(r.reaction,step,r.step,r.total,r.actor);else step();
 }
 function simulate(d){
  const s=preview.script,i=d.step===undefined?0:d.step+1,prev=s.steps[i-1],line=s.steps[i];
  const view={actor:{...preview.actor||item.actor},refs:s.refs,scene:preview.landscape,step:i,total:s.steps.length,mystery:s.type==='identity',narrator:preview.guide};
  const file=(j,slot)=>preview.files.find(f=>f.guide===preview.guide.id&&f.step===j&&f.slot===slot);
  const soundFor=(j,slot)=>{const f=file(j,slot);return f?.exists&&preview.guide.enabled!==false?prefix+f.path:null;};
  if(!line||d.finish){
   if(d.finish)view.farewell={kind:'despedida',text:line.text.replaceAll('{player_name}','Viajero'),audio:soundFor(i,'audio')};
   const gift=correct&&file(-1,'gift');
   return {...view,done:true,title:s.title,prize:!gift?null:s.reward==='wisdom'?'wisdom:'+s.amount:s.reward,gift:gift?{text:gift.text,audio:soundFor(-1,'gift')}:null};
  }
  if(view.mystery&&!s.steps.slice(0,i).some(x=>x.kind==='pregunta'))view.actor.name='';
  if(prev?.kind==='pregunta'){
   const right=prev.correct===d.choice;correct=correct&&right;
   view.reaction={kind:'reaction',right,text:prev[right?'yes':'no'].replaceAll('{player_name}','Viajero'),answer:prev.options[prev.correct],audio:soundFor(i-1,right?'yesAudio':'noAudio')};
  }
  return {...view,line:{kind:line.kind,text:line.text.replaceAll('{player_name}','Viajero'),options:line.kind==='pregunta'?line.options:[],audio:soundFor(i,'audio')}};
 }
 async function request(d){
  if(busy||closing)return;busy=true;actions.inert=true;pause();advance=null;
  try{
   if(item.trial&&!preview)preview=await api({action:'mapPreview',id:item.id});
   const r=preview?simulate(d):await api(d);
   if(r.done&&!preview){
    changed=true;found=r.guide;window.RealmGrowth?.rewardsChanged();
    if(r.prize&&!item.done){
     if(window.RewardShow)window.RewardShow.feedback(dlg.querySelector('img'),'reward');
     else window.audio?.playSound('reward',{volume:.55});
     if(r.prize.startsWith('wisdom:'))window.audio?.playSound('wallet');
    }
   }
   if(d.choice!==undefined&&!reduced())await new Promise(ok=>setTimeout(ok,140));
   if(dlg.open&&!closing)display(r);
  }catch(e){
   dlg.classList.remove('ec-waiting','ec-roadside','ec-above');
   text.replaceChildren(para(e.message));actions.replaceChildren(button('Reintentar',()=>request(d)));
  }finally{busy=false;actions.inert=false;}
 }
 request({action:'open',id:item.id});
}
function map(world,scroll,model,busy){
 let data,active,scheduled=false,guideTimer,requestId=0;
 const views=document.getElementById('hud-encounters');
 const call=button('Toca para conversar',()=>lit?.click(),'ec-invite-button');
 const shade=box('ec-invitation',call);
 call.hidden=true;document.body.append(shade);
 const seen=new Set();
 let lit,lightTimer,locateTimer,touched=false;
 function dim(reposition=false){
  if(reposition===true&&lit)seen.delete(lit.dataset.story);
  clearTimeout(lightTimer);lit=null;call.hidden=true;shade.classList.remove('visible');
 }
 async function invite(guest,item){
  if(seen.has(item.id)||item.done||busy()||document.querySelector('dialog[open]'))return;
  const r=guest.getBoundingClientRect(),frame=scroll.getBoundingClientRect();
  if(r.top<frame.top-4||r.bottom>frame.bottom+4)return;
  if(data.guide&&data.modeId==='normal'&&window.CaminoGuide){
   const tip=data.guide;data.guide=null;
   if(!await window.CaminoGuide.tip(tip,guest))data.guide=tip;
   if(!guest.isConnected||busy())return;
  }
  seen.add(item.id);lit=guest;call.hidden=false;
  const x=r.left+r.width/2;
  shade.style.setProperty('--guest-x',x+'px');
  shade.style.setProperty('--guest-y',(r.top+r.height*.39)+'px');
  shade.style.setProperty('--radius',Math.max(58,r.height*.7)+'px');
  shade.firstChild.style.left=Math.max(frame.left+85,Math.min(frame.right-85,x))+'px';
  call.style.top=(r.bottom+44>frame.bottom?r.top-62:r.bottom+4)+'px';
  if(frame.height<152){
   const side=x<frame.left+frame.width/2?1:-1;
   call.style.left=Math.max(frame.left+77,Math.min(frame.right-77,x+side*120))+'px';
   call.style.top=(r.top+r.height/2-17)+'px';
  }
  shade.classList.add('visible');
  lightTimer=setTimeout(dim,6500);
 }
 function locateGuest(level,settled=false){
  clearTimeout(locateTimer);
  if(touched||!level||!data.list.some(item=>item.level===level&&item.available&&!item.done))return;
  if(busy()){locateTimer=setTimeout(()=>locateGuest(level,settled),240);return;}
  if(model.regionFor(level).bookIndex!==model.activeBook){
   world.dispatchEvent(new CustomEvent('saga-focus-level',{detail:level}));
   return;
  }
  const top=model.point(level).y-scroll.clientHeight*(scroll.clientHeight<152 ? .6 : .5);
  if(Math.abs(top-scroll.scrollTop)>2)scroll.scrollTo({top,behavior:reduced()||settled?'instant':'smooth'});
  // The map can resize once after the HUD and the last travel frame settle.
  if(!settled)locateTimer=setTimeout(()=>locateGuest(level,true),650);
 }
 window.addEventListener('pointerdown',e=>{touched=true;if(e.target!==call)dim();},{passive:true});
 window.addEventListener('wheel',()=>{touched=true;dim();},{passive:true});
 window.addEventListener('keydown',e=>{if(e.key==='Escape')dim();});
 async function refresh(locate=false){
  const id=++requestId;
  let next;
  try{next=await api({action:'map'});}catch(error){
   if(id===requestId&&views)errorNotice(error.message,()=>refresh(locate));
   return;
  }
  if(id!==requestId)return;
  const initial=!data;
  data=next;dim();clearTimeout(locateTimer);
  views?.dispatchEvent(new CustomEvent('maploaded',{detail:data.modeId}));
  clearTimeout(guideTimer);
  if(active){active=null;stop();}
  world.querySelectorAll('.st-guest').forEach(b=>b.remove());
  sync();
  if(locate&&data.modeId==='all'){touched=false;locateGuest(data.list[0]?.level);}
  else if(initial&&data.modeId==='normal'&&model.regionFor(model.current()-1).bookIndex===model.activeBook)locateGuest(model.current()-1);
 }
 function sync(){
  if(!data)return;
  const bounds=scroll.getBoundingClientRect();
  let visible=null;
  for(const item of data.list){
   if(!item.available||(item.done&&!data.config.stories))continue;
   const node=world.querySelector('.saga-node[data-level="'+item.level+'"]');if(!node)continue;
   let guest=node.parentNode.querySelector('[data-guest="'+item.level+'"]');
   if(!guest){
    guest=marker(item,model.point(item.level).x,()=>{
     if(busy())return;
     dim();active=null;clearTimeout(guideTimer);
     if(data.guide){
      api({action:'guide',tip:data.guide.tip,generation:data.guide.generation,skip:false}).catch(()=>{});data.guide=null;
     }
     scene({...item,trial:data.modeId==='all'},data.config,changed=>changed?refresh():sync(),null,guest);
    });
    guest.dataset.story=item.id;guest.dataset.guest=item.level;guest.style.top=node.style.top;node.after(guest);
   }
   const rect=guest.getBoundingClientRect();
   if(rect.top>=bounds.top&&rect.bottom<=bounds.bottom)visible={guest,item};
  }
  if(document.querySelector('.st-window[open]'))return;
  clearTimeout(guideTimer);
  if(visible&&busy()){guideTimer=setTimeout(sync,320);visible=null;}
  if(visible&&!visible.item.done&&!seen.has(visible.item.id)){
   const {guest,item}=visible;
   guideTimer=setTimeout(()=>invite(guest,item),300);
  }
  if(active===visible?.guest)return;
  active=visible?.guest;stop();if(!visible)return;
  if(data.found&&visible.item.done){
   const tip=data.found;data.found=null;active=null;guide(tip).then(sync);return;
  }
  animate(active.firstChild,visible.item.actor);
 }
 const schedule=()=>{if(!scheduled){scheduled=true;requestAnimationFrame(()=>{scheduled=false;sync();});}};
 new MutationObserver(schedule).observe(world,{childList:true});
 scroll.addEventListener('scroll',()=>{if(lit)dim(!touched);schedule();},{passive:true});
 window.addEventListener('resize',()=>{dim(true);schedule();});
 if(views){
  views.dataset.map='true';
  views.addEventListener('mapview',e=>{seen.clear();refresh(e.detail==='all');});
 }
 window.addEventListener('pageshow',e=>{if(e.persisted)refresh();});refresh(location.hash==='#encuentros');
}
function portals(host){
 const actions=box('st-portals');host.append(actions);
 for(const [key,text] of [['journal','Historias del Camino'],['bag','Mis ayudas']]){
  const b=button(text,()=>collection(key),'st-portal');b.prepend(icon(key));actions.append(b);
 }
}
const diaryDate=value=>new Date(value.slice(0,10)+'T12:00:00').toLocaleDateString('es-CO',{day:'numeric',month:'short',year:'numeric'});
async function collection(key,y=0){
 const aids=key==='bag',label=aids?'Mis ayudas':'Historias del Camino';
 const {dlg,body}=modal('st-diary');
 dlg.setAttribute('aria-label',label);
 const intro=box('st-cover',icon(key),box('',el('small','',aids?'AVENTURA':'COLECCIÓN'),title(label)));
 const meter=box('st-meter',para('Cargando…'));
 dlg.insertBefore(box('st-binding',intro,meter),body);
 try{
  const {config:c,list,bag,moves}=await api({action:'journal'});
  if(!dlg.open)return;
  if(aids){
   meter.replaceChildren(el('b','',c.perLevel+' por nivel'),el('b','',c.perQuestion+' por pregunta'));
   body.append(el('p','st-instructions','Elige y confirma una ayuda debajo de las respuestas.'));
   for(const [k,v] of Object.entries(c.items)){
    const special=v.special&&(k!=='shield'||c.protectSpecial);
    const rules=[v.normal?'Preguntas normales':'',special?'Desafíos':''].filter(Boolean).join(' y ');
    const stock=Number(bag[k]||0);
    const count=el('span','st-stock','× '+stock);
    count.setAttribute('aria-label',stock+' disponibles');
    body.append(box('st-supply'+(stock?'':' empty'),box('st-tile',img(v.icon)),
     box('st-info',box('st-line',el('strong','',v.name),count),para(v.description),el('small','',c.aids&&v.enabled&&rules?rules:'En pausa'))));
   }
   if(moves.length){
    const log=el('details','st-booklog');
    log.append(el('summary','','Últimos movimientos'));
    const sources={campaign:'Aventura',encounter:'Historia',admin:'Ajuste',pass:'Pase del Reino',rank:'Premio de rango',trade:'Tesoros de Sabiduría',vault:'Cámara de tesoros'};
    for(const m of moves){
     const item=c.items[m.item];
     log.append(box('st-logline',item&&img(item.icon),box('',el('strong','',item?.name||m.item),el('small','',diaryDate(m.created_at)+' · '+(sources[m.source]||m.source))),el('b',m.delta>0?'gain':'',(m.delta>0?'+':'')+m.delta)));
    }
    body.append(log);
   }
  }else if(!c.stories)meter.replaceChildren(para('El diario está en pausa. Tus historias están guardadas.'));
  else{
   const done=list.filter(r=>r.done).length,bar=el('progress');
   bar.max=list.length||1;bar.value=done;bar.setAttribute('aria-label','Historias descubiertas');
   meter.replaceChildren(el('b','',done+' de '+list.length+' descubiertas'),bar);
   if(!list.length)body.append(para('Pronto encontrarás nuevas historias en el Camino.'));
   for(const r of list){
    const locked=!r.done&&!r.available;
    const info=box('st-info',el('small','',r.book+' · Nivel '+r.level),el('strong','',r.done?r.title:r.available?'Alguien te espera':'Historia por descubrir'));
    const entry=box('st-chapter '+(locked?'locked':r.done?'read':'ready'),box('st-line',box('st-tile',r.done?img(r.actor.portrait):icon(r.available?'talk':'secret')),info));
    if(r.done){
     info.append(el('span','st-byline',r.actor.name+' · '+diaryDate(r.date)));
     entry.append(para(r.lesson),box('st-citation',icon('journal'),el('b','',r.refs)));
    }
    if(!locked)entry.append(button(r.done?'Recordar':r.state==='available'?'Conversar':'Retomar',()=>{
     const pos=body.scrollTop;dlg.addEventListener('close',()=>scene({...r,fromJournal:true},c,()=>collection(key,pos)),{once:true});dlg.close();
    },r.done?'st-btn':'st-btn gold'));
    body.append(entry);
   }
  }
  body.scrollTop=y;
 }catch(e){meter.replaceChildren(para(e.message));}
}
window.Stories={openBag:()=>collection("bag"),api,csrf,battle,guide,errorNotice,scene,map,portals,marker,animate,stop};
})();
