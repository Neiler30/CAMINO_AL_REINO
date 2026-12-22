(() => {
'use strict';
const url=new URL('../',document.currentScript.src), asset=p=>new URL(p,url).href;
const $=s=>document.querySelector(s), data=JSON.parse($('#tour-config')?.textContent||'null');
const visible=el=>el&&el.getClientRects().length&&!el.closest('[hidden],[aria-hidden=true]:not(img),dialog:not([open])')&&getComputedStyle(el).visibility!=='hidden';
const find=s=>s&&Array.from(document.querySelectorAll(s)).find(visible);
const clamp=(v,a,b)=>Math.max(a,Math.min(v,b));
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
let active=false, saving=Promise.resolve(), watching, timer;
function soundOn(){try{return (typeof audio==='undefined'||audio.gainFor('voice')>0)&&localStorage.getItem('soundEnabled')!=='false'&&localStorage.getItem('camino.voiceMuted')!=='true'}catch{return false}}
function record(key,t,index,status){
 const body=JSON.stringify({cue:key,generation:t.state.generation,step:index,status});
 saving=saving.then(async()=>{
    for(let i=0;i<2;i++)try{
      const r=await fetch(asset('php/api/campaign.php'),{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':data.token},body,keepalive:true});
      if(r.ok)return;
      if(r.status<500)break;
    }catch{}
    if(status!=='in_progress')window.GameDialog?.toast('No se pudo guardar la guía. Puede volver a aparecer.');
 });
}
function play({key,t,cast,actor,manual=false,lab=false,silent=false,context=true,anchor=null,story=false}){
 if(active||!t.steps.length)return Promise.resolve();
 active=true;
 return new Promise(resolve=>{
 const root=document.createElement('dialog');root.className='car-tour';root.ariaLabel=t.name;
 root.innerHTML='<div class="gt-focus"><i></i></div><section class="gt-card"><div class="gt-body"><div class="gt-actor"><img alt=""><canvas hidden></canvas></div><div class="gt-script"><header><b></b><span></span></header><p aria-live="polite"></p></div></div><footer><button class="gt-repeat" aria-label="Repetir narración">↻</button><button class="gt-skip">Omitir</button><button class="gt-go">Continuar</button></footer><progress></progress></section>';
 const get=s=>root.querySelector(s),frame=get('.gt-focus'),box=get('section'),say=get('p'),go=get('.gt-go'),replay=get('.gt-repeat'),skip=get('.gt-skip');
 const events=new AbortController(),opts={signal:events.signal};
 let face,analyser,meter,ctx;
 function frameArt(sheet,n){
   if(!analyser||!face||!voice||voice.paused)return null;
   analyser.getByteTimeDomainData(meter);
   let peak=0;for(const a of meter)peak=Math.max(peak,Math.abs(a-128));
   return face(sheet,n,peak/5);
 }
 let index=manual?0:Math.min(t.state.step,t.steps.length-1),target,stage,voice,done=false,loop,delay,stamp,raf;
 document.body.append(root);root.showModal();
 get('header b').textContent=cast.name;
 get('img').src=asset(cast.poster);
 if(!reduced.matches&&!navigator.connection?.saveData)import(asset('js/characters/idle.js?v=5')).then(async({IdleStage})=>{
    if(done)return;
    stage=new IdleStage(get('.gt-actor'),{...cast,frameArt,poster:asset(cast.poster),atlas:asset(cast.atlas)});
    await stage.select(actor);if(!done)stage.setActive(true);
 }).catch(()=>{});
 function locate(){
   if(done)return;
   const w=root.clientWidth,h=root.clientHeight,pad=parseFloat(getComputedStyle(root).paddingTop)+8,end=parseFloat(getComputedStyle(root).paddingBottom)+8;
   if(target&&target.closest('.gt-practice')&&target.getBoundingClientRect().bottom>h-82)target.scrollIntoView({block:'center',behavior:'instant'});
   const r=target?.getBoundingClientRect();
   frame.hidden=!r;
   const x=r?Math.max(4,r.left-5):0,y=r?Math.max(4,r.top-5):0,right=r?Math.min(w-4,r.right+5):0,bottom=r?Math.min(h-4,r.bottom+5):0;
   if(r)Object.assign(frame.style,{left:x+'px',top:y+'px',width:Math.max(0,right-x)+'px',height:Math.max(0,bottom-y)+'px'});
   const high=y-pad,low=h-bottom-end,where=t.steps[index].position;
   const above=r&&(where==='above'&&high>=168||high>low&&!(where==='below'&&low>=168));
   const room=(above?high:low)-14;
   box.style.setProperty('--room',Math.max(128,room)+'px');
   box.style.top=clamp(!r?(h-box.offsetHeight)/2:above?y-12-box.offsetHeight:bottom+12,pad,h-end-box.offsetHeight)+'px';
   box.dataset.side=above?'above':'below';
   if(r)box.style.setProperty('--tip',clamp((x+right)/2-(w-box.offsetWidth)/2,24,box.offsetWidth-24)+'px');
 }
 function layout(){cancelAnimationFrame(raf);raf=requestAnimationFrame(locate)}
 function stop(){
    clearInterval(loop);clearTimeout(delay);
    if(voice){voice.ontimeupdate=voice.onended=voice.onerror=voice.onplaying=null;voice.pause();voice=null}
    window.audio?.duck('guide');
    analyser?.disconnect();analyser=null;root.classList.remove('speaking');get('i').hidden=true;
 }
 function end(skipped){
    if(done)return;
    done=true;stop();if(!window.audio)ctx?.close().catch(()=>{});stage?.destroy();events.abort();cancelAnimationFrame(raf);
    if(!manual)record(key,t,index,skipped?'skipped':'completed');
    root.classList.add('gt-leave');
    setTimeout(()=>{root.close();root.remove();active=false;resolve(skipped)},reduced.matches?0:175);
 }
 function next(){if(done)return;stop();if(index+1===t.steps.length)end(false);else{index++;show()}}
 function speak(){
    stop();
    if(done||document.hidden)return;
    const s=t.steps[index],can=!!s.src&&!silent&&(lab||(soundOn()&&data.volume>0));
    const reading=Math.max(3500,s.text.trim().split(/\s+/).length*405+850);
    const read=()=>{clearTimeout(delay);delay=setTimeout(next,reading)};
    replay.hidden=!can;
    if(can){
      const clip=voice=new Audio(asset(s.src));
      const amplitude=lab?1:clamp(data?.volume??1,0,1);
      if(!window.audio)clip.volume=amplitude;
      const fallback=()=>{
        if(clip!==voice)return;
        stop();read();
      };
      // A stalled connection must not hold a player in a modal indefinitely.
      delay=setTimeout(fallback,6500);
      clip.ontimeupdate=()=>{
        if(voice!==clip||clip.paused)return;
        clearTimeout(delay);delay=setTimeout(fallback,6500);
      };
      clip.onplaying=()=>{
        if(voice!==clip)return;
        if(!reduced.matches&&!navigator.connection?.saveData&&window.AudioContext){
          try{
            ctx??=window.audio?.context()||new AudioContext();
            if(ctx.state==='running'){
              analyser=ctx.createAnalyser();analyser.fftSize=512;meter=new Uint8Array(512);
              if(!window.audio)ctx.createMediaElementSource(clip).connect(analyser).connect(ctx.destination);
              import(asset('js/saga/voice.js?v=7')).then(()=>face??=window.CharacterVoice.faceFor(actor)).catch(()=>{});
            }
          }catch{}
        }
        root.classList.add('speaking');
        window.audio?.mixMedia(clip,'voice',amplitude,analyser);
        window.audio?.duck('guide',.24);
      };
      clip.onerror=fallback;
      clip.onended=()=>{if(voice!==clip)return;stop();delay=setTimeout(next,550)};
      clip.play().catch(fallback);
    }else read();
    if(s.id==='nivel_ayudas'&&target){
      stamp=performance.now();let last=-1;
      loop=setInterval(()=>{
        const fraction=voice&&voice.duration?voice.currentTime/voice.duration:((performance.now()-stamp)%9600)/9600;
        const n=[.32,.46,.60,1].findIndex(f=>fraction<f);
        const tool=target.querySelectorAll('.st-tool')[n];
        if(!tool||n===last)return;
        last=n;const a=tool.getBoundingClientRect(),b=target.getBoundingClientRect();
        Object.assign(get('i').style,{left:a.left-b.left+2+'px',top:a.top-b.top+2+'px',width:a.width+'px',height:a.height+'px'});get('i').hidden=false;
      },100);
    }
 }
 function show(){
    const s=t.steps[index];
    target=anchor||(lab?window.labTarget(s,index):context?find(s.target):null);
    if(!manual&&!target){next();return}
    if(target&&!lab){
       const r=target.getBoundingClientRect();
       if(r.top<60||r.bottom>innerHeight-72)target.scrollIntoView({block:'center',inline:'nearest',behavior:'instant'});
    }
    if(!manual)record(key,t,index,'in_progress');
    get('header span').textContent=(index+1)+' / '+t.steps.length;
    get('progress').max=t.steps.length;get('progress').value=index+1;
    box.dataset.pose=s.pose||'welcome';box.dataset.animation=s.animation||'idle';
    say.textContent=s.text;say.scrollTop=0;
    skip.hidden=!t.skip&&!manual;skip.textContent=manual&&!story?'Cerrar':'Omitir';
    go.textContent=index+1<t.steps.length?'Adelantar':'Cerrar';
    frame.classList.toggle('gt-tappable',s.action==='continue');
    frame.onclick=s.action==='continue'?next:null;
    locate();layout();speak();go.focus({preventScroll:true});
 }
 root.addEventListener('keydown',e=>e.stopPropagation());
 root.oncancel=e=>{e.preventDefault();if(manual||t.skip)end(true)};
 skip.onclick=()=>end(true);go.onclick=next;replay.onclick=speak;
 window.addEventListener('resize',layout,opts);document.addEventListener('scroll',layout,{capture:true,...opts});
 document.addEventListener('visibilitychange',()=>{if(document.hidden)stop();else speak()},opts);
 window.addEventListener('pagehide',stop,opts);
 window.addEventListener('pageshow',e=>{if(e.persisted)speak()},opts);
 show();
 });
}
window.GuideLab={play};
if(!data||typeof HTMLDialogElement==='undefined'||!HTMLDialogElement.prototype.showModal)return;
const {actor,cast,tours,screen}=data;
const gates={salon:'summary',logros:'achievements',reclamar:'rewards',coleccion:'album',vitrina:'showcase',pase:'experience',tesoros:'treasures',forja:'forge',bolsa:'bag'};
function eligible(key,t){
 if(!t.auto||['nivel','ayudas'].includes(key))return false;
 if(gates[key]&&$('#ach-panel')?.dataset.guideTab!==gates[key])return false;
 if(key==='titulos'&&$('#ach-panel')?.dataset.guideSection!=='title')return false;
 if(['victoria','derrota'].includes(key)&&!find('dialog[open][data-guide-ready=true][data-guide-result='+key+'] .victory-actions'))return false;
 if(key==='mapa'&&!find('#saga-locate.is-away'))return false;
 if(key==='tesoros'&&!find('.vt-info'))return false;
 const el=find(t.steps[0].target);
 if(!el)return false;
 const modal=find('dialog[open],.game-hud-overlay.is-open,[role=dialog][aria-modal=true]:not([aria-hidden=true])');
 return !modal||modal.contains(el)||el.closest('dialog[open]')&&modal.contains(el.closest('dialog[open]'));
}
function run(key){
 const t=tours[key];t.auto=false;return play({key,t,actor,cast});
}
function check(){
 if(active||document.hidden||window.homeAlertsPending?.()||find('.th-show[open],.ec-invitation.visible')||document.body.classList.contains('campaign-teaching')||find('.dispatch[open],#modalGlobalOverlay,#adminMessageOverlay'))return;
 for(const [key,t] of Object.entries(tours))if(eligible(key,t)){run(key);return}
}
function schedule(){timer??=setTimeout(()=>{timer=null;check()},560)}
function help(){
 window.closeGameHudPanel('gameHudSettings');
 const menu=document.createElement('dialog');menu.className='gt-help';
 menu.innerHTML='<form method="dialog"><button aria-label="Cerrar">×</button></form><h2>Guías de '+cast.name+'</h2><p>Repasa a tu ritmo. Tu progreso se conserva.</p>';
 for(const here of [true,false]){
   const head=document.createElement('h3');head.textContent=here?'En esta pantalla':'Toda la aventura';menu.append(head);
   for(const [key,t] of Object.entries(tours))if(t.here===here){
      const b=document.createElement('button');b.textContent=t.name+'  ›';menu.append(b);
      b.onclick=()=>{menu.close();play({key,t,actor,cast,manual:true,context:here})};
   }
 }
 document.body.append(menu);menu.onclose=()=>menu.remove();menu.showModal();
}
const link=data.canReplay===true&&$('#gameHudSettings .game-release-link');
if(link){const button=document.createElement('button');button.className='game-release-link gt-help-link';button.textContent='Tutoriales de '+cast.name+'   ›';button.onclick=e=>{e.stopPropagation();help()};link.before(button)}
watching=new MutationObserver(changes=>{
 if(!active&&changes.some(c=>!c.target.closest?.('.car-tour,.gt-help')))schedule();
});
watching.observe(document.body,{subtree:true,childList:true,attributes:true,attributeFilter:['open','hidden','aria-hidden','data-guide-tab','data-guide-section','data-guide-ready']});
if(screen==='camino')$('#mapWrapper')?.addEventListener('scroll',schedule,{passive:true});
for(const alert of document.querySelectorAll('#adminMessageOverlay,#modalGlobalOverlay'))watching.observe(alert,{attributes:true,attributeFilter:['style','class']});
window.addEventListener('home-alerts-checked',schedule,{once:true});
schedule();
window.CaminoGuide={
 get pending(){return active||Object.entries(tours).some(([key,t])=>eligible(key,t))},
 async tip(g,anchor){
   const t=tours['stories_'+g.tip];
   if(!t||active)return false;
   const skip=await play({key:g.tip,t:{...t,steps:[{id:g.tip,text:g.text,src:g.audio}]},actor,cast,manual:true,story:true,context:false,anchor});
   await window.Stories.api({action:'guide',tip:g.tip,generation:g.generation,skip}).catch(()=>{});
   return true;
 },
 async aids(){if(!active&&tours.ayudas?.auto)await run('ayudas')},async first(){
 if(!tours.nivel?.auto)return;
 const area=$('#question-area'),loading=$('#loading-spinner'),answers=$('#options-container'),bar=$('#st-bar');
 try{
   area.classList.add('gt-practice');loading.style.display='none';area.style.display='flex';updateLivesDisplay();
   $('#q-reference').textContent='Génesis 1';$('#book-label').textContent='Génesis';
   $('#q-text').textContent='¿Qué nos enseña el relato de la creación?';
   for(const letter of 'ABCD'){
     const b=document.createElement('button');b.disabled=true;b.className='adventure-answer-btn';b.textContent='Opción '+letter;answers.append(b);
   }
   for(const [id,name] of Object.entries({half:'50/50',hint:'Pista',heart:'Vida',shield:'Escudo'})){
      if(!data.items[id])continue;
      const b=document.createElement('button'),img=new Image();b.className='st-tool';b.disabled=true;img.src=asset(data.items[id].icon);b.append(img,name);bar.append(b);
   }
   bar.hidden=!bar.children.length;
   window.dispatchEvent(new Event('adventure-ready'));
   await run('nivel');
 }finally{
   area.classList.remove('gt-practice');bar.hidden=true;bar.replaceChildren();answers.replaceChildren();area.style.display='none';loading.style.display='';
 }
}};
})();
