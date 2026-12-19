/* Shared promise-based player interactions. Never replaces synchronous browser APIs. */
(() => {
  let queue=Promise.resolve(),toastTimer;
  const prefix=document.querySelector('.game-shared-top')?.dataset.basePath||'';
  function open(options){
    return new Promise(resolve=>{
      const previous=document.activeElement;
      const dialog=document.createElement('dialog');dialog.className='game-action-sheet';
      dialog.setAttribute('aria-labelledby','game-action-title');dialog.setAttribute('aria-describedby','game-action-copy');
      const content=document.createElement('section');content.className='game-action-content';
      const handle=document.createElement('span');handle.className='game-sheet-handle';handle.setAttribute('aria-hidden','true');
      const icon=new Image();icon.className='game-action-art';if(!options.discipline)icon.src=prefix+'imgs/mobile/icons/'+(options.danger?'path':'bible')+'-v1.webp';icon.alt='';
      const title=document.createElement('h2');title.id='game-action-title';title.textContent=options.title||'Un momento';
      const copy=document.createElement('p');copy.id='game-action-copy';copy.textContent=options.message||'';
      const actions=document.createElement('div');actions.className='game-action-buttons';
      const cancel=document.createElement('button');cancel.type='button';cancel.className='game-action-cancel';cancel.textContent=options.cancelText||'Seguir aquí';
      const accept=document.createElement('button');accept.type='button';accept.className='game-action-accept'+(options.danger?' is-danger':'');accept.textContent=options.confirmText||'Continuar';
      if(!options.notice)actions.append(cancel);
      actions.append(accept);content.append(handle,icon,title,copy,actions);
      if(options.discipline){
        window.Discipline.decorate(content,options.discipline);
        dialog.classList.add('ds-sheet');
        dialog.setAttribute('aria-describedby','game-action-copy ds-effects ds-note');
      }
      dialog.append(content);document.body.append(dialog);
      let result=false;
      cancel.onclick=()=>dialog.close();accept.onclick=()=>{result=true;dialog.close();};
      dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});
      dialog.addEventListener('close',()=>{dialog.remove();if(previous?.isConnected)previous.focus({preventScroll:true});resolve(result);},{once:true});
      dialog.showModal();
      if(options.discipline || options.warning) window.audio?.tap('warning');
      (options.notice?accept:cancel).focus();
    });
  }
  function enqueue(options){const next=queue.then(()=>open(options));queue=next.catch(()=>{});return next;}
  window.GameDialog={
    confirm:options=>enqueue(typeof options==='string'?{message:options}:options),
    alert:(message,title='Un momento')=>enqueue({title,message,notice:true,confirmText:'Entendido'}),
    toast(message,error=false,parts=null){
      let el=document.getElementById('game-feedback');
      if(!el){el=document.createElement('div');el.id='game-feedback';el.className='game-feedback';el.setAttribute('role','status');el.setAttribute('aria-live','polite');document.body.append(el);}
      el.replaceChildren(...(parts||[message]));el.classList.toggle('ds-notice',!!parts);el.classList.toggle('is-error',error);el.classList.add('is-visible');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('is-visible'),parts?5400:3500);
    }
  };
})();
