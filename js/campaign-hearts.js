(() => {
  const hud=document.querySelector('[data-heart-hud]');
  if(!hud)return;
  const image='imgs/mobile/icons/heart-v1.webp';
  const map=hud.id==='heart-map';
  const dlg=document.createElement('dialog');
  dlg.className='heart-sheet';
  dlg.setAttribute('aria-labelledby','heart-heading');
  dlg.innerHTML=`
    <header><img alt="" src="${image}"><h2 id="heart-heading">Corazones del Camino</h2></header>
    <div class="heart-strip"></div>
    <b data-clock></b>
    <progress aria-label="Recuperación gratuita" max="1"></progress>
    <p class="heart-wallet"><img alt="" src="imgs/mobile/achievements/wisdom-v1.webp"><span></span></p>
    <section></section>
    <p role="status"></p>
    <button type="button" data-wait>Esperar gratis</button>`;
  document.body.append(dlg);
  const at=selector=>dlg.querySelector(selector);
  const area=at('section'),status=at('[role=status]');
  let h,base,pending,buying=false,confirming=false,retry=0,offline=false;
  const row=(container,old)=>{
    container.replaceChildren();
    for(let i=0;i<h.capacity;i++){
      const heart=new Image();
      heart.src=image;heart.alt='';
      heart.classList.toggle('is-empty',i>=h.count);
      if(old!=null && (i<old)!==(i<h.count))heart.classList.add(i<old?'heart-lost':'heart-gained');
      container.append(heart);
    }
  };
  function button(text,fn,disabled=false){
    const b=document.createElement('button');
    b.textContent=text;b.type='button';b.onclick=fn;b.disabled=disabled;area.append(b);
  }
  function choices(){
    confirming=false;
    area.replaceChildren();
    if(!h)return;
    const missing=h.capacity-h.count;
    at('[data-wait]').textContent=missing?'Esperar gratis':'Continuar';
    if(!missing||!h.shop)return;
    for(const n of new Set([1,missing])){
      const cost=h.prices[n-1];
      const label=n===1?'Recuperar 1 corazón':'Recuperar todos (+'+n+')';
      button(label+' · '+cost+' de Sabiduría',()=>{
        confirming=true;
        const quote={quantity:n,cost,balance:h.balance,revision:h.revision,policy:h.policy};
        const summary=document.createElement('p');
        summary.textContent=`Recuperas ${n} ${n===1?'corazón':'corazones'} por ${cost} de Sabiduría. Tu saldo pasará de ${h.balance} a ${h.balance-cost}.`;
        area.replaceChildren(summary);
        button('Confirmar compra',()=>purchase(quote));
        button('Cancelar',choices);
      },h.balance<cost);
    }
    if(h.balance<h.prices[0])status.textContent='Sabiduría insuficiente. La recarga gratuita sigue en marcha.';
  }
  async function purchase(quote){
    if(buying)return;
    buying=true;
    area.querySelectorAll('button').forEach(b=>b.disabled=true);
    try{
      const next=await Stories.api({action:'buy',...quote},'php/api/hearts.php');
      accept(next);
      if(next.warning)status.textContent=next.warning;
      else{
        status.textContent='¡Recuperaste '+quote.quantity+(quote.quantity===1?' corazón!':' corazones!');
        window.audio?.playSound('wallet');
        dlg.classList.remove('heart-paid');requestAnimationFrame(()=>dlg.classList.add('heart-paid'));
      }
    }catch{
      status.textContent='Verifica el saldo antes de volver a comprar.';
      await sync();
    }finally{buying=false;choices();}
  }
  function tick(){
    if(!h)return;
    const remaining=h.next?Math.max(0,h.next-h.now-(performance.now()-base)/1000):0;
    const secs=Math.ceil(remaining);
    const stamp=[Math.floor(secs/60),secs%60].map(x=>String(x).padStart(2,'0')).join(':');
    const time=offline?'Sin conexión':!h.next?'Completos':secs?stamp:'Actualizando…';
    hud.querySelector('[data-heart-time]').textContent=map?h.count+'/'+h.capacity+(h.next?' · '+time:''):time;
    hud.setAttribute('aria-label',h.count+' de '+h.capacity+' corazones. '+time+'. Ver recuperación');
    at('[data-clock]').textContent=h.count+' / '+h.capacity+' · '+(h.next?'Próximo en ':'')+time;
    at('progress').value=1-Math.min(1,remaining/h.interval);
    if(h.next&&!secs&&!document.hidden&&performance.now()>retry&&!buying)sync();
  }
  function accept(next){
    if(!next||h&&(next.revision<h.revision||next.now<h.now))return;
    const prev=h,old=h?.count;
    const changed=!prev||prev.revision!==next.revision||prev.balance!==next.balance||prev.policy!==next.policy;
    h=next;base=performance.now();offline=false;
    if(changed){
      if(!map)row(hud.querySelector('#lives-container'),old);
      row(at('.heart-strip'),old);
      hud.classList.toggle('heart-full',h.count===h.capacity);
      hud.classList.toggle('heart-low',!h.count);
      at('.heart-wallet span').textContent=h.balance+' de Sabiduría';
      status.textContent=confirming&&!buying?'Tu estado cambió. Revisa la compra.':'';
      choices();
      if(old<h.count&&!buying)window.audio?.playSound('reward');
      document.dispatchEvent(new CustomEvent('hearts-sync',{detail:h}));
    }
    tick();
  }
  function sync(){
    if(pending)return pending;
    retry=performance.now()+5000;
    pending=Stories.api({},'php/api/hearts.php').then(next=>{accept(next);return h;}).catch(()=>{
      offline=true;status.textContent='Sin conexión. Reintentaremos la sincronización.';
      if(!h)hud.querySelector('[data-heart-time]').textContent='Reintentar';
      tick();return null;
    }).finally(()=>{pending=null;});
    return pending;
  }
  function open(){
    if(!dlg.open){
      if(h){status.textContent='';choices();}
      dlg.showModal();
    }
    sync();
  }
  hud.onclick=open;
  at('[data-wait]').onclick=()=>dlg.close();
  dlg.onclose=()=>{confirming=false;};
  window.CampaignHearts={accept,open,async canEnter(){
    const state=await sync();
    if(!state||!state.count){open();return false;}
    return true;
  }};
  setInterval(tick,500);
  setInterval(()=>{if(!document.hidden&&!buying)sync();},30000);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync();});
  window.addEventListener('pageshow',()=>sync());
  window.addEventListener('online',sync);
  sync();
})();
