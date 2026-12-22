// node --test tests/audio.cjs. No necesita servidor, altavoces ni cuentas de prueba.
const {test} = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync, existsSync} = require('node:fs');
const {resolve} = require('node:path');
const {pathToFileURL, fileURLToPath} = require('node:url');
const vm = require('node:vm');

function scene() {
    const script = resolve(__dirname, '../js/audio.js');
    const played = [], fetched = [];
    const contexts=[];
    class AudioContext extends EventTarget {
        constructor(){ super(); contexts.push(this); }
        change(state){this.state=state;this.dispatchEvent(new Event('statechange'))}
        async suspend(){this.change('suspended')}
        async resume(){if(!this.block)this.change('running')}
        state = 'running';
        currentTime = 0;
        decodeAudioData(path) { return {path,duration:231}; }
        createGain() {
            return {gain: {cancelScheduledValues(){}, setTargetAtTime(){}, setValueAtTime(){}, linearRampToValueAtTime(){}}, connect(){}, disconnect(){}};
        }
        createBufferSource() {
            return {
                playbackRate: {},
                connect(node) { return node; },
                disconnect(){this.disconnected=true},
                start(time,offset) { this.offset=offset; this.time = time; played.push(this); },
                stop() { this.stopped = true; }
            };
        }
    }
    const window = new EventTarget(), document = new EventTarget(), prefs = new Map();
    window.AudioContext = AudioContext;
    window.document = document;
    document.currentScript = {src:pathToFileURL(script).href};
    vm.runInNewContext(readFileSync(script,'utf8'), {
        requestAnimationFrame:()=>1, cancelAnimationFrame:()=>{}, window, document, URL, setTimeout, clearTimeout, AbortController, localStorage:{getItem:k=>prefs.get(k)??null, setItem:(k,v)=>prefs.set(k,v)}, performance:{now:()=>0},
        fetch:async url=>{
            const path = fileURLToPath(url);
            fetched.push(path);
            return {ok:existsSync(path), arrayBuffer:()=>path};
        }
    });
    return {audio:window.audio, window, document, contexts, played, fetched, prefs};
}
const flush = () => new Promise(setImmediate);
for (let score = 0; score <= 3; score += .5) {
    test('Resultado de ' + score + ' estrellas', async () => {
        const {audio,played,fetched} = scene();
        audio.victory({xp_earned:score*10},score);
        await flush();
        const count = name => played.filter(s=>s.buffer.path.endsWith(name+'.mp3'));
        const stars = count('estrellas winner');
        assert.equal(stars.length,Math.ceil(score));
        assert.equal(fetched.filter(p=>p.endsWith('estrellas winner.mp3')).length,Number(score>0));
        assert.deepEqual(stars.map(s=>s.time),Array.from({length:stars.length},(_,i)=>.24+i*.43));
        if (score%1) assert.ok(stars.at(-1).playbackRate.value>1.4);
        assert.equal(count('puntos,xp,sabiduria').length,Number(score>0));
        assert.equal(count('nivel comletado 3 estrellas').length,Number(score===3));
        assert.equal(count('winner 2 y 2,5 eestrellas').length,Number(score===2||score===2.5));
    });
}
test('Omitir, silenciar y salir cancelan incluso los efectos pendientes',async()=>{
    const {audio,played,window} = scene();
    audio.victory({book_completed:true},3);
    audio.stopSound('victory');
    await flush();
    assert.equal(played.length,0);
    await audio.playSound('enter');
    audio.updateSoundState(false);
    await audio.playSound('aid');
    assert.equal(played.length,1);
    assert.ok(played[0].stopped);
    audio.updateSoundState(true);
    for (const sound of ['forge','reward','aid','book']) await audio.playSound(sound);
    assert.equal(played.length,5);
    window.dispatchEvent(new Event('pagehide'));
    assert.ok(played.every(item=>item.stopped));
});
test('Música y efectos independientes, sin reiniciar la pista de preguntas',async()=>{
    const {audio} = scene();
    audio.updateSoundState(false);
    audio.playMusic('questions');
    await flush();
    const track = audio.music.questions;
    assert.ok(existsSync(fileURLToPath(track.src)));
    assert.ok(track.loop && !track.paused);
    audio.context().currentTime = 30;
    audio.playMusic('questions');
    assert.equal(track.currentTime,30);
    audio.updateMusicState(false);
    assert.ok(track.paused);
    audio.updateMusicState(true);
    await flush();
    assert.equal(track.source.offset,30);
    assert.ok(!track.paused);
    audio.stopMusic();
    assert.ok(track.paused);
    assert.equal(track.currentTime,0);
});

