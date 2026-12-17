<?php
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
auth_require_admin($conn);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Escenario de práctica</title>
<link rel="stylesheet" href="../css/guide.css?v=2">
<style>
body{margin:0;text-align:center;background:#123f65;color:white;font:700 14px system-ui}
main{position:relative;width:min(480px,100%);margin:auto;height:100dvh;background:linear-gradient(#12488a26,#12386766),url(../imgs/mobile/kingdom-scene-v2.webp) center/cover}
#badge{position:absolute;top:10px;left:3%;width:94%;padding:9px 0;border-radius:16px;background:#073760}
#unit{position:absolute;left:50%;transform:translate(-50%,-50%);background:#fff2d3;color:#124b75;border-radius:16px;box-shadow:0 4px #986628;max-width:92%;padding:12px 18px}
img{width:56px;display:block;margin:auto}
.st-tool{display:inline-block;padding:6px}
</style></head><body>
<img id="scene" alt="" style="display:none;position:fixed;inset:0;width:100%;height:100%"><main><div id="badge">Elige un ensayo</div><div id="unit" hidden></div></main>
<script>
const locations=<?=file_get_contents(__DIR__.'/media/guide-lab/scenes.json')?>;
window.labTarget=(s,i)=>{
 const capture=locations[innerWidth]?.[s.target],photo=document.getElementById('scene');
 photo.style.display=capture?'block':'none';
 document.querySelector('main').style.visibility=capture?'hidden':'visible';
 document.querySelector('#sample')?.remove();
 if(capture){
    const [file,rect,...items]=capture;photo.src='media/guide-lab/'+file;
    function region([left,top,width,height],parent){
      const area=document.createElement('div');
      Object.assign(area.style,{position:'fixed',left:left+'px',top:top+'px',width:width+'px',height:height+'px'});
      parent.append(area);return area;
    }
    const target=region(rect,document.body);target.id='sample';
    for(const box of items)region(box,target).className='st-tool';
    return target;
 }
 const el=document.getElementById('unit');
 document.getElementById('badge').textContent=s.target||'Secuencia narrativa';
 const icon=document.createElement('img');
 icon.src='../imgs/mobile/icons/'+(s.id.includes('clan')?'clan':s.id.includes('vidas')?'heart':s.id.includes('premio')?'gift':s.id.includes('ranking')?'ranking':'bible')+'-v1.webp';
 el.hidden=false;el.replaceChildren(icon,s.name);
 if(s.id==='nivel_ayudas')for(const label of ['50/50','Pista','Vida','Escudo']){
    const b=document.createElement('span');b.className='st-tool';b.textContent=label;el.append(b);
 }
 el.style.top=(/ayuda|navegacion|palabra|recompensa|respuestas/.test(s.id)?81:/vidas|home_|progreso|nivel_libro/.test(s.id)?24:i%2?72:32)+'%';
 return el;
};
</script><script src="../js/guide.js?v=3"></script></body></html>
