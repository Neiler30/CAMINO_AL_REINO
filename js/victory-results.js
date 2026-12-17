import {ribbonTitle} from './ribbon-title.js?v=1';
/* Reusable result presenter. It never grants rewards or changes progression. */
const root=new URL('../',import.meta.url),url=p=>new URL(p,root).href;
export const messages=['Un paso para aprender','¡No te rindas!','¡Sigue adelante!','¡Buen progreso!','¡Muy bien!','¡Excelente trabajo!','¡Victoria perfecta!'];
export function star(value){const e=document.createElement('span');e.className='victory-star';e.style.setProperty('--fill',Math.max(0,Math.min(1,value))*100+'%');e.setAttribute('aria-hidden','true');const base=new Image(),fill=new Image();base.src=fill.src=url('imgs/mobile/victory/star-v1.webp');base.alt=fill.alt='';base.className='star-empty';fill.className='star-fill';e.append(base,fill);return e;}
function node(tag,cls,text){const e=document.createElement(tag);e.className=cls||'';if(text!==undefined)e.textContent=text;return e;}
let current=null;
let soundContext;
document.addEventListener('pointerdown',()=>{try{if(localStorage.getItem('soundEnabled')!=='false'){soundContext??=new (window.AudioContext||window.webkitAudioContext)();soundContext.resume().catch(()=>{});}}catch{}},{once:true});
function chime(index){try{if(localStorage.getItem('soundEnabled')==='false'||!soundContext||soundContext.state!=='running')return;const o=soundContext.createOscillator(),g=soundContext.createGain(),t=soundContext.currentTime;o.type='sine';o.frequency.value=[523.25,659.25,783.99][index];g.gain.setValueAtTime(0,t);g.gain.linearRampToValueAtTime(.045,t+.012);g.gain.exponentialRampToValueAtTime(.001,t+.18);o.connect(g);g.connect(soundContext.destination);o.start(t);o.stop(t+.2);}catch{}}
export function showResult(data={},context={}){
 current?.close();const dialog=document.createElement('dialog');dialog.className='victory-results';dialog.dataset.guideResult=data.passed?'victoria':'derrota';if(data.passed&&window.RealmLook?.effect==='sky')dialog.classList.add('wt-firmament');dialog.setAttribute('aria-labelledby','victory-heading');
 const hasHud=!!document.querySelector('.game-shared-bottom');
 function fit(){if(!hasHud)return;const top=document.querySelector('.game-shared-top').getBoundingClientRect(),bottom=document.querySelector('.game-shared-bottom').getBoundingClientRect();dialog.style.top=Math.max(0,top.bottom)+'px';dialog.style.bottom=Math.max(0,innerHeight-bottom.top)+'px';dialog.style.height=Math.max(100,bottom.top-top.bottom)+'px';dialog.style.width=bottom.width+'px';}
 if(hasHud){dialog.classList.add('with-hud');window.addEventListener('resize',fit);}
 const page=node('section','victory-page'),skip=node('button','victory-skip','Ver resultado');skip.type='button';const reduced=context.reducedMotion||matchMedia('(prefers-reduced-motion: reduce)').matches;let timers=[],stage=null,disposed=false,finished=false;
 dialog.classList.toggle('reduce-motion',!!reduced);
 function schedule(fn,ms){const t=setTimeout(()=>{if(!disposed)fn();},ms);timers.push(t);}
 function finish(){if(finished)return;finished=true;timers.forEach(clearTimeout);page.classList.add('is-revealed');dialog.dataset.guideReady='true';page.querySelectorAll('[data-value]').forEach(e=>e.textContent='+'+Number(e.dataset.value).toLocaleString('es-CO'));skip.hidden=true;}
 skip.onclick=finish;page.append(skip);
 const pending=data.status==='pending',error=data.status==='error',lost=data.status==='lives';const score=Number(data.attempt_stars??data.stars??0),valid=!pending&&!error&&!lost;
 page.classList.toggle('is-perfect',valid&&score===3);page.classList.toggle('is-quiet',!valid||score<1.5);
 const intro=node('header','victory-intro');intro.append(node('small','',context.book?context.book+' · NIVEL '+context.level:'NIVEL '+(context.level??data.level??1)));
 const title=node('h1','',pending?'Guardando tu aventura…':error?'Tu resultado está a salvo':lost?'Tomemos un respiro':messages[score*2]||'Tu resultado');title.id='victory-heading';if(error)title.textContent='Vamos a comprobarlo';ribbonTitle(title,title.textContent);intro.append(title);page.append(intro);
 const stars=node('div','victory-stars');stars.setAttribute('role','img');stars.setAttribute('aria-label',valid?`${score.toLocaleString('es-CO')} de 3 estrellas`:'Resultado sin calificar');for(let i=0;i<3;i++){const s=star(valid?score-i:0);s.style.setProperty('--delay',`${250+i*430}ms`);stars.append(s);}page.append(stars);
 const scene=node('div','victory-scene'),character=node('div','idle-character victory-character'),poster=new Image(),canvas=document.createElement('canvas');poster.alt='Tu compañero';poster.src=url(context.poster||'imgs/mobile/characters/peregrino-still-v1.webp');canvas.hidden=true;character.append(poster,canvas);scene.append(character);
 const speech=node('div','victory-speech',pending?'Un momento, estamos confirmando el progreso.':error?'Reintenta el guardado. No volveremos a sumar las recompensas de esta partida.':lost?'Puedes volver a intentarlo. Cada pregunta es una oportunidad para aprender.':score===3?'¡Cada respuesta cuenta! Disfruta este nuevo paso.':score>=1.5?'Tu aventura sigue creciendo. ¡Vamos por el siguiente paso!':'Con calma y curiosidad, lo harás cada vez mejor.');scene.append(speech);page.append(scene);
 const reaction=valid&&context.avatar==='peregrino'?String(score).replace('.',''):null;
 const reactionArt=reaction!==null?{poster:url(`imgs/mobile/victory/peregrino-${reaction}-still-v1.webp`),atlas:url(`imgs/mobile/victory/peregrino-${reaction}-idle-v1.webp`),motion:{times:[1600,500,130,420,1200,500,500,750],period:4200,breath:.003,blend:35}}:{};
 if(reaction!==null){poster.src=reactionArt.poster;character.dataset.reaction=String(score);}
 if(context.avatar){Promise.all([import('./characters/idle.js?v=4'),import('./characters/catalog.js?v=3')]).then(([m,c])=>{if(disposed||!c.characters.some(c=>c.id===context.avatar))return;stage=new m.IdleStage(character,reactionArt);stage.select(context.avatar);stage.setActive(!context.reducedMotion);}).catch(()=>{});}
 const content=node('div','victory-content');
 if(lost && data.answered) content.append(node('p','victory-summary',data.correct_answers+' aciertos en '+data.answered+' preguntas respondidas'));
 const milestones = [];
 const challenge = !pending && !error && data.wisdom_challenge;
 const incomplete = challenge && !(challenge.attempted && challenge.correct);
 if(challenge){
   const result = !challenge.attempted ? 'Sin responder' : challenge.correct+' de '+(challenge.total||1);
   milestones.push(['Desafío de Sabiduría · '+result,'imgs/mobile/icons/wisdom-bolt-v1.svg']);
 }
 if(valid){const caption=node('p','victory-summary',`${data.correct_answers??context.correct??0} aciertos · ${score.toLocaleString('es-CO')} / 3 estrellas`);content.append(caption);
 const rewards=node('div','victory-rewards');for(const [key,label,img] of [['points_earned','Puntos','puntos-ui.webp'],['xp_earned','Experiencia','xp-ui.webp'],['sabiduria_earned','Sabiduría','sabiduria-ui.webp']]){const item=node('div','victory-reward'),icon=new Image();icon.src=url('imgs/'+img);icon.alt='';const value=node('strong','','+0');value.dataset.value=String(Number(data[key]||0));item.append(icon,value,node('span','',label));rewards.append(item);}content.append(rewards);
 content.append(node('p',data.first_completion?'victory-replay-note first-win':'victory-replay-note',data.first_completion?'Premios de esta partida':data.improved?'¡Mejoraste tu marca! · Premios de la repetición':`Premios de la repetición · Mejor marca ${Number(data.stars).toLocaleString('es-CO')} / 3 ★`));
 // Conquistas y avisos comparten una fila. Los datos proceden del resultado confirmado.
 const icon = name => 'imgs/mobile/icons/' + name + '-v1.webp';
 for(const [source,name] of Object.entries({challenge:'Desafío',streak:'Racha',book:'Libro',perfect:'Nivel perfecto',medallion:'Medallón de oro'})){
   const n=data.wisdom_sources?.[source];if(n)milestones.push([name+' · +'+n+' Sabiduría','imgs/sabiduria-ui.webp']);
 }
 if (data.book_completed) milestones.push(['¡Libro completado!', icon('bible')]);
 else if (data.new_level_unlocked) milestones.push(['Nivel ' + data.new_max_level + ' desbloqueado', icon('path')]);
 if (data.improved && !data.first_completion) milestones.push(['Récord de ' + score.toLocaleString('es-CO') + ' ★', icon('ranking')]);
 if (score === 3 && data.streak > 1) milestones.push(['Racha perfecta ×' + data.streak, icon('crown')]);
 for (const c of data.characters_available || []) milestones.push([c.name + ' · Reclamar', icon('profile'), 'perfil']);
 for (const item of data.achievements || []) milestones.push([item.name, item.asset || icon('ranking'), 'premios#rewards']);
 }
 if (milestones.length) {
   const section=node('section','victory-achievements'), head=node('div','victory-strip-title');
   const heading=incomplete?'Tu recorrido':milestones.length===1?'¡Nueva conquista!':'Conquistas';
   section.setAttribute('aria-label',heading);
   head.append(node('h2','',heading));
   if(valid && data.achievements?.length) head.append(link('Ver logros ›','premios#rewards','victory-claim'));
   const list=node('ul','victory-strip');
   for (const [title,asset,path] of milestones) {
     const li=node('li'), badge=path?link(title,path,'victory-badge'):node('div','victory-badge');
     const img=new Image();
     img.alt='';img.width=img.height=44;img.src=url(asset);
     img.onerror=()=>{img.onerror=null;img.src=url(icon('ranking'));};
     badge.replaceChildren(img,node('span','',title));
     li.append(badge);list.append(li);
   }
   const track=node('div','victory-track');
   track.append(list);
   if(milestones.length>3){
     const prev=node('button','victory-arrow','‹'), next=node('button','victory-arrow','›');
     prev.setAttribute('aria-label','Conquistas anteriores');
     next.setAttribute('aria-label','Más conquistas');
     track.prepend(prev);track.append(next);
     const move=direction=>list.scrollBy({left:direction*list.clientWidth,behavior:reduced?'instant':'smooth'});
     prev.onclick=()=>move(-1);
     next.onclick=()=>move(1);
     const edges=()=>{
       prev.disabled=list.scrollLeft<1;
       next.disabled=list.scrollLeft+list.clientWidth>=list.scrollWidth-1;
     };
     list.addEventListener('scroll',edges,{passive:true});
     list.addEventListener('focusin',edges);
     prev.disabled=true;
   }
   section.append(head,track);content.append(section);
 }
 function link(text,path,cls) {
   const a=node('a',cls,text);
   a.href=url(path);
   if(data.operation&&!context.onNavigate&&window.RealmGrowth)a.onclick=async e=>{
     e.preventDefault();if(disposed)return;
     close();await window.RealmGrowth.notices(data.operation);location.assign(a.href);
   };
   if(context.onNavigate)a.onclick=e=>{e.preventDefault();context.onNavigate(text,path);};
   return a;
 }
 const actions=node('nav','victory-actions');
 actions.setAttribute('aria-label','Continuar tu aventura');
 const play=n=>'jugar?modo=aventura&section=game&level='+n;
 const canAdvance=valid && data.passed && Number(data.new_max_level)>Number(context.level) && !data.book_completed;
 if(!pending){
   const back=link('Volver al Camino','camino','victory-back');
   actions.append(back);
   if(error && context.retry){
     const retry=node('button','victory-primary','Reintentar guardado');
     retry.onclick=()=>{retry.disabled=true;context.retry();};
     actions.append(retry);
   }else if(!error){
     const next=canAdvance ? Number(context.level)+1 : Number(context.level);
     const start=link(canAdvance?'Seguir':valid && data.passed?'Repetir nivel':'Reintentar',play(next),'victory-primary');
     start.setAttribute('aria-label',start.textContent+' · Nivel '+next);
     actions.append(start);
   }
 }
 const tools=node('div','victory-tools');
 if(canAdvance)tools.append(link('↻ Repetir nivel',play(context.level),'victory-repeat'));
 if(context.review?.length&&!pending&&!error){
   const details=node('details','victory-review');
   details.append(node('summary','','Repasar respuestas ('+context.review.length+')'));
   for(const r of context.review){
     const row=node('article');
     row.append(node('strong','',r.question),node('p','','Respuesta: '+r.correct),node('p','',r.explanation));
     details.append(row);
   }
   tools.append(details);
 }
 if(tools.childElementCount)content.append(tools);
 page.append(content);
 dialog.append(page);
 if(actions.childElementCount)dialog.append(actions);
 document.body.append(dialog);
 if(hasHud){fit();dialog.show();}else dialog.showModal();
 skip.focus({preventScroll:true});
 dialog.addEventListener('cancel',e=>{e.preventDefault();finish();});
 const close=()=>{disposed=true;timers.forEach(clearTimeout);stage?.destroy?.();window.removeEventListener('resize',fit);dialog.close();dialog.remove();};current={close};
 if(reduced||pending||error||lost)finish();else{schedule(()=>page.classList.add('show-stars'),30);for(let i=0;i<3;i++)if(score>i)schedule(()=>chime(i),280+i*430);schedule(()=>page.classList.add('show-rewards'),1550);for(let i=1;i<=12;i++)schedule(()=>page.querySelectorAll('[data-value]').forEach(e=>e.textContent='+'+Math.floor(Number(e.dataset.value)*i/12).toLocaleString('es-CO')),1550+i*45);schedule(finish,2300);}
 return {close,finish};
}
window.VictoryResults={show:showResult};
