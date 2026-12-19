(()=>{
'use strict';
const {play,sound,src,colors}=VaultScene;
const esc=s=>String(s??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const fmt=n=>Number(n).toLocaleString('es-CO'),token=document.querySelector('[name=story-token]').content;
const art=(url,alt='')=>`<img decoding="async" src="${esc(url)}" alt="${esc(alt)}">`;
const btn=(text,action,id='',cls='')=>`<button type="button" data-va="${action}" data-id="${esc(id)}" class="${cls}">${text}</button>`;
const tiers=['Común','Poco común','Raro','Épico','Legendario'];
const types={frame:'Marcos',title:'Títulos',backdrop:'Fondos',effect:'Efectos de victoria',plate:'Placas',banner:'Banners',stars:'Estrellas',ornament:'Ornamentos',emblem:'Emblemas',arrival:'Apariciones',benefit:'Beneficios',boost:'Potenciadores'};
const wisdom='imgs/sabiduria-ui.webp';
const duration=s=>s>3600?Math.floor(s/3600)+' h '+Math.floor(s%3600/60)+' min':Math.floor(s/60)+':'+String(s%60).padStart(2,'0');
async function api(input){
 const r=await fetch('php/api/vault.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify(input)});
 const res=await r.json();if(!r.ok)throw Error(res.error);return res;
}
async function mount(host,initial){
 const root=document.createElement('section');root.className='wt';host.append(root);
 let d,tab=initial,f=0,back=[],busy=false,stamp,quantity=1,filter='',rarity='',category='',operation=null;
 const dlg=document.createElement('dialog');dlg.className='wt wt-sheet';dlg.setAttribute('aria-label','Ficha del tesoro');root.append(dlg);
 const page=document.createElement('div');root.prepend(page);page.textContent='Abriendo la cámara…';
 function reward(id){
  const p=d.items[id]||d.aids[id];
  if(p)return {...p,asset:p.asset||p.icon,desc:p.desc||p.description};
  if(id.startsWith('key')){const family=+id.slice(-1),fam=d.families[family];return {family,name:'Llave · '+fam.key,asset:src('small'+fam.art),desc:'Abre el cofre de la familia '+fam.name+'.'}}
  const info={xp:['XP','Avanza en el Pase del Reino.'],points:['Puntos','Cuentan para tu rango.'],sabiduria:['Sabiduría','Se usa para forjar llaves.']};
  return info[id]?{name:info[id][0],asset:'imgs/'+(id==='points'?'puntos':id)+'-ui.webp',desc:info[id][1]}:{name:id,asset:src('pedestal'),desc:'Entrega registrada.'};
 }
 const entries=()=>Object.entries(d.editions).filter(([,e])=>e.family===f);
 const lot=(items,compact=false)=>`<div class="wt-lot">${Object.entries(items).map(([k,n])=>btn(art(reward(k).asset)+`<span>${esc(reward(k).name)}<small>${compact?'':tiers[reward(k).family??f]+' · '}×${n}</small></span>`,'item',k)).join('')}</div>`;
 const on=(k,p)=>d.equipment[p.kind]===k;
 function preview(k='',p={}){
  const w=d.wallet,equip={...d.equipment,[p.kind]:k},frame=d.items[equip.frame],title=d.items[equip.title]?.name||w.title;
  return `<div class="wt-preview" style="background-image:linear-gradient(90deg,#061c43e6,#073d7461),url('${esc(d.items[equip.backdrop]?.asset||src('chamber'))}')"><div>${art(d.portrait)}${frame?art(frame.asset):''}</div><strong>${esc(w.username)}<small>Nivel ${w.level}</small><small>${esc(title)}</small></strong></div>`;
 }
 function modal(body,push=true){
  if(dlg.open&&push)back.push({html:dlg.innerHTML,y:dlg.scrollTop,f,quantity});
  dlg.innerHTML=btn('×','close','','wt-close')+body+(back.length?btn('‹ Volver','prev','','wt-text'):'');
  if(!dlg.open)dlg.showModal();dlg.scrollTop=0;
 }
 function close(){dlg.close();back=[]}
 dlg.addEventListener('cancel',ev=>{ev.preventDefault();if(!busy)close()});

 const current=()=>entries()[0]||[];
 const panel=host.closest('#ach-panel');
 const motion=matchMedia('(prefers-reduced-motion: reduce)');
 let previous='',ambience;
 function stopAir(){if(ambience){ambience.pause();ambience=null}}
 function enter(){
  if(previous===tab)return;
  previous=tab;stopAir();
  if(!['forge','treasures'].includes(tab))return;
  const id=tab==='forge'?'smith':'hall',event=id+'Air';
  sound(id+'Enter',d.sounds);
  const files=d.sounds;
  window.dispatchEvent(new CustomEvent('realm:audio',{detail:{name:'treasure.'+event}}));
  if(files[event]){
   ambience=new Audio(files[event]);ambience.loop=true;
   if(window.audio)window.audio.mixMedia(ambience,'sound',.26);
   else ambience.volume=Math.min(1,Math.max(0,Number(localStorage.soundVolume??.65)))*.26;
   if(localStorage.soundEnabled!=='false'&&!document.hidden)ambience.play().catch(()=>{});
  }
 }
 function facts(e){
  const fam=d.families[e.family];
  return `<p>${esc(e.desc)}</p><small>${esc(fam.key)} · ${e.unique?'Único':'Renovable'} · Abierto ${e.count} veces</small>
   <small>Desde nivel ${e.minLevel} · ${fmt(e.minXp)} XP ${e.wait?' · Cada '+e.wait+' min':''} ${e.limit?' · Máx. '+e.limit:''} ${e.start?' · Desde '+esc(e.start):''} ${e.end?' · Hasta '+esc(e.end):''}</small>
   <h3>Premios garantizados</h3>${lot(e.rewards)}${odds(e)}`;
 }
 function control(){
  const [id,e]=current(),forge=tab==='forge',fam=d.families[f],qty=d.bag['key'+f]||0;
  const name=forge?'Llave · '+fam.key:e?.name||fam.name;
  const caption=`<div class="vt-edition"><div><small>${esc(fam.name)} · ${tiers[f]}</small><h2>${esc(name)}</h2></div></div>`;
  const line=`<div class="vt-line">${art(src('small'+fam.art))} ${forge?'Tienes':esc(fam.key)} ×${qty} ${forge?' · '+art(wisdom)+fmt(fam.price):''}</div>`;
  if(forge)return caption+line+(fam.enabled&&entries().length?`<div class="vt-actions">${btn('Forjar llave','forge','','wt-main')}${btn('Cantidad','custom','','vt-custom')}</div>`:'<p>Sin tesoros disponibles</p>')+btn('Ver tesoro ›','tab','treasures','vt-link');
  if(!e)return caption+'<p>En preparación</p>';
  const max=e.unique||e.wait?1:Math.min(3,qty,e.limit?e.limit-e.count:3);
  const actions=`<div class="vt-actions">${btn('Abrir 1','open',id,'wt-main')}<button type="button" class="wt-main" data-va="open" data-id="${esc(id)}" data-amount="${max}" ${max<2?'disabled':''}>Abrir ${max<2?3:max}</button></div>`;
  return caption+line+(e.reason?`<p>${esc(e.reason)}</p>`:qty?actions:btn('Conseguir llave','tab','forge','wt-main'))+
   `<details class="vt-info"><summary>Ver detalles del tesoro</summary><div>${facts(e)}</div></details>`;
 }
 function adjust(){
  const area=page.querySelector('.vt-ui');
  root.style.setProperty('--aura',colors[f]);area.innerHTML=control();
  const count=page.querySelector('.wt-count');
  count.innerHTML=art(src('small'+d.families[f].art))+d.families.reduce((n,_,i)=>n+Number(d.bag['key'+i]||0),0);count.setAttribute('aria-label','Todas tus llaves · '+count.textContent);
  const info=area.querySelector('details');
  if(info)info.ontoggle=()=>{if(info.open)info.scrollIntoView({block:'start',behavior:motion.matches?'instant':'smooth'})};
 }
 function render(){
  const fam=d.families[f],ed=Object.entries(d.editions),done=ed.filter(([,e])=>e.count).length;
  const forge=tab==='forge',main=tab==='treasures'||forge;
  root.style.setProperty('--aura',colors[f]);
  root.classList.toggle('vt-main',main);enter();
  let h=tab==='look'?'<a href="perfil" class="wt-text">‹ Mi perfil</a>':`<nav>${Object.entries({treasures:'Cámara',forge:'Forja',bag:'Inventario',history:'Historial'}).map(([k,v])=>btn(v,'tab',k,tab===k?'is-current':'')).join('')}</nav>`;
  if(main){
   h+=`<div class="vt-view"><div class="wt-wallet"><b>${art(wisdom)} ${fmt(d.wallet.sabiduria)}</b><span>${done}/${ed.length} tesoros</span>${btn('','tab','bag','wt-count')}</div>
   ${VaultScene.world(forge,f,d.families,d.bag,forge?fam.art:current()[1]?.art??fam.art)}
   <div class="vt-ui" aria-live="polite"></div></div>`;
  }else if(tab==='history'){
   h+='<h2>Historial de tesoros</h2>'+(d.history.filter(r=>r.action!=='equip').map(r=>`<details class="wt-history"><summary>${new Date(r.created*1000).toLocaleDateString('es-CO')} · ${esc(r.receipt.name)} ×${r.amount} ${r.cost?' · −'+r.cost+' sab.':''}</summary>${lot(r.receipt.rewards)}${r.receipt.draws?.length?r.receipt.draws.map((v,i)=>'<p>Extra '+(i+1)+' · '+esc(reward(v.id).name)+' ×'+v.qty+' · '+(v.bp/100).toLocaleString('es-CO')+' %</p>').join(''):r.receipt.bonus?'Extra · '+esc(reward(r.receipt.bonus).name)+' ×'+r.receipt.odds[r.receipt.bonus].qty:''}</details>`).join('')||'<p>Aquí aparecerán tus forjas y aperturas.</p>');
  }else if(tab==='bag'){
   h+='<h2>Mi inventario</h2><div class="wt-rail">'+d.families.map((a,i)=>btn(art(src('small'+a.art))+`<small>${esc(a.key)}</small><b>${d.bag['key'+i]||0}</b>`,'compatible',i)).join('')+'</div>';
   h+=btn('Ayudas de campaña ›','aids','','wt-main')+`<h3>XP de campaña ×${d.factor}</h3>`;
   h+=Object.values(d.boosts).map(b=>`<p>${esc(b.name)} · <b data-end="${b.end}"></b></p>`).join('');
   for(const [k,p] of Object.entries(d.items))if(p.kind==='boost'||p.kind==='benefit'&&d.owned[k])h+=btn(art(p.asset)+`<span>${esc(p.name)}<small>${p.kind==='benefit'?'Permanente':'Disponibles · '+(d.bag[k]||0)}</small></span>›`,'item',k,'wt-row');
  }else{
   h+=preview()+`<div class="wt-pair"><a href="perfil?character=${encodeURIComponent(d.wallet.avatar)}">Personaje</a>${btn('Restaurar','reset')}</div>`;
   const all=Object.entries(d.items).filter(([,p])=>types[p.kind]&&p.kind!=='boost');
   const options=(data,val)=>Object.entries(data).map(([k,v])=>`<option value="${k}" ${val===k?'selected':''}>${esc(v)}</option>`).join('');
   const groups=Object.fromEntries(Object.entries(types).filter(([k])=>k!=='boost').map(([k,v])=>{const rows=all.filter(([,p])=>p.kind===k);return [k,v+' '+rows.filter(([id])=>d.owned[id]).length+'/'+rows.length]}));
   h+=`<div class="wt-filters"><select aria-label="Categoría" data-filter="category">${options({'':'Todas las piezas',...groups},category)}</select><select aria-label="Rareza" data-filter="rarity">${options({'':'Rareza',...tiers},rarity)}</select><select aria-label="Estado" data-filter="filter">${options({'':'Estado',mine:'Obtenidos',locked:'Pendientes',worn:'Equipados'},filter)}</select></div><div class="wt-pieces">`;
   h+=all.filter(([k,p])=>(!category||p.kind===category)&&(!rarity||+rarity===p.family)&&(!filter||(filter==='worn'?on(k,p):filter==='mine'?d.owned[k]:!d.owned[k]))).map(([k,p])=>btn(art(p.asset)+`<b>${esc(p.name)}</b><small>${on(k,p)?'Equipado':d.owned[k]?'Obtenido':tiers[p.family]}</small>`,'item',k,d.owned[k]?'owned':'')).join('')||'<p>Sin coincidencias.</p>';
   h+='</div><a class="wt-text" href="premios#album">Colecciones y logros ›</a>';
  }
  page.innerHTML=h;if(main)adjust();tick();
 }
 function tick(){
  let expired=false;page.querySelectorAll('[data-end]').forEach(node=>{const t=node.dataset.end-d.time-Math.floor((Date.now()-stamp)/1000);if(t<=0)expired=true;node.textContent=duration(Math.max(0,t))});
  if(expired&&!busy&&!dlg.open)load();
 }
 function item(k){
  const p=reward(k),isBoost=p.kind==='boost',equippable=['backdrop','effect','frame','title'].includes(p.kind);
  const sources=Object.entries(d.editions).filter(([,e])=>e.rewards[k]||e.pool[k]);
  let h=`<div class="wt-glory">${art(p.asset)}<small>${tiers[p.family??f]} · ${esc(types[p.kind]||'Premio')}</small><h2>${esc(p.name)}</h2></div><p>${esc(p.desc)}</p>`;
  if(equippable)h+=preview(k,p);
  if(d.owned[k])h+=`<p>Obtenido el ${esc(d.owned[k].slice(0,10))}</p>`;
  if(equippable&&d.owned[k])h+=btn(on(k,p)?'Quitar':'Equipar','equip',k,'wt-main');
  if(isBoost){
   const usable=d.campaign&&Math.min(p.factor,d.cap)>d.factor;
   h+=`<p>Disponibles · ${d.bag[k]||0}. Se aplica el mayor multiplicador, hasta ×${d.cap}. Los cofres y regalos quedan fuera.</p>`;
   if(d.bag[k])h+=usable?btn('Activar durante '+p.minutes+' min','activate',k,'wt-main'):'<p>La activación no mejoraría tu XP actual.</p>';
  }
  if(sources.length)h+='<h3>Se consigue en</h3>'+sources.map(([id,e])=>btn(esc(e.name)+' ›','detail',id,'wt-text')).join('');
  modal(h);
 }
 function odds(e){
  const all=Object.entries(e.odds);
  if(!all.length)return '';
  const pct=n=>(n/100).toLocaleString('es-CO',{maximumFractionDigits:2})+' %';
  const group=(rare,label)=>{
   const rows=all.filter(([,r])=>r.rare===rare);
   if(!rows.length)return '';
   return `<section class="wt-odds ${rare?'special':''}"><h3>${label} · ${pct(rows.reduce((s,[,r])=>s+r.bp,0))}</h3>${rows.map(([k,r])=>btn(art(reward(k).asset)+`<span>${esc(reward(k).name)} ×${r.qty}</span><b>${r.owned?'Obtenido · ':''}${pct(r.bp)}</b>`,'item',k)).join('')}</section>`;
  };
  return '<p>Cada cofre añade <b>un premio extra</b>. Al abrir varios, el sorteo se repite por llave y excluye los únicos que ya recibiste.</p>'+group(true,'Especiales')+group(false,'Comunes');
 }

 const skipKey=()=>`vault.skipForge.${d.wallet.player_id}`;
 function forge(again=false){
  const skip=localStorage.getItem(skipKey())==='1';
  if(!again)quantity=1;
  const a=d.families[f],price=quantity*a.price,left=d.wallet.sabiduria-price;
  const eligible=entries().some(([,e])=>!['Abierto','Finalizado','Límite alcanzado'].includes(e.reason));
  modal(`<h2>Forjar · ${esc(a.key)}</h2><div class="wt-stepper">${btn('−','minus')}<strong>${quantity}</strong>${btn('+','plus')}</div><p>${fmt(price)} de Sabiduría</p>
  ${!a.enabled||!eligible?'<p>Sin cofres disponibles.</p>':a.minLevel>d.wallet.level?'Requiere nivel '+a.minLevel:left<0?`<p>Te faltan ${fmt(-left)}. Supera niveles, resuelve desafíos o reclama premios del Pase.</p><a href="camino" class="wt-text">Ir al Camino ›</a>`:`<p>Te quedarán ${fmt(left)} de Sabiduría</p><label class="vt-remember"><input type="checkbox" id="vt-remember" ${skip?'checked':''}> No volver a mostrar al forjar una llave</label>${btn('Confirmar forja','make','','wt-main')}`}${btn('Cancelar','close','','wt-text')}`,!again);
 }
 function apply(res){
  d=res;stamp=Date.now();render();
  window.RealmLook?.refresh(d);
 }
 async function pending(){
  const r=d.pending;if(!r||!root.isConnected)return;

  close();f=r.family;

  const earned=Object.entries(r.rewards).map(([id,qty])=>({...reward(id),qty,special:r.draws?.some(p=>p.id===id&&p.rare)||(id===r.bonus&&r.odds[id]?.rare),target:page.querySelector(id==='sabiduria'?'.wt-wallet b':'[data-va=tab][data-id=bag]')})).sort((a,b)=>Number(!!a.special)-Number(!!b.special));
  try{await play(root,r,d.sounds,earned,page.querySelector('.wt-count')).promise}catch{root.querySelector('.wt-scene')?.remove()}
  if(!root.isConnected)return;
  apply(d);
  const forged=r.action==='forge';
  modal(`<div class="vt-earned" style="--aura:${colors[f]}">${forged?art(src('key'+r.art)):VaultScene.box(r.art)}<small>${forged?'Forja completada':r.amount>1?r.amount+' cofres abiertos':'Tesoro abierto'}</small><h2>${esc(r.name)}</h2></div>${lot(r.rewards,true)}${r.already.length?'<p>Ya tenías · '+r.already.map(id=>esc(reward(id).name)).join(', ')+'</p>':''}
  ${btn(forged?'Volver al tesoro':'Volver a la cámara','tab','treasures','wt-main')}<div class="vt-out">${forged?btn('Seguir forjando','close','','wt-text'):''}<a href="premios#album">Colección ›</a></div>`);
  const next=await api({action:'seen',op:r.op});d=next;stamp=Date.now();
 }
 async function load(input={action:'view'}){
  if(busy)return;busy=true;
  try{
   if(input.action!=='view'){
    const sig=JSON.stringify(input);
    if(operation?.sig!==sig)operation={sig,op:Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('')};
    input.op=operation.op;input.revision=d.revision;
   }
   const res=await api(input);operation=null;
   if(!root.isConnected)return;
   close();d=res;stamp=Date.now();if(!d.pending){if(!page.children.length&&tab==='treasures'){const key=new URLSearchParams(location.search).get('treasure');if(Object.hasOwn(d.editions,key)){f=d.editions[key].family;}}apply(res)}else{if(!page.children.length)render();await pending()}
  }catch(err){
   if(root.isConnected)modal(`<h2>Cámara de tesoros</h2><p>${esc(err.message)}</p>${btn('Actualizar inventario','refresh','','wt-main')}`,false);
  }finally{busy=false}
 }
 root.onchange=e=>{
  if(!e.target.dataset.filter)return;
  const v=e.target.value;
  if(e.target.dataset.filter==='filter')filter=v;
  if(e.target.dataset.filter==='category')category=v;
  if(e.target.dataset.filter==='rarity')rarity=v;
  render();
 };
 root.onclick=async ev=>{
  const b=ev.target.closest('[data-va]');if(!b||busy)return;
  const a=b.dataset.va,k=b.dataset.id;
  if(a==='close')close();
  if(a==='prev'){const saved=back.pop();dlg.innerHTML=saved.html;f=saved.f;quantity=saved.quantity;dlg.scrollTop=saved.y}
  if(a==='refresh')await load();

  if(a==='tab'||a==='compatible'||a==='detail'){
   if(tab==='look'){location.assign('premios'+(a==='detail'?'?treasure='+encodeURIComponent(k):'')+'#treasures');return}
   close();
   if(a==='detail'){f=d.editions[k].family;}
   if(a==='compatible')f=+k;
   tab=a==='tab'?k:'treasures';render();if(panel)panel.scrollTop=0;
   if(a==='detail')page.querySelector('.vt-info').open=true;
  }
  if(a==='family'&&+k!==f){
   f=+k;
   VaultScene.select(page.querySelector('.vt-world'),f,d.sounds,tab==='forge'?d.families[f].art:current()[1]?.art??f);
   adjust();
  }
  if(a==='aids')Stories.openBag();
  if(a==='item')item(k);
  if(a==='forge'||a==='custom'){
   const family=d.families[f];
   if(a==='forge'&&localStorage.getItem(skipKey())==='1'&&family.price<=d.wallet.sabiduria&&d.wallet.level>=family.minLevel)
    await load({action:'forge',code:'key'+f,amount:1,cost:family.price});
   else forge();
  }
  if(a==='plus'||a==='minus'){
   const saved=dlg.querySelector('#vt-remember')?.checked;
   quantity=Math.max(1,Math.min(100,quantity+(a==='plus'?1:-1)));forge(true);
   if(dlg.querySelector('#vt-remember'))dlg.querySelector('#vt-remember').checked=!!saved;
  }
  if(a==='make'){
   localStorage.setItem(skipKey(),dlg.querySelector('#vt-remember')?.checked?'1':'0');
   await load({action:'forge',code:'key'+f,amount:quantity,cost:quantity*d.families[f].price});
  }
  if(a==='open'||a==='activate')await load({action:a,code:k,amount:Number(b.dataset.amount||1),signature:d.editions[k]?.signature});
  if(a==='equip')await load({action:a,code:k,off:on(k,d.items[k])});
  if(a==='reset'&&await GameDialog.confirm({title:'Restaurar apariencia',message:'Se quitarán el título, el marco, el fondo y el efecto. Conservarás tus piezas y tu personaje.',confirmText:'Restaurar'}))await load({action:'equip',code:'reset'});
 };
 const io=new IntersectionObserver(rows=>{
   for(const row of rows)row.target.classList.toggle('vt-away',!row.isIntersecting);
 });
 const watch=new MutationObserver(()=>{io.disconnect();const scene=page.querySelector('.vt-world');if(scene)io.observe(scene)});
 watch.observe(page,{childList:true});
 const pause=()=>{root.classList.toggle('vt-paused',document.hidden);if(ambience){if(document.hidden||localStorage.soundEnabled==='false')ambience.pause();else ambience.play().catch(()=>{})}};
 document.addEventListener('visibilitychange',pause);
 const timer=setInterval(()=>{if(!root.isConnected){stopAir();watch.disconnect();io.disconnect();document.removeEventListener('visibilitychange',pause);clearInterval(timer)}else if(d&&!document.hidden)tick()},1000);
 await load();
}
window.Vault={mount};
const appearance=document.querySelector('#wt-look');
if(appearance){
 const show=()=>{if(location.hash==='#look'&&!appearance.open){appearance.showModal();mount(appearance.firstElementChild,'look')}};
 appearance.onclose=()=>location.replace('perfil');
 window.addEventListener('hashchange',show);show();
}
})();
