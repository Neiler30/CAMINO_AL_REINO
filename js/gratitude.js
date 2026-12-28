(()=>{
'use strict';
const script=document.currentScript,admin=document.querySelector('[data-admin-thanks]');
const root=new URL('../',script.src),url=src=>new URL(src,root).href;
async function post(target,token,body){
 const r=await fetch(target,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'X-CSRF-Token':token},body});
 const data=await r.json();if(!r.ok)throw Error(data.error||'Vuelve a intentarlo.');return data;
}
const api=op=>post(url('php/api/gratitude.php'),script.dataset.token,new URLSearchParams({op}));
function present(data,preview=false){
 if(document.querySelector('.th-show'))return;
 const dialog=document.createElement('dialog');
 dialog.className='th-show';dialog.setAttribute('aria-label','Gracias por caminar con nosotros');
 dialog.innerHTML=`<section class="th-stage">
 <div class="th-light"></div><div class="th-sparks" aria-hidden="true"></div>
 <div class="th-top"><b></b><button type="button" class="th-skip">Omitir narración ›</button></div>
 <div class="th-guide"><img alt=""><canvas hidden></canvas></div>
 <div class="th-reveal"><img alt="Joven explorador"></div>
 <div class="th-message"><header><b></b><button hidden type="button" class="th-hear">Escuchar</button></header><div aria-live="polite"></div></div>
 <div class="th-final" hidden><small></small><h2>¡Gracias por caminar con nosotros!</h2>
 <p>Estudio de desarrollo de Camino al Reino</p>
 <div class="th-profile"><img class="th-hero" alt=""><div><div class="th-avatar"><img alt=""><img alt=""></div><strong></strong><img class="th-banner" alt="Joven explorador"></div></div>
 <b>Joven explorador · Edición limitada</b>
 <p>Confirma para equipar tu título antes del 26 de diciembre de 2026, hora de Colombia.</p>
 <button class="th-confirm" type="button"></button><p role="status"></p></div>
 </section>`;

 if(script.dataset.logo){
  for(const holder of dialog.querySelectorAll('.th-top b, .th-final small')){
   const logo=document.createElement('img');
   logo.src=url(script.dataset.logo+'#inverse');
   logo.alt=script.dataset.studio;
   holder.append(logo);
  }
 }
 const get=s=>dialog.querySelector(s),card=get('.th-final'),accept=get('.th-confirm'),skip=get('.th-skip'),hear=get('.th-hear');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
 const mixer=preview?null:window.audio;
 let stage,done=false,busy=false,index=-1,timer,elapsed=0,last=performance.now();
 let ctx,buffer,source,began,face,mouth,loading=false,wanted=false;
 const track=data.voice,marks=track.marks;
 const events=new AbortController(),opts={signal:events.signal};
 const guide=get('.th-guide'),subtitle=get('.th-message div');
 get('.th-guide img').src=url(data.cast.poster);get('.th-guide img').alt=data.cast.name;
 get('.th-reveal img').src=get('.th-banner').src=url(data.banner);
 get('.th-hero').src=url(data.hero);get('.th-avatar img').src=url(data.portrait);
 if(data.frame)get('.th-avatar img+img').src=url(data.frame);else get('.th-avatar img+img').remove();
 get('.th-profile strong').textContent=data.name;
 get('.th-profile').style.setProperty('--scene','url("'+url(data.backdrop||'imgs/mobile/characters/garden-v1.webp')+'")');
 get('.th-message b').textContent=data.cast.name+(preview?' · Ensayo':'');
 accept.textContent=preview?'Cerrar ensayo':'Continuar mi aventura';
 document.body.append(dialog);dialog.showModal();
 if(!reduced&&!navigator.connection?.saveData){
  for(let i=0;i<16;i++){
   const dot=document.createElement('i');dot.style.left=(i*37%97)+'%';dot.style.animationDelay=(-i*.43)+'s';get('.th-sparks').append(dot);
  }
  import(url('js/saga/voice.js?v=7')).then(()=>{if(!done)face=window.CharacterVoice.faceFor(data.actor)}).catch(()=>{});
  import(url('js/characters/idle.js?v=5')).then(async({IdleStage})=>{
   if(done)return;
   stage=new IdleStage(guide,{...data.cast,frameArt,poster:url(data.cast.poster),atlas:url(data.cast.atlas)});
   await stage.select(data.actor);if(!done)stage.setActive(true);
  }).catch(()=>{});
 }
 function stop(){
  if(done)return;
  clearInterval(timer);done=true;stage?.destroy();events.abort();
  ctx?.removeEventListener('statechange',transition);
  detach();buffer=face=mouth=null;
  if(!mixer)ctx?.close().catch(()=>{});
 }
 function close(){stop();window.removeEventListener('pagehide',close);dialog.close();dialog.remove();window.showNextAdminAlert?.()}
 function finish(){
  if(done)return;
  stop();dialog.classList.add('th-complete');card.hidden=false;accept.focus({preventScroll:true});
 }
 function line(i){
  if(i===index)return;
  index=i;subtitle.textContent=data.lines[i];get('.th-message').scrollTop=0;
  dialog.dataset.phase=i>=8?'farewell':i>=6?'gift':i===5?'warmup':i>=1?'study':'hello';
  if(i===5)mixer?.playSound('star',{volume:.5});
  if(i===6)mixer?.playSound('reward',{volume:.68});
 }
 // Las marcas, las poses y la reproducción comparten el reloj de la pista.
 function position(){
  return source?Math.max(0,ctx.currentTime-began):elapsed;
 }
 function frameArt(sheet,n){
  if(!face)return null;
  if(!source||ctx.state!=='running'||document.hidden)return face(sheet,n,0);
  return face(sheet,n,mouth?.[Math.floor(position()/.055)]||0);
 }
 // Un byte por 55 ms. Se analiza antes de iniciar la fuente para no copiar el PCM al dibujar.
 function mouthLevels(decoded){
  const pcm=decoded.getChannelData(0),step=decoded.sampleRate*.055;
  const levels=new Uint8Array(Math.ceil(pcm.length/step));
  for(let frame=0;frame<levels.length;frame++){
   const end=Math.min(Math.round((frame+1)*step),pcm.length);
   let energy=0,count=0;
   for(let i=Math.round(frame*step);i<end;i+=8){energy+=pcm[i]*pcm[i];count++}
   const rms=Math.sqrt(energy/Math.max(1,count));
   levels[frame]=rms<.012?0:rms<.055?3:rms<.14?6:8;
  }
  return levels;
 }
 function detach(){
  if(source){
   elapsed=position();
   source.onended=null;source.stop();source.disconnect();source=null;
  }
  mixer?.duck('thanks');
 }
 function control(label){
  hear.hidden=!label;
  hear.textContent=label;
 }
 function tick(){
  const now=performance.now(),delta=(now-last)/1000;last=now;
  if(document.hidden||done)return;
  if(source)elapsed=position();
  else if(!loading)elapsed+=delta;
  if(!source&&elapsed>=track.seconds){finish();return}
  let i=0;while(i+1<marks.length&&marks[i+1]<=elapsed)i++;line(i);
 }
 function start(){
  if(done||source||!buffer||!wanted||document.hidden)return;
  if(ctx.state!=='running'){control('Escuchar');return}
  if(elapsed>=buffer.duration){finish();return}
  const node=ctx.createBufferSource();
  node.buffer=buffer;
  node.connect(mixer?mixer.output('voice'):ctx.destination);
  node.onended=()=>{if(source===node)finish()};
  began=ctx.currentTime-elapsed;
  node.start(0,elapsed);source=node;
  mixer?.duck('thanks',.22);control('Silenciar');
 }
 function transition(){
  if(done||!wanted)return;
  if(ctx.state==='running')start();
  else if(source){detach();control('Reanudar voz')}
 }
 async function listen(){
  if(done||!track.src)return;
  wanted=true;
  try{
   if(!ctx){
    ctx=mixer?mixer.context():new (window.AudioContext||window.webkitAudioContext)();
    if(!ctx)throw Error('Audio no disponible');
    ctx.addEventListener('statechange',transition);
   }
   if(ctx.state!=='running')ctx.resume().catch(()=>{});
   if(loading)return;
   if(!buffer){
    loading=true;control('Cargando voz…');
    const request=new AbortController(),abort=()=>request.abort();
    events.signal.addEventListener('abort',abort,{once:true});
    const timeout=setTimeout(abort,12000);
    try{
     const r=await fetch(url(track.src),{signal:request.signal});
     if(!r.ok)throw Error('Voz no disponible');
     const bytes=await r.arrayBuffer();if(done)return;
     const decoded=await ctx.decodeAudioData(bytes);if(done)return;
     if(!reduced&&!navigator.connection?.saveData)mouth=mouthLevels(decoded);
     buffer=decoded;
    }finally{
     clearTimeout(timeout);events.signal.removeEventListener('abort',abort);
     loading=false;last=performance.now();
    }
   }
   start();
  }catch{
   if(done)return;
   wanted=false;detach();control('Reintentar voz');
  }
 }
 if(track.src){
  let silent=false;
  if(!preview)try{silent=localStorage.getItem('camino.voiceMuted')==='true'}catch{}
  if(mixer&&mixer.gainFor('voice')<=0){
   control('Voz desactivada en Ajustes');hear.disabled=true;
  }else{
   // El gesto también puede desbloquear el mezclador entre pointerdown y click.
   let playingOnPress;
   hear.onpointerdown=()=>{playingOnPress=!!source};
   hear.onclick=e=>{
    const resumed=e.detail>0&&playingOnPress===false&&source;
    playingOnPress=undefined;
    if(resumed)return;
    if(source){wanted=false;detach();control('Escuchar');return}
    if(!loading){
     // Al recuperar una voz silenciada, se oye la frase visible desde el inicio.
     elapsed=marks[index]||0;
     listen();
    }
   };
   if(silent)control('Escuchar');else listen();
  }
 }
 document.addEventListener('visibilitychange',()=>{
  last=performance.now();
  if(document.hidden)detach();else if(wanted)listen();
 },opts);
 window.addEventListener('pagehide',close,{once:true});
 line(0);timer=setInterval(tick,50);
 skip.onclick=finish;
 dialog.oncancel=e=>{e.preventDefault();if(!done)finish();else if(!busy)close()};
 accept.onclick=async()=>{
  if(preview){close();return}
  if(busy)return;
  if(accept.dataset.expired){close();return}
  busy=accept.disabled=true;
  const status=get('[role=status]');status.textContent='Confirmando…';
  try{
   const result=await api('claim');
   if(result.repeat){location.reload();return}
   window.RealmLook?.title(result.banner);
   window.RealmGrowth?.rewardsChanged();mixer?.playSound('reward');close();
  }catch(e){
   status.textContent=e.message||'No se pudo confirmar. Intenta de nuevo.';
   if(/finalizado|no está disponible/.test(e.message)){accept.dataset.expired='1';accept.textContent='Volver al inicio'}
  }finally{busy=accept.disabled=false}
 };
}
if(admin){
 const arrive=performance.now();
 function remaining(){
  const s=Math.max(0,Math.floor(admin.dataset.end-admin.dataset.now-(performance.now()-arrive)/1000));
  admin.querySelector('#remaining').textContent=Math.floor(s/86400)+' d '+[Math.floor(s/3600)%24,Math.floor(s/60)%60,s%60].map(n=>String(n).padStart(2,'0')).join(':');
 }
 remaining();setInterval(remaining,1000);
 admin.onclick=async e=>{
  const button=e.target.closest('[data-op]');if(!button)return;
  const op=button.dataset.op,box=button.closest('[data-actor]'),out=box?.querySelector('[role=status]')||admin.querySelector('#report');
  const body=new FormData();body.set('op',op);body.set('revision',admin.dataset.rev);
  if(op==='activate'){
   const text=prompt('Activar una sola vez para todos los jugadores. Escribe '+script.dataset.studio+' para confirmar.');
   if(!text)return;body.set('confirm',text);
  }
  if(box){
   const file=box.querySelector('[type=file]').files[0],marks=box.querySelector('[type=text]').value;
   if(op==='preview'||op==='try'){
    admin.querySelectorAll('audio').forEach(a=>a.pause());
    const payload=JSON.parse(box.querySelector('script').textContent);
    if(op==='try')payload.voice=payload.draft;
    present(payload,true);return;
   }
   if(file&&op==='publish'){out.textContent='Guarda el archivo como borrador antes de publicar.';return}
   if(file)body.set('audio',file);
   body.set('marks',marks);body.set('actor',box.dataset.actor);
  }
  button.disabled=true;
  try{
   const r=await post(location.pathname,admin.dataset.token,body);
   if(op==='simulate'||op==='review'){
    out.textContent=r.players+' cuentas · '+r.affected+' con pendientes · '+r.pass+' del Pase · '+r.campaign+' de campaña · '+r.other+' de otras metas · '+r.recorded+' registros nuevos';
    if(op==='review')admin.dataset.rev=String(Number(admin.dataset.rev)+1);
   }else location.reload();
  }catch(e){out.textContent=e.message}finally{button.disabled=false}
 };
 return;
}
function blocked(){
 return document.hidden||window.homeAlertsPending?.()||window.CaminoGuide?.pending||window.RewardShow?.pending||
 [...document.querySelectorAll('dialog[open],.game-hud-overlay.is-open,.ec-invitation.visible,.wt-scene,#adminMessageOverlay,#modalGlobalOverlay,[aria-modal=true]:not([aria-hidden=true]),[aria-busy=true]')].some(el=>!el.closest('[aria-hidden=true],[hidden]')&&el.getClientRects().length&&getComputedStyle(el).visibility!=='hidden');
}
window.addEventListener('load',async()=>{
 try{
  const data=await api('view');if(!data.offer)return;
  let pending=true;
  const check=()=>{
   if(!pending||blocked())return;
   pending=false;observer.disconnect();clearInterval(timer);
   api('view').then(current=>{if(current.offer){if(blocked()){wait();return}present(current)}}).catch(()=>{});
  };
  const observer=new MutationObserver(check);let timer;
  function wait(){pending=true;observer.observe(document.body,{subtree:true,childList:true,attributes:true,attributeFilter:['open','class','hidden','aria-hidden','aria-busy']});timer=setInterval(check,700)}
  wait();check();
 }catch{}
},{once:true});
})();
