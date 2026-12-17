(() => {
'use strict';
const $=s=>document.querySelector(s),root=$('#ds-view');
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const pic=k=>`<img alt="" src="../imgs/mobile/discipline/${['warning','last','stop','return'].includes(k)?k+'-v2.webp':k+'-v1.svg'}">`;
const scenarios={ds0:'Disciplina · Sin avisos',ds1:'Un abandono',ds2:'Dos abandonos',dsLast:'Antes de la suspensión',ds15:'Descanso de 15 minutos',ds30:'Descanso de 30 segundos',dsDone:'Suspensión cumplida',dsDebt:'Deudor',dsNear:'A un punto de salir de Deudor'};
const labels={active:'Suspendidos',automatic:'Automáticas',manual:'Administrativas',first_warning:'Primer aviso',last_warning:'Último aviso',today:'Abandonos hoy',period:'Abandonos del período',points:'Puntos descontados',negative:'Saldo negativo',served:'Cumplidas',removed:'Retiradas',enabled:'Penalizaciones activas',hours:'Ciclo en horas',renew:'Reiniciar el plazo tras cada abandono',resetWin:'Reiniciar el ciclo al ganar',streak:'Reiniciar rachas al abandonar',campaign:'Campaña',room:'Sala',recoverMinutes:'Minutos sin actividad',interrupted:'Intentos interrumpidos',notify:'Notificaciones del juego',guide:'Consejo de Peregrino o Peregrina',debt:'Mostrar Deudor',threshold:'Saldo inferior a',appearance:'Marco de Deudor',stages:'Etapas'};
const text=v=>typeof v==='boolean'?(v?'Sí':'No'):v??'—';
const stamp=n=>n?new Date((n-18000)*1000).toISOString().slice(0,19).replace('T',' '):'—';
const options=(obj,value)=>Object.entries(obj).map(([k,n])=>`<option value="${esc(k)}" ${k===value?'selected':''}>${esc(n)}</option>`).join('');
const inp=(k,label,v='',type='text',attr='')=>`<label>${esc(label)}<input name="${k}" type="${type}" value="${esc(v)}" ${attr}></label>`;
const sel=(k,label,obj,v)=>`<label>${label}<select name="${k}">${options(obj,v)}</select></label>`;
const check=(k,v,label=labels[k])=>`<label class="ds-check"><input type="checkbox" name="${k}" ${v?'checked':''}> ${label}</label>`;
const timeLeft=(ends,now)=>`<b class="ds-time" data-left="${Math.max(0,ends-now)}" data-start="${performance.now()}"></b>`;
function clocks(){
 for(const node of document.querySelectorAll('.ds-time')){
  const t=Math.max(0,Math.ceil(+node.dataset.left-(performance.now()-node.dataset.start)/1000));
  node.textContent=t?[Math.floor(t/3600),Math.floor(t/60)%60,t%60].map(v=>String(v).padStart(2,'0')).join(':'):'Cumplida';
 }
}
setInterval(()=>{if(!document.hidden)clocks()},1000);
async function api(q='',body){
 const r=await fetch('discipline-api.php?'+q,body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':$('#admin-workspace').dataset.csrf},body:JSON.stringify(body)}:{cache:'no-store'});
 const d=await r.json();if(!r.ok||d.error)throw Error(d.error||'Recarga la página.');return d;
}
let tt;
function toast(msg){
 const el=$('#pc-toast');el.textContent=msg;el.hidden=false;clearTimeout(tt);tt=setTimeout(()=>el.hidden=true,5500);
}
function rulesSummary(list){
 return list.map((s,i)=>`<p><b>${i+1} · ${s.cost} pts · ${s.minutes} min</b> · ${esc(s.title)} · ${s.notify?'Con aviso':'Sin aviso'} · ${esc(s.type)}<br>${esc(s.text)}</p>`).join('');
}
async function review(payload,name,done){
 try{
  const d=await api('',{...payload,action:'preview'});
  const modal=document.createElement('dialog');modal.setAttribute('aria-label','Revisar cambios');
  const display=v=>Array.isArray(v)?rulesSummary(v):esc(text(v));
  modal.innerHTML=`<h2>Revisar cambios</h2><p>${esc(name)} · ${esc(payload.reason)}</p><div class="pc-changes"><div><b>Campo</b><b>Antes</b><b>Después</b></div>${d.changes.map(([k,x,y])=>`<div><strong>${esc(labels[k]||k)}</strong><span>${display(x)}</span><span>${display(y)}</span></div>`).join('')}</div><p role="alert"></p><footer><button class="pale">Cancelar</button><button class="gold">Confirmar</button></footer>`;
  $('#admin-workspace').append(modal);modal.onclose=()=>modal.remove();
  modal.querySelector('.pale').onclick=()=>modal.close();
  modal.querySelector('.gold').onclick=async e=>{
   e.target.disabled=true;
   try{await api('',{action:'apply',ticket:d.token});modal.close();toast('Cambio registrado.');done();}
   catch(err){modal.querySelector('[role=alert]').textContent=err.message;}
  };modal.showModal();
 }catch(err){toast(err.message);}
}
function pager(parent,page,more,fn){
 if(!page&&!more)return;
 const bar=document.createElement('div');bar.className='pc-head';
 bar.innerHTML=`<button ${page?'':'disabled'}>Anterior</button> Página ${page+1} <button ${more?'':'disabled'}>Siguiente</button>`;
 bar.firstChild.onclick=()=>fn(page-1);bar.lastChild.onclick=()=>fn(page+1);parent.append(bar);
}
const state=(b,now)=>b.status==='removed'?'Retirada':b.ends<=now||b.status==='served'?'Cumplida':'Activa';
const origin=b=>b.origin==='admin'?'Administrativa':'Automática';
async function detail(node,id,editable=true,page=0){
 node.innerHTML='Consultando historial…';node.classList.add('ds');
 try{
  const d=await api('player='+id+'&page='+page);
  const {player:u,ban:b,cycle:c,next:w,now}=d;
  const ops=Object.fromEntries(Object.entries(d.actions).filter(([k])=>['clear','refund',...(b?['extend','reduce','date','remove']:['suspend'])].includes(k)));
  node.innerHTML=`<div class="pc-box"><div class="pc-flex">${pic(b?'lock':w.kind)}<div><h3>${b?'Descanso obligatorio':'Disponible para jugar'}</h3>${b?timeLeft(b.ends,now):''} <span class="pc-tag">${c.strikes} / ${w.limit} abandonos</span></div></div>
  ${b?`<p>${esc(b.reason)} · ${origin(b)}<br>${stamp(b.started)} → ${stamp(b.ends)}</p>`:''}
  <p>Cierre del ciclo · ${stamp(c.expires)}</p><p>Saldo · <b>${u.points} pts</b> ${d.debt?' · Deudor · Faltan '+d.debt+' pts':''}</p>
  <div class="pc-note"><strong>Próxima salida · −${w.penalty} pts</strong><p>${esc(w.message)}</p></div>
  <footer><a class="pc-btn pale" href="discipline">Panel global</a>${u.is_test?'<a class="pc-btn pale" href="#lab">Laboratorio</a>':''}<button id="ds-refresh">Actualizar</button></footer></div>
  ${editable?`<form class="pc-box" id="ds-action"><h3>Gestionar descanso y advertencias</h3>${sel('type','Operación',ops)}<div id="ds-amount"></div>
  ${inp('reason','Motivo del cambio','','text','required maxlength="200"')}<p>Retirar un descanso inicia otro ciclo. La devolución de puntos se tramita aparte.</p>
  <button class="gold">Revisar cambio</button></form>`:''}
  <div class="pc-box"><h3>Suspensiones</h3>${d.bans.map(x=>`<details><summary>${state(x,now)} · ${stamp(x.started)} · ${origin(x)}</summary><p>Hasta ${stamp(x.ends)} · ${esc(x.reason)} · ${x.strikes} abandonos · −${x.penalty} pts</p></details>`).join('')||'<p>Sin registros en esta página.</p>'}
  <h3>Abandonos</h3>${d.exits.map(x=>`<p>${esc(x.abandoned_at)} · Nivel ${x.level_id} · −${x.penalty_points} pts · ${x.points_before} → ${x.points_after}</p>`).join('')||'<p>Sin abandonos en esta página.</p>'}
  <h3>Auditoría</h3>${d.events.map(x=>`<details><summary>${esc(x.created_at)} · ${esc(d.actions[x.kind]||({served:'Cumplida',abandon:'Abandono',exit:'Salida libre',lab:'Laboratorio'})[x.kind])} · ${esc(x.username||'Sistema')}</summary><p>${esc(x.reason)} · Saldo ${x.balance_before} → ${x.balance_after}</p><pre>${esc(JSON.stringify(JSON.parse(x.snapshot),null,2))}</pre></details>`).join('')||'<p>Sin movimientos en esta página.</p>'}</div>`;
  clocks();node.querySelector('#ds-refresh').onclick=()=>detail(node,id,editable);
  pager(node,page,d.more,n=>detail(node,id,editable,n));
  if(!editable)return;
  const form=node.querySelector('#ds-action'),f=form.elements;
  const input=()=>{const k=f.type.value;
   node.querySelector('#ds-amount').innerHTML=k==='date'?inp('end','Nuevo fin · Bogotá',stamp(b.ends).replace(' ','T'),'datetime-local','required step="1"'):['clear','remove'].includes(k)?'':inp('amount',k==='refund'?'Puntos a devolver':'Minutos',k==='refund'?1:15,'number','required min="1"');
  };f.type.onchange=input;input();
  form.onsubmit=e=>{
   e.preventDefault();
   review({player:id,type:f.type.value,reason:f.reason.value,amount:Number(f.amount?.value||0),end:f.end?Date.parse(f.end.value+'-05:00')/1000:0},u.username+' · '+id,()=>location.reload());
  };
 }catch(err){node.textContent=err.message;}
}
window.DisciplineAdmin={detail,scenarios};
if(!root)return;
const status={active:'Suspensiones activas',all:'Todos los jugadores',history:'Toda suspensión',first:'Primer aviso',last:'Último aviso',negative:'Saldo negativo',served:'Cumplidas',removed:'Retiradas'};
let draft;
function config(v){
 const c=draft??=structuredClone(v.cfg),list=c.stages;
 const stage=(s,i)=>`<article class="pc-box ds-stage" data-i="${i}"><div class="pc-flex">${pic(s.type)}<h3>Abandono ${i+1}</h3><button type="button" data-op="-1" ${i?'':'disabled'} aria-label="Subir">↑</button><button type="button" data-op="1" ${i+1===list.length?'disabled':''} aria-label="Bajar">↓</button><button type="button" data-op="0" class="danger" ${list.length>1?'':'disabled'}>Quitar</button></div>
 <div class="pc-flex">${inp('cost','Puntos',s.cost,'number','min="0" required')}${inp('minutes','Descanso en minutos',s.minutes,'number','min="0" required')}${sel('type','Icono',{warning:'Aviso',last:'Último aviso',stop:'Suspensión'},s.type)}</div>
 ${inp('title','Título',s.title,'text','required maxlength="70"')}<label>Mensaje<textarea name="text" required maxlength="320" rows="3">${esc(s.text)}</textarea></label>${check('notify',s.notify,'Enviar aviso a la bandeja')}</article>`;
 const tools=$('#ds-main');
 tools.innerHTML=`<form id="ds-rules"><section class="pc-box"><h3>Reglas · Versión ${c.revision}</h3><p>Los cambios se aplican a futuras salidas. Los descansos vigentes conservan sus plazos y modos.</p>
 <div class="pc-grid">${['enabled','renew','resetWin','streak','notify','guide'].map(k=>check(k,c[k])).join('')}</div>
 <div class="pc-flex">${inp('hours',labels.hours,c.hours,'number','min="1" max="8760" required')}${sel('interrupted',labels.interrupted,{expire:'Cerrar sin penalización',keep:'Conservar hasta retomar'},c.interrupted)}${inp('recoverMinutes',labels.recoverMinutes,c.recoverMinutes,'number','min="1" max="43200" required')}</div>
 <h4>Bloquear inicios durante la suspensión</h4><div class="pc-flex">${check('campaign',c.campaign)}${check('room',c.room)}</div>
 <div class="pc-flex">Deudor · Saldo inferior a cero ${sel('appearance','Marco',{silver:'Plata',slate:'Pizarra'},c.appearance)}</div></section>
 <div class="pc-head"><h3>Etapas · ${list.length}</h3><button id="ds-add" type="button">＋ Añadir etapa</button></div>
 <p class="pc-note">La primera suspensión alcanzada cierra el ciclo. La última etapa debe incluir un descanso. Variables disponibles {coste}, {numero}, {limite}, {duracion}, {pausa} y {ciclo}.</p>
 <div id="ds-steps">${list.map(stage).join('')}</div>
 <div class="pc-box">${inp('reason','Motivo de la publicación',c.reason||'','text','required maxlength="200"')}<button class="gold">Revisar y publicar</button></div></form>
 <div class="pc-box"><h3>Versiones anteriores</h3>${v.versions.map(x=>`<details><summary>v${x.revision} · ${esc(x.created_at)} · ${esc(x.username||'Sistema')} · ${esc(x.reason)}</summary><pre>${esc(JSON.stringify(JSON.parse(x.config),null,2))}</pre><button data-reuse="${x.revision}">Cargar como borrador</button></details>`).join('')}</div>`;
 const form=$('#ds-rules');
 form.oninput=e=>{
  const f=e.target,box=f.closest('[data-i]'),target=box?list[box.dataset.i]:c;
  target[f.name]=f.type==='checkbox'?f.checked:f.type==='number'?Number(f.value):f.value;
  if(f.name==='type')box.querySelector('img').src='../imgs/mobile/discipline/'+f.value+'-v2.webp';
 };
 tools.onclick=e=>{
  const b=e.target.closest('button');if(!b)return;
  if(b.dataset.reuse){draft={...JSON.parse(v.versions.find(x=>x.revision==b.dataset.reuse).config),revision:c.revision};config(v);tools.scrollIntoView();return;}
  if(b.id==='ds-add'){
   list.splice(list.length-1,0,{type:'warning',minutes:0,cost:25,title:'¿Dejar este desafío?',text:'Perderás {coste}. El descanso llegará al acumular {limite}.',notify:true});config(v);document.querySelectorAll('.ds-stage')[list.length-2].scrollIntoView({block:'center'});return;
  }
  if(b.dataset.op!=null){
   const i=+b.closest('[data-i]').dataset.i,j=i+Number(b.dataset.op);
   if(j===i)list.splice(i,1);else [list[i],list[j]]=[list[j],list[i]];
   config(v);
  }
 };
 form.onsubmit=e=>{e.preventDefault();review({type:'rules',config:c,reason:form.elements.reason.value},'Todos los jugadores',()=>location.reload());};
}

root.innerHTML=`<header class="pc-banner">${pic('lock')}<div><small>COMUNIDAD · CAMINO AL REINO</small><h2>Disciplina y sanciones</h2><p>Descansos de juego y recuperación · Hora de Bogotá</p></div><a class="pc-btn pale" href="usuarios">Jugadores</a></header>
<nav class="pc-head"><a class="pc-btn" href="#list">Resumen y jugadores</a><a class="pc-btn gold" href="#rules">Configurar etapas</a></nav>
<form class="pc-box" id="ds-filter"><div class="pc-flex">${inp('from','Desde','','date')}${inp('to','Hasta','','date')}${sel('status','Estado',status)}${sel('origin','Origen',{'':'Todos',auto:'Automático',admin:'Administrativo'})}</div>
<div class="pc-flex">${inp('q','Nombre o Player ID')}${inp('reason','Motivo')}<button>Filtrar</button></div></form><div id="ds-main"></div>`;
const filter=$('#ds-filter');
let serial=0;
async function report(page=0){
 const main=$('#ds-main'),rules=location.hash==='#rules',ticket=++serial;
 filter.hidden=rules;main.onclick=null;
 const args=new URLSearchParams(new FormData(filter));args.set('page',page);
 try{
  const d=await api(rules?'':args.toString());if(ticket!==serial)return;
  if(rules){config(d);return;}
  const max=Math.max(...d.trend.map(t=>+t.total),1);
  main.innerHTML=`<p>Totales de cuentas reales. Las fechas delimitan los abandonos del período, los descuentos y el inicio de las sanciones de la lista.</p>
  <div class="ds-metrics">${Object.entries(d.stats).map(([k,v])=>`<div class="pc-box"><strong>${v}</strong>${labels[k]}</div>`).join('')}</div>
  ${d.trend.length>1?`<div class="pc-box"><h3>Abandonos · Últimos días con actividad</h3><div class="ds-chart">${d.trend.map(t=>`<div title="${t.day} · ${t.cost} pts">${t.total}<i style="height:${Math.round(76*t.total/max)}px"></i>${t.day.slice(5)}</div>`).join('')}</div></div>`:''}
  <h3>${esc(status[filter.elements.status.value])}</h3>
  ${d.rows.map(u=>`<article class="pc-row"><img class="pc-face" loading="lazy" alt="" src="../${esc(d.portraits[u.avatar]||d.portraits.peregrino)}"><div><strong>${esc(u.username)}</strong><p>ID ${u.player_id} · ${u.points} pts</p><small>Ciclo actual · ${u.strikes} salidas</small></div>
  <div>${u.status?`<b>${state(u,d.now)} · ${origin(u)}</b><p>${esc(u.reason)}</p><small>${stamp(u.started)} → ${stamp(u.ends)}</small> ${state(u,d.now)==='Activa'?timeLeft(u.ends,d.now):''}`:'Sin suspensión'}</div>
  <a class="pc-btn" href="jugador?player=${u.player_id}#discipline">Gestionar</a></article>`).join('')||'<p class="pc-note">Sin resultados. Elige Todos los jugadores para aplicar una suspensión.</p>'}`;
  pager(main,d.page,d.more,report);clocks();
 }catch(err){main.textContent=err.message;}
}
filter.onsubmit=e=>{e.preventDefault();report();};
window.addEventListener('hashchange',()=>report());report();
})();
