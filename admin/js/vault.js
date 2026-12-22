(()=>{
'use strict';
const $=s=>document.querySelector(s),root=$('#admin-workspace'),out=$('#pc-content'),dialog=$('#approval');
const {world,src,sound,select,anchors,play}=VaultScene;
const esc=x=>String(x??'').replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;');
const btn=(key,name,id='')=>`<button type="button" data-act="${key}" data-id="${esc(id)}">${esc(name)}</button>`;
const options=(obj,val)=>Object.entries(obj).map(([id,label])=>`<option value="${esc(id)}" ${String(val)===id?'selected':''}>${esc(label)}</option>`).join('');
const map=object=>Object.fromEntries(Object.entries(object).map(([k,p])=>[k,p.name||k]));
const list=arr=>Object.fromEntries(arr.map(k=>[k,k]));
const pages={report:'Resumen',lab:'Laboratorio',families:'Forja y familias',editions:'Cofres',items:'Coleccionables',cast:'Personajes',sounds:'Audio',player:'Jugador'};
const states={published:'Publicado',planned:'Planificado',disabled:'Desactivado'},phase={...states,production:'En producción',review:'Revisión',pending:'Pendiente'};
let data,cfg,tab,keys={},active=0,forge=false,movie,timeout,pending,dirty=false,locked=false,player,pid=new URLSearchParams(location.search).get('player')||'';
let cal=structuredClone(anchors),speed=1,width=390;
try{const saved=JSON.parse(localStorage.vaultLab2);if(saved?.length===5)cal=saved}catch{}
const note=msg=>{const n=$('#pc-toast');n.textContent=msg;n.hidden=false;clearTimeout(timeout);timeout=setTimeout(()=>n.hidden=true,5000)};
async function api(input){
 const r=await fetch('tesoros.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(input)});
 const d=await r.json();if(!r.ok)throw Error(d.error||'No se pudo guardar');return d;
}
const section=(title,body)=>`<section class="va-card"><h3>${esc(title)}</h3>${body}</section>`;
function field(item,k,label,choices){
 const v=item[k],index=bindings.push([item,k])-1,b=`data-bind="${index}"`;
 return `<label>${esc(label)}${choices?`<select ${b}>${options(choices,v)}</select>`:typeof v==='boolean'?`<input ${b} type="checkbox" ${v?'checked':''}>`:`<input ${b} type="${typeof v==='number'?'number':['start','end'].includes(k)?'date':'text'}" value="${esc(v)}" step="any">`}</label>`;
}
let bindings=[];
const fields=(row,labels)=>Object.entries(labels).map(([k,v])=>Array.isArray(v)?field(row,k,...v):field(row,k,v)).join('');
const grid=h=>'<div class="va-grid">'+h+'</div>';
function report(){
 const totals=['Sabiduría invertida','Llaves forjadas','Tesoros abiertos','Unidades entregadas','Efectos temporales','Beneficios permanentes'];
 return section('Actividad sin cuentas de prueba',grid(Object.values(data.totals).map((n,i)=>`<p>${totals[i]}<br><b>${n}</b></p>`).join('')))+
 section('Aperturas por familia',grid(cfg.families.map((f,i)=>`<p><img src="${src('icon'+f.art)}" alt=""> ${esc(f.name)} · ${data.counts[i]}</p>`).join('')))+
 section('XP de campaña',grid(field(cfg,'campaign','Habilitar multiplicadores')+field(cfg,'cap','Máximo',{1:'×1',1.5:'×1,5',2:'×2',2.5:'×2,5',3:'×3'})))+
 section('Auditoría',data.audit.map(r=>`<p>${esc(r.created)} · Admin ${r.actor} · ${esc(r.reason)}</p>`).join('')||'Sin intervenciones.');
}
function catalog(){
 const rows=cfg[tab],id=keys[tab]??Object.keys(rows)[0],p=rows[id],family=map(cfg.families),media=list(['0','1','2','3','4']);
 keys[tab]=id;
 const config={name:'Nombre',art:['Arte',media],motion:['Animación',media],sound:['Sonido',list(Object.keys(cfg.sounds))],minLevel:'Nivel mínimo'};
 const picker=`<div class="va-tools"><select id="picker" aria-label="Seleccionar">${options(map(rows),id)}</select>${tab==='families'?'':btn('copy','Duplicar como borrador')}</div>`;
 if(tab==='items'&&p.lookVersion)return picker.replace(btn('copy','Duplicar como borrador'),'')+section(esc(p.name),`<img src="../${esc(p.asset)}" alt=""><p>${esc(p.desc)}</p><a href="apariencia#${id}">Editar en el Taller de apariencia →</a>`);
 if(tab==='families')return picker+section(p.name,`<img src="${src('icon'+p.art)}" alt=""><img src="${src('small'+p.art)}" alt="">`+grid(fields(p,{...config,key:'Llave',price:'Sabiduría',enabled:'Forja activa'})));
 if(tab==='items')return picker+section(id,(p.asset&&p.state==='published'?`<img src="../${esc(p.asset)}" alt="">`:'')+grid(fields(p,{name:'Nombre',desc:'Descripción',state:['Estado',phase],family:['Rareza',family],asset:'Ruta de arte',source:'Origen',...(['boost','benefit'].includes(p.kind)?{factor:'Factor'}:{}),...(p.kind==='boost'?{minutes:'Minutos'}:{})}))+`<p>Tipo · ${esc(p.kind)} · ${esc(p.scope)}</p>`);
 const prizes={...map(data.items),xp:'XP',...map(cfg.items),...Object.fromEntries(Object.entries(data.cast).map(([k,c])=>['cast_'+k,c.name]))};
 const lot=(type,choices)=>section(type==='pool'?'Un extra por apertura':'Garantizados',
 (type==='pool'?field(p,'chance','Especiales en puntos básicos (100 = 1 %)')+'<p>El peso se reparte dentro de cada grupo. Los únicos obtenidos quedan fuera.</p>':'')+
 Object.entries(p[type]).map(([k,v])=>`<div class="va-tools"><b>${esc(choices[k]||k)}</b>${type==='pool'?fields(v,{qty:'Cantidad',weight:'Peso',rare:'Especial'}):field(p[type],k,'Cantidad')}${btn('remove','Quitar',type+':'+k)}</div>`).join('')+
 `<div class="va-tools"><select aria-label="Premio" id="${type}">${options(Object.fromEntries(Object.entries(choices).filter(([k])=>!Object.hasOwn(p[type],k))))}</select>${btn('add','Añadir',type)}</div>`);
 return picker+section(id,`<p>${esc((data.issues[id]||[]).join(' · '))}</p>`+grid(fields(p,{...config,desc:'Descripción',state:['Estado',{...states,archived:'Archivado'}],family:['Familia',family],unique:'Solo una vez',minXp:'XP mínima',limit:'Máximo por jugador (0 libre)',wait:'Espera en minutos',start:'Inicio',end:'Fin'})))+lot('rewards',{...prizes,points:'Puntos',sabiduria:'Sabiduría'})+lot('pool',prizes);
}
function playerView(){
 let h=section('Inventario individual',`<div class="va-tools"><input aria-label="ID de jugador" id="pid" placeholder="ID público" value="${esc(pid)}">${btn('find','Consultar')}</div>`);
 if(!player)return h;
 const optionsById={...Object.fromEntries(cfg.families.map((f,i)=>['key'+i,'Llave · '+f.key])),...map(player.aids),...map(player.items)};
 return h+section(player.wallet.username,grid(Object.entries({...player.bag,...player.owned}).map(([id,n])=>`<p>${esc(optionsById[id]||id)} · ${esc(n)}</p>`).join(''))+
 `<div class="va-tools"><select aria-label="Recurso" id="resource">${options(optionsById)}</select><label>Cambio ±<input type="number" id="qty" value="1"></label>${btn('adjust','Ajustar')}${btn('trial','Llaves de prueba')}</div>`+
 Object.entries(player.boosts).map(([k,v])=>btn('stop','Detener '+v.name,k)).join(''))+
 section('Últimas operaciones',player.history.map(r=>`<div class="va-tools">${esc(r.receipt.name)} ×${r.amount} · ${esc(new Date(r.created*1000).toLocaleString())} ${r.action==='open'?btn('replay','Repetir animación',r.op):''}</div>`).join(''));
}
const labels={tipX:'Punta X',tipY:'Punta Y',lockX:'Cerradura X',lockY:'Cerradura Y',hinge:'Corte de tapa',pivotX:'Bisagra X',pivotY:'Bisagra Y',pedestal:'Pedestal Y',anvil:'Yunque Y',burstX:'Partículas X',burstY:'Partículas Y'};
const steps={prepare:'Preparación',present:'Presentación',approach:'Acercamiento',insert:'Inserción',unlocked:'Desbloqueo',shine:'Apertura / obtención',reveal:'Revelación',deliver:'Entrega',gather:'Sabiduría',form:'Silueta',solid:'Materialización'};
function lab(){
 return section('Ensayo local · sin gastos ni entregas',`<div class="va-tools">${btn('change','Cámara','0')}${btn('change','Forja','1')}<select id="choice" aria-label="Familia">${options(map(cfg.families),active)}</select></div>
 <div class="va-lab"><div id="sim" style="max-width:${width}px">${world(forge,active,cfg.families,{},active,cal[active])}</div>
 <div><p id="phase">Toca una pieza para presentarla</p>
 <div class="va-tools">${btn('play',forge?'Forjar':'Abrir')}${btn('pause','Pausa')}${btn('skip','Omitir')}</div>
 <div class="va-tools"><label>Velocidad<select id="tempo">${options({0.5:'×0,5',1:'×1',1.5:'×1,5',2:'×2'},speed)}</select></label><label>Ancho<select id="width">${options(list([320,390,430]),width)}</select></label></div>
 <label>Pausar al llegar a<select id="breakpoint">${options({'':'Secuencia completa',...steps})}</select></label>
 <details><summary>Calibrar anclajes (%)</summary><p>Solo en este navegador. Repite el ensayo después de editar. Los valores se aplican al arte seleccionado.</p>
 ${grid(fields(cal[active],labels))}${btn('defaults','Restaurar anclajes')}</details>
 <div class="va-tools"><select id="event" aria-label="Evento">${options(list(Object.keys(cfg.sounds)))}</select>${btn('sound','Escuchar')}</div>
 </div></div>`);
}
function preview(){
 movie?.stop();
 const f=cfg.families[active],edition=Object.values(cfg.editions).find(e=>e.family===active&&e.state==='published'),e=forge?f:edition||f;
 const prizes=Object.entries(edition?.rewards||{xp:1}).map(([id,qty])=>{const item=cfg.items[id]||data.items[id];return {qty,name:item?.name||id,asset:item?.icon||item?.asset||'imgs/xp-ui.webp'}});
 const sim=$('#sim');sim.classList.remove('vt-frozen');
 movie=play(sim,{action:forge?'forge':'open',art:e.art,keyArt:f.art,motion:e.motion,sound:e.sound,name:e.name,amount:1},cfg.sounds,prizes,$('#phase'),speed,{cal:cal[active],lab:true,onStep:key=>{
  $('#phase').textContent=steps[key]||key;
  if($('#breakpoint').value===key){$('#breakpoint').value='';setTimeout(()=>{if(sim.querySelector('.wt-scene'))movie.pause()},165/speed)}
 }});
 const ref=movie;ref.promise.then(()=>{if(movie===ref){movie=null;if($('#phase'))$('#phase').textContent='Ensayo terminado'}});
}
function draw(){
 movie?.stop();bindings=[];
 tab=location.hash.slice(1);if(!Object.hasOwn(pages,tab))tab='report';
 $('#pc-nav').innerHTML=Object.entries(pages).map(([id,name],i)=>`<a href="#${id}" ${tab===id?'aria-current="page"':''}><img src="${src(i%2?'small'+(i%5):'icon'+(i%5))}" alt="">${name}</a>`).join('');
 $('#revision').textContent='Versión '+cfg.revision+(dirty?' · Borrador local':' · Publicada');
 $('#publish').disabled=!dirty;
 out.innerHTML=tab==='lab'?lab():tab==='report'?report():tab==='player'?playerView():tab==='cast'?section('Producción · catálogo de personajes','<a href="characters">Gestionar personajes</a>'+grid(Object.values(data.cast).map(p=>`<p>${esc(p.name)} · ${p.published?'Publicado':'Pendiente'}</p>`).join(''))):tab==='sounds'?section('Rutas locales en sonidos/ · vacío para síntesis o silencio',grid(fields(cfg.sounds,list(Object.keys(cfg.sounds))))):catalog();
}
function changed(){dirty=true;$('#publish').disabled=false;$('#revision').textContent='Versión '+cfg.revision+' · Borrador local'}
out.addEventListener('change',ev=>{
 const node=ev.target;
 if(node.dataset.bind!=null){
  const [obj,k]=bindings[node.dataset.bind];
  obj[k]=node.type==='checkbox'?node.checked:typeof obj[k]==='number'?Number(node.value):node.value;
  if(tab==='lab'){obj[k]=Math.max(0,Math.min(100,obj[k]));localStorage.vaultLab2=JSON.stringify(cal)}
  else changed();
 }
 if(node.id==='picker'){keys[tab]=node.value;draw()}
 if(node.id==='choice'){active=+node.value;draw()}
 if(node.id==='tempo')speed=+node.value;
 if(node.id==='width'){width=+node.value;draw()}
});
function ask(input,title){
 pending={...input,revision:cfg.revision,op:Array.from(crypto.getRandomValues(new Uint8Array(16)),v=>v.toString(16).padStart(2,'0')).join('')};
 $('#approval-title').textContent=title;dialog.querySelector('form').reset();dialog.showModal();
}
async function find(){
 const id=$('#pid').value.trim();
 const info=await api({action:'player',player:id});pid=id;player=info;draw();
}
out.addEventListener('click',async ev=>{
 const b=ev.target.closest('button');if(!b)return;
 const a=b.dataset.act,id=b.dataset.id;
 try{
 if(a==='find')await find();
 if(['adjust','stop','trial','replay'].includes(a))ask({action:a,player:pid,key:id||$('#resource').value,qty:Number($('#qty').value)},b.textContent+' · '+player.wallet.username);
 if(a==='copy'){
  const rows=cfg[tab],k='draft_'+Date.now();rows[k]=structuredClone(rows[keys[tab]]);rows[k].name+=' (copia)';rows[k].state='planned';keys[tab]=k;changed();draw();
 }
 if(a==='remove'||a==='add'){
  const [type,key]=id.split(':'),p=cfg.editions[keys.editions];
  p[type]={...p[type]};
  if(a==='remove')delete p[type][key];else if($('#'+id).value)p[type][$('#'+id).value]=type==='pool'?{qty:1,rare:false,weight:1}:1;
  changed();draw();
 }
 if(a==='sound')sound($('#event').value,cfg.sounds,active);
 if(a==='change'){forge=!!Number(id);draw();sound(forge?'smithEnter':'hallEnter',cfg.sounds)}
 if(b.dataset.va==='family'&&active!==+id){
  active=+id;select($('#sim .vt-world'),active,cfg.sounds,active,cal[active]);$('#choice').value=active;
  for(const input of out.querySelectorAll('[data-bind]')){const link=bindings[input.dataset.bind];link[0]=cal[active];input.value=link[0][link[1]]}
 }
 if(a==='defaults'){cal[active]={...anchors[active]};localStorage.vaultLab2=JSON.stringify(cal);draw()}
 if(a==='play')preview();
 if(a==='skip')movie?.stop();
 if(a==='pause'){
  if(movie)movie.pause();else{const sim=$('#sim'),paused=sim.classList.toggle('vt-frozen');sim.getAnimations({subtree:true}).forEach(anim=>paused?anim.pause():anim.play())}
 }
 }catch(err){note(err.message)}
});
$('#publish').onclick=()=>ask({action:'publish',cfg},'Publicar esta versión');
$('#cancel').onclick=()=>dialog.close();
dialog.querySelector('form').onsubmit=async ev=>{
 ev.preventDefault();if(locked)return;locked=true;
 try{
 const result=await api({...pending,confirm:$('#confirm').value,reason:$('#why').value});dialog.close();
 if(pending.action==='publish'){dirty=false;await init()}else{player=result;draw()}
 note('Operación registrada');
 }catch(err){dialog.close();note(err.message)}finally{locked=false}
};
async function init(){data=await api({action:'report'});cfg=data.cfg;draw();if(tab==='player'&&pid)await find()}
window.addEventListener('hashchange',()=>{if(cfg)draw()});
window.addEventListener('beforeunload',ev=>{if(dirty){ev.preventDefault();ev.returnValue=''}});
init().catch(err=>out.textContent=err.message);
})();
