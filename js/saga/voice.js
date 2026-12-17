/* Character Voice & Dialogue System · all timestamps use decoded audio seconds. */
window.CharacterVoice=(()=>{
  'use strict';
  // Mouth centres, head tilt and size on the eight original 320 x 440 frames.
  const mouths={
    peregrino:[[159,132,0,1],[160,126,0,.97],[159,133,0,1],[170,131,-.3,1],
      [169,130,-.03,.98],[165,131,-.02,.99],[163,132,-.01,1],[159,133,0,1]],
    peregrina:[[147,126,0,.91],[147,117,0,.92],[147,128,.04,.92],[160,122,-.22,.91],
      [146,118,-.22,.91],[174,138,.21,.9],[147,126,0,.91],[147,126,0,.91]]
  };
  function pilgrimFace(faces){
    const tile=document.createElement('canvas');
    tile.width=320;tile.height=440;
    const pen=tile.getContext('2d');
    let last='';
    return (atlas,index,level)=>{
      if(level>=7)return null; // Original open smile.
      const gap=level<=1?0:level<5?5:10;
      const key=index+'-'+gap;
      if(key===last)return tile;
      last=key;
      pen.clearRect(0,0,320,440);
      pen.drawImage(atlas,index%4*320,Math.floor(index/4)*440,320,440,0,0,320,440);
      const [x,y,angle,scale]=faces[index];
      pen.save();pen.translate(x,y);pen.rotate(angle);pen.scale(scale,scale);
      const skin=pen.createRadialGradient(0,6,13,0,6,28);
      skin.addColorStop(0,'#ffbe81');skin.addColorStop(.65,'#ffbc7e');skin.addColorStop(1,'#ffbd7f00');
      pen.beginPath();pen.moveTo(-26,-8);pen.quadraticCurveTo(0,-3,26,-8);pen.lineTo(27,19);pen.lineTo(-27,19);pen.closePath();
      pen.fillStyle=skin;pen.fill();
      pen.strokeStyle='#64210e';pen.lineWidth=2.5;pen.lineCap='round';
      pen.beginPath();pen.moveTo(-17,0);pen.quadraticCurveTo(0,9,17,0);
      if(gap){
        pen.quadraticCurveTo(0,9+gap*1.8,-17,0);pen.fillStyle='#541e1a';pen.fill();
        pen.stroke();pen.clip();
        pen.beginPath();pen.moveTo(-15,1);pen.quadraticCurveTo(0,6,15,1);
        pen.quadraticCurveTo(0,12,-15,1);pen.fillStyle='#fff8e6';pen.fill();
        pen.fillStyle='#ee805c';pen.beginPath();pen.ellipse(0,14,9,4,0,0,Math.PI*2);pen.fill();
      }else pen.stroke();
      pen.restore();return tile;
    };
  }

  // The phrase boundaries are authored against the recording. Word onsets inside
  // a phrase are interpolated by length. No text clock runs independently.
  function captions(item){
    const words=item.text.split(' '),marks=[];
    let n=0;
    for(const [start,end,count] of item.track.segments){
      const group=words.slice(n,n+count),length=group.join(' ').length+1;
      let offset=0;
      for(const word of group){
        marks.push(start+offset/length*(end-start));
        n++;offset+=word.length+1;
      }
    }
    return seconds=>{
      const stop=marks.findIndex(t=>t>seconds);
      return words.slice(0,stop<0?words.length:stop).join(' ');
    };
  }

  function create({root,settings,scene,onEvent,onText,onReady,onReplay}){
    const controls=root.querySelector('.voice-controls'),play=controls.querySelector('.voice-play');
    const mute=controls.querySelector('.voice-mute'),repeat=controls.querySelector('.voice-repeat');
    const events=new AbortController(),cache=new Map(),signal=events.signal;
    const Ctx=window.AudioContext||window.webkitAudioContext;
    const sound=audio.isSoundEnabled;
    const enabled=Boolean(Ctx&&settings.flags.voice&&sound&&settings.mix.voice);
    let muted=localStorage.getItem('camino.voiceMuted')==='true';
    let ctx,music,bed,voice,source,track,item,offset=0,began=0,level=0,clock,stamp=0,timer;
    let state='',nextEvent=0,read,manual=false,background=false,disposed=false,face;
    const playing=()=>state==='playing'&&ctx?.state==='running';
    const position=()=>playing()?Math.max(0,ctx.currentTime-began):offset;
    function status(next){
      state=next;root.dataset.voice=next;
      const live=next==='playing';
      const canListen=enabled&&track&&!muted;
      controls.hidden=!track||!enabled;
      mute.setAttribute('aria-pressed',String(muted));
      mute.title=muted?'Activar voz':'Silenciar voz';mute.setAttribute('aria-label',mute.title);
      play.hidden=!canListen||next==='ended'||next==='failed';
      repeat.hidden=!canListen;
      play.textContent=live?'Ⅱ Pausar':next==='paused'?'▶ Seguir':next==='loading'?'Cargando…':'▶ Escuchar';
      play.disabled=next==='loading';
      if(!live)level=0;
      duck(live);
    }
    function duck(talking){
      if(!bed||!ctx)return;
      const volume=settings.mix.music/100*(item.musicScale||1)*(talking ? .2 : 1);
      bed.gain.setTargetAtTime(Math.min(volume,1),ctx.currentTime,talking ? .055 : .38);
    }
    function init(){
      if(!Ctx||ctx||disposed)return;
      ctx=new Ctx();
      voice=ctx.createGain();voice.gain.value=settings.mix.voice/100;voice.connect(ctx.destination);
      if(audio.isMusicEnabled&&settings.mix.music&&scene.music){
        music=audio.music.nivel_genesis.cloneNode();
        music.src=scene.music;music.loop=true;
        bed=ctx.createGain();bed.gain.value=0;bed.connect(ctx.destination);
        ctx.createMediaElementSource(music).connect(bed);
      }
      ctx.onstatechange=()=>{
        if(disposed)return;
        if(ctx.state!=='running'&&state==='playing'){
          offset=Math.max(0,ctx.currentTime-began);stop();status('paused');
        }
      };
    }
    function unlock(){
      if(!ctx||disposed||document.hidden)return;
      if(ctx.state!=='running')ctx.resume().catch(()=>{});
      if(music?.paused)music.play().catch(()=>{});
    }
    function decode(clip){
      if(!cache.has(clip.src)){
        const controller=new AbortController();
        const cancel=()=>controller.abort();
        signal.addEventListener('abort',cancel,{once:true});
        const timeout=setTimeout(cancel,10000);
        const promise=fetch(clip.src,{signal:controller.signal})
          .then(r=>{if(!r.ok)throw Error('audio');return r.arrayBuffer();})
          .then(bytes=>ctx.decodeAudioData(bytes))
          .finally(()=>{clearTimeout(timeout);signal.removeEventListener('abort',cancel);});
        cache.set(clip.src,promise);
        promise.catch(()=>cache.delete(clip.src));
      }
      return cache.get(clip.src);
    }
    function stop(){
      stamp++;clearTimeout(timer);cancelAnimationFrame(clock);
      if(source){source.onended=null;source.stop();source.disconnect();source=null;}
      level=0;
    }
    function reveal(){manual=true;onText(item.text);}
    function fallback(reason){
      stop();status(reason);reveal();onReady(reason);
    }
    function tick(){
      if(!playing())return;
      const t=position();
      if(!manual)onText(read(t),t);
      level=Number(track.envelope[Math.floor(t*1000/track.stepMs)]||0);
      while(nextEvent<item.events.length&&item.events[nextEvent][0]<=t)onEvent(item.events[nextEvent++][1]);
      clock=requestAnimationFrame(tick);
    }
    async function start(reset=false){
      if(disposed||!enabled||!track||muted)return;
      stop();const ticket=stamp;
      if(reset){offset=0;nextEvent=0;manual=false;onReplay();}
      if(document.hidden){background=true;status('paused');return;}
      try{
        unlock();
        status('loading');
        const buffer=await decode(track);
        if(ticket!==stamp)return;
        // New recordings have no authored phoneme data. Follow the actual buffer clock.
        if(!track.segments.length){
          const words=item.text.split(' ').length;
          read=captions({...item,track:{segments:[[0,buffer.duration,words]]}});
          const samples=buffer.getChannelData(0),hop=Math.ceil(buffer.sampleRate*track.stepMs/1000);
          for(let i=0;i<samples.length;i+=hop){
            let peak=0;
            for(let j=i;j<Math.min(i+hop,samples.length);j+=8)peak=Math.max(peak,Math.abs(samples[j]));
            track.envelope[i/hop]=Math.min(9,Math.round(peak*24));
          }
        }
        if(ctx.state!=='running'){
          await Promise.race([ctx.resume(),new Promise(resolve=>setTimeout(resolve,260))]);
          if(ticket!==stamp)return;
          if(ctx.state!=='running'){fallback('blocked');return;}
        }
        source=ctx.createBufferSource();source.buffer=buffer;source.connect(voice);
        source.onended=()=>{
          if(ticket!==stamp)return;
          cancelAnimationFrame(clock);
          source.disconnect();source=null;offset=0;status('ended');reveal();onReady('ended');
        };
        began=ctx.currentTime-offset;
        source.start(0,offset);status('playing');tick();
      }catch{if(ticket===stamp)fallback('failed');}
    }
    function pause(){
      offset=position();stop();status('paused');
    }
    function load(line,next,delay){
      stop();item=line;track=item.track;offset=0;nextEvent=0;manual=false;background=false;
      try{
        if(enabled||audio.isMusicEnabled)init();
        if(ctx?.state==='running')unlock();
      }catch{fallback('failed');return;}
      if(!enabled||!track||muted){fallback('silent');return;}
      read=captions(line);
      for(const key of cache.keys())if(key!==track.src&&key!==next?.track?.src)cache.delete(key);
      status('loading');
      decode(track).then(()=>{
        if(!disposed&&!muted&&item===line&&next?.track&&!navigator.connection?.saveData)decode(next.track).catch(()=>{});
      }).catch(()=>{});
      if(delay)timer=setTimeout(()=>start(true),delay);
      else start(true);
    }
    play.onclick=()=>state==='playing'?pause():start(state!=='paused');
    repeat.onclick=()=>start(true);
    mute.onclick=()=>{
      muted=!muted;localStorage.setItem('camino.voiceMuted',String(muted));
      if(muted)fallback('silent');else start(true);
    };
    root.addEventListener('click',unlock,{signal,capture:true});
    document.addEventListener('visibilitychange',()=>{
      if(document.hidden){
        background=state==='playing'||state==='loading';
        if(background)pause();
        music?.pause();
      }else{
        if(ctx?.state==='running')unlock();
        if(background){background=false;start();}
      }
    },{signal});
    function destroy(){
      if(disposed)return;
      disposed=true;events.abort();stop();cache.clear();
      music?.pause();
      if(ctx){ctx.onstatechange=null;ctx.close().catch(()=>{});}
      mute.onclick=play.onclick=repeat.onclick=null;
    }
    window.addEventListener('pagehide',destroy,{signal});
    return {load,reveal,destroy,
      frameArt(atlas,index){
        const frames=mouths[scene.actor.id];
        if(item?.talk!=='pilgrim-v1'||!frames)return null;
        face??=pilgrimFace(frames);
        return face(atlas,index,playing()?level:0);
      }
    };
  }
  return {create,faceFor:id=>mouths[id]?pilgrimFace(mouths[id]):null};
})();
