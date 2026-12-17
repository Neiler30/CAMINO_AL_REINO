(() => {

  'use strict';

  const data=JSON.parse(document.getElementById('journey-data').textContent);

  const cinema=window.CampaignCinematics, campaign=cinema.data;
  const {settings,preview:demo}=campaign;
  const model=SagaModel.create(data.catalog,data.player);

  const $=id=>document.getElementById(id);

  const scroll=$('mapWrapper'),world=$('saga-world'),preview=$('level-preview'),atlas=$('saga-atlas');

  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  model.resize(scroll.clientWidth);

  const view=SagaView.create(model,world,openLevel);

  let visibleRegion=-1,raf=0,toastTimer=0,refreshing=false,lastRefresh=Date.now(),travelFrame=0,travelToken=null;

  const playUrl=level=>`jugar?modo=aventura&section=game&level=${level}`;

  const getStorage=key=>{try{return JSON.parse(sessionStorage.getItem(key));}catch{return null;}};

  const removeStorage=key=>{try{sessionStorage.removeItem(key);}catch{}};

  function announce(text) {

    clearTimeout(toastTimer);$('saga-announcement').textContent=text;

    $('saga-announcement').classList.add('is-visible');

    toastTimer=setTimeout(()=>$('saga-announcement').classList.remove('is-visible'),4200);

  }

  function render() {

    raf=0;view.render(scroll.scrollTop,scroll.clientHeight);

    const index=model.regionAt(scroll.scrollTop+scroll.clientHeight*.5);

    if(index!==visibleRegion) {

      visibleRegion=index;const region=model.regions[index],stats=model.bookStats(region.book);

      $('saga-book-name').textContent=region.book.name;
      $('saga-book-name').classList.toggle('wisdom-book', !!region.book.wisdom);

      $('saga-book-stars').textContent=`${stats.stars} / ${region.book.count*3}`;

      $('saga-book-number').textContent=`Libro ${region.bookIndex+1} de ${model.books.length}`;

      $('saga-book-progress').value=stats.completed;

      $('saga-book-progress').max=region.book.count;

      $('saga-book-progress').setAttribute('aria-label',`${region.book.name}: ${stats.completed} de ${region.book.count} niveles superados`);


    }

    const visiting=model.regionFor(model.current()).bookIndex!==model.activeBook;
    $('saga-locate').classList.toggle('is-away',visiting||Math.abs(model.point(model.current()).y-scroll.scrollTop-scroll.clientHeight*.55)>scroll.clientHeight*.65);
    $('saga-book-mode').textContent=model.books[model.activeBook].start>model.current()?'VISTA PREVIA':'EL CAMINO';
    $('saga-previous-book').disabled=model.activeBook===0||transitioning;
    $('saga-next-book').disabled=model.activeBook===model.books.length-1||transitioning;
    $('saga-open-atlas').disabled=transitioning;
    $('saga-locate').disabled=transitioning;
    $('saga-previous-book').title=model.activeBook?`Explorar ${model.books[model.activeBook-1].name}`:'Primer libro';
    $('saga-next-book').title=model.books[model.activeBook+1]?`Explorar ${model.books[model.activeBook+1].name}`:'Último libro';
    gateState();

  }

  function scheduleRender(){if(!raf)raf=requestAnimationFrame(render);}

  function jump(level,smooth=false) {

    stopTravel();const targetBook=model.regionFor(level).bookIndex;

    const changedBook=targetBook!==model.activeBook;
    if(changedBook){model.activate(targetBook);visibleRegion=-1;}

    const point=model.point(level);

    const top=Math.max(0,Math.min(model.height-scroll.clientHeight,point.y-scroll.clientHeight*.62));

    const distance=Math.abs(top-scroll.scrollTop);

    // Short journeys can animate. Atlas jumps skip traversing hundreds of regions.

    const behavior=smooth&&!changedBook&&!reduced.matches&&distance<scroll.clientHeight*2.5?'smooth':'auto';

    if(changedBook)view.refresh(top,scroll.clientHeight);
    else if(behavior==='auto')view.render(top,scroll.clientHeight);

    scroll.scrollTo({top,behavior});render();

  }

  function updateCurrent() {

    const current=model.current(),region=model.regionFor(current),state=model.snapshot();

    $('saga-current-label').textContent=`${region.book.name} · Nivel ${current}`;

    $('saga-continue-text').textContent=state.loggedIn?(state.currentLevel>model.total?'Volver al último nivel':`Continuar · Nivel ${current}`):'Entrar para jugar';

    $('saga-continue').href=state.loggedIn?playUrl(current):'entrar';

    $('saga-locate').querySelector('img').src=`imgs/mobile/characters/${state.avatar}-portrait-v1.webp`;

  }

  const rest=!demo&&model.snapshot().loggedIn?window.Discipline.map(openLevel,()=>model.current()):null;
  const restLevel=Number(new URLSearchParams(location.search).get('descanso'));
  if(rest&&restLevel>0&&restLevel<=model.current())setTimeout(()=>openLevel(restLevel),350);

  function openLevel(level) {
    if(demo)return;
    guides?.dismiss();

    stopTravel();

    const region=model.regionFor(level),state=model.status(level),final=level===region.book.start+region.book.count-1;

    $('level-preview-title').textContent=`Nivel ${level}`;
    import(new URL('js/ribbon-title.js?v=1',document.baseURI)).then(({ribbonTitle})=>{if($('level-preview-title').textContent===`Nivel ${level}`)ribbonTitle($('level-preview-title'),`Nivel ${level}`);});

    $('level-preview-book').textContent=`${region.book.name}${final?' · Final del libro':''}`;

    $('level-preview-art').src=`imgs/mobile/icons/${final?'crown':'bible'}-v1.webp`;

    const score=model.stars(level),stars=$('level-preview-stars');stars.replaceChildren();stars.setAttribute('aria-label',`${score} de 3 estrellas`);
    for(let i=0;i<3;i++){const wrap=document.createElement('span');wrap.className='victory-star';wrap.style.setProperty('--fill',`${Math.max(0,Math.min(1,score-i))*100}%`);for(const cls of ['star-empty','star-fill']){const img=new Image();img.src='imgs/mobile/victory/star-v1.webp';img.alt='';img.className=cls;wrap.append(img);}stars.append(wrap);}
    preview.dataset.state=state;
    $('wisdom-preview').hidden = !region.book.wisdom?.[level];
    $('level-preview-record').textContent=state==='completed'?`Tu mejor marca · ${score.toLocaleString('es-CO')} / 3 estrellas`:state==='locked'?'Un paso más adelante':level===1?'Tu primer paso':'Tu próximo desafío';

    $('level-preview-description').textContent=state==='locked'?`Avanza desde tu nivel ${model.current()} para llegar hasta aquí.`:

      state==='completed'?(score===3?'¡Ya conquistaste las tres estrellas! Vuelve para repasar y disfrutar la historia.':'Tu historia continúa. Vuelve a jugar y descubre hasta dónde puedes llegar.'):

      level===1?'En el principio, Dios creó los cielos y la tierra. Descubre cómo comienza el relato de la creación.':
      final?'Un último paso en este libro. Responde las preguntas y continúa tu recorrido.':'Un nuevo paso por las Escrituras. Responde, aprende y sigue el camino.';

    $('level-preview-rewards').hidden=state==='locked';
    $('level-preview-rewards').textContent=state==='completed'?'Repetir conserva tu mejor marca. Los premios dependen del resultado.':'Responde y descubre tus estrellas, puntos, experiencia y sabiduría.';

    const link=$('level-preview-play');link.hidden=state==='locked';

    link.href=model.snapshot().loggedIn?playUrl(level):'entrar';

    link.textContent=!model.snapshot().loggedIn?'Entrar para jugar':state==='completed'?'Volver a jugar':'¡Comenzar!';

    preview.showModal();
    rest?.(level);
    if(state!=='locked' && model.snapshot().loggedIn)document.dispatchEvent(new Event('adventure-preview'));

  }

  function buildAtlas() {

    const fragment=document.createDocumentFragment();

    model.books.forEach((book,index)=>{

      if(index===0||book.testament!==model.books[index-1].testament){

        const title=document.createElement('h3');title.textContent=book.testament==='nuevo'?'Nuevo Testamento':'Antiguo Testamento';fragment.append(title);

      }

      const button=document.createElement('button');button.type='button';button.className='saga-atlas-book';button.dataset.book=index;

      const accessible=book.start<=model.snapshot().currentLevel;

      if(!accessible)button.classList.add('is-unexplored');

      const badge=document.createElement('span');badge.className='saga-atlas-number';badge.textContent=String(index+1).padStart(2,'0');

      const label=document.createElement('span');const name=document.createElement('strong');name.textContent=book.name;
      const sub=document.createElement('small');sub.textContent=`Niveles ${book.start}–${book.start+book.count-1} · ${accessible?'Explorar':'Visitar el paisaje'}`;
      if (book.wisdom) {
        const count = Object.keys(book.wisdom).length;
        name.classList.add('wisdom-book');
        sub.append(document.createElement('br'), count + (count === 1 ? ' desafío' : ' desafíos'));
      }

      label.append(name,sub);const status=document.createElement('span');status.className='saga-atlas-stars';status.textContent=`${model.bookStats(book).stars} ★`;

      button.append(badge,label,status);

      button.addEventListener('click',()=>{
        atlas.close();
        const current=model.current();
        const target=model.regionFor(current).bookIndex===index?current:book.start;
        navigateTo(target);
      });

      fragment.append(button);

    });

    $('saga-atlas-books').replaceChildren(fragment);

  }

  function searchAtlas() {

    const normalize=text=>text.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();

    const term=normalize($('saga-book-search').value.trim());let found=0;

    $('saga-atlas-books').querySelectorAll('button').forEach(button=>{

      button.hidden=!normalize(model.books[Number(button.dataset.book)].name).includes(term);if(!button.hidden)found++;

    });

    $('saga-atlas-books').querySelectorAll('h3').forEach(h=>h.hidden=!!term);

    $('saga-search-empty').hidden=found>0;

  }

  function stopTravel() {

    if(travelFrame)cancelAnimationFrame(travelFrame);travelFrame=0;
    const gold=world.querySelector('.world-route-progress');
    if(gold)gold.style.removeProperty('stroke-dasharray');
    world.querySelector('.world-route-reflection')?.style.removeProperty('clip-path');

    travelToken?.remove();travelToken=null;world.classList.remove('is-traveling');

  }

  function celebratePending() {

    const event=getStorage('camino.saga.advance');

    if(!event)return false;

    removeStorage('camino.saga.advance');

    // Animation is cosmetic and must agree with the freshly read server save.

    if(event.userId!==model.snapshot().userId||Date.now()-event.at>600000||event.to!==event.from+1||event.to>model.total||event.to!==model.snapshot().currentLevel||model.stars(event.from)<=0)return false;

    if(model.regionFor(event.from).bookIndex!==model.regionFor(event.to).bookIndex){jump(event.from);scroll.scrollTop=0;render();announce('Libro completado. Tira hacia abajo para continuar.');return true;}
    if(reduced.matches){jump(event.to);announce(`¡Nivel ${event.to} desbloqueado!`);return true;}

    jump(event.from);

    const gold=world.querySelector('.world-route-progress');
    const previousRoute=SagaScenery.shape('path',{d:model.route(event.from)});
    const reflection=world.querySelector('.world-route-reflection');
    const previousLength=previousRoute.getTotalLength();
    const totalLength=gold.getTotalLength();
    gold.style.strokeDasharray=`${previousLength} ${totalLength}`;
    reflection.style.clipPath=`inset(${model.point(event.from).y}px 0 0)`;

    travelToken=document.createElement('div');travelToken.className='saga-travel-token';travelToken.append(SagaView.avatar(model.snapshot().avatar));world.append(travelToken);world.classList.add('is-traveling');

    let start;

    function frame(now) {

      if(!travelToken)return;

      if(!start)start=now;

      const t=Math.max(0,Math.min(1,(now-start-250)/1000)),e=t*t*(3-2*t);

      const distance=previousLength+(totalLength-previousLength)*e;
      const {x,y}=gold.getPointAtLength(distance);
      gold.style.strokeDasharray=`${distance} ${totalLength}`;
      reflection.style.clipPath=`inset(${y}px 0 0)`;
      travelToken.style.left=`${x/model.width*100}%`;travelToken.style.top=`${y}px`;

      scroll.scrollTop=Math.max(0,Math.min(model.height-scroll.clientHeight,y-scroll.clientHeight*.62));render();

      if(t<1)travelFrame=requestAnimationFrame(frame);

      else{stopTravel();announce(`¡Nivel ${event.to} desbloqueado!`);const node=world.querySelector(`[data-level="${event.to}"]`);node?.classList.add('just-unlocked');setTimeout(()=>node?.classList.remove('just-unlocked'),1800);}

    }

    travelFrame=requestAnimationFrame(frame);return true;

  }

  async function refreshProgress(force=false) {

    if(demo||campaign.opening||guides?.active||refreshing||(!force&&Date.now()-lastRefresh<15000))return;

    refreshing=true;lastRefresh=Date.now();

    try {

      const response=await fetch('php/api/get_journey_progress.php',{cache:'no-store',credentials:'same-origin'});

      if(!response.ok)throw new Error('progress');

      const next=await response.json();

      if(next.userId!==model.snapshot().userId){location.reload();return;}

      if(!Number.isFinite(next.currentLevel)||!next.progress)throw new Error('progress');

      const changed=JSON.stringify(next)!==JSON.stringify(model.snapshot());

      if(changed){model.update(next);view.refresh(scroll.scrollTop,scroll.clientHeight);visibleRegion=-1;updateCurrent();render();}

      if(!celebratePending()&&changed)announce('Tu progreso está actualizado.');

    }catch{announce('Sin conexión. Conservamos la última vista de tu progreso.');}

    finally{refreshing=false;}

  }

  const gate=document.createElement('button');gate.type='button';gate.className='world-book-gate';scroll.parentElement.append(gate);

  const curtain=document.createElement('div');
  curtain.className='saga-cloud-crossing';
  curtain.setAttribute('aria-hidden','true');
  for(let row=0;row<5;row++){
    const cloud=new Image(512,180);
    cloud.src='imgs/mobile/world/cloud-v2.webp';
    cloud.alt='';
    cloud.style.setProperty('--row',row);
    curtain.append(cloud);
  }
  scroll.parentElement.append(curtain);

  let pullStart=null,pull=0,transitioning=false;

  function gateState(){

    const next=model.books[model.activeBook+1];

    const open=Boolean(next);

    gate.hidden=scroll.scrollTop>45;

    gate.textContent=!next?'Último libro del Camino':isTestamentCrossing(next)
      ? (pull>=100?'Suelta para entrar':'Nuevo Testamento →')
      : (pull>=100?'Suelta para visitar ':'Visitar ')+next.name+' →';
    gate.title='Pulsa aquí o tira hacia abajo para explorar el siguiente libro';

    gate.setAttribute('aria-disabled',String(!open));return open;

  }

  const crossing=$('testament-crossing');
  let guideStage,starMusic;
  function ringBells(pitch){
    if(!settings.flags.sound)return;
    try{
      if(localStorage.getItem('soundEnabled')==='false')return;
      starMusic??=new AudioContext();
      if(starMusic.state==='suspended')starMusic.resume().catch(()=>{});
      const start=starMusic.currentTime;
      (pitch?[pitch]:[392,493.88,587.33,783.99,1174.66]).forEach((frequency,i)=>{
        const bell=starMusic.createOscillator(),gain=starMusic.createGain();
        const at=start+i*.135;
        bell.frequency.value=frequency;
        gain.gain.setValueAtTime(0,at);
        gain.gain.linearRampToValueAtTime(.045-i*.005,at+.024);
        gain.gain.exponentialRampToValueAtTime(.0001,at+1.45);
        bell.connect(gain).connect(starMusic.destination);
        bell.start(at);bell.stop(at+1.46);
      });
    }catch{/* Web Audio is optional. */}
  }
  function isTestamentCrossing(next){
    return (settings.flags.crossing||demo==='crossing') && model.books[model.activeBook].key==='malachi' && next?.key==='matthew';
  }

  function enterTestament(book){
    const preview=!demo&&book.start>model.current(),scene=settings.crossing;
    cinema.title($('testament-title'),scene.title);
    crossing.querySelector('.journey-play').textContent=preview?'Explorar Mateo':scene.button;
    $('testament-copy').textContent=scene.subtitle+(preview?' · Vista previa':'');
    crossing.querySelector('#testament-speech strong').textContent=preview?scene.previewGreeting:scene.greeting;
    crossing.querySelector('#testament-speech span').textContent=preview?scene.previewMessage:scene.message;
    crossing.returnValue='';
    crossing.showModal();
    guideStage=cinema.guide(crossing.querySelector('.testament-guide'),scene.actor,model.snapshot().loggedIn);
    return new Promise(resolve=>{
      crossing.onclose=()=>resolve(false);
      crossing.oncancel=crossing.onsubmit=event=>{
        event.preventDefault();
        const enter=event.submitter?.value==='enter';
        crossing.inert=true;
        crossing.oncancel=event=>event.preventDefault();
        if(enter){
          crossing.classList.add('is-opening');
          ringBells();
        }
        resolve(enter);
      };
    });
  }

  async function visitBook(index,level=model.books[index]?.start){
    if(transitioning||index<0||index>=model.books.length)return;

    if(demo&&demo!=='crossing')return;
    guides?.dismiss();
    transitioning=true;pull=0;scroll.style.translate='';

    scroll.inert=true;
    render();
    const settle=layer=>Promise.allSettled(layer.getAnimations({subtree:true}).map(animation=>animation.finished));
    let returnClouds;
    try{
      const returning=isTestamentCrossing(model.books[index]) && !await enterTestament(model.books[index]);
      if(returning && crossing.open){
        // A modal is in the top layer. Cover it as well as the map below it.
        returnClouds=curtain.cloneNode(true);
        crossing.append(returnClouds);
        returnClouds.classList.add('is-traveling');
        returnClouds.getBoundingClientRect();
        returnClouds.classList.add('is-covered');
      }
      curtain.classList.add('is-traveling');
      curtain.classList.add('is-covered');
      await Promise.all([settle(curtain),returnClouds && settle(returnClouds)]);
      if(demo==='crossing'){cinema.adminReturn();return;}
      if(!returning){
        jump(level);
        await Promise.race([Promise.allSettled(Array.from(world.querySelectorAll('.world-landscape-strip'),img=>img.decode())),new Promise(r=>setTimeout(r,2500))]);
      }
      if(crossing.open){
        if(!reduced.matches && crossing.animate){
          const fade=crossing.animate([{opacity:1},{opacity:0}],{duration:370,easing:'ease-in',fill:'forwards'});
          await fade.finished.catch(()=>{});
          fade.cancel();
        }
        crossing.close();
      }
      curtain.classList.remove('is-covered');
      await settle(curtain);
    }finally{
      returnClouds?.remove();

      guideStage?.destroy();
      guideStage=null;
      if(crossing.open)crossing.close();
      crossing.onclose=crossing.onsubmit=crossing.oncancel=null;
      crossing.inert=false;
      crossing.classList.remove('is-opening');
      curtain.classList.remove('is-traveling','is-covered');
      scroll.inert=false;
      transitioning=false;
      render();
    }

  }

  const nextBook=()=>visitBook(model.activeBook+1);
  gate.addEventListener('click',()=>{if(gateState())nextBook();});
  $('saga-previous-book').addEventListener('click',()=>visitBook(model.activeBook-1));
  $('saga-next-book').addEventListener('click',nextBook);

  scroll.addEventListener('touchstart',event=>{pullStart=scroll.scrollTop<=1&&event.touches.length===1?event.touches[0].clientY:null;pull=0;},{passive:true});

  scroll.addEventListener('touchmove',event=>{

    if(pullStart===null||transitioning)return;

    const delta=event.touches[0].clientY-pullStart;

    if(delta<=0)return;

    event.preventDefault();pull=Math.min(150,delta);scroll.style.translate=`0 ${pull*.35}px`;gateState();

  },{passive:false});

  function release(cancel=false){const ready=!cancel&&pull>=100;pullStart=null;pull=0;scroll.style.translate='';if(ready)nextBook();else gateState();}

  scroll.addEventListener('touchend',()=>release(),{passive:true});scroll.addEventListener('touchcancel',()=>release(true),{passive:true});

  scroll.addEventListener('scroll',gateState,{passive:true});

  scroll.addEventListener('scroll',scheduleRender,{passive:true});

  scroll.addEventListener('pointerdown',()=>{stopTravel();$('saga-scroll-hint').classList.add('is-dismissed');},{passive:true});

  scroll.addEventListener('wheel',stopTravel,{passive:true});

  async function navigateTo(level){
    if(transitioning)return;
    const bookIndex=model.regionFor(level).bookIndex;
    if(bookIndex!==model.activeBook)await visitBook(bookIndex,level);
    else jump(level,true);
  }
  world.addEventListener('saga-focus-level',async event=>{await navigateTo(event.detail);world.querySelector(`[data-level="${event.detail}"]`)?.focus({preventScroll:true});});

  $('saga-locate').addEventListener('click',()=>navigateTo(model.current()));

  $('saga-open-atlas').addEventListener('click',()=>{stopTravel();buildAtlas();$('saga-book-search').value='';searchAtlas();atlas.showModal();});

  $('saga-book-search').addEventListener('input',searchAtlas);

  for(const dialog of [preview,atlas]) {

    dialog.querySelector('.journey-close').addEventListener('click',()=>dialog.close());

    dialog.addEventListener('click',event=>{if(event.target===dialog){const rect=dialog.getBoundingClientRect();if(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom)dialog.close();}});

  }

  let lastHeight=scroll.clientHeight,lastWidth=scroll.clientWidth;

  new ResizeObserver(()=>{


    // Keep the book gate and the entrance pinned when mobile browser bars resize.
    const atGate=scroll.scrollTop<=1;
    const atEntrance=scroll.scrollTop+lastHeight>=model.height-1;
    let anchor=scroll.scrollTop+lastHeight*.5;
    if(lastWidth!==scroll.clientWidth){const ratio=anchor/model.height;lastWidth=scroll.clientWidth;model.resize(lastWidth);anchor=ratio*model.height;view.refresh(Math.max(0,anchor-scroll.clientHeight*.5),scroll.clientHeight);}
    lastHeight=scroll.clientHeight;

    scroll.scrollTop=guides?.active?guideTop(guides.level):atGate?0:atEntrance?model.height-lastHeight:
      Math.max(0,Math.min(model.height-lastHeight,anchor-lastHeight*.5));
    render();
    guides?.layout();

  }).observe(scroll);

  document.addEventListener('visibilitychange',()=>{document.body.classList.toggle('saga-paused',document.hidden);if(document.hidden)stopTravel();else refreshProgress();});

  window.addEventListener('pageshow',event=>{if(event.persisted){
    if(demo)cinema.adminReturn();
    else location.reload();
  }});

  window.addEventListener('focus',()=>refreshProgress());

  window.addEventListener('online',()=>refreshProgress(true));

  window.addEventListener('pagehide',stopTravel);

  reduced.addEventListener('change',()=>{if(reduced.matches)stopTravel();});

  updateCurrent();
  function guideTop(level){
    return model.point(level).y-scroll.clientHeight*(innerHeight<=510 ? .35 : .46);
  }
  const guides=campaign.guides.length?PeregrinoGuide.queue({
    world,scroll,
    busy:()=>campaign.opening||transitioning||Boolean(travelToken)||preview.open||atlas.open||
      document.body.classList.contains('game-hud-panel-open')||Boolean(world.querySelector('.just-unlocked')),
    center(level){
      const point=model.point(level);
      if(model.activeBook!==point.region.bookIndex)jump(level);
      const top=guideTop(level);
      scroll.scrollTo({top,behavior:reduced.matches?'auto':'smooth'});
      render();
    },
    play(level){
      if(!demo&&model.snapshot().loggedIn&&model.status(level)!=='locked')openLevel(level);
    }
  }):null;
  if(demo){
    document.querySelectorAll('.game-shared-top,.game-shared-bottom,.saga-header,.saga-footer,.saga-locate,.world-book-gate').forEach(el=>el.inert=true);
  }
  const malachi=(campaign.playCrossing||demo==='crossing'||(!demo&&location.hash==='#malaquias'))&&model.books.find(book=>book.key==='malachi');
  if(campaign.opening){
    jump(1);
    cinema.opening({loggedIn:model.snapshot().loggedIn,curtain,chime:ringBells,onMap:()=>{
      campaign.opening=false;
      jump(1);guides?.pump();
    }});
  }else if(malachi){
    jump(malachi.start+malachi.count-1);
    scroll.scrollTop=0;
    if(demo||campaign.playCrossing)nextBook();
  }else{
    jump(demo&&campaign.guides.length?campaign.guides[0].level:model.current());
    if(!demo&&!campaign.rehearsal)celebratePending();
    guides?.pump();
  }
  gateState();

  if(!demo&&!campaign.rehearsal&&model.snapshot().loggedIn)
    window.Stories?.map(world,scroll,model,()=>campaign.opening||guides?.active||transitioning||travelToken||preview.open||atlas.open||document.body.classList.contains('game-hud-panel-open'));

  // Small diagnostics support performance checks without exposing player state globally.

  world.dataset.totalLevels=model.total;world.dataset.totalRegions=model.regions.length;

})();

