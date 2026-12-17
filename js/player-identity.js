(() => {
  const copy=document.getElementById('copy-player-id');
  copy?.addEventListener('click',async()=>{
    const id=copy.dataset.playerId;
    try{
      if(navigator.clipboard?.writeText)await navigator.clipboard.writeText(id);
      else{const input=document.createElement('textarea');input.value=id;input.style.cssText='position:fixed;left:-9999px';document.body.append(input);input.select();const copied=document.execCommand('copy');input.remove();if(!copied)throw Error('copy');}
      GameDialog.toast('ID de jugador copiado');copy.focus({preventScroll:true});
    }catch{GameDialog.alert('Tu ID de jugador es '+id+'. Puedes seleccionarlo y copiarlo.','Tu ID de jugador');}
  });
  const dialog=document.getElementById('identity-name-sheet'),open=document.getElementById('rename-player');
  if(!dialog)return;
  open.onclick=()=>{document.getElementById('identity-name-error').textContent='';dialog.showModal();document.getElementById('identity-name').focus();};
  dialog.querySelector('.identity-close').onclick=()=>dialog.close();
  dialog.addEventListener('close',()=>open.focus({preventScroll:true}));
  dialog.addEventListener('click',e=>{if(e.target===dialog&&e.clientY<dialog.getBoundingClientRect().top)dialog.close();});
  const form=document.getElementById('identity-name-form');
  form.onsubmit=async e=>{
    e.preventDefault();const button=form.querySelector('button[type=submit]'),error=document.getElementById('identity-name-error');button.disabled=true;error.textContent='';
    try{
      const response=await fetch('php/api/update_player_name.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':document.getElementById('identity-csrf').value},body:JSON.stringify({name:document.getElementById('identity-name').value})});const data=await response.json();if(!response.ok||!data.success)throw Error(data.message||'No pudimos guardar el nombre.');
      try{sessionStorage.setItem('identity-renamed','1');}catch{}location.reload();
    }catch(e){error.textContent=e.message;button.disabled=false;}
  };
  try{if(sessionStorage.getItem('identity-renamed')){sessionStorage.removeItem('identity-renamed');GameDialog.toast('Nombre actualizado. Tu aventura sigue intacta.');}}catch{}
})();
