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
        try {
            ctx ??= new (window.AudioContext || window.webkitAudioContext)();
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

    // Music streams stay outside the short-sample cache. Only a change of
    // composition starts a second stream, until the outgoing one fades out.
    const tracks = new Map(), music = {}, ducks = new Map();
    let selected, pending, retryMusic = false, fade;
    function registerMusic(name, src, volume = 1) {
        const href = new URL(src, root).href;
        const same = [...tracks.values()].find(t => t.el.src === href);
        if (same) return same.name;
        if (tracks.has(name)) return name;
        const el = new Audio();
        el.preload = 'none';
        el.loop = true;
        el.src = href;
        music[name] = el;
        tracks.set(name, {name, el, volume, mix:0});
        return name;
    }
    registerMusic('fondo', 'fondo.mp3', .35);
    registerMusic('questions', 'sounds/fondo preguntas.mp3', .18);
    registerMusic('nivel_genesis', 'nivel_genesis.mp3', .35);

    function renderMusic() {
        const attenuate = Math.min(1, ...ducks.values());
        for (const t of tracks.values()) {
            const level = clamp(t.mix * t.volume * attenuate);
            if (t.node) t.node.gain.setTargetAtTime(level, ctx.currentTime, .018);
            else t.el.volume = level * gainFor('music');
        }
    }
    function duck(reason, value = 1) {
        if (value === 1 && !ducks.has(reason)) return;
        if (value === 1) ducks.delete(reason);
        else ducks.set(reason, clamp(value));
        renderMusic();
    }
    function crossfade(target, ms) {
        if (fade) cancelAnimationFrame(fade);
        const start = performance.now();
        const ramps = [...tracks.values()].map(t => [t, t.mix, t === target ? 1 : 0]);
        function frame() {
            const p = ms ? clamp((performance.now()-start)/ms) : 1;
            for (const [track, from, to] of ramps) {
                track.mix = from + (to-from)*p;
                if (p === 1 && !to && !track.el.paused) track.el.pause();
            }
            renderMusic();
            fade = p < 1 ? requestAnimationFrame(frame) : null;
        }
        frame();
    }
    const positions = {};
    function checkpoint() {
        try {
            for (const t of tracks.values()) if (t.el.currentTime > 0) positions[t.name] = t.el.currentTime;
            sessionStorage.setItem('camino.bgm', JSON.stringify(positions));
        } catch {}
    }
    try {
        if (performance.getEntriesByType('navigation')[0]?.type === 'reload') {
            const saved = JSON.parse(sessionStorage.getItem('camino.bgm') || '{}');
            for (const [name, pos] of Object.entries(saved)) {
                if (tracks.has(name) && Number.isFinite(pos) && pos > 0) positions[name] = pos;
            }
        }
    } catch {}
    function pauseMusic() {
        if (fade) cancelAnimationFrame(fade);
        fade = pending = null;
        for (const track of tracks.values()) {
            if (!track.el.paused) track.el.pause();
            track.mix = 0;
        }
        renderMusic();
    }
    function resumeMusic(ms = 450) {
        const t = selected;
        if (!t || pending || !gainFor('music') || document.hidden) return;
        retryMusic = false;
        if (positions[t.name]) {
            if (!t.el.currentTime) t.el.currentTime = positions[t.name];
            delete positions[t.name];
        }
        // Web Audio gain also works on mobile devices that ignore media.volume.
        if (!t.node && context()?.createMediaElementSource) {
            try {
                const node = ctx.createGain();
                ctx.createMediaElementSource(t.el).connect(node);
                node.connect(output('music'));
                t.node = node;
                t.el.volume = 1;
            } catch { /* HTML audio fallback. */ }
        }
        if (ctx?.state === 'suspended') ctx.resume().catch(()=>{});
        renderMusic();
        const token = pending = {};
        t.el.play().then(() => {
            if (pending !== token) return;
            pending = null;
            crossfade(t, ms);
        }).catch(err => {
            if (pending !== token) return;
            pending = null;
            retryMusic = err.name === 'NotAllowedError';
            if (!retryMusic) {
                selected = [...tracks.values()].find(other => other !== t && !other.el.paused);
                if (selected) crossfade(selected, 220);
            }
        });
    }
    function playMusic(name, ms = 650) {
        const next = tracks.get(name);
        if (!next) return;
        if (next === selected) {
            if (next.el.paused && !pending) resumeMusic(ms);
            return;
        }
        if (fade) cancelAnimationFrame(fade);
        if (pending && !selected.mix) selected.el.pause();
        fade = pending = null;
        selected = next;
        resumeMusic(ms);
    }
    function stopMusic(ms = 0) {
        const last = selected;
        selected = pending = null;
        retryMusic = false;
        if (ms) crossfade(null, ms);
        else pauseMusic();
        if (!ms && last) last.el.currentTime = 0;
    }
    function unlock() {
        if ((enabled.sound || enabled.music) && context()?.state === 'suspended') ctx.resume().catch(()=>{});
        if (retryMusic) resumeMusic();
    }
    function applyMix(key) {
        for (const [name, node] of buses) {
            node.gain.setTargetAtTime(gainFor(name), ctx.currentTime, .015);
        }
        if (key === 'music' || key === 'master') {
            if (!gainFor('music')) pauseMusic();
            else if (selected?.el.paused) resumeMusic(150);
            renderMusic();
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
        if (!Object.hasOwn(effects,name) || document.hidden) return;
        const category = effects[name][2] || 'sound';
        if (!gainFor(category) || !context()) return;
        const item = {name, group, category};
        active.add(item);
        try {
            const started = performance.now();
            const buffer = await sample(name);
            if (!buffer || !active.has(item) || document.hidden || !audio.isSoundEnabled) return;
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
                if (ducks.size) { ducks.clear(); renderMusic(); }
            }, {once:true});
        }
    }
    const audio = window.audio = {
        music, playMusic, stopMusic, registerMusic, duck, gainFor, setVolume, setEnabled,
        context, output, attach, mixMedia, playSound, stopSound, victory, tap, observeNotifications,
        getVolume: key => levels[key],
        isEnabled: key => enabled[key],
        get currentTrack() { return selected?.name; },
        get isMusicEnabled() { return enabled.music; },
        get isSoundEnabled() { return enabled.sound; },
        prepareSound(name) {
            if (!Object.hasOwn(effects,name) || !gainFor(effects[name][2] || 'sound') || !context()) return;
            sample(name);
        },
        updateMusicState(value) { setEnabled('music',value); },
        updateSoundState(value) { setEnabled('sound',value); }
    };
    attach(window);
    function pause() {
        checkpoint();
        stopSound();
        pauseMusic();
    }
    window.addEventListener('pagehide', pause);
    window.addEventListener('pageshow', event => {
        if (event.persisted) resumeMusic();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) pause();
        else resumeMusic();
    });
    window.addEventListener('load', () => {
        if (script.hasAttribute('data-effects-only') || script.hasAttribute('data-shell') || selected ||
            document.querySelector('.kingdom-adventure')) return;
        playMusic('fondo');
    });
})();
