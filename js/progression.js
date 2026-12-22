(()=>{
'use strict';
const {token,base}=document.currentScript.dataset;
const esc=s=>String(s??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const fmt=n=>Number(n).toLocaleString('es-CO');
const img=p=>`<img alt="" src="${base}${esc(p)}" loading="lazy">`;
async function api(action,input={}){
 const r=await fetch(base+'php/api/progression.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify({action,...input}),signal:AbortSignal.timeout(9500)});
 const data=await r.json();if(!r.ok)throw Error(data.error);return data;
}
const sound=(name,details={})=>window.dispatchEvent(new CustomEvent('realm:audio',{detail:{name,...details}}));
const links={xp:'premios#experience',points:'ranking',sabiduria:'premios#treasures'};
for(const e of document.querySelectorAll('[data-wallet],.profile-stats>div:nth-child(-n+3)')){
 const key=e.dataset.wallet||['xp','sabiduria','points'][Array.from(e.parentNode.children).indexOf(e)];
 if(!links[key]||location.search.includes('player_id='))continue;
 e.tabIndex=0;e.role='link';e.style.cursor='pointer';e.dataset.gp=key;
 e.title={xp:'Consulta el Pase del Reino',points:'Consulta tu rango y posición por puntos',sabiduria:'Intercambia Sabiduría por ayudas'}[key];
 e.addEventListener('click',()=>location.assign(base+links[key]));
 e.addEventListener('keydown',ev=>{if(ev.key==='Enter')e.click()});
}
function presentRanks(events){
 const group=[];
 for(const e of events){
  const last=group.at(-1);
  if(e.kind==='up'&&last?.kind==='up'&&last.to===e.from){
   group[group.length-1]={...e,old:last.old,from:last.from,new:[...last.new,...e.new],prizes:[...last.prizes,...e.prizes],rankPrizes:[...last.rankPrizes,...(e.rankPrizes||[])]};
  }else group.push({...e,prizes:e.prizes||[],rankPrizes:e.rankPrizes||[]});
 }
 const shows=group.map(e=>{
  const positive=['up','return'].includes(e.kind);
  return window.RewardShow.present({kind:positive?'rank':'down',
   heading:e.kind==='up'?'¡Ascenso de rango!':e.kind==='return'?'¡Saliste de Deudor!':'Cambio de rango',
   name:positive?e.to:e.from+' → '+e.to,previousName:e.from,rankPrizes:e.rankPrizes,grade:fmt(e.value)+' pts',asset:e.image,previous:e.old,silent:!positive||!e.sound,
   rarity:positive?'rare':'common',motion:e.animate?'full':'none',
   description:positive?(e.new.length?'Nuevos hitos · '+e.new.join(' · '):'¡Sigue avanzando en el Camino!'):e.title,
   items:e.prizes.map(name=>({name,text:'Premio disponible para reclamar'})),link:e.prizes.length?'rewards':null});
 });
 // La página de resultados navega al cerrar. No esperar una ventana aplazada.
 if(!document.querySelector('.victory-results')&&!/\/(jugar|game\.php)$/.test(location.pathname))return Promise.all(shows);
}
let chain=Promise.resolve();
function notices(operation=''){
 return chain=chain.then(async()=>{
  const {events}=await api('notices',{operation});
  if(events.length)await presentRanks(events);
 }).catch(()=>{});
}
const labels={points:'puntos',sabiduria:'de Sabiduría',badge:'Insignia',title:'Título',trophy:'Trofeo'};
function gift(d,g,factor=1){
 return Object.entries(g).map(([k,n])=>typeof n==='number'?fmt(n*factor)+' '+esc(d.items[k]?.name||labels[k]):labels[k]+' · '+esc(n)).join(' + ');
}
const scenes=[
 ['Luz en el sendero','Salmo 119:105','lamp','La palabra de Dios ilumina el próximo paso.'],
 ['La semilla','Marcos 4:30–32','points','De una semilla diminuta crece una planta que da refugio.'],
 ['Una carta viva','2 Corintios 3:2–3','quills','Pablo ve en la comunidad una carta de Cristo escrita en los corazones.'],
 ['El buen pastor','Salmo 23:1–3','pilgrim','El pastor conduce a su rebaño al descanso y le devuelve las fuerzas.'],
 ['Un corazón sabio','1 Reyes 3:9','wisdom','Salomón pide discernimiento para juzgar con justicia.'],
 ['Juntos en el camino','Eclesiastés 4:9–10','social','Si uno cae, su compañero puede ayudarlo a levantarse.'],
 ['El tesoro escondido','Mateo 13:44','rewards','La alegría del hallazgo cambia lo que el hombre está dispuesto a dar.'],
 ['La estrella de Belén','Mateo 2:9–10','stars','La estrella vuelve a guiar a los sabios y los llena de alegría.'],
 ['Palabras de vida','Juan 6:68','books','Pedro reconoce en Jesús las palabras que dan vida eterna.'],
 ['La gran comisión','Mateo 28:19–20','path','Jesús envía a sus discípulos a enseñar y promete acompañarlos.'],
 ['Un mismo cuerpo','1 Corintios 12:12','characters','Los miembros son muchos y juntos forman un solo cuerpo.'],
 ['El fruto del Espíritu','Gálatas 5:22–23','heart','El amor, la paciencia y la bondad son fruto del Espíritu.'],
 ['La buena carrera','2 Timoteo 4:7','laurels','Pablo mira atrás y reconoce que ha guardado la fe.'],
 ['La fe y la esperanza','Hebreos 11:1','telescope','La fe sostiene la confianza en lo que aún no vemos.'],
 ['Una corona de vida','Santiago 1:12','master','Santiago anima a perseverar en medio de la prueba.'],
 ['La ciudad de luz','Apocalipsis 21:23','perfect','La gloria de Dios alumbra la ciudad.']
];
function passPrize(d,i){
 const {item,qty,claimed,at}=d.pass.rewards[i],wisdom=item==='sabiduria';
 const p=wisdom?{icon:'imgs/sabiduria-ui.webp',name:'Sabiduría',description:'Sirve para conseguir ayudas de campaña en Tesoros de Sabiduría.'}:d.items[item];
 const how={
  half:'En una pregunta de campaña con cuatro opciones, toca 50/50 antes de responder. Quedarán dos opciones.',
  hint:'Toca el pergamino antes de responder una pregunta con pista. No está disponible en los desafíos.',
  heart:'Si te falta una vida, toca la ayuda antes de responder. El corazón recuperado se conserva entre niveles.',
  shield:'Actívalo antes de responder. Te protege de un error y se desactiva al terminar el intento.',
  sabiduria:'Abre Tesoros, elige la ayuda y confirma el intercambio. Solo se descuenta la Sabiduría indicada.'
 };
 return {item,qty,claimed,at,wisdom,...p,how:how[item],stock:wisdom?d.wallet.sabiduria:d.bag[item]};
}
const lookNames={frame:'Marco',title:'Título',backdrop:'Fondo',stars:'Estrellas',effect:'Efecto'};
function passLook(p,claimed){
 if(!p)return '';
 const rarity=['Común','Poco común','Raro','Épico','Legendario'][p.family];
 const hint=p.owned?'Ya está en tu colección.':claimed?'Recógelo en Mi apariencia.':'Se añade a tu colección al reclamar.';
 const art=p.kind==='title'&&window.RealmRibbon?'<div class="gp-ribbon"></div>':img(p.asset);
 return `<section class="gp-extra" data-family="${p.family}">${art}<div><small>${lookNames[p.kind]} · ${rarity}</small>
  <strong>${esc(p.name)}</strong><span>${hint}</span></div></section>`;
}
function experience(d){
 const {xp,steps,focus:{pending,target:next}}=d.pass;
 const currentXP=Math.min(xp,next||xp);
 const pct=pending?100:next?currentXP*100/next:100;
 const active=next?steps.indexOf(next):steps.length-1;
 const tiles=steps.map((n,i)=>{
  const {icon,name,qty,claimed}=passPrize(d,i),done=xp>=n||!!d.pass.rewards[i].reopened,ready=done&&!claimed;
  const p=d.pass.rewards[i].cosmetic;
  const retro=claimed&&p&&!p.owned&&d.pass.rewards[i].pendingLook;
  return `<li class="${done?'lit':n===next?'ahead':''} ${ready||retro?'ready':''}" ${i===active?'aria-current="step"':''}>
   <span class="gp-gem">${img('imgs/mobile/achievements/'+(claimed?'check':ready?'rewards':n===next?'stars':'lock')+'-v1.webp')}</span>
   <button type="button" class="gp-pass-card" aria-haspopup="dialog" data-slot="${i}">${img(p&&p.kind!=='title'?p.asset:icon)}<span>
   <strong>${fmt(n)} XP</strong>
   ${p?`<b class="gp-look-name">${retro?'🔴 Recoger · ':''}${lookNames[p.kind]} · ${esc(p.name)}</b>`:''}
   <b class="gp-base-gift">${p&&p.kind!=='title'?img(icon):''}${esc(name)} ×${qty}</b>
   <small>${claimed?'Recibido':ready?'Listo para reclamar':'Faltan '+fmt(n-xp)+' XP'}</small></span><i aria-hidden="true">›</i></button></li>`;
 });
 return `<header class="gp-pass-head"><h2>Pase del Reino</h2>
 <div>${img('imgs/xp-ui.webp')}<strong>${fmt(currentXP)} XP</strong>${next?' / '+fmt(next)+' XP':''}</div>
 <div class="gp-gauge" role="progressbar" aria-label="XP acumulada" aria-valuemax="${next||xp}" aria-valuenow="${currentXP}"><i style="width:${pct}%"></i></div>
 <small>${pending?'¡Meta completa! · '+fmt(xp)+' XP en total':next?'Faltan '+fmt(next-xp)+' XP para la próxima meta':'¡Has recorrido todo el pase!'}</small></header>
 <p>${pending?(pending===1?'Tienes un premio listo.':'Tienes '+pending+' premios listos.'):'Gana XP con tus estrellas.'} Toca un premio para ver cómo usarlo.</p>
 <ol class="gp-pass" aria-label="Metas del Pase del Reino">${tiles.join('')}</ol>`;
}
function rankPrizes(d){
 const marks=Object.entries(d.summary.marks).filter(([k,m])=>k.startsWith('rank-')&&Object.keys(m.gift).length&&!m.claimed);
 if(!marks.length)return '';
 return '<h3>Premios de rango</h3>'+marks.map(([k,m])=>`<article class="gp-slot reached">${img(d.ranks.find(r=>'rank-'+r.key===k)?.asset||'imgs/mobile/icons/crown-v1.webp')}<div><b>${esc(m.label)}</b><small>${gift(d,m.gift)}</small></div><button class="gp-action" data-claim="${esc(k)}">Recibir</button></article>`).join('');
}
function treasures(d){
 const s=d.summary;
 return `<header class="gp-hero gp-treasures"><small>TESOROS DE SABIDURÍA</small><h2>${img('imgs/sabiduria-ui.webp')} ${fmt(d.wallet.sabiduria)}</h2>
 <b>${fmt(s.knowledge)} obtenidos · ${fmt(s.spent)} gastados</b></header>
 <p>Elige ayudas para la campaña. Tus puntos y XP se conservan.</p>
 <div class="gp-shelf">${Object.values(d.products).map(p=>`<article class="gp-product">
 ${img(d.items[p.icon].icon)}<h3>${esc(p.name)}</h3><p>${esc(p.description)}</p>
 <small>${Object.entries(p.items).map(([k,n])=>esc(d.items[k].name)+' ×'+n+' · Tienes '+d.bag[k]).join('<br>')}</small>
 ${p.minXp>0||p.limit?`<small>${p.minXp} XP${p.limit?' · Máx. '+p.limit:''}</small>`:''}
 <label>Unidades <select aria-label="Cantidad de ${esc(p.name)}" ${!p.max?'disabled':''}>${Array.from({length:p.max||1},(_,i)=>`<option>${i+1}</option>`).join('')}</select></label>
 <button class="gp-action" data-buy="${p.key}" ${p.max?'':'disabled'}>${img('imgs/sabiduria-ui.webp')}<b>${fmt(p.price)}</b></button>
 <small>${esc(p.reason)||'Intercambiar'}</small></article>`).join('')}</div>`;
}
async function panel(host,tab,sheet){
 const area=document.createElement('section');area.className='gp';host.append(area);area.textContent=tab==='rewards'?'':'Preparando tu aventura…';
 let d,busy=false;
 function showPrize(i,received=false){
  const {name,qty,icon,claimed,at,stock,wisdom,description,how}=passPrize(d,i);
  const target=d.pass.steps[i],missing=d.pass.rewards[i].reopened?0:Math.max(0,target-d.pass.xp);
  const [title,ref,asset,line]=scenes[i%scenes.length];
  const box=sheet(name,`Pase del Reino · ${fmt(at??target)} XP`,icon,qty,received);
  const cosmetic=d.pass.rewards[i].cosmetic;
  const context=claimed?'Premio recibido':missing?'Te faltan '+fmt(missing)+' XP':'Listo para reclamar';
  box.innerHTML=`<div class="gp-prize-meta"><b>${context}</b><span>Tienes ${fmt(stock)}</span></div>
   ${passLook(cosmetic,claimed)}
   <div class="gp-instructions"><h3>¿Para qué sirve?</h3><p>${esc(description)}</p>
   <h3>¿Cómo se usa?</h3><p>${esc(how)}</p></div>
   ${claimed||!missing?`<aside class="gp-verse">${img('imgs/mobile/achievements/'+asset+'-v1.webp')}<div><b>${title}</b>${line} <small>${ref}</small></div></aside>`:''}
   ${claimed?`<p class="gp-use">${wisdom?'Se añadió a tu Sabiduría.':'Se añadió a Mis ayudas. Úsala en Aventura.'}</p>
     <button type="button" class="action gold wide" data-pass-open>${wisdom?'Ir a Tesoros':'Ver mis ayudas'}</button>`:
     missing?`<p class="gp-use">Supera niveles para ganar XP y desbloquear este premio.</p><a class="action wide" href="camino">Ir al Camino</a>`:
     `<button type="button" class="action gold wide" data-pass-claim>${cosmetic&&!cosmetic.owned?'Reclamar ambos premios':'Reclamar ×'+qty}</button><small class="gp-use">Conservas toda tu XP.</small>`}`;
  const ribbon=box.querySelector('.gp-ribbon');
  if(ribbon)window.RealmRibbon(ribbon,cosmetic);
  if(claimed&&cosmetic){
   const link=document.createElement('a');link.href=base+'perfil?pieza='+encodeURIComponent(cosmetic.id)+'#look';link.className='gp-wardrobe';
   link.textContent=d.pass.rewards[i].pendingLook?'Recoger en Mi apariencia':'Ver en Mi apariencia';
   box.querySelector('.gp-extra').append(link);
  }
  const open=box.querySelector('[data-pass-open]');
  if(open)open.onclick=()=>{
   box.closest('dialog').close();
   if(wisdom)location.hash='treasures';
   else window.Stories.openBag();
  };
  const btn=box.querySelector('[data-pass-claim]');
  if(!btn)return;
  btn.onclick=async()=>{
   if(busy)return;
   busy=true;btn.disabled=true;btn.textContent='Guardando…';
   try{
    d=await api('claim-pass',{slot:i,revision:d.revision,lookRevision:d.pass.lookRevision});
    render();rewardsChanged();
    box.closest('dialog')?.close();
    const prize=passPrize(d,i);
    const p=d.pass.rewards[i].cosmetic;
    const gift={name:name+' ×'+qty,asset:icon,kind:wisdom?'wisdom':'aid',text:'Ahora tienes '+fmt(prize.stock)+' · '+how};
    const bundle=p&&d.unlockedLook?.id===p.id;
    const main=bundle?{kind:p.kind,look:p.id,appearance:p,revision:d.pass.lookRevision,
     avatar:d.unlockedLook.avatar,player:d.unlockedLook.player,name:p.name,asset:p.asset,description:p.desc,rarity:p.rarity}:
     {...gift,description:gift.text};
    window.RewardShow.present({...main,id:'pass-'+i,heading:'Pase del Reino · '+fmt(target)+' XP',
     link:wisdom?'treasures':'bag',podium:bundle?[gift,{kind:p.kind,asset:p.asset,name:p.name,text:p.desc,appearance:p}]:null});
   }catch(err){
    try{d=await api('view');render();if(box.isConnected&&d.pass.rewards[i])showPrize(i);else if(box.isConnected)box.closest('dialog').close()}catch{btn.disabled=false;btn.textContent='Reintentar'}
    GameDialog.toast(err.message||'Comprueba tu conexión.',true);
   }finally{busy=false}
  };
 }

 function render(){
  area.innerHTML=tab==='experience'?experience(d):tab==='rewards'?rankPrizes(d):treasures(d);
  area.querySelectorAll('select').forEach(sel=>sel.onchange=()=>{
   const b=sel.closest('article').querySelector('button');b.querySelector('b').textContent=fmt(d.products[b.dataset.buy].price*sel.value);
  });
 }
 try{d=await api('view');render();if(tab==='experience'&&area.isConnected){const current=area.querySelector('li.ready')||area.querySelector('li[aria-current]');const panel=area.closest('#ach-panel');
  if(panel&&current){
   const head=area.querySelector('header').offsetHeight;
   const offset=current.getBoundingClientRect().top-panel.getBoundingClientRect().top;
   const target=head+Math.max(8,(panel.clientHeight-head-current.offsetHeight)/2);
   if(offset+current.offsetHeight>panel.clientHeight)panel.scrollTop+=offset-target;
  }}}catch{area.textContent='No se pudo abrir el salón. Vuelve a intentarlo.';return}
 area.onclick=async ev=>{
  const btn=ev.target.closest('button');if(busy||!btn||btn.disabled)return;
  if(btn.hasAttribute('data-slot'))return showPrize(+btn.dataset.slot);
  busy=true;btn.disabled=true;
  try{
   let result,text,podium;
   if(btn.dataset.buy){
    const code=btn.dataset.buy,p=d.products[code],qty=+btn.closest('article').querySelector('select').value,cost=p.price*qty;
    text=gift(d,p.items,qty);
    podium=Object.entries(p.items).map(([key,amount])=>({
     name:d.items[key].name+' ×'+fmt(amount*qty),asset:d.items[key].icon
    }));
    if(!await GameDialog.confirm({title:'Intercambiar Sabiduría',message:`Recibirás ${text}. Gastarás ${cost} de Sabiduría y conservarás ${d.wallet.sabiduria-cost}.`,confirmText:'Intercambiar'}))return;
    const request=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
    result=await api('exchange',{code,qty,cost,request,revision:d.revision});
   }else{
    const code=btn.dataset.claim;text=gift(d,d.summary.marks[code].gift);
    result=await api('claim',{code});
   }
   d=result;render();rewardsChanged();
   const mark=d.summary.marks[btn.dataset.claim];
   if(mark?.claimed){
    const index=d.ranks.findIndex(r=>'rank-'+r.key===btn.dataset.claim);
    const rank=d.ranks[index],previous=d.ranks[index-1];
    window.RewardShow.present({kind:'rankGift',id:'receipt-'+btn.dataset.claim,name:mark.label,
     asset:rank?.asset||'imgs/mobile/icons/crown-v1.webp',previous:previous?.asset,previousName:previous?.name,
     rankPrizes:[{label:mark.label,gift:mark.gift}],balance:d.wallet.sabiduria,
     rarity:'rare',silent:rank?.sound===false,motion:rank?.animate===false?'none':'full'});
   }else{
    const plain=document.createElement('span');plain.innerHTML=text;
    window.RewardShow.present({kind:'aid',name:'Ayudas del Camino',podium,
     asset:d.items[Object.keys(d.products[btn.dataset.buy]?.items||{})[0]]?.icon,description:plain.textContent});
   }
   area.querySelector('header')?.classList.add('gp-delivered');
   area.querySelector('[data-buy="'+btn.dataset.buy+'"]')?.closest('article').classList.add('gp-delivered');
   await notices();
  }catch(err){GameDialog.toast(err.message,true);try{d=await api('view');render()}catch{}}
  finally{btn.disabled=false;busy=false}
 };
}
// El servidor decide qué se puede reclamar. Solo compartimos avisos de cambio entre pestañas.
let pending=null,sequence=0,refreshTimer;
function paintIndicators(){
 if(!pending)return;
 const {pass,gifts,daily,events}=pending;
 const {total=0,pass:extra=0}=pending.appearance||{};
 const marks={appearance:total,profile:pass.pending+total,pass:pass.pending+extra,gifts:gifts+total,rewards:gifts+pass.pending+total,home:daily||events.length,events:events.length};
 for(const id of events)marks['event-'+id]=true;
 document.querySelectorAll('[data-gp-mark]').forEach(link=>{
  const ready=Boolean(marks[link.dataset.gpMark]);
  const dot=link.querySelector('.gp-notify');
  if(ready&&!dot){
   const badge=document.createElement('i');
   badge.className='gp-notify';
   badge.setAttribute('aria-hidden','true');
   link.append(badge);
   link.setAttribute('aria-description','Premio por reclamar');
  }else if(!ready&&dot){
   dot.remove();
   link.removeAttribute('aria-description');
  }
 });
 const card=document.querySelector('.gp-experience[data-gp-mark="pass"]');
 if(!card)return;
 const {xp,target,pending:n}=pass,bar=card.querySelector('progress');
 if(!n&&extra){
  card.classList.add('gp-ready');bar.value=bar.max;
  card.querySelector('[data-pass-status]').textContent='¡Tienes piezas del Pase por recibir!';
  const badge=card.querySelector('.gp-ready-count');badge.hidden=false;badge.textContent=extra+' de apariencia';return;
 }
 card.classList.toggle('gp-ready',n>0);
 card.querySelector('[data-pass-xp]').textContent=fmt(xp)+' XP';
 bar.max=target||xp;bar.value=n?bar.max:Math.min(xp,bar.max);
 card.querySelector('[data-pass-status]').textContent=n?'¡Meta de '+fmt(target)+' XP completa!':
  target?'Faltan '+fmt(target-xp)+' XP para la próxima meta':'¡Todas las metas alcanzadas!';
 const label=card.querySelector('.gp-ready-count');
 label.hidden=!n;
 label.textContent=n===1?'1 premio listo para reclamar':n+' premios listos para reclamar';
}
function refreshIndicators(){
 const request=++sequence;
 clearTimeout(refreshTimer);
 refreshTimer=setTimeout(async()=>{
  try{
   const info=await api('pending');
   if(request!==sequence)return;
   pending=info;
   paintIndicators();
   window.dispatchEvent(new CustomEvent('realm:pending',{detail:info}));
  }catch{/* Mantener el último estado confirmado hasta la próxima consulta. */}
 },60);
}
function rewardsChanged(){
 refreshIndicators();
 try{localStorage.setItem('realm-reward-change',String(Date.now()))}catch{}
}
window.addEventListener('storage',e=>{if(e.key==='realm-reward-change')refreshIndicators()});
window.addEventListener('pageshow',e=>{if(e.persisted)refreshIndicators()});
document.addEventListener('visibilitychange',()=>{if(!document.hidden)refreshIndicators()});
window.addEventListener('character:selected',rewardsChanged);
window.RealmGrowth={panel,notices,sound,paintIndicators,rewardsChanged,get pending(){return pending}};
refreshIndicators();
if(/\/(inicio|perfil|ranking|premios|(home|profile|ranking|rewards)\.php)$/.test(location.pathname))setTimeout(()=>{if(!document.querySelector('dialog[open],.victory-results'))notices()},600);
})();
