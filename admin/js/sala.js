(()=>{
'use strict';
const $=id=>document.getElementById('rs-'+id);
const state=JSON.parse($('data').textContent);
const {modes,books,types,grades}=state;
const test=$('test'), f=test.elements, rules=$('rules'), filters=$('filters'), editor=$('editor'), form=$('question');
const fmt=n=>n.toLocaleString('es-CO');
const escape=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const icon={historia:'path-v1.webp',personajes:'profile-v1.webp',versiculos:'bible-v1.webp',doctrina:'ranking-v1.webp',puntuacion:'ranking-v1.webp',duelo:'duel-v1.svg',rapido:'events-v1.webp',eliminacion:'gift-v1.webp',cooperativo:'clan-v1.webp'};
const art=k=>'<img alt="" src="../imgs/mobile/icons/'+icon[k]+'">';
let toastTimer,queryId=0,page=1,delay,editing='',busy=false;
function toast(text){
  $('toast').textContent=text;$('toast').hidden=false;clearTimeout(toastTimer);
  toastTimer=setTimeout(()=>$('toast').hidden=true,4400);
}
async function api(url='',body){
  const res=await fetch('sala-api.php'+url,body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':state.csrf},body:JSON.stringify({...body,revision:state.revision})}:{cache:'no-store'});
  const data=await res.json();
  if(!res.ok||data.error)throw Error(data.error||'Revisa la conexión.');
  if(!body&&data.revision!==undefined&&data.revision!==state.revision)throw Error('Hay cambios en otra sesión. Recarga el panel.');
  return data;
}
function summary(){
  const total=Object.values(state.counts).flatMap(Object.values).reduce((a,b)=>a+b,0);
  $('summary').textContent=fmt(total)+' preguntas activas · '+Object.values(state.rules.modes).filter(x=>x.open).length+' modalidades abiertas';
  $('stats').innerHTML=Object.entries(types).map(([id,title])=>{
    const a=state.counts.antiguo[id],n=state.counts.nuevo[id];
    return '<button data-type="'+id+'">'+art(id)+'<span>'+title+'<b>'+fmt(a+n)+'</b><small>'+a+' AT · '+n+' NT</small></span></button>';
  }).join('');
}
function clearChoice(){
  f.question_id.value='';
  $('selected').hidden=true;
}
$('random').onclick=()=>{clearChoice();configure();preview();};
function practiceQuestion(row){
  if(!test.checkValidity())test.reset();
  configure();
  f.question_id.value=row.id;
  $('selected').hidden=false;
  $('selected').querySelector('p').textContent=row.pregunta;
  f.tematica.value=row.testamento;
  f.tipo_preguntas.value=row.tipo;
  f.dificultad.value=row.dificultad;
  f.num_preguntas.value='1';
  f.bots.value='wait';
  refreshConfig();
  location.hash='prueba';
}
function practiceRoom(room){
  test.reset();
  f.mode.value=room.mode;
  configure();
  const cfg=room.settings;
  const cap=Math.min(room.limit,+f.max_jugadores.max);
  f.max_jugadores.value=cap;
  f.players.value=Math.max(2,Math.min(cap,room.occupants));
  for(const key of ['tematica','tipo_preguntas','dificultad','tiempo_por_pregunta','objetivo_aciertos'])f[key].value=cfg[key];
  f.num_preguntas.value=room.mode==='duelo'?cfg.num_rondas:cfg.num_preguntas;
  f.num_vidas.value=room.mode==='duelo'?cfg.vida_inicial:cfg.num_vidas;
  for(const key of ['sistema_vidas','bonus_velocidad','activar_poderes'])if(!f[key].disabled)f[key].checked=!!cfg[key];
  refreshConfig();
  location.hash='prueba';
  if(cap<room.limit)toast('La prueba respeta el cupo máximo actual.');
}
function configure(){
  clearChoice();
  const mode=f.mode.value,r=state.rules.modes[mode],limit=r.limit;
  f.max_jugadores.max=limit; f.max_jugadores.value=Math.min(6,limit);
  f.players.value=Math.min(4,limit);
  f.players.readOnly=f.max_jugadores.readOnly=limit===2;
  f.dificultad.value=r.grade||'media'; f.num_preguntas.value=r.rounds; f.tiempo_por_pregunta.value=r.seconds;
  f.sistema_vidas.checked=mode==='eliminacion';f.sistema_vidas.disabled=mode==='eliminacion';
  $('description').textContent=modes[mode][4]+(limit===2?' Solo dos jugadores.':' Cupo de 2 a '+limit+'.')+(r.open?'':' En pausa para jugadores.');
  refreshConfig();
}
function refreshConfig(){
  f.players.max=f.max_jugadores.value;
  f.num_vidas.parentElement.hidden=!f.sistema_vidas.checked; f.num_vidas.disabled=!f.sistema_vidas.checked;
  f.objetivo_aciertos.parentElement.hidden=f.mode.value!=='cooperativo';
  f.objetivo_aciertos.disabled=f.mode.value!=='cooperativo';
  f.objetivo_aciertos.max=f.num_preguntas.value;
  if(+f.objetivo_aciertos.value>+f.num_preguntas.value)f.objetivo_aciertos.value=f.num_preguntas.value;
  let n=0;
  for(const b in books)for(const k in types)if(['completa',b].includes(f.tematica.value)&&['mixto',k].includes(f.tipo_preguntas.value))n+=state.counts[b][k];
  $('availability').textContent=(f.question_id.value?'Pregunta seleccionada':fmt(n)+' preguntas')+' · 5 s de inicio · 10 s de explicación';
}
function preview(play=false){
  if(!test.reportValidity())return;
  test.requestSubmit(test.querySelector('[value="'+(play?'play':'lobby')+'"]'));
}
window.addEventListener('message',event=>{
  if(event.origin!==location.origin||event.source!==$('frame').contentWindow)return;
  switch(event.data){
    case 'rs-replay':preview(true);break;
    case 'rs-invite':
      if(+f.players.value<+f.max_jugadores.value){f.players.stepUp();preview();}
      break;
    case 'rs-close':
      expand(false);
      $('frame').src='about:blank';
      $('frame').style.display='none';
      toast('Prueba cerrada. Crea otra sala cuando quieras.');
      break;
    case 'rs-adjust':
      expand(false);
      f.mode.focus({preventScroll:true});
      test.scrollIntoView({block:'center'});
      break;
  }
});
f.mode.onchange=configure;
test.onchange=e=>{
  if(['tematica','tipo_preguntas','dificultad','num_preguntas'].includes(e.target.name))clearChoice();
  if(e.target===f.max_jugadores&&+f.players.value>+f.max_jugadores.value)f.players.value=f.max_jugadores.value;
  refreshConfig();
};
test.onsubmit=()=>{$('frame').style.display='';if(matchMedia('(max-width:840px)').matches&&document.activeElement!==document.body)$('frame').scrollIntoView({block:'center'});};
$('width').onchange=()=>$('frame').style.width=$('width').value+'px';
function expand(on){
  document.querySelector('.rs-demo').classList.toggle('expanded',on);
  $('full').textContent=on?'Reducir':'Ampliar';
}
$('full').onclick=()=>expand(!document.querySelector('.rs-demo').classList.contains('expanded'));
document.addEventListener('keydown',e=>{if(e.key==='Escape')expand(false);});
function renderRules(){
  $('modes').innerHTML=Object.entries(modes).map(([key,[name,,,max,description]])=>{
    const r=state.rules.modes[key];
    const gradeOptions=Object.entries(grades).map(([id,label])=>'<option value="'+id+'" '+(id===(r.grade||'media')?'selected':'')+'>'+label+'</option>').join('');
    const number=(k,label,min,max)=>'<label>'+label+'<input required type="number" min="'+min+'" max="'+max+'" value="'+r[k]+'" name="'+key+'-'+k+'" '+(max===min?'readonly':'')+'></label>';
    return '<article class="rs-mode">'+art(key)+'<div><b>'+name+'</b><p>'+description+'</p><label class="rs-inline"><input type="checkbox" name="'+key+'-open" '+(r.open?'checked':'')+'> Habilitado</label></div><div class="rs-fields">'+number('limit','Cupo',2,max)+number('rounds','Rondas',1,100)+number('seconds','Segundos',5,100)+'<label style="grid-column:1/-1">Dificultad inicial<select name="'+key+'-grade">'+gradeOptions+'</select></label></div></article>';
  }).join('');
  $('switches').innerHTML=Object.entries({books,types}).map(([k,items])=>Object.entries(items).map(([id,name])=>'<label><input type="checkbox" name="'+k+'" value="'+id+'" '+(state.rules[k].includes(id)?'checked':'')+'>'+name+'</label>').join('')).join('');
}
rules.onsubmit=async e=>{
  e.preventDefault();if(busy)return;
  const data=new FormData(rules);
  const policy={books:data.getAll('books'),types:data.getAll('types'),modes:{}};
  for(const k in modes)policy.modes[k]={open:data.has(k+'-open'),grade:data.get(k+'-grade'),limit:+data.get(k+'-limit'),rounds:+data.get(k+'-rounds'),seconds:+data.get(k+'-seconds')};
  busy=true;
  try{
    const out=await api('',{action:'rules',rules:policy});
    Object.assign(state,out,{rules:policy});summary();renderRules();configure();toast('Reglas guardadas para Sala.');
  }catch(err){toast(err.message);}finally{busy=false;}
};
async function list(p=1){
  const id=++queryId;
  const params=new URLSearchParams(new FormData(filters));params.set('page',p);
  try{
    const data=await api('?'+params);
    if(id!==queryId)return;
    page=data.page;
    $('results').textContent=fmt(data.total)+' preguntas · '+Object.entries(grades).map(([k,v])=>v+' '+(data.grades[k]||0)).join(' · ');
    $('list').replaceChildren(...data.rows.map(row=>{
      const b=document.createElement('button');b.className='rs-item';
      b.innerHTML=art(row.tipo)+'<span><small>'+types[row.tipo]+' · '+books[row.testamento]+' · '+grades[row.dificultad]+'</small><strong>'+escape(row.pregunta)+'</strong><small>'+escape(row.referencia)+' · Tema '+row.tema+'</small></span><b class="rs-tag">'+(!row.active?'En pausa':row.edited?'Personalizada':'Editar')+' ›</b>';
      b.onclick=()=>openQuestion(row);
      if(!row.active)return b;
      const group=document.createElement('div'),tryButton=document.createElement('button');
      group.className='rs-try';
      tryButton.textContent='Probar';
      tryButton.setAttribute('aria-label','Probar '+row.pregunta);
      tryButton.onclick=()=>practiceQuestion(row);
      group.append(b,tryButton);
      return group;
    }));
    if(!data.total)$('list').textContent='Sin coincidencias. Prueba otro filtro.';
    $('page').textContent=page+' / '+Math.max(1,Math.ceil(data.total/12));
    $('prev').disabled=page<=1;$('next').disabled=page*12>=data.total;
  }catch(err){toast(err.message);}
}
filters.onsubmit=e=>e.preventDefault();
filters.oninput=()=>{clearTimeout(delay);delay=setTimeout(()=>list(),200);};
$('reset').onclick=()=>{filters.reset();list();};
$('stats').onclick=e=>{const key=e.target.closest('[data-type]')?.dataset.type;if(key){filters.elements.tipo.value=key;list();}};
for(const [button,step] of [['prev',-1],['next',1]])$(button).onclick=()=>{list(page+step);filters.scrollIntoView({block:'center'});};
function openQuestion(row){
  form.reset();editing=row?.id||'';$('error').textContent='';
  $('title').textContent=row?'Editar pregunta':'Nueva pregunta';
  const q=form.elements;
  for(const name of ['testamento','tipo','dificultad'])q[name].value=row?.[name]||filters.elements[name].value||q[name].value;
  if(row){
    for(const name of ['referencia','pregunta','justificacion'])q[name].value=row[name];
    row.opciones.forEach((value,i)=>q.option[i].value=value);q.active.checked=row.active;
  }
  $('restore').hidden=!row?.edited;
  $('restore').textContent=row?.extra?'Eliminar pregunta':'Restaurar original';
  editor.showModal();editor.scrollTop=0;
}
$('add').onclick=()=>openQuestion();
$('close').onclick=()=>editor.close();
async function save(action){
  if(busy)return;
  const data=new FormData(form),question=Object.fromEntries(data);
  const opts=data.getAll('option');opts.unshift(...opts.splice(+data.get('correct'),1));
  question.opciones=opts;question.active=data.has('active');
  busy=true;
  try{
    Object.assign(state,await api('',{action,id:editing,question}));
    if(editing===f.question_id.value)clearChoice();
    editor.close();summary();refreshConfig();list(editing?page:1);toast('Banco actualizado. Las partidas en curso conservan sus preguntas.');
  }catch(err){$('error').textContent=err.message;}finally{busy=false;}
}
form.onsubmit=e=>{e.preventDefault();save('edit');};
$('restore').onclick=()=>{if(confirm($('restore').textContent+' y descartar los cambios guardados en esta pregunta?'))save('restore');};
async function live(){
  try{
    const {rooms}=await api('?view=rooms');
    const labels={waiting:'En espera',loading:'Iniciando',in_game:'Jugando',complete:'Completa o finalizada'};
    $('live').innerHTML=rooms.map((r,index)=>'<button class="rs-item" title="Simular configuración" data-room="'+index+'">'+art(r.mode)+'<span><strong>'+escape(r.room_code)+' · '+escape(r.username)+'</strong><small>'+modes[r.mode][0]+' · '+labels[r.status]+'</small></span><b>'+r.occupants+' / '+r.limit+' · Simular ›</b></button>').join('')||'No hay salas abiertas.';
    $('live').querySelectorAll('[data-room]').forEach(btn=>btn.onclick=()=>practiceRoom(rooms[btn.dataset.room]));
  }catch(err){toast(err.message);}
}
$('refresh').onclick=live;
function show(tab){
  const tabs=[...document.querySelectorAll('[data-tab]')];
  if(!tabs.some(b=>b.dataset.tab===tab))tab='prueba';
  tabs.forEach(b=>{const on=b.dataset.tab===tab;b.setAttribute('aria-pressed',String(on));document.getElementById(b.dataset.tab).hidden=!on;});
  if(tab==='banco')list();
  if(tab==='salas')live();
  if(tab==='prueba'){
    preview(!!f.question_id.value);
    if(f.question_id.value)$('frame').scrollIntoView({block:'center'});
  }else $('frame').src='about:blank';
}
document.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>{location.hash=b.dataset.tab;});
window.addEventListener('hashchange',()=>show(location.hash.slice(1)));
summary();renderRules();configure();show(location.hash.slice(1));
})();