(() => {
 'use strict';
 const el=(tag,cls,text)=>{const n=document.createElement(tag);n.className=cls;if(text)n.textContent=text;return n;};

 const base=document.currentScript.dataset.base??document.querySelector('.game-shared-top')?.dataset.basePath??'';
 const asset=name=>base+'imgs/mobile/discipline/'+name+'-v2.webp';
 const icon=(name,cls='')=>{const img=el('img',cls);img.alt='';img.src=asset(name);return img};
 const seconds=value=>[...(value>=3600?[Math.floor(value/3600)]:[]),Math.floor(value/60)%60,value%60].map(v=>String(v).padStart(2,'0')).join(':');
 const points=n=>Number(n).toLocaleString('es-CO');
 function decorate(content,q){
  const kind=q.enabled===false?'exit':q.kind;
  content.classList.add('ds-warning','ds-'+kind);
  const art=content.querySelector('.game-action-art'),title=content.querySelector('h2'),message=content.querySelector('p'),actions=content.querySelector('.game-action-buttons');
  art.src=asset(kind);
  const head=el('header','ds-head'),heading=el('div','ds-heading');
  heading.append(el('span','ds-level','Nivel '+q.level),title);
  head.append(art,heading);
  const body=el('div','ds-body');
  const progress=el('div','ds-progress');
  progress.append(el('span','',`${q.index} de ${q.total} respuestas`),el('span','',q.correct+(q.correct===1?' acierto':' aciertos')));
  body.append(progress);
  if(q.enabled!==false){
   const count=el('div','ds-count'),meter=el('span','ds-meter');
   meter.setAttribute('aria-hidden','true');
   if(q.limit>12)meter.style.gap='1px';
   for(let i=0;i<q.limit;i++)meter.append(el('i',i<q.count?'past':i===q.count?'here':''));
   count.append(el('b','',`Abandonos si sales · ${q.number} de ${q.limit}`),meter);
   body.append(count);
  }
  body.append(message);
  const effects=el('div','ds-effects');effects.id='ds-effects';
  function effect(img,label,value,tone){
   const card=el('div','ds-effect '+tone),text=el('div','');
   text.append(el('small','',label),el('strong','',value));
   card.append(img,text);effects.append(card);
  }
  const fruit=el('img','');fruit.alt='';fruit.src=base+'imgs/puntos-ui.webp';
  effect(fruit,'Puntos',q.penalty?'−'+points(q.penalty):'Sin pérdida',q.penalty?'loss':'safe');
  effect(icon('streak'),'Racha',q.streak?'Se reinicia':'Se conserva',q.streak?'loss':'safe');
  if(q.minutes)effect(icon('stop'),'Pausa en '+q.scope,seconds(q.minutes*60),'rest');
  body.append(effects);
  const note=el('div','ds-note');note.id='ds-note';
  if(q.guide&&q.guideArt){
   const img=el('img','');img.src=base+q.guideArt;img.alt=q.guide;note.append(img);
  }
  note.append(el('span','','Al volver, empezarás desde la primera pregunta.'));
  body.append(note);
  actions.querySelector('.game-action-cancel').prepend(icon('return'));
  actions.querySelector('.game-action-accept').prepend(icon('exit'));
  content.replaceChildren(head,body,actions);
 }
 function notice(type,message){
  const kind=type.replace(/^discipline_/,'');
  const heading={warning:'Abandono registrado',last:'Última advertencia',stop:'Descanso obligatorio',clock:'Tiempo de descanso',return:'Fin de la pausa'}[kind];
  if(!heading)return GameDialog.toast(message);
  const detail=el('span','ds-notice-copy');
  detail.append(el('strong','',heading),el('span','',message));
  GameDialog.toast(message,false,[icon(kind==='clock'?'stop':kind),detail]);
 }
 function map(open,current){
  const modal=document.querySelector('#level-preview'),start=document.querySelector('#level-preview-play'),go=document.querySelector('#saga-continue');
  let block,run,stamp=0,level=0,normal,link,busy=false,timer;
  const panel=el('section','ds-block'),clock=el('b','ds-clock'),bar=el('progress',''),reason=el('p','');
  const picture=icon('stop');
  bar.setAttribute('aria-label','Descanso transcurrido');
  panel.hidden=true;
  const info=el('div','ds-block-copy');
  info.append(el('strong','','Aventura en pausa'),reason,clock,bar);
  panel.append(picture,info);start.before(panel);
  function render(){
   const remaining=block?Math.max(0,Math.ceil(block.end-block.now-(performance.now()-stamp)/1000)):0;
   const resume=run&&+run.level_id===level;
   if(modal.open&&level){
    panel.hidden=!block;modal.classList.toggle('ds-suspended',!!block);
    if(block){
     reason.textContent=block.reason;clock.textContent=seconds(remaining);
     bar.max=Math.max(1,block.end-block.start);bar.value=bar.max-remaining;
     start.removeAttribute('href');start.setAttribute('aria-disabled','true');start.textContent='Comenzar';
    }else{
     start.href=link;start.removeAttribute('aria-disabled');
     start.textContent=resume?'Retomar · '+run.answered+' de 10 respuestas':normal;
    }
   }
   if(block||run){
    go.href='camino';
    document.querySelector('#saga-continue-text').textContent=block?'Descanso · '+seconds(remaining):'Retomar nivel '+run.level_id;
   }else{
    go.href='jugar?modo=aventura&section=game&level='+current();
    document.querySelector('#saga-continue-text').textContent='Continuar · Nivel '+current();
   }
   if(block&&!remaining&&!busy)sync();
  }
  async function sync(){
   if(busy||document.hidden)return;busy=true;
   try{
    const r=await fetch('php/api/discipline.php',{cache:'no-store',signal:AbortSignal.timeout(8000)});
    const d=await r.json();if(!r.ok)return;
    block=d.block?{...d.block,now:d.now}:null;run=d.resume;stamp=performance.now();render();
   }catch{if(block)clock.textContent='Verificando…';}
   finally{busy=false;}
  }
  go.addEventListener('click',e=>{
   if(!block&&!run)return;e.preventDefault();e.stopImmediatePropagation();
   open(Number(run?.level_id)||current());
  },true);
  const resume=()=>{clearInterval(timer);if(document.hidden)return;sync();timer=setInterval(()=>{if(block||modal.open)render();if(performance.now()-stamp>(modal.open?8000:25000))sync();},1000);};
  document.addEventListener('visibilitychange',resume);
  window.addEventListener('pageshow',resume);window.addEventListener('pagehide',()=>clearInterval(timer));
  resume();
  return n=>{level=n;normal=start.textContent;link=start.href;render();sync();};
 }
 window.Discipline={decorate,map,notice};
})();
