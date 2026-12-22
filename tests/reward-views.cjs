// Fixtures locales para las vistas de Premios y el HUD. No usan cuentas.
const {test}=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
let chromium;
try{({chromium}=require('playwright-core'))}catch(e){
 if(e.code!=='MODULE_NOT_FOUND')throw e;
 test('Vistas de Premios',{skip:'Instala playwright-core en el entorno de pruebas'});return;
}
const portrait='imgs/mobile/characters/abel-portrait-v1.webp',frame='imgs/mobile/appearance/frames/frame12.png';
const look={frame,portrait};
const items=Object.fromEntries(['half','hint','heart','shield'].map((key,i)=>[key,{
 icon:'imgs/mobile/stories/'+key+'-v1.webp',name:['50/50','Pergamino de Sabiduría','Segunda oportunidad','Escudo'][i],
 description:['Descarta dos opciones incorrectas sin mover las demás.','Abre una pista preparada para esta pregunta.','Recupera una vida perdida antes de terminar el nivel.','Protege la siguiente respuesta.'][i],enabled:true,normal:true,special:i>=2
}]));
const journal={config:{items,aids:true,stories:true,perLevel:2,perQuestion:1,protectSpecial:true},
 bag:{half:0,hint:1,heart:0,shield:12},moves:[{item:'hint',delta:1,source:'pass',created_at:'2026-12-19'}],
 list:[{book:'Génesis',level:6,done:true,actor:{name:'Noé',portrait:'imgs/mobile/characters/noe-portrait-v1.webp'},title:'Un arco para todos',date:'2026-12-19',lesson:'Dios se comprometió a no volver a destruir toda vida con un diluvio. Al repetir «todo ser viviente», el relato nos invita a mirar más allá de una sola familia.',refs:'Génesis 9:8–17'},
 ...[17,24,32,45,68].map(level=>({level,book:level<=30?'Génesis':'Éxodo'}))]};
