(() => {
  const byId = id => document.getElementById(id);
  let previousFocus = null;
  const basePath = document.querySelector('.game-shared-top')?.dataset.basePath || '';
  const audioAvailable = () => typeof audio !== 'undefined';

  function updateToggle(kind, enabled) {
    const toggle = byId(kind === 'music' ? 'gameHudMusicToggle' : 'gameHudSoundToggle');
    const status = byId(kind === 'music' ? 'gameHudMusicStatus' : 'gameHudSoundStatus');
    if (!toggle || !status) return;
    toggle.classList.toggle('is-on', enabled);
    toggle.setAttribute('aria-pressed', String(enabled));
    status.textContent = kind === 'music' ? (enabled ? 'Activada' : 'Desactivada') : (enabled ? 'Activados' : 'Desactivados');
  }

  function renderMixer() {
    if (!window.audio?.getVolume) return;
    for (const slider of document.querySelectorAll('[data-mix]')) {
      const key = slider.dataset.mix;
      slider.value = Math.round(audio.getVolume(key)*100);
      slider.setAttribute('aria-valuetext', slider.value+' %');
      slider.closest('.realm-mix-row').querySelector('output').textContent = slider.value+'%';
    }
    for (const mute of document.querySelectorAll('[data-mix-toggle]'))
      mute.setAttribute('aria-pressed', String(audio.isEnabled(mute.dataset.mixToggle)));
  }
  document.addEventListener('input', event => {
    const slider = event.target.closest('[data-mix]');
    if (!slider || !window.audio) return;
    audio.setVolume(slider.dataset.mix, slider.valueAsNumber/100);
    renderMixer();
  });
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-mix-toggle]');
    if (!button || !window.audio) return;
    const key = button.dataset.mixToggle;
    audio.setEnabled(key, !audio.isEnabled(key));
    renderMixer();
  });
  renderMixer();
  window.openGameSettings = function () {
    renderMixer();
    updateToggle('music', localStorage.getItem('musicEnabled') !== 'false');
    updateToggle('sound', localStorage.getItem('soundEnabled') !== 'false');
    openPanel('gameHudSettings');
  };

  window.openGameNotifications = async function () {
    openPanel('gameHudNotifications');
    await refreshBadge();
  };

  window.closeGameHudPanel = function (id) {
    const panel = byId(id);
    if (!panel) return;
    panel.classList.remove('is-open');
    panel.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('game-hud-panel-open');
    previousFocus?.focus();
  };

  window.toggleGameHudSetting = function (kind) {
    const key = kind === 'music' ? 'musicEnabled' : 'soundEnabled';
    const enabled = localStorage.getItem(key) === 'false';
    localStorage.setItem(key, String(enabled));
    if (audioAvailable()) {
      if (kind === 'music' && typeof audio.updateMusicState === 'function') audio.updateMusicState(enabled);
      if (kind === 'sound' && typeof audio.updateSoundState === 'function') audio.updateSoundState(enabled);
    }
    updateToggle(kind, enabled);
  };

  window.gameHudLogout = async function () {
    if (!await GameDialog.confirm({title:'¿Hasta pronto?',message:'Tu progreso está guardado. ¿Quieres cerrar la sesión?',confirmText:'Cerrar sesión',cancelText:'Seguir jugando',danger:true})) return;
    if(typeof window.requestGameNavigation==='function')window.requestGameNavigation(basePath+'salir');
    else window.location.href = basePath + 'salir';
  };

  function openPanel(id) {
    const panel = byId(id);
    if (!panel) return;
    previousFocus = document.activeElement;
    panel.classList.add('is-open');
    panel.setAttribute('aria-hidden', 'false');
    document.body.classList.add('game-hud-panel-open');
    panel.querySelector('button')?.focus();
  }

  let rendered='';
  const dismissedInvites=new Set();
  function renderNotifications(result){
    const list=byId('gameHudNotificationList');
    if(!list||list.querySelector('button:disabled'))return;
    const key=JSON.stringify(result.data);
    if(rendered===key&&list.querySelector('article'))return;
    rendered=key;
    const scroll=list.scrollTop;
    const focused=document.activeElement;
    const focusId=focused?.closest('.game-hud-notification')?.dataset.id;
    const label=focusId&&focused.textContent;
    list.replaceChildren();
    try {
      const notifications = Array.isArray(result.data) ? result.data.filter(item => item.type !== 'admin_alert') : [];
      if (!result.success || notifications.length === 0) {
        list.innerHTML = '<p class="game-hud-empty">No tienes notificaciones nuevas.</p>';
        return;
      }
      for (const notification of notifications) {
        const item = document.createElement('article');
        item.className = 'game-hud-notification';
        item.dataset.id=notification.id;
        if (notification.is_read == 0) item.classList.add('is-unread');
        const message = document.createElement('p');
        message.textContent = String(notification.message || 'Tienes un nuevo aviso.');
        const extra = notification.extra && typeof notification.extra === 'object' ? notification.extra : {};
        if (extra.image) {
          const art = document.createElement('img');
          art.className = 'game-hud-notification-art' + (extra.image_type === 'shield' ? ' is-shield' : '');
          art.src = basePath + String(extra.image).replace(/^\/+/, '');
          art.alt = '';
          art.onerror = () => art.remove();
          item.appendChild(art);
        }
        const content = document.createElement('div');
        content.className = 'game-hud-notification-content';
        if (notification.type === 'game_release') {
          const source = document.createElement('strong');
          source.textContent = 'Servidor · Camino al Reino';
          const link = document.createElement('a');
          link.className = 'game-release-link';
          link.href = basePath + 'documentacion?desde=juego' + (extra.guide ? '' : '#publicacion-' + Number(notification.related_id));
          link.textContent = extra.guide ? 'Abrir la guía completa ›' : 'Ver novedades ›';
          if (extra.guide) {
            item.style.cursor = 'pointer';
            item.addEventListener('click', event => {
              if (!event.target.closest('button, a')) link.click();
            });
          }
          content.append(source, message, link);
        } else {
          content.appendChild(message);
        }
        const status = String(extra.status || 'pendiente').toLowerCase();
        const dismissed=notification.type==='room_invite' && dismissedInvites.has(notification.id);
        const pending = !dismissed && ['pendiente', 'pending'].includes(status);
        const actionType = ({ friend_request: 'friend', group_invite: 'group_invite', join_request: 'join_request', room_invite: 'room_invite' })[notification.type];
        if (pending && actionType && (notification.type !== 'room_invite' || extra.room_code)) {
          const actions = document.createElement('div');
          actions.className = 'game-hud-notification-actions';
          const accept = document.createElement('button');
          accept.type = 'button';
          accept.textContent = notification.type === 'group_invite' || notification.type === 'room_invite' ? 'Unirse' : 'Aceptar';
          accept.addEventListener('click', () => respondNotification(notification, actionType, true, item, actions));
          const reject = document.createElement('button');
          reject.type = 'button';
          reject.textContent = 'Rechazar';
          reject.className = 'is-secondary';
          reject.addEventListener('click', () => respondNotification(notification, actionType, false, item, actions));
          actions.append(accept, reject);
          content.appendChild(actions);
        } else if (pending && notification.type === 'room_invite') {
          const unavailable = document.createElement('small');
          unavailable.textContent = 'Invitación no disponible';
          content.appendChild(unavailable);
        } else if (actionType && !pending) {
          const state = document.createElement('small');
          state.textContent = status === 'expirada' ? 'Ya no disponible' :
            ['aceptada', 'accepted', 'aceptado'].includes(status) ? 'Aceptado' : 'Rechazado';
          content.appendChild(state);
        } else if (notification.is_read == 0) {
          const read = document.createElement('button');
          read.type = 'button';
          read.textContent = 'Marcar como leída';
          read.addEventListener('click', () => markRead(notification.id, item, read));
          content.appendChild(read);
        }
        item.appendChild(content);
        list.appendChild(item);
        if(focusId===item.dataset.id){
          [...item.querySelectorAll('button,a')].find(el=>el.textContent===label)?.focus({preventScroll:true});
        }
      }
      list.scrollTop=scroll;
    } catch (error) {
      list.innerHTML = '<p class="game-hud-empty">No se pudieron cargar los avisos. Intenta de nuevo.</p>';
    }
  }

  async function markRead(id, item, button) {
    button.disabled = true;
    try {
      await fetch(basePath + 'php/api/mark_notification_read.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ notification_id: id })
      });
      item.classList.remove('is-unread');
      button.remove();
      refreshBadge();
    } catch (_) { button.disabled = false; }
  }

  async function respondNotification(notification, type, accept, item, actions) {
    const action = type === 'join_request' ? (accept ? 'accept' : 'reject') : (accept ? 'aceptar' : 'rechazar');
    let endpoint = '';
    let body = {};
    if (type === 'friend') { endpoint = 'respond_friend_request.php'; body = { request_id: notification.related_id, action }; }
    if (type === 'group_invite') { endpoint = 'respond_group_invitation.php'; body = { invitation_id: notification.related_id, action }; }
    if (type === 'join_request') { endpoint = 'respond_join_request.php'; body = { request_id: notification.related_id, action }; }
    if (type === 'room_invite' && accept) { endpoint = 'join_room.php'; body = { room_code: notification.extra.room_code }; }
    const buttons = [...actions.querySelectorAll('button')];
    buttons.forEach(button => { button.disabled = true; });
    try {
      let result = { success: true };
      if (endpoint) {
        const response = await fetch(basePath + 'php/api/' + endpoint, {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body)
        });
        result = await response.json();
      }
      if (!result.success) throw new Error(result.message || 'No se pudo responder la invitación.');
      await fetch(basePath + 'php/api/mark_notification_read.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ notification_id: notification.id })
      });
      item.classList.remove('is-unread');
      if(type==='room_invite'&&!accept)dismissedInvites.add(notification.id);
      actions.replaceChildren();
      const state = document.createElement('small');
      state.textContent = accept ? 'Aceptado' : 'Rechazado';
      actions.appendChild(state);
      refreshBadge();
      if (type === 'room_invite' && accept) window.location.href = basePath + 'jugar?modo=sala&room=' + encodeURIComponent(notification.extra.room_code);
    } catch (error) {
      GameDialog.alert(error.message || 'Error de conexión.');
      buttons.forEach(button => { button.disabled = false; });
    }
  }

  let stamp='',lastFull=0,refreshTimer,request,failed=0,forceNext=false,seen=null;
  function scheduleRefresh(){
    clearTimeout(refreshTimer);
    if(document.hidden||!navigator.onLine)return;
    const normal=navigator.connection?.saveData?7000:3000;
    refreshTimer=setTimeout(()=>refreshBadge(forceNext),forceNext?0:Math.min(60000,normal*2**failed));
  }
  async function refreshBadge(force=true){
    if(request){forceNext ||= force;return request}
    forceNext=false;
    clearTimeout(refreshTimer);
    request=(async()=>{
      try{
        const full=force||performance.now()-lastFull>=30000;
        const response=await fetch(basePath+'php/api/get_notifications.php?watch='+(full?'':stamp),
          {cache:'no-store',signal:AbortSignal.timeout?.(10000)});
        if(response.status===204){failed=0;return}
        const result=await response.json();
        if(!response.ok||!result.success||!Array.isArray(result.data))throw Error('Avisos no disponibles');
        failed=0;lastFull=performance.now();
        stamp=response.headers.get('X-Notice-Stamp')||'';
        const fresh=seen&&result.data.find(n=>!seen.has(n.id)&&n.is_read==0&&
          ['room_invite','friend_request','group_invite','join_request'].includes(n.type)&&
          ['pendiente','pending'].includes(n.extra?.status||'pendiente'));
        seen=new Set(result.data.map(n=>n.id));
        if(fresh&&!document.hidden&&!document.querySelector('dialog[open],.game-hud-overlay.is-open'))
          window.GameDialog?.toast?.(fresh.message);
        updateBadges(result);
        window.receiveHomeNotifications?.(result);
        if(byId('gameHudNotifications')?.classList.contains('is-open'))renderNotifications(result);
      }catch(_){
        failed=Math.min(5,failed+1);
        window.receiveHomeNotifications?.({success:false});
        const list=byId('gameHudNotificationList');
        if(list&&!list.querySelector('article'))list.textContent='No se pudieron cargar los avisos. Reintentando…';
      }finally{request=null;scheduleRefresh()}
    })();
    return request;
  }

  function updateBadges(result){
      window.audio?.observeNotifications?.(result.data);
      const ds=result.data?.find?.(n=>n.is_read==0&&n.type?.startsWith('discipline_'));
      if(ds&&window.GameDialog&&!document.hidden&&!document.querySelector('dialog[open]')){
        const key='car:discipline:notice';
        if(localStorage.getItem(key)!==String(ds.id)){
          localStorage.setItem(key,String(ds.id));
          if(window.Discipline)Discipline.notice(ds.type,ds.message);else GameDialog.toast(ds.message);
        }
      }
      const unread = (Array.isArray(result.data) ? result.data : []).filter(n => n.is_read == 0 && n.type !== 'admin_alert').length;
      const badge = byId('gameHudNotifBadge');
      if (badge) {
        badge.textContent = unread > 99 ? '99+' : String(unread);
        badge.hidden = unread === 0;
      }
      const homeBadge = byId('notifBadge');
      if (homeBadge) {
        homeBadge.textContent = String(unread);
        homeBadge.style.display = unread ? 'flex' : 'none';
      }
  }

  document.addEventListener('keydown', event => {
    if(document.querySelector('dialog[open]'))return;
    if (event.key === 'Tab') {
      const panel = document.querySelector('.game-hud-overlay.is-open');
      if (panel) {
        const controls = [...panel.querySelectorAll('button:not(:disabled), a[href], input')].filter(el => el.getClientRects().length);
        const first = controls[0], last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
      }
    }
    if (event.key === 'Escape') {
      document.querySelectorAll('.game-hud-overlay.is-open').forEach(panel => window.closeGameHudPanel(panel.id));
    }
  });

  document.addEventListener('click',event=>{
    const link=event.target.closest('.game-shared-bottom a,.game-hud-brand,.game-hud-player,.game-admin-entry[href],.game-release-link');
    if(link && typeof window.requestGameNavigation==='function' && !event.ctrlKey && !event.metaKey){event.preventDefault();window.requestGameNavigation(link.getAttribute('href'));}
  });

  const encounters=byId('hud-encounters');
  if(encounters){
    const buttons=[...encounters.querySelectorAll('[data-view]')],status=encounters.querySelector('[role=status]');
    const updateView=mode=>{
      buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===mode)));
      status.textContent={normal:'Según tu progreso',all:'Prueba sin premios ni progreso',none:'Encuentros ocultos'}[mode];
    };
    encounters.addEventListener('maploaded',e=>updateView(e.detail));
    for(const button of buttons)button.addEventListener('click',async()=>{
      buttons.forEach(b=>b.disabled=true);
      try{
        const response=await fetch(basePath+'php/api/stories.php',{method:'POST',
          headers:{'Content-Type':'application/json','X-CSRF-Token':encounters.dataset.csrf},
          body:JSON.stringify({action:'mapMode',modeId:button.dataset.view})});
        const result=await response.json();
        if(!response.ok||result.error)throw Error(result.error||'Vuelve a intentarlo.');
        updateView(result.modeId);
        if(encounters.dataset.map){
          window.closeGameHudPanel('gameHudSettings');
          encounters.dispatchEvent(new CustomEvent('mapview',{detail:result.modeId}));
        }else if(result.modeId==='all')window.location.assign(basePath+'camino#encuentros');
      }catch(error){status.textContent=error.message;}
      finally{buttons.forEach(b=>b.disabled=false);}
    });
  }
  document.querySelector('#ranking-preview-toggle')?.addEventListener('click',async event=>{
    const button=event.currentTarget,status=byId('ranking-preview-status');button.disabled=true;
    try{const response=await fetch(basePath+'php/api/ranking_preview.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({enabled:button.getAttribute('aria-pressed')!=='true',csrf:button.dataset.csrf})});const data=await response.json();if(!response.ok)throw new Error(data.error||'No se pudo cambiar la vista');window.location.assign(basePath+'ranking');}
    catch(error){status.hidden=false;status.textContent=error.message;button.disabled=false;}
  });

  document.addEventListener('DOMContentLoaded', () => {
    if (!byId('gameHudNotifBadge') && !byId('notifBadge')) return;
    const resume=()=>{if(!document.hidden&&navigator.onLine)refreshBadge(false);else clearTimeout(refreshTimer)};
    document.addEventListener('visibilitychange',resume);
    window.addEventListener('online',resume);
    window.addEventListener('offline',resume);
    window.addEventListener('pageshow',e=>{if(e.persisted)resume()});
    window.addEventListener('pagehide',()=>clearTimeout(refreshTimer));
    window.checkUnreadNotifications=refreshBadge;
    if(!document.hidden)refreshBadge();
  });
})();