test('Reutiliza la pista y el motor al cambiar de pantalla',async()=>{
    const {audio} = scene();
    audio.playMusic('fondo',0);
    await flush();
    const track=audio.music.fondo;
    audio.context().currentTime=18;
    const child=new EventTarget();
    child.document=new EventTarget();
    audio.attach(child);
    assert.equal(child.audio,audio);
    child.dispatchEvent(new Event('pagehide'));
    assert.equal(child.audio.registerMusic('otra','fondo.mp3'),'fondo');
    audio.playMusic('fondo');
    assert.equal(track.currentTime,18);
    assert.ok(!track.paused);
    audio.playMusic('questions',0);
    await flush();
    assert.ok(track.paused && !audio.music.questions.paused);
    audio.playMusic('fondo',0);
    await flush();
    assert.equal(track.currentTime,18);
    assert.ok(audio.music.questions.paused && !track.paused);
});
test('Los niveles se guardan y el silencio de premios no afecta a la música',async()=>{
    const {audio, played, prefs}=scene();
    audio.setVolume('master',.5);
    audio.setVolume('music',.4);
    audio.setVolume('sound',.3);
    audio.setVolume('ui',.2);
    audio.setEnabled('rewards',false);
    assert.equal(prefs.get('musicVolume'),'0.4');
    assert.equal(prefs.get('rewardsEnabled'),'false');
    assert.equal(audio.gainFor('music'),.2);
    assert.equal(audio.gainFor('ui'),.03);
    await audio.playSound('reward');
    await audio.playSound('aid');
    assert.equal(played.length,1);
    audio.setEnabled('master',false);
    assert.ok(played[0].stopped);
    assert.equal(audio.gainFor('music'),0);
    audio.setEnabled('master',true);
    assert.equal(audio.gainFor('music'),.2);
    assert.equal(audio.gainFor('rewards'),0);
});

test('Cada gesto usa su MP3 de interfaz y el canal respeta el silencio',async()=>{
    const {audio,played}=scene();
    for(const [key,file] of Object.entries({
        select:'interface select',interaction:'otras interacciones',locked:'select error',
        notification:'notificacion',warning:'advetencia'
    })){
        await audio.tap(key);
        assert.ok(played.at(-1).buffer.path.endsWith(file+'.mp3'));
    }
    assert.equal(played.length,5);
    assert.ok(played.slice(0,-1).every(source=>source.stopped));
    audio.setEnabled('ui',false);
    await audio.tap('locked');
    assert.equal(played.length,5);
    await audio.playSound('bien');
    assert.equal(played.length,6);
});
test('Los avisos nuevos suenan una vez aunque Inicio y el HUD consulten a la vez',async()=>{
    for(const initial of [[],[{id:3,is_read:0}]]){
        const {audio,played}=scene();
        audio.observeNotifications(initial);
        audio.observeNotifications([{id:4,is_read:'1'}]);
        await flush();
        assert.equal(played.length,0);
        const batch=[{id:'6',is_read:'0'},{id:5,is_read:0}];
        audio.observeNotifications(batch);
        audio.observeNotifications(initial);
        audio.observeNotifications(batch);
        await flush();
        assert.equal(played.length,1);
        assert.ok(played[0].buffer.path.endsWith('notificacion.mp3'));
        played[0].onended();
        audio.observeNotifications(batch);
        await flush();
        assert.equal(played.length,1);
        audio.observeNotifications([{id:7,is_read:0}]);
        await flush();
        assert.equal(played.length,2);
    }
});
test('El toque de navegación termina aunque la pantalla salga antes de decodificar',async()=>{
    const {audio,played}=scene();
    const child=new EventTarget();
    child.document=new EventTarget();
    audio.attach(child);
    audio.tap('select');
    audio.playSound('reward');
    child.dispatchEvent(new Event('pagehide'));
    await flush();
    assert.equal(played.length,1);
    assert.ok(played[0].buffer.path.endsWith('interface select.mp3'));
});

