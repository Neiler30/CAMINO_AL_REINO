(() => {
  const dialog=document.getElementById('daily-gifts'),$=s=>dialog.querySelector(s);
  const player=JSON.parse(document.getElementById('daily-player').textContent);
  const opener=document.getElementById('floating-calendar');
  const days=['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
  const shortDays=['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
  const currencies={points:{name:'Puntos',short:'pts',image:'imgs/puntos-ui.webp'},xp:{name:'Experiencia',short:'XP',image:'imgs/xp-ui.webp'},sabiduria:{name:'Sabiduría',short:'sab',image:'imgs/sabiduria-ui.webp'}};
  const format=new Intl.NumberFormat('es-CO');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  let state=null,preview=0,busy=false,loading=null,receipt=null,resetAt=0,refreshTimer,flights=[];
  const available=()=>state&&(state.can_claim_today||state.can_claim_bonus);
  function wallet(values){
    if(!values)return;
    Object.keys(currencies).forEach(key=>{
      const value=document.querySelector(`[data-wallet-value="${key}"]`);
      if(value){const previous=Number(value.dataset.value);
        value.textContent=format.format(values[key]);value.dataset.value=values[key];
        if(values[key]>previous)window.RewardShow?.feedback(value,null);}
    });
    window.dispatchEvent(new CustomEvent('wallet:updated',{detail:values}));
  }
  function currencyChips(element,values,{totals=false}={}){
    element.replaceChildren();
    Object.entries(currencies).forEach(([key,c])=>{
      if(!totals && !(values[key]>0))return;
      const chip=document.createElement('div');chip.className='daily-currency';chip.dataset.currency=key;
      const img=new Image();img.src=c.image;img.alt='';img.width=34;img.height=34;
      const amount=document.createElement('strong');amount.textContent=(totals?'':'+')+format.format(values[key]||0);
      const label=document.createElement('span');label.textContent=totals?c.name:c.short;
      chip.append(img,amount,label);element.append(chip);
    });
  }
  function syncBadge(){
    const ready=available();opener.classList.toggle('daily-ready',Boolean(ready));
    opener.querySelector('small').textContent=state?(ready?'¡Para recoger!':'Regalo recogido'):'Tu regalo diario';
    opener.setAttribute('aria-label',ready?'Recompensas diarias: regalo disponible':'Recompensas diarias');
  }
  function setState(data){
    const changed=state&&available()!==(data.can_claim_today||data.can_claim_bonus);
    if(changed||window.RealmGrowth?.pending?.daily!==Boolean(data.can_claim_today||data.can_claim_bonus))window.RealmGrowth?.rewardsChanged();
    state=data;resetAt=performance.now()+Math.max(0,data.reset_seconds)*1000;syncBadge();wallet(data.wallet);
    clearTimeout(refreshTimer);refreshTimer=setTimeout(()=>{if(!document.hidden&&!busy)refresh().then(()=>{if(dialog.open)render();}).catch(()=>{});},Math.min(Math.max(1000,data.reset_seconds*1000+500),2147483647));
  }
  async function refresh(){
    if(loading)return loading;
    loading=(async()=>{
      const response=await fetch('php/api/check_daily_reward.php',{cache:'no-store',signal:AbortSignal.timeout(12000)});
      const data=await response.json();if(!response.ok||!data.success)throw new Error(data.message||'No pudimos cargar tus regalos.');
      if(data.user_id!==player.id)throw new Error('Tu sesión cambió. Vuelve a entrar al juego.');
      if(state&&state.server_date!==data.server_date){receipt=null;preview=0;}
      setState(data);return data;
    })();
    try{return await loading;}finally{loading=null;}
  }
  function render(){
    if(!state)return;
    const day=preview||state.current_day,claimed=Boolean(Number(state.week_data[days[day-1]]));
    const today=day===state.current_day,success=Boolean(receipt);
    dialog.classList.toggle('is-received',success);dialog.classList.toggle('is-opened',success||claimed);dialog.classList.toggle('is-ready',!success&&today&&available());
    $('[data-daily-body]').hidden=false;$('[data-daily-loading]').hidden=true;
    $('#daily-title').textContent=success?(receipt.already_claimed?'Tu regalo está guardado':'¡Regalo recibido!'):'Un regalo para ti';
    $('[data-daily-subtitle]').textContent=success?(receipt.bonus_claimed?'¡También recibiste el bonus semanal!':'Un pequeño regalo para una gran aventura.'):'Cada día, un nuevo comienzo.';
    $('[data-daily-day]').textContent=success?'ENTREGA COMPLETADA':`${state.day_names[day-1]}${today?' · HOY':''}${claimed?' · RECOGIDO':''}`;
    const amounts=success?{points:receipt.points_earned,xp:receipt.xp_earned,sabiduria:receipt.sabiduria_earned}:(today&&available()?state.available_reward:state.day_rewards[day-1]);
    currencyChips($('[data-daily-awards]'),amounts);
    $('[data-daily-week]').hidden=success;$('[data-daily-receipt]').hidden=!success;
    if(success)currencyChips($('[data-daily-wallet]'),state.wallet,{totals:true});
    $('[data-daily-progress]').textContent=`${state.claimed_days} / 7 recogidos`;
    const grid=$('[data-daily-days]'),hadFocus=grid.contains(document.activeElement);grid.replaceChildren();
    state.day_rewards.forEach((reward,i)=>{
      const done=Boolean(Number(state.week_data[days[i]])),isToday=i+1===state.current_day,past=i+1<state.current_day;
      const button=document.createElement('button');button.type='button';button.className='daily-day'+(done?' is-collected':past?' is-missed':'')+(isToday?' is-today':'')+(i===6?' is-sunday':'');
      button.setAttribute('aria-pressed',String(i+1===day));button.setAttribute('aria-label',`${state.day_names[i]}: ${reward.points} puntos y ${reward.xp} experiencia. ${done?'Recogido':isToday?'Hoy':past?'No recogido':'Próximo'}`);button.disabled=busy;
      const label=document.createElement('span');label.className='daily-day-label';label.textContent=isToday?'HOY':shortDays[i];
      const art=new Image();art.src=i===6?'imgs/mobile/daily/chest-closed-v1.webp':'imgs/mobile/icons/gift-v1.webp';art.alt='';art.width=44;art.height=44;
      const number=document.createElement('strong');number.textContent=`${reward.points} pts`;
      const xp=document.createElement('small');xp.textContent=`${reward.xp} XP`;
      const status=document.createElement('b');status.className='daily-day-mark';status.textContent=done?'✓':past?'—':'';
      button.append(label,art,number,xp,status);button.addEventListener('click',()=>{if(busy)return;preview=i+1;render();});grid.append(button);
    });
    if(hadFocus&&!busy)grid.children[day-1]?.focus({preventScroll:true});
    const bonus=state.bonus_reward;
    $('[data-daily-bonus]').textContent=`7 días: +${bonus.points} pts · +${bonus.xp} XP${bonus.sabiduria>0?` · +${bonus.sabiduria} sab`:''}`;
    const bar=$('[data-daily-bar]');bar.setAttribute('aria-valuenow',state.claimed_days);bar.firstElementChild.style.width=`${state.claimed_days/7*100}%`;
    $('[data-daily-rule]').textContent=state.bonus_status==='claimed'?'✓ Bonus semanal guardado':state.bonus_status==='missed'?'El lunes empieza una nueva semana para completar los siete días.':'Recoge los siete regalos de esta semana y recibe el bonus el domingo.';
    const button=$('[data-daily-claim]');button.disabled=busy;
    button.textContent=busy?'Guardando tu regalo…':success?'¡A seguir el Camino!':!today?'Ver el regalo de hoy':available()?'Recoger mi regalo':'Volver al inicio';
    button.classList.toggle('is-done',success||today&&!available());
    tick();
  }
  function tick(){
    if(!dialog.open||!state)return;
    const remaining=Math.max(0,Math.ceil((resetAt-performance.now())/1000));
    const hours=Math.floor(remaining/3600),minutes=Math.floor(remaining%3600/60);
    $('[data-daily-timer]').textContent=receipt?'Guardado de forma segura en tu cuenta':available()?'Puntos y experiencia para tu aventura':`Próximo regalo en ${hours} h ${String(minutes).padStart(2,'0')} min · hora de Colombia`;
  }
  function rememberFlights(){
    flights=[];if(!receipt||receipt.already_claimed||reduced.matches)return;
    $('[data-daily-awards]').querySelectorAll('.daily-currency').forEach(el=>{const image=el.querySelector('img');flights.push({key:el.dataset.currency,src:image.src,rect:image.getBoundingClientRect()});});
  }
  function animateFlights(){
    if(document.hidden||reduced.matches){flights=[];return;}
    flights.forEach(({key,src,rect},index)=>{
      const target=document.querySelector(`[data-wallet-value="${key}"]`);if(!target)return;
      const end=target.getBoundingClientRect(),image=new Image();image.src=src;image.className='daily-flying-token';image.alt='';image.style.left=`${rect.left}px`;image.style.top=`${rect.top}px`;document.body.append(image);
      const dx=end.left+end.width/2-rect.left-17,dy=end.top+end.height/2-rect.top-17;
      const animation=image.animate([{transform:'translate(0,0) scale(1)',opacity:1},{transform:`translate(${dx*.4}px,${dy*.45-30}px) scale(1.2)`,opacity:1},{transform:`translate(${dx}px,${dy}px) scale(.55)`,opacity:.3}],{duration:650,delay:index*90,easing:'cubic-bezier(.25,.65,.35,1)',fill:'both'});
      animation.finished.then(()=>{
        if(index===0)window.audio?.playSound('wallet');
        image.remove();target.closest('.wallet-resource').animate([{transform:'scale(1)'},{transform:'scale(1.1)'},{transform:'scale(1)'}],{duration:320});}).catch(()=>image.remove());
    });flights=[];
  }
  function close(){rememberFlights();dialog.close();}
  async function open(){
    if(dialog.open)return;receipt=null;preview=0;flights=[];
    dialog.classList.remove('is-received','is-opened','is-ready','is-opening');$('[data-daily-error]').textContent='';
    $('[data-daily-body]').hidden=true;$('[data-daily-loading]').hidden=false;$('[data-daily-loading]').textContent='Preparando tu regalo…';
    $('#daily-title').textContent='Un regalo para ti';$('[data-daily-subtitle]').textContent='Cada día, un nuevo comienzo.';
    $('[data-daily-claim]').disabled=true;$('[data-daily-claim]').textContent='Preparando…';$('[data-daily-timer]').textContent='';
    dialog.showModal();$('[data-daily-close]').focus();
    try{await refresh();if(dialog.open)render();}
    catch(error){$('[data-daily-loading]').textContent='Tu regalo te está esperando.';$('[data-daily-error]').textContent=error.name==='TimeoutError'?'La conexión está tardando. Vuelve a intentarlo.':'No pudimos cargar tus regalos. Revisa tu conexión.';$('[data-daily-claim]').textContent='Volver a intentar';$('[data-daily-claim]').disabled=false;}
  }
  async function claim(){
    if(busy||!available())return;busy=true;$('[data-daily-error]').textContent='';render();
    try{
      const response=await fetch('php/api/claim_daily_reward.php',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}',signal:AbortSignal.timeout(15000)});
      const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'No se pudo completar la entrega.');
      receipt=result;preview=0;setState(result.state);
      if(!result.already_claimed){
        window.audio?.playSound('reward');
        if(reduced.matches||!dialog.open)window.audio?.playSound('wallet');
      }
      if(dialog.open){render();if(!result.already_claimed&&!reduced.matches){dialog.classList.add('is-opening');setTimeout(()=>dialog.classList.remove('is-opening'),650);}}
      else GameDialog.toast(result.already_claimed?'Tu regalo ya estaba guardado.':'¡Regalo recogido! Ya está en tu cuenta.');
      try{localStorage.setItem('camino.daily.refresh',JSON.stringify({userId:player.id,at:Date.now()}));}catch{}
    }catch(error){
      // Refresh after an ambiguous response: delivery may have committed already.
      try{await refresh();}catch{}
      $('[data-daily-error]').textContent=available()?'No pudimos confirmar la entrega. Puedes reintentar sin duplicar tu regalo.':'Tu regalo ya está guardado. Los contadores están actualizados.';
      if(!dialog.open)GameDialog.toast($('[data-daily-error]').textContent,true);
    }finally{busy=false;if(dialog.open)render();}
  }
  $('[data-daily-claim]').addEventListener('click',async()=>{
    if(busy)return;
    if(!$('[data-daily-loading]').hidden){close();open();return;}
    if(receipt){close();return;}
    if(preview&&preview!==state.current_day){preview=0;render();return;}
    if(available())await claim();else close();
  });
  $('[data-daily-close]').addEventListener('click',close);
  dialog.addEventListener('click',event=>{if(event.target===dialog)close();});
  dialog.addEventListener('cancel',rememberFlights);
  dialog.addEventListener('close',()=>{animateFlights();opener.focus({preventScroll:true});});
  if(location.hash==='#diaria')open();
  window.showDailyRewards=open;window.closeDailyRewards=close;window.checkDailyRewards=()=>refresh().catch(()=>{});
  document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!busy)refresh().then(()=>{if(dialog.open&&!receipt)render();}).catch(()=>{});});
  window.addEventListener('storage',event=>{if(event.key==='camino.daily.refresh'&&!busy){try{if(JSON.parse(event.newValue).userId===player.id)refresh().then(()=>{if(dialog.open&&!receipt)render();}).catch(()=>{});}catch{}}});
  setInterval(tick,30000);setTimeout(()=>refresh().catch(()=>{}),600);
})();
