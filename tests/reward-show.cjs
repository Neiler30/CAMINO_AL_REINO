// Run from the repository root. No network access or account is needed.
const assert=require('node:assert/strict'),{test}=require('node:test');
const fs=require('node:fs'),path=require('node:path');
let chromium;
try{({chromium}=require('playwright-core'))}catch(e){
 if(e.code!=='MODULE_NOT_FOUND')throw e;
 test('Presentación de premios',{skip:'Instala playwright-core en el entorno de pruebas'});return;
}
test('Carta, giro, ascenso, cola, movimiento reducido y paneles',async t=>{
 const chrome=process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe';
 const b=await chromium.launch(fs.existsSync(chrome)?{executablePath:chrome}:{});
 try{
  const p=await b.newPage({viewport:{width:390,height:780}}),errors=[];
  p.setDefaultTimeout(7000);p.on('pageerror',e=>errors.push(e.message));
  const c=require('../data/characters.json').find(c=>c.id==='eva');
  c.tier=require('../data/character-rarities.json')[c.rarity];c.owned=true;
  await p.route('**/*',route=>{
   const file=new URL(route.request().url()).pathname.slice(1);
   if(['perfil','jugar'].includes(file))return route.fulfill({contentType:'text/html',body:'<!doctype html><meta charset="UTF-8"><link rel="stylesheet" href="/css/reward-show.css"><script defer data-player="1" src="/js/reward-show.js"></script><body></body>'});
   if(!/^(imgs|js|css)\/[\w/.-]+$/.test(file)||file.includes('..'))return route.abort();
   return route.fulfill({path:path.resolve(file)});
  });
  await p.goto('http://localhost/perfil');
  const close=()=>p.locator('.rs-buttons button').last().click();
  await p.evaluate(c=>{
   const open=()=>RewardShow.present({kind:'character',id:'cast',cast:[c.id],duration:8000},{characters:[c]});
   open();open();
  },c);
  await p.waitForSelector('.rs-card');
  for(const [time,seen] of [[1800,'visible'],[3360,'hidden'],[6100,'hidden']]){
   const [back,face]=await p.evaluate(ms=>{
    for(const a of document.querySelector('.rs-turn').getAnimations({subtree:true})){a.pause();a.currentTime=ms}
    return ['.rs-back','.rs-face'].map(el=>getComputedStyle(document.querySelector(el)).visibility);
   },time);
   assert.equal(back,seen);assert.notEqual(face,seen);
  }
  assert.equal(await p.locator('.rs-ribbon').innerText(),'Eva');
  assert.ok((await p.locator('.rs-portrait').getAttribute('src')).endsWith(c.assets.still));
  await p.click('.rs-skip');await close();
  await p.goto('http://localhost/jugar');
  await p.evaluate(()=>{RewardShow.present({id:'test',kind:'rank',previousName:'Plata',previous:'imgs/mobile/ranking/silver-v1.webp',asset:'imgs/mobile/ranking/gold-v1.webp',name:'Oro',rankPrizes:[{gift:{sabiduria:10}}],link:'rewards'})});
  await p.waitForTimeout(150);assert.equal(await p.locator('dialog').count(),0);
  await p.goto('http://localhost/perfil');
  await p.waitForSelector('.rs-origin');assert.equal(await p.locator('.rs-rank-name').innerText(),'Plata');
  await p.waitForSelector('.rs-destination');assert.equal(await p.locator('.rs-rank-name').innerText(),'Oro');
  assert.ok(!await p.locator('.rs-bounty').isVisible());await p.waitForSelector('.rs-buttons');
  assert.equal(await p.locator('.rs-wisdom strong').innerText(),'+10');await close();
  for(const [width,height] of [[320,568],[390,780],[430,844],[859,613],[1366,680]]){
   await p.setViewportSize({width,height});
   await p.emulateMedia({reducedMotion:'reduce'});
   await p.evaluate(c=>{RewardShow.present({kind:'character',id:'eva-'+innerWidth,cast:[c.id]},{characters:[c]})},c);
   await p.waitForSelector('.rs-foot .rs-buttons');
   if(process.env.REWARD_SCREENSHOTS){
    await p.screenshot({path:path.join(process.env.REWARD_SCREENSHOTS,`eva-${width}.png`)});
   }
   for(const btn of await p.locator('.rs-foot button').all()){
    assert.ok(await btn.evaluate(el=>{
     const {x,y,width,height}=el.getBoundingClientRect();
     return el.contains(document.elementFromPoint(x+width/2,y+height/2));
    }),`Acción de personaje tapada a ${width}×${height}`);
   }
   await close();
   await p.evaluate(()=>{RewardShow.present({kind:'trophy',asset:'imgs/mobile/achievements/characters-v1.webp',grade:'Común',name:'Compañía creciente',description:'Consigue 5 compañeros adicionales en tu colección.'})});
   await p.waitForSelector('.rs-sheet');
   assert.ok(await p.evaluate(()=>document.querySelector('.rs-sheet').scrollWidth<=document.querySelector('.rs-sheet').clientWidth));
   assert.equal(await p.evaluate(()=>document.querySelector('dialog').getAnimations({subtree:true}).length),0);
   await close();
  }
  await p.waitForFunction(()=>!document.querySelector('.rs-dialog') && localStorage.getItem('car-reward-show-v1-1')===null);
  assert.deepEqual(errors,[]);
 }finally{await b.close()}
});
