/* Run with a Playwright Page against tests/distribucion_http.py --preview. */
async function testInstaller(page, base) {
    const assert = (condition, message) => { if (!condition) throw new Error(message); };
    const errors = [];
    const external = [];
    const listener = error => errors.push(error.message);
    const requests = request => {
        if (!request.url().startsWith(base)) external.push(request.url());
    };
    page.on('pageerror', listener);
    page.on('request', requests);
    try {
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.goto(base + '/install.php');
        assert(await page.locator('[data-step="0"]').isVisible(), 'Environment is not visible');
        assert(await page.locator('[data-step="1"]').isHidden(), 'Connection leaked into first step');
        await page.getByText('Ver comprobaciones del entorno', { exact: true }).click();
        assert(await page.locator('.requirements li').count() === 10, 'Missing real environment checks');
        await page.locator('#next-step').click();
        await page.locator('#next-step').click();
        assert(await page.locator('[data-step="1"]').isVisible(), 'Empty database fields accepted');
        await page.locator('[name="base"]').fill('base_prueba');
        await page.locator('[name="usuario_db"]').fill('usuario_prueba');
        await page.locator('[name="puerto"]').fill('1');
        await page.locator('#next-step').click();
        await page.locator('[name="nombre"]').fill('<b>Admin</b>');
        await page.locator('[name="email"]').fill('admin@example.invalid');
        await page.locator('[name="usuario_admin"]').fill('admin_prueba');
        await page.locator('[name="clave_admin"]').fill('corta');
        await page.locator('[name="clave_confirmacion"]').fill('corta');
        await page.locator('#next-step').click();
        assert(await page.locator('[data-step="2"]').isVisible(), 'Short password accepted');
        await page.locator('[name="clave_admin"]').fill('Clave-prueba-larga-123');
        await page.locator('[name="clave_confirmacion"]').fill('Clave-prueba-distinta');
        await page.locator('#next-step').click();
        assert(await page.locator('[data-step="2"]').isVisible(), 'Password mismatch accepted');
        await page.locator('[name="clave_confirmacion"]').fill('Clave-prueba-larga-123');
        await page.locator('#show-passwords').check();
        assert(await page.locator('[name="clave_admin"]').getAttribute('type') === 'text', 'Reveal failed');
        await page.locator('#show-passwords').uncheck();
        await page.locator('#next-step').click();
        assert(await page.locator('[data-step="3"]').isVisible(), 'Review missing');
        assert((await page.locator('[data-review="admin"]').innerText()).includes('<b>Admin</b>'), 'Review text changed');
        assert(await page.locator('[data-review="admin"] b').count() === 0, 'Review interpreted HTML');
        assert(!(await page.locator('#setup-review').innerText()).includes('Clave-prueba'), 'Password disclosed');
        await page.locator('#install-button').click();
        assert(await page.locator('[data-step="3"]').isVisible(), 'Confirmation bypassed');
        await page.locator('#previous-step').click();
        assert(await page.locator('[name="usuario_admin"]').inputValue() === 'admin_prueba', 'Back navigation lost values');
        await page.locator('#next-step').click();
        await page.setViewportSize({ width: 375, height: 812 });
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Mobile overflow');
        await page.locator('[name="confirmar"]').check();
        await Promise.all([
            page.waitForNavigation(),
            page.locator('#install-button').click(),
        ]);
        assert(await page.locator('.error').isVisible(), 'Connection failure did not surface');
        assert((await page.locator('.error').innerText()).includes('No se pudo completar'), 'Missing failure guidance');
        assert(await page.locator('[name="clave_admin"]').inputValue() === '', 'Password retained after POST');
        assert(await page.locator('[name="base"]').inputValue() === 'base_prueba', 'Nonsecret data lost after error');
        assert(await page.locator('[data-step="1"]').isVisible(), 'Retry did not return to connection');
        assert(errors.length === 0, errors.join('; '));
        assert(external.length === 0, 'Installer loaded external resources');
        const withoutEnhancement = async route => {
            const response = await route.fetch();
            await route.fulfill({
                response,
                body: (await response.text()).replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ''),
            });
        };
        await page.route(base + '/install.php', withoutEnhancement);
        try {
            await page.goto(base + '/install.php');
            assert(await page.locator('[data-step="0"]').isVisible(), 'No-JS environment missing');
            assert(await page.locator('[data-step="3"]').isVisible(), 'No-JS form incomplete');
            assert(await page.locator('#install-button').isVisible(), 'No-JS submit missing');
        } finally {
            await page.unroute(base + '/install.php', withoutEnhancement);
        }
        return { result: 'PASS', flows: [
            'real environment checks', 'required fields', 'password length and matching',
            'password visibility', 'safe review', 'confirmation', 'back navigation',
            'mobile layout', 'connection error and retry', 'no-JavaScript fallback',
            'no external resources or browser errors',
        ] };
    } finally {
        page.off('pageerror', listener);
        page.off('request', requests);
    }
}

if (typeof module !== 'undefined') module.exports = { testInstaller };

if (typeof require !== 'undefined' && require.main === module) {
    (async () => {
        const { chromium } = require('playwright');
        const base = process.argv[2];
        if (!base) throw new Error('Usage: node tests/instalador_browser.js http://127.0.0.1:PORT');
        const browser = await chromium.launch({ headless: true });
        try {
            const page = await browser.newPage();
            console.log(JSON.stringify(await testInstaller(page, base)));
        } finally {
            await browser.close();
        }
    })().catch(error => { console.error(error); process.exitCode = 1; });
}
