// Desde la raíz del juego con playwright-core y Chrome. Sin sesión ni red externa.
const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const catalog=require('../data/appearance.json');
const dirs={frame:'frames',title:'titles',backdrop:'backgrounds',stars:'victory-stars',effect:'effects'};
test('Arte de colección, efectos, transición del HUD y medias estrellas',async()=>{
 const chrome=process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe';
 const browser=await chromium.launch(fs.existsSync(chrome)?{executablePath:chrome}:{});
 try{
  const page=await browser.newPage({viewport:{width:320,height:650}});
  await page.route('**/*',r=>{
   const u=new URL(r.request().url()),file=u.pathname.slice(1);
   if(u.origin!=='http://qa.test')return r.abort();
   if(!file)return r.fulfill({contentType:'text/html',body:'<!doctype html><meta charset="UTF-8"><link rel="stylesheet" href="css/vault-look.css"><link rel="stylesheet" href="css/victory-results.css"><a class="game-hud-player" style="display:block;width:119px"><span><small class="wt-level">Nivel 3</small></span></a>'});
   if(!/^(imgs|css|js)\//.test(file)||!fs.existsSync(file))return r.abort();
   return r.fulfill({path:file});
  });
  await page.goto('http://qa.test/');
  const items=Object.entries(catalog).map(([id,p])=>({...p,id,lettered:p.kind==='title',asset:'imgs/mobile/appearance/'+dirs[p.kind]+(p.kind==='title'?'/named/':'/')+id+(p.kind==='backdrop'?'.webp':'.png')}));
  const hashes=new Set(items.map(p=>require('node:crypto').createHash('sha256').update(fs.readFileSync(p.asset)).digest('hex')));
  assert.equal(hashes.size,items.length);
  for(const [k,min] of Object.entries({frame:20,title:30,backdrop:20,stars:10,effect:8}))assert.ok(items.filter(p=>p.kind===k).length>=min);
  const errors=await page.evaluate(async rows=>{
   const errors=[],script=document.createElement('script');
   script.dataset.base='';script.dataset.lookSelf='{}';script.src='js/vault-look.js';
   await new Promise((done,fail)=>{script.onload=done;script.onerror=fail;document.body.append(script)});
   const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
   const {star,showResult}=await import('/js/victory-results.js');
   for(const p of rows){
    const img=new Image();img.src=p.asset;await img.decode();
    const w=canvas.width=img.naturalWidth,h=canvas.height=img.naturalHeight;
    ctx.drawImage(img,0,0);
    if(p.kind==='backdrop'){
     if(w<600||h<360||w<=h)errors.push(p.id);
    }else{
     const data=ctx.getImageData(0,0,w,h).data;
     let alpha=0,ink=0,center=0;
     for(let i=0;i<w*h;i++){
      const a=data[i*4+3];
      if(!a)alpha++;
      if(a>190)ink++;
      if(p.kind==='frame'&&a>5&&Math.hypot(i%w-w/2,Math.floor(i/w)-h/2)<w*.18)center++;
     }
     if(center||alpha<.02*w*h||ink<.05*w*h||w<220||(p.kind==='title'?w<320||w<3*h:w!==h))errors.push([p.id,w,h,center]);
    }
    if(p.kind==='title'){
     RealmLook.title(p);
     const line=document.querySelector('.wt-level'),label=line.querySelector('u');
     await new Promise(done=>requestAnimationFrame(()=>requestAnimationFrame(done)));
     const banner=line.querySelector('em');
     if(!banner.style.backgroundImage.includes(p.asset)||banner.querySelector('canvas')||getComputedStyle(label).opacity!=='0')errors.push('Rotulación duplicada o ausente · '+p.name);
     if(label.textContent!==p.name||line.querySelectorAll('em').length!==1)errors.push(p.name);
    }
    if(p.kind==='stars'){
     RealmLook.stars=p.asset;
     for(let n=.5;n<=3;n+=.5)for(let j=0;j<3;j++){
      const s=star(n-j);
      if(s.style.getPropertyValue('--fill')!==Math.min(1,Math.max(0,n-j))*100+'%'||![...s.children].every(i=>i.src===img.src))errors.push([p.id,n,j]);
     }
    }
   }
   const stage=document.createElement('div');
   stage.style.cssText='position:relative;width:160px;height:180px';document.body.append(stage);
   const paths=new Set();
   for(const p of rows.filter(p=>p.kind==='effect')){
    RealmLook.showEffect(stage,p);
    const icon=stage.querySelector('.look-fx i'),style=getComputedStyle(icon);
    if(stage.childElementCount!==1||!icon.offsetWidth||!style.backgroundImage.includes(new URL(p.asset,document.baseURI).href)||!icon.getAnimations().length)errors.push(['Efecto invisible',p.id]);
    paths.add(style.animationName);
   }
   if(paths.size!==8)errors.push('Movimientos repetidos');
   RealmLook.showEffect(stage,null);
   if(stage.childElementCount)errors.push('Efecto residual');
   RealmLook.effectArt=rows.find(p=>p.id==='sky');
   for(const [passed,status,reducedMotion] of [[true,'ok',false],[true,'ok',true],[false,'lives',false],[true,'pending',false],[true,'error',false]]){
    const result=showResult({passed,status,attempt_stars:3,correct_answers:10},{level:1,reducedMotion});
    const fx=document.querySelector('.victory-scene .look-fx');
    if(!!fx!==(passed&&status==='ok')||fx&&(fx.dataset.motion!=='meteor'||!!fx.getAnimations({subtree:true}).length===reducedMotion))errors.push(['Victoria',status,reducedMotion]);
    result.close();
   }
   const line=document.querySelector('.wt-level'),clocks=line.getAnimations();
   if(!clocks.some(a=>a.animationName==='wt-breathe'))errors.push('Falta transición');
   clocks.forEach(a=>a.pause());
   for(const ms of [0,1500,2999,3000,3100,5999,6000,8999,9000,10000,12000]){
    for(const a of clocks)a.currentTime=ms;
    const opacity=Number(getComputedStyle(line).opacity);
    if(ms%3000===0&&opacity!==0||ms===1500&&opacity!==1||ms===3100&&!(opacity>0&&opacity<1))errors.push(['Fundido',ms,opacity]);
    if(ms===3100)RealmLook.title(rows.find(p=>p.id==='title2'));
    const banner=getComputedStyle(line.querySelector('em')),level=getComputedStyle(line.querySelector('b'));
    const show=ms%6000>=3000;
    if(+banner.opacity!==Number(show)||+level.opacity!==Number(!show)||banner.backgroundPositionX!=='0%')errors.push(['Cadencia o alineación',ms,banner.opacity,level.opacity,banner.backgroundPositionX]);
   }
   RealmLook.title(null);if(document.querySelector('.wt-level em'))errors.push('Nivel sin título');
   return errors;
  },items);
  assert.deepEqual(errors,[]);
 }finally{await browser.close()}
});
