// Prueba aislada de la presentación, sin cuenta ni red externa.
const {test}=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const script=require('../data/agradecimiento.json');
test('Regalo con ambos guías, avisos, omisión, respuesta perdida y cierre',async()=>{
 const chrome=process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe';
 const browser=await chromium.launch(fs.existsSync(chrome)?{executablePath:chrome}:{});
 try{
  for(const width of [320,390,430,1280]){
   const actor=width===320||width===430?'peregrina':'peregrino';
   const poster='imgs/mobile/characters/'+actor+'-still-v1.webp',portrait=poster.replace('still','portrait');
   const page=await browser.newPage({viewport:{width,height:width===320?568:740},reducedMotion:width===320?'reduce':'no-preference'});
   const errors=[];page.on('pageerror',e=>errors.push(e.message));page.setDefaultTimeout(7000);
   const offer={offer:true,actor,cast:{poster,portrait,atlas:poster.replace('still','idle'),name:actor==='peregrina'?'Peregrina':'Peregrino',motion:{period:3600,breath:.004,times:[2200,550,110,700,600,350,400,1400]}},
    lines:script.lines,voice:{marks:script.marks.map(t=>t<50?t/70:t),seconds:69.8,src:null},
    banner:'imgs/mobile/appearance/titles/named/title1.png',hero:poster,portrait,frame:'imgs/mobile/appearance/frames/frame1.png',name:'Caminante'};
   let claims=0,views=0;
   await page.route('**/*',r=>{
    const u=new URL(r.request().url()),file=u.pathname.slice(1);
    if(u.origin!=='http://qa.test')return r.abort();
    if(!file)return r.fulfill({contentType:'text/html',body:'<!doctype html><meta charset="UTF-8"><link rel="stylesheet" href="css/gratitude.css"><script>let busy=true;window.homeAlertsPending=()=>busy</script><script defer src="js/gratitude.js" data-token="test" data-studio="DEKLAN STUDIO" data-logo="imgs/mobile/studio/deklan-studio.svg"></script>'});
    if(file==='php/api/gratitude.php'){
     assert.equal(r.request().headers()['x-csrf-token'],'test');
     if(r.request().postData()==='op=view'){views++;return r.fulfill({json:offer})}
     assert.equal(r.request().postData(),'op=claim');claims++;
     if(width===320)return r.fulfill({status:409,json:{error:'El evento ha finalizado.'}});
     if(width===390&&claims===1)return r.abort();
     return r.fulfill({json:{confirmed:true,banner:{}}});
    }
    if(!/^(imgs|css|js)\//.test(file)||!fs.existsSync(file))return r.abort();
    return r.fulfill({path:file});
   });
   await page.goto('http://qa.test/');await page.waitForFunction(()=>!document.querySelector('.th-show'));
   await page.evaluate(()=>{busy=false;document.body.className='ready'});
   await page.waitForSelector('.th-show[data-phase=gift]');await page.waitForTimeout(950);
   assert.equal(views,2);assert.equal(claims,0);
   assert.ok(await page.locator('.th-reveal img').evaluate(i=>i.naturalWidth>0));
   const shot=async name=>{if(process.env.CAR_SHOTS)await page.locator('.th-show').screenshot({path:process.env.CAR_SHOTS+'/'+name+width+'.png'})};
   await shot('gift');await page.click('.th-skip');await page.waitForTimeout(530);await shot('thanks');
   assert.equal(await page.locator('.th-final img[alt="DEKLAN STUDIO"]').count(),1);
   assert.equal(claims,0);assert.equal(await page.locator('.th-final').evaluate(d=>d.scrollWidth<=d.clientWidth&&[...d.querySelectorAll('img')].every(i=>i.naturalWidth>0)),true);
   await page.click('.th-confirm');
   if(width===320||width===390){await page.waitForFunction(()=>document.querySelector('.th-final [role=status]').textContent!=='Confirmando…');await page.click('.th-confirm')}
   await page.waitForSelector('.th-show',{state:'detached'});
   assert.equal(claims,width===390?2:1);assert.deepEqual(errors,[]);await page.close();
  }
 }finally{await browser.close()}
});
