(() => {
  const form=document.getElementById('player-search-form'),input=document.getElementById('player-search-input'),list=document.getElementById('player-search-results'),status=document.getElementById('player-search-status'),more=document.getElementById('player-search-more');
  if(!form)return;let cursor=null,query='',controller,version=0;
  const element=(tag,text,cls)=>{const el=document.createElement(tag);if(text)el.textContent=text;if(cls)el.className=cls;return el;};
  function row(player){
    const item=element('div',null,'player-search-row'),link=element('a');link.href='perfil?player_id='+encodeURIComponent(player.player_id);
    const avatar=element('img');avatar.src=player.portrait||'imgs/mobile/characters/peregrino-portrait-v1.webp';avatar.alt='';avatar.loading='lazy';
    const copy=element('span');copy.append(element('strong',player.username),element('small','Nivel '+player.level),element('small','ID '+player.player_id,'player-public-id'));link.append(avatar,copy);
    const button=element('button',player.connected?'En contacto':'Agregar');button.type='button';button.disabled=player.connected;
    button.onclick=async()=>{
      if(!await GameDialog.confirm({title:'Un nuevo compañero',message:'¿Enviar una solicitud a '+player.username+' (ID '+player.player_id+')?',confirmText:'Enviar solicitud',cancelText:'Volver'}))return;
      button.disabled=true;
      try{const response=await fetch('php/api/send_friend_request.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({target_player_id:player.player_id})});const data=await response.json();if(!data.success)throw Error(data.message);button.textContent='Enviada';document.dispatchEvent(new Event('friend-request-sent')); GameDialog.toast('Solicitud de amistad enviada');}
      catch(e){button.disabled=false;GameDialog.toast(e.message||'No pudimos enviar la solicitud.',true);}
    };
    item.append(link,button);return item;
  }
  async function search(append=false){
    const current=++version;controller?.abort();controller=new AbortController();
    if(!append){query=input.value.trim();cursor=null;list.replaceChildren();}
    status.textContent='Buscando compañeros…';more.hidden=true;
    try{
      const response=await fetch('php/api/search_players.php?q='+encodeURIComponent(query)+(append&&cursor?'&after='+encodeURIComponent(cursor):''),{signal:controller.signal});const data=await response.json();if(current!==version)return;if(!response.ok||!data.success)throw Error(data.message||'No pudimos buscar jugadores.');
      (data.data.players||[]).forEach(player=>list.append(row(player)));cursor=data.data.next_cursor;more.hidden=!cursor;status.textContent=list.children.length?list.children.length+(list.children.length===1?' jugador encontrado.':' jugadores encontrados.'):'No encontramos jugadores con ese nombre o ID.';
    }catch(e){if(e.name!=='AbortError'&&current===version)status.textContent=e.message;}
  }
  form.onsubmit=e=>{e.preventDefault();search();};more.onclick=()=>search(true);
})();
