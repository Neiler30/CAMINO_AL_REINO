import {characters,characterById,art,characterCsrf} from './catalog.js?v=3';
import {IdleStage,preloadPoster} from './idle.js?v=3';

const config=JSON.parse(document.getElementById('character-config').textContent);
const profile=new IdleStage(document.getElementById('profile-character'));
let saved=config.selected,selected=saved,saving=false,paused=false;
if(characters.some(c=>c.id===saved)){profile.select(saved);profile.setActive(true);}
const dialog=document.getElementById('character-select');
if(dialog){
  const stage=new IdleStage(document.getElementById('select-character'));
  const $=selector=>dialog.querySelector(selector);
  const save=$('[data-save]'),status=$('[data-status]'),roster=$('[data-roster]');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  function motionAvailability(){
    const unavailable=reduced.matches||navigator.connection?.saveData;
    $('[data-motion]').disabled=Boolean(unavailable);
    if(unavailable)$('[data-motion]').setAttribute('aria-label',reduced.matches?'Animación desactivada por tu preferencia de movimiento reducido':'Animación desactivada para ahorrar datos');
    else $('[data-motion]').setAttribute('aria-label',paused?'Reanudar animación':'Pausar animación');
  }
  reduced.addEventListener('change',motionAvailability);motionAvailability();
  const sheet=document.getElementById('companion-sheet'), find=q=>sheet.querySelector(q);
  const finder=find('[data-finder]'),story=find('[data-story]'),grid=find('.companion-grid');
  const filters=Object.fromEntries([...sheet.querySelectorAll('[data-filter]')].map(e=>[e.dataset.filter,e]));
  const search=find('input'),tiers=['common','uncommon','rare','epic','legendary'];
  const section={guia:'Guías',antiguo:'Antiguo Testamento',nuevo:'Nuevo Testamento'};
  const normalize=v=>v.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
  const count=list=>list.filter(c=>c.owned).length+' / '+list.length;
  const ready=c=>c.state==='claimable'||c.achievement_ready&&!c.owned;
  let list=characters;
  const node=(tag,text)=>{const el=document.createElement(tag);el.textContent=text;return el;};
  function options(){
    for(const [filter,values] of [[filters.rarity,tiers],[filters.testament,Object.keys(section)]]){
      filter.length=1;
      for(const key of values){
        const subset=characters.filter(c=>c[filter.dataset.filter]===key);
        if(subset.length)filter.add(new Option((section[key]||subset[0].tier.name)+' · '+count(subset),key));
      }
    }
  }
  const portrait=(c,full)=>{
    const button=node('button','');button.className='character-portrait';button.type='button';
    button.dataset.id=c.id;button.setAttribute('aria-label',c.name+' · '+c.tier.name);
    CompanionFX.paint(button,c);
    const img=new Image(64,64);img.alt='';img.decoding='async';img.loading='lazy';img.src=art(c.id,'portrait');
    const short=c.name.replace('José, hijo de Jacob','José (Gn)').replace('José de Nazaret','José (Mt)').replace('Juan el Bautista','J. Bautista').replace('Juan el apóstol','J. apóstol').replace('María Magdalena','Magdalena').split(',')[0];
    button.append(img,node('span',full?c.name:short));
    if(full)button.append(CompanionFX.badge(node('small',''),c));
    button.classList.toggle('is-equipped',c.id===saved);
    button.classList.toggle('is-locked',c.state==='locked'&&!ready(c));
    button.classList.toggle('is-ready',!!ready(c));
    button.setAttribute('aria-pressed',String(c.id===selected));
    return button;
  };
  function strip(){roster.replaceChildren(...list.map(c=>portrait(c,false)));}
  function filterGrid(){
    const {state,rarity,testament,order}=filters;
    const matches=characters.filter(c=>(!rarity.value||rarity.value===c.rarity)
      &&(!testament.value||testament.value===c.testament)
      &&normalize(c.name).includes(normalize(search.value.trim()))
      &&(!state.value||(state.value==='owned'?c.owned:state.value==='claimable'?ready(c):state.value==='locked'?!c.owned&&!ready(c):c.id===saved)));
    if(order.value==='name')matches.sort((a,b)=>a.name.localeCompare(b.name,'es'));
    if(order.value==='date')matches.sort((a,b)=>Number(b.owned)-Number(a.owned)||(b.acquiredAt||'').localeCompare(a.acquiredAt||''));
    if(order.value==='rarity')matches.sort((a,b)=>tiers.indexOf(b.rarity)-tiers.indexOf(a.rarity));
    find('.companion-results span').textContent=matches.length?'Adquiridos · '+count(matches):'Sin coincidencias';
    grid.replaceChildren(...matches.map(c=>portrait(c,true)));
    grid.scrollTop=0;
    return matches;
  }
  function reset(){search.value='';Object.values(filters).forEach(f=>f.value='');filterGrid();}
  options();finder.addEventListener('input',filterGrid);find('[data-reset]').onclick=reset;
  grid.onclick=e=>{
    const id=e.target.closest('button')?.dataset.id;if(!id)return;
    list=filterGrid();strip();sheet.close();choose(id);
  };
  roster.onclick=e=>{const id=e.target.closest('button')?.dataset.id;if(id)choose(id);};
  function readStory(c){
    CompanionFX.paint(story,c);
    story.dataset.era=c.testament;
    find('[data-era-title]').textContent=section[c.testament];
    find('#story-name').textContent=c.name;
    find('[data-role]').textContent=c.category;
    CompanionFX.badge(find('[data-seal]'),c,c.tier.name+' · '+c.title);
    find('[data-narrative]').textContent=c.story;
    find('.story-reference').hidden=!c.references.length;
    find('.story-reference span').textContent=c.references.join(' · ');
    find('[data-goal-title]').textContent=c.owned?'En tu colección':ready(c)?'¡Listo para reclamar!':'Cómo se consigue';
    const targets=find('[data-targets]');
    targets.replaceChildren();
    const requirements=c.steps?.length>1?c.requirement.label.split(' · '):[c.requirement.detail||c.requirement.label];
    requirements.forEach((label,i)=>{
      targets.append(node('p',label));
      if(c.owned||c.requirement.type==='event')return;
      const step=c.steps?.[i],max=step?.target??c.requirement.value;
      const value=Math.min(max,step?.current??c.progress);
      const row=node('div',''),meter=document.createElement('progress');
      meter.setAttribute('aria-label',label);
      meter.max=max;meter.value=value;
      row.append(meter,node('b',c.achievement_id?value+' %':value+' / '+max));targets.append(row);
    });
    const pending=find('[data-pending]');
    pending.hidden=c.owned||!c.future;
    pending.textContent='Las preguntas para esta meta están en preparación.';
    find('details').open=false;
    sheet.querySelectorAll('[data-page]').forEach(b=>b.disabled=list.length<2);
    sheet.scrollTop=0;
  }
  function openSheet(info){
    finder.hidden=info;story.hidden=!info;
    sheet.classList.toggle('is-story',info);
    sheet.setAttribute('aria-labelledby',info?'story-name':'sheet-heading');
    if(info){
      // Reuse the same figure, frame clock and decoded atlas in the story.
      stage.element.classList.remove('character-arrive');
      find('.story-figure').append(stage.element);
      readStory(characterById(selected));
    }else{
      stage.setActive(false);filterGrid();
    }
    sheet.showModal();sheet.scrollTop=0;find('[data-dismiss]').focus({preventScroll:true});
  }
  sheet.addEventListener('close',()=>{
    if(sheet.open)return;
    if(story.contains(stage.element)){
      stage.element.classList.remove('character-arrive');
      $('.character-next').before(stage.element);
    }
    stage.setActive(dialog.open&&!paused);
  });
  find('[data-return]').onclick=()=>sheet.close();
  sheet.querySelectorAll('[data-page]').forEach(b=>b.onclick=()=>{
    step(Number(b.dataset.page));readStory(characterById(selected));
  });
  $('[data-info]').onclick=()=>openSheet(true);$('[data-grid]').onclick=()=>openSheet(false);
  find('[data-dismiss]').onclick=()=>sheet.close();
  sheet.onclick=e=>{if(e.target===sheet&&e.clientY<sheet.getBoundingClientRect().top)sheet.close();};
  function update(){
    const c=characterById(selected),locked=c.state==='locked',link=locked&&c.achievement_id;
    const total=count(characters);
    $('[data-total]').textContent=total+' personajes';
    $('[data-grid-label]').textContent=list.length===characters.length?'Colección':'Filtrados · '+list.length;
    CompanionFX.paint(dialog,c);
    $('[data-name]').textContent=c.name;CompanionFX.badge($('[data-title]'),c,c.tier.name+' · '+c.title);
    $('[data-count]').textContent=(list.indexOf(c)+1)+' / '+list.length;
    save.textContent=saving?'Guardando…':selected===saved?'✓ En tu aventura':link?(ready(c)?'Reclamar en Logros':'Ver logro'):locked?'Por desbloquear':ready(c)?'Reclamar personaje':'Elegir compañero';
    save.disabled=saving||selected===saved||locked&&!link;save.classList.toggle('is-equipped',selected===saved);
    const progress=c.progress+' / '+c.requirement.value+(link||c.steps?.length>1?' %':'');
    $('[data-unlock]').textContent=c.owned?'En tu colección · '+c.bio:(c.adminPreview?'Prueba de admin · ':c.future?'Campaña pendiente · ':'')+c.requirement.label+' · '+progress;
    const bar=$('[data-gauge]');bar.hidden=c.owned;bar.max=c.requirement.value;bar.value=c.progress;
    dialog.setAttribute('aria-busy',String(saving));
    roster.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.id===selected)));
    dialog.querySelectorAll('button:not([data-save],[data-motion])').forEach(b=>b.disabled=saving);
  }
  function choose(id){
    if(saving)return;selected=id;status.textContent='';update();stage.select(id);
    const portrait=roster.querySelector(`[data-id="${id}"]`);if(portrait)roster.scrollTo({left:portrait.offsetLeft-roster.offsetLeft-roster.clientWidth/2+portrait.clientWidth/2,behavior:reduced.matches?'instant':'smooth'});
    // Adjacent stills only; never speculatively download another animation.
    if(!navigator.connection?.saveData){
      const schedule=window.requestIdleCallback||((callback)=>setTimeout(callback,250));
      schedule(()=>{if(selected!==id||!dialog.open)return;const i=list.findIndex(c=>c.id===id);[-1,1].forEach(d=>preloadPoster(list[(i+d+list.length)%list.length].id).catch(()=>{}));});
    }
  }
  function step(direction){const i=list.findIndex(c=>c.id===selected);choose(list[(i+direction+list.length)%list.length].id);}
  window.openAvatarModal=()=>{
    if(dialog.open)return;profile.setActive(false);dialog.showModal();document.body.classList.add('character-select-open');
    const samples=characters.filter(c=>c.initial).slice(0,2);
    $('.collection-fan').replaceChildren(...samples.map(c=>{
      const pic=new Image(23,27);pic.src=art(c.id,'portrait');pic.alt='';return pic;
    }));
    options();search.value='';list=characters;strip();choose(saved);stage.setActive(!paused);$('[data-close]').focus();
  };
  const requestedCharacter=new URLSearchParams(location.search).get('character');
  if(requestedCharacter&&characters.some(c=>c.id===requestedCharacter)){
    window.openAvatarModal();choose(requestedCharacter);
  }
  $('[data-close]').addEventListener('click',()=>dialog.close());
  dialog.addEventListener('cancel',e=>{if(saving)e.preventDefault()});
  dialog.addEventListener('close',()=>{stage.setActive(false);document.body.classList.remove('character-select-open');profile.setActive(true);});
  dialog.querySelectorAll('[data-step]').forEach(b=>b.addEventListener('click',()=>step(Number(b.dataset.step))));
  dialog.addEventListener('keydown',event=>{
    if(event.key==='ArrowRight'||event.key==='ArrowLeft'){event.preventDefault();step(event.key==='ArrowRight'?1:-1);}
  });
  let start=null;
  const touchArea=$('.character-theatre');
  touchArea.addEventListener('pointerdown',e=>{if(e.target.closest('button'))return;start={x:e.clientX,y:e.clientY};touchArea.setPointerCapture(e.pointerId);});
  touchArea.addEventListener('pointerup',e=>{if(!start)return;const dx=e.clientX-start.x,dy=e.clientY-start.y;start=null;if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy)*1.4)step(dx<0?1:-1);});
  touchArea.addEventListener('pointercancel',()=>start=null);
  $('[data-motion]').addEventListener('click',()=>{
    paused=!paused;stage.setActive(!paused);$('[data-motion]').setAttribute('aria-pressed',String(paused));
    $('[data-motion]').textContent=paused?'▶':'Ⅱ';$('[data-motion]').setAttribute('aria-label',paused?'Reanudar animación':'Pausar animación');
  });
  window.addEventListener('reward:equipped',e=>{
    const id=e.detail.id;if(!id||!characters.some(c=>c.id===id))return;
    characterById(saved).state='unlocked';saved=config.selected=id;
    const c=characterById(id);c.owned=true;c.state='equipped';profile.select(id);
    const label=document.getElementById('profile-character-name');if(label)label.textContent=c.name;
    strip();update();
  });
  save.addEventListener('click',async()=>{
    if(saving||saved===selected)return;
    const c=characterById(selected);
    if(c.state==='locked'){
      if(c.achievement_id)location.href='premios?achievement='+c.achievement_id+'#achievements';
      return;
    }
    if(ready(c))CompanionFX.prepare();
    const id=selected;saving=true;status.textContent='Guardando tu compañero…';update();
    try{
      const response=await fetch('php/api/save_avatar.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':characterCsrf},body:JSON.stringify({avatar:id,action:c.state==='claimable'?'claim':'legacy'}),signal:AbortSignal.timeout(15000)});
      const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'No se pudo guardar.');
      if(result.claimed){
        c.owned=true;c.state='unlocked';status.textContent='';
        options();strip();stage.setActive(false);window.RealmGrowth?.rewardsChanged();
        saving=false;update();
        await window.RewardShow?.present({kind:'character',id:'cast-'+id,cast:[id],name:c.name,asset:c.assets.portrait},{characters,owner:dialog});
        if(dialog.open)stage.setActive(!paused);
        return;
      }
      characterById(saved).state='unlocked';c.state='equipped';saved=id;config.selected=id;profile.select(id);
      document.querySelectorAll('.game-hud-player img,#hudAvatar').forEach(img=>img.src=art(id,'portrait'));
      const name=document.getElementById('profile-character-name');if(name)name.textContent=characterById(id).name;
      status.textContent=`¡${characterById(id).name} te acompaña en el Camino!`;
      window.dispatchEvent(new CustomEvent('character:selected',{detail:{id}}));
      dialog.close();
    }catch(error){status.textContent=error.name==='TimeoutError'?'La conexión está tardando. Inténtalo de nuevo.':'No se pudo guardar. Revisa tu conexión e inténtalo de nuevo.';}
    finally{saving=false;update();}
  });
}
