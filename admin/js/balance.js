(()=>{
 const panel=document.getElementById('bal-panel'),root=document.getElementById('admin-workspace');
 const player=root.dataset.player,body=panel.querySelector('div'),msg=panel.querySelector('output');
 const esc=x=>String(x??'').replace(/[<>&"']/g,k=>'&#'+k.charCodeAt(0)+';');
 const names={victory:'Victoria de Sala',regen:'Recarga',purchase:'Compra',aid:'Ayuda',loss:'Error',admin:'Ajuste',capacity:'Capacidad',review:'Revisar',policy:'Reglas',abandoned:'Salida'};
 const toggles={enabled:'Habilitar Puntos de Sala',default:'Activado al crear sala',alert:'Detectar patrones sospechosos',shop:'Recuperar con Sabiduría',notify:'Avisos de recuperación y límite'};
 const fields={rate:'Puntos por victoria',cap:'Límite diario',minPlayers:'Mínimo de participantes',repeat:'Repeticiones por hora para revisión',capacity:'Capacidad (1–6)',minutes:'Minutos por corazón'};
 const labels={gratis:'Vidas gratuitas',compradas:'Vidas compradas',gastado:'Sabiduría consumida',alertas:'Alertas',puntos:'Puntos de Sala',puntuables:'Con premio activo',amistosas:'Sin premio activo',abandonos:'Abandonos',limite:'Al límite hoy'};
 const number=(name,title,n,min=1)=>`<label>${title}<input name="${name}" type="number" value="${n}" min="${min}" required></label>`;
 const check=(name,title,v)=>`<label><input name="${name}" type="checkbox" ${v?'checked':''}>${esc(title)}</label>`;
 let busy=false;
 async function load(change={}){
  if(busy)return;
  busy=true;msg.textContent='Sincronizando…';
  try{
   const res=await fetch('balance-api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify({player,...change})});
   const data=await res.json();
   if(!res.ok)throw Error(data.error);
   render(data);msg.textContent=change.action?'Cambio registrado.':'';
  }catch(e){msg.textContent=e.message;}
  finally{busy=false;}
 }
 function render({wallet,hearts:h,rules:r,modes,stats,events,capped,flags}){
  const controls=player?`
    <p><b>${wallet} Puntos de Sala</b> · Saldo independiente</p><h3>${h.count} / ${h.capacity} corazones</h3>
    <p>${h.next?'Próxima vida · '+new Date(h.next*1000).toLocaleString('es-CO'): 'Recarga completa'}</p>
    ${number('count','Vidas que quedarán',h.count,0)}
    <button type="button" id="bal-full">Seleccionar máximo</button>`:`
    <div class="bal-grid">${Object.entries(stats).map(([k,v])=>`<div>${labels[k]}<strong>${Number(v||0).toLocaleString('es-CO')}</strong></div>`).join('')}</div>
    <p>Al límite hoy en Bogotá (primeros 100) · ${capped.map(id=>`<a href="jugador?player=${esc(id)}">${esc(id)}</a>`).join(' · ')||'Nadie'}</p>
    <details><summary>Últimas alertas para revisión</summary>${flags.map(f=>`<p>${esc(f.created_at)} · ${esc(f.mode)} · ${esc(f.match_id)} · ${esc(f.flag)}</p>`).join('')||'Sin alertas'}</details>
    <h3>Sala · Puntos de Sala</h3>
    <p>Se abonan al ganar. No afectan al ranking global. El tope debe ser múltiplo de los puntos por victoria. La detección solo marca partidas para revisión.</p>
    <div class="bal-grid">${Object.keys(toggles).slice(0,3).map(k=>check(k,toggles[k],r[k])).join('')}
    ${Object.keys(fields).slice(0,4).map(k=>number(k,fields[k],r[k])).join('')}</div>
    <h4>Modalidades que pueden puntuar</h4>
    <div class="bal-grid">${Object.entries(modes).map(([k,title])=>check('m_'+k,title,!r.disabled.includes(k))).join('')}</div>
    <h3>Campaña · Vidas y Sabiduría</h3>
    <p>Reducir la capacidad recortará las vidas sobrantes al sincronizar. El nuevo intervalo se aplica después del próximo vencimiento.</p>
    <div class="bal-grid">${['shop','notify'].map(k=>check(k,toggles[k],r[k])).join('')}
    ${['capacity','minutes'].map(k=>number(k,fields[k],r[k])).join('')}
    ${r.prices.map((v,i)=>number('price'+i,'Coste por '+(i+1)+' ♥',v)).join('')}</div>`;
  body.innerHTML=`<form>${controls}<label>Motivo del cambio<input name="reason" minlength="5" maxlength="180" required></label>
    <button type="submit">${player?'Aplicar ajuste':'Guardar reglas'}</button></form>
    <details><summary>Historial · últimas 50 operaciones</summary>${events.map(e=>`<p>${esc(e.created_at)} · ${esc(e.player_id)} · <b>${esc(names[e.kind])} ${e.amount}</b> ${+e.cost?' · '+e.cost+' de Sabiduría':''} · ${esc(e.actor)} ${esc(e.detail)}</p>`).join('')||'Sin movimientos'}</details>`;
  const form=body.querySelector('form'),f=form.elements;
  if(player){
   f.count.max=h.capacity;
   body.querySelector('#bal-full').onclick=()=>{f.count.value=h.capacity;f.reason.focus();};
  }
  form.onsubmit=e=>{
   e.preventDefault();
   const d={reason:f.reason.value,revision:(h||r).revision,action:player?'adjust':'save'};
   if(player)d.count=+f.count.value;
   else{
    for(const k in toggles)d[k]=f[k].checked;
    for(const k in fields)d[k]=+f[k].value;
    d.disabled=Object.keys(modes).filter(k=>!f['m_'+k].checked);
    d.prices=r.prices.map((_,i)=>+f['price'+i].value);
   }
   if(confirm(player?'¿Dejar la cuenta con '+d.count+' corazones?':'¿Guardar las reglas para todo el juego?'))load(d);
  };
 }
 panel.ontoggle=()=>{if(panel.open)load();};
 panel.querySelector('button').onclick=()=>load();
})();
