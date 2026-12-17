/* Daily reading: presentation only; the existing endpoint chooses the verse. */
(() => {
  const root=new URL('../',document.currentScript.src),asset=p=>new URL(p,root).href;
  let active;
  const make=(tag,cls,text)=>{const e=document.createElement(tag);e.className=cls;if(text!==undefined)e.textContent=text;return e;};
  window.showVerse=()=>{
    if(active?.open)return;
    const previous=document.activeElement,dialog=make('dialog','daily-word');active=dialog;
    dialog.setAttribute('aria-labelledby','daily-word-title');
    const panel=make('section','daily-word-panel'),header=make('header','daily-word-header');
    const handle=make('span','daily-word-handle');handle.setAttribute('aria-hidden','true');
    const close=make('button','daily-word-close','×');close.type='button';close.setAttribute('aria-label','Cerrar La Palabra');close.onclick=()=>dialog.close();
    const art=new Image();art.src=asset('imgs/mobile/icons/bible-v1.webp');art.alt='';art.width=96;art.height=96;
    const title=make('h2','daily-word-title','La Palabra');title.id='daily-word-title';
    header.append(handle,close,art,title);
    const content=make('div','daily-word-content'),kicker=make('p','daily-word-kicker','VERSÍCULO DEL DÍA');
    const reading=make('figure','daily-word-reading'),quote=make('blockquote','daily-word-quote'),reference=make('figcaption','daily-word-reference');
    const status=make('p','daily-word-status','Preparando tu lectura…');status.setAttribute('role','status');
    reading.setAttribute('aria-busy','true');reading.append(quote,reference);
    const pause=make('p','daily-word-pause','Haz una pausa. ¿Cómo puedes vivir esta palabra hoy?');pause.hidden=true;
    const retry=make('button','daily-word-retry','Volver a cargar');retry.type='button';retry.hidden=true;
    const actions=make('div','daily-word-actions'),done=make('button','daily-word-primary','Seguir mi camino'),copy=make('button','daily-word-copy','Copiar versículo');
    done.type=copy.type='button';copy.disabled=true;done.onclick=()=>dialog.close();actions.append(done,copy);
    content.append(kicker,reading,pause,status,retry,actions);panel.append(header,content);dialog.append(panel);
    let controller,timeout,disposed=false,current=null;
    async function load(){
      controller?.abort();clearTimeout(timeout);const request=controller=new AbortController();
      status.textContent='Preparando tu lectura…';retry.hidden=true;copy.disabled=true;reading.setAttribute('aria-busy','true');
      timeout=setTimeout(()=>request.abort(),8000);
      try{
        const response=await fetch(asset('php/api/daily_verse.php'),{cache:'no-store',signal:request.signal});
        if(!response.ok)throw new Error('verse');const data=await response.json();
        if(typeof data.text!=='string'||!data.text.trim()||typeof data.reference!=='string'||!data.reference.trim())throw new Error('verse');
        if(disposed||request!==controller)return;
        current=data;kicker.textContent='VERSÍCULO DEL DÍA';status.textContent='';
      }catch{
        if(disposed||request!==controller)return;
        current={text:'Lámpara es a mis pies tu palabra, y lumbrera a mi camino.',reference:'Salmo 119:105'};
        kicker.textContent='UNA PALABRA PARA TU CAMINO';status.textContent='No pudimos cargar la lectura de hoy. Mientras tanto, te acompañamos con este salmo.';retry.hidden=false;
      }finally{clearTimeout(timeout);}
      quote.textContent=current.text;reference.textContent=current.reference;reading.setAttribute('aria-busy','false');pause.hidden=false;copy.disabled=false;
    }
    retry.onclick=load;
    copy.onclick=async()=>{
      if(!current)return;
      try{await navigator.clipboard.writeText(`«${current.text}» — ${current.reference}`);if(!disposed)status.textContent='Versículo copiado.';}
      catch{if(!disposed)status.textContent='No se pudo copiar. Mantén pulsado el versículo para seleccionar el texto.';}
    };
    dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
    dialog.addEventListener('close',()=>{disposed=true;controller?.abort();clearTimeout(timeout);dialog.remove();if(active===dialog)active=null;if(previous?.isConnected)previous.focus({preventScroll:true});},{once:true});
    document.body.append(dialog);dialog.showModal();close.focus({preventScroll:true});load();
  };
  window.closeVerse=()=>active?.close();
})();
