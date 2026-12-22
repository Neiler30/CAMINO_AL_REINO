(()=>{
'use strict';
const $=s=>document.querySelector(s),form=$('#editor'),field=k=>form.elements.namedItem(k);
const kinds={frame:'Marcos',title:'Títulos',backdrop:'Fondos',stars:'Estrellas de victoria',effect:'Efectos'};
const rarity=['Común','Poco común','Raro','Épico','Legendario'];
let data=JSON.parse($('#catalog').textContent),id='',blob,url,loading=false,change=0;
const note=t=>$('output').textContent=t;
function opts(el,map){el.replaceChildren(...Object.entries(map).map(([key,n])=>new Option(n,key)))}
opts($('#group'),{'':'Todas las categorías',...kinds});opts(field('kind'),kinds);
opts(field('family'),rarity);opts(field('font'),{round:'Redonda',bold:'Negrita',serif:'Clásica'});
opts(field('goal'),data.goals);opts(field('motion'),data.motions);
const image=src=>{const i=new Image();i.alt='';i.loading='lazy';i.src=src;return i};
function list(){
 const q=$('#find').value.toLowerCase(),cat=$('#group').value,panel=$('#pieces');
 panel.replaceChildren();
 $('#revision').textContent=Object.keys(data.items).length+' piezas · Edición '+data.revision;
 for(const [key,p] of Object.entries(data.items)){
  if(cat&&cat!==p.kind||!(p.name+' '+key).toLowerCase().includes(q))continue;
  const b=document.createElement('button'),text=document.createElement('span');
  text.textContent=p.name;
  const stats=document.createElement('small');
  stats.textContent=(p.state==='published'?rarity[p.family]:'Retirado')+' · '+p.owned+' en colección';
  text.append(stats);b.append(image('../'+p.asset),text);b.setAttribute('aria-pressed',key===id);
  b.onclick=()=>{if(!loading)edit(key)};panel.append(b);
 }
 if(!panel.childElementCount)panel.textContent='Sin resultados';
 $('#history').replaceChildren(...data.history.map(h=>{const p=document.createElement('p');p.textContent=h.created+' · Admin '+h.actor+' · '+h.reason;return p}));
}
function release(){if(url)URL.revokeObjectURL(url);blob=url=null;change++}
function edit(key){
 release();id=key;const p=data.items[id]||{kind:$('#group').value||'frame',goal:'manual',target:1,family:0};
 form.reset();$('#save').disabled=false;
 for(const k of ['kind','name','desc','family','goal','source','target','font','ink'])field(k).value=p[k]??({font:'round',ink:'#fff9cb'}[k]||'');
 field('motion').value=p.motion||'glint';
 field('code').value=id;field('code').readOnly=field('kind').disabled=!!id;
 field('active').checked=p.state==='published';
 field('lettered').checked=!!p.lettered;
 field('goal').querySelector('[value=gratitude]').disabled=true;
 $('#save').disabled=p.goal==='gratitude';
 field('goal').querySelector('[value=legacy]').disabled=p.goal!=='legacy';
 $('#stats').textContent=id?p.owned+(p.owned===1?' propietario · ':' propietarios · ')+p.equipped+' en uso':'Vista previa';
 history.replaceState(null,'',location.pathname+(id?'#'+key:''));
 note('');list();preview();
}
function preview(){
 const kind=field('kind').value,v=$('#visual'),p=data.items[id],title=kind==='title',goal=field('goal').value;
 $('#download-title').hidden=!title||(!url&&!p);
 const rename=!url&&p?.lettered&&p.asset.includes('/titles/named/')&&field('name').value.trim()!==p.name;
 const lettered=url?field('lettered').checked:!!p?.lettered&&!rename;
 $('#title-mode').hidden=!title;
 $('#effect-mode').hidden=kind!=='effect';
 field('lettered').disabled=!url;
 if(!url)field('lettered').checked=lettered;
 form.querySelectorAll('[data-title]').forEach(el=>el.hidden=!title||lettered);
 field('target').disabled=['manual','vault','legacy','gratitude'].includes(goal);
 if(field('target').disabled)field('target').value=1;
 $('#spec').textContent=({title:'PNG transparente de 3 a 7 por 1 · indica si ya incluye el nombre',frame:'PNG cuadrado · centro transparente',stars:'Estrella cuadrada con transparencia',effect:'PNG cuadrado con transparencia',backdrop:'Horizontal desde 600 × 360 px'})[kind]+' · hasta 2 MB al guardar';
 v.replaceChildren();v.dataset.kind=kind;
 const src=url||(p?'../'+p.asset:'');
 if(!src){v.textContent='Selecciona la ilustración';return}
 if(title){
  const b=document.createElement('div');window.RealmRibbon(b,{lettered,asset:url||(rename?p.asset.replace('/titles/named/','/titles/'):p?.asset),name:field('name').value||'Tu título',font:field('font').value,ink:field('ink').value});
  v.append(b);
 }else if(kind==='effect'){
  window.RealmEffect(v,{motion:field('motion').value,asset:url||p.asset});
 }else{
  if(kind==='frame')v.append(image('../imgs/mobile/characters/peregrino-portrait-v1.webp'));
  v.append(image(src));
 }
}
$('#download-title').onclick=()=>{
 if(field('lettered').checked){
  const link=document.createElement('a');link.href=url||'../'+data.items[id].asset;
  link.download=(field('code').value||'titulo')+'-con-nombre.png';link.click();return;
 }
 const canvas=$('#visual canvas');
 if(!canvas)return;
 canvas.toBlob(file=>{
  if(!file)return;
  const link=document.createElement('a');link.href=URL.createObjectURL(file);
  link.download=(field('code').value||'titulo')+'-con-nombre.png';link.click();
  setTimeout(()=>URL.revokeObjectURL(link.href),15000);
 });
};
$('#art').onchange=async e=>{
 release();const file=e.target.files[0],stamp=change;
 if(!file){preview();return}
 const kind=field('kind').value;
 $('#save').disabled=true;note('Preparando ilustración…');
 try{
  if(!['image/png','image/webp','image/jpeg'].includes(file.type)||file.size>12000000)throw Error('Elige una imagen de hasta 12 MB.');
  const img=await createImageBitmap(file);
  const c=document.createElement('canvas'),scale=Math.min(1,({title:1024,frame:512,stars:512,effect:512,backdrop:1280})[kind]/img.width);
  c.width=Math.round(img.width*scale);c.height=Math.round(img.height*scale);
  if(c.height>1200){img.close();throw Error('Revisa la proporción de la imagen.')}
  c.getContext('2d',{alpha:kind!=='backdrop'}).drawImage(img,0,0,c.width,c.height);img.close();
  const result=await new Promise(done=>c.toBlob(done,kind==='backdrop'?'image/webp':'image/png',.9));
  if(!result||result.size>2097152)throw Error('La imagen no se pudo optimizar.');
  if(stamp!==change)return;
  blob=result;url=URL.createObjectURL(blob);preview();note('');
 }catch(error){if(stamp===change){note(error.message);$('#art').value='';preview()}}
 finally{if(stamp===change)$('#save').disabled=false}
};
form.oninput=e=>{
 if(e.target===field('kind')){release();$('#art').value='';$('#save').disabled=false}
 if(e.target===field('goal'))field('source').value=data.goals[e.target.value];
 if(e.target!==$('#art'))preview();
};
form.onsubmit=async e=>{
 e.preventDefault();if(loading)return;
 const meta={revision:data.revision,active:field('active').checked,lettered:field('lettered').checked};
 for(const k of ['code','kind','name','desc','goal','source','font','ink','motion','reason'])meta[k]=field(k).value.trim();
 for(const k of ['target','family'])meta[k]=Number(field(k).value);
 const body=new FormData();body.set('meta',JSON.stringify(meta));if(blob)body.set('image',blob,'asset');
 loading=true;form.inert=true;note('Guardando…');
 try{
  const res=await fetch(location.pathname,{method:'POST',headers:{'X-CSRF-Token':$('#admin-workspace').dataset.csrf},body});
  const next=await res.json();if(!res.ok)throw Error(next.error);
  data=next;edit(meta.code);note('Guardado en la edición '+data.revision);
 }catch(err){note(err.message)}finally{loading=false;form.inert=false}
};
$('#create').onclick=()=>{if(!loading){edit('');field('code').focus()}};
$('#group').onchange=$('#find').oninput=list;
function navigate(){if(!loading)edit(Object.hasOwn(data.items,location.hash.slice(1))?location.hash.slice(1):Object.keys(data.items)[0])}
window.addEventListener('hashchange',navigate);navigate();
})();
