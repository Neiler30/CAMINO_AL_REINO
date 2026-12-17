/* Clan presentation: API data, native bottom sheets, and scoped player actions. */
(() => {
  'use strict';
  const player=JSON.parse(document.getElementById('clan-player').textContent),$=s=>document.querySelector(s);
  const sheet=$('#clan-sheet'),body=$('#clan-sheet-body'),error=$('#clan-sheet-error');
  const fmt=new Intl.NumberFormat('es-CO'),avatars={includes:id=>/^[a-z][a-z0-9_-]{1,39}$/.test(id)};
  let clan=null,members=[],requests=[],groups=[],leader=false,busy=false,sheetVersion=0,lastFocus=null;
  const art=name=>`imgs/mobile/clans/${name}-v1.webp`,shield=id=>art(`shield-${Math.min(6,Math.max(1,Number(id)||1))}`);
  function el(tag,cls,text){const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;}
  function image(src,cls=''){const i=el('img',cls);i.src=src;i.alt='';i.decoding='async';return i;}
  function button(text,cls,action){const b=el('button',cls,text);b.type='button';b.addEventListener('click',action);return b;}
  const num=value=>Math.max(0,Number(value)||0);
  // Legacy clan fields were stored with htmlspecialchars; decode only into text nodes.
  function clanText(value){return String(value||'').replace(/&(?:amp|lt|gt|quot|#039);/g,entity=>({'&amp;':'&','&lt;':'<','&gt;':'>','&quot;':'"','&#039;':"'"})[entity]);}
  function normalizeClan(g){return {...g,name:clanText(g.name),description:clanText(g.description)};}
  const notify=(message,bad=false)=>GameDialog.toast(message,bad);
  async function api(name,data){
    const response=await fetch(`php/api/${name}`,{method:data===undefined?'GET':'POST',cache:'no-store',headers:data===undefined?{}:{'Content-Type':'application/json'},body:data===undefined?undefined:JSON.stringify(data),signal:AbortSignal.timeout(15000)});
    let result;try{result=await response.json();}catch{throw new Error('No pudimos conectar con el campamento. Inténtalo de nuevo.');}
    if(!response.ok||!result.success)throw new Error(result.message||'No pudimos completar la acción.');return result;
  }
  function showError(e){const message=e.name==='TimeoutError'?'La conexión está tardando. Revisa el estado antes de reintentar.':e.message||'Revisa tu conexión e inténtalo de nuevo.';if(sheet.open)error.textContent=message;else notify(message,true);}
  async function mutate(control,task){
    if(busy)return;busy=true;const previous=control?.textContent;
    if(control){control.disabled=true;control.textContent='Guardando…';}error.textContent='';sheet.setAttribute('aria-busy','true');
    try{await task();}catch(e){showError(e);}finally{busy=false;sheet.removeAttribute('aria-busy');if(control?.isConnected){control.disabled=false;control.textContent=previous;}}
  }
  function openSheet(title){
    sheetVersion++;body.replaceChildren();error.textContent='';$('#clan-sheet-title').textContent=title;
    if(!sheet.open){lastFocus=document.activeElement;sheet.showModal();}$('.clan-close').focus({preventScroll:true});return sheetVersion;
  }
  function closeSheet(){if(!busy)sheet.close();}
  $('.clan-close').onclick=closeSheet;
  sheet.addEventListener('click',e=>{if(e.target===sheet)closeSheet();});
  sheet.addEventListener('cancel',e=>{if(busy)e.preventDefault();});
  sheet.addEventListener('close',()=>{sheetVersion++;if(lastFocus?.isConnected)lastFocus.focus({preventScroll:true});});
  function empty(target,text){target.replaceChildren(el('div','clan-empty',text));}
  function person(user){
    const row=el('div','clan-row'),portrait=image(`imgs/mobile/characters/${avatars.includes(user.avatar)?user.avatar:'peregrino'}-portrait-v1.webp`,'clan-portrait');
    portrait.dataset.look=user.player_id;portrait.loading='lazy';portrait.onerror=()=>{portrait.onerror=null;portrait.src='imgs/mobile/characters/peregrino-portrait-v1.webp';};
    const copy=el('div','clan-row-copy'),name=el('strong','',user.username||'Peregrino');
    if(user.is_admin)name.append(el('em','clan-admin','ADMIN'));copy.append(name,el('small','',`Nivel ${num(user.level)||1}`),el('small','player-public-id',`ID ${user.player_id}`));row.append(portrait,copy);return {row,copy};
  }
  function menuItem(label,subtitle,src,action){const b=button('','',action);b.title=subtitle;b.append(image(src),el('span','',label));return b;}
  function renderMenu(){
    const menu=$('#clan-menu');menu.replaceChildren();
    menu.classList.toggle('is-leader',leader);
    const behavior=matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth';
    if(!player.groupId){menu.append(menuItem('Explorar clanes','Encuentra tu compañía',art('discover'),()=>{$('#clan-discover').scrollIntoView({behavior,block:'start'});$('#clan-search').focus({preventScroll:true});}),menuItem('Fundar un clan','Empieza una historia','imgs/mobile/icons/clan-v1.webp',createClan));}
    else if(leader){menu.append(menuItem('Invitar','Suma compañeros',art('invite'),invitePanel),menuItem('Mi estandarte','El símbolo del clan',shield(clan.shield_id),editShield),menuItem('Liderazgo','Cuida tu comunidad','imgs/mobile/icons/ranking-v1.webp',managePanel));}
    else{menu.append(menuItem('Compañeros','Tu equipo en el camino',art('invite'),()=>$('#clan-roster').scrollIntoView({behavior})),menuItem('Nuestro clan','Una misma aventura',shield(clan.shield_id),()=>detailPanel(clan,true)));}
  }
  function renderClan(){
    leader=clan.leader_player_id===player.playerId;$('#clan-title').textContent=clan.name;$('#clan-description').textContent=clan.description||'Un mismo propósito. Un camino compartido.';$('#clan-kicker').textContent=leader?'TU CLAN · LÍDER':'TU CLAN · COMPAÑERO';
    $('#clan-emblem').src=shield(clan.shield_id);$('#clan-emblem-hint').hidden=!leader;$('#clan-standard').classList.toggle('is-editable',leader);$('#clan-standard').setAttribute('aria-label',leader?'Cambiar escudo del clan':'Información del clan');
    $('#clan-discover').hidden=true;$('#clan-roster').hidden=false;renderMenu();
    const points=Number(clan.ranking_points??members.reduce((sum,m)=>sum+Number(m.points),0)),ranks=clan.rank_steps;
    const index=Math.max(0,ranks.findLastIndex(r=>points>=r[1])),next=ranks[index+1];
    $('.clan-rank img').src=ranks[index][2];$('#clan-rank-name').textContent=ranks[index][0];$('#clan-total-points').textContent=`${fmt.format(points)} pts`;
    $('#clan-rank-next').textContent=next?`${fmt.format(next[1]-points)} pts para ${next[0]}`:'¡El rango más alto del camino!';
    $('#clan-rank-progress').value=next?((points-ranks[index][1])/(next[1]-ranks[index][1])*100):100;
    $('#members-count').textContent=members.length;$('#requests-count').textContent=requests.length;$('#tab-requests').hidden=!leader;
    if(!leader)selectTab('members');
    const list=$('#clan-members');list.replaceChildren();
    members.forEach(m=>{const {row,copy}=person(m);if(m.player_id===player.playerId)row.classList.add('is-self');
      copy.querySelector('small').textContent=`${m.role==='líder'?'Líder':'Compañero'} · Nivel ${num(m.level)||1}${m.player_id===player.playerId?' · Tú':''}`;
      if(m.role==='líder')copy.querySelector('small').classList.add('clan-role');
      const points=el('span','clan-member-points');points.append(image('imgs/puntos-ui.webp'),el('strong','',fmt.format(Number(m.points))));row.append(points);
      if(leader&&m.player_id!==player.playerId){const b=button('⋯','clan-member-menu',()=>memberPanel(m));b.setAttribute('aria-label',`Opciones de ${m.username}`);row.append(b);}list.append(row);
    });
    renderRequests();
  }
  function selectTab(name){['members','requests'].forEach(key=>{const active=name===key;$('#tab-'+key).setAttribute('aria-selected',String(active));$('#tab-'+key).tabIndex=active?0:-1;$('#'+key+'-panel').hidden=!active;});}
  ['members','requests'].forEach(name=>{const tab=$('#tab-'+name);tab.onclick=()=>selectTab(name);tab.onkeydown=e=>{if(['ArrowLeft','ArrowRight','Home','End'].includes(e.key)&&leader){e.preventDefault();const next=name==='members'?'requests':'members';selectTab(next);$('#tab-'+next).focus();}};});
  async function loadClan(){const r=await api(`get_group_members.php?group_id=${player.groupId}`);clan=normalizeClan(r.data.group);members=r.data.members||[];requests=r.data.requests||[];renderClan();}
  async function loadDirectory(){
    const r=await api('get_groups.php?filter=todos');groups=(r.data.groups||[]).map(normalizeClan);$('#clan-discover').hidden=false;renderMenu();renderDirectory();
    const invitations=async()=>{try{await loadInvitations();}catch{const target=$('#clan-invitations');target.replaceChildren(el('p','clan-empty','No pudimos revisar tus invitaciones.'),button('Revisar invitaciones','clan-btn small',invitations));}};invitations();
  }
  function renderDirectory(){
    const query=$('#clan-search').value.trim().toLocaleLowerCase('es'),filtered=groups.filter(g=>g.name.toLocaleLowerCase('es').includes(query)),list=$('#clan-list');
    $('#clan-count').textContent=`${filtered.length} ${filtered.length===1?'clan':'clanes'}`;list.replaceChildren();
    if(!filtered.length){empty(list,query?'No encontramos ese clan. Prueba otro nombre.':'El camino está listo para una nueva comunidad. ¡Funda tu clan!');return;}
    filtered.forEach(g=>{const row=el('article','clan-row'),b=button('','clan-row-open',()=>detailPanel(g)),copy=el('div','clan-row-copy');copy.append(el('strong','',g.name),el('small','',`${num(g.member_count)} compañeros · ${g.leader_name||'Clan'}`));if(g.request_pending)copy.append(el('small','clan-pending','Solicitud enviada'));b.append(image(shield(g.shield_id),'clan-row-art'),copy,el('span','clan-arrow','›'));row.append(b);list.append(row);});
  }
  $('#clan-search').addEventListener('input',renderDirectory);
  function shieldChoices(initial,onChange){const grid=el('div','clan-shields');grid.setAttribute('role','group');grid.setAttribute('aria-label','Elige un escudo');for(let id=1;id<=6;id++){const b=button('','clan-shield-option',()=>{grid.querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));onChange(id);});b.setAttribute('aria-label',`Escudo ${id}`);b.setAttribute('aria-pressed',String(id===Number(initial)));b.append(image(shield(id)));grid.append(b);}return grid;}
  function createClan(){
    openSheet('Funda tu clan');let chosen=1;const form=el('form'),preview=image(shield(chosen),'clan-sheet-art');
    const nameLabel=el('label','','Nombre de tu clan'),name=el('input');name.id='new-clan-name';nameLabel.htmlFor=name.id;name.required=true;name.minLength=3;name.maxLength=30;name.placeholder='Ej. Peregrinos de la luz';name.autocomplete='off';
    const descLabel=el('label','','Vuestro lema'),desc=el('textarea');desc.id='new-clan-description';descLabel.htmlFor=desc.id;desc.maxLength=100;desc.rows=2;desc.placeholder='¿Qué os une en este camino?';
    const submit=button('Fundar clan','clan-btn full',()=>{});submit.type='submit';
    form.append(preview,nameLabel,name,descLabel,desc,el('label','','Elige vuestro estandarte'),shieldChoices(chosen,id=>{chosen=id;preview.src=shield(id);}),submit);body.append(form);
    form.onsubmit=e=>{e.preventDefault();if(name.value.trim().length<3){error.textContent='El nombre necesita al menos 3 caracteres.';name.focus();return;}
      mutate(submit,async()=>{const r=await api('create_group.php',{name:name.value.trim(),description:desc.value.trim(),shield_id:chosen});player.groupId=Number(r.data.group_id);sheet.close();await loadClan();$('#clan-main').scrollTop=0;notify('¡Tu clan ya tiene un lugar en el camino!');});};
  }
  function editShield(){if(!leader)return;openSheet('Vuestro estandarte');let chosen=Number(clan.shield_id)||1;const preview=image(shield(chosen),'clan-sheet-art'),save=button('Guardar estandarte','clan-btn full',()=>mutate(save,async()=>{await api('update_group_shield.php',{group_id:player.groupId,shield_id:chosen});clan.shield_id=chosen;renderClan();sheet.close();notify('¡Nuevo estandarte del clan!');}));body.append(preview,el('p','clan-detail-description','Un símbolo que os acompaña en cada paso.'),shieldChoices(chosen,id=>{chosen=id;preview.src=shield(id);}),save);}
  function detailPanel(g,own=false){
    openSheet(g.name);body.append(image(shield(g.shield_id),'clan-sheet-art'),el('p','clan-detail-description',g.description||'Un mismo propósito. Un camino compartido.'),el('div','clan-sheet-summary',`${own?members.length:num(g.member_count)} compañeros · Líder: ${g.leader_name||members.find(m=>m.role==='líder')?.username||''}`));
    if(own)return;body.append(el('p','','El líder revisará tu solicitud antes de que te unas al clan.'));
    const join=button(g.request_pending?'Solicitud enviada':'Solicitar unirme','clan-btn full',()=>mutate(join,async()=>{const r=await api('join_group.php',{group_id:Number(g.id)});g.request_pending=true;renderDirectory();sheet.close();notify(r.message);}));join.disabled=Boolean(g.request_pending);body.append(join);
  }
  function renderRequests(){const list=$('#clan-requests');list.replaceChildren();if(!requests.length){empty(list,'Aún no hay solicitudes. Invita a tus amigos a compartir el camino.');return;}
    requests.forEach(r=>{const {row}=person(r);row.classList.add('clan-request-row');const actions=el('div','clan-request-actions');['reject','accept'].forEach(action=>{const b=button(action==='accept'?'Aceptar':'Rechazar',`clan-btn small ${action==='accept'?'blue':'quiet'}`,async()=>{if(busy)return;if(!await GameDialog.confirm({title:action==='accept'?'Un nuevo compañero':'Rechazar solicitud',message:action==='accept'?`¿Dar la bienvenida a ${r.username}?`:`¿Rechazar la solicitud de ${r.username}?`,confirmText:action==='accept'?'Aceptar':'Rechazar',cancelText:'Volver',danger:action==='reject'}))return;mutate(b,async()=>{const res=await api('respond_join_request.php',{request_id:Number(r.id),action});await loadClan();notify(res.message);});});actions.append(b);});row.append(actions);list.append(row);});
  }
  async function invitePanel(){
    const version=openSheet('Invita a un compañero'),form=el('form','clan-search'),input=el('input');input.type='search';input.placeholder='Nombre o ID del jugador';input.setAttribute('aria-label','Buscar jugador para invitar');input.minLength=3;input.maxLength=40;input.required=true;
    const search=button('Buscar','clan-btn small blue',()=>{});search.type='submit';form.append(input,search);const list=el('div','clan-list');body.append(image(art('invite'),'clan-sheet-art'),form,el('p','','Busca un jugador o invita a uno de tus amigos.'),list);
    let searchId=0;const render=users=>{list.replaceChildren();if(!users.length){empty(list,'No hay jugadores disponibles aquí. Prueba con otro nombre.');return;}users.forEach(u=>{const {row}=person(u);const unavailable=u.in_group||u.is_member||(u.clan_name&&u.clan_name!=='Sin Clan'),pending=!!u.invitation_pending;
      const b=button(unavailable?'En un clan':pending?'Invitado':'Invitar','clan-btn small',async()=>{if(busy)return;if(!await GameDialog.confirm({title:'Invitar al clan',message:`¿Enviar una invitación a ${u.username}?`,confirmText:'Enviar invitación',cancelText:'Volver'}))return;await mutate(b,async()=>{await api('invite_to_group.php',{group_id:player.groupId,target_player_id:u.player_id});u.invitation_pending=true;notify('Invitación enviada.');});if(u.invitation_pending){b.textContent='Invitado';b.disabled=true;}});b.disabled=Boolean(unavailable||pending);row.append(b);list.append(row);});};
    form.onsubmit=async e=>{e.preventDefault();if(input.value.trim().length<3){error.textContent='Escribe al menos 3 letras.';return;}const request=++searchId;error.textContent='';search.disabled=true;empty(list,'Buscando compañeros…');try{const r=await api(`search_users_to_invite.php?q=${encodeURIComponent(input.value.trim())}&group_id=${player.groupId}`);if(version===sheetVersion&&request===searchId)render(r.data.users);}catch(e){if(version===sheetVersion&&request===searchId)showError(e);}finally{search.disabled=false;}};
    try{const r=await api('get_friends.php?type=aceptada');if(version===sheetVersion&&searchId===0)render(r.data.friends);}catch(e){if(version===sheetVersion&&searchId===0)showError(e);}
  }
  function managePanel(){if(!leader)return;openSheet('Cuida de tu clan');const options=el('div','clan-management');
    const transfer=button('','clan-btn quiet',transferPanel);transfer.append(image('imgs/mobile/icons/ranking-v1.webp'),el('span','','Transferir liderazgo'));
    const remove=button('Disolver el clan','clan-btn danger',deleteClan);options.append(transfer,remove);body.append(el('p','','Tu comunidad está en tus manos. Elige cómo continuar su historia.'),options);
  }
  function transferPanel(){openSheet('Elige al próximo líder');const list=el('div','clan-list');body.append(el('p','','Seguirás siendo parte del clan como compañero.'),list);const others=members.filter(m=>m.player_id!==player.playerId);if(!others.length){empty(list,'Cuando se una otro compañero podrás entregarle el liderazgo.');return;}others.forEach(m=>{const {row}=person(m);row.append(button('Elegir','clan-btn small',()=>transfer(m)));list.append(row);});}
  async function transfer(m){if(busy)return;if(!await GameDialog.confirm({title:'Entregar el liderazgo',message:`${m.username} será el nuevo líder. Tú seguirás en el clan como compañero.`,confirmText:'Transferir',cancelText:'Volver'}))return;await mutate(null,async()=>{await api('manage_clan.php',{action:'transfer',target_player_id:m.player_id});sheet.close();await loadClan();notify('El clan tiene un nuevo líder.');});}
  function memberPanel(m){openSheet(m.username);const {row}=person(m);body.append(row,button('Entregar el liderazgo','clan-btn full',()=>transfer(m)));const kick=button('Retirar del clan','clan-btn danger full',async()=>{if(busy)return;if(!await GameDialog.confirm({title:'Retirar a un compañero',message:`¿Quieres retirar a ${m.username} del clan?`,confirmText:'Retirar',cancelText:'Volver',danger:true}))return;await mutate(kick,async()=>{await api('kick_member.php',{target_player_id:m.player_id});sheet.close();await loadClan();notify('Miembro retirado del clan.');});});body.append(kick);}
  async function deleteClan(){if(busy)return;if(!await GameDialog.confirm({title:'Disolver el clan',message:`Todos los miembros dejarán de pertenecer a ${clan.name}. Esta acción no se puede deshacer.`,confirmText:'Disolver clan',cancelText:'Conservar clan',danger:true}))return;await mutate(null,async()=>{await api('manage_clan.php',{action:'delete'});location.reload();});}
  async function leaveClan(){if(busy)return;let message='Dejarás de pertenecer a este clan. Tu progreso personal se conserva.';if(leader)message+=members.length>1?' El liderazgo pasará al compañero más antiguo.':' Como eres el único miembro, el clan se disolverá.';if(!await GameDialog.confirm({title:'¿Salir del clan?',message,confirmText:'Salir del clan',cancelText:'Quedarme',danger:true}))return;await mutate(null,async()=>{await api('leave_group.php',{});location.reload();});}
  async function loadInvitations(){const r=await api('get_group_invitations.php?status=pendiente');const list=$('#clan-invitations');list.replaceChildren();const invitations=(r.data.invitations||[]).filter(i=>!Number(i.is_expired));if(!invitations.length)return;list.append(el('h3','clan-invite-heading','Te están esperando'));invitations.forEach(i=>{const row=el('div','clan-row'),copy=el('div','clan-row-copy');copy.append(el('strong','',i.group_name),el('small','',`Te invita ${i.inviter_name}`));row.append(image(art('invite'),'clan-row-art'),copy,button('Ver','clan-btn small',()=>{openSheet('Una invitación para ti');body.append(image(art('invite'),'clan-sheet-art'),el('p','clan-detail-description',`${i.inviter_name} te invita a formar parte de ${i.group_name}.`));['aceptar','rechazar'].forEach(action=>{const b=button(action==='aceptar'?'Unirme al clan':'Rechazar invitación','clan-btn full '+(action==='rechazar'?'quiet':''),()=>mutate(b,async()=>{const res=await api('respond_group_invitation.php',{invitation_id:Number(i.id),action});if(action==='aceptar')location.reload();else{sheet.close();await loadInvitations();notify(res.message);}}));body.append(b);});}));list.append(row);});}
  $('#clan-standard').onclick=()=>{if(leader)editShield();else if(clan)detailPanel(clan,true);else createClan();};
  $('[data-action=leave]').onclick=leaveClan;
  $('[data-action=help]').onclick=()=>GameDialog.alert('Funda tu clan o solicita unirte a uno. El líder acepta compañeros y elige el estandarte. Los puntos de sus miembros marcan el rango del clan; cada jugador conserva su progreso.','Juntos llegamos más lejos');
  async function init(){const status=$('#clan-status');status.textContent='Preparando el campamento…';try{if(player.groupId)await loadClan();else await loadDirectory();status.textContent='';}catch(e){status.replaceChildren(el('p','',e.name==='TimeoutError'?'La conexión está tardando.':e.message),button('Volver a intentar','clan-btn',init));}}
  let refreshAt=Date.now();document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!busy&&!sheet.open&&Date.now()-refreshAt>30000){refreshAt=Date.now();init();}});
  init();
})();
