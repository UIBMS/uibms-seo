const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const axe = require('axe-core');

(async () => {
    const fixture = JSON.parse(fs.readFileSync(process.env.FIXTURE_FILE, 'utf8'));
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    page.on('pageerror', error => console.error('Browser page error:', error.message));
    page.on('console', message => { if (message.type() === 'error') console.error('Browser console:', message.text().slice(0, 1000)); });
    page.on('response', response => { if (response.status() >= 400 && /wp-json|rest_route|uibms-seo/.test(response.url())) console.error('Editor HTTP:', response.status(), response.url()); });
    const audit = async (selector, label) => {
        await page.addScriptTag({ content: axe.source });
        const violations = await page.evaluate(async (selector) => {
            const results = await axe.run({ include: [[selector]] }, {
                runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }
            });
            return results.violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.map(n => n.target) }));
        }, selector);
        assert.deepEqual(violations, [], label + ' scoped axe AA violations: ' + JSON.stringify(violations));
        console.log('PASS: ' + label + ' automated WCAG AA rules (scoped, not complete conformance)');
    };
    try {
        const anon = await browser.newContext();
        const anonymous = await anon.request.post(fixture.base + 'wp-json/uibms-seo/v1/preview/' + fixture.post_id, { data: { text_only: true } });
        assert.ok([401,403].includes(anonymous.status()), 'Anonymous REST preview denied');
        const noAjax = await anon.request.post(fixture.base + 'wp-admin/admin-ajax.php', { form: { action: 'uibms_seo_migration', command: 'scan_start' } });
        assert.ok([400,401,403].includes(noAjax.status()), 'Anonymous migration denied');
        await anon.close();
        const subscriber = await browser.newPage();
        await subscriber.goto(fixture.base + 'wp-login.php');
        await subscriber.locator('#user_login').fill('seo_fixture_subscriber');
        await subscriber.locator('#user_pass').fill('fixture-only-subscriber-123');
        await subscriber.locator('#wp-submit').click();
        await subscriber.waitForURL(/wp-admin/);
        const noCapability = await subscriber.request.post(fixture.base + 'wp-admin/admin-ajax.php', { form: { action: 'uibms_seo_migration', command: 'scan_start' } });
        assert.equal(noCapability.status(), 403, 'Subscriber migration denied before nonce');
        await subscriber.close();
        console.log('PASS: real anonymous and subscriber endpoint authorization');
        await page.goto(fixture.base + 'wp-login.php');
        await page.locator('#user_login').fill('seo_admin');
        await page.locator('#user_pass').fill('fixture-only-password-123');
        await page.locator('#wp-submit').click();
        await page.waitForURL(/wp-admin/);
        await page.goto(fixture.base + 'wp-admin/options-general.php?page=uibms-seo');
        await page.getByRole('heading', { name: 'SEO Settings' }).waitFor();
        assert.equal(await page.locator('#adminmenu > li.toplevel_page_uibms-seo').count(), 0);
        const badNonce = await page.request.post(fixture.base + 'wp-admin/admin-ajax.php', { form: { action: 'uibms_seo_migration', command: 'scan_start', nonce: 'invalid' } });
        assert.equal(badNonce.status(), 403, 'Administrator migration requires nonce');
        await page.locator('[data-uibms-migration] summary').focus();
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('[data-uibms-migration]').evaluate(el => el.open), true, 'Keyboard opens migration details');
        await page.keyboard.press('Tab');
        assert.equal(await page.locator('[data-uibms-scan]').evaluate(el => el === document.activeElement), true, 'Keyboard reaches scan button');
        console.log('PASS: migration keyboard access and authenticated nonce rejection');
        await page.getByRole('button', { name: 'Scan Rank Math data' }).click();
        await page.waitForFunction(() => document.querySelector('[data-uibms-migration-status]')?.textContent.includes('Read-only scan complete'), null, { timeout: 60000 });
        assert.equal(await page.locator('[data-uibms-import]').isDisabled(), true);
        console.log('PASS: native Settings SEO, read-only browser scan and confirmation gate');
        const openStructured = async () => {
            const details = page.locator('details').filter({ has: page.locator('#uibms_identity_type') }).first();
            if (!(await details.evaluate(el => el.open))) await details.locator(':scope > summary').click();
        };
        const saveSettings = async () => {
            await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#submit').click()]);
            await page.getByRole('heading', { name: 'SEO Settings' }).waitFor();
            await openStructured();
        };
        await openStructured();
        const identity = page.locator('#uibms_identity_type');
        await page.waitForFunction(() => document.querySelector('[data-uibms-business-row="both"]')?.hidden === true);
        assert.equal(await identity.inputValue(), 'Organization');
        await identity.selectOption('LocalBusiness');
        await page.locator('#uibms_business_address_streetAddress').waitFor();
        // Expand every native form section and custom hours to audit labels,
        // associations, contrast and focusability of the actual controls.
        await page.locator('form[action="options.php"] details').evaluateAll(nodes => nodes.forEach(node => { node.open = true; }));
        await page.locator('#uibms_hours_Monday').selectOption('open');
        await audit('form[action="options.php"]', 'native SEO settings with local identity');
        await page.locator('#uibms_identity_name').fill('Fixture browser business');
        await page.locator('#uibms_business_confirmed').check();
        await page.locator('#uibms_business_type').selectOption('Restaurant');
        await page.locator('#uibms_business_address_streetAddress').fill('1 Browser Fixture Street');
        await page.locator('#uibms_business_address_addressLocality').fill('Paphos');
        await page.locator('#uibms_business_address_addressCountry').fill('CY');
        await page.locator('#uibms_business_telephone').fill('+357 99123456');
        await saveSettings();
        assert.equal(await identity.inputValue(), 'LocalBusiness');
        assert.equal(await page.locator('#uibms_business_address_streetAddress').inputValue(), '1 Browser Fixture Street');
        assert.equal(await page.locator('#uibms_business_confirmed').isChecked(), true);
        await identity.selectOption('ServiceAreaBusiness');
        await page.locator('#uibms_business_address_streetAddress').waitFor({ state: 'hidden' });
        await page.locator('#uibms_business_areas').fill('Paphos, Cyprus');
        await page.locator('#uibms_business_service_type').fill('DJ services');
        await saveSettings();
        assert.equal(await identity.inputValue(), 'ServiceAreaBusiness');
        assert.equal(await page.locator('#uibms_business_areas').inputValue(), 'Paphos, Cyprus');
        assert.equal(await page.locator('#uibms_business_address_streetAddress').inputValue(), '');
        await identity.selectOption('Organization');
        await page.locator('#uibms_identity_name').fill('Fixture organization');
        await saveSettings();
        await page.waitForFunction(() => document.querySelector('[data-uibms-business-row="both"]')?.hidden === true);
        assert.equal(await identity.inputValue(), 'Organization');
        console.log('PASS: native business settings mode, real form save, address removal on service transition and existing identity restoration');
        await page.goto(fixture.base + 'wp-admin/post.php?post=' + fixture.post_id + '&action=edit&seo_classic=1');
        await page.locator('[data-uibms-classic]').waitFor();
        assert.equal(await page.locator('#_uibms_seo_title').inputValue(), 'Fixture custom title');
        await page.locator('[data-uibms-classic] details').evaluateAll(nodes => nodes.forEach(node => { node.open = true; }));
        await audit('[data-uibms-classic]', 'Classic Editor SEO controls');
        console.log('PASS: classic fallback');
        await page.goto(fixture.base + 'wp-admin/post.php?post=' + fixture.post_id + '&action=edit');
        await page.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId?.(), null, { timeout: 60000 });
        // Verify the REST data and native plugin registration independently of sidebar visibility.
        const diagnostics = await page.evaluate(async (id) => {
            const editor = wp.data.select('core/editor');
            const rest = await wp.apiFetch({ path: '/wp/v2/posts/' + id + '?context=edit' });
            const meta = editor.getEditedPostAttribute('meta');
            const edit = wp.data.select('core/edit-post');
            return {
                title: rest.meta?._uibms_seo_title,
                storeTitle: meta?._uibms_seo_title,
                storeMetaKeys: Object.keys(meta || {}),
                plugin: !!wp.plugins.getPlugin('uibms-seo'),
                api: typeof wp.editor?.PluginDocumentSettingPanel,
                legacyApi: typeof wp.editPost?.PluginDocumentSettingPanel,
                sidebar: edit?.getActiveGeneralSidebarName?.(),
                script: !!document.querySelector('script[src*="uibms-seo/assets/editor.js"]'),
                panelEnabled: editor.isEditorPanelEnabled?.('uibms-seo/seo'),
                panelRemoved: editor.isEditorPanelRemoved?.('uibms-seo/seo'),
            };
        }, fixture.post_id);
        console.log('Editor diagnostics:', JSON.stringify(diagnostics));
        assert.equal(diagnostics.title, 'Fixture custom title', 'Authenticated native REST metadata');
        assert.equal(diagnostics.plugin, true, 'Native SEO plugin registered');
        await page.waitForFunction(() => wp.data.select('core/editor').getEditedPostAttribute('meta')?._uibms_seo_title === 'Fixture custom title');
        // Close first-run guides, then use the document settings sidebar.
        await page.evaluate(() => {
            const preferences = wp.data.dispatch('core/preferences');
            preferences?.set?.('core/edit-post', 'welcomeGuide', false);
            preferences?.set?.('core/editor', 'welcomeGuide', false);
            const editor = wp.data.dispatch('core/editor');
            editor?.setIsInserterOpened?.(false);
            const edit = wp.data.dispatch('core/edit-post');
            edit?.openGeneralSidebar?.('edit-post/document');
        });
        const settingsToggle = page.getByRole('button', { name: 'Settings', exact: true }).first();
        if (await settingsToggle.isVisible() && await settingsToggle.getAttribute('aria-pressed') === 'false') await settingsToggle.click();
        const postTab = page.getByRole('tab', { name: 'Post', exact: true }).first();
        if (await postTab.isVisible()) await postTab.click();
        const panel = page.locator('.uibms-seo-document-panel').getByRole('button', { name: 'SEO', exact: true });
        await panel.waitFor({ timeout: 30000 });
        const field = page.getByLabel('SEO title', { exact: true });
        if (!(await field.isVisible())) await panel.click();
        await field.waitFor({ timeout: 30000 });
        assert.equal(await field.inputValue(), 'Fixture custom title');
        await field.fill('Fixture updated title');
        await page.waitForFunction(() => wp.data.select('core/editor').getEditedPostAttribute('meta')._uibms_seo_title === 'Fixture updated title');
        await audit('.uibms-seo-document-panel', 'Gutenberg SEO controls');
        console.log('PASS: native Gutenberg document SEO panel and metadata editing');
    } catch (error) {
        console.error('Current page:', page.url());
        console.error('Visible editor controls:', await page.locator('button, [role=tab]').evaluateAll(nodes => nodes.filter(n => n.getClientRects().length).slice(0, 80).map(n => n.getAttribute('aria-label') || n.textContent.trim()).filter(Boolean)).catch(() => []));
        console.error('Panel diagnostics:', await page.evaluate(() => ({ registered: !!window.wp?.plugins?.getPlugin('uibms-seo'), panelCount: document.querySelectorAll('.uibms-seo-document-panel').length, sidebar: window.wp?.data?.select('core/edit-post')?.getActiveGeneralSidebarName?.(), meta: window.wp?.data?.select('core/editor')?.getEditedPostAttribute?.('meta') })).catch(() => null));
        await page.screenshot({path: 'browser-failure.png', fullPage: true}).catch(() => {});
        throw error;
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
