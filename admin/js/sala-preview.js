(()=>{
'use strict';
const el=id=>document.getElementById(id);
const data=JSON.parse(el('rs-simulation').textContent), cfg=data.config;
const questions=data.questions,players=data.players;
const lives=cfg.mode==='eliminacion'||cfg.sistema_vidas?cfg.num_vidas:null;
const duration=cfg.tiempo_por_pregunta*1000,review=10000;
let index=0,start,end,winner,nextBot,script,finished=false;
const active=()=>players.filter(p=>p.lives!==0);
const eligible=p=>p.lives!==0&&p.last_correct===null;
function beginRound(t){
  start=t;end=winner=null;
  nextBot=start+Math.min(4800,duration*.62);
  for(const p of players){p.last_correct=p.last_answer_text=null;p.has_answered=false;}
}
function resolve(t,reason){
  end=t;cfg.round_end=reason;
}
function answer(p,choice,t){
  if(finished||!eligible(p)||t<start||end||t>=start+duration)return;
  p.has_answered=true;
  p.last_answer_text=choice;
  p.last_correct=choice===questions[index].respuesta_correcta;
  if(p.last_correct){
    const bonus=cfg.bonus_velocidad&&(t-start)*2<duration?5:0;
    p.score+=cfg.award=10+bonus;
    p.totals.hits++;p.totals.bonus+=bonus;cfg.hits++;
    winner=p.player_id;
    resolve(t,'hit');
  }else{
    if(p.lives!==null)p.lives--;
    if(!players.some(eligible))resolve(t,'miss');
    if(p===players[0])nextBot=t+900;
  }
}
function state(){
  const t=performance.now();
  if(t>=start&&!end){
    if(t>=start+duration)resolve(start+duration,'timeout');
    else if(t>=nextBot&&(!data.wait||!eligible(players[0]))){
      const bots=players.slice(1).filter(eligible);
      const p=bots[Math.floor(Math.random()*bots.length)],q=questions[index];
      const wrong=q.opciones.filter(o=>o!==q.respuesta_correcta&&!players.some(p=>p.last_answer_text===o));
      if(p)answer(p,wrong.length&&Math.random()<.32?wrong[0]:q.respuesta_correcta,t);
      nextBot=t+1300;
    }
  }
  if(end&&t>=end+review){
    if(index+1===questions.length||active().length<2||(cfg.mode==='cooperativo'&&cfg.hits>=cfg.objetivo_aciertos))finished=true;
    else { index++;beginRound(t); }
  }
  const q=questions[index];
  return {success:true,server_time_ms:t,players,
    room:{status:finished?'complete':t<start?'loading':'in_game',config:cfg,countdown:{remaining_ms:start-t}},
    combat:{total_questions:questions.length,question_time_limit_ms:duration,time_remaining_ms:start+duration-t,
      resolved_at_ms:end,answers_locked:!!end,review_ms:review,winner_player_id:winner,
      question:{index,category:data.types[q.tipo],testament:q.testamento==='nuevo'?'NT':'AT',difficulty:q.dificultad,
        question:q.pregunta,options:q.opciones,reference:q.referencia,correct_answer:q.respuesta_correcta,justification:q.justificacion,
        hint:q.formato?'Empieza por '+q.respuesta_correcta[0]:q.tipo==='versiculos'?'Busca el capítulo '+q.referencia.split(':')[0].split(' ').pop():'Lee '+q.referencia,
        half:q.opciones.filter(o=>o!==q.respuesta_correcta).slice(0,2)}}};
}
window.GameDialog={alert:message=>alert(message)};
window.SalaSimulation={state,answer:choice=>answer(players[0],choice,performance.now()),back:()=>{
  document.body.classList.replace('kingdom-combat','kingdom-play');
  el('rs-play').hidden=true;el('rs-wait').hidden=false;
  el('rs-wait').scrollTop=0;
}};
window.startGame=()=>{
  if(script){window.parent.postMessage('rs-replay',location.origin);return;}
  for(const p of players)Object.assign(p,{score:0,lives,totals:{hits:0,bonus:0,wisdom:0}});
  cfg.hits=0;cfg.match_id='sim';
  beginRound(performance.now()+5000);
  document.body.classList.replace('kingdom-play','kingdom-combat');
  el('rs-play').hidden=false;el('rs-wait').hidden=true;
  el('exitBtn').textContent='Volver a la sala';
  script=document.createElement('script');script.src='js/room-combat.js?v=5';document.body.append(script);
};
if(data.play)window.startGame();
})();