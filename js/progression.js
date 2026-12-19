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
function celebrate(e){
 if(e.sound)sound(e.kind);
 return new Promise(done=>{
  const dlg=document.createElement('dialog');dlg.className='gp-celebrate'+(e.animate?' gp-fest':'');
  
  dlg.innerHTML=`<div class="gp-sky"><small>SALÓN DE LA FAMA</small>
  <div class="gp-burst">${e.old?img(e.old):''}${img(e.image)}</div>
  <h2>${esc(e.title)}</h2><strong>${esc(e.from)} → ${esc(e.to)} · ${fmt(e.value)} pts</strong>
  </div>
  <p>${e.new.length?'Nuevos hitos · '+e.new.map(esc).join(' · '):e.kind==='down'||e.kind==='debt'?'Tu experiencia y tu colección siguen contigo.':'¡Sigue avanzando en el Camino!'}</p>
  <button class="gp-action">Continuar</button>${e.new.length?`<a href="${base}premios#rewards">Ver mis premios</a>`:''}`;
  dlg.querySelector('button').onclick=()=>dlg.close();
  dlg.onclose=()=>{dlg.remove();done()};document.body.append(dlg);dlg.showModal();
 });
}
let chain=Promise.resolve();
function notices(operation=''){
 return chain=chain.then(async()=>{
  const {events}=await api('notices',{operation});
  for(const e of events)await celebrate(e);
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
function experience(d){
 const {xp,next,steps}=d.pass;
 const pct=next?xp*100/next:100;
 const active=next?steps.indexOf(next):steps.length-1;
 const pending=steps.filter((n,i)=>xp>=n&&!d.pass.rewards[i].claimed).length;
 const tiles=steps.map((n,i)=>{
  const {icon,name,qty,claimed}=passPrize(d,i),done=xp>=n,ready=done&&!claimed;
  return `<li class="${done?'lit':n===next?'ahead':''} ${ready?'ready':''}" ${i===active?'aria-current="step"':''}>
   <span class="gp-gem">${img('imgs/mobile/achievements/'+(claimed?'check':ready?'rewards':n===next?'stars':'lock')+'-v1.webp')}</span>
   <button type="button" class="gp-pass-card" aria-haspopup="dialog" data-slot="${i}">${img(icon)}<span>
   <strong>${fmt(n)} XP</strong><b>${esc(name)} ×${qty}</b>
   <small>${claimed?'Recibido':ready?'Listo para reclamar':'Faltan '+fmt(n-xp)+' XP'}</small></span><i aria-hidden="true">›</i></button></li>`;
 });
 return `<header class="gp-pass-head"><h2>Pase del Reino</h2>
 <div>${img('imgs/xp-ui.webp')}<strong>${fmt(xp)} XP</strong>${next?' / '+fmt(next)+' XP':''}</div>
 <div class="gp-gauge" role="progressbar" aria-label="XP acumulada" aria-valuemax="${next||xp}" aria-valuenow="${xp}"><i style="width:${pct}%"></i></div>
 <small>${next?'Faltan '+fmt(next-xp)+' XP para la próxima meta':'¡Has recorrido todo el pase!'}</small></header>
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
  const target=d.pass.steps[i],missing=Math.max(0,target-d.pass.xp);
  const [title,ref,asset,line]=scenes[i%scenes.length];
  const box=sheet(name,`Pase del Reino · ${fmt(at??target)} XP`,icon,qty,received);
  const context=claimed?'Premio recibido':missing?'Te faltan '+fmt(missing)+' XP':'Listo para reclamar';
  box.innerHTML=`<div class="gp-prize-meta"><b>${context}</b><span>Tienes ${fmt(stock)}</span></div>
   <div class="gp-instructions"><h3>¿Para qué sirve?</h3><p>${esc(description)}</p>
   <h3>¿Cómo se usa?</h3><p>${esc(how)}</p></div>
   ${claimed||!missing?`<aside class="gp-verse">${img('imgs/mobile/achievements/'+asset+'-v1.webp')}<div><b>${title}</b>${line} <small>${ref}</small></div></aside>`:''}
   ${claimed?`<p class="gp-use">${wisdom?'Se añadió a tu Sabiduría.':'Se añadió a Mis ayudas. Úsala en Aventura.'}</p>
     <button type="button" class="action gold wide" data-pass-open>${wisdom?'Ir a Tesoros':'Ver mis ayudas'}</button>`:
     missing?`<p class="gp-use">Supera niveles para ganar XP y desbloquear este premio.</p><a class="action wide" href="camino">Ir al Camino</a>`:
     `<button type="button" class="action gold wide" data-pass-claim>Reclamar ×${qty}</button><small class="gp-use">Conservas toda tu XP.</small>`}`;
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
    d=await api('claim-pass',{slot:i,revision:d.revision});
    render();sound('claim');
    if(wisdom)window.audio?.playSound('wallet');
    if(box.isConnected)showPrize(i,true);
    else GameDialog.toast('Recibiste '+name+' ×'+qty);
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
   let result,text;
   if(btn.dataset.buy){
    const code=btn.dataset.buy,p=d.products[code],qty=+btn.closest('article').querySelector('select').value,cost=p.price*qty;
    text=gift(d,p.items,qty);
    if(!await GameDialog.confirm({title:'Intercambiar Sabiduría',message:`Recibirás ${text}. Gastarás ${cost} de Sabiduría y conservarás ${d.wallet.sabiduria-cost}.`,confirmText:'Intercambiar'}))return;
    const request=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
    result=await api('exchange',{code,qty,cost,request,revision:d.revision});
   }else{
    const code=btn.dataset.claim;text=gift(d,d.summary.marks[code].gift);
    result=await api('claim',{code});
   }
   d=result;render();sound(btn.dataset.buy?'trade':'claim');
   GameDialog.toast('Recibiste '+text);
   area.querySelector('header')?.classList.add('gp-delivered');
   area.querySelector('[data-buy="'+btn.dataset.buy+'"]')?.closest('article').classList.add('gp-delivered');
   await notices();
  }catch(err){GameDialog.toast(err.message,true);try{d=await api('view');render()}catch{}}
  finally{btn.disabled=false;busy=false}
 };
}
window.RealmGrowth={panel,notices,sound};
if(/\/(inicio|perfil|ranking|premios|(home|profile|ranking|rewards)\.php)$/.test(location.pathname))setTimeout(()=>{if(!document.querySelector('dialog[open],.victory-results'))notices()},600);
})();
