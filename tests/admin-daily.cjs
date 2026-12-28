// Exercise the player sheet without contacting a real account or writing rewards.
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {chromium} = require('playwright-core');

test('Semana, entrega individual y bono en la ficha de jugador', async () => {
    const chrome = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    const browser = await chromium.launch(fs.existsSync(chrome) ? {executablePath:chrome} : {});
    try {
        const read = name => fs.readFileSync('admin/'+name,'utf8');
        const html = read('jugador.php').split('<!doctype')[1]
            .replace(/<\?php require [^?]*\?>/,read('includes/theme.php'))
            .replace(/<\?[^?]*\?>/g,'')
            .replace(/<script defer src="js\/(?!player-center)[^>]+><\/script>/g,'');
        const daily = {
            week_start:'2026-12-21',days:[true,false,true,false,false,false,false],
            current_day:4,claimed_days:2,day_names:'Lunes Martes Miércoles Jueves Viernes Sábado Domingo'.split(' '),
            day_rewards:Array(7).fill({points:20,xp:15}),bonus_reward:{xp:50,points:100,sabiduria:8},
            bonus_count:5,last_bonus_week:'2026-12-14'
        };
        const u = {username:'Prueba',level:5,rank:{name:'Bronce'},player_id:'12345678',canEdit:true};
        const requests = [];
        const page = await browser.newPage({reducedMotion:'reduce'});
        page.setDefaultTimeout(5000);
        await page.route('**/*',route=>{
            const req = route.request(),path = new URL(req.url()).pathname;
            if(req.isNavigationRequest())return route.fulfill({contentType:'text/html',body:'<!doctype'+html});
            if(path==='/admin/player-api.php'){
                if(req.method()==='GET')return route.fulfill({json:{daily,u,stats:{},cast:[],defs:[],flags:{}}});
                requests.push(req.postDataJSON());
                return route.fulfill({json:{ticket:'qa',changes:[['Puntos',0,20]]}});
            }
            if(/^\/admin\/(css|js)\/[\w-]+\.(css|js)$/.test(path))return route.fulfill({path:path.slice(1)});
            return route.abort();
        });
        await page.goto('http://localhost/admin/jugador?player=12345678#rewards');
        const week = page.locator('.pc-week');
        await week.waitFor();
        assert.equal(await week.locator('li').count(),7);
        assert.equal(await week.locator('button').count(),2);
        assert.equal(await week.locator('.future button,.paid button').count(),0);
        for (const width of [320,390,430,1366]){
            await page.setViewportSize({width,height:800});
            await page.evaluate(w=>document.documentElement.dataset.bsTheme=w===390?'light':'dark',width);
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width);
            assert.ok(await week.locator('li').evaluateAll(items=>items.every(i=>i.scrollWidth<=i.clientWidth)));
        }
        await week.locator('button').first().click();
        await page.fill('#why','Verificación');
        await page.getByText('Previsualizar',{exact:true}).click();
        await page.waitForSelector('#pc-dialog .pc-changes');
        assert.deepEqual(requests.map(r=>r.action),['preview']);
        assert.deepEqual(requests[0].ops,[{type:'grant_daily',week:daily.week_start,day:2}]);
        Object.assign(daily,{days:Array(7).fill(true),current_day:7,claimed_days:7,can_claim_bonus:true});
        await page.reload();
        const bonus=page.getByRole('button',{name:'Entregar bono'});
        await bonus.waitFor();
        assert.equal(await week.locator('button').count(),0);
        assert.match(await page.locator('.pc-week-bonus').innerText(),/Bonos recibidos · 5/);
        u.canEdit=false;
        await page.reload();
        await bonus.waitFor();
        assert.ok(await bonus.isDisabled());
    } finally {await browser.close()}
});
