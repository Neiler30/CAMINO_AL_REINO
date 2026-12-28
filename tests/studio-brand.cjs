// PHP CLI + Chrome, sin iniciar sesión ni conectar a la base de datos.
const {test}=require('node:test');
const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs'),path=require('node:path');
const {chromium}=require('playwright-core');

function render(code) {
 const html=execFileSync(process.env.PHP_BINARY||'php',['-r',code],{encoding:'utf8',maxBuffer:4*1024*1024});
 assert.doesNotMatch(html,/Warning:|Fatal error:|dekl[a4]n\s+dev/i);
 return html;
}

test('Firma de estudio en acceso, Ajustes, páginas públicas y administración',async()=>{
 const auth=String.raw`
  $_SESSION=['auth_csrf'=>'demo']; $errors=[]; $user_val=''; $adminReturn=false;
  function device_hash(){return 'demo';} function identity_csrf(){return 'demo';}
  $hero=json_decode(file_get_contents('data/characters.json'),true)[0];
  include 'includes/auth-screen.php';`;
 const pages={
  login:render("$authScreen='login';"+auth),
  register:render("$authScreen='register';"+auth),
  saved:render("$authScreen='login';$returning=['username'=>'Caminante','level'=>8];"+auth),
  admin:render('$_SESSION=[]; ?><!doctype html><meta charset="utf-8"><link rel="stylesheet" href="../admin/css/admin-workspace.css"><body class="admin-app"><div class="wrapper"><?php include "admin/includes/navigation.php";')
 };
 for(const p of ['info','descarga','documentation'])pages[p]=render("include 'app/pages/"+p+".php';");
 const chrome=process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe';
 const browser=await chromium.launch(fs.existsSync(chrome)?{executablePath:chrome}:{});
 try{
  const page=await browser.newPage({serviceWorkers:'block',reducedMotion:'reduce'});
  page.setDefaultTimeout(5000);
  await page.route('**/*',r=>{
   const u=new URL(r.request().url()),file=u.pathname.slice(1);
   if(u.origin!=='http://qa.test') return r.abort();
   if(pages[file]) return r.fulfill({contentType:'text/html; charset=utf-8',body:pages[file]});
   if(/^(imgs|css|js|fonts|admin\/css)\//.test(file)&&fs.existsSync(file)) return r.fulfill({path:file});
   return r.abort();
  });
  for(const width of [320,360,390,430,1280]){
   await page.setViewportSize({width,height:width===320?568:width===1280?800:760});
   for(const key of Object.keys(pages)){
    await page.goto('http://qa.test/'+key);
    if(key==='admin'&&width<1000) await page.locator('#sidebar').evaluate(el=>el.style.setProperty('transform','none','important'));
    const capture=async(name,el)=>{
     if(!process.env.STUDIO_SHOTS)return;
     await el.screenshot({path:path.join(process.env.STUDIO_SHOTS,name+width+'.png')});
    };
    const check=async selector=>{
     const block=page.locator(selector);
     const logo=block.getByRole('img',{name:'DEKLAN STUDIO'});
     await logo.scrollIntoViewIfNeeded();
     assert.ok(await logo.evaluate(i=>i.complete&&i.naturalWidth>0&&i.width>=95),key+width);
     assert.ok(await block.evaluate(b=>b.scrollWidth<=b.clientWidth+1),key+width);
     const rect=await logo.boundingBox();
     assert.ok(rect&&rect.x>=0&&rect.x+rect.width<=width,key+width);
     assert.equal(await block.locator('.studio-label').textContent(),'Desarrollado por');
     return block;
    };
    if(['login','register','saved'].includes(key)){
     const block=await check('.studio-auth');
     const card=await page.locator('.auth-card').boundingBox();
     assert.ok((await block.locator('img').boundingBox()).y>=card.y+card.height);
     await capture(key,width===1280?page.locator('body'):page.locator('main'));
     if(key==='login'){
      await page.getByRole('button',{name:'Ajustes',exact:true}).click();
      await capture('settings',await check('.studio-settings'));
     }
    }else if(key==='admin'){
     await capture(key,await check('.studio-admin'));
    }else{
     assert.equal(await page.locator('meta[name=author]').getAttribute('content'),'DEKLAN STUDIO');
     await check('.studio-public');
     await capture(key,page.locator('footer'));
    }
   }
  }
 }finally{await browser.close();}
});
