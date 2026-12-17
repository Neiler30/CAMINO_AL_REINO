(() => {
  'use strict';
  const root = document.querySelector('#production');
  const view = root.querySelector('#cp-view'), tabs = root.querySelector('#cp-tabs');
  const dialog = root.querySelector('dialog'), message = root.querySelector('#cp-message');
  const labels = {overview:'Resumen', books:'Libros y niveles', wisdom:'Sabiduría', audit:'Validación', history:'Historial'};
  const states = {done:'Completado', partial:'En producción', empty:'Sin comenzar', review:'Pendiente de validación', error:'Con errores'};
  const severities = {error:'Errores críticos', warning:'Advertencias', tip:'Sugerencias'};
  const eras = {antiguo:'Antiguo Testamento', nuevo:'Nuevo Testamento'};
  const esc = v => String(v ?? '').replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmt = n => Number(n).toLocaleString('es-CO');
  const pct = n => Number(n).toLocaleString('es-CO',{minimumFractionDigits:2,maximumFractionDigits:2})+' %';
  const date = n => n ? new Date(n*1000).toLocaleString('es-CO',{dateStyle:'medium',timeStyle:'short'}) : 'Sin fecha';
  const ratio = (a,b) => fmt(a)+' / '+fmt(b);
  const sum = (rows,key) => rows.reduce((s,r)=>s+r[key],0);
  const bar = (v,max) => `<progress aria-label="${esc(ratio(v,max))}" value="${v}" max="${max||1}"></progress>`;
  const bolt = '<img class="cp-bolt" src="../imgs/mobile/icons/wisdom-bolt-v1.svg" alt="Desafío">';
  const badge = b => `<span class="cp-tag ${b.status}">${states[b.status]}</span>`;
  const normal = b => b.valid-b.special;
  const pair = (name,value) => `<div><small>${esc(name)}</small><b>${esc(value)}</b></div>`;
  const all = (name,options,selected='',title='') => `<select aria-label="${esc(title)}" name="${name}">${Object.entries(options).map(([k,v])=>`<option value="${esc(k)}" ${String(selected)===k?'selected':''}>${esc(v)}</option>`).join('')}</select>`;
  const byId = n => data.books[Number(n)-1];
  const groups = () => [...new Set(data.books.map(b=>b.collection))];
  const collectionOptions = () => Object.fromEntries(groups().map(k=>[k,k]));
  const bookOptions = arr => Object.fromEntries(arr.map(b=>[b.order,b.order+' · '+b.name]));
  const fold = s => s.toLowerCase().normalize('NFD').replace(/\p{M}/gu,'');
  let tab='overview',data,t,book=0,busy=false,limit=40,detailRequest=0;
  const filters={text:'',testament:'',collection:'',state:'',sort:''};
  const scope={testament:'',collection:'',book:'',level:''};
  let severity='',period='day',pendingOnly=false;

  function overview() {
    const summary=(arr,era='')=>{
      const max=arr.length*t.slots*t.perBook, valid=sum(arr,'valid');
      const count=arr.filter(b=>b.complete===t.perBook&&!b.errors).length;
      const info=`<div class="cp-facts">${pair('Libros',ratio(count,arr.length))}${pair('Niveles',ratio(sum(arr,'complete'),arr.length*t.perBook))}${pair('Jugables',ratio(sum(arr,'live'),max))}</div>`;
      const meter=`<b>${pct(valid*100/max)}</b>${bar(valid,max)}`;
      if(era) return `<article class="cp-era ${era}"><div><h3>${eras[era]}</h3>${meter}</div>${info}</article>`;
      return `<details class="cp-group"><summary><span>${esc(arr[0].collection)} <small>· ${count}/${arr.length}</small></span>${meter}</summary>${info}<div class="cp-chips">${arr.map(b=>`<button data-book="${b.order}">${esc(b.name)} · ${b.valid}/${t.perBook*t.slots}</button>`).join('')}</div></details>`;
    };
    const dist=(label,obj)=>`<article class="cp-box"><h3>${label}</h3>${Object.entries(obj).map(([k,v])=>`<div class="cp-line"><span>${esc(({advanced:'Avanzada',standard:'Estándar',expert:'Experta',intermediate:'Intermedia'})[k]||k)}</span><b>${fmt(v)}</b></div>${bar(v,t.valid)}`).join('')||'Sin registros'}</article>`;
    return `<section class="cp-box"><div class="cp-facts">${pair('Preguntas creadas',fmt(t.created))}${pair('Válidas',fmt(t.valid))}${pair('Jugables',fmt(t.live))}${pair('Estrellas posibles',fmt(t.stars))}</div>
    <p>Se cuenta una sola vez cada enunciado. El avance mide preguntas técnicamente válidas. La campaña prioriza MySQL y recurre al JSON cuando el nivel no devuelve filas utilizables.</p></section>
    <h2>Progreso por Testamento</h2><div class="cp-grid">${Object.keys(eras).map(k=>summary(data.books.filter(b=>b.testament===k),k)).join('')}</div>
    <h2>Colecciones bíblicas</h2><div class="cp-box">${groups().map(k=>summary(data.books.filter(b=>b.collection===k))).join('')}</div>
    <h2>Perfil académico</h2><div class="cp-grid">${dist('Disciplina',data.discipline)}${dist('Dificultad',data.difficulty)}</div>
    <p>Solo se cuentan metadatos registrados en preguntas válidas. Los valores predeterminados de juego no acreditan una clasificación académica.</p>`;
  }

  function bookCards(){
    let rows=data.books.filter(b=>fold(b.name).includes(fold(filters.text.trim())) && (!filters.testament||b.testament===filters.testament)
      && (!filters.collection||filters.collection===b.collection) && (!filters.state||filters.state===b.status));
    if(filters.sort) rows.sort((a,b)=>(a.valid-b.valid)*(filters.sort==='up'?1:-1));
    return `<p>${rows.length} de ${t.bookCount} libros</p><div class="cp-grid">${rows.map(b=>{
      const max=t.perBook*t.slots;
      return `<article class="cp-box cp-book"><small>${eras[b.testament]} · ${esc(b.collection)}</small>
        <div class="cp-line"><h3>${b.order}. ${esc(b.name)}</h3>${badge(b)}</div>
        ${bar(b.valid,max)}<div class="cp-line"><b>${pct(b.valid*100/max)}</b><span>${ratio(b.complete,t.perBook)} niveles</span></div>
        <div class="cp-facts">${pair('Válidas',ratio(b.valid,max))}${pair('Normales',normal(b))}${pair('Desafíos',ratio(b.special,b.planned))}${pair('Pendientes',max-b.valid)}</div>
        <p>${!b.live?'Sin publicar':b.live===max?'Publicado':'Publicación parcial'} · ${b.live} jugables · ${b.active} desafíos activos</p>
        <small>${b.observed?'Cambio observado':'Modificación JSON'} · ${date(b.observed||b.modified)}</small>
        <button data-book="${b.order}">Ver niveles de ${esc(b.name)} →</button></article>`;
    }).join('')}</div>`;
  }
  function explorer(){
    if(book) return levels(byId(book));
    return `<h2>Explorador de libros</h2><div class="cp-tools"><input type="search" placeholder="Buscar libro…" aria-label="Buscar libro" name="text" value="${esc(filters.text)}">
      ${all('testament',{'':'Ambos Testamentos',...eras},filters.testament,'Testamento')}
      ${all('collection',{'':'Todas las colecciones',...collectionOptions()},filters.collection,'Colección')}
      ${all('state',{'':'Todos los estados',...states},filters.state,'Estado')}
      ${all('sort',{'':'Orden bíblico',down:'Mayor avance',up:'Menor avance'},filters.sort,'Orden')}</div><section id="cp-results">${bookCards()}</section>`;
  }
  function levels(b) {
    return `<div class="cp-tools"><button data-back>‹ Todos los libros</button>${all('jump',bookOptions(data.books),b.order,'Cambiar libro')}<button data-audit="${b.order}">Revisar libro</button></div>
      <div class="cp-line"><h2>${esc(b.name)} · ${ratio(b.complete,t.perBook)} niveles</h2>${badge(b)}</div>
      <p>${bolt} Desafíos válidos / previstos. El rayo tenue indica que aún faltan. El número principal corresponde al Camino.</p>
      <div class="cp-levels">${b.levels.map(l=>`<button data-level="${l.n}" class="${l.status}">
      <strong>Nivel ${l.global}</strong><small>Local ${l.n} · ${states[l.status]}</small>
      ${bar(l.valid,t.slots)}<b>${l.valid}/${t.slots} válidas</b><span>${normal(l)} normales
      ${l.planned||l.special?`<span class="${l.special?'':'cp-dim'}">${bolt}</span> ${l.special}/${l.planned}`:' · 0 especiales'}</span>
      <small>${l.live} jugables · ${l.errors} errores</small></button>`).join('')}</div>`;
  }

  async function inspect(b,n) {
    const l=b.levels[n-1], target=dialog.querySelector('section'), request=++detailRequest;
    dialog.querySelector('h2').textContent=b.name+' · Nivel '+l.global;
    const notes=data.issues.filter(i=>i.book===b.order && (!i.level||i.level===n));
    target.innerHTML=`<h3>${esc(l.topic)}</h3><p>${esc(b.file||'Sin archivo')} · Nivel local ${n} · Fuente de juego ${l.source}</p>
      <div class="cp-facts">${pair('Creadas',l.created)}${pair('Válidas',l.valid)}${pair('Jugables',l.live)}${pair('Desafíos activos',l.active)}</div>
      ${notes.map(i=>`<p>${severities[i.severity]} · ${esc(i.message)}</p>`).join('')}
      <button data-audit="${b.order}" data-n="${n}">Revisar este nivel</button><div id="cp-items">Consultando preguntas…</div>`;
    dialog.showModal();
    const items=target.querySelector('#cp-items');
    try {
      const result=await fetchReport('?book='+b.order+'&level='+n);
      if(request!==detailRequest) return;
      items.innerHTML=result.items.map(p=>{
        const r=p.j||p.d, q=p.json||p.db;
        return `<details class="cp-question"><summary>${r.special?bolt:''} ${esc(r.id)} · ${esc(r.text)}</summary>
        <p>${r.special?'Desafío de Sabiduría':'Normal'} · ${esc(q.difficulty||'Sin dificultad asignada')} · ${esc(q.academic_discipline||q.disciplina||p.db?.academic_discipline||'Sin disciplina')}</p>
        <p>Referencia · ${esc(r.citation||'Pendiente')} (${r.kind})</p>
        <ul>${r.opts.map(o=>`<li>${o===r.answer?'✓ ':''}${esc(o)}</li>`).join('')}</ul>
        <p>${esc(r.why)}</p>${['json','db'].map(k=>p[k]?`<details><summary>Campos originales · ${k==='db'?'MySQL':'JSON'}</summary><pre>${esc(JSON.stringify(p[k],null,2))}</pre></details>`:'').join('')}</details>`;
      }).join('')||'<p>Nivel sin preguntas registradas.</p>';
    } catch(e) {items.textContent=e.message;}
  }

  function wisdom(){
    const pending=t.capacity-t.valid;
    return `<h2>${bolt} Desafíos de Sabiduría</h2>
      <section class="cp-box"><div class="cp-facts">${pair('Niveles especiales',fmt(t.plannedLevels))}${pair('Desafíos válidos',ratio(t.special,t.planned))}${pair('En campaña',fmt(t.active))}${pair('Normales',ratio(normal(t),t.capacity-t.planned))}</div>
      ${bar(t.planned-t.missing,t.planned)}<p>Faltan ${fmt(pending)} preguntas para cubrir la campaña. Quedan ${fmt(t.missing)} plazas especiales dentro de los diez espacios de cada nivel.</p>
      <p class="cp-caution">${t.plannedLevels!==t.declaredLevels?`La distribución por libro suma ${fmt(t.plannedLevels)} niveles especiales. El resumen editorial indica ${fmt(t.declaredLevels)}. `:''}El juego admite un desafío por nivel. El plan de dos o tres a partir de Job queda visible para producción.</p></section>
      <div class="cp-line"><h2>Plan por libro</h2><button data-pending>${pendingOnly?'Ver todos':'Solo pendientes'}</button></div>
      <div class="cp-box">${data.books.filter(b=>!pendingOnly||b.missing||b.valid<t.slots*t.perBook).map(b=>{
        const special=b.levels.filter(l=>l.planned||l.special);
        return `<details class="cp-group"><summary><span>${b.order}. ${esc(b.name)}</span><b>${bolt} ${ratio(b.special,b.planned)}</b>${bar(b.planned-b.missing,b.planned)}</summary>
          <p>${special.filter(l=>l.planned).length} niveles especiales previstos · ${b.missing} desafíos pendientes · ${t.perBook*t.slots-b.valid} preguntas pendientes en total</p>
          <div class="cp-chips">${special.map(l=>`<button data-open="${b.order}" data-n="${l.n}" class="${l.planned===l.special?'done':'review'}">N. ${l.n} · ${ratio(l.special,l.planned)}</button>`).join('')}</div>
          <button data-book="${b.order}">Ver todos los niveles →</button></details>`;
      }).join('')}</div>`;
  }

  function audit(){
    const matches=b=>(!scope.testament||scope.testament===b.testament)&&(!scope.collection||scope.collection===b.collection);
    const choices=data.books.filter(matches);
    const issues=data.issues.filter(i=>matches(byId(i.book))&&(!scope.book||i.book===+scope.book)&&(!scope.level||!i.level||i.level===+scope.level));
    const rows=issues.filter(i=>!severity||severity===i.severity).sort((a,b)=>Object.keys(severities).indexOf(a.severity)-Object.keys(severities).indexOf(b.severity));
    const collections=Object.fromEntries(data.books.filter(b=>!scope.testament||scope.testament===b.testament).map(b=>[b.collection,b.collection]));
    return `<h2>Validación técnica</h2><p>Comprueba la estructura, las respuestas y la publicación. La revisión teológica y exegética queda a cargo del equipo editorial.</p>
      <section class="cp-box"><div class="cp-tools">
      ${all('testament',{'':'Campaña completa',...eras},scope.testament,'Testamento')}
      ${all('collection',{'':'Todas las colecciones',...collections},scope.collection,'Colección')}
      ${all('book',{'':'Todos los libros',...bookOptions(choices)},scope.book,'Libro')}
      ${scope.book?all('level',{'':'Todos los niveles',...Object.fromEntries(byId(scope.book).levels.map(l=>[l.n,'Local '+l.n+' · Camino '+l.global]))},scope.level,'Nivel'):''}
      <button class="cp-action" data-run="validate">Validar ${scope.level?'nivel':scope.book?'libro':scope.collection?'colección':scope.testament?'Testamento':'campaña'}</button>
      <button data-clear>Limpiar filtros</button></div>
      <div class="cp-chips">${Object.entries({'':'Todo',...severities}).map(([key,title])=>`<button data-severity="${key}" aria-pressed="${severity===key}">${title} · ${fmt(key?issues.filter(i=>i.severity===key).length:issues.length)}</button>`).join('')}</div>
      ${rows.slice(0,limit).map(i=>`<div class="cp-issue"><span class="cp-tag ${i.severity}">${severities[i.severity]}</span><span>${esc(i.message)}</span>
      <button data-open="${i.book}" data-n="${i.level}">${esc(byId(i.book).name)} ${i.level?'· '+i.level:''} ↗</button></div>`).join('')||'<p>Sin incidencias en esta selección.</p>'}
      ${rows.length>limit?`<button data-more>Mostrar más · ${fmt(rows.length-limit)} restantes</button>`:''}</section>`;
  }

  function historyPanel(){
    const grouped=new Map();
    for(const event of data.history){
      const d=new Date(event.time*1000);
      if(period==='week') d.setDate(d.getDate()-(d.getDay()+6)%7);
      const k=period==='month'?d.toLocaleDateString('es-CO',{year:'numeric',month:'long'}):(period==='week'?'Desde ':'')+d.toLocaleDateString('es-CO');
      if(!grouped.has(k)) grouped.set(k,{added:0,levels:0,books:0,percent:event.percent});
      const g=grouped.get(k);
      g.added+=event.added; g.levels+=event.newLevels; g.books+=event.newBooks;
    }
    return `<div class="cp-line"><h2>Historial de producción</h2>${all('period',{day:'Por día',week:'Por semana',month:'Por mes'},period,'Agrupar por')}</div>
      <div class="cp-box"><p>Medición desde ${date(data.history.at(-1)?.time)}. El primer inventario queda como punto de partida. Las altas corresponden al momento en que se detectaron.</p>
      ${[...grouped].map(([k,g])=>`<div class="cp-line"><b>${k}</b><span>+${fmt(g.added)} preguntas · ${g.levels} niveles · ${g.books} libros</span><b>${pct(g.percent)}</b></div>${bar(g.percent,100)}`).join('')}</div>
      <h2>Cambios y validaciones</h2><section class="cp-box">${data.history.slice(0,limit).map(e=>`<article class="cp-event"><small>${date(e.time)}</small><h3>${e.type} · ${esc(e.label)}</h3>
        ${e.changed.length?`<p>${esc(e.changed.join(', '))}</p>`:''}<p>${fmt(e.valid)} válidas en campaña · ${e.counts.error} errores · ${e.counts.warning} advertencias · ${fmt(e.counts.tip)} sugerencias</p></article>`).join('')}
      ${data.history.length>limit?'<button data-more>Ver más</button>':''}</section>`;
  }

  function render(){
    tabs.innerHTML=Object.entries(labels).map(([key,title])=>`<button data-tab="${key}" aria-pressed="${tab===key}">${title}</button>`).join('');
    view.innerHTML=({overview,books:explorer,wisdom,audit,history:historyPanel})[tab]();
  }
  function show(key){
    tab=key;limit=40;
    render();
    if(tabs.getBoundingClientRect().top<100||tabs.getBoundingClientRect().top>innerHeight*.6) tabs.scrollIntoView();
  }
  async function fetchReport(query='',body=null){
    const response=await fetch('content-report.php'+query,{cache:'no-store',...(body?{method:'POST',headers:{'X-CSRF-Token':root.dataset.token},body:new URLSearchParams(body)}:{})});
    const value=await response.json();
    if(!response.ok) throw new Error(value.error||'No se pudo cargar el informe.');
    return value;
  }
  async function load(action){
    if(busy) return;
    busy=true;
    message.textContent='Consultando el catálogo…';
    root.setAttribute('aria-busy','true');
    try {
      const validate=action==='validate';
      const result=await fetchReport('',action?{action,...(validate?scope:{})}:null);
      if(result.card){document.querySelector('.cp-hero').outerHTML=result.card;delete result.card;}
      data=result;t=data.totals;
      message.textContent=data.stale||(validate?'Validación terminada · '+data.history[0].label+' · ':'Último análisis · ')+date(data.scanned);
      render();
    }catch(e){message.textContent='Actualización pendiente. '+e.message;}
    finally {busy=false;root.removeAttribute('aria-busy');}
  }
  function download(format){
    const csv=[['Orden','Libro','Testamento','Colección','Estado','Niveles','Creadas','Válidas','Jugables','Normales','Desafíos','Previstos','Activos','Pendientes','Porcentaje','Errores','Actualización'],
      ...data.books.map(b=>[b.order,b.name,eras[b.testament],b.collection,states[b.status],b.complete,b.created,b.valid,b.live,normal(b),b.special,b.planned,b.active,t.slots*t.perBook-b.valid,pct(b.valid*100/(t.slots*t.perBook)),b.errors,date(b.observed||b.modified)])];
    const body=format==='csv'?'\uFEFF'+csv.map(r=>r.map(c=>'"'+String(c).replaceAll('"','""')+'"').join(';')).join('\r\n'):JSON.stringify(data,null,2);
    const link=document.createElement('a');
    link.href=URL.createObjectURL(new Blob([body],{type:format==='csv'?'text/csv;charset=utf-8':'application/json'}));
    link.download='campana-'+new Date().toISOString().slice(0,10)+'.'+format;
    link.click();setTimeout(()=>URL.revokeObjectURL(link.href),2000);
  }

  root.addEventListener('click',e=>{
    const button=e.target.closest('button');
    if(!button || busy)return;
    const a=button.dataset;
    if(a.run){load(a.run);return;}
    if(!data)return;
    if(a.tab) {book=0;show(a.tab);}
    else if('back' in a){book=0;show('books');}
    else if(a.book || (a.open&&!+a.n)){book=+(a.book||a.open);show('books');}
    else if(a.level||a.open)inspect(byId(a.open||book),+(a.n||a.level));
    else if('close' in a)dialog.close();
    else if(a.audit||'clear' in a){
      dialog.close();Object.assign(scope,{testament:'',collection:'',book:a.audit||'',level:a.n||''});severity='';show('audit');
    }
    else if('severity' in a){severity=a.severity;limit=40;render();}
    else if('more' in a){limit+=60;render();}
    else if('pending' in a){pendingOnly=!pendingOnly;render();}
    else if(a.export)download(a.export);
  });
  view.addEventListener('input',e=>{
    if(e.target.name==='text'){filters.text=e.target.value;view.querySelector('#cp-results').innerHTML=bookCards();}
  });
  view.addEventListener('change',e=>{
    const {name,value}=e.target;
    if(name==='text')return;
    if(tab==='audit'){
      const keys=Object.keys(scope);
      keys.slice(keys.indexOf(name)+1).forEach(k=>scope[k]='');
      scope[name]=value; severity='';limit=40;
    } else if(name==='period')period=value;
    else if(name==='jump')book=+value;
    else filters[name]=value;
    render();
  });
  load();
})();
