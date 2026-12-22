/* Salón de Logros. All progression and reward decisions belong to the server. */
(()=>{'use strict';
const $=s=>document.querySelector(s),panel=$('#ach-panel'),status=$('#ach-status'),dialog=$('#ach-detail'),detail=$('#ach-detail-content');
const titleArt=JSON.parse($('#title-art')?.textContent||'{}');
const labels={common:'Común',uncommon:'Poco común',rare:'Raro',epic:'Épico',legendary:'Legendario',mythic:'Mítico',special:'Especial'},states={claimed:'Reclamado',unlocked:'Premio por reclamar',near:'¡Ya casi!',in_progress:'En progreso',blocked:'Sin iniciar',secret:'Logro secreto',unavailable:'Próximamente'},fmt=n=>Number(n||0).toLocaleString('es-CO');
function el(tag,cls,text){const e=document.createElement(tag);e.className=cls||'';if(text!==undefined)e.textContent=text;return e;}
function img(path,cls='',size=68){const i=new Image(size,size);i.src=path||'imgs/mobile/icons/ranking-v1.webp';i.alt='';i.className=cls;i.loading='lazy';i.decoding='async';return i;}
function button(text,fn,cls='action'){const b=el('button',cls,text);b.type='button';b.onclick=fn;return b;}
function reward(r){const ch=data?.characters.find(c=>c.id===r.value);const types={xp:'XP',points:'puntos',wisdom:'sabiduría',title:'Título',frame:'Marco',skin:'Variante',character:'Personaje',medallion:'Medallón',badge:'Insignia',trophy:'Trofeo',collectible:'Coleccionable'};return ['xp','points','wisdom'].includes(r.type)?`+${fmt(r.value)} ${types[r.type]}`:`${types[r.type]||'Distinción'}${r.type==='character'?': '+(ch?.name||r.value):r.type==='title'?': '+(titleArt[r.value]?.name||r.value):''}${r.pending||['frame','skin'].includes(r.type)||r.type==='character'&&!ch?' · pendiente de producción':''}`;}
async function api(body){const r=await fetch('php/api/achievements.php',{method:body?'POST':'GET',headers:body?{'Content-Type':'application/json','X-CSRF-Token':data.csrf}:{},body:body?JSON.stringify(body):undefined,cache:'no-store',signal:AbortSignal.timeout(20000)});const j=await r.json();if(!r.ok)throw new Error(j.error||'No pudimos completar la acción.');return j;}
const familyNames={levels:'Niveles superados',login_best:'Rachas de inicio de sesión',activity_total:'Jornadas acumuladas',activity_best:'Rachas de aventura',perfect_best:'Primeras finalizaciones perfectas',perfect_levels:'Niveles perfectos acumulados',improvements:'Superación de marcas',stars:'Estrellas acumuladas',points_earned:'Frutos del camino',wisdom_earned:'Sabiduría acumulada',unique_correct:'Conocimiento general',answer_best:'Rachas de respuestas',additional_characters:'Nuevos compañeros',character_collection_v2:'Colección V2',titles:'Títulos coleccionados',showcase:'Trofeos destacados',frames:'Marcos de perfil'};
const nav=$('#ach-nav'),base='imgs/mobile/achievements/';
const tabs={summary:['Resumen','overview'],achievements:['Logros','trophy'],album:['Colección','album'],rewards:['Premios','rewards'],showcase:['Vitrina','showcase']};
const types={trophy:'Trofeos',badge:'Insignias',title:'Títulos',skin:'Variantes',frame:'Marcos',collectible:'Otros tesoros'};
const seals={locked:'Por completar',bronze:'Bronce',silver:'Plata',gold:'Oro'};
const testaments={antiguo:'Antiguo Testamento',nuevo:'Nuevo Testamento',guia:'Guías'};
const rarities=Object.fromEntries(Object.entries(labels).slice(0,5));
const slug=k=>base+k+'-v1.webp',icon=(k,cls='')=>img(slug(k),cls);
const byId=id=>data.items.find(a=>a.id===Number(id));
const cast=id=>data.characters.find(c=>c.id===id);
const book=id=>data.books.find(b=>b.key===id);
const earned=a=>['unlocked','claimed'].includes(a.state);
const active=a=>earned(a)||a.active;
const claims=()=>data.items.filter(a=>a.claimable);
const historyItems=()=>data.items.filter(a=>a.state==='claimed').sort((a,b)=>b.claimed_at.localeCompare(a.claimed_at)||b.id-a.id);
const ready=c=>c.state==='claimable'||c.achievement_ready;
const direct=()=>data.characters.filter(c=>c.state==='claimable'&&!c.achievement_id);
const count=()=>claims().length+direct().length;
function updateBadges(){
 const info=window.RealmGrowth?.pending;
 const extra=info?.appearance?.total||0;
 const n=(info?.gifts??count())+extra;
 const looks=panel.querySelector('[data-new-looks]');
 if(looks){
  looks.hidden=!extra;
  looks.querySelector('p').textContent=extra===1?'Por tu progreso ya puedes recoger una pieza de apariencia.':'Por tu progreso ya puedes recoger '+extra+' piezas de apariencia. No necesitas repetir niveles.';
 }
 const button=nav.querySelector('[data-prizes]');
 if(button){
  button.querySelector('.bubble')?.remove();
  if(n)button.append(el('b','bubble',n));
 }
 const allClear=panel.querySelector('[data-all-clear]');
 if(allClear)allClear.hidden=Boolean(n||info?.pass.pending);
 const shortcut=panel.querySelector('[data-claim-shortcut]');
 if(shortcut){
  shortcut.hidden=!n;
  shortcut.querySelector('span').textContent=n===1?'1 premio por reclamar':'Reclamar premios · '+n;
 }
}
window.addEventListener('realm:pending',()=>{if(data)updateBadges()});
const norm=s=>String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
const date=s=>s?new Date(s.replace(' ','T')).toLocaleDateString('es-CO',{day:'numeric',month:'short',year:'numeric'}):'';
const ratio=(n,t)=>t?Math.max(0,Math.min(1,n/t)):0;
let data,busy=false,idleTicket=0,idleStage,toastTimer,filters={},pages={},draft,tab,section,back=[],focusTarget;
function wrap(cls,...nodes){const box=el('div',cls);box.append(...nodes.filter(Boolean));return box;}
function link(label,href,cls='action'){const a=el('a',cls,label);a.href=href;return a;}
function btn(label,fn,key,cls='action'){const b=button(label,fn,cls);if(key)b.prepend(icon(key));return b;}
function heading(title,n){return wrap('row heading',el('h2','',title),n!=null&&el('span','counter',n));}
function empty(title,message='',art='empty'){return wrap('empty',icon(art),el('strong','',title),message&&el('p','',message));}
function badge(r){
 const tier=data.characters.find(c=>c.rarity===r)?.tier;
 const b=el('span','tier',labels[r]||r);b.dataset.tier=r;
 if(tier){b.prepend(img(tier.icon));b.style.color=tier.ink;}
 return b;
}
function meter(n,t,label='Progreso'){
 const bar=el('span','meter'),fill=el('i'),pct=ratio(n,t)*100;
 bar.role='progressbar';bar.ariaLabel=label;bar.setAttribute('aria-valuenow',Math.round(pct));
 bar.setAttribute('aria-valuetext',fmt(Math.min(n,t))+' de '+fmt(t));fill.style.width=pct+'%';bar.append(fill);return bar;
}
function progress(p,label=''){
 if(!p?.target)return null;
 return wrap('progress',meter(p.current,p.target,label||p.unit||'Progreso'),el('b','',fmt(Math.min(p.current,p.target))+' / '+fmt(p.target)));
}
function note(s){return el('p','note',s);}
function message(s){
 clearTimeout(toastTimer);status.textContent='';$('.rv-message').textContent='';const area=dialog.open?$('.rv-message'):status;area.textContent=s;
 toastTimer=setTimeout(()=>area.textContent='',3700);
}

function readRoute(){
 const q=new URLSearchParams(location.search),hash=location.hash.slice(1);
 section=q.get('category')||'';
 tab=['experience','treasures','look','bag','forge','barter'].includes(hash)?hash:hash==='books'?'album':Object.hasOwn(tabs,hash)?hash:section||q.has('achievement')?'achievements':'summary';
 if(hash==='books')section='books';
 if(tab==='achievements'&&section==='characters'){tab='album';}
 if(tab==='achievements'&&section&&!data.categories.some(c=>c.id===section)&&section!=='all'&&section!=='character-goals')section='';
 if(tab==='album'&&!['characters','books','collections',...Object.keys(types)].includes(section))section='';
 filters={};pages={};
}
function go(target,area=''){
 if(dialog.open)dialog.close();
 history.replaceState({scroll:panel.scrollTop,filters,pages},'');
 history.pushState({},'',location.pathname+(area?'?category='+encodeURIComponent(area):'')+'#'+target);
 readRoute();render(0);panel.focus({preventScroll:true});
}
function render(y=panel.scrollTop){
 panel.dataset.guideTab=tab;
 panel.dataset.guideSection=section||'';
 nav.replaceChildren();panel.replaceChildren();panel.ariaBusy='false';
 for(const [id,[label,key]] of Object.entries(tabs)){
  const b=btn(label,()=>go(id),key,'tab');if(tab===id)b.setAttribute('aria-current','page');
  if(id==='rewards')b.dataset.prizes='';nav.append(b);
 }
 updateBadges();
 const body=wrap('chapter');panel.append(body);
 if(tab==='look')return location.replace('perfil#look');
 if(['treasures','bag','forge'].includes(tab)){panel.scrollTop=0;return Vault.mount(body,tab)}
 if(['summary','rewards','experience','barter'].includes(tab)){
  const links=wrap('gp-links');
  for(const [id,label,key] of [['experience','Pase del Reino','xp'],['treasures','Tesoros','sabiduria']]){
   const b=button(label,()=>go(id),id===tab?'chosen':'');b.prepend(img('imgs/'+key+'-ui.webp','',30));if(id==='experience')b.dataset.gpMark='pass';links.append(b);
  }
  body.append(links);window.RealmGrowth?.paintIndicators();
 }
 if(['experience','barter'].includes(tab)){panel.scrollTop=0;return window.RealmGrowth?.panel(body,tab,(name,kicker,path,qty,won)=>{
  const box=sheet(name,kicker,img(path),el('strong','',won?'¡Recibiste ×'+qty+'!':'Cantidad ×'+qty));
  if(won)detail.classList.add('won');
  return box;
 })}
 ({summary,achievements,album,rewards,showcase})[tab](body);
 body.append(wrap('footer',tab!=='showcase'&&link('Mi perfil','perfil','text'),button('Actualizar',()=>mutate(async()=>{},()=>message('Salón actualizado')),'text')));
 panel.scrollTop=y;
}
function openRoute(state){
 if(!data)return;
 if(dialog.open)dialog.close();readRoute();filters=state?.filters||{};pages=state?.pages||{};render(state?.scroll||0);
 const a=byId(new URLSearchParams(location.search).get('achievement'));if(a)goalDetail(a);
}
window.addEventListener('popstate',e=>openRoute(e.state));
function filtered(host,key,items,spec,match,draw,sort,limit=24){
 const f=filters[key]??={},form=wrap('filters'),result=wrap('results');
 const toggle=button('Filtros',()=>{form.classList.toggle('expanded');update(false);},'filter-toggle');
 if(spec.length>1)form.append(toggle);
 function update(reset=true){
  const chosen=Object.keys(f).filter(x=>x!=='q'&&f[x]).length;
  toggle.setAttribute('aria-expanded',form.classList.contains('expanded'));
  toggle.textContent=form.classList.contains('expanded')?'Ocultar':'Filtros'+(chosen?' · '+chosen:'');
  if(reset)pages[key]=limit;
  const rows=items.filter(x=>match(x,f));if(sort)rows.sort((a,b)=>sort(a,b,f));
  const more=pages[key]||limit;
  result.replaceChildren(wrap('row found',el('small','',rows.length+' de '+items.length),button('Limpiar filtros',()=>{
   for(const input of form.children)input.value='';filters[key]={};Object.keys(f).forEach(k=>delete f[k]);filters[key]=f;update();
  },'text')));
  if(!rows.length)result.append(empty('Sin coincidencias','Prueba con otros filtros.','telescope'));
  else draw(result,rows.slice(0,more));
  if(rows.length>more)result.append(button('Ver más · '+(rows.length-more),()=>{pages[key]=more+limit;update(false);},'action wide'));
 }
 for(const [id,label,options] of spec){
  const input=el(options?'select':'input');input.ariaLabel=label;
  if(options){input.append(new Option(label,''));for(const [v,n] of Object.entries(options))input.append(new Option(n,v));}
  else{input.placeholder=label;input.type='search';}
  input.value=f[id]||'';input.oninput=()=>{f[id]=input.value;update();};if(options)form.append(input);else form.prepend(input);
 }
 host.append(form,result);update(false);
}
function remaining(p){
 const left=Math.round(Math.max(0,p.target-p.current)*100)/100;
 if(!left)return 'Meta alcanzada';if(!p.unit)return 'Quedan '+fmt(left)+' de '+fmt(p.target);
 let u=p.unit||'';
 if(left===1)u=({niveles:'nivel',estrellas:'estrella',libros:'libro',días:'día',preguntas:'pregunta',puntos:'punto',respuestas:'respuesta',personajes:'personaje'})[u]||u;
 return (left===1?'Falta ':'Faltan ')+fmt(left)+' '+u;
}
function req(a){return (a.explanation?.requirement||a.description||'').replace(/\b1 niveles/g,'1 nivel').replace('1 nivel diferentes','1 nivel diferente');}
function state(a){return a.state==='unlocked'&&!a.claimable?'Completado':states[a.state];}
function art(a){
 const r=a.rewards.find(x=>x.type==='medallion'),b=r&&book(r.value);
 return b?medal(b):img(a.asset||slug('trophy'),'prize');
}
function prizeText(a){return a.rewards.map(reward).join(' · ');}
function goalCard(a,mode=''){
 const p=a.explanation?.progress||a.progress;
 const face=button('',()=>goalDetail(a),'goal-face');
 const lead=wrap('lead',art(a),badge(a.rarity));
 const row=wrap('row',el('small','state',state(a)),a.tracked&&icon('banner','flag'));
 const info=wrap('info',row,el('strong','',a.name),el('span','brief',mode==='past'?date(a.claimed_at):req(a).split('. ')[0]));
 if(p&&mode!=='past'&&p.target)info.append(progress(p));
 if(mode==='next')info.append(el('b','remain',remaining(p)));
 if(a.rewards.length)info.append(el('small','loot',prizeText(a)));
 face.append(lead,info,el('span','chev','›'));
 const tile=wrap('goal '+a.state,face);
 if(mode==='claim')tile.append(claimButton([a]));
 if(mode==='next'&&a.explanation?.activity)tile.append(link(a.explanation.activity.label,a.explanation.activity.href,'jump'));
 return tile;
}
function recommendations(){
 const end=data.recommend_until,levels=data.stats.levels||0;
 const targets=[];
 for(const a of data.items){
  if(a.tracked||!a.active||!['blocked','near','in_progress'].includes(a.state)||!a.explanation||a.rewards.some(r=>r.pending))continue;
  const p=a.explanation.progress,m=a.conditions?.metric;
  if(!m||!p?.target||p.current>=p.target)continue;
  const gap=p.target-p.current;
  let distance=Infinity;
  if(['activity_total','activity_best','login_best'].includes(m))distance=gap;
  if(m==='levels'&&p.target<=end)distance=gap;
  if(m==='stars'&&p.target<=end*3)distance=Math.ceil(gap/3);
  if(m==='perfect_levels'&&p.target<=end)distance=gap;
  if(m==='perfect_best'&&gap<=end-levels)distance=gap;
  if(m.startsWith('book.')&&m.endsWith('.levels')){
   const b=book(m.split('.')[1]);if(b&&b.start+p.target-1<=end)distance=gap;
  }
  if(distance<=5&&a.rewards.every(r=>r.type!=='character'||cast(r.value)?.published))
   targets.push({score:distance-p.ratio/2,render:()=>goalCard(a,'next'),family:a.family});
 }
 for(const c of data.characters){
  const m=c.requirement.condition?.metric;
  if(c.owned||ready(c)||c.future||!m?.startsWith('book.')||!c.published)continue;
  const b=book(m.split('.')[1]),p=c.steps?.[0],unit=m.endsWith('stars')?3:1;
  if(!b||!p||b.start+Math.ceil(p.target/unit)-1>end)continue;
  const gap=Math.ceil((p.target-p.current)/unit);
  if(gap>0&&gap<=5)targets.push({score:gap-p.ratio/2,family:'cast',render:()=>companionRow(c,true)});
 }
 const seen=new Set();
 return targets.sort((a,b)=>a.score-b.score).filter(t=>!seen.has(t.family)&&seen.add(t.family)).slice(0,2);
}
function summary(host){
 const obtained=data.items.filter(earned).length,total=data.items.filter(active).length;
 const banner=wrap('hall',el('h1','','Salón de tesoros'),el('strong','',obtained+' de '+total+' logros · '+Math.floor(100*ratio(obtained,total))+' %'),meter(obtained,total,'Logros obtenidos'));
 host.append(banner);
 const shortcut=btn('',()=>go('rewards'),'rewards','action gold wide');
 shortcut.append(el('span'));
 shortcut.dataset.claimShortcut='';host.append(shortcut);updateBadges();
 const stats=wrap('columns');
 for(const [key,name,num,max,art] of [['characters','Personajes',data.characters.filter(c=>c.owned).length,data.characters.length,'characters'],['books','Medallones',data.summary.medallions,data.books.length,'token']]){
  const b=btn('',()=>go('album',key),art,'stat');b.append(wrap('',el('b','',name),el('strong','',num+' / '+max)));stats.append(b);
 }
 host.append(stats);
 const following=data.items.find(a=>a.tracked&&!earned(a));
 if(following)host.append(heading('En seguimiento'),goalCard(following));
 const near=recommendations();
 if(near.length)host.append(heading('A tu alcance'),...near.map(t=>t.render()));
 else host.append(btn('Descubrir objetivos',()=>go('achievements'),'path','action wide'));
 const recent=[...historyItems().map(a=>({time:a.claimed_at,tile:()=>goalCard(a,'past')})),...data.characters.filter(c=>c.owned&&c.acquiredAt&&!c.achievement_id).map(c=>({time:c.acquiredAt,tile:()=>companionRow(c)}))].sort((a,b)=>b.time.localeCompare(a.time));
 if(recent.length)host.append(heading('Últimas conquistas'),...recent.slice(0,2).map(x=>x.tile()));
 else if(!count()){
  const blank=empty('Tu primer tesoro te espera','Completa una meta y reclama aquí tu premio.');
  blank.dataset.allClear='';host.append(blank);updateBadges();
 }
}

function categoryCard(title,key,n,t,onClick,desc=''){
 const b=btn('',onClick,key,'category');
 b.append(wrap('info',el('strong','',title),desc&&el('small','',desc),t?progress({current:n,target:t},title):el('small','','En preparación')));
 return b;
}
function achievements(host){
 if(!section){
  host.append(heading('Tus logros',data.categories.length+' categorías'),btn('Buscar en todos los logros',()=>go('achievements','all'),'telescope','action wide'));
  const grid=wrap('columns');host.append(grid);
  for(const c of data.categories){
   const list=data.items.filter(a=>a.category===c.id),n=list.filter(earned).length;
   const b=categoryCard(c.name,c.display_art?null:c.id,n,list.length,()=>go('achievements',c.id==='characters'?'character-goals':c.id));
   if(c.display_art)b.prepend(img(c.display_art));
   if(list.some(a=>a.claimable)){b.classList.add('available');b.title='Contiene premios por reclamar';}
   grid.append(b);
  }
  return;
 }
 host.append(button('‹ Categorías',()=>go('achievements'),'text back'));
 const key=section==='character-goals'?'characters':section,c=data.categories.find(c=>c.id===key);
 host.append(heading(c?.name||'Todos los logros'));
 if(c?.description)host.append(note(c.description));
 if(['characters','books','collections'].includes(key))host.append(btn('Abrir colección',()=>go('album',key),'album'));
 const record={days:'login',activity:'activity',perfect:'perfect',answers:'answer'}[key],s=data.stats;
 if(record)host.append(note('Racha actual · '+fmt(s[record+'_current'])+'   /   Récord · '+fmt(s[record+'_best'])+(['activity','login'].includes(record)?'   /   Total · '+fmt(s[record+'_total'])+(s[record+'_total']===1?' día':' días'):'')));
 if(key==='mastery'){
  const a=data.items.find(x=>x.key==='stars-5940');
  host.append(note(fmt(s.perfect_levels)+' niveles con tres estrellas · '+data.books.filter(b=>b.state==='gold').length+' libros perfectos'),btn('Perfeccionar libros',()=>go('album','books'),'token'));
  if(a)host.append(button(a.name,()=>goalDetail(a),'text'));
 }
 if(key==='personalization')host.append(btn('Organizar mi vitrina',()=>go('showcase'),'showcase'));
 const rows=data.items.filter(a=>key==='all'||a.category===key||(key==='personalization'&&a.rewards.some(r=>['frame','skin','title','avatar','collectible'].includes(r.type))));
 if(key==='secret')rows.push(...data.mysteries);
 const families=Object.fromEntries(rows.filter(a=>a.family!=='secret').map(a=>[a.family,familyNames[a.family]||a.name]));
 const spec=[['q','Buscar logro'],['rarity','Rareza',rarities],['state','Estado',states]];
 if(Object.keys(families).length>1)spec.push(['family','Familia',families]);
 filtered(host,'goals',rows,spec,(a,f)=>norm(a.name+' '+req(a)+' '+a.description+' '+prizeText(a)).includes(norm(f.q||''))&&['state','family','rarity'].every(k=>!f[k]||a[k]===f[k]),
  (box,list)=>box.append(...list.map(a=>goalCard(a))), (a,b)=>Number(b.claimable)-Number(a.claimable));
}
function album(host){
 if(!section){
  host.append(heading('Salón de colecciones'),wrap('gp-links',link('Mi apariencia','perfil#look','gp-action'),button('Llaves y tesoros',()=>go('bag'))));window.Stories?.portals(host);
  const choices=[['characters','Personajes',data.characters,c=>c.owned],['books','Medallones',data.books,b=>b.state!=='locked'],['collections','Grandes colecciones',data.collections,g=>g.completed===g.book_keys.length]];
  for(const [id,name,rows,test] of choices)host.append(categoryCard(name,id==='books'?'token':id,rows.filter(test).length,rows.length,()=>go('album',id)));
  const grid=wrap('columns');host.append(grid);
  for(const [k,name] of Object.entries(types)){
   const rows=pieces(k);if(rows.length)grid.append(categoryCard(name,k,rows.filter(a=>a.state==='claimed').length,rows.length,()=>go('album',k)));
  }
  return;
 }
 host.append(button('‹ Mi colección',()=>go('album'),'text back'));
 if(section==='characters')return characters(host);
 if(section==='books')return books(host);
 if(section==='collections'){
  host.append(heading('Grandes colecciones'));
  for(const g of data.collections)host.append(categoryCard(g.name,'collections',g.completed,g.book_keys.length,()=>groupDetail(g),fmt(g.stars)+' estrellas · '+g.gold+' de oro'));
  return;
 }
 const rows=pieces(section);
 host.append(heading(types[section],rows.filter(a=>a.state==='claimed').length+' / '+rows.length));
 if(section==='trophy')host.append(note('Cada logro reclamado deja un trofeo que puedes exhibir en tu perfil.'));
 filtered(host,section,rows,[['q','Buscar por nombre'],['state','Estado',states],['rarity','Rareza',rarities]],
 (a,f)=>norm(pieceName(a,section)).includes(norm(f.q||''))&&(!f.state||a.state===f.state)&&(!f.rarity||a.rarity===f.rarity),
 (box,list)=>box.append(wrap('mosaic',...list.map(a=>{
   const b=button('',()=>goalDetail(a,section),'tile piece '+a.state);
   b.append(pieceArt(a,section),el('strong','',pieceName(a,section)),badge(a.rarity),el('small','',shown(a,section)||state(a)));return b;
 }))), (a,b)=>Number(earned(b))-Number(earned(a)));
}
function pieces(k){
 return data.items.filter(a=>k==='trophy'||a.rewards.some(r=>k===r.type)).map(a=>{
  const key=k==='trophy'?'reward-'+a.id:String(a.rewards.find(r=>r.type===k)?.value);
  const held=data.inventory.find(i=>i.kind===k&&i.item_key===key);
  return held?{...a,state:'claimed',claimed_at:held.created_at||a.claimed_at}:a.state==='claimed'?{...a,state:'blocked'}:a;
 });
}
function trophyItems(){return pieces('trophy').filter(a=>a.state==='claimed').sort((a,b)=>String(b.claimed_at).localeCompare(String(a.claimed_at)));}
function titleKey(a){return a.rewards.find(r=>r.type==='title')?.value}
function pieceName(a,k){return k==='title'?titleArt[titleKey(a)]?.name||titleKey(a)||a.name:a.name;}
function trophyMark(a){
 const p=a.explanation?.progress;
 if(!p||p.unit==='%'||p.target<=1||a.rewards.some(r=>['medallion','character'].includes(r.type)))return null;
 const tag=el('span','milestone',fmt(p.target));tag.title=fmt(p.target)+' '+(p.unit||'');return tag;
}
function pieceArt(a,k){
 if(k==='title'&&titleArt[titleKey(a)]&&window.RealmRibbon){
  const ribbon=el('div');window.RealmRibbon(ribbon,titleArt[titleKey(a)]);return ribbon;
 }
 const frame=wrap('piece-art',k==='trophy'?art(a):icon(k),icon(k==='trophy'?({epic:'laurels',legendary:'master'})[a.rarity]||'trophy':a.category,'seal'));
 const mark=k==='trophy'&&trophyMark(a);if(mark)frame.append(mark);
 frame.dataset.tier=a.rarity;return frame;
}
function shown(a,k){return k==='title'&&data.showcase.title===titleKey(a)?'Equipado':displayed().includes(a.id)?'En vitrina':'';}
function characterState(c){
 if(c.state==='equipped')return c.adminPreview?'En prueba':'Equipado';
 if(c.owned)return 'Adquirido';
 if(ready(c))return 'Reclamar';
 return c.adminPreview?'Prueba admin':c.future||byId(c.achievement_id)?.state==='unavailable'?'En preparación':'Por conseguir';
}
function charProgress(c){
 return byId(c.achievement_id)?.explanation?.progress||{current:c.progress,target:c.requirement.value};
}
function characters(host){
 const rows=data.characters;
 host.append(heading('Personajes',rows.filter(c=>c.owned).length+' / '+rows.length),button('Ver logros de personajes ›',()=>go('achievements','character-goals'),'text'));
 filtered(host,'cast',rows,[['q','Buscar personaje'],['rarity','Rareza',rarities],['owned','Estado',{yes:'Adquiridos',no:'Por conseguir',ready:'Por reclamar'}],['era','Época',testaments],['order','Orden original',{name:'Nombre',rare:'Mayor rareza',date:'Más recientes',progress:'Progreso'}]],
 (c,f)=>norm(c.name).includes(norm(f.q||''))&&(!f.era||c.testament===f.era)&&(!f.rarity||c.rarity===f.rarity)&&(!f.owned||(f.owned==='ready'?ready(c):c.owned===(f.owned==='yes'))),
 (box,list)=>box.append(wrap('mosaic',...list.map(characterCard))),
 (a,b,f)=>{
  if(f.order==='name')return a.name.localeCompare(b.name,'es');
  if(f.order==='rare')return Object.keys(labels).indexOf(b.rarity)-Object.keys(labels).indexOf(a.rarity);
  if(f.order==='date')return (b.acquiredAt||'').localeCompare(a.acquiredAt||'');
  if(f.order==='progress')return Number(a.owned)-Number(b.owned)||b.progress/b.requirement.value-a.progress/a.requirement.value;
  return a.order-b.order;
 },60);
}
function characterCard(c){
 const b=button('',()=>characterDetail(c),'tile cast '+c.state);
 CompanionFX.paint(b,c);
 const portrait=wrap('portrait',img(c.assets.portrait),img(c.tier.icon,'crest'),icon(c.owned?'check':ready(c)?'rewards':c.adminPreview?'telescope':'lock','pin'));
 portrait.children[1].alt=c.tier.name;portrait.children[1].title=c.tier.name;
 const p=charProgress(c);
 b.append(portrait,el('strong','',c.name),el('small','',characterState(c)));
 if(!c.owned&&!c.future&&p.target)b.append(meter(p.current,p.target,c.name));
 return b;
}
function companionRow(c,next=false){
 const b=button('',()=>characterDetail(c),'goal-face');
 const p=charProgress(c);
 b.append(wrap('lead',img(c.assets.portrait),badge(c.rarity)),wrap('info',el('strong','',c.name),note(next?c.requirement.label:characterState(c)),next&&progress(p),next&&el('b','remain',remaining({...p,unit:c.requirement.condition.metric.endsWith('stars')?'estrellas':'niveles'})),c.acquiredAt&&note(date(c.acquiredAt))),el('span','chev','›'));
 return wrap('goal',b,next?link('Ir al Camino','camino','jump'):ready(c)&&btn('Ver personaje',()=>characterDetail(c),'characters','action gold'));
}
function medal(b,state=b.state){
 const i=img(b.art.center);i.onerror=()=>{i.onerror=null;i.src=b.art.placeholder;i.alt='Ilustración pendiente';};
 return wrap('medal '+state,i);
}
function evolution(b){
 const first=b.state==='locked',n=first?b.completed:b.stars,t=first?b.count:b.state==='bronze'?75:90;
 return {current:n,target:t,unit:first?'niveles':'estrellas',next:first?'bronce':b.state==='bronze'?'plata':'oro'};
}
function books(host){
 host.append(heading('Medallones',data.summary.medallions+' / '+data.books.length),note('Bronce al completar el libro, plata con 75 estrellas y oro con 90.'),btn('Grandes colecciones',()=>go('album','collections'),'collections'));
 const groups=Object.fromEntries(data.books.map(b=>[b.group,b.group_name]));
 filtered(host,'books',data.books,[['q','Buscar libro'],['era','Testamento',{antiguo:'Antiguo',nuevo:'Nuevo'}],['group','Grupo',groups],['state','Evolución',seals]],
 (b,f)=>norm(b.name).includes(norm(f.q||''))&&(!f.era||f.era===b.testament)&&(!f.group||f.group===b.group)&&(!f.state||b.state===f.state),
 (box,rows)=>{
  let last,grid;
  for(const b of rows){
   if(b.group!==last){last=b.group;grid=wrap('mosaic');box.append(el('small','eyebrow',testaments[b.testament]),heading(b.group_name),grid);}
   const p=evolution(b),tile=button('',()=>bookDetail(b),'tile book');
   tile.append(medal(b),el('strong','',b.name),el('small','',seals[b.state]),meter(p.current,p.target,p.unit),el('small','',fmt(p.current)+'/'+p.target+' '+p.unit));grid.append(tile);
  }
 },null,66);
}
function rewards(host){
 const looks=el('aside','gp-look-awards');
 looks.dataset.newLooks='';looks.hidden=true;
 looks.append(el('strong','','¡Tu esfuerzo tiene nuevas recompensas!'),el('p'),
  link('Ver mis recompensas','perfil?pendientes=1#look','action gold wide'));
 host.append(looks);
 window.RealmGrowth?.panel(host,'rewards');
 window.Stories?.portals(host);
 const rows=claims(),batch=rows.filter(a=>a.rewards.length&&a.rewards.every(r=>['character','medallion','badge','trophy','xp','points','wisdom','title','collectible'].includes(r.type)&&!r.choice&&!r.options&&!r.pending));
 if(count())host.append(heading('Por reclamar',count()));
 if(batch.length>1){
  host.append(claimButton(batch));
  if(direct().length)host.append(note(direct().length===1?'Hay un personaje para reclamar por separado.':('Los '+direct().length+' personajes se reclaman por separado. Después puedes elegir a quién equipar.')));
 }
 if(!count()){
  const blank=empty('Todo al día','Los nuevos premios aparecerán aquí.');
  blank.dataset.allClear='';host.append(blank);updateBadges();
 }
 host.append(...rows.map(a=>goalCard(a,'claim')));
 if(direct().length)host.append(heading('Elige a tu compañero'),note('Se reclaman de uno en uno al equiparlos.'),...direct().map(c=>companionRow(c)));
 const past=historyItems();
 host.append(heading('Premios recibidos',past.length));
 if(past.length)filtered(host,'past',past,[['q','Buscar premio o logro']],(a,f)=>norm(a.name+' '+prizeText(a)).includes(norm(f.q||'')),(box,list)=>box.append(...list.map(a=>goalCard(a,'past'))));
 else host.append(btn('Ver mis objetivos',()=>go('achievements'),'trophy'));
}

function displayed(){
 return data.showcase_configured?data.showcase.trophies:trophyItems().slice(0,3).map(a=>a.id);
}
function showcase(host){
 const rows=trophyItems(),titles=data.inventory.filter(i=>i.kind==='title').map(i=>i.item_key);
 draft??={ids:[...displayed()],title:data.showcase.title||''};
 host.append(heading('Mi vitrina',draft.ids.filter(Boolean).length+' / 3'));
 const shelf=wrap('shelf');
 for(let i=0;i<3;i++){
  const a=byId(draft.ids[i]),b=button('',()=>pick(i),'slot');
  b.ariaLabel='Espacio '+(i+1)+' · '+(a?.name||'Elegir trofeo');
  b.append(a?pieceArt(a,'trophy'):el('span','plus','+'),el('b','',a?.name||'Elegir'));b.disabled=!rows.length;shelf.append(b);
 }
 host.append(shelf);
 if(rows.length){
  host.append(note('Toca un pedestal para elegir qué conquista mostrar en tu perfil.'));
 }else host.append(note('Reclama tu primer logro para exponerlo aquí.'),btn('Ir a premios',()=>go('rewards'),'rewards'));
 if(draft.title&&!titles.includes(draft.title))titles.unshift(draft.title);
 if(titles.length){
  const select=el('select');select.ariaLabel='Título del perfil';select.append(new Option('Sin título',''));
  for(const title of titles)select.append(new Option(titleArt[title]?.name||title,title));
  select.value=draft.title;select.onchange=()=>{draft.title=select.value;render();};
  host.append(heading('Título del perfil'),select);
  if(titleArt[draft.title]&&window.RealmRibbon){
   const ribbon=el('div');window.RealmRibbon(ribbon,titleArt[draft.title]);host.append(ribbon);
  }
 }else host.append(btn(data.showcase.title||'Descubre los títulos',()=>go('album','title'),'title'));
 const ids=draft.ids.filter(Boolean);
 const changed=draft.dirty=JSON.stringify(displayed())!==JSON.stringify(ids)||draft.title!==(data.showcase.title||'');
 if(changed)host.append(btn('Guardar vitrina',()=>mutate(()=>api({action:'showcase',trophies:ids,title:draft.title}),()=>{window.RealmLook?.title(titleArt[draft.title]||(draft.title?{name:draft.title}:null));draft=null;render();message('Vitrina guardada en tu perfil');}),'check','action gold wide'),button('Descartar cambios',()=>{draft=null;render();},'text'));
 host.append(link('Ver mi perfil','perfil','action wide'));
}
function pick(index){
 const box=sheet('Elige un trofeo','Pedestal '+(index+1),icon('showcase'));
 const choose=id=>{draft.ids[index]=id;dialog.close();render();};
 if(draft.ids[index])box.append(button('Quitar de la vitrina',()=>choose(null),'action'));
 const available=historyItems().filter(a=>!draft.ids.includes(a.id));
 if(!available.length){box.append(note('Todos tus trofeos están expuestos.'));return;}
 filtered(box,'picker',available,[['q','Buscar trofeo']],(a,f)=>norm(a.name).includes(norm(f.q||'')),(out,list)=>{
  for(const a of list){
   const b=button('',()=>choose(a.id),'choice');b.append(pieceArt(a,'trophy'),el('strong','',a.name),badge(a.rarity));out.append(b);
  }
 });
}
function stopIdle(){idleTicket++;idleStage?.destroy();idleStage=null;}
function sheet(name,kicker,visual,extra,again){
 stopIdle();dialog.style.removeProperty('--ink');dialog.querySelector('.companion-reveal')?.remove();detail.classList.remove('won');$('.rv-message').textContent='';
 const title=el('h2','',name);title.id='ach-detail-title';
 const hero=wrap('hero',visual,wrap('info',el('small','eyebrow',kicker),title,extra));
 const body=wrap('sheet-body');
 if(!dialog.open){back=[];focusTarget=document.activeElement;}
 else if(again)back.push(again);
 if(back.length)body.append(button('‹ Volver',()=>back.pop()(),'text back'));
 detail.replaceChildren(hero,body);detail.scrollTop=0;
 if(!dialog.open)dialog.showModal();
 $('.rv-close').focus({preventScroll:true});return body;
}
dialog.onclose=()=>{
 if(dialog.open)return;
 stopIdle();dialog.querySelector('.companion-reveal')?.remove();detail.replaceChildren();back=[];
 (focusTarget?.isConnected?focusTarget:panel).focus({preventScroll:true});
};
$('.rv-close').onclick=()=>dialog.close();
dialog.onclick=e=>{if(e.target!==dialog)return;const r=dialog.getBoundingClientRect();if(e.clientY<r.top||e.clientX<r.left||e.clientX>r.right)dialog.close();};
function breakdown(box,a){
 const e=a.explanation;
 if(!e){box.append(note(a.description));return;}
 box.append(heading('Cómo conseguirlo'));
 for(const step of e.steps.length?e.steps:[{requirement:req(a),progress:e.progress}]){
  const p=step.progress;box.append(note(step.requirement));
  if(p?.target)box.append(progress(p),el('small','remain',earned(a)?'Meta alcanzada':remaining(p)));
 }
 if(e.record)box.append(note('Racha actual · '+fmt(e.record.current)+' / Mejor marca · '+fmt(e.record.best)));
 if(a.pending_reason)box.append(note(a.pending_reason));
}
function goalActions(box,a){
 if(a.claimable)box.append(claimButton([a]));
 else if(a.claimed_at)box.append(note('Reclamado el '+date(a.claimed_at)),btn(shown(a,'trophy')?'En mi vitrina':'Organizar vitrina',()=>go('showcase'),'showcase'));
 else if(a.state==='unlocked')box.append(note('La entrega de este premio sigue en preparación.'));
 else if(a.explanation&&a.state!=='unavailable'){
  const dest=a.explanation.activity;
  if(dest)box.append(link(dest.label,dest.href,'action wide'));
  box.append(btn(a.tracked?'Dejar de seguir':'Seguir esta meta',()=>mutate(()=>api({action:'track',id:a.id,track:!a.tracked}),()=>message(a.tracked?'Seguimiento desactivado':'Meta fijada en Resumen')),'banner','text'));
 }
}
const uses={badge:'Insignia de colección. Puedes exhibir el logro en tu perfil.',title:'Elige este título desde tu vitrina para mostrarlo en el perfil.',trophy:'Puedes colocar el trofeo en uno de los tres pedestales de tu perfil.',skin:'Variante visual de personaje en preparación.',frame:'Marco decorativo para el perfil en preparación.',collectible:'Recuerdo permanente de tu aventura.',xp:'Suma experiencia a tu cuenta.',points:'Aumenta tus puntos.',wisdom:'Suma sabiduría a tu cuenta.'};
function goalDetail(a,k='',again){
 const box=sheet(pieceName(a,k),state(a),k?pieceArt(a,k):art(a),badge(a.rarity),again);
 if(k&&uses[k]&&a.state!=='secret')box.append(note(uses[k]));
 if(!a.explanation&&a.state==='secret')box.append(note('Su premio se revela al cumplir la meta.'));
 if(k==='title'&&pieceName(a,k)!==a.name)box.append(note('Logro · '+a.name));
 if(a.unlocked_at)box.append(note('Conseguido el '+date(a.unlocked_at)));
 if(a.aliases?.length)box.append(note(a.aliases.join(' · ')));
 breakdown(box,a);
 if(a.rewards.length)box.append(heading('Tu premio'));
 for(const r of a.rewards){
  const c=r.type==='character'&&cast(r.value),b=r.type==='medallion'&&book(r.value);
  const prev=()=>goalDetail(a,k);
  if(c||b){
   const item=button('',()=>c?characterDetail(c,prev):bookDetail(b,prev),'choice');
   item.append(c?img(c.assets.portrait):medal(b),el('strong','',(c?'Personaje · '+c.name:'Medallón · '+b.name)),el('span','chev','›'));box.append(item);
  }else box.append(wrap('reward-line',icon(({xp:'account',avatar:'characters'})[r.type]||r.type),wrap('info',el('b','',reward(r)),k!==r.type&&uses[r.type]&&el('small','',uses[r.type]))));
 }
 goalActions(box,a);
 const family=data.items.filter(other=>other.category===a.category&&other.family===a.family);
 if(a.family!=='secret'&&family.length>1){
  const steps=el('details');steps.append(el('summary','','Metas de la serie · '+family.length));
  for(const x of family)if(x.id!==a.id)steps.append(button(x.name+' · '+state(x),()=>goalDetail(x),'choice'));
  box.append(steps);
 }
}
function characterDetail(c,again){
 const a=byId(c.achievement_id),box=sheet(c.name,characterState(c),img(c.assets.still,'achievement-detail-art'),badge(c.rarity),again);
 detail.firstChild.classList.add('character-hero');
 if(!matchMedia('(prefers-reduced-motion:reduce)').matches&&!navigator.connection?.saveData&&c.assets.idle)playCompanion(c);
 box.append(el('b','', [testaments[c.testament],c.category,c.title].filter(Boolean).join(' · ')),note(c.story||c.bio));
 if(c.references?.length)box.append(wrap('reward-line',icon('knowledge'),el('strong','',c.references.join(' · '))));
 if(c.acquiredAt)box.append(note('En tu colección desde el '+date(c.acquiredAt)));
 if(a){
  breakdown(box,a);box.append(button('Logro · '+a.name+' ›',()=>goalDetail(a,'',()=>characterDetail(c)),'text'));
  if(a.claimable)box.append(claimButton([a]));
 }else{
  box.append(heading('Cómo conseguirlo'),note(c.requirement.label));
  if(!c.initial){
   const parts=c.requirement.condition?.all;
   (c.steps||[charProgress(c)]).forEach((p,i)=>{
    const metric=parts?.[i]?.metric?.split('.');
    if(metric)box.append(note(book(metric[1])?.name||data.collections.find(g=>g.id===metric[1])?.name||'Progreso'));
    if(p.target){const unit=(metric?.[2]||c.requirement.condition?.metric?.split('.')[2]||c.requirement.type);box.append(progress(p),el('small','remain',c.owned?'Adquirido':remaining({...p,unit:({levels:'niveles',level:'niveles',stars:'estrellas',completed:'libros',gold:'libros'})[unit]})));}
   });
  }
 }
 if(c.future)box.append(note('Hay preguntas de esta meta en preparación.'));
 if(c.adminPreview)box.append(note('El acceso de prueba no cuenta como adquisición.'));
 if(['claimable','unlocked'].includes(c.state))box.append(btn(c.adminPreview?'Probar personaje':c.owned?'Equipar':'Reclamar personaje',()=>equip(c),'check','action gold wide'));
 else if(!c.owned&&!ready(c)&&!c.future&&a?.state!=='unavailable')box.append(link('Ir al Camino','camino'));
 box.append(link('Abrir en el selector','perfil?character='+encodeURIComponent(c.id),'action wide'));
}
async function playCompanion(ch){
 const token=++idleTicket;const poster=detail.querySelector('.achievement-detail-art');if(!poster)return;
 const stage=el('div','achievement-idle');const canvas=el('canvas');canvas.hidden=true;poster.replaceWith(stage);stage.append(poster,canvas);
 try{const {IdleStage}=await import('./characters/idle.js?v=3');if(token!==idleTicket||!stage.isConnected)return;idleStage=new IdleStage(stage,{poster:ch.assets.still,atlas:ch.assets.idle,motion:ch});await idleStage.select(ch.id);if(token===idleTicket)idleStage.setActive(true);}catch{/* Keep the static portrait when an atlas or the connection is unavailable. */}
}
function bookDetail(b,again){
 const p=evolution(b),box=sheet(b.name,seals[b.state],medal(b),note(b.group_name),again);
 box.append(note(testaments[b.testament]+' · '+b.art.motif),heading('Niveles superados'),progress({current:b.completed,target:b.count}),heading('Estrellas reunidas'),progress({current:b.stars,target:90}));
 box.append(wrap('evolve',...['bronze','silver','gold'].map((s,i)=>wrap(s===b.state?'selected':'',medal(b,s),el('b','',seals[s]),el('small','',['Libro completo','75 estrellas','90 estrellas'][i])))));
 box.append(note(b.state==='gold'?'¡Has alcanzado la máxima evolución!':remaining(p)+' para obtener el medallón de '+p.next+'.'));
 const a=data.items.find(x=>x.rewards.some(r=>r.type==='medallion'&&r.value===b.key));
 if(a){
  if(a.claimable)box.append(claimButton([a]));
  box.append(button(a.name+' · '+state(a),()=>goalDetail(a,'',()=>bookDetail(b)),'text'));
 }
 box.append(link('Ir al Camino','camino','action wide'));
}
function groupDetail(g){
 const n=g.book_keys.length,box=sheet(g.name,'Colección bíblica',icon('collections'),note(fmt(g.stars)+' / '+fmt(n*90)+' estrellas'));
 box.append(heading('Libros completados'),progress({current:g.completed,target:n}),note(g.bronze+' de bronce · '+g.silver+' de plata · '+g.gold+' de oro'));
 if(n===1||g.id==='bible')box.append(note('Estas metas comparten el premio con '+(n===1?'su libro.':'la campaña completa.')));
 for(const id of new Set([g.achievement,g.gold_achievement])){
  const a=byId(id);if(a)box.append(button(a.name+' · '+state(a),()=>goalDetail(a,'',()=>groupDetail(g)),'action wide'));
 }
 const grid=wrap('columns');box.append(grid);
 for(const id of g.book_keys){
  const b=book(id),tile=button('',()=>bookDetail(b,()=>groupDetail(g)),'category');
  tile.append(medal(b),wrap('info',el('b','',b.name),note(b.completed+' / '+b.count)));grid.append(tile);
 }
}

async function refresh(){
 data=await api();
 if(!draft?.dirty)draft=null;
 for(const a of data.items)if(a.explanation){
  a.progress=a.explanation.progress;
  if(['near','blocked','in_progress'].includes(a.state))a.state=a.progress.ratio>=.8?'near':a.progress.ratio>0?'in_progress':'blocked';
 }
 const equipped=data.characters.find(c=>c.state==='equipped'),avatar=$('.game-hud-player img');
 if(avatar&&equipped)avatar.src=equipped.assets.portrait;
}
async function mutate(task,done){
 if(busy)return;busy=true;
 const trigger=document.activeElement;
 const initial=trigger?.textContent;if(trigger?.tagName==='BUTTON')trigger.disabled=true;
 try{
  const result=await task();await refresh();window.RealmGrowth?.rewardsChanged();
  if(dialog.open)dialog.close();
  render();done(result);
 }catch(e){
  try{await refresh();window.RealmGrowth?.rewardsChanged();if(dialog.open)dialog.close();render();}catch{}
  message(e.message||'Revisa tu conexión y actualiza la colección.');
 }finally{busy=false;if(trigger?.tagName==='BUTTON'){trigger.disabled=false;if(trigger.textContent.startsWith('Reclamando'))trigger.textContent=initial;}}
}
function equip(c){
 CompanionFX.prepare();
 mutate(async()=>{
  const res=await fetch('php/api/save_avatar.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':data.csrf},body:JSON.stringify({avatar:c.id,action:c.state==='claimable'?'claim':'legacy'})});
  const json=await res.json();if(!json.success)throw Error(json.message);return json;
 },result=>{
  if(result.claimed)window.RewardShow.present({kind:'character',cast:[c.id],name:c.name,id:'cast-'+c.id,asset:c.assets.portrait},{characters:data.characters});
  else message(c.name+(c.adminPreview?' en prueba':' equipado'));
 });
}
function claimButton(queue){
 const many=queue.length>1;
 return btn(many?(direct().length?'Reclamar juntos · ':'Reclamar todo · ')+queue.length:'Reclamar',e=>{
  CompanionFX.prepare();const button=e.currentTarget;
  const previous=new Set(data.characters.filter(c=>c.owned).map(c=>c.id));
  const delivered=[];
  mutate(async()=>{
   let i=0;
   for(const a of queue){
    button.textContent='Reclamando '+(i+1)+' / '+queue.length;
    try{
     const receipt=await api({action:'claim',id:a.id});
     if(!receipt.already)delivered.push({goal:a,rewards:receipt.rewards});
     i++;
    }catch(error){
     if(!delivered.length)throw error;
     return i+' solicitudes procesadas. '+error.message;
    }
   }
  },warning=>{
   if(warning)message(warning);
   if(!delivered.length)return message('Estos premios ya estaban en tu colección.');
   reveal(delivered.map(({goal,rewards})=>({...(byId(goal.id)||goal),rewards:rewards||goal.rewards})),previous);
  });
 },'rewards','action gold wide');
}
window.addEventListener('reward:equipped',async()=>{
 try{await refresh();if(!dialog.open)render()}catch{message('Actualiza la colección para ver el cambio.')}
});
function reveal(list,previous){
 const characters=list.flatMap(a=>a.rewards).filter(r=>r.type==='character'&&!previous.has(r.value)&&cast(r.value)?.owned).map(r=>r.value);
 const a=list.slice().sort((x,y)=>Object.keys(labels).indexOf(y.rarity)-Object.keys(labels).indexOf(x.rarity))[0];
 const piece=['medallion','title','trophy','badge','collectible'].map(k=>a.rewards.find(r=>r.type===k)).find(Boolean);
 const medal=piece?.type==='medallion'?book(piece.value):null;
 const kind=medal?'medal':piece?.type==='collectible'?'collection':piece?.type||'achievement';
 // The stage already shows the main piece. Keep only the other rewards in its receipt.
 const items=list.flatMap(x=>{
  if(x!==a||characters.length)return [{name:x.name,text:prizeText(x),asset:x.asset}];
  const extras=x.rewards.filter(r=>r!==piece&&(r.type!=='character'||characters.includes(r.value)));
  return extras.map(r=>({name:reward(r),asset:({xp:'imgs/mobile/achievements/stars-v1.webp',points:'imgs/mobile/achievements/points-v1.webp',wisdom:'imgs/sabiduria-ui.webp'})[r.type]}));
 });
 const podium=list.flatMap(goal=>goal.rewards.filter(r=>!r.pending&&(r.type!=='character'||characters.includes(r.value))).map(r=>{
  const ch=r.type==='character'?cast(r.value):null;
  const med=r.type==='medallion'?book(r.value):null;
  const banner=r.type==='title'?titleArt[r.value]:null;
  const resource={xp:'imgs/xp-ui.webp',points:'imgs/puntos-ui.webp',wisdom:'imgs/sabiduria-ui.webp'}[r.type];
  return {name:resource?reward(r):ch?.name||med?.name||banner?.name||goal.name,
   asset:resource||ch?.assets.portrait||med?.art.center||banner?.asset||goal.asset,
   text:resource?goal.name:goal.description,kind:r.type,appearance:banner};
 }));
 window.RewardShow.present({
  podium:podium.length>1?podium:null,
  id:'goals-'+list.map(x=>x.id).sort().join('-'),kind,cast:characters,
  appearance:kind==='title'?titleArt[piece.value]:null,
  name:medal?.name||(kind==='title'?titleArt[piece.value]?.name||piece.value:a.name),title:kind==='title'?piece.value:null,
  player:document.querySelector('.game-hud-player strong')?.textContent,
  rarity:a.rarity,grade:medal?seals[medal.state]:labels[a.rarity],asset:medal?.art.center||(kind==='title'&&titleArt[piece.value]?.asset)||a.asset,
  description:a.description,items
 },{characters:data.characters});
 for(const x of list)for(const r of x.rewards){
  if(r.type!=='title'||(r===piece&&!characters.length)||!titleArt[r.value])continue;
  const appearance=titleArt[r.value];
  window.RewardShow.present({kind:'title',id:'award-title-'+x.id+'-'+r.value,title:r.value,appearance,
   asset:appearance.asset,name:appearance.name,rarity:x.rarity,description:x.description});
 }
}
function evolutionNotice(){
 const key='realm-medallions-v2-'+data.owner+'-'+data.generation;
 try{
  const prev=JSON.parse(localStorage.getItem(key)||'null'),rank=Object.keys(seals);
  if(dialog.open)return;
  localStorage.setItem(key,JSON.stringify(Object.fromEntries(data.books.map(b=>[b.key,b.state]))));
  if(!prev)return;
  const changed=data.books.filter(b=>prev[b.key]&&rank.indexOf(prev[b.key])<rank.indexOf(b.state));
  if(!changed.length)return;
  const b=changed.at(-1);
  window.RewardShow.present({kind:'medal',heading:changed.length>1?'Tus medallones han evolucionado':'¡Tu medallón ha evolucionado!',
   name:b.name,asset:b.art.center,previous:b.art.center,fromGrade:prev[b.key],toGrade:b.state,
   grade:seals[prev[b.key]]+' → '+seals[b.state],description:b.completed+' / '+b.count+' niveles',
   items:changed.slice(0,-1).map(x=>({name:x.name,asset:x.art.center,text:seals[prev[x.key]]+' → '+seals[x.state]}))});
 }catch{}
}
async function start(){
 try{await refresh();openRoute(history.state);evolutionNotice();}
 catch(e){panel.ariaBusy='false';panel.replaceChildren(empty('No se pudo abrir el salón',e.message,'locked'),button('Reintentar',start));console.error(e);}
}
if(document.readyState==='complete')start();
else document.addEventListener('DOMContentLoaded',start,{once:true});
})();
