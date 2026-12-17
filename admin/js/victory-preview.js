import {characters} from '../../js/characters/catalog.js?v=3';
const frame=document.querySelector('#victory-frame'),select=document.querySelector('#preview-character'),width=document.querySelector('#preview-width');let score=3,ready=false;
select.replaceChildren(...characters.map(c=>new Option(c.name,c.id)));select.value='peregrino';
function render(){if(!ready)return;const config={score,avatar:select.value,scenario:document.querySelector('#preview-scenario').value,reducedMotion:document.querySelector('#preview-reduced').checked};frame.contentWindow.postMessage({type:'victory-preview',config},location.origin);document.querySelector('#preview-caption').textContent=score.toLocaleString('es-CO')+' estrellas · '+select.selectedOptions[0].textContent;document.querySelector('#lab-status').textContent='Vista previa lista. Puedes cambiar de puntuación o repetir la animación.';}
function size(){frame.style.width=width.value==='auto'?'100%':width.value+'px';}
if(innerWidth<600)width.value='auto';size();
document.querySelectorAll('[data-score]').forEach(button=>button.onclick=()=>{score=Number(button.dataset.score);document.querySelectorAll('[data-score]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));render();});
for(const id of ['preview-character','preview-scenario','preview-reduced'])document.getElementById(id).onchange=render;
width.onchange=size;document.querySelector('#preview-play').onclick=render;
window.addEventListener('message',event=>{if(event.origin===location.origin&&event.source===frame.contentWindow&&event.data?.type==='victory-ready'){ready=true;render();}});
frame.addEventListener('load',()=>{ready=true;render();});
// A cached frame can finish before the catalog request.
try{if(frame.contentDocument?.readyState==='complete'){ready=true;render();}}catch{}
