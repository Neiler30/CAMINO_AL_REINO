(()=>{
'use strict';
const dlg=document.querySelector('#wt-look');
if(!dlg)return;
const host=dlg.firstElementChild;
const kinds={frame:'Marcos',title:'Títulos',backdrop:'Fondos',stars:'Estrellas',effect:'Efectos'};
const rarity=['Común','Poco común','Raro','Épico','Legendario'];
const colors=['#a7d3eb','#7bf3a2','#69ceff','#dda0ff','#ffce4f'];
const token=document.querySelector('[name=story-token]').content;
const esc=v=>String(v??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const pic=(src,cls='',lazy=false)=>'<img alt="" class="'+cls+'" decoding="async" '+(lazy?'loading="lazy" ':'')+'src="'+esc(src)+'">';
const button=(a,t,cls='')=>'<button type="button" data-action="'+a+'" class="'+cls+'">'+t+'</button>';
let lazy,winPreview=false,previewKey='';
let state,category='frame',mode='all',tier='',selected='',busy=false,seq=0;
const $=q=>host.querySelector(q);
async function api(input){
 const r=await fetch('php/api/vault.php',{method:'POST',headers:{'X-CSRF-Token':token,'Content-Type':'application/json'},body:JSON.stringify({...input,wardrobe:true})});
 const data=await r.json();if(!r.ok)throw Error(data.error);return data;
}
function shell(){
 host.innerHTML=`<header><div><small>COLECCIÓN PERSONAL</small><h2>Mi apariencia</h2></div>${button('close','<span aria-hidden="true">×</span>','al-close')}</header>
 <div class="al-scene"></div>
 <section class="al-options">
 <nav aria-label="Categorías">${Object.entries(kinds).map(([k,n])=>`<button data-tab="${k}">${n}</button>`).join('')}</nav>
 <div class="al-filters"><select aria-label="Estado u origen"><optgroup label="Estado">${Object.entries({all:'Todos',own:'Obtenidos',locked:'No obtenidos',equipped:'Equipados',new:'Recientes',claim:'Por recibir'}).map(([k,n])=>`<option value="${k}">${n}</option>`).join('')}</optgroup><optgroup label="Cómo conseguirlo"><option value="pass">Pase del Reino</option><option value="vault">Cofres</option><option value="goals">Metas</option><option value="awards">Logros</option><option value="gratitude">Edición limitada</option></optgroup></select><select aria-label="Rareza"><option value="">Toda rareza</option>${rarity.map((n,i)=>`<option value="${i}">${n}</option>`).join('')}</select><b></b></div>
 <div class="al-grid"></div></section>
 <section class="al-info" hidden></section>
 <footer><span role="status"></span>${button('info','Detalles')}${button('reset','Restaurar apariencia')}</footer>`;
 $('.al-close').setAttribute('aria-label','Cerrar colección');
 $('.al-filters select').value=mode;$('.al-filters select+select').value=tier;
}
function scene(key=''){
 previewKey=key;
 const w=state.wallet,e={...state.equipment},p=state.items[key];
 if(p)e[p.kind]=key;
 const item=k=>state.items[e[k]];
 const frame=item('frame'),title=item('title'),bg=item('backdrop'),stars=item('stars');
 const stage=$('.al-scene'),effects=category==='effect',win=effects&&winPreview;
 const effect=item('effect');
 stage.classList.toggle('al-demo',effects);
 stage.classList.remove('al-celebrate');
 stage.innerHTML=`${pic(win?'imgs/mobile/characters/garden-v1.webp':bg?.asset||'imgs/mobile/characters/garden-v1.webp','al-land')}${pic(state.hero,'al-hero')}
 <div class="al-identity"><div class="al-avatar">${pic(state.portrait)}${frame?pic(frame.asset):''}</div>
 <div><strong>${esc(w.username)}</strong><small>Nivel ${Number(w.level)}</small></div></div>
 <div class="al-banner"></div><div class="al-score-preview" aria-label="Estrellas de victoria">${[0,1,2].map(()=>pic(stars?.asset||'imgs/mobile/victory/star-v1.webp')).join('')}</div>
 <small class="al-mode" role="status">${p?'VISTA PREVIA':'TU PERFIL'}</small>`;
 if(bg){
  $('.al-identity').classList.add('look-hud');
  $('.al-identity').style.setProperty('--look-land','url("'+new URL(bg.asset,document.baseURI).href+'")');
 }
 if(title)RealmLook.paint($('.al-banner'),title);
 if(effects){
  const preview=document.createElement('div');preview.className='al-demo-copy';
  preview.innerHTML='<small>'+(win?'Victoria de campaña':'Perfil del jugador')+'</small>'+
   '<strong>'+esc(effect?.name||'Sin efecto')+'</strong>'+
   button('switch-demo',win?'Ver perfil':'Ver victoria');
  if(win)preview.prepend($('.al-score-preview'));
  stage.append(preview);
  $('.al-mode').textContent=p&&!equipped(key)?'VISTA PREVIA':effect?'EQUIPADO':'SIN EFECTO';
 }
 RealmLook.showEffect(stage,effect);
}
function recent(id){return !!state.owned[id]&&Date.parse(state.today.replace(' ','T'))-Date.parse(state.owned[id].replace(' ','T'))<604800000}
const equipped=id=>state.equipment[state.items[id].kind]===id;
const can=id=>!!state.conditions[id]?.canClaim;
function label(id){if(!state.owned[id]&&state.items[id].limited)return state.conditions[id]?.status==='closed'?'Finalizado':'Exclusivo';return equipped(id)?'✓ Equipado':can(id)?'Recibir':recent(id)?'Nuevo':state.owned[id]?'Obtenido':'Bloqueado'}
function actionName(id){return (equipped(id)?'Desequipar ':can(id)?'Recibir y equipar ':state.owned[id]?'Equipar ':'Probar ')+state.items[id].name}
function grid(keep=false){
 const ids=Object.keys(state.items).filter(id=>state.items[id].kind===category);
 const list=ids.filter(id=>{
  const {family,goal}=state.items[id];
  if(tier&&+tier!==family)return false;
  if(mode==='goals')return ['levels','perfect','wisdom','clan','rank','chest','event'].includes(goal);
  if(mode==='awards')return ['achievement','legacy','trophy'].includes(goal);
  if(['pass','vault','gratitude'].includes(mode))return goal===mode;
  return ({all:true,own:state.owned[id],locked:!state.owned[id],equipped:equipped(id),new:recent(id),claim:can(id)})[mode];
 });
 const old=$('.al-grid'),scroll=keep?old.scrollTop:0;
 const order=keep?new Map([...old.children].map((b,i)=>[b.dataset.piece,i])):new Map();
 if(keep)list.sort((a,b)=>(order.get(a)??999)-(order.get(b)??999));
 else list.sort((a,b)=>Number(equipped(b))-Number(equipped(a))||Number(can(b))-Number(can(a))||Number(recent(b))-Number(recent(a))||state.items[a].family-state.items[b].family);
 for(const tab of host.querySelectorAll('[data-tab]')){
  tab.setAttribute('aria-pressed',tab.dataset.tab===category);
  tab.classList.toggle('al-ready',Object.keys(state.conditions).some(id=>can(id)&&state.items[id]?.kind===tab.dataset.tab));
 }
 $('.al-filters b').textContent=ids.filter(id=>state.owned[id]).length+' / '+ids.length;
 lazy?.disconnect();
 const el=$('.al-grid');el.className='al-grid al-'+category;
 el.innerHTML=list.map(id=>{
  const p=state.items[id];
  return `<button data-piece="${id}" aria-pressed="${equipped(id)}" aria-label="${esc(actionName(id))}" style="--tier:${colors[p.family]}" class="${equipped(id)?'al-equipped':can(id)?'al-claim':''}">
   <small>${label(id)}</small><div class="al-art"></div>${p.kind==='title'?'':'<b>'+esc(p.name)+'</b>'}<em>${rarity[p.family]}</em>
   <span>${esc(state.conditions[id]?.hint||p.source)}</span></button>`
 }).join('')||'<p>Sin piezas con estos filtros.</p>';
 if(category==='effect'){
  const hint=document.createElement('p');hint.className='al-fx-hint';
  hint.textContent='Toca una pieza para verla alrededor del personaje. Se luce en tu perfil y al ganar un nivel.';
  el.prepend(hint);
 }
 const reveal=box=>{
  const item=state.items[box.parentElement.dataset.piece];
  if(!item)return;
  if(item.kind==='title'){
   const ribbon=document.createElement('div');RealmLook.paint(ribbon,item);box.append(ribbon);
  }else box.innerHTML=pic(item.asset,'',true);
 };
 if('IntersectionObserver' in window){
  const io=lazy=new IntersectionObserver(entries=>{
   for(const entry of entries)if(entry.isIntersecting&&entry.target.isConnected){
    io.unobserve(entry.target);reveal(entry.target);
   }
  },{root:el,rootMargin:'170px'});
  el.querySelectorAll('.al-art').forEach(box=>io.observe(box));
 }else el.querySelectorAll('.al-art').forEach(reveal);
 el.scrollTop=scroll;
}
function describe(id){
 const info=$('.al-info'),p=state.items[id];
 info.hidden=!p;
 if(!p)return;
 info.innerHTML=button('hide','×','al-hide')+'<b>'+esc(p.name)+'</b> · '+esc(rarity[p.family])+
  '<div>'+esc(p.desc)+(p.limited?' Disponible hasta el 25 de diciembre de 2026. '+(state.conditions[id]?.status==='closed'?'Este título ya no puede conseguirse.':state.conditions[id]?.status==='active'&&!state.owned[id]?'Confirma tu regalo en Inicio.':''):'')+'</div><small>'+esc(state.conditions[id]?.hint||p.source)+
  (state.owned[id]?' · '+esc(state.owned[id].slice(0,10).split('-').reverse().join('/')):'')+'</small>';
}
function notify(text=''){
 $('footer span').textContent='';
 if(text)$('.al-mode').textContent=text;
 $('[data-action=info]').hidden=!state.items[selected||state.equipment[category]];
}
function browse(){
 selected='';describe();grid();
 if(category==='effect'&&!state.equipment.effect){
  const sample=$('.al-grid [data-piece]');
  if(sample){selected=sample.dataset.piece;sample.classList.add('al-trying')}
 }
 scene(selected);notify();
}
function update(){
 // Mantener los nodos y la posición mientras se alternan piezas.
 if(mode==='claim'||mode==='equipped'||mode==='locked'){grid(true);return}
 for(const el of host.querySelectorAll('[data-piece]')){
  const key=el.dataset.piece;
  el.classList.toggle('al-equipped',equipped(key));
  el.classList.toggle('al-claim',can(key));
  el.classList.remove('al-trying');
  el.setAttribute('aria-pressed',equipped(key));
  el.setAttribute('aria-label',actionName(key));
  el.firstElementChild.textContent=label(key);
 }
 for(const tab of host.querySelectorAll('[data-tab]'))
  tab.classList.toggle('al-ready',Object.keys(state.conditions).some(key=>can(key)&&state.items[key]?.kind===tab.dataset.tab));
 const ids=Object.keys(state.items).filter(key=>state.items[key].kind===category);
 $('.al-filters b').textContent=ids.filter(key=>state.owned[key]).length+' / '+ids.length;
}
async function load(){
 const request=++seq;
 try{
  const data=await api({action:'view'});if(request!==seq)return;
  state=data;RealmLook.refresh(data);
  if(dlg.open){
   const q=new URLSearchParams(location.search),target=q.get('pieza');
   if(target&&state.items[target]){category=state.items[target].kind;mode='all'}
   else if(q.has('pendientes')){
    const ready=Object.keys(state.conditions).find(can);
    if(ready){category=state.items[ready].kind;mode='claim'}
   }
   shell();browse();
   if(target&&state.items[target]){
    const tile=[...host.querySelectorAll('[data-piece]')].find(b=>b.dataset.piece===target);
    tile?.scrollIntoView({block:'nearest'});tile?.focus({preventScroll:true});
   }
  }
 }catch(e){if(dlg.open){host.innerHTML='<p>'+esc(e.message)+'</p>'+button('close','Volver')}}
}
async function act(id){
 if(busy)return;
 const reset=id==='reset',claim=!reset&&can(id);
 if(reset&&!await GameDialog.confirm({title:'¿Restaurar apariencia?',message:'Volverás al diseño inicial. Conservarás las piezas y el personaje.',confirmText:'Restaurar'}))return;
 if(!reset&&!claim&&!state.owned[id]){
  selected=selected===id&&!$('.al-info').hidden?'':id;
  scene(selected);describe(selected);notify();
  for(const tile of host.querySelectorAll('[data-piece]'))tile.classList.toggle('al-trying',tile.dataset.piece===selected);
  return;
 }
 busy=true;seq++;host.setAttribute('aria-busy','true');
 const op=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
 try{
  const off=!reset&&equipped(id);
  state=await api({action:claim?'collect':'equip',code:id,op,revision:state.revision,off,wear:claim});
  RealmLook.refresh(state);
  if(claim)window.RealmGrowth?.rewardsChanged();
  if(!dlg.open)return;
  selected=reset?'':id;describe();scene();update();
  const tile=$('[data-piece="'+id+'"]');
  if(claim){
   const target=({frame:'.al-avatar',title:'.al-banner',backdrop:'.al-identity',stars:'.al-score-preview',effect:'.al-mode'})[category];
   window.RewardShow?.present({level:4,cue:'reward'},{target:$(target)});
   void $('.al-scene').offsetWidth;
   $('.al-scene').classList.add('al-celebrate');
  }
  if(tile&&document.activeElement===document.body)tile.focus({preventScroll:true});
  notify(reset?'Restaurada':off?'Desequipado':claim?'¡Recibido y equipado!':'Equipado');
 }catch(e){if(dlg.open)$('footer span').textContent=e.message}
 finally{busy=false;host.removeAttribute('aria-busy')}
}
host.onchange=()=>{mode=$('.al-filters select').value;tier=$('.al-filters select+select').value;browse()};
host.onclick=e=>{
 const b=e.target.closest('button');if(!b||busy)return;
 const {action,tab,piece}=b.dataset;
 if(tab){category=tab;winPreview=false;browse()}
 else if(action==='switch-demo'){
  winPreview=!winPreview;scene(previewKey);
  $('[data-action=switch-demo]').focus({preventScroll:true});
 }
 else if(piece)act(piece);
 else if(action==='close')dlg.close();
 else if(action==='reset')act('reset');
 else if(action==='info'&&$('.al-info').hidden)describe(selected||state.equipment[category]);
 else if(action==='info'||action==='hide'){
  describe();if(previewKey){selected='';scene();$('.al-trying')?.classList.remove('al-trying');notify()}
 }
};
dlg.oncancel=e=>{if(busy)e.preventDefault()};
function visit(){
 if(location.hash!=='#look'){if(dlg.open)dlg.close();return}
 if(dlg.open)return;
 winPreview=false;selected='';host.innerHTML='<p>Preparando tu colección…</p>';dlg.showModal();load();
}
dlg.onclose=()=>{lazy?.disconnect();host.replaceChildren();if(location.hash==='#look')history.replaceState(history.state,'',location.pathname+location.search)};
window.addEventListener('hashchange',visit);
window.addEventListener('look:sync',()=>{if(!busy)load()});
document.addEventListener('DOMContentLoaded',visit,{once:true});
})();
