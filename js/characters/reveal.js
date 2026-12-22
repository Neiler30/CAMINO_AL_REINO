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
  return window.RewardShow.present({kind:'character',name:c.name,cast:[c.id],asset:c.assets.portrait},{characters:[c],owner:element.closest('dialog')});
 }
 return {prepare,paint,badge,reveal};
})();
