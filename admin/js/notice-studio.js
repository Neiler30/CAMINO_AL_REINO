(() => {
  'use strict';
  const $ = s => document.querySelector(s);
  const all = s => [...document.querySelectorAll(s)];
  const {templates, modals, nowLocal, csrf} = JSON.parse($('#ns-data').textContent);
  const editor = $('#ns-compose'), fields = editor.elements, preset = $('#ns-preset');
  const dialog = $('[data-studio]'), sample = $('#ns-sample'), upload = $('#ns-upload');
  const error = $('.ns-save [role=alert]'), confirmBox = $('#ns-confirm');
  const fallback = '../imgs/mobile/dispatch-dove-v1.webp';
  const loadedAt = performance.now();
  // Usamos una escala UTC solo para sumar minutos a la hora civil de Bogotá.
  const localNow = () => new Date(Date.parse(nowLocal.replace(' ', 'T')+'Z') + performance.now()-loadedAt).toISOString().slice(0,16);
  const display = date => date.slice(8,10)+'/'+date.slice(5,7)+'/'+date.slice(0,4)+' · '+date.slice(11,16);
  const artPath = url => /^(https?:\/\/|blob:)/i.test(url) ? url : url.startsWith('imgs/') ? '../'+url : fallback;
  let file, objectURL, busy=false, dirty=false, lastTemplate='';
  function confirmAction(title, message, accept) {
    confirmBox.querySelector('h3').textContent=title;
    confirmBox.querySelector('p').textContent=message;
    confirmBox.querySelector('.gold').textContent=accept;
    confirmBox.returnValue='';
    return new Promise(resolve=>{
      confirmBox.addEventListener('close',()=>resolve(confirmBox.returnValue==='yes'), {once:true});
      confirmBox.showModal();
    });
  }
  function warn(text='') {
    error.textContent=text;
    error.hidden=!text;
  }
  function page(id) {
    const flash=$('.studio > .news-flash');
    if(flash && flash.dataset.tab && flash.dataset.tab!==id)flash.remove();
    else if(flash)flash.dataset.tab=id;
    for (const [name,node] of Object.entries({manuales:$('#manuales'),publicaciones:$('[data-version]'),mensajes:$('#mensajes'),editor:$('#editor')})) {
      node.hidden=id!==name;
    }
    all('.ns-tabs a').forEach(a=>a.setAttribute('aria-current',a.hash==='#'+(id==='editor'?'manuales':id)?'page':'false'));
    history.replaceState(null,'',location.pathname+(id==='manuales'?'':'#'+id));
    window.scrollTo(0,0);
  }
  async function leave(id) {
    if(busy || (dirty && !await confirmAction('¿Descartar los cambios?', 'Los cambios del editor aún no se han guardado.', 'Descartar'))) return;
    dirty=false;
    clearUpload();
    page(id);
  }
  all('.ns-tabs a,.news-tools a').forEach(a=>a.onclick=e=>{e.preventDefault();leave(a.hash.slice(1))});
  $('[data-cancel]').onclick=()=>leave('manuales');
  window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
  $('[data-show]').onclick=e=>{
    const expanded=$('.ns-templates').classList.toggle('expanded');
    e.currentTarget.textContent=expanded?'Ver menos':'Ver todas ('+templates.length+')';
  };
  function filter() {
    let visible=0;
    const normalize=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    const query=normalize($('#ns-find').value.trim()), state=$('#ns-filter').value;
    all('[data-index]').forEach(el=>{
      const row=modals[el.dataset.index];
      el.hidden=!!((state&&row.state!==state)||!normalize([row.titulo,row.category,row.event_name,row.mensaje].join(' ')).includes(query));
      if(!el.hidden) visible++;
    });
    $('#ns-empty').hidden=visible>0;
  }
  $('#ns-find').oninput=filter;
  $('#ns-filter').onchange=filter;
  filter();
  function clearUpload() {
    if(objectURL) URL.revokeObjectURL(objectURL);
    file=objectURL=null;
    upload.value='';
  }
  function paint(node,row) {
    const img=node.querySelector('img'), path=artPath(row.imagen||'');
    if(img.getAttribute('src')!==path) {
      img.onerror=()=>{img.onerror=null;img.src=fallback};
      img.src=path;
    }
    node.querySelector('span').textContent=row.category?.trim()||'Aviso del Reino';
    node.querySelector('h2').textContent=row.titulo?.trim()||'Título del aviso';
    node.querySelector('p').textContent=row.mensaje?.trim()||'Aquí aparecerá tu mensaje.';
    node.querySelector('.dispatch-accept').textContent=(row.evento_id || row.destination!=='close')?'Ver detalle':'Entendido';
  }
  function preview(row) {
    paint(dialog,row);
    dialog.showModal();
    dialog.scrollTop=0;
  }
  dialog.querySelectorAll('button').forEach(btn=>btn.onclick=()=>dialog.close());
  function values() {
    const row=Object.fromEntries(new FormData(editor));
    if(objectURL) row.imagen=objectURL;
    return row;
  }
  function update() {
    const event=fields.destination.value==='evento';
    fields.evento_id.closest('label').hidden=!event;
    fields.evento_id.disabled=!event;
    fields.evento_id.required=event;
    paint(sample,values());
    $('#ns-target').textContent='Acción · '+(event?fields.evento_id:fields.destination).selectedOptions[0]?.textContent;
    $('#ns-length').textContent=fields.mensaje.value.length+' / 3000 caracteres';
    all('[data-art]').forEach(b=>b.setAttribute('aria-pressed',String(!file && b.dataset.art===fields.imagen.value)));
    const start=fields.scheduled_at.value, end=fields.expires_at.value;
    const future=start&&start>localNow();
    $('#ns-schedule').textContent=(future?'Desde '+display(start):'Al publicar')+(end?' hasta el '+display(end):' · Sin fecha de cierre');
    $('.ns-save .gold').textContent=future?'Programar':fields.id.value?'Guardar activo':'Publicar';
  }
  function template(i) {
    const [category,art,destination,titulo,mensaje]=templates[i];
    clearUpload();
    for(const [key,value] of Object.entries({category,imagen:'imgs/mobile/'+art+'.webp',destination,titulo,mensaje})) fields[key].value=value;
    preset.value=lastTemplate=String(i);
  }
  function openEditor(row=null,duplicate=false,index=null) {
    editor.reset();
    clearUpload();
    warn();
    lastTemplate=preset.value='';
    fields.id.value=fields.revision.value='';
    fields.imagen.value='imgs/mobile/dispatch-dove-v1.webp';
    $('#ns-title').textContent=row?(duplicate?'Duplicar aviso':'Editar aviso #'+row.id):'Crear modal';
    if(row) {
      for (const key of ['titulo','mensaje','category','destination','evento_id','imagen','modo_envio']) fields[key].value=row[key]??'';
      if(row.modo_envio==='scheduled_once') fields.modo_envio.value='once';
      if(!duplicate) {
        fields.id.value=row.id;
        fields.revision.value=row.revision;
        for(const key of ['scheduled_at','expires_at']) fields[key].value=(row[key]||'').replace(' ','T').slice(0,16);
      }
    }
    if(index!==null) template(index);
    $('#ns-url').open=/^https?:/i.test(fields.imagen.value);
    dirty=false;
    page('editor');
    update();
  }
  $('[data-new]').onclick=()=>openEditor();
  all('[data-template]').forEach(b=>b.onclick=()=>openEditor(null,false,b.dataset.template));
  all('[data-index]').forEach(el=>{
    const row=modals[el.dataset.index];
    el.querySelector('[data-view]').onclick=()=>preview(row);
    el.querySelector('[data-edit]').onclick=()=>openEditor(row);
    el.querySelector('[data-copy]').onclick=()=>openEditor(row,true);
    el.querySelector('form').onsubmit=async e=>{
      e.preventDefault();
      const operation=e.submitter.value;
      if(operation==='delete'&&!await confirmAction('¿Eliminar este modal?',row.titulo+' · Esta acción no se puede deshacer.','Eliminar'))return;
      if(operation==='enable'&&!await confirmAction('¿Activar este modal?',row.titulo+' · Se mostrará a todos los jugadores según su vigencia y frecuencia.','Activar'))return;
      const input=document.createElement('input');
      input.type='hidden';input.name='action';input.value=operation;
      e.target.append(input);e.target.submit();
    };
  });
  all('[data-test]').forEach(b=>b.onclick=()=>preview(values()));
  preset.onchange=async()=>{
    const i=preset.value;
    if(i===''){lastTemplate='';return}
    if((fields.titulo.value||fields.mensaje.value||file)&&!await confirmAction('¿Aplicar esta plantilla?', 'Reemplazará el texto, el destino y la portada. Conserva la programación.', 'Aplicar')) {
      preset.value=lastTemplate;return;
    }
    template(i);dirty=true;update();
  };
  all('[data-art]').forEach(b=>b.onclick=()=>{
    clearUpload();fields.imagen.value=b.dataset.art;$('#ns-url').open=false;dirty=true;update();
  });
  all('[data-days]').forEach(b=>b.onclick=()=>{
    const start=fields.scheduled_at.value>localNow()?fields.scheduled_at.value:localNow();
    fields.expires_at.value=b.dataset.days==='0'?'':new Date(Date.parse(start+'Z')+Number(b.dataset.days)*86400000).toISOString().slice(0,16);
    dirty=true;update();
  });
  editor.oninput=e=>{
    if(e.target===fields.imagen)clearUpload();
    dirty=true;warn();update();
  };
  async function optimize(source, type='image/webp') {
    if(!/^image\/(png|jpeg|webp)$/.test(source.type)||source.size>10000000)throw Error('Usa JPG, PNG o WebP de hasta 10 MB.');
    const img=await createImageBitmap(source);
    const scale=Math.min(1,1200/Math.max(img.width,img.height));
    const canvas=document.createElement('canvas');
    canvas.width=Math.max(1,Math.round(img.width*scale));canvas.height=Math.max(1,Math.round(img.height*scale));
    canvas.getContext('2d').drawImage(img,0,0,canvas.width,canvas.height);
    img.close();
    const blob=await new Promise(resolve=>canvas.toBlob(resolve,type,.84));
    if(!blob||blob.type!==type)throw Error('Tu navegador no pudo convertir esta imagen.');
    return blob;
  }
  upload.onchange=async()=>{
    const source=upload.files[0];if(!source)return;
    try {
      const blob=await optimize(source);
      if(source!==upload.files[0])return;
      clearUpload();file=blob;objectURL=URL.createObjectURL(blob);fields.imagen.value='';update();
    } catch {clearUpload();update();warn('No se pudo leer la imagen. Prueba con otra de hasta 10 MB.')}
  };
  editor.onsubmit=async e=>{
    e.preventDefault();
    if(busy||upload.files.length)return;
    const active=e.submitter?.value==='1';
    const start=fields.scheduled_at.value, end=fields.expires_at.value;
    if(end && (end<=start||active&&end<=localNow()))return warn('Revisa el cierre. Debe ser posterior al inicio y estar vigente para publicar.');
    if(active&&!await confirmAction('¿'+$('.ns-save .gold').textContent+' este aviso?', 'Todos los jugadores · Incluye notificación en dispositivos vinculados al publicar por primera vez · '+fields.modo_envio.selectedOptions[0].textContent+' · '+$('#ns-schedule').textContent, $('.ns-save .gold').textContent))return;
    const body=new FormData(editor);
    body.set('action','save');body.set('csrf',csrf);body.set('activo',active?'1':'0');
    if(file)body.set('cover',file,'portada.webp');
    busy=true;
    editor.inert=true;
    try{
      const res=await fetch('modales',{method:'POST',body});
      if(res.status===403)throw Error('Sesión vencida. Recarga el panel.');
      const data=await res.json();
      if(!data.ok)throw Error(data.message);
      dirty=false;
      history.replaceState(null,'',location.pathname);
      history.scrollRestoration='manual';
      location.reload();
    }catch(err){warn(err instanceof SyntaxError?'No se pudo guardar. Comprueba la conexión y el tamaño de la imagen.':err.message)}
    finally{busy=false;editor.inert=false}
  };
  const edit=modals.find(r=>r.id==new URLSearchParams(location.search).get('edit'));
  if(edit)openEditor(edit);
  else page(['#publicaciones','#mensajes'].includes(location.hash)?location.hash.slice(1):'manuales');
  // Los comunicados usan la bandeja de entrega existente y nunca crean un segundo modal.
  const direct=$('#ns-direct'), controls=direct.elements, bubble=$('#ns-bubble');
  const status=direct.querySelector('[role=status]');
  let pictures=[];
  function showMessage(){
    const image=controls.type.value==='image';
    $('[data-image]').hidden=!image;$('[data-text]').hidden=image;
    controls.body.required=!image;
    controls.url.disabled=!image||!!pictures.length;
    bubble.replaceChildren();
    if(image) {
      bubble.style.background='#103852';
      const links=pictures.length?pictures:[controls.url.value].filter(u=>/^https?:\/\//i.test(u));
      for (const src of links) {
        const img=new Image();img.src=src;img.alt='Imagen del comunicado';img.referrerPolicy='no-referrer';bubble.append(img);
      }
      if(!links.length)bubble.textContent='Elige una imagen para previsualizarla.';
    } else {
      bubble.style.background='linear-gradient(135deg,'+controls.gStart.value+','+controls.gEnd.value+')';
      const title=document.createElement('strong');title.textContent=controls.title.value||'Mensaje del Reino';
      const body=document.createElement('p');body.textContent=controls.body.value||'Escribe el mensaje para verlo aquí.';
      bubble.append(title,body);
    }
  }
  direct.oninput=showMessage;
  showMessage();
  controls.pictures.onchange=async()=>{
    direct.inert=true;
    pictures=[];
    try {
      for (const source of controls.pictures.files) {
        const blob=await optimize(source,'image/jpeg');
        const url=await new Promise((resolve,reject)=>{
          const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=reject;reader.readAsDataURL(blob);
        });
        pictures.push(url);
      }
    }catch{pictures=[];controls.pictures.value='';status.textContent='No se pudieron preparar las imágenes.'}
    finally{direct.inert=false;showMessage()}
  };
  direct.onsubmit=async e=>{
    e.preventDefault();
    const c=controls;
    const image=c.type.value==='image', when=c.when.value;
    if(when&&when<=localNow()){status.textContent='Elige una hora futura.';return}
    const batch=image?(pictures.length?pictures:[c.url.value].filter(u=>/^https?:\/\//i.test(u))).map(url=>({mode:'image',url}))
      :[{mode:'text',title:c.title.value.trim()||'Mensaje del Reino',body:c.body.value.trim(),gStart:c.gStart.value,gEnd:c.gEnd.value}];
    if(!batch.length||!image&&!batch[0].body){status.textContent='Completa el comunicado antes de enviar.';return}
    if(!await confirmAction(when?'¿Programar envío?':'¿Enviar ahora?', c.recipient.selectedOptions[0].textContent+' · '+batch.length+' mensaje(s) con notificación a dispositivos vinculados'+(when?' · '+display(when):''),when?'Programar':'Enviar'))return;
    direct.inert=true;
    let sent=0;
    try{
      for(const item of batch){
        const res=await fetch('../php/api/admin_send_notification.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
          body:JSON.stringify({user_id:c.recipient.value,type:'admin_alert',scheduled_at:when?when.replace('T',' ')+':00':null,
            message:JSON.stringify({...item,evento_id:Number(c.evento_id.value)||null,on_login:c.on_login.checked})})});
        if(!(await res.json()).success)throw Error();
        sent++;
      }
      status.textContent=when?'Comunicado programado.':'Envío completado.';
      direct.reset();pictures=[];showMessage();
    }catch{status.textContent='Se confirmaron '+sent+' de '+batch.length+' envíos. Revisa antes de reintentar.';pictures.splice(0,sent);showMessage()}
    finally{direct.inert=false}
  };
  let countdown;
  $('#ns-pending').onclick=async()=>{
    clearInterval(countdown);
    const list=$('#ns-upcoming');
    list.hidden=!list.hidden;if(list.hidden)return;
    list.textContent='Consultando…';
    try{
      const res=await fetch('../php/api/admin_list_scheduled_notifications.php',{cache:'no-store'});
      const data=await res.json();
      if(!data.success)throw Error();
      list.textContent=data.data.length?'Próximos envíos':'Sin comunicados pendientes.';
      const clocks=[];
      for(const row of data.data){
        const p=document.createElement('p'), clock=document.createElement('small');
        if(row.preview_mode==='image' && /^(https?:\/\/|data:image\/)/i.test(row.preview_image)){
          const img=new Image();
          img.src=row.preview_image;img.alt='';img.loading='lazy';img.referrerPolicy='no-referrer';
          p.append(img);
        }
        p.append(display(row.scheduled_at)+' · '+row.recipients_count+(row.recipients_count===1?' destinatario':' destinatarios')+' · '+row.preview,clock);
        list.append(p);
        clocks.push([clock,Date.parse(row.scheduled_at.replace(' ','T')+'Z')]);
      }
      const tick=()=>{
        const now=Date.parse(nowLocal.replace(' ','T')+'Z')+performance.now()-loadedAt;
        for(const [clock,end] of clocks) {
          const s=Math.max(0,Math.ceil((end-now)/1000));
          clock.textContent=s?'Faltan '+[Math.floor(s/3600),Math.floor(s/60)%60,s%60].map(v=>String(v).padStart(2,'0')).join(':'):'Hora de entrega alcanzada';
        }
      };
      if(clocks.length && !list.hidden){tick();countdown=setInterval(tick,1000)}
    }catch{list.textContent='No se pudieron consultar los envíos.'}
  };
})();
