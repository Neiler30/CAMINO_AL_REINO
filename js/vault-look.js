(()=>{
'use strict';
const {base,token,lookSelf}=document.currentScript.dataset;
const cache=new Map(),pending=new Set(),frames=new WeakMap();
function decorate(el,d){
 if(!el||!el.isConnected)return;
 frames.get(el)?.();
 if(d.title)el.title=d.title;
 if(!d.frame)return;
 const mini=el.hasAttribute('data-mini'),wrap=mini?el:el.parentElement;
 if(getComputedStyle(wrap).position==='static')wrap.style.position='relative';
 const layer=document.createElement('wt-frame');layer.setAttribute('aria-hidden','true');
 layer.style.backgroundImage=`url("${base}${d.frame}")`+(mini?`,url("${base}${d.portrait}")`:'');
 if(mini)layer.className='mini';
 wrap.append(layer);
 const resize=new ResizeObserver(()=>{
  if(mini)return;
  const size=el.offsetWidth*1.27;
  Object.assign(layer.style,{width:size+'px',height:size+'px',left:el.offsetLeft+(el.offsetWidth-size)/2+'px',top:el.offsetTop+(el.offsetHeight-size)/2+'px'});
 });
 resize.observe(el);frames.set(el,()=>{resize.disconnect();layer.remove()});
}
function self(d){
 const hud=document.querySelector('.game-hud-player');if(!hud)return;
 decorate(hud.querySelector('img'),d);
 const line=hud.querySelector('.wt-level');if(!line)return;
 line.querySelector('em')?.remove();
 if(!line.querySelector('b')){
  const label=document.createElement('b');label.textContent=line.textContent;line.replaceChildren(label);
 }
 if(d.title){
  const tag=document.createElement('em');tag.textContent=d.title;line.append(tag);
  line.title=d.title;hud.setAttribute('aria-description',d.title);
 }
 line.classList.toggle('titled',!!d.title);
}
const me=JSON.parse(lookSelf);
window.RealmLook={effect:me.effect,refresh(d){
 self({frame:d.items[d.equipment.frame]?.asset,title:d.wallet.title});
 this.effect=d.equipment.effect;
}};
self(me);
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
