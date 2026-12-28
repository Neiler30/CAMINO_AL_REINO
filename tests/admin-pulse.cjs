// No network. Real template catalog, synthetic admin and stubbed send.
const {test}=require('node:test');
const assert=require('node:assert/strict');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const {chromium}=require('playwright-core');
test('Kingdom Pulse · previsualizar, cancelar y probar en un único dispositivo',async()=>{
  const model=JSON.parse(execFileSync('php',['-r',`
    require 'php/includes/pulse_rules.php';
    require 'php/includes/pulse_admin.php';
    echo json_encode(['labels'=>KP_CATEGORIES,'catalog'=>kp_catalog(),'config'=>kp_defaults(),'names'=>array_combine(array_keys(KP_MESSAGES),array_keys(KP_MESSAGES)),'vars'=>array_combine(array_keys(KP_MESSAGES),array_map('kp_vars',array_keys(KP_MESSAGES))),'samples'=>kp_test_notices(kp_defaults(),'ADMIN','Peregrino')]);`]));
  const browser=await chromium.launch({executablePath:process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  try{
    await Promise.all([320,390,430,1280].map(async width=>{
      const page=await browser.newPage({viewport:{width,height:880}});
      const device={id:1,player_id:77337607,state:'active',username:'ADMIN',platform:'Android',browser:'Chrome',testAllowed:true};
      const sent=[],errors=[];
      page.on('pageerror',e=>errors.push(e.message));
      await page.route('**/*',route=>{
        const req=route.request();
        if(req.url().startsWith('https://example.test/imgs/'))return route.fulfill({path:path.resolve(new URL(req.url()).pathname.slice(1))});
        if(req.url()!=='https://example.test/api/pulse')return route.abort();
        const body=req.postDataJSON();
        if(body.op==='test'){sent.push(body);return route.fulfill({json:{status:'sent'}})}
        return route.fulfill({json:{...model,ready:true,chart:[],metrics:{},devices:[device,{...device,id:2,testAllowed:false}]}});
      });
      await page.setContent('<base href="https://example.test/admin/"><div data-bs-theme="'+(width===390?'dark':'light')+'"><main class="pulse"><button data-tab="editor">Diseñador</button><button data-tab="devices">Dispositivos y pruebas</button><p id="kp-result"></p><div id="kp-panel"></div></main></div>');
      await page.addStyleTag({path:'admin/css/pulse.css'});
      await page.addScriptTag({path:'admin/js/pulse.js'});
      await page.locator('.kp-metrics').waitFor({timeout:3000});
      await page.locator('[data-tab=editor]').click();
      await page.locator('.kp-design').waitFor({timeout:3000});
      await page.selectOption('[name=template]','achievement');
      await page.selectOption('[name=guide]','peregrina');
      await page.locator('.kp-scene').evaluate(im=>im.decode());
      assert.match(await page.locator('.kp-scene').getAttribute('src'),/peregrina/);
      await page.fill('[name=title]','¡Felicidades, {player_name}!');
      assert.match(await page.locator('.kp-line').innerText(),/ADMIN/);
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
      if(process.env.PULSE_SCREENSHOTS)await page.screenshot({path:path.join(process.env.PULSE_SCREENSHOTS,'designer-'+width+'.png'),fullPage:true});
      await page.selectOption('[name=size]','compact');
      assert.equal(await page.locator('.kp-scene').count(),0);
      await page.locator('[data-tab=devices]').first().click();
      const send=page.locator('[data-act=test]');
      await send.waitFor({timeout:3000});
      assert.equal(await send.count(),1);
      const type=page.locator('[name=sampleVariant]');
      for(const [key,item] of Object.entries(model.samples)){
        await page.selectOption('[name=sampleCategory]',item.category);
        await type.selectOption(key);
        const preview=await page.locator('[data-preview]').innerText();
        for(const text of [item.title,item.message,item.destination])assert.ok(preview.includes(text));
      }
      await page.selectOption('[name=sampleCategory]','events');
      await type.selectOption('started');
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
      if(process.env.PULSE_SCREENSHOTS)await page.locator('#kp-panel article').first().screenshot({path:path.join(process.env.PULSE_SCREENSHOTS,'admin-sample-'+width+'.png')});
      await page.locator('summary').click();
      await page.fill('[data-var=event_name]','Festival QA');
      await page.check('[name=plain]');
      assert.equal(await page.locator('.kp-scene').count(),0);
      assert.match(await page.locator('[data-preview]').innerText(),/Festival QA/);
      page.once('dialog',d=>d.dismiss());await send.click();assert.equal(sent.length,0);
      page.once('dialog',d=>d.accept());await send.click();
      await page.getByText(/Firebase aceptó/).waitFor({timeout:3000});
      assert.equal(sent.length,1);assert.equal(sent[0].variant,'started');
      assert.equal(sent[0].device,1);assert.equal(sent[0].revision,model.samples.started.revision);
      assert.deepEqual(errors,[]);
      await page.close();
    }));
  }finally{await browser.close()}
});
