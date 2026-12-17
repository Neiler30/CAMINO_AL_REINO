(() => {
'use strict';
const $=s=>document.querySelector(s), root=$('#ev-view'), dialog=$('#ev-dialog');
const params=new URLSearchParams(location.search);
const source=Number(params.get('id')||params.get('copy')||0);
const copy=params.has('copy'), fresh=copy||params.has('new');
const states={all:'Todos',live:'En curso',future:'Próximos',paused:'En pausa',ended:'Finalizados',archived:'Archivo'};
const pretty={nombre:'Título',tipo:'Categoría',activo:'Publicación',fecha_inicio:'Inicio',fecha_fin:'Cierre',position:'Posición',focus:'Encuadre',size:'Escala',cta:'Botón',eyebrow:'Antetítulo',description:'Descripción',target:'Destino',priority:'Prioridad',delivery:'Entrega',companion:'Compañero',goal:'Meta',from_level:'Desde nivel',to_level:'Hasta nivel',archived:'Archivo',premio:'Sabiduría',bonus_xp:'Factor XP'};
let data,cat,current,dirty=false,toastTimer;
const esc=v=>String(v??'').replace(/[&<>"']/g,x=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[x]));
const icon=k=>`<img src="../imgs/mobile/icons/${k}-v1.webp" alt="">`;
const date=d=>d.slice(0,10).split('-').reverse().join('/')+' · '+d.slice(11,16);
const badge=s=>`<span class="pc-tag ${s==='live'?'good':s==='ended'?'bad':''}">${esc(states[s]||'Eliminado')}</span>`;
const opts=(values,selected)=>Object.entries(values).map(([v,n])=>`<option value="${esc(v)}" ${String(selected)===v?'selected':''}>${esc(n)}</option>`).join('');
const link=(url,label,style='pale')=>`<a class="pc-btn ${style}" href="${esc(url)}">${esc(label)}</a>`;
const op=(key,id,style='pale')=>`<button type="button" data-op="${key}" data-id="${id}" class="${style}">${cat.actions[key]}</button>`;
const types=()=>Object.fromEntries(Object.entries(cat.types).map(([k,v])=>[k,v.label]));
function toast(text){
 const t=$('#pc-toast');t.textContent=text;t.hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>t.hidden=true,5000);
}
async function api(body,query=''){
 const upload=body instanceof FormData;
 const r=await fetch('event-api.php'+query,body?{method:'POST',headers:{'X-CSRF-Token':$('#admin-workspace').dataset.csrf,...(upload?{}:{'Content-Type':'application/json'})},body:upload?body:JSON.stringify(body)}:{cache:'no-store'});
 const result=await r.json();
 if(!r.ok||result.error)throw Error(result.error||'No se pudo guardar.');
 return result;
}
function changes(list){
 const label=(k,v)=>({delivery:cat.goals,personaje:cat.figures,fondo:cat.art,activo:{0:'Oculto',1:'Publicado'},tipo:types(),target:cat.targets}[k]?.[v]||v||'—');
 return `<div class="pc-changes"><div><b>Campo</b><b>Antes</b><b>Después</b></div>${list.map(([k,x,y])=>`<div><b>${esc(pretty[k]||cat.items[k]?.name||k)}</b><span>${esc(label(k,x))}</span><span>${esc(label(k,y))}</span></div>`).join('')}</div>`;
}
function historyList(){
 return `<h3>Actividad reciente</h3>${data.log.map(l=>`<details class="ev-history"><summary>${esc(cat.actions[l.action])} · #${l.event_id} · ${date(l.created_at)}<br><small>${esc(l.username||'Administración')} · ${esc(l.reason)}</small></summary>${changes(l.changes)}</details>`).join('')||'<p>Aún no se han guardado cambios.</p>'}`;
}
function list(){
 let state='all',page=0;
 const rows=data.events.sort((a,b)=>Object.keys(states).indexOf(a.state)-Object.keys(states).indexOf(b.state));
 root.innerHTML=`<header class="pc-banner ev-hero">${icon('events')}<div><small>CONTENIDO · CALENDARIO</small><h2>Eventos del Reino</h2><p>${rows.reduce((n,e)=>n+Number(e.claims),0)} premios entregados · Hora del juego ${date(data.now)}</p></div>${link('?new=1','＋ Crear evento','gold')}</header>
 <div class="ev-states">${Object.entries(states).map(([key,name])=>`<button type="button" class="pc-metric" data-filter="${key}"><b>${rows.filter(r=>key==='all'||r.state===key).length}</b>${name}</button>`).join('')}</div>
 <div class="pc-flex pc-tools"><input type="search" id="ev-search" aria-label="Buscar evento" placeholder="Nombre o número de evento"><select aria-label="Categoría" id="ev-category">${opts({'':'Todas las categorías',...types()})}</select><select aria-label="Premios" id="ev-kind">${opts({'':'Cualquier entrega',info:'Solo anuncios',real:'Con premio real'})}</select>${link('../eventos','Ver en el juego')}</div>
 <div id="ev-results"></div><div class="pc-box">${historyList()}</div>`;
 function render(){
  const term=$('#ev-search').value.trim().toLowerCase(),type=$('#ev-category').value,kind=$('#ev-kind').value;
  const found=rows.filter(e=>(state==='all'||e.state===state)&&(!type||type===e.tipo)&&(!kind||(kind==='info')===(e.delivery==='info'))&&(e.nombre.toLowerCase().includes(term)||String(e.id)===term.replace('#','')));
  root.querySelectorAll('[data-filter]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.filter===state));
  $('#ev-results').innerHTML=found.slice(page*12,page*12+12).map(e=>`<article class="ev-entry pc-box">
   <div class="ev-photo"><img loading="lazy" src="${esc(e.art)}" alt="">${e.character?`<img loading="lazy" src="${esc(e.character)}" alt="">`:''}</div>
   <div><div class="pc-flex">${badge(e.state)}<small>#${e.id} · ${esc(types()[e.tipo])} · Prioridad ${e.config.priority||0}</small></div><h3>${esc(e.nombre)}</h3><p>${date(e.fecha_inicio)} → ${date(e.fecha_fin)}</p></div>
   <div><b>${esc(cat.goals[e.delivery])}</b><div class="ev-prizes">${e.rewards.map(r=>`<span title="${esc(r.label)}"><img loading="lazy" src="${esc(r.icon)}" alt="${esc(r.label)}">${esc(r.value)}</span>`).join('')}</div><small>${e.claims} ${+e.claims===1?'entrega':'entregas'} · ${e.notices} ${+e.notices===1?'aviso':'avisos'}</small></div>
   <footer>${link('?id='+e.id,'Detalles','')}${['live','future'].includes(e.state)?op('pause',e.id):link('?copy='+e.id,'Duplicar')}</footer></article>`).join('')||'<div class="pc-note">No hay eventos con estos filtros.</div>';
  $('#ev-results').insertAdjacentHTML('beforeend',`<div class="pc-head"><small>${found.length} eventos</small>${found.length>12?`<div class="pc-flex"><button id="ev-prev" ${page?'':'disabled'}>Anterior</button>${page+1} / ${Math.ceil(found.length/12)}<button id="ev-next" ${(page+1)*12>=found.length?'disabled':''}>Siguiente</button></div>`:''}</div>`);
  for(const [s,d] of [['#ev-prev',-1],['#ev-next',1]])$(s)?.addEventListener('click',()=>{page+=d;render();$('.pc-tools').scrollIntoView({block:'center'});});
 }
 root.querySelectorAll('[data-filter]').forEach(b=>b.onclick=()=>{state=b.dataset.filter;page=0;render();});
 $('.pc-tools').oninput=()=>{page=0;render();};render();
}
function editor(){
 const base=data.events[0]||{},e=fresh?{...(copy?base:{}),id:0,version:'',activo:0,nombre:copy?('Copia de '+base.nombre).slice(0,100):'',tipo:copy?base.tipo:'libro',fecha_inicio:data.now,fecha_fin:new Date(Date.parse(data.now.replace(' ','T')+'Z')+7*86400000).toISOString().slice(0,19),config:copy?base.config:{delivery:'gift',puntos:100}}:base;
 current=e;
 const c=e.config, archived=e.state==='archived';
 const num=(key,label,min=0,max=1000000,value=c[key]??0,step=1)=>`<label>${label}<input type="number" name="${key}" min="${min}" max="${max}" step="${step}" value="${esc(value)}"></label>`;
 const txt=(key,label,max,ph='Automático')=>`<label>${label}<input name="${key}" maxlength="${max}" placeholder="${ph}" value="${esc(c[key])}"></label>`;
 const select=(key,label,options,v=c[key])=>`<label>${label}<select name="${key}">${opts(options,v)}</select></label>`;
 const actors={...cat.figures},art={...cat.art};
 let figure=e.personaje||'',scene=e.fondo||'';
 if(figure&&!(figure in actors)){
  const legacy=Object.keys(actors).find(k=>k.startsWith('art:'+e.tipo+'/'+figure+'.'));
  if(copy&&legacy)figure=legacy;else actors[figure]='Actual · '+figure;
 }
 if(scene&&!(scene in art)){
  if(copy)scene=scene==='evento-bg-20260421-042306-6aea96b7'?'imgs/mobile/events/genesis-garden-v1.webp':scene+'.png';
  else art[scene]='Actual · '+scene;
 }
 const extra=e.id?`<div class="pc-flex">${link('?copy='+source,'Duplicar')}${archived?op('restore',source):`${['live','future'].includes(e.state)?op('pause',source):e.state==='paused'?op('publish',source,'gold'):''}${e.state==='live'?op('end',source):''}${op('archive',source)}`}${!Number(e.claims)&&!Number(e.notices)?op('delete',source,'danger'):''}</div>`:'';
 root.innerHTML=`<header class="pc-banner">${icon('events')}<div><small>${e.id?'EVENTO #'+e.id:copy?'DUPLICAR EVENTO':'NUEVO EVENTO'}</small><h2>${esc(e.nombre||'Crea una aventura')}</h2><p>${e.id?states[e.state]+' · '+e.claims+(+e.claims===1?' entrega':' entregas'):'Empezará oculto hasta que lo publiques.'}</p></div>${link('eventos.php','‹ Todos')}</header>
 <div class="pc-head">${extra}${e.activo?link('../eventos/detalle?id='+source,'Ver en el juego'):''}</div>
 <div class="ev-layout"><div>
 <div class="ev-tabs">${['Evento','Portada','Premios',...(e.id?['Actividad']:[])].map((n,i)=>`<button type="button" class="pale" data-tab="${i}">${n}</button>`).join('')}</div>
 ${archived?'<p class="pc-note">Recupera el evento para editarlo. Quedará en pausa.</p>':''}
 <form id="ev-form" novalidate><fieldset ${archived?'disabled':''}>
 <section class="pc-box" data-section="0"><h3>Publicación</h3>
 <label>Nombre del evento<input name="nombre" required maxlength="100" value="${esc(e.nombre)}" placeholder="Ej. Las promesas del desierto"></label>
 <div class="pc-flex">${select('tipo','Categoría',types(),e.tipo)}${select('activo','Visibilidad',{0:'Oculto · En pausa',1:'Publicar según fechas'},e.activo)}</div>
 <div class="pc-flex">${['fecha_inicio','fecha_fin'].map((k,i)=>`<label>${i?'Cierre':'Inicio'}<input type="datetime-local" name="${k}" step="1" required value="${esc(e[k].replace(' ','T'))}"></label>`).join('')}</div>
 <small>Hora de Bogotá · Ahora ${date(data.now)}. Los publicados con inicio futuro aparecen en Próximamente.</small>
 <div class="pc-flex">${num('priority','Prioridad · 0 a 999',0,999)}${txt('eyebrow','Antetítulo',55)}</div><small>La prioridad más alta aparece primero en cada pestaña.</small>
 <label>Descripción<textarea name="description" rows="3" maxlength="350" placeholder="Se usará la descripción de la categoría">${esc(c.description)}</textarea></label>
 <div class="pc-flex">${select('target','Destino',{'':'Según categoría',...cat.targets})}${txt('cta','Texto del botón',40)}</div></section>
 <section class="pc-box" data-section="1" hidden><h3>Ilustración del evento</h3>
 ${select('fondo','Paisaje',art,scene)}
 <div class="ev-gallery">${Object.entries(art).filter(([path])=>path.startsWith('imgs/mobile/')).map(([path,name])=>`<button type="button" title="${esc(name)}" data-art="${esc(path)}"><img loading="lazy" src="../${esc(path)}" alt="${esc(name)}"></button>`).join('')}</div>
 <label>Añadir al catálogo de fondos<input type="file" id="ev-upload" accept="image/png,image/jpeg,image/webp,image/gif,image/avif"></label>
 <small id="ev-upload-note">Preferible WebP de 960 × 720 px. La imagen se guarda al seleccionarla.</small>
 ${select('personaje','Figura o compañero',actors,figure)}
 <div class="pc-flex">${num('focus','Altura del paisaje (%)',0,100,c.focus??48)}${num('position','Centro de figura (%)',15,85,c.position??50)}${num('size','Escala (%)',40,120,c.size??100)}</div></section>
 <section class="pc-box" data-section="2" hidden><h3>Cómo se consigue</h3>
 ${select('delivery','Entrega',cat.goals,c.delivery||'info')}
 <div id="ev-fact"></div>
 <div id="ev-goal"><div class="pc-flex">${num('goal','Meta',1,1000000,c.goal??1)}${num('from_level','Desde nivel',1,1980,c.from_level??'')}${num('to_level','Hasta nivel',1,1980,c.to_level??'')}</div><small>Deja ambos niveles vacíos para contar todo el Camino. Se comprueban las partidas guardadas dentro de las fechas del evento.</small></div>
 <p class="pc-note" id="ev-rule"></p>
 <div class="pc-flex">${num('cofres','Cofres',0,20)}${txt('rareza','Rareza del cofre',22,'Ej. Épica')}</div>
 <h3 id="ev-payout">Contenido</h3>
 <div class="ev-wallet">${[['puntos','Puntos','imgs/puntos-ui.webp'],['premio','Sabiduría','imgs/sabiduria-ui.webp'],['xp','XP base','imgs/xp-ui.webp'],...Object.entries(cat.items).map(([k,v])=>[k,v.name,v.icon])].map(([key,label,path])=>`<div ${['puntos','premio'].includes(key)?'':'data-real'}>${num(key,`<span><img src="../${esc(path)}" alt="">${esc(label)}</span>`,0,cat.items[key]?100:1000000)}</div>`).join('')}</div>
 ${num('bonus_xp','Factor de XP',0,100,c.bonus_xp??1,0.01)}
 <div data-real><small>El factor multiplica solo la XP base de este premio. De 0 a 1 se conserva la base. El total se redondea por cofre.</small>
 ${select('companion','Compañero único',{'':'Ninguno',...Object.fromEntries(Object.entries(cat.cast).filter(([,v])=>!v.initial).map(([k,v])=>[k,v.name]))})}<small>Si ya está en la colección, se conservan los demás premios sin duplicarlo.</small></div>
 <b id="ev-total"></b></section>
 </fieldset>
 <footer class="ev-save" ${archived?'hidden':''}><button type="button" class="pale ev-mobile" id="ev-show">Vista previa</button><button class="gold" type="submit">${e.id?'Revisar cambios':'Revisar creación'}</button></footer></form>
 ${e.id?`<section data-section="3" hidden><div class="pc-box"><h3>Premios entregados · ${e.claims}</h3><input type="search" id="ev-person" placeholder="Nombre o ID del jugador" aria-label="Buscar entregas"><div id="ev-receipts"></div></div>
 <div class="pc-box"><div class="pc-head"><h3>Avisos vinculados</h3>${link('modales.php','Gestionar avisos')}</div>${data.links.map(a=>`<p>${esc(a.titulo)} · ${a.activo?'Activo':'Inactivo'}</p>`).join('')||'<p>Sin avisos.</p>'}</div><div class="pc-box">${historyList()}</div></section>`:''}
 </div><aside class="pc-box ev-preview" id="ev-sample"><div class="pc-head"><h3>Así se verá en el juego</h3><button type="button" class="pale ev-mobile" id="ev-return">Editar</button></div><p id="ev-status"></p>
 <div id="ev-shadow"></div><p id="ev-target"></p></aside></div>`;
 const form=$('#ev-form'),f=form.elements;
 const shadow=$('#ev-shadow').attachShadow({mode:'open'});
 shadow.innerHTML='<link rel="stylesheet" href="../css/events-mobile.css?v=2"><style>*{box-sizing:border-box}.event-landscape-art{animation:none}.event-adventure{margin:0 0 6px}</style><div inert></div>';
 let timer,seq=0;
 function tab(i){
  root.querySelectorAll('[data-tab]').forEach(b=>b.setAttribute('aria-pressed',+b.dataset.tab===i));
  root.querySelectorAll('[data-section]').forEach(b=>b.hidden=+b.dataset.section!==i);
  form.hidden=i===3;if(i===3)receipts();
 }
 root.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>tab(+b.dataset.tab));
 function fact(){
  const field=cat.types[f.tipo.value].fields[0];
  $('#ev-fact').innerHTML=field.key==='cofres'?'':num('fact',field.label,field.min,1000000,c[field.key]??field.default);
 }
 function refresh(){
  const mode=f.delivery.value,info=mode==='info';
  $('#ev-fact').hidden=!info;$('#ev-goal').hidden=info||mode==='gift';
  root.querySelectorAll('[data-real]').forEach(el=>el.hidden=info);
  $('#ev-rule').textContent=info?'Solo se anuncian las cifras. El jugador no recibe un pago.':'Una entrega por jugador. Si indicas cofres, escribe las cantidades por cofre. Todos se abren juntos. Con cero cofres se entrega un paquete directo.';
  $('#ev-payout').textContent=info?'Premios anunciados':+f.cofres.value?'Contenido de cada cofre':'Premio directo';
  root.querySelectorAll('[data-art]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.art===f.fondo.value));
  clearTimeout(timer);const stamp=++seq;
  if(archived)form.querySelector('fieldset').disabled=false;
  const body=readForm();
  if(archived)form.querySelector('fieldset').disabled=true;
  $('#ev-total').textContent='';$('#ev-status').textContent='Actualizando…';
  timer=setTimeout(async()=>{
   try{
    if(archived)body.operation='restore';
    const p=await api({...body,action:'preview'});
    if(stamp!==seq)return;
    shadow.querySelector('div').innerHTML=p.html;
    $('#ev-status').textContent=p.task;
    $('#ev-target').textContent='Botón del detalle · '+p.cta;
    $('#ev-total').textContent='Total por jugador · '+(p.summary||'Sin premios');
   }catch(err){if(stamp===seq){$('#ev-status').textContent=err.message;$('#ev-total').textContent=err.message;}}
  },230);
 }
 form.oninput=evt=>{dirty=true;if(evt.target===f.tipo)fact();refresh();};
 root.querySelectorAll('[data-art]').forEach(b=>b.onclick=()=>{f.fondo.value=b.dataset.art;dirty=true;refresh();});
 $('#ev-upload').onchange=async evt=>{
  const file=evt.target.files[0];if(!file)return;
  const body=new FormData();body.append('image',file);
  const note=$('#ev-upload-note'),submit=form.querySelector('[type=submit]');submit.disabled=true;evt.target.disabled=true;
  note.textContent='Subiendo paisaje…';
  try{
   const {file:path}=await api(body);f.fondo.add(new Option(path,path,true,true));
   note.textContent='Fondo añadido al catálogo.';dirty=true;refresh();
  }catch(err){note.textContent=err.message;}
  finally{submit.disabled=false;evt.target.disabled=false;evt.target.value='';}
 };
 form.onsubmit=evt=>{evt.preventDefault();if(form.hidden||archived)return;
  const invalid=form.querySelector('section:not([hidden]) :invalid');
  if(invalid&&invalid.getClientRects().length){invalid.reportValidity();return;}
  review(readForm());
 };
 $('#ev-show').onclick=()=>$('#ev-sample').scrollIntoView({block:'start'});
 $('#ev-return').onclick=()=>$('.ev-tabs').scrollIntoView({block:'start'});
 if(e.id)$('#ev-person').oninput=()=>receipts();
 fact();tab(0);refresh();
}
function readForm(){
 const values=Object.fromEntries(new FormData($('#ev-form')));
 return {...values,id:current.id,version:current.version,operation:current.id?'save':'create'};
}
let searchSeq=0;
async function receipts(page=0){
 const stamp=++searchSeq;
 try{
  const r=await api(null,`?id=${source}&receipts=1&page=${page}&q=${encodeURIComponent($('#ev-person').value)}`);
  if(stamp!==searchSeq)return;
  $('#ev-receipts').innerHTML=r.rows.map(a=>`<div class="pc-row"><div><a href="jugador?player=${esc(a.player_id)}">${esc(a.username)} · ${esc(a.player_id)}</a>${a.is_test?' (prueba)':''}<p>${esc(a.summary)}</p><small>${date(a.created_at)}</small></div></div>`).join('')||'<p>Sin entregas para mostrar.</p>';
  const more=$('#ev-receipts');
  if(page||r.more)more.insertAdjacentHTML('beforeend',`<button id="ev-older" ${page?'':'disabled'}>Anterior</button> <button id="ev-newer" ${r.more?'':'disabled'}>Siguiente</button>`);
  if(page)$('#ev-older').onclick=()=>receipts(page-1);
  if(r.more)$('#ev-newer').onclick=()=>receipts(page+1);
 }catch(err){toast(err.message);}
}
async function review(body){
 try{
  const p=await api({...body,action:'review'}),del=body.operation==='delete';
  dialog.innerHTML=`<form><h2 id="ev-title">${cat.actions[body.operation]}</h2>
  <p><strong>${esc(p.name)}</strong> · ${badge(p.state)}</p>
  ${dirty&&!['save','create'].includes(body.operation)?'<p class="pc-note">Se descartará la edición pendiente.</p>':''}
  <p class="pc-note">${del?'Esta acción es permanente.':esc(p.task)+'<br>'+esc(p.summary)}<br>${p.claims} entregas anteriores se conservan · ${p.links} avisos vinculados</p>
  ${changes(p.changes)}
  ${del?`<label>Escribe ${body.id} para eliminar<input name="confirmId" required pattern="${body.id}" inputmode="numeric"></label>`:''}
  <label>Motivo para el historial<input required minlength="3" maxlength="220" name="reason"></label><p role="alert"></p>
  <footer><button type="button" class="pale">Cancelar</button><button type="submit" class="${del?'danger':'gold'}">Confirmar</button></footer></form>`;
  dialog.querySelector('button').onclick=()=>dialog.close();
  dialog.querySelector('form').onsubmit=async evt=>{
   evt.preventDefault();const f=evt.target.elements,submit=dialog.querySelector('[type=submit]');submit.disabled=true;
   try{
    const result=await api({action:'apply',ticket:p.ticket,reason:f.reason.value,confirm:f.confirmId?.value});
    dirty=false;sessionStorage.setItem('ev-ok','Cambios guardados');
    location.href=(source||fresh)&&result.id?'eventos.php?id='+result.id:'eventos.php';
   }catch(err){dialog.querySelector('[role=alert]').textContent=err.message;submit.disabled=false;}
  };
  dialog.showModal();dialog.scrollTop=0;
 }catch(err){toast(err.message);}
}
root.addEventListener('click',evt=>{
 const b=evt.target.closest('[data-op]');if(!b)return;
 const row=data.events.find(e=>Number(e.id)===+b.dataset.id);
 review({operation:b.dataset.op,id:row.id,version:row.version});
});
window.addEventListener('beforeunload',evt=>{if(dirty){evt.preventDefault();evt.returnValue=true;}});
window.addEventListener('pageshow',evt=>{if(evt.persisted&&!dirty)location.reload();});
api(null,source?'?id='+source:'').then(result=>{
 data=result;cat=data.cat;
 if(source||fresh)editor();else list();
 if(sessionStorage.getItem('ev-ok')){toast('Cambios guardados');sessionStorage.removeItem('ev-ok');}
}).catch(err=>{root.textContent=err.message;});
})();
