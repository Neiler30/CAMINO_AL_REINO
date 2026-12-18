(() => {
  const data=document.getElementById('room-presentation');
  let state=data?JSON.parse(data.textContent):null,lastRoster='';
  const ids={includes:id=>/^[a-z][a-z0-9_-]{1,39}$/.test(id)};
  const asset=(id,type='still')=>`imgs/mobile/characters/${ids.includes(id)?id:'peregrino'}-${type}-v1.webp`;
  const labels={mixto:'Mixto',historia:'Historia bíblica',personajes:'Personajes',doctrina:'Doctrina bíblica',versiculos:'Versículos',puntuacion:'Clásico',duelo:'Duelo',eliminacion:'Eliminación',rapido:'Rápida',cooperativo:'En equipo',completa:'Toda la Biblia',antiguo:'Antiguo Testamento',nuevo:'Nuevo Testamento',facil:'Fácil',media:'Media',dificil:'Difícil'};
  function renderRules(config){
    const el=document.getElementById('roomRules');if(!el)return;
    const mode=config.mode||config.modo||'puntuacion';
    const rules=[labels[mode]||mode,labels[config.tematica||config.testament]||'Toda la Biblia',labels[config.tipo_preguntas]||'Mixto',`${mode==='duelo'?(config.num_rondas||5):(config.num_preguntas||10)} ${mode==='duelo'?'rondas':'preguntas'}`,`${config.tiempo_por_pregunta||30} s por pregunta`,`Dificultad ${labels[config.dificultad]?.toLowerCase()||'media'}`];
    rules.push(config.bonus_velocidad?'10 pts + 5 por rapidez':'10 pts por acierto');
    if(mode==='cooperativo')rules.push('Meta de equipo · '+config.objetivo_aciertos);
    if(mode==='eliminacion'||config.sistema_vidas)rules.push((mode==='duelo'?config.vida_inicial:config.num_vidas)+' vidas');
    el.replaceChildren(...rules.map(text=>{const item=document.createElement('span');item.textContent=text;return item;}));
  }
  function roster(players){
    if(!state)return;
    const max=Math.max(2,Math.min(10,Number(state.room.config?.max_jugadores)||2));
    const signature=JSON.stringify([players,max]);
    const button=document.getElementById('startBtn');
    if(button&&!button.dataset.starting)button.disabled=players.length<2;
    const hint=document.getElementById('roomReadyHint');
    if(hint)hint.textContent=state.room.is_host?(players.length<2?'Invita a alguien para empezar.':`${players.length} compañeros reunidos. ¡Todo listo para comenzar!`):'El anfitrión iniciará la partida cuando el equipo esté preparado.';
    if(signature===lastRoster)return;lastRoster=signature;
    const grid=document.querySelector('.players-grid');if(!grid)return;grid.replaceChildren();
    players.forEach((player,index)=>{
      const card=document.createElement('article');card.className='room-player';
      const role=document.createElement('span');role.className='room-player-role';role.textContent=index===0?'ANFITRIÓN':player.player_id===state.playerId?'TÚ':'COMPAÑERO';
      const img=new Image();img.src=asset(player.avatar);img.alt='';img.className='room-player-art';img.width=160;img.height=220;img.decoding='async';
      const name=document.createElement('strong');name.className='room-player-name';name.textContent=player.name;
      const status=document.createElement('small');status.textContent='ID '+player.player_id;
      card.append(role,img,name,status);role.dataset.look=player.player_id;role.dataset.mini='1';
      if(state.room.is_host&&index>0){const kick=document.createElement('button');kick.type='button';kick.className='room-kick';kick.textContent='×';kick.setAttribute('aria-label',`Expulsar a ${player.name}`);kick.onclick=()=>expulsarJugador(player.player_id,player.name);card.append(kick);}
      grid.append(card);
    });
    if(players.length<max){
      const empty=document.createElement(state.room.is_host?'button':'div');if(state.room.is_host){empty.type='button';empty.onclick=()=>openInviteFriendsModal();}empty.className='room-player room-player-empty';
      const art=new Image();art.src='imgs/mobile/icons/clan-v1.webp';art.alt='';
      const text=document.createElement('strong');text.textContent=state.room.is_host?'Invita a un amigo':'Un lugar para tu equipo';
      const detail=document.createElement('small');detail.textContent=`${max-players.length} ${max-players.length===1?'lugar disponible':'lugares disponibles'}`;empty.append(art,text,detail);grid.append(empty);
    }
    const title=document.querySelector('.players-list h3');if(title)title.textContent=`COMPAÑEROS · ${players.length} / ${max}`;
  }
  function describeBank(){
    const form=document.getElementById('configForm'),out=document.getElementById('roomBankSize');
    if(!form||!out)return;
    const total=Number(out.dataset.topics)*(form.tematica.value==='completa'?2:1)*(form.tipo_preguntas.value==='mixto'?Number(out.dataset.categories):1);
    out.textContent=total.toLocaleString('es-CO')+' preguntas disponibles · 10 puntos por acierto'+(form.bonus_velocidad.checked?' y 5 extra en la primera mitad del tiempo.':'.');
  }
  document.getElementById('configForm')?.addEventListener('change',describeBank);
  describeBank();
  window.RoomPresentation={
    describeBank,
    config:()=>state?.room.config||null,
    update(room){if(!state)return;state.room=room;renderRules(room.config||{});roster(room.players||[]);},
    players:roster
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
