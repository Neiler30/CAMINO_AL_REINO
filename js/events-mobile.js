(() => {
  'use strict';
  const tabs = [...document.querySelectorAll('[data-event-tab]')];
  function selectTab(tab, focus = false) {
    tabs.forEach(item => {
      const selected = item === tab;
      item.setAttribute('aria-selected', String(selected));
      item.tabIndex = selected ? 0 : -1;
      document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
    });
    if (focus) tab.focus();
  }
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => selectTab(tab));
    tab.addEventListener('keydown', event => {
      const next = {ArrowRight:(index+1)%tabs.length, ArrowLeft:(index+tabs.length-1)%tabs.length, Home:0, End:tabs.length-1}[event.key];
      if (next !== undefined) { event.preventDefault(); selectTab(tabs[next], true); }
    });
  });

  document.querySelectorAll('[data-event-sheet]').forEach(button => {
    button.addEventListener('click', () => {
      const dialog = document.getElementById('event-sheet-' + button.dataset.eventSheet);
      if (!dialog || dialog.open) return;
      dialog.showModal();
      dialog.addEventListener('close', () => button.focus({preventScroll:true}), {once:true});
    });
  });
  document.querySelectorAll('.event-sheet').forEach(dialog => {
    dialog.querySelectorAll('.event-sheet-close').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', event => {
      const rect=dialog.getBoundingClientRect();
      if(event.target===dialog && (event.clientY<rect.top || event.clientX<rect.left || event.clientX>rect.right)) dialog.close();
    });
  });

  const claim=document.querySelector('#event-claim');
  claim?.addEventListener('click', async()=>{
    const status=claim.nextElementSibling;
    claim.disabled=true;
    status.textContent='Comprobando tu premio…';
    try{
      const response=await fetch('../php/api/event_claim.php',{method:'POST',body:new URLSearchParams({...claim.dataset})});
      const data=await response.json();
      if(!response.ok)throw new Error(data.error);
      window.RealmGrowth?.rewardsChanged();
      claim.textContent='Premio recibido';
      status.textContent=data.summary;
      if(!data.already&&window.RewardShow){
        const modal=claim.closest('dialog');if(modal?.open)modal.close();
        await window.RewardShow.present({kind:'event',id:'event-'+claim.dataset.id,
          name:document.querySelector('.event-world-title h1')?.textContent||'Evento del Reino',
          cast:data.character?[data.character]:[],asset:'imgs/mobile/icons/events-v1.webp',
          items:[{name:data.summary}],rarity:'rare'});
        location.reload();
      }
    }catch(error){
      status.textContent=error.message||'Inténtalo de nuevo.';
      claim.disabled=false;
    }
  });
  // Server-relative clock: independent of the phone's clock and timezone.
  const received = performance.now();
  const cards = [...document.querySelectorAll('[data-event-state]')];
  const visibleArt = new IntersectionObserver(entries => {
    entries.forEach(entry => entry.target.classList.toggle('is-in-view', entry.isIntersecting));
  }, {root:document.querySelector('.event-scene'), threshold:0});
  document.querySelectorAll('.event-adventure').forEach(card=>visibleArt.observe(card));
  const labels = {live:'En curso',future:'Próximamente',ended:'Finalizado',paused:'En pausa'};
  function updateClocks() {
    const elapsed = (performance.now()-received)/1000;
    cards.forEach(card => {
      const now = Number(card.dataset.now) + elapsed;
      const start = Number(card.dataset.start), end = Number(card.dataset.end);
      const previous = card.dataset.eventState;
      const state = previous==='paused' ? 'paused' : now>=end ? 'ended' : now<start ? 'future' : 'live';
      if(state!==previous && (tabs.length||claim||document.querySelector('.event-departure'))){location.reload();return;}
      card.dataset.eventState=state;
      const label=card.querySelector('[data-state-label]');
      if(label)label.textContent=labels[state];
      const counter=card.querySelector('[data-countdown]');
      if(counter){
        if(state==='live'||state==='future'){
          const left=Math.max(0,Math.ceil((state==='future'?start:end)-now));
          const days=Math.floor(left/86400), hours=Math.floor(left%86400/3600), minutes=Math.floor(left%3600/60);
          const display=days ? days+' d · '+hours+' h' : hours ? hours+' h · '+minutes+' min' : minutes+' min · '+left%60+' s';
          counter.textContent=(state==='future'?'Abre en ':'')+display;
          counter.setAttribute('aria-label',(state==='future'?'Comienza en ':'Termina en ')+display);
        }else counter.textContent=labels[state];
      }
      if(state==='ended'){
        const enter=card.querySelector('[data-event-enter]');
        if(enter){ enter.removeAttribute('href');enter.setAttribute('aria-disabled','true');enter.textContent='Evento finalizado'; }
      }
      // Starting events need a fresh server-rendered page, never a fabricated entry state.
      if(previous==='future' && state==='live'){
        const message=card.querySelector('[data-state-message]');
        if(message){message.textContent='El evento acaba de comenzar.';const action=card.querySelector('.event-primary');action.href=location.href;action.textContent='Actualizar evento';}
      }
    });
    // Keep counts truthful if a boundary is crossed while the listing remains open.
    tabs.forEach(tab=>{
      const panel=document.getElementById(tab.getAttribute('aria-controls'));
      const count=panel.querySelectorAll('.event-adventure[data-event-state="'+tab.dataset.eventTab+'"]').length;
      tab.querySelector('span').textContent=count;
    });
  }
  let timer;
  function resume(){clearInterval(timer);document.body.classList.toggle('event-animations-paused',document.hidden);if(!document.hidden){updateClocks();timer=setInterval(updateClocks,1000);}}
  document.addEventListener('visibilitychange',resume);
  window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
  window.addEventListener('pagehide',()=>clearInterval(timer));
  resume();
})();
