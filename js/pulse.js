(() => {
  if(window.kingdomPulse)return;
  window.kingdomPulse=true;
  const launchers=[...document.querySelectorAll('[data-pulse-open]')];
  if(!launchers.length||!isSecureContext||!('Notification' in window)||
     !('serviceWorker' in navigator)||!('PushManager' in window))return;
  const root=new URL('../',document.currentScript.src);
  const pageCsrf=document.currentScript.dataset.csrf;
  const hint='car.pulse.device',offered='car.pulse.offered';
  function read(key){try{return localStorage.getItem(key)}catch{return null}}
  function remember(value){try{value?localStorage.setItem(hint,'1'):localStorage.removeItem(hint)}catch{}}
  function markOffered(){try{localStorage.setItem(offered,'1')}catch{}}
  let data,client,busy=false,request=0;
  const linked=()=>['active','pending'].includes(state());
  const call=async (op,body={})=>{
    const headers={'X-Pulse-View':'device'};
    if(op)Object.assign(headers,{'Content-Type':'application/json','X-Pulse':data?.csrf||pageCsrf});
    const res=await fetch(new URL('api/pulse',root),{headers,cache:'no-store',
      ...(op?{method:'POST',body:JSON.stringify({op,...body})}:{})});
    const obj=await res.json();
    if(!res.ok)throw new Error(obj.error||'Vuelve a abrir el juego.');
    return obj;
  };
  const arrival=new URL(location.href);
  const visit=arrival.searchParams.get('kp_visit');
  if(visit&&/^\d+$/.test(visit)){
    arrival.searchParams.delete('kp_visit');
    call('visited',{id:visit,path:arrival.href.slice(root.href.length)}).catch(()=>{});
  }
  const dialog=document.createElement('dialog');
  dialog.className='kp-dialog';
  dialog.setAttribute('aria-labelledby','kp-heading');
  dialog.setAttribute('aria-describedby','kp-intro');
  dialog.innerHTML=`<div class="kp-art"><img width="828" height="466" alt=""><i></i><i></i><i></i></div>
    <h2 id="kp-heading">¡Avisos del Reino!</h2>
    <p id="kp-intro"><strong>¡Ya puedes recibir notificaciones en tu teléfono!</strong>
    Entérate de premios, eventos y novedades aunque el juego esté cerrado.</p>
    <button type="button" id="kp-link">Activar notificaciones</button>`;
  document.body.append(dialog);
  const link=dialog.querySelector('#kp-link');
  const state=()=>data?.device?.state;
  const blocked='Permite las notificaciones del juego en los ajustes del dispositivo y del navegador.';
  function notice(message){
    if(window.GameDialog?.toast)window.GameDialog.toast(message);
    else{
      const note=document.createElement('div');note.className='kp-toast';
      note.setAttribute('role','status');note.textContent=message;
      document.body.append(note);setTimeout(()=>note.remove(),5000);
    }
  }
  function render(){
    const on=state()==='active'&&Notification.permission==='granted';
    const denied=Notification.permission==='denied';
    for(const button of launchers){
      button.hidden=false;
      button.disabled=!!busy;
      button.setAttribute('aria-checked',String(on));
      button.setAttribute('aria-busy',String(!!busy));
      button.querySelector('small').textContent=busy||(
        on?'Activadas en este dispositivo':state()==='pending'?'Confirmando… Toca para cancelar':
        denied?'Bloqueadas en el dispositivo':'Desactivadas en este dispositivo');
    }
  }
  let pendingTimer,receiptArrived=false;
  function checkPending(){
    clearTimeout(pendingTimer);
    if(state()!=='pending'){receiptArrived=false;return}
    // Prefer the worker acknowledgment. Check promptly if the outer PWA shell missed it.
    const age=Number(data.device.token_age)||0;
    const delay=receiptArrived?0:age<3?900:age<12?3000:age<30?10000:Math.max(2,302-age)*1000;
    receiptArrived=false;
    pendingTimer=setTimeout(()=>renew(true).catch(()=>{}),delay);
  }
  async function refresh(){
    const id=++request,result=await call();
    if(id!==request)return;
    data=result;remember(linked());render();
    checkPending();
  }
  async function messaging(){
    if(client)return client;
    const [app,fcm]=await Promise.all([import('https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js'),import('https://www.gstatic.com/firebasejs/11.10.0/firebase-messaging.js')]);
    if(!await fcm.isSupported())throw Error('unsupported');
    const fb=app.initializeApp({apiKey:'AIzaSyBu0Cze0nwGXBbLMgOQarQ0yQdlcs442xo',projectId:'camino-al-reino-653e9',messagingSenderId:'656631333426',appId:'1:656631333426:web:ac5f64ce85e30b3e87322b'},'kingdom-pulse');
    return client={fcm,instance:fcm.getMessaging(fb)};
  }
  async function prepare(){
    if(!data?.csrf&&!pageCsrf)await refresh();
    if(!data?.prepared&&!linked())data=await call('prepare');
  }
  async function worker(){
    const sw=navigator.serviceWorker,url=new URL('service-worker.js',root);
    const current=await sw.getRegistration?.(root.href);
    if(current?.scope===root.href&&current.active?.scriptURL===url.href)return current;
    const reg=await sw.register(url,{updateViaCache:'none'});
    let timer;
    try{
      await Promise.race([sw.ready,new Promise((_,reject)=>{timer=setTimeout(()=>reject(Error('worker')),15000)})]);
    }finally{clearTimeout(timer)}
    return reg;
  }
  async function register(recover=true,renew=false){
    // Cookie preparation, SDK imports and worker lookup are independent after consent.
    const [{instance,fcm},reg]=await Promise.all([messaging(),worker(),prepare()]);
    if(!renew&&linked()){remember(true);checkPending();return}
    if(!renew){busy='Conectando…';render()}
    const token=await fcm.getToken(instance,{serviceWorkerRegistration:reg,vapidKey:'BMAOSQjMgBKovxfyTeNVBrS9J2uyO2auEcdgUDxW1G9BG4yK7lCiZYlJNFf9Fi6403YWkHFSD7adLlnf_vDTEZY'});
    const ua=navigator.userAgent;
    const platform=/Android/.test(ua)?'Android':/iPhone|iPad|iPod/.test(ua)?'iOS':'Escritorio';
    const browser=navigator.brave?'Brave':/Edg/.test(ua)?'Edge':/Firefox/.test(ua)?'Firefox':/Chrome/.test(ua)?'Chrome':/Safari/.test(ua)?'Safari':'Otro';
    const bind=()=>call('register',{token,platform,browser,renew});
    if(!renew){busy='Confirmando…';render()}
    data=await bind();
    if(!renew&&data.device?.error==='UNREGISTERED'){
      // The v1 sender can briefly lag behind the registration service. Retry only a definite rejection.
      busy='Reintentando…';render();
      await new Promise(resolve=>setTimeout(resolve,recover?1500:3000));
      data=await bind();
      if(data.device?.error==='UNREGISTERED' && recover){
        await fcm.deleteToken(instance).catch(()=>{});
        if(Notification.permission==='granted')return register(false);
      }
    }
    remember(linked());checkPending();render();
  }
  async function unlink(){
    ++request;
    data=await call('unlink');
    if(linked())throw Error('unlink');
    clearTimeout(pendingTimer);
    markOffered();remember(false);render();
  }
  async function toggle(){
    if(busy)return;
    if(!linked()&&(data||!read(hint)))return activate();
    busy='Desactivando…';render();
    try{
      if(!data)await refresh();
      if(linked())await unlink();
      notice('Notificaciones desactivadas en este dispositivo.');
    }catch{
      notice('No se pudo confirmar la desactivación. Comprueba la conexión e inténtalo de nuevo.');
    }finally{busy=false;render()}
  }
  async function activate(){
    if(busy)return;
    markOffered();
    if(Notification.permission==='denied'){if(dialog.open)dialog.close();notice(blocked);return}
    busy='Activando…';
    try{
      // Keep the native request in the same click, even in the audio shell's iframe.
      const permission=Notification.permission==='default'
        ?window.top.Notification.requestPermission():Promise.resolve(Notification.permission);
      if(dialog.open)dialog.close();
      render();
      if(await permission!=='granted'){
        notice('Puedes seguir jugando y activar los avisos más tarde desde Ajustes.');
        return;
      }
      await register();
      if(state()==='invalid')throw Error('registration');
    }catch(e){
      if(dialog.open)dialog.close();
      notice(e.message==='unsupported'?'Este navegador no admite avisos.':'No se pudo vincular. Inténtalo de nuevo desde Ajustes.');
    }finally{busy=false;render()}
  }
  link.addEventListener('click',activate);
  for(const button of launchers)button.addEventListener('click',toggle);
  navigator.serviceWorker.addEventListener('message',e=>{
    if(e.data?.type!=='pulse-linked')return;
    if(busy)receiptArrived=true;
    else refresh().catch(()=>{});
  });
  async function renew(check=false){
    if(document.hidden||busy)return;
    if(!check&&!read(hint)&&Notification.permission!=='granted'){render();return}
    busy='Comprobando…';render();
    try{
      await refresh();
      if(!linked())return;
      if(Notification.permission==='denied'||(state()==='pending'&&data.device.token_age>300)){
        await unlink();return;
      }
      if(Notification.permission==='granted'&&state()==='active'&&data.device.token_age>86400)await register(true,true);
    }finally{busy=false;render()}
  }
  window.addEventListener('pageshow',e=>{if(e.persisted)renew(true).catch(()=>{})});
  document.addEventListener('visibilitychange',()=>renew().catch(()=>{}));
  window.addEventListener('storage',event=>{
    if(event.key===hint)renew(true).catch(()=>{});
  });
  // Recover the server state on opening settings even if local storage was cleared.
  const settings=document.getElementById('gameHudSettings');
  if(settings)new MutationObserver(()=>{
    if(settings.getAttribute('aria-hidden')==='false')renew(true).catch(()=>{});
  }).observe(settings,{attributes:true,attributeFilter:['aria-hidden']});
  render();renew(Notification.permission==='granted').catch(()=>{});

  // Only invite on Home. Do not compete with the welcome, tutorials, or deep links.
  if(!document.body.classList.contains('kingdom-home')||location.hash||!dialog.showModal)return;
  function invite(){
    if(linked()||read(offered)||read(hint)||Notification.permission==='denied'||location.hash)return;
    if(document.hidden){document.addEventListener('visibilitychange',invite,{once:true});return}
    const occupied=document.querySelector('dialog[open],.game-hud-overlay.is-open,.home-panel-overlay[aria-hidden="false"]')||
      ['adminMessageOverlay','modalGlobalOverlay'].some(id=>document.getElementById(id)?.getClientRects().length);
    if(occupied||window.homeAlertsPending?.()||busy){
      setTimeout(invite,1000);return;
    }
    const art=dialog.querySelector('.kp-art img');
    art.onerror=()=>art.parentElement.hidden=true;
    art.src=new URL('imgs/mobile/pulse-invite-v1.webp',root);
    markOffered();dialog.showModal();
  }
  setTimeout(invite,1600);
})();
