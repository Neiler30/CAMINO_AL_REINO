(() => {
  const hud=document.querySelector('[data-heart-hud]');
  if(!hud)return;
  const image='imgs/mobile/icons/heart-v1.webp';
  const map=hud.id==='heart-map';
  const dlg=document.createElement('dialog');
  dlg.className='heart-sheet';
  dlg.setAttribute('aria-labelledby','heart-heading');
  const wisdom='imgs/mobile/achievements/wisdom-v1.webp';
  dlg.innerHTML=`
    <header><h2 id="heart-heading">Corazones del Camino</h2>
      <button type="button" aria-label="Cerrar" data-close>×</button>
    </header>
    <div class="heart-view">
      <div class="heart-strip"></div>
      <strong class="heart-count"></strong>
    </div>
    <div class="heart-rest">
      <b data-clock></b>
      <progress aria-label="Recuperación gratuita" max="1"></progress>
    </div>
    <div class="heart-wallet"><img alt="" src="${wisdom}"><span></span></div>
    <section></section>
    <p role="status"></p>
    <button type="button" data-wait>Esperar gratis</button>`;
  document.body.append(dlg);
  const at=selector=>dlg.querySelector(selector);
  const area=at('section'),status=at('[role=status]');
  let h,base,pending,buying=false,confirming=false,retry=0,offline=false;
  const reduce=matchMedia('(prefers-reduced-motion: reduce)');
  let fillTimers=[],shown=null;
  function stopFill(){
    fillTimers.forEach(clearTimeout);fillTimers=[];shown=null;
    dlg.classList.remove('heart-paid','filling');
  }
  function fillPurchase(from,to){
    if(reduce.matches||!dlg.open||to<=from)return;
    const strip=at('.heart-strip');
    const cards=[...strip.children].slice(from,to);
    dlg.classList.add('filling');
    shown=from;
    cards.forEach((img,i)=>{
      img.className='is-empty waiting';
      img.style.animationDelay='';
      fillTimers.push(setTimeout(()=>{
        img.className='heart-reveal';
        shown=from+i+1;
        at('.heart-count').textContent=shown+' / '+h.capacity;
        window.audio?.playSound('star');
      },90+440*i));
    });
    fillTimers.push(setTimeout(()=>{
      stopFill();dlg.classList.add('heart-paid');
      status.textContent='¡Recuperaste '+cards.length+(cards.length===1?' corazón!':' corazones!');
      tick();
    },90+440*cards.length));
    status.textContent='Recuperando corazones…';
    tick();
  }
  const row=(container,old)=>{
    container.replaceChildren();
    for(let i=0;i<h.capacity;i++){
      const heart=new Image();
      heart.src=image;heart.alt='';
      heart.classList.toggle('is-empty',i>=h.count);
      if(old!=null && (i<old)!==(i<h.count)){
        heart.style.animationDelay=Math.abs(i-Math.min(old,h.count))*95+'ms';
        heart.classList.add(i<old?'heart-lost':'heart-gained');
      }
      container.append(heart);
    }
  };
  function button(html,fn,cls,disabled=false){
    const b=document.createElement('button');
    b.innerHTML=html;b.type='button';b.onclick=fn;b.disabled=disabled;b.className=cls;area.append(b);
  }
  function choices(){
    confirming=false;
    area.replaceChildren();
    if(!h)return;
    const missing=h.capacity-h.count;
    dlg.classList.toggle('complete',!missing);
    at('[data-wait]').textContent=missing?'Esperar gratis':'¡Seguir la aventura!';
    if(!missing||!h.shop)return;
    for(const n of new Set([1,missing])){
      const cost=h.prices[n-1];
      const label=n===1?'Un corazón':'Recarga completa';
      const lack=Math.max(0,cost-h.balance);
      const saved=h.prices[0]*n-cost;
      button(`<span class="heart-pack"><img src="${image}" alt="">+${n}</span>
        <span>${label}<small>${lack?'Te faltan '+lack+' de Sabiduría':saved?'Ahorras '+saved+' de Sabiduría':n===missing?'Todas tus vidas':'Conservas la recarga'}</small></span>
        <b><img src="${wisdom}" alt="Sabiduría">${cost}</b>`,()=>{
        confirming=true;
        const quote={quantity:n,cost,balance:h.balance,revision:h.revision,policy:h.policy};
        area.innerHTML=`<div class="heart-quote"><strong>¿Recuperar ${n} ${n===1?'corazón':'corazones'}?</strong>
          <div><span>Saldo actual<b>${h.balance}</b></span><span>Coste<b>−${cost}</b></span><span>Te quedan<b>${h.balance-cost}</b></span></div></div>`;
        button('Confirmar · '+cost+' de Sabiduría',()=>purchase(quote),'heart-accept');
        button('Volver a las opciones',choices,'heart-back');
        area.querySelector('button').focus();
      },'heart-offer'+(n>1?' heart-bundle':''),lack>0);
    }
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
        fillPurchase(next.count-quote.quantity,next.count);
      }
    }catch{
      await sync();status.textContent='Verifica el saldo antes de volver a comprar.';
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
    at('.heart-count').textContent=(shown??h.count)+' / '+h.capacity;
    at('[data-clock]').textContent=shown!==null?'Recargando…':h.next?'Próximo corazón gratis · '+time:'¡Tienes todas tus vidas!';
    at('progress').value=1-Math.min(1,remaining/h.interval);
    if(h.next&&!secs&&!document.hidden&&performance.now()>retry&&!buying)sync();
  }
  function accept(next){
    if(!next||h&&(next.revision<h.revision||next.now<h.now))return;
    const prev=h,old=h?.count;
    const changed=!prev||prev.revision!==next.revision||prev.balance!==next.balance||prev.policy!==next.policy;
    h=next;base=performance.now();offline=false;
    if(changed){
      stopFill();
      if(!map)row(hud.querySelector('#lives-container'),old);
      row(at('.heart-strip'),old);
      hud.classList.toggle('heart-full',h.count===h.capacity);
      hud.classList.toggle('heart-low',!h.count);
      at('.heart-wallet span').textContent=h.balance+' de Sabiduría';
      status.textContent=confirming&&!buying?'Tu estado cambió. Revisa la compra.':'';
      choices();
      if(old<h.count&&!buying){
        if(window.RewardShow)window.RewardShow.feedback(hud,'reward');
        else window.audio?.playSound('reward');
      }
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
  at('[data-close]').onclick=()=>dlg.close();
  hud.onclick=open;
  at('[data-wait]').onclick=()=>dlg.close();
  dlg.onclose=()=>{
    confirming=false;stopFill();
    if(h){row(at('.heart-strip'));tick();}
  };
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
