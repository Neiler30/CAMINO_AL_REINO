// Shared by the selector and the Hall. Only start audio on a claim gesture.
window.CompanionFX=(()=>{
 const root=new URL('../../',document.currentScript.src);
 function badge(element,c,caption=c.tier.name){
  paint(element,c);
  const emblem=new Image(32,32);
  emblem.className='tier-emblem';emblem.alt='';emblem.title=c.tier.motif;
  emblem.src=new URL(c.tier.icon,root).href;
  element.replaceChildren(emblem,document.createTextNode(caption));
  return element;
 }
 function prepare(){window.audio?.prepareSound('reward');}
 function paint(element,c){
  element.style.setProperty('--edge',c.tier.color);
  element.style.setProperty('--ink',c.tier.ink);
  element.dataset.tier=c.rarity;
 }
 function reveal(element,c){
  paint(element,c);
  const notes={common:1,uncommon:2,rare:3,epic:4,legendary:6}[c.rarity]||1;
  const duration=matchMedia('(prefers-reduced-motion:reduce)').matches?550:540+notes*175;
  const layer=document.createElement('div');
  layer.className='companion-reveal';layer.style.setProperty('--duration',duration+'ms');
  layer.role='status';badge(layer,c,c.tier.name+' · ¡'+c.name+' se une a tu colección!');
  element.append(layer);
  if(notes>=4)for(let i=0;i<notes*2;i++){
   const spark=document.createElement('i');spark.textContent='✦';spark.ariaHidden='true';
   spark.style.setProperty('--turn',i*180/notes+'deg');layer.append(spark);
  }
  window.audio?.playSound('reward');
  return new Promise(resolve=>setTimeout(()=>{layer.remove();resolve()},duration));
 }
 return {prepare,paint,badge,reveal};
})();
