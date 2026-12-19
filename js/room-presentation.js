(() => {
  const data=document.getElementById('room-presentation');
  let state=data?JSON.parse(data.textContent):null,lastRoster='';
  const asset=(id,type='still')=>state.art[id]?.[type]||state.art.peregrino[type];
  const byId=id=>document.getElementById(id);
  const labels={mixto:'Preguntas mixtas',historia:'Historia bíblica',personajes:'Personajes',doctrina:'Doctrina bíblica',versiculos:'Versículos',completa:'Toda la Biblia',antiguo:'Antiguo Testamento',nuevo:'Nuevo Testamento',facil:'Fácil',media:'Media',dificil:'Difícil'};
  const simulate=action=>window.parent.postMessage('rs-'+action,location.origin);
  let lastRules='';
  function renderRules(config){
    const mode=config.mode||config.modo||'puntuacion';
    const clan=state.room.clan;
    const key=JSON.stringify([mode,config.ranking,config.tematica,config.tipo_preguntas,config.num_rondas,config.num_preguntas,config.dificultad,
      config.tiempo_por_pregunta,config.sistema_vidas,config.num_vidas,config.vida_inicial,config.bonus_velocidad,
      config.activar_poderes,config.objetivo_aciertos,clan]);
    if(key===lastRules)return;
    lastRules=key;
    RoomStage.title(byId('roomModeTitle'),state.modes[mode]||'Sala');
    RoomStage.clan(byId('roomClan'),clan);
    byId('roomBook').textContent=labels[config.tematica||config.testament]||'Toda la Biblia';
    byId('roomCategory').textContent=labels[config.tipo_preguntas]||labels.mixto;
    const rounds=mode==='duelo'?config.num_rondas:config.num_preguntas;
    const stats=[
      ['achievements/quills',rounds||10,rounds===1?'Ronda':'Rondas'],
      ['sala/clock',(config.tiempo_por_pregunta||30)+' s','Por ronda'],
      ['achievements/stars',labels[config.dificultad]||labels.media,'Dificultad'],
      ['achievements/points','10 pts','Por acierto']
    ];
    byId('roomRules').replaceChildren(...stats.map(([src,value,label])=>{
      const item=document.createElement('div'),img=new Image(),dt=document.createElement('dt'),dd=document.createElement('dd');
      img.src='imgs/mobile/'+src+'-v1.'+(src==='sala/clock'?'svg':'webp');img.alt='';
      dt.textContent=label;dd.append(img,document.createTextNode(value));item.append(dt,dd);return item;
    }));
    const rank=config.ranking;
    const extras=[rank?.on?'Ranking activo · +'+rank.rate+' por acierto al terminar · Tope diario '+rank.cap+' · Mínimo '+rank.min+' jugadores':'Ranking desactivado · Solo marcador de sala'];
    if(rank?.on&&window.document.getElementById('roomPolicy')){
      const {balance}=JSON.parse(byId('roomPolicy').textContent);
      if(balance && balance.earned+rank.rate>rank.cap)extras.push('Alcanzaste tu límite diario. Puedes seguir jugando.');
    }
    if(mode==='cooperativo')extras.push('Meta de clan · '+config.objetivo_aciertos+(Number(config.objetivo_aciertos)===1?' acierto':' aciertos'));
    if(mode==='eliminacion'||config.sistema_vidas){
      const lives=mode==='duelo'?config.vida_inicial:config.num_vidas;
      extras.push(lives+(lives===1?' vida':' vidas'));
    }
    if(config.activar_poderes)extras.push('Ayudas');
    if(config.bonus_velocidad)extras.push('+5 por rapidez');
    byId('roomExtras').textContent=extras.join('  ·  ');
    byId('roomExtras').hidden=!extras.length;
  }
  function seePlayer(player,index,mine){
    const dialog=byId('roomPerson');
    const kick=byId('roomRemove');
    byId('roomPersonName').textContent=player.name;
    byId('roomPersonArt').src=player.still;
    byId('roomPersonRole').textContent=[index===0?'Anfitrión':(state.room.clan?.name||'Participante'),mine&&player.name!=='Tú'?'Tú':'',state.room.simulation?'Simulación':'ID '+player.player_id].filter(Boolean).join(' · ');
    kick.hidden=!state.room.is_host||state.room.simulation||index===0;
    kick.onclick=()=>{dialog.close();expulsarJugador(player.player_id,player.name);};
    dialog.showModal();
  }
  if(state){
    const demo=state.room.simulation;
    byId('roomLeave').onclick=()=>demo?simulate('close'):state.room.is_host?closeRoom():leaveRoom();
    if(byId('roomInvite'))byId('roomInvite').onclick=()=>demo?simulate('invite'):openInviteFriendsModal();
    if(byId('roomAdjust'))byId('roomAdjust').onclick=()=>demo?simulate('adjust'):configurarSala();
  }
  function roster(players){
    if(!state)return;
    const {is_host:owner,simulation:demo,config}=state.room;
    const max=Math.max(2,Math.min(10,Number(config.max_jugadores)||2)),count=players.length;
    const begin=byId('startBtn'),invite=byId('roomInvite');
    if(begin&&!begin.dataset.starting)begin.disabled=count<2;
    // La primera carga y la API pueden ordenar las propiedades de forma distinta.
    const signature=JSON.stringify([players.map(p=>[p.player_id,p.name,p.avatar,p.still]),max,config.mode,owner]);
    if(signature===lastRoster)return;
    lastRoster=signature;
    if(byId('roomPerson').open)byId('roomPerson').close();
    byId('roomCapacity').textContent=count+' / '+max;
    if(invite){
      invite.disabled=count>=max;
      invite.querySelector('.room-short').textContent=invite.disabled?'Llena':demo?'Añadir':'Invitar';
      invite.querySelector('span').textContent=invite.disabled?'Sala llena':demo?'Añadir rival':'Invitar amigos';
    }
    const hint=byId('roomReadyHint');
    hint.textContent=owner?(count<2?'Necesitas otro jugador para comenzar.':''):'El anfitrión dará inicio a la partida.';
    hint.hidden=!hint.textContent;
    const cast=players.map(p=>({...p,still:p.still||asset(p.avatar)}));
    RoomStage.lineup(byId('roomCast'),cast,state.playerId,config.mode,seePlayer,owner&&count<max?()=>invite.click():null);
  }
  function describeBank(){
    const form=document.getElementById('configForm'),out=document.getElementById('roomBankSize');
    if(!form||!out)return;
    const {counts}=JSON.parse(document.getElementById('roomPolicy').textContent);
    const book=form.tematica.value,type=form.tipo_preguntas.value,grade=form.dificultad.value;
    const rounds=form.elements.num_rondas||form.elements.num_preguntas;
    const capacity=(b,t)=>counts[b]?.[t]?.[grade]??0;
    const total=capacity(book,type);
    const needed=Number(rounds?.value||1);
    const options=[];
    if(total<needed){
      if(total)options.push('reduce a '+total+' rondas');
      if(capacity('completa',type)>=needed)options.push('elige Toda la Biblia');
      else if(capacity(book,'mixto')>=needed)options.push('elige Mixto');
      else if(capacity('completa','mixto')>=needed)options.push('combina Toda la Biblia y Mixto');
      else if(!total&&capacity('completa','mixto'))options.push('elige Toda la Biblia y Mixto con hasta '+capacity('completa','mixto')+' rondas');
      if(!options.length)options.push('cambia la dificultad');
    }
    const error=options.length?'Hay '+total+' rondas disponibles. Para continuar, '+options.join(' o ')+'.':'';
    rounds?.setCustomValidity(error);
    out.textContent=error||total.toLocaleString('es-CO')+' escenas disponibles · 10 puntos por acierto'+(form.bonus_velocidad.checked?' y 5 extra en la primera mitad del tiempo.':'.');
  }
  document.getElementById('configForm')?.addEventListener('input',describeBank);
  document.getElementById('configForm')?.addEventListener('change',describeBank);
  describeBank();
  window.RoomPresentation={
    describeBank,asset,
    hasPlayer:id=>state?.room.players.some(p=>String(p.player_id)===String(id)),
    config:()=>state?.room.config||null,
    update(room){if(!state)return;state.room=room;renderRules(room.config||{});roster(room.players||[]);}
  };
  if(state)RoomPresentation.update(state.room);
  document.querySelectorAll('.room-config-sheet').forEach(dialog=>{
    dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});
    dialog.addEventListener('close',()=>document.body.classList.remove('room-sheet-open'));
  });
  const code = document.getElementById('codigoSala');
  const scene = code?.closest('.sala-scene');
  if (scene) {
    // El teclado puede reducir el área de juego o cubrirla sin cambiar su alto.
    const viewport = window.visualViewport;
    const card = code.closest('.room-join-card');
    let frame;
    function keepCodeVisible() {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const bounds = scene.getBoundingClientRect();
        const visibleEnd = viewport && viewport.scale === 1
          ? Math.min(bounds.bottom, viewport.offsetTop + viewport.height)
          : bounds.bottom;
        scene.style.setProperty('--room-keyboard', Math.ceil(bounds.bottom - visibleEnd) + 'px');
        if (document.activeElement !== code) return;
        const target = card.offsetHeight + 24 <= visibleEnd - bounds.top ? card : code;
        const rect = target.getBoundingClientRect();
        if (rect.bottom > visibleEnd - 12) scene.scrollTop += Math.ceil(rect.bottom - visibleEnd + 12);
        else if (rect.top < bounds.top + 12) scene.scrollTop -= Math.ceil(bounds.top + 12 - rect.top);
      });
    }
    // Al pulsar Entrar, conservar el espacio hasta que termine de cerrarse el teclado.
    code.addEventListener('focus', keepCodeVisible);
    window.addEventListener('resize', keepCodeVisible);
    viewport?.addEventListener('resize', keepCodeVisible);
  }
  const form=document.getElementById('configForm');
  if(form)form.querySelectorAll('.config-group').forEach((group,index)=>{const label=group.querySelector('label'),input=group.querySelector('select,input:not([type=checkbox])');if(label&&input){input.id||=`room-option-${index}`;label.htmlFor=input.id;}});
})();
