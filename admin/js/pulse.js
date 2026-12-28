(() => {
const root=document.querySelector('.pulse'),panel=root.querySelector('#kp-panel');
let tab='overview',data,page=0,query='',category='',status='',template='daily',loading=false;
const escape=v=>String(v??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const labels={sent:'Enviado',pending:'Pendiente',sending:'En curso',cancelled:'Cancelado',unknown:'Sin confirmar',failed:'Fallido',removed:'Desvinculado',invalid:'Inválido',expired:'Caducado',active:'Activo'};
const date=t=>t?new Date(t*1000).toLocaleString('es-CO',{timeZone:'America/Bogota',dateStyle:'short',timeStyle:'short'}):'—';
const options=(map,key)=>Object.entries(map).map(([v,s])=>`<option value="${escape(v)}" ${v===key?'selected':''}>${escape(s)}</option>`).join('');
const tell=s=>root.querySelector('#kp-result').textContent=s;
async function run(op='dashboard',extra={}){
  if(loading)return;
  loading=true;
  tell('Consultando…');
  try{
    const res=await fetch('../api/pulse',{method:'POST',headers:{'Content-Type':'application/json','X-Pulse':root.dataset.key},body:JSON.stringify({op,page,query,category,status,...extra})});
    const out=await res.json();
    if(!res.ok)throw Error(out.error||'Acceso denegado.');
    if(op==='test'){tell(out.status==='sent'?'Firebase aceptó el envío. Consulta su visualización en Historial.':'No se confirmó el envío · '+(out.error||out.status));return}
    data=out;render();tell(op==='dashboard'?'':op==='configure'?'Configuración guardada.':'Dispositivo actualizado.');
  }catch(e){tell(e.message)}finally{loading=false}
}
function overview(){
  const stats={total:'Registros de dispositivo',active:'Tokens activos',sent:'Avisos enviados',pending:'Avisos pendientes',failed:'Avisos fallidos',accepted:'Aceptaciones FCM',displayed:'Mostrados por el navegador',opened:'Aperturas registradas',errors:'Errores por dispositivo'};
  const max=Math.max(1,...data.chart.map(x=>x.n));
  return `${data.ready?'':'<article>El proceso web no tiene acceso a la credencial de envío. Revisa CAR_FCM_CREDENTIALS.</article>'}<div class="kp-metrics">${Object.entries(stats).map(([k,s])=>`<article><strong>${data.metrics[k]}</strong>${s}</article>`).join('')}</div>
    <article><h3>Envíos de los últimos 7 días</h3>${data.chart.map(c=>`<div class="kp-bar"><span>${data.labels[c.category]||'Pruebas'}</span><progress value="${c.n}" max="${max}"></progress>${c.n}</div>`).join('')||'Todavía no hay envíos.'}</article>
    <article><h3>Cómo leer estas cifras</h3>Un aviso puede llegar a varios dispositivos. Firebase confirma la aceptación del envío. La entrega por proveedor no está disponible. Cada navegador comunica por separado cuándo muestra el aviso y cuándo se abre.</article>`;
}
function rules(){
  const cfg=data.config;
  return `<form><article><h3>Descanso del Reino · Bogotá</h3><div class="kp-grid">
    <label>Desde<input name="start" type="time" required value="${cfg.start}"></label><label>Hasta<input name="end" type="time" required value="${cfg.end}"></label>
    ${Object.entries(data.ranges).map(([k,[,min,max,label]])=>`<label>${label}<input type="number" required name="${k}" min="${min}" max="${max}" value="${cfg.limits[k]}"></label>`).join('')}</div></article>
    <div class="kp-grid">${Object.entries(data.labels).map(([k,s])=>{
      const r=cfg.rules[k];return `<article><label><input type="checkbox" name="${k}-enabled" ${r.enabled?'checked':''}> ${s}</label>
      <label>Pausa (h)<input type="number" required min="1" max="720" name="${k}-hours" value="${r.hours}"></label>
      <label>Máximo diario<input type="number" required min="1" max="${['daily','gifts'].includes(k)?2:5}" name="${k}-max" value="${r.max}"></label>
      <label>Prioridad<select name="${k}-priority">${options({low:'Baja',normal:'Normal',high:'Alta'},r.priority)}</select></label></article>`
    }).join('')}</div><button>Guardar automatizaciones</button></form>`;
}
function editor(){
  const t=data.config.templates[template],c=data.catalog;
  const select=(name,label,map)=>`<label>${label}<select name="${name}">${options(map,t[name])}</select></label>`;
  return `<h2>Diseñador de notificaciones</h2><form class="kp-design"><article>
    <label>Plantilla<select name="template">${options(data.names,template)}</select></label>
    <div class="kp-grid"><label>Identificador<input name="id" required pattern="[a-z][a-z0-9_\\-]{0,31}" value="${escape(t.id)}"></label>
    ${select('category','Categoría',data.labels)}</div>
    <label>Título<input name="title" maxlength="80" required value="${escape(t.title)}"></label>
    <label>Mensaje<textarea name="message" rows="3" required maxlength="220">${escape(t.message)}</textarea></label>
    <div class="kp-vars">${data.vars[template].map(v=>'<button type="button" data-add="'+v+'">+ '+v+'</button>').join(' ')}</div>
    <div class="kp-grid">
    ${select('guide','Personaje guía',{auto:'Según la cuenta',peregrino:'Peregrino',peregrina:'Peregrina'})}
    ${select('art','Ilustración',c.art)}
    ${select('icon','Icono',{...data.labels,guide:'Retrato del guía',peregrino:'Peregrino',peregrina:'Peregrina'})}
    ${select('target','Destino',c.targets)}
    ${select('buttons','Acciones',{both:'Destino e Inicio',target:'Solo destino',none:'Solo al tocar'})}
    ${select('priority','Prioridad',{auto:'Según categoría',high:'Alta',normal:'Normal',low:'Baja'})}
    </div>
    <label><input type="checkbox" name="vibrate" ${t.vibrate?'checked':''}> Vibración breve</label>
    <label><input type="checkbox" name="enabled" ${t.enabled?'checked':''}> Plantilla activa</label>
    <button class="kp-save">Guardar diseño</button>
    </article><aside><article><small>ANDROID · VISTA PREVIA</small>
    <label>Formato<select name="size"><option value="expanded">Expandido</option><option value="compact">Compacto</option></select></label>
    <label><input name="picture" type="checkbox" checked> Con imagen</label>
    <div data-phone></div><p>Vista aproximada con datos de ejemplo. Android decide qué imagen y botones se muestran.</p>
    <button type="button" data-tab="devices">Probar diseños guardados ›</button></article></aside></form>`;
}
function phone(item,compact=false){
  const v=item.visual;
  return `<div class="kp-phone ${compact?'compact':''}"><div class="kp-glass">
    <div class="kp-from"><img src="../imgs/mobile/pulse/badge.png" alt=""> Camino al Reino · ahora</div>
    <div class="kp-line"><div><strong>${escape(item.title)}</strong><div>${escape(item.message)}</div></div>
    <img width="42" height="42" src="../${escape(v.icon)}" alt=""></div>
    ${compact||!v.image?'':'<img class="kp-scene" alt="" src="../'+escape(v.image)+'">'}
    ${compact?'':'<div class="kp-actions">'+v.actions.map(a=>'<span>'+escape(a.title)+'</span>').join('')+'</div>'}
    </div></div><div class="kp-destination">Al tocar · <code>${escape(item.destination)}</code></div>`;
}
function templateFields(form){
  const t={...data.config.templates[template]};
  for(const k of Object.keys(t)){
    const input=form.elements.namedItem(k);
    if(input)t[k]=input.type==='checkbox'?input.checked:input.value;
  }
  return t;
}
function interpolate(s,vars){return s.replace(/\{\w+\}/g,k=>vars[k]??k)}
function designPreview(){
  const form=panel.querySelector('.kp-design');
  const t=templateFields(form),s=data.samples[template],c=data.catalog;
  const who=t.guide==='auto'?s.autoGuide:t.guide;
  const values={...s.values,'{guide}':who==='peregrina'?'Peregrina':'Peregrino'};
  const destination=c.paths[t.target]||s.defaultPath;
  const key=Object.keys(c.paths).find(k=>c.paths[k]===destination);
  const actions=t.buttons==='none'?[]:[{title:c.targets[key]}];
  if(t.buttons==='both'&&key!=='inicio')actions.push({title:c.targets.inicio});
  const visual={icon:c.icons[t.icon==='guide'?who:t.icon],actions,
    image:t.art==='none'||!form.elements.picture.checked?null:'imgs/mobile/pulse/'+t.art+'-'+who+'.webp'};
  form.querySelector('[data-phone]').innerHTML=phone({title:interpolate(t.title,values),message:interpolate(t.message,values),destination,visual},form.elements.size.value==='compact');
}
function samplePreview(item){return phone(item)}
function sampleInputs(item){
  return `<details><summary>Personalizar datos de prueba</summary><div class="kp-grid">${Object.entries(item.values).filter(([k])=>(item.template.title+item.template.message).includes(k)).map(([k,v])=>`<label>${k}<input data-var="${k.slice(1,-1)}" maxlength="60" placeholder="${escape(v)}"></label>`).join('')}</div></details>
  <label><input type="checkbox" name="plain"> Probar sin imagen grande</label>`;
}
function sampleState(box){
  const base=data.samples[box.querySelector('[name=sampleVariant]').value],s=structuredClone(base),values={};
  for(const input of box.querySelectorAll('[data-var]')){
    const v=input.value.trim();
    if(v){values[input.dataset.var]=v;s.values['{'+input.dataset.var+'}']=v}
  }
  const plain=box.querySelector('[name=plain]').checked;
  if(plain)s.visual.image=null;
  s.title='[Prueba] '+Array.from(interpolate(s.template.title,s.values)).slice(0,150).join('');
  s.message=Array.from(interpolate(s.template.message,s.values)).slice(0,480).join('');
  return {sample:s,values,plain};
}
function variants(category){
  return Object.fromEntries(Object.entries(data.samples).filter(([,s])=>s.category===category).map(([id,s])=>[id,s.variant]));
}
function sampleControls(r){
  if(r.state!=='active'||!r.testAllowed||!data.samples)return '';
  const key=Object.keys(data.samples)[0],category=data.samples[key].category;
  return `<section class="kp-sample">
    <div class="kp-grid">
      <label>Categoría<select name="sampleCategory">${options(data.labels,category)}</select></label>
      <label>Tipo de aviso<select name="sampleVariant">${options(variants(category),key)}</select></label>
    </div>
    <div data-inputs>${sampleInputs(data.samples[key])}</div>
    <div data-preview>${samplePreview(data.samples[key])}</div>
    <button type="button" data-act="test" data-id="${r.id}" ${data.ready?'':'disabled'}>Enviar prueba a este dispositivo</button>
  </section>`;
}
function historyLabel(r){
  const key=r.reason?.split(':')[1],sample=r.category==='test'&&data.samples?.[key];
  return sample?'Prueba · '+data.labels[sample.category]+' · '+sample.variant:(data.labels[r.category]||'Prueba')+' · '+r.reason;
}
function list(){
  const history=tab==='history',rows=data[tab];
  return `<form class="kp-grid"><label>Jugador, ID o mensaje<input name="query" value="${escape(query)}" maxlength="60"></label>
  ${history?`<label>Categoría<select name="category">${options({'':'Todas',...data.labels,test:'Pruebas'},category)}</select></label><label>Estado<select name="status">${options({'':'Todos',...Object.fromEntries(Object.entries(labels).slice(0,6))},status)}</select></label>`:''}
  <button>Buscar</button></form>
  ${history?'':'<p>Las pruebas usan los mensajes guardados y datos de ejemplo. Llegan solo al dispositivo elegido y no entregan premios ni cambian el progreso. Máximo 5 envíos en 10 minutos.</p>'}
  ${rows.map(r=>`<article><strong>${escape(r.username)} · ${escape(r.player_id)}</strong> <b>${labels[r.state||r.status]||'—'}</b>
  ${history?`<h3>${escape(r.title)}</h3>${escape(r.message)}<p>${escape(historyLabel(r))} · Dispositivo ${r.device_id||'—'}</p>
  Intento ${date(r.created)} · Programado ${date(r.due)} · Envío de la cuenta ${date(r.sent)} · Aceptado por FCM ${date(r.accepted)} · Recibido por el dispositivo ${date(r.received)} · Mostrado ${date(r.displayed)} · Abierto ${date(r.opened)}<br>
  Imagen · ${({inline:'Adjunta verificada',url:'Por enlace',text:'Sin imagen',unsupported:'Sin soporte declarado',fallback:'Formato básico'})[r.media]||'Sin datos'} · Acción · ${({target:'Ver destino',home:'Abrir Inicio',body:'Toque en el aviso'})[r.chosen]||'—'} · Visita confirmada ${date(r.visited)} · ${escape(r.chosen==='home'?'inicio':r.destination)}`:
  `<p>#${r.id} · ${escape(r.platform)} · ${escape(r.browser)} · Última actividad ${date(r.last_active)}<br>Registro ${date(r.registered)} · Token actualizado ${date(r.token_at)}</p>
  ${sampleControls(r)}
  ${['active','pending'].includes(r.state)?`<button data-act="invalidate" data-id="${r.id}">Invalidar</button> <button data-act="remove" data-id="${r.id}">Desvincular</button>`:''}`}
  ${escape(r.device_error||r.error)}</article>`).join('')||'<article>No hay registros con estos filtros.</article>'}
  <button data-act="prev" ${page?'':'disabled'}>Anterior</button> ${page+1} <button data-act="next" ${rows.length<50?'disabled':''}>Siguiente</button>`;
}
function render(){
  root.querySelectorAll('[data-tab]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.tab===tab)));
  panel.innerHTML=({overview,rules,editor,history:list,devices:list})[tab]();
  if(tab==='editor')designPreview();
}
root.addEventListener('click',e=>{
  const btn=e.target.closest('button');if(!btn||loading)return;
  const {act,id,tab:next}=btn.dataset;
  if(btn.dataset.add){
    const input=panel.querySelector(lastField);
    input.setRangeText('{'+btn.dataset.add+'}',input.selectionStart,input.selectionEnd,'end');
    input.focus();designPreview();return;
  }
  if(next&&data){tab=next;page=0;query=category=status='';tell('');return run()}
  if(act==='refresh')return run();
  if(act==='next'||act==='prev'){page+=act==='next'?1:-1;return run()}
  if(act==='test'){
    const variant=btn.closest('.kp-sample').querySelector('[name=sampleVariant]').value;
    const {sample,values,plain}=sampleState(btn.closest('.kp-sample')),device=data.devices.find(d=>String(d.id)===id);
    if(!device?.testAllowed||!sample)return;
    if(confirm(`¿Enviar una prueba de ${data.labels[sample.category]} a ${device.username} (${device.player_id})?\nDispositivo #${id} · ${device.platform} · ${device.browser}\n\n${sample.title}\n${sample.message}\n\nDestino · ${sample.destination}`)){
      btn.disabled=true;
      run('test',{device:Number(id),variant,values,plain,revision:sample.revision}).finally(()=>btn.disabled=false);
    }
    return;
  }
  if(id&&confirm(btn.textContent+' · #'+id+'?'))run(act,{device:Number(id)});
});
let lastField='[name=message]';
panel.onfocusin=e=>{if(['title','message'].includes(e.target.name))lastField='[name='+e.target.name+']'};
panel.oninput=e=>{
  if(tab==='editor'&&e.target.name!=='template')designPreview();
  const box=e.target.closest('.kp-sample');
  if(box&&e.target.closest('[data-inputs]'))box.querySelector('[data-preview]').innerHTML=samplePreview(sampleState(box).sample);
};
panel.onchange=e=>{
  if(e.target.name==='template'){template=e.target.value;render();return}
  const sample=e.target.closest('.kp-sample');
  if(!sample||!['sampleCategory','sampleVariant'].includes(e.target.name))return;
  const select=sample.querySelector('[name=sampleVariant]');
  if(e.target.name==='sampleCategory')select.innerHTML=options(variants(e.target.value),'');
  sample.querySelector('[data-inputs]').innerHTML=sampleInputs(data.samples[select.value]);
  sample.querySelector('[data-preview]').innerHTML=samplePreview(data.samples[select.value]);
};
panel.onsubmit=e=>{
  e.preventDefault();const fields=new FormData(e.target),cfg=structuredClone(data.config);
  if(tab==='rules'){
    for(const k in cfg.limits)cfg.limits[k]=Number(fields.get(k));
    for(const k in cfg.rules)cfg.rules[k]={enabled:fields.has(k+'-enabled'),hours:Number(fields.get(k+'-hours')),max:Number(fields.get(k+'-max')),priority:fields.get(k+'-priority')};
    cfg.start=fields.get('start');cfg.end=fields.get('end');
  }else if(tab==='editor')cfg.templates[template]=templateFields(e.target);
  else{query=fields.get('query');category=fields.get('category')||'';status=fields.get('status')||'';page=0;return run()}
  run('configure',{config:cfg});
};
run();
})();
