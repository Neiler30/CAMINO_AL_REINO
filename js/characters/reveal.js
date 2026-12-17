// Shared by the selector and the Hall. Only start audio on a claim gesture.
window.CompanionFX=(()=>{
 const root=new URL('../../',document.currentScript.src);
 let context;
 function badge(element,c,caption=c.tier.name){
  paint(element,c);
  const emblem=new Image(32,32);
  emblem.className='tier-emblem';emblem.alt='';emblem.title=c.tier.motif;
  emblem.src=new URL(c.tier.icon,root).href;
  element.replaceChildren(emblem,document.createTextNode(caption));
  return element;
 }
 function prepare(){
  if(localStorage.getItem('soundEnabled')==='false'||!window.AudioContext)return;
  try{context??=new AudioContext();context.resume().catch(()=>{});}catch{}
 }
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
  if(context?.state==='running'&&localStorage.getItem('soundEnabled')!=='false'){
   [523,659,784,988,1047,1568].slice(0,notes).forEach((hz,i)=>{
    const osc=context.createOscillator(),gain=context.createGain(),t=context.currentTime+i*.095;
    osc.frequency.value=hz;gain.gain.setValueAtTime(0,t);gain.gain.linearRampToValueAtTime(.045,t+.02);
    gain.gain.exponentialRampToValueAtTime(.0001,t+.53);
    osc.connect(gain).connect(context.destination);osc.start(t);osc.stop(t+.55);
   });
  }
  return new Promise(resolve=>setTimeout(()=>{layer.remove();resolve()},duration));
 }
 return {prepare,paint,badge,reveal};
})();
