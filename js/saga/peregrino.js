/* Peregrino Guide System. Scene layout always follows a mounted Saga node. */
window.PeregrinoGuide=(()=>{
  'use strict';
  const cinema=window.CampaignCinematics;
  const {settings,preview}=cinema.data;
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const clamp=(v,min,max)=>Math.min(max,Math.max(min,v));

  function mount(item,{world,scroll,play,finish}){
    const root=document.getElementById('peregrino-template').content.firstElementChild.cloneNode(true);
    const get=sel=>root.querySelector(sel);
    const person=get('.pg-actor'),staff=get('.pg-staff'),label=get('.pg-label');
    const bubble=get('.creation-dialogue'),dismiss=get('.pg-dismiss'),reader=get('.pg-reader');
    const line=get('.creation-text'),pages=get('.pg-pages'),panel=get('.pg-panel');
    const events=new AbortController(),options={signal:events.signal};
    const locator='.saga-node[data-level="'+item.level+'"]';
    let node,focus,disposed=false,marked=false,layoutFrame=0,pointing=false,readTimer,readAt=0;
    let userScrollUntil=0;
    let page=0,fullPage=false,reading=false,ended=false,cast,voice;
    const offsets=item.pages.map((_,i)=>item.pages.slice(0,i).join(' ').length+(i?1:0));
    const dots=item.pages.map(()=>document.createElement('i'));
    pages.append(...dots);
    root.dataset.guide=item.id;
    root.dataset.actor=item.actor.id;
    root.setAttribute('aria-label','Guía de '+item.actor.name);
    const grip=item.actor.id==='peregrina'?[265,198]:[258,218];
    staff.style.left=grip[0]/320*100+'%';
    staff.style.top=grip[1]/440*100+'%';
    root.dataset.staff=item.staff;
    root.dataset.effect=item.effect;
    label.textContent=item.badge;
    get('.creation-speaker').textContent=item.actor.name;
    for(let i=0;i<9;i++){
      const fleck=document.createElement('i');
      fleck.style.setProperty('--angle',i*40+'deg');fleck.style.animationDelay=-i*.31+'s';
      get('.pg-ring').append(fleck);
    }
    document.body.append(root);
    document.body.classList.add('campaign-teaching');
    // A transient connection loss must not erase a completed or skipped cue.
    const save=async status=>{
      try{await cinema.record(item.stateKey,status);}
      catch{
        if(status==='in_progress')return;
        const retry=()=>cinema.record(item.stateKey,status).catch(()=>{});
        if(navigator.onLine)setTimeout(retry,1200);
        else window.addEventListener('online',retry,{once:true});
      }
    };
    function point(){
      if(pointing)return;
      pointing=true;root.classList.add('is-pointing');node?.classList.add('pg-lit');
      cast?.react('look');
    }
    function layout(){
      layoutFrame=0;
      if(disposed)return;
      const next=world.querySelector(locator);
      const exploring=!preview&&performance.now()<userScrollUntil;
      if(!next){
        if(exploring)close('skipped');
        return;
      }
      if(node!==next){
        node=next;focus=node.querySelector(item.target)||node;
        node.classList.add('pg-target');node.classList.toggle('pg-lit',pointing);
        node.focus({preventScroll:true});
      }
      const box=scroll.getBoundingClientRect();
      root.style.left=box.left+'px';root.style.width=box.width+'px';
      const rect=focus.getBoundingClientRect(),book=node.getBoundingClientRect();
      const x=rect.left+rect.width/2-box.left,y=rect.top+rect.height/2;
      const cx=book.left+book.width/2-box.left,cy=book.top+book.height/2;
      if(exploring&&(cy<box.top-18||cy>Math.min(box.bottom+18,panel.getBoundingClientRect().top-40))){close('skipped');return;}
      const right=x<box.width*.43;
      root.classList.toggle('pg-right',right);
      root.style.setProperty('--cx',cx+'px');root.style.setProperty('--cy',cy+'px');
      root.style.setProperty('--x',x+'px');root.style.setProperty('--y',y+'px');
      root.style.setProperty('--radius',clamp(Math.max(book.width,book.height)*.82,57,82)+'px');
      const panelTop=panel.getBoundingClientRect().top;
      const compact=root.clientHeight<=510;
      const width=Math.min(box.width*.47,root.clientHeight*(compact ? .38 : .255));
      person.style.width=width+'px';
      const handY=Math.min(panelTop-26,Math.max(y+width*.59,panelTop-width*.36));
      person.style.top=(handY-width*grip[1]/320)+'px';
      const handX=width*grip[0]/320-(compact?0:box.width*.03);
      const dx=(right?box.width-x:x)-handX,dy=handY-y;
      const reach=Math.max(35,Math.hypot(dx,dy)-(item.effect==='wisdom'?17:31));
      const angle=Math.atan2(dx,dy)*180/Math.PI;
      staff.style.setProperty('--aim',angle+'deg');
      staff.style.setProperty('--reach',reach+'px');
      label.style.left=clamp(cx,label.offsetWidth/2+6,box.width-label.offsetWidth/2-6)+'px';
      label.style.top=(Math.max(box.top+4,cy-59-label.offsetHeight))+'px';
    }
    function schedule(){if(!layoutFrame)layoutFrame=requestAnimationFrame(layout);}
    const observer=new ResizeObserver(schedule);
    observer.observe(scroll);observer.observe(panel);observer.observe(root);
    for(const type of ['wheel','touchmove']){
      scroll.addEventListener(type,()=>{userScrollUntil=performance.now()+1200;},{...options,passive:true});
    }
    scroll.addEventListener('scroll',schedule,{...options,passive:true});
    window.addEventListener('resize',()=>{userScrollUntil=0;schedule();},options);
    window.visualViewport?.addEventListener('resize',schedule,options);
    function close(status){
      if(disposed)return;
      disposed=true;events.abort();observer.disconnect();clearTimeout(readTimer);
      cancelAnimationFrame(layoutFrame);cast?.destroy();voice?.destroy();
      if(!marked)save(status);
      node?.classList.remove('pg-target','pg-lit');
      document.body.classList.remove('campaign-teaching');
      root.classList.add('pg-leaving');root.inert=true;
      if(reduced.matches)root.remove();else setTimeout(()=>root.remove(),260);
      finish(status);
    }
    function showPage(index,text){
      if(index!==page){
        page=index;fullPage=false;
        if(!reduced.matches)line.animate([{opacity:.2,translate:'0 3px'},{opacity:1,translate:'0 0'}],{duration:180});
      }
      const value=fullPage?item.pages[page]:text;
      if(line.textContent!==value)line.textContent=value;
      if(reader.textContent!==item.pages[page]){
        reader.textContent=item.pages[page];
        dots.forEach((dot,i)=>dot.classList.toggle('current',i===page));
      }
    }
    function complete(){
      reading=false;ended=true;point();dismiss.textContent='Cerrar';
      showPage(item.pages.length-1,item.pages.at(-1));
      if(!marked){marked=true;save('completed');}
      clearTimeout(readTimer);
      readTimer=setTimeout(()=>close('completed'),1200);
    }
    function readPage(index){
      clearTimeout(readTimer);
      if(index>=item.pages.length){complete();return;}
      reading=true;showPage(index,item.pages[index]);
      if(index>=item.pointPage)point();
      readAt=performance.now()+Math.max(2850,item.pages[index].split(' ').length*420);
      readTimer=setTimeout(()=>readPage(index+1),readAt-performance.now());
    }
    function reset(){
      clearTimeout(readTimer);reading=ended=fullPage=pointing=false;
      dismiss.textContent='Omitir';root.classList.remove('is-pointing');
      node?.classList.remove('pg-lit');showPage(0,'');cast?.react(item.pose);
    }
    function select(event){
      if(!event.target.closest(locator))return;
      event.preventDefault();event.stopImmediatePropagation();
      close('completed');
      if(!preview&&item.action==='open_level')play(item.level);
    }
    world.addEventListener('click',select,{...options,capture:true});
    dismiss.onclick=()=>close(ended?'completed':'skipped');
    bubble.onclick=()=>{
      if(reading){readPage(page+1);return;}
      if(ended){close('completed');return;}
      fullPage=true;line.textContent=item.pages[page];
    };
    document.addEventListener('keydown',e=>{
      if(e.key==='Escape'){e.preventDefault();close(ended?'completed':'skipped');}
      if(e.key==='Tab'&&node){
        const targets=[node,...root.querySelectorAll('button')].filter(b=>!b.disabled&&b.getClientRects().length);
        const index=targets.indexOf(document.activeElement);
        e.preventDefault();targets[(index+(e.shiftKey?-1:1)+targets.length)%targets.length]?.focus({preventScroll:true});
      }
    },options);
    document.addEventListener('visibilitychange',()=>{
      if(!reading)return;
      clearTimeout(readTimer);if(!document.hidden)readPage(page);
    },options);
    // Let the map observer lay out the full-height view before measuring the node.
    schedule();
    if(disposed)return;
    audio.music.fondo.pause();
    const scene={actor:item.actor,music:'sonidos/fondo.mp3'};
    voice=CharacterVoice.create({root,settings:{...settings,flags:{...settings.flags,voice:settings.guides.voice}},scene,
      onReplay:reset,
      onText(text,t){
        if(t===undefined)return;
        let index=0;
        while(index+1<offsets.length&&text.length>offsets[index+1])index++;
        showPage(index,text.slice(offsets[index]));
      },
      onEvent:event=>event==='point'?point():cast.react(event),
      onReady:reason=>{
        if(reason==='ended'){complete();return;}
        const start=page;reset();readPage(start);
      }
    });
    cast=cinema.guide(get('.pg-sprite'),item.actor,true,voice.frameArt);
    cast.react(item.pose);
    save('in_progress');
    voice.load(item,null,reduced.matches?0:720);
    return {close,schedule,level:item.level};
  }

  function queue({world,scroll,busy,center,play}){
    const items=[...cinema.data.guides];
    let running=null,timer,centered=false;
    function pump(){
      clearTimeout(timer);
      if(!items.length||running)return;
      if(busy()||document.hidden||document.querySelector('dialog[open],.saga-cloud-crossing.is-traveling,.saga-world.is-traveling')){
        timer=setTimeout(pump,150);return;
      }
      if(!centered){
        centered=true;center(items[0].level);
        timer=setTimeout(pump,reduced.matches?30:560);return;
      }
      const item=items.shift();centered=false;
      running=mount(item,{world,scroll,play,finish(){
        running=null;
        if(preview){cinema.adminReturn();return;}
        if(items.length)timer=setTimeout(pump,450);
        else if(audio.music.fondo.paused)audio.playMusic('fondo');
      }});
    }
    return {pump,get active(){return Boolean(running);},get level(){return running?.level;},layout(){running?.schedule();},
      dismiss(){clearTimeout(timer);items.length=0;running?.close('skipped');}};
  }
  return {queue};
})();
