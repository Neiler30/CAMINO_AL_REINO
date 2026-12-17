(()=>{
'use strict';
const $=id=>document.getElementById(id),root=$('admin-workspace'),view=$('cc-view'),dialog=$('cc-dialog'),gid=Number(root.dataset.clan);
const esc=s=>String(s??'').replace(/[&<>"']/g,k=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[k]));
const val=id=>$(id)?.value,fmt=n=>Number(n||0).toLocaleString('es-CO');
const fields={points:'Puntos',xp:'Experiencia',sabiduria:'Sabiduría',avatar:'Personaje',title:'Título'};
const tabs={home:['Resumen','clan'],identity:['Identidad','home-logo'],members:['Miembros','profile'],requests:['Solicitudes','events'],invites:['Invitaciones','clan'],resources:['Recursos y premios','gift'],notice:['Avisos','bible'],history:['Historial','path'],state:['Estado del clan','heart']};
const art=(p,cls='')=>`<img class="${cls}" src="../${esc(p)}" loading="${cls==='cc-shield'?'eager':'lazy'}" alt="">`;
const icon=k=>art('imgs/mobile/icons/'+k+'-v1.webp');
const face=m=>art(data.portraits[m.avatar]||data.portraits.peregrino,'pc-face');
const shield=id=>art(data.shields[id]||data.shields[1],'cc-shield');
const tag=(s,c='')=>`<span class="pc-tag ${c}">${esc(s)}</span>`;
const btn=(a,title,cls='',k='',off=false)=>`<button type="button" data-act="${a}" data-key="${esc(k)}" class="${cls}" ${off?'disabled':''}>${esc(title)}</button>`;
const box=s=>`<div class="pc-box">${s}</div>`,note=s=>`<p class="pc-note">${esc(s)}</p>`;
const input=(id,label,v='',more='')=>`<label>${esc(label)}<input id="${id}" value="${esc(v)}" ${more}></label>`;
const select=(id,label,choices,v='')=>`<label>${esc(label)}<select id="${id}">${(Array.isArray(choices)?choices:Object.entries(choices)).map(([k,s])=>`<option value="${esc(k)}" ${String(v)===k?'selected':''}>${esc(s)}</option>`).join('')}</select></label>`;
const row=(left,title,body,right='')=>`<div class="pc-row">${left}<div><b>${esc(title)}</b><p>${esc(body)}</p></div><footer>${right}</footer></div>`;
const link=m=>`<a class="pc-btn pale" href="jugador?player=${esc(m.player_id)}">Ficha</a>`;
const ids=()=>[...view.querySelectorAll('[data-member]:checked')].map(i=>i.value);
const current=()=>Object.hasOwn(tabs,location.hash.slice(1))?location.hash.slice(1):'home';
let data,g,catalog,draft,request,chosen,timer,recipient,serial=0,lookup=0,busy=false;
async function api(params={},body){
 const response=await fetch('clan-api.php?'+new URLSearchParams({clan:gid,...params}),{method:body?'POST':'GET',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:body?JSON.stringify(body):undefined});
 const json=await response.json();if(!response.ok)throw Error(json.error||'Recarga la ficha.');return json
}
function toast(s){
 if(dialog.open){$('cc-error').textContent=s;return}
 clearTimeout(timer);$('pc-toast').textContent=s;$('pc-toast').hidden=false;timer=setTimeout(()=>$('pc-toast').hidden=true,4500)
}
function modal(title,body,actions=''){
 dialog.innerHTML=`<h2 id="cc-title">${esc(title)}</h2>${body}<p id="cc-error" role="alert"></p><footer>${btn('close','Cerrar','pale')}${actions}</footer>`;
 if(!dialog.open)dialog.showModal();dialog.scrollTop=0
}
function diff(rows){
 return `<div class="pc-changes"><div><b>Cambio</b><b>Antes</b><b>Después</b></div>${rows.map(([k,a,b])=>`<div><span>${esc(k.split(' · ').map(w=>Object.hasOwn(fields,w)?fields[w]:w).join(' · '))}</span><span>${esc(a??'—')}</span><b>${esc(b??'—')}</b></div>`).join('')}</div>`
}
function review(op,hint=''){
 if(op.players&&!op.players.length)throw Error('Elige al menos un miembro.');
 draft=op;
 modal(data.actions[op.type],`<p>${esc(g?.name||op.name)}${op.players?' · '+op.players.length+' destinatarios':''}</p>`+(hint?note(hint):'')+input('why','Motivo del cambio','','maxlength="160" placeholder="Se guardará en el historial"'),btn('preview','Previsualizar','gold'))
}
async function preview(){
 request={op:draft,reason:val('why').trim()};
 if(!request.reason)throw Error('Indica el motivo.');
 const result=await api({},{...request,action:'preview'});
 request.ticket=result.token;
 modal('Revisar cambios',`<p>${esc(data.actions[draft.type])} · ${esc(request.reason)}</p>`+diff(result.changes)+(result.critical?input('confirm','Escribe '+gid+' para confirmar el clan','','inputmode="numeric" autocomplete="off"'):'')+note('Esta vista previa caduca en cinco minutos.'),btn('apply','Confirmar cambios','gold'))
}
async function apply(){
 const r=await api({},{...request,action:'apply',confirm:val('confirm')});
 dialog.close();
 if(!gid){location.href='clanes.php?clan='+r.id;return}
 await refresh();toast('Cambios guardados en el historial.')
}
function directory(){
 const q=Object.fromEntries(new URLSearchParams(location.search)),c=data.counts;
 view.innerHTML=`<header class="pc-banner cc-camp">${icon('clan')}<div><small>COMUNIDAD · CAMINO AL REINO</small><h2>Clanes</h2><p>Administra los campamentos del Reino.</p></div>${btn('create','＋ Fundar clan','gold')}</header>
 <div class="pc-counts">${[['total','Clanes','all'],['active','Activos','active'],['members','Miembros','all'],['requests','Solicitudes','pending'],['invites','Invitaciones','invites'],['paused','Inactivos','paused']].map(([k,label,f])=>`<a class="${(q.filter||'all')===f&&k!=='members'?'chosen':''}" href="?filter=${f}"><strong>${fmt(c[k])}</strong>${label}</a>`).join('')}</div>
 <form class="pc-tools pc-flex" method="get"><input aria-label="Buscar clan, líder o miembro" name="q" placeholder="Buscar clan, miembro o ID" value="${esc(q.q)}">
 ${select('filter','Estado',{all:'Todos',active:'Activos',open:'Con cupos',pending:'Con solicitudes',invites:'Con invitaciones',paused:'Inactivos'},q.filter).replace('<select','<select name="filter"')}
 ${select('sort','Orden',{score:'Puntos',size:'Miembros',name:'Nombre',new:'Más recientes',old:'Más antiguos',pending:'Solicitudes'},q.sort).replace('<select','<select name="sort"')}<button>Buscar</button><a href="clanes">Limpiar</a></form>
 <div class="pc-head"><h3>${fmt(data.n)} ${data.n===1?'clan':'clanes'}</h3>${tag('Página '+data.page+' de '+data.pages)}</div>`+
 data.rows.map(c=>`<article class="cc-card pc-box">${shield(c.shield_id)}<div><h3>${esc(c.name)}</h3><p>#${c.id} · ${esc(c.leader_name)}</p>${tag(c.is_active?'Activo':c.size?'Inactivo':'Disuelto',c.is_active?'good':'bad')}</div><div><strong>${c.size} / ${data.limit} miembros</strong>${progress(c.size,data.limit)}<small>${c.requests} ${c.requests===1?'solicitud':'solicitudes'} · ${c.invites} ${c.invites===1?'invitación':'invitaciones'}</small></div><div class="pc-flex">${art(c.rank.asset)}<div><b>${fmt(c.points)} pts</b><p>${esc(c.rank.name)}</p></div></div><a class="pc-btn" href="?clan=${c.id}">Detalles del clan</a></article>`).join('')+
 (!data.n?box('No se encontraron clanes. Prueba otro filtro o funda uno nuevo.'):'')+`<div class="pc-flex">${[-1,1].map(x=>data.page+x>0&&data.page+x<=data.pages?`<a class="pc-btn" href="?${esc(new URLSearchParams({...q,page:data.page+x}))}">${x<0?'Anterior':'Siguiente'}</a>`:'').join('')}</div>`
}
const progress=(n,max)=>`<progress value="${Math.max(0,n)}" max="${max}"></progress>`;
function profile(){
 const k=current();
 view.innerHTML=`<header id="pc-player" class="pc-banner">${shield(g.shield_id)}<div><small>CLAN #${gid} · ${g.is_active?'ACTIVO':g.size?'INACTIVO':'DISUELTO'}</small><h2>${esc(g.name)}</h2><p>${g.size} / ${data.limit} miembros · ${fmt(g.points)} pts · ${esc(g.rank.name)}</p></div><div class="wide">${btn('edit','Editar clan','gold')} ${btn('refresh','Recargar','pale')}</div></header>
 <div class="pc-split"><nav id="pc-nav" aria-label="Gestión del clan">${Object.entries(tabs).map(([key,[name,i]])=>`<a href="#${key}" ${k===key?'aria-current="page"':''}>${icon(i)}${name}${['requests','invites'].includes(key)&&g[key]?' ('+g[key]+')':''}</a>`).join('')}</nav><section id="pc-content"><div class="pc-head"><h3>${tabs[k][0]}</h3>${btn('refresh','Actualizar','pale cc-mini')}</div><div id="cc-body"></div></section></div>`;
 document.querySelector('#pc-nav [aria-current]').scrollIntoView({block:'nearest',inline:'nearest'});
 $('cc-body').innerHTML=({home,identity:editor,members,requests:()=>inbox(true),invites:()=>inbox(false),resources,notice,history:audit,state})[k]();
 if(k==='resources'){
  drawResource();
  if(recipient){
   for(const input of view.querySelectorAll('[data-member]:enabled'))input.checked=input.value===recipient;
   selection();recipient=null
  }
 }
}
function home(){
 const next=data.ranks.find(r=>r.min>g.points&&r.min>0),leader=data.members.find(m=>m.player_id===g.leader);
 const metrics=[['members','Integrantes',g.size+' / '+data.limit],['requests','Solicitudes',g.requests],['invites','Invitaciones',g.invites],['resources','Puntos',fmt(g.points)]];
 return box(`<div class="pc-head"><div><small>Fundación · ${esc(g.created_at)}</small><h3>${esc(g.name)}</h3></div>${btn('edit','Editar identidad','pale')}</div><p>${esc(g.description||'Sin descripción.')}</p>`)+
 (leader?row(face(leader),leader.username,'Líder · ID '+leader.player_id,link(leader)):note('Último líder registrado · '+g.leader_name))+
 `<div class="pc-grid metrics">${metrics.map(([k,label,n])=>`<a href="#${k}" class="pc-metric pc-flex">${icon(tabs[k][1])}<span><b>${n}</b>${label}</span></a>`).join('')}</div>`+
 box(`<div class="pc-flex">${art(g.rank.asset)}<div><h3>${esc(g.rank.name)} · ${g.position?'Puesto '+g.position:'Sin clasificar'}</h3><p>${next?fmt(next.min-g.points)+' puntos para '+next.name:'Rango máximo'}</p></div></div>`+progress(next?g.points-g.rank.min:1,next?next.min-g.rank.min:1)+`<p>El rango suma los puntos de los miembros reales. Los jugadores de prueba quedan fuera de la clasificación.</p>`)+
 `<div class="pc-flex">${g.is_active?btn('find','Añadir o invitar','gold')+btn('toResources','Gestionar premios'):btn('toState','Ver reactivación')}</div>`
}
function picker(){
 return input('lookup','Buscar jugador disponible','','type="search" placeholder="Nombre o Player ID" autocomplete="off"')+'<div id="candidates"></div>'
}
async function find(){
 const seq=++lookup,people=await api({view:'people',q:val('lookup')||''});
 if(seq!==lookup||!$('candidates'))return;
 $('candidates').innerHTML=select('candidate','Jugador',[['','Selecciona un jugador'],...people.map(m=>[m.player_id,m.username+' · '+m.player_id+(+m.is_test?' · Prueba':'')])]);
 $('candidate').value='';
 if(!people.length)$('candidates').insertAdjacentHTML('beforeend',note('No hay coincidencias sin clan activo.'))
}
function editor(){
 chosen=g?.shield_id||1;
 return box(`<div class="pc-flex" id="cc-sample">${shield(chosen)}<div><small>Estandarte del clan</small><h3 id="sample-name">${esc(g?.name||'Nuevo clan')}</h3></div></div>`+input('clan-name','Nombre del clan',g?.name,'minlength="3" maxlength="100"')+`<label>Descripción<textarea id="description" maxlength="1000" rows="2">${esc(g?.description)}</textarea></label>
 <div class="cc-emblems">${Object.keys(data.shields).map(id=>`<button type="button" aria-label="Estandarte ${id}" aria-pressed="${Number(id)===chosen}" data-act="shield" data-key="${id}" class="pale">${shield(id)}</button>`).join('')}</div>`+(g?btn('save','Revisar identidad','gold'):picker()))
}
function members(){
 return (g.is_active?box(`<div class="pc-head"><b>${g.size} de ${data.limit} plazas</b>${btn('find','Añadir o invitar','gold','',g.size>=data.limit)}</div>`+progress(g.size,data.limit)):'')+
 (g.size?input('lookup-member','Filtrar integrantes','','type="search" placeholder="Nombre o ID"'):'')+
 data.members.map(m=>`<div data-person="${esc(m.username+' '+m.player_id)}">`+row(face(m),m.username,`${m.role} · ${m.player_id} · Nivel ${m.level} · ${fmt(m.points)} pts · ${fmt(m.xp)} XP · ${fmt(m.sabiduria)} sab. · Desde ${m.joined_at.slice(0,10)} · Actividad ${m.last_active?.slice(0,10)||'sin registro'}${+m.is_test?' · Prueba':''}${+m.suspended?' · Suspendida':''}${+m.elsewhere?' · En otro clan':''}`,link(m)+(g.is_active&&!+m.protected?btn('rewardMember','Recursos','pale',m.player_id):'')+(!g.is_active||m.player_id!==g.leader?(g.is_active?btn('transfer','Hacer líder','pale',m.player_id,!!+m.suspended):'')+btn('remove','Retirar','danger',m.player_id):''))+'</div>').join('')+
 (g.size>1?`<div class="pc-box"><h3>Retirada múltiple</h3>${recipients(true)}${btn('removeMany','Revisar retirada','danger')}</div>`:g.size?'':note('No quedan integrantes.'))
}
function inbox(isRequest){
 const rows=isRequest?data.requests:data.invites;
 const pending=rows.filter(x=>['pending','pendiente'].includes(x.status));
 const entry=x=>row(face(x),x.username||'Cuenta eliminada',`${x.player_id||''} · ${({accepted:'Aceptada',rejected:'Rechazada',pending:'Pendiente'})[x.status]||x.status} · ${x.created_at}${x.inviter?' · Invitó '+x.inviter:''}${x.expires_at?' · Vence '+x.expires_at:''}`,x.status==='pending'?btn('approve','Aceptar','',x.id,!g.is_active)+btn('reject','Rechazar','danger',x.id):x.status==='pendiente'?btn('cancel','Cancelar','danger',x.id):'');
 return (!isRequest&&g.is_active?btn('find','Nueva invitación','gold'):'')+(pending.map(entry).join('')||note('Sin pendientes.'))+`<details><summary>Historial · ${rows.length-pending.length}</summary>${rows.filter(x=>!pending.includes(x)).map(entry).join('')}</details>`
}
function recipients(removing=false){
 const pool=data.members.filter(m=>!removing||!g.is_active||m.player_id!==g.leader);
 return `<div class="pc-head"><b id="selected">0 seleccionados</b>${btn('all','Elegir todos','pale')}</div><div class="cc-recipients">${pool.map(m=>{
 const locked=current()==='resources'&&+m.protected;
 return `<label><input type="checkbox" data-member value="${m.player_id}" ${locked?'disabled':''}>${face(m)}<span>${esc(m.username)}<small>${m.player_id} · ${fmt(m.points)} pts${current()==='resources'?' · '+fmt(m.xp)+' XP · '+fmt(m.sabiduria)+' sab.':''}${locked?' · Protegido':+m.is_test?' · Prueba':''}</small></span></label>`
 }).join('')}</div>`
}
function resources(){
 if(!g.is_active)return note('Reactiva el clan para ajustar recursos.');
 return box(note('Cada ajuste se aplica a la cuenta de cada miembro seleccionado. El rango del clan cambia con los puntos. Para revisar su inventario completo abre su ficha en Miembros.')+recipients())+
 box(select('kind','Recurso',{wallet:'Puntos, XP y Sabiduría',bag:'Ayudas del Camino',character:'Personaje',reward:'Logro y recompensa',trophy:'Trofeo',piece:'Insignia, título o coleccionable'})+'<div id="adjust"></div>'+btn('give','Revisar ajustes','gold'))
}
function drawResource(){
 const k=val('kind'),el=$('adjust');if(!el)return;
 if(!catalog){el.textContent='Cargando catálogos…';api({view:'catalog'}).then(c=>{catalog=c;drawResource()}).catch(e=>toast(e.message));return}
 if(k==='wallet'||k==='bag'){
  const items=k==='wallet'?Object.fromEntries(['points','xp','sabiduria'].map(s=>[s,{name:fields[s],icon:'imgs/'+(s==='points'?'puntos':s)+'-ui.webp'}])):catalog.bag;
  el.innerHTML=select('mode','Acción',{add:'Sumar a cada cuenta',take:'Retirar de cada cuenta',set:'Establecer cantidades exactas'})+`<div class="pc-grid">${Object.entries(items).map(([id,x])=>`<div class="pc-flex">${art(x.icon)}${input('qty-'+id,x.name,'',`type="number" data-value="${esc(id)}" placeholder="Sin cambios"`)}</div>`).join('')}</div>`;
  return
 }
 const choices={character:{give:'Desbloquear',take:'Retirar'},reward:{pending:'Pendiente de reclamar',claim:'Entregar directamente',revoke:'Revocar logro y trofeo'},trophy:{trophy:'Otorgar trofeo',hide:'Retirar de la colección'},piece:{grant:'Otorgar',remove:'Retirar'}};
 const list=k==='character'?catalog.cast:k==='piece'?catalog.pieces:catalog.defs.filter(x=>k==='reward'?x.ready:x.active);
 el.innerHTML=select('mode','Acción',choices[k])+input('search-item','Buscar en el catálogo','','type="search"')+'<div id="item-list"></div>'+
 (k==='character'?note('Para retirar un personaje equipado, elige antes un sustituto desde la ficha del jugador.'):k==='reward'?note('Revocar preserva los bienes entregados. Un premio ya cobrado no se vuelve a pagar.'):'');
 function items(){
  const found=list.map((x,i)=>[i,x]).filter(([,x])=>String(x.name+' '+(x.goal||'')).toLowerCase().includes(val('search-item').toLowerCase()));
  $('item-list').innerHTML=select('item','Selecciona una pieza',Object.fromEntries(found.map(([i,x])=>[i,(fields[x.kind]||({badge:'Insignia',collectible:'Coleccionable'})[x.kind]||'')+' '+x.name+(x.goal?' · '+x.goal:'')])) )+'<div id="piece"></div>';
  $('item').onchange=()=>{const x=list[val('item')];$('piece').innerHTML=x?art(x.art)+esc(x.name):'Sin coincidencias';$('item').entry=x};
  $('item').onchange()
 }
 $('search-item').oninput=items;items()
}
function give(){
 const k=val('kind'),mode=val('mode'),resource={type:['trophy','piece'].includes(k)?'reward':k,mode};
 if(k==='wallet'||k==='bag'){
  resource.values=Object.fromEntries([...view.querySelectorAll('[data-value]')].filter(f=>f.value!=='').map(f=>[f.dataset.value,Number(f.value)]));
  if(!Object.keys(resource.values).length)throw Error('Escribe una cantidad.')
 }else{
  const x=$('item')?.entry;if(!x)throw Error('Elige un elemento del catálogo.');
  resource.item=x.id;resource.index=x.index
 }
 const detail=resource.values?Object.entries(resource.values).map(([key,v])=>(fields[key]||catalog.bag[key]?.name)+' '+v).join(' · '):$('item').selectedOptions[0].text;
 review({type:'resources',players:ids(),resource},$('mode').selectedOptions[0].text+' · '+detail)
}
function notice(){
 return g.is_active?box(note('El mensaje llegará al panel de notificaciones de los integrantes seleccionados con el nombre del clan.')+recipients()+'<label>Aviso<textarea maxlength="500" rows="4" id="message"></textarea></label>'+btn('message','Revisar aviso','gold')):note('Reactiva el clan para enviar avisos.')
}
function audit(){
 return data.history.map(x=>row('',data.actions[x.action]+' · '+x.outcome,`${x.created_at} · ${x.username||'Administración'} · ${x.reason}`,btn('log','Detalles','pale',x.operation_id))).join('')||note('Aún no hay movimientos administrativos para este clan.')
}
function state(){
 return (g.is_active?box('<h3>Desactivar temporalmente</h3><p>El clan saldrá del directorio y del ranking. Se conserva su lista, pero cada integrante puede entrar en otro clan. Se cierran solicitudes e invitaciones pendientes.</p>'+btn('pause','Desactivar clan','danger')):
 box('<h3>Reactivar el clan</h3><p>Revisa la lista antes de reactivar. Si alguien ya se unió a otro clan, retíralo de esta lista. Los trámites cerrados seguirán así.</p>'+
 select('returning','Liderazgo',[['keep','Último líder · '+g.leader_name],...data.members.filter(m=>m.player_id!==g.leader).map(m=>[m.player_id,m.username+' · '+m.player_id]),['new','Elegir otro jugador']],'keep')+'<div id="other"></div>'+btn('restore','Revisar reactivación','gold')))+
 (g.size||g.is_active?box('<h3>Disolver clan</h3><p>Retira a todos los integrantes y cierra los trámites. Se conservan la identidad del clan, el historial y los recursos personales. Una reactivación posterior requiere un líder y nuevas incorporaciones.</p>'+btn('dissolve','Disolver clan','danger')):'')
}
async function act(a,key){
 switch(a){
 case 'close':dialog.close();break;
 case 'refresh':return refresh();
 case 'edit':location.hash='identity';break;
 case 'rewardMember':recipient=key;location.hash='resources';break;
 case 'toResources':location.hash='resources';break;
 case 'toState':location.hash='state';break;
 case 'create':modal('Fundar clan',editor(),btn('save','Revisar alta','gold'));return find();
 case 'shield':chosen=Number(key);$('cc-sample').querySelector('img').src='../'+data.shields[chosen];root.querySelectorAll('[data-act=shield]').forEach(i=>i.setAttribute('aria-pressed',String(i.dataset.key===key)));break;
 case 'save':{
  if(!gid&&!val('candidate'))throw Error('Elige al líder del clan.');
  if(val('clan-name').trim().length<3)throw Error('El nombre necesita tres caracteres como mínimo.');
  review({type:gid?'edit':'create',name:val('clan-name'),description:val('description'),shield:chosen,player:val('candidate')});break
 }
 case 'find':modal('Incorporar a un jugador',picker(),btn('invite','Invitar','pale')+btn('add','Añadir','gold'));return find();
 case 'add':case 'invite':case 'transfer':{
  const player=key||val('candidate');if(!player)throw Error('Selecciona un jugador.');
  review({type:a,player},({transfer:'El líder anterior conservará su plaza como miembro.',add:'Entrará directamente al clan y recibirá una notificación.',invite:'La invitación tendrá una vigencia de 24 horas.'})[a]);break
 }
 case 'remove':case 'removeMany':review({type:'remove',players:key?[key]:ids()},'Se conserva el progreso individual.');break;
 case 'cancel':case 'approve':case 'reject':review({type:a,id:Number(key)});break;
 case 'pause':case 'dissolve':review({type:a},a==='pause'?'Cierra trámites pendientes y conserva la lista.':'Se perderá la lista de integrantes y se cerrarán las solicitudes e invitaciones.');break;
 case 'restore':{
  const x=val('returning');if(x==='new'&&!val('candidate'))throw Error('Elige al nuevo líder.');review({type:a,player:x==='keep'?g.leader:x==='new'?val('candidate'):x});break
 }
 case 'message':review({type:a,players:ids(),message:val('message')});break;
 case 'all':{
  const pool=[...view.querySelectorAll('[data-member]:enabled')],checked=pool.some(i=>!i.checked);pool.forEach(i=>i.checked=checked);selection();break
 }
 case 'give':give();break;
 case 'preview':return preview();
 case 'apply':return apply();
 case 'log':modal('Registro administrativo',`<small>${esc(key)}</small>`+diff(await api({view:'log',key})));break
 }
}
function selection(){
 const n=ids().length;$('selected').textContent=n+(n===1?' seleccionado':' seleccionados');
 view.querySelector('[data-act=all]').textContent=n&&n===view.querySelectorAll('[data-member]:enabled').length?'Quitar selección':'Elegir todos'
}
root.addEventListener('click',async e=>{
 const b=e.target.closest('[data-act]');if(!b||busy)return;
 busy=true;b.disabled=true;try{await act(b.dataset.act,b.dataset.key)}catch(error){toast(error.message)}finally{busy=false;b.disabled=false}
});
root.addEventListener('change',e=>{
 if(e.target.hasAttribute('data-member'))selection();
 if(e.target.id==='kind')drawResource();
 if(e.target.id==='returning'){
  $('other').innerHTML=e.target.value==='new'?picker():'';
  if(e.target.value==='new')find().catch(e=>toast(e.message))
 }
});
let delay;
root.addEventListener('input',e=>{
 const t=e.target;
 if(t.id==='lookup'){clearTimeout(delay);lookup++;$('candidates').replaceChildren();delay=setTimeout(()=>find().catch(e=>toast(e.message)),220)}
 if(t.id==='clan-name')$('sample-name').textContent=t.value;
 if(t.id==='lookup-member')view.querySelectorAll('[data-person]').forEach(el=>el.hidden=!el.dataset.person.toLowerCase().includes(t.value.toLowerCase()))
});
async function refresh(){
 const call=++serial;
 const p=new URLSearchParams(location.search);
 const next=await api(gid?{}:Object.fromEntries(['q','sort','filter','page'].map(k=>[k,p.get(k)||''])));
 if(call!==serial)return;
 data=next;g=data.group;
 if(gid)profile();else directory()
}
new ResizeObserver(([entry])=>root.style.setProperty('--pc-top',entry.target.offsetHeight+'px')).observe(document.querySelector('.top-navbar'));
window.addEventListener('hashchange',()=>{if(g){dialog.close();profile();window.scrollTo(0,0)}});
refresh().catch(e=>{view.innerHTML=note(e.message)+btn('refresh','Reintentar')})
})();
