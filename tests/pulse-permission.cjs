// Isolated test of player consent. No Firebase traffic or player data.
const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {chromium}=require('playwright-core');
test('Inicio, permiso bajo gesto, rechazo y activación sin opciones',async()=>{
  const browser=await chromium.launch({executablePath:process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  const files=['imgs/mobile/pulse-invite-v1.webp','css/game-ui.css','css/pulse.css','js/pulse.js'];
  const button=fs.readFileSync('includes/pulse.php','utf8').match(/<button[\s\S]*?<\/button>/)[0];
  try{
    await Promise.all([320,360,390,430,1280].map(async width=>{
      const page=await browser.newPage({viewport:{width,height:width===320?568:780},reducedMotion:width===320?'reduce':'no-preference'});
      const errors=[];page.on('pageerror',e=>errors.push(e.message));
      let apiCalls=0;
      const ops=[];let registered=width===1280,failOnce=width===390;
      await page.route('**/*',route=>{
        const url=new URL(route.request().url()),file=url.pathname.slice(1);
        const js=body=>route.fulfill({contentType:'text/javascript',headers:{'Access-Control-Allow-Origin':'http://localhost'},body});
        if(file==='service-worker.js')return js('self.addEventListener("install",()=>self.skipWaiting());');
        if(url.hostname==='www.gstatic.com'){
          if(file.endsWith('/firebase-app.js'))return js('export function initializeApp(){return {}}');
          return js('export const getMessaging=()=>({}),isSupported=()=>true,getToken=async()=>"simulated";');
        }
        if(files.includes(file))return route.fulfill({path:path.resolve(file)});
        if(file==='api/pulse'){
          apiCalls++;
          const body=route.request().postDataJSON()||{};
          ops.push(body.op||'status');
          if(body.op==='register'&&body.token==='simulated'&&route.request().headers()['x-pulse']==='example')registered=true;
          if(body.op==='unlink'){
            if(failOnce){failOnce=false;return route.abort()}
            assert.equal(route.request().headers()['x-pulse'],'example');
            registered=false;
          }
          return route.fulfill({json:{csrf:'example',prepared:true,device:registered?{state:'active',token_age:5}:null}});
        }
        if(file)return route.abort();
        return route.fulfill({contentType:'text/html',body:'<meta charset="UTF-8"><link rel="stylesheet" href="/css/game-ui.css"><link rel="stylesheet" href="/css/pulse.css"><body class="kingdom-page kingdom-home"><dialog id="tour">Tutorial</dialog><div style="max-width:390px;margin:auto;padding:0 26px">'+button+'</div><script defer data-csrf="example" src="/js/pulse.js"></script>'});
      });
      await page.addInitScript(width=>{
        Object.defineProperty(navigator.serviceWorker,'ready',{value:Promise.resolve({})});
        Object.defineProperty(navigator.serviceWorker,'getRegistration',{value:async()=>({scope:'http://localhost/',active:{scriptURL:'http://localhost/service-worker.js'}})});
        Object.defineProperty(navigator.serviceWorker,'register',{value:async()=>{throw Error('Se registró el worker dos veces')}});
        window.requests=[];
        let permission=sessionStorage.permission||'default';
        Object.defineProperty(Notification,'permission',{get:()=>permission});
        Notification.requestPermission=async()=>{
          window.requests.push(navigator.userActivation.isActive);
          return sessionStorage.permission=permission=width===360?'denied':'granted';
        };
        if(width===430)document.addEventListener('DOMContentLoaded',()=>document.querySelector('#tour').showModal());
      },width);
      await page.goto('http://localhost/');
      const ui=page.locator('.kp-dialog');
      if(width===430){
        await page.waitForTimeout(1850);
        assert.equal(await ui.isVisible(),false);
        await page.locator('#tour').evaluate(d=>d.close());
      }
      await ui.waitFor({timeout:6000});
      await ui.locator('img').evaluate(img=>img.decode());
      await ui.evaluate(el=>Promise.all(el.getAnimations().map(a=>a.finished)));
      assert.match(await ui.innerText(),/notificaciones en tu teléfono/);
      assert.deepEqual(await page.evaluate(()=>window.requests),[]);
      assert.equal(apiCalls,0);
      assert.equal(await ui.locator('button').count(),1);
      assert.equal(await page.locator('input, form').count(),0);
      assert.ok(await ui.evaluate(el=>el.scrollWidth<=el.clientWidth&&el.getBoundingClientRect().height<=innerHeight));
      if(process.env.PULSE_SCREENSHOTS)await page.screenshot({path:path.join(process.env.PULSE_SCREENSHOTS,'consent-'+width+'.png')});
      await ui.getByRole('button',{name:'Activar notificaciones'}).click();
      const state=page.locator('[data-pulse-open]');
      await page.waitForFunction(()=>/^(bloqueadas|activadas)/i.test(document.querySelector('[data-pulse-open] small').textContent.trim()),null,{timeout:4500});
      assert.deepEqual(await page.evaluate(()=>window.requests),[true]);
      assert.deepEqual(ops,width===360?[]:width===1280?['prepare']:['prepare','register']);
      assert.equal(await ui.isVisible(),false);
      if(width!==360){
        assert.equal(await state.getAttribute('aria-checked'),'true');
        assert.ok(await state.evaluate(el=>el.clientWidth>=el.scrollWidth&&el.clientHeight>=44));
        if(process.env.PULSE_SCREENSHOTS)await state.screenshot({path:path.join(process.env.PULSE_SCREENSHOTS,'enabled-'+width+'.png')});
        if(failOnce){
          await state.click();
          await page.locator('.kp-toast').waitFor({timeout:3000});
          assert.equal(await state.getAttribute('aria-checked'),'true');
        }
        await state.press('Space');
        await page.locator('[role=switch][aria-checked=false]:enabled').waitFor({timeout:3000});
        assert.equal(registered,false);
        assert.equal(await page.evaluate(()=>localStorage.getItem('car.pulse.device')),null);
        if(process.env.PULSE_SCREENSHOTS)await state.screenshot({path:path.join(process.env.PULSE_SCREENSHOTS,'disabled-'+width+'.png')});
        await state.click();
        await page.locator('[role=switch][aria-checked=true]:enabled').waitFor({timeout:3000});
        assert.equal(registered,true);
        assert.deepEqual(await page.evaluate(()=>window.requests),[true]);
        assert.deepEqual(ops.slice(-2),['unlink','register']);
        await page.reload();
        await page.locator('[role=switch][aria-checked=true]:enabled').waitFor({timeout:3000});
        assert.deepEqual(await page.evaluate(()=>window.requests),[]);
        assert.equal(ops.at(-1),'status');
      }
      if(width===360){
        await state.click();
        assert.deepEqual(await page.evaluate(()=>window.requests),[true]);
        await page.reload();
        await page.waitForTimeout(1900);
        assert.equal(await ui.isVisible(),false);
      }
      assert.deepEqual(errors,[]);
      console.log(width,'px OK');
      await page.close();
    }));
  }finally{await browser.close()}
});
