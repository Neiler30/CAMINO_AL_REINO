(()=>{
'use strict';
const host=document.querySelector('#ns-content'),status=document.querySelector('#ns-status'),nav=document.querySelector('#ns-nav');
const el=(tag,text='',cls='')=>{const x=document.createElement(tag);x.textContent=text;x.className=cls;return x;};
const wrap=(cls,...kids)=>{const x=el('div','',cls);x.append(...kids.filter(Boolean));return x;};
const card=(...kids)=>wrap('ns-card',...kids),row=(...kids)=>wrap('ns-row',...kids),grid=(...kids)=>wrap('ns-grid',...kids);
const note=t=>el('small',t),head=t=>el('h3',t),warning=t=>el('div',t,'warn');
const image=(path,size=60)=>{const x=el('img');x.loading='lazy';x.alt='';x.src='../'+path;x.width=x.height=size;return x;};
const api=d=>Stories.api(d,'../php/api/admin_stories.php');
let noticeDelay;
function message(t){status.textContent=t;clearTimeout(noticeDelay);if(t)noticeDelay=setTimeout(()=>status.textContent='',4800)}
function btn(text,fn){
 const b=el('button',text);b.type='button';b.onclick=async()=>{
  if(b.disabled)return;b.disabled=true;message('');
  try{await fn();}catch(e){message(e.message);}finally{b.disabled=false;}
 };return b;
}
function field(o,k,name,options=null,fn=null){
 const input=el(options?'select':typeof o[k]==='boolean'||typeof o[k]==='number'?'input':'textarea');
 const check=typeof o[k]==='boolean',num=typeof o[k]==='number';
 const label=el('label',name,check?'check':'');
 if(options)for(const [value,label] of Object.entries(options))input.add(new Option(label,value));
 else if(check)input.type='checkbox';
 else if(num)input.type='number';
 else if(!['text','description','yes','no','options'].includes(k)){input.style.minHeight='41px';input.rows=1;}
 if(check)input.checked=o[k];else input.value=o[k]??'';
 input.oninput=()=>{o[k]=check?input.checked:num?Number(input.value):input.value;fn?.(o[k]);};
 label.append(input);return label;
}
const states={draft:'Borrador',production:'En producción',review:'Pendiente de revisión',ready:'Listo para publicar',published:'Publicado',disabled:'Desactivado'};
const types={identity:'Identidad misteriosa',personal:'Historia personal',knowledge:'Conocimiento bíblico',reflection:'Reflexión bíblica',decision:'Decisión narrativa',conversation:'Conversación',challenge:'Desafío narrativo'};
const kinds={saludo:'Saludo',relato:'Relato',pregunta:'Pregunta',ensenanza:'Enseñanza',despedida:'Despedida'};

let data,items,levels;
const book=l=>data.books[Math.floor((l-1)/30)],pending=s=>s.files.some(f=>!f.exists);
function view(fn){
 stopSamples();Stories.stop();message('');host.replaceChildren();
 for(const b of nav.children)b.classList.toggle('chosen',b.view===fn);
 return fn();
}
async function load(){
 data=await api({action:'overview'});items=Object.fromEntries(Object.entries(data.cfg.items).map(([k,v])=>[k,v.name]));
 view(home);
}
function home(){
 const stories=data.stories,ss=stories.map(x=>x.script);
 const count=(n,t)=>{const x=el('b',t);x.prepend(el('strong',n));return x;};
 host.append(wrap('ns-counts',count(ss.length,'Guiones'),count(ss.filter(s=>s.state==='published').length,'Publicados'),count(ss.filter(s=>s.state==='draft').length,'Borradores'),count(stories.filter(pending).length,'Sin voz completa'),count(stories.filter(x=>x.missing).length,'Falta arte')));
 const dist=el('details');dist.append(el('summary','Distribución del catálogo'));
 for(const [label,get] of [['Libro',s=>book(s.level)],['Personaje',s=>data.actors[s.actor]],['Tipo',s=>types[s.type]],['Premio',s=>items[s.reward]||({none:'Enseñanza',wisdom:'Sabiduría'})[s.reward]]]){
  const counts={};for(const s of ss)counts[get(s)]=(counts[get(s)]||0)+1;
  dist.append(head(label),row(...Object.entries(counts).map(([k,n])=>el('b',k+' · '+n,'tag'))));
 }
 host.append(dist,btn('＋ Crear encuentro',()=>editor()));
 for(const r of stories){
  const s=r.script;
  host.append(card(row(r.actor&&image(r.actor.portrait),wrap('',note(book(s.level)+' · '+s.level+' · '+states[s.state]),head(s.internal),note(types[s.type]+' · '+r.files.filter(f=>f.exists).length+'/'+r.files.length+' voces')),btn('Voces',()=>{view(()=>voices(s.internal));nav.lastChild.classList.add('chosen')}),btn('Editar',()=>editor(r)),btn('Ensayar',()=>rehearse(s))),r.warning&&warning(r.warning)));
 }
}
function editor(r){
 view(()=>{});
 const s=structuredClone(r?.script||{id:'',title:'',internal:'',refs:'',actor:Object.keys(data.actors)[0],state:'draft',type:'conversation',trigger:'passed',level:1,side:'auto',motion:'idle',scene:'terrace',reward:'none',amount:0,steps:['saludo','relato','ensenanza','despedida'].map(kind=>({kind,text:''}))});
 const loc={book:Math.floor((s.level-1)/30),local:(s.level-1)%30+1};
 const global=head('Nivel global '+s.level);
 function locate(){s.level=loc.book*30+loc.local;global.textContent='Nivel global '+s.level;}
 const id=field(s,'id','Identificador estable');id.lastChild.disabled=!!r;
 const amount=field(s,'amount','Sabiduría',{5:5,10:10,15:15});amount.hidden=s.reward!=='wisdom';
 const reward=field(s,'reward','Premio',{none:'Solo enseñanza',wisdom:'Sabiduría',...items},k=>{amount.hidden=k!=='wisdom';s.amount=k==='wisdom'?10:k==='none'?0:1;amount.lastChild.value=s.amount;});
 const list=wrap(''),local=field(loc,'local','Nivel del libro',Object.fromEntries(Array.from({length:30},(_,i)=>[i+1,i+1])),locate);
 host.append(card(head('Ficha del encuentro'),grid(id,field(s,'internal','Título interno'),field(s,'title','Título público'),field(s,'actor','Personaje',data.actors),field(loc,'book','Libro',data.books,locate),local,global,field(s,'trigger','Aparición',{passed:'Al superar',reached:'Al llegar'}),field(s,'type','Tipo',types),field(s,'side','Posición',{auto:'Lado libre',left:'Izquierda',right:'Derecha'}),field(s,'motion','Animación',{idle:'Idle oficial',still:'En reposo'}),field(s,'scene','Escenario',data.scenes),field(s,'refs','Referencias bíblicas'),reward,amount)),head('Secuencia narrativa'),note('Narra en tercera persona. En un misterio reserva el nombre para la reacción. Cada pregunta admite de 2 a 6 opciones.'),list);
 function draw(){
  list.replaceChildren();
  s.steps.forEach((line,i)=>{
   const move=n=>{if(i+n<0||i+n>=s.steps.length)return;s.steps.splice(i,1);s.steps.splice(i+n,0,line);draw();};
   const type=field(line,'kind','Paso '+(i+1),kinds,k=>{if(k==='pregunta')Object.assign(line,{options:['',''],correct:0,yes:'',no:''});draw();});
   const c=card(row(type,btn('↑',()=>move(-1)),btn('↓',()=>move(1)),btn('Quitar',()=>{s.steps.splice(i,1);draw();})),field(line,'text','Narración del guía'));
   if(line.kind==='pregunta'){
    const opts={options:line.options.join('\n')};
    const answer={correct:line.correct+1};
    c.append(field(opts,'options','Una opción por línea',null,v=>line.options=v.split('\n').map(x=>x.trim())),field(answer,'correct','Opción correcta · desde 1',null,v=>line.correct=v-1),grid(field(line,'yes','Al acertar'),field(line,'no','Al fallar')));
   }
   const audio=el('details');audio.append(el('summary','Archivos de voz opcionales'),note('Vacío usa el nombre automático. El prefijo comun_ comparte el archivo dentro de la misma voz.'));
   line.voices??={};
   for(const g of data.narrators){
    const slots=line.voices[g.id]??={};
    audio.append(head(g.name),grid(field(slots,'audio','Narración .mp3'),...(line.kind==='pregunta'?[field(slots,'yesAudio','Acierto .mp3'),field(slots,'noAudio','Corrección .mp3')]:[])));
   }
   if(r){
     const studio=el('details'),slot=wrap('ns-clip-slot');
     studio.append(el('summary','Escuchar y cargar voces de este paso'),slot);
     const saved=r.script.steps[i];
     studio.ontoggle=()=>{
       if(!studio.open){stopSamples();slot.replaceChildren();return}
       if(!saved||['kind','text','yes','no','voices'].some(k=>JSON.stringify(saved[k]??{})!==JSON.stringify(line[k]??{})&&!(k==='voices'&&!saved[k]&&Object.values(line[k]).every(v=>!Object.keys(v).length)))){
          slot.textContent='Guarda el guion antes de producir el audio del paso modificado.';return;
       }
       const codes=r.files.filter(f=>f.step===i).map(f=>f.code);
       voices(r.script.internal,slot,codes).catch(e=>slot.textContent=e.message);
     };
     c.append(studio);
   }
   c.append(audio);
   list.append(c);
  });
 }
 draw();
 host.append(card(row(btn('＋ Paso',()=>{s.steps.push({kind:'relato',text:''});draw();}),field(s,'state','Estado',states)),
 row(btn('Ensayar',()=>rehearse(s)),btn('Guardar encuentro',async()=>{
  if(s.state==='published'&&!await confirmEdit('¿Publicar esta versión en el Camino?'))return;
  await api({action:'save',script:s,version:r?.version||0});await load();message('Guion guardado.');
 }),btn('Cancelar',()=>view(home)))));
 nav.scrollIntoView();
}
function place(art,model,level){
 const w=art.clientWidth,h=art.clientHeight;
 model.resize(w);
 const {x,y}=model.point(level),top=y-h/2,scale=model.height/model.landscape.height;
 art.querySelector('span').style.left=x+'%';
 for(const strip of model.landscape.strips){
  const offset=strip.top*scale-top;
  if(offset>h||offset+strip.height*scale<0)continue;
  const tile=image(strip.src);
  Object.assign(tile.style,{position:'absolute',width:'100%',top:Math.floor(offset)+'px',left:0,height:Math.ceil(strip.height*scale+1)+'px'});
  art.prepend(tile);
 }
 const svg=document.createElementNS('http://www.w3.org/2000/svg','svg'),path=document.createElementNS(svg.namespaceURI,'path');
 svg.setAttribute('viewBox','0 '+top+' '+w+' '+h);svg.style.position='absolute';svg.style.inset='0';
 path.setAttribute('d',model.route());path.setAttribute('stroke','#ffd27d');path.setAttribute('stroke-width',29);path.setAttribute('fill','none');svg.append(path);
 art.querySelector('span').before(svg);
 SagaView.addLandmark(art.querySelector('span'),level,'../');
}
function confirmEdit(text){
 return new Promise(resolve=>{
  const dlg=el('dialog','','st-window');
  const yes=btn('Confirmar',()=>dlg.close('yes')),no=btn('Cancelar',()=>dlg.close());
  yes.className='st-btn gold';no.className='st-link';
  dlg.append(wrap('st-body',head(text),yes,no));document.body.append(dlg);
  dlg.onclose=()=>{dlg.remove();resolve(dlg.returnValue==='yes');};dlg.showModal();
 });
}
async function rehearse(s){
 const r=await api({action:'preview',script:s});
 const dlg=el('dialog','','st-window'),body=wrap('st-body'),art=wrap('st-rehearse',el('span',s.level));
 dlg.style.width='min(95vw,500px)';
 const actor={...r.actor,poster:'../'+r.actor.poster,atlas:'../'+r.actor.atlas},item={actor,side:s.side,level:s.level};
 const pick=wrap('ec-narrators');
 let guide=r.narrators[0];
 for(const g of r.narrators){
  const b=btn(g.name,()=>{guide=g;for(const x of pick.children)x.setAttribute('aria-pressed',String(x===b));});
  b.setAttribute('aria-pressed',String(g===guide));b.prepend(image(g.portrait,36));pick.append(b);
 }
 const play=width=>{
  dlg.close();Stories.scene(item,data.cfg,null,{script:s,files:r.files,width,guide,landscape:r.landscape});
 };
 const model=SagaModel.create(r.catalog,{currentLevel:s.level});
 const guest=Stories.marker(item,model.point(s.level).x,()=>play(390));art.append(guest);
 const sizes=row(...[[320,'320 px'],[390,'390 px'],[474,'Escritorio']].map(([n,t])=>btn(t,()=>play(n))));
 for(const b of sizes.children)b.className='st-btn';
 body.append(head('Ensayo · '+book(s.level)),art,pick,note('Elige el narrador y abre una vista sin guardar progreso.'),sizes,btn('Cerrar',()=>dlg.close()));
 body.lastChild.className='st-link';
 dlg.append(body);document.body.append(dlg);dlg.showModal();place(art,model,s.level);
 dlg.onclose=()=>{dlg.remove();if(!document.querySelector('.st-scene[open]'))Stories.stop();};Stories.animate(guest.firstChild,actor);
}
async function distribution(){
 host.append(head('Mapa de producción'),note('Verde · 10 preguntas disponibles. Gris · incompleto. Azul · publicado. Oro · pendiente.'));
 levels=(await api({action:'levels'})).levels;
 if(!nav.querySelector('.chosen')?.textContent.includes('Distribución'))return;
 let prev=0;
 data.books.forEach((name,b)=>{
  const cells=wrap('ns-levels'),list=card(head((b+1)+' · '+name),cells);
  for(let i=1;i<=30;i++){
   const l=b*30+i,rows=data.stories.filter(r=>r.script.level===l),live=levels[l]?.[0]===10;
   const cell=el('span',l,rows.some(r=>r.script.state==='published')?'here':rows.length?'pending':live?'live':'');
   cell.title=(levels[l]?.[1]||name)+' · '+(levels[l]?.[0]||0)+'/10';cells.append(cell);
   for(const r of rows){
    const gap=l-prev,t=prev?' · '+gap+' niveles desde el anterior':'';
    list.append(row(btn(l+' · '+r.script.internal,()=>editor(r)),note(states[r.script.state]+t),prev&&gap<data.cfg.gap&&warning('Demasiado cerca'),!live&&warning('Contenido pendiente')));
    prev=l;
   }
  }
  host.append(list);
 });
}
function economy(){
 const c=structuredClone(data.cfg);
 host.append(card(head('Disponibilidad y equilibrio'),grid(...Object.entries({encounters:'Encuentros',stories:'Diario y recuerdos',aids:'Ayudas en campaña',protectSpecial:'El escudo protege en desafíos'}).map(([k,v])=>field(c,k,v))),grid(field(c,'gap','Separación mínima'),field(c,'perLevel','Máximo por nivel'),field(c,'perQuestion','Máximo por pregunta')),head('Guías de una sola vez'),grid(field(c.guides,'meeting','Primer encuentro'),field(c.guides,'found','Primera ayuda'),field(c.guides,'bag','Antes de la pregunta')),note('Exclusivo de Aventura. Desactivar el uso conserva el saldo. Para retirar una fuente, cambia antes los guiones publicados. Los ya iniciados conservan sus premios.')));
 for(const [k,v] of Object.entries(c.items)){
  const icon=image(v.icon),stats=data.stats[k],source={active:v.sources?.length!==0};
  const special=field(v,'special','En desafío');special.lastChild.disabled=['half','hint'].includes(k);
  host.append(card(row(icon,wrap('',head(v.name),note(stats.gained+' obtenidas · '+stats.spent+' usadas · '+stats.stock+' en circulación'))),
   grid(field(v,'name','Nombre'),field(v,'icon','Icono del kit',Object.fromEntries(Object.keys(items).map(a=>['imgs/mobile/stories/'+a+'-v1.webp',items[a]])),p=>icon.src='../'+p)),
   field(v,'description','Descripción'),grid(field(v,'enabled','Activada'),field(v,'normal','Pregunta normal'),special,field(source,'active','Fuente · Encuentros',null,on=>v.sources=on?['encounter']:[]))));
 }
 host.append(btn('Guardar configuración',async()=>{await api({action:'config',cfg:c});await load();view(economy);message('Configuración aplicada.');}));
}
function inventory(){
 const query={uid:0},results=wrap('');
 async function inspect(d){
  const r=await api(d),uid=d.uid;
  const input={item:'half',delta:1,reason:'',op:crypto.randomUUID()};
  results.replaceChildren(card(head(r.name+' · Cuenta '+uid),grid(...Object.keys(items).map(k=>el('b',items[k]+' × '+r.bag[k],'tag'))),head('Ajuste con auditoría'),grid(field(input,'item','Ayuda',items),field(input,'delta','Cantidad con signo'),field(input,'reason','Motivo obligatorio')),btn('Registrar ajuste',async()=>{
   if(!await confirmEdit('¿Ajustar '+input.delta+' de '+items[input.item]+' para '+r.name+'?'))return;
   await inspect({action:'adjust',uid,...input});message('Ajuste registrado.');
  }),...r.log.map(l=>note(l.created_at+' · '+items[l.item]+' '+l.delta+' · '+(l.actor?'Admin '+l.actor+' · '+l.reason:l.source)))));
 }
 host.append(card(head('Consultar inventario'),field(query,'uid','ID interno del jugador'),btn('Consultar',()=>inspect({action:'inventory',...query}))),results);
}
let samplePlayer;
function stopSamples(){if(samplePlayer){samplePlayer.pause();samplePlayer=null;}}
async function copyScript(text){
 if(!text.trim())return message('No hay texto en esta selección.');
 try{await navigator.clipboard.writeText(text);message('Texto copiado.');}
 catch{
  const area=el('textarea');area.value=text;area.readOnly=true;host.prepend(area);area.focus();area.select();message('Copia el texto seleccionado con el teclado.');
 }
}
let recordings;
async function voiceRequest(op='list',f=null,file=null){
 const body=new FormData();body.set('op',op);body.set('csrf',document.querySelector('meta[name=story-token]').content);
 if(f){
   const entry=recordings.clips[f.code];body.set('code',f.code);body.set('revision',entry.revision);body.set('textHash',entry.textHash);
   if(file){if(file.size>recordings.limit)throw Error('Este archivo supera el máximo de subida.');body.set('audio',file)}
 }
 const res=await fetch('story-voice-api.php',{method:'POST',body});
 let json;
 try{json=await res.json()}catch{throw Error('Carga interrumpida. Comprueba el tamaño del MP3 y la conexión.')}
 if(!res.ok)throw Error(json.error);
 recordings=json;
}
function audioCard(f,entry,filename){
 const player=el('audio');player.controls=true;player.preload='none';player.src='../'+entry.src;
 player.onplay=()=>{stopSamples();samplePlayer=player};
 const download=el('a','Descargar MP3');download.href=player.src;download.download=filename;
 return wrap('ns-audio',player,row(note(entry.seconds+' s · '+Math.ceil(entry.size/1024)+' KB · '+entry.updated),download));
}
async function voices(story='all',container=host,codes=null){
 const initial=container.appendChild(note('Leyendo grabaciones…'));
 try{await voiceRequest()}catch(e){initial.textContent=e.message;return}
 if(!initial.isConnected)return;initial.remove();
 const unique=new Map();
 for(const s of data.stories)for(const f of s.files){
   const old=unique.get(f.code);
   if(old){old.titles.add(s.script.internal);if(old.text!==f.text)old.conflict=true}
   else unique.set(f.code,{...f,titles:new Set([s.script.internal])});
 }
 const pendingPilgrim=location.hash==='#voces-peregrino'&&story==='all';
 const all=[...unique.values()].filter(f=>!codes||codes.includes(f.code)),filter={guide:pendingPilgrim?'peregrino':'all',state:pendingPilgrim?'missing':'all',story};
 const tally=head(''),meter=el('progress'),list=wrap('ns-recordings');
 const meta=f=>recordings.clips[f.code];
 const ready=f=>!!meta(f)?.current?.src&&!meta(f).changed;
 const select=()=>all.filter(f=>(filter.guide==='all'||f.guide===filter.guide)&&(filter.state==='all'||(filter.state==='missing'?!ready(f):filter.state==='draft'?meta(f)?.draft:ready(f)))&&(filter.story==='all'||f.titles.has(filter.story)));
 const choices=Object.fromEntries([...new Set(all.flatMap(f=>[...f.titles]))].map(t=>[t,t]));
 function draw(){
  stopSamples();list.replaceChildren();
  const rows=select(),made=all.filter(ready).length;
  tally.textContent=made+' de '+all.length+' voces publicadas · '+(all.length-made)+' pendientes · '+all.filter(f=>meta(f)?.draft).length+' borradores';
  meter.max=all.length||1;meter.value=made;
  list.append(head(rows.length+' fragmentos en la selección'));
  for(const f of rows){
   const m=meta(f);if(!m)continue;
   const file=f.source.split('/').pop(),hint=note(''),guide=data.narrators.find(g=>g.id===f.guide);
   const type=({yesAudio:'Acierto',noAudio:'Corrección',gift:'Premio',audio:'Diálogo'})[f.slot];
   const c=card(row(image(guide.portrait,45),wrap('',head(guide.name+' · '+type+(f.step>=0?' '+(f.step+1):'')),note([...f.titles].join(' · '))),el('b',ready(f)?'Publicada':'Pendiente',ready(f)?'ok':'warn')),el('p',f.text),el('strong',file),note(f.source),row(btn('Copiar texto',()=>copyScript(f.text)),btn('Copiar nombre',()=>copyScript(file)),btn('Copiar ruta',()=>copyScript(m.current.src||f.source))));
   list.append(c);c.dataset.clip=f.code;
   if(f.conflict){c.append(warning('Este archivo tiene textos distintos. Asigna nombres diferentes en el guion.'));continue}
   if(m.changed)c.append(warning('El texto cambió. Graba la nueva versión.'));
   if(m.current.src)c.append(audioCard(f,m.current,file));
   const shared=f.titles.size>1?' Se aplicará a '+f.titles.size+' encuentros.':'';
   async function act(op,file){
     stopSamples();c.inert=true;hint.textContent=op==='upload'?'Validando y guardando…':'Aplicando cambio…';
     try{
       const y=c.getBoundingClientRect().top;
       await voiceRequest(op,f,file);
       if(!c.isConnected)return;
       draw();
       const updated=list.querySelector('[data-clip="'+f.code+'"]');
       if(updated)window.scrollBy(0,updated.getBoundingClientRect().top-y);
       const msg=({upload:'Borrador guardado. Escúchalo antes de publicar.',publish:'Voz publicada.',remove:'Voz retirada. Se conserva el texto.',discard:'Borrador descartado.',restore:'Versión anterior recuperada como borrador.'})[op];
       message(msg);if(updated)updated.append(note(msg));
       data=await api({action:'overview'});
     }catch(e){hint.textContent=e.message;message(e.message)}finally{c.inert=false}
   }
   const input=el('input');input.type='file';input.hidden=true;input.accept='.mp3,audio/mpeg';
   input.onchange=()=>{const audio=input.files[0];input.value='';if(audio)act('upload',audio)};
   const actions=row(btn(m.current.src||m.draft?'Reemplazar MP3':'Cargar MP3',()=>input.click()),input);
   if(m.current.src)actions.append(btn('Retirar voz',()=>confirm('¿Retirar la voz publicada y descartar el borrador? Se mostrará el texto.'+shared)&&act('remove')));
   if(m.restore)actions.append(btn('Recuperar anterior',()=>confirm('¿Recuperar la edición anterior en el borrador?')&&act('restore')));
   c.append(actions,hint);
   if(m.draft){
     const b=wrap('ns-draft',head('Borrador · '+guide.name),m.draft.src?audioCard(f,m.draft,file):note('Solo texto'));
     if(m.draft.changed)b.append(warning('Guion modificado. Reemplaza esta voz antes de publicar.'));
     else b.append(btn('Publicar',()=>confirm('¿Publicar este fragmento?'+shared)&&act('publish')));
     b.append(btn('Descartar',()=>confirm('¿Descartar el borrador?')&&act('discard')));c.append(b);
   }
  }
 }
 const help=el('a','Voces de los tutoriales de encuentro ›');help.href='guides#stories_meeting';
 if(codes){container.append(list);draw();return}
 function exportRows(format){
   const records=select().map(f=>[f.guide,[...f.titles].join(' · '),f.source,ready(f)?'Publicada':'Pendiente',f.text]);
   const csv=v=>'"'+v.replace(/^[=+@-]/,c=>"'"+c).replaceAll('"','""')+'"';
   const text=format==='csv'?[['Voz','Encuentro','Archivo','Estado','Guion'],...records].map(r=>r.map(csv).join(',')).join('\r\n'):records.map(r=>r.join('\n')).join('\n\n');
   const link=el('a');link.href=URL.createObjectURL(new Blob(['\ufeff'+text],{type:'text/plain;charset=utf-8'}));link.download='encuentros.'+format;link.click();setTimeout(()=>URL.revokeObjectURL(link.href),5000);
 }
 host.append(card(head('Producción de voces'),tally,meter,note('Sube cada MP3 con el nombre que te entregue ElevenLabs. Máximo '+(recordings.limit/1000000).toFixed(2)+' MB. Las despedidas y premios compartidos aparecen una vez por voz. El juego usará el nuevo audio al publicarlo.'),help,
  grid(field(filter,'guide','Narrador',{all:'Ambos',peregrino:'Peregrino',peregrina:'Peregrina'},draw),field(filter,'state','Estado',{all:'Todos',missing:'Faltantes',draft:'Con borrador',ready:'Publicados'},draw),field(filter,'story','Encuentro',{all:'Todos',...choices},draw)),
  row(btn('TXT',()=>exportRows('txt')),btn('CSV',()=>exportRows('csv')),btn('Copiar todos los textos',()=>copyScript([...new Set(select().map(f=>f.text))].join('\n\n'))),btn('Copiar guion con rutas',()=>copyScript(select().map(f=>f.source+'\n'+f.text).join('\n\n'))),btn('Actualizar',async()=>{await load();view(voices);}))),list);
 draw();
}
for(const [t,v] of [['Encuentros',home],['Distribución',distribution],['Ayudas y reglas',economy],['Inventario',inventory],['Voces',voices]]){
 const b=btn(t,()=>view(v));b.view=v;nav.append(b);
}
load().then(()=>{if(['#voces','#voces-peregrino'].includes(location.hash))view(voices);}).catch(e=>{message(e.message);host.append(btn('Reintentar',load));});
})();
