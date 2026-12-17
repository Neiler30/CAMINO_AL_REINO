(()=>{
'use strict';
const $=s=>document.querySelector(s),app=$('#gs-app'),host=$('#guide-studio'),notice=$('#gs-alert');
let data,key='home',i=0,actor='peregrino',tab='editor',busy=false,filter={},changed=false;
const esc=v=>String(v??'').replace(/[&<>"']/g,s=>'&#'+s.charCodeAt(0)+';');
const btn=(a,label,cls='')=>'<button type="button" class="'+cls+'" data-do="'+a+'">'+label+'</button>';
const select=(name,title,choices,current)=>'<label>'+title+'<select name="'+name+'">'+Object.entries(choices).map(([v,l])=>'<option value="'+esc(v)+'" '+(current==v?'selected':'')+'>'+esc(l)+'</option>').join('')+'</select></label>';
const check=(name,label,on)=>'<label><input type="checkbox" name="'+name+'" value="1" '+(on?'checked':'')+'>'+label+'</label>';
const name=(id,a)=>a+'_'+id+'.mp3';
const status=v=>!data.meta[v.src]?'Pendiente':v.recorded!==v.text?'Revisar':'Listo';
const keys=()=>Object.keys(data.tours),voices=()=>Object.keys(data.cast);
function all(){
 return keys().flatMap(k=>data.tours[k].steps.flatMap((s,j)=>voices().map(a=>({k,s,j,a,v:s.voices[a],t:data.tours[k]}))));
}
function matches({k,s,a,t,v}){
 return (!filter.screen||filter.screen===t.screen)&&(!filter.tour||filter.tour===k)&&(!filter.actor||filter.actor===a)&&(!filter.sound||filter.sound===status(v))&&(!filter.state||(filter.state==='draft'?t.draft:filter.state===(t.published?'on':'off')));
}
function message(text){notice.textContent=text;notice.hidden=!text}
async function request(op,form=new FormData()){
 if(busy)return;busy=true;app.inert=true;message(op==='upload'?'Validando y guardando el MP3…':'Consultando el estudio…');
 form.set('csrf',host.dataset.token);form.set('op',op);
 try{
   const r=await fetch('guide-api.php',{method:'POST',body:form});
   const body=await r.json();
   if(!r.ok)throw Error(body.error);
   const old=data?.tours[key]?.steps[i]?.id;
   if(!data&&Object.hasOwn(body.tours,location.hash.slice(1)))key=location.hash.slice(1);
   data=body;changed=false;
   i=Math.max(0,data.tours[key].steps.findIndex(s=>s.id===old));
   render();message(op==='list'?'':op==='publish'?'Publicación guardada. Se verá al volver a entrar en la sección.':'Borrador guardado. Publica para aplicar el cambio.');
 }catch(e){message(e.message||'No se pudo guardar.');if(!data)app.innerHTML=btn('list','Reintentar')}
 finally{busy=false;app.inert=false}
}
function player(v,a,id){
 const m=data.meta[v.src];return '<strong class="gs-'+status(v)+'">'+status(v)+'</strong> '+(!m?'':'<small>'+m.seconds+' s · '+Math.ceil(m.size/1024)+' KB · '+m.date+'</small><audio controls preload="none" src="../'+esc(v.src)+'"></audio><a download="'+name(id,a)+'" href="../'+esc(v.src)+'">Descargar MP3</a>');
}
function upload(v){return '<label class="gs-file">'+(v.src?'Reemplazar':'Cargar MP3')+'<input type="file" accept=".mp3,audio/mpeg" data-upload></label>'}
function edit(){
 const t=data.tours[key],s=t.steps[i],v=s.voices[actor];
 return '<form id="gs-form"><div class="gs-grid">'+select('key','Tutorial',Object.fromEntries(keys().map(k=>[k,data.tours[k].name])),key)+select('index','Paso',t.steps.map((p,j)=>(j+1)+' · '+p.name),i)+'</div>'+
 '<div class="gs-row">'+voices().map(a=>btn('actor-'+a,'<img width="37" src="../'+esc(data.cast[a].portrait)+'">'+data.cast[a].name+' · '+status(s.voices[a]),actor===a?'chosen':'')).join('')+'</div>'+
 '<p><b>'+esc(s.id)+'</b> · '+esc(t.screen)+' · '+(t.published?'Activo':'Desactivado')+(t.draft?' · Con borrador':'')+'</p>'+
 '<label>Guion de '+data.cast[actor].name+'<textarea maxlength="800" name="text" rows="5" required>'+esc(v.text)+'</textarea></label><small id="gs-warning"></small>'+
 '<div class="gs-row">'+btn('copy','Copiar texto')+btn('filename','Copiar nombre')+'</div><code>'+name(s.id,actor)+'</code>'+
 '<div class="gs-audio">'+player(v,actor,s.id)+'<small>'+esc(v.src||'sonidos/dialogos/'+actor+'/ediciones/{huella}/'+name(s.id,actor))+'</small><div class="gs-row">'+upload(v)+(v.src?btn('remove','Eliminar audio','danger'):'')+'</div></div>'+
 (t.native?'<p>Escena original con coreografía propia. Conserva sus tiempos, orden y disparador.</p>':
 '<details><summary>Enfoque y comportamiento</summary><div class="gs-grid">'+select('trigger','Descubrimiento',{auto:'Al descubrir',manual:'Solo en Ajustes del administrador'},t.trigger)+select('order','Orden',Object.fromEntries(t.steps.map((_,j)=>[j+1,j+1])),i+1)+
 select('target','Elemento',data.targets[key],s.target)+select('position','Diálogo',{auto:'Automático',above:'Arriba',below:'Abajo'},s.position)+select('pose','Gesto',{welcome:'Saludo',point:'Señalar',cheer:'Celebrar'},s.pose)+
 select('animation','Movimiento',{idle:'Animado',still:'Quieto'},s.animation)+select('action','Toques en el foco',{block:'Bloquear',continue:'Continuar'},s.action)+'<small>Avance automático al terminar la voz o el tiempo de lectura.</small>'+check('enabled','Mostrar este paso',s.active!==false)+check('skip','Permitir omitir',t.skip!==false)+'</div></details>')+
 '<div class="gs-row">'+check('active','Tutorial activo',t.active!==false)+check('textOnly','Permitir texto si falta voz',false)+'</div><div class="gs-row">'+btn('save','Guardar borrador')+btn('publish','Publicar tutorial','chosen')+btn('lab','Ensayar')+'</div></form>';
}
function filters(){
 const options=Object.fromEntries(keys().map(k=>[k,data.tours[k].name]));
 return '<div class="gs-grid gs-filter">'+select('screen','Pantalla',{'':'Todas',...Object.fromEntries(keys().map(k=>[data.tours[k].screen,data.tours[k].screen]))},filter.screen)+select('tour','Función',{'':'Todas',...options},filter.tour)+select('actor','Guía',{'':'Ambos',peregrino:'Peregrino',peregrina:'Peregrina'},filter.actor)+select('state','Estado',{'':'Todos',on:'Activo',off:'Desactivado',draft:'Borrador'},filter.state)+select('sound','Audio',{'':'Todos',Pendiente:'Pendiente',Revisar:'Revisar',Listo:'Listo'},filter.sound)+'</div>';
}
function library(){
 const rows=all().filter(matches);
 return filters()+'<div class="gs-row"><b>'+rows.length+' diálogos</b>'+btn('txt','TXT')+btn('csv','CSV')+'</div>'+rows.map(({s,k,t,a,j,v})=>'<article data-key="'+k+'" data-i="'+j+'" data-actor="'+a+'"><h3>'+data.cast[a].name+' · '+esc(t.name)+' · '+(j+1)+'</h3><p>'+esc(v.text)+'</p><code>'+name(s.id,a)+'</code>'+player(v,a,s.id)+'<div class="gs-row">'+btn('copy','Copiar texto')+btn('edit','Editar')+upload(v)+'</div></article>').join('');
}
function lab(){
 const t=data.tours[key];
 return '<h2>'+esc(t.name)+'</h2><p>Ensayo aislado del borrador. Usa capturas de ensayo cuando existen y una maqueta identificada por el selector en las demás escenas. No abre una partida ni guarda pasos.</p><div class="gs-row">'+
 select('actor','Guía',{peregrino:'Peregrino',peregrina:'Peregrina'},actor)+select('width','Tamaño',{320:'320 × 568',390:'390 × 844',430:'430 × 854',1024:'1024 × 768'},390)+select('index','Paso',t.steps.map(s=>s.name),i)+check('voice','Con audio',true)+btn('step','Solo este paso')+btn('full','Completo','chosen')+'</div><div class="gs-phone"><iframe title="Laboratorio de guías" src="guide-lab.php"></iframe></div>';
}
function render(){
 const rows=all(),ready=rows.filter(x=>status(x.v)==='Listo'),n=keys().length,active=keys().filter(k=>data.tours[k].published).length;
 const complete=keys().filter(k=>!data.tours[k].issues.length&&rows.filter(x=>x.k===k).every(x=>status(x.v)==='Listo')).length;
 const errors=keys().flatMap(k=>data.tours[k].issues);
 const stats={'Tutoriales':n,'Pasos':rows.length/2,'Activos':active,'Desactivados':n-active,'Requeridos':rows.length,'Cargados':rows.filter(x=>data.meta[x.v.src]).length,'Pendientes':rows.filter(x=>status(x.v)==='Pendiente').length,'Revisar':rows.filter(x=>status(x.v)==='Revisar').length,'Peregrino':ready.filter(x=>x.a==='peregrino').length,'Peregrina':ready.filter(x=>x.a==='peregrina').length,'Listos con voz':complete,'Incompletos':n-complete,'Errores':errors.length};
 const filtered=[...new Set(rows.filter(matches).map(x=>x.k))];
 app.innerHTML='<div class="gs-head"><img src="../'+data.cast.peregrino.portrait+'" width="66"><div><h2>Voces del Camino</h2><span>'+ready.length+' de '+rows.length+' narraciones listas</span><progress value="'+ready.length+'" max="'+rows.length+'"></progress></div><img src="../'+data.cast.peregrina.portrait+'" width="66"></div>'+
 '<details open><summary>Producción y servidor</summary><div class="gs-stats">'+Object.entries(stats).map(([n,v])=>'<div><strong>'+v+'</strong>'+n+'</div>').join('')+'</div>'+esc(errors.join(' · '))+
 '<small>PHP · Subida '+esc(data.upload)+' · POST '+esc(data.post)+' · Máximo efectivo '+(data.limit/1000000).toFixed(2)+' MB · Escritura '+data.write.map((v,i)=>data.cast[voices()[i]].name+(v?' ✓':' falló')).join(' · ')+'</small></details>'+
 '<nav class="gs-row">'+Object.entries({editor:'Editor',library:'Biblioteca',lab:'Laboratorio',history:'Historial'}).map(([a,n])=>btn(a,n,a===tab?'chosen':'')).join('')+'</nav>'+
 (tab==='editor'?filters()+'<div class="gs-layout"><aside>'+filtered.map(k=>btn('key-'+k,esc(data.tours[k].name)+'<small>'+data.tours[k].screen+' · '+data.tours[k].steps.length+' pasos</small>',key===k?'chosen':'')).join('')+'</aside>'+edit()+'</div>':
 tab==='library'?library():tab==='lab'?lab():data.log.map(l=>'<article>'+esc(l.created_at+' · Admin '+l.actor_id+' · '+l.operation+' · '+l.clip)+(l.operation==='publish'?btn('backup-'+l.id,'Recuperar edición anterior en borrador'):'')+'</article>').join('')||'Sin ediciones registradas');
 if(tab==='lab')resize();
}
function resize(){
 const f=$('.gs-phone iframe'),w=+app.querySelector('[name=width]').value,h=({320:568,390:844,430:854,1024:768})[w],scale=Math.min(1,f.parentNode.clientWidth/w,Math.max(280,innerHeight-104)/h);
 Object.assign(f.style,{width:w+'px',height:h+'px',transform:'scale('+scale+')'});f.parentNode.style.height=h*scale+'px';
}
function fields(k,j,a){
 const t=data.tours[k],s=t.steps[j];
 const form=tab==='editor'?new FormData($('#gs-form')):new FormData();
 if(tab!=='editor'){
    const opts={text:s.voices[a].text,order:j+1,target:s.target,position:s.position||'auto',animation:s.animation||'idle',action:s.action||'block',pose:s.pose||'welcome',advance:'audio',trigger:t.trigger||'auto',enabled:+(s.active!==false),active:+(t.active!==false),skip:+(t.skip!==false)};
    for(const [field,val] of Object.entries(opts))form.set(field,val);
 }
 for(const [field,val] of Object.entries({cue:k,step:s.id,actor:a,revision:t.revision}))form.set(field,val);
 return form;
}
function row(e){
 const r=e.closest('article')?.dataset;
 return r?.key?[r.key,+r.i,r.actor]:[key,i,actor];
}
function discard(){return !changed||confirm('¿Descartar los cambios sin guardar?')}
app.oninput=e=>{
 if(!e.target.matches('#gs-form textarea'))return;
 const v=data.tours[key].steps[i].voices[actor];changed=true;
 $('#gs-warning').textContent=v.src&&v.recorded!==e.target.value?'La narración debe revisarse. Al publicar se usará texto hasta actualizar la voz.':'';
};
app.onchange=e=>{
 const x=e.target,n=x.name;
 if(x.hasAttribute('data-upload')){
   const [k,j,a]=row(x);if(!x.files[0])return;
   if(x.files[0].size>data.limit)return message('El archivo supera el máximo del servidor.');
   const form=fields(k,j,a);form.set('audio',x.files[0]);return request('upload',form);
 }
 if(tab==='lab'){if(n==='width')resize();return}
 if(x.closest('.gs-filter')){if(!discard())return;filter[n]=x.value;const found=all().find(matches);if(found){key=found.k;i=found.j;actor=found.a}}
 else if(['key','index'].includes(n)){if(!discard()){x.value=n==='key'?key:i;return}if(n==='key'){key=x.value;i=0}else i=+x.value}
 else {changed=true;return}
 changed=false;render();
};
app.onclick=async e=>{
 const a=e.target.closest('[data-do]')?.dataset.do;if(!a)return;
 message('');const [k,j,who]=row(e.target),s=data?.tours[k]?.steps[j];
 if(a==='list')return request(a);
 if(['copy','filename'].includes(a)){
    const str=a==='filename'?name(s.id,who):$('#gs-form textarea')?.value||s.voices[who].text;
    try{await navigator.clipboard.writeText(str);message('Copiado.')}catch{prompt('Copia el contenido',str)}return;
 }
 if(['save','publish','remove'].includes(a)){
   if(a==='remove'&&!confirm('¿Quitar esta voz del borrador? La edición publicada se conserva hasta que publiques.'))return;
   if(a==='publish'&&!confirm('¿Publicar el tutorial completo para ambas voces?'))return;
   return request(a,fields(k,j,who));
 }
 if(['full','step'].includes(a)){
   const f=$('.gs-phone iframe'),aId=app.querySelector('[name=actor]').value,t=data.tours[key];
   const steps=(a==='full'?t.steps.filter(x=>x.active!==false):[t.steps[+app.querySelector('[name=index]').value]]).map(s=>({...s,text:s.voices[aId].text,src:status(s.voices[aId])==='Listo'?s.voices[aId].src:null}));
   document.querySelectorAll('audio').forEach(el=>el.pause());
   if(!f.contentWindow.GuideLab)return message('El laboratorio está cargando.');
   f.parentNode.scrollIntoView({block:'center',behavior:'instant'});
   f.contentWindow.GuideLab.play({lab:true,manual:true,actor:aId,cast:data.cast[aId],t:{name:t.name,steps},silent:!app.querySelector('[name=voice]').checked});return;
 }
 if(['csv','txt'].includes(a)){
   const rows=all().filter(matches).map(({a,s,t,v})=>[a,t.name,s.id,name(s.id,a),status(v),v.text]);
   const content=a==='txt'?rows.map(r=>r.join('\n')).join('\n\n'):[['Guía','Tutorial','Paso','MP3','Estado','Texto'],...rows].map(r=>r.map(v=>'"'+String(v).replace(/^[=+@-]/,"'"+'$&').replaceAll('"','""')+'"').join(',')).join('\r\n');
   const link=document.createElement('a');link.download='guiones.'+a;link.href=URL.createObjectURL(new Blob(['\ufeff'+content],{type:'text/plain;charset=utf-8'}));link.click();setTimeout(()=>URL.revokeObjectURL(link.href),5000);return;
 }
 if(!discard())return;changed=false;
 if(a.startsWith('backup-')){
    if(!confirm('¿Sustituir el borrador por la edición anterior a esta publicación?'))return;
    const log=data.log.find(l=>l.id==a.slice(7));key=log.cue;i=0;
    const f=fields(key,0,actor);f.set('backup',log.id);tab='editor';return request('restore',f);
 }
 if(a.startsWith('actor-'))actor=a.slice(6);
 else if(a.startsWith('key-')){key=a.slice(4);i=0}
 else if(a==='edit'){key=k;i=j;actor=who;tab='editor'}
 else tab=a;
 render();
};
document.addEventListener('play',e=>document.querySelectorAll('audio').forEach(el=>{if(el!==e.target)el.pause()}),true);
window.addEventListener('resize',()=>{if(tab==='lab'&&$('.gs-phone iframe'))resize()});
request('list');
})();
