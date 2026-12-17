(() => {
  const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
  const nav=$('#sidebar'),toggle=$('.admin-menu-toggle'),backdrop=$('.admin-nav-backdrop'),content=$('#content'),mobile=matchMedia('(max-width:1000px)');
  const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;};
  const normalize=s=>s.toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g,'');
  function drawer(open,focus=true){
    open=Boolean(open&&mobile.matches);document.body.classList.toggle('admin-nav-open',open);toggle?.setAttribute('aria-expanded',String(open));backdrop.hidden=!open;
    nav.inert=mobile.matches&&!open;content.inert=open;
    if(mobile.matches)nav.setAttribute('aria-hidden',String(!open));else nav.removeAttribute('aria-hidden');
    if(focus){if(open)nav.querySelector('.admin-nav-close').focus();else toggle?.focus({preventScroll:true});}
  }
  toggle?.addEventListener('click',()=>drawer(true));$('.admin-nav-close')?.addEventListener('click',()=>drawer(false));backdrop?.addEventListener('click',()=>drawer(false));mobile.addEventListener('change',()=>drawer(false,false));drawer(false,false);
  document.addEventListener('keydown',e=>{
    if(!document.body.classList.contains('admin-nav-open')||$('#admin-search-dialog')?.open)return;
    if(e.key==='Escape'){e.preventDefault();drawer(false);}
    if(e.key==='Tab'){const links=[...nav.querySelectorAll('a,button')].filter(e=>e.getClientRects().length);const first=links[0],last=links.at(-1);if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}
  });
  const dialog=$('#admin-search-dialog'),search=$('#admin-command-input'),commands=$$('[data-command]');let opener;
  function filterCommands(){const query=normalize(search.value.trim());let visible=0;commands.forEach(link=>{link.hidden=!normalize(link.textContent).includes(query);if(!link.hidden)visible++;});$('#admin-command-empty').hidden=visible>0;}
  function openSearch(){opener=document.activeElement;if(mobile.matches&&document.body.classList.contains('admin-nav-open')){drawer(false,false);opener=toggle;}search.value='';filterCommands();if(!dialog.open)dialog.showModal();search.focus();}
  $$('[data-admin-search]').forEach(b=>b.addEventListener('click',openSearch));$('[data-close-search]')?.addEventListener('click',()=>dialog.close());dialog?.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});dialog?.addEventListener('close',()=>{if(opener?.isConnected)opener.focus({preventScroll:true});});search?.addEventListener('input',filterCommands);
  search?.addEventListener('keydown',e=>{const first=commands.find(c=>!c.hidden);if((e.key==='ArrowDown'||e.key==='Enter')&&first){e.preventDefault();if(e.key==='Enter')first.click();else first.focus();}});
  document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();openSearch();}});
  const page=document.body.dataset.adminPage;
  // Tables stay intact on desktop, become labelled records on small screens.
  $$('#admin-workspace table').forEach(table=>{
    const headers=[...table.querySelectorAll('thead th')].map(th=>th.textContent.trim());
    if(!headers.length)return;
    table.querySelectorAll('tbody tr').forEach(row=>[...row.cells].forEach((cell,i)=>cell.dataset.label=headers[i]||''));
    if(['usuarios','clanes','premios','modales'].includes(page))table.classList.add('admin-record-table');
  });
  if(['usuarios','clanes','modales'].includes(page)){
    const table=$('#admin-workspace table');
    if(table){
      const rows=[...table.querySelectorAll('tbody tr')].filter(r=>r.cells.length>1),wrapper=table.closest('.table-responsive')||table;
      const tools=el('div','admin-list-tools'),label=el('label'),input=el('input'),count=el('span','admin-list-count');input.type='search';input.placeholder=page==='usuarios'?'Buscar por nombre o correo…':page==='clanes'?'Buscar clan o líder…':'Buscar aviso o evento…';input.setAttribute('aria-label',input.placeholder.replace('…',''));label.append(input);tools.append(label);
      let status=null;if(page==='usuarios'){status=el('select');status.setAttribute('aria-label','Actividad del jugador');[['all','Todos los jugadores'],['online','Activos ahora']].forEach(([v,t])=>{const o=el('option','',t);o.value=v;status.append(o);});tools.append(status);}
      tools.append(count);wrapper.before(tools);
      const empty=el('div','admin-list-empty'),emptyArt=el('img','admin-empty-art');emptyArt.src='../imgs/mobile/icons/'+(page==='clanes'?'clan':page==='modales'?'events':'profile')+'-v1.webp';emptyArt.alt='';empty.append(emptyArt,el('p','',rows.length?'No hay resultados para esta búsqueda.':page==='clanes'?'Todavía no se han formado clanes.':page==='modales'?'Aún no hay avisos manuales configurados.':'Todavía no hay jugadores.'));const pager=el('div','admin-list-pager'),info=el('span'),actions=el('div'),prev=el('button','','‹'),next=el('button','','›');prev.type=next.type='button';prev.setAttribute('aria-label','Página anterior');next.setAttribute('aria-label','Página siguiente');actions.append(prev,next);pager.append(info,actions);wrapper.after(empty,pager);
      let current=0;const limit=20;const records=rows.map(row=>({row,text:normalize(row.textContent),online:!!row.querySelector('.bg-success.blink')}));
      function render(){const q=normalize(input.value.trim()),matching=records.filter(r=>r.text.includes(q)&&(!status||status.value==='all'||r.online));const pages=Math.max(1,Math.ceil(matching.length/limit));current=Math.min(current,pages-1);rows.forEach(row=>row.hidden=true);matching.slice(current*limit,(current+1)*limit).forEach(r=>r.row.hidden=false);count.textContent=`${matching.length} de ${rows.length}`;empty.hidden=matching.length>0;pager.hidden=matching.length<=limit;info.textContent=`Página ${current+1} de ${pages}`;prev.disabled=current===0;next.disabled=current>=pages-1;}
      input.addEventListener('input',()=>{current=0;render();});status?.addEventListener('change',()=>{current=0;render();});prev.onclick=()=>{current--;render();tools.scrollIntoView({block:'start'});};next.onclick=()=>{current++;render();tools.scrollIntoView({block:'start'});};input.value=new URLSearchParams(location.search).get('q')||'';render();
    }
  }
  if(page==='preguntas'){
    const create=$('input[value="save_level_questions"]')?.closest('.card'),importCard=$('input[value="import_json"]')?.closest('.card'),list=$$('#admin-workspace>.card').find(c=>c.querySelector('table'));
    const links=el('nav','admin-jump-links');links.setAttribute('aria-label','Herramientas de preguntas');[[create,'admin-create-level','Crear nivel'],[importCard,'admin-import','Importar JSON'],[list,'admin-question-list','Consultar preguntas']].forEach(([card,id,title])=>{if(!card)return;card.id=id;const a=el('a','',title);a.href='#'+id;links.append(a);});$('#admin-workspace').prepend(links);
    if(location.hash)requestAnimationFrame(()=>{document.getElementById(location.hash.slice(1))?.scrollIntoView();});
  }
  // Associate existing form labels without changing names or submission contracts.
  $$('input:not([type=hidden]),select,textarea').forEach((field,index)=>{
    if(field.labels?.length||field.hasAttribute('aria-label'))return;
    const container=field.closest('.mb-2,.mb-3,.mb-4,[class*=col-]'),label=container?.querySelector('label.form-label,label.extra-small');
    if(label&&!label.htmlFor){field.id ||= 'admin-field-'+index;label.htmlFor=field.id;}
    else if(field.placeholder)field.setAttribute('aria-label',field.placeholder);
  });
  $$('button[title],a[title]').forEach(button=>{if(!button.textContent.trim())button.setAttribute('aria-label',button.title);});
  if(page==='usuarios'&&new URLSearchParams(location.search).get('new')==='1'&&typeof window.openCreateUserModal==='function')window.openCreateUserModal();
})();
