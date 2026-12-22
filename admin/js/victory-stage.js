import {showResult} from '../../js/victory-results.js?v=13';
let last={score:3,avatar:'peregrino',scenario:'first',reducedMotion:false},toastTimer;
function feedback(message){const e=document.querySelector('#preview-feedback');e.textContent=message;clearTimeout(toastTimer);toastTimer=setTimeout(()=>e.textContent='',3500);}
function render(config={}){
 last={...last,...config};const score=Math.max(0,Math.min(3,Math.round(Number(last.score)*2)/2)),scenario=last.scenario;
 const status=['pending','error','lives'].includes(scenario)?scenario:null,book=scenario==='book',repeat=scenario==='repeat',record=scenario==='record',passed=score>0;
 const data=status?{status}:{attempt_stars:score,stars:repeat?3:score,passed,correct_answers:score?score*2+4:4,xp_earned:Math.trunc(score*15),points_earned:[0,30,50,60,75,90,100][score*2],sabiduria_earned:passed?10:0,first_completion:!repeat&&!record,improved:record&&passed,new_max_level:book&&passed?31:passed?2:1,new_level_unlocked:passed&&!repeat&&!record,book_completed:book&&passed,streak:score===3?3:0};
 if(scenario==='achievements')data.achievements=[['Primer paso','bible'],['Por el buen camino','path'],['Estrella de Génesis','ranking'],['Sabiduría en acción','crown']].map(([name,icon])=>({name,asset:'imgs/mobile/icons/'+icon+'-v1.webp'}));
 return showResult(data,{level:book?30:1,book:'Génesis · DEMO',avatar:last.avatar,reducedMotion:last.reducedMotion,onNavigate:(label)=>feedback('Demostración: '+label),review:[{question:'Ejemplo de repaso',correct:'Una oportunidad para aprender',explanation:'Aquí aparecerán las preguntas de la partida real.'}],retry:()=>render({scenario:'first'})});
}
window.previewVictory=(score,status)=>render({score,scenario:status||'first'});
window.addEventListener('message',event=>{if(event.origin===location.origin&&event.source===parent&&event.data?.type==='victory-preview')render(event.data.config);});
// HUD links remain visible and interactive without leaving the testing frame.
document.addEventListener('click',event=>{const link=event.target.closest('.game-shared-top a,.game-shared-bottom a,.game-admin-entry,.game-hud-logout');if(link){event.preventDefault();event.stopImmediatePropagation();feedback('Demostración: '+(link.getAttribute('aria-label')||link.textContent.trim()));}},true);
render();if(parent!==window)parent.postMessage({type:'victory-ready'},location.origin);
