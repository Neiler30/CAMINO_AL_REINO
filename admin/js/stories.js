(()=>{
'use strict';
const host=document.querySelector('#ns-content'),status=document.querySelector('#ns-status'),nav=document.querySelector('#ns-nav');
const el=(tag,text='',cls='')=>{const x=document.createElement(tag);x.textContent=text;x.className=cls;return x;};
const wrap=(cls,...kids)=>{const x=el('div','',cls);x.append(...kids.filter(Boolean));return x;};
const card=(...kids)=>wrap('ns-card',...kids),row=(...kids)=>wrap('ns-row',...kids),grid=(...kids)=>wrap('ns-grid',...kids);
const note=t=>el('small',t),head=t=>el('h3',t),warning=t=>el('div',t,'warn');
const image=(path,size=60)=>{const x=el('img');x.loading='lazy';x.alt='';x.src='../'+path;x.width=x.height=size;return x;};
const api=d=>Stories.api(d,'../php/api/admin_stories.php');
function message(t){status.textContent=t;}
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
  host.append(card(row(r.actor&&image(r.actor.portrait),wrap('',note(book(s.level)+' · '+s.level+' · '+states[s.state]),head(s.internal),note(types[s.type]+' · '+r.files.filter(f=>f.exists).length+'/'+r.files.length+' voces')),btn('Editar',()=>editor(r)),btn('Ensayar',()=>rehearse(s))),r.warning&&warning(r.warning)));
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
function voices(){
 const unique=new Map();
 const add=(f,title)=>{
  const old=unique.get(f.path);
  if(old){old.titles.add(title);if(old.text!==f.text)old.conflict=true;return;}
  unique.set(f.path,{...f,titles:new Set([title])});
 };
 for(const s of data.stories)for(const f of s.files)add(f,s.script.internal);
 for(const f of data.voices)add(f,'Tutoriales');
 const pendingPilgrim=location.hash==='#voces-peregrino';
 const all=[...unique.values()],filter={guide:pendingPilgrim?'peregrino':'all',state:pendingPilgrim?'missing':'all',story:'all'};
 const tally=head(''),meter=el('progress'),list=wrap('ns-recordings');
 const select=()=>all.filter(f=>(filter.guide==='all'||f.guide===filter.guide)&&(filter.state==='all'||(filter.state==='missing'?!f.exists:f.exists))&&(filter.story==='all'||f.titles.has(filter.story)));
 const choices=Object.fromEntries([...new Set(all.flatMap(f=>[...f.titles]))].map(t=>[t,t]));
 function draw(){
  stopSamples();list.replaceChildren();
  const rows=select(),made=all.filter(f=>f.exists).length;
  tally.textContent=made+' de '+all.length+' grabaciones · '+(all.length-made)+' pendientes';
  meter.max=all.length||1;meter.value=made;
  list.append(head(rows.length+' fragmentos en la selección'));
  for(const f of rows){
   const state=el('b',f.exists?'Disponible':'Por grabar',f.exists?'ok':'warn');
   const file=f.path.split('/').pop(),duration=note('Duración pendiente');
   const c=card(row(image(data.narrators.find(g=>g.id===f.guide).portrait,44),wrap('',head(f.guide==='peregrina'?'Peregrina':'Peregrino'),note([...f.titles].join(' · '))),state),el('p',f.text),el('strong',file),note(f.path),row(btn('Copiar texto',()=>copyScript(f.text)),btn('Copiar ruta',()=>copyScript(f.path)),duration));
   if(f.conflict)c.append(warning('Dos textos distintos usan este archivo. Revisa el nombre antes de grabar.'));
   if(f.exists){
    const a=el('audio');a.controls=true;a.preload='metadata';a.src='../'+f.path;
    a.onloadedmetadata=()=>duration.textContent=Number.isFinite(a.duration)?a.duration.toFixed(1)+' s':'Duración desconocida';
    a.onerror=()=>{state.textContent='Archivo ilegible';state.className='warn';};
    a.onplay=()=>{if(samplePlayer!==a)stopSamples();samplePlayer=a;};
    c.append(a);
   }
   list.append(c);
  }
 }
 host.append(card(head('Producción de voces'),tally,meter,note('Elige la voz oficial en ElevenLabs. Graba cada fragmento en su propio archivo. Las despedidas y los premios compartidos aparecen una sola vez por voz.'),
  grid(field(filter,'guide','Narrador',{all:'Ambos',peregrino:'Peregrino',peregrina:'Peregrina'},draw),field(filter,'state','Estado',{all:'Todos',missing:'Faltantes',ready:'Disponibles'},draw),field(filter,'story','Encuentro',{all:'Todos',...choices},draw)),
  row(btn('Copiar todos los textos',()=>copyScript([...new Set(select().map(f=>f.text))].join('\n\n'))),btn('Copiar guion con rutas',()=>copyScript(select().map(f=>f.path+'\n'+f.text).join('\n\n'))),btn('Actualizar',async()=>{await load();view(voices);}))),list);
 draw();
}
for(const [t,v] of [['Encuentros',home],['Distribución',distribution],['Ayudas y reglas',economy],['Inventario',inventory],['Voces',voices]]){
 const b=btn(t,()=>view(v));b.view=v;nav.append(b);
}
load().then(()=>{if(['#voces','#voces-peregrino'].includes(location.hash))view(voices);}).catch(e=>{message(e.message);host.append(btn('Reintentar',load));});
})();
