(()=>{
'use strict';
const root=document.querySelector('.pc'), panel=document.querySelector('#pc-content'), nav=document.querySelector('#pc-nav'), dialog=document.querySelector('#pc-dialog');
const $=id=>document.getElementById(id),val=id=>$(id)?.value,num=id=>Number(val(id)),on=id=>!!$(id)?.checked;
const esc=x=>String(x??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const icons={home:'home-logo',campaign:'path',wallet:'crown',bag:'gift',cast:'profile',goals:'ranking',rewards:'gift',collection:'ranking',medals:'bible',stories:'events',guides:'profile',stats:'crown',social:'clan',account:'home-logo',discipline:'heart',lab:'wisdom-bolt',reset:'heart',audit:'events'};
const names={home:'Resumen',campaign:'Campaña',wallet:'Economía',bag:'Ayudas',cast:'Personajes',goals:'Logros',rewards:'Recompensas',collection:'Colección',medals:'Medallones',stories:'Encuentros',guides:'Narradores',stats:'Estadísticas',social:'Comunidad',account:'Cuenta y acceso',discipline:'Disciplina',lab:'Laboratorio',reset:'Reinicios',audit:'Historial'};
const labels={xp:'XP',points:'Puntos',sabiduria:'Sabiduría',level:'Campaña',username:'Nombre',email:'Correo',sexo:'Sexo',avatar:'Personaje',title:'Título',attempts:'Intentos abiertos',session_epoch:'Versión de sesión',suspended:'Suspensión',is_test:'Cuenta de prueba',trophy:'Trofeo',medallion:'Medallón',character:'Personaje',badge:'Insignia',frame:'Marco',skin:'Variante',collectible:'Coleccionable',wisdom:'Sabiduría',unlocked:'Por reclamar',claimed:'Reclamado',blocked:'Bloqueado',in_progress:'En progreso',completed:'Completado',skipped:'Omitido',started:'Iniciado',correct:'Correcto',incorrect:'Incorrecto',conversation:'Conversación',locked:'Sin obtener',bronze:'Bronce',silver:'Plata',gold:'Oro',not_started:'Pendiente',common:'Común',rare:'Raro',epic:'Épico',legendary:'Legendario',uncommon:'Poco común',mythic:'Mítico'};
Object.assign(labels,{
 saved_runs:'Intentos registrados',results:'Resultados archivados',levels:'Niveles superados',stars:'Estrellas',perfect_levels:'Niveles perfectos',
 perfect_best:'Mejor racha de niveles perfectos',perfect_current:'Racha de niveles perfectos',activity_best:'Récord de actividad',activity_current:'Días seguidos de actividad',activity_total:'Días de actividad',
 login_best:'Récord de entradas seguidas',login_current:'Días seguidos de inicio de sesión',login_total:'Días con inicio de sesión',
 points_earned:'Puntos históricos',xp_earned:'XP obtenida',wisdom_earned:'Sabiduría obtenida',unique_correct:'Preguntas únicas acertadas',answer_best:'Récord de aciertos seguidos',answer_current:'Aciertos seguidos',improvements:'Mejoras de resultado',recoveries:'Recuperaciones',clean_books:'Libros sin ayudas',first_perfect_books:'Libros perfectos al primer intento',return_perfect:'Regreso perfecto',book_recoveries:'Libros recuperados',character_collection_v2:'Colección de personajes V2',gold_books:'Libros de oro',gold_testaments:'Testamentos de oro',books_completed:'Libros completados',additional_characters:'Personajes adicionales',all_characters:'Todos los personajes',titles:'Títulos',showcase:'Vitrina',friends:'Amigos',clan:'En un clan',
 points_balance:'Saldo de puntos',xp_balance:'Experiencia actual',wisdom_balance:'Saldo de sabiduría',campaign_level:'Nivel de campaña',
 wisdom_correct:'Desafíos acertados',wisdom_streak:'Racha de desafíos',wisdom_best_streak:'Récord de desafíos',wisdom_distinct:'Desafíos únicos',wisdom_levels:'Niveles con desafío resuelto',last_first_level:'Última primera victoria',last_activity_day:'Último día activo'
});
const tr=x=>esc(labels[x]||names[x]||x||'—'),fmt=n=>Number(n||0).toLocaleString('es-CO');
const img=(src,cls='')=>`<img class="${cls}" loading="lazy" alt="" src="../${esc(src||'imgs/mobile/icons/gift-v1.webp')}">`;
const icon=k=>img('imgs/mobile/icons/'+icons[k]+'-v1.'+(k==='lab'?'svg':'webp'));
const opts=(obj,v)=>Object.entries(obj).map(([id,n])=>`<option value="${esc(id)}" ${String(id)===String(v)?'selected':''}>${esc(n)}</option>`).join('');
const select=(id,label,obj,v)=>`<label>${esc(label)}<select id="${id}">${opts(obj,v)}</select></label>`;
const input=(id,label,v='',type='number',extra='')=>`<label>${esc(label)}<input id="${id}" type="${type}" value="${esc(v)}" ${extra}></label>`;
const check=(id,label,yes=false)=>`<label><input type="checkbox" id="${id}" ${yes?'checked':''}> ${esc(label)}</label>`;
const bar=(n,max)=>`<progress max="${max}" value="${Number(n)||0}"></progress>`;
const tag=(s,cl='')=>`<span class="pc-tag ${cl}">${esc(s)}</span>`;
let handlers=[],data,section='home',bookIndex,queue=[],toastTimer;
const button=(name,fn,style='',disabled=false)=>`<button type="button" data-call="${handlers.push(fn)-1}" class="${style}" ${disabled?'disabled':''}>${esc(name)}</button>`;
const go=k=>{location.hash=k};
const note=s=>`<p class="pc-note">${esc(s)}</p>`;
const box=s=>`<div class="pc-box">${s}</div>`;
const row=(key,detail,action='')=>`<div class="pc-row"><div><b>${esc(key)}</b><p>${esc(detail)}</p></div>${action}</div>`;
const head=(s,extra='')=>`<div class="pc-head"><h3>${esc(s)}</h3>${extra}</div>`;
const checkIds=(scope)=>[...panel.querySelectorAll(`[data-${scope}]:checked`)].map(e=>e.dataset[scope]);
function toast(msg){
 if(dialog.open){$('pc-error').textContent=msg;return}
 const t=$('pc-toast');t.hidden=false;t.textContent=msg;clearTimeout(toastTimer);toastTimer=setTimeout(()=>t.hidden=true,5000)
}
async function api(body){
 const r=await fetch('player-api.php?player='+root.dataset.player,{method:body?'POST':'GET',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:body?JSON.stringify(body):undefined});
 const result=await r.json();if(result.error)throw Error(result.error);return result
}
function modal(title,html,actions=''){
 dialog.innerHTML=`<h2 id="pc-title">${esc(title)}</h2>${html}<p id="pc-error" role="alert" style="color:#aa3529"></p><footer>${button('Cerrar',()=>dialog.close(),'pale')}${actions}</footer>`;
 if(!dialog.open)dialog.showModal();dialog.scrollTop=0
}
function readableChanges(rows){
 const previous=value=>data.cast.find(c=>c.id===value)?.name||value;
 const goal=id=>data.defs.find(d=>d.id===+id)?.name||id;
 return rows.flatMap(([key,from,to])=>{
  if(key.startsWith('Ajustes de prueba · reopen · ')||key==='Movimientos V2')return [];
  const [,id]=key.split(' · ');
  if(key.startsWith('Logros · '))return [['Logro · '+goal(id),'Recibido','Por reclamar']];
  if(key.startsWith('Personajes · '))return [['Personaje · '+previous(id),'Adquirido','Por reclamar']];
  if(key==='avatar')return [['Personaje equipado',previous(from),previous(to)]];
  if(key.startsWith('Hitos · '))return [[String(from).split(' · Recibido')[0],'Recibido','Por reclamar']];
  if(key.startsWith('Coleccionables · ')){
   const [,kind,item]=key.split(' · ');
   return [[(labels[kind]||kind)+' · '+(item.startsWith('reward-')?goal(item.slice(7)):item),'En colección','Retirado']];
  }
  if(key.startsWith('Ayudas · '))key='Ayuda · '+(data.items[id]?.name||id);
  return [[key,from,to]];
 });
}
function diff(rows){
 return `<div class="pc-changes"><div><b>Recurso</b><b>Antes</b><b>Después</b></div>${rows.map(([k,a,b])=>`<div><span>${tr(k)}</span><span>${esc(a??'—')}</span><b>${esc(b??'—')}</b></div>`).join('')}</div>`
}
const gpLab={gpSilver:'A un punto de Plata',gpGold:'A un punto de Oro',gpDown:'Cerca de descender',gpDebt:'A un punto de recuperarse',gpNext:'A 1 XP de la próxima meta',gpRewards:'Pase con varias metas alcanzadas',gpRich:'Sabiduría para canjear',gpPoor:'Sabiduría insuficiente',gpBag:'Bolsa llena',gpBest:'Récord superior al rango actual'};
function describe(op){
 if(op.type==='grant_daily')return (op.day==='bonus'?'Bono semanal':data.daily.day_names[op.day-1])+' · '+dailyAmount(op.day==='bonus'?data.daily.bonus_reward:data.daily.day_rewards[op.day-1])+' · Semana del '+op.week;
 if(op.type==='reopen_rewards')return 'Quitar todos los premios reclamados · '+data.u.username+' · ID '+data.u.player_id;
 if(op.type==='growth')return 'Economía · '+gpLab[op.mode];
 if(op.type==='discipline')return 'Disciplina · '+DisciplineAdmin.scenarios[op.mode];
 const t=({campaign:'Campaña',wallet:'Saldos',character:'Personajes',bag:'Ayudas',reward:'Premios',cue:'Tutorial',stats:'Racha',practice:'Ensayo de nivel',reset:'Reiniciar',guide:'Guía',story:'Encuentro',undo:'Revertir saldos',restore:'Restaurar',security:'Seguridad',profile:'Perfil',evaluate:'Recalcular'})[op.type];
 const modes={set:'Establecer',delta:'Ajustar',reset:'Restablecer',vary:'Variar estrellas',prepare:'Preparar',cancel:'Cancelar',claim:'Entregar',pending:'Por reclamar',revoke:'Revocar',auto:'Reevaluar',give:'Otorgar',grant:'Otorgar',take:'Retirar',remove:'Retirar',equip:'Equipar',initial:'Colección inicial',trophy:'Dar trofeo',hide:'Retirar trofeo',eligible:'Reactivar premio',correct:'Simular acierto',incorrect:'Simular error',test:'Convertir en prueba',activate:'Reactivar',suspend:'Suspender',sessions:'Cerrar sesiones',password:'Restablecer contraseña'};
 const ids=op.ids?.map(id=>(op.type==='character'?data.cast:op.type==='story'?data.stories:data.defs).find(d=>d.id===id)?.name||id);
 return t+' · '+[modes[op.mode]||op.mode,op.target&&'Nivel '+op.target,op.levels?.length&&op.levels.length+' niveles',op.stars!=null&&op.stars+' ★',data.cues[op.key]||op.key,op.keys?.map(k=>names[k]||labels[k]||({all:'Todo el estado de prueba',characters:'Personajes',achievements:'Logros',tutorials:'Tutoriales',cinema:'Cinemáticas',daily:'Regalos diarios',streaks:'Rachas'})[k]||k).join(', '),ids?.join(', '),op.values&&Object.entries(op.values).map(([k,v])=>(data.items[k]?.name||labels[k]||k)+' '+v).join(' · '),op.days&&op.days+' días',op.level&&'Nivel '+op.level,op.hits&&op.hits+' aciertos'].filter(Boolean).join(' · ')
}
function review(list,policy='only',lab=false){
 let ops=Array.isArray(list)?list:[list];
 if(!data.u.canEdit)throw Error('Ficha de solo lectura.');
 const sensitive=ops.some(o=>['security','profile','restore','undo','reopen_rewards','grant_daily'].includes(o.type)),add=data.u.is_test&&!sensitive&&!lab;
 if(!ops.length)throw Error('Selecciona al menos un cambio.');
 let explanation=ops.map(o=>`<p>${esc(describe(o))}</p>`).join('');
 const effects={only:'Solo lo seleccionado',metrics:'Actualizar datos derivados',evaluate:'Evaluar logros y desbloqueos',collect:'Entregar nuevos logros reclamables'};
 if(ops[0]?.type==='reopen_rewards')explanation+=note('Se retirarán los recursos, trofeos y personajes de los premios del salón, rangos y pase. Se podrán reclamar de nuevo. Si falta saldo o una ayuda, se cancela todo. No se reinician los niveles.');
 modal('Revisar operación',explanation+(sensitive?'':select('effect','Al terminar',effects,policy)+note('El juego volverá a evaluar sus requisitos al jugar. Las entregas previas no se pagan dos veces.'))+input('why','Motivo administrativo',lab?'Escenario de pruebas':'','text','maxlength="180" placeholder="Anota el motivo"'),
 (add?button('Añadir al laboratorio',()=>{queue.push(...ops);dialog.close();toast('Añadido al laboratorio. Aún no se aplicó.');if(section==='lab')render()},'pale'):'')+button('Previsualizar',async()=>{
 const payload={ops,policy:val('effect')||'only',lab,reason:val('why')};
 const result=await api({...payload,action:'preview'});
 modal('Vista previa · '+data.u.username,`<p>${esc(payload.reason)} · ${esc(effects[payload.policy])}</p>${explanation}`+diff(ops[0]?.type==='reopen_rewards'?readableChanges(result.changes):result.changes)+
 note(result.changes.length?'Revisa los cambios antes de confirmar. La vista previa caduca en cinco minutos.':'No hay cambios de saldo o inventario. Puede actualizarse la evaluación.')+
 (result.critical?input('verify','Escribe el ID '+data.u.player_id+' para confirmar','','text','autocomplete="off"'):'')+
 (result.sensitive?input('adminpw','Tu contraseña de administrador','','password','autocomplete="current-password"'):''),
 button('Confirmar cambios',async()=>{
  await api({...payload,action:'apply',ticket:result.ticket,confirm:val('verify'),auth:val('adminpw')});
  dialog.close();if(lab)queue=[];await load();toast('Cambios aplicados y registrados.');
 },'gold'))
 },'gold'))
}
const action=(name,op,style='',disabled=false)=>button(name,()=>review(op),style,disabled);
root.addEventListener('click',async e=>{
 const b=e.target.closest('[data-call]');if(!b||b.disabled)return;
 b.disabled=true;try{await handlers[Number(b.dataset.call)]()}catch(err){toast(err.message)}finally{b.disabled=false}
});
function render(){
 handlers=[];const u=data.u;
 section=Object.hasOwn(names,location.hash.slice(1))?location.hash.slice(1):'home';
 const ch=data.cast.find(c=>c.id===u.avatar);
 $('pc-player').innerHTML=img(ch?.portrait,'pc-face')+`<div><h2>${esc(u.username)}</h2><small>ID ${esc(u.player_id)} · ${u.is_admin?'Administrador':u.is_test?'Prueba':'Jugador'} · ${u.suspended?'Suspendida':'Activa'}</small><p>${esc(u.rank.name)} · ${fmt(u.xp)} XP · Nivel ${u.level} · ${fmt(data.stats.stars)} ★</p><p class="wide">Registro ${esc(u.created_at)} · Actividad ${esc(u.last_active||'—')}</p></div><div class="wide">${button('Editar campaña',()=>go('campaign'),'gold')} ${button('Recargar',load,'pale')}</div>`;
 nav.innerHTML=Object.entries(names).map(([k,name])=>`<a href="#${k}" ${section===k?'aria-current="page"':''}>${icon(k)}${name}${k==='lab'&&queue.length?' ('+queue.length+')':''}</a>`).join('');
 nav.querySelector('[aria-current]').scrollIntoView({block:'nearest',inline:'nearest'});
 panel.innerHTML=head(names[section],!u.canEdit?tag('Solo lectura','bad'):tag(u.is_test?'Laboratorio habilitado':'Cuenta real',u.is_test?'good':''))+'<div id="pc-body"></div>';
 views[section]();
}
async function load(){data=await api();bookIndex??=Math.min(65,Math.floor((data.u.level-1)/30));render()}
function home(){
 const {u,stats:s,defs,cast,bag,inventory,stories,rooms}=data;
 const n=state=>defs.filter(d=>d.state===state).length;
 const metrics=[['wallet','Puntos',u.points],['wallet','Experiencia',u.xp],['wallet','Sabiduría',u.sabiduria],['wallet','Puntos históricos',s.points_earned],['campaign','Estrellas',s.stars],['campaign','Superados',s.levels],['medals','Medallones',s.books_completed],['cast','Personajes',cast.filter(c=>c.owned).length],['goals','Logros',n('claimed')+n('unlocked')],['rewards','Por reclamar',defs.filter(d=>d.state==='unlocked'&&d.active&&!d.pending).length],['collection','Trofeos',inventory.filter(i=>i.kind==='trophy'&&i.item_key.startsWith('reward-')).length],['collection','Insignias',inventory.filter(i=>i.kind==='badge').length],['bag','Ayudas',Object.values(bag).reduce((a,b)=>a+b,0)],['stories','Descubiertos',stories.filter(s=>s.outcome).length],['stats','Días seguidos',s.login_current],['social','Salas guardadas',rooms.length]];
 $('pc-body').innerHTML=box(`<div class="pc-head"><b>Camino · ${esc(data.books[Math.floor((u.level-1)/30)]?.name)}</b>${fmt(s.levels)} / 1.980 niveles</div>${bar(s.levels,1980)}<p>${s.books_completed} de 66 libros · ${fmt(s.stars)} de 5.940 estrellas · ${data.live.length} niveles publicados</p>`)+`<div class="pc-grid metrics">${metrics.map(([k,label,value],i)=>`<button class="pc-metric" data-call="${handlers.push(()=>go(k))-1}">${i<=3?img('imgs/'+['puntos','xp','sabiduria','puntos'][i]+'-ui.webp'):icon(k)}<span><b>${fmt(value)}</b>${label}</span></button>`).join('')}</div>`+head('Accesos rápidos')+`<div class="pc-flex">${['account','rewards','lab','audit'].map(k=>button(names[k],()=>go(k),'pale')).join('')}</div>`;
}
const stars={'0':'Sin estrellas','0.5':'½ estrella','1':'1 estrella','1.5':'1½ estrellas','2':'2 estrellas','2.5':'2½ estrellas','3':'3 estrellas'};
const range=(start,end)=>data.live.filter(n=>n>=start&&n<=end);
function bookFilters(cb){
 const groups=Object.fromEntries(data.books.map(b=>[b.group,b.group_name]));
 return `<div class="pc-flex">${select('testament','Testamento',{'':'Ambos',antiguo:'Antiguo',nuevo:'Nuevo'})}${select('group','Colección',{'':'Todas',...groups})}</div>`
}
function filteredBooks(){return data.books.filter(b=>(!val('testament')||b.testament===val('testament'))&&(!val('group')||b.group===val('group')))}
function campaign(){
 $('pc-body').innerHTML=box(bookFilters()+`<label>Libro<select id="book"></select></label><div id="tiles"></div>`)+`<div id="bulk"></div>`;
 function draw(){
  const b=data.books[bookIndex];const start=b.start,end=start+29;
  $('tiles').innerHTML=head(b.name,tag(`${b.completed}/30 · ${b.stars} ★`))+`<div class="pc-levels">${Array.from({length:30},(_,i)=>{
   let n=start+i,l=data.levels[n],ok=data.live.includes(n),at=data.u.level===n,done=l?.stars>0;
   const info=done?l.stars+' ★':!ok?'Pendiente':at?'Disponible':l||data.attempts[n]?'Iniciado':n<data.u.level?'Abierto':'Bloqueado';
   return `<button class="${at?'current':done?'good':ok&&n<data.u.level?'open':''}" data-call="${handlers.push(()=>single(n))-1}" ${ok?'':'disabled'}>${n}${data.planned.includes(n)?' ⚡':''}<small>${esc(info)}</small></button>`
  }).join('')}</div><p>⚡ Desafío previsto · Dorado indica el nivel actual. Los pendientes todavía no se pueden jugar.</p>`;
  $('bulk').innerHTML=box(head('Preparar campaña')+select('scope','Aplicar a',{move:'Posicionar al jugador',range:'Rango de niveles',book:'Libro actual',books:'Varios libros',group:'Colección del libro',testament:'Testamento del libro',all:'Campaña publicada'})+`<div id="bounds"></div>`+`<div class="pc-flex">${select('mode','Resultados',{set:'Estrellas uniformes',vary:'Variar entre ½ y 3',reset:'Restablecer resultados'})}${select('stars','Estrellas',stars,3)}</div>`+
  input('custom','Excepciones · nivel=estrellas','','text','placeholder="151=2.5, 156=3"')+
  button('Revisar cambios',()=>{
   let scope=val('scope'),n=num('target'),mode=val('mode'),levels=[];
   let custom={};
   if(val('custom').trim())for(let pair of val('custom').split(',')){
    let [a,v]=pair.split('=');if(!a||!v)throw Error('Usa nivel=estrellas, por ejemplo 151=2.5');custom[Number(a)]=Number(v)
   }
   if(scope==='move')levels=range(1,n-1).filter(k=>k<start?on('prior'):on('local'));
   if(scope==='range')levels=range(num('from'),num('to'));
   if(scope==='book')levels=range(start,end);
   if(scope==='books')levels=checkIds('multi').flatMap(s=>range(+s,+s+29));
   if(['group','testament','all'].includes(scope))levels=data.live.filter(n=>scope==='all'||data.books[Math.floor((n-1)/30)][scope]===b[scope]);
   review({type:'campaign',mode,levels,custom,stars:num('stars'),...(scope==='move'?{target:n,clearTarget:on('target-open'),clearLater:on('later')}:{})})
  },'gold'));
  const bounds=()=>{
   $('bounds').innerHTML=val('scope')==='move'?select('target','Destino · disponible para jugar',Object.fromEntries(range(start,end).map(n=>[n,`${b.name} ${n-start+1} · Nivel ${n}`])),data.u.level)+check('prior','Completar libros anteriores',true)+check('local','Completar niveles previos del libro',true)+check('target-open','Dejar el destino sin resultado previo')+check('later','Borrar resultados desde el destino incluido'):val('scope')==='range'?`<div class="pc-flex">${input('from','Desde',start)}${input('to','Hasta',end)}</div>`:val('scope')==='books'?data.books.filter(b=>range(b.start,b.start+29).length).map(b=>`<label><input type="checkbox" data-multi="${b.start}"> ${esc(b.name)}</label>`).join(''):note('Solo se modifican los niveles publicados. Se conserva el resto de la campaña.')
  };$('scope').onchange=bounds;bounds()
 }
 function filter(){
  const books=filteredBooks();if(!books.length){$('book').innerHTML='';$('tiles').innerHTML=note('No hay libros en esta combinación.');$('bulk').innerHTML='';return}
  if(!books.includes(data.books[bookIndex]))bookIndex=data.books.indexOf(books[0]);
  $('book').innerHTML=opts(Object.fromEntries(books.map(b=>[data.books.indexOf(b),`${b.name} · ${b.start}–${b.start+29}`])),bookIndex);draw()
 }
 $('testament').onchange=$('group').onchange=filter;$('book').onchange=()=>{bookIndex=num('book');draw()};filter()
}
function single(n){
 const l=data.levels[n],op={type:'campaign',levels:[n]};
 modal('Nivel '+n,`<p>${data.special.includes(n)?'Desafío de Sabiduría · ':''}${data.attempts[n]?.n||0} intentos guardados · ${l?.score||0} puntos · ${esc(l?.completed_at||'Sin resultado')}</p>`+
 select('individual','Mejor resultado',stars,l?Number(l.stars):3)+`<div class="pc-flex">${button('Guardar estrellas',()=>review({...op,stars:num('individual')}))}${action('Dejar disponible',{type:'campaign',target:n},'pale')}${action('Bloquear desde aquí',{type:'campaign',target:n-1},'pale',n<=1||n>data.u.level)}${action('Borrar resultado',{...op,mode:'reset'},'danger')}</div>`+note('El nivel de campaña define el acceso. Moverlo conserva las estrellas posteriores. Cero estrellas representa un intento sin superar.'))
}

function growthView(g){
 return box(`<h3>Progresión · V2</h3><p>Récord ${fmt(g.record)} pts · Mejor rango ${esc(g.best||'sin registro')} · Puntos históricos ${fmt(g.earned)}</p>
 <p>Sabiduría histórica ${fmt(g.knowledge)} · Gastada ${fmt(g.spent)} · Intercambios ${g.trades}</p>
 <p>${Object.entries(g.sources).map(([k,n])=>esc(k)+' '+fmt(n)).join(' · ')}</p>
 <details><summary>Premios de rango</summary>${Object.values(g.marks).map(m=>row(m.label,m.created_at,tag(m.claimed?'Recibido':Object.keys(m.gift).length?'Pendiente':'Sin premio'))).join('')}</details>
 <details><summary>Cambios de rango</summary>${g.history.map(h=>{const m=JSON.parse(h.notice);return row(m.from+' → '+m.to,h.created_at,'')}).join('')}</details>
 <details><summary>Últimos 100 movimientos V2</summary>${g.ledger.map(l=>row(l.resource+' · '+l.source,l.created_at+(l.actor?' · Admin '+l.actor:''),tag(l.before_value+' → '+l.after_value))).join('')}</details>`);
}
function resources(kind){
 const bag=kind==='bag',values=bag?data.bag:Object.fromEntries(['points','xp','sabiduria'].map(k=>[k,data.u[k]]));
 const title=k=>bag?data.items[k]?.name:labels[k];
 $('pc-body').innerHTML=(bag?'':note('Los puntos determinan el rango. La XP registra tu avance en el pase. El nivel de campaña se gestiona por separado. El saldo puede ser negativo. Consulta Disciplina para revisar las penalizaciones.'))+
 `<div class="pc-tools">${select('mode','Tipo de ajuste',{delta:'Sumar o retirar (−)',set:'Establecer saldo exacto'})}</div><div class="pc-grid">`+
 Object.entries(values).map(([k,v])=>box(`<div class="pc-flex">${bag?img(data.items[k].icon):img('imgs/'+(k==='points'?'puntos':k)+'-ui.webp')}<div><h3>${esc(title(k))}</h3><b>${fmt(v)} disponibles</b></div></div><p>${esc(bag?data.items[k].description:k==='xp'?(data.u.pass.next?'Próxima meta · '+fmt(data.u.pass.next)+' XP':'Pase completo'):k==='points'?data.u.rank.name:'Saldo de Sabiduría')}</p>`+
 input('qty-'+k,'Modificación','','number','placeholder="Sin cambios"')+`<div id="result-${k}"></div>`)).join('')+'</div><div class="pc-tools pc-flex">'+button('Revisar ajustes',()=>{
 const updates=Object.fromEntries(Object.keys(values).filter(k=>val('qty-'+k)!=='').map(k=>[k,num('qty-'+k)]));
 if(!Object.keys(updates).length)throw Error('Indica una cantidad.');
 review({type:kind,mode:val('mode'),values:updates})
 },'gold')+(bag?action('Dar 10 de cada una',{type:'bag',mode:'delta',values:Object.fromEntries(Object.keys(values).map(k=>[k,10]))},'pale')+action('Vaciar inventario',{type:'reset',keys:['bag']},'danger'):'')+'</div>'+
 (bag?'':growthView(data.u.growth))+head('Últimos movimientos')+(bag?data.ledger.map(l=>row(title(l.item)||l.item,`${l.created_at} · ${l.source} · ${l.reason||l.origin}`,tag(String(l.delta)))):data.money.map(l=>row(l.tipo,`${l.fecha} · ${l.detalle}`,tag(String(l.valor))))).join('');
 function update(){for(let k of Object.keys(values)){
 const value=val('qty-'+k)===''?values[k]:num('qty-'+k)+(val('mode')==='set'?0:values[k]);
 $('result-'+k).textContent='Resultado · '+fmt(value)
 }}
 $('pc-body').oninput=update;update()
}
function explore(list,card,bulk='',defaults=''){
 const values=k=>Object.fromEntries([...new Set(list.map(d=>d[k]).filter(Boolean))].map(v=>[v,labels[v]||v]));
 $('pc-body').innerHTML=`<div class="pc-tools pc-flex"><input id="search" type="search" aria-label="Buscar en el catálogo" placeholder="Buscar en el catálogo">${select('cat','Categoría',{'':'Todas',...values('category')})}${select('tier','Rareza',{'':'Todas',...values('rarity')})}${select('filter','Estado',{'':'Todos',...values('filter')},defaults)}</div><div id="results"></div>`;
 const show=()=>{
 const term=val('search').toLowerCase();
 const filtered=list.filter(d=>(!val('cat')||val('cat')===d.category)&&(!val('tier')||d.rarity===val('tier'))&&(!val('filter')||d.filter===val('filter'))&&[d.name,d.description,d.key].join(' ').toLowerCase().includes(term));
 $('results').innerHTML=head(`${filtered.length} de ${list.length}`,bulk?bulk(filtered):'')+`<div class="pc-grid">${filtered.map(card).join('')}</div>`;
 };
 $('pc-body').oninput=ev=>{if(['search','cat','tier','filter'].includes(ev.target.id))show()};show()
}
function cast(){
 let chars=data.cast.map(c=>({...c,category:!c.ready?'En producción':c.published?'Publicado':'Borrador',filter:c.owned?'En propiedad':'Sin adquirir'}));
 const alt=Object.fromEntries(chars.filter(c=>c.owned&&c.id!==data.u.avatar).map(c=>[c.id,c.name]));
 const give=ids=>review({type:'character',ids,mode:'give'});
 explore(chars,c=>box(`<div class="pc-flex">${img(c.portrait,'pc-face')}<div><h3>${esc(c.name)}</h3>${tag(c.filter,c.owned?'good':'')} ${tr(c.rarity)}</div></div><p>${esc(c.category)} · ${esc(c.acquiredAt||c.source||(c.initial?'Inicial':''))}</p><p>${esc(c.requirement?.label||'')} ${esc(c.requirement?.detail||'')}</p>${c.progress!=null?`<small>Progreso · ${c.progress} / ${esc(c.requirement?.value??'—')}</small>`:''}`+
 (c.owned?`<footer>${action(c.id===data.u.avatar?'Equipado':'Equipar',{type:'character',mode:'equip',ids:[c.id]},'pale',c.id===data.u.avatar)}${c.initial?'':button('Retirar',()=>{
 const op={type:'character',mode:'take',ids:[c.id]};
 if(c.id===data.u.avatar)modal('Elige un sustituto',select('alt','Equipar antes de retirar',alt),button('Continuar',()=>review({...op,alternative:val('alt')})));
 else review(op)
 },'danger')}</footer>`:c.ready&&c.published?`<footer><label><input type="checkbox" data-cast="${esc(c.id)}"> Elegir</label>${button('Otorgar',()=>give([c.id]))}</footer>`:'')),
 list=>`<div class="pc-flex">${button('Dar selección',()=>give(checkIds('cast')))}${button('Dar publicados del filtro',()=>give(list.filter(c=>!c.owned&&c.ready&&c.published).map(c=>c.id)),'pale')}${action('Volver a iniciales',{type:'character',mode:'initial'},'danger')}</div>`)
}
const rewardsText=d=>d.rewards.map(r=>(labels[r.type]||r.type)+' · '+r.value).join(' / ');
function dailyAmount(reward){
 return [[reward.points,'pts'],[reward.xp,'XP'],[reward.sabiduria,'Sabiduría']]
  .filter(([n])=>Number(n)>0).map(([n,label])=>fmt(n)+' '+label).join(' · ')||'Sin saldo adicional';
}
function dailyPanel(d){
 if(!d.days)return note('Actualiza la ficha para consultar la semana.');
 const grant=(day,label)=>action(label,{type:'grant_daily',week:d.week_start,day},'gold',!data.u.canEdit);
 const date=new Date(d.week_start+'T12:00:00Z');
 const format=new Intl.DateTimeFormat('es-CO',{day:'numeric',month:'short',timeZone:'UTC'});
 const tiles=d.days.map((paid,i)=>{
  const n=i+1,today=n===d.current_day,future=n>d.current_day;
  const stamp=format.format(date);date.setUTCDate(date.getUTCDate()+1);
  return `<li class="${paid?'paid':future?'future':'due'}" ${today?'aria-current="date"':''}>
   <div><b>${esc(d.day_names[i])}</b><small>${stamp}${today?' · Hoy':''}</small></div>
   <span>${dailyAmount(d.day_rewards[i])}</span>
   <strong>${paid?'✓ Recibido':future?'Próximo':today?'Disponible':'Sin reclamar'}</strong>
   ${!paid&&!future?grant(n,'Entregar'):''}</li>`;
 }).join('');
 const count=d.days.slice(0,6).filter(Boolean).length;
 const status=d.bonus_status==='claimed'?'✓ Recibido':d.can_claim_bonus?'Disponible':count===6?'Disponible el domingo':'Faltan '+(6-count)+' de 6 días';
 return box(`<div class="pc-head"><h3>Recompensas diarias</h3>${tag(d.claimed_days+' de 7 recibidas','good')}</div>
  <small>Semana del ${esc(d.week_start)} · Hora de Bogotá</small>
  <ol class="pc-week">${tiles}</ol>
  <div class="pc-week-bonus">
   ${img('imgs/mobile/daily/chest-'+(d.bonus_status==='claimed'?'open':'closed')+'-v1.webp')}
   <div><b>Bono semanal · ${status}</b><div>${dailyAmount(d.bonus_reward)}</div>
    <small>Se habilita el domingo al completar de lunes a sábado.</small></div>
   <div><b>Bonos recibidos · ${fmt(d.bonus_count)}</b><small>${d.last_bonus_week?'Último en la semana del '+esc(d.last_bonus_week):'Sin entregas registradas'}</small></div>
   ${d.can_claim_bonus?grant('bonus','Entregar bono'):''}
  </div>`);
}
function goals(rewards=false){
 const list=data.defs.map(d=>({...d,filter:data.flags.revoked?.[d.id]?'Revocado':!d.active||d.pending?'En preparación':labels[d.state]||d.state}));
 const op=(d,mode)=>({type:'reward',mode,ids:[d.id]});
 explore(list,d=>box(`<div class="pc-flex">${img(d.asset)}<div><h3>${esc(d.name)}</h3>${tag(d.filter,d.state==='claimed'?'good':'')} ${data.flags.awarded?.[d.id]?tag('Administrativo'):''}</div></div>
 <small>${esc(d.category)} · ${tr(d.rarity)} · #${d.id}</small><p>${esc(d.description)}</p><b>${esc(d.condition)}</b>${bar(d.progress,100)}<p>${d.progress}% · ${esc(d.claimed||d.earned||'Sin fecha')}</p>
 <small>${esc(rewardsText(d))}</small>${d.dependencies.length?`<p>Depende de ${esc(d.dependencies.join(', '))}</p>`:''}`+
 `<footer>${d.active&&!d.pending&&!d.delivered?`<label><input type="checkbox" data-goal="${d.id}"> Elegir</label>${action('Dejar pendiente',op(d,'pending'),'pale')}`:''}
 ${d.state!=='claimed'&&d.active&&!d.pending?action(d.delivered&&!data.flags.reopen?.['goal-'+d.id]?'Recuperar sin pagar':'Entregar',op(d,'claim')):''}
 ${data.flags.revoked?.[d.id]?action('Volver a evaluar',op(d,'auto'),'pale'):['unlocked','claimed'].includes(d.state)?button('Revocar',()=>modal('Revocar logro',note('Retira el reconocimiento y lo quita de la vitrina. Se conservan los bienes entregados. No podrá volver a cobrarse.'),action('Revisar',op(d,'revoke'),'danger')),'danger'):''}</footer>`),
 ()=>`<div class="pc-flex">${button('Dejar selección pendiente',()=>review({type:'reward',mode:'pending',ids:checkIds('goal').map(Number)}))}${button('Entregar selección',()=>review({type:'reward',mode:'claim',ids:checkIds('goal').map(Number)}),'pale')}${button('Recalcular',()=>review({type:'evaluate'},'evaluate'),'pale')}</div>`,rewards&&list.some(d=>d.filter==='Por reclamar')?'Por reclamar':'');
 if(rewards)$('pc-body').insertAdjacentHTML('afterbegin',dailyPanel(data.daily)+box(`<div class="pc-flex">${icon('rewards')}<div><h3>Premios reclamados</h3><small>Logros · Personajes del Camino · Rangos · Pase del Reino</small></div></div>
 <p>Devuelve los premios a «Por reclamar» y descuenta lo entregado. Conserva el progreso y las estrellas. Los eventos, cofres y regalos diarios quedan aparte.</p>
 <footer>${action('Quitar todos los premios',{type:'reopen_rewards'},'danger',!data.u.canEdit)}</footer>`))
}
function collection(){
 const items=[];
 for(const d of data.defs)[...d.rewards,{type:'trophy',value:'reward-'+d.id}].forEach((r,i)=>{
 if(r.type==='trophy'&&i<d.rewards.length)return;
 if(['xp','points','wisdom','character'].includes(r.type))return;
 const owned=data.inventory.find(o=>o.kind===r.type&&o.item_key===String(r.value));
 const book=data.books.find(b=>b.key===r.value);
 items.push({...d,r,i,owned,category:labels[r.type]||r.type,filter:r.type==='medallion'?labels[book?.state]:owned?'Obtenido':r.pending||!d.active||['skin','frame'].includes(r.type)?'En producción':'Sin adquirir'})
 });
 explore(items,d=>box(`<div class="pc-flex">${img(d.asset)}<h3>${esc(d.name)}</h3></div>${tag(d.filter)}<b>${esc(d.category)} · ${esc(d.r.value)}</b><p>${esc(d.condition)}</p><small>${tr(d.rarity)} · ${esc(d.owned?.created_at||'Logro '+d.id)}</small>`+
 (d.r.type==='medallion'?button('Ver medallones',()=>go('medals')):action(d.owned?'Retirar':'Otorgar',{type:'reward',mode:d.r.type==='trophy'?(d.owned?'hide':'trophy'):d.owned?'remove':'grant',ids:[d.id],index:d.i},d.owned?'danger':'',d.filter==='En producción'))));
 $('pc-body').insertAdjacentHTML('afterbegin',note('Otorgar un trofeo cambia el álbum y la vitrina. El logro y su recompensa se administran por separado.'))
}
function medals(){
 $('pc-body').innerHTML=box(bookFilters()+note('Se prepara el libro con 30 resultados reales. Bronce exige completarlo, plata requiere 75 estrellas y oro las 90.'))+'<div class="pc-grid" id="medals"></div>';
 const draw=()=>{$('medals').innerHTML=filteredBooks().map(b=>box(`<div class="pc-flex">${img(b.art?.center)}<div><h3>${esc(b.name)}</h3>${tag(labels[b.state])}</div></div><p>${b.completed}/30 · ${b.stars}/90 ★</p>${bar(b.stars,90)}`+
 (range(b.start,b.start+29).length===30?`<footer>${[2,2.5,3].map((stars,i)=>action(['Bronce','Plata','Oro'][i],{type:'campaign',levels:range(b.start,b.start+29),stars},'pale')).join('')}${action('Quitar al reiniciar libro',{type:'campaign',levels:range(b.start,b.start+29),mode:'reset'},'danger')}</footer>`:'<p>Producción pendiente</p>'))).join('')||'Sin coincidencias.'};
 $('testament').onchange=$('group').onchange=draw;draw()
}
function stories(){
 $('pc-body').innerHTML=head('Historias del Camino',button('Reiniciar elegidos',()=>review({type:'story',mode:'reset',ids:checkIds('story')}),'pale'))+note('Reiniciar conserva el premio cobrado. Preparar coloca al jugador en el punto del encuentro. La simulación guarda respuestas sin entregar premios.')+
 data.stories.map(s=>box(`<label><input type="checkbox" data-story="${esc(s.id)}"> ${esc(s.name)} · Nivel ${s.level}</label><p>${!s.published?'Borrador':s.outcome?tr(s.outcome):s.available?'Disponible':'Pendiente'} · ${esc(s.date||'')} · ${esc(s.answers.join(', '))}</p><p>Premio · ${esc(s.prize||data.items[s.reward]?.name||s.reward)} ${data.flags.story_paid?.[s.id]?'· Ya cobrado':''}</p><footer>`+
 Object.entries({reset:'Reiniciar',prepare:'Preparar',correct:'Simular acierto',incorrect:'Simular error',eligible:'Reactivar premio y reiniciar'}).filter(([m])=>m==='reset'||data.u.is_test).map(([mode,label])=>action(label,{type:'story',mode,ids:[s.id]},mode==='eligible'?'danger':'pale')).join('')+'</footer>')).join('')
}
function guides(){
 const status=k=>data.states[k]?.status||'not_started', keys=Object.keys(data.cues).filter(k=>k!=='crossing');
 $('pc-body').innerHTML=box('<h3>Guía actual · '+esc(data.narrator)+'</h3>'+['completed','in_progress','skipped','not_started'].map(s=>(labels[s]||'Pendientes')+' '+keys.filter(k=>status(k)===s).length).join(' · ')+action('Reiniciar todas las guías de esta cuenta',{type:'reset',keys:['tutorials']},'danger'))+box(select('guide','Narrador de la campaña',{auto:'Automático según perfil',peregrino:'Peregrino',peregrina:'Peregrina'},data.guide)+button('Guardar guía',()=>review({type:'guide',key:val('guide')})))+
 Object.entries(data.cues).map(([key,name])=>row(name,key==='crossing'?(data.flags.cinema?.crossing?'Programado':'Transición al explorar Mateo'):(labels[status(key)]||'Pendiente')+(status(key)==='not_started'?'':' · Paso '+(data.states[key].step+1)+' · '+data.states[key].updated),action(key==='crossing'&&data.flags.cinema?.crossing?'Cancelar programación':'Preparar guía',{type:'cue',key,mode:key==='crossing'&&data.flags.cinema?.crossing?'cancel':'prepare'}))).join('')+note('La guía de la bolsa se activa con ayudas disponibles. La guía de Sabiduría aparece en un nivel de desafío. El paso a Mateo también puede verse en vista previa sin desbloquear el Nuevo Testamento.')
}
function stats(){
 const s=data.stats;
 $('pc-body').innerHTML=box(`<p>${data.performance.runs} partidas con resultado · ${data.performance.correct} aciertos · ${data.performance.incorrect} errores</p><b>Racha de victorias · ${data.wins?.current_streak||0} / récord ${data.wins?.best_streak||0}</b><p>Intentos finalizados sin ayudas · ${Object.values(data.attempts).reduce((n,x)=>n+Number(x.clean),0)}</p>`)+head('Preguntas únicas por disciplina')+
 data.answers.map(a=>row(a.discipline,`${a.total} únicas · ${a.correct} con acierto · ${a.total-a.correct} sin acierto`)).join('')+
 (data.u.is_test?box('<h3>Ensayo con preguntas reales</h3><p>Registra aciertos, estrellas y posibles logros sin pagar premios. Los errores se colocan al final.</p>'+select('practice-level','Nivel',Object.fromEntries(data.live.map(n=>[n,n+(data.special.includes(n)?' · Desafío':'')])),data.u.level)+select('hits','Aciertos',{8:'8 de 10',9:'9 de 10',10:'10 de 10'},10)+button('Preparar ensayo',()=>review({type:'practice',level:num('practice-level'),hits:num('hits')},'evaluate')))+box(select('days-kind','Preparar una racha',{login:'Inicios de sesión',activity:'Días de actividad'})+input('days','Días consecutivos hasta hoy',7)+button('Simular días',()=>review({type:'stats',kind:val('days-kind'),days:num('days')},'evaluate'))):'')+
 head('Métricas registradas')+Object.entries(s).filter(([k,v])=>!k.includes('.')&&typeof v!=='object').map(([k,v])=>row(labels[k]||k,String(v))).join('')
}
function social(){
 $('pc-body').innerHTML=box(`<b>Ranking · ${data.u.is_test?'Fuera de clasificación':data.u.position}</b><p>Consulta de datos compartidos. Los cambios de clan se gestionan desde Clanes.</p><a href="clanes">Gestionar clanes</a>`)+head('Clan')+data.clans.map(c=>row(c.name,c.role+' · '+c.joined_at+(Number(c.is_active)?'':' · Inactivo'),'<a class="pc-btn" href="clanes?clan='+Number(c.id)+'">Ver clan</a>')).join('')+head('Amigos y solicitudes')+data.social.map(p=>row(p.username,p.player_id+' · '+p.status)).join('')+head('Últimas salas conservadas')+data.rooms.map(r=>row(r.room_code,r.created_at+' · '+r.status+' · '+r.score+' pts')).join('')
}
function account(){
 const u=data.u;
 $('pc-body').innerHTML=box(`<h3>${esc(u.username)} · ${u.player_id}</h3><p>Registro ${esc(u.created_at)} · Última actividad ${esc(u.last_active)}</p><p>${u.devices} sesiones guardadas vigentes</p>`) + (u.is_admin?note('Identidad y permisos administrativos protegidos.'):
 box(input('name','Nombre',u.username,'text')+input('email','Correo',u.email,'email')+select('sex','Perfil',{masculino:'Masculino',femenino:'Femenino'},u.sexo)+button('Actualizar perfil',()=>review({type:'profile',username:val('name'),email:val('email'),sexo:val('sex')})))+
 box(`<h3>Seguridad</h3>`+note('Las acciones siguientes cierran todas las sesiones. Convertir en prueba excluye la cuenta de clasificaciones y es permanente en el panel.')+
 `<footer>${action('Cerrar sesiones',{type:'security',mode:'sessions'},'pale')}${action(u.suspended?'Reactivar':'Suspender',{type:'security',mode:u.suspended?'activate':'suspend'},'danger')}${!u.is_test?action('Convertir en prueba',{type:'security',mode:'test'},'danger'):''}</footer>`+
 input('newpw','Nueva contraseña · 12 caracteres como mínimo','','password','autocomplete="new-password"')+button('Restablecer contraseña',()=>{let password=val('newpw');$('newpw').value='';review({type:'security',mode:'password',password})},'pale')))
}

function targets(){
 let out={};
 for(let c of data.cast){
  if(!c.published||c.initial||!c.ready)continue;
  let rule=data.defs.find(d=>d.id===c.achievement_id)?.rule||c.requirement?.condition;
  let n,stars=2;
  if(rule?.metric==='levels')n=+rule.value;
  else if(rule?.metric?.match(/^book\..+\.levels$/)){
   let book=data.books.find(b=>b.key===rule.metric.split('.')[1]);if(book)n=book.start+Number(rule.value)-1;
  }else if(rule?.all?.length===2&&rule.all[0].metric.endsWith('.levels')&&rule.all[1].metric.endsWith('.stars')&&rule.all[1].value===rule.all[0].value*3){
   let b=data.books.find(b=>b.key===rule.all[0].metric.split('.')[1]);if(b){n=b.start+Number(rule.all[0].value)-1;stars=3}
  }else if(!rule&&c.requirement.type==='level')n=c.requirement.value-1;
  if(n&&data.live.includes(n))out[c.id]={n,stars,name:c.name}
 }return out
}
function lab(){
 if(!data.u.is_test){
  $('pc-body').innerHTML=note('Los escenarios y las instantáneas se reservan para jugadores de prueba. Crea uno desde la lista o clasifica expresamente una cuenta normal desde Cuenta y acceso.')+head('Preparar una cuenta',button('Ver cuenta',()=>go('account')));return
 }
 const choices=targets();
 const examples={new:'Jugador nuevo',bag:'Con ayudas',collection:'Coleccionista',pending:'Premios pendientes',wisdom:'Antes de un desafío',story:'Antes de un encuentro',near:'Antes de un personaje',advanced:'Jugador avanzado',...DisciplineAdmin.scenarios,...gpLab,custom:'Personalizado'};
 const save=async kind=>{
  await api({action:'save',kind,name:val('save-name'),ops:kind==='preset'?queue:[],policy:val('policy')});await load();toast('Guardado en tu biblioteca.');
 };
 $('pc-body').innerHTML=box(`<h3>Preparar un escenario</h3>`+note('Agrega operaciones desde cualquier sección con «Añadir al laboratorio». Los cambios solo se aplican tras revisar y confirmar.')+
 select('example','Punto de partida',examples,'bag')+`<div id="lab-params"></div>`+
 button('Cargar en el borrador',()=>{
  const kind=val('example'),qty=num('units'),aids={type:'bag',mode:'set',values:Object.fromEntries(Object.keys(data.bag).map(k=>[k,qty]))};
  const prep=(target,stars=2)=>({type:'campaign',target,clearTarget:true,levels:range(1,target-1),stars});
  const reset={type:'reset',keys:['all']};
  if(Object.hasOwn(gpLab,kind))queue=[{type:'growth',mode:kind}];
  if(Object.hasOwn(DisciplineAdmin.scenarios,kind))queue=[{type:'discipline',mode:kind}];
  if(kind==='new')queue=[reset];
  if(kind==='bag')queue=[prep(num('destination')),aids];
  if(kind==='collection'){
   const ids=data.defs.filter(d=>d.active&&!d.pending&&d.rewards.some(r=>['badge','trophy','title'].includes(r.type))).slice(0,8).map(d=>d.id);
   queue=[prep(31,3),{type:'character',mode:'give',ids:data.cast.filter(c=>c.published&&c.ready&&!c.initial).slice(0,6).map(c=>c.id)},{type:'reward',mode:'claim',ids}]
  }
  if(kind==='pending')queue=[{type:'reward',mode:'pending',ids:[num('reward-id')]}];
  if(kind==='wisdom')queue=[prep(num('destination')),aids];
  if(kind==='story')queue=[{type:'story',mode:'prepare',ids:[val('encounter')]},aids];
  if(kind==='near'){
   let goal=choices[val('near-id')];if(!goal)throw Error('No hay una meta publicada para este personaje.');
   queue=[reset,prep(goal.n,goal.stars)]
  }
  if(kind==='advanced')queue=[prep(num('destination'),num('lab-stars')),aids,{type:'wallet',mode:'set',values:{points:num('lab-points'),xp:num('lab-xp'),sabiduria:num('lab-sab')}}];
  if(kind==='custom')queue=[];render()
 },'pale'))+
 head('Borrador · '+queue.length,button('Vaciar',()=>{queue=[];render()},'pale'))+
 queue.map((o,i)=>row(describe(o),'Paso '+(i+1),button('Editar',()=>modal('Editar paso',`<label>Configuración del paso<textarea id="edit-op" rows="10">${esc(JSON.stringify(o,null,2))}</textarea></label>`,button('Actualizar',()=>{
 let next=JSON.parse(val('edit-op'));if(next.type!==o.type)throw Error('Conserva el tipo del paso.');queue[i]=next;dialog.close();render()
 })),'pale')+button('Quitar',()=>{queue.splice(i,1);render()},'danger'))).join('')+
 box(select('policy','Resultado',{only:'Preparar sin entregar',metrics:'Actualizar estadísticas',evaluate:'Evaluar logros',collect:'Entregar nuevos premios'})+
 button('Revisar escenario',()=>review(queue,val('policy'),true),'gold',!queue.length))+
 head('Biblioteca privada')+box(input('save-name','Nombre de la copia o escenario','','text','maxlength="80"')+`<footer>${button('Guardar escenario',()=>save('preset'),'pale',!queue.length)}${button('Guardar estado actual',()=>save('snapshot'))}</footer><details><summary>Qué contiene una instantánea</summary><p>Campaña, saldos, avatar, título y ${esc(data.snapshot.join(', '))}. No incluye acceso, relaciones compartidas ni archivos de partidas. Restaurar descarta los intentos guardados y conserva el historial de resultados que exista en ese momento.</p></details>`)+
 data.saves.map(s=>row(s.name,(s.kind==='preset'?'Escenario':'Instantánea')+' · '+s.created_at,s.kind==='preset'?button('Abrir borrador',async()=>{const {preset}=await api({action:'preset',id:s.id});queue=preset.ops;render();$('policy').value=preset.policy},'pale'):action('Restaurar',{type:'restore',id:s.id},'danger'))).join('');
 const fields=()=>{
 const k=val('example'),levels=k==='wisdom'?data.special:data.live;
 $('lab-params').innerHTML=(['bag','advanced','wisdom'].includes(k)?select('destination','Destino',Object.fromEntries(levels.map(n=>[n,`${n} · ${data.books[Math.floor((n-1)/30)].name}`])),k==='advanced'?levels.at(-1):levels[0]):'')+
 (['wisdom','bag','story','advanced'].includes(k)?input('units','Unidades de cada ayuda',10):'')+
 (k==='pending'?select('reward-id','Logro',Object.fromEntries(data.defs.filter(d=>d.active&&!d.pending&&!d.delivered).map(d=>[d.id,d.name]))):'')+
 (k==='story'?select('encounter','Encuentro',Object.fromEntries(data.stories.filter(s=>s.published&&data.live.includes(s.level)).map(s=>[s.id,s.name]))):'')+
 (k==='near'?select('near-id','Objetivo con requisito de campaña publicado',Object.fromEntries(Object.entries(choices).map(([id,c])=>[id,c.name+' · '+c.n])))+note('Reinicia el estado de prueba y prepara los resultados anteriores. Completa el nivel jugando para activar el requisito.'):'')+
 (k==='advanced'?select('lab-stars','Estrellas',stars,3)+input('lab-points','Puntos',500)+input('lab-xp','XP',800)+input('lab-sab','Sabiduría',50):'')
 };$('example').onchange=fields;fields()
}
function reset(){
 let keys={campaign:'Campaña y registros de intentos',stars:'Estrellas · conservar niveles abiertos',points:'Puntos',xp:'Experiencia',sabiduria:'Sabiduría',bag:'Todas las ayudas',characters:'Personajes adicionales',achievements:'Revocar logros concedidos',collection:'Inventario y vitrina',rewards:'Retirar premios pendientes',tutorials:'Tutoriales',cinema:'Introducción',stories:'Encuentros',streaks:'Rachas y días registrados',stats:'Estadísticas y preguntas únicas'};
 if(data.u.is_test)keys.daily='Regalos diarios y su elegibilidad';
 $('pc-body').innerHTML=box(note('Solo se restablecen los apartados que marques. Los premios entregados conservan su comprobante. Las estadísticas calculadas se reconstruyen a partir de los registros restantes.')+Object.entries(keys).map(([k,v])=>`<label><input type="checkbox" data-reset="${k}"> ${esc(v)}</label>`).join('')+button('Revisar selección',()=>{const keys=checkIds('reset');if(!keys.length)throw Error('Elige un apartado.');review({type:'reset',keys})},'danger'))+
 (data.u.is_test?box('<h3>Empezar de cero</h3>'+note('Se borran los resultados, las entregas, las rachas, los registros económicos y la colección de prueba. Se conservan identidad, amistades, clan, sesiones, auditoría y copias guardadas.')+action('Reiniciar cuenta de prueba',{type:'reset',keys:['all']},'danger')):'')
}
function audit(){
 $('pc-body').innerHTML=data.history.map((l,i)=>row(l.reason,`${l.created_at} · ${l.username} · ${l.action} · ${l.outcome}`,button('Detalles',async()=>{
 const r=await api({action:'history',id:l.operation_id});modal('Registro administrativo',`<small>${esc(l.operation_id)}</small><p>${esc(l.reason)}</p>`+diff(r.changes),i===0&&l.reversible?action('Deshacer saldos',{type:'undo',id:l.operation_id},'danger'):'')
 },'pale'))).join('')||note('Aún no hay operaciones registradas para este jugador.')
}
const views={home,campaign,wallet:()=>resources('wallet'),bag:()=>resources('bag'),cast,goals,rewards:()=>goals(true),collection,medals,stories,guides,stats,social,account,discipline:()=>DisciplineAdmin.detail($("pc-body"),data.u.player_id,data.u.canEdit),lab,reset,audit};
const topbar=document.querySelector('.top-navbar');
new ResizeObserver(()=>root.style.setProperty('--pc-top',topbar.offsetHeight+'px')).observe(topbar);
window.addEventListener('hashchange',()=>{if(data){dialog.close();render();window.scrollTo(0,0)}});
load().catch(e=>{$('pc-player').textContent=e.message});

})();
