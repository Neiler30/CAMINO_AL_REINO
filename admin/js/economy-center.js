(()=>{
'use strict';
const $=id=>document.getElementById(id),val=id=>$(id)?.value,root=$('admin-workspace'),page=$('ec-page'),dialog=$('ec-dialog');
const esc=s=>String(s??'').replace(/[&<>"']/g,k=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[k]));
const fmt=n=>Number(n||0).toLocaleString('es-CO');
const tabs={overview:['Resumen','ranking'],ranks:['Rangos','crown'],curve:['Pase de XP','xp'],products:['Tesoros','sabiduria'],model:['Proyectar campaña','path'],audit:['Auditoría V2','bible'],campaign:['Campaña','path'],extra:['Rachas y sala','clan'],daily:['Regalos diarios','gift'],exit:['Abandonos','heart'],sim:['Simulador','crown'],ledger:['Movimientos','events'],history:['Historial de reglas','bible']};
const title={points:'Puntos',xp:'Experiencia',sabiduria:'Sabiduría',debt:'Con saldo negativo'};
const label={evento_puntos:'Puntos · Evento',puntos_nivel:'Puntos',xp:'XP',sabiduria:'Sabiduría',admin_points:'Puntos · Admin',admin_xp:'XP · Admin',admin_sabiduria:'Sabiduría · Admin',abandono:'Puntos'};
const icon=k=>`<img alt="" src="../imgs/${['points','xp','sabiduria'].includes(k)?(k==='points'?'puntos':k)+'-ui':'mobile/icons/'+k+'-v1'}.webp">`;
const button=(action,name,style='pale')=>`<button data-action="${action}" class="${style}">${name}</button>`;
const box=(k,name,body)=>`<section class="pc-box"><h3>${icon(k)}${name}</h3>${body}</section>`;
const pair=s=>`<div class="pc-grid ec-pair">${s}</div>`;
const note=s=>`<p class="pc-note">${esc(s)}</p>`;
const metric=(k,name,n,url)=>`<a class="pc-metric pc-flex" href="${url}">${icon(k)}<span><b>${fmt(n)}</b>${name}</span></a>`;
const select=(id,name,options,v)=>`<label>${name}<select id="${id}">${options.map(([k,s])=>`<option value="${k}" ${String(k)===String(v)?'selected':''}>${s}</option>`).join('')}</select></label>`;
let state,draft,active,payload,timer,seq=0,filters={filter:'all',q:'',days:30,page:1};
async function api(body,q={api:'summary'}){
 const r=await fetch('economia.php?'+new URLSearchParams(q),{cache:'no-store',method:body?'POST':'GET',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:body?JSON.stringify(body):undefined});
 const out=await r.json();if(!r.ok)throw Error(out.error||'Error al consultar Economía.');return out
}
function toast(msg){
 if(dialog.open){$('ec-error').textContent=msg;return}
 clearTimeout(timer);const t=$('pc-toast');t.textContent=msg;t.hidden=false;timer=setTimeout(()=>t.hidden=true,5000)
}
const changes=()=>Object.keys(state.fields).filter(k=>state.values[k]!==draft[k]);
function mark(){
 const n=changes().length;
 $('ec-draft').hidden=!n;$('ec-status').textContent=n===1?'1 regla sin publicar':n+' reglas sin publicar';
 for(const el of page.querySelectorAll('[data-rule]'))el.classList.toggle('changed',state.values[el.dataset.rule]!==draft[el.dataset.rule])
}
const show=(key,v)=>key==='bonus_racha_activo'?(v?'Activo':'Inactivo'):fmt(v);
function field(key){
 const name=state.fields[key][1],flag=key==='bonus_racha_activo';
 return `<label>${name}<input data-rule="${key}" ${flag?'type="checkbox" '+(draft[key]?'checked':''):`type="number" min="${key==='xp_por_nivel_base'?1:0}" max="1000000" inputmode="numeric" value="${draft[key]??''}"`}><small>Vigente · ${show(key,state.values[key])}</small></label>`
}
const group=k=>Object.keys(state.fields).filter(x=>state.fields[x][0]===k).map(field).join('');
function table(diff){
 return `<div class="pc-changes"><div><b>Regla</b><b>Antes</b><b>Después</b></div>${Object.entries(diff).map(([k,[a,b]])=>`<div><span>${esc(state.fields[k]?.[1]||k)}</span><span>${show(k,a)}</span><b>${show(k,b)}</b></div>`).join('')}</div>`
}
function modal(name,html,action){
 dialog.innerHTML=`<h2 id="ec-title">${name}</h2>${html}<p id="ec-error" role="alert"></p><footer>${button('close','Cerrar')}${action}</footer>`;
 if(!dialog.open)dialog.showModal();dialog.scrollTop=0
}
function render(){
 ++seq;active=Object.hasOwn(tabs,location.hash.slice(1))?location.hash.slice(1):'overview';
 $('pc-nav').innerHTML=Object.entries(tabs).map(([k,[name,i]])=>`<a href="#${k}" ${active===k?'aria-current="page"':''}>${icon(i)}${name}</a>`).join('');
 $('pc-nav').querySelector('[aria-current]').scrollIntoView({block:'nearest',inline:'nearest'});
 let html=`<div class="pc-head"><h3>${tabs[active][0]}</h3>${['campaign','daily','extra'].includes(active)?button('defaults','Valores originales'):''}</div>`;
 if(active==='campaign')html+=box('points','Puntos de la primera victoria',pair(group('stars'))+'<p>Un resultado de cero estrellas guarda el intento sin otorgar puntos. La primera victoria mantiene su premio aunque haya derrotas anteriores.</p>')+
 box('xp','Experiencia y repeticiones',pair(group('campaign'))+'<p>Las estrellas se multiplican por la XP base. Se descartan decimales. Solo se paga la primera victoria y la primera mejora a tres estrellas. Los desafíos y los hitos son únicos.</p>')+
 '<a class="pc-btn" href="#sim">Simular resultado</a>';
 if(active==='extra')html+=box('sabiduria','Rachas y partidas en sala',group('extra')+'<p>El bonus de campaña se entrega al lograr 3 estrellas en un nivel distinto al último registrado en la racha. El importe del domingo se configura en Regalos diarios.</p>')+
 box('ranking','Otras fuentes','<p>Los premios de logros y encuentros se configuran en sus propios catálogos. El antiguo interruptor de logros no participaba en el pago.</p><footer><a class="pc-btn" href="premios">Logros</a><a class="pc-btn pale" href="stories">Encuentros</a></footer>');
 if(active==='daily')html+=box('gift','Semana completa',group('week')+'<p>Se suma al regalo del domingo cuando se han recogido los seis días anteriores. Los cambios se aplican a las próximas reclamaciones.</p>')+
 box('events','Calendario semanal',pair(group('daily'))+'<a href="recompensas">Ver calendario publicado</a>');
 if(active==='exit')html+=box('heart','Penalizaciones progresivas',note('Consulta las etapas, los ciclos y el estado Deudor en Disciplina. Los descuentos se registran en Movimientos.')+'<a class="pc-btn" href="discipline#rules">Gestionar disciplina</a>');
 if(active==='sim'){
  const stars=Array.from({length:7},(_,i)=>[i,fmt(i/2)+' ★']);
  html+=box('path','Ensayar el borrador',note('Calcula sin publicar ni modificar jugadores.')+select('half','Resultado',stars,6)+select('prior','Mejor marca anterior',[[-1,'Primer intento'],...stars],-1)+'<label><input type="checkbox" id="streak"> Quinta victoria perfecta consecutiva inédita</label><div id="simulation" aria-live="polite"></div>')
 }
 if(active==='history'){
  html+=note('Abrir una versión anterior prepara un borrador con los valores previos de las reglas de esa operación.')+
  state.history.map((h,i)=>`<details class="pc-box"><summary>${esc(h.reason)} · ${esc(h.created_at)}</summary><p>${esc(h.username)} · ${esc(h.operation_id)}</p>${table(h.changes)}${button('revert-'+i,'Cargar valores previos')}</details>`).join('')+(!state.history.length?'<p>Todavía no hay cambios publicados desde este panel.</p>':'')
 }
 if(active==='ledger'){
  html+=`<form class="ec-tools" id="ledger"><label>Jugador o concepto<input id="term" type="search" value="${esc(filters.q)}" placeholder="Nombre, ID o detalle"></label>${select('kind','Movimiento',[['all','Todos'],['points','Puntos'],['xp','XP'],['sabiduria','Sabiduría'],['debit','Descuentos'],['exit','Abandonos'],['admin','Administrativos']],filters.filter)}${select('days','Periodo',[[1,'24 horas'],[7,'7 días'],[30,'30 días'],[90,'90 días'],[0,'Todo']],filters.days)}<button>Buscar</button></form><div id="log-list">Consultando movimientos…</div>`
 }
 page.innerHTML=html;mark();
 if(['overview','ranks','curve','products','model','audit'].includes(active)){page.onchange=null;gpEditor();return}
 if(active==='sim'){page.onchange=simulate;simulate()}else page.onchange=null;
 if(active==='ledger'){
  $('ledger').onsubmit=e=>{e.preventDefault();filters={filter:val('kind'),days:val('days'),q:val('term'),page:1};ledger()};ledger()
 }
}
async function simulate(){
 const call=++seq;
 try{
  const {result:r,week:w}=await api({action:'simulate',values:draft,half:Number(val('half')),previous:Number(val('prior')),streak:$('streak').checked});
  if(call!==seq)return;
  const scores=x=>`<div class="pc-grid">${['points','xp','sabiduria'].map(k=>metric(k,title[k],x[k],'#'+(x===w?'daily':'campaign'))).join('')}</div>`;
  $('simulation').innerHTML='<h3>Premio del nivel</h3>'+scores({...r,sabiduria:r.sabiduria+r.bonus})+'<p>Incluye '+fmt(r.bonus)+' de Sabiduría por racha.</p><h3>Siete regalos y bonus semanal</h3>'+scores(w)
 }catch(e){if(call===seq)$('simulation').innerHTML=note(e.message)}
}
async function ledger(){
 const call=++seq;
 try{
  const result=await api(null,{api:'ledger',...filters});if(call!==seq)return;
  $('log-list').innerHTML=result.rows.map(r=>`<div class="pc-row"><div><a href="jugador?player=${esc(r.player_id)}#wallet">${esc(r.username)}</a><p>${esc(r.detail)} · ${esc(r.stamp)}</p></div><span class="pc-tag ${r.amount<0?'bad':'good'}">${r.amount>0?'+':''}${fmt(r.amount)} · ${esc(label[r.kind]||r.kind)}</span></div>`).join('')+
  (!result.rows.length?note('Sin movimientos en este periodo.'):'')+`<div class="pc-head">${filters.page>1?button('prev','Anterior'):''}<b>Página ${filters.page}</b>${result.more?button('next','Siguiente'):''}</div>`
 }catch(e){if(call===seq)$('log-list').innerHTML=note(e.message)}
}
let gpInfo,gpDraft,gpTicket,gpFilter={test:false,page:0};
const gpBtn=(id,name,style='pale')=>`<button class="${style}" data-gp="${id}">${name}</button>`;
const gpInput=(id,name,v,type='number')=>`<label>${esc(name)}<input data-field="${id}" type="${type}" ${type==='checkbox'?(v?'checked':''):'value="'+esc(v)+'"'}></label>`;
const gpSelect=(id,name,v,opts)=>`<label>${esc(name)}<select data-field="${id}">${Object.entries(opts).map(([k,n])=>`<option value="${esc(k)}" ${v===k?'selected':''}>${esc(n)}</option>`).join('')}</select></label>`;
const gpPicture=(p)=>`<img class="gp-art" src="../${esc(p)}" alt="">`;
const gpChoices={half:'50/50',hint:'Pergamino',heart:'Segunda oportunidad',shield:'Escudo'};
const gpTitles={points:'Puntos',sabiduria:'Sabiduría',...gpChoices,badge:'Insignia',title:'Título',trophy:'Trofeo'};
const gpGift=(key,g,items=false)=>`<details><summary>${items?'Contenido':'Premio único'} · ${Object.entries(g).map(([k,v])=>esc(gpTitles[k])+' '+esc(v)).join(' · ')||'Sin configurar'}</summary><div class="pc-grid">${Object.entries(items?gpChoices:gpTitles).map(([k,l])=>gpInput(key+'.'+k,l,g[k]??'', ['title','trophy','badge'].includes(k)?'text':'number')).join('')}</div></details>`;
const gpFlags=(key,r)=>`<div class="pc-flex">${Object.entries({notify:'Avisar',animate:'Animar',sound:'Audio'}).map(([k,n])=>gpInput(key+'.'+k,n,r[k],'checkbox')).join('')}</div>`;
function gpBars(data){
 const peak=Math.max(1,...Object.values(data));
 return Object.entries(data).map(([k,n])=>`<div class="gp-bars"><span>${esc(k)}</span><progress max="${peak}" value="${n}"></progress><b>${fmt(n)}</b></div>`).join('')||note('Sin datos en el periodo.');
}
async function gpEditor(refresh=false){
 const id=++seq;
 try{
 if(!gpInfo||refresh)gpInfo=await api({action:'gp-report',...gpFilter});
 if(id!==seq)return;
 const r=gpInfo,c=gpDraft??=structuredClone(r.cfg);
 const prev=page.querySelector('.gp-admin');if(prev)prev.remove();
 const host=document.createElement('div');host.className='gp-admin';page.append(host);
 let h='';
 if(['overview','audit'].includes(active)){
 const f=gpFilter;
 h+=box('events','Movimientos desde Economía V2',`<div class="pc-grid">${gpInput('filter.start','Desde',f.start||'','date')}${gpInput('filter.end','Hasta',f.end||'','date')}${gpSelect('filter.mode','Modo',f.mode||'',{'':'Todos',campaign:'Campaña',room:'Sala'})}${gpSelect('filter.source','Origen',f.source||'',{'':'Todos',...Object.fromEntries(r.sources.map(k=>[k,k]))})}${gpInput('filter.test','Solo pruebas',f.test,'checkbox')}${gpBtn('filter','Filtrar','gold')}</div>`);
 if(active==='overview'){
 const w=r.wallet;
 h+=box('points',f.test?'Saldos actuales · Pruebas':'Saldos actuales · Jugadores',note('Los saldos y distribuciones reflejan el estado actual. Las fechas y el origen filtran los movimientos.')+`<div class="pc-grid">${Object.entries({'Puntos actuales':w.points,'Puntos históricos conocidos':w.historical,'Deudores':w.debt,'XP acumulada':w.xp,'XP media':r.avg,'Sabiduría disponible':w.wisdom,'Premios V2 entregados':w.deliveries}).map(([name,n])=>`<div>${name}<h3>${fmt(n)}</h3></div>`).join('')}</div>`);
 h+=pair(box('ranking','Rangos',gpBars(r.ranks))+box('xp','Metas alcanzadas en XP',gpBars(r.levels)));
 h+=box('gift','Recursos del periodo',r.stats.map(m=>`<p>${esc(gpTitles[m.resource]||m.resource)} · ${esc(m.source)} <b>+${fmt(m.credit)} / −${fmt(m.debit)}</b></p>`).join('')||note('Sin movimientos.'));
 h+=box('events','Operaciones por día',gpBars(Object.fromEntries(r.trend.map(v=>[v.day,v.n]))));
 }else{
 h+=box('bible','Registro de operaciones',r.log.slice(0,40).map(m=>`<details><summary>${esc(m.username)} · ${esc(m.resource)} ${m.delta>0?'+':''}${fmt(m.delta)} · ${esc(m.source)}</summary>${esc(m.created_at)} · ${fmt(m.before_value)} → ${fmt(m.after_value)}<p>${esc(m.reference_id)} · ${esc(m.operation)}</p>Versión ${m.revision} · ${esc(m.rules_hash)} · Admin ${m.actor||'—'}</details>`).join('')+(f.page?gpBtn('back','Anterior'):'')+(r.log.length>40?gpBtn('more','Siguiente'):''));
 h+=box('events','Versiones de progresión',r.history.map(v=>`<p>v${v.id} · ${esc(v.reason)} · ${v.created_at} · ${esc(v.policy)} · Admin ${v.actor||'—'}</p>`).join(''));
 }}
 if(active==='ranks'){
 h+=note('Se ordenan por umbral. Deudor se aplica con saldo negativo. El identificador se conserva aunque cambies el nombre.');
 h+='<div class="pc-grid">'+c.ranks.map((row,i)=>{
 const k='ranks.'+i;
 return `<section class="pc-box"><div class="pc-flex">${gpPicture(row.asset)}<h3 style="color:${row.color}">${esc(row.name)} · ${fmt(row.min)} pts</h3></div>
 ${gpInput(k+'.name','Nombre',row.name,'text')}${gpInput(k+'.min','Puntos mínimos',row.min)}
 ${gpSelect(k+'.asset','Escudo',row.asset,Object.fromEntries(Object.entries(r.art).map(([k,v])=>[v,k])))}<div class="pc-flex">${gpInput(k+'.color','Color',row.color,'color')}${gpInput(k+'.enabled','Activo',row.enabled,'checkbox')}</div>${gpFlags(k,row)}${gpGift(k+'.gift',row.gift)}</section>`;
 }).join('')+'</div>'+gpBtn('rank','Añadir rango');
 }
 if(active==='curve'){
 h+=box('xp','Pase del Reino',note('Cada meta entrega el premio base y la pieza vinculada en el Taller de apariencia. Cambiar la XP conserva los cobros anteriores.')+
 '<div class="pc-grid">'+c.pass.map((n,i)=>'<section class="pc-card"><strong>Meta '+(i+1)+'</strong>'+(r.passLooks?.[i]?'<div class="pc-flex">'+gpPicture(r.passLooks[i].asset)+esc(r.passLooks[i].name)+'</div>':'')+gpInput('pass.'+i,'Meta en XP',n)+gpSelect('passGifts.'+i+'.item','Premio base',c.passGifts[i].item,{...gpChoices,sabiduria:'Sabiduría'})+gpInput('passGifts.'+i+'.qty','Cantidad',c.passGifts[i].qty)+'</section>').join('')+'</div>'+gpBtn('level','Añadir meta')+gpBtn('trim','Quitar última meta'));
 }
 if(active==='products'){
 h+=box('sabiduria','Intercambios de campaña',gpInput('storage','Tope por ayuda en intercambios · 0 sin tope',c.storage)+'<a href="stories">Uso por partida y desafíos</a>');
 h+='<div class="pc-grid">'+c.products.map((row,i)=>{
 const k='products.'+i,info=r.items[row.icon];
 return `<section class="pc-box"><div class="gp-preview">${gpPicture(info.icon)}<h3>${esc(row.name||info.name)}</h3><p>${esc(row.description||info.description)}</p><strong>${fmt(row.price)} de Sabiduría</strong></div>
 ${gpInput(k+'.enabled','Publicado',row.enabled,'checkbox')}${gpInput(k+'.name','Nombre o valor oficial',row.name,'text')}${gpInput(k+'.description','Descripción opcional',row.description,'text')}
 ${gpSelect(k+'.icon','Arte',row.icon,gpChoices)}${gpGift(k+'.items',row.items,true)}
 ${gpInput(k+'.price','Precio',row.price)}${gpInput(k+'.minXp','XP mínima',row.minXp)}${gpInput(k+'.limit','Máximo por cuenta · 0 ilimitado',row.limit)}
 ${gpInput(k+'.start','Desde',row.start,'date')}${gpInput(k+'.end','Hasta',row.end,'date')}
 ${i?gpBtn('move-'+i,'Subir en la lista'):''}</section>`;
 }).join('')+'</div>'+gpBtn('product','Crear tesoro');
 }
 if(active==='model'){
 h+=box('path','Comparación de campaña',pair(select('gp-type','Perfil',[['beginner','Principiante · 1,5 ★'],['regular','Promedio · 2 ★'],['expert','Experto · 2,5 ★'],['perfect','Perfecto · 3 ★']],'regular')+select('gp-count','Tramo desde Génesis',[[1,'Un nivel'],[10,'Diez niveles'],[30,'Un libro'],[150,'Pentateuco'],[1170,'Antiguo Testamento'],[1980,'Campaña completa']],150)+
 '<label>Abandonos en el mismo ciclo<input type="number" id="gp-loss" value="0"></label>'+gpBtn('run','Comparar','gold'))+
 note('Estimación con victorias de la puntuación indicada, premios de rango reclamados al final. Acierto especial del 35, 65, 90 o 100 %. Sin calendario, encuentros, eventos, compras ni premios externos. Capacidad de compra independiente por producto antes de gastar.')+'<div class="pc-grid" id="gp-output"></div>');
 }
 if(['ranks','products','curve','levels'].includes(active)){
 h=`<div class="pc-flex gp-save">${gpBtn('review','Revisar progresión','gold')}${gpBtn('reset','Descartar')}${gpBtn('refresh','Actualizar vista previa')}</div>`+h;
 }
 host.innerHTML=h;
 host.oninput=e=>{
  const path=e.target.dataset.field;if(!path)return;
  const parts=path.split('.'),key=parts.pop(),el=e.target;
  const obj=parts.reduce((o,k)=>{if(k==='filter')return gpFilter;if(Array.isArray(o[k])&&!['ranks','products','pass','passGifts'].includes(k))o[k]={...o[k]};return o[k]},c);
  if(el.value===''&&parts.some(k=>['gift','custom','levels','items'].includes(k)))delete obj[key];
  else obj[key]=el.type==='checkbox'?el.checked:el.type==='number'?Number(el.value):el.value;
 
 };
 }catch(e){toast(e.message)}
}
root.addEventListener('click',async e=>{
 const b=e.target.closest('[data-gp]');if(!b||b.disabled)return;
 const a=b.dataset.gp,c=gpDraft;b.disabled=true;
 try{
 if(['filter','more','back'].includes(a)){gpFilter.page=a==='filter'?0:gpFilter.page+(a==='more'?1:-1);return await gpEditor(true)}
 if(a==='reset')gpDraft=structuredClone(gpInfo.cfg);
 if(a==='rank')c.ranks.push({...c.ranks.at(-1),name:'Nuevo rango',min:Math.max(...c.ranks.map(x=>x.min))+1000,key:'r'+Date.now(),gift:{}});
 if(a==='product')c.products.push({name:'Paquete',key:'p'+Date.now(),description:'Dos ayudas para tu próxima aventura',icon:'half',enabled:false,items:{half:1,hint:1},minXp:0,limit:0,price:90,start:'',end:''});
 if(a.startsWith('move-')){const i=Number(a.split('-')[1]);c.products.splice(i-1,0,...c.products.splice(i,1))}
 if(a==='trim'&&c.pass.length>1){c.pass.pop();c.passGifts.pop()}
 if(a==='level'&&c.pass.length<100){c.pass.push(c.pass.at(-1)+1000);c.passGifts.push({item:'hint',qty:1})}
 if(a==='run'){
 c.ranks.sort((a,b)=>a.min-b.min);
 const result=await api({action:'gp-sim',levels:+val('gp-count'),type:val('gp-type'),loss:+val('gp-loss'),cfg:c,values:draft});
 $('gp-output').innerHTML=Object.entries(result).map(([key,m])=>box('xp',key==='old'?'Publicado':'Borrador',`<b>${fmt(m.points)} pts − ${fmt(m.penalty)} de penalización</b><p>Saldo con premios · ${fmt(m.balance)} pts · ${esc(m.rank)}</p><p>${fmt(m.xp)} XP · Meta de ${fmt(m.target)} XP</p><p>${fmt(m.sab)} de Sabiduría · ${m.special} desafíos</p><p>Uso estimado · ${m.uses} ayudas</p>${Object.entries(m.options).map(([k,n])=>esc(gpChoices[k]||k)+' ×'+n).join(' · ')}<p>Hitos · ${esc(m.gifts.join(', ')||'—')}</p>`)).join('');return;
 }
 if(a==='review'){
 c.ranks.sort((a,b)=>a.min-b.min);
 return modal('Revisar progresión',note('Incluye rangos, metas de XP y tesoros. Las metas del pase se habilitan según la XP acumulada. Las cantidades de las fuentes se publican por separado.')+
 select('gp-policy','Premios por cambios en rangos',[['silent','Registrar sin premios nuevos'],['claim','Habilitar premios para reclamar']],'silent')+'<label>Motivo<input id="gp-reason" maxlength="180"></label>',gpBtn('preview','Calcular impacto','gold'));
 }
 if(a==='preview'){
 gpTicket={cfg:c,policy:val('gp-policy'),reason:val('gp-reason')};
 const {impact:m,ticket}=await api({...gpTicket,action:'gp-preview'});gpTicket.ticket=ticket;
 return modal('Impacto sobre cuentas reales',`<p>Rango · ${m.up} suben y ${m.down} bajan</p><p>Pase · ${m.xpUp} avanzan y ${m.xpDown} retroceden</p><p>${m.test} cuentas de prueba aparte. Ningún saldo cambia.</p><label>Escribe APLICAR<input id="gp-confirm"></label>`,gpBtn('publish','Publicar progresión','gold'));
 }
 if(a==='publish'){
 await api({...gpTicket,action:'gp-apply',confirm:val('gp-confirm')});dialog.close();gpDraft=null;toast('Progresión publicada.');return await gpEditor(true);
 }
 await gpEditor();
 }catch(err){if(dialog.open)$('ec-error').textContent=err.message;else toast(err.message)}
 finally{b.disabled=false}
});

async function load(){
 state=await api();draft={...state.values};
 $('ec-count').textContent=fmt(state.accounts.players)+' cuentas · Se excluyen las de prueba';
 $('ec-totals').innerHTML=Object.entries(title).map(([k,t])=>metric(k==='debt'?'heart':k,t,state.accounts[k],k==='debt'?'usuarios.php?filter=debt':'#ledger')).join('');
 render()
}
root.addEventListener('input',e=>{
 const k=e.target.dataset.rule;if(!k)return;
 draft[k]=e.target.type==='checkbox'?Number(e.target.checked):e.target.value===''?null:Number(e.target.value);mark()
});
root.addEventListener('click',async e=>{
 const b=e.target.closest('[data-action]');if(!b||b.disabled)return;
 const a=b.dataset.action;b.disabled=true;
 try{
  if(a==='close')dialog.close();
  if(a==='next'||a==='prev'){filters.page+=a==='next'?1:-1;await ledger();$('ledger').scrollIntoView({block:'center'})}
  if(a==='discard'){draft={...state.values};render()}
  if(a==='defaults'){
   const groups={campaign:['campaign','stars'],daily:['daily','week'],exit:['exit'],extra:['extra']}[active];
   for(const [k,[group]] of Object.entries(state.fields))if(groups.includes(group))draft[k]=state.defaults[k];
   render();toast('Valores originales de esta sección en el borrador.')
  }
  if(a.startsWith('revert-')){
   for(const [k,[v]] of Object.entries(state.history[+a.slice(7)].changes))if(Object.hasOwn(state.fields,k))draft[k]=v;
   render();toast('Valores anteriores en el borrador.')
  }
  if(a==='review'){
   if(Object.values(draft).some(n=>!Number.isInteger(n)))throw Error('Completa las cantidades con enteros.');
   modal('Revisar economía',table(Object.fromEntries(changes().map(k=>[k,[state.values[k],draft[k]]])))+'<label>Motivo del ajuste<input id="reason" maxlength="180"></label>',button('preview','Previsualizar','gold'))
  }
  if(a==='preview'){
   payload={reason:val('reason').trim(),values:{...draft},revision:state.revision};
   const r=await api({...payload,action:'preview'});payload.token=r.token;
   modal('Publicar reglas',table(r.changes)+note('Afecta a futuras partidas y reclamaciones de todos los jugadores. Se conservan los saldos actuales.')+'<label>Escribe APLICAR<input id="confirm" autocomplete="off"></label>',button('apply','Publicar','gold'))
  }
  if(a==='apply'){
   await api({...payload,action:'apply',confirm:val('confirm')});dialog.close();await load();toast('Reglas publicadas.')
  }
 }catch(err){toast(err.message)}finally{b.disabled=false}
});
window.addEventListener('hashchange',()=>{if(state){dialog.close();render();window.scrollTo(0,0)}});
load().catch(e=>{page.innerHTML=note(e.message)})
})();
