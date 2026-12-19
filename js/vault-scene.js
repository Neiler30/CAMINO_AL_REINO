(()=>{
'use strict';
const base=document.currentScript.dataset.base||'',art=base+'imgs/mobile/vault/',src=id=>art+id+'.webp';
const tiers=['common','uncommon','rare','epic','legendary'],colors=['#adeb4b','#59ccff','#ffbd29','#e885ff','#56fff6'];
let ctx;
function unlock(){
 try{ctx??=window.audio?.context()||new (window.AudioContext||window.webkitAudioContext)();ctx.resume().catch(()=>{})}catch{}
}
document.addEventListener('pointerdown',unlock,{once:true});
function sound(event,files={},tone=0){
 window.dispatchEvent(new CustomEvent('realm:audio',{detail:{name:'treasure.'+event}}));
 if(localStorage.getItem('soundEnabled')==='false'||document.hidden)return;
 const vol=window.audio?1:Math.min(1,Math.max(0,Number(localStorage.getItem('soundVolume')??0.65)));
 if(files[event]){
  const a=new Audio(base+files[event]);if(window.audio)window.audio.mixMedia(a,'sound');else a.volume=vol;a.play().catch(()=>{});return;
 }
 if(!ctx||!vol||ctx.state!=='running')return;
 const notes=({hallEnter:[390,523],smithEnter:[196,294],hallAir:[],smithAir:[],pedestal:[698],materialize:[523,784],chest:[392],key:[587],insert:[188],turn:[240,280],unlock:[330,660],shake:[118],forge:[220,440],gather:[330,494],form:[554],obtain:[440,659,880],fly:[988],reveal:[659,988],benefit:[330,494,659,830],character:[440,554,659,880],update:[880]})[event]||[262,330,392,523,659,784,1047].slice(0,3+tone);
 notes.forEach((f,i)=>{
  const o=ctx.createOscillator(),g=ctx.createGain(),t=ctx.currentTime+i*.083;
  o.frequency.value=f;o.type=f<300?'triangle':'sine';g.gain.setValueAtTime(0,t);g.gain.linearRampToValueAtTime(.11*vol,t+.012);g.gain.exponentialRampToValueAtTime(.0001,t+(f<300?.12:.44));o.connect(g).connect(window.audio?.output("sound")||ctx.destination);o.start(t);o.stop(t+.48);
 });
}

// Coordinates in local image space (percent). Keep paired sprites on the very same canvas.
const anchors=Array.from({length:5},(_,i)=>({
 tipX:[77,79,76,73,77][i],tipY:[94,91,92,93,95][i],lockX:50,
 lockY:[63,66,62,62,65][i],hinge:[56.97,60.7,54.93,54.93,59.15][i],pivotX:50,pivotY:100,
 pedestal:69,anvil:65,burstX:50,burstY:49
}));
const reduced=()=>matchMedia('(prefers-reduced-motion: reduce)').matches;
const lite=()=>navigator.deviceMemory<=4||navigator.hardwareConcurrency<=4;
const safe=s=>String(s).replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;');
function air(forge){
 return `<div class="vt-air" aria-hidden="true"><i></i>${forge?'<em></em>':'<span></span><span></span>'}${Array.from({length:lite()?5:12},(_,n)=>`<b style="left:${n*37%99}%;top:${(forge?56:21)+n*43%41}%;animation-delay:-${n*.74}s"></b>`).join('')}</div>`;
}
function world(forge,f,families,bag,artIndex,cal=anchors[f]){
 const positions=forge?[[11,55,20],[28,40,17],[50,32,16],[72,40,17],[89,55,20]]:[[11,55,21],[29,42,18],[50,34,16],[71,42,18],[89,55,21]];
 return `<div class="vt-world ${forge?'smith':'vt-hall'}" style="--aura:${colors[f]};--floor:${forge?cal.anvil:cal.pedestal}%">
 ${air(forge)}<div class="vt-pool"></div>${families.map((family,i)=>{
 const [x,y,w]=positions[i],active=i===f;
 return `<span class="vt-plinth ${active?'empty':''}" style="--x:${x}%;--y:${y}%;--size:${w}%;--gem:${colors[i]}">${forge?`<b>${bag['key'+i]||0}</b>`:''}</span>
 <button type="button" data-va="family" data-id="${i}" aria-label="${forge?'Llave':'Cofre'} · ${safe(family.key)}" aria-pressed="${active}" class="vt-piece ${active?'front':''}" style="--x:${x}%;--y:${y}%;--size:${w}%;--delay:${-1.6*i}s;--gem:${colors[i]}"><img draggable="false" alt="" src="${src((forge?'key':'chest')+(active?artIndex:family.art))}"></button>`
 }).join('')}</div>`;
}
// Move the same nodes between positions. An interrupted flight starts from its current coordinates.
function select(world,f,files,artIndex,cal=anchors[f]){
 const forge=world.classList.contains('smith'),nodes=[...world.querySelectorAll('.vt-piece')];
 const rects=nodes.map(el=>el.getBoundingClientRect());
 world.style.setProperty('--aura',colors[f]);world.style.setProperty('--floor',(forge?cal.anvil:cal.pedestal)+'%');
 sound(forge?'key':'chest',files);
 nodes.forEach((el,i)=>{
  const active=i===f,was=el.classList.contains('front');
  if(!active&&!was)return;
  el.getAnimations().forEach(a=>a.cancel());
  el.classList.toggle('front',active);el.setAttribute('aria-pressed',active);
  el.previousElementSibling.classList.toggle('empty',active);
  if(active)el.firstElementChild.src=src((forge?'key':'chest')+artIndex);
  if(reduced())return;
  const b=el.getBoundingClientRect(),a=rects[i],dx=a.left+a.width/2-b.left-b.width/2,dy=a.bottom-b.bottom,s=a.width/b.width;
  const move=el.animate([{transform:`translate(${dx}px,${dy}px) scale(${s})`},{transform:`translate(${dx*.67}px,${dy*.67-22}px) scale(${s*.7+.3})`,filter:'brightness(1.25)',offset:.33},{transform:'none'}],{duration:active?580:390,easing:'cubic-bezier(.22,.66,.27,1)'});
  if(active)move.onfinish=()=>{if(el.isConnected)sound('pedestal',files)};
 });
}
function box(i,a=anchors[i]){
 return `<div class="wt-chest" style="--cut:${a.hinge}%;--pivot:${a.pivotX}% ${a.pivotY}%;aspect-ratio:${['440/402','456/402','492/426','486/426','508/519'][i]}">
 <img class="wt-lid" src="${src('lid'+i)}" alt=""><div class="vt-inside"></div><div class="wt-light"></div><img class="wt-foot" src="${src('base'+i)}" alt=""><span class="vt-pin" style="left:${a.lockX}%;top:${a.lockY}%"></span></div>`;
}
function sparks(n){
 return Array.from({length:lite()?8:n},(_,i)=>`<i style="--ang:${i*137}deg;--dist:${65+(i*39)%102}px;--delay:${i%6*.052}s"></i>`).join('');
}
function play(host,receipt,files,rewards=[],target=null,speed=1,opts={}){
 const {action,art:i,motion:m,keyArt:k}=receipt,forge=action==='forge',legend=m===4;
 const a=opts.cal||{...anchors[i],tipX:anchors[k].tipX,tipY:anchors[k].tipY};
 const scene=document.createElement(opts.lab?'div':'dialog');
 scene.className=`wt-scene ${forge?'forging':'opening'} tier${m} ${legend?'royal':''}`;
 scene.style.cssText=`--aura:${colors[m]};--floor:${forge?a.anvil:a.pedestal}%;--tx:${a.tipX}%;--ty:${a.tipY}%;--speed:${speed}`;
 scene.innerHTML=`<div class="wt-stage"><div class="vt-camera"><div class="vt-room ${forge?'smith':'vt-hall'}">${air(forge)}<div class="wt-rays"></div>${forge?'':box(i,a)}<div class="vt-keypin"><img class="vt-metal" src="${src('key'+k)}" alt=""></div><div class="wt-sparks" style="left:${a.burstX}%;top:${a.burstY}%">${forge?sparks(10+m*6):''}</div></div></div><strong aria-live="polite"></strong><div class="wt-loot"></div><button class="wt-skip">Omitir ›</button></div>`;
 const $=s=>scene.querySelector(s),label=$('strong'),loot=$('.wt-loot'),key=$('.vt-metal'),room=$('.vt-room');
 host.append(scene);scene.showModal?.();
 function place(){
  if(forge)return;
  const pin=$('.vt-pin'),chest=$('.wt-chest');
  $('.vt-keypin').style.cssText=`left:${chest.offsetLeft-chest.offsetWidth/2+pin.offsetLeft}px;top:${chest.offsetTop+pin.offsetTop}px`;
 }
 const observer=new ResizeObserver(place);observer.observe(room);place();
 let ended=false,paused=false,clock=0,prev,finish,frame;
 const promise=new Promise(resolve=>finish=resolve),steps=[];
 function step(t,cls,event,fn){steps.push([t,()=>{
  if(cls)scene.classList.add(cls);opts.onStep?.(cls||event);
  if(forge && cls==='shine')window.audio?.stopSound('forge',.45);
  if(event && (files?.[event] || !window.audio))sound(event,files,m);
  else if(forge && cls==='prepare')window.audio?.playSound('forge');
  else if(cls==='shine')window.audio?.playSound('reward');
  else if(event && !forge)sound(event,files,m);
  fn?.();
 }])}
 function fly(img,node){
  if(!node||!img||!node.isConnected)return;
  const p=img.getBoundingClientRect(),b=node.getBoundingClientRect();
  img.animate([{translate:'0 0',scale:1},{translate:`${b.left+b.width/2-p.left-p.width/2}px ${b.top+b.height/2-p.top-p.height/2}px`,scale:.12,opacity:.2}],{duration:440/speed,fill:'forwards',easing:'ease-in'});
 }
 let duration;
 if(forge){
  step(0,'prepare','forge');step(100,'gather','gather');step(550,'form','form');
  step(1010,'solid','materialize');
  step(1490,'shine',receipt.sound||'obtain',()=>label.textContent=receipt.name+' ×'+receipt.amount);
  step(2260+m*155,'deliver','fly',()=>fly(key,target));duration=2790+m*155;
 }else{
  const t=830;
  step(0,'prepare');step(30,'present','key');step(245,'approach');step(545,'insert','insert');
  step(670,'unlocked','unlock');
  step(t,'shine',receipt.sound||tiers[m],()=>label.textContent=receipt.name);
  let next=t+315;
  rewards.forEach(p=>{
   const special=p.special||['character','benefit','frame','title','effect','backdrop'].includes(p.kind);
   step(next,'reveal',['character','benefit'].includes(p.kind)?p.kind:'reveal',()=>{
    const icon=new Image();icon.src=base+p.asset;icon.alt=p.name;
    if(special)icon.className='vt-special';
    loot.append(icon);label.textContent=p.name+' ×'+p.qty;
   });
   next+=special?1210:legend?465:m>=2?320:245;
  });
  duration=next+990;
  step(duration-510,'deliver','update',()=>[...loot.children].forEach((img,j)=>fly(img,rewards[j]?.target||target)));
 }
 function stop(){
  if(ended)return;ended=true;observer.disconnect();cancelAnimationFrame(frame);
  if(forge && scene.classList.contains('prepare'))window.audio?.stopSound('forge',.12);
  if(scene.isConnected&&window.audio){
   if(!scene.classList.contains('shine'))window.audio.playSound('reward');
   if(['points','xp','sabiduria'].some(k=>receipt.rewards?.[k]>0))window.audio.playSound('wallet');
  }
  scene.close?.();scene.remove();finish();
 }
 function run(now){
  if(ended||!scene.isConnected)return stop();
  if(!paused&&!document.hidden){
   clock+=Math.min(now-(prev??now),300)*speed;
   while(steps.length&&clock>=steps[0][0])steps.shift()[1]();
  }
  prev=now;
  if(clock>=duration)stop();else frame=requestAnimationFrame(run);
 }
 function sync(){scene.getAnimations({subtree:true}).forEach(anim=>paused||document.hidden?anim.pause():anim.play())}
 document.addEventListener('visibilitychange',sync);
 promise.then(()=>document.removeEventListener('visibilitychange',sync));
 $('.wt-skip').onclick=stop;scene.oncancel=ev=>{ev.preventDefault();stop()};
 const preload=[...scene.querySelectorAll('img'),...[src(forge?'smith2':'hall2'),...rewards.map(p=>base+p.asset)].map(url=>{const img=new Image();img.src=url;return img})];
 if(reduced()){
  if(forge && window.audio && !files?.forge){
   window.audio.playSound('forge',{volume:.6,duration:.75});
  }
  stop();
 }
 else Promise.race([Promise.allSettled(preload.map(im=>im.decode())),new Promise(r=>setTimeout(r,1800))]).then(()=>{if(!ended){place();frame=requestAnimationFrame(run)}});
 return {promise,stop,pause(){paused=!paused;sync();return paused}};
}
window.VaultScene={play,sound,box,colors,src,world,select,anchors};
})();