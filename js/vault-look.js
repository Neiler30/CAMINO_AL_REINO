(()=>{
'use strict';
const {base,token,lookSelf}=document.currentScript.dataset;
window.RealmRibbon=paint;
window.RealmEffect=showEffect;
// Una capa detrás del compañero. Compartida por vestidor, perfil, victoria y estudio.
function showEffect(host,p,reduced=false){
 if(!host)return;
 host.querySelector(':scope > .look-fx')?.remove();
 if(!p?.motion||!p.asset)return;
 const layer=document.createElement('span');
 layer.className='look-fx';
 layer.dataset.motion=p.motion;
 layer.setAttribute('aria-hidden','true');
 if(reduced)layer.classList.add('still');
 const src=p.asset.startsWith('blob:')?p.asset:base+p.asset;
 layer.style.setProperty('--fx-art','url("'+new URL(src,document.baseURI).href+'")');
 // Distribuir por los costados y la parte superior, sin tapar el rostro.
 const points=[[12,18],[85,44],[30,8],[13,71],[90,14],[75,78],[10,42],[66,8],[90,62],[25,55]];
 points.forEach(([x,y],n)=>{
  const mote=document.createElement('i');
  mote.style.left=x+'%';mote.style.top=y+'%';
  mote.style.setProperty('--delay',String(-(n*3%10)/10));
  mote.style.setProperty('--size',(n%3===0?13:n%3===1?10:8)+'cqmin');
  mote.style.setProperty('--dx',(x-50)+'cqw');
  mote.style.setProperty('--dy',(y-50)+'cqh');
  layer.append(mote);
 });
 host.prepend(layer);
}
if(!lookSelf)return;
const cache=new Map(),pending=new Set(),frames=new WeakMap();
function decorate(el,d){
 if(!el||!el.isConnected)return;
 frames.get(el)?.();
 if(d.title)el.title=d.title;
 el.classList.toggle('wt-framed',!!d.frame);
 if(!d.frame)return;
 const mini=el.hasAttribute('data-mini'),wrap=mini?el:el.parentElement;
 if(getComputedStyle(wrap).position==='static')wrap.style.position='relative';
 const layer=document.createElement('wt-frame');layer.setAttribute('aria-hidden','true');
 layer.style.backgroundImage=`url("${base}${d.frame}")`+(mini?`,url("${base}${d.portrait}")`:'');
 if(mini){layer.className='mini';wrap.append(layer);frames.set(el,()=>layer.remove());return;}
 wrap.append(layer);
 const resize=new ResizeObserver(()=>{
  const size=el.offsetWidth*(el.closest('.game-hud-player')?1.34:1.12);
  Object.assign(layer.style,{width:size+'px',height:size+'px',left:el.offsetLeft+(el.offsetWidth-size)/2+'px',top:el.offsetTop+(el.offsetHeight-size)/2+'px'});
 });
 resize.observe(el);resize.observe(wrap);frames.set(el,()=>{resize.disconnect();layer.remove()});
}
function self(d){
 const hud=document.querySelector('.game-hud-player');if(!hud)return;
 const bar=hud.closest('.game-shared-top');
 if(bar){
  bar.classList.toggle('look-hud',!!d.backdrop);
  if(d.backdrop)bar.style.setProperty('--look-land','url("'+new URL(base+d.backdrop,document.baseURI).href+'")');
  else bar.style.removeProperty('--look-land');
 }
 hud.classList.toggle('with-frame',!!d.frame);
 decorate(hud.querySelector('img'),d);
 const line=hud.querySelector('.wt-level');if(!line)return;
 line.querySelector('em')?.remove();
 if(!line.querySelector('b')){
  const label=document.createElement('b');label.textContent=line.textContent;line.replaceChildren(label);
 }
 if(d.title){
  const tag=document.createElement('em');paint(tag,d.banner||{name:d.title});line.append(tag);
  line.title=tag.textContent;hud.setAttribute('aria-description',tag.textContent);
 }
 if(!d.title){line.removeAttribute('title');hud.removeAttribute('aria-description')}
 line.classList.toggle('titled',!!d.title);
}
// Solo para bases vacías y títulos personalizados sin inscripción.
function compose(canvas,img,p,hud){
 const w=canvas.width=600,h=canvas.height=142,g=canvas.getContext('2d');
 g.drawImage(img,0,0,w,h);
 // El HUD es más ancho y bajo que la imagen exportable. Compensar la altura de las letras.
 if(hud){g.translate(0,h/2);g.scale(1,1.22);g.translate(0,-h/2)}
 g.textAlign='center';g.textBaseline='middle';g.lineJoin='round';
 const family=({serif:'Georgia,serif',bold:'Arial,sans-serif',round:'"Trebuchet MS",system-ui,sans-serif'})[p.font]||'system-ui';
 const words=p.name.trim().split(/\s+/);
 let lines=[p.name],size=45;
 g.font='900 '+size+'px '+family;
 const width=s=>g.measureText(s).width;
 if(width(p.name)>w*.82&&words.length>1){
  let best=Infinity;
  for(let i=1;i<words.length;i++){
   const pair=[words.slice(0,i).join(' '),words.slice(i).join(' ')];
   const score=Math.max(...pair.map(width));
   if(score<best){best=score;lines=pair}
  }
 }
 size=Math.floor(Math.min(lines.length===2?40:45,size*(w*.69)/Math.max(1,...lines.map(width))));
 g.font='900 '+size+'px '+family;
 g.strokeStyle='#2d170e';g.lineWidth=Math.max(2,size*.11);g.fillStyle=p.ink||'#fff6cb';
 lines.forEach((s,i)=>{
  const y=h*.51+(i-(lines.length-1)/2)*size*1.04;
  g.shadowBlur=6;g.shadowColor='#2b130a';g.shadowOffsetY=4;g.strokeText(s,w/2,y);
  g.shadowBlur=0;g.shadowOffsetY=0;g.fillText(s,w/2,y);
 });
}
function paint(el,p){
 el.textContent='';el.classList.add('look-ribbon');
 const src=p.asset?.startsWith('blob:')?p.asset:base+(p.asset||'');
 el.style.backgroundImage=p.asset?'url("'+src+'")':'';
 el.style.backgroundSize=p.lettered?'contain':'';
 el.style.color=p.ink||'#fff6cb';el.dataset.font=p.font||'round';
 const label=document.createElement('u');label.textContent=p.name;
 label.style.fontSize=(p.name.length>17?'clamp(9px,6.6cqw,14px)':p.name.length>12?'clamp(9px,7.6cqw,15px)':'clamp(10px,9cqw,18px)');
 el.append(label);el.title=p.name;
 if(!p.asset)return;
 if(p.lettered){
  label.classList.add('look-caption');
  return;
 }
 const img=new Image();
 img.onload=()=>{
  if(label.parentNode!==el)return;
  const canvas=document.createElement('canvas');
  compose(canvas,img,p,!!el.closest('.wt-level'));canvas.setAttribute('aria-hidden','true');
  el.style.backgroundImage='none';label.classList.add('look-caption');el.append(canvas);
 };
 img.src=src;
}
const me=JSON.parse(lookSelf);
const profile=document.querySelector('[data-profile-look]');
function profileLook(d){
 if(!profile)return;
 showEffect(profile.querySelector('.profile-character-stage'),d.effectArt);
 const title=profile.querySelector('.profile-equipped-title');
 title.hidden=!d.title;if(d.title)paint(title,d.banner||{name:d.title});
 const frame=profile.querySelector('.wt-profile-frame');frame.hidden=!d.frame;
 frame.parentElement.classList.toggle('has-frame',!!d.frame);
 const ring=frame.lastElementChild;
 if(d.frame)ring.src=base+d.frame;else ring.removeAttribute('src');
 profile.classList.toggle('look-landscape',!!d.backdrop);
 if(d.backdrop)profile.style.setProperty('--profile-bg','url("'+new URL(base+d.backdrop,document.baseURI).href+'")');
 else profile.style.removeProperty('--profile-bg');
}
if(profile)profileLook(JSON.parse(profile.dataset.profileLook));
window.RealmLook={paint,showEffect,effectArt:me.effectArt,title(p){me.title=p?.name||'';me.banner=p;self(me)},stars:me.stars,effect:me.effect,refresh(d){
 const look={effectArt:d.items[d.equipment.effect],frame:d.items[d.equipment.frame]?.asset,title:d.wallet.title,banner:d.items[d.equipment.title],backdrop:d.items[d.equipment.backdrop]?.asset};
 Object.assign(me,look);self(look);if(document.querySelector('#wt-look'))profileLook(look);
 this.stars=d.items[d.equipment.stars]?.asset;
 this.effect=d.equipment.effect;this.effectArt=look.effectArt;
}};
self(me);
if(me.grants?.length)document.addEventListener('DOMContentLoaded',()=>{
 if(!window.RewardShow)return;
 for(const {op,code,appearance:p,revision} of me.grants){
  window.RewardShow.present({id:'gift-'+op,kind:p.kind,look:code,appearance:p,revision,avatar:me.portrait,
   name:p.name,asset:p.asset,description:p.desc,player:document.querySelector('.game-hud-player strong')?.textContent,
   rarity:['common','uncommon','rare','epic','legendary'][p.family]}).then(()=>
    fetch(base+'php/api/vault.php',{method:'POST',keepalive:true,
     headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify({action:'seen',op})}).catch(()=>{}));
 }
},{once:true});
window.addEventListener('reward:equipped',e=>{if(e.detail.look||e.detail.title)window.dispatchEvent(new Event('look:sync'))});
let scheduled=false;
async function resolve(){
 scheduled=false;
 const nodes=[...pending];pending.clear();
 const ids=[...new Set(nodes.map(n=>n.dataset.look).filter(id=>!cache.has(id)))];
 try{
  for(let i=0;i<ids.length;i+=60){
   const r=await fetch(base+'php/api/vault.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify({action:'looks',ids:ids.slice(i,i+60)})});
   if(r.ok)Object.entries(await r.json()).forEach(([id,d])=>cache.set(id,d));
  }
  nodes.forEach(el=>decorate(el,cache.get(el.dataset.look)||{}));
 }catch{}
}
function scan(root){
 if(root.nodeType!==1)return;
 if(root.dataset.look)pending.add(root);
 root.querySelectorAll('[data-look]').forEach(el=>{if(el.dataset.look)pending.add(el)});
 if(pending.size&&!scheduled){scheduled=true;requestAnimationFrame(resolve)}
}
scan(document.body);
new MutationObserver(events=>events.forEach(e=>e.addedNodes.forEach(scan))).observe(document.body,{childList:true,subtree:true});
})();
