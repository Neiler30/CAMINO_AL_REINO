// One mixer per top-level game document. PHP screens borrow it, never clone it.
(() => {
    'use strict';
    if (window.audio?.playSound) return;
    const script = document.currentScript;
    if (window.parent && window.parent !== window) {
        try {
            if (parent.CaminoShell) {
                parent.CaminoShell.connect(window);
                return;
            }
        } catch { /* A cross-origin embedding cannot share the player. */ }
    }
    const root = new URL('../sonidos/', script.src);
    const url = file => new URL(file + '.mp3', root).href;
    const clamp = n => Math.min(1, Math.max(0, n));
    function get(key) {
        try { return localStorage.getItem(key); } catch { return null; }
    }
    function save(key, value) {
        try { localStorage.setItem(key, String(value)); } catch {}
    }
    const levels = {master:1, music:1, sound:.65, ui:1, rewards:1, voice:1};
    const enabled = {};
    for (const key of Object.keys(levels)) {
        const value = get(key + 'Volume');
        if (value !== null && Number.isFinite(+value)) levels[key] = clamp(+value);
        enabled[key] = get(key + 'Enabled') !== 'false';
    }
    function gainFor(key) {
        if (!enabled.master || !enabled[key]) return 0;
        if (key === 'master') return levels.master;
        if (key !== 'music' && !enabled.sound) return 0;
        return levels.master * levels[key] * (['ui','rewards'].includes(key) ? levels.sound : 1);
    }
    const effects = {
        select: ['sounds/interface select', .52, 'ui'],
        interaction: ['sounds/otras interacciones', .78, 'ui'],
        locked: ['sounds/select error', .56, 'ui'],
        notification: ['sounds/notificacion', .92, 'ui'],
        warning: ['sounds/advetencia', .34, 'ui'],
        bien: ['bien', .8],
        error: ['error', .8],
        enter: ['sounds/entrar a un nivel', .84],
        star: ['sounds/estrellas winner', .8, 'rewards'],
        book: ['sounds/fin de libro', .65, 'rewards'],
        forge: ['sounds/forja', .46],
        reward: ['sounds/logro, desbloqueo, obtenido', .7, 'rewards'],
        perfect: ['sounds/nivel comletado 3 estrellas', .7, 'rewards'],
        wallet: ['sounds/puntos,xp,sabiduria', .96, 'rewards'],
        aid: ['sounds/usar ayuda', .85],
        win: ['sounds/winner 2 y 2,5 eestrellas', .75, 'rewards']
    };
    const buffers = new Map(), active = new Set(), buses = new Map();
    let ctx;
    function context() {
        if (ctx) return ctx;
        const AudioEngine = window.AudioContext || window.webkitAudioContext;
        if (!AudioEngine) return null;
        // Limit stereo PCM on low-memory phones. Other devices use the output hardware's rate.
        if (window.navigator?.deviceMemory <= 2) {
            try { ctx = new AudioEngine({sampleRate:32000}); } catch {}
        }
        try {
            ctx ??= new AudioEngine();
            wasRunning = ctx.state === 'running';
            ctx.addEventListener('statechange', contextChanged);
            return ctx;
        } catch { return null; }
    }
    function output(key) {
        if (!buses.has(key)) {
            const bus = ctx.createGain();
            bus.gain.value = gainFor(key);
            bus.connect(ctx.destination);
            buses.set(key, bus);
        }
        return buses.get(key);
    }

    // A loop owns PCM only while it is playing or crossing into the next cue.
    // The public track handle keeps just the cursor once its source is retired.
    const tracks = new Map(), music = Object.create(null), ducks = new Map();
    let duckBus;
    function renderMusic() {
        duckBus?.gain.setTargetAtTime(Math.min(1, ...ducks.values()), ctx.currentTime, .018);
    }
    function duck(reason, value = 1) {
        if (value === 1) ducks.delete(reason);
        else ducks.set(reason, clamp(value));
        renderMusic();
    }
    function loopTrack(src, volume) {
        const track = {src, volume, offset:0, duration:0, loop:true,
            get currentTime() {
                if (!this.source) return this.offset;
                return (this.offset + Math.max(0, ctx.currentTime - this.start)) % this.duration;
            },
            get paused() { return !this.source || sleeping() || ctx.state !== 'running'; }
        };
        return track;
    }
    function registerMusic(name, src, volume = 1) {
        const href = new URL(src, root).href;
        for (const t of tracks.values()) if (t.src === href) return t.name;
        if (!tracks.has(name)) {
            const track = loopTrack(href, volume);
            track.name = name;
            tracks.set(name, track);
            music[name] = track;
        }
        return name;
    }
    registerMusic('fondo', 'fondo.mp3', .35);
    registerMusic('questions', 'sounds/fondo preguntas.mp3', .18);
    registerMusic('nivel_genesis', 'nivel_genesis.mp3', .35);

    function checkpoint() {
        try {
            const positions = Object.fromEntries([...tracks].map(([name,t]) => [name,t.currentTime]));
            sessionStorage.setItem('camino.bgm', JSON.stringify(positions));
        } catch {}
    }
    try {
        if (performance.getEntriesByType('navigation')[0]?.type === 'reload') {
            const saved = JSON.parse(sessionStorage.getItem('camino.bgm') || '{}');
            for (const [name, pos] of Object.entries(saved)) {
                if (tracks.has(name) && Number.isFinite(pos) && pos > 0) tracks.get(name).offset = pos;
            }
        }
    } catch {}

    function release(t) {
        if (!t?.source) return;
        t.offset = t.currentTime;
        t.source.stop();
        t.source.disconnect();
        t.node.disconnect();
        t.source = t.node = null;
    }
    function ramp(t, to, seconds) {
        const now = ctx.currentTime, param = t.node.gain;
        // Compute the value of an interrupted ramp, including on Safari without cancelAndHoldAtTime.
        const p = t.span ? clamp((now - t.since) / t.span) : 1;
        const from = t.from + (t.to - t.from) * p;
        Object.assign(t, {from, to, since:now, span:seconds});
        param.cancelScheduledValues(now);
        param.setValueAtTime(seconds ? from : to, now);
        if (seconds) param.linearRampToValueAtTime(to, now + seconds);
    }
    function startLoop(t, buffer, bus) {
        const source = ctx.createBufferSource(), node = ctx.createGain();
        source.buffer = buffer;
        source.loop = true;
        node.gain.value = 0;
        source.connect(node).connect(bus);
        const offset = t.offset % buffer.duration, start = ctx.currentTime;
        source.start(start, offset);
        Object.assign(t, {source, node, start, offset, duration:buffer.duration, from:0, to:0, span:0});
    }

    // Only the context clock advances a fade. Timers are used solely for disposal.
    function channel(key) {
        let current, outgoing, wanted, loading, timer, fadeMs;
        function cleanup() {
            clearTimeout(timer);
            if (!outgoing || sleeping() || ctx.state !== 'running') return;
            const remaining = outgoing.since + outgoing.span - ctx.currentTime;
            if (remaining > 0) timer = setTimeout(reconcile, Math.ceil(remaining * 1000) + 10);
            else { release(outgoing); outgoing = null; }
        }
        function transition(next, ms) {
            if (next === current) return;
            if (outgoing !== next) release(outgoing);
            outgoing = current;
            current = next;
            if (next) ramp(next, next.volume, ms / 1000);
            if (outgoing) {
                if (ms) ramp(outgoing, 0, ms / 1000);
                else { release(outgoing); outgoing = null; }
            }
            cleanup();
        }
        function cancelDownload() {
            // decodeAudioData cannot be aborted. Do not start another decode until it settles.
            if (loading && !loading.decoding) loading.controller.abort();
        }
        function pause() {
            cancelDownload();
            clearTimeout(timer);
            release(current);
            release(outgoing);
            current = outgoing = null;
        }
        async function reconcile() {
            cleanup();
            if (!wanted || wanted === current || !gainFor(key) || sleeping() || ctx?.state !== 'running') return;
            if (wanted === outgoing) return transition(wanted, fadeMs);
            // Never decode a third score over a two-track crossfade.
            if (loading || (current && outgoing)) return;
            const target = wanted, controller = new AbortController();
            loading = {controller, decoding:false};
            let timedOut = false;
            const timeout = setTimeout(() => { timedOut = true; controller.abort(); }, 30000);
            try {
                const response = await fetch(target.src, {signal:controller.signal});
                if (!response.ok) throw Error('Audio ' + response.status);
                const bytes = await response.arrayBuffer();
                if (controller.signal.aborted) return;
                clearTimeout(timeout);
                loading.decoding = true;
                const pcm = await ctx.decodeAudioData(bytes);
                if (wanted !== target || !gainFor(key) || sleeping() || ctx.state !== 'running') return;
                if (key === 'music' && !duckBus) {
                    duckBus = ctx.createGain();
                    duckBus.connect(output(key));
                    renderMusic();
                }
                startLoop(target, pcm, key === 'music' ? duckBus : output(key));
                transition(target, fadeMs);
            } catch {
                // Keep the working track on network/codec errors. Retry on a new request or reconnection.
                if (wanted === target && !controller.signal.aborted && current) wanted = current;
            } finally {
                clearTimeout(timeout);
                const superseded = wanted !== target || (controller.signal.aborted && !timedOut);
                loading = null;
                if (superseded) reconcile();
            }
        }
        function select(track, ms) {
            if (wanted !== track) {
                wanted = track;
                fadeMs = ms;
                cancelDownload();
            }
            if (!track) {
                if (ms) transition(null, ms);
                else pause();
                return;
            }
            if (gainFor(key) && !sleeping() && track !== current) {
                wakeContext();
                reconcile();
            }
        }
        return {select, reconcile, pause, cancelDownload, get selected() { return wanted; }};
    }
    const bgm = channel('music'), air = channel('sound');
    function playMusic(name, ms = 650) {
        if (tracks.has(name)) bgm.select(tracks.get(name), ms);
    }
    function stopMusic(ms = 0) {
        const last = bgm.selected;
        bgm.select(null, ms);
        if (!ms && last) last.offset = 0;
    }
    function ambience(src, volume = .26) {
        const track = loopTrack(src, volume);
        air.select(track, 0);
        return () => { if (air.selected === track) air.select(null, 0); };
    }
    let away = false, frozen = false, inactive = !!document.hidden, wasRunning = false;
    function sleeping() { return away || frozen || document.hidden; }
    function wakeContext(restoring = false) {
        if (sleeping() || !context()) return;
        if (restoring || ctx.state === 'suspended' || ctx.state === 'interrupted') ctx.resume().catch(()=>{});
    }
    function contextChanged(event) {
        if (event.target !== ctx) return;
        const interrupted = wasRunning && ctx.state !== 'running';
        wasRunning = ctx.state === 'running';
        if (ctx.state === 'closed') {
            bgm.pause();
            air.pause();
            stopSound();
            buses.clear();
            buffers.clear();
            duckBus = ctx = null;
        } else if (sleeping()) {
            if (ctx.state === 'running') ctx.suspend().catch(()=>{});
        } else if (ctx.state === 'running') {
            bgm.reconcile();
            air.reconcile();
        } else if (interrupted) {
            // Some calls/headset changes suspend audio without hiding the page.
            // Try once per interruption. Never poll a blocked context.
            stopSound();
            wakeContext();
        }
    }
    function lifecycle() {
        if (sleeping()) {
            if (inactive) return;
            inactive = true;
            checkpoint();
            stopSound();
            bgm.cancelDownload();
            air.cancelDownload();
            // Keep the source and its offset. Suspending freezes playback and gain ramps together.
            if (ctx && ctx.state !== 'closed') ctx.suspend().catch(()=>{});
        } else if (inactive) {
            inactive = false;
            if (ctx || bgm.selected || air.selected) wakeContext(true);
            bgm.reconcile();
            air.reconcile();
        }
    }
    function unlock() {
        if (!sleeping() && (enabled.sound || enabled.music) && enabled.master) wakeContext();
    }
    function applyMix(key) {
        for (const [name, node] of buses) {
            node.gain.setTargetAtTime(gainFor(name), ctx.currentTime, .015);
        }
        if (key === 'music' || key === 'master') {
            if (!gainFor('music')) bgm.pause();
            else if (bgm.selected) bgm.select(bgm.selected, 150);
        }
        if (key === 'sound' || key === 'master') {
            if (!gainFor('sound')) air.pause();
            else if (air.selected) air.select(air.selected, 0);
        }
        if (!enabled.master || !enabled.sound) stopSound();
        else if (!enabled[key]) {
            for (const item of active) if (item.category === key) stopSound(item.group);
        }
    }
    function setVolume(key, value) {
        if (!Object.hasOwn(levels,key) || !Number.isFinite(+value)) return;
        levels[key] = clamp(+value);
        save(key+'Volume',levels[key]);
        applyMix(key);
    }
    function setEnabled(key, value) {
        if (!Object.hasOwn(levels,key)) return;
        enabled[key] = !!value;
        save(key+'Enabled',enabled[key]);
        applyMix(key);
    }
    // Non-looping media (dialogues and custom sounds) can share the mixer too.
    function mixMedia(el, category, strength = 1, analyser = null) {
        if (context()?.state === 'running' && ctx.createMediaElementSource) {
            try {
                const node = ctx.createMediaElementSource(el);
                const gain = ctx.createGain();
                gain.gain.value = strength;
                node.connect(gain);
                if (analyser) gain.connect(analyser);
                gain.connect(output(category));
                el.addEventListener('ended', () => { node.disconnect(); gain.disconnect(); }, {once:true});
                return;
            } catch {}
        }
        el.volume = clamp(strength * gainFor(category));
    }
    function tap(name = 'interaction') {
        if (name === 'notification' && [...active].some(item => item.group === 'notification')) return;
        stopSound('ui', .025);
        return playSound(name, {group:'ui'});
    }
    // Home and the shared HUD can poll concurrently. A stale response cannot
    // lower the watermark or replay the same batch on the next screen.
    let newestNotice = null;
    function observeNotifications(rows) {
        if (!Array.isArray(rows)) return;
        const previous = newestNotice;
        newestNotice ??= 0;
        let incoming = false;
        for (const row of rows) {
            const id = Number(row.id);
            if (!Number.isSafeInteger(id)) continue;
            if (previous !== null && id > previous && Number(row.is_read) === 0) incoming = true;
            newestNotice = Math.max(newestNotice, id);
        }
        if (incoming && ![...active].some(item => item.name === 'notification')) {
            playSound('notification');
        }
    }
    function bindControls(win) {
        const doc = win.document;
        const controls = 'button,a[href],summary,select,input:not([type=hidden]),[role=button],[role=tab],[onclick],[data-ui-sound],[aria-disabled=true]';
        const primary = '.game-shared-bottom a,.game-hud-brand,.game-hud-player,.realm-mode,.kingdom-shortcuts button,.kingdom-shortcuts a,.menu-item';
        const locked = [
            '[aria-disabled=true]', '.is-locked', '.is-blocked', '.st-tool.restricted',
            'li:not(.lit) > .gp-pass-card', '.goal.blocked > .goal-face', '.goal.unavailable > .goal-face',
            '.tile.locked', '.tile.blocked', '.tile.unavailable'
        ].join(',');
        // Disabled form controls don't reliably emit click. Ignore drags,
        // cancelled touches and synthetic clicks bubbling from their children.
        let down;
        doc.addEventListener('pointerdown', e => {
            const el = e.target.closest?.(':disabled');
            if (!el && e.target.closest?.(primary)) audio.prepareSound('select');
            down = el && e.isPrimary && e.button === 0 ? {el, x:e.clientX, y:e.clientY, id:e.pointerId} : null;
        }, true);
        doc.addEventListener('pointercancel', () => { down = null; }, true);
        doc.addEventListener('pointerup', e => {
            const start = down;
            down = null;
            if (start && e.pointerId === start.id && e.target.closest?.(':disabled') === start.el &&
                Math.hypot(e.clientX-start.x,e.clientY-start.y) < 10) tap('locked');
        }, true);
        doc.addEventListener('click', event => {
            const el = event.target.closest?.(controls);
            if (!el || el.closest(':disabled') || el.matches('dialog,.game-hud-overlay')) return;
            if (el.matches(locked)) return tap('locked');
            const cue = el.dataset.uiSound;
            if (cue === 'none') return;
            if (cue && effects[cue]?.[2] === 'ui') return tap(cue);
            // The game owns answer, help, entry and abandonment cues.
            if (el.matches('.adventure-answer-btn,#hintBtn,#halfBtn,.st-aid .st-btn.gold,#roomLeave,[onclick="closeRoom()"],[onclick="leaveRoom()"]')) return;
            if (el.matches('a[href*="section=game"]') && win.HTMLDialogElement && !win.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            if (win.willWarnOnExit?.() && el.matches(primary+',#exitBtn,.game-admin-entry,.game-release-link,[onclick="goHome()"],[onclick="logout()"]')) return;
            if (el.matches('.notification-bell')) return tap('notification');
            tap(el.matches(primary) ? 'select' : 'interaction');
        }, true);
    }
    function sample(name) {
        // Bound decoded PCM, especially for the long forge and chapter cues.
        if (buffers.size >= 8 && !buffers.has(name)) buffers.delete(buffers.keys().next().value);
        if (!buffers.has(name)) {
            const pending = fetch(url(effects[name][0]))
                .then(response => {
                    if (!response.ok) throw Error('Audio ' + response.status);
                    return response.arrayBuffer();
                })
                .then(bytes => ctx.decodeAudioData(bytes))
                .catch(() => { if (buffers.get(name)===pending) buffers.delete(name); return null; });
            buffers.set(name, pending);
        }
        return buffers.get(name);
    }
    // Incluye sonidos aún en descarga para que no arranquen tras omitir una escena.
    function stopSound(group, fade = 0) {
        for (const item of active) {
            if (group && item.group !== group) continue;
            active.delete(item);
            if (!item.source) continue;
            const now = ctx.currentTime;
            item.gain.gain.cancelScheduledValues(now);
            item.gain.gain.setTargetAtTime(0, now, Math.max(.003, fade / 4));
            item.source.stop(now + fade);
        }
    }
    async function playSound(name, {rate = 1, volume = 1, group = name, delay = 0, duration} = {}) {
        if (!Object.hasOwn(effects,name) || sleeping()) return;
        const category = effects[name][2] || 'sound';
        if (!gainFor(category) || !context()) return;
        const item = {name, group, category};
        active.add(item);
        try {
            const started = performance.now();
            const buffer = await sample(name);
            if (!buffer || !active.has(item) || sleeping() || !audio.isSoundEnabled) return;
            if (ctx.state !== 'running') {
                // No acumular sonidos bloqueados que sonarían juntos al primer toque.
                await Promise.race([ctx.resume(), new Promise(resolve => setTimeout(resolve, 1200))]);
                if (ctx.state !== 'running' || !active.has(item)) return;
            }
            const wait = delay - (performance.now() - started) / 1000;
            if (wait < -1.5) return;
            const source = ctx.createBufferSource(), gain = ctx.createGain();
            source.buffer = buffer;
            source.playbackRate.value = rate;
            gain.gain.value = clamp(effects[name][1] * volume);
            source.connect(gain).connect(output(category));
            source.onended = () => active.delete(item);
            const when = ctx.currentTime + Math.max(0, wait);
            source.start(when);
            if (duration) {
                gain.gain.setTargetAtTime(0, when + duration * .65, duration * .08);
                source.stop(when + duration);
            }
            Object.assign(item, {source, gain});
        } catch {
            // Una pista no disponible nunca debe interrumpir la partida.
        } finally {
            if (!item.source) active.delete(item);
        }
    }
    function victory(data, score) {
        stopSound('victory');
        const cue = (name, delay, volume = 1, rate = 1) =>
            playSound(name, {delay, volume, rate, group: 'victory'});
        for (let i = 0; i < 3 && score > i; i++) {
            const half = score - i < 1;
            cue('star', .24 + i * .43, half ? .62 : 1, (half ? 1.42 : 1) * 2 ** (i / 6));
        }
        if (data.points_earned > 0 || data.xp_earned > 0 || data.sabiduria_earned > 0)
            cue('wallet', 1.55);
        const fanfare = score === 3 ? 'perfect' : [2, 2.5].includes(score) ? 'win' : null;
        if (fanfare) cue(fanfare, 2.16);
        if (data.book_completed) cue('book', fanfare ? 5.35 : 1.6);
        else if (data.achievements?.length || data.characters_available?.length || data.new_level_unlocked)
            cue('reward', fanfare ? 1.45 : 1.8, fanfare ? .36 : .9);
    }
    function attach(win) {
        win.audio = audio;
        win.updateMusicState = value => audio.updateMusicState(value);
        win.updateSoundState = value => audio.updateSoundState(value);
        for (const event of ['pointerdown','touchend','keydown','click'])
            win.document.addEventListener(event, unlock, {capture:true, passive:true});
        win.addEventListener('realm:audio', ({detail}) => {
            if (['claim','trade','up','return'].includes(detail?.name)) playSound('reward');
        });
        bindControls(win);
        if (win !== window) {
            win.addEventListener('pagehide', () => {
                for (const item of active) if (!['enter','ui','notification'].includes(item.group)) stopSound(item.group, .08);
                air.select(null, 0);
                if (ducks.size) { ducks.clear(); renderMusic(); }
            }, {once:true});
        }
    }
    const audio = window.audio = {
        music, playMusic, stopMusic, registerMusic, ambience, duck, gainFor, setVolume, setEnabled,
        context, output, attach, mixMedia, playSound, stopSound, victory, tap, observeNotifications,
        getVolume: key => levels[key],
        isEnabled: key => enabled[key],
        get currentTrack() { return bgm.selected?.name; },
        get isMusicEnabled() { return enabled.music; },
        get isSoundEnabled() { return enabled.sound; },
        prepareSound(name) {
            if (sleeping() || !Object.hasOwn(effects,name) || !gainFor(effects[name][2] || 'sound') || !context()) return;
            sample(name);
        },
        updateMusicState(value) { setEnabled('music',value); },
        updateSoundState(value) { setEnabled('sound',value); }
    };
    attach(window);
    window.addEventListener('pagehide', () => { away = true; lifecycle(); });
    window.addEventListener('pageshow', () => { away = frozen = false; lifecycle(); });
    document.addEventListener('freeze', () => { frozen = true; lifecycle(); });
    document.addEventListener('resume', () => { frozen = false; lifecycle(); });
    document.addEventListener('visibilitychange', lifecycle);
    window.addEventListener('focus', () => { if (ctx?.state === 'interrupted') wakeContext(); });
    window.addEventListener('online', () => { bgm.reconcile(); air.reconcile(); });
    window.addEventListener('load', () => {
        if (script.hasAttribute('data-effects-only') || script.hasAttribute('data-shell') || bgm.selected ||
            document.querySelector('.kingdom-adventure')) return;
        playMusic('fondo');
    });
})();
