import {characters,art} from '../../js/characters/catalog.js?v=3';
import {IdleStage} from '../../js/characters/idle.js?v=3';
const stage=new IdleStage(document.querySelector('#studio-character')),select=document.querySelector('#studio-character-select');
const tier=document.getElementById('studio-tier'),reveal=document.getElementById('studio-reveal');
const preview=document.getElementById('studio-character').parentElement;
preview.style.position='relative';
characters.forEach(c=>select.add(new Option(c.name,c.id)));
function choose(){
 const c=characters.find(c=>c.id===select.value);if(!c)return;
 stage.select(c.id);
 CompanionFX.badge(tier,c);
 document.querySelector('#studio-character-name').textContent=c.title+' · '+c.category;
 document.querySelector('#studio-character-bio').textContent=c.bio;
 document.querySelector('#studio-goal').textContent=c.requirement.label+(c.future?' · Campaña pendiente':'');
}
reveal.onclick=async()=>{
 const c=characters.find(c=>c.id===select.value);if(!c)return;
 CompanionFX.prepare();reveal.disabled=select.disabled=true;
 preview.scrollIntoView({block:'center',behavior:'instant'});
 try{await CompanionFX.reveal(preview,c);}finally{reveal.disabled=select.disabled=false;}
};
select.onchange=choose;choose();stage.setActive(true);let playing=true;document.querySelector('#studio-play').onclick=e=>{playing=!playing;stage.setActive(playing);e.target.textContent=playing?'Pausar':'Reproducir';};
document.querySelectorAll('[data-copy]').forEach(b=>b.onclick=async()=>{try{await navigator.clipboard.writeText(b.dataset.copy);GameDialog.toast('Color copiado');}catch{GameDialog.toast(b.dataset.copy);}});
document.querySelectorAll('[data-demo]').forEach(b=>b.onclick=()=>GameDialog.toast('Estado: '+b.dataset.demo));
document.querySelector('#confirm-demo').onclick=()=>GameDialog.confirm({title:'¿Volver al camino?',message:'Esta es una demostración del panel real. No modifica tu partida.',confirmText:'Continuar',cancelText:'Volver'});
document.querySelector('#toast-demo').onclick=()=>GameDialog.toast('Vista previa · Nuevo compañero desbloqueado');
document.querySelector('#progress-input').oninput=e=>{document.querySelector('#progress-preview').value=e.target.value;document.querySelector('#progress-value').textContent=e.target.value+'%';};
const assets=JSON.parse(document.querySelector('#studio-assets').textContent),category=document.querySelector('#asset-category'),search=document.querySelector('#asset-search'),grid=document.querySelector('#asset-grid');[...new Set(assets.map(a=>a.category))].sort().forEach(c=>category.add(new Option(c,c)));let limit=24;
const usage={characters:'Perfil, selector, HUD y Camino · retrato / cuerpo / idle',icons:'HUD y accesos del juego · usar sin recuadros',world:'Camino · tramos de escenario y estaciones',clans:'Clanes · campamento e insignias',events:'Eventos · cabeceras ilustradas',daily:'Regalos diarios · cofre abierto/cerrado',profile:'Perfil · rango del jugador'};
new MutationObserver(()=>grid.querySelectorAll('.studio-asset').forEach(card=>{if(card.dataset.documented)return;card.dataset.documented='1';const path=card.querySelector('code').textContent,asset=assets.find(a=>a.path===path),p=document.createElement('p');p.textContent=usage[asset.category]||'Escenario o elemento decorativo · revisar en contexto';card.lastChild.append(p);})).observe(grid,{childList:true});
function render(){const filtered=assets.filter(a=>(!category.value||a.category===category.value)&&JSON.stringify(a).toLowerCase().includes(search.value.toLowerCase()));grid.replaceChildren();document.querySelector('#asset-count').textContent=filtered.length;for(const a of filtered.slice(0,limit)){const card=document.createElement('article');card.className='studio-asset';const img=new Image();img.src='../'+a.path;img.alt=a.name;img.loading='lazy';const info=document.createElement('div'),h=document.createElement('h3'),code=document.createElement('code'),p=document.createElement('p'),link=document.createElement('a');h.textContent=a.name;code.textContent=a.path;p.textContent=`${a.format.toUpperCase()} · ${a.width} × ${a.height} · ${(a.bytes/1024).toFixed(1)} KB`;link.href='../'+a.path;link.textContent='Abrir recurso ↗';link.target='_blank';info.append(h,code,p,link);if(a.category==='characters'){const c=characters.find(c=>a.name.startsWith(c.id+'-'));if(c){const b=document.createElement('button');b.textContent='Ver idle';b.onclick=()=>{select.value=c.id;choose();document.querySelector('#animation').scrollIntoView({behavior:'smooth'});};info.append(b);}}card.append(img,info);grid.append(card);}document.querySelector('#asset-more').hidden=filtered.length<=limit;}
search.oninput=category.onchange=()=>{limit=24;render();};document.querySelector('#asset-more').onclick=()=>{limit+=24;render();};render();

document.querySelectorAll('[data-ds-sample]').forEach(button=>button.addEventListener('click',()=>{
 const sample=JSON.parse(button.dataset.dsSample);
 if(!sample)return Discipline.notice('discipline_return','Tu descanso ha terminado. Retoma el Camino cuando quieras.');
 GameDialog.confirm({title:sample.title,message:sample.message,discipline:{...sample,level:6,index:7,total:10,correct:5},confirmText:'Abandonar',cancelText:'Seguir jugando',danger:true});
}));
