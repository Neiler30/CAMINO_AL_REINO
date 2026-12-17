(() => {
  const dialog=document.getElementById('profile-collection-dialog');let lastFocus;
  document.querySelectorAll('[data-collection-open]').forEach(button=>button.onclick=()=>{lastFocus=button;dialog.showModal();});
  dialog?.querySelector('.identity-close').addEventListener('click',()=>dialog.close());
  dialog?.addEventListener('close',()=>lastFocus?.focus({preventScroll:true}));
  dialog?.addEventListener('click',e=>{if(e.target===dialog&&e.clientY<dialog.getBoundingClientRect().top)dialog.close();});
  const friend=document.getElementById('profile-friend-action');
  if(friend)friend.onclick=async()=>{
    const accepting=friend.dataset.state==='received';
    if(!await GameDialog.confirm({title:accepting?'Un nuevo compañero':'Compartir la aventura',message:accepting?'¿Aceptar esta solicitud de amistad?':'¿Enviar una solicitud a este jugador?',confirmText:accepting?'Aceptar':'Enviar solicitud',cancelText:'Volver'}))return;
    friend.disabled=true;
    try{const response=await fetch('php/api/'+(accepting?'respond_friend_request.php':'send_friend_request.php'),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(accepting?{request_id:Number(friend.dataset.requestId),action:'aceptar'}:{target_player_id:friend.dataset.playerId})});const data=await response.json();if(!data.success)throw Error(data.message||'No pudimos completar la solicitud.');friend.textContent=accepting?'Amigos':'Enviada';GameDialog.toast(accepting?'¡Un nuevo compañero de aventura!':'Solicitud enviada');}
    catch(e){friend.disabled=false;GameDialog.toast(e.message,true);}
  };
})();