const styles=['game-ui','kingdom-mobile','realm-cartoon','profile-mobile','ranking-hall','community','rewards-v3','stories','vault-look','reward-show'];
const html=`<!doctype html><html lang="es"><meta charset=utf-8><meta name=story-token content=test>
${styles.map(css=>'<link rel=stylesheet href="/css/'+css+'.css">').join('')}
<body class="kingdom-page game-shared-page profile-world" style="margin:0"><main style="background:#fff2cd;width:min(100%,480px);margin:auto">
<div class="profile-hero" data-profile-look='${JSON.stringify(look)}'><span class="profile-equipped-title" hidden></span><div class="profile-top-row" style="min-height:0"><img src="/${portrait}" width="80%"><div class="profile-identity-stage">
<div class="profile-rank"><img src="/imgs/xp-ui.webp"><div><small>RANGO ACTUAL</small><strong>Gran Maestro</strong></div><span class="wt-profile-frame"><img src="/${portrait}"><img src="/${frame}"></span></div>
<dl class="profile-stats"><div><dt>Experiencia</dt><dd>351</dd></div></dl></div></div></div>
<article class="community-person"><a class="community-person-link"><img data-look="1" src="/${portrait}"><div>Amilkar<br>Nivel 4 · ID 12345678</div></a></article>
<div class="hall-row"><span class="hall-row-place">4</span><img class="hall-row-avatar" src="/${portrait}" data-look="1"><div class="hall-row-name">ADMIN</div></div>
<div style="display:flex;justify-content:space-between"><a class="hall-winner-person" style="width:32%" data-mini="1" data-look="1"><img class="hall-body" src="/imgs/mobile/characters/abel-still-v1.webp"><strong>Abel</strong></a><a class="hall-winner-person" style="width:32%" data-mini="1" data-look="1"><img class="hall-body" src="/imgs/mobile/characters/peregrino-still-v1.webp"><strong>Peregrino</strong></a><a class="hall-winner-person" style="width:32%" data-mini="1" data-look="1"><img class="hall-body" src="/imgs/mobile/characters/peregrina-still-v1.webp"><strong>Peregrina</strong></a></div><div id="portals"></div><span id="gameHudNotifBadge" hidden></span><div id="gameHudNotifications"><div id="gameHudNotificationList"></div></div>
</main><script src="/js/vault-look.js" data-base="" data-look-self="{}"></script>
<script src="/js/stories.js"></script><script src="/js/reward-show.js"></script><script src="/js/game-hud.js"></script></body></html>`;
test('Marcos, diario, bolsa, podio y avisos visibles',async()=>{
 const chrome=process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe';
 const b=await chromium.launch(fs.existsSync(chrome)?{executablePath:chrome}:{});
 try{
  const p=await b.newPage(),errors=[];p.setDefaultTimeout(5000);
  p.on('pageerror',e=>errors.push(e.message));
  let requests=0,notices=[];
  await p.route('**/*',route=>{
   const u=new URL(route.request().url()),file=u.pathname.slice(1);
   if(u.origin!=='http://qa.test')return route.abort();
   if(!file)return route.fulfill({contentType:'text/html',body:html});
   if(file==='php/api/vault.php')return route.fulfill({json:{1:look}});
   if(file==='php/api/stories.php')return route.fulfill({json:journal});
   if(file==='php/api/get_notifications.php'){
    requests++;
    if(u.searchParams.get('watch')==='s'+notices.length)return route.fulfill({status:204});
    return route.fulfill({json:{success:true,data:notices},headers:{'X-Notice-Stamp':'s'+notices.length}});
   }
   if(!/^(imgs|css|js)\//.test(file)||!fs.existsSync(file))return route.abort();
   return route.fulfill({path:file});
  });
  await p.goto('http://qa.test/');
  await p.evaluate(()=>Stories.portals(document.querySelector('#portals')));
  await p.waitForSelector('.hall-row wt-frame');
  notices=[{id:1,is_read:0,type:'room_invite',message:'Invitación',extra:{room_code:'TEST01'}}];
  await p.waitForSelector('#gameHudNotifBadge:not([hidden])');
  assert.equal(requests,2);
  await p.evaluate(()=>openGameNotifications());
  await p.waitForSelector('.game-hud-notification-actions');
  notices.push({id:2,is_read:0,type:'friend_request',message:'Amistad'});
  await p.waitForFunction(()=>document.querySelectorAll('.game-hud-notification-actions').length===2);
  await p.waitForResponse(r=>r.status()===204&&r.url().includes('get_notifications.php'));
  assert.equal(requests,5,'Una única consulta rápida sin cambios');
  assert.equal(await p.locator('.game-hud-notification-actions').count(),2);
  await p.evaluate(()=>{closeGameHudPanel('gameHudNotifications');document.querySelector('#gameHudNotifications').hidden=true});
  for(const [width,height] of [[320,568],[360,716],[390,844],[430,932],[1280,840]]){
   await p.setViewportSize({width,height});
   const shot=async name=>{if(process.env.CAR_SHOTS)await p.screenshot({path:path.join(process.env.CAR_SHOTS,name+width+'.png')})};
   await p.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>resolve()))));
   await shot('frames');
   const shield=await p.evaluate(()=>{
    const rank=document.querySelector('.profile-rank'),rim=rank.querySelector('.wt-profile-frame');
    rim.hidden=true;rank.classList.remove('has-frame');
    const size=rank.querySelector('img').offsetWidth;
    rim.hidden=false;rank.classList.add('has-frame');return size;
   });
   assert.ok(shield>0&&shield<=54,'Escudo sin marco');
   assert.equal(await p.locator('wt-frame.mini').count(),3);
   assert.ok(await p.evaluate(()=>[...document.querySelectorAll('wt-frame,.wt-profile-frame')].every(layer=>{
    const rect=layer.getBoundingClientRect();
    return [...layer.parentNode.children].filter(n=>n!==layer&&n.tagName!=='IMG').every(n=>{
     const r=n.getBoundingClientRect();return r.right<=rect.left||r.left>=rect.right||r.top>=rect.bottom||r.bottom<=rect.top;
    });
   })), 'Marcos '+width);
   for(const [i,key] of ['diary','bag'].entries()){
    await p.locator('.st-portal').nth(i).click();
    await p.waitForSelector(i?'.st-supply':'.st-chapter');
    await p.evaluate(()=>Promise.all(document.querySelector('dialog').getAnimations().map(a=>a.finished)));
    await shot(key);
    assert.ok(await p.evaluate(()=>{const body=document.querySelector('.st-body');return body.scrollWidth<=body.clientWidth}));
    await p.click('.st-exit');
   }
   await p.emulateMedia({reducedMotion:width===320?'no-preference':'reduce'});
   await p.evaluate(()=>{RewardShow.present({kind:'achievement',name:'Lote',podium:[{name:'Primera estrella',asset:'imgs/xp-ui.webp'},{name:'Sabiduría ×5',text:'Usa tu Sabiduría para forjar llaves en los Tesoros del Reino.',asset:'imgs/sabiduria-ui.webp'},{name:'Puntos ×10',asset:'imgs/puntos-ui.webp'}]})});
   await p.waitForSelector('.rs-caption');
   if(width===320)await p.waitForFunction(()=>document.querySelector('.rs-caption h2').textContent.includes('Sabiduría'));
   await p.waitForFunction(()=>document.querySelector('.rs-item').getAnimations().every(a=>a.playState!=='running'));
   await shot('podium');
   if(width===320){
    await p.click('.rs-pause');
    assert.match(await p.locator('.rs-pause').innerText(),/Reanudar/);
   }else assert.ok(await p.locator('.rs-pause').isHidden());
   await p.locator('.rs-strip button').last().click();
   assert.equal(await p.locator('.rs-caption h2').innerText(),'Puntos ×10');
   assert.equal(await p.locator('.rs-item').count(),1);
   await p.locator('.rs-buttons button').last().click();
  }
  assert.deepEqual(errors,[]);
 }finally{await b.close()}
});
