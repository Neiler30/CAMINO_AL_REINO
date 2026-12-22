// Optional integration test. Install playwright-core and its browsers outside the game.
// Uses a temporary loopback origin, the real PHP shell, MP3s and worker. No player accounts.
const assert = require('node:assert/strict');
const {test} = require('node:test');
const {execFileSync} = require('node:child_process');
const {readFileSync, existsSync} = require('node:fs');
const {resolve, extname} = require('node:path');
const http = require('node:http');
let engines;
try { engines=require('playwright-core'); } catch (error) {
    if (error.code!=='MODULE_NOT_FOUND') throw error;
    test('Navegadores de audio',{skip:'Instala playwright-core en el entorno de pruebas'});
    return;
}
const {chromium, firefox, webkit} = engines;
const root = resolve(__dirname, '..');
const shell = execFileSync(process.env.PHP_BINARY || 'php', ['-r',
    "$route='inicio'; $routes=['inicio','perfil','ranking']; require 'app/player-shell.php';"], {cwd:root});
const types = {'.js':'application/javascript','.mp3':'audio/mpeg','.webmanifest':'application/manifest+json',
    '.html':'text/html','.png':'image/png','.webp':'image/webp'};
const pages = ['/inicio','/perfil','/ranking'];
function fixture() {
    return http.createServer((req,res)=>{
        const path = decodeURIComponent(new URL(req.url,'http://localhost').pathname);
        if (pages.includes(path)) {
            const child = req.headers['sec-fetch-dest']==='iframe' || req.headers['x-camino-dest']==='iframe';
            res.setHeader('Content-Type','text/html');
            return res.end(child ? '<script src="js/audio.js?v=17"></script><button>OK</button><a href="/perfil">Perfil</a><a href="/ranking">Ranking</a>' : shell);
        }
        const file = resolve(root,'.'+path);
        const type = types[extname(path)];
        if (!type || !/^\/(js|sonidos|imgs)\/|^\/(service-worker\.js|offline\.html|manifest\.webmanifest)$/.test(path) || path.includes('..') || path.includes('\\') || !existsSync(file)) {
            res.writeHead(404);return res.end();
        }
        res.setHeader('Content-Type',type);
        res.end(readFileSync(file));
    });
}
for (const [name,engine,mobile] of [['Chrome',chromium,false],['Chrome móvil',chromium,true],['Firefox',firefox,false],['WebKit móvil',webkit,true]]) {
    test(name, {timeout:90000}, async t=>{
        const server=fixture();
        await new Promise(ok=>server.listen(0,'127.0.0.1',ok));
        t.after(()=>server.close());
        const browser=await engine.launch(engine===chromium ? {channel:'chrome'} : {});
        t.after(()=>browser.close());
        const page=await browser.newPage({isMobile:mobile,hasTouch:mobile,viewport:mobile?{width:390,height:844}:{width:1280,height:800}});
        const errors=[];
        page.on('pageerror',err=>errors.push(err.message));
        page.setDefaultTimeout(15000);
        await page.addInitScript(low=>{
            if (low) Object.defineProperty(navigator,'deviceMemory',{value:2});
            window.mediaElements=0;
            window.Audio=new Proxy(Audio,{construct(target,args){window.mediaElements++; return Reflect.construct(target,args)}});
        },mobile&&engine===chromium);
        const origin='http://127.0.0.1:'+server.address().port;
        if(engine===chromium){
            await page.goto(origin+'/offline.html');
            await page.evaluate(async()=>{
                await caches.open('camino-reino-pwa-v88');
                await caches.open('camino-reino-pwa-v88-assets');
            });
        }
        await page.goto(origin+'/inicio');
        if (!await page.evaluate(()=>!!(window.AudioContext||window.webkitAudioContext))) {
            assert.equal(await page.evaluate(()=>window.mediaElements),0);
            assert.deepEqual(errors,[]);
            t.skip('Este binario carece de Web Audio. Se comprobó solo el arranque sin sonido.');
            return;
        }
        const frame=page.frameLocator('#player');
        await frame.locator('button').click();
        await page.waitForFunction(()=>window.audio?.music.fondo.currentTime>.2);
        assert.ok(await page.evaluate(async()=>{
            const ctx=audio.context(),analyser=ctx.createAnalyser(),bus=audio.output('music');
            bus.connect(analyser);
            const samples=new Float32Array(analyser.fftSize);
            try{
                for(let i=0;i<20;i++){
                    await new Promise(ok=>setTimeout(ok,55));
                    analyser.getFloatTimeDomainData(samples);
                    if(samples.some(x=>Math.abs(x)>.00001))return true;
                }
                return false;
            }finally{bus.disconnect(analyser)}
        }),'Señal de música en el mezclador');
        const stats=await page.evaluate(()=>{
            window.savedSource=audio.music.fondo.source;
            window.savedContext=audio.context();
            const b=savedSource.buffer;
            audio.setVolume('music',.43);
            return {rate:b.sampleRate,seconds:b.duration,channels:b.numberOfChannels,MiB:b.length*b.numberOfChannels*4/1048576};
        });
        t.diagnostic(JSON.stringify(stats));
        assert.ok(Math.abs(stats.seconds-231)<1);
        for(const route of ['perfil','ranking','perfil','ranking']){
            await frame.locator('a[href="/'+route+'"]').click();
            await page.waitForFunction(route=>location.pathname==='/'+route,route);
            assert.ok(await page.evaluate(()=>audio===frames[0].audio && audio.context()===savedContext &&
                audio.music.fondo.source===savedSource && savedSource.loop && savedContext.state==='running'));
        }
        assert.equal(await page.evaluate(()=>window.mediaElements),0);
        await page.evaluate(()=>document.dispatchEvent(new Event('freeze')));
        await page.waitForFunction(()=>savedContext.state==='suspended');
        const cursor=await page.evaluate(()=>audio.music.fondo.currentTime);
        await page.waitForTimeout(180);
        assert.equal(await page.evaluate(()=>audio.music.fondo.currentTime),cursor);
        await page.evaluate(()=>document.dispatchEvent(new Event('resume')));
        await page.waitForFunction(cursor=>audio.music.fondo.currentTime>cursor,cursor);
        assert.ok(await page.evaluate(()=>audio.music.fondo.source===savedSource));
        await page.evaluate(()=>audio.playMusic('questions',100));
        await page.waitForFunction(()=>audio.music.questions.source && !audio.music.fondo.source);
        await page.evaluate(()=>{window.savedSource=null;audio.playMusic('fondo',100)});
        await page.waitForFunction(()=>audio.music.fondo.source && !audio.music.questions.source);
        assert.ok(await page.evaluate(()=>audio.music.fondo.currentTime)>=cursor);
        assert.equal(await page.evaluate(()=>window.mediaElements),0);
        if(engine===chromium){
            await page.waitForFunction(()=>navigator.serviceWorker.controller);
            const keys=await page.evaluate(()=>caches.keys());
            const version=readFileSync(resolve(root,'service-worker.js'),'utf8').match(/const SHELL = PREFIX \+ '(v[0-9]+)'/)[1];
            assert.ok(keys.includes('camino-reino-pwa-'+version));
            assert.ok(!keys.some(k=>k.includes('v88')));
            await page.reload();
            await frame.locator('button').click();
            await page.waitForFunction(()=>audio.music.fondo.source);
            assert.ok(await page.evaluate(()=>audio.music.fondo.offset)>=cursor);
            assert.equal(await page.evaluate(()=>audio.getVolume('music')),.43);
        }
        assert.deepEqual(errors,[]);
    });
}
