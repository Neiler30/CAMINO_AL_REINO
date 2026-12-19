// Keep one browsing context for the PHP pages. Its native navigations already
// participate in joint session history, so never push a second entry in the parent.
(() => {
    'use strict';
    const frame = document.getElementById('player');
    // Only the outer window knows the area left by Android's navigation bar.
    // Use fixed insets as the baseline and never let the iframe exceed the
    // visible height. Pinch zoom must magnify the UI, not reflow the game.
    const viewport = window.visualViewport;
    function fitPlayer() {
        if (viewport && Math.abs(viewport.scale - 1) > .01) return;
        const height = Math.floor(Math.min(window.innerHeight, viewport?.height || window.innerHeight));
        if (height > 0) document.body.style.setProperty('--player-visible-height', height + 'px');
    }
    fitPlayer();
    for (const event of ['resize', 'pageshow']) window.addEventListener(event, fitPlayer);
    viewport?.addEventListener('resize', fitPlayer);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) fitPlayer(); });

    const root = new URL(document.baseURI);
    const routes = new Set([...JSON.parse(document.currentScript.dataset.routes), 'documentacion']);
    const inGame = url => url.origin === root.origin && url.pathname.startsWith(root.pathname)
        && routes.has(url.pathname.slice(root.pathname.length));
    const initial = history.state;
    const reload = performance.getEntriesByType('navigation')[0]?.type === 'reload';
    let first = true;

    function connect(win) {
        if (win !== frame.contentWindow || win.carConnected) return;
        const url = new URL(win.location.href);
        if (!inGame(url)) return;
        win.carConnected = true;
        window.audio?.attach(win);
        const adventure = url.pathname.endsWith('/jugar') && url.searchParams.get('modo')==='aventura'
            && url.searchParams.get('section')==='game';
        if (!adventure && !url.pathname.endsWith('/combate')) window.audio?.playMusic('fondo');
        const child = win.history;
        if (first && reload && initial?.route === url.href && initial.storyRun) {
            child.replaceState({...child.state, storyRun:initial.storyRun}, '');
            win.carReload = true;
        }
        first = false;
        function sync() {
            if (win !== frame.contentWindow) return;
            const route = win.location.href;
            const storyRun = child.state?.storyRun ?? null;
            if (location.href !== route || history.state?.storyRun !== storyRun)
                history.replaceState({route, storyRun}, '', route);
            if (win.document.title) document.title = win.document.title;
        }
        for (const method of ['pushState','replaceState']) {
            const native = child[method].bind(child);
            child[method] = (...args) => { native(...args); sync(); };
        }
        win.addEventListener('hashchange', sync);
        win.addEventListener('popstate', sync);
        win.addEventListener('pageshow', sync);
        win.document.addEventListener('DOMContentLoaded', sync);
        // Login, installation, administration and external sites have their own lifecycle.
        win.document.addEventListener('click', event => {
            const a = event.target.closest?.('a[href]');
            if (!a || a.target || a.hasAttribute('download')) return;
            const dest = new URL(a.href, win.location.href);
            if (/^https?:$/.test(dest.protocol) && !inGame(dest)) a.target = '_top';
        }, true);
        sync();
    }
    window.CaminoShell = {connect};
    frame.addEventListener('load', () => {
        const win = frame.contentWindow;
        if (!frame.contentDocument || win.location.href === 'about:blank') return;
        const url = new URL(win.location.href);
        if (!inGame(url)) {
            if (url.origin === root.origin) location.replace(url.href);
            return;
        }
        connect(win);
        document.title = win.document.title || 'Camino al Reino';
    });
    frame.src = location.href;
})();
