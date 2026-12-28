// Render the shared shell with PHP CLI, without a session, a database or external requests.
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright-core');

test('Las pantallas con menú compartido cargan el tema antes del contenido', () => {
    for (const file of fs.readdirSync('admin').filter(name => name.endsWith('.php'))) {
        const source = fs.readFileSync('admin/' + file, 'utf8');
        if (!source.includes('includes/navigation.php')) continue;
        const head = source.indexOf('includes/theme.php');
        assert.ok(head >= 0 && head < source.indexOf('<body class="admin-app"'), file);
    }
});

test('Tema del panel, teclado, navegación, pestañas y almacenamiento bloqueado', async () => {
    const html = execFileSync(process.env.PHP_BINARY || 'php', ['-r', `
        $_SESSION=[]; ?><!doctype html><html lang="es"><head><meta charset="utf-8">
        <?php include 'admin/includes/theme.php'; ?></head><body class="admin-app">
        <div class="wrapper"><?php include 'admin/includes/navigation.php'; ?>
        <div id="content"><button class="admin-menu-toggle">Menú</button>
        <main id="admin-workspace"><div class="card">Resumen</div></main></div></div>
        <script src="js/admin-shell.js" defer></script></body></html>`], {encoding:'utf8'});
    const chrome = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    const browser = await chromium.launch(fs.existsSync(chrome) ? {executablePath:chrome} : {});
    try {
        const context = await browser.newContext({reducedMotion:'reduce'});
        const url = 'http://localhost/admin/';
        await context.route('**/*', route => {
            const path = new URL(route.request().url()).pathname;
            if (route.request().isNavigationRequest()) return route.fulfill({contentType:'text/html',body:html});
            if (/^\/admin\/(css|js)\/admin-[\w-]+\.(css|js)$/.test(path)) return route.fulfill({path:path.slice(1)});
            return route.abort();
        });
        const page = await context.newPage();
        const toggle = page.getByRole('switch', {name:'Modo oscuro'});
        const background = () => page.locator('.card').evaluate(el => getComputedStyle(el).backgroundColor);
        await page.goto(url + 'dashboard');
        assert.equal(await toggle.isChecked(), true);
        const dark = await background();
        await toggle.press('Space');
        const light = await background();
        assert.notEqual(light, dark);
        await page.goto(url + 'usuarios');
        assert.equal(await background(), light);
        const second = await context.newPage();
        await second.goto(url + 'sala');
        await second.getByRole('switch').press('Enter');
        await page.waitForSelector('#admin-dark-mode[aria-checked=true]');
        assert.equal(await background(), dark);
        for (const width of [320,390,430]) {
            await page.setViewportSize({width,height:670});
            await page.locator('.admin-menu-toggle').click();
            const box = await toggle.boundingBox();
            assert.ok(box.height >= 44 && box.x >= 0 && box.x + box.width <= width);
            await toggle.click();
            await page.keyboard.press('Escape');
        }
        await page.addInitScript(() => Object.defineProperty(window,'localStorage',{get(){throw new Error('Bloqueado')}}));
        await page.reload();
        await page.locator('.admin-menu-toggle').click();
        assert.equal(await background(),dark);
        await toggle.click();
        assert.equal(await background(),light);
    } finally {
        await browser.close();
    }
});
