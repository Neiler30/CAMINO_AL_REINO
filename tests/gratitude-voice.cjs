// Chrome con el mezclador real y ambos MP3. Sin sesión de usuario ni llamadas al servidor.
const {test}=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const script=require('../data/agradecimiento.json');
const full=process.env.CAR_FULL_VOICE==='1';
test('Voz en el marco del juego, silencios, subtítulos y boca de los dos guías',{timeout:210000},async()=>{
 const browser=await chromium.launch({channel:'chrome'});
 try{
  for(const actor of ['peregrina','peregrino']){
   const girl=actor==='peregrina',edition=script.editions[actor];
   const src='sonidos/dialogos/'+actor+'/'+(edition?'ediciones/'+edition+'/':'')+actor+'_agradecimiento_deklan_dev.mp3';
   const poster='imgs/mobile/characters/'+actor+'-still-v1.webp',portrait=poster.replace('still','portrait');
   const marks=script.marksByActor[actor]||script.marks;
   const offer={offer:true,actor,cast:{poster,portrait,atlas:poster.replace('still','idle'),name:girl?'Peregrina':'Peregrino',motion:{period:3600,breath:.004,times:[2200,550,110,700,600,350,400,1400]}},
    lines:script.lines,voice:{marks,seconds:girl?76.83:69.8,src},banner:'imgs/mobile/appearance/titles/named/title1.png',hero:poster,portrait,name:'QA'};
   const page=await browser.newPage({viewport:{width:girl?320:430,height:girl?568:800},isMobile:true,hasTouch:true});
   const errors=[];page.on('pageerror',e=>errors.push(e.message));page.setDefaultTimeout(8500);
   await page.route('**/*',r=>{
    const u=new URL(r.request().url()),file=decodeURIComponent(u.pathname.slice(1));
    if(u.origin!=='http://qa.test')return r.abort();
    const html=body=>r.fulfill({contentType:'text/html',body:'<!doctype html><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+body});
    if(!file)return html('<script src="js/audio.js" data-shell></script><script>window.CaminoShell={connect:w=>audio.attach(w)}<\/script><style>body{margin:0}iframe{width:100%;height:100dvh;border:0}</style><button>Entrar</button>');
    if(file==='inicio')return html('<link rel="stylesheet" href="css/gratitude.css"><script src="js/audio.js"></script><script defer src="js/gratitude.js" data-token="qa"></script>');
    if(file==='php/api/gratitude.php')return r.fulfill({json:offer});
    if(!/^(imgs|css|js|sonidos)\//.test(file)||!fs.existsSync(file))return r.abort();
    return r.fulfill({path:file});
   });
   await page.addInitScript(()=>{
    const original=AudioBufferSourceNode.prototype.start;
    AudioBufferSourceNode.prototype.start=function(when,offset,...rest){
     if(this.buffer?.duration>60&&!this.loop){window.clip=this;window.began=this.context.currentTime-(offset||0)}
     return original.call(this,when,offset,...rest);
    };
    const draw=CanvasRenderingContext2D.prototype.drawImage;
    window.art=new Set();
    window.at=[0];
    if(window!==parent)window.addEventListener('DOMContentLoaded',()=>{
     let prev='';
     new MutationObserver(()=>{
      const text=document.querySelector('.th-message div')?.textContent;
      if(!text||text===prev)return;
      if(prev&&parent.clip)at.push(+(parent.clip.context.currentTime-parent.began).toFixed(3));
      prev=text;
     }).observe(document.body,{childList:true,subtree:true});
    });
    CanvasRenderingContext2D.prototype.drawImage=function(img,...args){
     if(this.canvas.closest('.th-guide'))art.add(img.tagName);
     return draw.call(this,img,...args);
    };
   });
   await page.goto('http://qa.test/');
   await page.evaluate(muted=>{
    if(muted)localStorage.setItem('camino.voiceMuted','true');
    document.querySelector('button').onclick=()=>{
     document.body.innerHTML='<iframe allow="autoplay" src="inicio"></iframe>';
     const ctx=audio.context(),meter=ctx.createAnalyser();
     audio.output('voice').connect(meter);
     const a=new Float32Array(1024);
     window.peak=0;setInterval(()=>{meter.getFloatTimeDomainData(a);peak=Math.max(peak,...a)},40);
    };
   },!girl);
   await page.tap('button');
   const frame=page.frameLocator('iframe');
   await frame.locator('.th-show').waitFor();
   if(!girl){assert.equal(await frame.locator('.th-hear').innerText(),'Escuchar');await frame.locator('.th-hear').tap()}
   await page.waitForFunction(()=>window.clip&&peak>.06);
   const child=page.frames()[1];
   await child.waitForFunction(()=>art.has('IMG')&&art.has('CANVAS'));
   assert.equal(await child.evaluate(()=>audio===parent.audio),true);
   if(process.env.CAR_SHOTS)await page.screenshot({path:process.env.CAR_SHOTS+'/voz-'+actor+'.png'});
   if(full){
    await page.waitForFunction(()=>document.querySelector('iframe').contentDocument.querySelector('.th-complete'),null,{timeout:85000});
    const at=await child.evaluate(()=>window.at);
    assert.equal(at.length,marks.length);
    for(const [i,t] of at.entries())assert.ok(Math.abs(t-marks[i])<.3,'Frase '+i+' a '+t);
    console.log(actor,JSON.stringify(at));
   }else{
    const hide=hidden=>child.evaluate(value=>{
     Object.defineProperty(document,'hidden',{configurable:true,value});
     document.dispatchEvent(new Event('visibilitychange'));
    },hidden);
    await hide(true);
    const offset=await page.evaluate(()=>{const time=clip.context.currentTime-began;window.clip=null;return time});
    await page.waitForTimeout(390);await hide(false);
    await page.waitForFunction(()=>!!window.clip);
    const resumed=await page.evaluate(()=>clip.context.currentTime-began);
    assert.ok(Math.abs(offset-resumed)<.25);
    await frame.locator('.th-hear').tap();assert.equal(await frame.locator('.th-hear').innerText(),'Escuchar');
    await page.evaluate(()=>window.clip=null);
    await frame.locator('.th-hear').tap();await page.waitForFunction(()=>!!window.clip);
    await frame.locator('.th-skip').tap();
   }
   assert.equal(await frame.locator('.th-confirm').innerText(),'Continuar mi aventura');
   assert.deepEqual(errors,[]);await page.close();
  }
 }finally{await browser.close()}
});
