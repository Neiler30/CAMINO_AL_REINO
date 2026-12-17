/* Campaign Cinematic System. A scene only owns its guide, copy and presentation.
   Navigation and the real level nodes stay in the Saga controller. */
window.CampaignCinematics=(()=>{
  'use strict';
  const data=JSON.parse(document.getElementById('campaign-data').textContent);
  const {settings,preview}=data, reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const base=new URL('.',document.currentScript.src);
  const adminReturn=()=>location.replace(['first_level','first_wisdom_challenge'].includes(preview)?'admin/guides.php':'admin/cinematics.php#pruebas');
  const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));
  const settle=el=>Promise.allSettled(el.getAnimations({subtree:true}).map(a=>a.finished));


  async function record(cue,status,step=0){
    if(preview||!data.token)return;
    const payload={cue,status,step,generation:data.states[cue]?.generation||0};
    const response=await fetch('php/api/campaign.php',{
      method:'POST',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF-Token':data.token},
      body:JSON.stringify(payload),signal:AbortSignal.timeout?.(6000)
    });
    if(!response.ok)throw new Error('save');
    const {state}=await response.json();
    if(state.status&&state.generation===payload.generation)data.states[cue]=state;
  }

  function guide(element,actor,loggedIn,frameArt){
    let stage,disposed=false,pose='welcome';
    const poster=element.querySelector('img'),canvas=element.querySelector('canvas');
    poster.alt=actor.name;poster.src=actor.poster;poster.hidden=false;canvas.hidden=true;
    function react(next){
      pose=next;
      if(reduced.matches)return;
      if(stage?.character){
        // Cue existing greeting, glance, blink and gesture frames, then resume idle.
        const frames=actor.id==='peregrina'
          ?{welcome:0,look:3,think:5,cheer:4,hero:4,smile:1}
          :{welcome:4,look:3,think:1,cheer:5,hero:6,smile:0};
        const first=frames[pose]??0;
        stage.start=performance.now()-stage.character.times.slice(0,first).reduce((n,t)=>n+t,0)-100;
      }
      if(next!=='welcome')element.animate?.([{translate:'0 0'},{translate:'0 -5px'},{translate:'0 0'}],{duration:390,easing:'ease-out'});
    }
    if(loggedIn&&!reduced.matches&&!navigator.connection?.saveData){
      import(new URL('../characters/idle.js?v=5',base)).then(async ({IdleStage})=>{
        if(disposed)return;
        stage=new IdleStage(element,{frameArt});
        await stage.select(actor.id);
        if(!disposed){stage.setActive(true);react(pose);}
      }).catch(()=>{poster.hidden=false;canvas.hidden=true;});
    }
    return {react,destroy(){disposed=true;stage?.destroy();}};
  }

  function title(element,text){
    const words=text.trim().split(/\s+/);
    element.replaceChildren();
    if(words.length>1){
      const first=document.createElement('span');
      first.textContent=words.slice(0,-1).join(' ');
      element.append(first,' ');
    }
    element.append(words.at(-1));
    element.style.fontSize=Math.min(13.5,132/Math.max(words.at(-1).length,(element.firstElementChild?.textContent.length||0)*.82))+'cqw';
  }

  function heading(root,scene,phase){
    if(root.dataset.heading===phase)return;
    const welcome=phase==='welcome';
    const previouslyWelcome=root.dataset.heading==='welcome';
    if(!root.dataset.heading||previouslyWelcome!==welcome){
      title(root.querySelector('#creation-title'),welcome?scene.welcome:scene.title);
    }
    root.dataset.heading=phase;
    const subtitle=root.querySelector('#creation-subtitle');
    subtitle.hidden=phase!=='genesis';
    subtitle.textContent=subtitle.hidden?'':scene.subtitle;
  }
  const initialHeading=item=>['bienvenida','comienzo'].includes(item.id)?'welcome':'genesis';

  function narrative({root,scene,loggedIn,start,onStep,onFinish,onSound}){
    const bubble=root.querySelector('.creation-dialogue'),line=root.querySelector('.creation-text');
    const speaker=root.querySelector('.creation-speaker'),reader=root.querySelector('[role=status]');
    const next=root.querySelector('.creation-next'),skip=root.querySelector('.creation-skip');
    const error=root.querySelector('.creation-error');
    const marks=root.querySelector('.creation-steps');
    const dots=scene.lines.map(()=>document.createElement('i'));
    marks.replaceChildren(...dots);
    let index=start,closing=false,cast,actor,complete=false;
    const badge=root.querySelector('.creation-emblem');
    const measure=document.createElement('span');
    measure.className='creation-measure';measure.setAttribute('aria-hidden','true');
    bubble.append(measure);
    const resize=new ResizeObserver(()=>{
      root.querySelector('.creation-cast').style.setProperty('--paper',bubble.offsetHeight+'px');
    });
    resize.observe(bubble);
    const icons={book:'icons/bible-v1.webp',star:'victory/star-v1.webp',wisdom:'icons/wisdom-bolt-v1.svg',gift:'icons/gift-v1.webp',friend:'icons/profile-v1.webp',finale:'icons/home-logo-v1.webp'};
    const image=new Image();image.alt='';badge.append(image);
    function clearMoment(){
      badge.hidden=true;root.classList.remove('dawn-finale','dawn-bright');
      heading(root,scene,initialHeading(scene.lines[index]));
    }
    function moment(event){
      if(event==='dawn'){root.classList.add('dawn-bright');return;}
      if(event==='testament'||event==='genesis'){heading(root,scene,event);return;}
      if(!icons[event]){cast.react(event);return;}
      if(event==='finale'){
        cast.react('hero');root.classList.add('dawn-finale');onSound?.(880);
        next.textContent=scene.button;
      }else onSound?.(event==='star'?988:740);
      badge.dataset.art=event;image.src='imgs/mobile/'+icons[event];badge.hidden=false;
      if(!reduced.matches)badge.animate([{opacity:0,scale:.62},{opacity:1,scale:1.09,offset:.7},{scale:1}],{duration:400});
    }
    function setText(text){if(line.textContent!==text)line.textContent=text;}
    // A manual reveal is not an audio end. Only the actual end (or a full
    // reading interval with no voice) can advance the sequence unattended.
    let autoTimer,deadline,remaining=0;
    function cancelAdvance(){
      clearTimeout(autoTimer);remaining=0;
    }
    function arm(ms){
      cancelAdvance();remaining=ms;
      if(document.hidden||closing)return;
      deadline=performance.now()+ms;
      autoTimer=setTimeout(()=>{remaining=0;advance();},ms);
    }
    function visibility(){
      if(!remaining)return;
      if(document.hidden){
        clearTimeout(autoTimer);remaining=Math.max(100,deadline-performance.now());
      }else arm(remaining);
    }
    document.addEventListener('visibilitychange',visibility);
    function ready(reason){
      complete=true;
      bubble.classList.add('is-ready');
      if(!reason)return;
      const item=scene.lines[index],last=index===scene.lines.length-1;
      // Reading mode shows the entire line at once, without audio cues.
      if(item.id==='comienzo')heading(root,scene,'genesis');
      if(item.end==='auto'){
        const reading=item.track?.duration*1000||Math.max(5000,item.text.split(/\s+/).length*405);
        arm((reason==='ended'?0:reading)+(last?2150:820));
      }
      if(index===scene.lines.length-1){
        next.textContent=scene.button;
        if(!root.classList.contains('dawn-finale')&&scene.lines[index].id==='aventura'){
          root.classList.add('dawn-finale');
          image.src='imgs/mobile/'+icons.finale;badge.hidden=false;badge.dataset.art='finale';
        }
      }
    }
    const voice=CharacterVoice.create({root,settings,scene,onEvent:moment,onText:setText,onReady:ready,
      onReplay(){cancelAdvance();complete=false;clearMoment();setText('');bubble.classList.remove('is-ready');cast.react(scene.lines[index].pose);}
    });
    skip.hidden=!settings.flags.skip&&!preview;
    function speak(){
      const item=scene.lines[index],who=item.actor||scene.actor;
      if(actor!==who.id){
        cast?.destroy();actor=who.id;
        cast=guide(root.querySelector('.creation-guide'),who,loggedIn,voice.frameArt);
        speaker.textContent=who.name;
      }
      clearMoment();
      root.dataset.scene=item.id;
      root.dataset.expression=item.expression;
      measure.textContent=item.text;
      cast.react(item.pose);
      complete=false;setText('');bubble.classList.remove('is-ready');
      next.textContent=index===scene.lines.length-1?scene.button:'Siguiente ›';
      root.classList.toggle('creation-last',index===scene.lines.length-1);
      dots.forEach((dot,i)=>dot.className=i===index?'active':i<index?'read':'');
      reader.textContent=who.name+'. '+item.text;
      onStep(index);
      if(!reduced.matches&&index!==start)bubble.animate?.([{opacity:.3,translate:'0 5px'},{opacity:1,translate:'0 0'}],{duration:190});
      voice.load(item,scene.lines[index+1],!index&&index===start&&!reduced.matches?1050:0);
    }
    async function finish(skipped){
      if(closing)return;
      cancelAdvance();document.removeEventListener('visibilitychange',visibility);
      closing=true;resize.disconnect();voice.destroy();cast.destroy();root.inert=true;error.hidden=true;
      try{
        await onFinish(skipped,index);
      }catch{
        closing=false;root.inert=false;error.hidden=false;
        error.textContent='No se pudo guardar. Comprueba tu conexión y vuelve a tocar el botón.';
      }
    }
    function advance(){
      if(closing)return;
      cancelAdvance();
      if(index+1===scene.lines.length){finish(false);return;}
      index++;onSound?.(scene.lines[index].sound);speak();
    }
    bubble.onclick=()=>{if(complete)advance();else{voice.reveal();ready();}};
    next.onclick=advance;
    skip.onclick=()=>finish(true);
    root.oncancel=event=>{event.preventDefault();if(!skip.hidden)finish(true);};
    speak();
  }

  function opening({loggedIn,curtain,onMap,chime}){
    const root=document.getElementById('campaign-opening'),scene=settings.opening;
    root.querySelector('.creation-kicker').textContent=scene.eyebrow;
    const start=preview?0:Math.min(data.states.opening?.step||0,scene.lines.length-1);
    heading(root,scene,initialHeading(scene.lines[start]));
    if(start)root.classList.add('resuming');
    if(!reduced.matches&&!navigator.connection?.saveData){
      for(let i=0;i<10;i++){
        const mote=document.createElement('i');
        mote.style.cssText='left:'+((i*37+7)%98)+'%;top:'+(41+i*4)+'%;animation-delay:-'+(i*.69)+'s';
        root.querySelector('.creation-motes').append(mote);
      }
    }
    root.showModal();
    document.body.classList.remove('campaign-arrival');
    narrative({root,scene,loggedIn,start,
      onStep:index=>record('opening','in_progress',index).catch(()=>{}),
      onSound:chime,
      async onFinish(skipped,index){
        await record('opening',skipped?'skipped':'completed',index);
        if(!skipped)chime();
        const cover=curtain.cloneNode(true);
        root.append(cover);
        cover.classList.add('is-traveling');
        cover.getBoundingClientRect();
        cover.classList.add('is-covered');
        await settle(cover);
        if(preview==='opening'||preview==='voice'||(preview&&skipped)){adminReturn();return;}
        curtain.classList.add('is-traveling','is-covered');
        curtain.getBoundingClientRect();
        onMap(skipped);
        await Promise.race([Promise.allSettled([...document.querySelectorAll('.world-landscape-strip')].map(img=>img.decode())),wait(1200)]);
        root.close();
        if(!data.guides.length)audio.playMusic('fondo');
        cover.remove();
        curtain.classList.remove('is-covered');
        await settle(curtain);
        curtain.classList.remove('is-traveling');
      }
    });
  }

  return {data,guide,title,narrative,opening,record,adminReturn};
})();
