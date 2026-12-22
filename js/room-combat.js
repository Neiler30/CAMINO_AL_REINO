(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const layout = document.querySelector('.combat-layout');
  const {room:code, player:myId, host} = layout.dataset;
  const demo=window.SalaSimulation;
  const lobby = 'jugar?modo=sala';
  const playerIsMe = p => String(p.player_id) === myId;
  const answerButtons = () => Array.from(byId('answers').children);
  let snapshot, deadline, loadingEnd, roundKey, dismissed, sending, finished, halfUsed;
  let rosterKey, poll, pending = false, repeat = false, leaving = false;

  function node(tag, className, text) {
    const el = document.createElement(tag);
    el.className = className;
    if (text !== undefined) el.textContent = text;
    return el;
  }

  function drawTeam(players, cooperative) {
    const key = JSON.stringify(players.map(p => [p.player_id,p.name,p.score,p.lives,p.last_correct,p.portrait]));
    if (key === rosterKey) return;
    rosterKey = key;
    const roster = byId('playersRoster');
    roster.classList.toggle('coop',cooperative);
    roster.classList.toggle('many',players.length>2);
    roster.classList.toggle('crowded',players.length>5);
    roster.style.setProperty('--columns',players.length>5?Math.ceil(players.length/2):players.length);
    const cards = players.map(p => {
      const card = node('article','fighter');
      const img = node('img','portrait');
      img.alt = '';
      img.src = p.portrait;
      const name = node('strong','',p.name);
      name.title = p.name;
      const score = node('span','score',p.score+' pts'+(p.lives==null?'':' · ♥ '+p.lives));
      card.classList.toggle('mine',playerIsMe(p));
      card.dataset.player=p.player_id;
      card.dataset.result = p.last_correct===null?'':p.last_correct?'win':'miss';
      card.append(img,name,score);
      return card;
    });
    if (players.length===2) cards.splice(1,0,node('div','duel-mark',cooperative?'+':'VS'));
    roster.replaceChildren(...cards);
    const label=byId('groupRank');
    if(label&&(players.length>2||cooperative)){
      const mine=players.find(playerIsMe);
      const ahead=players.filter(p=>Number(p.lives===0)<Number(mine.lives===0)||
        ((p.lives===0)===(mine.lives===0)&&p.score>mine.score)).length;
      label.hidden=false;
      label.textContent=cooperative?'Meta · '+snapshot.room.config.hits+' / '+snapshot.room.config.objetivo_aciertos+(snapshot.room.config.objetivo_aciertos===1?' acierto':' aciertos'):
        'Tu puesto · '+(ahead+1)+' de '+players.length;
    }else if(label)label.hidden=true;
  }

  const motion = matchMedia('(prefers-reduced-motion: no-preference)');
  let reviewedKey, syncedPhase;

  function flyPoints(player, amount) {
    if (!motion.matches || !amount || document.hidden || deadline-performance.now()<2400) return;
    const roster=byId('playersRoster');
    const card=Array.from(roster.children).find(el=>el.dataset.player===String(player.player_id));
    if (!card) return;
    if (roster.classList.contains('many')) roster.scrollLeft=card.offsetLeft-(roster.clientWidth-card.offsetWidth)/2;
    const target=card.querySelector('.score');
    const from=byId('solution').getBoundingClientRect(), to=target.getBoundingClientRect();
    if (to.top<layout.getBoundingClientRect().top) return;
    const x=from.left+from.width/2, y=from.top;
    const dx=to.left+to.width/2-x, dy=to.top+to.height/2-y;
    const chip=node('span','score-flight','+'+amount);
    chip.setAttribute('aria-hidden','true');
    chip.style.left=x+'px';
    chip.style.top=y+'px';
    document.body.append(chip);
    const frame=(a,b,scale,opacity=1)=>({transform:'translate(-50%,-50%) translate('+a+'px,'+b+'px) scale('+scale+')',opacity});
    chip.animate([frame(0,0,.65,0),frame(0,-23,1.12),frame(dx*.35,dy*.56,1),frame(dx,dy,.65),frame(dx,dy,.35,0)],
      {duration:1050,easing:'ease-in-out'}).onfinish=()=>{
      chip.remove();
      target.animate([{transform:'scale(1)'},{transform:'scale(1.2)',background:'#915208'},{transform:'scale(1)'}],{duration:340});
    };
    return true;
  }

  function review(q,me,winner,cfg) {
    const mine=winner && playerIsMe(winner);
    const miss=me.last_correct===false;
    const panel=byId('review');
    panel.dataset.outcome=mine?'hit':miss&&!winner?'miss':'watch';
    const reason={left:'El rival salió',timeout:'Tiempo agotado',miss:'Nadie acertó'};
    byId('verdict').textContent=mine?'¡Acertaste!':winner?winner.name+' acertó':reason[cfg.round_end]||'Fin de ronda';
    byId('award').textContent=winner?'+'+cfg.award+' pts':'';
    byId('mistake').hidden=!miss;
    byId('mistake').textContent=me.last_answer_text?'Tu respuesta · '+me.last_answer_text:'Respuesta incorrecta';
    byId('solution').textContent=q.correct_answer;
    byId('reason').textContent=q.justification;
    byId('passage').textContent=q.reference;
    layout.scrollTop=0;
    // Mantener la explicación y su cita a la vista incluso con textos largos.
    const overflow=panel.offsetTop+panel.offsetHeight-layout.offsetTop-layout.clientHeight;
    if (overflow>0) layout.scrollTop=overflow+6;
    const flying = winner && flyPoints(winner,cfg.award);
    if (mine && cfg.award > 0 && !demo) window.audio?.playSound('wallet',{delay:flying ? .76 : 0});
  }

  function syncPhase(phase) {
    if (syncedPhase!==phase) {
      syncedPhase=phase;
      sync();
    }
  }

  function tick() {
    if (!snapshot || finished) return;
    if (snapshot.room.status === 'loading') {
      const remaining=loadingEnd-performance.now();
      const number=byId('loadingCount');
      const label=remaining>5000?'…':remaining>0?String(Math.ceil(remaining/1000)):'¡Ya!';
      if (number.textContent!==label) {
        number.textContent=label;
        if (motion.matches) number.animate([{transform:'scale(.65)'},{transform:'scale(1.12)'},{transform:'scale(1)'}],{duration:315});
      }
      number.parentElement.style.setProperty('--turn',Math.max(0,Math.min(1,remaining/5000))+'turn');
      if (remaining<=0) syncPhase('start');
      return;
    }
    const c = snapshot.combat;
    if (!c.question) return;
    const ms = Math.max(0, deadline-performance.now());
    const seconds = Math.ceil(ms/1000)+' s';
    if (byId('seconds').textContent !== seconds) byId('seconds').textContent=seconds;
    byId('timerBar').style.transform = 'scaleX('+Math.min(1,ms/(c.answers_locked?c.review_ms:c.question_time_limit_ms))+')';
    byId('seconds').parentElement.dataset.phase = c.answers_locked?'review':ms<=5000?'urgent':'live';
    if (!ms) {
      answerButtons().forEach(btn=>btn.disabled=true);
      syncPhase(roundKey+'-'+c.answers_locked);
    }
  }

  function draw(data, latency) {
    snapshot = data;
    const {room,players,combat:c} = data;
    const cfg = room.config, q = c.question;
    const me = players.find(playerIsMe);
    if (!me) return location.replace(lobby);
    const coop = cfg.mode==='cooperativo';
    if (room.status==='loading') {
      loadingEnd = performance.now()+room.countdown.remaining_ms-latency;
      byId('matchType').textContent=c.total_questions+(c.total_questions===1?' ronda':' rondas')+' · '+cfg.tiempo_por_pregunta+' s por pregunta';
      byId('loadingSub').textContent=room.countdown.remaining_ms>5000?'Reuniendo a los jugadores…':
        coop?'Meta del clan · '+cfg.objetivo_aciertos+(cfg.objetivo_aciertos===1?' acierto':' aciertos'):
        cfg.mode==='eliminacion'?'Cuida tus vidas. Cada fallo cuesta una.':'El primer acierto gana la ronda.';
      byId('loadingOverlay').hidden=false;
      return tick();
    }
    byId('loadingOverlay').hidden=true;
    if (room.status==='complete') return finish(players,me,cfg);
    if (!q) return location.replace(lobby+'&room='+encodeURIComponent(code));
    const key = cfg.match_id+'-'+q.index;
    const locked = c.answers_locked;
    deadline = performance.now() + (locked ? c.resolved_at_ms+c.review_ms-data.server_time_ms : c.time_remaining_ms) - latency;
    drawTeam(players,coop);
    if (roundKey!==key) {
      roundKey=key;
      if (!demo) window.audio?.playMusic('questions');
      dismissed=false;
      halfUsed=false;
      layout.scrollTop=0;
      byId('roundText').textContent = 'Ronda '+(q.index+1)+'/'+c.total_questions;
      byId('category').textContent = q.category+' · '+q.testament;
      byId('difficulty').dataset.grade=q.difficulty;
      byId('difficulty').querySelector('b').textContent=({facil:'Fácil',media:'Media',dificil:'Difícil'})[q.difficulty];
      byId('qText').textContent=q.question;
      byId('answers').replaceChildren(...q.options.map((answer,index)=>{
        const btn = node('button','answer-btn');
        btn.append(node('b','letter','ABCD'[index]),node('span','',answer));
        btn.value=answer;
        btn.onclick=()=>submit(answer,key);
        return btn;
      }));
    }
    const winner = players.find(p=>String(p.player_id)===String(c.winner_player_id));
    const failed = players.find(p=>!playerIsMe(p)&&p.last_correct===false);
    const out = me.lives===0;
    const blocked = locked || out || me.has_answered || sending===key;
    const canDismiss = !blocked && failed && !dismissed;
    const status = byId('statusText');
    const prompt = coop?'Cada acierto acerca al clan a la meta':
      cfg.bonus_velocidad?'10 puntos · +5 por rapidez':'El primer acierto suma 10 puntos';
    let text = prompt, tone='neutral';
    byId('review').hidden=!locked;
    byId('answers').hidden=status.parentElement.hidden=locked;
    byId('stageLabel').textContent=locked?'Explicación':'En juego';
    if (locked) {
      if (reviewedKey!==key) {
        reviewedKey=key;
        review(q,me,winner,cfg);
      }
    } else if (out) {
      text='Sin vidas · Sigues como espectador';
    } else if (me.has_answered) {
      text='Respuesta incorrecta · Esperando al resto';
      tone='miss';
    } else if (sending===key) {
      text='Comprobando…';
    } else if (canDismiss) {
      text=failed.name+' falló. ¡Puedes responder!';
      tone='chance';
    }
    if (status.textContent!==text) status.textContent=text;
    status.parentElement.dataset.tone=tone;
    byId('dismiss').hidden=!canDismiss;
    byId('powers').hidden=locked||!cfg.activar_poderes;
    byId('hintBtn').disabled=blocked;
    byId('halfBtn').disabled=blocked||halfUsed;
    answerButtons().forEach(btn=>{
      const right = locked && btn.value===q.correct_answer;
      const wrong = players.some(p=>p.last_correct===false && p.last_answer_text===btn.value);
      const hidden = !locked && halfUsed && q.half?.includes(btn.value);
      btn.disabled=blocked||wrong||!!hidden;
      btn.classList.toggle('correct',right);
      btn.classList.toggle('wrong',wrong);
      btn.classList.toggle('ruled-out',!!hidden);
      btn.firstChild.textContent=right?'✓':wrong?'×':'ABCD'[q.options.indexOf(btn.value)];
    });
    tick();
  }

  async function sync() {
    if (finished) return;
    if (demo) return draw(demo.state(),0);
    if (pending) {repeat=true;return;}
    pending=true;
    const start=performance.now();
    try {
      const res=await fetch('php/api/get_combat_state.php?room_code='+encodeURIComponent(code),
        {cache:'no-store',signal:AbortSignal.timeout(6500)});
      const data=await res.json();
      if (!data.success) return location.replace(lobby);
      draw(data, (performance.now()-start)/2);
    } catch {
      byId('statusText').textContent=byId('loadingSub').textContent='Reconectando…';
    } finally {
      pending=false;
      if (repeat) {repeat=false;sync();}
    }
  }

  async function submit(answer,key) {
    if (sending || key!==roundKey || performance.now()>=deadline || snapshot.combat.answers_locked) return;
    sending=key;
    answerButtons().forEach(b=>b.disabled=true);
    byId('dismiss').hidden=true;
    try {
      if(demo){demo.answer(answer);return;}
      const res=await fetch('php/api/submit_answer.php',{method:'POST',headers:{'Content-Type':'application/json'},
        body:JSON.stringify({room_code:code,answer,index:snapshot.combat.question.index,match_id:snapshot.room.config.match_id}),
        signal:AbortSignal.timeout(7000)});
      const result=await res.json();
      if (!result.success && key===roundKey) byId('statusText').textContent=result.message;
    } catch {
      byId('statusText').textContent='Verificando tu respuesta…';
    } finally {
      sending=null;
      sync();
    }
  }

  function finish(players,me,cfg) {
    finished=true;
    if (!demo) window.audio?.stopMusic(420);
    clearInterval(poll);
    clearInterval(clock);
    const team=cfg.mode==='cooperativo';
    const reached=cfg.hits>=cfg.objetivo_aciertos;
    const ordered=players.slice().sort((a,b)=>Number(a.lives===0)-Number(b.lives===0)||b.score-a.score||String(a.player_id).localeCompare(String(b.player_id)));
    const best=ordered[0];
    const winners=ordered.filter(p=>p.score===best.score && (p.lives===0)===(best.lives===0));
    const tie=winners.length>1;
    const title=team?(reached?'¡Meta cumplida!':'Fin del reto'):tie?'¡Empate!':playerIsMe(best)?'¡Ganaste!':'Fin del reto';
    byId('resultTitle').textContent=title;
    byId('resultKicker').textContent=team?'Reto en equipo':tie?'Marcador igualado':playerIsMe(best)?'El triunfo es tuyo':'Ganador de la sala';
    const heroes=team?ordered:winners;
    const stage=byId('champions');
    stage.classList.toggle('crowned',!team&&!tie);
    stage.replaceChildren(...heroes.slice(0,4).map(p=>{
      const img=node('img','');
      img.src=p.still;
      img.alt=p.name;
      return img;
    }));
    byId('resultLead').textContent=team?cfg.hits+' de '+cfg.objetivo_aciertos+(cfg.objetivo_aciertos===1?' acierto':' aciertos'):
      (heroes.length>3?heroes.length+' jugadores':heroes.map(p=>p.name).join(' y '))+' · '+best.score+' pts';
    let place=0;
    byId('places').replaceChildren(...ordered.map((p,index)=>{
      const prev=ordered[index-1];
      if (!prev || p.score!==prev.score || (prev.lives===0)!==(p.lives===0)) place=index+1;
      const row=node('li',playerIsMe(p)?'personal':'');
      const portrait=node('img','');
      portrait.src=p.portrait;
      portrait.alt='';
      const label=node('div','');
      const name=node('strong','',p.name+(playerIsMe(p)&&!demo?' (tú)':''));
      const {hits,bonus}=p.totals;
      label.append(name,node('small','',hits+(hits===1?' acierto':' aciertos')+(bonus?' · +'+bonus+' por rapidez':'')+(p.lives===0?' · Sin vidas':'')));
      row.append(node('b','',team?'':place+'º'),portrait,label,node('strong','','+'+p.score+' pts'));
      return row;
    }));
    byId('resultText').textContent=cfg.void?'Partida abandonada · Sin recompensas':
      me.totals.limited?'Límite diario alcanzado · Puedes seguir jugando':me.totals.roomPrize?'¡Ganaste Puntos de Sala!':cfg.roomPrize?.on?'Resultado de la partida':'Sin premio de Sala';
    byId('breakdown').textContent=me.score+' de marcador · +'+me.totals.wisdom+' de Sabiduría';
    if(!demo && cfg.myRoomBalance!=null){
      const bank=node('div','room-tally');
      const coin=node('img','');
      coin.src='imgs/mobile/sala/points-v1.svg';coin.alt='';
      bank.append(coin,node('strong','','+'+(me.totals.roomPrize||0)+' Puntos de Sala'),node('span','','Total '+cfg.myRoomBalance));
      byId('breakdown').after(bank);
      if(me.totals.roomPrize){
        if(window.RewardShow)window.RewardShow.feedback(bank);
        else window.audio?.playSound('wallet');
      }
    }
    if(demo){
      byId('resultText').textContent='Resultado de prueba · Sin abono';
      byId('breakdown').textContent=me.score+' puntos simulados';
    }
    document.querySelector('.game-container').inert=true;
    byId('resultOverlay').hidden=false;
    byId('resultBtn').focus({preventScroll:true});
  }

  async function leave(target) {
    if(demo){finished=true;clearInterval(clock);clearInterval(poll);return demo.back();}
    if (leaving) return;
    if (finished) return location.assign(target);
    const owner=host==='1';
    const accepted=await GameDialog.confirm({warning:true,title:owner?'¿Cerrar la sala?':'¿Salir del reto?',
      message:owner?'El reto terminará para todos. Se conservan los puntos ganados.':'Conservarás los puntos que ya ganaste.',
      confirmText:owner?'Cerrar sala':'Salir',cancelText:'Seguir jugando',danger:true});
    if(!accepted)return;
    leaving=true;
    try {
      const res=await fetch('php/api/'+(owner?'close_room':'leave_room')+'.php',{method:'POST',body:new URLSearchParams({room_code:code})});
      const data=await res.json();
      if(!data.success)throw new Error(data.message);
      location.assign(target);
    } catch (error) {leaving=false;GameDialog.alert(error.message);}
  }

  window.willWarnOnExit=()=>!demo&&!finished;
  window.requestGameNavigation=leave;
  byId('exitBtn').onclick=()=>leave(lobby);
  byId('resultBtn').onclick=()=>demo?demo.back():location.assign(lobby+'&room='+encodeURIComponent(code));
  byId('dismiss').onclick=()=>{dismissed=true;byId('dismiss').hidden=true;byId('statusText').textContent='¡Elige tu respuesta!';};
  byId('hintBtn').onclick=()=>{
    if (!demo) window.audio?.playSound('aid');
    GameDialog.alert(snapshot.combat.question.hint,'Pista bíblica');
  };
  byId('halfBtn').onclick=()=>{
    halfUsed=true;
    if (!demo) window.audio?.playSound('aid');
    byId('halfBtn').disabled=true;
    for(const btn of answerButtons())if(snapshot.combat.question.half?.includes(btn.value)){
      btn.disabled=true;
      btn.classList.add('ruled-out');
    }
  };
  const clock=setInterval(tick,100);
  poll=setInterval(sync,700);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync();});
  sync();
})();