test('Visibilidad, congelación y BFCache conservan fuente, fase y un solo contexto',async()=>{
    const {audio,window,document,played,fetched,contexts}=scene();
    audio.playMusic('fondo',0);
    await flush();
    const ctx=audio.context(),track=audio.music.fondo;
    ctx.currentTime=236;
    assert.equal(track.currentTime,5);
    document.hidden=true;
    document.dispatchEvent(new Event('visibilitychange'));
    document.dispatchEvent(new Event('freeze'));
    window.dispatchEvent(new Event('pagehide'));
    assert.equal(ctx.state,'suspended');
    assert.ok(track.paused);
    await audio.playSound('reward');
    document.hidden=false;
    document.dispatchEvent(new Event('resume'));
    assert.equal(ctx.state,'suspended');
    window.dispatchEvent(new Event('pageshow'));
    assert.equal(ctx.state,'running');
    assert.equal(track.currentTime,5);
    assert.equal(contexts.length,1);
    assert.equal(fetched.length,1);
    assert.equal(played.length,1);
    assert.ok(played[0].loop&&!played[0].stopped);
    assert.equal(played[0],track.source);
});
test('Autoplay bloqueado, primer gesto e interrupción externa',async()=>{
    const {audio,document,played,window,fetched}=scene();
    const ctx=audio.context();
    ctx.block=true;
    ctx.state='suspended';
    audio.playMusic('fondo');
    await flush();
    assert.equal(fetched.length,0);
    ctx.block=false;
    document.dispatchEvent(new Event('pointerdown'));
    await flush();
    assert.equal(played.length,1);
    ctx.currentTime=23;
    ctx.block=true;
    ctx.change('interrupted');
    assert.ok(audio.music.fondo.paused);
    ctx.block=false;
    window.dispatchEvent(new Event('focus'));
    assert.equal(ctx.state,'running');
    assert.equal(audio.music.fondo.currentTime,23);
    assert.equal(played.length,1);
});
test('Una carga tardía nunca reemplaza otro fondo ni suena tras detenerlo',async()=>{
    const {audio,played,fetched}=scene();
    const ctx=audio.context(),decode=ctx.decodeAudioData;
    let finish;
    ctx.decodeAudioData=p=>new Promise(resolve=>{finish=()=>resolve(decode(p))});
    audio.playMusic('fondo',0);
    audio.playMusic('fondo',0);
    await flush();
    audio.playMusic('questions',0);
    assert.equal(fetched.length,1);
    ctx.decodeAudioData=decode;
    finish();
    await flush();
    assert.equal(played.length,1);
    assert.equal(played[0],audio.music.questions.source);
    assert.ok(!audio.music.fondo.source);
    audio.playMusic('fondo',0);
    audio.stopMusic();
    await flush();
    assert.ok(played.every(s=>s.stopped));
});
test('Invertir el fundido conserva la fuente y libera la pista saliente',async()=>{
    const {audio,played}=scene();
    const ctx=audio.context();
    audio.playMusic('fondo',0);
    await flush();
    audio.playMusic('questions',650);
    await flush();
    ctx.currentTime=.25;
    audio.playMusic('fondo',650);
    assert.equal(played.length,2);
    ctx.currentTime=1;
    ctx.change('running');
    assert.equal(audio.music.fondo.source,played[0]);
    assert.equal(audio.music.questions.source,null);
    assert.ok(played[1].stopped&&played[1].disconnected);
    assert.equal(audio.music.fondo.currentTime,1);
});
test('Ambientes de Cámara y Forja usan el contexto global y se retiran al salir',async()=>{
    const {audio,played}=scene();
    audio.playMusic('fondo',0);
    await flush();
    const end=audio.ambience(audio.music.nivel_genesis.src);
    await flush();
    assert.ok(played[1].loop);
    end();
    assert.ok(played[1].stopped&&!played[0].stopped);
});
test('El tercer tema espera a liberar la primera pista durante un cruce',async()=>{
    const {audio,played,fetched}=scene();
    const ctx=audio.context();
    audio.playMusic('fondo',0);
    await flush();
    audio.playMusic('questions',650);
    await flush();
    audio.playMusic('nivel_genesis',100);
    await flush();
    assert.equal(fetched.length,2);
    ctx.currentTime=1;
    ctx.change('running');
    await flush();
    assert.equal(fetched.length,3);
    assert.ok(played[0].stopped);
    ctx.currentTime=2;
    ctx.change('running');
    assert.ok(played[1].stopped&&!played[2].stopped);
});
test('Un cambio del dispositivo de audio reanuda el contexto visible una vez',async()=>{
    const {audio,contexts,played}=scene();
    audio.playMusic('fondo');
    await flush();
    const ctx=audio.context();
    ctx.currentTime=12;
    ctx.change('interrupted');
    assert.equal(ctx.state,'running');
    assert.equal(played.length,1);
    assert.equal(contexts.length,1);
    assert.equal(audio.music.fondo.currentTime,12);
});
test('Al ocultarse durante la decodificación descarta la pista y espera el regreso',async()=>{
    const {audio,played,document}=scene();
    const ctx=audio.context(),decode=ctx.decodeAudioData;
    let finish;
    ctx.decodeAudioData=p=>new Promise(resolve=>{finish=()=>resolve(decode(p))});
    audio.playMusic('fondo',0);
    await flush();
    document.hidden=true;
    document.dispatchEvent(new Event('visibilitychange'));
    finish();
    await flush();
    assert.equal(played.length,0);
    ctx.decodeAudioData=decode;
    document.hidden=false;
    document.dispatchEvent(new Event('visibilitychange'));
    await flush();
    assert.equal(played.length,1);
});
test('Si la siguiente música falla, la anterior se mantiene',async()=>{
    const {audio,played}=scene();
    audio.playMusic('fondo',0);
    await flush();
    const invalid=audio.registerMusic('ausente','ausente.mp3');
    audio.playMusic(invalid,50);
    await flush();
    assert.equal(audio.currentTrack,'fondo');
    assert.equal(played.length,1);
    assert.ok(!played[0].stopped);
});
